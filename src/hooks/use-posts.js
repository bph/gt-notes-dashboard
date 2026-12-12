/**
 * Posts fetch hook.
 *
 * Owns the request lifecycle (loading, error, data) and re-fetches when any
 * filter changes. Kept deliberately simple — one page at a time, no infinite
 * scroll, no optimistic writes (phase 5 will add that).
 */

import { useEffect, useRef, useState } from '@wordpress/element';
import { fetchPosts } from '../api';

export function usePosts( filters ) {
	const [ state, setState ] = useState( {
		loading: true,
		error: null,
		data: null,
	} );
	const reqRef = useRef( 0 );

	useEffect( () => {
		const myReq = ++reqRef.current;
		setState( ( s ) => ( { ...s, loading: true, error: null } ) );

		fetchPosts( filters )
			.then( ( data ) => {
				if ( myReq !== reqRef.current ) {
					return; // stale response, ignore
				}
				setState( { loading: false, error: null, data } );
			} )
			.catch( ( err ) => {
				if ( myReq !== reqRef.current ) {
					return;
				}
				setState( {
					loading: false,
					error: err?.message ?? String( err ),
					data: null,
				} );
			} );
	}, [ JSON.stringify( filters ) ] ); // eslint-disable-line react-hooks/exhaustive-deps

	return state;
}
