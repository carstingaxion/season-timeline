/**
 * Custom hook for discovering public taxonomies on gatherpress_event.
 *
 * Queries the WordPress core data store for all taxonomies associated
 * with the `gatherpress_event` post type. Used to dynamically populate
 * the "Color By" dropdown with translated taxonomy labels.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { useSelect } from '@wordpress/data';
import { useEffect } from '@wordpress/element';

/**
 * Fetches all public taxonomies registered on gatherpress_event.
 *
 * When only one taxonomy is available and the current `colorBy` attribute
 * doesn't match it, the attribute is silently updated via `setAttributes`.
 *
 * @since 0.1.0
 *
 * @param {string}   colorBy       - The current colorBy attribute value.
 * @param {Function} setAttributes - Block attribute setter function.
 * @return {{ eventTaxonomies: Array, showColorByDropdown: boolean }} Taxonomies and visibility flag.
 */
export function useEventTaxonomies( colorBy, setAttributes ) {
	/**
	 * Fetches all public taxonomies registered on the `gatherpress_event` post type
	 * from the core store.
	 *
	 * @since 0.1.0
	 * @type {Array<{ slug: string, name: string }>}
	 */
	const eventTaxonomies = useSelect( ( select ) => {
		const allTaxonomies = select( 'core' ).getTaxonomies( { per_page: -1 } );
		if ( ! allTaxonomies ) {
			return [];
		}
		return allTaxonomies.filter( ( tax ) => {
			if ( ! tax.types || ! tax.types.includes( 'gatherpress_event' ) ) {
				return false;
			}
			return tax.visibility && tax.visibility.public !== false;
		} );
	}, [] );

	/**
	 * Whether to show the "Color By" dropdown.
	 *
	 * Hidden when exactly one taxonomy is available — that taxonomy is
	 * used automatically. Also hidden while taxonomies are still loading.
	 *
	 * @since 0.1.0
	 * @type {boolean}
	 */
	const showColorByDropdown = eventTaxonomies.length > 1;

	/**
	 * Auto-select the single available taxonomy when there's only one.
	 */
	useEffect( () => {
		if ( eventTaxonomies.length === 1 && colorBy !== eventTaxonomies[ 0 ].slug ) {
			setAttributes( { colorBy: eventTaxonomies[ 0 ].slug } );
		}
	}, [ eventTaxonomies ] );

	return { eventTaxonomies, showColorByDropdown };
}
