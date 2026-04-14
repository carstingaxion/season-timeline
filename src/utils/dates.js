/**
 * Date utility functions for the Season at a Glance Timeline block.
 *
 * Provides date parsing, arithmetic, locale-aware formatting, and
 * month marker generation for the timeline axis.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { MS_PER_DAY } from './constants';

/**
 * Parses a date string in "YYYY-MM-DD" format into a Date object.
 *
 * Appends "T00:00:00" to avoid timezone-related off-by-one errors.
 *
 * @since 0.1.0
 *
 * @param {string} str - The date string to parse.
 * @return {Date|null} The parsed Date, or null if invalid.
 */
export function parseDate( str ) {
	if ( ! str ) {
		return null;
	}
	const d = new Date( str + 'T00:00:00' );
	return isNaN( d.getTime() ) ? null : d;
}

/**
 * Calculates the number of whole days between two Date objects.
 *
 * @since 0.1.0
 *
 * @param {Date} a - The earlier date.
 * @param {Date} b - The later date.
 * @return {number} The number of days between a and b.
 */
export function daysBetween( a, b ) {
	return Math.round( ( b - a ) / MS_PER_DAY );
}

/**
 * Retrieves the BCP 47 locale string from the inline script data
 * provided by the PHP enqueue_editor_locale_data() method.
 *
 * Falls back to `undefined` (browser default) when the data is unavailable.
 *
 * @since 0.1.0
 *
 * @return {string|undefined} The BCP 47 locale string, e.g. "de-DE".
 */
export function getSiteLocale() {
	if (
		typeof window !== 'undefined' &&
		window.telexSeasonTimelineLocale &&
		window.telexSeasonTimelineLocale.locale
	) {
		return window.telexSeasonTimelineLocale.locale;
	}
	return undefined;
}

/**
 * Formats a Date object using the site locale and the given Intl options.
 *
 * Gracefully falls back to the browser default locale if the site locale
 * is unsupported or unavailable.
 *
 * @since 0.1.0
 *
 * @param {Date}   d       - The date to format.
 * @param {Object} options - Intl.DateTimeFormat options.
 * @return {string} The localized date string.
 */
export function formatDateLocalized( d, options ) {
	const locale = getSiteLocale();
	try {
		return d.toLocaleDateString( locale, options );
	} catch ( e ) {
		return d.toLocaleDateString( undefined, options );
	}
}

/**
 * Builds month marker data for the timeline axis.
 *
 * Iterates from the first-of-month containing `timelineStart` through
 * `timelineEnd`, producing a label and a percentage offset for each month.
 *
 * @since 0.1.0
 *
 * @param {Date}   timelineStart - The timeline start date.
 * @param {Date}   timelineEnd   - The timeline end date.
 * @param {number} totalDays     - Total number of days in the timeline.
 * @return {Array<{ label: string, left: number }>} Month marker positions.
 */
export function buildMonthMarkers( timelineStart, timelineEnd, totalDays ) {
	const markers = [];
	const current = new Date(
		timelineStart.getFullYear(),
		timelineStart.getMonth(),
		1
	);

	while ( current <= timelineEnd ) {
		const offset = daysBetween( timelineStart, current );
		if ( offset >= 0 ) {
			markers.push( {
				label: formatDateLocalized( current, {
					month: 'short',
					year: 'numeric',
				} ),
				left: ( offset / totalDays ) * 100,
			} );
		}
		current.setMonth( current.getMonth() + 1 );
	}

	return markers;
}

/**
 * Computes the "Today" marker position as a left-offset percentage.
 *
 * @since 0.1.0
 *
 * @param {Date}   today         - Today's Date (midnight).
 * @param {Date}   timelineStart - The timeline start date.
 * @param {Date}   timelineEnd   - The timeline end date.
 * @param {number} totalDays     - Total days in the timeline.
 * @return {number|null} The percentage offset, or null if today is out of range.
 */
export function computeTodayPosition( today, timelineStart, timelineEnd, totalDays ) {
	if ( today >= timelineStart && today <= timelineEnd ) {
		return ( daysBetween( timelineStart, today ) / totalDays ) * 100;
	}
	return null;
}
