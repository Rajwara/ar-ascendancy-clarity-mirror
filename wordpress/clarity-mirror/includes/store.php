<?php
/* All reading and writing of accounts, reflections and settings.
   Rule: every function that touches a reflection takes the client id and filters by it in SQL. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

final class Settings {
	private static ?array $all = null;

	public static function get( string $name ) {
		global $wpdb;
		if ( null === self::$all ) {
			self::$all = [];
			foreach ( $wpdb->get_results( 'SELECT name, value FROM ' . DB::t( 'settings' ) ) as $r ) {
				self::$all[ $r->name ] = json_decode( $r->value, true );
			}
		}
		$d = Text::defaults();
		return self::$all[ $name ] ?? [
			'welcome'      => $d['welcome'],
			'guidelines'   => $d['guidelines'],
			'delete_after' => $d['deleteAfterDays'],
			'quota'        => [ 'Clarity Intensive' => 2, 'Ascent' => 3, 'Ascendancy' => 4 ], // as in the demo, until she sets them
			'client_2fa'   => 'optional',
			'notify'       => true,
			'last_job'     => null,
		][ $name ];
	}
	public static function set( string $name, $value ): void {
		global $wpdb;
		$wpdb->replace( DB::t( 'settings' ), [ 'name' => $name, 'value' => wp_json_encode( $value ) ] );
		self::$all = null;
	}
}

final class Audit {
	/** Never pass texts, names or emails: only who did what to which account id. */
	public static function log( string $actor, string $action, int $subject = 0 ): void {
		global $wpdb;
		$wpdb->insert( DB::t( 'audit' ), [ 'at' => Dates::now_utc(), 'actor' => mb_substr( $actor, 0, 80 ), 'action' => $action, 'subject' => $subject ] );
	}
	public static function admin_logins( int $n = 10 ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT at, actor FROM ' . DB::t( 'audit' ) . " WHERE action = 'wp-login' ORDER BY id DESC LIMIT %d", $n ) );
	}
}

final class Accounts {
	public static function find( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . DB::t( 'accounts' ) . ' WHERE id = %d', $id ) ) ?: null;
	}
	public static function client( int $id ): ?object {
		$a = self::find( $id );
		return $a && 'client' === $a->role ? $a : null;
	}
	public static function by_email( string $email ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . DB::t( 'accounts' ) . ' WHERE email = %s', self::norm( $email ) ) ) ?: null;
	}
	public static function alina(): ?object {
		global $wpdb;
		return $wpdb->get_row( 'SELECT * FROM ' . DB::t( 'accounts' ) . " WHERE role = 'alina' ORDER BY id LIMIT 1" ) ?: null;
	}
	/** @return object[] */
	public static function clients(): array {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . DB::t( 'accounts' ) . " WHERE role = 'client' ORDER BY name" );
	}
	public static function norm( string $email ): string {
		return mb_strtolower( trim( $email ) );
	}
	public static function create( array $data ): int {
		global $wpdb;
		$data['email'] = self::norm( $data['email'] );
		$ok            = $wpdb->insert( DB::t( 'accounts' ), $data + [ 'status' => 'invited', 'created_at' => Dates::now_utc() ] );
		return $ok ? (int) $wpdb->insert_id : 0;
	}
	public static function update( int $id, array $data ): void {
		global $wpdb;
		if ( false === $wpdb->update( DB::t( 'accounts' ), $data, [ 'id' => $id ] ) ) {
			throw new \RuntimeException( 'Clarity Mirror: account could not be saved.' );
		}
	}
	/** The end date closes access by itself, even if the daily job has not run yet. */
	public static function is_over( object $a ): bool {
		return 'client' === $a->role && ( 'ended' === $a->status || ( $a->end_date && Dates::today() >= $a->end_date ) );
	}
	public static function may_enter( object $a ): bool {
		return 'active' === $a->status && ! self::is_over( $a );
	}
	/** The date promised in the "access ended" email stays fixed, even if the setting changes later. */
	public static function delete_on( object $a ): string {
		return $a->delete_on ?: Dates::add( $a->end_date, (int) Settings::get( 'delete_after' ) );
	}
	public static function end( object $a, string $on ): void {
		self::update( (int) $a->id, [
			'status'     => 'ended',
			'end_date'   => $on,
			'delete_on'  => Dates::add( max( $on, Dates::today() ), (int) Settings::get( 'delete_after' ) ),
			// Someone who never signed in gets no farewell email.
			'end_mailed' => 'invited' === $a->status ? 1 : 0,
		] );
		Session::drop_all( (int) $a->id );
	}
	/** Deletes the client and every text for good. */
	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->query( 'START TRANSACTION' );
		foreach ( [ 'messages' => 'client_id', 'reflections' => 'client_id', 'sessions' => 'account_id', 'links' => 'account_id', 'accounts' => 'id' ] as $table => $col ) {
			if ( false === $wpdb->delete( DB::t( $table ), [ $col => $id ] ) ) {
				$wpdb->query( 'ROLLBACK' );
				throw new \RuntimeException( 'Clarity Mirror: deletion failed.' );
			}
		}
		$wpdb->query( 'COMMIT' );
	}
}

