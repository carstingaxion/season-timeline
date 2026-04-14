# Accessibility

The Season at a Glance Timeline block is designed with accessibility as a core requirement, following WCAG 2.1 AA guidelines.

## Keyboard Navigation

| Key | Context | Action |
|---|---|---|
| **Tab** | Normal view | Moves focus between production bars |
| **Enter** / **Space** | Focused on a bar | Zooms into the production's expanded panel |
| **Escape** | Zoomed view | Closes the expanded panel, returns to full timeline |
| **Tab** | Zoomed view | Navigates between event dot links and the "Full Season" button |

## ARIA Attributes

### Timeline Structure

| Element | Role/Attribute | Value |
|---|---|---|
| `.telex-season-timeline__tracks` | `role` | `list` |
| `.telex-season-timeline__row` | `role` | `listitem` |
| `.telex-season-timeline__bar` | `role` | `button` |
| `.telex-season-timeline__bar` | `tabindex` | `0` |
| `.telex-season-timeline__bar` | `aria-label` | `"{Title}: {Start} - {End}, {N} performances. Click to zoom in."` |

### Labels and Triggers

| Element | Attribute | Value |
|---|---|---|
| `.telex-season-timeline__production-trigger` | `aria-label` | `"Expand timeline for {Title}"` |
| `.telex-season-timeline__zoom-out` | `aria-label` | `"Zoom out to full season view"` |
| `.telex-season-timeline__zoom-out-inline` | `aria-label` | `"Zoom out to full season view"` |

### Decorative Elements

| Element | Attribute | Purpose |
|---|---|---|
| `.telex-season-timeline__axis` | `aria-hidden="true"` | Axis is visual decoration |
| `.telex-season-timeline__today-line` | `aria-hidden="true"` | Today line is visual decoration |
| `.telex-season-timeline__today-marker` | `aria-hidden="true"` | Today marker is visual decoration |
| `.telex-season-timeline__tooltip` | `aria-hidden="true"` | Tooltip content is in the `aria-label` |
| `.telex-season-timeline__legend` | `aria-label` | `"Timeline legend"` |
| Zoom button arrow `<span>` | `aria-hidden="true"` | Decorative arrow character |

### Event Dot Links

| Element | Attribute | Value |
|---|---|---|
| `.telex-season-timeline__event-dot-link` | `aria-label` | Full localized date/time string |
| `.telex-season-timeline__event-dot-link` | `title` | Same as `aria-label` |

## Focus Management

- **Bar focus**: Each bar has `tabindex="0"` and visible focus styles (`:focus-visible` with outline).
- **Trigger buttons**: Production label triggers receive standard button focus behavior.
- **Event dot links**: Fully focusable with visible focus ring.
- **Zoom-out buttons**: Both inline and top-level buttons have `:focus-visible` styles.

## Color Contrast

- Bar text uses white (`#fff`) on the colored bar backgrounds with a text shadow for additional contrast.
- Tooltip text uses white on dark background (`#1f2937`), meeting WCAG AAA contrast ratio.
- All interactive elements have visible focus indicators using the `--telex-color-accent` ring.

## Screen Reader Considerations

- The timeline axis, today line, and tooltip are marked `aria-hidden="true"` since their content is conveyed through the bar's `aria-label`.
- The tracks container uses `role="list"` with `role="listitem"` on each row for proper list semantics.
- Production counts use `_n()` for proper singular/plural internationalization.
- All dates in `aria-label` attributes use the full site date format for maximum clarity.

## Motion and Animation

- Animations use `CSS` only (no JS-driven animation loops).
- The expand/collapse animations are short (0.3–0.45s) and use easing curves that minimize motion.
- Future enhancement: Consider adding `prefers-reduced-motion` media query support to disable animations.

## Responsive Accessibility

- At narrow widths (< 600px via container query), the timeline collapses to a stacked card layout that is easier to navigate linearly.
- Tooltips in narrow layout switch from floating popups to inline static text, improving touch and screen reader accessibility.
- The expanded panel switches event dots to a list layout at narrow widths, ensuring logical tab order.
