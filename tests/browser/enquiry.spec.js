const { expect, test } = require( '@playwright/test' );

const { OWNER_SESSION } = require( './owner-session' );

test( 'an enquiry goes from a lamp to the dashboard', async ( {
	browser,
	page,
} ) => {
	const customer = `Anna ${ Date.now() }`;
	await page.goto( '/lampy/kula-40/' );
	await page
		.getByRole( 'link', { name: 'Zapytaj o tę lampę' } )
		.first()
		.click();
	await expect( page.locator( '.enquiry-form__lamp' ) ).toContainText(
		'Kula 40'
	);
	await page
		.getByLabel( 'Co chcesz oświetlić?' )
		.fill( 'Klatka schodowa, sufit <7 m, moc >20 W' );
	await page.getByLabel( 'Imię' ).fill( customer );
	await page.getByLabel( 'E-mail' ).fill( 'anna@example.com' );
	await page.getByRole( 'button', { name: 'Wyślij zapytanie' } ).click();
	await expect(
		page.getByRole( 'heading', { name: 'Dziękujemy, zapytanie dotarło' } )
	).toBeVisible();

	const ownersBrowser = await browser.newContext( {
		storageState: OWNER_SESSION,
	} );
	const dashboard = await ownersBrowser.newPage();
	await dashboard.goto( '/wp-admin/edit.php?post_type=klosz_enquiry' );
	const row = dashboard.getByRole( 'row', { name: customer } );
	await expect( row ).toContainText( 'Kula 40' );
	await expect( row ).toContainText(
		'Klatka schodowa, sufit <7 m, moc >20 W'
	);

	await row.hover();
	await row.getByRole( 'link', { name: 'Oznacz jako załatwione' } ).click();
	await expect(
		dashboard.getByRole( 'row', { name: customer } )
	).toContainText( 'Załatwione' );
	await ownersBrowser.close();
} );

test( 'a mistake leaves the text in place and the cursor in the field', async ( {
	page,
} ) => {
	await page.goto( '/kontakt/' );
	// The server has to notice it too, not only the browser.
	await page
		.locator( '.wp-block-klosz-enquiry-form form' )
		.evaluate( ( form ) => ( form.noValidate = true ) );
	await page.getByLabel( 'Co chcesz oświetlić?' ).fill( 'Stół 2 m' );
	await page.getByLabel( 'Imię' ).fill( 'Anna' );
	await page.getByLabel( 'E-mail' ).fill( 'anna@' );
	await page.getByRole( 'button', { name: 'Wyślij zapytanie' } ).click();

	await expect( page.getByRole( 'alert' ) ).toBeVisible();
	await expect( page.getByLabel( 'E-mail' ) ).toBeFocused();
	await expect( page.getByLabel( 'Co chcesz oświetlić?' ) ).toHaveValue(
		'Stół 2 m'
	);
} );

test( 'eight identical requests at once make one enquiry', async ( {
	browser,
	request,
} ) => {
	const customer = `Jan ${ Date.now() }`;
	const send = () =>
		request.post( '/kontakt/', {
			form: {
				'enquiry[name]': customer,
				'enquiry[email]': 'jan@example.com',
				'enquiry[message]': `Pytanie ${ customer }`,
			},
		} );
	await Promise.all( Array.from( { length: 8 }, send ) );

	const ownersBrowser = await browser.newContext( {
		storageState: OWNER_SESSION,
	} );
	const dashboard = await ownersBrowser.newPage();
	await dashboard.goto(
		`/wp-admin/edit.php?post_type=klosz_enquiry&s=${ encodeURIComponent(
			customer
		) }`
	);
	await expect(
		dashboard.getByRole( 'row', { name: customer } )
	).toHaveCount( 1 );
	await ownersBrowser.close();
} );
