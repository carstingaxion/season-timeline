/**
 * Mock for @wordpress/components.
 *
 * Provides minimal functional mocks for all WordPress components
 * used by the block's editor UI.
 *
 * @package
 * @since   0.1.0
 */
const React = require( 'react' );

module.exports = {
	/**
	 * Mock SelectControl.
	 *
	 * @param {Object} props          - Component props.
	 * @param          props.label
	 * @param          props.value
	 * @param          props.options
	 * @param          props.onChange
	 * @return {JSX.Element} A select element.
	 */
	SelectControl: ( { label, value, options, onChange } ) =>
		React.createElement(
			'div',
			{ 'data-testid': `select-${ label }` },
			React.createElement( 'label', null, label ),
			React.createElement(
				'select',
				{
					value,
					onChange: ( e ) => onChange( e.target.value ),
				},
				( options || [] ).map( ( opt ) =>
					React.createElement(
						'option',
						{ key: opt.value, value: opt.value },
						opt.label
					)
				)
			)
		),

	/**
	 * Mock ToggleControl.
	 *
	 * @param {Object} props          - Component props.
	 * @param          props.label
	 * @param          props.help
	 * @param          props.checked
	 * @param          props.onChange
	 * @return {JSX.Element} A checkbox input.
	 */
	ToggleControl: ( { label, help, checked, onChange } ) =>
		React.createElement(
			'div',
			{ 'data-testid': `toggle-${ label }` },
			React.createElement( 'label', null, label ),
			React.createElement( 'input', {
				type: 'checkbox',
				checked,
				onChange: ( e ) => onChange( e.target.checked ),
			} ),
			help && React.createElement( 'span', { className: 'help' }, help )
		),

	/**
	 * Mock Spinner.
	 *
	 * @return {JSX.Element} A loading indicator.
	 */
	Spinner: () =>
		React.createElement(
			'span',
			{ 'data-testid': 'spinner' },
			'Loading...'
		),

	/**
	 * Mock Placeholder.
	 *
	 * @param {Object} props              - Component props.
	 * @param          props.icon
	 * @param          props.label
	 * @param          props.instructions
	 * @param          props.children
	 * @return {JSX.Element} A placeholder div.
	 */
	Placeholder: ( { icon, label, instructions, children } ) =>
		React.createElement(
			'div',
			{ 'data-testid': 'placeholder' },
			React.createElement( 'span', null, label ),
			instructions && React.createElement( 'p', null, instructions ),
			children
		),

	/**
	 * Mock PanelBody.
	 *
	 * @param {Object} props          - Component props.
	 * @param          props.title
	 * @param          props.children
	 * @return {JSX.Element} A panel div.
	 */
	PanelBody: ( { title, children } ) =>
		React.createElement(
			'div',
			{ 'data-testid': `panel-${ title }` },
			children
		),
};
