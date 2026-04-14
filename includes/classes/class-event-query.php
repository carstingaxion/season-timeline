<?php

/*
=========================================================================
 * 2. EVENT QUERY — Shadow Term Resolution & Event Data Retrieval
 * ====================================================================== */

/**
 * Handles all queries related to GatherPress events and shadow taxonomy.
 *
 * Resolves shadow terms linking productions to events, retrieves event
 * date ranges, and fetches individual event data for the expanded panel.
 *
 * @since   0.1.0
 * @package TelexSeasonTimeline
 */
class Telex_Season_Timeline_Event_Query {

	/**
	 * The single instance of this class.
	 *
	 * @since  0.1.0
	 * @access private
	 * @var    Telex_Season_Timeline_Event_Query|null
	 */
	private static ?Telex_Season_Timeline_Event_Query $instance = null;

	/**
	 * Returns the single instance of this class.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return Telex_Season_Timeline_Event_Query The singleton instance.
	 */
	public static function get_instance(): Telex_Season_Timeline_Event_Query {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor to enforce singleton pattern.
	 *
	 * @since  0.1.0
	 * @access private
	 */
	private function __construct() {}

	/**
	 * Prevent cloning of the singleton.
	 *
	 * @since  0.1.0
	 * @access private
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Prevent unserializing of the singleton.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return void
	 *
	 * @throws \RuntimeException Always, to prevent unserialization.
	 */
	public function __wakeup(): void {
		throw new \RuntimeException( 'Cannot unserialize a singleton.' );
	}

	/**
	 * Retrieves the earliest start and latest end dates from GatherPress events
	 * linked to a production via the shadow taxonomy.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @param int $production_id The production post ID.
	 *
	 * @return array{start: string, end: string, count: int} Event date range and count.
	 */
	public function get_event_dates( int $production_id ): array {
		$result = array(
			'start' => '',
			'end'   => '',
			'count' => 0,
		);

		$shadow_term = $this->find_shadow_term( $production_id );

		if ( ! $shadow_term ) {
			return $result;
		}

		$events = $this->query_events_by_shadow( $shadow_term->term_id, 200 );

		if ( empty( $events ) ) {
			return $result;
		}

		$starts = array();
		$ends   = array();

		foreach ( $events as $event ) {
			$datetime_start = $this->get_event_meta_datetime( $event->ID, 'start' );
			$datetime_end   = $this->get_event_meta_datetime( $event->ID, 'end' );

			if ( $datetime_start ) {
				$starts[] = $datetime_start;
			}

			if ( $datetime_end ) {
				$ends[] = $datetime_end;
			} elseif ( $datetime_start ) {
				$ends[] = $datetime_start;
			}
		}

		if ( ! empty( $starts ) ) {
			sort( $starts );
			$result['start'] = gmdate( 'Y-m-d', strtotime( $starts[0] ) );
		}

		if ( ! empty( $ends ) ) {
			rsort( $ends );
			$result['end'] = gmdate( 'Y-m-d', strtotime( $ends[0] ) );
		}

		$result['count'] = count( $events );

		return $result;
	}

	/**
	 * Retrieves individual event data for a production (used for zoomed timeline view).
	 *
	 * Returns an array of event objects with url, start, and end fields
	 * for rendering clickable event dots on the expanded panel.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @param int $production_id The production post ID.
	 *
	 * @return array<int, array{url: string, start: string, end: string}> Individual event data.
	 */
	public function get_individual_events( int $production_id ): array {
		$events_data = array();

		$shadow_term = $this->find_shadow_term( $production_id );

		if ( ! $shadow_term ) {
			return $events_data;
		}

		$events = $this->query_events_by_shadow( $shadow_term->term_id, 200 );

		foreach ( $events as $event ) {
			$datetime_start = $this->get_event_meta_datetime( $event->ID, 'start' );
			$datetime_end   = $this->get_event_meta_datetime( $event->ID, 'end' );

			if ( $datetime_start ) {
				$events_data[] = array(
					'url'   => get_permalink( $event->ID ),
					'start' => $datetime_start,
					'end'   => $datetime_end ? $datetime_end : $datetime_start,
				);
			}
		}

		return $events_data;
	}

	/**
	 * Retrieves the first term name for a given taxonomy from events linked
	 * to a production via the shadow taxonomy.
	 *
	 * Since taxonomies like gatherpress_topic and _gatherpress_venue are
	 * registered on gatherpress_event (not on ft_production), we look up
	 * the events linked to this production and read the term from the first
	 * event that has one assigned.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @param int    $production_id The production post ID.
	 * @param string $taxonomy      The taxonomy slug to look up.
	 *
	 * @return string The term name, or empty string if not found.
	 */
	public function get_production_event_term( int $production_id, string $taxonomy ): string {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return '';
		}

		$shadow_term = $this->find_shadow_term( $production_id );

		if ( ! $shadow_term ) {
			return '';
		}

		$events = $this->query_events_by_shadow( $shadow_term->term_id, 1 );

		if ( empty( $events ) ) {
			return '';
		}

		$terms = wp_get_object_terms( $events[0]->ID, $taxonomy, array( 'fields' => 'names' ) );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '';
		}

