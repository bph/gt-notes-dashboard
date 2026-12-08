<?php
/**
 * Top-level Notes admin screen.
 *
 * Mounts a React app (DataViews list + right panel / narrow-screen drawer).
 * Phase 3 fills in the client code; this is the PHP shell.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin_Screen {

	public const MENU_SLUG = 'gt-notes-dashboard';
	public const CAPABILITY = 'edit_posts';

	public static function register(): void {
		$hook = add_menu_page(
			__( 'Notes', 'gt-notes-dashboard' ),
			__( 'Notes', 'gt-notes-dashboard' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			[ self::class, 'render' ],
			self::menu_icon(),
			26 // Below Comments.
		);

		add_action( 'admin_print_scripts-' . $hook, [ self::class, 'enqueue_assets' ] );
	}

	public static function render(): void {
		echo '<div class="wrap"><div id="gt-notes-dashboard-root"></div></div>';
	}

	public static function enqueue_assets(): void {
		$asset_file = GT_NOTES_DASHBOARD_PLUGIN_DIR . 'build/index.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_script(
			'gt-notes-dashboard-admin',
			GT_NOTES_DASHBOARD_PLUGIN_URL . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations( 'gt-notes-dashboard-admin', 'gt-notes-dashboard' );

		wp_enqueue_style(
			'gt-notes-dashboard-admin',
			GT_NOTES_DASHBOARD_PLUGIN_URL . 'build/index.css',
			[ 'wp-components' ],
			$asset['version']
		);

		wp_localize_script(
			'gt-notes-dashboard-admin',
			'GT_NOTES_DASHBOARD',
			[
				'restNamespace' => Rest_Posts_Controller::NAMESPACE,
				'postTypes'     => Plugin::post_types_with_notes(),
				'reactions'     => gt_notes_dashboard_reactions(),
			]
		);
	}

	/**
	 * Inline SVG data-URI for the menu icon.
	 *
	 * Core may introduce a richer icon API in 7.2; for now, data-URI matches
	 * what WP's add_menu_page accepts.
	 */
	private static function menu_icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="black"><path d="M4 3h12a1 1 0 011 1v10a1 1 0 01-1 1H8l-4 3V4a1 1 0 011-1z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}
}
