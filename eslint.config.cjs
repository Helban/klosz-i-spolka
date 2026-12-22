const wordpressConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	{ ignores: [ '**/build/**', '**/vendor/**' ] },
	...wordpressConfig,
	{
		rules: {
			'max-lines': [ 'error', 300 ],
			'max-lines-per-function': [ 'error', 60 ],
			'no-unused-vars': 'error',
			// WordPress provides these packages at run time; wp-scripts leaves them out of the bundle.
			'import/no-unresolved': [ 'error', { ignore: [ '^@wordpress/' ] } ],
			'import/no-extraneous-dependencies': 'off',
		},
	},
];
