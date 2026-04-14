/**
 * Mock for @wordpress/data.
 *
 * Provides a mock useSelect hook that returns an empty array by default.
 * Tests can override this via jest.mock() for specific scenarios.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Mock useSelect — calls the selector with a mock select function.
 *
 * @param {Function} mapSelect - The selector callback.
 * @param {Array}    deps      - Dependency array.
 * @return {*} The result of mapSelect.
 */
const useSelect = ( mapSelect, deps ) => {
	const mockSelect = () => ( {
		getTaxonomies: () => [
			{
				slug: 'gatherpress_topic',
				name: 'Topics',
				types: [ 'gatherpress_event' ],
				visibility: { public: true },
			},
			{
				slug: '_gatherpress_venue',
				name: 'Venues',
				types: [ 'gatherpress_event' ],
				visibility: { public: true },
			},
		],
	} );
	return mapSelect( mockSelect );
};

/**
 * Mock useDispatch — returns an empty object.
 *
 * @return {Object} Empty dispatch methods.
 */
const useDispatch = () => ( {} );

module.exports = { useSelect, useDispatch };
