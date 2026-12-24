const { test, expect } = require( '@playwright/test' );
const { execFileSync } = require( 'child_process' );

const FRAME_BAG = '/produkt/torba-w-rame-miedza/';
const SMALL_BAG = '/produkt/torebka-podsiodlowa-kamyk/';

const wp = ( ...command ) =>
	execFileSync( 'npx', [ 'wp-env', 'run', 'cli', 'wp', ...command ], {
		encoding: 'utf8',
		stdio: [ 'ignore', 'pipe', 'ignore' ],
	} );

const addToCart = async ( page, address ) => {
	await page.goto( address );
	await page.getByRole( 'button', { name: 'Dodaj do koszyka' } ).click();
	await expect(
		page
			.getByRole( 'dialog' )
			.getByRole( 'link', { name: 'Przejdź do kasy' } )
	).toBeVisible();
};

const openCheckout = async ( page ) => {
	await addToCart( page, SMALL_BAG );
	await page
		.getByRole( 'dialog' )
		.getByRole( 'link', { name: 'Przejdź do kasy' } )
		.click();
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
	await page.getByRole( 'radio', { name: /^Paczkomat/ } ).check();
	await page.getByLabel( 'Miasto, ulica albo kod paczkomatu' ).fill( 'lodz' );
	await page.getByLabel( /Łódź, ul\. Przykładowa 120/ ).check();
	await expect( page.getByLabel( 'Ulica i numer' ) ).toBeHidden();
	await page.getByRole( 'radio', { name: 'BLIK' } ).check();
	await page.getByLabel( 'Kod BLIK' ).fill( '123 456' );
	await placeOrder( page );

	await expect( page ).toHaveURL( /order-received/ );
	await expect( page.getByText( 'DEMO-LOD01' ).first() ).toBeVisible();
	await expect( page.getByRole( 'link', { name: 'Zapłać' } ) ).toBeHidden();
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
	await page.getByRole( 'radio', { name: /^Kurier/ } ).check();
	await expect( page.getByLabel( 'Ulica i numer' ) ).toBeVisible();
	await expect(
		page.getByRole( 'group', { name: 'Wybierz paczkomat' } )
	).toBeHidden();
	await page.getByRole( 'radio', { name: 'Płatność przy odbiorze' } ).check();
	await placeOrder( page );

	await expect( page ).toHaveURL( /order-received/ );
	await expect( page.getByText( 'ul. Zmyślona 1' ).first() ).toBeVisible();
} );

test( 'an order to a locker nobody chose stays in the form', async ( {
	page,
} ) => {
	await openCheckout( page );
	await page.getByRole( 'radio', { name: /^Paczkomat/ } ).check();
	await page.getByRole( 'radio', { name: 'Płatność przy odbiorze' } ).check();
	await placeOrder( page );

	await expect(
		page.getByRole( 'alert' ).getByText( 'Wybierz paczkomat z listy.' )
	).toBeVisible();
	await expect( page ).toHaveURL( /kasa/ );
} );

test( 'mistakes disappear from the list once they are corrected', async ( {
	page,
} ) => {
	await addToCart( page, SMALL_BAG );
	await page.goto( '/kasa/' );
	await placeOrder( page );
	const mistakes = page.getByRole( 'alert' ).getByRole( 'listitem' );
	await expect( mistakes ).toHaveCount( 7 );

	await page.getByRole( 'button', { name: 'Wypełnij za mnie' } ).click();
	await expect( mistakes ).toHaveText( [ /Kod BLIK/, /Wybierz paczkomat/ ] );

	await page.getByRole( 'radio', { name: /^Kurier/ } ).check();
	await page.getByLabel( 'Kod BLIK' ).fill( '123456' );
	await expect( page.getByRole( 'alert' ) ).toHaveCount( 0 );
} );

test( 'an order waits for consent to the terms', async ( { page } ) => {
	await openCheckout( page );
	await page.getByRole( 'radio', { name: /^Kurier/ } ).check();
	await page.getByRole( 'radio', { name: 'Płatność przy odbiorze' } ).check();
	await page.getByRole( 'checkbox', { name: /regulamin/ } ).uncheck();
	await placeOrder( page );

	await expect( page.getByRole( 'alert' ) ).toContainText( 'regulamin' );
	await expect( page ).toHaveURL( /kasa/ );
} );

test( 'a bag in sizes goes to the cart only after choosing one', async ( {
	page,
} ) => {
	await page.goto( FRAME_BAG );
	const hint = page.getByText( 'Wybierz rozmiar ramy, wtedy' );
	await expect( hint ).toBeVisible();

	await page.getByRole( 'radio', { name: 'oliwkowy' } ).click();
	await page.getByRole( 'radio', { name: 'L', exact: true } ).click();
	await expect( page.getByText( 'Brak w magazynie' ) ).toBeVisible();
	await page.getByRole( 'radio', { name: 'M', exact: true } ).click();
	await expect( hint ).toBeHidden();
	await page.getByRole( 'button', { name: 'Dodaj do koszyka' } ).click();

	await expect( page.getByRole( 'dialog' ) ).toContainText( /oliwkowy.*M/s );
} );

test( 'the cart counts again after a tap on plus', async ( { page } ) => {
	await addToCart( page, SMALL_BAG );
	await page.goto( '/koszyk/' );
	await page.getByRole( 'button', { name: 'Zwiększ liczbę' } ).click();

	await expect(
		page.getByRole( 'row', { name: /^Kwota/ } ).getByText( '118,00 zł' )
	).toBeVisible();
	await expect( page.getByRole( 'spinbutton' ) ).toHaveValue( '2' );
} );

test( 'a sold out bag cannot be bought', async ( { page } ) => {
	await page.goto( '/produkt/torba-podsiodlowa-szczyt/' );

	await expect( page.getByText( 'Brak w magazynie' ) ).toBeVisible();
	await expect(
		page.getByRole( 'button', { name: 'Dodaj do koszyka' } )
	).toBeHidden();
} );

test( 'a guest pays again after a payment that failed', async ( { page } ) => {
	const payAgain = wp(
		'eval',
		`$order = wc_create_order();
		$order->add_product( wc_get_product( wc_get_product_id_by_sku( "SZ-KAMYK" ) ) );
		$order->calculate_totals();
		$order->update_status( "failed" );
		echo wp_make_link_relative( $order->get_checkout_payment_url() );`
	).trim();

	await page.goto( payAgain );
	await page.getByLabel( 'Kod BLIK' ).fill( '654321' );
	await page.getByRole( 'checkbox', { name: /regulamin/ } ).check();
	await page.getByRole( 'button', { name: 'Opłać zamówienie' } ).click();

	await expect( page ).toHaveURL( /order-received/ );
	await expect( page.getByRole( 'heading', { level: 1 } ) ).toHaveText(
		'Dziękujemy. Mamy Twoje zamówienie.'
	);
	await expect( page.getByText( /^Zapłacone\./ ) ).toBeVisible( {
		timeout: 45_000,
	} );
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
