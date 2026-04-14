<?php
/**
 * Integration tests for the Season at a Glance Timeline.
 *
 * Tests the full data flow: creating productions and events,
 * querying via the REST API, and rendering the block output.
 * Verifies that all sub-systems work together correctly.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

require_once dirname( __DIR__ ) . '/class-test-base.php';

/**
 * Integration test case for the full plugin flow.
 *
 * @since 0.1.0
 * @group integration
 * @group full-flow
 */
class Test_Telex_Season_Timeline_Full_Flow extends Telex_Season_Timeline_Test_Base {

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
		$this->season_id = $this->create_season( 'Integration Season' );

		// Load the renderer.
		if ( ! class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
			$render_file = dirname( __DIR__, 2 ) . '/src/render.php';
			if ( file_exists( $render_file ) ) {
				$attributes = array( 'seasonId' => 0 );
				ob_start();
				include $render_file;
				ob_end_clean();
			}
		}
	}

	/**
	 * Tests the complete flow from production creation to rendered output.
	 *
	 * Creates multiple productions with events, queries them via the
	 * REST API, and verifies the rendered HTML contains all expected
	 * elements and data.
	 *
	 * @return void
	 */
	public function test_complete_season_flow(): void {
		// Create two productions with different topics.
		$prod_musical = $this->create_production( 'West Side Story', $this->season_id );
		$prod_drama   = $this->create_production( 'Hamlet', $this->season_id );

		// Add events to the musical.
		$this->create_event(
			'WSS Perf 1',
			$prod_musical['shadow_term_id'],
			'2025-09-12 19:30:00',
			'2025-09-12 22:00:00',
			'Musical',
			'Main Stage'
		);
		$this->create_event(
			'WSS Perf 2',
			$prod_musical['shadow_term_id'],
			'2025-09-13 14:00:00',
			'2025-09-13 16:30:00',
			'Musical',
			'Main Stage'
		);
		$this->create_event(
			'WSS Perf 3',
			$prod_musical['shadow_term_id'],
			'2025-09-20 19:30:00',
			'2025-09-20 22:00:00',
			'Musical',
			'Main Stage'
		);

		// Add events to the drama.
		$this->create_event(
			'Hamlet Perf 1',
			$prod_drama['shadow_term_id'],
			'2025-10-03 19:30:00',
			'2025-10-03 21:30:00',
			'Drama',
			'Black Box'
		);
		$this->create_event(
			'Hamlet Perf 2',
			$prod_drama['shadow_term_id'],
			'2025-10-10 19:30:00',
			'2025-10-10 21:30:00',
			'Drama',
			'Black Box'
		);

		// 1. Verify event date ranges via EventQuery.
		$plugin = Telex_Season_Timeline::get_instance();

		$musical_dates = $plugin->get_event_dates( $prod_musical['post_id'] );
		$this->assertSame( '2025-09-12', $musical_dates['start'] );
		$this->assertSame( '2025-09-20', $musical_dates['end'] );
		$this->assertSame( 3, $musical_dates['count'] );

		$drama_dates = $plugin->get_event_dates( $prod_drama['post_id'] );
		$this->assertSame( '2025-10-03', $drama_dates['start'] );
		$this->assertSame( '2025-10-10', $drama_dates['end'] );
		$this->assertSame( 2, $drama_dates['count'] );

		// 2. Verify taxonomy term resolution.
		$musical_topic = $plugin->get_production_event_term( $prod_musical['post_id'], 'gatherpress_topic' );
		$this->assertSame( 'Musical', $musical_topic );

		$drama_venue = $plugin->get_production_event_term( $prod_drama['post_id'], '_gatherpress_venue' );
		$this->assertSame( 'Black Box', $drama_venue );

		// 3. Verify REST API returns both productions.
		$rest_api = Telex_Season_Timeline_Rest_Api::get_instance();
		$request  = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$response = $rest_api->get_productions( $request );
		$data     = $response->get_data();

		$this->assertCount( 2, $data );
		$titles = wp_list_pluck( $data, 'title' );
		$this->assertContains( 'West Side Story', $titles );
		$this->assertContains( 'Hamlet', $titles );

		// 4. Verify individual events are accessible.
		$musical_events = $plugin->get_individual_events( $prod_musical['post_id'] );
		$this->assertCount( 3, $musical_events );

		foreach ( $musical_events as $evt ) {
			$this->assertArrayHasKey( 'url', $evt );
			$this->assertArrayHasKey( 'start', $evt );
			$this->assertArrayHasKey( 'end', $evt );
			$this->assertNotEmpty( $evt['url'] );
		}

		// 5. Verify rendered output.
		if ( class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
			$html = Telex_Season_Timeline_Renderer::get_instance()->render(
				array(
					'seasonId' => $this->season_id,
					'colorBy'  => 'gatherpress_topic',
					'orderBy'  => 'upcoming',
					'order'    => 'asc',
				)
			);

			$this->assertStringContainsString( 'West Side Story', $html );
			$this->assertStringContainsString( 'Hamlet', $html );
			$this->assertStringContainsString( 'telex-season-timeline__bar', $html );
			$this->assertStringContainsString( 'telex-season-timeline__legend', $html );
			$this->assertStringContainsString( 'telex-season-timeline__tooltip', $html );

			// West Side Story should appear before Hamlet (earlier start date).
			$pos_wss    = strpos( $html, 'West Side Story' );
			$pos_hamlet = strpos( $html, 'Hamlet' );
			$this->assertLessThan( $pos_hamlet, $pos_wss );
		}
	}

	/**
	 * Tests that color assignment is consistent across REST and render.
	 *
	 * @return void
	 */
	public function test_color_consistency_across_systems(): void {
		$prod = $this->create_production( 'Color Consistency Show', $this->season_id );

		$this->create_event(
			'CC Event',
			$prod['shadow_term_id'],
			'2025-09-01 19:00:00',
			'2025-09-01 21:00:00',
			'Musical'
		);

		// Get color from the Color sub-system.
		$expected_color = Telex_Season_Timeline_Color::get_instance()->get_color( 'Musical', 0 );

		// Get color via REST API response.
		$rest_api = Telex_Season_Timeline_Rest_Api::get_instance();
		$request  = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$request->set_param( 'color_by', 'gatherpress_topic' );
		$response = $rest_api->get_productions( $request );
		$data     = $response->get_data();

		$this->assertSame( 'Musical', $data[0]['color_label'] );

		// Verify the rendered HTML contains the expected color.
		if ( class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
			$html = Telex_Season_Timeline_Renderer::get_instance()->render(
				array(
					'seasonId' => $this->season_id,
					'colorBy'  => 'gatherpress_topic',
				)
			);

			$this->assertStringContainsString( $expected_color, $html );
		}
	}

	/**
	 * Tests the flow with color_by set to venue taxonomy.
	 *
	 * @return void
	 */
	public function test_flow_with_venue_color_by(): void {
		$prod = $this->create_production( 'Venue Flow Show', $this->season_id );

		$this->create_event(
			'VF Event',
			$prod['shadow_term_id'],
			'2025-10-01 19:00:00',
			'2025-10-01 21:00:00',
			'Drama',
			'Outdoor Amphitheatre'
		);

		// REST API with venue color_by.
		$rest_api = Telex_Season_Timeline_Rest_Api::get_instance();
		$request  = new WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $this->season_id );
		$request->set_param( 'color_by', '_gatherpress_venue' );
		$response = $rest_api->get_productions( $request );
		$data     = $response->get_data();

		$this->assertSame( 'Outdoor Amphitheatre', $data[0]['color_label'] );

		// Render with venue color_by.
		if ( class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
			$html = Telex_Season_Timeline_Renderer::get_instance()->render(
				array(
					'seasonId' => $this->season_id,
					'colorBy'  => '_gatherpress_venue',
				)
			);

			$this->assertStringContainsString( 'Outdoor Amphitheatre', $html );
		}
	}

	/**
	 * Tests that the get_productions_data orchestrator method works.
	 *
	 * @return void
	 */
	public function test_get_productions_data_orchestrator(): void {
		$prod = $this->create_production( 'Orchestrator Data Show', $this->season_id );

		$this->create_event(
			'OD Event',
			$prod['shadow_term_id'],
			'2025-11-01 19:00:00',
			'2025-11-01 21:00:00'
		);

		$data = Telex_Season_Timeline::get_instance()->get_productions_data( $this->season_id );

		$this->assertIsArray( $data );
		$this->assertNotEmpty( $data );
		$this->assertSame( 'Orchestrator Data Show', $data[0]['title'] );
	}

	/**
	 * Tests rendering with all block attributes set.
	 *
	 * @return void
	 */
	public function test_render_with_all_attributes(): void {
		if ( ! class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
			$this->markTestSkipped( 'Renderer class not available.' );
		}

		$prod = $this->create_production( 'Full Attr Show', $this->season_id );

		$this->create_event(
			'FA Event',
			$prod['shadow_term_id'],
			'2025-10-01 19:00:00',
			'2025-10-01 21:00:00',
			'Comedy',
			'Black Box'
		);

		$html = Telex_Season_Timeline_Renderer::get_instance()->render(
			array(
				'seasonId'     => $this->season_id,
				'colorBy'      => 'gatherpress_topic',
				'orderBy'      => 'title',
				'order'        => 'desc',
				'upcomingOnly' => false,
			)
		);

		$this->assertStringContainsString( 'Full Attr Show', $html );
		$this->assertStringContainsString( 'telex-season-timeline__wrapper', $html );
	}

	/**
	 * Tests that shadow term lookup works for productions with events.
	 *
	 * @return void
	 */
	public function test_shadow_term_integration(): void {
		$prod = $this->create_production( 'Shadow Integration' );

		$shadow = Telex_Season_Timeline_Event_Query::get_instance()->find_shadow_term( $prod['post_id'] );

		$this->assertInstanceOf( WP_Term::class, $shadow );
		$this->assertSame( $prod['shadow_term_id'], $shadow->term_id );

		// Assign events via shadow term.
		$this->create_event(
			'Shadow Event',
			$shadow->term_id,
			'2025-12-01 19:00:00',
			'2025-12-01 21:00:00'
		);

		$dates = Telex_Season_Timeline_Event_Query::get_instance()->get_event_dates( $prod['post_id'] );

		$this->assertSame( '2025-12-01', $dates['start'] );
		$this->assertSame( 1, $dates['count'] );
	}

	/**
	 * Tests that productions without events are excluded from rendered output.
	 *
	 * @return void
	 */
	public function test_production_without_events_excluded(): void {
		if ( ! class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
			$this->markTestSkipped( 'Renderer class not available.' );
		}

		// Production with events.
		$with_events = $this->create_production( 'Has Events', $this->season_id );
		$this->create_event(
			'Valid Event',
			$with_events['shadow_term_id'],
			'2025-10-01 19:00:00',
			'2025-10-01 21:00:00'
		);

		// Production without events.
		$this->create_production( 'No Events Prod', $this->season_id );

		$html = Telex_Season_Timeline_Renderer::get_instance()->render(
			array(
				'seasonId' => $this->season_id,
			)
		);

		$this->assertStringContainsString( 'Has Events', $html );
		$this->assertStringNotContainsString( 'No Events Prod', $html );
	}
}
