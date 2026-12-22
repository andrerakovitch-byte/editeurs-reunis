/**
 * La fiche d'un livre dans le back-office (17 déc. 2026) : la couverture se choisit dans la médiathèque, les zones de
 * texte grandissent avec ce qu'on y tape, et Ctrl+S (ou ⌘S) enregistre.
 */
( function ( $ ) {
	'use strict';
	$( function () {
		var fiche = $( 'form.er-fiche' );
		if ( ! fiche.length ) {
			return;
		}

		// La couverture.
		var cadre = null;
		fiche.on( 'click', '.er-fiche__changer, .er-fiche__couverture', function ( e ) {
			e.preventDefault();
			if ( ! cadre ) {
				cadre = wp.media( { title: 'La couverture', button: { text: 'Prendre cette image' }, library: { type: 'image' }, multiple: false } );
				cadre.on( 'select', function () {
					var image = cadre.state().get( 'selection' ).first().toJSON();
					var taille = ( image.sizes && ( image.sizes.large || image.sizes.medium_large || image.sizes.full ) ) || image;
					fiche.find( 'input[name="couverture"]' ).val( image.id );
					fiche.find( '.er-fiche__couverture' ).empty().append( $( '<img alt="">' ).attr( 'src', taille.url ) );
					fiche.find( '.er-fiche__changer' ).text( 'Changer la couverture' );
				} );
			}
			cadre.open();
		} );

		// Les zones de texte à leur hauteur.
		var ajuster = function () {
			this.style.height = 'auto';
			this.style.height = this.scrollHeight + 2 + 'px';
		};
		fiche.find( 'textarea' ).not( '.wp-editor-area' ).each( ajuster ).on( 'input', ajuster );

		// Un stock compté décide de la disponibilité.
		var stock = fiche.find( 'input[name="stock"]' );
		var dispo = fiche.find( 'select[name="disponibilite"]' );
		stock.on( 'input', function () {
			dispo.prop( 'disabled', '' !== stock.val() );
		} );

		// Détacher une édition de son œuvre : on demande d'abord (fiche-oeuvre.php).
		fiche.on( 'click', 'button[data-confirmer]', function ( e ) {
			if ( ! window.confirm( $( this ).data( 'confirmer' ) ) ) {
				e.preventDefault();
			}
		} );

		// Ctrl+S, ⌘S.
		$( document ).on( 'keydown', function ( e ) {
			if ( ( e.ctrlKey || e.metaKey ) && 's' === String( e.key ).toLowerCase() ) {
				e.preventDefault();
				if ( window.tinymce ) {
					window.tinymce.triggerSave();
				}
				fiche.trigger( 'submit' );
			}
		} );
	} );
} )( jQuery );
