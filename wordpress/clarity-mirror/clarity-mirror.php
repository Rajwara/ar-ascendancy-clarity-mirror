<?php
/**
 * Plugin Name: Clarity Mirror
 * Description: The private reflection space of A.R. ASCENDANCY. Takes over the whole front end of this WordPress installation.
 * Version: 1.0.11
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: PENAXIS for A.R. ASCENDANCY
 * Update URI: false
 */

namespace ClarityMirror;

defined( 'ABSPATH' ) || exit;

const VERSION    = '1.0.11';
const DB_VERSION = '1';
define( 'CLARITY_MIRROR_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLARITY_MIRROR_URL', plugin_dir_url( __FILE__ ) );

foreach ( [ 'helpers', 'crypto', 'db', 'store', 'security', 'mail', 'job', 'view', 'web', 'admin' ] as $file ) {
	require_once CLARITY_MIRROR_DIR . "includes/$file.php";
}

register_activation_hook( __FILE__, [ DB::class, 'install' ] );
register_deactivation_hook( __FILE__, static fn() => wp_clear_scheduled_hook( 'clarity_mirror_job' ) );

add_action( 'plugins_loaded', [ DB::class, 'maybe_upgrade' ] );
Hardening::hooks();
Mail::hooks();
Job::hooks();
Web::hooks();
Admin::hooks();
