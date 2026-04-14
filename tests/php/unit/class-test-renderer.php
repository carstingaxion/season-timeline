<?php
/**
 * Unit tests for Telex_Season_Timeline_Renderer.
 *
 * Tests server-side rendering of the block, including empty states,
 * production filtering, sorting, and HTML output.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

require_once dirname( __DIR__ ) . '/class-test-base.php';

// Ensure the Renderer class is available.
if ( ! class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
	$render_path = dirname( __DIR__, 2 ) . '/src/render.php';
	if ( file_exists( $render_path ) ) {
		// We need to define the $attributes variable before including render.php,
		// but we'll use the class directly, so we mock it.
		// Instead, let's just include it; the echo at the end will be suppressed.
	}
}

/**
 * Test case for the Renderer sub-system.
 *
 * @since 0.1.0
 * @group unit
 * @group renderer
 */
class Test_Telex_Season_Timeline_Renderer extends Telex_Season_Timeline_Test_Base {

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
		$this->season_id = $this->create_season( 'Renderer Test Season' );

		// Load the renderer class if not already available.
		if ( ! class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
			$render_file = dirname( __DIR__, 2 ) . '/src/render.php';
			if ( file_exists( $render_file ) ) {
				// Wrap in output buffer since the file echoes output.
				$attributes = array( 'seasonId' => 0 );
				ob_start();
				include $render_file;
				ob_end_clean();
			}
		}
	}

	/**
	 * Helper to render the block with given attributes.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @return string The rendered HTML.
	 */
	private function render_block( array $attributes ): string {
		if ( ! class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
			$this->markTestSkipped( 'Renderer class not available.' );
		}

		return Telex_Season_Timeline_Renderer::get_instance()->render( $attributes );
	}

	/**
	 * Tests that rendering with no seasonId returns empty state.
	 *
	 * @return void
	 */
	public function test_render_no_season_shows_empty(): void {
		$html = $this->render_block( array( 'seasonId' => 0 ) );

		$this->assertStringContainsString( 'telex-season-timeline__empty', $html );
		$this->assertStringContainsString( 'No season selected', $html );
	}

	/**
	 * Tests that rendering with an empty season shows empty state.
	 *
	 * @return void
	 */
	public function test_render_empty_season(): void {
		$html = $this->render_block( array( 'seasonId' => $this->season_id ) );

		$this->assertStringContainsString( 'No productions found', $html );
	}

	/**
	 * Tests that rendering with productions outputs timeline HTML.
	 *
	 * @return void
	 */
	public function test_render_with_productions(): void {
		$prod = $this->create_production( 'Render Show', $this->season_id );

		$this->create_event(
			'Render Event 1',
			$prod['shadow_term_id'],
			'2025-10-01 19:00:00',
			'2025-10-01 21:00:00',
			'Musical'
		);
		$this->create_event(
			'Render Event 2',
			$prod['shadow_term_id'],
			'2025-10-15 19:00:00',
			'2025-10-15 21:00:00',
			'Musical'
		);

		$html = $this->render_block(
			array(
				'seasonId' => $this->season_id,
				'colorBy'  => 'gatherpress_topic',
			)
		);

		$this->assertStringContainsString( 'telex-season-timeline__wrapper', $html );
		$this->assertStringContainsString( 'telex-season-timeline__axis', $html );
		$this->assertStringContainsString( 'telex-season-timeline__tracks', $html );
		$this->assertStringContainsString( 'telex-season-timeline__row', $html );
		$this->assertStringContainsString( 'telex-season-timeline__bar', $html );
		$this->assertStringContainsString( 'telex-season-timeline__legend', $html );
		$this->assertStringContainsString( 'Render Show', $html );
		$this->assertStringContainsString( 'data-production-id', $html );
		$this->assertStringContainsString( 'data-events', $html );
	}

	/**
	 * Tests that the upcomingOnly attribute filters past productions.
	 *
	 * @return void
	 */
	public function test_upcoming_only_filters_past(): void {
		$past_prod = $this->create_production( 'Past Show', $this->season_id );

		$this->create_event(
			'Past Event',
			$past_prod['shadow_term_id'],
			'2020-01-01 19:00:00',
			'2020-01-01 21:00:00'
		);

		$html = $this->render_block(
			array(
				'seasonId'     => $this->season_id,
				'upcomingOnly' => true,
			)
		);

		$this->assertStringNotContainsString( 'Past Show', $html );
		$this->assertStringContainsString( 'No productions with performance dates found', $html );
	}

	/**
	 * Tests that order by title sorts correctly.
	 *
	 * @return void
	 */
	public function test_order_by_title(): void {
		$prod_z = $this->create_production( 'Zebra Show', $this->season_id );
		$prod_a = $this->create_production( 'Alpha Show', $this->season_id );

		$this->create_event( 'Z Event', $prod_z['shadow_term_id'], '2025-10-01 19:00:00', '2025-10-01 21:00:00' );
		$this->create_event( 'A Event', $prod_a['shadow_term_id'], '2025-11-01 19:00:00', '2025-11-01 21:00:00' );

		$html = $this->render_block(
			array(
				'seasonId' => $this->season_id,
				'orderBy'  => 'title',
				'order'    => 'asc',
			)
		);

		$pos_alpha = strpos( $html, 'Alpha Show' );
		$pos_zebra = strpos( $html, 'Zebra Show' );

		$this->assertNotFalse( $pos_alpha );
		$this->assertNotFalse( $pos_zebra );
		$this->assertLessThan( $pos_zebra, $pos_alpha, 'Alpha should appear before Zebra in ascending title order.' );
	}

	/**
	 * Tests that descending order reverses the sort.
	 *
	 * @return void
	 */
	public function test_order_desc(): void {
		$prod_z = $this->create_production( 'Zebra Desc', $this->season_id );
		$prod_a = $this->create_production( 'Alpha Desc', $this->season_id );

		$this->create_event( 'Z Desc Event', $prod_z['shadow_term_id'], '2025-10-01 19:00:00', '2025-10-01 21:00:00' );
		$this->create_event( 'A Desc Event', $prod_a['shadow_term_id'], '2025-11-01 19:00:00', '2025-11-01 21:00:00' );

		$html = $this->render_block(
			array(
				'seasonId' => $this->season_id,
				'orderBy'  => 'title',
				'order'    => 'desc',
			)
		);

		$pos_alpha = strpos( $html, 'Alpha Desc' );
		$pos_zebra = strpos( $html, 'Zebra Desc' );

		$this->assertNotFalse( $pos_alpha );
		$this->assertNotFalse( $pos_zebra );
		$this->assertLessThan( $pos_alpha, $pos_zebra, 'Zebra should appear before Alpha in descending title order.' );
	}

	/**
	 * Tests that the tooltip date format filter is applied.
	 *
	 * @return void
	 */
	public function test_tooltip_date_format_filter(): void {
		$prod = $this->create_production( 'Filter Show', $this->season_id );

		$this->create_event(
			'Filter Event',
			$prod['shadow_term_id'],
			'2025-10-15 19:00:00',
			'2025-10-15 21:00:00'
		);

		add_filter(
			'telex_season_timeline_tooltip_date_format',
			function (): string {
				return 'd.m.Y';
			}
		);

		$html = $this->render_block(
			array(
				'seasonId' => $this->season_id,
			)
		);

		// The tooltip should contain "15.10.2025" (the custom format).
		$this->assertStringContainsString( '15.10.2025', $html );

		// Clean up filter.
		remove_all_filters( 'telex_season_timeline_tooltip_date_format' );
	}

	/**
	 * Tests that the today line is rendered when today falls within range.
	 *
	 * @return void
	 */
	public function test_today_line_rendered_when_in_range(): void {
		$prod = $this->create_production( 'Today Show', $this->season_id );

		$today     = wp_date( 'Y-m-d' );
		$yesterday = wp_date( 'Y-m-d', strtotime( '-1 day' ) );
		$tomorrow  = wp_date( 'Y-m-d', strtotime( '+30 days' ) );

		$this->create_event(
			'Today Event 1',
			$prod['shadow_term_id'],
			$yesterday . ' 19:00:00',
			$yesterday . ' 21:00:00'
		);
		$this->create_event(
			'Today Event 2',
			$prod['shadow_term_id'],
			$tomorrow . ' 19:00:00',
			$tomorrow . ' 21:00:00'
		);

		$html = $this->render_block(
			array(
				'seasonId' => $this->season_id,
			)
		);

		$this->assertStringContainsString( 'telex-season-timeline__today-line', $html );
		$this->assertStringContainsString( 'telex-season-timeline__today-marker', $html );
	}

	/**
	 * Tests that the production label trigger button is rendered.
	 *
	 * @return void
	 */
	public function test_production_trigger_button_rendered(): void {
		$prod = $this->create_production( 'Trigger Show', $this->season_id );

		$this->create_event(
			'Trigger Event',
			$prod['shadow_term_id'],
			'2025-10-01 19:00:00',
			'2025-10-01 21:00:00'
		);

		$html = $this->render_block(
			array(
				'seasonId' => $this->season_id,
			)
		);

		$this->assertStringContainsString( 'telex-season-timeline__production-trigger', $html );
		$this->assertStringContainsString( 'data-production-id="' . $prod['post_id'] . '"', $html );
	}

	/**
	 * Tests that the Renderer singleton prevents wakeup.
	 *
	 * @return void
	 */
	public function test_renderer_wakeup_throws_exception(): void {
		if ( ! class_exists( 'Telex_Season_Timeline_Renderer' ) ) {
			$this->markTestSkipped( 'Renderer class not available.' );
		}

		$this->expectException( RuntimeException::class );
		Telex_Season_Timeline_Renderer::get_instance()->__wakeup();
	}
}
