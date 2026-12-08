<?php
/**
 * PHPUnit bootstrap. Run via `composer test` inside wp-env:
 *   wp-env run tests-cli --env-cwd=wp-content/plugins/gt-editor-dashboard composer test
 */

declare( strict_types=1 );

$_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: '/var/www/html/wp-content/plugins/wordpress-develop/tests/phpunit';

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find WordPress test suite at {$_tests_dir}." . PHP_EOL;
	exit( 1 );
}

require_once $_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__, 2 ) . '/gt-editor-dashboard.php';
	}
);

require $_tests_dir . '/includes/bootstrap.php';
