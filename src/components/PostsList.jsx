/**
 * Posts list — one card per post, matching the "posts first" mockup.
 *
 * We considered DataViews for this (per SPEC §4.1) but the per-row rendering
 * is almost entirely custom (block chips, open/resolved split, participant
 * avatars, reaction totals, relative time). A custom card list is less
 * machinery and matches the mockup exactly. If/when we add bulk actions or
 * saved views, port to DataViews.
 */

import { Button } from '@wordpress/components';
import { humanTimeDiff } from '@wordpress/date';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf, _n } from '@wordpress/i18n';

function Chip( { children } ) {
	return <span className="gt-notes-card__chip">{ children }</span>;
}

function StatusBadge( { status, scheduled } ) {
	const map = {
		draft: {
			label: __( 'Draft', 'gt-notes-dashboard' ),
			className: 'gt-notes-badge--draft',
		},
		pending: {
			label: __( 'Pending review', 'gt-notes-dashboard' ),
			className: 'gt-notes-badge--pending',
		},
		future: {
			label: scheduled
				? sprintf(
						/* translators: %s: formatted publish date. */
						__( 'Scheduled · %s', 'gt-notes-dashboard' ),
						new Date( scheduled ).toLocaleDateString()
				  )
				: __( 'Scheduled', 'gt-notes-dashboard' ),
			className: 'gt-notes-badge--future',
		},
		publish: {
			label: __( 'Published', 'gt-notes-dashboard' ),
			className: 'gt-notes-badge--publish',
		},
		private: {
			label: __( 'Private', 'gt-notes-dashboard' ),
			className: 'gt-notes-badge--private',
		},
	};
	const entry = map[ status ] ?? { label: status, className: '' };
	return (
		<span className={ `gt-notes-badge ${ entry.className }` }>
			{ entry.label }
		</span>
	);
}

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

function relative( iso ) {
	if ( ! iso ) {
		return '';
	}
	const d = new Date( iso );
	if ( Number.isNaN( d.getTime() ) || d.getFullYear() < 1970 ) {
		return '';
	}
	try {
		return humanTimeDiff( iso );
	} catch ( e ) {
		return '';
	}
}

export function PostsList( { posts, selectedId, onSelect, loading, error } ) {
	if ( loading && ! posts?.length ) {
		return (
			<p className="gt-notes-list__empty">
				{ __( 'Loading…', 'gt-notes-dashboard' ) }
			</p>
		);
	}
	if ( error ) {
		return (
			<p className="gt-notes-list__empty gt-notes-list__empty--error">
				{ error }
			</p>
		);
	}
	if ( ! posts?.length ) {
		return (
			<p className="gt-notes-list__empty">
				{ __(
					'No posts match the current filters.',
					'gt-notes-dashboard'
				) }
			</p>
		);
	}

	return (
		<ul className="gt-notes-list">
			{ posts.map( ( post ) => {
				const isSelected = post.id === selectedId;
				const blockLabels = Array.from(
					new Set(
						( post.groups ?? [] )
							.map( ( g ) => g.block_label )
							.filter( Boolean )
					)
				).slice( 0, 4 );
				return (
					<li
						key={ post.id }
						className={ `gt-notes-card ${
							isSelected ? 'is-selected' : ''
						}` }
					>
						<Button
							className="gt-notes-card__click"
							aria-pressed={ isSelected }
							onClick={ () => onSelect( post.id ) }
						>
							<div className="gt-notes-card__header">
								<span className="gt-notes-card__title">
									{ decodeEntities( post.title ) ||
										__(
											'(no title)',
											'gt-notes-dashboard'
										) }
								</span>
								<StatusBadge
									status={ post.status }
									scheduled={ post.scheduled }
								/>
							</div>
							<div className="gt-notes-card__meta">
								{ post.author?.name && (
									<span>{ post.author.name }</span>
								) }
								{ post.modified_gmt && (
									<span>
										·{ ' ' }
										{ sprintf(
											/* translators: %s: relative time since last edit. */
											__(
												'edited %s',
												'gt-notes-dashboard'
											),
											relative( post.modified_gmt )
										) }
									</span>
								) }
							</div>
							<div className="gt-notes-card__chips">
								{ blockLabels.map( ( label ) => (
									<Chip key={ label }>{ label }</Chip>
								) ) }
							</div>
							<div className="gt-notes-card__footer">
								<span className="gt-notes-card__counts">
									<strong className="gt-notes-card__open">
										{ sprintf(
											/* translators: %d: number of open notes. */
											_n(
												'%d open note',
												'%d open notes',
												post.counts?.open ?? 0,
												'gt-notes-dashboard'
											),
											post.counts?.open ?? 0
										) }
									</strong>
									{ ( post.counts?.resolved ?? 0 ) > 0 && (
										<span className="gt-notes-card__resolved">
											{ sprintf(
												/* translators: %d: number of resolved notes. */
												__(
													'%d resolved',
													'gt-notes-dashboard'
												),
												post.counts.resolved
											) }
										</span>
									) }
									{ ( post.counts?.reactions ?? 0 ) > 0 && (
										<span className="gt-notes-card__reactions">
											{ sprintf(
												/* translators: %d: number of reactions. */
												_n(
													'%d reaction',
													'%d reactions',
													post.counts.reactions,
													'gt-notes-dashboard'
												),
												post.counts.reactions
											) }
										</span>
									) }
								</span>
								<span className="gt-notes-card__participants">
									{ ( post.participants ?? [] )
										.slice( 0, 5 )
										.map( ( p ) => (
											<Avatar
												key={ p.id }
												user={ p }
												size={ 22 }
											/>
										) ) }
								</span>
								<span className="gt-notes-card__activity">
									{ relative( post.last_activity_gmt ) }
								</span>
							</div>
						</Button>
					</li>
				);
			} ) }
		</ul>
	);
}
