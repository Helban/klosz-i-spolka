<?php
/**
 * PHPUnit bootstrap: loads the theme and the plugin into the WordPress test suite.
 *
 * @package Klosz
 */

$klosz_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( false === $klosz_tests_dir || '' === $klosz_tests_dir ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- WordPress is not loaded yet.
	fwrite( STDERR, "WP_TESTS_DIR is not set. Run the suite with `composer test`, which runs it inside wp-env.\n" );
	exit( 1 );
}

require_once dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
require_once $klosz_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		require_once WP_PLUGIN_DIR . '/klosz-katalog/klosz-katalog.php';
	}
);

tests_add_filter( 'stylesheet', static fn (): string => 'klosz' );
tests_add_filter( 'template', static fn (): string => 'klosz' );

require_once $klosz_tests_dir . '/includes/bootstrap.php';
require_once __DIR__ . '/integration/class-catalogue-test-case.php';
