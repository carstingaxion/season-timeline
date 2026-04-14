/**
 * Tests for src/components/TimelineLegend.js
 *
 * Verifies the color legend renders swatches and labels correctly.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { render, screen } from '@testing-library/react';
import TimelineLegend from '../../components/TimelineLegend';

describe( 'TimelineLegend', () => {
	it( 'should render legend items for each color entry', () => {
		const colorLabels = {
			Musical: '#6366f1',
			Drama: '#ec4899',
			Comedy: '#f59e0b',
		};

		render( <TimelineLegend colorLabels={ colorLabels } /> );

		expect( screen.getByText( 'Musical' ) ).toBeInTheDocument();
		expect( screen.getByText( 'Drama' ) ).toBeInTheDocument();
		expect( screen.getByText( 'Comedy' ) ).toBeInTheDocument();
	} );

	it( 'should render color swatches with correct background colors', () => {
		const colorLabels = {
			Musical: '#6366f1',
		};

		const { container } = render(
			<TimelineLegend colorLabels={ colorLabels } />
		);

		const swatch = container.querySelector(
			'.telex-season-timeline__legend-swatch'
		);
		expect( swatch.style.backgroundColor ).toBe( 'rgb(99, 102, 241)' );
	} );

	it( 'should have the legend class', () => {
		const { container } = render(
			<TimelineLegend colorLabels={ {} } />
		);

		expect(
			container.querySelector( '.telex-season-timeline__legend' )
		).toBeInTheDocument();
	} );

	it( 'should handle empty color map', () => {
		const { container } = render(
			<TimelineLegend colorLabels={ {} } />
		);

		const items = container.querySelectorAll(
			'.telex-season-timeline__legend-item'
		);
		expect( items ).toHaveLength( 0 );
	} );

	it( 'should render correct number of items', () => {
		const colorLabels = {
			Musical: '#6366f1',
			Drama: '#ec4899',
		};

		const { container } = render(
			<TimelineLegend colorLabels={ colorLabels } />
		);

		const items = container.querySelectorAll(
			'.telex-season-timeline__legend-item'
		);
		expect( items ).toHaveLength( 2 );
	} );
} );
