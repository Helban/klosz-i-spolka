const path = require( 'node:path' );

const { expect, test } = require( '@playwright/test' );

const MISSING = [ '/nie-ma-takiej-strony/', '/en/no-such-page/' ];
const PAGES = [
	'/',
	'/lampy/',
	'/lampy/?rodzaj=wiszace&moc=do-10',
	'/lampy/?rodzaj=kinkiety&barwa=2200',
	'/rodzaj-lamp/wiszace/',
	'/lampy/kopula-60/',
	'/lampy/zuraw-160/',
	'/realizacje/',
	'/realizacje/stol-dla-dziesieciu/',
	'/realizacje/klatka-schodowa/',
	'/realizacje/kacik-do-czytania/',
	'/pracownia/',
	'/kontakt/',
	'/kontakt/?lampa=kopula-60',
	'/kontakt/?wyslane=1',
	'/polityka-prywatnosci/',
	'/?s=lampa',
	'/en/',
	'/en/lamps/',
	'/en/lamps/?type=wall&colour=2200',
	'/en/lamp-type/pendant/',
	'/en/lamps/dome-60/',
	'/en/lamps/mushroom-35/',
	'/en/projects/',
	'/en/projects/table-for-ten/',
	'/en/projects/reading-corner/',
	'/en/workshop/',
	'/en/contact/?lamp=dome-60',
	'/en/contact/?sent=1',
	'/en/privacy/',
	'/en/?s=lamp',
	...MISSING,
];
// Phones, a phone on its side, tablets both ways, laptops with a short window, wide monitors.
const WINDOWS = [
	[ 320, 640 ],
	[ 360, 740 ],
	[ 390, 844 ],
	[ 667, 375 ],
	[ 844, 390 ],
	[ 640, 700 ],
	[ 600, 900 ],
	[ 820, 1180 ],
	[ 1024, 768 ],
	[ 1280, 593 ],
	[ 1366, 640 ],
	[ 1440, 900 ],
	[ 1697, 950 ],
	[ 1920, 1080 ],
	[ 2560, 1300 ],
	[ 3440, 1440 ],
];

// Pictures below the first screen load only when somebody gets there.
const scrollThrough = async () => {
	for ( let y = 0; y < document.body.scrollHeight; y += 500 ) {
		window.scrollTo( 0, y );
		await new Promise( ( resolve ) => setTimeout( resolve, 60 ) );
	}
	window.scrollTo( 0, 0 );
};

const everyPictureLoaded = () =>
	[ ...document.images ].every(
		( picture ) =>
			! picture.checkVisibility( {
				opacityProperty: true,
				visibilityProperty: true,
			} ) ||
			( picture.complete && picture.naturalWidth )
	);

for ( const [ width, height ] of WINDOWS ) {
	const isHandheld = Math.min( width, height ) < 600 || height > width;

	test.describe( `in a window of ${ width } by ${ height }`, () => {
		test.use( {
			viewport: { width, height },
			isMobile: isHandheld,
			hasTouch: isHandheld,
		} );

		for ( const address of PAGES ) {
			test( `${ address } is whole`, async ( { page } ) => {
				const scriptErrors = [];
				page.on( 'pageerror', ( error ) =>
					scriptErrors.push( error.message )
				);
				page.on( 'console', ( message ) => {
					if ( message.text().includes( 'Content Security' ) ) {
						scriptErrors.push( message.text() );
					}
				} );
				const answer = await page.goto( address );
				expect( answer.status() ).toBe(
					MISSING.includes( address ) ? 404 : 200
				);
				await page.evaluate( scrollThrough );
				await page.waitForFunction( everyPictureLoaded );
				await page.addScriptTag( {
					path: path.join( __dirname, 'layout-problems.js' ),
				} );

				expect(
					await page.evaluate( () => window.findLayoutProblems() )
				).toEqual( [] );
				expect( scriptErrors ).toEqual( [] );
			} );
		}
	} );
}
