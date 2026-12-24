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

		entries.forEach( ( entry ) => {
			entry.hidden = ! words.every( ( word ) =>
				searchable.get( entry ).includes( word )
			);
		} );
		emptyNote.hidden = entries.some( ( entry ) => ! entry.hidden );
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
