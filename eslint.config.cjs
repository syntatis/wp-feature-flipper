/**
 * ESLint flat config, based on the default from `@wordpress/scripts`.
 *
 * `@wordpress/blocks` is imported by the block cleanup scripts, but it is
 * externalized to the `wp-blocks` script that WordPress provides at runtime,
 * so the package is not listed in `package.json`.
 */
const defaultConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...defaultConfig,
	{
		rules: {
			'import/no-unresolved': [
				'error',
				{
					ignore: [ '^@wordpress/blocks$' ],
				},
			],
		},
	},
];
