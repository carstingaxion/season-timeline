# telex_season_timeline_event_time_format


Filters the time format used for individual event dots in the expanded panel.

Defaults to the site-wide time_format option.

## Auto-generated Example

```php
add_filter(
   'telex_season_timeline_event_time_format',
    function( string $format ) {
        // Your code here.
        return $format;
    }
);
```

## Parameters

- *`string`* `$format` PHP time format string.

## Files

- [src/render.php:269](https://github.com/carstingaxion/gatherpress-cache-invalidation-hooks/blob/main/src/render.php#L269)
```php
apply_filters( 'telex_season_timeline_event_time_format', $site_time_format )
```



[← All Hooks](Hooks.md)
