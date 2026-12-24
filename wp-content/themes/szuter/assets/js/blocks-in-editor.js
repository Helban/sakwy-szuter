/* global szuterBlocks */
// The editor shows what the server draws; there is nothing to set in these blocks.
Object.entries( szuterBlocks ).forEach( ( [ name, title ] ) => {
	const blockName = `szuter/${ name }`;

	wp.blocks.registerBlockType( blockName, {
		apiVersion: 3,
		title,
		category: 'theme',
		edit: ( { context } ) =>
			wp.element.createElement(
				'div',
				wp.blockEditor.useBlockProps(),
				wp.element.createElement( wp.serverSideRender, {
					block: blockName,
					urlQueryArgs: { post_id: context?.postId },
					EmptyResponsePlaceholder: () => title,
				} )
			),
	} );
} );
