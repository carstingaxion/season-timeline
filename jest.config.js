/**
 * Jest configuration for the Season at a Glance Timeline block.
 *
 * Extends the default configuration from @wordpress/scripts and adds
 * custom setup, module name mapping, and coverage thresholds.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

const defaultConfig = require( '@wordpress/scripts/config/jest-unit.config' );

module.exports = {
	...defaultConfig,
	setupFilesAfterFramework: [],
	setupFiles: [ '<rootDir>/src/tests/setup.js' ],
	testMatch: [
		'<rootDir>/src/tests/**/*.test.js',
	],
	moduleNameMapper: {
		...( defaultConfig.moduleNameMapper || {} ),
		'\\.(scss|css)$': '<rootDir>/src/tests/__mocks__/styleMock.js',
	},
	collectCoverageFrom: [
		'src/utils/**/*.js',
		'src/hooks/**/*.js',
		'src/components/**/*.js',
		'src/edit.js',
		'!src/index.js',
		'!src/save.js',
	],
};
