<?php
/**
 * Single WP_Comment_Query that fetches notes + reactions for a set of posts.
 *
 * Avoids N+1 by doing one query with type__in=['note','reaction'] and
 * post__in=$post_ids, then letting the grouper split results.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

use WP_Comment_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Notes_Query {

	/**
	 * @param int[]  $post_ids
	 * @param string $status 'open' | 'resolved' | 'all'
	 * @return \WP_Comment[]
	 */
	public static function for_posts( array $post_ids, string $status = 'open' ): array {
		if ( empty( $post_ids ) ) {
			return [];
		}

		$args = [
			'type__in' => [ 'note', 'reaction' ],
			'post__in' => array_map( 'intval', $post_ids ),
			'orderby'  => 'comment_date_gmt',
			'order'    => 'ASC',
			'number'   => 0,
		];

		// Phase 1 verifies: does WP_Comment_Query status=approve actually
		// return resolved notes? Dev-note commenter flagged this. Fall back
		// to querying all and filtering on comment_approved in PHP if not.
		if ( 'open' === $status ) {
			$args['status'] = 'hold';
		} elseif ( 'resolved' === $status ) {
			$args['status'] = 'approve';
		}

		$query = new WP_Comment_Query();
		return $query->query( $args );
	}
}
