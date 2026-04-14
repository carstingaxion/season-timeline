/**
 * Tests for src/hooks/useSeasons.js
 *
 * Verifies the custom hook that fetches season taxonomy terms.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { renderHook, waitFor } from '@testing-library/react';
import { useSeasons } from '../../hooks/useSeasons';

// Mock apiFetch.
jest.mock( '@wordpress/api-fetch', () => {
	const mock = jest.fn();
	mock.default = mock;
	return mock;
} );

const apiFetch = require( '@wordpress/api-fetch' );

describe( 'useSeasons', () => {
	beforeEach( () => {
		apiFetch.mockReset();
	} );

	it( 'should start with empty seasons and loading true', () => {
		apiFetch.mockReturnValue( new Promise( () => {} ) ); // Never resolves.

		const { result } = renderHook( () => useSeasons() );

		expect( result.current.seasons ).toEqual( [] );
		expect( result.current.seasonsLoading ).toBe( true );
	} );

	it( 'should populate seasons after fetch resolves', async () => {
		const mockSeasons = [
			{ id: 1, name: '2025–2026 Season' },
			{ id: 2, name: '2024–2025 Season' },
		];
		apiFetch.mockResolvedValue( mockSeasons );

		const { result } = renderHook( () => useSeasons() );

		await waitFor( () => {
			expect( result.current.seasonsLoading ).toBe( false );
		} );

		expect( result.current.seasons ).toEqual( mockSeasons );
	} );

	it( 'should handle fetch errors gracefully', async () => {
		apiFetch.mockRejectedValue( new Error( 'Network error' ) );

		const { result } = renderHook( () => useSeasons() );

		await waitFor( () => {
			expect( result.current.seasonsLoading ).toBe( false );
		} );

		expect( result.current.seasons ).toEqual( [] );
	} );

	it( 'should call apiFetch with the correct path', () => {
		apiFetch.mockResolvedValue( [] );

		renderHook( () => useSeasons() );

		expect( apiFetch ).toHaveBeenCalledWith( {
			path: '/wp/v2/season?per_page=100',
		} );
	} );

	it( 'should handle null response', async () => {
		apiFetch.mockResolvedValue( null );

		const { result } = renderHook( () => useSeasons() );

		await waitFor( () => {
			expect( result.current.seasonsLoading ).toBe( false );
		} );

		expect( result.current.seasons ).toEqual( [] );
	} );
} );
