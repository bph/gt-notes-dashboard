<?php
/**
 * Tests for GET /notes-dashboard/v1/posts.
 *
 * Covers the matrix called out in SPEC.md §3: permissions, grouping by block
 * in document order with an "Unattached" trailing bucket, open/resolved
 * filtering via thread-root walking, reaction summary flattening (with the
 * current user's "mine" flag), and a sanity check that the whole page of
 * posts is built from a single notes/reactions query (no N+1).
 */

declare( strict_types=1 );

use GT\NotesDashboard\Rest_Posts_Controller;

class Test_Rest_Posts_Controller extends WP_UnitTestCase {

	private const ROUTE = '/notes-dashboard/v1/posts';

	public function set_up(): void {
		parent::set_up();
		do_action( 'rest_api_init' );
	}

	// ---------------------------------------------------------------
	// Registration + permissions
	// ---------------------------------------------------------------

	public function test_route_is_registered(): void {
		$routes = rest_get_server()->get_routes();
		$this->assertArrayHasKey( self::ROUTE, $routes );
	}

	public function test_anonymous_is_unauthorized(): void {
		wp_set_current_user( 0 );
		$response = rest_do_request( new WP_REST_Request( 'GET', self::ROUTE ) );
		$this->assertSame( 401, $response->get_status() );
	}

	public function test_subscriber_is_forbidden(): void {
		$subscriber = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		wp_set_current_user( $subscriber );

		$response = rest_do_request( new WP_REST_Request( 'GET', self::ROUTE ) );
		$this->assertSame( 403, $response->get_status() );
	}

