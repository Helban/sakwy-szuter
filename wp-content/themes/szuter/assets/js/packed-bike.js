const bike = document.querySelector( '.packed-bike' );
const prices = [ ...bike.querySelectorAll( '.packed-bike__price' ) ];
const cards = [ ...bike.querySelectorAll( '.bag-card' ) ];

const show = ( bag ) => {
	cards.forEach( ( card ) => ( card.hidden = card.dataset.bag !== bag ) );
	prices.forEach( ( price ) =>
		price.setAttribute(
			'aria-current',
			String( price.dataset.bag === bag )
		)
	);
};

prices.forEach( ( price ) =>
	price.addEventListener( 'click', ( event ) => {
		// A second click, or one asking for a new tab, follows the link to the product.
		if (
			event.ctrlKey ||
			event.metaKey ||
			event.shiftKey ||
			price.getAttribute( 'aria-current' ) === 'true'
		) {
			return;
		}

		event.preventDefault();
		show( price.dataset.bag );
	} )
);

// A sentence under the sizes instead of the browser's own bubble, which covers the price.
cards.forEach( ( card ) => {
	const form = card.querySelector( 'form' );
	const hint = card.querySelector( '.bag-card__hint' );

	form.noValidate = true;
	form.addEventListener( 'submit', ( event ) => {
		if ( ! form.checkValidity() ) {
			event.preventDefault();
			hint.hidden = false;
		}
	} );
	form.addEventListener( 'change', () => {
		hint.hidden = true;
	} );
} );

show( cards[ 0 ]?.dataset.bag );
