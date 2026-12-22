const { expect, test } = require( '@playwright/test' );

test( 'heading, list and address follow the filters without a reload', async ( {
	page,
} ) => {
	await page.goto( '/rodzaj-lamp/wiszace/' );
	await expect( page.locator( 'h1' ) ).toHaveText( 'Lampy wiszące' );
	await page.evaluate( () => ( window.isSamePage = true ) );

	await page.getByText( 'Stołowe', { exact: true } ).click();

	await expect( page.locator( 'h1' ) ).toHaveText( 'Lampy stołowe' );
	await expect( page.locator( '.lamps h2' ) ).toHaveText( [ 'Grzyb 35' ] );
	await expect( page ).toHaveURL( /rodzaj=stolowe/ );
	expect( await page.evaluate( () => window.isSamePage ) ).toBe( true );

	await page.goBack();
	await expect( page.locator( 'h1' ) ).toHaveText( 'Lampy wiszące' );
} );

test( 'a choice that would find nothing is not offered', async ( { page } ) => {
	await page.goto( '/lampy/?barwa=2200' );

	await expect( page.locator( 'input[value="kinkiety"]' ) ).toBeDisabled();
	await expect( page.locator( 'input[value="stolowe"]' ) ).toBeEnabled();
} );

test( 'clearing the filters keeps the keyboard in the form', async ( {
	page,
} ) => {
	await page.goto( '/lampy/?barwa=2200' );
	const clear = page.getByRole( 'link', { name: 'Wyczyść filtry' } );
	await clear.focus();
	await page.keyboard.press( 'Enter' );

	await expect( page.locator( '.lamps > li' ) ).toHaveCount( 8 );
	await expect(
		page.locator( 'input[name="rodzaj"]' ).first()
	).toBeFocused();
} );

test( 'filters work without scripts', async ( { browser } ) => {
	const context = await browser.newContext( { javaScriptEnabled: false } );
	const page = await context.newPage();
	await page.goto( '/lampy/' );
	await page.locator( 'select[name="barwa"]' ).selectOption( '2200' );
	await page.getByRole( 'button', { name: 'Pokaż' } ).click();

	await expect( page.locator( '.lamps h2' ) ).toHaveText( [
		'Kula 25',
		'Grzyb 35',
	] );
	await context.close();
} );