	public function test_editor_without_notes_gets_empty_list(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'editor' ] ) );

		$response = rest_do_request( new WP_REST_Request( 'GET', self::ROUTE ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [], $response->get_data()['posts'] );
		$this->assertSame( 0, $response->get_data()['total'] );
	}

	// ---------------------------------------------------------------
	// Grouping + ordering
	// ---------------------------------------------------------------

	public function test_groups_by_block_in_document_order_with_unattached(): void {
		$editor = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor );

		// Create the post first with placeholder content; swap in real
		// metadata.noteId once we know the note IDs.
		$post_id = self::factory()->post->create(
			[
				'post_author'  => $editor,
				'post_status'  => 'draft',
				'post_title'   => 'Spring collection',
				'post_content' => '',
			]
		);

		$note_a = $this->insert_note( $post_id, $editor, 'Swap the hero image' );
		$note_b = $this->insert_note( $post_id, $editor, 'Shorten the intro' );
		$orphan = $this->insert_note( $post_id, $editor, 'Orphaned note, block gone' );

		wp_update_post(
			[
				'ID'           => $post_id,
				'post_content' => $this->build_content(
					[
						[ 'core/cover', 'Spring is here: meet the new collection.', $note_a ],
						[ 'core/paragraph', 'Our designers spent the winter rethinking every piece.', $note_b ],
					]
				),
			]
		);

		$response = rest_do_request( new WP_REST_Request( 'GET', self::ROUTE ) );
		$this->assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		$this->assertCount( 1, $data['posts'] );

		$groups = $data['posts'][0]['groups'];
		$this->assertCount( 3, $groups, 'Two attached groups + one Unattached group.' );
		$this->assertSame( 'core/cover', $groups[0]['block_name'] );
		$this->assertSame( 'core/paragraph', $groups[1]['block_name'] );
		$this->assertSame( '', $groups[2]['block_name'], 'Unattached group has empty block name.' );
		$this->assertSame( 'Unattached', $groups[2]['block_label'] );

		$this->assertSame( $note_a, $groups[0]['threads'][0]['id'] );
		$this->assertSame( $note_b, $groups[1]['threads'][0]['id'] );
		$this->assertSame( $orphan, $groups[2]['threads'][0]['id'] );
	}

	public function test_note_status_filter_hides_resolved(): void {
		$editor = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor );

		$post_id = self::factory()->post->create(
			[
				'post_author' => $editor,
				'post_status' => 'draft',
			]
		);

		$open     = $this->insert_note( $post_id, $editor, 'Still open' );
		$resolved = $this->insert_note( $post_id, $editor, 'Done', '1' );

		wp_update_post(
			[
				'ID'           => $post_id,
				'post_content' => $this->build_content(
					[
						[ 'core/paragraph', 'First', $open ],
						[ 'core/paragraph', 'Second', $resolved ],
					]
				),
			]
		);

		// Default: open.
		$open_response = rest_do_request( new WP_REST_Request( 'GET', self::ROUTE ) );
		$this->assertSame( 1, count( $open_response->get_data()['posts'][0]['groups'] ) );
		$this->assertSame( $open, $open_response->get_data()['posts'][0]['groups'][0]['threads'][0]['id'] );

		// Resolved only.
		$req = new WP_REST_Request( 'GET', self::ROUTE );
		$req->set_param( 'note_status', 'resolved' );
		$res = rest_do_request( $req );
		$this->assertSame( 1, count( $res->get_data()['posts'][0]['groups'] ) );
		$this->assertSame( $resolved, $res->get_data()['posts'][0]['groups'][0]['threads'][0]['id'] );

		// Counts always reflect both states regardless of filter.
		$this->assertSame( [ 'open' => 1, 'resolved' => 1, 'reactions' => 0 ], $res->get_data()['posts'][0]['counts'] );
	}

	public function test_thread_root_resolved_hides_replies(): void {
		// Replies inherit their root's resolved state via comment_parent.
		$editor = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor );

		$post_id = self::factory()->post->create(
			[ 'post_author' => $editor, 'post_status' => 'draft' ]
		);

		$root  = $this->insert_note( $post_id, $editor, 'Root', '1' ); // resolved
		$reply = $this->insert_note( $post_id, $editor, 'Reply', '0', $root );

		wp_update_post(
			[
				'ID'           => $post_id,
				'post_content' => $this->build_content( [ [ 'core/paragraph', 'Hi', $root ] ] ),
			]
		);

		// Default (open) should hide the resolved thread entirely.
		$res = rest_do_request( new WP_REST_Request( 'GET', self::ROUTE ) );
		$this->assertSame( [], $res->get_data()['posts'] );
	}

	// ---------------------------------------------------------------
	// Reactions
	// ---------------------------------------------------------------

	public function test_reaction_summary_flattens_per_note_with_mine_flag(): void {
		$editor = self::factory()->user->create( [ 'role' => 'editor' ] );
		$other  = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor );

		$post_id = self::factory()->post->create(
			[ 'post_author' => $editor, 'post_status' => 'draft' ]
		);
		$note_id = $this->insert_note( $post_id, $editor, 'React to me' );

		// Viewer reacts with ❤️; another editor reacts with ❤️ and 🚀.
		$my_reaction_id = $this->insert_reaction( $post_id, $note_id, $editor, '2764' );
		$this->insert_reaction( $post_id, $note_id, $other, '2764' );
		$this->insert_reaction( $post_id, $note_id, $other, '1f680' );
		// A junk reaction content that isn't in the allowed set — must be dropped.
		$this->insert_reaction( $post_id, $note_id, $other, 'ffff' );

		wp_update_post(
			[
				'ID'           => $post_id,
				'post_content' => $this->build_content( [ [ 'core/paragraph', 'Hi', $note_id ] ] ),
			]
		);

		$res  = rest_do_request( new WP_REST_Request( 'GET', self::ROUTE ) );
		$data = $res->get_data();
		$this->assertSame( 200, $res->get_status() );

		$reactions = $data['posts'][0]['groups'][0]['threads'][0]['reactions'];
		$this->assertArrayHasKey( '2764', $reactions );
		$this->assertSame( 2, $reactions['2764']['count'] );
		$this->assertTrue( $reactions['2764']['mine'] );
		// mine_id must point at the viewer's own reaction so the client can unreact.
		$this->assertSame( $my_reaction_id, (int) $reactions['2764']['mine_id'] );
		$this->assertSame( 1, $reactions['1f680']['count'] );
		$this->assertFalse( $reactions['1f680']['mine'] );
		$this->assertSame( 0, $reactions['1f680']['mine_id'] );
		$this->assertArrayNotHasKey( 'ffff', $reactions, 'Reactions outside the allowed set must be ignored.' );
		$this->assertSame( 3, $data['posts'][0]['counts']['reactions'] );
	}

	// ---------------------------------------------------------------
	// No N+1
	// ---------------------------------------------------------------

	public function test_single_notes_query_covers_whole_page(): void {
		$editor = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor );

		// Three posts, each with a note. Expect one comments query for the
		// whole page, not one per post.
		for ( $i = 0; $i < 3; $i++ ) {
			$pid  = self::factory()->post->create(
				[ 'post_author' => $editor, 'post_status' => 'draft' ]
			);
			$note = $this->insert_note( $pid, $editor, "Note $i" );
			wp_update_post(
				[
					'ID'           => $pid,
					'post_content' => $this->build_content( [ [ 'core/paragraph', "Hi $i", $note ] ] ),
				]
			);
		}

		$before = $this->count_queries_matching( '%FROM%wp_comments%type%' );
		rest_do_request( new WP_REST_Request( 'GET', self::ROUTE ) );
		$after = $this->count_queries_matching( '%FROM%wp_comments%type%' );

		// Expect two comments queries total for the request:
		// one for candidate_post_ids() (notes only), one for Notes_Query (notes + reactions).
		$this->assertLessThanOrEqual(
			$before + 2,
			$after,
			'Expected at most two wp_comments queries per dashboard request; saw more (N+1 regression).'
		);
	}

	// ---------------------------------------------------------------
	// Helpers
	// ---------------------------------------------------------------

	private function insert_note( int $post_id, int $user_id, string $content, string $approved = '0', int $parent = 0 ): int {
		return (int) wp_insert_comment(
			[
				'comment_post_ID'  => $post_id,
				'comment_type'     => 'note',
				'comment_content'  => $content,
				'user_id'          => $user_id,
				'comment_approved' => $approved,
				'comment_parent'   => $parent,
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

	/**
	 * @param array<int, array{0:string, 1:string, 2:int}> $blocks Tuples of [block_name, inner_text, note_id].
	 */
	private function build_content( array $blocks ): string {
		$out = '';
		foreach ( $blocks as [$name, $text, $note_id] ) {
			$attrs = wp_json_encode( [ 'metadata' => [ 'noteId' => [ (int) $note_id ] ] ] );
			$out  .= "<!-- wp:{$name} {$attrs} --><p>{$text}</p><!-- /wp:{$name} -->\n";
		}
		return $out;
	}

	private function count_queries_matching( string $like ): int {
		global $wpdb;
		if ( ! defined( 'SAVEQUERIES' ) || ! SAVEQUERIES ) {
			$this->markTestSkipped( 'SAVEQUERIES must be enabled to count queries.' );
		}
		$count = 0;
		$regex = '/' . str_replace( [ '%', '_' ], [ '.*', '.' ], preg_quote( $like, '/' ) ) . '/i';
		foreach ( (array) $wpdb->queries as $q ) {
			if ( preg_match( $regex, (string) $q[0] ) ) {
				++$count;
			}
		}
		return $count;
	}
}