		return $terms[0];
	}

	/**
	 * Finds the shadow taxonomy term linked to a production.
	 *
	 * Attempts multiple lookup strategies:
	 * 1. By slug 'production-{id}'
	 * 2. By slug '{post-type}-{id}' (ft_production-{id})
	 * 3. By production title slug
	 * 4. By terms directly assigned to the production post
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @param int $production_id The production post ID.
	 *
	 * @return \WP_Term|false The shadow term object or false if not found.
	 */
	public function find_shadow_term( int $production_id ) {
		$shadow_term = get_term_by( 'slug', 'production-' . $production_id, '_ft_production_shadow' );

		if ( ! $shadow_term ) {
			$shadow_term = get_term_by( 'slug', 'ft_production-' . $production_id, '_ft_production_shadow' );
		}

		if ( ! $shadow_term ) {
			$shadow_term = get_term_by(
				'slug',
				sanitize_title( get_the_title( $production_id ) ),
				'_ft_production_shadow'
			);
		}

		if ( ! $shadow_term ) {
			$shadow_terms = wp_get_object_terms( $production_id, '_ft_production_shadow' );

			if ( ! is_wp_error( $shadow_terms ) && ! empty( $shadow_terms ) ) {
				$shadow_term = $shadow_terms[0];
			}
		}

		return $shadow_term ? $shadow_term : false;
	}

	/**
	 * Queries published gatherpress_event posts linked via the shadow taxonomy.
	 *
	 * @since  0.1.0
	 * @access private
	 *
	 * @param int $shadow_term_id The shadow taxonomy term ID.
	 * @param int $limit          Maximum number of events to return.
	 *
	 * @return \WP_Post[] Array of event post objects.
	 */
	private function query_events_by_shadow( int $shadow_term_id, int $limit = 200 ): array {
		return get_posts( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'post_type'              => 'gatherpress_event',
				'posts_per_page'         => $limit,
				'post_status'            => 'publish',
				'no_found_rows'          => true,
				'update_post_term_cache' => ( 1 === $limit ),
				'update_post_meta_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => '_ft_production_shadow',
						'field'    => 'term_id',
						'terms'    => $shadow_term_id,
					),
				),
				'orderby'                => 'date',
				'order'                  => 'ASC',
			)
		);
	}

	/**
	 * Retrieves a GatherPress event datetime meta value.
	 *
	 * Checks both the unprefixed and underscore-prefixed meta keys
	 * for compatibility across GatherPress versions.
	 *
	 * @since  0.1.0
	 * @access private
	 *
	 * @param int    $event_id The event post ID.
	 * @param string $type     Either 'start' or 'end'.
	 *
	 * @return string The datetime string, or empty string if not found.
	 */
	private function get_event_meta_datetime( int $event_id, string $type ): string {
		$meta_key = 'gatherpress_datetime_' . $type;
		$value    = get_post_meta( $event_id, $meta_key, true );

		if ( ! $value ) {
			$value = get_post_meta( $event_id, '_' . $meta_key, true );
		}

		return is_string( $value ) ? $value : '';
	}
}
