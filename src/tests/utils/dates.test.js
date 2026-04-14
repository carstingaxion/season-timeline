/**
 * Tests for src/utils/dates.js
 *
 * Verifies date parsing, day arithmetic, locale-aware formatting,
 * month marker generation, and today-position computation.
 *
 * @package
 * @since   0.1.0
 */

import {
	parseDate,
	daysBetween,
	getSiteLocale,
	formatDateLocalized,
	buildMonthMarkers,
	computeTodayPosition,
} from '../../utils/dates';

describe( 'dates', () => {
	describe( 'parseDate', () => {
		it( 'should parse a valid YYYY-MM-DD string', () => {
			const d = parseDate( '2025-09-12' );
			expect( d ).toBeInstanceOf( Date );
			expect( d.getFullYear() ).toBe( 2025 );
			expect( d.getMonth() ).toBe( 8 ); // September is month 8.
			expect( d.getDate() ).toBe( 12 );
		} );

		it( 'should return null for an empty string', () => {
			expect( parseDate( '' ) ).toBeNull();
		} );

		it( 'should return null for a null input', () => {
			expect( parseDate( null ) ).toBeNull();
		} );

		it( 'should return null for an undefined input', () => {
			expect( parseDate( undefined ) ).toBeNull();
		} );

		it( 'should return null for an invalid date string', () => {
			expect( parseDate( 'not-a-date' ) ).toBeNull();
		} );

		it( 'should handle edge case dates', () => {
			const leap = parseDate( '2024-02-29' );
			expect( leap ).toBeInstanceOf( Date );
			expect( leap.getDate() ).toBe( 29 );

			const yearEnd = parseDate( '2025-12-31' );
			expect( yearEnd.getMonth() ).toBe( 11 );
			expect( yearEnd.getDate() ).toBe( 31 );
		} );
	} );

	describe( 'daysBetween', () => {
		it( 'should return 0 for the same date', () => {
			const d = new Date( '2025-09-12T00:00:00' );
			expect( daysBetween( d, d ) ).toBe( 0 );
		} );

		it( 'should return correct number of days', () => {
			const a = new Date( '2025-09-01T00:00:00' );
			const b = new Date( '2025-09-11T00:00:00' );
			expect( daysBetween( a, b ) ).toBe( 10 );
		} );

		it( 'should return negative for reversed dates', () => {
			const a = new Date( '2025-09-11T00:00:00' );
			const b = new Date( '2025-09-01T00:00:00' );
			expect( daysBetween( a, b ) ).toBe( -10 );
		} );

		it( 'should handle month boundaries', () => {
			const a = new Date( '2025-01-30T00:00:00' );
			const b = new Date( '2025-02-02T00:00:00' );
			expect( daysBetween( a, b ) ).toBe( 3 );
		} );

		it( 'should handle year boundaries', () => {
			const a = new Date( '2025-12-30T00:00:00' );
			const b = new Date( '2026-01-02T00:00:00' );
			expect( daysBetween( a, b ) ).toBe( 3 );
		} );
	} );

	describe( 'getSiteLocale', () => {
		it( 'should return the locale from window.telexSeasonTimelineLocale', () => {
			window.telexSeasonTimelineLocale = { locale: 'de-DE' };
			expect( getSiteLocale() ).toBe( 'de-DE' );
		} );

		it( 'should return undefined when locale data is not set', () => {
			const original = window.telexSeasonTimelineLocale;
			delete window.telexSeasonTimelineLocale;

			expect( getSiteLocale() ).toBeUndefined();

			window.telexSeasonTimelineLocale = original;
		} );

		afterAll( () => {
			// Restore for other tests.
			window.telexSeasonTimelineLocale = {
				locale: 'en-US',
				dateFormat: 'F j, Y',
				timeFormat: 'g:i a',
			};
		} );
	} );

	describe( 'formatDateLocalized', () => {
		it( 'should format a date with the given options', () => {
			const d = new Date( '2025-09-12T00:00:00' );
			const result = formatDateLocalized( d, {
				month: 'short',
				year: 'numeric',
			} );

			expect( typeof result ).toBe( 'string' );
			expect( result.length ).toBeGreaterThan( 0 );
		} );

		it( 'should not throw for any date', () => {
			const d = new Date( '2025-01-01T00:00:00' );
			expect( () => {
				formatDateLocalized( d, { month: 'long', day: 'numeric' } );
			} ).not.toThrow();
		} );
	} );

	describe( 'buildMonthMarkers', () => {
		it( 'should generate markers for each month in the range', () => {
			const start = new Date( '2025-09-01T00:00:00' );
			const end = new Date( '2025-12-31T00:00:00' );
			const totalDays = daysBetween( start, end ) || 1;

			const markers = buildMonthMarkers( start, end, totalDays );

			// September, October, November, December = 4 markers.
			expect( markers.length ).toBeGreaterThanOrEqual( 4 );
		} );

		it( 'should have label and left properties on each marker', () => {
			const start = new Date( '2025-09-01T00:00:00' );
			const end = new Date( '2025-10-31T00:00:00' );
			const totalDays = daysBetween( start, end ) || 1;

			const markers = buildMonthMarkers( start, end, totalDays );

			markers.forEach( ( marker ) => {
				expect( marker ).toHaveProperty( 'label' );
				expect( marker ).toHaveProperty( 'left' );
				expect( typeof marker.label ).toBe( 'string' );
				expect( typeof marker.left ).toBe( 'number' );
				expect( marker.left ).toBeGreaterThanOrEqual( 0 );
			} );
		} );

		it( 'should return first marker at 0% when start is 1st of month', () => {
			const start = new Date( '2025-09-01T00:00:00' );
			const end = new Date( '2025-09-30T00:00:00' );
			const totalDays = daysBetween( start, end ) || 1;

			const markers = buildMonthMarkers( start, end, totalDays );

			expect( markers[ 0 ].left ).toBe( 0 );
		} );

		it( 'should handle single-month ranges', () => {
			const start = new Date( '2025-09-10T00:00:00' );
			const end = new Date( '2025-09-20T00:00:00' );
			const totalDays = daysBetween( start, end ) || 1;

			const markers = buildMonthMarkers( start, end, totalDays );

			expect( markers.length ).toBeGreaterThanOrEqual( 1 );
		} );

		it( 'should handle multi-year ranges', () => {
			const start = new Date( '2025-11-01T00:00:00' );
			const end = new Date( '2026-02-28T00:00:00' );
			const totalDays = daysBetween( start, end ) || 1;

			const markers = buildMonthMarkers( start, end, totalDays );

			// Nov, Dec, Jan, Feb = at least 4 markers.
			expect( markers.length ).toBeGreaterThanOrEqual( 4 );
		} );
	} );

	describe( 'computeTodayPosition', () => {
		it( 'should return a percentage when today is within range', () => {
			const start = new Date( '2025-09-01T00:00:00' );
			const end = new Date( '2025-09-30T00:00:00' );
			const today = new Date( '2025-09-15T00:00:00' );
			const totalDays = daysBetween( start, end ) || 1;

			const position = computeTodayPosition(
				today,
				start,
				end,
				totalDays
			);

			expect( position ).not.toBeNull();
			expect( position ).toBeGreaterThan( 0 );
			expect( position ).toBeLessThan( 100 );
		} );

		it( 'should return 0 when today is the start date', () => {
			const start = new Date( '2025-09-01T00:00:00' );
			const end = new Date( '2025-09-30T00:00:00' );
			const totalDays = daysBetween( start, end ) || 1;

			const position = computeTodayPosition(
				start,
				start,
				end,
				totalDays
			);

			expect( position ).toBe( 0 );
		} );

		it( 'should return null when today is before the range', () => {
			const start = new Date( '2025-09-01T00:00:00' );
			const end = new Date( '2025-09-30T00:00:00' );
			const today = new Date( '2025-08-15T00:00:00' );
			const totalDays = daysBetween( start, end ) || 1;

			expect(
				computeTodayPosition( today, start, end, totalDays )
			).toBeNull();
		} );

		it( 'should return null when today is after the range', () => {
			const start = new Date( '2025-09-01T00:00:00' );
			const end = new Date( '2025-09-30T00:00:00' );
			const today = new Date( '2025-10-15T00:00:00' );
			const totalDays = daysBetween( start, end ) || 1;

			expect(
				computeTodayPosition( today, start, end, totalDays )
			).toBeNull();
		} );

		it( 'should return ~50% for the midpoint of the range', () => {
			const start = new Date( '2025-09-01T00:00:00' );
			const end = new Date( '2025-09-21T00:00:00' );
			const today = new Date( '2025-09-11T00:00:00' );
			const totalDays = 20;

			const position = computeTodayPosition(
				today,
				start,
				end,
				totalDays
			);

			expect( position ).toBeCloseTo( 50, 0 );
		} );
	} );
} );
