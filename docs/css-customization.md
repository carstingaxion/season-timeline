# CSS Customization Guide

The Season at a Glance Timeline block uses CSS custom properties (design tokens) for all colors and key layout dimensions, making it fully themeable without overriding specific selectors.

## Quick Start

Add this to your theme's CSS to customize the timeline:

```css
.wp-block-telex-block-telex-season-timeline {
    /* Change the label column width */
    --telex-label-width: 200px;

    /* Use your brand accent color */
    --telex-color-accent: #e63946;

    /* Darken the tooltip */
    --telex-color-tooltip-bg: #000;
}
```

## Color Tokens

These custom properties control all colors in the block. They use `color-mix()` with `currentColor` so the block automatically adapts to the parent element's text color.

### Theme-Adaptive Colors (based on `currentColor`)

| Token | Default | Description |
|---|---|---|
| `--telex-color-text-muted` | `currentColor 45%` | Muted text (axis labels) |
| `--telex-color-text-secondary` | `currentColor 65%` | Secondary text (legend, excerpt) |
| `--telex-color-text-dimmed` | `currentColor 50%` | Dimmed text (loading, empty states) |
| `--telex-color-border` | `currentColor 15%` | Subtle borders (axis, legend separator) |
| `--telex-color-bg-subtle` | `currentColor 5%` | Subtle backgrounds (mobile cards) |
| `--telex-color-bg-track` | `currentColor 5%` | Bar track background |
| `--telex-color-bg-track-mobile` | `currentColor 12%` | Mobile bar track background |
| `--telex-color-today` | `currentColor 35%` | Today-line stroke |
| `--telex-color-axis-tick` | `currentColor 20%` | Axis tick marks |

### Fixed Colors

| Token | Default | Description |
|---|---|---|
| `--telex-color-accent` | `#6366f1` | Interactive accent (links, focus rings) |
| `--telex-color-tooltip-bg` | `#1f2937` | Tooltip background |
| `--telex-color-tooltip-text` | `#fff` | Tooltip text |
| `--telex-color-tooltip-meta` | `#d1d5db` | Tooltip meta text |
| `--telex-color-btn-bg` | `#374151` | Zoom button background |
| `--telex-color-btn-bg-hover` | `#1f2937` | Zoom button hover background |
| `--telex-color-btn-text` | `#fff` | Zoom button text |
| `--telex-color-bar-text` | `#fff` | Text inside bars |
| `--telex-color-bar-text-shadow` | `rgba(0,0,0,0.3)` | Bar text shadow |
| `--telex-color-dot-bg` | `#fff` | Event dot fill |
| `--telex-color-dot-shadow` | `rgba(0,0,0,0.25)` | Event dot shadow |
| `--telex-color-panel-shadow` | `rgba(0,0,0,0.12)` | Expanded panel shadow |
| `--telex-color-thumb-shadow` | `rgba(0,0,0,0.1)` | Thumbnail shadow |
| `--telex-color-bar-shadow` | `rgba(0,0,0,0.1)` | Bar shadow |
| `--telex-color-btn-shadow` | `rgba(0,0,0,0.15)` | Button shadow |

## Layout Tokens

| Token | Default | Description |
|---|---|---|
| `--telex-label-width` | `160px` | Width of the production label column |
| `--telex-label-gap` | `12px` | Gap between label and bar track |
| `--telex-label-offset` | `calc(label-width + label-gap)` | Combined offset (auto-calculated) |
| `--telex-bar-height` | `32px` | Height of the bar track |
| `--telex-bar-inner-height` | `28px` | Height of the bar inside the track |
| `--telex-bar-top` | `2px` | Top offset for the bar inside the track |
| `--telex-row-min-height` | `36px` | Minimum row height |
| `--telex-axis-height` | `28px` | Height of the month axis |
| `--telex-dot-size` | `14px` | Event dot diameter |
| `--telex-dot-border` | `3px` | Event dot border width |
| `--telex-panel-padding` | `20px` | Expanded panel internal padding |
| `--telex-panel-border` | `3px` | Expanded panel border width |
| `--telex-panel-radius` | `8px` | Expanded panel border radius |
| `--telex-thumb-width` | `120px` | Thumbnail width in expanded header |
| `--telex-thumb-height` | `80px` | Thumbnail height in expanded header |
| `--telex-expanded-dot-padding` | `24px` | Horizontal padding inside dots container |

