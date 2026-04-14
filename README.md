# Season at a Glance Timeline

A WordPress Gutenberg block plugin that displays a theater season as an interactive horizontal timeline with color-coded production bars spanning performance date ranges.

## Overview

Season at a Glance Timeline is designed for theater and performing arts websites. It provides a visual, interactive timeline that shows all productions in a selected season at a glance. Productions are rendered as color-coded horizontal bars spanning their performance date ranges, derived from linked [GatherPress](https://gatherpress.org/) events.

### Key Features

- **Season Taxonomy** — Registers a hierarchical "Season" taxonomy on the `ft_production` post type for grouping productions by season.
- **Horizontal Timeline** — Each production appears as a bar spanning from its first to last performance date.
- **Color-Coded Bars** — Productions are color-coded by any public taxonomy registered on the `gatherpress_event` post type (e.g., topic, venue).
- **Interactive Zoom** — Click any production bar to zoom into a detailed view showing individual event dates as clickable dots, the production's featured image, title, and excerpt.
- **Editor Preview** — Full timeline preview in the block editor with live data fetching.
- **Server-Side Rendering** — Frontend output is rendered via PHP for excellent SEO and performance.
- **Intrinsic Design** — Uses CSS Container Queries for responsive layout that adapts to any container width.
- **Accessible** — Full keyboard navigation, ARIA attributes, focus management, and screen reader support.
- **Localizable** — Respects the site's `date_format`, `time_format`, and locale settings via `date_i18n()`.
- **Themeable** — Extensive CSS custom properties allow theme designers to override colors and layout dimensions.

### External Dependencies

This plugin expects the following to be registered by external plugins:

| Component | Expected By |
|---|---|
| `ft_production` post type | *Theater for WordPress* or similar |
| `gatherpress_event` post type | [GatherPress](https://gatherpress.org/) |
| `_ft_production_shadow` taxonomy | Shadow taxonomy linking productions to events |
| `gatherpress_topic` taxonomy | Registered on `gatherpress_event` |
| `_gatherpress_venue` taxonomy | Registered on `gatherpress_event` |

> **Tip:** For testing without these plugins, the Playground includes a [demo data generator](#demo-data).

## Installation

1. Upload the plugin files to `/wp-content/plugins/telex-season-timeline/`.
2. Run `npm install && npm run build` from the plugin directory.
3. Activate the plugin through the **Plugins** screen in WordPress.
4. Ensure you have the required external post types and taxonomies registered.
5. Create Season terms under **Productions → Seasons** and assign them to your productions.
6. Add the **Season at a Glance Timeline** block to any post or page.
7. Select a season from the dropdown in the block placeholder or the sidebar settings.

### Block Settings

| Setting | Description | Default |
|---|---|---|
| **Season** | Which season to display | — (required) |
| **Color By** | Taxonomy used for color-coding bars | First available event taxonomy |
| **Order By** | Sort productions by upcoming events or title | Upcoming Events |
| **Order** | Ascending or descending sort direction | Ascending |
| **Upcoming Only** | Hide past productions, clip timeline to today | Off |

> The **Color By** dropdown is automatically hidden when only one taxonomy is available — that taxonomy is used by default.

### Frontend Interactions

- **Hover** a bar to see a tooltip with the production title, date range, and performance count.
- **Click** a bar or its label to zoom into the production's detail panel.
- **Click outside** the expanded panel or press **Escape** to zoom back out.
- **Tab** through bars for full keyboard navigation.
- **Drag** horizontally to scroll the timeline when it overflows.

## Documentation

Detailed documentation for developers and theme designers is available in the [`/docs/`](docs/) directory:

| Document | Description |
|---|---|
| [Architecture](docs/architecture.md) | Plugin structure, class design, and data flow |
| [PHP Hooks & Filters](docs/hooks.md) | All available WordPress filters for customization |
| [PHP & JS testing](docs/testing.md) | Test documentation |
| [REST API](docs/rest-api.md) | Custom REST endpoint reference |
| [CSS Customization](docs/css-customization.md) | CSS custom properties, BEM selectors, and theming guide |
| [JavaScript API](docs/javascript.md) | Frontend interactivity architecture and extension points |
| [Block Attributes](docs/block-attributes.md) | Complete attribute reference with types and defaults |
| [Accessibility](docs/accessibility.md) | Accessibility features and ARIA implementation |
| [Demo Data](docs/demo-data.md) | Demo data generator usage and configuration |


## Frequently Asked Questions

### What post type does this require?

The plugin expects an `ft_production` CPT registered by a separate plugin (e.g., Theater for WordPress). It registers the Season taxonomy on this CPT but does not create the CPT itself.

### How are performance dates determined?

Dates are derived from `gatherpress_event` posts linked to each production via the `_ft_production_shadow` taxonomy. The plugin reads event start/end datetimes from GatherPress meta to calculate date ranges.

### Can I customize the colors?

Colors are auto-generated based on taxonomy term labels using a deterministic hash. The same label always produces the same color. You can override the color palette by extending the `Telex_Season_Timeline` class or filtering the output. See the [CSS Customization guide](docs/css-customization.md) for theme-level overrides.

### Does it work with Full Site Editing?

Yes. The block can be placed in any template, template part, or pattern. It uses CSS Container Queries so it adapts to whatever container width it's placed in.

### Is it translatable?

Yes. All user-facing strings use WordPress i18n functions (`__()`, `_x()`, `_n()`). The text domain is `telex-season-timeline`. Date and time formatting respects the site's locale via `date_i18n()`.

## Changelog

### 0.1.0

- Initial release with full timeline functionality.
- Season taxonomy registration on `ft_production` CPT.
- Custom REST API endpoint for fetching season productions.
- Interactive zoom-in/zoom-out with expanded production panels.
- CSS Container Queries for intrinsic responsive design.
- Full keyboard navigation and ARIA accessibility.
- Localized date/time formatting with filterable format strings.
- Comprehensive CSS custom properties for theming.
- Demo data generator for testing.

## License

This plugin is licensed under the [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
