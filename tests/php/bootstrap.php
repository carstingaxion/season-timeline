<?php
/**
 * PHPUnit bootstrap file for Season at a Glance Timeline.
 *
 * Loads the WordPress test library and the plugin under test.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

// Composer autoload (if available).
if ( file_exists( dirname( __DIR__ ) . '/vendor/autoload.php' ) ) {
	require_once dirname( __DIR__ ) . '/vendor/autoload.php';
}

// Determine the WordPress test library location.
$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

// Bail if the WordPress test library is not available.
if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php, have you run bin/install-wp-tests.sh?" . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

// Give access to tests_add_filter() function.
require_once $_tests_dir . '/includes/functions.php';

/**
 * Manually load the plugin being tested.
 *
 * @since 0.1.0
 *
 * @return void
 */
function _manually_load_plugin(): void {
	require dirname( __DIR__ ) . '/telex-season-timeline.php';

	// Load demo data generator for integration tests.
	if ( file_exists( dirname( __DIR__ ) . '/demo-data.php' ) ) {
		require_once dirname( __DIR__ ) . '/demo-data.php';
	}
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Start up the WP testing environment.
require $_tests_dir . '/includes/bootstrap.php';
