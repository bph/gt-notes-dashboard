/**
 * Filter row above the dashboard.
 *
 * Models the Site Editor / DataViews filter bar pattern: search on the left,
 * a proper segmented toggle for the one mutually-exclusive dimension, and
 * compact value-only dropdowns for the rest. No "STATUS:" / "SORT:" labels
 * — the current value (Any status, Latest activity) carries the meaning on
 * its own. One consistent control height, one horizontal row, single row of
 * sentences no matter the viewport width within reason.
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
	{
		label: __( 'Scheduled soonest', 'gt-notes-dashboard' ),
		value: 'scheduled',
	},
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
			alignment="center"
			spacing={ 2 }
			wrap
			role="toolbar"
			aria-label={ __( 'Notes filters', 'gt-notes-dashboard' ) }
		>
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

			<ToggleGroupControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				isBlock
				label={ __( 'Show', 'gt-notes-dashboard' ) }
				hideLabelFromVision
				value={ value.note_status ?? 'open' }
				onChange={ ( v ) => onChange( { note_status: v } ) }
			>
				<ToggleGroupControlOption
					value="open"
					label={ __( 'Open', 'gt-notes-dashboard' ) }
				/>
				<ToggleGroupControlOption
					value="resolved"
					label={ __( 'Resolved', 'gt-notes-dashboard' ) }
				/>
				<ToggleGroupControlOption
					value="all"
					label={ __( 'All', 'gt-notes-dashboard' ) }
				/>
			</ToggleGroupControl>

			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Post status', 'gt-notes-dashboard' ) }
				hideLabelFromVision
				value={ value.post_status ?? '' }
				options={ postStatusOptions }
				onChange={ ( v ) => onChange( { post_status: v } ) }
			/>

			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Sort', 'gt-notes-dashboard' ) }
				hideLabelFromVision
				value={ value.orderby ?? 'activity' }
				options={ ORDER_OPTIONS }
				onChange={ ( v ) => onChange( { orderby: v } ) }
			/>
		</HStack>
	);
}
