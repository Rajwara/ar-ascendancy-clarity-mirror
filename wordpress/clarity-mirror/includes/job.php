<?php
/* The daily job: reminders, end of access, deletion. Safe to run any number of times and it catches
   up after missed days. Started by a real cron job (cron.php or /cron/<secret>); WP-Cron is only a net. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

final class Job {
	public static function hooks(): void {
		add_action( 'clarity_mirror_job', [ self::class, 'run' ] );
		add_action( 'init', static function () {
			if ( ! wp_next_scheduled( 'clarity_mirror_job' ) ) {
				wp_schedule_event( time() + 300, 'daily', 'clarity_mirror_job' );
			}
		} );
	}
	/** @return array<string,int>|null null if another run is active */
	public static function run(): ?array {
		global $wpdb;
		$lock = DB::t( 'job' );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) ) ) {
			return null;
		}
		$n     = [ 'reminded' => 0, 'ended' => 0, 'deleted' => 0, 'errors' => 0 ];
		$today = Dates::today();
		try {
			foreach ( Accounts::clients() as $a ) {
				try {
					self::one( $a, $today, $n );
				} catch ( \Throwable $x ) { // one client's problem must not stop the others
					++$n['errors'];
					Audit::log( 'system', 'job-error', (int) $a->id );
				}
			}
			Session::purge();
			Settings::set( 'last_job', [ 'at' => Dates::now_utc() ] + $n );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
		return $n;
	}
	private static function one( object $a, string $today, array &$n ): void {
		$id = (int) $a->id;
		if ( 'ended' !== $a->status && $today >= $a->end_date ) {
			Accounts::end( $a, $a->end_date );
			Audit::log( 'system', 'access-ended', $id );
			++$n['ended'];
			$a = Accounts::client( $id );
		}
		if ( 'ended' === $a->status ) {
			if ( $today >= Accounts::delete_on( $a ) ) {
				Accounts::delete( $id );
				Audit::log( 'system', 'client-deleted', $id );
				++$n['deleted'];
				return;
			}
			if ( ! $a->end_mailed && Mail::send( 'ended', $a ) ) {
				Accounts::update( $id, [ 'end_mailed' => 1 ] );
			}
			return;
		}
		if ( 'active' === $a->status && $a->reminded_for !== $a->end_date && $today >= Dates::add( $a->end_date, -5 ) && Mail::send( 'reminder', $a ) ) {
			Accounts::update( $id, [ 'reminded_for' => $a->end_date ] );
			++$n['reminded'];
		}
	}
}
