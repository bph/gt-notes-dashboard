<?php
/**
 * Plugin bootstrap.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	public static function boot(): void {
		load_plugin_textdomain(
			'gt-notes-dashboard',
			false,
			dirname( plugin_basename( GT_NOTES_DASHBOARD_PLUGIN_FILE ) ) . '/languages'
		);

		add_action( 'rest_api_init', [ Rest_Posts_Controller::class, 'register' ] );
		add_action( 'admin_menu', [ Admin_Screen::class, 'register' ] );
		add_action( 'wp_dashboard_setup', [ Dashboard_Widget::class, 'register' ] );
	}

	/**
	 * Post types whose editor supports notes.
	 *
	 * Core adds notes support to `post` and `page` by default; CPTs opt in with
	 * `'supports' => [ 'editor' => [ 'notes' => true ] ]` or
	 * `add_post_type_support( $type, 'editor' )`. Phase 1 verifies the exact
	 * detection path against WP 7.2 core.
	 *
	 * @return string[]
	 */
	public static function post_types_with_notes(): array {
		$types = [];
		foreach ( get_post_types( [ 'show_in_rest' => true ], 'objects' ) as $type ) {
			if ( post_type_supports( $type->name, 'editor' ) ) {
				$types[] = $type->name;
			}
		}
		return $types;
	}
}
