<?php
/**
 * Unit tests for Telex_Season_Timeline_Rest_Api.
 *
 * Tests REST route registration and the productions endpoint callback.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

require_once dirname( __DIR__ ) . '/class-test-base.php';

/**
 * Test case for the REST API sub-system.
 *
 * @since 0.1.0
 * @group unit
 * @group rest-api
 */
class Test_Telex_Season_Timeline_Rest_Api extends Telex_Season_Timeline_Test_Base {

	/**
	 * The REST API instance under test.
	 *
	 * @var Telex_Season_Timeline_Rest_Api
	 */
	private Telex_Season_Timeline_Rest_Api $rest_api;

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
		$this->rest_api  = Telex_Season_Timeline_Rest_Api::get_instance();
		$this->season_id = $this->create_season( 'Test Season REST' );
	}

	/**
	 * Tests that get_instance returns the same object (Singleton).
	 *
	 * @return void
	 */
	public function test_singleton_returns_same_instance(): void {
		$a = Telex_Season_Timeline_Rest_Api::get_instance();
		$b = Telex_Season_Timeline_Rest_Api::get_instance();

		$this->assertSame( $a, $b );
	}

	/**
	 * Tests that get_productions returns empty array for season with no productions.
	 *
	 * @return void
	 */
	public function test_get_productions_empty_season(): void {
		$request  = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$response = $this->rest_api->get_productions( $request );

		$this->assertInstanceOf( WP_REST_Response::class, $response );
		$this->assertSame( 200, $response->get_status() );
		$this->assertEmpty( $response->get_data() );
	}

	/**
	 * Tests that get_productions returns data for productions with events.
	 *
	 * @return void
	 */
	public function test_get_productions_with_data(): void {
		$prod = $this->create_production( 'REST Show', $this->season_id );

		$this->create_event(
			'REST Event 1',
			$prod['shadow_term_id'],
			'2025-10-01 19:00:00',
			'2025-10-01 21:00:00',
			'Drama'
		);
		$this->create_event(
			'REST Event 2',
			$prod['shadow_term_id'],
			'2025-10-08 19:00:00',
			'2025-10-08 21:00:00',
			'Drama'
		);

		$request = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$request->set_param( 'color_by', 'gatherpress_topic' );

		$response = $this->rest_api->get_productions( $request );
		$data     = $response->get_data();

		$this->assertNotEmpty( $data );
		$this->assertCount( 1, $data );

		$production = $data[0];
		$this->assertSame( 'REST Show', $production['title'] );
		$this->assertSame( '2025-10-01', $production['start_date'] );
		$this->assertSame( '2025-10-08', $production['end_date'] );
		$this->assertSame( 2, $production['performance_count'] );
		$this->assertSame( 'Drama', $production['color_label'] );
		$this->assertArrayHasKey( 'url', $production );
		$this->assertArrayHasKey( 'formatted_start', $production );
		$this->assertArrayHasKey( 'formatted_end', $production );
		$this->assertArrayHasKey( 'formatted_start_full', $production );
		$this->assertArrayHasKey( 'formatted_end_full', $production );
		$this->assertArrayHasKey( 'formatted_perf', $production );
	}

	/**
	 * Tests that color_by parameter resolves the correct taxonomy.
	 *
	 * @return void
	 */
	public function test_color_by_resolves_venue(): void {
		$prod = $this->create_production( 'Venue Show', $this->season_id );

		$this->create_event(
			'Venue Event',
			$prod['shadow_term_id'],
			'2025-11-01 19:00:00',
			'2025-11-01 21:00:00',
			'',
			'Main Stage'
		);

		$request = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$request->set_param( 'color_by', '_gatherpress_venue' );

		$response = $this->rest_api->get_productions( $request );
		$data     = $response->get_data();

		$this->assertNotEmpty( $data );
		$this->assertSame( 'Main Stage', $data[0]['color_label'] );
	}

	/**
	 * Tests that default color_by is gatherpress_topic.
	 *
	 * @return void
	 */
	public function test_default_color_by(): void {
		$prod = $this->create_production( 'Default CB Show', $this->season_id );

		$this->create_event(
			'Default CB Event',
			$prod['shadow_term_id'],
			'2025-11-15 19:00:00',
			'2025-11-15 21:00:00',
			'Comedy'
		);

		$request = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		// No color_by param — should default to gatherpress_topic.

		$response = $this->rest_api->get_productions( $request );
		$data     = $response->get_data();

		$this->assertSame( 'Comedy', $data[0]['color_label'] );
	}

	/**
	 * Tests that multiple productions are returned for a season.
	 *
	 * @return void
	 */
	public function test_multiple_productions_in_season(): void {
		$prod_a = $this->create_production( 'Show A', $this->season_id );
		$prod_b = $this->create_production( 'Show B', $this->season_id );

		$this->create_event(
			'Event A',
			$prod_a['shadow_term_id'],
			'2025-09-01 19:00:00',
			'2025-09-01 21:00:00'
		);
		$this->create_event(
			'Event B',
			$prod_b['shadow_term_id'],
			'2025-12-01 19:00:00',
			'2025-12-01 21:00:00'
		);

		$request  = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$response = $this->rest_api->get_productions( $request );
		$data     = $response->get_data();

		$this->assertCount( 2, $data );
		$titles = wp_list_pluck( $data, 'title' );
		$this->assertContains( 'Show A', $titles );
		$this->assertContains( 'Show B', $titles );
	}

	/**
	 * Tests __wakeup throws RuntimeException.
	 *
	 * @return void
	 */
	public function test_wakeup_throws_exception(): void {
		$this->expectException( RuntimeException::class );
		$this->rest_api->__wakeup();
	}
}
