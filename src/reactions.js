/**
 * Reaction emoji map — mirrors includes/reactions.php.
 *
 * Phase 1 established that core's authoritative list lives in the private
 * WP_REST_Comments_Controller::get_note_reaction_keys() method. We ship a
 * hard copy here plus one injected via wp_localize_script (GT_NOTES_DASHBOARD.reactions)
 * so the PHP side stays the source of truth at runtime. The JS fallback is
 * only used if the admin page bootstraps without the localized blob.
 */

import { __ } from '@wordpress/i18n';

export const REACTIONS_FALLBACK = {
	'1f44d': { char: '👍', label: __( 'Thumbs up', 'gt-notes-dashboard' ) },
	'2795':  { char: '➕', label: __( 'Plus', 'gt-notes-dashboard' ) },
	'2764':  { char: '❤️', label: __( 'Love', 'gt-notes-dashboard' ) },
	'1f389': { char: '🎉', label: __( 'Celebrate', 'gt-notes-dashboard' ) },
	'1f604': { char: '😄', label: __( 'Smile', 'gt-notes-dashboard' ) },
	'1f440': { char: '👀', label: __( 'Eyes on this', 'gt-notes-dashboard' ) },
	'1f680': { char: '🚀', label: __( 'Ship it', 'gt-notes-dashboard' ) },
};

export function getReactions() {
	const localized = window.GT_NOTES_DASHBOARD?.reactions;
	if ( localized && typeof localized === 'object' ) {
		return localized;
	}
	return REACTIONS_FALLBACK;
}

export function getReactionKeys() {
	return Object.keys( getReactions() );
}
