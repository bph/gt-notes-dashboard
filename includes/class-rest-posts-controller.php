<?php
/**
 * REST: GET /notes-dashboard/v1/posts
 *
 * Returns posts (the viewer can edit) that have notes, each with its notes
 * nested and grouped by block. Phase 2 fills in the real response builder.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Rest_Posts_Controller {

	public const NAMESPACE = 'notes-dashboard/v1';
	public const ROUTE     = '/posts';

	public static function register(): void {
		register_rest_route(
			self::NAMESPACE,
			self::ROUTE,
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ self::class, 'get_posts' ],
				'permission_callback' => [ self::class, 'permission_check' ],
				'args'                => [
					'note_status' => [
						'type'    => 'string',
						'enum'    => [ 'open', 'resolved', 'all' ],
						'default' => 'open',
					],
					'post_type'   => [ 'type' => 'string' ],
					'post_status' => [ 'type' => 'string' ],
					'author'      => [ 'type' => 'integer' ],
					'search'      => [ 'type' => 'string' ],
					'orderby'     => [
						'type'    => 'string',
						'enum'    => [ 'activity', 'scheduled' ],
						'default' => 'scheduled',
					],
					'page'        => [ 'type' => 'integer', 'default' => 1 ],
					'per_page'    => [ 'type' => 'integer', 'default' => 20 ],
				],
			]
		);
	}

	public static function permission_check(): bool|WP_Error {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error(
				'gt_notes_dashboard_forbidden',
				__( 'You need edit_posts to view the notes dashboard.', 'gt-notes-dashboard' ),
				[ 'status' => rest_authorization_required_code() ]
			);
		}
		return true;
	}

	public static function get_posts( WP_REST_Request $request ): WP_REST_Response {
		// TODO(phase-2):
		//  1. Find candidate post IDs: WP_Comment_Query for comment_type='note'
		//     grouped by comment_post_ID, limited to post types with notes
		//     support and (for non-admins) authored by the current user.
		//  2. Filter to posts where current_user_can('edit_post', $id).
		//  3. Pull all notes + reactions in ONE WP_Comment_Query (Notes_Query::for_posts).
		//  4. Group per post via Block_Grouper::group().
		//  5. Shape the response per SPEC.md §3.
		//  6. Per-request cache only; no transients in v0.1.
		unset( $request );
		return new WP_REST_Response(
			[
				'posts' => [],
				'total' => 0,
			]
		);
	}
}
