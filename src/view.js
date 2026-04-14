/**
 * Frontend interactivity for the Season at a Glance Timeline block.
 *
 * Provides tooltips, keyboard navigation, drag-to-scroll, and the
 * zoom-in/zoom-out expanded panel behaviour. Initialisation is deferred
 * via IntersectionObserver for improved memory efficiency.
 *
 * Written in plain JavaScript (IIFE) — no framework dependencies.
 *
 * @package
 * @since   0.1.0
 */
( function () {
	'use strict';

	/**
	 * CSS selector for the block wrapper element.
	 *
	 * @since 0.1.0
	 * @type {string}
	 */
	const BLOCK_SELECTOR = '.wp-block-telex-block-telex-season-timeline';

	/**
	 * IntersectionObserver root margin for lazy initialisation.
	 *
	 * Blocks within this margin of the viewport will be initialised
	 * before they scroll fully into view.
	 *
	 * @since 0.1.0
	 * @type {string}
	 */
	const OBSERVER_MARGIN = '200px';

	/**
	 * Reads the --telex-label-offset CSS custom property from the block element.
	 *
	 * Falls back to a computed default of --telex-label-width + --telex-label-gap,
	 * or 172 if the custom properties are not available.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @return {number} The label offset in pixels.
	 */
	function getLabelOffset( block ) {
		const styles = getComputedStyle( block );
		const labelWidth = parseInt(
			styles.getPropertyValue( '--telex-label-width' ),
			10
		);
		const labelGap = parseInt(
			styles.getPropertyValue( '--telex-label-gap' ),
			10
		);

		if ( ! isNaN( labelWidth ) && ! isNaN( labelGap ) ) {
			return labelWidth + labelGap;
		}

		return 172;
	}

	/* ================================================================
	 * Initialisation
	 * ============================================================= */

	/**
	 * Discovers all timeline block instances on the page and schedules
	 * their initialisation via IntersectionObserver when supported,
	 * otherwise initialises them immediately.
	 *
	 * @since 0.1.0
	 *
	 * @return {void}
	 */
	function init() {
		/** @type {NodeList} */
		const blocks = document.querySelectorAll( BLOCK_SELECTOR );

		if ( ! blocks.length ) {
			return;
		}

		if ( 'IntersectionObserver' in window ) {
			var observer = new IntersectionObserver(
				/**
				 * IntersectionObserver callback.
				 *
				 * @param {IntersectionObserverEntry[]} entries - Observed entries.
				 */
				function ( entries ) {
					entries.forEach( function ( entry ) {
						if ( entry.isIntersecting ) {
							initBlock( entry.target );
							observer.unobserve( entry.target );
						}
					} );
				},
				{ rootMargin: OBSERVER_MARGIN }
			);

			blocks.forEach( function ( block ) {
				observer.observe( block );
			} );
		} else {
			blocks.forEach( initBlock );
		}
	}

	/**
	 * Initialises a single timeline block instance.
	 *
	 * Binds all event listeners for click interactions, keyboard
	 * navigation, tooltip display, and drag-to-scroll behaviour.
	 * Ensures idempotency via a data attribute guard.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @return {void}
	 */
	function initBlock( block ) {
		if ( block.dataset.telexInit ) {
			return;
		}
		block.dataset.telexInit = '1';

		/** @type {HTMLElement|null} */
		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);

		if ( ! wrapper ) {
			return;
		}

		/**
		 * Mutable state object shared across event handlers.
		 *
		 * @type {{ zoomed: boolean, activeId: string|null }}
		 */
		const state = {
			zoomed: false,
			activeId: null,
		};

		bindDocumentClickHandler( block, state );
		bindBlockClickHandler( block, state );
		bindBlockKeydownHandler( block, state );
		bindTooltipHandlers( block, state );
		bindDragToScroll( wrapper );
	}

	/* ================================================================
	 * Event binding
	 * ============================================================= */

	/**
	 * Binds a document-level click handler that closes the expanded
	 * panel when the user clicks anywhere outside the block.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @param {Object}      state - Shared mutable state.
	 * @return {void}
	 */
	function bindDocumentClickHandler( block, state ) {
		document.addEventListener( 'click', function ( e ) {
			if ( ! state.zoomed ) {
				return;
			}

			// Clicks inside the block are handled by the block handler.
			if ( block.contains( e.target ) ) {
				return;
			}

			zoomOut( block, state );
		} );
	}

	/**
	 * Binds the main click handler for all interactive elements within
	 * the block: zoom-out buttons, production triggers, bars, event
	 * dot links, and click-outside-to-close behaviour.
	 *
	 * Uses event delegation on the block wrapper for efficiency.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @param {Object}      state - Shared mutable state.
	 * @return {void}
	 */
	function bindBlockClickHandler( block, state ) {
		block.addEventListener( 'click', function ( e ) {
			// Inline "Full Season" zoom-out button.
			if (
				e.target.closest( '.telex-season-timeline__zoom-out-inline' )
			) {
				e.preventDefault();
				e.stopPropagation();
				zoomOut( block, state );
				return;
			}

			// Top-level zoom-out button.
			if ( e.target.closest( '.telex-season-timeline__zoom-out' ) ) {
				e.preventDefault();
				e.stopPropagation();
				zoomOut( block, state );
				return;
			}

			// Event dot links — allow natural navigation.
			if (
				e.target.closest( '.telex-season-timeline__event-dot-link' )
			) {
				e.stopPropagation();
				return;
			}

			// Production title link inside the expanded panel.
			if (
				e.target.closest( '.telex-season-timeline__expanded-title a' )
			) {
				e.stopPropagation();
				return;
			}

			// Production label trigger button.
			const trigger = e.target.closest(
				'.telex-season-timeline__production-trigger'
			);
			if ( trigger ) {
				e.preventDefault();
				e.stopPropagation();
				const trigProdId = trigger.getAttribute( 'data-production-id' );

				if ( state.zoomed && state.activeId === trigProdId ) {
					return;
				}

				zoomInByProductionId( block, trigProdId, state );
				return;
			}

			// Production bar click.
			const bar = e.target.closest( '.telex-season-timeline__bar' );
			if ( bar ) {
				e.preventDefault();
				e.stopPropagation();
				const barProdId = bar.getAttribute( 'data-production-id' );

				if ( state.zoomed && state.activeId === barProdId ) {
					return;
				}

				zoomIn( block, bar, state );
				return;
			}

			// Click inside block but outside interactive elements — close.
			if ( state.zoomed ) {
				if (
					! e.target.closest(
						'.telex-season-timeline__expanded-panel'
					)
				) {
					zoomOut( block, state );
				}
			}
		} );
	}

	/**
	 * Binds keyboard handlers for accessibility: Escape to close,
	 * Enter/Space to activate a bar.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @param {Object}      state - Shared mutable state.
	 * @return {void}
	 */
	function bindBlockKeydownHandler( block, state ) {
		block.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && state.zoomed ) {
				zoomOut( block, state );
				return;
			}

			if ( e.key === 'Enter' || e.key === ' ' ) {
				const bar = e.target.closest( '.telex-season-timeline__bar' );
				if ( bar ) {
					e.preventDefault();
					const barProdId = bar.getAttribute( 'data-production-id' );

					if ( state.zoomed && state.activeId === barProdId ) {
						return;
					}

					zoomIn( block, bar, state );
				}
			}
		} );
	}

	/**
	 * Binds tooltip show/hide handlers using event delegation for
	 * mouseenter, mouseleave, focusin, and focusout events.
	 *
	 * Tooltips are suppressed when the block is in zoomed state.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @param {Object}      state - Shared mutable state.
	 * @return {void}
	 */
	function bindTooltipHandlers( block, state ) {
		block.addEventListener(
			'mouseenter',
			function ( e ) {
				if ( state.zoomed ) {
					return;
				}
				const bar = e.target.closest( '.telex-season-timeline__bar' );
				if ( bar ) {
					showTooltip( bar );
				}
			},
			true
		);

		block.addEventListener(
			'mouseleave',
			function ( e ) {
				const bar = e.target.closest( '.telex-season-timeline__bar' );
				if ( bar ) {
					hideTooltip( bar );
				}
			},
			true
		);

		block.addEventListener( 'focusin', function ( e ) {
			if ( state.zoomed ) {
				return;
			}
			const bar = e.target.closest( '.telex-season-timeline__bar' );
			if ( bar ) {
				showTooltip( bar );
				scrollBarIntoView( bar, block );
			}
		} );

		block.addEventListener( 'focusout', function ( e ) {
			const bar = e.target.closest( '.telex-season-timeline__bar' );
			if ( bar ) {
				hideTooltip( bar );
			}
		} );
	}

	/**
	 * Binds drag-to-scroll behaviour on the wrapper element.
	 *
	 * Allows users to click and drag horizontally to scroll the
	 * timeline when it overflows. Interactive elements (bars, buttons,
	 * links) are excluded to prevent conflicts.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} wrapper - The timeline wrapper element.
	 * @return {void}
	 */
	function bindDragToScroll( wrapper ) {
		/** @type {boolean} Whether a drag is in progress. */
		let isDown = false;

		/** @type {number} Starting X position of the drag. */
		let startX = 0;

		/** @type {number} Starting scroll position. */
		let scrollLeft = 0;

		/**
		 * Drag speed multiplier.
		 *
		 * @type {number}
		 */
		const DRAG_SPEED = 1.5;

		wrapper.addEventListener( 'mousedown', function ( e ) {
			// Exclude interactive children.
			if (
				e.target.closest( '.telex-season-timeline__bar' ) ||
				e.target.closest( '.telex-season-timeline__zoom-out' ) ||
				e.target.closest( 'a' ) ||
				e.target.closest( 'button' )
			) {
				return;
			}
			isDown = true;
			wrapper.classList.add( 'is-grabbing' );
			startX = e.pageX - wrapper.offsetLeft;
			scrollLeft = wrapper.scrollLeft;
		} );

		wrapper.addEventListener( 'mouseleave', function () {
			isDown = false;
			wrapper.classList.remove( 'is-grabbing' );
		} );

		wrapper.addEventListener( 'mouseup', function () {
			isDown = false;
			wrapper.classList.remove( 'is-grabbing' );
		} );

		wrapper.addEventListener( 'mousemove', function ( e ) {
			if ( ! isDown ) {
				return;
			}
			e.preventDefault();
			const x = e.pageX - wrapper.offsetLeft;
			const walk = ( x - startX ) * DRAG_SPEED;
			wrapper.scrollLeft = scrollLeft - walk;
		} );
	}

	/* ================================================================
	 * Zoom-in logic
	 * ============================================================= */

	/**
	 * Initiates a zoom-in by resolving a production ID to its bar element.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block  - The block wrapper element.
	 * @param {string}      prodId - The production post ID.
	 * @param {Object}      state  - Shared mutable state.
	 * @return {void}
	 */
	function zoomInByProductionId( block, prodId, state ) {
		const bar = block.querySelector(
			'.telex-season-timeline__bar[data-production-id="' + prodId + '"]'
		);

		if ( ! bar ) {
			return;
		}

		zoomIn( block, bar, state );
	}

	/**
	 * Zooms into a production bar, displaying the expanded panel overlay.
	 *
	 * Performs the following operations:
	 * 1. Cleans up any previous zoom state.
	 * 2. Marks the active row and dims all others.
	 * 3. Replaces the production label with the "Full Season" button.
	 * 4. Hides the axis, today-line, and legend.
	 * 5. Builds and inserts the expanded panel with the correct
	 *    transform-origin based on the bar's position.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @param {HTMLElement} bar   - The clicked bar element.
	 * @param {Object}      state - Shared mutable state.
	 * @return {void}
	 */
	function zoomIn( block, bar, state ) {
		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		const rows = block.querySelectorAll( '.telex-season-timeline__row' );
		const prodId = bar.getAttribute( 'data-production-id' );
		const barColor = bar.getAttribute( 'data-color' );
		const barStart = bar.getAttribute( 'data-start' );
		const barEnd = bar.getAttribute( 'data-end' );
		const barTitle = bar.getAttribute( 'data-title' ) || '';
		const barExcerpt = bar.getAttribute( 'data-excerpt' ) || '';
		const barThumbnail = bar.getAttribute( 'data-thumbnail' ) || '';
		const barUrl = bar.getAttribute( 'data-url' ) || '';
		const eventsJson = bar.getAttribute( 'data-events' );

		/** @type {Array} Parsed event data for the expanded panel dots. */
		const events = parseEventsJson( eventsJson );

		cleanupZoom( block, true );

		state.zoomed = true;
		state.activeId = prodId;

		wrapper.classList.add( 'is-zoomed' );

		applyRowStates( rows, prodId );
		applyBarStates( block, prodId );
		hideTimelineElements( block );

		const activeRow = block.querySelector(
			'.telex-season-timeline__row[data-production-id="' + prodId + '"]'
		);

		if ( ! activeRow ) {
			return;
		}

		const barTrack = activeRow.querySelector(
			'.telex-season-timeline__bar-track'
		);

		// Compute the panel's transform-origin from the bar's position.
		const origin = computePanelOrigin( bar, activeRow, block );

		const panel = buildExpandedPanel(
			barColor,
			barTitle,
			barExcerpt,
			barThumbnail,
			events,
			barStart,
			barEnd,
			barUrl
		);

		panel.style.transformOrigin = origin.x + '% ' + origin.y + '%';

		if ( barTrack ) {
			barTrack.style.display = 'none';
			activeRow.insertBefore( panel, barTrack.nextSibling );
		} else {
			activeRow.appendChild( panel );
		}
	}

	/**
	 * Safely parses the events JSON string from a bar data attribute.
	 *
	 * @since 0.1.0
	 *
	 * @param {string|null} json - The JSON string to parse.
	 * @return {Array} Parsed event array, or empty array on failure.
	 */
	function parseEventsJson( json ) {
		try {
			return JSON.parse( json || '[]' );
		} catch ( e ) {
			return [];
		}
	}

	/**
	 * Applies active/dimmed CSS classes to timeline rows based on which
	 * production is being zoomed. Replaces the active row's label content
	 * with the inline zoom-out button.
	 *
	 * @since 0.1.0
	 *
	 * @param {NodeList} rows   - All row elements in the block.
	 * @param {string}   prodId - The active production's post ID.
	 * @return {void}
	 */
	function applyRowStates( rows, prodId ) {
		rows.forEach( function ( row ) {
			const rowProdId = row.getAttribute( 'data-production-id' );
			const labelEl = row.querySelector(
				'.telex-season-timeline__production-label'
			);

			if ( rowProdId === prodId ) {
				row.classList.add( 'is-active' );
				row.classList.remove( 'is-dimmed' );

				if ( labelEl ) {
					labelEl.setAttribute(
						'data-original-html',
						labelEl.innerHTML
					);
					labelEl.innerHTML = '';

					const inlineZoomBtn = document.createElement( 'button' );
					inlineZoomBtn.className =
						'telex-season-timeline__zoom-out-inline';
					inlineZoomBtn.type = 'button';
					inlineZoomBtn.innerHTML =
						'<span aria-hidden="true">&larr;</span> Full Season';
					inlineZoomBtn.setAttribute(
						'aria-label',
						'Zoom out to full season view'
					);
					labelEl.appendChild( inlineZoomBtn );
				}
			} else {
				row.classList.add( 'is-dimmed' );
				row.classList.remove( 'is-active' );
			}
		} );
	}

	/**
	 * Applies zoomed-active/zoomed-dimmed CSS classes to all bar elements.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block  - The block wrapper element.
	 * @param {string}      prodId - The active production's post ID.
	 * @return {void}
	 */
	function applyBarStates( block, prodId ) {
		const allBars = block.querySelectorAll( '.telex-season-timeline__bar' );

		allBars.forEach( function ( b ) {
			if ( b.getAttribute( 'data-production-id' ) === prodId ) {
				b.classList.add( 'is-zoomed-active' );
			} else {
				b.classList.add( 'is-zoomed-dimmed' );
			}
		} );
	}

	/**
	 * Hides the axis, today-line, legend, and top zoom-out button
	 * when entering zoom mode.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @return {void}
	 */
	function hideTimelineElements( block ) {
		const axis = block.querySelector( '.telex-season-timeline__axis' );
		if ( axis ) {
			axis.classList.add( 'is-hidden' );
		}

		const todayLine = block.querySelector(
			'.telex-season-timeline__today-line'
		);
		if ( todayLine ) {
			todayLine.classList.add( 'is-hidden' );
		}

		const legend = block.querySelector( '.telex-season-timeline__legend' );
		if ( legend ) {
			legend.classList.add( 'is-hidden' );
		}

		const topZoomBtn = block.querySelector(
			'.telex-season-timeline__zoom-out'
		);
		if ( topZoomBtn ) {
			topZoomBtn.style.display = 'none';
		}
	}

	/**
	 * Computes the CSS transform-origin for the expanded panel animation
	 * based on the bar's position relative to the active row.
	 *
	 * The panel animates from the bar's horizontal center and grows
	 * downward from the top (originY = 0).
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} bar       - The clicked bar element.
	 * @param {HTMLElement} activeRow - The row containing the bar.
	 * @param {HTMLElement} block     - The block wrapper element.
	 * @return {{ x: number, y: number }} Percentage-based origin coordinates.
	 */
	function computePanelOrigin( bar, activeRow, block ) {
		const labelOffset = getLabelOffset( block );

		const barRect = bar.getBoundingClientRect();
		const rowRect = activeRow.getBoundingClientRect();

		const panelAreaWidth = rowRect.width - labelOffset;
		const barRelLeft = barRect.left - rowRect.left - labelOffset;

		let originX =
			panelAreaWidth > 0
				? ( ( barRelLeft + barRect.width / 2 ) / panelAreaWidth ) * 100
				: 50;

		// Clamp to a reasonable range.
		originX = Math.max( 0, Math.min( 100, originX ) );

		return { x: originX, y: 0 };
	}

	/* ================================================================
	 * Zoom-out logic
	 * ============================================================= */

	/**
	 * Exits zoom mode and restores the timeline to its default state.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @param {Object}      state - Shared mutable state.
	 * @return {void}
	 */
	function zoomOut( block, state ) {
		state.zoomed = false;
		state.activeId = null;

		cleanupZoom( block, false );
	}

	/**
	 * Cleans up all zoom-related DOM modifications.
	 *
	 * Removes active/dimmed classes, restores original label HTML,
	 * removes expanded panels, unhides the axis/legend/today-line,
	 * and restores bar track visibility.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block      - The block wrapper element.
	 * @param {boolean}     keepZoomed - When true, retains the "is-zoomed"
	 *                                 class on the wrapper (used during
	 *                                 transition between zoom targets).
	 * @return {void}
	 */
	function cleanupZoom( block, keepZoomed ) {
		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);
		const rows = block.querySelectorAll( '.telex-season-timeline__row' );
		const allBars = block.querySelectorAll( '.telex-season-timeline__bar' );

		if ( wrapper && ! keepZoomed ) {
			wrapper.classList.remove( 'is-zoomed' );
		}

		rows.forEach( function ( row ) {
			row.classList.remove( 'is-active', 'is-dimmed' );

			// Restore original label content.
			const labelEl = row.querySelector(
				'.telex-season-timeline__production-label'
			);
			if (
				labelEl &&
				labelEl.getAttribute( 'data-original-html' ) !== null
			) {
				labelEl.innerHTML =
					labelEl.getAttribute( 'data-original-html' );
				labelEl.removeAttribute( 'data-original-html' );
			}

			// Remove expanded panels.
			const panels = row.querySelectorAll(
				'.telex-season-timeline__expanded-panel'
			);
			panels.forEach( function ( p ) {
				p.parentNode.removeChild( p );
			} );

			// Restore bar track visibility.
			const barTrack = row.querySelector(
				'.telex-season-timeline__bar-track'
			);
			if ( barTrack ) {
				barTrack.style.display = '';
			}
		} );

		allBars.forEach( function ( b ) {
			b.classList.remove( 'is-zoomed-active', 'is-zoomed-dimmed' );
		} );

		restoreTimelineElements( block );
	}

	/**
	 * Restores visibility of the axis, today-line, legend, and hides
	 * the top zoom-out button after exiting zoom mode.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} block - The block wrapper element.
	 * @return {void}
	 */
	function restoreTimelineElements( block ) {
		const axis = block.querySelector( '.telex-season-timeline__axis' );
		if ( axis ) {
			axis.classList.remove( 'is-hidden' );
		}

		const todayLine = block.querySelector(
			'.telex-season-timeline__today-line'
		);
		if ( todayLine ) {
			todayLine.classList.remove( 'is-hidden' );
		}

		const legend = block.querySelector( '.telex-season-timeline__legend' );
		if ( legend ) {
			legend.classList.remove( 'is-hidden' );
		}

		const topZoomBtn = block.querySelector(
			'.telex-season-timeline__zoom-out'
		);
		if ( topZoomBtn ) {
			topZoomBtn.style.display = 'none';
		}
	}

	/* ================================================================
	 * Expanded panel builder
	 * ============================================================= */

	/**
	 * Milliseconds per day. Used for event dot positioning.
	 *
	 * @since 0.1.0
	 * @type {number}
	 */
	const MS_PER_DAY = 86400000;

	/**
	 * Builds the expanded panel DOM element for a zoomed-in production.
	 *
	 * The panel includes:
	 * - A header with optional thumbnail image, linked title, and excerpt.
	 * - A thin timeline bar showing the production's date range.
	 * - Positioned event dots with date/time labels, each wrapped in a
	 *   clickable link to the individual event page.
	 *
	 * @since 0.1.0
	 *
	 * @param {string} color     - The bar's hex color for borders and accents.
	 * @param {string} title     - The production title.
	 * @param {string} excerpt   - The production excerpt text.
	 * @param {string} thumbnail - URL of the production's featured image.
	 * @param {Array}  events    - Array of event data objects.
	 * @param {string} startStr  - Production start date (YYYY-MM-DD).
	 * @param {string} endStr    - Production end date (YYYY-MM-DD).
	 * @param {string} url       - Permalink to the production page.
	 * @return {HTMLElement} The constructed expanded panel element.
	 */
	function buildExpandedPanel(
		color,
		title,
		excerpt,
		thumbnail,
		events,
		startStr,
		endStr,
		url
	) {
		const panel = document.createElement( 'div' );
		panel.className = 'telex-season-timeline__expanded-panel';
		panel.style.setProperty( '--panel-color', color );

		panel.appendChild(
			buildExpandedHeader( thumbnail, title, excerpt, url )
		);

		if ( events && events.length && startStr && endStr ) {
			const timelineElements = buildExpandedTimeline(
				events,
				startStr,
				endStr,
				color
			);
			panel.appendChild( timelineElements.bar );
			panel.appendChild( timelineElements.dots );
		}

		return panel;
	}

	/**
	 * Builds the header section of the expanded panel.
	 *
	 * Contains the optional thumbnail, the linked production title,
	 * and the excerpt paragraph.
	 *
	 * @since 0.1.0
	 *
	 * @param {string} thumbnail - URL of the featured image.
	 * @param {string} title     - The production title.
	 * @param {string} excerpt   - The production excerpt.
	 * @param {string} url       - Permalink for the title link.
	 * @return {HTMLElement} The header element.
	 */
	function buildExpandedHeader( thumbnail, title, excerpt, url ) {
		const header = document.createElement( 'div' );
		header.className = 'telex-season-timeline__expanded-header';

		if ( thumbnail ) {
			const thumbWrap = document.createElement( 'div' );
			thumbWrap.className = 'telex-season-timeline__expanded-thumb';

			const img = document.createElement( 'img' );
			img.src = thumbnail;
			img.alt = title;
			img.loading = 'lazy';

			thumbWrap.appendChild( img );
			header.appendChild( thumbWrap );
		}

		const textWrap = document.createElement( 'div' );
		textWrap.className = 'telex-season-timeline__expanded-text';

		const titleEl = document.createElement( 'h4' );
		titleEl.className = 'telex-season-timeline__expanded-title';

		if ( url ) {
			const titleLink = document.createElement( 'a' );
			titleLink.href = url;
			titleLink.textContent = title;
			titleEl.appendChild( titleLink );
		} else {
			titleEl.textContent = title;
		}

		textWrap.appendChild( titleEl );

		if ( excerpt ) {
			const excerptEl = document.createElement( 'p' );
			excerptEl.className = 'telex-season-timeline__expanded-excerpt';
			excerptEl.textContent = excerpt;
			textWrap.appendChild( excerptEl );
		}

		header.appendChild( textWrap );
		return header;
	}

	/**
	 * Builds the timeline bar and event dots section of the expanded panel.
	 *
	 * The thin bar represents the full date range. Event dots are positioned
	 * as percentages along the bar, each wrapped in a link element.
	 *
	 * @since 0.1.0
	 *
	 * @param {Array}  events   - Array of event objects with start, url, formatted_* keys.
	 * @param {string} startStr - Production start date (YYYY-MM-DD).
	 * @param {string} endStr   - Production end date (YYYY-MM-DD).
	 * @param {string} color    - The bar's hex color.
	 * @return {{ bar: HTMLElement, dots: HTMLElement }} The timeline bar and dots container.
	 */
	function buildExpandedTimeline( events, startStr, endStr, color ) {
		const startTs = new Date( startStr + 'T00:00:00' ).getTime();
		const endTs = new Date( endStr + 'T23:59:59' ).getTime();
		let rangeMs = endTs - startTs;

		if ( rangeMs <= 0 ) {
			rangeMs = MS_PER_DAY;
		}

		// Thin timeline bar.
		const timelineBar = document.createElement( 'div' );
		timelineBar.className = 'telex-season-timeline__expanded-timeline';

		const barFill = document.createElement( 'div' );
		barFill.className = 'telex-season-timeline__expanded-bar-fill';
		barFill.style.backgroundColor = color;
		timelineBar.appendChild( barFill );

		// Event dots container.
		const dotsContainer = document.createElement( 'div' );
		dotsContainer.className = 'telex-season-timeline__expanded-dots';

		events.forEach( function ( evt, idx ) {
			if ( ! evt.start ) {
				return;
			}

			const dotGroup = buildEventDotGroup(
				evt,
				idx,
				startTs,
				rangeMs,
				color
			);

			if ( dotGroup ) {
				dotsContainer.appendChild( dotGroup );
			}
		} );

		return { bar: timelineBar, dots: dotsContainer };
	}

	/**
	 * Builds a single event dot group element positioned on the timeline.
	 *
	 * Each group contains a clickable link wrapping the dot indicator
	 * and the date/time labels.
	 *
	 * @since 0.1.0
	 *
	 * @param {Object} evt     - Event data object.
	 * @param {number} idx     - Event index (used for staggered animation delay).
	 * @param {number} startTs - Production start timestamp (ms).
	 * @param {number} rangeMs - Total production date range in milliseconds.
	 * @param {string} color   - The bar's hex color for the dot border.
	 * @return {HTMLElement|null} The dot group span, or null if positioning fails.
	 */
	function buildEventDotGroup( evt, idx, startTs, rangeMs, color ) {
		const evtTs = new Date( evt.start.replace( ' ', 'T' ) ).getTime();
		let pct = ( ( evtTs - startTs ) / rangeMs ) * 100;

		pct = Math.max( 0, Math.min( 100, pct ) );

		const dotGroup = document.createElement( 'span' );
		dotGroup.className = 'telex-season-timeline__expanded-dot-group';
		dotGroup.style.left = pct + '%';
		dotGroup.style.animationDelay = idx * 0.05 + 's';

		const labels = resolveEventLabels( evt );

		// Wrap the entire group in a single <a> link.
		const dotLink = document.createElement( 'a' );
		dotLink.className = 'telex-season-timeline__event-dot-link';
		dotLink.href = evt.url || '#';
		dotLink.style.color = color;
		dotLink.setAttribute( 'aria-label', labels.full );
		dotLink.setAttribute( 'title', labels.full );

		const dot = document.createElement( 'span' );
		dot.className = 'telex-season-timeline__event-dot';

		const labelEl = document.createElement( 'span' );
		labelEl.className = 'telex-season-timeline__event-label';

		const dateLabelEl = document.createElement( 'span' );
		dateLabelEl.className = 'telex-season-timeline__event-label-date';
		dateLabelEl.textContent = labels.date;

		const timeLabelEl = document.createElement( 'span' );
		timeLabelEl.className = 'telex-season-timeline__event-label-time';
		timeLabelEl.textContent = labels.time;

		labelEl.appendChild( dateLabelEl );
		labelEl.appendChild( timeLabelEl );

		dotLink.appendChild( dot );
		dotLink.appendChild( labelEl );

		dotGroup.appendChild( dotLink );

		return dotGroup;
	}

	/**
	 * Resolves the display labels for an event dot.
	 *
	 * Prefers server-rendered formatted strings (set by PHP via date_i18n).
	 * Falls back to browser-locale formatting when formatted strings are
	 * not available.
	 *
	 * @since 0.1.0
	 *
	 * @param {Object} evt - Event data object with optional formatted_date,
	 *                     formatted_time, formatted_full keys.
	 * @return {{ date: string, time: string, full: string }} Resolved labels.
	 */
	function resolveEventLabels( evt ) {
		let dateLabel = evt.formatted_date || '';
		let timeLabel = evt.formatted_time || '';
		let fullLabel = evt.formatted_full || '';

		if ( ! dateLabel ) {
			const dateObj = new Date( evt.start.replace( ' ', 'T' ) );
			dateLabel = dateObj.toLocaleDateString( undefined, {
				month: 'short',
				day: 'numeric',
			} );
			timeLabel = dateObj.toLocaleTimeString( undefined, {
				hour: 'numeric',
				minute: '2-digit',
			} );
			fullLabel = dateLabel + ', ' + timeLabel;
		}

		if ( ! fullLabel && dateLabel ) {
			fullLabel = dateLabel + ( timeLabel ? ', ' + timeLabel : '' );
		}

		return { date: dateLabel, time: timeLabel, full: fullLabel };
	}

	/* ================================================================
	 * Tooltip helpers
	 * ============================================================= */

	/**
	 * Shows the tooltip element inside a bar.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} bar - The bar element containing the tooltip.
	 * @return {void}
	 */
	function showTooltip( bar ) {
		const tooltip = bar.querySelector( '.telex-season-timeline__tooltip' );
		if ( tooltip ) {
			tooltip.style.opacity = '1';
			tooltip.style.visibility = 'visible';
		}
	}

	/**
	 * Hides the tooltip element inside a bar.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} bar - The bar element containing the tooltip.
	 * @return {void}
	 */
	function hideTooltip( bar ) {
		const tooltip = bar.querySelector( '.telex-season-timeline__tooltip' );
		if ( tooltip ) {
			tooltip.style.opacity = '0';
			tooltip.style.visibility = 'hidden';
		}
	}

	/* ================================================================
	 * Scroll helper
	 * ============================================================= */

	/**
	 * Scrolls the wrapper horizontally to ensure a focused bar is visible.
	 *
	 * @since 0.1.0
	 *
	 * @param {HTMLElement} bar   - The bar element to scroll into view.
	 * @param {HTMLElement} block - The block wrapper element.
	 * @return {void}
	 */
	function scrollBarIntoView( bar, block ) {
		const wrapper = block.querySelector(
			'.telex-season-timeline__wrapper'
		);

		if ( ! wrapper ) {
			return;
		}

		/**
		 * Extra padding applied when scrolling to ensure the bar is
		 * comfortably within the visible area.
		 *
		 * @type {number}
		 */
		const SCROLL_PADDING = 20;

		const barRect = bar.getBoundingClientRect();
		const wrapperRect = wrapper.getBoundingClientRect();

		if ( barRect.left < wrapperRect.left ) {
			wrapper.scrollLeft -=
				wrapperRect.left - barRect.left + SCROLL_PADDING;
		} else if ( barRect.right > wrapperRect.right ) {
			wrapper.scrollLeft +=
				barRect.right - wrapperRect.right + SCROLL_PADDING;
		}
	}

	/* ================================================================
	 * Bootstrap
	 * ============================================================= */

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
