/**
 * TimelineAxis component for the Season at a Glance Timeline block.
 *
 * Renders the horizontal month axis with tick labels and an optional
 * "Today" marker when today falls within the timeline range.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { __ } from '@wordpress/i18n';

/**
 * Renders the month axis and today marker.
 *
 * @since 0.1.0
 *
 * @param {Object}      props              - Component props.
 * @param {Array}       props.monthMarkers - Array of { label, left } month marker objects.
 * @param {number|null} props.todayLeft    - Today's left-offset percentage, or null.
 * @return {JSX.Element} The axis element.
 */
export default function TimelineAxis( { monthMarkers, todayLeft } ) {
	return (
		<div className="telex-season-timeline__axis">
			{ monthMarkers.map( ( m, i ) => (
				<span
					key={ i }
					className="telex-season-timeline__month-label"
					style={ { left: m.left + '%' } }
				>
					{ m.label }
				</span>
			) ) }
			{ todayLeft !== null && (
				<span
					className="telex-season-timeline__today-marker"
					style={ { left: todayLeft + '%' } }
					aria-hidden="true"
				>
					<span className="telex-season-timeline__today-label">
						{ __( 'Today', 'telex-season-timeline' ) }
					</span>
				</span>
			) }
		</div>
	);
}
