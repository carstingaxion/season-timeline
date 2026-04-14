/**
 * Mock for @wordpress/element.
 *
 * Re-exports React hooks and utilities from the React package
 * available in the test environment.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */
const React = require( 'react' );

module.exports = {
	useState: React.useState,
	useEffect: React.useEffect,
	useMemo: React.useMemo,
	useCallback: React.useCallback,
	useRef: React.useRef,
	createElement: React.createElement,
	Fragment: React.Fragment,
	createRoot: jest.fn(),
	render: jest.fn(),
};
