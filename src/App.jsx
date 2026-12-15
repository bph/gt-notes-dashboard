import { SnackbarList } from '@wordpress/components';
import { useEffect, useMemo } from '@wordpress/element';
import { __, sprintf, _n } from '@wordpress/i18n';
import { FiltersToolbar } from './components/FiltersToolbar';
import { PostsList } from './components/PostsList';
import { PostPanel } from './components/PostPanel';
import { usePosts } from './hooks/use-posts';
import { useUrlState } from './hooks/use-url-state';
import { useNotices } from './hooks/use-notices';
import { useNoteActions } from './hooks/use-note-actions';

const DEFAULTS = {
	note_status: 'open',
	post_status: '',
	search: '',
	orderby: 'activity',
	page: 1,
	per_page: 20,
};

function pickFilters( urlState ) {
	return {
		note_status: urlState.note_status || DEFAULTS.note_status,
		post_status: urlState.post_status || DEFAULTS.post_status,
		search: urlState.search || DEFAULTS.search,
		orderby: urlState.orderby || DEFAULTS.orderby,
		page: parseInt( urlState.page ?? DEFAULTS.page, 10 ) || DEFAULTS.page,
		per_page: DEFAULTS.per_page,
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
	const actions = useNoteActions( { mutate, refetch, notify } );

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

			<FiltersToolbar
				value={ urlState }
				onChange={ ( patch ) =>
					setUrlState( { ...patch, page: null } )
				}
			/>

			<div className="gt-notes-app__body">
				<div className="gt-notes-app__list">
					<PostsList
						posts={ posts }
						selectedId={ selectedId }
						onSelect={ ( id ) => setUrlState( { post: id } ) }
						loading={ loading }
						error={ error }
					/>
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
