/**
 * Write actions for the notes dashboard: react / unreact, reply, resolve /
 * reopen. Each applies an optimistic patch, fires the core REST call, then
 * quietly refetches to reconcile. On failure it rolls the optimistic patch
 * back and surfaces a dismissible error Notice (never a snackbar — see the
 * design-system Error Messages pattern). Snackbars are reserved for success
 * confirmations like the resolve Undo.
 */

import { useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import {
	addReaction,
	removeReaction,
	addReply,
	setNoteStatus,
	CONFIG,
} from '../api';
import {
	updateNote,
	appendReply,
	setThreadStatus,
	toggleReactionMap,
} from '../data/notes';

export function useNoteActions( { mutate, refetch, notify, onError } ) {
	/**
	 * Toggle the viewer's reaction for `key` on a note.
	 *
	 * @param {number} postId
	 * @param {number} noteId
	 * @param {string} key     Reaction hex key.
	 * @param {Object} current The note's current reactions[key] (or undefined).
	 */
	const toggleReaction = useCallback(
		async ( postId, noteId, key, current ) => {
			const isMine = !! current?.mine;

			// Optimistic flip.
			mutate( ( data ) =>
				updateNote( data, postId, noteId, ( note ) => ( {
					...note,
					reactions: toggleReactionMap(
						note.reactions,
						key,
						! isMine
					),
				} ) )
			);

			try {
				if ( isMine ) {
					await removeReaction( current.mine_id );
				} else {
					await addReaction( postId, noteId, key );
				}
				await refetch();
			} catch ( err ) {
				// Roll back to the server's truth.
				await refetch();
				onError(
					err?.message ??
						__( 'Could not update reaction.', 'gt-notes-dashboard' )
				);
			}
		},
		[ mutate, refetch, onError ]
	);

	/**
	 * Post a reply to a thread root. Resolves to true on success.
	 */
	const reply = useCallback(
		async ( postId, rootId, content ) => {
			const text = content.trim();
			if ( ! text ) {
				return false;
			}

			// Optimistic reply with a temporary id.
			const tempId = -Date.now();
			const optimistic = {
				id: tempId,
				author: CONFIG.currentUser ?? {
					id: CONFIG.currentUserId,
					name: '',
					avatar: '',
				},
				date_gmt: new Date().toISOString(),
				content: text,
				reactions: {},
			};
			mutate( ( data ) =>
				appendReply( data, postId, rootId, optimistic )
			);

			try {
				await addReply( postId, rootId, text );
				await refetch();
				return true;
			} catch ( err ) {
				await refetch();
				onError(
					err?.message ??
						__( 'Could not post reply.', 'gt-notes-dashboard' )
				);
				return false;
			}
		},
		[ mutate, refetch, onError ]
	);

	/**
	 * Resolve or reopen a thread, with an Undo snackbar on resolve.
	 *
	 * @param {number}              postId
	 * @param {number}              rootId
	 * @param {('resolved'|'open')} next   Desired resulting status.
	 */
	const setStatus = useCallback(
		async ( postId, rootId, next ) => {
			const signal = 'resolved' === next ? 'resolved' : 'reopen';
			const prev = 'resolved' === next ? 'open' : 'resolved';

			mutate( ( data ) => setThreadStatus( data, postId, rootId, next ) );

			try {
				await setNoteStatus( rootId, signal );
				if ( 'resolved' === next ) {
					notify( __( 'Note resolved.', 'gt-notes-dashboard' ), {
						actions: [
							{
								label: __( 'Undo', 'gt-notes-dashboard' ),
								onClick: () =>
									setStatus( postId, rootId, 'open' ),
							},
						],
					} );
				}
				await refetch();
			} catch ( err ) {
				mutate( ( data ) =>
					setThreadStatus( data, postId, rootId, prev )
				);
				await refetch();
				onError(
					err?.message ??
						__( 'Could not update note.', 'gt-notes-dashboard' )
				);
			}
		},
		[ mutate, refetch, notify, onError ]
	);

	return { toggleReaction, reply, setStatus };
}
