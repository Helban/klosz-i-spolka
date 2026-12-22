const { expect, test } = require( '@playwright/test' );

const { OWNER_SESSION } = require( './owner-session' );

test( 'the switcher leads to the same thing in the other language, and back', async ( {
	page,
} ) => {
	const pairs = {
		'/': '/en/',
		'/lampy/': '/en/lamps/',
		'/rodzaj-lamp/wiszace/': '/en/lamp-type/pendant/',
		'/lampy/kopula-60/': '/en/lamps/dome-60/',
		'/realizacje/': '/en/projects/',
		'/realizacje/klatka-schodowa/': '/en/projects/staircase/',
		'/kontakt/': '/en/contact/',
		'/polityka-prywatnosci/': '/en/privacy/',
	};
	for ( const [ polish, english ] of Object.entries( pairs ) ) {
		await page.goto( polish );
		await page.getByRole( 'link', { name: 'English' } ).click();
		await expect( page ).toHaveURL( english );
		await expect( page.locator( 'html' ) ).toHaveAttribute(
			'lang',
			'en-GB'
		);
		await page.getByRole( 'link', { name: 'Polski' } ).click();
		await expect( page ).toHaveURL( polish );
	}
} );

test( 'English pages have an English menu and footer, and leave no cookie', async ( {
	page,
	context,
} ) => {
	await page.goto( '/en/lamps/dome-60/' );

	await expect( page.locator( 'header nav a' ) ).toHaveText( [
		'Lamps',
		'Projects',
		'Workshop',
		'Contact',
	] );
	await expect( page.locator( 'footer' ) ).toContainText( 'Demo site' );
	await expect( page.locator( 'body' ) ).not.toContainText(
		/Zapytaj|Lampy|Realizacje|Pracownia/
	);
	expect( await context.cookies() ).toEqual( [] );
} );

test( 'links on English pages stay in English', async ( { page } ) => {
	const addresses = [
		'/en/',
		'/en/lamps/',
		'/en/lamps/?type=wall&colour=2200',
		'/en/lamps/dome-60/',
		'/en/projects/',
		'/en/projects/staircase/',
		'/en/workshop/',
		'/en/contact/',
		'/en/?s=nothing-like-that',
		'/en/no-such-page/',
	];
	for ( const address of addresses ) {
		await page.goto( address );
		const links = await page
			.locator( 'a:not([hreflang])' )
			.evaluateAll( ( anchors ) =>
				anchors
					.filter( ( { origin } ) => origin === window.origin )
					.map( ( { pathname } ) => pathname )
			);
		expect( links.length ).toBeGreaterThan( 8 );
		expect(
			links.filter( ( path ) => ! path.startsWith( '/en/' ) ),
			address
		).toEqual( [] );
	}
} );

test( 'English filters have English addresses', async ( { page } ) => {
	await page.goto( '/en/lamps/' );
	await page.getByText( 'Pendant', { exact: true } ).click();
	await expect( page.locator( 'h1' ) ).toHaveText( 'Pendant lamps' );
	await page.getByLabel( 'Power' ).selectOption( { label: 'up to 10 W' } );

	await expect( page ).toHaveURL( '/en/lamps/?type=pendant&power=up-to-10' );
	await expect( page.locator( '.lamps h2' ) ).toHaveText( [
		'Globe 25',
		'Cone 16',
	] );
	await page.reload();
	await expect( page.locator( '.lamps > li' ) ).toHaveCount( 2 );
} );

test( 'Polish words in an English address choose nothing', async ( {
	page,
} ) => {
	await page.goto( '/en/lamps/?rodzaj=wiszace&power=do-10' );
	await expect( page.locator( '.lamps > li' ) ).toHaveCount( 8 );

	await page.goto( '/en/contact/?lamp=kopula-60' );
	await expect( page.locator( '.enquiry-form__lamp' ) ).toContainText(
		'Dome 60'
	);
} );

test( 'an enquiry about an English lamp reaches the same dashboard', async ( {
	browser,
	page,
} ) => {
	const customer = `Emma ${ Date.now() }`;
	await page.goto( '/en/lamps/globe-40/' );
	await page
		.getByRole( 'link', { name: 'Ask about this lamp' } )
		.first()
		.click();
	await expect( page ).toHaveURL( '/en/contact/?lamp=globe-40' );
	await expect( page.locator( '.enquiry-form__lamp' ) ).toContainText(
		'Globe 40'
	);
	await page.getByLabel( 'What do you want to light?' ).fill( 'Stairs' );
	await page.getByLabel( 'Name' ).fill( customer );
	await page.getByLabel( 'E-mail' ).fill( 'emma@example.com' );
	await page.getByRole( 'button', { name: 'Send the enquiry' } ).click();
	await expect( page ).toHaveURL( '/en/contact/?sent=1' );
	await expect(
		page.getByRole( 'heading', {
			name: 'Thank you, your enquiry is with us',
		} )
	).toBeVisible();

	const ownersBrowser = await browser.newContext( {
		storageState: OWNER_SESSION,
	} );
	const dashboard = await ownersBrowser.newPage();
	await dashboard.goto( '/wp-admin/edit.php?post_type=klosz_enquiry' );
	await expect(
		dashboard.getByRole( 'row', { name: customer } )
	).toContainText( 'Globe 40' );
	await ownersBrowser.close();
} );

test( 'the lamps in the English room lead to English pages', async ( {
	page,
} ) => {
	await page.goto( '/en/' );
	await expect( page.locator( '[data-lit-room]' ) ).toHaveClass( /is-live/ );
	await page.getByRole( 'button', { name: 'Dome 60' } ).click();

	await expect(
		page.locator( '[data-hint]' ).getByRole( 'link', { name: 'Dome 60' } )
	).toHaveAttribute( 'href', /\/en\/lamps\/dome-60\/$/ );
	await expect( page.locator( '[data-hint]' ) ).toContainText(
		'from PLN 1,290'
	);
} );
