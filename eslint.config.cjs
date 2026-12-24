const wordpressConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	{ ignores: [ '**/build/**', '**/vendor/**' ] },
	...wordpressConfig,
	{
		rules: {
			'max-lines': [ 'error', 300 ],
			'max-lines-per-function': [ 'error', 60 ],
			'no-unused-vars': 'error',
		},
	},
];
