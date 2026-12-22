import { registerBlockType } from '@wordpress/blocks';

import { serverPreview } from '../editor/server-preview';
import metadata from './block.json';

registerBlockType( metadata.name, { edit: serverPreview( metadata.name ) } );
