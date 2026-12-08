<?php
/**
 * Reaction emoji map — single source of truth on the PHP side.
 *
 * Mirrored in src/reactions.js. Phase 1 verifies the authoritative list against
 * core; until then this is the PR-stated set.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical reaction map for v0.1.
 *
 * Keys are the stored comment_content slug (lowercase hex codepoint). Values
 * are character + a11y label. Phase 1 reconciles this with core's
 * get_note_reaction_keys() output.
 *
 * @return array<string, array{char: string, label: string}>
 */
function gt_notes_dashboard_reactions(): array {
	return [
		'2764'  => [ 'char' => '❤️', 'label' => __( 'Love', 'gt-notes-dashboard' ) ],
		'1f389' => [ 'char' => '🎉', 'label' => __( 'Celebrate', 'gt-notes-dashboard' ) ],
		'1f604' => [ 'char' => '😄', 'label' => __( 'Smile', 'gt-notes-dashboard' ) ],
		'1f440' => [ 'char' => '👀', 'label' => __( 'Eyes on this', 'gt-notes-dashboard' ) ],
		'1f680' => [ 'char' => '🚀', 'label' => __( 'Ship it', 'gt-notes-dashboard' ) ],
	];
}
