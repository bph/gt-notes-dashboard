/**
 * Filters row above the dashboard.
 *
 * Uses Gutenberg Design System primitives so the toolbar inherits the editor's
 * sizing, focus rings, and spacing tokens:
 *
 *  - ToggleGroupControl (+ ToggleGroupControlOption) for the Open/Resolved/All
 *    segmented control — one consistent visual for a mutually-exclusive filter,
 *    instead of mixing a primary button with two link-style ones.
 *  - SearchControl for the search input — gets the magnifying-glass icon and
 *    clear button for free.
 *  - SelectControl kept for Post status and Sort, with side-labels so the
 *    prefix doesn't wrap under the control.
 *
 * Laid out in a flex row with consistent 40px control height.
 */

import {
	SearchControl,
	SelectControl,
	__experimentalHStack as HStack,
	__experimentalToggleGroupControl as ToggleGroupControl,
	__experimentalToggleGroupControlOption as ToggleGroupControlOption,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { CONFIG } from '../api';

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
		<HStack
			className="gt-notes-filters"
			alignment="left"
			spacing={ 3 }
			wrap
			role="toolbar"
			aria-label={ __( 'Notes filters', 'gt-notes-dashboard' ) }
		>
			<ToggleGroupControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				isBlock={ false }
				label={ __( 'Show', 'gt-notes-dashboard' ) }
				hideLabelFromVision
				value={ value.note_status ?? 'open' }
				onChange={ ( v ) => onChange( { note_status: v } ) }
			>
				<ToggleGroupControlOption value="open" label={ __( 'Open', 'gt-notes-dashboard' ) } />
				<ToggleGroupControlOption value="resolved" label={ __( 'Resolved', 'gt-notes-dashboard' ) } />
				<ToggleGroupControlOption value="all" label={ __( 'All', 'gt-notes-dashboard' ) } />
			</ToggleGroupControl>

			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				labelPosition="side"
				label={ __( 'Status', 'gt-notes-dashboard' ) }
				value={ value.post_status ?? '' }
				options={ postStatusOptions }
				onChange={ ( v ) => onChange( { post_status: v } ) }
			/>

			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				labelPosition="side"
				label={ __( 'Sort', 'gt-notes-dashboard' ) }
				value={ value.orderby ?? 'activity' }
				options={ ORDER_OPTIONS }
				onChange={ ( v ) => onChange( { orderby: v } ) }
			/>

			<div className="gt-notes-filters__search">
				<SearchControl
					__nextHasNoMarginBottom
					size="compact"
					label={ __( 'Search posts', 'gt-notes-dashboard' ) }
					placeholder={ __( 'Search posts…', 'gt-notes-dashboard' ) }
					value={ value.search ?? '' }
					onChange={ ( v ) => onChange( { search: v } ) }
				/>
			</div>
		</HStack>
	);
}
