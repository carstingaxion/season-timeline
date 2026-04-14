<?php
/**
 * Integration tests for the REST API endpoint.
 *
 * Uses the WordPress REST API server infrastructure to test the
 * full request/response cycle including route registration,
 * parameter validation, and response formatting.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

require_once dirname( __DIR__ ) . '/class-test-base.php';

/**
 * Integration test case for the REST endpoint.
 *
 * @since 0.1.0
 * @group integration
 * @group rest-endpoint
 */
class Test_Telex_Season_Timeline_Rest_Endpoint extends Telex_Season_Timeline_Test_Base {

	/**
	 * REST server instance.
	 *
	 * @var WP_REST_Server
	 */
	private WP_REST_Server $server;

	/**
	 * Season term ID used across tests.
	 *
	 * @var int
	 */
	private int $season_id;

	/**
	 * Set up each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		$this->register_test_types();

		// Set up REST server.
		global $wp_rest_server;
		$this->server = $wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init' );

		$this->season_id = $this->create_season( 'REST Endpoint Season' );
	}

	/**
	 * Tear down each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		global $wp_rest_server;
		$wp_rest_server = null;

		parent::tear_down();
	}

	/**
	 * Tests that the REST route is registered.
	 *
	 * @return void
	 */
	public function test_route_is_registered(): void {
		$routes = $this->server->get_routes();

		$this->assertArrayHasKey( '/telex-season-timeline/v1/productions/(?P<season_id>\\d+)', $routes );
	}

	/**
	 * Tests GET request returns 200 with valid season ID.
	 *
	 * @return void
	 */
	public function test_get_productions_returns_200(): void {
		$request  = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
	}

	/**
	 * Tests GET request returns empty array for season without productions.
	 *
	 * @return void
	 */
	public function test_empty_season_returns_empty_array(): void {
		$request  = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertEmpty( $response->get_data() );
	}

	/**
	 * Tests GET request with productions returns correct data structure.
	 *
	 * @return void
	 */
	public function test_productions_data_structure(): void {
		$prod = $this->create_production( 'Endpoint Show', $this->season_id );

		$this->create_event(
			'Endpoint Event',
			$prod['shadow_term_id'],
			'2025-10-15 19:00:00',
			'2025-10-15 21:00:00',
			'Opera'
		);

		$request  = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$response = $this->server->dispatch( $request );
		$data     = $response->get_data();

		$this->assertCount( 1, $data );

		$production = $data[0];

		// Verify all expected fields are present.
		$expected_keys = array(
			'id',
			'title',
			'url',
			'color_label',
			'genre',
			'start_date',
			'end_date',
			'performance_count',
			'formatted_start',
			'formatted_end',
			'formatted_start_full',
			'formatted_end_full',
			'formatted_perf',
		);

		foreach ( $expected_keys as $key ) {
			$this->assertArrayHasKey( $key, $production, "Missing key: $key" );
		}

		$this->assertSame( 'Endpoint Show', $production['title'] );
		$this->assertIsInt( $production['id'] );
		$this->assertIsString( $production['url'] );
		$this->assertIsInt( $production['performance_count'] );
	}

	/**
	 * Tests that the color_by parameter is passed through.
	 *
	 * @return void
	 */
	public function test_color_by_parameter(): void {
		$prod = $this->create_production( 'CB Param Show', $this->season_id );

		$this->create_event(
			'CB Param Event',
			$prod['shadow_term_id'],
			'2025-11-01 19:00:00',
			'2025-11-01 21:00:00',
			'Drama',
			'Main Stage'
		);

		// Query with topic color_by.
		$request = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$request->set_param( 'color_by', 'gatherpress_topic' );
		$response_topic = $this->server->dispatch( $request );
		$data_topic     = $response_topic->get_data();

		$this->assertSame( 'Drama', $data_topic[0]['color_label'] );

		// Query with venue color_by.
		$request2 = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$request2->set_param( 'color_by', '_gatherpress_venue' );
		$response_venue = $this->server->dispatch( $request2 );
		$data_venue     = $response_venue->get_data();

		$this->assertSame( 'Main Stage', $data_venue[0]['color_label'] );
	}

	/**
	 * Tests that the endpoint is publicly accessible.
	 *
	 * @return void
	 */
	public function test_endpoint_is_public(): void {
		// Ensure no user is logged in.
		wp_set_current_user( 0 );

		$request  = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
	}
}
