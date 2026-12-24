/* global jQuery */
( ( $ ) => {
	const SEND_AFTER_MS = 500;
	let waiting;

	const makeStep = ( field, label, change ) => {
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'step';
		button.textContent = change > 0 ? '+' : '−';
		button.setAttribute( 'aria-label', label );
		button.addEventListener( 'click', () => {
			const most = Number( field.max ) || Infinity;
			const wanted = Number( field.value ) + change;

			field.value = Math.min( most, Math.max( 1, wanted ) );
			$( field ).trigger( 'change' );
		} );
		return button;
	};

	// WooCommerce replaces the whole form after every change, so this runs each time.
	const prepare = () => {
		document
			.querySelectorAll( '.cart-page .quantity' )
			.forEach( ( box ) => {
				const field = box.querySelector( 'input.qty[type="number"]' );

				if ( field && ! box.querySelector( '.step' ) ) {
					field.before( makeStep( field, 'Zmniejsz liczbę', -1 ) );
					field.after( makeStep( field, 'Zwiększ liczbę', 1 ) );
				}
			} );
	};

	const send = () => {
		$( '.woocommerce-cart-form [name="update_cart"]' )
			.prop( 'disabled', false )
			.trigger( 'click' );
	};

	document.documentElement.classList.add( 'cart-changes-itself' );
	$( document ).on( 'change', '.woocommerce-cart-form .qty', () => {
		clearTimeout( waiting );
		waiting = setTimeout( send, SEND_AFTER_MS );
	} );
	$( document.body ).on( 'updated_wc_div', prepare );
	prepare();
} )( jQuery );
