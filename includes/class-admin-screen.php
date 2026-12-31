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

	public const MENU_SLUG  = 'gt-notes-dashboard';
	public const CAPABILITY = 'edit_posts';

	public static function register(): void {
		$hook = add_menu_page(
			__( 'Notes', 'gt-notes-dashboard' ),
			__( 'Notes', 'gt-notes-dashboard' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			self::render( ... ),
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
			GT_NOTES_DASHBOARD_PLUGIN_URL . 'build/style-index.css',
			[ 'wp-components' ],
			$asset['version']
		);

		wp_localize_script(
			'gt-notes-dashboard-admin',
			'GT_NOTES_DASHBOARD',
			[
				'restRoot'         => esc_url_raw( rest_url() ),
				'restNamespace'    => Rest_Posts_Controller::NAMESPACE,
				'restNonce'        => wp_create_nonce( 'wp_rest' ),
				'postTypes'        => array_values(
					array_map(
						static function ( string $type ): array {
							$object = get_post_type_object( $type );
							return [
								'slug'  => $type,
								'label' => $object ? $object->labels->singular_name : $type,
							];
						},
						Plugin::post_types_with_notes()
					)
				),
				'postStatuses'     => self::public_post_statuses(),
				'mentionableUsers' => self::mentionable_users(),
				'reactions'        => (object) gt_notes_dashboard_reactions(),
				'currentUserId'    => get_current_user_id(),
				'currentUser'      => self::current_user_info(),
				'adminUrl'         => esc_url_raw( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ),
			]
		);
	}

	/**
	 * Current user's display info, matching the author shape returned by the
	 * REST endpoint so optimistic replies render consistently.
	 *
	 * @return array{id:int, name:string, avatar:string}
	 */
	private static function current_user_info(): array {
		$user_id = get_current_user_id();
		$user    = wp_get_current_user();
		return [
			'id'     => $user_id,
			'name'   => $user ? (string) $user->display_name : '',
			'avatar' => (string) get_avatar_url( $user_id, [ 'size' => 48 ] ),
		];
	}

	/**
	 * Users the Mentions filter can target. A mention chip only ever carries an
	 * editor's ID, so we offer users who can edit posts — the same set that can
	 * be @-mentioned in a note — ordered by display name.
	 *
	 * @return array<int, array{id:int,name:string}>
	 */
	private static function mentionable_users(): array {
		$users = get_users(
			[
				'capability' => 'edit_posts',
				'orderby'    => 'display_name',
				'order'      => 'ASC',
				'number'     => 100,
				'fields'     => [ 'ID', 'display_name' ],
			]
		);
		return array_map(
			static fn( $u ): array => [
				'id'   => (int) $u->ID,
				'name' => (string) $u->display_name,
			],
			$users
		);
	}

	/**
	 * Post-status options the filter dropdown offers.
	 *
	 * @return array<int, array{slug:string,label:string}>
	 */
	private static function public_post_statuses(): array {
		$out = [];
		foreach ( get_post_stati( [], 'objects' ) as $slug => $status ) {
			if ( in_array( $slug, [ 'draft', 'pending', 'future', 'publish', 'private' ], true ) ) {
				$out[] = [
					'slug'  => (string) $slug,
					'label' => (string) $status->label,
				];
			}
		}
		return $out;
	}

	/**
	 * Inline SVG data-URI for the menu icon.
	 *
	 * Core may introduce a richer icon API in 7.2; for now, data-URI matches
	 * what WP's add_menu_page accepts.
	 */
	private static function menu_icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="black"><path d="M4 3h12a1 1 0 011 1v10a1 1 0 01-1 1H8l-4 3V4a1 1 0 011-1z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Encoding an inline SVG for a menu icon data URI.
	}
}
