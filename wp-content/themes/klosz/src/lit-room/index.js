import {
	InnerBlocks,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import './style.css';

const TEMPLATE = [
	[ 'core/heading', { level: 1, content: 'Robi się ciemno.<br>I dobrze.' } ],
	[
		'core/paragraph',
		{
			content:
				'Robimy lampy z blachy, mosiądzu i szkła. Kliknij dowolną i zobacz, co zmienia w pokoju.',
		},
	],
];

const Edit = () => {
	const words = useInnerBlocksProps(
		{ className: 'lit-room__words' },
		{
			template: TEMPLATE,
			allowedBlocks: [ 'core/heading', 'core/paragraph' ],
		}
	);

	return (
		<div { ...useBlockProps( { className: 'is-in-editor' } ) }>
			<div { ...words } />
		</div>
	);
};

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => <InnerBlocks.Content />,
} );
