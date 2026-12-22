const { execFileSync } = require( 'node:child_process' );
const path = require( 'node:path' );

const { request } = require( '@playwright/test' );

const LEFTOVERS = [
	[ 'klosz_lamp', 'Dzwon 25' ],
	[ 'klosz_lamp', 'Dzban 30' ],
	[ 'klosz_lamp', 'Jug 30' ],
	[ 'klosz_project', 'Dwie kule w kuchni' ],
];

/**
 * Turns the test site into the site the seed describes, in Polish and English.
 */
const seedSite = () => {
	const steps = [
		'wp language core install en_GB',
		'wp language core install pl_PL --activate',
		'wp plugin activate klosz-katalog polylang',
		'wp language plugin install polylang pl_PL',
		'wp theme activate klosz',
		"wp rewrite structure '/%postname%/' --hard",
		'wp eval-file project/content/languages.php --user=admin',
		'wp eval-file project/content/seed.php --user=admin',
		// The editor greets a new user with a window that covers everything.
		`wp user meta update admin wp_persisted_preferences '{"core/edit-post":{"welcomeGuide":false},"_modified":"2026-01-01T00:00:00.000Z"}' --format=json`,
		// Enquiries of earlier runs, and the limit they count towards.
		'wp post delete $(wp post list --post_type=klosz_enquiry --post_status=any,klosz_waiting,klosz_answered --format=ids) --force || true',
		'wp transient delete --all',
		// What a test that failed halfway left behind. By the exact title: a search looks into the texts
		// too, and would delete the seed's own entries.
		...LEFTOVERS.map(
			( [ type, title ] ) =>
				`wp post delete $(wp post list --post_type=${ type } --post_status=any,trash --title="${ title }" --format=ids) --force || true`
		),
	];
	execFileSync(
		'npx',
		[
			'--no',
			'wp-env',
			'run',
			'cli',
			'--config=.wp-env.test.json',
			'bash',
			'-ec',
			steps.join( '\n' ),
		],
		{ cwd: path.resolve( __dirname, '../..' ), stdio: 'pipe' }
	);
};

/**
 * Signs the owner in once; tests that need the dashboard start with this session.
 *
 * @param {string} site        Address of the test site.
 * @param {string} sessionFile Where to keep the session.
 */
const signIn = async ( site, sessionFile ) => {
	const browser = await request.newContext( { baseURL: site } );
	await browser.get( '/wp-login.php' );
	const dashboard = await browser.post( '/wp-login.php', {
		form: { log: 'admin', pwd: 'password', redirect_to: '/wp-admin/' },
	} );
	if ( ! dashboard.url().includes( '/wp-admin/' ) ) {
		throw new Error( `Could not sign in, stopped at ${ dashboard.url() }` );
	}
	await browser.storageState( { path: sessionFile } );
	await browser.dispose();
};

module.exports = async ( { projects: [ { use } ], metadata } ) => {
	seedSite();
	await signIn( use.baseURL, metadata.ownerSession );
};
