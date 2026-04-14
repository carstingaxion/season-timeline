# Demo Data Generator

The `demo-data.php` file provides a self-contained testing environment for the Season at a Glance Timeline block. It registers stub post types and taxonomies that would normally be provided by external plugins, then creates sample theater data.

> **Important:** Remove `demo-data.php` from production deployments. It is loaded automatically when present in the plugin root directory.

## What It Registers

### Post Types (if not already registered)

| Post Type | Slug | Description |
|---|---|---|
| Productions | `ft_production` | Theater productions CPT |
| Events | `gatherpress_event` | GatherPress events CPT |

### Taxonomies (if not already registered)

| Taxonomy | Slug | Assigned To | Description |
|---|---|---|---|
| Production Shadows | `_ft_production_shadow` | `ft_production`, `gatherpress_event` | Internal shadow link |
| Topics | `gatherpress_topic` | `gatherpress_event` | Genre/topic classification |
| Venues | `_gatherpress_venue` | `gatherpress_event` | Venue assignment |

> The `season` taxonomy is registered by the main plugin, not the demo data generator.

## Seeding Data

### Via Admin Bar

Click **🎭 Timeline Demo → Seed Demo Data** in the WordPress admin bar.

### Via URL

```
/wp-admin/?telex-seed-demo=1
```

Both methods require the `manage_options` capability and include nonce verification.

### What Gets Created

| Content | Count | Details |
|---|---|---|
| Seasons | 2 | "2024–2025 Season", "2025–2026 Season" |
| Productions | 14 | 9 in 2025–2026, 5 in 2024–2025 |
| Events | ~85 | Multiple performances per production |
| Topics | 5 | Musical, Drama, Comedy, Opera, Dance |
| Venues | 3 | Main Stage, Black Box, Outdoor Amphitheatre |
| Shadow Terms | 14 | One per production |

### 2025–2026 Season Productions

| Production | Topic | Venue | Events |
|---|---|---|---|
| West Side Story | Musical | Main Stage | 8 |
| A Doll's House | Drama | Black Box | 6 |
| The Importance of Being Earnest | Comedy | Main Stage | 7 |
| A Christmas Carol | Drama | Main Stage | 10 |
| The Magic Flute | Opera | Main Stage | 5 |
| Swan Lake | Dance | Main Stage | 6 |
| Noises Off | Comedy | Black Box | 5 |
| Into the Woods | Musical | Main Stage | 7 |
| A Midsummer Night's Dream | Comedy | Outdoor Amphitheatre | 6 |

### 2024–2025 Season Productions

| Production | Topic | Venue | Events |
|---|---|---|---|
| Hamlet | Drama | Main Stage | 4 |
| Chicago | Musical | Main Stage | 5 |
| Twelfth Night | Comedy | Black Box | 4 |
| Carmen | Opera | Main Stage | 5 |
| The Nutcracker | Dance | Main Stage | 5 |

## Purging Data

### Via Admin Bar

Click **🎭 Timeline Demo → Purge Demo Data** in the WordPress admin bar.

### Via URL

```
/wp-admin/?telex-purge-demo=1
```

### What Gets Removed

1. All posts (productions and events) with `_telex_demo_data` meta key set to `1`.
2. Shadow taxonomy terms with slugs starting with `production-`.
3. Season terms matching "2025–2026 Season" and "2024–2025 Season".
4. The `telex_demo_data_seeded` and `telex_demo_data_post_ids` options.

> Topic and venue terms are **not** removed during purge, as they may be used by other content.

## GatherPress Compatibility

When the `\GatherPress\Core\Event` class is available, the demo generator uses GatherPress's native `save_datetimes()` method:

```php
$event = new \GatherPress\Core\Event( $event_id );
$event->save_datetimes( array(
    'datetime_start' => '2025-09-12 19:30:00',
    'datetime_end'   => '2025-09-12 22:00:00',
    'timezone'       => 'America/New_York',
) );
```

When GatherPress is not installed, it falls back to direct post meta storage:

```php
update_post_meta( $event_id, 'gatherpress_datetime_start', '2025-09-12 19:30:00' );
update_post_meta( $event_id, 'gatherpress_datetime_end', '2025-09-12 22:00:00' );
```

## Security

- Both seed and purge actions require the `manage_options` capability.
- All admin actions are nonce-verified using `wp_verify_nonce()`.
- Invalid nonce triggers `wp_die()` with a 403 response.
- The seeding action is idempotent — calling it multiple times won't create duplicate data (guarded by the `telex_demo_data_seeded` option).

## Class Reference

### `Telex_Season_Timeline_Demo`

Singleton class. Access via `Telex_Season_Timeline_Demo::get_instance()`.

| Method | Visibility | Description |
|---|---|---|
| `register_stub_post_types()` | public | Registers `ft_production` and `gatherpress_event` CPTs |
| `register_stub_taxonomies()` | public | Registers shadow, topic, and venue taxonomies |
| `handle_admin_actions()` | public | Processes seed/purge query parameters |
| `admin_bar_menu()` | public | Adds menu items to the admin bar |
| `seed_data()` | private | Creates all demo content |
| `purge_data()` | private | Removes all demo content |
| `create_taxonomy_terms()` | private | Creates topic and venue terms |
| `get_or_create_season()` | private | Creates or retrieves a season term |
| `create_production_with_events()` | private | Creates a production and its linked events |
| `get_or_create_shadow_term()` | private | Creates or retrieves a shadow term |
| `create_event()` | private | Creates a single GatherPress event |
| `delete_demo_posts()` | private | Deletes posts with demo meta |
| `delete_demo_shadow_terms()` | private | Deletes shadow terms |
| `delete_demo_season_terms()` | private | Deletes season terms |
