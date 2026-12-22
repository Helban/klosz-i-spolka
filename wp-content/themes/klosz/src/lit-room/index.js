import {
	InnerBlocks,
	InspectorControls,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import metadata from './block.json';
import './editor.css';
import './style.css';

const TEMPLATE = [
	[
		'core/heading',
		{ level: 1, content: __( 'It’s getting dark.<br>Good.', 'klosz' ) },
	],
	[
		'core/paragraph',
		{
			content: __(
				'We make lamps from sheet metal, brass and glass.',
				'klosz'
			),
			fontSize: 'large',
		},
	],
];

const Edit = ( { attributes, setAttributes } ) => {
	const { buttonText, buttonUrl } = attributes;
	const words = useInnerBlocksProps(
		{ className: 'lit-room__words' },
		{
			template: TEMPLATE,
			allowedBlocks: [ 'core/heading', 'core/paragraph' ],
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Button', 'klosz' ) }>
					<TextControl
						label={ __( 'Text', 'klosz' ) }
						placeholder={ __( 'See the lamps', 'klosz' ) }
						value={ buttonText }
						onChange={ ( text ) =>
							setAttributes( { buttonText: text } )
						}
						__next40pxDefaultSize
					/>
					<TextControl
						label={ __( 'Address', 'klosz' ) }
						help={ __(
							'Leave empty to lead to the catalogue.',
							'klosz'
						) }
						value={ buttonUrl }
						onChange={ ( url ) =>
							setAttributes( { buttonUrl: url } )
						}
						__next40pxDefaultSize
					/>
				</PanelBody>
			</InspectorControls>
			<div
				{ ...useBlockProps( { className: 'alignfull is-in-editor' } ) }
			>
				<div { ...words } />
				<div className="lit-room__dials">
					<span className="lit-room__go wp-element-button">
						{ buttonText || __( 'See the lamps', 'klosz' ) }
					</span>
				</div>
			</div>
		</>
	);
};

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => <InnerBlocks.Content />,
} );
