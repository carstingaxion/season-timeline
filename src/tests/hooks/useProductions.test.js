/**
 * Tests for src/hooks/useProductions.js
 *
 * Verifies the custom hook that fetches productions for a season.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { renderHook, waitFor } from '@testing-library/react';
import { useProductions } from '../../hooks/useProductions';

// Mock apiFetch.
jest.mock( '@wordpress/api-fetch', () => {
	const mock = jest.fn();
	mock.default = mock;
	return mock;
} );

const apiFetch = require( '@wordpress/api-fetch' );

describe( 'useProductions', () => {
	beforeEach( () => {
		apiFetch.mockReset();
	} );

	it( 'should return empty productions when seasonId is 0', () => {
		const { result } = renderHook( () =>
			useProductions( 0, 'gatherpress_topic' )
		);

		expect( result.current.productions ).toEqual( [] );
		expect( result.current.loading ).toBe( false );
	} );

	it( 'should fetch productions when seasonId is provided', async () => {
		const mockProductions = [
			{ id: 1, title: 'West Side Story', start_date: '2025-09-12', end_date: '2025-09-21' },
		];
		apiFetch.mockResolvedValue( mockProductions );

		const { result } = renderHook( () =>
			useProductions( 42, 'gatherpress_topic' )
		);

		await waitFor( () => {
			expect( result.current.loading ).toBe( false );
		} );

		expect( result.current.productions ).toEqual( mockProductions );
	} );

	it( 'should call apiFetch with correct URL including color_by', () => {
		apiFetch.mockResolvedValue( [] );

		renderHook( () => useProductions( 42, '_gatherpress_venue' ) );

		expect( apiFetch ).toHaveBeenCalledWith( {
			path: '/telex-season-timeline/v1/productions/42?color_by=_gatherpress_venue',
		} );
	} );

	it( 'should refetch when seasonId changes', async () => {
		apiFetch.mockResolvedValue( [] );

		const { rerender } = renderHook(
			( { seasonId } ) => useProductions( seasonId, 'gatherpress_topic' ),
			{ initialProps: { seasonId: 1 } }
		);

		await waitFor( () => {
			expect( apiFetch ).toHaveBeenCalledTimes( 1 );
		} );

		rerender( { seasonId: 2 } );

		await waitFor( () => {
			expect( apiFetch ).toHaveBeenCalledTimes( 2 );
		} );
	} );

	it( 'should refetch when colorBy changes', async () => {
		apiFetch.mockResolvedValue( [] );

		const { rerender } = renderHook(
			( { colorBy } ) => useProductions( 42, colorBy ),
			{ initialProps: { colorBy: 'gatherpress_topic' } }
		);

		await waitFor( () => {
			expect( apiFetch ).toHaveBeenCalledTimes( 1 );
		} );

		rerender( { colorBy: '_gatherpress_venue' } );

		await waitFor( () => {
			expect( apiFetch ).toHaveBeenCalledTimes( 2 );
		} );
	} );

	it( 'should handle fetch errors gracefully', async () => {
		apiFetch.mockRejectedValue( new Error( 'API Error' ) );

		const { result } = renderHook( () =>
			useProductions( 42, 'gatherpress_topic' )
		);

		await waitFor( () => {
			expect( result.current.loading ).toBe( false );
		} );

		expect( result.current.productions ).toEqual( [] );
	} );

	it( 'should handle null response', async () => {
		apiFetch.mockResolvedValue( null );

		const { result } = renderHook( () =>
			useProductions( 42, 'gatherpress_topic' )
		);

		await waitFor( () => {
			expect( result.current.loading ).toBe( false );
		} );

		expect( result.current.productions ).toEqual( [] );
	} );
} );
