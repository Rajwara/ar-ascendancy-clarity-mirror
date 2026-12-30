<?php
/* Own tables, separate from WordPress's content and users. */
namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

final class DB {
	public static function t( string $name ): string {
		global $wpdb;
		return "{$wpdb->prefix}cm_$name";
	}
	public static function maybe_upgrade(): void {
		if ( get_option( 'clarity_mirror_db' ) !== DB_VERSION ) {
			self::tables();
		}
	}
	public static function install(): void {
		self::tables();
		update_option( 'users_can_register', 0 );
		update_option( 'default_comment_status', 'closed' );
		update_option( 'default_ping_status', 'closed' );
		update_option( 'blog_public', 0 );
		update_option( 'timezone_string', 'Europe/Berlin' );
		if ( ! get_option( 'permalink_structure' ) ) {
			global $wp_rewrite;
			$wp_rewrite->set_permalink_structure( '/%postname%/' );
			require_once ABSPATH . 'wp-admin/includes/misc.php';
			flush_rewrite_rules();
		}
	}
	private static function tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate() . ' ENGINE=InnoDB';
		$q = [
			'CREATE TABLE ' . self::t( 'accounts' ) . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				role varchar(10) NOT NULL,
				email varchar(190) NOT NULL,
				name varchar(190) NOT NULL,
				lang char(2) NOT NULL DEFAULT 'de',
				pass_hash varchar(255) NOT NULL DEFAULT '',
				totp_secret text NULL,
				totp_last bigint(20) unsigned NOT NULL DEFAULT 0,
				recovery text NULL,
				status varchar(10) NOT NULL,
				programme varchar(60) NOT NULL DEFAULT '',
				start_date date NULL,
				end_date date NULL,
				delete_on date NULL,
				reminded_for date NULL,
				end_mailed tinyint(1) NOT NULL DEFAULT 0,
				consent_at datetime NULL,
				consent_text text NULL,
				welcome_at datetime NULL,
				invited_at datetime NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY email (email),
				KEY role_status (role,status)
			) $c",
			'CREATE TABLE ' . self::t( 'reflections' ) . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				client_id bigint(20) unsigned NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY client (client_id,created_at)
			) $c",
			'CREATE TABLE ' . self::t( 'messages' ) . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				reflection_id bigint(20) unsigned NOT NULL,
				client_id bigint(20) unsigned NOT NULL,
				sender char(1) NOT NULL,
				body longtext NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY client (client_id),
				KEY reflection (reflection_id)
			) $c",
			'CREATE TABLE ' . self::t( 'settings' ) . " (
				name varchar(40) NOT NULL,
				value longtext NOT NULL,
				PRIMARY KEY  (name)
			) $c",
			'CREATE TABLE ' . self::t( 'audit' ) . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				at datetime NOT NULL,
				actor varchar(80) NOT NULL,
				action varchar(40) NOT NULL,
				subject bigint(20) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY at (at)
			) $c",
			'CREATE TABLE ' . self::t( 'sessions' ) . " (
				token_hash char(64) NOT NULL,
				account_id bigint(20) unsigned NOT NULL,
				stage varchar(10) NOT NULL,
				csrf char(43) NOT NULL,
				flash varchar(40) NOT NULL DEFAULT '',
				last_once varchar(43) NOT NULL DEFAULT '',
				pending text NULL,
				created_at datetime NOT NULL,
				seen_at datetime NOT NULL,
				PRIMARY KEY  (token_hash),
				KEY account (account_id)
			) $c",
			'CREATE TABLE ' . self::t( 'links' ) . " (
				token_hash char(64) NOT NULL,
				account_id bigint(20) unsigned NOT NULL,
				expires_at datetime NOT NULL,
				PRIMARY KEY  (token_hash),
				KEY account (account_id)
			) $c",
			'CREATE TABLE ' . self::t( 'throttle' ) . " (
				id char(64) NOT NULL,
				hits int(10) unsigned NOT NULL DEFAULT 0,
				until_at datetime NOT NULL,
				PRIMARY KEY  (id)
			) $c",
		];
		dbDelta( $q );
		$wpdb->query( 'SELECT 1' );
		update_option( 'clarity_mirror_db', DB_VERSION );
	}
}
