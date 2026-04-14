# Block Attributes Reference

Complete reference for all attributes registered on the Season at a Glance Timeline block.

## Attribute Schema

Defined in `src/block.json` under the `attributes` key.

### `seasonId`

| Property | Value |
|---|---|
| **Type** | `number` |
| **Default** | `0` |
| **Required** | Yes (functionally — block shows placeholder when 0) |

The term ID of the selected Season taxonomy term. When `0`, the block displays a placeholder prompting the user to select a season.

---

### `colorBy`

| Property | Value |
|---|---|
| **Type** | `string` |
| **Default** | `"gatherpress_topic"` |

The taxonomy slug used for color-coding production bars. The block dynamically fetches all public taxonomies registered on the `gatherpress_event` post type and presents them in the "Color By" dropdown.

When only one taxonomy is available, the dropdown is hidden and that taxonomy is used automatically.

**Common values:**

| Value | Description |
|---|---|
| `gatherpress_topic` | Color by topic/genre |
| `_gatherpress_venue` | Color by venue |

---

### `orderBy`

| Property | Value |
|---|---|
| **Type** | `string` |
| **Default** | `"upcoming"` |

The field used for sorting productions in the timeline.

| Value | Sort Behavior |
|---|---|
| `upcoming` | Chronological by earliest event start date |
| `title` | Alphabetical by production title |

---

### `order`

| Property | Value |
|---|---|
| **Type** | `string` |
| **Default** | `"asc"` |

The sort direction applied to the `orderBy` field.

| Value | Behavior |
|---|---|
| `asc` | Ascending — earliest first / A→Z |
| `desc` | Descending — latest first / Z→A |

Presented in the editor as a toggle control with contextual labels:
- **Ascending**: "Earliest or A–Z first."
- **Descending**: "Latest or Z–A first."

---

### `upcomingOnly`

| Property | Value |
|---|---|
| **Type** | `boolean` |
| **Default** | `false` |

When enabled:
- Productions whose end date is before today are excluded entirely.
- The timeline's start date is clipped to today (no past dates shown).
- The "Today" line is effectively at the left edge.

When disabled, the full season date range is shown regardless of today's date.

## Block Supports

Defined in `src/block.json` under the `supports` key.

| Support | Value | Description |
|---|---|---|
| `html` | `false` | No raw HTML editing |
| `align` | `["wide", "full"]` | Supports wide and full-width alignment |
| `spacing.margin` | `true` | Custom margin controls in the editor |
| `spacing.padding` | `true` | Custom padding controls in the editor |

## Data Attributes on Frontend HTML

The server-side rendered HTML includes data attributes on bar elements that the frontend JavaScript reads for interactivity:

| Attribute | Element | Description |
|---|---|---|
| `data-production-id` | `.telex-season-timeline__row`, `.telex-season-timeline__bar` | Production post ID |
| `data-title` | `.telex-season-timeline__bar` | Production title |
| `data-color` | `.telex-season-timeline__bar` | Hex color code |
| `data-start` | `.telex-season-timeline__bar` | Start date (Y-m-d) |
| `data-end` | `.telex-season-timeline__bar` | End date (Y-m-d) |
| `data-events` | `.telex-season-timeline__bar` | JSON-encoded array of individual events |
| `data-excerpt` | `.telex-season-timeline__bar` | Production excerpt text |
| `data-thumbnail` | `.telex-season-timeline__bar` | Featured image URL |
| `data-url` | `.telex-season-timeline__bar` | Production permalink |
| `data-timeline` | `.telex-season-timeline__wrapper` | JSON-encoded timeline range data |
| `data-original-html` | `.telex-season-timeline__production-label` | Stored by JS during zoom for restoration |
| `data-telex-init` | Block wrapper | Guard attribute preventing double-initialization |
