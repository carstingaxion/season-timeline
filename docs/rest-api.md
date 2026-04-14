# REST API Reference

The plugin registers one custom REST API endpoint for fetching productions belonging to a season, along with their event date ranges and taxonomy metadata.

## Endpoint

```
GET /wp-json/telex-season-timeline/v1/productions/{season_id}
```

### Authentication

This endpoint is publicly accessible (`permission_callback` returns `true`). No authentication is required.

### Parameters

| Parameter | Type | Location | Required | Default | Description |
|---|---|---|---|---|---|
| `season_id` | `integer` | URL path | Yes | — | The Season taxonomy term ID. Must be a positive integer. |
| `color_by` | `string` | Query string | No | `gatherpress_topic` | Taxonomy slug to use for resolving the color label. |

### Example Request

```bash
curl "https://example.com/wp-json/telex-season-timeline/v1/productions/42?color_by=_gatherpress_venue"
```

### Response

Returns a JSON array of production objects. Empty array `[]` when no productions are found.

**HTTP Status:** `200 OK`

### Production Object Schema

| Field | Type | Description |
|---|---|---|
| `id` | `integer` | The production post ID. |
| `title` | `string` | The production title. |
| `url` | `string` | Permalink to the production page. |
| `color_label` | `string` | The resolved taxonomy term name for color coding. |
| `genre` | `string` | Alias for `color_label` (backward compatibility). |
| `start_date` | `string` | Earliest event start date (`Y-m-d` format). |
| `end_date` | `string` | Latest event end date (`Y-m-d` format). |
| `performance_count` | `integer` | Total number of linked events. |
| `formatted_start` | `string` | Localized short start date (e.g., "Sep 12"). |
| `formatted_end` | `string` | Localized short end date (e.g., "Sep 21"). |
| `formatted_start_full` | `string` | Localized full start date using the site's `date_format`. |
| `formatted_end_full` | `string` | Localized full end date using the site's `date_format`. |
| `formatted_perf` | `string` | Localized performance count string (e.g., "8 performances"). |

### Example Response

```json
[
  {
    "id": 123,
    "title": "West Side Story",
    "url": "https://example.com/productions/west-side-story/",
    "color_label": "Musical",
    "genre": "Musical",
    "start_date": "2025-09-12",
    "end_date": "2025-09-21",
    "performance_count": 8,
    "formatted_start": "Sep 12",
    "formatted_end": "Sep 21",
    "formatted_start_full": "September 12, 2025",
    "formatted_end_full": "September 21, 2025",
    "formatted_perf": "8 performances"
  },
  {
    "id": 124,
    "title": "A Doll's House",
    "url": "https://example.com/productions/a-dolls-house/",
    "color_label": "Drama",
    "genre": "Drama",
    "start_date": "2025-10-03",
    "end_date": "2025-10-11",
    "performance_count": 6,
    "formatted_start": "Oct 3",
    "formatted_end": "Oct 11",
    "formatted_start_full": "October 3, 2025",
    "formatted_end_full": "October 11, 2025",
    "formatted_perf": "6 performances"
  }
]
```

### Error Handling

The endpoint validates the `season_id` parameter:

- **Invalid `season_id`** (non-numeric, zero, or negative): Returns a WordPress REST error with status `400`.
- **Valid `season_id` with no productions**: Returns an empty array `[]` with status `200`.

### Color Resolution

The `color_by` parameter determines which taxonomy is queried for the `color_label` field:

1. The plugin finds the shadow term linking the production to its events.
2. It queries events linked via the shadow taxonomy.
3. From the first event found, it reads the specified taxonomy's terms.
4. The first term name becomes the `color_label`.

If the taxonomy doesn't exist or no terms are assigned, `color_label` returns an empty string.

### Internal Usage

The same endpoint logic is used internally by `render.php` via `Telex_Season_Timeline::get_productions_data()`, which constructs an internal `WP_REST_Request` to reuse the REST callback for consistent data retrieval.
