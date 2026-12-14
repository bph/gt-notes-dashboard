<?php
/**
 * Tests for Dashboard_Query::summary() — the aggregate + top-N feed used by
 * the wp-admin Dashboard widget.
 *
 * Mirrors the cap/perm matrix of the REST controller tests but exercises the
 * dashboard-specific counts (resolved-this-week, posts-with-open) and the
 * N-thread cap.
 */

declare( strict_types=1 );

use GT\NotesDashboard\Dashboard_Query;

class Test_Dashboard_Query extends WP_UnitTestCase {

	public function test_subscriber_sees_empty_summary(): void {
		$subscriber = self::factory()->user->create( [ 'role' => 'subscriber' ] );

		$data = Dashboard_Query::summary( $subscriber );

		$this->assertSame(
			[
				'open_notes'         => 0,
				'posts_with_open'    => 0,
				'resolved_this_week' => 0,
			],
			$data['counts']
		);
		$this->assertSame( [], $data['threads'] );
	}

	public function test_counts_aggregate_across_editable_posts(): void {
		$editor = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor );

		[ $post_a, $post_b ] = [
			self::factory()->post->create( [ 'post_author' => $editor, 'post_status' => 'draft' ] ),
			self::factory()->post->create( [ 'post_author' => $editor, 'post_status' => 'draft' ] ),
		];

		$this->insert_note( $post_a, $editor, 'Open A' );
		$this->insert_note( $post_a, $editor, 'Open A2' );
		$this->insert_note( $post_b, $editor, 'Open B' );
		$this->insert_note( $post_b, $editor, 'Resolved recent', '1', '-2 days' );
		$this->insert_note( $post_b, $editor, 'Resolved old', '1', '-30 days' );

		$data = Dashboard_Query::summary( $editor );

		$this->assertSame( 3, $data['counts']['open_notes'] );
		$this->assertSame( 2, $data['counts']['posts_with_open'] );
		$this->assertSame( 1, $data['counts']['resolved_this_week'] );
	}

	public function test_threads_are_capped_and_sorted_most_recent_first(): void {
		$editor = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor );

		$post_id = self::factory()->post->create( [ 'post_author' => $editor, 'post_status' => 'draft' ] );

		// Insert 7 notes staggered in time. Dashboard limit is 5.
		$ids = [];
		for ( $i = 0; $i < 7; $i++ ) {
			$ids[] = $this->insert_note( $post_id, $editor, "Note $i", '0', sprintf( '-%d minutes', ( $i + 1 ) * 10 ) );
		}

		$data = Dashboard_Query::summary( $editor, 5 );

		$this->assertCount( 5, $data['threads'] );
		// Most recent first: Note 0 (-10 min) should lead.
		$this->assertSame( $ids[0], (int) $data['threads'][0]['note']->comment_ID );
		$this->assertSame( $ids[4], (int) $data['threads'][4]['note']->comment_ID );
	}

	public function test_threads_exclude_posts_the_viewer_cannot_edit(): void {
		$other = self::factory()->user->create( [ 'role' => 'editor' ] );
		$me    = self::factory()->user->create( [ 'role' => 'author' ] );
		wp_set_current_user( $me );

		// Author can edit own posts only.
		$mine   = self::factory()->post->create( [ 'post_author' => $me, 'post_status' => 'draft' ] );
		$theirs = self::factory()->post->create( [ 'post_author' => $other, 'post_status' => 'draft' ] );

		$mine_note   = $this->insert_note( $mine, $me, 'Mine' );
		$this->insert_note( $theirs, $other, 'Theirs' );

		$data = Dashboard_Query::summary( $me );

		$this->assertSame( 1, $data['counts']['open_notes'] );
		$this->assertCount( 1, $data['threads'] );
		$this->assertSame( $mine_note, (int) $data['threads'][0]['note']->comment_ID );
	}

	public function test_reply_count_and_reactions_are_hydrated(): void {
		$editor = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor );

		$post_id = self::factory()->post->create( [ 'post_author' => $editor, 'post_status' => 'draft' ] );
		$root    = $this->insert_note( $post_id, $editor, 'Root' );

		$this->insert_note( $post_id, $editor, 'Reply 1', '0', 'now', $root );
		$this->insert_note( $post_id, $editor, 'Reply 2', '0', 'now', $root );

		// One ❤️, one 🚀, one junk key (must be dropped).
		$this->insert_reaction( $post_id, $root, $editor, '2764' );
		$this->insert_reaction( $post_id, $root, $editor, '1f680' );
		$this->insert_reaction( $post_id, $root, $editor, 'deadbeef' );

		$data   = Dashboard_Query::summary( $editor );
		$thread = $data['threads'][0];

		$this->assertSame( 2, $thread['reply_count'] );
		$this->assertSame( [ '2764' => 1, '1f680' => 1 ], $thread['reactions'] );
	}

	// -----------------------------------------------------------------
	// Helpers
	// -----------------------------------------------------------------

	private function insert_note(
		int $post_id,
		int $user_id,
		string $body,
		string $approved = '0',
		string $when = 'now',
		int $parent = 0
	): int {
		$ts = gmdate( 'Y-m-d H:i:s', strtotime( $when ) );
		return (int) wp_insert_comment(
			[
				'comment_post_ID'  => $post_id,
				'comment_type'     => 'note',
				'comment_content'  => $body,
				'user_id'          => $user_id,
				'comment_approved' => $approved,
				'comment_parent'   => $parent,
				'comment_date'     => $ts,
				'comment_date_gmt' => $ts,
			]
		);
	}

	private function insert_reaction( int $post_id, int $note_id, int $user_id, string $hex_key ): int {
		return (int) wp_insert_comment(
			[
				'comment_post_ID'  => $post_id,
				'comment_type'     => 'reaction',
				'comment_content'  => $hex_key,
				'user_id'          => $user_id,
				'comment_approved' => '1',
				'comment_parent'   => $note_id,
			]
		);
	}
}
