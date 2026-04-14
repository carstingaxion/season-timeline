/**
 * Production data utility functions for the Season at a Glance Timeline block.
 *
 * Provides filtering, sorting, and timeline range computation for
 * production data arrays returned by the REST API.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { parseDate, daysBetween } from './dates';

/**
 * Sorts productions by the specified field and direction.
 *
 * Supports two sort modes:
 * - "title": alphabetical comparison via `localeCompare`.
 * - "upcoming" (default): chronological by `start_date`.
 *
 * @since 0.1.0
 *
 * @param {Array}  productions - Array of production data objects.
 * @param {string} orderBy     - Sort field: "title" or "upcoming".
 * @param {string} order       - Sort direction: "asc" or "desc".
 * @return {Array} A new sorted array (does not mutate the original).
 */
export function sortProductions( productions, orderBy, order ) {
	return [ ...productions ].sort( ( a, b ) => {
		let cmp = 0;
		if ( orderBy === 'title' ) {
			cmp = a.title.localeCompare( b.title );
		} else {
			const aStart = new Date( a.start_date + 'T00:00:00' );
			const bStart = new Date( b.start_date + 'T00:00:00' );
			cmp = aStart - bStart;
		}
		return order === 'desc' ? -cmp : cmp;
	} );
}

/**
 * Filters productions to only those with valid date ranges, optionally
 * excluding productions whose end date is in the past.
 *
 * @since 0.1.0
 *
 * @param {Array}   productions  - Array of production data objects.
 * @param {boolean} upcomingOnly - When true, exclude ended productions.
 * @param {Date}    today        - Today's Date (midnight).
 * @return {Array} Filtered production array.
 */
export function filterProductions( productions, upcomingOnly, today ) {
	return productions.filter( ( p ) => {
		if ( ! p.start_date || ! p.end_date ) {
			return false;
		}
		if ( upcomingOnly ) {
			const end = parseDate( p.end_date );
			return end && end >= today;
		}
		return true;
	} );
}

/**
 * Computes the overall timeline range from valid productions.
 *
 * Determines the earliest start and latest end across all productions.
 * When `upcomingOnly` is true and today is after the earliest start,
 * the timeline start is clipped to today.
 *
 * @since 0.1.0
 *
 * @param {Array}   productions  - Filtered production data objects.
 * @param {boolean} upcomingOnly - Whether to clip the start to today.
 * @param {Date}    today        - Today's Date (midnight).
 * @return {{ start: Date, end: Date, totalDays: number }|null} Timeline range or null if empty.
 */
export function computeTimelineRange( productions, upcomingOnly, today ) {
	if ( ! productions.length ) {
		return null;
	}

	const allStarts = productions
		.map( ( p ) => parseDate( p.start_date ) )
		.filter( Boolean );
	const allEnds = productions
		.map( ( p ) => parseDate( p.end_date ) )
		.filter( Boolean );

	if ( ! allStarts.length || ! allEnds.length ) {
		return null;
	}

	let start = new Date( Math.min( ...allStarts ) );
	const end = new Date( Math.max( ...allEnds ) );

	if ( upcomingOnly && today > start ) {
		start = new Date( today );
	}

	const totalDays = daysBetween( start, end ) || 1;

	return { start, end, totalDays };
}
