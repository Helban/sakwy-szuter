/* global jQuery */
( ( $ ) => {
	const LOCKER_METHOD = 'parcel_locker';
	const picker = document.getElementById( 'locker-picker' );

	if ( ! picker ) {
		return;
	}

	const search = picker.querySelector( 'input[type="search"]' );
	const emptyNote = picker.querySelector( '.locker-picker__empty' );
	const entries = [ ...picker.querySelectorAll( 'li' ) ];

	// "lodz" has to find "Łódź"; ł is a letter of its own, so NFD leaves it alone.
	const simplify = ( text ) =>
		text
			.toLowerCase()
			.normalize( 'NFD' )
			.replace( /[\u0300-\u036f]/g, '' )
			.replaceAll( 'ł', 'l' );

	const searchable = new Map(
		entries.map( ( entry ) => [ entry, simplify( entry.textContent ) ] )
	);

	const filterLockers = () => {
		const words = simplify( search.value )
			.split( /[\s,]+/ )
			.filter( Boolean );
		let anyMatches = false;

		entries.forEach( ( entry ) => {
			const matches = words.every( ( word ) =>
				searchable.get( entry ).includes( word )
			);

			anyMatches ||= matches;
			// The order goes to the chosen locker, so it stays in view.
			entry.hidden = ! matches && ! entry.querySelector( ':checked' );
		} );
		emptyNote.hidden = anyMatches;
	};

	// One rate is a hidden input, several are radio buttons.
	const chosenDelivery = () =>
		document.querySelector(
			'input[name^="shipping_method"]:checked, input[name^="shipping_method"][type="hidden"]'
		)?.value ?? '';

	const followDelivery = () => {
		const goesToLocker = chosenDelivery().startsWith( LOCKER_METHOD );

		picker.hidden = ! goesToLocker;
		picker
			.closest( 'form' )
			.classList.toggle( 'goes-to-locker', goesToLocker );
	};

	// WooCommerce marks the list after a mistake and never takes the mark off.
	picker.addEventListener( 'change', () => {
		picker.removeAttribute( 'aria-invalid' );
		picker.removeAttribute( 'aria-describedby' );
		document.getElementById( 'locker-picker_description' )?.remove();
	} );
	search.addEventListener( 'input', filterLockers );
	search.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Enter' ) {
			event.preventDefault();
		}
	} );
	$( document.body ).on( 'updated_checkout', followDelivery );
	$( document ).on(
		'change',
		'input[name^="shipping_method"]',
		followDelivery
	);
	followDelivery();
} )( jQuery );
