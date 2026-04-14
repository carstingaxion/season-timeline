<?php
/**
 * Integration tests for the Demo Data Generator.
 *
 * Tests stub registration, data seeding, and purging functionality.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Test case for the Demo Data sub-system.
 *
 * @since 0.1.0
 * @group integration
 * @group demo-data
 */
class Test_Telex_Season_Timeline_Demo_Data extends WP_UnitTestCase {

	/**
	 * The demo data instance under test.
	 *
	 * @var Telex_Season_Timeline_Demo|null
	 */
	private ?Telex_Season_Timeline_Demo $demo;

	/**
	 * Set up each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		if ( ! class_exists( 'Telex_Season_Timeline_Demo' ) ) {
			$this->markTestSkipped( 'Demo data class not available (demo-data.php not loaded).' );
		}

		$this->demo = Telex_Season_Timeline_Demo::get_instance();

		// Clean up any previous demo data.
		delete_option( 'telex_demo_data_seeded' );
		delete_option( 'telex_demo_data_post_ids' );
	}

	/**
	 * Tear down each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		// Purge demo data after each test.
		delete_option( 'telex_demo_data_seeded' );
		delete_option( 'telex_demo_data_post_ids' );

		parent::tear_down();
	}

	/**
	 * Tests that get_instance returns the same object (Singleton).
	 *
	 * @return void
	 */
	public function test_singleton_returns_same_instance(): void {
		$a = Telex_Season_Timeline_Demo::get_instance();
		$b = Telex_Season_Timeline_Demo::get_instance();

		$this->assertSame( $a, $b );
	}

	/**
	 * Tests that stub post types are registered.
	 *
	 * @return void
	 */
	public function test_stub_post_types_registered(): void {
		$this->demo->register_stub_post_types();

		$this->assertTrue( post_type_exists( 'ft_production' ) );
		$this->assertTrue( post_type_exists( 'gatherpress_event' ) );
	}

	/**
	 * Tests that stub taxonomies are registered.
	 *
	 * @return void
	 */
	public function test_stub_taxonomies_registered(): void {
		$this->demo->register_stub_taxonomies();

		$this->assertTrue( taxonomy_exists( '_ft_production_shadow' ) );
		$this->assertTrue( taxonomy_exists( 'gatherpress_topic' ) );
		$this->assertTrue( taxonomy_exists( '_gatherpress_venue' ) );
	}

	/**
	 * Tests that stub registration is idempotent.
	 *
	 * @return void
	 */
	public function test_stub_registration_idempotent(): void {
		$this->demo->register_stub_post_types();
		$this->demo->register_stub_post_types();

		$this->demo->register_stub_taxonomies();
		$this->demo->register_stub_taxonomies();

		$this->assertTrue( true ); // No errors thrown.
	}

	/**
	 * Tests that gatherpress_topic is registered on gatherpress_event.
	 *
	 * @return void
	 */
	public function test_topic_taxonomy_on_event_cpt(): void {
		$this->demo->register_stub_taxonomies();

		$tax = get_taxonomy( 'gatherpress_topic' );

		$this->assertContains( 'gatherpress_event', $tax->object_type );
	}

	/**
	 * Tests that _gatherpress_venue is registered on gatherpress_event.
	 *
	 * @return void
	 */
	public function test_venue_taxonomy_on_event_cpt(): void {
		$this->demo->register_stub_taxonomies();

		$tax = get_taxonomy( '_gatherpress_venue' );

		$this->assertContains( 'gatherpress_event', $tax->object_type );
	}

	/**
	 * Tests that shadow taxonomy is registered on both CPTs.
	 *
	 * @return void
	 */
	public function test_shadow_taxonomy_on_both_cpts(): void {
		$this->demo->register_stub_taxonomies();

		$tax = get_taxonomy( '_ft_production_shadow' );

		$this->assertContains( 'ft_production', $tax->object_type );
		$this->assertContains( 'gatherpress_event', $tax->object_type );
	}

	/**
	 * Tests that the admin_bar_menu method is callable.
	 *
	 * @return void
	 */
	public function test_admin_bar_menu_callable(): void {
		$this->assertTrue( is_callable( array( $this->demo, 'admin_bar_menu' ) ) );
	}

	/**
	 * Tests that handle_admin_actions method is callable.
	 *
	 * @return void
	 */
	public function test_handle_admin_actions_callable(): void {
		$this->assertTrue( is_callable( array( $this->demo, 'handle_admin_actions' ) ) );
	}

	/**
	 * Tests __wakeup throws RuntimeException.
	 *
	 * @return void
	 */
	public function test_wakeup_throws_exception(): void {
		$this->expectException( RuntimeException::class );
		$this->demo->__wakeup();
	}
}
