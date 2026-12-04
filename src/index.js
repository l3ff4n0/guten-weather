/**
 * Registers the Cloud Weather block from block.json metadata.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 */
import { registerBlockType } from '@wordpress/blocks';
import './style.scss';
import Edit from './edit';
import save from './save';
import metadata from '../block.json';

registerBlockType( metadata.name, {
	edit: Edit,
	save,
} );
