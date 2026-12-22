import { InspectorControls } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { serverPreview } from '../editor/server-preview';
import metadata from './block.json';

const Preview = serverPreview( metadata.name );

const Edit = ( props ) => (
	<>
		<InspectorControls>
			<PanelBody>
				<SelectControl
					label={ __( 'Show', 'klosz-katalog' ) }
					value={ props.attributes.display }
					options={ [
						{
							value: 'table',
							label: __( 'All details', 'klosz-katalog' ),
						},
						{
							value: 'summary',
							label: __(
								'Power and size',
								'klosz-katalog'
							),
						},
						{
							value: 'price',
							label: __( 'Price', 'klosz-katalog' ),
						},
					] }
					onChange={ ( display ) =>
						props.setAttributes( { display } )
					}
					__next40pxDefaultSize
				/>
			</PanelBody>
		</InspectorControls>
		<Preview { ...props } />
	</>
);

registerBlockType( metadata.name, { edit: Edit } );
