/**
 * Posts list — the "posts first" master view, built on the core DataViews
 * `list` layout (SPEC §4.1). Rows stay deliberately lean: avatar, title, a
 * single muted byline, and two small secondary fields (post status + open
 * count). Everything richer — block groups, threads, reactions, participants,
 * resolved counts — lives in the detail sidebar (PostPanel), not the row.
 *
 * DataViews owns the search box, filter chips (Notes status, Post status),
 * sorting and pagination; we run it server-driven: the REST endpoint already
 * filters/sorts/paginates, so we hand DataViews the current page as `data`
 * plus `paginationInfo`, and translate every view change back via `onChangeView`.
 */

import { DataViews } from '@wordpress/dataviews';
import { humanTimeDiff } from '@wordpress/date';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf, _n } from '@wordpress/i18n';
import { CONFIG } from '../api';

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

const STATUS_BADGES = {
	draft: __( 'Draft', 'gt-notes-dashboard' ),
	pending: __( 'Pending review', 'gt-notes-dashboard' ),
	future: __( 'Scheduled', 'gt-notes-dashboard' ),
	publish: __( 'Published', 'gt-notes-dashboard' ),
	private: __( 'Private', 'gt-notes-dashboard' ),
};

const STATUS_CLASS = {
	draft: 'gt-notes-badge--draft',
	pending: 'gt-notes-badge--pending',
	future: 'gt-notes-badge--future',
	publish: 'gt-notes-badge--publish',
	private: 'gt-notes-badge--private',
};

function Avatar( { user, size = 40 } ) {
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

const NOTE_STATUS_ELEMENTS = [
	{ value: 'open', label: __( 'Open', 'gt-notes-dashboard' ) },
	{ value: 'resolved', label: __( 'Resolved', 'gt-notes-dashboard' ) },
	{ value: 'all', label: __( 'All', 'gt-notes-dashboard' ) },
];

// "Mentioning me" plus one option per teammate who can be @-mentioned. Values
// are stringified user IDs ('mine' resolves to the viewer server-side); the
// viewer's own ID is dropped since "Mentioning me" already covers it.
const MENTIONS_ELEMENTS = [
	{ value: 'mine', label: __( 'Mentioning me', 'gt-notes-dashboard' ) },
	...( CONFIG.mentionableUsers ?? [] )
		.filter( ( u ) => String( u.id ) !== String( CONFIG.currentUserId ) )
		.map( ( u ) => ( { value: String( u.id ), label: u.name } ) ),
];

const fields = [
	{
		id: 'title',
		label: __( 'Title', 'gt-notes-dashboard' ),
		enableHiding: false,
		enableGlobalSearch: true,
		enableSorting: false,
		getValue: ( { item } ) => decodeEntities( item.title ) || '',
		render: ( { item } ) =>
			decodeEntities( item.title ) ||
			__( '(no title)', 'gt-notes-dashboard' ),
	},
	{
		id: 'author',
		label: __( 'Author', 'gt-notes-dashboard' ),
		enableSorting: false,
		enableHiding: false,
		render: ( { item, config } ) => (
			<Avatar user={ item.author } size={ config?.size ?? 40 } />
		),
	},
	{
		// One muted secondary line: who last touched it and when.
		id: 'byline',
		label: __( 'Updated', 'gt-notes-dashboard' ),
		enableSorting: false,
		enableHiding: false,
		getValue: ( { item } ) => item.author?.name ?? '',
		render: ( { item } ) => {
			const when = relative( item.last_activity_gmt );
			const name = item.author?.name;
			if ( name && when ) {
				return sprintf(
					/* translators: 1: author name, 2: relative time. */
					__( '%1$s · %2$s', 'gt-notes-dashboard' ),
					name,
					when
				);
			}
			return name || when || '';
		},
	},
	{
		id: 'post_status',
		label: __( 'Post status', 'gt-notes-dashboard' ),
		enableSorting: false,
		elements: ( CONFIG.postStatuses ?? [] ).map( ( s ) => ( {
			value: s.slug,
			label: s.label,
		} ) ),
		filterBy: { operators: [ 'is' ] },
		getValue: ( { item } ) => item.status,
		render: ( { item } ) => {
			const label = STATUS_BADGES[ item.status ] ?? item.status;
			return (
				<span
					className={ `gt-notes-badge ${
						STATUS_CLASS[ item.status ] ?? ''
					}` }
				>
					{ label }
				</span>
			);
		},
	},
	{
		id: 'open_notes',
		label: __( 'Open notes', 'gt-notes-dashboard' ),
		enableSorting: false,
		enableHiding: false,
		getValue: ( { item } ) => item.counts?.open ?? 0,
		render: ( { item } ) => {
			const open = item.counts?.open ?? 0;
			return (
				<span className="gt-notes-dv__open">
					{ sprintf(
						/* translators: %d: number of open notes. */
						_n( '%d open', '%d open', open, 'gt-notes-dashboard' ),
						open
					) }
				</span>
			);
		},
	},
	{
		// Virtual field: drives the Notes status filter (Open/Resolved/All).
		// Maps to a REST query arg, not a per-post property, so it renders
		// nothing and is never shown as a column.
		id: 'note_status',
		label: __( 'Notes', 'gt-notes-dashboard' ),
		enableSorting: false,
		enableHiding: false,
		elements: NOTE_STATUS_ELEMENTS,
		filterBy: { operators: [ 'is' ], isPrimary: true },
		getValue: () => '',
		render: () => null,
	},
	{
		// Virtual field: the Mentions filter. Maps to the REST `mentions` query
		// arg (posts whose notes @-mention the chosen user — "me" or a specific
		// teammate), not a per-post property, so it renders nothing and is never
		// shown as a column.
		id: 'mentions',
		label: __( 'Mentions', 'gt-notes-dashboard' ),
		enableSorting: false,
		enableHiding: false,
		elements: MENTIONS_ELEMENTS,
		filterBy: { operators: [ 'is' ], isPrimary: true },
		getValue: () => '',
		render: () => null,
	},
	{
		// Sortable-only: exposes "Last activity" in the sort menu without
		// taking a visible slot in the row.
		id: 'activity',
		label: __( 'Last activity', 'gt-notes-dashboard' ),
		enableHiding: false,
		enableSorting: true,
		getValue: ( { item } ) => item.last_activity_gmt ?? '',
		render: () => null,
	},
	{
		// Sortable-only: "Scheduled" sort option.
		id: 'scheduled',
		label: __( 'Scheduled', 'gt-notes-dashboard' ),
		enableSorting: true,
		getValue: ( { item } ) => item.scheduled ?? '',
		render: () => null,
	},
];

const defaultLayouts = {
	list: {
		layout: { density: 'balanced' },
	},
};

export function PostsDataView( {
	data,
	total,
	perPage,
	view,
	onChangeView,
	selection,
	onChangeSelection,
	isLoading,
} ) {
	const totalPages = Math.max( 1, Math.ceil( ( total ?? 0 ) / perPage ) );

	return (
		<DataViews
			data={ data }
			fields={ fields }
			view={ view }
			onChangeView={ onChangeView }
			defaultLayouts={ defaultLayouts }
			paginationInfo={ { totalItems: total ?? 0, totalPages } }
			getItemId={ ( item ) => String( item.id ) }
			selection={ selection }
			onChangeSelection={ onChangeSelection }
			isLoading={ isLoading }
			actions={ [] }
		/>
	);
}
