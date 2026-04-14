/**
 * Tests for src/components/TimelineAxis.js
 *
 * Verifies the month axis rendering and optional today marker.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { render, screen } from '@testing-library/react';
import TimelineAxis from '../../components/TimelineAxis';

describe( 'TimelineAxis', () => {
	it( 'should render month labels', () => {
		const markers = [
			{ label: 'Sep 2025', left: 0 },
			{ label: 'Oct 2025', left: 25 },
			{ label: 'Nov 2025', left: 50 },
		];

		render( <TimelineAxis monthMarkers={ markers } todayLeft={ null } /> );

		expect( screen.getByText( 'Sep 2025' ) ).toBeInTheDocument();
		expect( screen.getByText( 'Oct 2025' ) ).toBeInTheDocument();
		expect( screen.getByText( 'Nov 2025' ) ).toBeInTheDocument();
	} );

	it( 'should position month labels with correct left offset', () => {
		const markers = [
			{ label: 'Sep 2025', left: 10 },
		];

		const { container } = render(
			<TimelineAxis monthMarkers={ markers } todayLeft={ null } />
		);

		const label = container.querySelector( '.telex-season-timeline__month-label' );
		expect( label.style.left ).toBe( '10%' );
	} );

	it( 'should render the today marker when todayLeft is provided', () => {
		render( <TimelineAxis monthMarkers={ [] } todayLeft={ 42 } /> );

		expect( screen.getByText( 'Today' ) ).toBeInTheDocument();
	} );

	it( 'should not render the today marker when todayLeft is null', () => {
		render( <TimelineAxis monthMarkers={ [] } todayLeft={ null } /> );

		expect( screen.queryByText( 'Today' ) ).toBeNull();
	} );

	it( 'should position the today marker correctly', () => {
		const { container } = render(
			<TimelineAxis monthMarkers={ [] } todayLeft={ 65 } />
		);

		const marker = container.querySelector( '.telex-season-timeline__today-marker' );
		expect( marker.style.left ).toBe( '65%' );
	} );

	it( 'should have the axis class', () => {
		const { container } = render(
			<TimelineAxis monthMarkers={ [] } todayLeft={ null } />
		);

		expect(
			container.querySelector( '.telex-season-timeline__axis' )
		).toBeInTheDocument();
	} );

	it( 'should handle empty markers array', () => {
		const { container } = render(
			<TimelineAxis monthMarkers={ [] } todayLeft={ null } />
		);

		const labels = container.querySelectorAll( '.telex-season-timeline__month-label' );
		expect( labels ).toHaveLength( 0 );
	} );
} );
