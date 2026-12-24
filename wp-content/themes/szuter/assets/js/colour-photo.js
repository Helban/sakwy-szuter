// WooCommerce changes the photo only when every choice is made. Colour is what the photo shows, so
// it changes at once; the size can wait.
const gallery = document.querySelector( '.wc-block-product-gallery' );

document
	.querySelectorAll( '[id^="attribute_pa_kolor-"]' )
	.forEach( ( colour ) =>
		colour.addEventListener( 'click', () => {
			const name = `kolor ${ colour.getAttribute( 'aria-label' ) }`;
			const photo = [
				...( gallery?.querySelectorAll(
					'.wc-block-product-gallery-thumbnails img'
				) ?? [] ),
			].find( ( image ) => image.alt.endsWith( name ) );

			photo?.click();
		} )
	);
