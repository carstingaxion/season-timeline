/**
 * Tests for src/utils/constants.js
 *
 * Verifies the shared constants used across the block's utility modules.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { PALETTE, MS_PER_DAY } from '../../utils/constants';

describe( 'constants', () => {
	describe( 'PALETTE', () => {
		it( 'should be an array of 16 hex color strings', () => {
			expect( Array.isArray( PALETTE ) ).toBe( true );
			expect( PALETTE ).toHaveLength( 16 );
		} );

		it( 'should contain valid hex color codes', () => {
			PALETTE.forEach( ( color ) => {
				expect( color ).toMatch( /^#[0-9a-f]{6}$/i );
			} );
		} );

		it( 'should have unique colors', () => {
			const unique = new Set( PALETTE );
			expect( unique.size ).toBe( PALETTE.length );
		} );
	} );

	describe( 'MS_PER_DAY', () => {
		it( 'should equal 86400000 milliseconds', () => {
			expect( MS_PER_DAY ).toBe( 1000 * 60 * 60 * 24 );
			expect( MS_PER_DAY ).toBe( 86400000 );
		} );
	} );
} );
