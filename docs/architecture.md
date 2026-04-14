# Architecture

Technical overview of the Season at a Glance Timeline plugin's architecture, class design, data flow, and rendering pipeline.

## Design Principles

- **Singleton Pattern** — The main plugin class and the render class both use the Singleton pattern to ensure a single point of initialization.
- **Separation of Concerns** — PHP handles data retrieval, taxonomy registration, and HTML rendering. JavaScript handles editor UI and frontend interactivity. CSS handles all visual presentation.
- **Dynamic Block** — The block uses server-side rendering (`render.php`) with no saved HTML in the database. The `save()` function returns `null`.
- **Intrinsic Design** — CSS Container Queries ensure the layout adapts to its container's width rather than the viewport, making the block work in any layout context.

## Class Diagram

All classes reside in the main plugin file (`telex-season-timeline.php`) following a one-file policy for Telex compatibility.

```
┌───────────────────────────────────────┐
│   Telex_Season_Timeline_Color         │  ← Color generation Singleton
│───────────────────────────────────────│
│ - palette: string[]                   │
│───────────────────────────────────────│
│ + get_color(label, index): string     │
│ + get_palette(): string[]             │
└───────────────────────────────────────┘

┌───────────────────────────────────────┐
│   Telex_Season_Timeline_Event_Query   │  ← Event/shadow query Singleton
│───────────────────────────────────────│
│ + get_event_dates(id): array          │
│ + get_individual_events(id): array    │
│ + get_production_event_term(): string │
│ + find_shadow_term(id): WP_Term|false │
│ - query_events_by_shadow(): WP_Post[]│
│ - get_event_meta_datetime(): string   │
└───────────────────────────────────────┘

┌───────────────────────────────────────┐
│   Telex_Season_Timeline_Taxonomy      │  ← Taxonomy registration Singleton
│───────────────────────────────────────│
│ + register(): void                    │
└───────────────────────────────────────┘

┌───────────────────────────────────────┐
│   Telex_Season_Timeline_Rest_Api      │  ← REST endpoint Singleton
│───────────────────────────────────────│
│ - event_query: Event_Query            │
│ - color: Color                        │
│───────────────────────────────────────│
│ + register_routes(): void             │
│ + get_productions(request): Response  │
└───────────────────────────────────────┘

┌───────────────────────────────────────┐
│   Telex_Season_Timeline_Block         │  ← Block registration Singleton
│───────────────────────────────────────│
│ + register(): void                    │
│ + enqueue_locale_data(): void         │
└───────────────────────────────────────┘

┌───────────────────────────────────────┐
│   Telex_Season_Timeline               │  ← Orchestrator Singleton
│───────────────────────────────────────│
│ - color: Color                        │
│ - event_query: Event_Query            │
│ - taxonomy: Taxonomy                  │
│ - rest_api: Rest_Api                  │
│ - block: Block                        │
│───────────────────────────────────────│
│ + color(): Color                      │
│ + event_query(): Event_Query          │
│ + taxonomy(): Taxonomy                │
│ + rest_api(): Rest_Api                │
│ + block(): Block                      │
│ + get_event_dates() [delegate]        │
│ + get_individual_events() [delegate]  │
│ + get_production_event_term() [deleg] │
│ + get_color() [delegate]              │
│ + get_productions_data() [delegate]   │
└───────────────────────────────────────┘
          │ wires hooks to ▲ sub-systems
          │
          │ delegates rendering to
          ▼
┌─────────────────────────────────────┐
│  Telex_Season_Timeline_Renderer     │  ← Render Singleton (render.php)
│─────────────────────────────────────│
│ + render(attributes): string        │
│ - render_empty_state()              │
│ - query_season_productions()        │
│ - get_date_formats()                │
│ - build_productions_data()          │
│ - format_individual_events()        │
│ - filter_and_sort_productions()     │
│ - compute_timeline_range()          │
│ - build_color_map()                 │
│ - build_month_markers()             │
│ - compute_today_position()          │
│ - render_timeline()                 │
│ - render_production_row()           │
└─────────────────────────────────────┘
          │
          │ (optional, testing only)
          ▼
┌─────────────────────────────────────┐
│   Telex_Season_Timeline_Demo        │  ← Demo data Singleton (demo-data.php)
│─────────────────────────────────────│
│ + register_stub_post_types()        │
│ + register_stub_taxonomies()        │
│ + handle_admin_actions()            │
│ + admin_bar_menu()                  │
│ - seed_data()                       │
│ - purge_data()                      │
└─────────────────────────────────────┘
```

