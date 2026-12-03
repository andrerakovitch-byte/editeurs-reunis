/**
 * La page « Nos podcasts » (inc/page-podcasts.php) : le pré-choix sans recharger la page. Une pochette choisie montre
 * sa partie dessous et cache les autres ; l'adresse garde le choix (#serie-…, #conferences), pour revenir au même
 * endroit ou le partager. « Les conférences plus anciennes » montre le reste de la liste. Sans ce script, tout est
 * affiché et les pochettes mènent à leur partie.
 */
( function () {
	'use strict';

	var page = document.querySelector( '.er-pc' );
	if ( ! page ) {
		return;
	}
	var choix = Array.prototype.slice.call( page.querySelectorAll( '.er-pc-choix' ) );
	var volets = Array.prototype.slice.call( page.querySelectorAll( '.er-pc-volet' ) );
	if ( ! choix.length || ! volets.length ) {
		return;
	}
	var reduit = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	function lienDe( c ) {
		return c.querySelector( '.er-pc-choix-lien' );
	}

	function choisir( id, defiler ) {
		var volet = document.getElementById( id );
		if ( ! volet || volets.indexOf( volet ) < 0 ) {
			return false;
		}
		choix.forEach( function ( c ) {
			var lien = lienDe( c );
			var oui = lien.getAttribute( 'aria-controls' ) === id;
			c.classList.toggle( 'est-choisi', oui );
			if ( oui ) {
				lien.setAttribute( 'aria-current', 'true' );
			} else {
				lien.removeAttribute( 'aria-current' );
			}
		} );
		volets.forEach( function ( v ) {
			v.classList.toggle( 'est-choisi', v === volet );
		} );
		if ( defiler ) {
			// Ce qu'on a choisi est juste sous les pochettes : on n'y descend que s'il est hors de l'écran.
			var haut = volet.getBoundingClientRect().top;
			if ( haut > window.innerHeight * 0.85 ) {
				volet.scrollIntoView( { behavior: reduit.matches ? 'auto' : 'smooth', block: 'start' } );
			}
		}
		return true;
	}

	page.classList.add( 'er-pc-js' );
	var depart = window.location.hash ? decodeURIComponent( window.location.hash.slice( 1 ) ) : '';
	if ( ! depart || ! choisir( depart, false ) ) {
		choisir( lienDe( choix[ 0 ] ).getAttribute( 'aria-controls' ), false );
	} else {
		// Arrivé par une adresse qui nomme une partie : le navigateur l'a fait défiler avant qu'on la montre.
		window.requestAnimationFrame( function () {
			window.scrollTo( 0, 0 );
		} );
	}

	choix.forEach( function ( c, i ) {
		var lien = lienDe( c );
		lien.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			var id = lien.getAttribute( 'aria-controls' );
			choisir( id, true );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + id );
			}
		} );
		// Les flèches passent d'une pochette à l'autre.
		lien.addEventListener( 'keydown', function ( e ) {
			var j = 'ArrowRight' === e.key ? i + 1 : ( 'ArrowLeft' === e.key ? i - 1 : -1 );
			if ( j < 0 || j >= choix.length ) {
				return;
			}
			e.preventDefault();
			lienDe( choix[ j ] ).focus();
		} );
	} );

	window.addEventListener( 'hashchange', function () {
		choisir( decodeURIComponent( window.location.hash.slice( 1 ) ), false );
	} );

	page.querySelectorAll( '.er-pc-tout-bouton' ).forEach( function ( bouton ) {
		var liste = document.getElementById( bouton.getAttribute( 'aria-controls' ) );
		if ( ! liste ) {
			return;
		}
		bouton.hidden = false;
		bouton.addEventListener( 'click', function () {
			var premiere = liste.querySelector( '.est-en-reserve' );
			liste.querySelectorAll( '.est-en-reserve' ).forEach( function ( li ) {
				li.classList.remove( 'est-en-reserve' );
			} );
			bouton.setAttribute( 'aria-expanded', 'true' );
			bouton.hidden = true;
			var lien = premiere && premiere.querySelector( '.er-pc-ligne-titre a' );
			if ( lien ) {
				lien.focus();
			}
		} );
	} );
}() );
