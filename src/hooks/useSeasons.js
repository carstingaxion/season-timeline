/**
 * Custom hook for fetching Season taxonomy terms.
 *
 * Fetches all available season terms from the WordPress REST API
 * on mount and exposes them along with loading state.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { useState, useEffect } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

/**
 * Fetches season terms from the REST API.
 *
 * @since 0.1.0
 *
 * @return {{ seasons: Array, seasonsLoading: boolean }} Season terms and loading flag.
 */
export function useSeasons() {
	/** @type {[Array, Function]} Season taxonomy terms. */
	const [ seasons, setSeasons ] = useState( [] );

	/** @type {[boolean, Function]} Whether seasons are being fetched. */
	const [ seasonsLoading, setSeasonsLoading ] = useState( true );

	useEffect( () => {
		setSeasonsLoading( true );
		apiFetch( { path: '/wp/v2/season?per_page=100' } )
			.then( ( terms ) => {
				setSeasons( terms || [] );
				setSeasonsLoading( false );
			} )
			.catch( () => {
				setSeasons( [] );
				setSeasonsLoading( false );
			} );
	}, [] );

	return { seasons, seasonsLoading };
}
