import { Button, Dropdown, TextareaControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { humanTimeDiff } from '@wordpress/date';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import { check } from '@wordpress/icons';
import { SVG, Path } from '@wordpress/primitives';
import { getReactions } from '../reactions';

// Grayed-out smiley trigger for the reaction picker, à la Slack's "add emoji".
const faceIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Path d="M12 3.75a8.25 8.25 0 100 16.5 8.25 8.25 0 000-16.5zM2.25 12a9.75 9.75 0 1119.5 0 9.75 9.75 0 01-19.5 0z" />
		<Path d="M9.5 10a1 1 0 11-2 0 1 1 0 012 0zM16.5 10a1 1 0 11-2 0 1 1 0 012 0z" />
		<Path
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
			strokeLinecap="round"
			d="M8 14.5c.5.9 1.8 2 4 2s3.5-1.1 4-2"
		/>
	</SVG>
);

function Avatar( { user, size = 28 } ) {
	if ( ! user ) {
		return null;
	}
	const initials =
		user.name
			?.split( ' ' )
			.map( ( p ) => p[ 0 ] )
			.slice( 0, 2 )
			.join( '' )
			.toUpperCase() ?? '?';
	return user.avatar ? (
		<img
			className="gt-notes-avatar"
			src={ user.avatar }
			alt={ user.name ?? '' }
			width={ size }
			height={ size }
		/>
	) : (
		<span
			className="gt-notes-avatar gt-notes-avatar--initials"
			style={ { width: size, height: size } }
		>
			{ initials }
		</span>
	);
}

function ReactionPicker( { reactions, onPick } ) {
	const map = getReactions();
	return (
		<Dropdown
			className="gt-notes-reaction-picker"
			contentClassName="gt-notes-reaction-picker__content"
			popoverProps={ { placement: 'top-start' } }
			renderToggle={ ( { isOpen, onToggle } ) => (
				<Button
					size="small"
					icon={ faceIcon }
					label={ __( 'Add reaction', 'gt-notes-dashboard' ) }
					showTooltip
					aria-expanded={ isOpen }
					onClick={ onToggle }
					className="gt-notes-reaction__add"
				/>
			) }
			renderContent={ ( { onClose } ) => (
				<div className="gt-notes-reaction-picker__grid" role="menu">
					{ Object.keys( map ).map( ( key ) => {
						const mine = !! reactions?.[ key ]?.mine;
						return (
							<Button
								key={ key }
								role="menuitem"
								className={ `gt-notes-reaction-picker__item ${
									mine ? 'is-mine' : ''
								}` }
								label={ map[ key ].label }
								showTooltip
								onClick={ () => {
									onPick( key );
									onClose();
								} }
							>
								<span aria-hidden="true">
									{ map[ key ].char }
								</span>
							</Button>
						);
					} ) }
				</div>
			) }
		/>
	);
}

function ReactionRow( { note, postId, onToggle } ) {
	const map = getReactions();
	const reactions = note.reactions;
	// Only render reactions that someone actually used; the "+" picker exposes
	// the full set. Iterate in canonical order so pills stay stable.
	const used = Object.keys( map ).filter(
		( key ) => ( reactions?.[ key ]?.count ?? 0 ) > 0
	);

	return (
		<div
			className="gt-notes-reactions"
			role="group"
			aria-label={ __( 'Reactions', 'gt-notes-dashboard' ) }
		>
			{ used.map( ( key ) => {
				const entry = reactions[ key ];
				return (
					<button
						type="button"
						key={ key }
						className={ `gt-notes-reaction ${
							entry.mine ? 'is-mine' : ''
						}` }
						aria-pressed={ entry.mine }
						aria-label={ `${ map[ key ].label } (${ entry.count })` }
						onClick={ () =>
							onToggle( postId, note.id, key, entry )
						}
					>
						<span aria-hidden="true">{ map[ key ].char }</span>
						<span className="gt-notes-reaction__count">
							{ entry.count }
						</span>
					</button>
				);
			} ) }
			<ReactionPicker
				reactions={ reactions }
				onPick={ ( key ) =>
					onToggle( postId, note.id, key, reactions?.[ key ] )
				}
			/>
		</div>
	);
}

function Note( { note, postId, onToggleReaction } ) {
	return (
		<div className="gt-notes-note">
			<div className="gt-notes-note__header">
				<Avatar user={ note.author } />
				<span className="gt-notes-note__author">
					{ note.author?.name ?? '' }
				</span>
				{ note.date_gmt && (
					<span className="gt-notes-note__time">
						· { humanTimeDiff( note.date_gmt ) }
					</span>
				) }
			</div>
			<div className="gt-notes-note__content">
				{ decodeEntities( note.content ?? '' ) }
			</div>
			<ReactionRow
				note={ note }
				postId={ postId }
				onToggle={ onToggleReaction }
			/>
		</div>
	);
}

