const { expect, test } = require( '@playwright/test' );

const { OWNER_SESSION } = require( './owner-session' );

test.use( { storageState: OWNER_SESSION } );

const LIST = '/wp-admin/edit.php?post_type=klosz_lamp&s=Dzban';

const publish = async ( page ) => {
	await page.locator( '.editor-post-publish-panel__toggle' ).click();
	await page.locator( '.editor-post-publish-button' ).click();
	await expect(
		page.getByText( 'Lampa jest już w katalogu.' ).first()
	).toBeVisible();
};

const save = async ( page ) => {
	await page.getByRole( 'button', { name: 'Zapisz', exact: true } ).click();
	await expect( page.getByText( 'Zmiany zapisane.' ).first() ).toBeVisible();
};

const nameOf = ( page ) =>
	page
		.frameLocator( 'iframe[name="editor-canvas"]' )
		.getByLabel( 'Nazwa lampy' );

const addPolishLamp = async ( page ) => {
	await page.goto( '/wp-admin/post-new.php?post_type=klosz_lamp' );
	await nameOf( page ).fill( 'Dzban 30' );
	await page.getByLabel( 'Cena od (zł)' ).fill( '890' );
	await page.getByLabel( 'Moc (W)' ).fill( '8' );
	await page.getByLabel( '2700 K' ).check();
	await page.getByLabel( 'Materiał' ).fill( 'Mosiądz' );
	await page.getByRole( 'button', { name: 'Rodzaje lamp' } ).click();
	await page.getByLabel( 'Stołowe' ).check();
	await publish( page );
};

test( 'the owner types the numbers once and only translates the texts', async ( {
	page,
	browser,
} ) => {
	test.setTimeout( 60_000 );
	await addPolishLamp( page );

	const visitor = await browser.newPage( { storageState: undefined } );
	await visitor.goto( '/en/lamps/' );
	await expect( visitor.locator( '.lamps > li' ) ).toHaveCount( 8 );

	await page.goto( LIST );
	await page
		.getByRole( 'link', { name: /Dodaj tłumaczenie.*English/ } )
		.click();
	await expect( page.getByLabel( 'Cena od (zł)' ) ).toHaveValue( '890' );
	await expect( page.getByLabel( '2700 K' ) ).toBeChecked();
	await nameOf( page ).fill( 'Jug 30' );
	await page.getByLabel( 'Materiał' ).fill( 'Brass' );
	await publish( page );

	await visitor.goto( '/en/lamps/?type=table&power=up-to-10&colour=2700' );
	await visitor.getByRole( 'link', { name: 'Jug 30' } ).first().click();
	await expect( visitor ).toHaveURL( '/en/lamps/jug-30/' );
	await expect( visitor.locator( 'main' ) ).toContainText( 'from PLN 890' );
	await expect( visitor.locator( 'main' ) ).toContainText( 'Brass' );

	// Stays open with the old price while the Polish lamp changes.
	const oldTab = await page.context().newPage();
	await oldTab.goto( page.url() );
	await expect( oldTab.getByLabel( 'Cena od (zł)' ) ).toHaveValue( '890' );

	await page.goto( LIST );
	await page
		.getByRole( 'link', { name: /Dzban 30/ } )
		.first()
		.click();
	await expect( page.getByLabel( 'Materiał' ) ).toHaveValue( 'Mosiądz' );
	await page.getByLabel( 'Cena od (zł)' ).fill( '1290' );
	await page.getByLabel( '4000 K' ).check();
	await page.getByLabel( '2700 K' ).uncheck();
	await save( page );
	await oldTab.getByLabel( 'Materiał' ).fill( 'Old brass' );
	await save( oldTab );

	await visitor.reload();
	const english = visitor.locator( 'main' );
	await expect( english ).toContainText( 'from PLN 1,290' );
	await expect( english ).toContainText( '4000 K' );
	await expect( english ).not.toContainText( '2700 K' );
	await expect( english ).toContainText( 'Old brass' );
	await visitor.close();
} );

test( 'an English project offers English lamps only', async ( {
	page,
	request,
} ) => {
	const answer = await request.get(
		'/wp-json/wp/v2/klosz_project?slug=staircase'
	);
	const [ project ] = await answer.json();
	await page.goto( `/wp-admin/post.php?post=${ project.id }&action=edit` );
	const lamps = page.getByRole( 'combobox', { name: 'Użyte lampy' } );

	await lamps.fill( 'Dome' );
	await expect(
		page.getByRole( 'option', { name: 'Dome 60' } )
	).toBeVisible();
	await lamps.fill( 'Kopu' );
	await expect( page.getByRole( 'option', { name: 'Kopuła' } ) ).toHaveCount(
		0
	);
} );
