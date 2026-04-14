/**
 * TimelineRow component for the Season at a Glance Timeline block.
 *
 * Renders a single production row with a fixed-width label on the left
 * and a positioned color bar on the right within its track area.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { __ } from '@wordpress/i18n';
import { parseDate, daysBetween, formatDateLocalized } from '../utils/dates';

/**
 * Renders a single production timeline row.
 *
 * @since 0.1.0
 *
 * @param {Object} props               - Component props.
 * @param {Object} props.production    - Production data object from the REST API.
 * @param {Date}   props.timelineStart - Timeline start date.
 * @param {number} props.totalDays     - Total days in the timeline.
 * @param {Object} props.colorLabels   - Map of term label to hex color code.
 * @return {JSX.Element|null} The row element, or null if dates are invalid.
 */
export default function TimelineRow( { production, timelineStart, totalDays, colorLabels } ) {
	const p = production;
	const start = parseDate( p.start_date );
	const end = parseDate( p.end_date );

	if ( ! start || ! end ) {
		return null;
	}

	const offsetDays = daysBetween( timelineStart, start );
	const durationDays = daysBetween( start, end ) || 1;
	const left = ( offsetDays / totalDays ) * 100;
	const width = ( durationDays / totalDays ) * 100;
	const label = p.color_label || p.genre || '';
	const key = label || __( 'Unknown', 'telex-season-timeline' );
	const color = colorLabels[ key ];

	const startFmt =
		p.formatted_start ||
		formatDateLocalized( start, {
			month: 'short',
			day: 'numeric',
		} );
	const endFmt =
		p.formatted_end ||
		formatDateLocalized( end, {
			month: 'short',
			day: 'numeric',
		} );
	const perfText =
		p.formatted_perf ||
		`${ p.performance_count } performances`;

	return (
		<div
			key={ p.id }
			className="telex-season-timeline__row"
		>
			<span className="telex-season-timeline__production-label">
				{ p.title }
			</span>
			<div className="telex-season-timeline__bar-track">
				<div
					className="telex-season-timeline__bar"
					style={ {
						left: left + '%',
						width: Math.max( width, 1 ) + '%',
						backgroundColor: color,
					} }
					title={ `${ p.title } — ${ startFmt } to ${ endFmt } (${ perfText })` }
				>
					<span className="telex-season-timeline__bar-text">
						{ p.title }
					</span>
				</div>
			</div>
		</div>
	);
}