## BEM Selector Reference

The block follows BEM (Block Element Modifier) naming conventions with `.telex-season-timeline` as the Block.

### Elements

| Selector | Description |
|---|---|
| `__wrapper` | Inner timeline container |
| `__axis` | Month label axis bar |
| `__month-label` | Individual month label |
| `__today-marker` | Today marker on the axis |
| `__today-label` | "Today" text label |
| `__today-line` | Full-height today line |
| `__tracks` | Grid container for rows |
| `__row` | Single production row |
| `__production-label` | Left-side label cell |
| `__production-trigger` | Clickable button inside label |
| `__production-link` | Production permalink (in expanded panel) |
| `__bar-track` | Track area for bar positioning |
| `__bar` | The colored production bar |
| `__bar-text` | Text inside the bar |
| `__tooltip` | Hover tooltip |
| `__tooltip-title` | Bold title in tooltip |
| `__tooltip-meta` | Meta line in tooltip |
| `__expanded-panel` | Zoomed-in detail overlay |
| `__expanded-header` | Panel header (thumb + text) |
| `__expanded-thumb` | Featured image container |
| `__expanded-text` | Title and excerpt wrapper |
| `__expanded-title` | Production title in panel |
| `__expanded-excerpt` | Excerpt paragraph |
| `__expanded-timeline` | Thin date range bar |
| `__expanded-bar-fill` | Color fill on the thin bar |
| `__expanded-dots` | Container for event dots |
| `__expanded-dot-group` | Single dot + labels group |
| `__event-dot-link` | Clickable link wrapping a dot |
| `__event-dot` | The circular dot indicator |
| `__event-label` | Date/time label container |
| `__event-label-date` | Date text |
| `__event-label-time` | Time text |
| `__legend` | Color legend bar |
| `__legend-item` | Single legend entry |
| `__legend-swatch` | Color swatch square |
| `__zoom-out` | Top-level zoom-out button |
| `__zoom-out-inline` | Inline zoom-out button (in label area) |
| `__loading` | Loading spinner container |
| `__empty` | Empty state message |

### Modifiers

| Selector | Description |
|---|---|
| `.is-hidden` | Visually hidden (opacity 0) but preserving layout |
| `.is-dimmed` | Row dimmed during zoom |
| `.is-active` | Active/expanded row |
| `.is-zoomed` | Wrapper in zoomed state |
| `.is-zoomed-active` | The bar being zoomed into |
| `.is-zoomed-dimmed` | Bars not being zoomed |
| `.is-grabbing` | Wrapper during drag-to-scroll |

## Container Queries

The block uses two named containers:

### `timeline-block` (outer wrapper)

| Breakpoint | Behavior |
|---|---|
| `< 400px` | Legend items stack vertically |
| `< 600px` | Collapses to vertical card layout, hides axis and today-line |

### `expanded-panel` (zoomed detail panel)

| Breakpoint | Behavior |
|---|---|
| `< 480px` | Event dots switch from positioned to flex-wrap list; header stacks vertically |
| `481px – 700px` | Slightly smaller dot labels |
| `> 700px` | Full-size dot labels and layout |

## Dark Theme Example

```css
.wp-block-telex-block-telex-season-timeline {
    --telex-color-accent: #818cf8;
    --telex-color-tooltip-bg: #374151;
    --telex-color-tooltip-text: #f3f4f6;
    --telex-color-tooltip-meta: #9ca3af;
    --telex-color-btn-bg: #4b5563;
    --telex-color-btn-bg-hover: #374151;
    --telex-color-bar-text: #f9fafb;
    --telex-color-dot-bg: #1f2937;
    --telex-color-panel-shadow: rgba(0, 0, 0, 0.4);
}
```

## Inheriting Parent Colors

The block uses `color: inherit` and `background-color: inherit`, so wrapping it in a Group block with custom colors will automatically propagate to the timeline:

```html
<!-- wp:group {"backgroundColor":"dark-blue","textColor":"white"} -->
<div class="wp-block-group has-dark-blue-background-color has-white-color">
    <!-- wp:telex/block-telex-season-timeline /-->
</div>
<!-- /wp:group -->
```

The expanded panel also inherits the background color from its parent, so it matches whatever container it sits in.
