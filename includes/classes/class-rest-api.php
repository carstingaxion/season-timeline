<?php
/*
=========================================================================
 * 4. REST API — Endpoint Registration & Callback
 * ====================================================================== */

/**
 * Registers and handles the custom REST API endpoint for season productions.
 *
 * Provides a single endpoint that returns productions for a given season
 * with their event date ranges and taxonomy metadata for color coding.
 *
 * @since   0.1.0
 * @package TelexSeasonTimeline
 */
class Telex_Season_Timeline_Rest_Api {

	/**
	 * The single instance of this class.
	 *
	 * @since  0.1.0
	 * @access private
	 * @var    Telex_Season_Timeline_Rest_Api|null
	 */
	private static ?Telex_Season_Timeline_Rest_Api $instance = null;

	/**
	 * Event query sub-system reference.
	 *
	 * @since  0.1.0
	 * @access private
	 * @var    Telex_Season_Timeline_Event_Query
	 */
	private Telex_Season_Timeline_Event_Query $event_query;

	/**
	 * Color sub-system reference.
	 *
	 * @since  0.1.0
	 * @access private
	 * @var    Telex_Season_Timeline_Color
	 */
	private Telex_Season_Timeline_Color $color;

	/**
	 * Returns the single instance of this class.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return Telex_Season_Timeline_Rest_Api The singleton instance.
	 */
	public static function get_instance(): Telex_Season_Timeline_Rest_Api {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor. Resolves sub-system dependencies.
	 *
	 * @since  0.1.0
	 * @access private
	 */
	private function __construct() {
		$this->event_query = Telex_Season_Timeline_Event_Query::get_instance();
		$this->color       = Telex_Season_Timeline_Color::get_instance();
	}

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
	 * Registers the custom REST API route.
	 *
	 * Hooked to `rest_api_init`.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'telex-season-timeline/v1',
			'/productions/(?P<season_id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_productions' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'season_id' => array(
						'required'          => true,
						'validate_callback' => static function ( $param ): bool {
							return is_numeric( $param ) && absint( $param ) > 0;
						},
						'sanitize_callback' => 'absint',
					),
					'color_by'  => array(
						'required'          => false,
						'default'           => 'gatherpress_topic',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * REST callback: returns productions for a season with their event date ranges.
	 *
	 * Accepts an optional `color_by` parameter specifying the taxonomy slug
	 * to use for color coding. The resolved term name is returned as `color_label`.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @param \WP_REST_Request $request The incoming REST request.
	 *
	 * @return \WP_REST_Response The response containing production data.
	 */
	public function get_productions( \WP_REST_Request $request ): \WP_REST_Response {
		$season_id = absint( $request->get_param( 'season_id' ) );
		$color_by  = sanitize_text_field( $request->get_param( 'color_by' ) );

		if ( empty( $color_by ) ) {
			$color_by = 'gatherpress_topic';
		}

		$productions = get_posts( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'post_type'              => 'ft_production',
				'posts_per_page'         => 100,
				'post_status'            => 'publish',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => true,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'season',
						'field'    => 'term_id',
						'terms'    => $season_id,
					),
				),
			)
		);

		if ( empty( $productions ) ) {
			return new \WP_REST_Response( array(), 200 );
		}

		$date_fmt = get_option( 'date_format', 'F j, Y' );
		$data     = array();

		foreach ( $productions as $index => $production ) {
			$event_dates = $this->event_query->get_event_dates( $production->ID );
			$color_label = $this->event_query->get_production_event_term( $production->ID, $color_by );

			$start_ts   = $event_dates['start'] ? strtotime( $event_dates['start'] ) : 0;
			$end_ts     = $event_dates['end'] ? strtotime( $event_dates['end'] ) : 0;
			$start_fmt  = $start_ts ? date_i18n( 'M j', $start_ts ) : '';
			$end_fmt    = $end_ts ? date_i18n( 'M j', $end_ts ) : '';
			$start_full = $start_ts ? date_i18n( $date_fmt, $start_ts ) : '';
			$end_full   = $end_ts ? date_i18n( $date_fmt, $end_ts ) : '';

			$perf_count = $event_dates['count'];
			$perf_text  = sprintf(
				/* translators: %d: number of performances */
				_n( '%d performance', '%d performances', $perf_count, 'telex-season-timeline' ),
				$perf_count
			);

			$data[] = array(
				'id'                   => $production->ID,
				'title'                => get_the_title( $production ),
				'url'                  => get_permalink( $production ),
				'color_label'          => $color_label,
				'genre'                => $color_label, // backward compat.
				'start_date'           => $event_dates['start'],
				'end_date'             => $event_dates['end'],
				'performance_count'    => $perf_count,
				'formatted_start'      => $start_fmt,
				'formatted_end'        => $end_fmt,
				'formatted_start_full' => $start_full,
				'formatted_end_full'   => $end_full,
				'formatted_perf'       => $perf_text,
			);
		}

		return new \WP_REST_Response( $data, 200 );
	}
}
