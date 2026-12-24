/* global jQuery */
// WooCommerce lists all mistakes after a failed order and leaves the list as it was until the next
// attempt. Here each mistake disappears once it is corrected.
( ( $ ) => {
	const form = document.querySelector( 'form.checkout' );

	if ( ! form ) {
		return;
	}

	const isSolved = ( id ) => {
		const field = document.getElementById( id );

		if ( ! field || field.offsetParent === null || field.hidden ) {
			return true;
		}
		if ( field.type === 'checkbox' ) {
			return field.checked;
		}
		if ( field.value === undefined ) {
			return Boolean( field.querySelector( ':checked' ) );
		}

		return (
			field.value.trim() !== '' &&
			! field.closest( '.form-row.woocommerce-invalid' )
		);
	};

	const unmark = ( id ) => {
		document.getElementById( `${ id }_description` )?.remove();
		document.getElementById( id )?.removeAttribute( 'aria-invalid' );
	};

	const removeSolved = () => {
		form.querySelectorAll( '.woocommerce-NoticeGroup li[data-id]' ).forEach(
			( mistake ) => {
				if ( isSolved( mistake.dataset.id ) ) {
					unmark( mistake.dataset.id );
					mistake.remove();
				}
			}
		);

		const list = form.querySelector( '.woocommerce-NoticeGroup ul' );

		if ( list && ! list.children.length ) {
			list.closest( '.woocommerce-NoticeGroup' ).remove();
		}
	};

	// Fields of the other delivery were empty because nobody saw them, not by mistake.
	const forgiveHidden = () => {
		if ( ! form.classList.contains( 'goes-to-locker' ) ) {
			return;
		}

		form.querySelectorAll( '.only-courier' ).forEach( ( row ) => {
			row.classList.remove(
				'woocommerce-invalid',
				'woocommerce-invalid-required-field'
			);
			unmark( row.querySelector( 'input' ).id );
		} );
	};

	const showLockerMistake = () => {
		const mistake = form.querySelector(
			'.woocommerce-NoticeGroup li[data-id="locker-picker"]'
		);

		if (
			! mistake ||
			document.getElementById( 'locker-picker_description' )
		) {
			return;
		}

		const note = document.createElement( 'p' );
		note.id = 'locker-picker_description';
		note.className = 'checkout-inline-error-message';
		note.textContent = mistake.textContent.trim();
		form.querySelector( '.locker-picker__search' ).before( note );
	};

	// After WooCommerce's own handlers, which decide whether a field is correct.
	const soon = ( action ) => () => setTimeout( action );

	$( document.body ).on(
		'checkout_error',
		soon( () => {
			forgiveHidden();
			showLockerMistake();
		} )
	);
	$( document.body ).on( 'updated_checkout', soon( removeSolved ) );
	$( form ).on( 'change input', soon( removeSolved ) );
} )( jQuery );
