<?php
/**
 * wp-env mu-plugin that seeds editorial content so the Notes screen has
 * something realistic to render for manual testing.
 *
 * Mounted via .wp-env.json. Trigger with:
 *   http://localhost:8888/wp-admin/?gt_notes_dashboard_seed=1
 *
 * Idempotent: delete all prior seed content first (looks at the meta key
 * _gt_notes_dashboard_seed=1), then rebuild. Safe to re-run.
 */

declare( strict_types=1 );

add_action(
	'admin_init',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! isset( $_GET['gt_notes_dashboard_seed'] ) ) {
			return;
		}

		gt_notes_dashboard_seed();

		wp_safe_redirect( admin_url( 'admin.php?page=gt-notes-dashboard' ) );
		exit;
	}
);

function gt_notes_dashboard_seed(): void {
	// Clear previous seed posts (and cascade their notes + reactions).
	$prior = get_posts(
		[
			'post_type'      => 'any',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'meta_key'       => '_gt_notes_dashboard_seed',
			'meta_value'     => '1',
			'fields'         => 'ids',
		]
	);
	foreach ( $prior as $pid ) {
		wp_delete_post( $pid, true );
	}

	// Ensure we have a cast of users with distinct names.
	$cast = [
		'maya'  => [ 'Maya Chen', 'editor' ],
		'jonas' => [ 'Jonas Weber', 'editor' ],
		'priya' => [ 'Priya Nair', 'editor' ],
		'sam'   => [ 'Sam Okafor', 'editor' ],
		'lena'  => [ 'Lena Fischer', 'editor' ],
	];
	$users = [];
	foreach ( $cast as $login => [ $name, $role ] ) {
		$u = get_user_by( 'login', $login );
		if ( ! $u ) {
			$id = wp_insert_user(
				[
					'user_login'   => $login,
					'user_email'   => $login . '@example.test',
					'user_pass'    => wp_generate_password( 20 ),
					'display_name' => $name,
					'role'         => $role,
				]
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			$u = get_userdata( $id );
		}
		$users[ $login ] = (int) $u->ID;
	}

	$admin_id = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ids' ] )[0] ?? 1;

	// --- Post 1: Spring Collection Launch (draft) ----------------------
	$spring_id = wp_insert_post(
		[
			'post_title'   => 'Spring Collection Launch',
			'post_status'  => 'draft',
			'post_author'  => $users['maya'] ?? $admin_id,
			'post_content' => '', // filled after note IDs exist
		]
	);
	update_post_meta( $spring_id, '_gt_notes_dashboard_seed', '1' );
	gt_notes_dashboard_seed_set_modified( $spring_id, '-12 minutes' );

	$spring_note_a = gt_notes_dashboard_seed_note( $spring_id, $users['maya'], gt_notes_dashboard_seed_mention( $users['jonas'] ) . ' can we swap this hero image for one from the spring shoot? This one feels dated.', '-12 minutes' );
	gt_notes_dashboard_seed_note( $spring_id, $users['jonas'], 'Good call. I\'ll pull it from the media library this afternoon.', '-8 minutes', $spring_note_a );
	gt_notes_dashboard_seed_note( $spring_id, $users['maya'], 'Thanks! Please use the landscape crop.', '-5 minutes', $spring_note_a );
	foreach ( [ [ 'maya', '2764', '-11 minutes' ], [ 'jonas', '2764', '-10 minutes' ], [ 'priya', '1f440', '-9 minutes' ], [ 'priya', '1f44d', '-7 minutes' ] ] as [$u,$key,$when] ) {
		gt_notes_dashboard_seed_reaction( $spring_id, $spring_note_a, $users[ $u ], $key, $when );
	}

	$spring_note_b = gt_notes_dashboard_seed_note( $spring_id, $users['priya'], 'Could we shorten this to two sentences?', '-40 minutes' );
	gt_notes_dashboard_seed_note( $spring_id, $users['jonas'], '<span class="wp-note-mention user-' . $admin_id . '">@admin</span> can you give this a final copy pass before we publish?', '-35 minutes', $spring_note_b );
	gt_notes_dashboard_seed_reaction( $spring_id, $spring_note_b, $users['maya'], '2764', '-38 minutes' );
	gt_notes_dashboard_seed_reaction( $spring_id, $spring_note_b, $users['priya'], '1f440', '-39 minutes' );

	// Resolved note: a prior thread that was closed out.
	$spring_resolved = gt_notes_dashboard_seed_note( $spring_id, $users['jonas'], 'Typo in subhead — fixed in the last revision.', '-3 hours', 0, true );

	wp_update_post(
		[
			'ID'           => $spring_id,
			'post_content' => gt_notes_dashboard_seed_content(
				[
					// NOTE: core/cover was in the seed originally to match the
					// mockup, but a noted cover triggers the editor validator
					// unless the inner paragraph also carries matching inline
					// <mark data-id=…> markers that core's notes feature
					// expects. Using core/heading for the hero line avoids
					// that round-trip problem; the dashboard still shows a
					// distinct block-label chip ("Heading").
					[ 'core/heading',   'Spring is here: meet the new collection.', [ $spring_note_a ] ],
					[ 'core/paragraph', 'Previous subhead (now resolved).',          [ $spring_resolved ] ],
					[ 'core/paragraph', 'Our designers spent the winter rethinking every piece…', [ $spring_note_b ] ],
				]
			),
		]
	);

	// --- Post 2: Pricing Update for 2027 (pending) ----------------------
	$pricing_id = wp_insert_post(
		[
			'post_title'   => 'Pricing Update for 2027',
			'post_status'  => 'pending',
			'post_author'  => $users['priya'] ?? $admin_id,
			'post_content' => '',
		]
	);
	update_post_meta( $pricing_id, '_gt_notes_dashboard_seed', '1' );
	gt_notes_dashboard_seed_set_modified( $pricing_id, '-1 hour' );

	$pn_a = gt_notes_dashboard_seed_note( $pricing_id, $users['priya'], 'Numbers in row 3 need legal review.', '-1 hour' );
	gt_notes_dashboard_seed_note( $pricing_id, $users['jonas'], 'Flagging legal now. <span class="wp-note-mention user-' . $admin_id . '">@admin</span> please confirm the Q3 figure once legal signs off.', '-55 minutes', $pn_a );
	foreach ( [ 'priya' => '2764', 'sam' => '1f440', 'jonas' => '1f44d' ] as $u => $k ) {
		gt_notes_dashboard_seed_reaction( $pricing_id, $pn_a, $users[ $u ], $k, '-50 minutes' );
	}

	$pn_b = gt_notes_dashboard_seed_note( $pricing_id, $users['sam'], 'Add a footnote about billing cycle changes.', '-45 minutes' );
	gt_notes_dashboard_seed_reaction( $pricing_id, $pn_b, $users['priya'], '2795', '-44 minutes' );
	gt_notes_dashboard_seed_reaction( $pricing_id, $pn_b, $users['jonas'], '2795', '-43 minutes' );
	gt_notes_dashboard_seed_reaction( $pricing_id, $pn_b, $users['maya'], '2764', '-42 minutes' );

	wp_update_post(
		[
			'ID'           => $pricing_id,
			'post_content' => gt_notes_dashboard_seed_content(
				[
					[ 'core/paragraph', 'Effective January 1, 2027 our pricing changes as follows…', [ $pn_a ] ],
					[ 'core/table',     'Tier A / Tier B / Tier C pricing table.',                  [ $pn_b ] ],
				]
			),
		]
	);

	// --- Post 3: December Newsletter (scheduled) -----------------------
	$news_id = wp_insert_post(
		[
			'post_title'   => 'December Newsletter',
			'post_status'  => 'future',
			'post_date'    => gmdate( 'Y-m-d H:i:s', strtotime( '+5 days' ) ),
			'post_date_gmt'=> gmdate( 'Y-m-d H:i:s', strtotime( '+5 days' ) ),
			'post_author'  => $users['sam'] ?? $admin_id,
			'post_content' => '',
		]
	);
	update_post_meta( $news_id, '_gt_notes_dashboard_seed', '1' );
	gt_notes_dashboard_seed_set_modified( $news_id, '-3 hours' );

	$nn = gt_notes_dashboard_seed_note( $news_id, $users['sam'], 'Needs a stronger opening headline.', '-3 hours' );
	gt_notes_dashboard_seed_reaction( $news_id, $nn, $users['sam'], '1f440', '-2 hours' );
		gt_notes_dashboard_seed_note( $news_id, $users['sam'], gt_notes_dashboard_seed_mention( $users['maya'] ) . ' can you draft an alternative?', '-150 minutes', $nn );

	wp_update_post(
		[
			'ID'           => $news_id,
			'post_content' => gt_notes_dashboard_seed_content(
				[
					[ 'core/heading',   'Welcome to the December edition',  [ $nn ] ],
				]
			),
		]
	);

	// --- Post 4: Contributor Day Recap (published) ---------------------
	$recap_id = wp_insert_post(
		[
			'post_title'   => 'Contributor Day Recap',
			'post_status'  => 'publish',
			'post_author'  => $users['lena'] ?? $admin_id,
			'post_content' => '',
		]
	);
	update_post_meta( $recap_id, '_gt_notes_dashboard_seed', '1' );
	gt_notes_dashboard_seed_set_modified( $recap_id, '-1 day' );

	$rn = gt_notes_dashboard_seed_note( $recap_id, $users['lena'], 'Attendee count was higher — update the number. ' . gt_notes_dashboard_seed_mention( $users['jonas'] ) . ' ' . gt_notes_dashboard_seed_mention( $users['priya'] ) . ' please double-check.', '-1 day' );
	foreach ( [ 'lena' => '1f389', 'maya' => '2764', 'jonas' => '1f389', 'priya' => '1f680', 'sam' => '2764', 'lena' => '1f680', 'maya' => '1f440' ] as $u => $k ) {
		gt_notes_dashboard_seed_reaction( $recap_id, $rn, $users[ $u ], $k, '-20 hours' );
	}
	// Pretend one prior thread was resolved yesterday.
	gt_notes_dashboard_seed_note( $recap_id, $users['maya'], 'Spelling fix in para 2 — done.', '-28 hours', 0, true );

	wp_update_post(
		[
			'ID'           => $recap_id,
			'post_content' => gt_notes_dashboard_seed_content(
				[
					[ 'core/paragraph', 'Contributor Day in 2026 saw 423 participants across ten tracks…', [ $rn ] ],
				]
			),
		]
	);
}

function gt_notes_dashboard_seed_set_modified( int $post_id, string $when ): void {
	$ts = gmdate( 'Y-m-d H:i:s', strtotime( $when ) );
	global $wpdb;
	$wpdb->update(
		$wpdb->posts,
		[ 'post_modified' => $ts, 'post_modified_gmt' => $ts ],
		[ 'ID' => $post_id ]
	);
	clean_post_cache( $post_id );
}

/**
 * Build a core mention chip for a user, matching WP's stored format:
 * `<span class="wp-note-mention user-N">@Display Name</span>`.
 */
function gt_notes_dashboard_seed_mention( int $user_id ): string {
	$name = get_userdata( $user_id )->display_name ?? '';
	return sprintf(
		'<span class="wp-note-mention user-%d">@%s</span>',
		$user_id,
		esc_html( $name )
	);
}

function gt_notes_dashboard_seed_note( int $post_id, int $user_id, string $body, string $when = 'now', int $parent = 0, bool $resolved = false ): int {
	$ts = gmdate( 'Y-m-d H:i:s', strtotime( $when ) );
	return (int) wp_insert_comment(
		[
			'comment_post_ID'  => $post_id,
			'comment_type'     => 'note',
			'comment_content'  => $body,
			'user_id'          => $user_id,
			'comment_author'   => wp_get_user_contact_methods() ? ( get_userdata( $user_id )->display_name ?? '' ) : '',
			'comment_approved' => $resolved ? '1' : '0',
			'comment_parent'   => $parent,
			'comment_date'     => $ts,
			'comment_date_gmt' => $ts,
		]
	);
}

function gt_notes_dashboard_seed_reaction( int $post_id, int $note_id, int $user_id, string $hex_key, string $when = 'now' ): int {
	$ts = gmdate( 'Y-m-d H:i:s', strtotime( $when ) );
	return (int) wp_insert_comment(
		[
			'comment_post_ID'  => $post_id,
			'comment_type'     => 'reaction',
			'comment_content'  => $hex_key,
			'user_id'          => $user_id,
			'comment_approved' => '1',
			'comment_parent'   => $note_id,
			'comment_date'     => $ts,
			'comment_date_gmt' => $ts,
		]
	);
}

/**
 * @param array<int, array{0:string,1:string,2:int[]}> $blocks
 */
function gt_notes_dashboard_seed_content( array $blocks ): string {
	$out = '';
	foreach ( $blocks as [$name, $text, $note_ids] ) {
		$out .= gt_notes_dashboard_seed_block( $name, $text, $note_ids );
	}
	return $out;
}

/**
 * Serialize one block in a form the block editor validates.
 *
 * Earlier iteration lazily wrapped every block as <p>text</p>, which only
 * validates for core/paragraph. The editor flagged core/table and core/heading
 * as "Block contains unexpected or invalid content" and offered an empty-
 * block recovery. This helper emits the minimum inner HTML each block type
 * expects. Keep the inner markup in sync with core's block.json save output.
 */
function gt_notes_dashboard_seed_block( string $name, string $text, array $note_ids ): string {
	$attrs = wp_json_encode( [ 'metadata' => [ 'noteId' => array_values( array_map( 'intval', $note_ids ) ) ] ] );
	$esc   = esc_html( $text );

	switch ( $name ) {
		case 'core/heading':
			$inner = "<h2 class=\"wp-block-heading\">{$esc}</h2>";
			break;

		case 'core/table':
			$inner = "<figure class=\"wp-block-table\"><table><tbody><tr><td>{$esc}</td></tr></tbody></table></figure>";
			break;

		case 'core/cover':
			// A cover without an image/colour validates only if dimRatio +
			// overlay classes are present. Inner paragraph is kept minimal
			// (no fontSize / placeholder attrs — those only exist at edit
			// time and break the round-trip validator). The noteId sits on
			// the cover itself, which is what our grouper reads.
			$cover_attrs = wp_json_encode(
				[
					'dimRatio' => 50,
					'metadata' => [ 'noteId' => array_values( array_map( 'intval', $note_ids ) ) ],
				]
			);
			return "<!-- wp:cover {$cover_attrs} -->\n"
				. "<div class=\"wp-block-cover\"><span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim-50 has-background-dim\"></span><div class=\"wp-block-cover__inner-container\"><!-- wp:paragraph {\"align\":\"center\"} -->\n"
				. "<p class=\"has-text-align-center\">{$esc}</p>\n"
				. "<!-- /wp:paragraph --></div></div>\n"
				. "<!-- /wp:cover -->\n\n";

		case 'core/paragraph':
		default:
			$inner = "<p>{$esc}</p>";
	}

	return "<!-- wp:{$name} {$attrs} -->\n{$inner}\n<!-- /wp:{$name} -->\n\n";
}
