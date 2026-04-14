<?php
/**
 * Plugin Name:       Season at a Glance Timeline
 * Description:       A Gutenberg block that displays a theater season as an interactive horizontal timeline with color-coded production bars spanning performance date ranges.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            WordPress Telex
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       telex-season-timeline
 * Domain Path:       /languages
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SEASON_TIMELINE_VERSION', '0.1.0' );
define( 'SEASON_TIMELINE_CORE_PATH', __DIR__ );

/**
 * Load the demo data generator if the file exists.
 *
 * Remove demo-data.php from production deployments.
 *
 * @since 0.1.0
 */
// if ( file_exists( __DIR__ . '/demo-data.php' ) ) {
// require_once __DIR__ . '/demo-data.php';
// }

require_once __DIR__ . '/includes/classes/class-color.php';
require_once __DIR__ . '/includes/classes/class-event-query.php';
require_once __DIR__ . '/includes/classes/class-taxonomy.php';
require_once __DIR__ . '/includes/classes/class-rest-api.php';
require_once __DIR__ . '/includes/classes/class-block.php';


/*
=========================================================================
 * 6. ORCHESTRATOR — Main Plugin Class
 * ====================================================================== */

if ( ! class_exists( 'Telex_Season_Timeline' ) ) {

	/**
	 * Main plugin orchestrator for Season at a Glance Timeline.
	 *
	 * Implements the Singleton pattern. Instantiates all focused sub-system
	 * classes and wires their public methods to the appropriate WordPress hooks.
	 * Provides delegating accessor methods for backward compatibility.
	 *
	 * @since   0.1.0
	 * @package TelexSeasonTimeline
	 */
	class Telex_Season_Timeline {

		/**
		 * The single instance of this class.
		 *
		 * @since  0.1.0
		 * @access private
		 * @var    Telex_Season_Timeline|null
		 */
		private static ?Telex_Season_Timeline $instance = null;

		/**
		 * Color sub-system instance.
		 *
		 * @since  0.1.0
		 * @access private
		 * @var    Telex_Season_Timeline_Color
		 */
		private Telex_Season_Timeline_Color $color;

		/**
		 * Event query sub-system instance.
		 *
		 * @since  0.1.0
		 * @access private
		 * @var    Telex_Season_Timeline_Event_Query
		 */
		private Telex_Season_Timeline_Event_Query $event_query;

		/**
		 * Taxonomy sub-system instance.
		 *
		 * @since  0.1.0
		 * @access private
		 * @var    Telex_Season_Timeline_Taxonomy
		 */
		private Telex_Season_Timeline_Taxonomy $taxonomy;

		/**
		 * REST API sub-system instance.
		 *
		 * @since  0.1.0
		 * @access private
		 * @var    Telex_Season_Timeline_Rest_Api
		 */
		private Telex_Season_Timeline_Rest_Api $rest_api;

		/**
		 * Block sub-system instance.
		 *
		 * @since  0.1.0
		 * @access private
		 * @var    Telex_Season_Timeline_Block
		 */
		private Telex_Season_Timeline_Block $block;

		/**
		 * Returns the single instance of this class, creating it if necessary.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return Telex_Season_Timeline The singleton instance.
		 */
		public static function get_instance(): Telex_Season_Timeline {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Constructor. Instantiates sub-systems and registers all WordPress hooks.
		 *
		 * @since  0.1.0
		 * @access private
		 */
		private function __construct() {
			$this->color       = Telex_Season_Timeline_Color::get_instance();
			$this->event_query = Telex_Season_Timeline_Event_Query::get_instance();
			$this->taxonomy    = Telex_Season_Timeline_Taxonomy::get_instance();
			$this->rest_api    = Telex_Season_Timeline_Rest_Api::get_instance();
			$this->block       = Telex_Season_Timeline_Block::get_instance();

			add_action( 'init', array( $this->taxonomy, 'register' ), 5 );
			add_action( 'init', array( $this->block, 'register' ), 20 );
			add_action( 'rest_api_init', array( $this->rest_api, 'register_routes' ) );
			add_action( 'enqueue_block_editor_assets', array( $this->block, 'enqueue_locale_data' ) );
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

		/*
		=================================================================
		 * Delegating accessor methods (backward compatibility)
		 * ============================================================== */

		/**
		 * Delegates to Telex_Season_Timeline_Event_Query::get_event_dates().
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @param int $production_id The production post ID.
		 *
		 * @return array{start: string, end: string, count: int} Event date range and count.
		 */
		public function get_event_dates( int $production_id ): array {
			return $this->event_query->get_event_dates( $production_id );
		}

		/**
		 * Delegates to Telex_Season_Timeline_Event_Query::get_individual_events().
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @param int $production_id The production post ID.
		 *
		 * @return array<int, array{url: string, start: string, end: string}> Individual event data.
		 */
		public function get_individual_events( int $production_id ): array {
			return $this->event_query->get_individual_events( $production_id );
		}

		/**
		 * Delegates to Telex_Season_Timeline_Event_Query::get_production_event_term().
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @param int    $production_id The production post ID.
		 * @param string $taxonomy      The taxonomy slug to look up.
		 *
		 * @return string The term name, or empty string if not found.
		 */
		public function get_production_event_term( int $production_id, string $taxonomy ): string {
			return $this->event_query->get_production_event_term( $production_id, $taxonomy );
		}

		/**
		 * Delegates to Telex_Season_Timeline_Color::get_color().
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @param string $label The taxonomy term label.
		 * @param int    $index Fallback index when label is empty.
		 *
		 * @return string Hex color code.
		 */
		public function get_color( string $label, int $index = 0 ): string {
			return $this->color->get_color( $label, $index );
		}

		/**
		 * Retrieves productions data for server-side rendering.
		 *
		 * Constructs an internal REST request to reuse the existing REST callback
		 * for consistent data retrieval.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @param int $season_id The season term ID.
		 *
		 * @return array Productions data array.
		 */
		public function get_productions_data( int $season_id ): array {
			$request  = new \WP_REST_Request( 'GET', '/telex-season-timeline/v1/productions/' . $season_id );
			$response = $this->rest_api->get_productions( $request );

			return $response->get_data();
		}

		/*
		=================================================================
		 * Sub-system accessors
		 * ============================================================== */

		/**
		 * Returns the Color sub-system instance.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return Telex_Season_Timeline_Color The color sub-system.
		 */
		public function color(): Telex_Season_Timeline_Color {
			return $this->color;
		}

		/**
		 * Returns the Event Query sub-system instance.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return Telex_Season_Timeline_Event_Query The event query sub-system.
		 */
		public function event_query(): Telex_Season_Timeline_Event_Query {
			return $this->event_query;
		}

		/**
		 * Returns the Taxonomy sub-system instance.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return Telex_Season_Timeline_Taxonomy The taxonomy sub-system.
		 */
		public function taxonomy(): Telex_Season_Timeline_Taxonomy {
			return $this->taxonomy;
		}

		/**
		 * Returns the REST API sub-system instance.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return Telex_Season_Timeline_Rest_Api The REST API sub-system.
		 */
		public function rest_api(): Telex_Season_Timeline_Rest_Api {
			return $this->rest_api;
		}

		/**
		 * Returns the Block sub-system instance.
		 *
		 * @since  0.1.0
		 * @access public
		 *
		 * @return Telex_Season_Timeline_Block The block sub-system.
		 */
		public function block(): Telex_Season_Timeline_Block {
			return $this->block;
		}
	}

	// Initialize the singleton.
	Telex_Season_Timeline::get_instance();
}

/*
=========================================================================
 * 7. GLOBAL ACCESSOR FUNCTIONS — Backward Compatibility
 * ====================================================================== */

/**
 * Global accessor for backward-compatible function calls from render.php and elsewhere.
 *
 * These thin wrappers delegate to the singleton instance. They are guarded with
 * function_exists() so external code can safely call them without class knowledge.
 */

if ( ! function_exists( 'telex_season_timeline_get_event_dates' ) ) {
	/**
	 * Retrieves event date range for a production.
	 *
	 * @since  0.1.0
	 *
	 * @param int $production_id The production post ID.
	 *
	 * @return array{start: string, end: string, count: int} Event date range data.
	 */
	function telex_season_timeline_get_event_dates( int $production_id ): array {
		return Telex_Season_Timeline::get_instance()->get_event_dates( $production_id );
	}
}

if ( ! function_exists( 'telex_season_timeline_get_individual_events' ) ) {
	/**
	 * Retrieves individual event data for a production.
	 *
	 * @since  0.1.0
	 *
	 * @param int $production_id The production post ID.
	 *
	 * @return array<int, array{url: string, start: string, end: string}> Individual event data.
	 */
	function telex_season_timeline_get_individual_events( int $production_id ): array {
		return Telex_Season_Timeline::get_instance()->get_individual_events( $production_id );
	}
}

if ( ! function_exists( 'telex_season_timeline_get_color' ) ) {
	/**
	 * Generates a consistent color for a label string.
	 *
	 * @since  0.1.0
	 *
	 * @param string $label The label to generate a color for.
	 * @param int    $index Fallback index for color generation.
	 *
	 * @return string Hex color code.
	 */
	function telex_season_timeline_get_color( string $label, int $index = 0 ): string {
		return Telex_Season_Timeline::get_instance()->get_color( $label, $index );
	}
}

if ( ! function_exists( 'telex_season_timeline_get_productions_data' ) ) {
	/**
	 * Retrieves productions data for a given season.
	 *
	 * @since  0.1.0
	 *
	 * @param int $season_id The season term ID.
	 *
	 * @return array Productions data array.
	 */
	function telex_season_timeline_get_productions_data( int $season_id ): array {
		return Telex_Season_Timeline::get_instance()->get_productions_data( $season_id );
	}
}
