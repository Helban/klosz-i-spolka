import { InspectorControls } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, TextareaControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { serverPreview } from '../editor/server-preview';
import metadata from './block.json';

const Preview = serverPreview( metadata.name );

const Edit = ( props ) => {
	const { attributes, setAttributes } = props;

	return (
		<>
			<InspectorControls>
				<PanelBody>
					<TextareaControl
						label={ __(
							'Text under the button',
							'klosz-katalog'
						) }
						help={ __(
							'For example: what happens with the data.',
							'klosz-katalog'
						) }
						value={ attributes.note }
						onChange={ ( note ) => setAttributes( { note } ) }
					/>
					<TextareaControl
						label={ __(
							'Text after sending',
							'klosz-katalog'
						) }
						help={ __(
							'For example: when you will reply.',
							'klosz-katalog'
						) }
						value={ attributes.thanks }
						onChange={ ( thanks ) => setAttributes( { thanks } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<Preview { ...props } />
		</>
	);
};

registerBlockType( metadata.name, { edit: Edit } );
