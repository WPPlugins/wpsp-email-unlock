/* global wp */
( function ( wp ) {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { InnerBlocks, useBlockProps } = wp.blockEditor;
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;

	registerBlockType( 'wpsp-email-unlock/locker', {
		edit: function () {
			const blockProps = useBlockProps( { className: 'wpsp-email-unlock-editor' } );

			return el(
				'div',
				blockProps,
				el(
					'p',
					{ className: 'wpsp-email-unlock-editor__label' },
					__( 'Locked content — visitors enter their email to see what is inside.', 'wpsp-email-unlock' )
				),
				el( InnerBlocks )
			);
		},
		save: function () {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp );
