/* global jQuery */
( ( $ ) => {
	const MADE_UP = {
		billing_email: 'jan.testowy@example.com',
		billing_first_name: 'Jan',
		billing_last_name: 'Testowy',
		billing_phone: '500 000 000',
		billing_address_1: 'ul. Zmyślona 1',
		billing_postcode: '00-001',
		billing_city: 'Warszawa',
	};
	const button = document.querySelector( '.demo-fill' );

	if ( ! button ) {
		return;
	}

	const fill = () => {
		Object.entries( MADE_UP ).forEach( ( [ id, text ] ) => {
			const field = document.getElementById( id );

			if ( field ) {
				field.value = text;
				$( field ).trigger( 'change' );
			}
		} );

		const terms = document.getElementById( 'terms' );

		if ( terms ) {
			terms.checked = true;
		}
	};

	button.addEventListener( 'click', fill );
	button.hidden = false;
} )( jQuery );
