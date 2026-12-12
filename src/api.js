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
 * @returns {Promise<{posts: Array, total: number, page: number, per_page: number}>}
 */
export async function fetchPosts( params = {} ) {
	const query = { page: 1, per_page: 20, ...params };
	return apiFetch( {
		path: addQueryArgs( `/${ NAMESPACE }/posts`, query ),
	} );
}

export const CONFIG = BLOB;
