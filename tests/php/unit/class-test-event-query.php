<?php
/**
 * Unit tests for Telex_Season_Timeline_Event_Query.
 *
 * Tests shadow term resolution, event date range calculation,
 * individual event retrieval, and taxonomy term lookups.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

require_once dirname( __DIR__ ) . '/class-test-base.php';

/**
 * Test case for the Event Query sub-system.
 *
 * @since 0.1.0
 * @group unit
 * @group event-query
 */
class Test_Telex_Season_Timeline_Event_Query extends Telex_Season_Timeline_Test_Base {

	/**
	 * The event query instance under test.
	 *
	 * @var Telex_Season_Timeline_Event_Query
	 */
	private Telex_Season_Timeline_Event_Query $event_query;

	/**
	 * Set up each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		$this->register_test_types();
		$this->event_query = Telex_Season_Timeline_Event_Query::get_instance();
	}

	/**
	 * Tests that get_instance returns the same object (Singleton).
	 *
	 * @return void
	 */
	public function test_singleton_returns_same_instance(): void {
		$a = Telex_Season_Timeline_Event_Query::get_instance();
		$b = Telex_Season_Timeline_Event_Query::get_instance();

		$this->assertSame( $a, $b );
	}

	/**
	 * Tests that find_shadow_term locates a term by production-{id} slug.
	 *
	 * @return void
	 */
	public function test_find_shadow_term_by_production_slug(): void {
		$prod = $this->create_production( 'Test Show' );

		$term = $this->event_query->find_shadow_term( $prod['post_id'] );

		$this->assertInstanceOf( WP_Term::class, $term );
		$this->assertSame( 'production-' . $prod['post_id'], $term->slug );
	}

	/**
	 * Tests that find_shadow_term returns false for a nonexistent production.
	 *
	 * @return void
	 */
	public function test_find_shadow_term_returns_false_for_missing(): void {
		$term = $this->event_query->find_shadow_term( 999999 );

		$this->assertFalse( $term );
	}

	/**
	 * Tests get_event_dates returns empty result when no events are linked.
	 *
	 * @return void
	 */
	public function test_get_event_dates_empty_without_events(): void {
		$prod   = $this->create_production( 'Empty Show' );
		$result = $this->event_query->get_event_dates( $prod['post_id'] );

		$this->assertSame( '', $result['start'] );
		$this->assertSame( '', $result['end'] );
		$this->assertSame( 0, $result['count'] );
	}

	/**
	 * Tests get_event_dates returns correct range with multiple events.
	 *
	 * @return void
	 */
	public function test_get_event_dates_with_events(): void {
		$prod = $this->create_production( 'Dated Show' );

		$this->create_event(
			'Event 1',
			$prod['shadow_term_id'],
			'2025-09-12 19:30:00',
			'2025-09-12 22:00:00'
		);
		$this->create_event(
			'Event 2',
			$prod['shadow_term_id'],
			'2025-09-20 14:00:00',
			'2025-09-20 16:30:00'
		);

		$result = $this->event_query->get_event_dates( $prod['post_id'] );

		$this->assertSame( '2025-09-12', $result['start'] );
		$this->assertSame( '2025-09-20', $result['end'] );
		$this->assertSame( 2, $result['count'] );
	}

	/**
	 * Tests get_event_dates with a single event returns same start and end.
	 *
	 * @return void
	 */
	public function test_get_event_dates_single_event(): void {
		$prod = $this->create_production( 'Solo Show' );

		$this->create_event(
			'Only Event',
			$prod['shadow_term_id'],
			'2025-10-05 19:30:00',
			'2025-10-05 21:30:00'
		);

		$result = $this->event_query->get_event_dates( $prod['post_id'] );

		$this->assertSame( '2025-10-05', $result['start'] );
		$this->assertSame( '2025-10-05', $result['end'] );
		$this->assertSame( 1, $result['count'] );
	}

