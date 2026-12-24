( () => {
	const ASK_EVERY_MS = 3000;
	const note = document.querySelector( '.blik-status' );
	const { address, payAgain } = window.blikStatus;

	const show = ( { state, message, payUrl } ) => {
		note.dataset.state = state;
		note.textContent = message;

		if ( payUrl ) {
			const link = document.createElement( 'a' );
			link.href = payUrl;
			link.textContent = payAgain;
			note.append( ' ', link );
		}
	};

	const ask = async () => {
		let state = 'waiting';

		try {
			const reply = await fetch( address, { cache: 'no-store' } );

			if ( reply.ok ) {
				const { data: payment } = await reply.json();
				state = payment.state;

				if ( state !== note.dataset.state ) {
					show( payment );
				}
			}
		} catch ( error ) {
			// A phone that lost the network for a moment: the next question may get through.
			if ( ! ( error instanceof TypeError ) ) {
				throw error;
			}
		}

		if ( state === 'waiting' ) {
			setTimeout( ask, ASK_EVERY_MS );
		}
	};

	setTimeout( ask, ASK_EVERY_MS );
} )();
