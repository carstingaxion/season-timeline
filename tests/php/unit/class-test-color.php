<?php
/**
 * Unit tests for Telex_Season_Timeline_Color.
 *
 * Tests deterministic color generation from string labels and
 * palette access methods.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Test case for the Color sub-system.
 *
 * @since 0.1.0
 * @group unit
 * @group color
 */
class Test_Telex_Season_Timeline_Color extends WP_UnitTestCase {

	/**
	 * The color instance under test.
	 *
	 * @var Telex_Season_Timeline_Color
	 */
	private Telex_Season_Timeline_Color $color;

	/**
	 * Set up each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		$this->color = Telex_Season_Timeline_Color::get_instance();
	}

	/**
	 * Tests that get_instance() returns the same object (Singleton).
	 *
	 * @return void
	 */
	public function test_singleton_returns_same_instance(): void {
		$instance_a = Telex_Season_Timeline_Color::get_instance();
		$instance_b = Telex_Season_Timeline_Color::get_instance();

		$this->assertSame( $instance_a, $instance_b );
	}

	/**
	 * Tests that get_color returns a valid hex color string.
	 *
	 * @return void
	 */
	public function test_get_color_returns_hex(): void {
		$color = $this->color->get_color( 'Musical', 0 );

		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/i', $color );
	}

	/**
	 * Tests that the same label always produces the same color.
	 *
	 * @return void
	 */
	public function test_get_color_is_deterministic(): void {
		$color_a = $this->color->get_color( 'Drama', 0 );
		$color_b = $this->color->get_color( 'Drama', 5 );

		$this->assertSame( $color_a, $color_b );
	}

	/**
	 * Tests that different labels produce different colors (most of the time).
	 *
	 * @return void
	 */
	public function test_different_labels_produce_different_colors(): void {
		$musical = $this->color->get_color( 'Musical', 0 );
		$drama   = $this->color->get_color( 'Drama', 0 );
		$comedy  = $this->color->get_color( 'Comedy', 0 );

		// At least two of three should differ (hash collisions are possible but rare).
		$unique = array_unique( array( $musical, $drama, $comedy ) );
		$this->assertGreaterThanOrEqual( 2, count( $unique ) );
	}

	/**
	 * Tests that an empty label falls back to index-based color.
	 *
	 * @return void
	 */
	public function test_empty_label_uses_index(): void {
		$palette = $this->color->get_palette();

		$color_0 = $this->color->get_color( '', 0 );
		$color_3 = $this->color->get_color( '', 3 );

		$this->assertSame( $palette[0], $color_0 );
		$this->assertSame( $palette[3], $color_3 );
	}

	/**
	 * Tests that index wraps around the palette length.
	 *
	 * @return void
	 */
	public function test_index_wraps_around_palette(): void {
		$palette = $this->color->get_palette();
		$count   = count( $palette );

		$color = $this->color->get_color( '', $count + 2 );

		$this->assertSame( $palette[2], $color );
	}

	/**
	 * Tests that get_palette returns a non-empty array of hex strings.
	 *
	 * @return void
	 */
	public function test_get_palette_returns_array(): void {
		$palette = $this->color->get_palette();

		$this->assertIsArray( $palette );
		$this->assertNotEmpty( $palette );
		$this->assertCount( 16, $palette );

		foreach ( $palette as $color ) {
			$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/i', $color );
		}
	}

	/**
	 * Tests that __wakeup throws RuntimeException.
	 *
	 * @return void
	 */
	public function test_wakeup_throws_exception(): void {
		$this->expectException( RuntimeException::class );
		$this->color->__wakeup();
	}
}
