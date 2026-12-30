<?php
/* For the IONOS cron job, once a day:  php /path/to/wp-content/plugins/clarity-mirror/cron.php */
if ( 'cli' !== PHP_SAPI && 'cgi-fcgi' !== PHP_SAPI || isset( $_SERVER['REQUEST_METHOD'] ) ) {
	http_response_code( 404 );
	exit;
}
$_SERVER['HTTP_HOST'] ??= 'localhost';
require dirname( __DIR__, 3 ) . '/wp-load.php';
$result = ClarityMirror\Crypto::ready() ? ClarityMirror\Job::run() : null;
echo null === $result ? "not run\n" : wp_json_encode( $result ) . "\n";
exit( null === $result || $result['errors'] ? 1 : 0 );
