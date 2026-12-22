const { expect, test } = require( '@playwright/test' );

const { OWNER_SESSION } = require( './owner-session' );

test.use( { storageState: OWNER_SESSION } );

test( 'a price typed with a comma is stored as typed, not ten times bigger', async ( {
	page,
} ) => {
	await page.goto( '/wp-admin/post-new.php?post_type=klosz_lamp' );
	const price = page.getByLabel( 'Cena od (zł)' );
	await price.pressSequentially( '780,50' );
	await expect( price ).toHaveValue( '780,50' );
	await price.press( 'Tab' );

	await expect( price ).toHaveValue( '781' );
} );

test( 'publishing a lamp without a photo and a kind asks about them', async ( {
	page,
} ) => {
	await page.goto( '/wp-admin/post-new.php?post_type=klosz_lamp' );
	await expect( page.getByLabel( 'Cena od (zł)' ) ).toBeVisible();
	await page.evaluate( () =>
		window.wp.data.dispatch( 'core/editor' ).editPost( { title: 'Próba' } )
	);
	await page.locator( '.editor-post-publish-panel__toggle' ).click();

	await expect( page.getByText( 'Brakuje głównego zdjęcia.' ) ).toBeVisible();
	await expect( page.getByText( /Nie zaznaczono rodzaju/ ) ).toBeVisible();
} );
