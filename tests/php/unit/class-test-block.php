<?php
/**
 * Unit tests for Telex_Season_Timeline_Block.
 *
 * Tests block registration and editor locale data enqueuing.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Test case for the Block sub-system.
 *
 * @since 0.1.0
 * @group unit
 * @group block
 */
class Test_Telex_Season_Timeline_Block extends WP_UnitTestCase {

	/**
	 * The block instance under test.
	 *
	 * @var Telex_Season_Timeline_Block
	 */
	private Telex_Season_Timeline_Block $block;

	/**
	 * Set up each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		$this->block = Telex_Season_Timeline_Block::get_instance();
	}

	/**
	 * Tests that get_instance returns the same object (Singleton).
	 *
	 * @return void
	 */
	public function test_singleton_returns_same_instance(): void {
		$a = Telex_Season_Timeline_Block::get_instance();
		$b = Telex_Season_Timeline_Block::get_instance();

		$this->assertSame( $a, $b );
	}

	/**
	 * Tests that the enqueue_locale_data method runs without error.
	 *
	 * Since the script handle may not be registered in the test environment,
	 * we just verify the method is callable and doesn't throw.
	 *
	 * @return void
	 */
	public function test_enqueue_locale_data_is_callable(): void {
		$this->assertTrue( is_callable( array( $this->block, 'enqueue_locale_data' ) ) );

		// Should not throw even when script is not registered.
		$this->block->enqueue_locale_data();

		$this->assertTrue( true );
	}

	/**
	 * Tests __wakeup throws RuntimeException.
	 *
	 * @return void
	 */
	public function test_wakeup_throws_exception(): void {
		$this->expectException( RuntimeException::class );
		$this->block->__wakeup();
	}
}
