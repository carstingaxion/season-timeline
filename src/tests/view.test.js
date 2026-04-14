/**
 * Tests for src/view.js
 *
 * Verifies the frontend IIFE initialisation, event delegation,
 * tooltip behaviour, and zoom state management.
 *
 * Since view.js is an IIFE that operates on DOM elements, we test it
 * by including the script and setting up the DOM before each test.
 *
 * @package
 * @since   0.1.0
 */

describe( 'view.js frontend interactivity', () => {
	/**
	 * Creates a minimal timeline DOM structure for testing.
	 *
	 * @return {HTMLElement} The block element.
	 */
	function createTimelineDOM() {
		const block = document.createElement( 'div' );
		block.className = 'wp-block-telex-block-telex-season-timeline';

		const wrapper = document.createElement( 'div' );
		wrapper.className = 'telex-season-timeline__wrapper';

		const axis = document.createElement( 'div' );
		axis.className = 'telex-season-timeline__axis';
		wrapper.appendChild( axis );

		const todayLine = document.createElement( 'div' );
		todayLine.className = 'telex-season-timeline__today-line';
		wrapper.appendChild( todayLine );

		const tracks = document.createElement( 'div' );
		tracks.className = 'telex-season-timeline__tracks';

		const row = document.createElement( 'div' );
		row.className = 'telex-season-timeline__row';
		row.setAttribute( 'data-production-id', '123' );

		const label = document.createElement( 'span' );
		label.className = 'telex-season-timeline__production-label';

		const trigger = document.createElement( 'button' );
		trigger.className = 'telex-season-timeline__production-trigger';
		trigger.setAttribute( 'data-production-id', '123' );
		trigger.textContent = 'West Side Story';
		label.appendChild( trigger );
		row.appendChild( label );

		const barTrack = document.createElement( 'div' );
		barTrack.className = 'telex-season-timeline__bar-track';

		const bar = document.createElement( 'div' );
		bar.className = 'telex-season-timeline__bar';
		bar.setAttribute( 'data-production-id', '123' );
		bar.setAttribute( 'data-title', 'West Side Story' );
		bar.setAttribute( 'data-color', '#6366f1' );
		bar.setAttribute( 'data-start', '2025-09-12' );
		bar.setAttribute( 'data-end', '2025-09-21' );
		bar.setAttribute( 'data-events', '[]' );
		bar.setAttribute( 'data-excerpt', '' );
		bar.setAttribute( 'data-thumbnail', '' );
		bar.setAttribute( 'data-url', '/productions/west-side-story/' );
		bar.setAttribute( 'tabindex', '0' );

		const tooltip = document.createElement( 'span' );
		tooltip.className = 'telex-season-timeline__tooltip';
		bar.appendChild( tooltip );

		barTrack.appendChild( bar );
		row.appendChild( barTrack );
		tracks.appendChild( row );
		wrapper.appendChild( tracks );

		const legend = document.createElement( 'div' );
		legend.className = 'telex-season-timeline__legend';
		wrapper.appendChild( legend );

		const zoomOut = document.createElement( 'button' );
		zoomOut.className = 'telex-season-timeline__zoom-out';
		zoomOut.style.display = 'none';
		wrapper.appendChild( zoomOut );

		block.appendChild( wrapper );

		return block;
	}

	let block;

	beforeEach( () => {
		// Clean up document body.
		document.body.innerHTML = '';

		// Create DOM structure.
		block = createTimelineDOM();
		document.body.appendChild( block );

		// Reset the init flag.
		block.removeAttribute( 'data-telex-init' );

		// Load the view.js IIFE by requiring it fresh each time.
		jest.resetModules();
		require( '../../view' );
	} );

	afterEach( () => {
		document.body.innerHTML = '';
	} );

	it( 'should initialise the block with data-telex-init attribute', () => {
		expect( block.dataset.telexInit ).toBe( '1' );
	} );

	it( 'should not double-initialise the block', () => {
		// Require again — should not error.
		jest.resetModules();
		require( '../../view' );

		expect( block.dataset.telexInit ).toBe( '1' );
	} );

	it( 'should show tooltip on bar mouseenter', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		const tooltip = bar.querySelector( '.telex-season-timeline__tooltip' );

		const enterEvent = new MouseEvent( 'mouseenter', { bubbles: true } );
		bar.dispatchEvent( enterEvent );

		expect( tooltip.style.opacity ).toBe( '1' );
		expect( tooltip.style.visibility ).toBe( 'visible' );
	} );

	it( 'should hide tooltip on bar mouseleave', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		const tooltip = bar.querySelector( '.telex-season-timeline__tooltip' );

		// First show it.
		bar.dispatchEvent( new MouseEvent( 'mouseenter', { bubbles: true } ) );
		// Then hide it.
		bar.dispatchEvent( new MouseEvent( 'mouseleave', { bubbles: true } ) );

		expect( tooltip.style.opacity ).toBe( '0' );
		expect( tooltip.style.visibility ).toBe( 'hidden' );
	} );

	it( 'should zoom in when a bar is clicked', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		expect( wrapper.classList.contains( 'is-zoomed' ) ).toBe( true );

		const row = block.querySelector( '.telex-season-timeline__row' );
		expect( row.classList.contains( 'is-active' ) ).toBe( true );
	} );

	it( 'should zoom in when a production trigger is clicked', () => {
		const trigger = block.querySelector(
			'.telex-season-timeline__production-trigger'
		);
		trigger.click();

		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		expect( wrapper.classList.contains( 'is-zoomed' ) ).toBe( true );
	} );

	it( 'should hide axis and legend when zoomed', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		const axis = block.querySelector( '.telex-season-timeline__axis' );
		expect( axis.classList.contains( 'is-hidden' ) ).toBe( true );

		const legend = block.querySelector( '.telex-season-timeline__legend' );
		expect( legend.classList.contains( 'is-hidden' ) ).toBe( true );
	} );

	it( 'should create an expanded panel when zoomed', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		const panel = block.querySelector(
			'.telex-season-timeline__expanded-panel'
		);
		expect( panel ).not.toBeNull();
	} );

	it( 'should create an inline zoom-out button in the label when zoomed', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		const inlineBtn = block.querySelector(
			'.telex-season-timeline__zoom-out-inline'
		);
		expect( inlineBtn ).not.toBeNull();
	} );

	it( 'should zoom out when the inline zoom-out button is clicked', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		const inlineBtn = block.querySelector(
			'.telex-season-timeline__zoom-out-inline'
		);
		inlineBtn.click();

		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		expect( wrapper.classList.contains( 'is-zoomed' ) ).toBe( false );

		const panel = block.querySelector(
			'.telex-season-timeline__expanded-panel'
		);
		expect( panel ).toBeNull();
	} );

	it( 'should zoom out on Escape key', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		const escapeEvent = new KeyboardEvent( 'keydown', {
			key: 'Escape',
			bubbles: true,
		} );
		block.dispatchEvent( escapeEvent );

		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		expect( wrapper.classList.contains( 'is-zoomed' ) ).toBe( false );
	} );

	it( 'should zoom out when clicking outside the block', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		// Click on document body (outside the block).
		document.body.click();

		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		expect( wrapper.classList.contains( 'is-zoomed' ) ).toBe( false );
	} );

	it( 'should restore the original label after zoom out', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		// Verify label was replaced.
		expect(
			block.querySelector( '.telex-season-timeline__zoom-out-inline' )
		).not.toBeNull();

		// Zoom out.
		const inlineBtn = block.querySelector(
			'.telex-season-timeline__zoom-out-inline'
		);
		inlineBtn.click();

		// Original trigger should be restored.
		const trigger = block.querySelector(
			'.telex-season-timeline__production-trigger'
		);
		expect( trigger ).not.toBeNull();
		expect( trigger.textContent ).toBe( 'West Side Story' );
	} );

	it( 'should hide the today line when zoomed', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		const todayLine = block.querySelector(
			'.telex-season-timeline__today-line'
		);
		expect( todayLine.classList.contains( 'is-hidden' ) ).toBe( true );
	} );

	it( 'should restore today line after zoom out', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		const inlineBtn = block.querySelector(
			'.telex-season-timeline__zoom-out-inline'
		);
		inlineBtn.click();

		const todayLine = block.querySelector(
			'.telex-season-timeline__today-line'
		);
		expect( todayLine.classList.contains( 'is-hidden' ) ).toBe( false );
	} );

	it( 'should zoom in via Enter key on a focused bar', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		const enterEvent = new KeyboardEvent( 'keydown', {
			key: 'Enter',
			bubbles: true,
		} );
		bar.dispatchEvent( enterEvent );

		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		expect( wrapper.classList.contains( 'is-zoomed' ) ).toBe( true );
	} );

	it( 'should zoom in via Space key on a focused bar', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		const spaceEvent = new KeyboardEvent( 'keydown', {
			key: ' ',
			bubbles: true,
		} );
		bar.dispatchEvent( spaceEvent );

		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		expect( wrapper.classList.contains( 'is-zoomed' ) ).toBe( true );
	} );

	it( 'should re-open a bar after closing and clicking the trigger again', () => {
		const bar = block.querySelector( '.telex-season-timeline__bar' );
		bar.click();

		// Close via inline button.
		const inlineBtn = block.querySelector(
			'.telex-season-timeline__zoom-out-inline'
		);
		inlineBtn.click();

		// Re-open via trigger.
		const trigger = block.querySelector(
			'.telex-season-timeline__production-trigger'
		);
		trigger.click();

		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		expect( wrapper.classList.contains( 'is-zoomed' ) ).toBe( true );
	} );
} );
