# Testing

The plugin includes a comprehensive PHPUnit test suite using the WordPress PHPUnit framework (wp-phpunit).

## Setup

```bash
# Install WordPress test library (requires MySQL).
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest

# Run all tests.
npm run test:php

# Run only unit tests.
npm run test:php:unit

# Run only integration tests.
npm run test:php:integration
```

## Test Structure

| Directory | Group | Description |
|---|---|---|
| `tests/unit/` | `unit` | Isolated tests for each singleton class |
| `tests/integration/` | `integration` | Full data flow and REST endpoint tests |

| Test File | Tests |
|---|---|
| `class-test-color.php` | Deterministic color generation, palette access, singleton |
| `class-test-event-query.php` | Shadow term resolution, event dates, individual events, term lookup |
| `class-test-taxonomy.php` | Season taxonomy registration and properties |
| `class-test-rest-api.php` | REST callback with various parameters |
| `class-test-block.php` | Block registration and locale data |
| `class-test-orchestrator.php` | Main plugin class, sub-system accessors, delegation, global functions |
| `class-test-renderer.php` | Server-side rendering, filtering, sorting, date format filters |
| `class-test-full-flow.php` | Complete flow from creation to rendering |
| `class-test-demo-data.php` | Stub registration, seed/purge functionality |
| `class-test-rest-endpoint.php` | Full REST server dispatch, route registration, parameter handling |

### JavaScript Tests

The plugin also includes a comprehensive JavaScript test suite covering all utility modules, hooks, and components using Jest (provided by `@wordpress/scripts`).

```bash
# Run all JS tests.
npm test

# Run tests in watch mode.
npm run test:js:watch
```

| Test File | Tests |
|---|---|
| `constants.test.js` | Palette array, MS_PER_DAY constant |
| `colors.test.js` | Deterministic color generation, color map building |
| `dates.test.js` | Date parsing, arithmetic, locale formatting, month markers, today position |
| `productions.test.js` | Sorting, filtering, timeline range computation |
| `useSeasons.test.js` | Season fetching hook |
| `useProductions.test.js` | Production fetching hook |
| `useEventTaxonomies.test.js` | Event taxonomy discovery hook |
| `InspectorSettings.test.js` | Sidebar panel rendering and attribute updates |
| `TimelineAxis.test.js` | Month axis and today marker rendering |
| `TimelineRow.test.js` | Production row rendering with bar positioning |
| `TimelineLegend.test.js` | Color legend rendering |
| `TimelinePreview.test.js` | Full timeline preview composition |
| `edit.test.js` | Edit component integration with hooks and child components |
| `view.test.js` | Frontend IIFE initialization and DOM interaction |
