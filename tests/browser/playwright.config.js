const { defineConfig, devices } = require( '@playwright/test' );

const { OWNER_SESSION } = require( './owner-session' );

const CHROMIUM = {
	...devices[ 'Desktop Chrome' ],
	launchOptions: {
		// Without a graphics card the room on the front page has nothing to paint with.
		args: [ '--use-angle=swiftshader', '--enable-unsafe-swiftshader' ],
	},
};

module.exports = defineConfig( {
	testDir: __dirname,
	globalSetup: require.resolve( './prepare-site' ),
	outputDir: '../../artifacts/browser',
	metadata: { ownerSession: OWNER_SESSION },
	fullyParallel: true,
	timeout: 30_000,
	use: {
		baseURL: 'http://localhost:8895',
		trace: 'retain-on-failure',
	},
	projects: [
		{
			name: 'behaviour',
			testIgnore: [ 'layout.spec.js', 'new-*.spec.js' ],
			use: CHROMIUM,
		},
		{
			// Alone at the end: the other tests count lamps and projects.
			name: 'new entries',
			testMatch: 'new-*.spec.js',
			workers: 1,
			dependencies: [ 'behaviour' ],
			use: CHROMIUM,
		},
		{ name: 'layout', testMatch: 'layout.spec.js', use: CHROMIUM },
	],
} );
