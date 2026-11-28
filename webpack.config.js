/**
 * Build config for the WordPress 7 admin workspace.
 *
 * @wordpress/dataviews pulls in two small helper packages that WordPress 7.0
 * and 7.1 do not register as scripts. Left external, the workspace script
 * would depend on handles that do not exist and never load, so they are
 * bundled instead. Everything else keeps the default wp-scripts handling.
 */

const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const DependencyExtractionWebpackPlugin = require( '@wordpress/dependency-extraction-webpack-plugin' );
const {
	defaultRequestToExternal,
	defaultRequestToHandle,
} = require( '@wordpress/dependency-extraction-webpack-plugin/lib/util' );

const BUNDLED = [ '@wordpress/kebab-case', '@wordpress/react-inert-value' ];

module.exports = {
	...defaultConfig,
	plugins: [
		...defaultConfig.plugins.filter(
			( plugin ) =>
				plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
		),
		new DependencyExtractionWebpackPlugin( {
			useDefaults: false,
			requestToExternal: ( request ) =>
				BUNDLED.includes( request )
					? undefined
					: defaultRequestToExternal( request ),
			requestToHandle: ( request ) =>
				BUNDLED.includes( request )
					? undefined
					: defaultRequestToHandle( request ),
		} ),
	],
};
