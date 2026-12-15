/**
 * Immutable helpers for patching the posts tree in place.
 *
 * Shape: data.posts[].groups[].threads[] where each thread is a note with a
 * `replies[]` array. Reactions live on each note as
 * { hexKey: { count, mine, mine_id, users } }.
 *
 * These let optimistic writes update one note without re-fetching the whole
 * page, so reactions/replies/resolve feel instant.
 */

/**
 * Replace a single note (thread root OR reply) matched by id.
 * @param {Object}   data   Posts tree.
 * @param {number}   postId Post the note belongs to.
 * @param {number}   noteId Note (root or reply) comment ID.
 * @param {Function} fn     Receives the matched note, returns the next note.
 * @return {Object} The next posts tree.
 */
export function updateNote( data, postId, noteId, fn ) {
	if ( ! data?.posts ) {
		return data;
	}
	return {
		...data,
		posts: data.posts.map( ( post ) => {
			if ( post.id !== postId ) {
				return post;
			}
			return {
				...post,
				groups: ( post.groups ?? [] ).map( ( group ) => ( {
					...group,
					threads: ( group.threads ?? [] ).map( ( thread ) =>
						patchThreadNote( thread, noteId, fn )
					),
				} ) ),
			};
		} ),
	};
}

function patchThreadNote( thread, noteId, fn ) {
	if ( thread.id === noteId ) {
		return fn( thread );
	}
	const replies = thread.replies ?? [];
	if ( ! replies.some( ( r ) => r.id === noteId ) ) {
		return thread;
	}
	return {
		...thread,
		replies: replies.map( ( r ) => ( r.id === noteId ? fn( r ) : r ) ),
	};
}

/**
 * Append a reply to the thread whose root id === rootId.
 * @param {Object} data   Posts tree.
 * @param {number} postId Post the thread belongs to.
 * @param {number} rootId Thread root comment ID.
 * @param {Object} reply  Reply note to append.
 * @return {Object} The next posts tree.
 */
export function appendReply( data, postId, rootId, reply ) {
	if ( ! data?.posts ) {
		return data;
	}
	return {
		...data,
		posts: data.posts.map( ( post ) => {
			if ( post.id !== postId ) {
				return post;
			}
			return {
				...post,
				groups: ( post.groups ?? [] ).map( ( group ) => ( {
					...group,
					threads: ( group.threads ?? [] ).map( ( thread ) =>
						thread.id === rootId
							? {
									...thread,
									replies: [
										...( thread.replies ?? [] ),
										reply,
									],
							  }
							: thread
					),
				} ) ),
			};
		} ),
	};
}

/**
 * Set a thread's resolved/open status by root id.
 * @param {Object}              data   Posts tree.
 * @param {number}              postId Post the thread belongs to.
 * @param {number}              rootId Thread root comment ID.
 * @param {('resolved'|'open')} status Next thread status.
 * @return {Object} The next posts tree.
 */
export function setThreadStatus( data, postId, rootId, status ) {
	if ( ! data?.posts ) {
		return data;
	}
	return {
		...data,
		posts: data.posts.map( ( post ) => {
			if ( post.id !== postId ) {
				return post;
			}
			return {
				...post,
				groups: ( post.groups ?? [] ).map( ( group ) => ( {
					...group,
					threads: ( group.threads ?? [] ).map( ( thread ) =>
						thread.id === rootId ? { ...thread, status } : thread
					),
				} ) ),
			};
		} ),
	};
}

/**
 * Toggle the viewer's reaction for a given key on a note's reaction map.
 * Returns the next reactions object. `on` adds (count+1, mine), `off` removes.
 * @param {Object}  reactions      Current reaction map (or undefined).
 * @param {string}  key            Reaction hex key.
 * @param {boolean} on             True to add the viewer's reaction, false to remove.
 * @param {Object}  [root0]        Options.
 * @param {number}  [root0.mineId] Reaction comment ID to record as the viewer's.
 * @return {Object} The next reaction map.
 */
export function toggleReactionMap( reactions, key, on, { mineId = 0 } = {} ) {
	const map = { ...( reactions ?? {} ) };
	const entry = map[ key ] ?? {
		count: 0,
		mine: false,
		mine_id: 0,
		users: [],
	};
	if ( on ) {
		map[ key ] = {
			...entry,
			count: entry.count + 1,
			mine: true,
			mine_id: mineId || entry.mine_id,
		};
	} else {
		const nextCount = Math.max( 0, entry.count - 1 );
		if ( nextCount === 0 ) {
			delete map[ key ];
		} else {
			map[ key ] = {
				...entry,
				count: nextCount,
				mine: false,
				mine_id: 0,
			};
		}
	}
	return map;
}
