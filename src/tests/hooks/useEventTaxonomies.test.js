/**
 * Tests for src/hooks/useEventTaxonomies.js
 *
 * Verifies the custom hook that discovers public taxonomies
 * on the gatherpress_event post type.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { renderHook } from '@testing-library/react';
import { useEventTaxonomies } from '../../hooks/useEventTaxonomies';

describe( 'useEventTaxonomies', () => {
	it( 'should return event taxonomies from the core store', () => {
		const setAttributes = jest.fn();

		const { result } = renderHook( () =>
			useEventTaxonomies( 'gatherpress_topic', setAttributes )
		);

		expect( result.current.eventTaxonomies ).toHaveLength( 2 );
		expect( result.current.eventTaxonomies[ 0 ].slug ).toBe( 'gatherpress_topic' );
		expect( result.current.eventTaxonomies[ 1 ].slug ).toBe( '_gatherpress_venue' );
	} );

	it( 'should show the dropdown when multiple taxonomies are available', () => {
		const setAttributes = jest.fn();

		const { result } = renderHook( () =>
			useEventTaxonomies( 'gatherpress_topic', setAttributes )
		);

		expect( result.current.showColorByDropdown ).toBe( true );
	} );

	it( 'should auto-select single taxonomy when only one is available', () => {
		// Override useSelect to return a single taxonomy.
		jest.doMock( '@wordpress/data', () => ( {
			useSelect: ( mapSelect ) => {
				const mockSelect = () => ( {
					getTaxonomies: () => [
						{
							slug: 'gatherpress_topic',
							name: 'Topics',
							types: [ 'gatherpress_event' ],
							visibility: { public: true },
						},
					],
				} );
				return mapSelect( mockSelect );
			},
			useDispatch: () => ( {} ),
		} ) );

		// Clear module cache to use the new mock.
		jest.resetModules();
		const { useEventTaxonomies: freshHook } = require( '../../hooks/useEventTaxonomies' );
		const setAttributes = jest.fn();

		const { result } = renderHook( () =>
			freshHook( 'wrong_slug', setAttributes )
		);

		expect( result.current.showColorByDropdown ).toBe( false );
		expect( result.current.eventTaxonomies ).toHaveLength( 1 );

		// Restore the original mock.
		jest.dontMock( '@wordpress/data' );
		jest.resetModules();
	} );
} );
