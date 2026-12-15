/**
 * Minimal snackbar notice store for transient write feedback (incl. Undo).
 *
 * Not using @wordpress/data's core/notices to keep this screen self-contained
 * and avoid registering a store just for four actions.
 */

import { useCallback, useRef, useState } from '@wordpress/element';

let counter = 0;

export function useNotices() {
	const [ notices, setNotices ] = useState( [] );
	const timers = useRef( {} );

	const remove = useCallback( ( id ) => {
		setNotices( ( list ) => list.filter( ( n ) => n.id !== id ) );
		if ( timers.current[ id ] ) {
			clearTimeout( timers.current[ id ] );
			delete timers.current[ id ];
		}
	}, [] );

	/**
	 * @param {string} content        Message text.
	 * @param {Object} [opts]
	 * @param {Array}  [opts.actions] Snackbar actions ([{ label, onClick }]).
	 * @param {number} [opts.timeout] Auto-dismiss ms (default 6000, 0 = sticky).
	 */
	const notify = useCallback(
		( content, { actions = [], timeout = 6000 } = {} ) => {
			const id = `gt-notice-${ ++counter }`;
			setNotices( ( list ) => [ ...list, { id, content, actions } ] );
			if ( timeout > 0 ) {
				timers.current[ id ] = setTimeout(
					() => remove( id ),
					timeout
				);
			}
			return id;
		},
		[ remove ]
	);

	return { notices, notify, remove };
}
