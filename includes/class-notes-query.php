<?php
/**
 * Single WP_Comment_Query that fetches notes + reactions for a set of posts.
 *
 * Phase 1 established that resolved state is NOT a standalone column: the
 * root note's comment_approved is the storage (0 open, 1 resolved), and
 * replies/reactions inherit the thread's state by walking comment_parent to
 * the root. So we cannot filter open/resolved at the SQL layer — we fetch
 * all rows for the batch of posts in one query, then compute per-thread
 * state in PHP, mirroring core's is_thread_resolved().
 *
 * The SQL layer still saves us N+1: one query covers every note, reply and
 * reaction for the entire page of posts.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

use WP_Comment;
use WP_Comment_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Notes_Query {

	/**
	 * Fetch every note, reply, and reaction attached to these posts.
	 *
	 * @param int[] $post_ids
	 * @return WP_Comment[] Sorted by date ASC — oldest first — for stable grouping.
	 */
	public static function for_posts( array $post_ids ): array {
		if ( empty( $post_ids ) ) {
			return [];
		}

		$query = new WP_Comment_Query();
		return $query->query(
			[
				'type__in' => [ 'note', 'reaction' ],
				'post__in' => array_values( array_map( intval( ... ), $post_ids ) ),
				'status'   => 'any',
				'orderby'  => 'comment_date_gmt',
				'order'    => 'ASC',
				'number'   => 0,
			]
		);
	}

	/**
	 * Walk comment_parent up to the thread root.
	 *
	 * Mirrors WP_REST_Comments_Controller::is_thread_resolved() — the visited
	 * guard is deliberate: a corrupt cyclic chain could otherwise loop.
	 *
	 * @param WP_Comment              $comment
	 * @param array<int, WP_Comment>  $by_id   Pre-loaded id → WP_Comment map, to avoid repeat get_comment() calls.
	 */
	public static function thread_root( WP_Comment $comment, array $by_id = [] ): WP_Comment {
		$root    = $comment;
		$visited = [ (int) $root->comment_ID => true ];
		while ( (int) $root->comment_parent > 0 ) {
			$parent_id = (int) $root->comment_parent;
			$parent    = $by_id[ $parent_id ] ?? get_comment( $parent_id );
			if ( ! $parent instanceof WP_Comment || isset( $visited[ (int) $parent->comment_ID ] ) ) {
				break;
			}
			$visited[ (int) $parent->comment_ID ] = true;
			$root                                 = $parent;
		}
		return $root;
	}

	/**
	 * A thread is resolved if its root note's comment_approved is '1'.
	 *
	 * @param array<int, WP_Comment> $by_id
	 */
	public static function is_thread_resolved( WP_Comment $comment, array $by_id = [] ): bool {
		return '1' === self::thread_root( $comment, $by_id )->comment_approved;
	}
}
