/**
 * InspectorSettings component for the Season at a Glance Timeline block.
 *
 * Renders the sidebar panel controls for the block editor: season
 * selector, color-by dropdown, order-by selector, order toggle,
 * and upcoming-only toggle.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';

/**
 * Renders the block's inspector sidebar panel.
 *
 * @since 0.1.0
 *
 * @param {Object}   props                    - Component props.
 * @param {Object}   props.attributes         - Block attributes.
 * @param {Function} props.setAttributes      - Attribute setter function.
 * @param {Array}    props.seasonOptions       - Season dropdown options.
 * @param {Array}    props.eventTaxonomies     - Available event taxonomies.
 * @param {boolean}  props.showColorByDropdown - Whether to show the Color By dropdown.
 * @return {JSX.Element} The inspector controls.
 */
export default function InspectorSettings( {
	attributes,
	setAttributes,
	seasonOptions,
	eventTaxonomies,
	showColorByDropdown,
} ) {
	const { seasonId, colorBy, orderBy, order, upcomingOnly } = attributes;

	/**
	 * Builds the "Color By" dropdown options from the dynamically fetched
	 * event taxonomies. Falls back to a "Loading" option when taxonomies
	 * are not yet available.
	 *
	 * @since 0.1.0
	 * @type {Array<{ label: string, value: string }>}
	 */
	const colorByOptions = eventTaxonomies.length > 0
		? eventTaxonomies.map( ( tax ) => ( {
				label: tax.name,
				value: tax.slug,
		  } ) )
		: [
				{
					label: __( 'Loading…', 'telex-season-timeline' ),
					value: colorBy,
				},
		  ];

	return (
		<InspectorControls>
			<PanelBody
				title={ __( 'Timeline Settings', 'telex-season-timeline' ) }
			>
				<SelectControl
					label={ __( 'Season', 'telex-season-timeline' ) }
					value={ seasonId }
					options={ seasonOptions }
					onChange={ ( val ) =>
						setAttributes( { seasonId: Number( val ) } )
					}
				/>
				{ showColorByDropdown && (
					<SelectControl
						label={ __( 'Color By', 'telex-season-timeline' ) }
						value={ colorBy }
						options={ colorByOptions }
						onChange={ ( val ) =>
							setAttributes( { colorBy: val } )
						}
					/>
				) }
				<SelectControl
					label={ __( 'Order By', 'telex-season-timeline' ) }
					value={ orderBy }
					options={ [
						{
							label: __(
								'Upcoming Events',
								'telex-season-timeline'
							),
							value: 'upcoming',
						},
						{
							label: __(
								'Title',
								'telex-season-timeline'
							),
							value: 'title',
						},
					] }
					onChange={ ( val ) =>
						setAttributes( { orderBy: val } )
					}
				/>
				<ToggleControl
					label={
						order === 'asc'
							? __( 'Ascending', 'telex-season-timeline' )
							: __( 'Descending', 'telex-season-timeline' )
					}
					help={
						order === 'asc'
							? __(
									'Earliest or A–Z first.',
									'telex-season-timeline'
							  )
							: __(
									'Latest or Z–A first.',
									'telex-season-timeline'
							  )
					}
					checked={ order === 'desc' }
					onChange={ ( val ) =>
						setAttributes( {
							order: val ? 'desc' : 'asc',
						} )
					}
				/>
				<ToggleControl
					label={ __(
						'Upcoming only',
						'telex-season-timeline'
					) }
					help={
						upcomingOnly
							? __(
									'Showing only upcoming and current productions.',
									'telex-season-timeline'
							  )
							: __(
									'Showing the entire season.',
									'telex-season-timeline'
							  )
					}
					checked={ upcomingOnly }
					onChange={ ( val ) =>
						setAttributes( { upcomingOnly: val } )
					}
				/>
			</PanelBody>
		</InspectorControls>
	);
}
