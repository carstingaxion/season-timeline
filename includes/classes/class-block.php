<?php

/*
=========================================================================
 * 5. BLOCK — Block Registration & Editor Locale Data
 * ====================================================================== */

/**
 * Handles Gutenberg block registration and editor asset enqueuing.
 *
 * Registers the block type from block.json metadata and injects locale
 * data into the editor script for proper date/time localization.
 *
 * @since   0.1.0
 * @package TelexSeasonTimeline
 */
class Telex_Season_Timeline_Block {

	/**
	 * The single instance of this class.
	 *
	 * @since  0.1.0
	 * @access private
	 * @var    Telex_Season_Timeline_Block|null
	 */
	private static ?Telex_Season_Timeline_Block $instance = null;

	/**
	 * Returns the single instance of this class.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return Telex_Season_Timeline_Block The singleton instance.
	 */
	public static function get_instance(): Telex_Season_Timeline_Block {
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
	 * Registers the Gutenberg block using metadata from block.json.
	 *
	 * Hooked to `init` at priority 20.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return void
	 */
	public function register(): void {
		register_block_type( SEASON_TIMELINE_CORE_PATH . '/build/' );
	}

	/**
	 * Enqueues localized data for the editor script so dates respect the site locale.
	 *
	 * Converts the WordPress locale to BCP 47 format and passes date/time
	 * format strings to the client-side editor script.
	 *
	 * Hooked to `enqueue_block_editor_assets`.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return void
	 */
	public function enqueue_locale_data(): void {
		$wp_locale    = get_locale();
		$bcp47_locale = str_replace( '_', '-', $wp_locale );

		$data = array(
			'locale'     => $bcp47_locale,
			'dateFormat' => get_option( 'date_format', 'F j, Y' ),
			'timeFormat' => get_option( 'time_format', 'g:i a' ),
		);

		wp_add_inline_script(
			'telex-block-telex-season-timeline-editor-script',
			'window.telexSeasonTimelineLocale = ' . wp_json_encode( $data ) . ';',
			'before'
		);
	}
}
