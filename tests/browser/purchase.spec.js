const { test, expect } = require( '@playwright/test' );
const { execFileSync } = require( 'child_process' );

const wp = ( ...command ) =>
	execFileSync( 'npx', [ 'wp-env', 'run', 'cli', 'wp', ...command ], {
		encoding: 'utf8',
		stdio: [ 'ignore', 'pipe', 'ignore' ],
	} );

const openCheckout = async ( page ) => {
	await page.goto( '/sklep/' );
	await page
		.getByRole( 'main' )
		.getByRole( 'heading', { level: 2 } )
		.first()
		.getByRole( 'link' )
		.click();
	await page
		.getByRole( 'button', { name: 'Dodaj do koszyka' } )
		.first()
		.click();
	await expect(
		page.getByText( /do koszyka\.$|dodan. do koszyka/i ).first()
	).toBeVisible();
	await page.goto( '/kasa/' );
	await page.getByRole( 'button', { name: 'Wypełnij za mnie' } ).click();
};

const placeOrder = ( page ) =>
	page
		.getByRole( 'button', { name: 'Zamawiam z obowiązkiem zapłaty' } )
		.click();

test.beforeAll( () => {
	wp( 'transient', 'delete', '--all' );
} );

test( 'a guest pays with test BLIK and sends the parcel to a locker', async ( {
	page,
} ) => {
	await openCheckout( page );
	await page.getByLabel( /Paczkomat:/ ).check();
	await page.getByLabel( 'Miasto, ulica albo kod paczkomatu' ).fill( 'lodz' );
	await page.getByLabel( /Łódź, ul\. Przykładowa 120/ ).check();
	await expect( page.getByLabel( 'Ulica i numer' ) ).toBeHidden();
	await page.getByLabel( 'BLIK', { exact: true } ).check();
	await page.getByLabel( 'Kod BLIK' ).fill( '123 456' );
	await placeOrder( page );

	await expect( page ).toHaveURL( /order-received/ );
	await expect( page.getByText( 'DEMO-LOD01' ).first() ).toBeVisible();
	await expect( page.getByText( /^Zapłacone\./ ) ).toBeVisible( {
		timeout: 45_000,
	} );

	const [ mail ] = await Promise.all( [
		page.waitForEvent( 'popup' ),
		page.getByRole( 'link', { name: 'Pokaż maila' } ).click(),
	] );
	await expect( mail.getByText( /DEMO-LOD01/ ) ).toBeVisible();
} );

test( 'a guest orders by courier and pays on delivery', async ( { page } ) => {
	await openCheckout( page );
	await page.getByLabel( /Kurier:/ ).check();
	await expect( page.getByLabel( 'Ulica i numer' ) ).toBeVisible();
	await expect(
		page.getByRole( 'group', { name: 'Wybierz paczkomat' } )
	).toBeHidden();
	await page.getByLabel( 'Płatność przy odbiorze' ).check();
	await placeOrder( page );

	await expect( page ).toHaveURL( /order-received/ );
	await expect( page.getByText( 'ul. Zmyślona 1' ).first() ).toBeVisible();
} );

test( 'an order to a locker nobody chose stays in the form', async ( {
	page,
} ) => {
	await openCheckout( page );
	await page.getByLabel( /Paczkomat:/ ).check();
	await page.getByLabel( 'Płatność przy odbiorze' ).check();
	await placeOrder( page );

	await expect(
		page.getByText( 'Wybierz paczkomat z listy.' )
	).toBeVisible();
	await expect( page ).toHaveURL( /kasa/ );
} );

test( 'nobody reads an order without its key', async ( { request } ) => {
	const orderId = wp(
		'eval',
		'echo wc_get_orders( [ "limit" => 1, "payment_method" => "blik_sandbox" ] )[0]->get_id();'
	).trim();

	const mail = await request.get( `/?demo-mail=${ orderId }&key=wrong` );
	const state = await request.get(
		`/?wc-ajax=blik_sandbox_status&order=${ orderId }&key=wrong`
	);

	expect( mail.status() ).toBe( 404 );
	expect( state.status() ).toBe( 404 );
} );
