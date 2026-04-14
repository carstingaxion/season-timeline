<?php
/* =========================================================================
 * 3. TAXONOMY — Season Taxonomy Registration
 * ====================================================================== */


/**
 * Registers the Season taxonomy on the ft_production post type.
 *
 * @since   0.1.0
 * @package TelexSeasonTimeline
 */
class Telex_Season_Timeline_Taxonomy {

	/**
	 * The single instance of this class.
	 *
	 * @since  0.1.0
	 * @access private
	 * @var    Telex_Season_Timeline_Taxonomy|null
	 */
	private static ?Telex_Season_Timeline_Taxonomy $instance = null;

	/**
	 * Returns the single instance of this class.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return Telex_Season_Timeline_Taxonomy The singleton instance.
	 */
	public static function get_instance(): Telex_Season_Timeline_Taxonomy {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor to enforce singleton pattern.
	 *
	 * @since  0.1.0
	 * @access private
	 */
	private function __construct() {}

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
	 * Registers the Season taxonomy on the Productions CPT.
	 *
	 * Hooked to `init` at priority 5.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return void
	 */
	public function register(): void {
		if ( taxonomy_exists( 'season' ) ) {
			return;
		}

		$labels = array(
			'name'              => _x( 'Seasons', 'taxonomy general name', 'telex-season-timeline' ),
			'singular_name'     => _x( 'Season', 'taxonomy singular name', 'telex-season-timeline' ),
			'search_items'      => __( 'Search Seasons', 'telex-season-timeline' ),
			'all_items'         => __( 'All Seasons', 'telex-season-timeline' ),
			'parent_item'       => __( 'Parent Season', 'telex-season-timeline' ),
			'parent_item_colon' => __( 'Parent Season:', 'telex-season-timeline' ),
			'edit_item'         => __( 'Edit Season', 'telex-season-timeline' ),
			'update_item'       => __( 'Update Season', 'telex-season-timeline' ),
			'add_new_item'      => __( 'Add New Season', 'telex-season-timeline' ),
			'new_item_name'     => __( 'New Season Name', 'telex-season-timeline' ),
			'menu_name'         => __( 'Seasons', 'telex-season-timeline' ),
		);

		$args = array(
			'hierarchical'      => true,
			'labels'            => $labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => 'season' ),
		);

		register_taxonomy( 'season', array( 'ft_production' ), $args );
	}
}
