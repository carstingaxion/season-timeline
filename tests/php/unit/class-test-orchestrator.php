<?php
/**
 * Unit tests for Telex_Season_Timeline (orchestrator).
 *
 * Tests the main plugin singleton, sub-system accessors, delegation
 * methods, and global accessor functions.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

require_once dirname( __DIR__ ) . '/class-test-base.php';

/**
 * Test case for the main plugin orchestrator.
 *
 * @since 0.1.0
 * @group unit
 * @group orchestrator
 */
class Test_Telex_Season_Timeline_Orchestrator extends Telex_Season_Timeline_Test_Base {

	/**
	 * The plugin orchestrator instance.
	 *
	 * @var Telex_Season_Timeline
	 */
	private Telex_Season_Timeline $plugin;

	/**
	 * Set up each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		$this->register_test_types();
		$this->plugin = Telex_Season_Timeline::get_instance();
	}

	/**
	 * Tests that get_instance returns the same object (Singleton).
	 *
	 * @return void
	 */
	public function test_singleton_returns_same_instance(): void {
		$a = Telex_Season_Timeline::get_instance();
		$b = Telex_Season_Timeline::get_instance();

		$this->assertSame( $a, $b );
	}

	/**
	 * Tests that color() returns the Color sub-system.
	 *
	 * @return void
	 */
	public function test_color_accessor(): void {
		$color = $this->plugin->color();

		$this->assertInstanceOf( Telex_Season_Timeline_Color::class, $color );
		$this->assertSame( Telex_Season_Timeline_Color::get_instance(), $color );
	}

	/**
	 * Tests that event_query() returns the Event Query sub-system.
	 *
	 * @return void
	 */
	public function test_event_query_accessor(): void {
		$eq = $this->plugin->event_query();

		$this->assertInstanceOf( Telex_Season_Timeline_Event_Query::class, $eq );
	}

	/**
	 * Tests that taxonomy() returns the Taxonomy sub-system.
	 *
	 * @return void
	 */
	public function test_taxonomy_accessor(): void {
		$tax = $this->plugin->taxonomy();

		$this->assertInstanceOf( Telex_Season_Timeline_Taxonomy::class, $tax );
	}

	/**
	 * Tests that rest_api() returns the REST API sub-system.
	 *
	 * @return void
	 */
	public function test_rest_api_accessor(): void {
		$rest = $this->plugin->rest_api();

		$this->assertInstanceOf( Telex_Season_Timeline_Rest_Api::class, $rest );
	}

	/**
	 * Tests that block() returns the Block sub-system.
	 *
	 * @return void
	 */
	public function test_block_accessor(): void {
		$block = $this->plugin->block();

		$this->assertInstanceOf( Telex_Season_Timeline_Block::class, $block );
	}

	/**
	 * Tests get_event_dates delegation.
	 *
	 * @return void
	 */
	public function test_get_event_dates_delegation(): void {
		$prod = $this->create_production( 'Delegation Show' );

		$this->create_event(
			'Del Event',
			$prod['shadow_term_id'],
			'2025-10-15 19:00:00',
			'2025-10-15 21:00:00'
		);

		$result = $this->plugin->get_event_dates( $prod['post_id'] );

		$this->assertSame( '2025-10-15', $result['start'] );
		$this->assertSame( 1, $result['count'] );
	}

	/**
	 * Tests get_individual_events delegation.
	 *
	 * @return void
	 */
	public function test_get_individual_events_delegation(): void {
		$prod = $this->create_production( 'Individual Del Show' );

		$this->create_event(
			'Ind Del Event',
			$prod['shadow_term_id'],
			'2025-11-20 19:00:00',
			'2025-11-20 21:00:00'
		);

		$events = $this->plugin->get_individual_events( $prod['post_id'] );

		$this->assertCount( 1, $events );
		$this->assertSame( '2025-11-20 19:00:00', $events[0]['start'] );
	}

	/**
	 * Tests get_color delegation.
	 *
	 * @return void
	 */
	public function test_get_color_delegation(): void {
		$color = $this->plugin->get_color( 'Musical', 0 );

		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/i', $color );
		$this->assertSame(
			Telex_Season_Timeline_Color::get_instance()->get_color( 'Musical', 0 ),
			$color
		);
	}

	/**
	 * Tests get_production_event_term delegation.
	 *
	 * @return void
	 */
	public function test_get_production_event_term_delegation(): void {
		$prod = $this->create_production( 'Term Del Show' );

		$this->create_event(
			'Term Del Event',
			$prod['shadow_term_id'],
			'2025-12-05 19:00:00',
			'2025-12-05 21:00:00',
			'Opera'
		);

		$term = $this->plugin->get_production_event_term( $prod['post_id'], 'gatherpress_topic' );

		$this->assertSame( 'Opera', $term );
	}

	/**
	 * Tests global function telex_season_timeline_get_event_dates.
	 *
	 * @return void
	 */
	public function test_global_function_get_event_dates(): void {
		$this->assertTrue( function_exists( 'telex_season_timeline_get_event_dates' ) );

		$prod = $this->create_production( 'Global Func Show' );

		$this->create_event(
			'Global Event',
			$prod['shadow_term_id'],
			'2025-10-20 19:00:00',
			'2025-10-20 21:00:00'
		);

		$result = telex_season_timeline_get_event_dates( $prod['post_id'] );

		$this->assertSame( '2025-10-20', $result['start'] );
	}

	/**
	 * Tests global function telex_season_timeline_get_individual_events.
	 *
	 * @return void
	 */
	public function test_global_function_get_individual_events(): void {
		$this->assertTrue( function_exists( 'telex_season_timeline_get_individual_events' ) );
	}

	/**
	 * Tests global function telex_season_timeline_get_color.
	 *
	 * @return void
	 */
	public function test_global_function_get_color(): void {
		$this->assertTrue( function_exists( 'telex_season_timeline_get_color' ) );

		$color = telex_season_timeline_get_color( 'Drama', 0 );
		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/i', $color );
	}

	/**
	 * Tests global function telex_season_timeline_get_productions_data.
	 *
	 * @return void
	 */
	public function test_global_function_get_productions_data(): void {
		$this->assertTrue( function_exists( 'telex_season_timeline_get_productions_data' ) );
	}

	/**
	 * Tests __wakeup throws RuntimeException.
	 *
	 * @return void
	 */
	public function test_wakeup_throws_exception(): void {
		$this->expectException( RuntimeException::class );
		$this->plugin->__wakeup();
	}
}
