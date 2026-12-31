import { Notice, SnackbarList } from '@wordpress/components';
import { useCallback, useEffect, useMemo, useState } from '@wordpress/element';
import { __, sprintf, _n } from '@wordpress/i18n';
import { PostsDataView } from './components/PostsDataView';
import { PostPanel } from './components/PostPanel';
import { usePosts } from './hooks/use-posts';
import { useUrlState } from './hooks/use-url-state';
import { useNotices } from './hooks/use-notices';
import { useNoteActions } from './hooks/use-note-actions';

const DEFAULTS = {
	note_status: 'open',
	post_status: '',
	mentions: '',
	search: '',
	orderby: 'activity',
	page: 1,
	per_page: 20,
};

function pickFilters( urlState ) {
	return {
		note_status: urlState.note_status || DEFAULTS.note_status,
		post_status: urlState.post_status || DEFAULTS.post_status,
		mentions: urlState.mentions || DEFAULTS.mentions,
		search: urlState.search || DEFAULTS.search,
		orderby: urlState.orderby || DEFAULTS.orderby,
		page: parseInt( urlState.page ?? DEFAULTS.page, 10 ) || DEFAULTS.page,
		per_page: DEFAULTS.per_page,
	};
}

// Translate the flat URL/REST state into the DataViews `view` object the core
// `list` layout expects. The REST endpoint is the source of truth for
// filtering/sorting/paginating, so this is purely a projection.
function toView( filters ) {
	const dvFilters = [
		{ field: 'note_status', operator: 'is', value: filters.note_status },
	];
	if ( filters.post_status ) {
		dvFilters.push( {
			field: 'post_status',
			operator: 'is',
			value: filters.post_status,
		} );
	}
	if ( filters.mentions ) {
		dvFilters.push( {
			field: 'mentions',
			operator: 'is',
			value: filters.mentions,
		} );
	}
	return {
		type: 'list',
		search: filters.search,
		filters: dvFilters,
		page: filters.page,
		perPage: filters.per_page,
		sort: {
			field: filters.orderby === 'scheduled' ? 'scheduled' : 'activity',
			direction: 'desc',
		},
		titleField: 'title',
		mediaField: 'author',
		descriptionField: 'byline',
		fields: [ 'post_status', 'open_notes' ],
		layout: { density: 'balanced' },
	};
}

export default function App() {
	const [ urlState, setUrlState ] = useUrlState();
	const filters = useMemo( () => pickFilters( urlState ), [ urlState ] );
	const selectedId = urlState.post ? parseInt( urlState.post, 10 ) : null;

	const { data, loading, error, mutate, refetch } = usePosts( filters );
	const posts = data?.posts ?? [];
	const total = data?.total ?? 0;

	const { notices, notify, remove } = useNotices();
	// Error Messages pattern: write-action failures surface as a dismissible
	// Notice, never a transient snackbar. Snackbars stay for success + Undo.
	const [ actionError, setActionError ] = useState( null );
	const actions = useNoteActions( {
		mutate,
		refetch,
		notify,
		onError: setActionError,
	} );

	const view = useMemo( () => toView( filters ), [ filters ] );

	// Translate every DataViews view change back into our flat URL/REST state.
	const onChangeView = useCallback(
		( next ) => {
			const noteFilter = ( next.filters ?? [] ).find(
				( f ) => f.field === 'note_status'
			);
			const postFilter = ( next.filters ?? [] ).find(
				( f ) => f.field === 'post_status'
			);
			const mentionsFilter = ( next.filters ?? [] ).find(
				( f ) => f.field === 'mentions'
			);
			setUrlState( {
				search: next.search || null,
				note_status:
					noteFilter?.value &&
					noteFilter.value !== DEFAULTS.note_status
						? noteFilter.value
						: null,
				post_status: postFilter?.value || null,
				mentions: mentionsFilter?.value || null,
				orderby: next.sort?.field === 'scheduled' ? 'scheduled' : null,
				page: next.page && next.page > 1 ? next.page : null,
			} );
		},
		[ setUrlState ]
	);

	const selection = selectedId ? [ String( selectedId ) ] : [];
	const onChangeSelection = useCallback(
		( ids ) => {
			setUrlState( { post: ids[ 0 ] ?? null } );
		},
		[ setUrlState ]
	);

	// If the current selection drops out of the result set, clear it so the
	// panel doesn't orphan.
	useEffect( () => {
		if (
			selectedId &&
			posts.length &&
			! posts.find( ( p ) => p.id === selectedId )
		) {
			setUrlState( { post: null } );
		}
	}, [ selectedId, posts, setUrlState ] );

	// Default selection: first post, if nothing else is selected.
	useEffect( () => {
		if ( ! selectedId && posts.length ) {
			setUrlState( { post: posts[ 0 ].id } );
		}
	}, [ selectedId, posts, setUrlState ] );

	const selectedPost = selectedId
		? posts.find( ( p ) => p.id === selectedId )
		: null;

	return (
		<div className="gt-notes-app">
			<header className="gt-notes-app__header">
				<h1>{ __( 'Notes', 'gt-notes-dashboard' ) }</h1>
				<p className="gt-notes-app__summary">
					{ total === 0
						? __(
								'No posts with open notes. Public comments are not shown.',
								'gt-notes-dashboard'
						  )
						: sprintf(
								/* translators: %d: number of posts */
								_n(
									'%d post with open notes. Public comments are not shown.',
									'%d posts with open notes. Public comments are not shown.',
									total,
									'gt-notes-dashboard'
								),
								total
						  ) }
				</p>
			</header>

			{ actionError && (
				<Notice
					status="error"
					onRemove={ () => setActionError( null ) }
				>
					{ actionError }
				</Notice>
			) }

			<div className="gt-notes-app__body">
				<div className="gt-notes-app__list">
					{ error ? (
						<Notice status="error" isDismissible={ false }>
							{ error.message ||
								__(
									'Could not load notes.',
									'gt-notes-dashboard'
								) }
						</Notice>
					) : (
						<PostsDataView
							data={ posts }
							total={ total }
							perPage={ filters.per_page }
							view={ view }
							onChangeView={ onChangeView }
							selection={ selection }
							onChangeSelection={ onChangeSelection }
							isLoading={ loading }
						/>
					) }
				</div>
				<div className="gt-notes-app__panel">
					<PostPanel post={ selectedPost } actions={ actions } />
				</div>
			</div>

			<SnackbarList
				className="gt-notes-snackbars"
				notices={ notices }
				onRemove={ remove }
			/>
		</div>
	);
}
