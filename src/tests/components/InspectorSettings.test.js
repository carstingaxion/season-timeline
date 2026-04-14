/**
 * Tests for src/components/InspectorSettings.js
 *
 * Verifies the sidebar panel renders correct controls and
 * handles attribute changes.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { render, screen } from '@testing-library/react';
import InspectorSettings from '../../components/InspectorSettings';

describe( 'InspectorSettings', () => {
	const defaultProps = {
		attributes: {
			seasonId: 0,
			colorBy: 'gatherpress_topic',
			orderBy: 'upcoming',
			order: 'asc',
			upcomingOnly: false,
		},
		setAttributes: jest.fn(),
		seasonOptions: [
			{ label: '— Select a Season —', value: 0 },
			{ label: '2025–2026 Season', value: 1 },
		],
		eventTaxonomies: [
			{ slug: 'gatherpress_topic', name: 'Topics' },
			{ slug: '_gatherpress_venue', name: 'Venues' },
		],
		showColorByDropdown: true,
	};

	beforeEach( () => {
		defaultProps.setAttributes.mockClear();
	} );

	it( 'should render the Season dropdown', () => {
		render( <InspectorSettings { ...defaultProps } /> );

		expect( screen.getByText( 'Season' ) ).toBeInTheDocument();
	} );

	it( 'should render the Color By dropdown when showColorByDropdown is true', () => {
		render( <InspectorSettings { ...defaultProps } /> );

		expect( screen.getByText( 'Color By' ) ).toBeInTheDocument();
	} );

	it( 'should hide the Color By dropdown when showColorByDropdown is false', () => {
		render(
			<InspectorSettings
				{ ...defaultProps }
				showColorByDropdown={ false }
			/>
		);

		expect( screen.queryByText( 'Color By' ) ).toBeNull();
	} );

	it( 'should render the Order By dropdown', () => {
		render( <InspectorSettings { ...defaultProps } /> );

		expect( screen.getByText( 'Order By' ) ).toBeInTheDocument();
	} );

	it( 'should render the order toggle with "Ascending" label', () => {
		render( <InspectorSettings { ...defaultProps } /> );

		expect( screen.getByText( 'Ascending' ) ).toBeInTheDocument();
	} );

	it( 'should render "Descending" label when order is desc', () => {
		const props = {
			...defaultProps,
			attributes: { ...defaultProps.attributes, order: 'desc' },
		};

		render( <InspectorSettings { ...props } /> );

		expect( screen.getByText( 'Descending' ) ).toBeInTheDocument();
	} );

	it( 'should render the Upcoming Only toggle', () => {
		render( <InspectorSettings { ...defaultProps } /> );

		expect( screen.getByText( 'Upcoming only' ) ).toBeInTheDocument();
	} );

	it( 'should show contextual help for ascending order', () => {
		render( <InspectorSettings { ...defaultProps } /> );

		expect(
			screen.getByText( 'Earliest or A–Z first.' )
		).toBeInTheDocument();
	} );

	it( 'should show contextual help for descending order', () => {
		const props = {
			...defaultProps,
			attributes: { ...defaultProps.attributes, order: 'desc' },
		};

		render( <InspectorSettings { ...props } /> );

		expect(
			screen.getByText( 'Latest or Z–A first.' )
		).toBeInTheDocument();
	} );

	it( 'should render season options in the dropdown', () => {
		render( <InspectorSettings { ...defaultProps } /> );

		expect( screen.getByText( '2025–2026 Season' ) ).toBeInTheDocument();
	} );

	it( 'should render taxonomy options in the Color By dropdown', () => {
		render( <InspectorSettings { ...defaultProps } /> );

		expect( screen.getByText( 'Topics' ) ).toBeInTheDocument();
		expect( screen.getByText( 'Venues' ) ).toBeInTheDocument();
	} );
} );
