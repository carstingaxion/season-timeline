<?php
/**
 * Demo Data Generator for Season at a Glance Timeline.
 *
 * Registers stub post types and taxonomies that would normally be provided
 * by external plugins (ft_production CPT, GatherPress Events, shadow taxonomy,
 * gatherpress_topic, _gatherpress_venue). Then seeds sample data so the
 * timeline block can be tested in a clean environment.
 *
 * Usage:
 *   Require this file from the main plugin (handled automatically when
 *   demo-data.php exists in the plugin root directory).
 *
 *   Seed:  Click "🎭 Timeline Demo → Seed Demo Data" in the admin bar, or
 *          visit `/wp-admin/?telex-seed-demo=1`.
 *
 *   Purge: Click "🎭 Timeline Demo → Purge Demo Data" in the admin bar, or
 *          visit `/wp-admin/?telex-purge-demo=1`.
 *
 * Remove this file from production deployments.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Telex_Season_Timeline_Demo' ) ) {

	/**
	 * Handles demo data registration, seeding, and purging.
	 *
	 * Implements the Singleton pattern. Registers stub CPTs and taxonomies
	 * on `init`, handles admin bar UI, and processes nonce-verified admin
	 * actions for seeding and purging sample theater data.
	 *
	 * @since   0.1.0
	 * @package TelexSeasonTimeline
	 */
	class Telex_Season_Timeline_Demo {

		/**
		 * Nonce action name for demo data operations.
		 *
		 * @since  0.1.0
		 * @access public
		 * @var    string
		 */
		const NONCE_ACTION = 'telex_demo_data_action';

		/**
		 * Nonce query parameter name.
		 *
		 * @since  0.1.0
		 * @access public
		 * @var    string
		 */
		const NONCE_PARAM = '_wpnonce';

		/**
		 * The single instance of this class.
		 *
		 * @since  0.1.0
		 * @access private
		 * @var    Telex_Season_Timeline_Demo|null
		 */
		private static ?Telex_Season_Timeline_Demo $instance = null;

		/**
		 * Returns the single instance of this class.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return Telex_Season_Timeline_Demo The singleton instance.
		 */
		public static function get_instance(): Telex_Season_Timeline_Demo {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Constructor. Registers all WordPress hooks.
		 *
		 * @since  0.1.0
		 * @access private
		 */
		private function __construct() {
			add_action( 'init', array( $this, 'register_stub_post_types' ), 5 );
			add_action( 'init', array( $this, 'register_stub_taxonomies' ), 5 );
			add_action( 'admin_init', array( $this, 'handle_admin_actions' ) );
			add_action( 'admin_bar_menu', array( $this, 'admin_bar_menu' ), 100 );
		}

		/**
		 * Prevent cloning of the singleton.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @return void
		 */
		private function __clone() {}

		/**
		 * Prevent unserializing of the singleton.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return void
		 *
		 * @throws \RuntimeException Always, to prevent unserialization.
		 */
		public function __wakeup(): void {
			throw new \RuntimeException( 'Cannot unserialize a singleton.' );
		}

		/**
		 * Registers stub post types for testing when the real plugins are absent.
		 *
		 * Registers:
		 * - `ft_production` CPT (was `productions`)
		 * - `gatherpress_event` CPT
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return void
		 */
		public function register_stub_post_types(): void {
			if ( ! post_type_exists( 'ft_production' ) ) {
				register_post_type(
					'ft_production',
					array(
						'labels'       => array(
							'name'               => 'Productions',
							'singular_name'      => 'Production',
							'add_new_item'       => 'Add New Production',
							'edit_item'          => 'Edit Production',
							'new_item'           => 'New Production',
							'view_item'          => 'View Production',
							'search_items'       => 'Search Productions',
							'not_found'          => 'No productions found',
							'not_found_in_trash' => 'No productions found in Trash',
						),
						'public'       => true,
						'has_archive'  => true,
						'show_in_rest' => true,
						'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
						'rewrite'      => array( 'slug' => 'productions' ),
						'menu_icon'    => 'dashicons-tickets-alt',
					)
				);
			}

			if ( ! post_type_exists( 'gatherpress_event' ) ) {
				register_post_type(
					'gatherpress_event',
					array(
						'labels'       => array(
							'name'          => 'Events',
							'singular_name' => 'Event',
						),
						'public'       => true,
						'has_archive'  => true,
						'show_in_rest' => true,
						'supports'     => array( 'title', 'editor' ),
						'rewrite'      => array( 'slug' => 'events' ),
						'menu_icon'    => 'dashicons-calendar',
					)
				);
			}
		}

		/**
		 * Registers stub taxonomies for testing when the real plugins are absent.
		 *
		 * Registers:
		 * - `_ft_production_shadow` (internal shadow link taxonomy, on ft_production + gatherpress_event)
		 * - `gatherpress_topic` (was `genre`, registered on gatherpress_event)
		 * - `_gatherpress_venue` (was `venue`, registered on gatherpress_event)
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return void
		 */
		public function register_stub_taxonomies(): void {
			if ( ! taxonomy_exists( '_ft_production_shadow' ) ) {
				register_taxonomy(
					'_ft_production_shadow',
					array( 'ft_production', 'gatherpress_event' ),
					array(
						'public'       => false,
						'show_in_rest' => false,
						'show_ui'      => true,
						'hierarchical' => false,
						'rewrite'      => false,
						'labels'       => array(
							'name'          => 'Production Shadows',
							'singular_name' => 'Production Shadow',
						),
					)
				);
			}

			if ( ! taxonomy_exists( 'gatherpress_topic' ) ) {
				register_taxonomy(
					'gatherpress_topic',
					array( 'gatherpress_event' ),
					array(
						'labels'            => array(
							'name'          => 'Topics',
							'singular_name' => 'Topic',
						),
						'public'            => true,
						'show_in_rest'      => true,
						'hierarchical'      => true,
						'show_admin_column' => true,
						'rewrite'           => array( 'slug' => 'topic' ),
					)
				);
			}

			if ( ! taxonomy_exists( '_gatherpress_venue' ) ) {
				register_taxonomy(
					'_gatherpress_venue',
					array( 'gatherpress_event' ),
					array(
						'labels'            => array(
							'name'          => 'Venues',
							'singular_name' => 'Venue',
						),
						'public'            => true,
						'show_in_rest'      => true,
						'hierarchical'      => true,
						'show_admin_column' => true,
						'rewrite'           => array( 'slug' => 'venue' ),
					)
				);
			}
		}

		/**
		 * Handles admin seed/purge actions with nonce verification.
		 *
		 * Checks for `telex-seed-demo` or `telex-purge-demo` query parameters,
		 * verifies the nonce, and dispatches to the appropriate method.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return void
		 */
		public function handle_admin_actions(): void {
			if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is checked below.
			$is_seed = isset( $_GET['telex-seed-demo'] ) && '1' === $_GET['telex-seed-demo'];
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is checked below.
			$is_purge = isset( $_GET['telex-purge-demo'] ) && '1' === $_GET['telex-purge-demo'];

			if ( ! $is_seed && ! $is_purge ) {
				return;
			}

			// Verify nonce for both operations.
			if (
				! isset( $_GET[ self::NONCE_PARAM ] ) ||
				! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET[ self::NONCE_PARAM ] ) ), self::NONCE_ACTION )
			) {
				wp_die(
					esc_html__( 'Security check failed. Please try again.', 'telex-season-timeline' ),
					esc_html__( 'Forbidden', 'telex-season-timeline' ),
					array( 'response' => 403 )
				);
			}

			if ( $is_seed ) {
				$this->seed_data();
				add_action(
					'admin_notices',
					static function (): void {
						printf(
							'<div class="notice notice-success is-dismissible"><p><strong>%s</strong> %s</p></div>',
							esc_html__( 'Season Timeline Demo:', 'telex-season-timeline' ),
							esc_html__( 'Sample data has been created successfully.', 'telex-season-timeline' )
						);
					}
				);
			}

			if ( $is_purge ) {
				$this->purge_data();
				add_action(
					'admin_notices',
					static function (): void {
						printf(
							'<div class="notice notice-success is-dismissible"><p><strong>%s</strong> %s</p></div>',
							esc_html__( 'Season Timeline Demo:', 'telex-season-timeline' ),
							esc_html__( 'All sample data has been removed.', 'telex-season-timeline' )
						);
					}
				);
			}
		}

		/**
		 * Adds demo data actions to the WordPress admin bar.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @param \WP_Admin_Bar $wp_admin_bar The admin bar instance.
		 *
		 * @return void
		 */
		public function admin_bar_menu( \WP_Admin_Bar $wp_admin_bar ): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$wp_admin_bar->add_node(
				array(
					'id'    => 'telex-demo-data',
					'title' => '🎭 Timeline Demo',
					'href'  => '#',
				)
			);

			$wp_admin_bar->add_node(
				array(
					'id'     => 'telex-demo-seed',
					'parent' => 'telex-demo-data',
					'title'  => esc_html__( 'Seed Demo Data', 'telex-season-timeline' ),
					'href'   => wp_nonce_url(
						admin_url( '?telex-seed-demo=1' ),
						self::NONCE_ACTION,
						self::NONCE_PARAM
					),
				)
			);

			$wp_admin_bar->add_node(
				array(
					'id'     => 'telex-demo-purge',
					'parent' => 'telex-demo-data',
					'title'  => esc_html__( 'Purge Demo Data', 'telex-season-timeline' ),
					'href'   => wp_nonce_url(
						admin_url( '?telex-purge-demo=1' ),
						self::NONCE_ACTION,
						self::NONCE_PARAM
					),
				)
			);
		}

		/**
		 * Seeds demo data: seasons, productions, events, and taxonomy terms.
		 *
		 * Creates two seasons with a total of 14 productions across 5 topics
		 * and 3 venues, each with multiple GatherPress event performances.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @return void
		 */
		private function seed_data(): void {
			if ( get_option( 'telex_demo_data_seeded' ) ) {
				return;
			}

			$this->create_taxonomy_terms();

			$season_2025_id = $this->get_or_create_season( '2025–2026 Season' );
			$season_2024_id = $this->get_or_create_season( '2024–2025 Season' );

			$all_productions = array_merge(
				$this->get_2025_productions_config( $season_2025_id ),
				$this->get_2024_productions_config( $season_2024_id )
			);

			$created_ids = array();

			foreach ( $all_productions as $prod ) {
				$ids         = $this->create_production_with_events( $prod );
				$created_ids = array_merge( $created_ids, $ids );
			}

			update_option( 'telex_demo_data_seeded', true );
			update_option( 'telex_demo_data_post_ids', $created_ids );
		}

		/**
		 * Creates topic and venue taxonomy terms if they don't already exist.
		 *
		 * Topics (gatherpress_topic) are registered on gatherpress_event.
		 * Venues (_gatherpress_venue) are registered on gatherpress_event.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @return void
		 */
		private function create_taxonomy_terms(): void {
			$topics = array( 'Musical', 'Drama', 'Comedy', 'Opera', 'Dance' );

			foreach ( $topics as $topic ) {
				if ( ! term_exists( $topic, 'gatherpress_topic' ) ) {
					wp_insert_term( $topic, 'gatherpress_topic' );
				}
			}

			$venues = array( 'Main Stage', 'Black Box', 'Outdoor Amphitheatre' );

			foreach ( $venues as $venue ) {
				if ( ! term_exists( $venue, '_gatherpress_venue' ) ) {
					wp_insert_term( $venue, '_gatherpress_venue' );
				}
			}
		}

		/**
		 * Retrieves or creates a season taxonomy term.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param string $name The season term name.
		 *
		 * @return int The season term ID, or 0 on failure.
		 */
		private function get_or_create_season( string $name ): int {
			$result = wp_insert_term( $name, 'season' );

			if ( is_array( $result ) ) {
				return (int) $result['term_id'];
			}

			// Term may already exist.
			$existing = term_exists( $name, 'season' );

			if ( $existing ) {
				return is_array( $existing ) ? (int) $existing['term_id'] : (int) $existing;
			}

			return 0;
		}

		/**
		 * Creates a single production post with its linked GatherPress events.
		 *
		 * Topic and venue terms are assigned to the events (gatherpress_event),
		 * not to the production itself, matching the new architecture where
		 * these taxonomies are registered on gatherpress_event.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param array $prod Production configuration array with keys:
		 *                    title, topic, venue, season_id, events.
		 *
		 * @return int[] Array of created post IDs.
		 */
		private function create_production_with_events( array $prod ): array {
			$created_ids = array();

			$post_id = wp_insert_post(
				array(
					'post_title'   => $prod['title'],
					'post_type'    => 'ft_production',
					'post_status'  => 'publish',
					'post_content' => sprintf(
						'<!-- wp:paragraph --><p>Demo production: %s.</p><!-- /wp:paragraph -->',
						esc_html( $prod['title'] )
					),
					'meta_input'   => array(
						'_telex_demo_data' => '1',
					),
				)
			);

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				return $created_ids;
			}

			$created_ids[] = $post_id;

			if ( $prod['season_id'] ) {
				wp_set_object_terms( $post_id, array( (int) $prod['season_id'] ), 'season' );
			}

			$shadow_term_id = $this->get_or_create_shadow_term( $post_id );

			if ( ! $shadow_term_id ) {
				return $created_ids;
			}

			wp_set_object_terms( $post_id, array( $shadow_term_id ), '_ft_production_shadow' );

			foreach ( $prod['events'] as $event_config ) {
				$event_id = $this->create_event( $prod['title'], $event_config, $shadow_term_id, $prod['topic'], $prod['venue'] );

				if ( $event_id ) {
					$created_ids[] = $event_id;
				}
			}

			return $created_ids;
		}

		/**
		 * Retrieves or creates a shadow taxonomy term for a production.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param int $post_id The production post ID.
		 *
		 * @return int The shadow term ID, or 0 on failure.
		 */
		private function get_or_create_shadow_term( int $post_id ): int {
			$shadow_slug = 'production-' . $post_id;
			$shadow_term = wp_insert_term( $shadow_slug, '_ft_production_shadow' );

			if ( is_array( $shadow_term ) ) {
				return (int) $shadow_term['term_id'];
			}

			$existing = term_exists( $shadow_slug, '_ft_production_shadow' );

			if ( $existing ) {
				return is_array( $existing ) ? (int) $existing['term_id'] : (int) $existing;
			}

			return 0;
		}

		/**
		 * Creates a single GatherPress event post linked to a production.
		 *
		 * Uses the GatherPress Event class when available, falling back to
		 * post meta storage when GatherPress is not active.
		 *
		 * Topic and venue terms are assigned to the event post since these
		 * taxonomies are now registered on gatherpress_event.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param string $production_title The parent production title.
		 * @param array  $event_config     Event configuration with 'start' and 'end' keys.
		 * @param int    $shadow_term_id   The shadow taxonomy term ID.
		 * @param string $topic            The topic (genre) term name.
		 * @param string $venue            The venue term name.
		 *
		 * @return int The created event post ID, or 0 on failure.
		 */
		private function create_event( string $production_title, array $event_config, int $shadow_term_id, string $topic = '', string $venue = '' ): int {
			$event_id = wp_insert_post(
				array(
					'post_title'  => $production_title . ' — ' . wp_date( 'M j, Y g:i A', strtotime( $event_config['start'] ) ),
					'post_type'   => 'gatherpress_event',
					'post_status' => 'publish',
					'meta_input'  => array(
						'_telex_demo_data' => '1',
					),
				)
			);

			if ( is_wp_error( $event_id ) || ! $event_id ) {
				return 0;
			}

			if ( class_exists( '\GatherPress\Core\Event' ) ) {
				$event = new \GatherPress\Core\Event( $event_id );

				$event->save_datetimes(
					array(
						'datetime_start' => $event_config['start'],
						'datetime_end'   => $event_config['end'],
						'timezone'       => 'America/New_York',
					)
				);
			} else {
				update_post_meta( $event_id, 'gatherpress_datetime_start', $event_config['start'] );
				update_post_meta( $event_id, 'gatherpress_datetime_end', $event_config['end'] );
			}

			wp_set_object_terms( $event_id, array( $shadow_term_id ), '_ft_production_shadow' );

			// Assign topic and venue to the event (these taxonomies are on gatherpress_event).
			if ( ! empty( $topic ) ) {
				wp_set_object_terms( $event_id, array( $topic ), 'gatherpress_topic' );
			}

			if ( ! empty( $venue ) ) {
				wp_set_object_terms( $event_id, array( $venue ), '_gatherpress_venue' );
			}

			return $event_id;
		}

		/**
		 * Purges all demo data including posts, shadow terms, and season terms.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @return void
		 */
		private function purge_data(): void {
			$this->delete_demo_posts();
			$this->delete_demo_shadow_terms();
			$this->delete_demo_season_terms();

			delete_option( 'telex_demo_data_seeded' );
			delete_option( 'telex_demo_data_post_ids' );
		}

		/**
		 * Deletes all posts marked with the demo data meta key.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @return void
		 */
		private function delete_demo_posts(): void {
			$demo_posts = get_posts( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'post_type'              => array( 'ft_production', 'gatherpress_event' ),
					'posts_per_page'         => 500,
					'post_status'            => 'any',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'   => '_telex_demo_data',
							'value' => '1',
						),
					),
				)
			);

			foreach ( $demo_posts as $post ) {
				wp_delete_post( $post->ID, true );
			}
		}

		/**
		 * Deletes shadow taxonomy terms created for demo productions.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @return void
		 */
		private function delete_demo_shadow_terms(): void {
			$shadow_terms = get_terms(
				array(
					'taxonomy'   => '_ft_production_shadow',
					'hide_empty' => false,
					'number'     => 500,
				)
			);

			if ( is_wp_error( $shadow_terms ) ) {
				return;
			}

			foreach ( $shadow_terms as $term ) {
				if ( 0 === strpos( $term->slug, 'production-' ) ) {
					wp_delete_term( $term->term_id, '_ft_production_shadow' );
				}
			}
		}

		/**
		 * Deletes the demo season taxonomy terms.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @return void
		 */
		private function delete_demo_season_terms(): void {
			$demo_seasons = array( '2025–2026 Season', '2024–2025 Season' );

			foreach ( $demo_seasons as $season_name ) {
				$term = term_exists( $season_name, 'season' );

				if ( $term ) {
					$term_id = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
					wp_delete_term( $term_id, 'season' );
				}
			}
		}

		/**
		 * Returns the 2025–2026 season production configuration data.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param int $season_id The season term ID.
		 *
		 * @return array[] Array of production configuration arrays.
		 */
		private function get_2025_productions_config( int $season_id ): array {
			return array(
				array(
					'title'     => 'West Side Story',
					'topic'     => 'Musical',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2025-09-12 19:30:00',
							'end'   => '2025-09-12 22:00:00',
						),
						array(
							'start' => '2025-09-13 14:00:00',
							'end'   => '2025-09-13 16:30:00',
						),
						array(
							'start' => '2025-09-13 19:30:00',
							'end'   => '2025-09-13 22:00:00',
						),
						array(
							'start' => '2025-09-14 14:00:00',
							'end'   => '2025-09-14 16:30:00',
						),
						array(
							'start' => '2025-09-19 19:30:00',
							'end'   => '2025-09-19 22:00:00',
						),
						array(
							'start' => '2025-09-20 14:00:00',
							'end'   => '2025-09-20 16:30:00',
						),
						array(
							'start' => '2025-09-20 19:30:00',
							'end'   => '2025-09-20 22:00:00',
						),
						array(
							'start' => '2025-09-21 14:00:00',
							'end'   => '2025-09-21 16:30:00',
						),
					),
				),
				array(
					'title'     => 'A Doll\'s House',
					'topic'     => 'Drama',
					'venue'     => 'Black Box',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2025-10-03 19:30:00',
							'end'   => '2025-10-03 21:30:00',
						),
						array(
							'start' => '2025-10-04 14:00:00',
							'end'   => '2025-10-04 16:00:00',
						),
						array(
							'start' => '2025-10-04 19:30:00',
							'end'   => '2025-10-04 21:30:00',
						),
						array(
							'start' => '2025-10-10 19:30:00',
							'end'   => '2025-10-10 21:30:00',
						),
						array(
							'start' => '2025-10-11 14:00:00',
							'end'   => '2025-10-11 16:00:00',
						),
						array(
							'start' => '2025-10-11 19:30:00',
							'end'   => '2025-10-11 21:30:00',
						),
					),
				),
				array(
					'title'     => 'The Importance of Being Earnest',
					'topic'     => 'Comedy',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2025-11-07 19:30:00',
							'end'   => '2025-11-07 21:45:00',
						),
						array(
							'start' => '2025-11-08 14:00:00',
							'end'   => '2025-11-08 16:15:00',
						),
						array(
							'start' => '2025-11-08 19:30:00',
							'end'   => '2025-11-08 21:45:00',
						),
						array(
							'start' => '2025-11-14 19:30:00',
							'end'   => '2025-11-14 21:45:00',
						),
						array(
							'start' => '2025-11-15 14:00:00',
							'end'   => '2025-11-15 16:15:00',
						),
						array(
							'start' => '2025-11-15 19:30:00',
							'end'   => '2025-11-15 21:45:00',
						),
						array(
							'start' => '2025-11-16 14:00:00',
							'end'   => '2025-11-16 16:15:00',
						),
					),
				),
				array(
					'title'     => 'A Christmas Carol',
					'topic'     => 'Drama',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2025-12-05 19:30:00',
							'end'   => '2025-12-05 21:30:00',
						),
						array(
							'start' => '2025-12-06 14:00:00',
							'end'   => '2025-12-06 16:00:00',
						),
						array(
							'start' => '2025-12-06 19:30:00',
							'end'   => '2025-12-06 21:30:00',
						),
						array(
							'start' => '2025-12-07 14:00:00',
							'end'   => '2025-12-07 16:00:00',
						),
						array(
							'start' => '2025-12-12 19:30:00',
							'end'   => '2025-12-12 21:30:00',
						),
						array(
							'start' => '2025-12-13 14:00:00',
							'end'   => '2025-12-13 16:00:00',
						),
						array(
							'start' => '2025-12-13 19:30:00',
							'end'   => '2025-12-13 21:30:00',
						),
						array(
							'start' => '2025-12-14 14:00:00',
							'end'   => '2025-12-14 16:00:00',
						),
						array(
							'start' => '2025-12-19 19:30:00',
							'end'   => '2025-12-19 21:30:00',
						),
						array(
							'start' => '2025-12-20 14:00:00',
							'end'   => '2025-12-20 16:00:00',
						),
					),
				),
				array(
					'title'     => 'The Magic Flute',
					'topic'     => 'Opera',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2026-01-16 19:30:00',
							'end'   => '2026-01-16 22:30:00',
						),
						array(
							'start' => '2026-01-17 14:00:00',
							'end'   => '2026-01-17 17:00:00',
						),
						array(
							'start' => '2026-01-23 19:30:00',
							'end'   => '2026-01-23 22:30:00',
						),
						array(
							'start' => '2026-01-24 14:00:00',
							'end'   => '2026-01-24 17:00:00',
						),
						array(
							'start' => '2026-01-24 19:30:00',
							'end'   => '2026-01-24 22:30:00',
						),
					),
				),
				array(
					'title'     => 'Swan Lake',
					'topic'     => 'Dance',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2026-02-13 19:30:00',
							'end'   => '2026-02-13 21:45:00',
						),
						array(
							'start' => '2026-02-14 14:00:00',
							'end'   => '2026-02-14 16:15:00',
						),
						array(
							'start' => '2026-02-14 19:30:00',
							'end'   => '2026-02-14 21:45:00',
						),
						array(
							'start' => '2026-02-20 19:30:00',
							'end'   => '2026-02-20 21:45:00',
						),
						array(
							'start' => '2026-02-21 14:00:00',
							'end'   => '2026-02-21 16:15:00',
						),
						array(
							'start' => '2026-02-21 19:30:00',
							'end'   => '2026-02-21 21:45:00',
						),
					),
				),
				array(
					'title'     => 'Noises Off',
					'topic'     => 'Comedy',
					'venue'     => 'Black Box',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2026-03-06 19:30:00',
							'end'   => '2026-03-06 21:45:00',
						),
						array(
							'start' => '2026-03-07 14:00:00',
							'end'   => '2026-03-07 16:15:00',
						),
						array(
							'start' => '2026-03-07 19:30:00',
							'end'   => '2026-03-07 21:45:00',
						),
						array(
							'start' => '2026-03-13 19:30:00',
							'end'   => '2026-03-13 21:45:00',
						),
						array(
							'start' => '2026-03-14 14:00:00',
							'end'   => '2026-03-14 16:15:00',
						),
					),
				),
				array(
					'title'     => 'Into the Woods',
					'topic'     => 'Musical',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2026-04-17 19:30:00',
							'end'   => '2026-04-17 22:15:00',
						),
						array(
							'start' => '2026-04-18 14:00:00',
							'end'   => '2026-04-18 16:45:00',
						),
						array(
							'start' => '2026-04-18 19:30:00',
							'end'   => '2026-04-18 22:15:00',
						),
						array(
							'start' => '2026-04-24 19:30:00',
							'end'   => '2026-04-24 22:15:00',
						),
						array(
							'start' => '2026-04-25 14:00:00',
							'end'   => '2026-04-25 16:45:00',
						),
						array(
							'start' => '2026-04-25 19:30:00',
							'end'   => '2026-04-25 22:15:00',
						),
						array(
							'start' => '2026-04-26 14:00:00',
							'end'   => '2026-04-26 16:45:00',
						),
					),
				),
				array(
					'title'     => 'A Midsummer Night\'s Dream',
					'topic'     => 'Comedy',
					'venue'     => 'Outdoor Amphitheatre',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2026-06-05 20:00:00',
							'end'   => '2026-06-05 22:15:00',
						),
						array(
							'start' => '2026-06-06 20:00:00',
							'end'   => '2026-06-06 22:15:00',
						),
						array(
							'start' => '2026-06-07 20:00:00',
							'end'   => '2026-06-07 22:15:00',
						),
						array(
							'start' => '2026-06-12 20:00:00',
							'end'   => '2026-06-12 22:15:00',
						),
						array(
							'start' => '2026-06-13 20:00:00',
							'end'   => '2026-06-13 22:15:00',
						),
						array(
							'start' => '2026-06-14 20:00:00',
							'end'   => '2026-06-14 22:15:00',
						),
					),
				),
			);
		}

		/**
		 * Returns the 2024–2025 season production configuration data.
		 *
		 * @since  0.1.0
		 * @access private
		 *
		 * @param int $season_id The season term ID.
		 *
		 * @return array[] Array of production configuration arrays.
		 */
		private function get_2024_productions_config( int $season_id ): array {
			return array(
				array(
					'title'     => 'Hamlet',
					'topic'     => 'Drama',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2024-09-20 19:30:00',
							'end'   => '2024-09-20 22:30:00',
						),
						array(
							'start' => '2024-09-21 14:00:00',
							'end'   => '2024-09-21 17:00:00',
						),
						array(
							'start' => '2024-09-27 19:30:00',
							'end'   => '2024-09-27 22:30:00',
						),
						array(
							'start' => '2024-09-28 14:00:00',
							'end'   => '2024-09-28 17:00:00',
						),
					),
				),
				array(
					'title'     => 'Chicago',
					'topic'     => 'Musical',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2024-11-08 19:30:00',
							'end'   => '2024-11-08 22:00:00',
						),
						array(
							'start' => '2024-11-09 14:00:00',
							'end'   => '2024-11-09 16:30:00',
						),
						array(
							'start' => '2024-11-09 19:30:00',
							'end'   => '2024-11-09 22:00:00',
						),
						array(
							'start' => '2024-11-15 19:30:00',
							'end'   => '2024-11-15 22:00:00',
						),
						array(
							'start' => '2024-11-16 14:00:00',
							'end'   => '2024-11-16 16:30:00',
						),
					),
				),
				array(
					'title'     => 'Twelfth Night',
					'topic'     => 'Comedy',
					'venue'     => 'Black Box',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2025-01-10 19:30:00',
							'end'   => '2025-01-10 21:30:00',
						),
						array(
							'start' => '2025-01-11 14:00:00',
							'end'   => '2025-01-11 16:00:00',
						),
						array(
							'start' => '2025-01-17 19:30:00',
							'end'   => '2025-01-17 21:30:00',
						),
						array(
							'start' => '2025-01-18 14:00:00',
							'end'   => '2025-01-18 16:00:00',
						),
					),
				),
				array(
					'title'     => 'Carmen',
					'topic'     => 'Opera',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2025-03-07 19:30:00',
							'end'   => '2025-03-07 22:30:00',
						),
						array(
							'start' => '2025-03-08 14:00:00',
							'end'   => '2025-03-08 17:00:00',
						),
						array(
							'start' => '2025-03-14 19:30:00',
							'end'   => '2025-03-14 22:30:00',
						),
						array(
							'start' => '2025-03-15 14:00:00',
							'end'   => '2025-03-15 17:00:00',
						),
						array(
							'start' => '2025-03-15 19:30:00',
							'end'   => '2025-03-15 22:30:00',
						),
					),
				),
				array(
					'title'     => 'The Nutcracker',
					'topic'     => 'Dance',
					'venue'     => 'Main Stage',
					'season_id' => $season_id,
					'events'    => array(
						array(
							'start' => '2025-05-02 19:30:00',
							'end'   => '2025-05-02 21:30:00',
						),
						array(
							'start' => '2025-05-03 14:00:00',
							'end'   => '2025-05-03 16:00:00',
						),
						array(
							'start' => '2025-05-03 19:30:00',
							'end'   => '2025-05-03 21:30:00',
						),
						array(
							'start' => '2025-05-09 19:30:00',
							'end'   => '2025-05-09 21:30:00',
						),
						array(
							'start' => '2025-05-10 14:00:00',
							'end'   => '2025-05-10 16:00:00',
						),
					),
				),
			);
		}
	}

	// Initialize the singleton.
	Telex_Season_Timeline_Demo::get_instance();
}
