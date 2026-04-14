/**
 * Color utility functions for the Season at a Glance Timeline block.
 *
 * Provides deterministic color generation from string labels and
 * color map construction for mapping taxonomy terms to hex colors.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { __ } from '@wordpress/i18n';
import { PALETTE } from './constants';

/**
 * Generates a deterministic color for a given label string.
 *
 * Uses a simple hash of the label to pick a color from the palette,
 * ensuring the same label always receives the same color. Falls back
 * to the index-based palette position when the label is empty.
 *
 * @since 0.1.0
 *
 * @param {string} label - The taxonomy term label to hash.
 * @param {number} index - Fallback index when label is empty.
 * @return {string} A hex color code from the palette.
 */
export function getColor( label, index ) {
	if ( label ) {
		let hash = 0;
		for ( let i = 0; i < label.length; i++ ) {
			hash = ( ( hash << 5 ) - hash + label.charCodeAt( i ) ) | 0;
		}
		return PALETTE[ Math.abs( hash ) % PALETTE.length ];
	}
	return PALETTE[ index % PALETTE.length ];
}

/**
 * Builds a color map assigning each unique taxonomy label to a hex color.
 *
 * Uses the `color_label` field returned by the REST API, which already
 * resolves the correct taxonomy term name based on the `colorBy` attribute.
 *
 * @since 0.1.0
 *
 * @param {Array}  productions - Array of production data objects.
 * @param {string} field       - The data field to read the label from.
 * @return {Object<string, string>} Map of term label to hex color code.
 */
export function buildColorMap( productions, field ) {
	const map = {};
	productions.forEach( ( p, i ) => {
		const label = p[ field ] || p.genre || '';
		const key = label || __( 'Unknown', 'telex-season-timeline' );
		if ( ! map[ key ] ) {
			map[ key ] = getColor( key, i );
		}
	} );
	return map;
}
