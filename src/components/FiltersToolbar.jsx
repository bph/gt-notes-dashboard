import { Button, SelectControl, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { CONFIG } from '../api';

const NOTE_STATUS_OPTIONS = [
	{ label: __( 'Open', 'gt-notes-dashboard' ), value: 'open' },
	{ label: __( 'Resolved', 'gt-notes-dashboard' ), value: 'resolved' },
	{ label: __( 'All', 'gt-notes-dashboard' ), value: 'all' },
];

const ORDER_OPTIONS = [
	{ label: __( 'Latest activity', 'gt-notes-dashboard' ), value: 'activity' },
	{ label: __( 'Scheduled soonest', 'gt-notes-dashboard' ), value: 'scheduled' },
];

export function FiltersToolbar( { value, onChange } ) {
	const postStatusOptions = [
		{ label: __( 'Any status', 'gt-notes-dashboard' ), value: '' },
		...( CONFIG.postStatuses ?? [] ).map( ( s ) => ( {
			value: s.slug,
			label: s.label,
		} ) ),
	];

	return (
		<div className="gt-notes-filters" role="toolbar" aria-label={ __( 'Notes filters', 'gt-notes-dashboard' ) }>
			<div className="gt-notes-filters__segmented" role="radiogroup" aria-label={ __( 'Note status', 'gt-notes-dashboard' ) }>
				{ NOTE_STATUS_OPTIONS.map( ( opt ) => {
					const active = ( value.note_status ?? 'open' ) === opt.value;
					return (
						<Button
							key={ opt.value }
							variant={ active ? 'primary' : 'tertiary' }
							aria-pressed={ active }
							onClick={ () => onChange( { note_status: opt.value } ) }
						>
							{ opt.value === 'open' && __( 'Notes: Open', 'gt-notes-dashboard' ) }
							{ opt.value === 'resolved' && __( 'Resolved', 'gt-notes-dashboard' ) }
							{ opt.value === 'all' && __( 'All', 'gt-notes-dashboard' ) }
						</Button>
					);
				} ) }
			</div>

			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Post status', 'gt-notes-dashboard' ) }
				hideLabelFromVision
				prefix={ <span className="gt-notes-filters__prefix">{ __( 'Post status:', 'gt-notes-dashboard' ) }</span> }
				value={ value.post_status ?? '' }
				options={ postStatusOptions }
				onChange={ ( v ) => onChange( { post_status: v } ) }
			/>

			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Search posts', 'gt-notes-dashboard' ) }
				hideLabelFromVision
				placeholder={ __( 'Search posts…', 'gt-notes-dashboard' ) }
				value={ value.search ?? '' }
				onChange={ ( v ) => onChange( { search: v } ) }
			/>

			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Sort', 'gt-notes-dashboard' ) }
				hideLabelFromVision
				prefix={ <span className="gt-notes-filters__prefix">{ __( 'Sort:', 'gt-notes-dashboard' ) }</span> }
				value={ value.orderby ?? 'activity' }
				options={ ORDER_OPTIONS }
				onChange={ ( v ) => onChange( { orderby: v } ) }
			/>
		</div>
	);
}
