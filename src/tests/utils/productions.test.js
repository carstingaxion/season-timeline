/**
 * Tests for src/utils/productions.js
 *
 * Verifies production sorting, filtering, and timeline range computation.
 *
 * @package
 * @since   0.1.0
 */

import {
	sortProductions,
	filterProductions,
	computeTimelineRange,
} from '../../utils/productions';

/**
 * Sample production data for testing.
 *
 * @type {Array}
 */
const sampleProductions = [
	{
		id: 1,
		title: 'West Side Story',
		start_date: '2025-09-12',
		end_date: '2025-09-21',
	},
	{
		id: 2,
		title: "A Doll's House",
		start_date: '2025-10-03',
		end_date: '2025-10-11',
	},
	{
		id: 3,
		title: 'Chicago',
		start_date: '2025-11-08',
		end_date: '2025-11-16',
	},
];

describe( 'productions', () => {
	describe( 'sortProductions', () => {
		it( 'should sort by upcoming (start_date) ascending', () => {
			const shuffled = [
				sampleProductions[ 2 ],
				sampleProductions[ 0 ],
				sampleProductions[ 1 ],
			];
			const sorted = sortProductions( shuffled, 'upcoming', 'asc' );

			expect( sorted[ 0 ].title ).toBe( 'West Side Story' );
			expect( sorted[ 1 ].title ).toBe( "A Doll's House" );
			expect( sorted[ 2 ].title ).toBe( 'Chicago' );
		} );

		it( 'should sort by upcoming descending', () => {
			const sorted = sortProductions(
				sampleProductions,
				'upcoming',
				'desc'
			);

			expect( sorted[ 0 ].title ).toBe( 'Chicago' );
			expect( sorted[ 2 ].title ).toBe( 'West Side Story' );
		} );

		it( 'should sort by title ascending', () => {
			const sorted = sortProductions( sampleProductions, 'title', 'asc' );

			expect( sorted[ 0 ].title ).toBe( "A Doll's House" );
			expect( sorted[ 1 ].title ).toBe( 'Chicago' );
			expect( sorted[ 2 ].title ).toBe( 'West Side Story' );
		} );

		it( 'should sort by title descending', () => {
			const sorted = sortProductions(
				sampleProductions,
				'title',
				'desc'
			);

			expect( sorted[ 0 ].title ).toBe( 'West Side Story' );
			expect( sorted[ 2 ].title ).toBe( "A Doll's House" );
		} );

		it( 'should not mutate the original array', () => {
			const original = [ ...sampleProductions ];
			sortProductions( original, 'title', 'asc' );

			expect( original[ 0 ].title ).toBe( sampleProductions[ 0 ].title );
		} );

		it( 'should handle empty array', () => {
			expect( sortProductions( [], 'upcoming', 'asc' ) ).toEqual( [] );
		} );

		it( 'should handle single-item array', () => {
			const result = sortProductions(
				[ sampleProductions[ 0 ] ],
				'upcoming',
				'asc'
			);
			expect( result ).toHaveLength( 1 );
			expect( result[ 0 ].title ).toBe( 'West Side Story' );
		} );
	} );

	describe( 'filterProductions', () => {
		it( 'should filter out productions without start_date', () => {
			const prods = [
				{
					title: 'Valid',
					start_date: '2025-09-01',
					end_date: '2025-09-10',
				},
				{ title: 'No Start', start_date: '', end_date: '2025-09-10' },
			];

			const result = filterProductions( prods, false, new Date() );

			expect( result ).toHaveLength( 1 );
			expect( result[ 0 ].title ).toBe( 'Valid' );
		} );

		it( 'should filter out productions without end_date', () => {
			const prods = [
				{
					title: 'Valid',
					start_date: '2025-09-01',
					end_date: '2025-09-10',
				},
				{ title: 'No End', start_date: '2025-09-01', end_date: '' },
			];

			const result = filterProductions( prods, false, new Date() );

			expect( result ).toHaveLength( 1 );
		} );

		it( 'should keep all valid productions when upcomingOnly is false', () => {
			const today = new Date( '2025-10-01T00:00:00' );
			const result = filterProductions( sampleProductions, false, today );

			expect( result ).toHaveLength( 3 );
		} );

		it( 'should exclude past productions when upcomingOnly is true', () => {
			const today = new Date( '2025-10-01T00:00:00' );
			const result = filterProductions( sampleProductions, true, today );

			// WSS ends 2025-09-21 which is before Oct 1 → excluded.
			expect( result ).toHaveLength( 2 );
			expect(
				result.find( ( p ) => p.title === 'West Side Story' )
			).toBeUndefined();
		} );

		it( 'should keep productions ending today when upcomingOnly is true', () => {
			const today = new Date( '2025-09-21T00:00:00' );
			const result = filterProductions( sampleProductions, true, today );

			// WSS ends 2025-09-21 which equals today → should be included.
			expect(
				result.find( ( p ) => p.title === 'West Side Story' )
			).toBeDefined();
		} );

		it( 'should return empty array when all are filtered out', () => {
			const today = new Date( '2026-01-01T00:00:00' );
			const result = filterProductions( sampleProductions, true, today );

			expect( result ).toHaveLength( 0 );
		} );

		it( 'should handle empty input', () => {
			expect( filterProductions( [], false, new Date() ) ).toEqual( [] );
		} );
	} );

	describe( 'computeTimelineRange', () => {
		it( 'should return the correct start, end, and totalDays', () => {
			const range = computeTimelineRange(
				sampleProductions,
				false,
				new Date()
			);

			expect( range ).not.toBeNull();
			expect( range.start.getFullYear() ).toBe( 2025 );
			expect( range.start.getMonth() ).toBe( 8 ); // September.
			expect( range.end.getMonth() ).toBe( 10 ); // November.
			expect( range.totalDays ).toBeGreaterThan( 0 );
		} );

		it( 'should clip start to today when upcomingOnly is true and today is after start', () => {
			const today = new Date( '2025-10-01T00:00:00' );
			const range = computeTimelineRange(
				sampleProductions,
				true,
				today
			);

			expect( range.start.getTime() ).toBe( today.getTime() );
		} );

		it( 'should not clip start when today is before the earliest production', () => {
			const today = new Date( '2025-01-01T00:00:00' );
			const range = computeTimelineRange(
				sampleProductions,
				true,
				today
			);

			expect( range.start.getMonth() ).toBe( 8 ); // September — not clipped.
		} );

		it( 'should return null for empty array', () => {
			expect( computeTimelineRange( [], false, new Date() ) ).toBeNull();
		} );

		it( 'should return totalDays >= 1', () => {
			const singleDay = [
				{ start_date: '2025-09-15', end_date: '2025-09-15' },
			];

			const range = computeTimelineRange( singleDay, false, new Date() );

			expect( range.totalDays ).toBeGreaterThanOrEqual( 1 );
		} );

		it( 'should handle productions spanning multiple years', () => {
			const prods = [
				{ start_date: '2025-09-01', end_date: '2025-09-30' },
				{ start_date: '2026-05-01', end_date: '2026-06-15' },
			];

			const range = computeTimelineRange( prods, false, new Date() );

			expect( range.totalDays ).toBeGreaterThan( 200 );
		} );
	} );
} );
