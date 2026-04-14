/**
 * Edit component for the Season at a Glance Timeline block.
 *
 * Thin orchestrator that composes focused hooks and components.
 * Manages block state by wiring custom hooks (useSeasons, useProductions,
 * useEventTaxonomies) to presentational components (InspectorSettings,
 * TimelinePreview) and WordPress block primitives (Placeholder, Spinner).
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { __ } from '@wordpress/i18n';
import { useBlockProps } from '@wordpress/block-editor';
import { SelectControl, Spinner, Placeholder } from '@wordpress/components';
import { useMemo } from '@wordpress/element';
import './editor.scss';

/* -- Hooks ---------------------------------------------------------------- */
import { useSeasons } from './hooks/useSeasons';
import { useProductions } from './hooks/useProductions';
import { useEventTaxonomies } from './hooks/useEventTaxonomies';

/* -- Components ----------------------------------------------------------- */
import InspectorSettings from './components/InspectorSettings';
import TimelinePreview from './components/TimelinePreview';

/* -- Utilities ------------------------------------------------------------ */
import { filterProductions, sortProductions } from './utils/productions';

/**
 * Edit component for the Season at a Glance Timeline block.
 *
 * Renders the block editor UI including the inspector sidebar controls,
 * the season selector placeholder, and the horizontal timeline preview.
 *
 * @since 0.1.0
 *
 * @param {Object}   props               - Block edit component props.
 * @param {Object}   props.attributes    - The block attributes.
 * @param {Function} props.setAttributes - Attribute setter function.
 * @return {JSX.Element} The rendered editor component.
 */
export default function Edit( { attributes, setAttributes } ) {
	const { seasonId, colorBy, orderBy, order, upcomingOnly } = attributes;
	const blockProps = useBlockProps();

	/* -- Data hooks -------------------------------------------------------- */

	const { seasons, seasonsLoading } = useSeasons();
	const { productions, loading } = useProductions( seasonId, colorBy );
	const { eventTaxonomies, showColorByDropdown } = useEventTaxonomies(
		colorBy,
		setAttributes
	);

	/* -- Derived data ------------------------------------------------------ */

	/**
	 * Season dropdown options with a leading placeholder.
	 *
	 * @since 0.1.0
	 * @type {Array<{ label: string, value: number }>}
	 */
	const seasonOptions = useMemo(
		() => [
			{
				label: __( '— Select a Season —', 'telex-season-timeline' ),
				value: 0,
			},
			...seasons.map( ( s ) => ( { label: s.name, value: s.id } ) ),
		],
		[ seasons ]
	);

	/**
	 * Determines whether valid productions exist after filtering.
	 *
	 * Used to switch between empty state and timeline preview without
	 * duplicating the filter/sort logic — the actual computation is
	 * handled inside TimelinePreview via useMemo.
	 *
	 * @since 0.1.0
	 * @type {boolean}
	 */
	const hasValidProductions = useMemo( () => {
		const today = new Date();
		today.setHours( 0, 0, 0, 0 );
		const filtered = filterProductions( productions, upcomingOnly, today );
		return sortProductions( filtered, orderBy, order ).length > 0;
	}, [ productions, upcomingOnly, orderBy, order ] );

	/* -- Render ------------------------------------------------------------ */

	return (
		<div { ...blockProps }>
			<InspectorSettings
				attributes={ attributes }
				setAttributes={ setAttributes }
				seasonOptions={ seasonOptions }
				eventTaxonomies={ eventTaxonomies }
				showColorByDropdown={ showColorByDropdown }
			/>

			{ /* Placeholder when no season is selected. */ }
			{ ! seasonId && (
				<Placeholder
					icon="calendar-alt"
					label={ __(
						'Season at a Glance Timeline',
						'telex-season-timeline'
					) }
					instructions={ __(
						'Select a season from the block settings to display the timeline.',
						'telex-season-timeline'
					) }
				>
					{ seasonsLoading ? (
						<Spinner />
					) : (
						<SelectControl
							value={ seasonId }
							options={ seasonOptions }
							onChange={ ( val ) =>
								setAttributes( { seasonId: Number( val ) } )
							}
						/>
					) }
				</Placeholder>
			) }

			{ /* Loading spinner. */ }
			{ seasonId > 0 && loading && (
				<div className="telex-season-timeline__loading">
					<Spinner />
					<span>
						{ __(
							'Loading productions…',
							'telex-season-timeline'
						) }
					</span>
				</div>
			) }

			{ /* Empty state. */ }
			{ seasonId > 0 &&
				! loading &&
				! hasValidProductions && (
					<div className="telex-season-timeline__empty">
						<p>
							{ __(
								'No productions with performance dates found for this season.',
								'telex-season-timeline'
							) }
						</p>
					</div>
				) }

			{ /* Timeline preview. */ }
			{ seasonId > 0 &&
				! loading &&
				hasValidProductions && (
					<TimelinePreview
						productions={ productions }
						orderBy={ orderBy }
						order={ order }
						upcomingOnly={ upcomingOnly }
					/>
				) }
		</div>
	);
}
