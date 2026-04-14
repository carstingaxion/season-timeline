# JavaScript Architecture

Technical reference for the frontend and editor JavaScript implementation.

## Overview

The plugin uses three JavaScript entry points:

| File | Context | Framework |
|---|---|---|
| `src/index.js` | Editor | `@wordpress/blocks` |
| `src/edit.js` | Editor | React via `@wordpress/element` |
| `src/view.js` | Frontend | Plain JavaScript (IIFE) |

## Editor: `edit.js`

The Edit component is a standard React component that:

1. **Fetches seasons** from the WordPress REST API (`/wp/v2/season`) on mount.
2. **Fetches productions** when a season is selected, calling the custom endpoint.
3. **Dynamically populates the "Color By" dropdown** from event taxonomies registered on `gatherpress_event`, fetched via `useSelect` from the `core` store.
4. **Renders a timeline preview** with the same visual language as the frontend.

### Key Functions

| Function | Description |
|---|---|
| `getColor(label, index)` | Deterministic color from label hash (mirrors PHP) |
| `parseDate(str)` | Parses `YYYY-MM-DD` strings avoiding timezone issues |
| `daysBetween(a, b)` | Whole days between two Date objects |
| `getSiteLocale()` | BCP 47 locale from inline script data |
| `formatDateLocalized(d, options)` | Locale-aware date formatting |
| `sortProductions(productions, orderBy, order)` | Client-side sorting |
| `filterProductions(productions, upcomingOnly, today)` | Client-side filtering |
| `computeTimelineRange(productions, upcomingOnly, today)` | Overall date range |
| `buildMonthMarkers(start, end, totalDays)` | Month axis positions |
| `buildColorMap(productions, field)` | Color assignments by term |
| `computeTodayPosition(today, start, end, totalDays)` | Today marker percentage |

### Locale Data

The PHP method `enqueue_editor_locale_data()` injects a `window.telexSeasonTimelineLocale` object:

```js
{
    locale: "de-DE",       // BCP 47 locale string
    dateFormat: "j. F Y",  // PHP date_format option
    timeFormat: "H:i"      // PHP time_format option
}
```

This is consumed by `getSiteLocale()` and `formatDateLocalized()` to ensure the editor preview matches the frontend's localized output.

## Frontend: `view.js`

The frontend script is a self-contained IIFE (Immediately Invoked Function Expression) with no framework dependencies. It provides:

### Initialization

- **IntersectionObserver** — Blocks are lazily initialized when they enter the viewport (with a 200px margin). Falls back to immediate initialization for browsers without IO support.
- **Idempotency guard** — The `data-telex-init` attribute prevents double-initialization.

### Event Delegation

All event handling uses delegation on the block wrapper element for efficiency:

| Event | Handler | Purpose |
|---|---|---|
| `click` (block) | `bindBlockClickHandler` | Zoom in/out, trigger buttons, bar clicks, outside-close |
| `click` (document) | `bindDocumentClickHandler` | Close panel on clicks outside the block |
| `keydown` (block) | `bindBlockKeydownHandler` | Escape to close, Enter/Space to zoom |
| `mouseenter` (block, capture) | `bindTooltipHandlers` | Show tooltip on bar hover |
| `mouseleave` (block, capture) | `bindTooltipHandlers` | Hide tooltip |
| `focusin` (block) | `bindTooltipHandlers` | Show tooltip + scroll into view on focus |
| `focusout` (block) | `bindTooltipHandlers` | Hide tooltip |
| `mousedown/move/up/leave` (wrapper) | `bindDragToScroll` | Drag-to-scroll behavior |

### Zoom State Machine

```
┌──────────┐  click bar/trigger  ┌──────────┐
│  Normal  │ ──────────────────► │  Zoomed  │
│  State   │                     │  State   │
│          │ ◄────────────────── │          │
└──────────┘  click outside /    └──────────┘
              Escape / button
```

**Zoom-in process:**

1. `cleanupZoom()` — Remove any existing zoom state
2. Mark the active row, dim all others
3. Replace the production label with "Full Season" button
4. Hide axis, today-line, and legend
5. Compute `transform-origin` from the bar's position
6. Build and insert the expanded panel DOM
7. CSS animation handles the visual reveal

**Zoom-out process:**

1. Remove all active/dimmed classes
2. Restore original label HTML from `data-original-html`
3. Remove expanded panel DOM elements
4. Restore axis, today-line, legend visibility
5. Restore bar track display

### Expanded Panel Builder

The `buildExpandedPanel()` function creates the panel DOM entirely in JavaScript:

```
buildExpandedPanel()
├── buildExpandedHeader()
│   ├── Thumbnail image (optional)
│   ├── Linked title
│   └── Excerpt paragraph
└── buildExpandedTimeline()
    ├── Thin date range bar with color fill
    └── Event dot groups (buildEventDotGroup × N)
        └── <a> link wrapping dot + date + time labels
```

Event data is passed from PHP via `data-events` attributes on the bar elements (JSON-encoded).

### CSS Custom Property Reading

The `getLabelOffset()` function reads CSS custom properties at runtime:

```js
var styles = getComputedStyle(block);
var labelWidth = parseInt(styles.getPropertyValue('--telex-label-width'), 10);
var labelGap = parseInt(styles.getPropertyValue('--telex-label-gap'), 10);
```

This ensures the JS zoom calculations align with whatever layout tokens the theme has set.

## Performance Considerations

- **IntersectionObserver** prevents initialization of off-screen blocks
- **Event delegation** minimizes the number of event listeners (one per event type per block)
- **No framework overhead** — view.js is vanilla JS with no runtime dependencies
- **Lazy image loading** — Expanded panel thumbnails use `loading="lazy"`
- **CSS animations** — All visual transitions use CSS animations/transitions rather than JS-driven animation loops
