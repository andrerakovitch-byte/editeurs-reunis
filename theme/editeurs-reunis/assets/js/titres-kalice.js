/**
 * L'essai de Kalice pour les titres (inc/titres-kalice.php) : l'EB Garamond du site remplacé par la Kalice installée
 * sur l'ordinateur, le temps d'en juger. Aucun fichier de Kalice ne passe par le site : local() seulement.
 *
 * Les faces ajoutées portent le nom et les réglages de celles de l'EB Garamond du thème (400 et 600, droit et italique,
 * assets/css/36-titres-garamond.css) : déclarées après elles, elles passent en premier ; un caractère que Kalice n'a
 * pas revient de lui-même à l'EB Garamond. Le choix se garde d'une page à l'autre.
 */
( function () {
	'use strict';

	var reglages = window.erTitres || {};
	var polices = reglages.polices || {};
	var CLE = 'er-titres';
	var ID = 'er-titres-kalice';

	function lire() {
		try {
			return window.localStorage.getItem( CLE );
		} catch ( e ) {
			return null;
		}
	}

	function garder( valeur ) {
		try {
			if ( valeur ) {
				window.localStorage.setItem( CLE, valeur );
			} else {
				window.localStorage.removeItem( CLE );
			}
		} catch ( e ) {
			// Sans stockage, le choix vaut pour la page seulement.
		}
	}

	function sources( noms ) {
		return ( noms || [] ).map( function ( nom ) {
			return 'local("' + String( nom ).replace( /"/g, '' ) + '")';
		} ).join( ', ' );
	}

	function feuille() {
		var faces = [
			[ 400, 'normal', 'regulier' ],
			[ 400, 'italic', 'italique' ],
			[ 600, 'normal', 'medium' ],
			[ 600, 'italic', 'mediumItalique' ],
		];
		return faces.map( function ( f ) {
			return '@font-face{font-family:"EB Garamond";font-weight:' + f[ 0 ] + ';font-style:' + f[ 1 ] + ';src:' + sources( polices[ f[ 2 ] ] ) + ';}';
		} ).join( '\n' );
	}

	function poser() {
		if ( document.getElementById( ID ) ) {
			return;
		}
		var style = document.createElement( 'style' );
		style.id = ID;
		style.textContent = feuille();
		( document.head || document.documentElement ).appendChild( style );
	}

	function retirer() {
		var style = document.getElementById( ID );
		if ( style ) {
			style.remove();
		}
	}

	// Une police est-elle sur l'ordinateur ? Une face d'essai, chargée puis oubliée.
	function trouvee( noms ) {
		if ( ! window.FontFace || ! noms || ! noms.length ) {
			return Promise.resolve( true );
		}
		return new window.FontFace( 'er-titres-essai', sources( noms ) ).load().then(
			function () {
				return true;
			},
			function () {
				return false;
			}
		);
	}

	// Dès le chargement, avant l'affichage : le choix gardé.
	if ( 'kalice' === lire() ) {
		poser();
	}

	function brancher() {
		var groupe = document.querySelector( '#wpadminbar .er-titres' );
		if ( ! groupe ) {
			return;
		}
		var choix = groupe.querySelectorAll( '.er-titres-choix' );
		var avis = groupe.querySelector( '.er-titres-avis' );

		function montrer( police ) {
			Array.prototype.forEach.call( choix, function ( bouton ) {
				bouton.setAttribute( 'aria-pressed', bouton.getAttribute( 'data-police' ) === police ? 'true' : 'false' );
			} );
		}

		function dire( texte, detail ) {
			if ( avis ) {
				avis.textContent = texte || '';
				avis.title = detail || '';
			}
		}

		function kalice() {
			return trouvee( polices.regulier ).then( function ( latine ) {
				if ( ! latine ) {
					retirer();
					garder( null );
					montrer( 'garamond' );
					dire( reglages.absente, reglages.absenteDit );
					return;
				}
				poser();
				garder( 'kalice' );
				montrer( 'kalice' );
				return trouvee( reglages.cyrillique ).then( function ( russe ) {
					dire( russe ? '' : reglages.russe, russe ? '' : reglages.russeDit );
				} );
			} );
		}

		function garamond() {
			retirer();
			garder( null );
			montrer( 'garamond' );
			dire( '' );
		}

		Array.prototype.forEach.call( choix, function ( bouton ) {
			bouton.addEventListener( 'click', function ( evenement ) {
				evenement.preventDefault();
				evenement.stopPropagation();
				if ( 'kalice' === bouton.getAttribute( 'data-police' ) ) {
					kalice();
				} else {
					garamond();
				}
			} );
		} );

		if ( 'kalice' === lire() ) {
			kalice();
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', brancher );
	} else {
		brancher();
	}
}() );
