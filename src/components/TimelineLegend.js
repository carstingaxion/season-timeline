/**
 * TimelineLegend component for the Season at a Glance Timeline block.
 *
 * Renders the color legend mapping taxonomy term labels to their
 * assigned color swatches, displayed below the timeline tracks.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Renders the color legend.
 *
 * @since 0.1.0
 *
 * @param {Object}                   props           - Component props.
 * @param {Object<string, string>}   props.colorLabels - Map of term label to hex color code.
 * @return {JSX.Element} The legend element.
 */
export default function TimelineLegend( { colorLabels } ) {
	return (
		<div className="telex-season-timeline__legend">
			{ Object.entries( colorLabels ).map(
				( [ label, color ] ) => (
					<span
						key={ label }
						className="telex-season-timeline__legend-item"
					>
						<span
							className="telex-season-timeline__legend-swatch"
							style={ { backgroundColor: color } }
						></span>
						{ label }
					</span>
				)
			) }
		</div>
	);
}
