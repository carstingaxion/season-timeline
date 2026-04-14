# PHP Hooks & Filters

All WordPress filters provided by the Season at a Glance Timeline plugin for customizing date formatting and behavior.

## Date Format Filters

### `telex_season_timeline_tooltip_date_format`

Filters the PHP date format string used for dates in the bar tooltip (hover/focus state).

**Parameters:**

| Parameter | Type | Description |
|---|---|---|
| `$format` | `string` | PHP date format string. Defaults to the site's `date_format` option. |

**Example:**

```php
add_filter( 'telex_season_timeline_tooltip_date_format', function ( string $format ): string {
    // Use short European date format in tooltips.
    return 'd.m.Y';
} );
```

---

### `telex_season_timeline_event_date_format`

Filters the PHP date format string used for individual event dot date labels in the expanded panel.

**Parameters:**

| Parameter | Type | Description |
|---|---|---|
| `$format` | `string` | PHP date format string. Defaults to the site's `date_format` option. |

**Example:**

```php
add_filter( 'telex_season_timeline_event_date_format', function ( string $format ): string {
    // Show only day and abbreviated month.
    return 'j. M';
} );
```

---

### `telex_season_timeline_event_time_format`

Filters the PHP time format string used for individual event dot time labels in the expanded panel.

**Parameters:**

| Parameter | Type | Description |
|---|---|---|
| `$format` | `string` | PHP time format string. Defaults to the site's `time_format` option. |

**Example:**

```php
add_filter( 'telex_season_timeline_event_time_format', function ( string $format ): string {
    // Use 24-hour format without seconds.
    return 'H:i';
} );
```

---

## Usage Pattern

All three filters follow the same pattern and are applied in the `Telex_Season_Timeline_Renderer::get_date_formats()` method during server-side rendering. They affect only the frontend output — the editor preview uses JavaScript-based formatting with the site locale.

### Combined Example

```php
/**
 * Customize all date/time formats for the Season Timeline block.
 *
 * This example configures a compact European format suitable for
 * a German-language theater website.
 */
add_filter( 'telex_season_timeline_tooltip_date_format', function (): string {
    return 'd.m.Y';
} );

add_filter( 'telex_season_timeline_event_date_format', function (): string {
    return 'D, j. M';
} );

add_filter( 'telex_season_timeline_event_time_format', function (): string {
    return 'H:i \U\h\r';
} );
```

**Result:**
- Tooltip: `12.09.2025 – 21.09.2025`
- Event dot date: `Fr, 12. Sep`
- Event dot time: `19:30 Uhr`

## WordPress Core Hooks Used

The plugin hooks into the following WordPress core actions:

| Hook | Priority | Callback | Purpose |
|---|---|---|---|
| `init` | 5 | `register_season_taxonomy()` | Registers the Season taxonomy |
| `init` | 20 | `register_block()` | Registers the Gutenberg block |
| `rest_api_init` | 10 | `register_rest_routes()` | Registers the custom REST endpoint |
| `enqueue_block_editor_assets` | 10 | `enqueue_editor_locale_data()` | Passes locale data to the editor |
