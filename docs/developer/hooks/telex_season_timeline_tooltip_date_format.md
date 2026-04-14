# telex_season_timeline_tooltip_date_format


Filters the date format used in the tooltip (bar hover).

Defaults to the site-wide date_format option.

## Auto-generated Example

```php
add_filter(
   'telex_season_timeline_tooltip_date_format',
    function( string $format ) {
        // Your code here.
        return $format;
    }
);
```

## Parameters

- *`string`* `$format` PHP date format string.

## Files

- [src/render.php:247](https://github.com/carstingaxion/gatherpress-cache-invalidation-hooks/blob/main/src/render.php#L247)
```php
apply_filters( 'telex_season_timeline_tooltip_date_format', $site_date_format )
```



[← All Hooks](Hooks.md)
