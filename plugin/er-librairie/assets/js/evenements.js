/**
 * Les événements au back-office : la liste (le cycle choisi relance la recherche) et le pas à pas (les champs qui
 * dépendent d'un choix, les intervenants en étiquettes, l'image prise dans la médiathèque).
 */
( function () {
	'use strict';

	// La liste : choisir un cycle relance la recherche.
	document.querySelectorAll( '[data-er-envoyer]' ).forEach( function ( champ ) {
		champ.addEventListener( 'change', function () {
			if ( champ.form ) {
				champ.form.submit();
			}
		} );
	} );

	var formulaire = document.querySelector( '.er-ann__formulaire' );
	if ( ! formulaire ) {
		return;
	}

	// Les champs qui dépendent d'un choix : data-er-si="inscription=gratuite inscription=billetterie".
	var conditionnels = formulaire.querySelectorAll( '[data-er-si]' );
	function montrer() {
		conditionnels.forEach( function ( bloc ) {
			var visible = bloc.getAttribute( 'data-er-si' ).split( ' ' ).some( function ( condition ) {
				var parties = condition.split( '=' );
				var coche = formulaire.querySelector( 'input[name="' + parties[ 0 ] + '"]:checked' );
				return coche && coche.value === parties[ 1 ];
			} );
			bloc.hidden = ! visible;
		} );
	}
	formulaire.addEventListener( 'change', function ( e ) {
		if ( e.target.type === 'radio' ) {
			montrer();
		}
	} );
	montrer();

	// Les intervenants en étiquettes : le champ garde les noms séparés par des virgules (sans JavaScript aussi).
	formulaire.querySelectorAll( '[data-er-jetons]' ).forEach( function ( source ) {
		var boite = document.createElement( 'div' );
		var saisie = document.createElement( 'input' );
		boite.className = 'er-jetons';
		saisie.type = 'text';
		saisie.className = 'er-jetons__saisie';
		saisie.setAttribute( 'list', source.getAttribute( 'list' ) || '' );
		saisie.setAttribute( 'autocomplete', 'off' );
		saisie.setAttribute( 'aria-label', source.labels && source.labels[ 0 ] ? source.labels[ 0 ].textContent : '' );
		saisie.id = source.id;
		source.removeAttribute( 'id' );
		source.type = 'hidden';
		source.parentNode.insertBefore( boite, source.nextSibling );

		function noms() {
			return source.value.split( ',' ).map( function ( n ) {
				return n.trim();
			} ).filter( Boolean );
		}
		function dessiner() {
			boite.textContent = '';
			noms().forEach( function ( nom, i ) {
				var jeton = document.createElement( 'span' );
				var retirer = document.createElement( 'button' );
				jeton.className = 'er-jetons__jeton';
				jeton.textContent = nom;
				if ( /[\u0400-\u04FF]/.test( nom ) ) {
					jeton.lang = 'ru';
				}
				retirer.type = 'button';
				retirer.textContent = '×';
				retirer.setAttribute( 'aria-label', 'Retirer ' + nom );
				retirer.addEventListener( 'click', function () {
					var liste = noms();
					liste.splice( i, 1 );
					source.value = liste.join( ', ' );
					dessiner();
					saisie.focus();
				} );
				jeton.appendChild( retirer );
				boite.appendChild( jeton );
			} );
			boite.appendChild( saisie );
		}
		function ajouter() {
			var nom = saisie.value.replace( /[,;]/g, ' ' ).replace( /\s+/g, ' ' ).trim();
			if ( nom && noms().map( function ( n ) {
				return n.toLowerCase();
			} ).indexOf( nom.toLowerCase() ) < 0 ) {
				source.value = noms().concat( [ nom ] ).join( ', ' );
			}
			saisie.value = '';
			dessiner();
			saisie.focus();
		}
		saisie.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' || e.key === ',' || e.key === ';' ) {
				e.preventDefault();
				ajouter();
			} else if ( e.key === 'Backspace' && ! saisie.value && noms().length ) {
				var liste = noms();
				liste.pop();
				source.value = liste.join( ', ' );
				dessiner();
				saisie.focus();
			}
		} );
		// Un nom choisi dans les suggestions s'ajoute tout de suite.
		saisie.addEventListener( 'input', function ( e ) {
			if ( e.inputType === 'insertReplacementText' || ! e.inputType ) {
				ajouter();
			}
		} );
		boite.addEventListener( 'click', function ( e ) {
			if ( e.target === boite ) {
				saisie.focus();
			}
		} );
		// Un nom tapé sans Entrée n'est pas perdu.
		formulaire.addEventListener( 'submit', function () {
			if ( saisie.value.trim() ) {
				ajouter();
			}
		} );
		dessiner();
	} );

	// L'image, prise dans la médiathèque.
	var image = formulaire.querySelector( '[data-er-image]' );
	if ( image && window.wp && window.wp.media ) {
		var champ = image.querySelector( 'input[name="image"]' );
		var vue = image.querySelector( '[data-er-image-vue]' );
		var choisir = image.querySelector( '[data-er-image-choisir]' );
		var retirer = image.querySelector( '[data-er-image-retirer]' );
		var cadre = null;
		choisir.addEventListener( 'click', function () {
			if ( ! cadre ) {
				cadre = window.wp.media( {
					title: choisir.textContent,
					library: { type: 'image' },
					multiple: false,
				} );
				cadre.on( 'select', function () {
					var piece = cadre.state().get( 'selection' ).first().toJSON();
					var taille = piece.sizes && ( piece.sizes.medium || piece.sizes.full );
					var img = document.createElement( 'img' );
					img.src = taille ? taille.url : piece.url;
					img.alt = '';
					vue.textContent = '';
					vue.appendChild( img );
					champ.value = piece.id;
					retirer.hidden = false;
					choisir.textContent = 'Changer d’image';
				} );
			}
			cadre.open();
		} );
		retirer.addEventListener( 'click', function () {
			champ.value = '0';
			vue.textContent = '';
			retirer.hidden = true;
			choisir.textContent = 'Choisir une image';
		} );
	}
}() );