## Data Flow

### Editor (Block Editor)

```
User selects season
        │
        ▼
edit.js → apiFetch('/telex-season-timeline/v1/productions/{id}')
        │
        ▼
PHP REST callback (rest_get_productions)
        │
        ├── get_posts() with tax_query on 'season'
        ├── get_event_dates() for each production
        ├── get_production_event_term() for color label
        │
        ▼
JSON response → edit.js renders timeline preview
```

### Frontend (Server-Side Render)

```
WordPress renders block
        │
        ▼
render.php → Telex_Season_Timeline_Renderer::render()
        │
        ├── query_season_productions()
        ├── build_productions_data()
        │   ├── get_event_dates()
        │   ├── get_individual_events()
        │   └── get_production_event_term()
        ├── filter_and_sort_productions()
        ├── compute_timeline_range()
        ├── build_color_map()
        ├── build_month_markers()
        │
        ▼
HTML output with data attributes
        │
        ▼
view.js initializes interactivity (tooltips, zoom, keyboard nav)
```

## Shadow Taxonomy Resolution

The `_ft_production_shadow` taxonomy links `ft_production` posts to `gatherpress_event` posts. The `find_shadow_term()` method uses a multi-strategy lookup:

1. By slug `production-{id}`
2. By slug `ft_production-{id}`
3. By production title slug
4. By terms directly assigned to the production post

This ensures compatibility across different shadow taxonomy creation patterns.

## Event Date Retrieval

Event datetimes are stored in post meta by GatherPress. The plugin checks both prefixed and unprefixed meta keys:

- `gatherpress_datetime_start` / `gatherpress_datetime_end`
- `_gatherpress_datetime_start` / `_gatherpress_datetime_end`

When the `\GatherPress\Core\Event` class is available (demo data seeding), the plugin uses GatherPress's native `save_datetimes()` method.

## Color Assignment

Colors are deterministically assigned using a CRC32 hash of the taxonomy term label, mapped to a 16-color palette. This ensures:

- The same term always gets the same color
- Colors are consistent between editor and frontend
- No database storage is needed for color mappings

## Global Accessor Functions

For backward compatibility and convenience, the plugin provides thin wrapper functions that delegate through the orchestrator Singleton, which in turn delegates to the responsible sub-system:

| Function | Orchestrator Method | Sub-system |
|---|---|---|
| `telex_season_timeline_get_event_dates()` | `get_event_dates()` | `Telex_Season_Timeline_Event_Query` |
| `telex_season_timeline_get_individual_events()` | `get_individual_events()` | `Telex_Season_Timeline_Event_Query` |
| `telex_season_timeline_get_color()` | `get_color()` | `Telex_Season_Timeline_Color` |
| `telex_season_timeline_get_productions_data()` | `get_productions_data()` | `Telex_Season_Timeline_Rest_Api` |

All are guarded with `function_exists()` for safe use in themes and other plugins.

## Sub-system Access

The orchestrator also exposes typed accessor methods for direct sub-system access:

```php
$plugin = Telex_Season_Timeline::get_instance();

// Access sub-systems directly.
$plugin->color()->get_palette();
$plugin->event_query()->find_shadow_term( $production_id );
$plugin->taxonomy();
$plugin->rest_api();
$plugin->block();
```
