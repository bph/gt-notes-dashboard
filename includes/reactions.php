<?php
/**
 * Reaction emoji map — single source of truth on the PHP side.
 *
 * Mirrors the private core list at
 * WP_REST_Comments_Controller::get_note_reaction_keys(). Core stores a
 * reaction's chosen emoji as the lowercase hex code points of the character,
 * padded to four digits, in comment_content. The list below is the 7.2
 * authoritative set verified in phase 1 of the plan.
 *
 * Because core's method is private static, we cannot call it. A PHPUnit drift
 * test uses reflection to read the core method and fail if the two lists
 * diverge in a future WP release.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical reaction map for v0.1.
 *
 * Keys are the hex code-point string stored by core in comment_content. Values
 * carry the rendered character and an accessible label for buttons and alt
 * text. Ordered to match the order in core's get_note_reaction_keys().
 *
 * @return array<string, array{char: string, label: string}>
 */
function gt_notes_dashboard_reactions(): array {
	return [
		'1f44d' => [
			'char'  => '👍',
			'label' => __( 'Thumbs up', 'gt-notes-dashboard' ),
		],
		'2795'  => [
			'char'  => '➕',
			'label' => __( 'Plus', 'gt-notes-dashboard' ),
		],
		'2764'  => [
			'char'  => '❤️',
			'label' => __( 'Love', 'gt-notes-dashboard' ),
		],
		'1f389' => [
			'char'  => '🎉',
			'label' => __( 'Celebrate', 'gt-notes-dashboard' ),
		],
		'1f604' => [
			'char'  => '😄',
			'label' => __( 'Smile', 'gt-notes-dashboard' ),
		],
		'1f440' => [
			'char'  => '👀',
			'label' => __( 'Eyes on this', 'gt-notes-dashboard' ),
		],
		'1f680' => [
			'char'  => '🚀',
			'label' => __( 'Ship it', 'gt-notes-dashboard' ),
		],
	];
}

/**
 * Hex keys only, in canonical order.
 *
 * Explicit strval() cast matters: PHP silently coerces numeric-string array
 * keys to ints (so `'2764' => …` has key int(2764)), which would make
 * strict in_array() against the comment_content column (always a string)
 * silently miss. Keep this list string-typed end to end.
 *
 * @return string[]
 */
function gt_notes_dashboard_reaction_keys(): array {
	return array_map( strval( ... ), array_keys( gt_notes_dashboard_reactions() ) );
}
