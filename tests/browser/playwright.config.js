const { defineConfig, devices } = require( '@playwright/test' );

module.exports = defineConfig( {
	testDir: __dirname,
	outputDir: '../../artifacts/browser',
	// The order limit counts everything that comes from this computer, so orders go one after another.
	workers: 1,
	timeout: 60_000,
	use: {
		baseURL: process.env.SHOP_URL ?? 'http://localhost:8870',
		screenshot: 'only-on-failure',
		actionTimeout: 8_000,
	},
	projects: [
		{ name: 'phone', use: { ...devices[ 'Pixel 7' ], locale: 'pl-PL' } },
	],
} );
