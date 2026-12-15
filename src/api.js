/**
 * REST transport.
 *
 * Reads the localized blob dropped by Admin_Screen::enqueue_assets(). No
 * hardcoded URLs — rest_url() respects pretty-permalinks, multisite path
 * prefixes, and the site's REST base.
 */

import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

const BLOB = window.GT_NOTES_DASHBOARD ?? {};

// Set the nonce on every request so edit_posts / edit_comment cap checks work
// from the admin page.
if ( BLOB.restNonce ) {
	apiFetch.use( apiFetch.createNonceMiddleware( BLOB.restNonce ) );
}
if ( BLOB.restRoot ) {
	apiFetch.use( apiFetch.createRootURLMiddleware( BLOB.restRoot ) );
}

export const NAMESPACE = BLOB.restNamespace ?? 'notes-dashboard/v1';

/**
 * Fetch the dashboard posts page.
 *
 * @param {Object} params
 * @return {Promise<{posts: Array, total: number, page: number, per_page: number}>} The posts page.
 */
export async function fetchPosts( params = {} ) {
	const query = { page: 1, per_page: 20, ...params };
	return apiFetch( {
		path: addQueryArgs( `/${ NAMESPACE }/posts`, query ),
	} );
}

export const CONFIG = BLOB;

/**
 * Phase 5 writes.
 *
 * We deliberately use core's `/wp/v2/comments` endpoints rather than custom
 * routes: core already enforces one-reaction-per-user-per-note, the
 * attachment-to-same-post rule, resolved/trashed guards, and maps the REST
 * `status` param onto the root note's comment_approved state. See SPEC.md §3.
 */

/**
 * Add a reaction to a note.
 *
 * @param {number} postId Post the note belongs to.
 * @param {number} noteId Root/reply note comment ID.
 * @param {string} hexKey Reaction hex code-point key (e.g. '2764').
 * @return {Promise<Object>} The created reaction comment.
 */
export async function addReaction( postId, noteId, hexKey ) {
	return apiFetch( {
		path: '/wp/v2/comments',
		method: 'POST',
		data: {
			post: postId,
			parent: noteId,
			type: 'reaction',
			content: hexKey,
		},
	} );
}

/**
 * Remove one of the viewer's own reactions.
 *
 * @param {number} reactionId Reaction comment ID (from reactions[key].mine_id).
 * @return {Promise<Object>} The deleted reaction comment.
 */
export async function removeReaction( reactionId ) {
	return apiFetch( {
		path: `/wp/v2/comments/${ reactionId }?force=true`,
		method: 'DELETE',
	} );
}

/**
 * Reply to a note. Core attaches the reply to the thread root.
 *
 * @param {number} postId  Post the note belongs to.
 * @param {number} rootId  Root note comment ID.
 * @param {string} content Reply body.
 * @return {Promise<Object>} The created note comment.
 */
export async function addReply( postId, rootId, content ) {
	return apiFetch( {
		path: '/wp/v2/comments',
		method: 'POST',
		data: {
			post: postId,
			parent: rootId,
			type: 'note',
			content,
		},
	} );
}

/**
 * Resolve or reopen a thread. A note's resolution lives in the root comment's
 * approval state: `comment_approved` '1' is resolved, '0' is open. Core's
 * comments controller maps the REST `status` param onto that via
 * wp_set_comment_status(), so resolving is `approved` and reopening is `hold`.
 *
 * @param {number}                rootId Root note comment ID.
 * @param {('resolved'|'reopen')} status Transition.
 * @return {Promise<Object>} The updated note comment.
 */
export async function setNoteStatus( rootId, status ) {
	return apiFetch( {
		path: `/wp/v2/comments/${ rootId }`,
		method: 'POST',
		data: {
			status: 'resolved' === status ? 'approved' : 'hold',
		},
	} );
}
