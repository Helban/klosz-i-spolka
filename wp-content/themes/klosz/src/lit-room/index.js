import {
	InnerBlocks,
	InspectorControls,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody, TextControl } from '@wordpress/components';

import metadata from './block.json';
import './editor.css';
import './style.css';

const TEMPLATE = [
	[ 'core/heading', { level: 1, content: 'Robi się ciemno.<br>I dobrze.' } ],
	[
		'core/paragraph',
		{
			content: 'Robimy lampy z blachy, mosiądzu i szkła.',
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
				<PanelBody title="Przycisk">
					<TextControl
						label="Napis"
						value={ buttonText }
						onChange={ ( text ) =>
							setAttributes( { buttonText: text } )
						}
						__next40pxDefaultSize
					/>
					<TextControl
						label="Adres"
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
						{ buttonText }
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
