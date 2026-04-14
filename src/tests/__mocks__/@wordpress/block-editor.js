/**
 * Mock for @wordpress/block-editor.
 *
 * Provides minimal mocks for block editor components and hooks.
 *
 * @package
 * @since   0.1.0
 */
const React = require( 'react' );

module.exports = {
	/**
	 * Mock useBlockProps — returns an object with a className.
	 *
	 * @return {Object} Block props.
	 */
	useBlockProps: () => ( {
		className: 'wp-block-telex-block-telex-season-timeline',
	} ),

	/**
	 * Mock InspectorControls — renders children directly.
	 *
	 * @param {Object} props          - Component props.
	 * @param          props.children
	 * @return {JSX.Element} Children.
	 */
	InspectorControls: ( { children } ) =>
		React.createElement(
			'div',
			{ 'data-testid': 'inspector-controls' },
			children
		),
};
