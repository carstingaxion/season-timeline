/**
 * Shared constants for the Season at a Glance Timeline block.
 *
 * Centralizes magic values used across utility modules and components
 * to ensure consistency and easy maintenance.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Color palette for auto-assigning bar colors.
 *
 * Mirrors the palette defined in the PHP Telex_Season_Timeline_Color class.
 * Each color is a hex string used as a bar background and legend swatch.
 *
 * @since 0.1.0
 * @type {string[]}
 */
export const PALETTE = [
	'#6366f1', '#ec4899', '#f59e0b', '#10b981',
	'#3b82f6', '#8b5cf6', '#ef4444', '#14b8a6',
	'#f97316', '#06b6d4', '#84cc16', '#e879f9',
	'#fb923c', '#2dd4bf', '#a78bfa', '#f472b6',
];

/**
 * Milliseconds in a single day. Used for date arithmetic.
 *
 * @since 0.1.0
 * @type {number}
 */
export const MS_PER_DAY = 1000 * 60 * 60 * 24;
