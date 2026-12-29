/**
 * L'essai de Kalice pour les titres (inc/titres-kalice.php) : l'EB Garamond du site remplacé par la Kalice installée
 * sur l'ordinateur, le temps d'en juger. Aucun fichier de Kalice ne passe par le site : local() seulement.
 *
 * Les faces ajoutées portent le nom et les réglages de celles de l'EB Garamond du thème (400 et 600, droit et italique,
 * assets/css/36-titres-garamond.css) : déclarées après elles, elles passent en premier ; un caractère que Kalice n'a
 * pas revient de lui-même à l'EB Garamond.
 *
 * Pour trouver Kalice sous son nom exact, le module lit la liste des polices de l'ordinateur (queryLocalFonts, dans
 * Chrome ; le navigateur demande la permission une fois) : seulement les noms, jamais les fichiers. Sans elle
 * (permission refusée, autre navigateur), il essaie les noms probables. Les noms trouvés se gardent, avec le choix,
 * d'une page à l'autre.
 */
( function () {
	'use strict';

	var reglages = window.erTitres || {};
	var CLE = 'er-titres';
	var CLE_NOMS = 'er-titres-noms';
	var ID = 'er-titres-kalice';
	var motif = new RegExp( reglages.famille || '^kalice', 'i' );
	// Chaque face : son poids, son style, sa clé, le style de Kalice qui la remplace, et à défaut, dans l'ordre.
	var FACES = [
		[ 400, 'normal', 'regulier', 'regular', [] ],
		[ 400, 'italic', 'italique', 'italic', [ 'regulier' ] ],
		[ 600, 'normal', 'medium', 'medium', [ 'regulier' ] ],
		[ 600, 'italic', 'mediumItalique', 'mediumitalic', [ 'italique', 'regulier' ] ],
	];

	function lire( cle ) {
		try {
			return window.localStorage.getItem( cle );
		} catch ( e ) {
			return null;
		}
	}

	function garder( cle, valeur ) {
		try {
			if ( null === valeur ) {
				window.localStorage.removeItem( cle );
			} else {
				window.localStorage.setItem( cle, valeur );
			}
		} catch ( e ) {
			// Sans stockage, le choix vaut pour la page seulement.
		}
	}

	function nomsGardes() {
		try {
			return JSON.parse( lire( CLE_NOMS ) || 'null' );
		} catch ( e ) {
			return null;
		}
	}

	function sources( noms ) {
		return ( noms || [] ).filter( Boolean ).map( function ( nom ) {
			return 'local("' + String( nom ).replace( /"/g, '' ) + '")';
		} ).join( ', ' );
	}

	function liste( noms, face ) {
		var cles = [ face[ 2 ] ].concat( face[ 4 ] );
		for ( var i = 0; i < cles.length; i++ ) {
			if ( noms[ cles[ i ] ] && noms[ cles[ i ] ].length ) {
				return noms[ cles[ i ] ];
			}
		}
		return [];
	}

	function poser( noms ) {
		retirer();
		var style = document.createElement( 'style' );
		style.id = ID;
		style.textContent = FACES.map( function ( face ) {
			return '@font-face{font-family:"EB Garamond";font-weight:' + face[ 0 ] + ';font-style:' + face[ 1 ] + ';src:' + sources( liste( noms, face ) ) + ';}';
		} ).join( '\n' );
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
			return Promise.resolve( false );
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

	function norme( style ) {
		return String( style || '' ).toLowerCase().replace( /[\s_-]+/g, '' );
	}

	// Les polices Kalice de l'ordinateur (le mot dans la famille ou dans le nom), rangées par face : la version
	// cyrillique d'abord (elle a aussi le latin).
	function inventaire( fontes ) {
		var kalice = fontes.filter( function ( f ) {
			return motif.test( f.family || '' ) || motif.test( f.fullName || '' ) || motif.test( f.postscriptName || '' );
		} );
		if ( ! kalice.length ) {
			return null;
		}
		var cyrilliques = kalice.filter( function ( f ) {
			return /cyril/i.test( f.family );
		} );
		var rangees = cyrilliques.concat( kalice.filter( function ( f ) {
			return ! /cyril/i.test( f.family );
		} ) );
		var noms = { cyrillique: cyrilliques.length > 0 };
		FACES.forEach( function ( face ) {
			noms[ face[ 2 ] ] = [];
			rangees.forEach( function ( f ) {
				if ( norme( f.style ) === face[ 3 ] ) {
					noms[ face[ 2 ] ].push( f.postscriptName, f.fullName );
				}
			} );
		} );
		if ( ! noms.regulier.length ) {
			noms.regulier = [ rangees[ 0 ].postscriptName, rangees[ 0 ].fullName ];
		}
		return noms;
	}

	// Dans Chrome : la liste des polices. À appeler dans le clic (la permission le demande).
	function chercher() {
		if ( ! window.queryLocalFonts ) {
			return Promise.resolve( { etat: 'sans' } );
		}
		var demande;
		try {
			demande = window.queryLocalFonts();
		} catch ( e ) {
			return Promise.resolve( { etat: 'refus' } );
		}
		return demande.then(
			function ( fontes ) {
				// Permission refusée, Chrome rend une liste vide : un ordinateur a toujours des polices.
				if ( ! fontes || ! fontes.length ) {
					return { etat: 'refus' };
				}
				var noms = inventaire( fontes );
				return noms ? { etat: 'trouvee', noms: noms } : { etat: 'absente', total: fontes.length };
			},
			function () {
				return { etat: 'refus' };
			}
		);
	}

	// Sans la liste : les noms probables (les fontes d'essai, puis celles de la licence).
	function deviner() {
		var probables = reglages.polices || {};
		return trouvee( probables.regulier ).then( function ( latine ) {
			if ( ! latine ) {
				return null;
			}
			return trouvee( reglages.cyrillique ).then( function ( russe ) {
				return {
					regulier: probables.regulier,
					italique: probables.italique,
					medium: probables.medium,
					mediumItalique: probables.mediumItalique,
					cyrillique: russe,
				};
			} );
		} );
	}

	function safari() {
		var ua = window.navigator.userAgent || '';
		return /safari/i.test( ua ) && ! /chrome|chromium|crios|android|edg|firefox|fxios/i.test( ua );
	}

	// Dès le chargement, avant l'affichage : le choix gardé, avec les noms trouvés.
	if ( 'kalice' === lire( CLE ) ) {
		poser( nomsGardes() || reglages.polices || {} );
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

		function dire( texte ) {
			if ( avis ) {
				avis.textContent = texte || '';
			}
		}

		function appliquer( noms ) {
			poser( noms );
			garder( CLE, 'kalice' );
			garder( CLE_NOMS, JSON.stringify( noms ) );
			montrer( 'kalice' );
			dire( noms.cyrillique ? '' : reglages.russe );
		}

		// Ce qui manque : Chrome (Safari ou un navigateur sans la liste), la permission, ou la police (parmi tant d'autres).
		function renoncer( etat, total ) {
			retirer();
			garder( CLE, null );
			garder( CLE_NOMS, null );
			montrer( 'garamond' );
			if ( safari() ) {
				dire( reglages.safari );
			} else if ( 'sans' === etat ) {
				dire( reglages.sansListe );
			} else if ( 'refus' === etat ) {
				dire( reglages.refus );
			} else if ( total ) {
				dire( String( reglages.absenteParmi || reglages.absente ).replace( '%d', String( total ) ) );
			} else {
				dire( reglages.absente );
			}
		}

		function kalice() {
			// queryLocalFonts tout de suite, pendant le clic ; les noms probables ensuite, si la liste n'a rien donné.
			return chercher().then( function ( reponse ) {
				if ( 'trouvee' === reponse.etat ) {
					appliquer( reponse.noms );
					return;
				}
				return deviner().then( function ( noms ) {
					if ( noms ) {
						appliquer( noms );
					} else {
						renoncer( reponse.etat, reponse.total );
					}
				} );
			} );
		}

		function garamond() {
			retirer();
			garder( CLE, null );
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

		// Le choix gardé : la police est-elle toujours là ?
		if ( 'kalice' === lire( CLE ) ) {
			var gardes = nomsGardes() || reglages.polices || {};
			montrer( 'kalice' );
			trouvee( gardes.regulier ).then( function ( toujours ) {
				if ( toujours ) {
					dire( false === gardes.cyrillique ? reglages.russe : '' );
				} else {
					renoncer( 'absente' );
				}
			} );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', brancher );
	} else {
		brancher();
	}
}() );
