<?php
/**
 * Smoke-test an unpacked release without a WordPress installation.
 * Usage: php scripts/test_release.php /path/to/unpacked/plugin
 */

$plugin_dir = isset( $argv[1] ) ? realpath( $argv[1] ) : dirname( __DIR__ );
if ( ! $plugin_dir || ! is_file( $plugin_dir . '/matomo-marketplace-for-wordpress.php' ) ) {
	fwrite( STDERR, "An unpacked plugin directory is required.\n" );
	exit( 1 );
}

// Only registration hooks run during plugin bootstrap; do not execute callbacks.
$GLOBALS['release_test_hooks'] = array();
function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['release_test_hooks'][ $hook ][] = $callback;
}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {}
function did_action( $hook ) { return 0; }
function esc_html__( $message, $domain ) { return htmlspecialchars( $message, ENT_QUOTES, 'UTF-8' ); }
class WP_List_Table {}

define( 'ABSPATH', $plugin_dir . '/' );
require $plugin_dir . '/matomo-marketplace-for-wordpress.php';

if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	foreach ( array( 'admin_notices', 'network_admin_notices' ) as $hook ) {
		if ( empty( $GLOBALS['release_test_hooks'][ $hook ] ) ) {
			throw new RuntimeException( 'Missing unsupported-PHP notice: ' . $hook );
		}
		ob_start();
		call_user_func( $GLOBALS['release_test_hooks'][ $hook ][0] );
		$notice = ob_get_clean();
		if ( strpos( $notice, 'requires PHP 7.4' ) === false ) {
			throw new RuntimeException( 'The PHP requirement must be visible in the notice.' );
		}
	}
	if ( class_exists( 'Composer\\Autoload\\ClassLoader', false ) || class_exists( 'MatomoMarketplaceAdmin', false ) ) {
		throw new RuntimeException( 'Unsupported PHP must not load dependencies or register the marketplace.' );
	}
} else {
	if ( ! class_exists( 'YahnisElsts\\PluginUpdateChecker\\v6\\PucFactory' ) || ! class_exists( 'MatomoMarketplaceAdmin', false ) ) {
		throw new RuntimeException( 'The update checker and marketplace must load from the release.' );
	}
	$packages = Composer\InstalledVersions::getInstalledPackages();
	if ( $packages !== array( '__root__', 'yahnis-elsts/plugin-update-checker' ) ) {
		throw new RuntimeException( 'The release must contain only production Composer dependencies.' );
	}
	if ( empty( $GLOBALS['release_test_hooks']['init'] ) ) {
		throw new RuntimeException( 'The update checker must be registered on init.' );
	}
}

echo 'Release bootstrap passed on PHP ' . PHP_VERSION . ".\n";
