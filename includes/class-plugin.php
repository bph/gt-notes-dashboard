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
		add_action( 'admin_enqueue_scripts', [ Dashboard_Widget::class, 'enqueue_assets' ] );
	}

	/**
	 * Post types whose editor supports notes.
	 *
	 * Mirrors WP_REST_Comments_Controller::check_post_type_supports_notes():
	 * a post type opts in by registering editor support with a `notes` flag,
	 * e.g. `supports => [ 'editor' => [ 'notes' => true ] ]`. Bare
	 * `add_post_type_support( $type, 'editor' )` does NOT enable notes.
	 *
	 * @return string[]
	 */
	public static function post_types_with_notes(): array {
		$types = [];
		foreach ( get_post_types( [ 'show_in_rest' => true ], 'names' ) as $name ) {
			if ( self::post_type_supports_notes( $name ) ) {
				$types[] = $name;
			}
		}
		return $types;
	}

	public static function post_type_supports_notes( string $post_type ): bool {
		$supports = get_all_post_type_supports( $post_type );
		if ( ! isset( $supports['editor'] ) || ! is_array( $supports['editor'] ) ) {
			return false;
		}
		foreach ( $supports['editor'] as $item ) {
			if ( is_array( $item ) && ! empty( $item['notes'] ) ) {
				return true;
			}
		}
		return false;
	}
}
