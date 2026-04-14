/**
 * Mock for @wordpress/i18n.
 *
 * Returns the input string unchanged for all translation functions.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Mock __() — returns the string unchanged.
 *
 * @param {string} str - The string to translate.
 * @return {string} The same string.
 */
const __ = ( str ) => str;

/**
 * Mock _x() — returns the string unchanged.
 *
 * @param {string} str - The string to translate.
 * @return {string} The same string.
 */
const _x = ( str ) => str;

/**
 * Mock _n() — returns singular or plural based on count.
 *
 * @param {string} single - Singular form.
 * @param {string} plural - Plural form.
 * @param {number} number - The count.
 * @return {string} The singular or plural form.
 */
const _n = ( single, plural, number ) => ( number === 1 ? single : plural );

/**
 * Mock sprintf — very basic implementation.
 *
 * @param {string} format - The format string.
 * @param  {...any} args  - Arguments.
 * @return {string} The formatted string.
 */
const sprintf = ( format, ...args ) => {
	let i = 0;
	return format.replace( /%[sd]/g, () => args[ i++ ] );
};

module.exports = { __, _x, _n, sprintf };
