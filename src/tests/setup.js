/**
 * Jest setup file for the Season at a Glance Timeline block.
 *
 * Configures global mocks for WordPress dependencies and browser APIs
 * that are not available in the jsdom test environment.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Mock window.telexSeasonTimelineLocale for locale-aware functions.
 *
 * @since 0.1.0
 */
window.telexSeasonTimelineLocale = {
	locale: 'en-US',
	dateFormat: 'F j, Y',
	timeFormat: 'g:i a',
};

/**
 * Mock IntersectionObserver for view.js tests.
 *
 * @since 0.1.0
 */
class MockIntersectionObserver {
	constructor( callback ) {
		this.callback = callback;
		this.entries = [];
	}

	observe( element ) {
		// Immediately trigger as intersecting for test purposes.
		this.callback( [
			{ target: element, isIntersecting: true },
		] );
	}

	unobserve() {}

	disconnect() {}
}

window.IntersectionObserver = MockIntersectionObserver;