	/**
	 * Tests get_individual_events returns properly structured data.
	 *
	 * @return void
	 */
	public function test_get_individual_events(): void {
		$prod = $this->create_production( 'Individual Show' );

		$event_id = $this->create_event(
			'Perf 1',
			$prod['shadow_term_id'],
			'2025-11-01 19:00:00',
			'2025-11-01 21:00:00'
		);

		$events = $this->event_query->get_individual_events( $prod['post_id'] );

		$this->assertCount( 1, $events );
		$this->assertArrayHasKey( 'url', $events[0] );
		$this->assertArrayHasKey( 'start', $events[0] );
		$this->assertArrayHasKey( 'end', $events[0] );
		$this->assertSame( '2025-11-01 19:00:00', $events[0]['start'] );
		$this->assertSame( '2025-11-01 21:00:00', $events[0]['end'] );
		$this->assertSame( get_permalink( $event_id ), $events[0]['url'] );
	}

	/**
	 * Tests get_individual_events returns empty array when no events exist.
	 *
	 * @return void
	 */
	public function test_get_individual_events_empty(): void {
		$prod   = $this->create_production( 'No Events' );
		$events = $this->event_query->get_individual_events( $prod['post_id'] );

		$this->assertIsArray( $events );
		$this->assertEmpty( $events );
	}

	/**
	 * Tests get_production_event_term returns the correct term name.
	 *
	 * @return void
	 */
	public function test_get_production_event_term(): void {
		$prod = $this->create_production( 'Topic Show' );

		$this->create_event(
			'Topic Event',
			$prod['shadow_term_id'],
			'2025-12-01 19:00:00',
			'2025-12-01 21:00:00',
			'Musical'
		);

		$term = $this->event_query->get_production_event_term( $prod['post_id'], 'gatherpress_topic' );

		$this->assertSame( 'Musical', $term );
	}

	/**
	 * Tests get_production_event_term returns empty for missing taxonomy.
	 *
	 * @return void
	 */
	public function test_get_production_event_term_missing_taxonomy(): void {
		$prod = $this->create_production( 'Missing Tax Show' );

		$term = $this->event_query->get_production_event_term( $prod['post_id'], 'nonexistent_taxonomy' );

		$this->assertSame( '', $term );
	}

	/**
	 * Tests get_production_event_term returns empty when no terms assigned.
	 *
	 * @return void
	 */
	public function test_get_production_event_term_no_terms(): void {
		$prod = $this->create_production( 'No Terms Show' );

		$this->create_event(
			'No Topic Event',
			$prod['shadow_term_id'],
			'2025-12-15 19:00:00',
			'2025-12-15 21:00:00'
		);

		$term = $this->event_query->get_production_event_term( $prod['post_id'], 'gatherpress_topic' );

		$this->assertSame( '', $term );
	}

	/**
	 * Tests get_event_dates with underscore-prefixed meta keys (fallback).
	 *
	 * @return void
	 */
	public function test_get_event_dates_with_prefixed_meta(): void {
		$prod = $this->create_production( 'Prefixed Meta Show' );

		$event_id = self::factory()->post->create(
			array(
				'post_type'   => 'gatherpress_event',
				'post_title'  => 'Prefixed Event',
				'post_status' => 'publish',
			)
		);

		// Use underscore-prefixed meta keys.
		update_post_meta( $event_id, '_gatherpress_datetime_start', '2025-08-15 19:00:00' );
		update_post_meta( $event_id, '_gatherpress_datetime_end', '2025-08-15 21:00:00' );

		wp_set_object_terms( $event_id, array( $prod['shadow_term_id'] ), '_ft_production_shadow' );

		$result = $this->event_query->get_event_dates( $prod['post_id'] );

		$this->assertSame( '2025-08-15', $result['start'] );
		$this->assertSame( '2025-08-15', $result['end'] );
		$this->assertSame( 1, $result['count'] );
	}

	/**
	 * Tests __wakeup throws RuntimeException.
	 *
	 * @return void
	 */
	public function test_wakeup_throws_exception(): void {
		$this->expectException( RuntimeException::class );
		$this->event_query->__wakeup();
	}
}
