const { expect, test } = require( '@playwright/test' );

const LIT = '[data-lamp][aria-pressed="true"]';

test.beforeEach( async ( { page } ) => {
	await page.goto( '/' );
	await expect( page.locator( '[data-lit-room]' ) ).toHaveClass( /is-live/ );
} );

test( 'lamps light up one after another, and a click switches one off', async ( {
	page,
} ) => {
	await expect( page.locator( LIT ) ).toHaveCount( 6, { timeout: 10_000 } );

	await page.getByRole( 'button', { name: 'Kopuła 60' } ).click();

	await expect( page.locator( LIT ) ).toHaveCount( 5 );
	await expect(
		page.locator( '[data-hint]' ).getByRole( 'link', { name: 'Kopuła 60' } )
	).toHaveAttribute( 'href', /\/lampy\/kopula-60\/$/ );
} );

test( '"switch all off" stops the welcome for good', async ( { page } ) => {
	await expect( page.locator( LIT ).first() ).toBeVisible();
	await page.getByRole( 'button', { name: 'Zgaś wszystkie' } ).click();

	// The welcome would have lit the last lamp by then.
	await page.waitForTimeout( 3500 );
	await expect( page.locator( LIT ) ).toHaveCount( 0 );
} );

test( 'moving the slider in a dark room lights the lamps', async ( {
	page,
} ) => {
	await expect( page.locator( LIT ).first() ).toBeVisible();
	await page.getByRole( 'button', { name: 'Zgaś wszystkie' } ).click();
	await page.getByRole( 'slider' ).press( 'End' );

	await expect( page.locator( LIT ) ).toHaveCount( 6 );
	await expect( page.locator( '[data-warmth-output]' ) ).toHaveText(
		'4000 K, do pracy'
	);
} );
