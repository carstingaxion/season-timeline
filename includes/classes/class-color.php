<?php

/*
=========================================================================
 * 1. COLOR — Deterministic Color Generation
 * ====================================================================== */

/**
 * Generates deterministic colors from a fixed palette.
 *
 * Uses a CRC32 hash of a label string to pick a color from a 16-color
 * palette, ensuring the same label always receives the same color across
 * editor and frontend renders.
 *
 * @since   0.1.0
 * @package TelexSeasonTimeline
 */
class Telex_Season_Timeline_Color {

	/**
	 * The single instance of this class.
	 *
	 * @since  0.1.0
	 * @access private
	 * @var    Telex_Season_Timeline_Color|null
	 */
	private static ?Telex_Season_Timeline_Color $instance = null;

	/**
	 * Color palette used for auto-generating bar colors.
	 *
	 * @since  0.1.0
	 * @access private
	 * @var    string[]
	 */
	private array $palette = array(
		'#6366f1',
		'#ec4899',
		'#f59e0b',
		'#10b981',
		'#3b82f6',
		'#8b5cf6',
		'#ef4444',
		'#14b8a6',
		'#f97316',
		'#06b6d4',
		'#84cc16',
		'#e879f9',
		'#fb923c',
		'#2dd4bf',
		'#a78bfa',
		'#f472b6',
	);

	/**
	 * Returns the single instance of this class.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return Telex_Season_Timeline_Color The singleton instance.
	 */
	public static function get_instance(): Telex_Season_Timeline_Color {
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
	 * Generates a consistent hex color for a given string label.
	 *
	 * Uses a CRC32 hash of the label to deterministically pick a color
	 * from the palette, ensuring the same label always gets the same color.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @param string $label The taxonomy term label.
	 * @param int    $index Fallback index when label is empty.
	 *
	 * @return string Hex color code (e.g., '#6366f1').
	 */
	public function get_color( string $label, int $index = 0 ): string {
		if ( '' !== $label ) {
			$hash = crc32( $label );
			return $this->palette[ abs( $hash ) % count( $this->palette ) ];
		}

		return $this->palette[ $index % count( $this->palette ) ];
	}

	/**
	 * Returns the full color palette array.
	 *
	 * @since  0.1.0
	 * @access public
	 *
	 * @return string[] Array of hex color codes.
	 */
	public function get_palette(): array {
		return $this->palette;
	}
}
