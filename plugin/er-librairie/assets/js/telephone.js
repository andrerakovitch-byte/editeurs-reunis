/**
 * Le back-office au téléphone (inc/back-office/telephone.php) : le menu qui s'ouvre depuis la gauche, la feuille
 * « Ajouter », la loupe de la barre, l'objectif et BerdIAev dans la barre du bas. L'objectif et BerdIAev passent par
 * window.erIA (assets/js/assistant.js) : joindre une photo, ouvrir l'assistant.
 */
( function () {
	'use strict';

	var racine = document.documentElement;
	var tiroir = document.getElementById( 'er-tiroir' );
	var feuille = document.getElementById( 'er-ajouter' );
	var burger = document.querySelector( '#wp-admin-bar-er-menu-mobile > .ab-item' );
	var loupe = document.querySelector( '#wp-admin-bar-er-loupe > .ab-item' );
	var bouton = document.querySelector( '[data-er-ouvre="er-ajouter"]' );
	var ouvert = null;
	var declencheur = null;

	/* Un calque (le menu, la feuille) : ouvert, il retient le défilement de la page ; Échap le referme. */
	function ouvrir( calque, depuis ) {
		if ( ouvert ) {
			fermer( true );
		}
		fermerRecherche();
		calque.hidden = false;
		racine.classList.add( 'er-calque' );
		ouvert = calque;
		declencheur = depuis || null;
		if ( depuis ) {
			depuis.setAttribute( 'aria-expanded', 'true' );
		}
		var boite = calque.querySelector( '[tabindex="-1"]' );
		if ( boite ) {
			boite.focus( { preventScroll: true } );
		}
	}

	function fermer( sansFocus ) {
		if ( ! ouvert ) {
			return;
		}
		ouvert.hidden = true;
		racine.classList.remove( 'er-calque' );
		if ( declencheur ) {
			declencheur.setAttribute( 'aria-expanded', 'false' );
			if ( ! sansFocus ) {
				declencheur.focus( { preventScroll: true } );
			}
		}
		ouvert = null;
		declencheur = null;
	}

	[ tiroir, feuille ].forEach( function ( calque ) {
		if ( ! calque ) {
			return;
		}
		calque.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-er-fermer]' ) ) {
				fermer();
			}
		} );
	} );

	if ( tiroir && burger ) {
		burger.setAttribute( 'role', 'button' );
		burger.setAttribute( 'aria-expanded', 'false' );
		burger.setAttribute( 'aria-controls', 'er-tiroir' );
		burger.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			ouvrir( tiroir, burger );
		} );
		// Un espace se déplie sur ses pages ; un seul à la fois.
		tiroir.addEventListener( 'click', function ( e ) {
			var deplier = e.target.closest( '.er-tiroir__deplier' );
			if ( ! deplier ) {
				return;
			}
			var oui = 'true' !== deplier.getAttribute( 'aria-expanded' );
			Array.prototype.forEach.call( tiroir.querySelectorAll( '.er-tiroir__deplier' ), function ( autre ) {
				var pages = document.getElementById( autre.getAttribute( 'aria-controls' ) );
				var celui = autre === deplier && oui;
				autre.setAttribute( 'aria-expanded', celui ? 'true' : 'false' );
				autre.closest( '.er-tiroir__espace' ).classList.toggle( 'est-ouvert', celui );
				if ( pages ) {
					pages.hidden = ! celui;
				}
			} );
		} );
	}

	if ( feuille && bouton ) {
		bouton.addEventListener( 'click', function () {
			if ( ouvert === feuille ) {
				fermer();
			} else {
				ouvrir( feuille, bouton );
			}
		} );
	}

	/* La loupe : la recherche de la barre, déroulée sous elle. */
	var champ = document.getElementById( 'er-chercher-champ' );
	function fermerRecherche() {
		if ( ! racine.classList.contains( 'er-cherche' ) ) {
			return;
		}
		racine.classList.remove( 'er-cherche' );
		if ( loupe ) {
			loupe.setAttribute( 'aria-expanded', 'false' );
		}
		if ( champ ) {
			champ.blur();
		}
	}
	if ( loupe && champ ) {
		loupe.setAttribute( 'role', 'button' );
		loupe.setAttribute( 'aria-expanded', 'false' );
		loupe.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			if ( racine.classList.contains( 'er-cherche' ) ) {
				fermerRecherche();
				return;
			}
			fermer( true );
			racine.classList.add( 'er-cherche' );
			loupe.setAttribute( 'aria-expanded', 'true' );
			champ.focus();
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( racine.classList.contains( 'er-cherche' ) && ! e.target.closest( '#wp-admin-bar-er-chercher, #wp-admin-bar-er-loupe' ) ) {
				fermerRecherche();
			}
		} );
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		if ( ouvert ) {
			fermer();
		} else if ( racine.classList.contains( 'er-cherche' ) && champ && '' === champ.value ) {
			fermerRecherche();
			if ( loupe ) {
				loupe.focus();
			}
		}
	} );

	/* L'objectif : la photo part chez BerdIAev, qui la lit. Sans l'assistant sur la page, on va à l'accueil. */
	var photo = document.querySelector( '.er-bas__photo' );
	if ( photo ) {
		photo.addEventListener( 'change', function () {
			var fichiers = Array.prototype.slice.call( photo.files || [] );
			photo.value = '';
			if ( fichiers.length && window.erIA && window.erIA.joindre ) {
				window.erIA.joindre( fichiers );
			}
		} );
	}

	/* BerdIAev : son panneau (ou, à l'accueil et sur une conversation, sa boîte). */
	var ia = document.querySelector( '[data-er-ia]' );
	if ( ia ) {
		ia.addEventListener( 'click', function () {
			fermer( true );
			fermerRecherche();
			if ( window.erIA && window.erIA.basculer ) {
				window.erIA.basculer();
			}
		} );
	}

	// Un grand écran (le téléphone tourné, la fenêtre élargie) referme tout.
	if ( window.matchMedia ) {
		window.matchMedia( '(min-width: 783px)' ).addEventListener( 'change', function ( m ) {
			if ( m.matches ) {
				fermer( true );
				fermerRecherche();
			}
		} );
	}
}() );
