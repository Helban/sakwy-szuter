const { test, expect } = require( '@playwright/test' );

const bagNames = ( page ) =>
	page.getByRole( 'main' ).getByRole( 'heading', { level: 2 } );

test( 'filters narrow the list and can be taken off', async ( { page } ) => {
	await page.goto( '/sklep/' );
	await expect( bagNames( page ) ).toHaveCount( 14 );

	await page.getByRole( 'button', { name: 'Filtry', exact: true } ).click();
	await page.getByRole( 'checkbox', { name: 'W ramę' } ).check();
	await page.getByRole( 'checkbox', { name: 'oliwkowy' } ).check();
	await page.getByRole( 'button', { name: 'Zastosuj' } ).click();

	await expect( bagNames( page ) ).toHaveText( [
		'Torba w ramę Miedza',
		'Torba w pół ramy Ścieżka',
	] );

	await page.goto( '/sklep/' );
	await expect( bagNames( page ) ).toHaveCount( 14 );
} );

test( 'a category lists only its bags', async ( { page } ) => {
	await page.goto( '/kategoria/pod-siodlo/' );

	await expect( bagNames( page ) ).toHaveText( [
		'Torba podsiodłowa Grań',
		'Torebka podsiodłowa Kamyk',
		'Torba podsiodłowa Szczyt',
	] );
	await expect(
		page
			.getByRole( 'main' )
			.getByRole( 'listitem' )
			.getByText( 'Brak w magazynie' )
	).toHaveCount( 1 );
} );

test( 'search finds bags by their name', async ( { page } ) => {
	await page.goto( '/' );
	await page
		.getByRole( 'button', { name: 'Rozwiń pole wyszukiwania' } )
		.click();
	await page.getByRole( 'searchbox' ).fill( 'dolina' );
	await page.keyboard.press( 'Enter' );

	await expect( bagNames( page ) ).toHaveCount( 2 );
	await expect(
		bagNames( page ).filter( { hasText: 'Dolina' } )
	).toHaveCount( 2 );
} );

test( 'a filter that leaves one search hit keeps the list', async ( {
	page,
} ) => {
	await page.goto( '/?s=torba&post_type=product' );
	await page.getByRole( 'button', { name: 'Filtry', exact: true } ).click();
	await page.getByRole( 'checkbox', { name: 'Brak w magazynie' } ).check();
	await page.getByRole( 'button', { name: 'Zastosuj' } ).click();

	await expect( bagNames( page ) ).toHaveText( [
		'Torba podsiodłowa Szczyt',
	] );

	await page.getByRole( 'button', { name: 'Filtry', exact: true } ).click();
	await page.getByRole( 'button', { name: 'Wyczyść filtry' } ).click();
	await page.getByRole( 'button', { name: 'Zastosuj' } ).click();
	await expect( bagNames( page ) ).toHaveCount( 6 );
} );

test( 'an order that is gone gets no thanks', async ( { page } ) => {
	await page.goto( '/kasa/order-received/999999/?key=wc_order_x' );

	await expect( page.getByRole( 'heading', { level: 1 } ) ).toContainText(
		'Tego zamówienia już nie ma'
	);
} );

test( 'a price on the bike opens the card of its bag', async ( { page } ) => {
	await page.goto( '/' );
	await page.getByRole( 'link', { name: /Kładka\s+99 zł/ } ).click();

	await expect(
		page.getByRole( 'article' ).getByRole( 'heading' )
	).toHaveText( 'Torba na górną rurę Kładka' );
} );

test( 'a bag from the bike goes to the cart in the chosen size', async ( {
	page,
} ) => {
	await page.goto( '/' );
	const card = page.getByRole( 'article' );
	await card.getByRole( 'radio', { name: 'L' } ).check();
	await card.getByRole( 'button', { name: 'Do koszyka' } ).click();

	await expect( page ).toHaveURL( /koszyk/ );
	await expect(
		page.getByText( 'Dodano do koszyka: Torba w ramę Miedza.' )
	).toBeVisible();
	const row = page.getByRole( 'row', { name: /Miedza/ } );
	await expect( row ).toContainText( 'pomarańczowy' );
	await expect( row ).toContainText( 'L' );
} );

test( 'every photo stays in the strip after choosing a colour', async ( {
	page,
} ) => {
	await page.goto( '/produkt/rolka-na-kierownice-polonina/' );
	const strip = page.locator(
		'.wc-block-product-gallery-thumbnails__thumbnail:visible'
	);
	await expect( strip ).toHaveCount( 2 );

	await page.getByRole( 'radio', { name: 'grafitowy' } ).click();
	await expect(
		page.locator( '[role="option"][tabindex="0"]' )
	).toHaveAttribute( 'alt', /grafitowy/ );

	// The strip collapses a moment after the photo changes, so an early look proves nothing.
	await page.waitForTimeout( 700 );
	await expect( strip ).toHaveCount( 2 );
} );
