<?php
/**
 * Plugin Name:       GT Notes Dashboard
 * Plugin URI:        https://github.com/bph/gt-notes-dashboard
 * Description:       One place in wp-admin to see every editorial note on posts you can edit, grouped by post and block, with threaded replies and reactions. Public comments are never included.
 * Version:           0.1.0
 * Requires at least: 7.2
 * Requires PHP:      8.2
 * Author:            Birgit Pauli-Haack
 * Author URI:        https://gutenbergtimes.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gt-notes-dashboard
 * Domain Path:       /languages
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GT_NOTES_DASHBOARD_VERSION', '0.1.0' );
define( 'GT_NOTES_DASHBOARD_PLUGIN_FILE', __FILE__ );
define( 'GT_NOTES_DASHBOARD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GT_NOTES_DASHBOARD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once GT_NOTES_DASHBOARD_PLUGIN_DIR . 'includes/reactions.php';
require_once GT_NOTES_DASHBOARD_PLUGIN_DIR . 'includes/class-plugin.php';
require_once GT_NOTES_DASHBOARD_PLUGIN_DIR . 'includes/class-notes-query.php';
require_once GT_NOTES_DASHBOARD_PLUGIN_DIR . 'includes/class-block-grouper.php';
require_once GT_NOTES_DASHBOARD_PLUGIN_DIR . 'includes/class-rest-posts-controller.php';
require_once GT_NOTES_DASHBOARD_PLUGIN_DIR . 'includes/class-admin-screen.php';
require_once GT_NOTES_DASHBOARD_PLUGIN_DIR . 'includes/class-dashboard-query.php';
require_once GT_NOTES_DASHBOARD_PLUGIN_DIR . 'includes/class-dashboard-widget.php';

add_action( 'plugins_loaded', [ \GT\NotesDashboard\Plugin::class, 'boot' ] );