final class Reflections {
	private static function context( int $client, int $reflection, string $sender ): string {
		return "message:$client:$reflection:$sender";
	}
	/** All reflections of one client with decrypted messages, newest activity first. */
	public static function of( int $client ): array {
		global $wpdb;
		$out = [];
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT id, created_at FROM ' . DB::t( 'reflections' ) . ' WHERE client_id = %d', $client ) ) as $r ) {
			$out[ (int) $r->id ] = (object) [ 'id' => (int) $r->id, 'date' => Dates::day( $r->created_at ), 'created_at' => $r->created_at, 'msgs' => [] ];
		}
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . DB::t( 'messages' ) . ' WHERE client_id = %d ORDER BY id', $client ) ) as $m ) {
			$rid = (int) $m->reflection_id;
			if ( isset( $out[ $rid ] ) ) {
				$out[ $rid ]->msgs[] = (object) [
					'id'   => (int) $m->id,
					'from' => $m->sender,
					'date' => Dates::day( $m->created_at ),
					'text' => self::read( $m, $client ),
				];
			}
		}
		$out = array_values( array_filter( $out, static fn( $e ) => $e->msgs ) );
		foreach ( $out as $e ) {
			$last    = end( $e->msgs );
			$e->open = 'c' === $last->from;
			$e->last = $last;
		}
		usort( $out, static fn( $a, $b ) => $b->last->id <=> $a->last->id );
		return $out;
	}
	/** One damaged row must not lock her out of everything else. */
	private static function read( object $m, int $client ): string {
		try {
			return Crypto::decrypt( $m->body, self::context( $client, (int) $m->reflection_id, $m->sender ) );
		} catch ( \RuntimeException $x ) {
			error_log( "Clarity Mirror: message $m->id cannot be decrypted" );
			return t( 'unreadable' );
		}
	}
	public static function owned_by( int $reflection, int $client ): bool {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM ' . DB::t( 'reflections' ) . ' WHERE id = %d AND client_id = %d', $reflection, $client ) );
	}
	public static function used_this_week( int $client ): int {
		global $wpdb;
		$from = Dates::day_start_utc( Dates::week_start( Dates::today() ) );
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . DB::t( 'reflections' ) . ' WHERE client_id = %d AND created_at >= %s', $client, $from ) );
	}
	public static function limit( object $client ): int {
		return (int) ( Settings::get( 'quota' )[ $client->programme ] ?? 0 );
	}
	/** Starts a reflection. Returns 0 when the weekly allowance is used up. */
	public static function start( object $client, string $text ): int {
		global $wpdb;
		$id = (int) $client->id;
		$wpdb->query( 'START TRANSACTION' );
		// The row lock makes two simultaneous posts count one after the other.
		$wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . DB::t( 'accounts' ) . ' WHERE id = %d FOR UPDATE', $id ) );
		$limit = self::limit( $client );
		if ( $limit > 0 && self::used_this_week( $id ) >= $limit ) {
			$wpdb->query( 'ROLLBACK' );
			return 0;
		}
		$ok  = $wpdb->insert( DB::t( 'reflections' ), [ 'client_id' => $id, 'created_at' => Dates::now_utc() ] );
		$rid = (int) $wpdb->insert_id;
		if ( ! $ok || ! self::insert( $id, $rid, 'c', $text ) ) {
			$wpdb->query( 'ROLLBACK' );
			throw new \RuntimeException( 'Clarity Mirror: reflection could not be saved.' );
		}
		$wpdb->query( 'COMMIT' );
		return $rid;
	}
	public static function continue( int $client, int $reflection, string $sender, string $text ): void {
		if ( ! self::owned_by( $reflection, $client ) || ! self::insert( $client, $reflection, $sender, $text ) ) {
			throw new \RuntimeException( 'Clarity Mirror: message could not be saved.' );
		}
	}
	private static function insert( int $client, int $reflection, string $sender, string $text ): bool {
		global $wpdb;
		return (bool) $wpdb->insert( DB::t( 'messages' ), [
			'reflection_id' => $reflection,
			'client_id'     => $client,
			'sender'        => $sender,
			'body'          => Crypto::encrypt( $text, self::context( $client, $reflection, $sender ) ),
			'created_at'    => Dates::now_utc(),
		] );
	}
	/** Number of the clients' messages in each of the last 8 weeks. No text is read. */
	public static function rhythm( int $client, string $from ): array {
		global $wpdb;
		$weeks = array_fill( 0, 8, 0 );
		$rows  = $wpdb->get_col( $wpdb->prepare( 'SELECT created_at FROM ' . DB::t( 'messages' ) . " WHERE client_id = %d AND sender = 'c' AND created_at >= %s", $client, Dates::day_start_utc( $from ) ) );
		foreach ( $rows as $at ) {
			$w = intdiv( Dates::between( $from, Dates::day( $at ) ), 7 );
			if ( isset( $weeks[ $w ] ) ) {
				++$weeks[ $w ];
			}
		}
		return $weeks;
	}
}
