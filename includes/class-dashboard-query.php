<?php
/**
 * Lightweight dashboard-widget query.
 *
 * Phase 4 needs: aggregate counts (open notes, posts with open notes,
 * resolved-this-week) and the top-N most recent open threads. We don't need
 * block grouping or the full per-post response shape — the widget is a
 * five-row at-a-glance surface, not the full dashboard.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

use WP_Comment;
use WP_Comment_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Dashboard_Query {

	/**
	 * Summary data for the "Notes on your posts" widget.
	 *
	 * @return array{
	 *     counts: array{open_notes:int, posts_with_open:int, resolved_this_week:int},
	 *     threads: array<int, array{
	 *         note: WP_Comment,
	 *         post_id: int,
	 *         post_title: string,
	 *         reply_count: int,
	 *         reactions: array<string, int>
	 *     }>
	 * }
	 */
	public static function summary( int $viewer_id, int $limit = 5 ): array {
		if ( $viewer_id <= 0 || ! user_can( $viewer_id, 'edit_posts' ) ) {
			return self::empty_summary();
		}

		$post_types = Plugin::post_types_with_notes();
		if ( empty( $post_types ) ) {
			return self::empty_summary();
		}

		// Gather the root notes (comment_parent=0, type=note) across every
		// notes-supporting post; one query. We'll filter by edit_post in PHP.
		$all_roots = ( new WP_Comment_Query() )->query(
			[
				'type'           => 'note',
				'status'         => 'any',
				'parent'         => 0,
				'orderby'        => 'comment_date_gmt',
				'order'          => 'DESC',
				'number'         => 0,
				'post_type'      => $post_types,
				'no_found_rows'  => true,
			]
		);

		$week_ago = gmdate( 'Y-m-d H:i:s', strtotime( '-7 days' ) );

		$editable          = [];           // post_id => post
		$open_notes        = 0;
		$posts_with_open   = [];
		$resolved_week     = 0;
		$editable_root_ids = [];           // root note IDs on editable posts
		$editable_post_ids = [];

		foreach ( $all_roots as $root ) {
			$post_id = (int) $root->comment_post_ID;
			if ( ! isset( $editable[ $post_id ] ) ) {
				$editable[ $post_id ] = user_can( $viewer_id, 'edit_post', $post_id );
			}
			if ( ! $editable[ $post_id ] ) {
				continue;
			}
			$editable_post_ids[ $post_id ] = true;

			$is_resolved = '1' === $root->comment_approved;
			if ( $is_resolved ) {
				if ( $root->comment_date_gmt >= $week_ago ) {
					++$resolved_week;
				}
				continue;
			}

			++$open_notes;
			$posts_with_open[ $post_id ]       = true;
			$editable_root_ids[]               = (int) $root->comment_ID;
		}

		$counts = [
			'open_notes'         => $open_notes,
			'posts_with_open'    => count( $posts_with_open ),
			'resolved_this_week' => $resolved_week,
		];

		// Pick the N most recent open roots. The $all_roots list is already
		// sorted DESC; preserve that order by iterating it again instead of
		// slicing from $editable_root_ids (which lost its sort guarantee).
		$threads = [];
		foreach ( $all_roots as $root ) {
			if ( count( $threads ) >= $limit ) {
				break;
			}
			$post_id = (int) $root->comment_post_ID;
			if ( ! ( $editable[ $post_id ] ?? false ) ) {
				continue;
			}
			if ( '1' === $root->comment_approved ) {
				continue;
			}
			$threads[] = self::hydrate_thread( $root );
		}

		return [
			'counts'  => $counts,
			'threads' => $threads,
		];
	}

	/**
	 * Attach reply count + flattened reactions to a root note.
	 *
	 * Does one query per thread for replies+reactions. Acceptable on a
	 * widget capped at 5 threads; if we ever lift the cap, batch this with
	 * a single WP_Comment_Query like the REST controller does.
	 *
	 * @return array{
	 *     note: WP_Comment,
	 *     post_id: int,
	 *     post_title: string,
	 *     reply_count: int,
	 *     reactions: array<string, int>
	 * }
	 */
	private static function hydrate_thread( WP_Comment $root ): array {
		$post_id    = (int) $root->comment_post_ID;
		$post_title = (string) get_the_title( $post_id );

		$related = ( new WP_Comment_Query() )->query(
			[
				'type__in'      => [ 'note', 'reaction' ],
				'parent'        => (int) $root->comment_ID,
				'status'        => 'any',
				'number'        => 0,
				'no_found_rows' => true,
			]
		);

		$reply_count = 0;
		$reactions   = [];
		$allowed     = gt_notes_dashboard_reaction_keys();

		foreach ( $related as $r ) {
			if ( 'note' === $r->comment_type ) {
				++$reply_count;
				continue;
			}
			if ( 'reaction' !== $r->comment_type || '1' !== $r->comment_approved ) {
				continue;
			}
			$key = (string) $r->comment_content;
			if ( ! in_array( $key, $allowed, true ) ) {
				continue;
			}
			$reactions[ $key ] = ( $reactions[ $key ] ?? 0 ) + 1;
		}

		return [
			'note'        => $root,
			'post_id'     => $post_id,
			'post_title'  => $post_title,
			'reply_count' => $reply_count,
			'reactions'   => $reactions,
		];
	}

	/**
	 * @return array{
	 *     counts: array{open_notes:int, posts_with_open:int, resolved_this_week:int},
	 *     threads: array<int, mixed>
	 * }
	 */
	private static function empty_summary(): array {
		return [
			'counts'  => [
				'open_notes'         => 0,
				'posts_with_open'    => 0,
				'resolved_this_week' => 0,
			],
			'threads' => [],
		];
	}
}
