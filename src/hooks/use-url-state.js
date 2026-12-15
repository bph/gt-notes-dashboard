/**
 * Shallow URL state sync for the Notes screen.
 *
 * Keeps ?post=123 (selection) and filter params in the location bar so an
 * editor can bookmark / Slack-share a filtered view of their notes. Uses
 * pushState and listens for popstate so browser back/forward works.
 */

import { useCallback, useEffect, useState } from '@wordpress/element';

function readFromUrl() {
	const params = new URLSearchParams( window.location.search );
	const out = {};
	for ( const [ k, v ] of params.entries() ) {
		out[ k ] = v;
	}
	return out;
}

const ADMIN_KEYS = new Set( [ 'page' ] );

/**
 * Returns [urlState, setUrlState] where urlState is a plain object of the
 * query params (sans the admin 'page' key). Writing replaces those keys and
 * pushes to history; ADMIN_KEYS are preserved so we don't drop the page slug.
 */
export function useUrlState() {
	const [ state, setState ] = useState( () => {
		const all = readFromUrl();
		const out = {};
		for ( const k of Object.keys( all ) ) {
			if ( ! ADMIN_KEYS.has( k ) ) {
				out[ k ] = all[ k ];
			}
		}
		return out;
	} );

	useEffect( () => {
		const onPop = () => {
			const all = readFromUrl();
			const out = {};
			for ( const k of Object.keys( all ) ) {
				if ( ! ADMIN_KEYS.has( k ) ) {
					out[ k ] = all[ k ];
				}
			}
			setState( out );
		};
		window.addEventListener( 'popstate', onPop );
		return () => window.removeEventListener( 'popstate', onPop );
	}, [] );

	const update = useCallback( ( patch ) => {
		setState( ( prev ) => {
			const next = { ...prev };
			for ( const [ k, v ] of Object.entries( patch ) ) {
				if ( v === null || v === undefined || v === '' ) {
					delete next[ k ];
				} else {
					next[ k ] = String( v );
				}
			}
			// Rebuild full query string keeping admin keys.
			const all = readFromUrl();
			const merged = new URLSearchParams();
			for ( const k of Object.keys( all ) ) {
				if ( ADMIN_KEYS.has( k ) ) {
					merged.set( k, all[ k ] );
				}
			}
			for ( const [ k, v ] of Object.entries( next ) ) {
				merged.set( k, v );
			}
			const search = merged.toString();
			const newUrl =
				window.location.pathname + ( search ? `?${ search }` : '' );
			window.history.pushState( {}, '', newUrl );
			return next;
		} );
	}, [] );

	return [ state, update ];
}
