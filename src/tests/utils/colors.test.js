/**
 * Tests for src/utils/colors.js
 *
 * Verifies deterministic color generation from string labels
 * and color map construction from production arrays.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { getColor, buildColorMap } from '../../utils/colors';
import { PALETTE } from '../../utils/constants';

describe( 'colors', () => {
	describe( 'getColor', () => {
		it( 'should return a valid hex color for a given label', () => {
			const color = getColor( 'Musical', 0 );
			expect( color ).toMatch( /^#[0-9a-f]{6}$/i );
		} );

		it( 'should be deterministic — same label always produces same color', () => {
			const colorA = getColor( 'Drama', 0 );
			const colorB = getColor( 'Drama', 5 );
			expect( colorA ).toBe( colorB );
		} );

		it( 'should produce different colors for different labels', () => {
			const musical = getColor( 'Musical', 0 );
			const drama = getColor( 'Drama', 0 );
			const comedy = getColor( 'Comedy', 0 );

			const unique = new Set( [ musical, drama, comedy ] );
			// At least 2 of 3 should differ (hash collisions are rare).
			expect( unique.size ).toBeGreaterThanOrEqual( 2 );
		} );

		it( 'should use index-based palette for empty labels', () => {
			expect( getColor( '', 0 ) ).toBe( PALETTE[ 0 ] );
			expect( getColor( '', 3 ) ).toBe( PALETTE[ 3 ] );
		} );

		it( 'should wrap around the palette when index exceeds length', () => {
			expect( getColor( '', PALETTE.length + 2 ) ).toBe( PALETTE[ 2 ] );
		} );

		it( 'should return a color from the palette', () => {
			const color = getColor( 'Opera', 0 );
			expect( PALETTE ).toContain( color );
		} );
	} );

	describe( 'buildColorMap', () => {
		it( 'should create a map from production color_label fields', () => {
			const productions = [
				{ color_label: 'Musical', genre: 'Musical' },
				{ color_label: 'Drama', genre: 'Drama' },
				{ color_label: 'Musical', genre: 'Musical' },
			];

			const map = buildColorMap( productions, 'color_label' );

			expect( Object.keys( map ) ).toHaveLength( 2 );
			expect( map ).toHaveProperty( 'Musical' );
			expect( map ).toHaveProperty( 'Drama' );
			expect( map.Musical ).toMatch( /^#[0-9a-f]{6}$/i );
			expect( map.Drama ).toMatch( /^#[0-9a-f]{6}$/i );
		} );

		it( 'should use "Unknown" as key for empty labels', () => {
			const productions = [
				{ color_label: '', genre: '' },
			];

			const map = buildColorMap( productions, 'color_label' );

			expect( map ).toHaveProperty( 'Unknown' );
		} );

		it( 'should fall back to genre field when color_label is missing', () => {
			const productions = [
				{ genre: 'Comedy' },
			];

			const map = buildColorMap( productions, 'color_label' );

			expect( map ).toHaveProperty( 'Comedy' );
		} );

		it( 'should handle empty productions array', () => {
			const map = buildColorMap( [], 'color_label' );
			expect( Object.keys( map ) ).toHaveLength( 0 );
		} );

		it( 'should assign consistent colors for the same label', () => {
			const productions = [
				{ color_label: 'Dance' },
			];

			const map = buildColorMap( productions, 'color_label' );
			const expected = getColor( 'Dance', 0 );

			expect( map.Dance ).toBe( expected );
		} );
	} );
} );
