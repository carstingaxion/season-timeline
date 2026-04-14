/**
 * Tests for src/edit.js
 *
 * Verifies the Edit component renders correct states:
 * placeholder, loading, empty, and timeline preview.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { render, screen, waitFor } from '@testing-library/react';
import Edit from '../../edit';

// Mock apiFetch.
jest.mock( '@wordpress/api-fetch', () => {
	const mock = jest.fn( () => Promise.resolve( [] ) );
	mock.default = mock;
	return mock;
} );

const apiFetch = require( '@wordpress/api-fetch' );

describe( 'Edit', () => {
	const defaultProps = {
		attributes: {
			seasonId: 0,
			colorBy: 'gatherpress_topic',
			orderBy: 'upcoming',
			order: 'asc',
			upcomingOnly: false,
		},
		setAttributes: jest.fn(),
	};

	beforeEach( () => {
		apiFetch.mockReset();
		apiFetch.mockImplementation( ( { path } ) => {
			if ( path.includes( '/wp/v2/season' ) ) {
				return Promise.resolve( [
					{ id: 1, name: '2025–2026 Season' },
				] );
			}
			return Promise.resolve( [] );
		} );
		defaultProps.setAttributes.mockClear();
	} );

	it( 'should render placeholder when no season is selected', async () => {
		render( <Edit { ...defaultProps } /> );

		await waitFor( () => {
			expect( screen.getByTestId( 'placeholder' ) ).toBeInTheDocument();
		} );
	} );

	it( 'should show the season selector in the placeholder', async () => {
		render( <Edit { ...defaultProps } /> );

		await waitFor( () => {
			expect( screen.getByText( '2025–2026 Season' ) ).toBeInTheDocument();
		} );
	} );

	it( 'should show empty state when season has no productions', async () => {
		const props = {
			...defaultProps,
			attributes: { ...defaultProps.attributes, seasonId: 1 },
		};

		render( <Edit { ...props } /> );

		await waitFor( () => {
			expect(
				screen.getByText(
					'No productions with performance dates found for this season.'
				)
			).toBeInTheDocument();
		} );
	} );

	it( 'should render timeline when productions are available', async () => {
		apiFetch.mockImplementation( ( { path } ) => {
			if ( path.includes( '/wp/v2/season' ) ) {
				return Promise.resolve( [ { id: 1, name: 'Test' } ] );
			}
			if ( path.includes( '/telex-season-timeline/v1/' ) ) {
				return Promise.resolve( [
					{
						id: 1,
						title: 'West Side Story',
						start_date: '2025-09-12',
						end_date: '2025-09-21',
						color_label: 'Musical',
						genre: 'Musical',
						performance_count: 8,
					},
				] );
			}
			return Promise.resolve( [] );
		} );

		const props = {
			...defaultProps,
			attributes: { ...defaultProps.attributes, seasonId: 1 },
		};

		render( <Edit { ...props } /> );

		await waitFor( () => {
			expect( screen.getByText( 'West Side Story' ) ).toBeInTheDocument();
		} );
	} );

	it( 'should have the block wrapper class', () => {
		const { container } = render( <Edit { ...defaultProps } /> );

		expect(
			container.querySelector(
				'.wp-block-telex-block-telex-season-timeline'
			)
		).toBeInTheDocument();
	} );

	it( 'should render inspector controls', async () => {
		render( <Edit { ...defaultProps } /> );

		await waitFor( () => {
			expect( screen.getByTestId( 'inspector-controls' ) ).toBeInTheDocument();
		} );
	} );
} );
