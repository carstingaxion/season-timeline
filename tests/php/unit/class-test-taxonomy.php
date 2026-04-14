<?php
/**
 * Unit tests for Telex_Season_Timeline_Taxonomy.
 *
 * Tests Season taxonomy registration on the ft_production post type.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Test case for the Taxonomy sub-system.
 *
 * @since 0.1.0
 * @group unit
 * @group taxonomy
 */
class Test_Telex_Season_Timeline_Taxonomy extends WP_UnitTestCase {

	/**
	 * The taxonomy instance under test.
	 *
	 * @var Telex_Season_Timeline_Taxonomy
	 */
	private Telex_Season_Timeline_Taxonomy $taxonomy;

	/**
	 * Set up each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		// Register the production CPT so the taxonomy can attach to it.
		if ( ! post_type_exists( 'ft_production' ) ) {
			register_post_type(
				'ft_production',
				array(
					'public'       => true,
					'show_in_rest' => true,
				)
			);
		}

		$this->taxonomy = Telex_Season_Timeline_Taxonomy::get_instance();
	}

	/**
	 * Tests that get_instance returns the same object (Singleton).
	 *
	 * @return void
	 */
	public function test_singleton_returns_same_instance(): void {
		$a = Telex_Season_Timeline_Taxonomy::get_instance();
		$b = Telex_Season_Timeline_Taxonomy::get_instance();

		$this->assertSame( $a, $b );
	}

	/**
	 * Tests that register() creates the season taxonomy.
	 *
	 * @return void
	 */
	public function test_register_creates_season_taxonomy(): void {
		// Unregister if exists to test fresh registration.
		if ( taxonomy_exists( 'season' ) ) {
			unregister_taxonomy( 'season' );
		}

		$this->assertFalse( taxonomy_exists( 'season' ) );

		$this->taxonomy->register();

		$this->assertTrue( taxonomy_exists( 'season' ) );
	}

	/**
	 * Tests that the season taxonomy is hierarchical.
	 *
	 * @return void
	 */
	public function test_season_taxonomy_is_hierarchical(): void {
		$this->taxonomy->register();

		$tax = get_taxonomy( 'season' );

		$this->assertTrue( $tax->hierarchical );
	}

	/**
	 * Tests that the season taxonomy is available in REST.
	 *
	 * @return void
	 */
	public function test_season_taxonomy_show_in_rest(): void {
		$this->taxonomy->register();

		$tax = get_taxonomy( 'season' );

		$this->assertTrue( $tax->show_in_rest );
	}

	/**
	 * Tests that the season taxonomy is registered on ft_production.
	 *
	 * @return void
	 */
	public function test_season_taxonomy_on_production_cpt(): void {
		$this->taxonomy->register();

		$tax = get_taxonomy( 'season' );

		$this->assertContains( 'ft_production', $tax->object_type );
	}

	/**
	 * Tests that register() is idempotent — calling twice doesn't error.
	 *
	 * @return void
	 */
	public function test_register_is_idempotent(): void {
		$this->taxonomy->register();
		$this->taxonomy->register();

		$this->assertTrue( taxonomy_exists( 'season' ) );
	}

	/**
	 * Tests that the taxonomy has the correct rewrite slug.
	 *
	 * @return void
	 */
	public function test_season_taxonomy_rewrite_slug(): void {
		if ( taxonomy_exists( 'season' ) ) {
			unregister_taxonomy( 'season' );
		}

		$this->taxonomy->register();

		$tax = get_taxonomy( 'season' );

		$this->assertIsArray( $tax->rewrite );
		$this->assertSame( 'season', $tax->rewrite['slug'] );
	}

	/**
	 * Tests __wakeup throws RuntimeException.
	 *
	 * @return void
	 */
	public function test_wakeup_throws_exception(): void {
		$this->expectException( RuntimeException::class );
		$this->taxonomy->__wakeup();
	}
}