function ReplyComposer( { postId, rootId, onReply } ) {
	const [ open, setOpen ] = useState( false );
	const [ value, setValue ] = useState( '' );
	const [ busy, setBusy ] = useState( false );

	if ( ! open ) {
		return (
			<Button
				variant="link"
				className="gt-notes-thread__reply-toggle"
				onClick={ () => setOpen( true ) }
			>
				{ __( 'Reply', 'gt-notes-dashboard' ) }
			</Button>
		);
	}

	const submit = async () => {
		setBusy( true );
		const ok = await onReply( postId, rootId, value );
		setBusy( false );
		if ( ok ) {
			setValue( '' );
			setOpen( false );
		}
	};

	return (
		<div className="gt-notes-composer">
			<TextareaControl
				__nextHasNoMarginBottom
				className="gt-notes-composer__input"
				value={ value }
				onChange={ setValue }
				placeholder={ __( 'Write a reply…', 'gt-notes-dashboard' ) }
				rows={ 2 }
				disabled={ busy }
				// Composer mounts only on an explicit reply click, so focusing it is expected.
				// eslint-disable-next-line jsx-a11y/no-autofocus
				autoFocus
			/>
			<div className="gt-notes-composer__actions">
				<Button
					variant="primary"
					size="small"
					onClick={ submit }
					isBusy={ busy }
					disabled={ busy || ! value.trim() }
				>
					{ __( 'Reply', 'gt-notes-dashboard' ) }
				</Button>
				<Button
					variant="tertiary"
					size="small"
					onClick={ () => {
						setOpen( false );
						setValue( '' );
					} }
					disabled={ busy }
				>
					{ __( 'Cancel', 'gt-notes-dashboard' ) }
				</Button>
			</div>
		</div>
	);
}

function Thread( { thread, postId, actions } ) {
	const isResolved = thread.status === 'resolved';
	return (
		<div className={ `gt-notes-thread is-${ thread.status }` }>
			<div className="gt-notes-thread__head">
				<Button
					size="small"
					variant={ isResolved ? 'tertiary' : 'secondary' }
					icon={ isResolved ? undefined : check }
					className="gt-notes-thread__resolve"
					onClick={ () =>
						actions.setStatus(
							postId,
							thread.id,
							isResolved ? 'open' : 'resolved'
						)
					}
				>
					{ isResolved
						? __( 'Reopen', 'gt-notes-dashboard' )
						: __( 'Resolve', 'gt-notes-dashboard' ) }
				</Button>
			</div>
			<Note
				note={ thread }
				postId={ postId }
				onToggleReaction={ actions.toggleReaction }
			/>
			{ ( thread.replies ?? [] ).length > 0 && (
				<div className="gt-notes-thread__replies">
					{ thread.replies.map( ( reply ) => (
						<Note
							key={ reply.id }
							note={ reply }
							postId={ postId }
							onToggleReaction={ actions.toggleReaction }
						/>
					) ) }
				</div>
			) }
			<ReplyComposer
				postId={ postId }
				rootId={ thread.id }
				onReply={ actions.reply }
			/>
		</div>
	);
}

function Group( { group, postId, actions } ) {
	const isUnattached = group.block_name === '';
	return (
		<section
			className={ `gt-notes-group ${
				isUnattached ? 'is-unattached' : ''
			}` }
		>
			<header className="gt-notes-group__header">
				<h3 className="gt-notes-group__label">{ group.block_label }</h3>
				{ group.excerpt && (
					<blockquote className="gt-notes-group__excerpt">
						{ group.excerpt }
					</blockquote>
				) }
			</header>
			<div className="gt-notes-group__threads">
				{ group.threads.map( ( t ) => (
					<Thread
						key={ t.id }
						thread={ t }
						postId={ postId }
						actions={ actions }
					/>
				) ) }
			</div>
		</section>
	);
}

export function PostPanel( { post, actions } ) {
	if ( ! post ) {
		return (
			<aside className="gt-notes-panel gt-notes-panel--empty">
				<p>
					{ __(
						'Select a post to see its notes.',
						'gt-notes-dashboard'
					) }
				</p>
			</aside>
		);
	}

	return (
		<aside className="gt-notes-panel">
			<header className="gt-notes-panel__header">
				<h2 className="gt-notes-panel__title">
					{ decodeEntities( post.title ) ||
						__( '(no title)', 'gt-notes-dashboard' ) }
				</h2>
				<div className="gt-notes-panel__actions">
					{ post.edit_link && (
						<Button variant="primary" href={ post.edit_link }>
							{ __( 'Open in editor', 'gt-notes-dashboard' ) }
						</Button>
					) }
					{ post.preview_link && (
						<Button
							variant="secondary"
							href={ post.preview_link }
							target="_blank"
							rel="noreferrer"
						>
							{ __( 'Preview', 'gt-notes-dashboard' ) }
						</Button>
					) }
				</div>
				<p className="gt-notes-panel__summary">
					{ sprintf(
						/* translators: 1: open note count. 2: resolved note count. 3: reaction count. */
						__(
							'%1$d open · %2$d resolved · %3$d reactions',
							'gt-notes-dashboard'
						),
						post.counts?.open ?? 0,
						post.counts?.resolved ?? 0,
						post.counts?.reactions ?? 0
					) }
				</p>
			</header>

			<div className="gt-notes-panel__groups">
				{ ( post.groups ?? [] ).map( ( g, i ) => (
					<Group
						key={ `${ g.block_name }-${ i }` }
						group={ g }
						postId={ post.id }
						actions={ actions }
					/>
				) ) }
				{ ( post.groups ?? [] ).length === 0 && (
					<p className="gt-notes-panel__empty">
						{ __(
							'No notes match the current filter.',
							'gt-notes-dashboard'
						) }
					</p>
				) }
			</div>
		</aside>
	);
}
