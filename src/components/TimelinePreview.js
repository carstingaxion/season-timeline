/**
 * TimelinePreview component for the Season at a Glance Timeline block.
 *
 * Composes the full timeline preview from the axis, production rows,
 * and legend components. Handles data transformation from raw production
 * arrays into the computed values needed by child components.
 *
 * @package
 * @since   0.1.0
 */

import { useMemo } from '@wordpress/element';
import {
	filterProductions,
	sortProductions,
	computeTimelineRange,
} from '../utils/productions';
import { buildMonthMarkers, computeTodayPosition } from '../utils/dates';
import { buildColorMap } from '../utils/colors';
import TimelineAxis from './TimelineAxis';
import TimelineRow from './TimelineRow';
import TimelineLegend from './TimelineLegend';

/**
 * Renders the complete timeline preview with axis, rows, and legend.
 *
 * Applies filtering, sorting, range computation, and color mapping
 * before delegating rendering to child components. Returns null when
 * no valid productions remain after filtering.
 *
 * @since 0.1.0
 *
 * @param {Object}  props              - Component props.
 * @param {Array}   props.productions  - Raw production data from the REST API.
 * @param {string}  props.orderBy      - Sort field: "title" or "upcoming".
 * @param {string}  props.order        - Sort direction: "asc" or "desc".
 * @param {boolean} props.upcomingOnly - Whether to exclude past productions.
 * @return {JSX.Element|null} The timeline preview, or null if no data.
 */
export default function TimelinePreview( {
	productions,
	orderBy,
	order,
	upcomingOnly,
} ) {
	/** @type {Date} Today at midnight. */
	const today = useMemo( () => {
		const d = new Date();
		d.setHours( 0, 0, 0, 0 );
		return d;
	}, [] );

	/** @type {Array} Filtered and sorted productions. */
	const validProductions = useMemo( () => {
		const filtered = filterProductions( productions, upcomingOnly, today );
		return sortProductions( filtered, orderBy, order );
	}, [ productions, upcomingOnly, orderBy, order, today ] );

	/** @type {Object|null} Computed timeline date range. */
	const range = useMemo(
		() => computeTimelineRange( validProductions, upcomingOnly, today ),
		[ validProductions, upcomingOnly, today ]
	);

	/** @type {Object<string, string>} Color map: term label → hex color. */
	const colorLabels = useMemo(
		() => buildColorMap( validProductions, 'color_label' ),
		[ validProductions ]
	);

	if ( ! validProductions.length || ! range ) {
		return null;
	}

	const { start: timelineStart, end: timelineEnd, totalDays } = range;

	/** @type {Array<{ label: string, left: number }>} Month axis markers. */
	const monthMarkers = buildMonthMarkers(
		timelineStart,
		timelineEnd,
		totalDays
	);

	/** @type {number|null} Today marker percentage, or null if out of range. */
	const todayLeft = computeTodayPosition(
		today,
		timelineStart,
		timelineEnd,
		totalDays
	);

	return (
		<div className="telex-season-timeline__wrapper">
			<TimelineAxis
				monthMarkers={ monthMarkers }
				todayLeft={ todayLeft }
			/>
			<div className="telex-season-timeline__tracks">
				{ validProductions.map( ( p ) => (
					<TimelineRow
						key={ p.id }
						production={ p }
						timelineStart={ timelineStart }
						totalDays={ totalDays }
						colorLabels={ colorLabels }
					/>
				) ) }
			</div>
			<TimelineLegend colorLabels={ colorLabels } />
		</div>
	);
}
