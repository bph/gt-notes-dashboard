/**
 * Posts fetch hook.
 *
 * Owns the request lifecycle (loading, error, data) and re-fetches when any
 * filter changes. Exposes `refetch` to reconcile after a write and `mutate` so
 * callers can apply an optimistic patch to the in-memory data before the
 * network round-trip completes.
 */

import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { fetchPosts } from '../api';

export function usePosts( filters ) {
	const [ state, setState ] = useState( {
		loading: true,
		error: null,
		data: null,
	} );
	const reqRef = useRef( 0 );
	const filtersRef = useRef( filters );
	filtersRef.current = filters;

	const load = useCallback( ( { silent = false } = {} ) => {
		const myReq = ++reqRef.current;
		if ( ! silent ) {
			setState( ( s ) => ( { ...s, loading: true, error: null } ) );
		}

		return fetchPosts( filtersRef.current )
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
	}, [] );

	useEffect( () => {
		load();
	}, [ JSON.stringify( filters ), load ] ); // eslint-disable-line react-hooks/exhaustive-deps

	// Apply an optimistic patch to the current data. `updater` receives the
	// current `data` and must return the next `data` (immutably).
	const mutate = useCallback( ( updater ) => {
		setState( ( s ) => ( { ...s, data: updater( s.data ) } ) );
	}, [] );

	// Quietly re-fetch to reconcile with the server after a write — no loading
	// flash so optimistic UI stays put until fresh data arrives.
	const refetch = useCallback( () => load( { silent: true } ), [ load ] );

	return { ...state, mutate, refetch };
}
