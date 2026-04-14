/**
 * Tests for src/components/TimelinePreview.js
 *
 * Verifies the full timeline preview composition with axis, rows, and legend.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { render, screen } from '@testing-library/react';
import TimelinePreview from '../../components/TimelinePreview';

describe( 'TimelinePreview', () => {
	const validProductions = [
		{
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
		{
			id: 2,
			title: 'Hamlet',
			start_date: '2025-10-03',
			end_date: '2025-10-11',
			color_label: 'Drama',
			genre: 'Drama',
			performance_count: 6,
			formatted_start: 'Oct 3',
			formatted_end: 'Oct 11',
			formatted_perf: '6 performances',
		},
	];

	it( 'should render the timeline wrapper', () => {
		const { container } = render(
			<TimelinePreview
				productions={ validProductions }
				orderBy="upcoming"
				order="asc"
				upcomingOnly={ false }
			/>
		);

		expect(
			container.querySelector( '.telex-season-timeline__wrapper' )
		).toBeInTheDocument();
	} );

	it( 'should render the timeline axis', () => {
		const { container } = render(
			<TimelinePreview
				productions={ validProductions }
				orderBy="upcoming"
				order="asc"
				upcomingOnly={ false }
			/>
		);

		expect(
			container.querySelector( '.telex-season-timeline__axis' )
		).toBeInTheDocument();
	} );

	it( 'should render production rows', () => {
		render(
			<TimelinePreview
				productions={ validProductions }
				orderBy="upcoming"
				order="asc"
				upcomingOnly={ false }
			/>
		);

		expect( screen.getByText( 'West Side Story' ) ).toBeInTheDocument();
		expect( screen.getByText( 'Hamlet' ) ).toBeInTheDocument();
	} );

	it( 'should render the legend', () => {
		render(
			<TimelinePreview
				productions={ validProductions }
				orderBy="upcoming"
				order="asc"
				upcomingOnly={ false }
			/>
		);

		expect( screen.getByText( 'Musical' ) ).toBeInTheDocument();
		expect( screen.getByText( 'Drama' ) ).toBeInTheDocument();
	} );

	it( 'should return null for empty productions', () => {
		const { container } = render(
			<TimelinePreview
				productions={ [] }
				orderBy="upcoming"
				order="asc"
				upcomingOnly={ false }
			/>
		);

		expect( container.innerHTML ).toBe( '' );
	} );

	it( 'should return null when all productions have invalid dates', () => {
		const invalidProductions = [
			{ id: 1, title: 'Bad Show', start_date: '', end_date: '' },
		];

		const { container } = render(
			<TimelinePreview
				productions={ invalidProductions }
				orderBy="upcoming"
				order="asc"
				upcomingOnly={ false }
			/>
		);

		expect( container.innerHTML ).toBe( '' );
	} );

	it( 'should respect orderBy title sorting', () => {
		const { container } = render(
			<TimelinePreview
				productions={ validProductions }
				orderBy="title"
				order="asc"
				upcomingOnly={ false }
			/>
		);

		const rows = container.querySelectorAll( '.telex-season-timeline__row' );
		const labels = Array.from( rows ).map(
			( row ) =>
				row.querySelector( '.telex-season-timeline__production-label' ).textContent
		);

		expect( labels[ 0 ] ).toBe( 'Hamlet' );
		expect( labels[ 1 ] ).toBe( 'West Side Story' );
	} );

	it( 'should render the tracks container', () => {
		const { container } = render(
			<TimelinePreview
				productions={ validProductions }
				orderBy="upcoming"
				order="asc"
				upcomingOnly={ false }
			/>
		);

		expect(
			container.querySelector( '.telex-season-timeline__tracks' )
		).toBeInTheDocument();
	} );
} );
