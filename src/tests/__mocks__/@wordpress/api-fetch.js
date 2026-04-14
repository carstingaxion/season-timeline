/**
 * Mock for @wordpress/api-fetch.
 *
 * Returns a resolved promise with an empty array by default.
 * Tests can override this via jest.mock() for specific scenarios.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Mock apiFetch — resolves with an empty array.
 *
 * @return {Promise<Array>} Empty data.
 */
const apiFetch = jest.fn( () => Promise.resolve( [] ) );

module.exports = apiFetch;
module.exports.default = apiFetch;
