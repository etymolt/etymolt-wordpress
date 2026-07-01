/**
 * Etymolt Brand Check — Gutenberg block (editor script).
 *
 * Plain ES5 using globals from wp-* handles that are automatically enqueued
 * by register_block_type when block.json declares "editorScript".
 *
 * No npm build required. All rendering on the frontend and in the editor
 * preview is server-side via the PHP render_callback, so the block's save
 * function returns null (dynamic block).
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element || ! wp.i18n ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var ServerSideRender = ( wp.serverSideRender && wp.serverSideRender.default ) || wp.serverSideRender;
	var InspectorControls = wp.blockEditor && wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor && wp.blockEditor.useBlockProps ? wp.blockEditor.useBlockProps : function () {
		return {};
	};

	var PanelBody = wp.components && wp.components.PanelBody;
	var TextControl = wp.components && wp.components.TextControl;
	var Placeholder = wp.components && wp.components.Placeholder;

	registerBlockType( 'etymolt/brand-check', {
		edit: function ( props ) {
			var attributes = props.attributes || {};
			var setAttributes = props.setAttributes;

			var blockProps = useBlockProps();

			var inspector = InspectorControls
				? el(
					InspectorControls,
					{ key: 'inspector' },
					PanelBody
						? el(
							PanelBody,
							{ title: __( 'Brand Check', 'etymolt-brand-check' ), initialOpen: true },
							TextControl
								? el( TextControl, {
									label: __( 'Name (required)', 'etymolt-brand-check' ),
									value: attributes.name || '',
									onChange: function ( v ) {
										setAttributes( { name: v } );
									},
								} )
								: null,
							TextControl
								? el( TextControl, {
									label: __( 'Goods / services (optional)', 'etymolt-brand-check' ),
									value: attributes.goods || '',
									onChange: function ( v ) {
										setAttributes( { goods: v } );
									},
								} )
								: null,
							TextControl
								? el( TextControl, {
									label: __( 'Nice classes (optional, comma-separated)', 'etymolt-brand-check' ),
									value: attributes.classes || '',
									help: __( 'e.g. 9, 42', 'etymolt-brand-check' ),
									onChange: function ( v ) {
										setAttributes( { classes: v } );
									},
								} )
								: null
						)
						: null
				)
				: null;

			var body;
			if ( ! attributes.name ) {
				body = Placeholder
					? el(
						Placeholder,
						{
							key: 'placeholder',
							label: __( 'Etymolt Brand Check', 'etymolt-brand-check' ),
							instructions: __(
								'Enter a name in the block settings to fetch a signed verdict.',
								'etymolt-brand-check'
							),
						}
					)
					: el( 'p', { key: 'placeholder' }, __( 'Enter a name in the sidebar to preview the verdict.', 'etymolt-brand-check' ) );
			} else if ( ServerSideRender ) {
				body = el( ServerSideRender, {
					key: 'ssr',
					block: 'etymolt/brand-check',
					attributes: {
						name: attributes.name || '',
						goods: attributes.goods || '',
						classes: attributes.classes || '',
					},
				} );
			} else {
				body = el(
					'p',
					{ key: 'fallback' },
					__( 'Preview requires the WordPress ServerSideRender component.', 'etymolt-brand-check' )
				);
			}

			return el( 'div', blockProps, inspector, body );
		},

		// Dynamic block: render is entirely server-side via render_callback.
		save: function () {
			return null;
		},
	} );
} )( window.wp );
