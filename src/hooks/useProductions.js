/**
 * Custom hook for fetching productions for a selected season.
 *
 * Calls the custom REST endpoint when the season ID or color-by
 * taxonomy changes. Returns production data and loading state.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { useState, useEffect } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

/**
 * Fetches productions for the given season from the custom REST endpoint.
 *
 * @since 0.1.0
 *
 * @param {number} seasonId - The selected season term ID.
 * @param {string} colorBy  - The taxonomy slug for color coding.
 * @return {{ productions: Array, loading: boolean }} Productions data and loading flag.
 */
export function useProductions( seasonId, colorBy ) {
	/** @type {[Array, Function]} Production data from the REST API. */
	const [ productions, setProductions ] = useState( [] );

	/** @type {[boolean, Function]} Whether productions are being fetched. */
	const [ loading, setLoading ] = useState( false );

	useEffect( () => {
		if ( ! seasonId ) {
			setProductions( [] );
			return;
		}
		setLoading( true );
		apiFetch( {
			path: `/telex-season-timeline/v1/productions/${ seasonId }?color_by=${ encodeURIComponent( colorBy ) }`,
		} )
			.then( ( data ) => {
				setProductions( data || [] );
				setLoading( false );
			} )
			.catch( () => {
				setProductions( [] );
				setLoading( false );
			} );
	}, [ seasonId, colorBy ] );

	return { productions, loading };
}
