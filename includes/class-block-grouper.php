<?php
/**
 * Groups note comments by the block they are attached to.
 *
 * A top-level note is linked from the block via attribute `metadata.noteId`
 * (confirmed by the 6.9 dev note). Notes don't link back to blocks, so we
 * scan parse_blocks() output per post and build a block → notes map.
 *
 * Phase 2 fills in the real grouping logic. This stub documents the shape.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

use WP_Comment;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Block_Grouper {

	/**
	 * @param WP_Post      $post
	 * @param WP_Comment[] $comments Notes + reactions for this post.
	 * @return array<int, array{block_name: string, block_label: string, excerpt: string, threads: array<int, array<string,mixed>>}>
	 */
	public static function group( WP_Post $post, array $comments ): array {
		// TODO(phase-2): parse_blocks( $post->post_content ), walk tree,
		// read $block['attrs']['metadata']['noteId'] (confirmed attribute path).
		// Build map: noteId → block context (name, label, excerpt).
		// Split $comments by comment_type: 'note' (threads) vs 'reaction'
		// (attached to parent via comment_parent). Nest replies by comment_parent.
		// Notes whose block was deleted go into a trailing "Unattached" group.
		unset( $post, $comments );
		return [];
	}
}
