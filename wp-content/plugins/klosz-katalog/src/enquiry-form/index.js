import {
	InnerBlocks,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { Disabled, PanelBody, TextareaControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

import metadata from './block.json';

const TEMPLATE = [
	[
		'core/paragraph',
		{
			placeholder: __(
				'For example: when you will reply.',
				'klosz-katalog'
			),
		},
	],
];

const Edit = ( { attributes, setAttributes } ) => (
	<div { ...useBlockProps() }>
		<InspectorControls>
			<PanelBody>
				<TextareaControl
					label={ __( 'Text above the form', 'klosz-katalog' ) }
					help={ __(
						'It disappears once the enquiry is sent.',
						'klosz-katalog'
					) }
					value={ attributes.intro }
					onChange={ ( intro ) => setAttributes( { intro } ) }
				/>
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
			</PanelBody>
		</InspectorControls>
		<Disabled>
			<ServerSideRender
				block={ metadata.name }
				attributes={ attributes }
				skipBlockSupportAttributes
			/>
		</Disabled>
		<h2>
			{ __( 'After sending the visitor sees:', 'klosz-katalog' ) }
		</h2>
		<InnerBlocks template={ TEMPLATE } />
	</div>
);

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => <InnerBlocks.Content />,
} );
