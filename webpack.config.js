const path = require( 'path' );
const [
	scriptConfig,
	moduleConfig,
] = require( '@wordpress/scripts/config/webpack.config' );

const EDITOR_PANELS =
	'wp-content/plugins/klosz-katalog/src/editor/index.js';
const isPluginBuild = ( process.env.WP_SOURCE_PATH ?? '' ).includes(
	'/plugins/'
);

// The editor panels belong to no block, so wp-scripts does not find them on its own.
module.exports = [
	{
		...scriptConfig,
		entry: () => ( {
			...scriptConfig.entry(),
			...( isPluginBuild && {
				'editor/index': path.resolve( __dirname, EDITOR_PANELS ),
			} ),
		} ),
	},
	moduleConfig,
];
