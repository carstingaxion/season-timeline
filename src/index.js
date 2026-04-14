/**
 * Block registration entry point.
 *
 * Registers the Season at a Glance Timeline Gutenberg block using
 * metadata from block.json and the Edit component for the editor UI.
 *
 * @package TelexSeasonTimeline
 * @since   0.1.0
 */

import { registerBlockType } from '@wordpress/blocks';
import './style.scss';
import Edit from './edit';
import metadata from './block.json';

/**
 * Register the block type.
 *
 * The save function is omitted because this is a dynamic block
 * rendered server-side via render.php.
 */
registerBlockType( metadata.name, {
	edit: Edit,
} );
