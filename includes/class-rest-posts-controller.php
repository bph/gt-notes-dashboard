<?php
/**
 * REST: GET /notes-dashboard/v1/posts
 *
 * Returns posts (the viewer can edit) that have notes, each with its notes
 * grouped by block, resolved state computed per thread, and reaction summaries
 * flattened per note. See SPEC.md §3 for the response shape.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

use WP_Comment;
use WP_Comment_Query;
use WP_Error;
use WP_HTML_Tag_Processor;
use WP_Post;
use WP_Query;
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
				'callback'            => self::get_posts( ... ),
				'permission_callback' => self::permission_check( ... ),
				'args'                => [
					'note_status' => [
						'type'    => 'string',
						'enum'    => [ 'open', 'resolved', 'all' ],
						'default' => 'open',
					],
					'post_type'   => [ 'type' => 'string' ],
					'post_status' => [ 'type' => 'string' ],
					'author'      => [ 'type' => 'integer' ],
					'mentions'    => [
						'type'    => 'string',
						'default' => '',
					],
					'search'      => [ 'type' => 'string' ],
					'orderby'     => [
						'type'    => 'string',
						'enum'    => [ 'activity', 'scheduled' ],
						'default' => 'activity',
					],
					'page'        => [
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					],
					'per_page'    => [
						'type'    => 'integer',
						'default' => 20,
						'minimum' => 1,
						'maximum' => 100,
					],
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
		$viewer_id   = get_current_user_id();
		$note_status = (string) $request->get_param( 'note_status' );
		$orderby     = (string) $request->get_param( 'orderby' );
		$page        = max( 1, (int) $request->get_param( 'page' ) );
		$per_page    = (int) $request->get_param( 'per_page' );

		// "Mentions" filter: keep only posts whose visible notes @-mention a
		// chosen user. The param is `mine` (the viewer) or a numeric user ID;
		// empty means no filter. Core stores a mention as a chip span carrying
		// the mentioned user's ID — `<span class="wp-note-mention user-N">@Name</span>`
		// — so we match on that unambiguous user-ID token (see note_mentions_user()).
		$mentions_param  = (string) $request->get_param( 'mentions' );
		$mention_user_id = 'mine' === $mentions_param
			? $viewer_id
			: ( ctype_digit( $mentions_param ) ? (int) $mentions_param : 0 );

		$post_types = Plugin::post_types_with_notes();
		if ( empty( $post_types ) ) {
			return self::empty_response();
		}

		$requested_type = (string) $request->get_param( 'post_type' );
		if ( '' !== $requested_type ) {
			if ( ! in_array( $requested_type, $post_types, true ) ) {
				return self::empty_response();
			}
			$post_types = [ $requested_type ];
		}

		// Stage 1: candidate post IDs are posts of a notes-supporting type
		// that have at least one note comment. One query, no per-post loops.
		$candidate_ids = self::candidate_post_ids( $post_types, $viewer_id );
		if ( empty( $candidate_ids ) ) {
			return self::empty_response();
		}

		// Stage 2: filter to posts the viewer can edit, apply post-level
		// filters (status / author / search) via WP_Query so we inherit its
		// permission handling and ordering.
		$query_args = [
			'post_type'              => $post_types,
			'post__in'               => $candidate_ids,
			'post_status'            => 'any',
			'posts_per_page'         => -1,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'perm'                   => 'editable',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		];
		if ( '' !== (string) $request->get_param( 'post_status' ) ) {
			$query_args['post_status'] = (string) $request->get_param( 'post_status' );
		}
		$author = (int) $request->get_param( 'author' );
		if ( $author > 0 ) {
			$query_args['author'] = $author;
		}
		$search = trim( (string) $request->get_param( 'search' ) );
		if ( '' !== $search ) {
			$query_args['s'] = $search;
		}

		$wp_query = new WP_Query( $query_args );
		/** @var WP_Post[] $all_posts */
		$all_posts = $wp_query->posts;

		// Permission filter — `perm=editable` already narrows at the SQL layer
		// for logged-in users, but double-check per post.
		$editable_posts = array_values(
			array_filter(
				$all_posts,
				static fn( WP_Post $p ): bool => current_user_can( 'edit_post', $p->ID )
			)
		);
		if ( empty( $editable_posts ) ) {
			return self::empty_response();
		}

		// Stage 3: ONE query pulls every note/reply/reaction for the whole
		// page of posts. We assemble the response per post from that one
		// bucket.
		$post_ids = array_map( static fn( WP_Post $p ): int => (int) $p->ID, $editable_posts );
		$comments = Notes_Query::for_posts( $post_ids );

		$by_post = [];
		foreach ( $comments as $c ) {
			$by_post[ (int) $c->comment_post_ID ][] = $c;
		}

		$built = [];
		foreach ( $editable_posts as $post ) {
			$pid      = (int) $post->ID;
			$per_post = $by_post[ $pid ] ?? [];
			$grouped  = Block_Grouper::group( $post, $per_post, $note_status, $viewer_id );

			// Drop posts that have no visible groups after status filtering
			// (e.g. only resolved notes under note_status=open).
			if ( empty( $grouped['groups'] ) ) {
				continue;
			}

			// Mentions filter: drop posts whose visible notes don't mention the chosen user.
			if ( $mention_user_id > 0 && ! self::groups_mention_user( $grouped['groups'], $mention_user_id ) ) {
				continue;
			}

			$built[] = self::compose_post_item( $post, $grouped );
		}

		// Sort by requested order.
		if ( 'activity' === $orderby ) {
			usort(
				$built,
				static fn( array $a, array $b ): int => strcmp(
					(string) ( $b['last_activity_gmt'] ?? '' ),
					(string) ( $a['last_activity_gmt'] ?? '' )
				)
			);
		} else { // scheduled
			usort(
				$built,
				static function ( array $a, array $b ): int {
					$av = $a['scheduled'] ?? '';
					$bv = $b['scheduled'] ?? '';
					// Posts with a scheduled date come first, then by modified desc.
					if ( '' === $av && '' !== $bv ) {
						return 1;
					}
					if ( '' !== $av && '' === $bv ) {
						return -1;
					}
					return strcmp( (string) $av, (string) $bv );
				}
			);
		}

		$total   = count( $built );
		$offset  = ( $page - 1 ) * $per_page;
		$page_rs = array_slice( $built, $offset, $per_page );

		$response = new WP_REST_Response(
			[
				'posts'    => $page_rs,
				'total'    => $total,
				'page'     => $page,
				'per_page' => $per_page,
			]
		);
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) ( $per_page > 0 ? (int) ceil( $total / $per_page ) : 1 ) );
		return $response;
	}

	/**
	 * Post IDs that have at least one note, limited to notes-supporting types.
	 *
	 * Uses one WP_Comment_Query for type=note with count/ids semantics; the
	 * comment query already excludes reactions and public comments.
	 *
	 * @param string[] $post_types
	 * @return int[]
	 */
	private static function candidate_post_ids( array $post_types, int $viewer_id ): array {
		unset( $viewer_id ); // reserved for a future per-user shortcut (own authored posts).

		$comments = ( new WP_Comment_Query() )->query(
			[
				'type'    => 'note',
				'status'  => 'any',
				'fields'  => 'ids',   // not used — fall back to objects for post ID.
				'orderby' => 'comment_date_gmt',
				'order'   => 'DESC',
				'number'  => 0,
			]
		);

		// The 'ids' field returns comment IDs, not post IDs. Repeat the query
		// asking for objects would be wasteful; instead ask for raw comment
		// objects (count will be modest in practice) and dedupe post IDs.
		// For large sites we'll tighten this to a raw $wpdb query in phase 3.
		$ids = [];
		if ( empty( $comments ) ) {
			return $ids;
		}

		// If we got back ids (ints) instead of WP_Comment objects, re-query
		// for objects. On WP 7.2, 'fields' => 'ids' returns int[].
		if ( is_int( reset( $comments ) ) ) {
			$comments = ( new WP_Comment_Query() )->query(
				[
					'type'    => 'note',
					'status'  => 'any',
					'orderby' => 'comment_date_gmt',
					'order'   => 'DESC',
					'number'  => 0,
				]
			);
		}

		$allowed = array_flip( $post_types );
		foreach ( $comments as $c ) {
			$pid = (int) $c->comment_post_ID;
			if ( $pid <= 0 ) {
				continue;
			}
			$post = get_post( $pid );
			if ( ! $post || ! isset( $allowed[ $post->post_type ] ) ) {
				continue;
			}
			$ids[ $pid ] = true;
		}
		return array_keys( $ids );
	}

	/**
	 * True when any note or reply in these groups mentions the given user.
	 *
	 * @param array<int, array<string,mixed>> $groups
	 */
	private static function groups_mention_user( array $groups, int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}
		foreach ( $groups as $group ) {
			foreach ( $group['threads'] ?? [] as $thread ) {
				if ( self::note_mentions_user( (string) ( $thread['content'] ?? '' ), $user_id ) ) {
					return true;
				}
				foreach ( $thread['replies'] ?? [] as $reply ) {
					if ( self::note_mentions_user( (string) ( $reply['content'] ?? '' ), $user_id ) ) {
						return true;
					}
				}
			}
		}
		return false;
	}

	/**
	 * True when the note HTML carries a core mention chip for this user:
	 * `<span class="wp-note-mention user-N">`, where N is the user's ID. Class
	 * order is not guaranteed, so match both tokens via the HTML processor.
	 */
	private static function note_mentions_user( string $content, int $user_id ): bool {
		if ( ! str_contains( $content, 'wp-note-mention' ) ) {
			return false;
		}
		$token     = 'user-' . $user_id;
		$processor = new WP_HTML_Tag_Processor( $content );
		while ( $processor->next_tag( 'SPAN' ) ) {
			if (
				true === $processor->has_class( 'wp-note-mention' ) &&
				true === $processor->has_class( $token )
			) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param array{
	 *     groups: array<int, array<string,mixed>>,
	 *     counts: array{open:int, resolved:int, reactions:int},
	 *     participants: array<int, array<string,mixed>>,
	 *     last_activity_gmt: ?string
	 * } $grouped
	 * @return array<string,mixed>
	 */
	private static function compose_post_item( WP_Post $post, array $grouped ): array {
		$author_id = (int) $post->post_author;
		$author    = [
			'id'     => $author_id,
			'name'   => get_the_author_meta( 'display_name', $author_id ),
			'avatar' => (string) get_avatar_url( $author_id, [ 'size' => 48 ] ),
		];

		$scheduled = 'future' === $post->post_status
			? mysql_to_rfc3339( $post->post_date_gmt )
			: '';

		return [
			'id'                => (int) $post->ID,
			'title'             => wp_strip_all_tags( get_the_title( $post ) ),
			'status'            => (string) $post->post_status,
			'scheduled'         => $scheduled,
			'author'            => $author,
			'modified_gmt'      => mysql_to_rfc3339( $post->post_modified_gmt ),
			'edit_link'         => (string) get_edit_post_link( $post->ID, 'raw' ),
			'preview_link'      => (string) get_preview_post_link( $post ),
			'counts'            => $grouped['counts'],
			'participants'      => $grouped['participants'],
			'last_activity_gmt' => null === $grouped['last_activity_gmt']
				? null
				: mysql_to_rfc3339( $grouped['last_activity_gmt'] ),
			'groups'            => $grouped['groups'],
		];
	}

	private static function empty_response(): WP_REST_Response {
		$response = new WP_REST_Response(
			[
				'posts'    => [],
				'total'    => 0,
				'page'     => 1,
				'per_page' => 20,
			]
		);
		$response->header( 'X-WP-Total', '0' );
		$response->header( 'X-WP-TotalPages', '0' );
		return $response;
	}
}
