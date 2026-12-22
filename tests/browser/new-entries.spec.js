const path = require( 'node:path' );

const { expect, test } = require( '@playwright/test' );

const { OWNER_SESSION } = require( './owner-session' );

const UPRIGHT_PHOTO = path.resolve(
	__dirname,
	'../../content/photos/kula-25-wnetrze.webp'
);

test.use( { storageState: OWNER_SESSION } );

test( 'a lamp the owner publishes is in the catalogue and in its filters', async ( {
	page,
	browser,
} ) => {
	await page.goto( '/wp-admin/post-new.php?post_type=klosz_lamp' );
	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	await canvas.getByLabel( 'Nazwa lampy' ).fill( 'Dzwon 25' );
	await page.getByLabel( 'Moc (W)' ).fill( '8' );
	await page.getByLabel( 'Średnica (cm)' ).fill( '25' );
	await page.getByLabel( 'Cena od (zł)' ).fill( '890' );
	await page.getByLabel( '2700 K' ).check();
	await page.getByRole( 'button', { name: 'Rodzaje lamp' } ).click();
	await page.getByLabel( 'Stołowe' ).check();
	await page.locator( '.editor-post-publish-panel__toggle' ).click();
	await page.locator( '.editor-post-publish-button' ).click();
	await expect(
		page.getByText( 'Lampa jest już w katalogu.' ).first()
	).toBeVisible();

	const visitor = await browser.newPage( { storageState: undefined } );
	const newLamp = visitor.getByRole( 'link', { name: 'Dzwon 25' } );
	await visitor.goto( '/lampy/?rodzaj=stolowe&moc=do-10&barwa=2700' );
	await expect( newLamp.first() ).toBeVisible();
	await visitor.goto( '/lampy/?rodzaj=wiszace' );
	await expect( newLamp ).toHaveCount( 0 );

	await page.evaluate( () =>
		window.wp.data.dispatch( 'core/editor' ).trashPost()
	);
	await visitor.goto( '/lampy/' );
	await expect( visitor.locator( '.lamps > li' ) ).toHaveCount( 8 );
	await visitor.close();
} );

test( 'a project the owner publishes shows its photo, place and lamps', async ( {
	page,
	browser,
} ) => {
	await page.goto( '/wp-admin/post-new.php?post_type=klosz_project' );
	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	await canvas.locator( '.wp-block-post-title' ).fill( 'Dwie kule w kuchni' );
	await page.getByLabel( 'Miejsce' ).fill( 'Pabianice' );
	await page.getByLabel( 'Rok' ).fill( '2026' );
	await page
		.getByRole( 'combobox', { name: 'Użyte lampy' } )
		.fill( 'Kula 25' );
	await page.getByRole( 'option', { name: 'Kula 25' } ).click();
	await page.getByRole( 'button', { name: 'Wybierz zdjęcie' } ).click();
	await page
		.locator( '.media-modal input[type="file"]' )
		.setInputFiles( UPRIGHT_PHOTO );
	await page.locator( '.media-button-select:enabled' ).click();
	await page.locator( '.editor-post-publish-panel__toggle' ).click();
	await page.locator( '.editor-post-publish-button' ).click();
	await expect(
		page.getByText( 'Realizacja jest już na stronie.' ).first()
	).toBeVisible();

	const visitor = await browser.newPage( { storageState: undefined } );
	await visitor.goto( '/realizacje/' );
	await visitor
		.getByRole( 'link', { name: 'Dwie kule w kuchni' } )
		.first()
		.click();
	await expect( visitor.getByText( 'Pabianice, 2026' ) ).toBeVisible();
	await expect(
		visitor.locator( '.wp-block-post-featured-image img' )
	).toHaveJSProperty( 'complete', true );
	await expect(
		visitor.getByRole( 'link', { name: 'Kula 25' } )
	).toBeVisible();
	await visitor.close();

	await page.evaluate( () =>
		window.wp.data.dispatch( 'core/editor' ).trashPost()
	);
} );
