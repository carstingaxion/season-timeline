/**
 * Tests for src/components/TimelineRow.js
 *
 * Verifies the rendering of a single production row with label and bar.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { render, screen } from '@testing-library/react';
import TimelineRow from '../../components/TimelineRow';

describe( 'TimelineRow', () => {
	const defaultProps = {
		production: {
			id: 1,
			title: 'West Side Story',
			start_date: '2025-09-12',
			end_date: '2025-09-21',
			color_label: 'Musical',
			genre: 'Musical',
			performance_count: 8,
			formatted_start: 'Sep 12',
			formatted_end: 'Sep 21',
			formatted_perf: '8 performances',
		},
		timelineStart: new Date( '2025-09-01T00:00:00' ),
		totalDays: 60,
		colorLabels: {
			Musical: '#6366f1',
			Drama: '#ec4899',
		},
	};

	it( 'should render the production title as a label', () => {
		render( <TimelineRow { ...defaultProps } /> );

		expect( screen.getByText( 'West Side Story' ) ).toBeInTheDocument();
	} );

	it( 'should render the bar with the correct background color', () => {
		const { container } = render( <TimelineRow { ...defaultProps } /> );

		const bar = container.querySelector( '.telex-season-timeline__bar' );
		expect( bar.style.backgroundColor ).toBe( 'rgb(99, 102, 241)' ); // #6366f1.
	} );

	it( 'should position the bar correctly', () => {
		const { container } = render( <TimelineRow { ...defaultProps } /> );

		const bar = container.querySelector( '.telex-season-timeline__bar' );

		// Start is Sep 12, timeline starts Sep 1 → 11 days offset.
		// Left = (11 / 60) * 100 ≈ 18.33%.
		const leftVal = parseFloat( bar.style.left );
		expect( leftVal ).toBeCloseTo( 18.33, 0 );
	} );

	it( 'should calculate the bar width correctly', () => {
		const { container } = render( <TimelineRow { ...defaultProps } /> );

		const bar = container.querySelector( '.telex-season-timeline__bar' );

		// Duration: Sep 12 to Sep 21 = 9 days.
		// Width = (9 / 60) * 100 = 15%.
		const widthVal = parseFloat( bar.style.width );
		expect( widthVal ).toBeCloseTo( 15, 0 );
	} );

	it( 'should return null for a production with invalid dates', () => {
		const props = {
			...defaultProps,
			production: {
				...defaultProps.production,
				start_date: '',
				end_date: '',
			},
		};

		const { container } = render( <TimelineRow { ...props } /> );

		expect( container.innerHTML ).toBe( '' );
	} );

	it( 'should have the bar-text element inside the bar', () => {
		const { container } = render( <TimelineRow { ...defaultProps } /> );

		const barText = container.querySelector( '.telex-season-timeline__bar-text' );
		expect( barText ).toBeInTheDocument();
		expect( barText.textContent ).toBe( 'West Side Story' );
	} );

	it( 'should use "Unknown" for empty color_label', () => {
		const props = {
			...defaultProps,
			production: {
				...defaultProps.production,
				color_label: '',
				genre: '',
			},
			colorLabels: {
				Unknown: '#f59e0b',
			},
		};

		const { container } = render( <TimelineRow { ...props } /> );

		const bar = container.querySelector( '.telex-season-timeline__bar' );
		expect( bar.style.backgroundColor ).toBe( 'rgb(245, 158, 11)' ); // #f59e0b.
	} );

	it( 'should have the row class', () => {
		const { container } = render( <TimelineRow { ...defaultProps } /> );

		expect(
			container.querySelector( '.telex-season-timeline__row' )
		).toBeInTheDocument();
	} );

	it( 'should have the bar-track class', () => {
		const { container } = render( <TimelineRow { ...defaultProps } /> );

		expect(
			container.querySelector( '.telex-season-timeline__bar-track' )
		).toBeInTheDocument();
	} );
} );
