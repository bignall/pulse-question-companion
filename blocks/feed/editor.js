/**
 * The Pulse Question feed block in the editor: a preview rendered by the server, and settings.
 * Plain JavaScript using WordPress's globals, so there's nothing to build.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl, ToggleControl } = wp.components;
	const { __ } = wp.i18n;
	const ServerSideRender = wp.serverSideRender;
	const choices = window.pqcFeedChoices || { sites: [], categories: [] };
	const any = ( label ) => [ { value: '', label } ];

	registerBlockType( 'pulse-question-companion/feed', {
		edit( { attributes, setAttributes } ) {
			const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Questions', 'pulse-question-companion' ) },
						el( RangeControl, { label: __( 'How many', 'pulse-question-companion' ), min: 1, max: 50, value: attributes.count, onChange: set( 'count' ) } ),
						el( SelectControl, {
							label: __( 'From', 'pulse-question-companion' ),
							value: attributes.site,
							options: any( __( 'All connected sites', 'pulse-question-companion' ) ).concat( choices.sites ),
							onChange: set( 'site' ),
						} ),
						el( SelectControl, {
							label: __( 'Category', 'pulse-question-companion' ),
							value: attributes.category,
							options: any( __( 'Any category', 'pulse-question-companion' ) ).concat( choices.categories ),
							onChange: set( 'category' ),
						} ),
						el( ToggleControl, { label: __( 'Show images', 'pulse-question-companion' ), checked: attributes.images, onChange: set( 'images' ) } ),
						el( ToggleControl, { label: __( 'Show the short text', 'pulse-question-companion' ), checked: attributes.text, onChange: set( 'text' ) } ),
						el( ToggleControl, { label: __( 'Open links in a new tab', 'pulse-question-companion' ), checked: attributes.newTab, onChange: set( 'newTab' ) } )
					)
				),
				el( 'div', useBlockProps(), el( ServerSideRender, { block: 'pulse-question-companion/feed', attributes } ) )
			);
		},
		save: () => null,
	} );
} )( window.wp );
