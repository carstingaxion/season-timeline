/**
 * Mock for @wordpress/blocks.
 *
 * Provides a no-op registerBlockType for the index.js entry point.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

module.exports = {
	/**
	 * Mock registerBlockType — records the call but does nothing.
	 *
	 * @param {string} name     - Block name.
	 * @param {Object} settings - Block settings.
	 */
	registerBlockType: jest.fn(),
};
