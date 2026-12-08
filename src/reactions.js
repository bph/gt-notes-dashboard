/**
 * Reaction emoji map — mirror of includes/reactions.php.
 *
 * Keys are the stored comment_content slug (lowercase hex codepoint).
 * Phase 1 verifies the authoritative list against core's PHP allowlist.
 */

import { __ } from '@wordpress/i18n';

export const REACTIONS = {
	'2764':  { char: '❤️', label: __( 'Love',        'gt-notes-dashboard' ) },
	'1f389': { char: '🎉', label: __( 'Celebrate',   'gt-notes-dashboard' ) },
	'1f604': { char: '😄', label: __( 'Smile',       'gt-notes-dashboard' ) },
	'1f440': { char: '👀', label: __( 'Eyes on this','gt-notes-dashboard' ) },
	'1f680': { char: '🚀', label: __( 'Ship it',     'gt-notes-dashboard' ) },
};
