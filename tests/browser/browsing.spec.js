const { test, expect } = require( '@playwright/test' );

const bagNames = ( page ) =>
	page.getByRole( 'main' ).getByRole( 'heading', { level: 2 } );

test( 'filters narrow the list and can be taken off', async ( { page } ) => {
	await page.goto( '/sklep/' );
	await expect( bagNames( page ) ).toHaveCount( 14 );

	await page.getByRole( 'button', { name: 'Filtry' } ).click();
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
	const row = page.getByRole( 'row', { name: /Miedza/ } );
	await expect( row ).toContainText( 'pomarańczowy' );
	await expect( row ).toContainText( 'L' );
} );
