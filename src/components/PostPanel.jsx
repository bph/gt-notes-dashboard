import { Button } from '@wordpress/components';
import { humanTimeDiff } from '@wordpress/date';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import { CONFIG } from '../api';
import { getReactions } from '../reactions';

function Avatar( { user, size = 28 } ) {
	if ( ! user ) return null;
	const initials =
		user.name
			?.split( ' ' )
			.map( ( p ) => p[ 0 ] )
			.slice( 0, 2 )
			.join( '' )
			.toUpperCase() ?? '?';
	return user.avatar ? (
		<img className="gt-notes-avatar" src={ user.avatar } alt={ user.name ?? '' } width={ size } height={ size } />
	) : (
		<span className="gt-notes-avatar gt-notes-avatar--initials" style={ { width: size, height: size } }>
			{ initials }
		</span>
	);
}

function ReactionRow( { reactions } ) {
	const map = getReactions();
	// Only render reactions that someone actually used. Keeps the panel
	// calm — the full 7-emoji picker belongs on an explicit "+" button
	// when we add writes in phase 5. Iterate in canonical order (map key
	// order) so the surviving pills stay stable across renders.
	const used = Object.keys( map ).filter( ( key ) => ( reactions?.[ key ]?.count ?? 0 ) > 0 );
	if ( used.length === 0 ) {
		return null;
	}
	return (
		<div className="gt-notes-reactions" role="list" aria-label={ __( 'Reactions', 'gt-notes-dashboard' ) }>
			{ used.map( ( key ) => {
				const entry = reactions[ key ];
				return (
					<span
						key={ key }
						role="listitem"
						className={ `gt-notes-reaction ${ entry.mine ? 'is-mine' : '' }` }
						aria-label={ `${ map[ key ].label } (${ entry.count })` }
					>
						<span aria-hidden="true">{ map[ key ].char }</span>
						<span className="gt-notes-reaction__count">{ entry.count }</span>
					</span>
				);
			} ) }
		</div>
	);
}

function Note( { note } ) {
	return (
		<div className="gt-notes-note">
			<div className="gt-notes-note__header">
				<Avatar user={ note.author } />
				<span className="gt-notes-note__author">{ note.author?.name ?? '' }</span>
				{ note.date_gmt && (
					<span className="gt-notes-note__time">
						· { humanTimeDiff( note.date_gmt ) }
					</span>
				) }
			</div>
			<div className="gt-notes-note__content">{ decodeEntities( note.content ?? '' ) }</div>
			<ReactionRow reactions={ note.reactions } />
		</div>
	);
}

function Thread( { thread } ) {
	return (
		<div className={ `gt-notes-thread is-${ thread.status }` }>
			<Note note={ thread } />
			{ ( thread.replies ?? [] ).length > 0 && (
				<div className="gt-notes-thread__replies">
					{ thread.replies.map( ( reply ) => (
						<Note key={ reply.id } note={ reply } />
					) ) }
				</div>
			) }
		</div>
	);
}

function Group( { group } ) {
	const isUnattached = group.block_name === '';
	return (
		<section className={ `gt-notes-group ${ isUnattached ? 'is-unattached' : '' }` }>
			<header className="gt-notes-group__header">
				<h3 className="gt-notes-group__label">{ group.block_label }</h3>
				{ group.excerpt && (
					<blockquote className="gt-notes-group__excerpt">{ group.excerpt }</blockquote>
				) }
			</header>
			<div className="gt-notes-group__threads">
				{ group.threads.map( ( t ) => (
					<Thread key={ t.id } thread={ t } />
				) ) }
			</div>
		</section>
	);
}

export function PostPanel( { post } ) {
	if ( ! post ) {
		return (
			<aside className="gt-notes-panel gt-notes-panel--empty">
				<p>{ __( 'Select a post to see its notes.', 'gt-notes-dashboard' ) }</p>
			</aside>
		);
	}

	return (
		<aside className="gt-notes-panel">
			<header className="gt-notes-panel__header">
				<h2 className="gt-notes-panel__title">{ decodeEntities( post.title ) || __( '(no title)', 'gt-notes-dashboard' ) }</h2>
				<div className="gt-notes-panel__actions">
					{ post.edit_link && (
						<Button variant="primary" href={ post.edit_link }>
							{ __( 'Open in editor', 'gt-notes-dashboard' ) }
						</Button>
					) }
					{ post.preview_link && (
						<Button variant="secondary" href={ post.preview_link } target="_blank" rel="noreferrer">
							{ __( 'Preview', 'gt-notes-dashboard' ) }
						</Button>
					) }
				</div>
				<p className="gt-notes-panel__summary">
					{ sprintf(
						__( '%1$d open · %2$d resolved · %3$d reactions', 'gt-notes-dashboard' ),
						post.counts?.open ?? 0,
						post.counts?.resolved ?? 0,
						post.counts?.reactions ?? 0
					) }
				</p>
			</header>

			<div className="gt-notes-panel__groups">
				{ ( post.groups ?? [] ).map( ( g, i ) => (
					<Group key={ `${ g.block_name }-${ i }` } group={ g } />
				) ) }
				{ ( post.groups ?? [] ).length === 0 && (
					<p className="gt-notes-panel__empty">{ __( 'No notes match the current filter.', 'gt-notes-dashboard' ) }</p>
				) }
			</div>
		</aside>
	);
}
