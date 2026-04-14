<?php
/**
 * Base test case for Season at a Glance Timeline.
 *
 * Provides shared helper methods used across multiple test classes
 * for creating productions, events, shadow terms, and seasons.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

/**
 * Abstract base test case class.
 *
 * @since 0.1.0
 */
abstract class Telex_Season_Timeline_Test_Base extends WP_UnitTestCase {

	/**
	 * Registers stub post types and taxonomies required for testing.
	 *
	 * Should be called in setUp() or setUpBeforeClass().
	 *
	 * @since  0.1.0
	 * @access protected
	 *
	 * @return void
	 */
	protected function register_test_types(): void {
		if ( ! post_type_exists( 'ft_production' ) ) {
			register_post_type(
				'ft_production',
				array(
					'public'       => true,
					'show_in_rest' => true,
					'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				)
			);
		}

		if ( ! post_type_exists( 'gatherpress_event' ) ) {
			register_post_type(
				'gatherpress_event',
				array(
					'public'       => true,
					'show_in_rest' => true,
					'supports'     => array( 'title', 'editor' ),
				)
			);
		}

		if ( ! taxonomy_exists( '_ft_production_shadow' ) ) {
			register_taxonomy(
				'_ft_production_shadow',
				array( 'ft_production', 'gatherpress_event' ),
				array(
					'public'       => false,
					'show_in_rest' => false,
					'hierarchical' => false,
				)
			);
		}

		if ( ! taxonomy_exists( 'season' ) ) {
			register_taxonomy(
				'season',
				array( 'ft_production' ),
				array(
					'hierarchical' => true,
					'show_in_rest' => true,
				)
			);
		}

		if ( ! taxonomy_exists( 'gatherpress_topic' ) ) {
			register_taxonomy(
				'gatherpress_topic',
				array( 'gatherpress_event' ),
				array(
					'public'       => true,
					'show_in_rest' => true,
					'hierarchical' => true,
				)
			);
		}

		if ( ! taxonomy_exists( '_gatherpress_venue' ) ) {
			register_taxonomy(
				'_gatherpress_venue',
				array( 'gatherpress_event' ),
				array(
					'public'       => true,
					'show_in_rest' => true,
					'hierarchical' => true,
				)
			);
		}
	}

	/**
	 * Creates a production post with optional season and shadow term.
	 *
	 * @since  0.1.0
	 * @access protected
	 *
	 * @param string $title     The production title.
	 * @param int    $season_id Optional season term ID to assign.
	 *
	 * @return array{post_id: int, shadow_term_id: int} Created post and shadow term IDs.
	 */
	protected function create_production( string $title, int $season_id = 0 ): array {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => 'ft_production',
				'post_title'   => $title,
				'post_status'  => 'publish',
				'post_excerpt' => 'Test excerpt for ' . $title,
			)
		);

		if ( $season_id > 0 ) {
			wp_set_object_terms( $post_id, array( $season_id ), 'season' );
		}

		$shadow_slug = 'production-' . $post_id;
		$shadow      = wp_insert_term( $shadow_slug, '_ft_production_shadow' );
		$shadow_id   = is_array( $shadow ) ? (int) $shadow['term_id'] : 0;

		if ( $shadow_id ) {
			wp_set_object_terms( $post_id, array( $shadow_id ), '_ft_production_shadow' );
		}

		return array(
			'post_id'        => $post_id,
			'shadow_term_id' => $shadow_id,
		);
	}

	/**
	 * Creates a GatherPress event linked to a production via shadow term.
	 *
	 * @since  0.1.0
	 * @access protected
	 *
	 * @param string $title          The event title.
	 * @param int    $shadow_term_id The shadow term ID linking to the production.
	 * @param string $start          Start datetime string (Y-m-d H:i:s).
	 * @param string $end            End datetime string (Y-m-d H:i:s).
	 * @param string $topic          Optional topic term name.
	 * @param string $venue          Optional venue term name.
	 *
	 * @return int The created event post ID.
	 */
	protected function create_event(
		string $title,
		int $shadow_term_id,
		string $start,
		string $end,
		string $topic = '',
		string $venue = ''
	): int {
		$event_id = self::factory()->post->create(
			array(
				'post_type'   => 'gatherpress_event',
				'post_title'  => $title,
				'post_status' => 'publish',
			)
		);

		update_post_meta( $event_id, 'gatherpress_datetime_start', $start );
		update_post_meta( $event_id, 'gatherpress_datetime_end', $end );

		wp_set_object_terms( $event_id, array( $shadow_term_id ), '_ft_production_shadow' );

		if ( ! empty( $topic ) ) {
			wp_set_object_terms( $event_id, array( $topic ), 'gatherpress_topic' );
		}

		if ( ! empty( $venue ) ) {
			wp_set_object_terms( $event_id, array( $venue ), '_gatherpress_venue' );
		}

		return $event_id;
	}

	/**
	 * Creates a season taxonomy term.
	 *
	 * @since  0.1.0
	 * @access protected
	 *
	 * @param string $name The season term name.
	 *
	 * @return int The season term ID.
	 */
	protected function create_season( string $name ): int {
		$result = wp_insert_term( $name, 'season' );

		if ( is_array( $result ) ) {
			return (int) $result['term_id'];
		}

		$existing = term_exists( $name, 'season' );

		return is_array( $existing ) ? (int) $existing['term_id'] : 0;
	}
}
