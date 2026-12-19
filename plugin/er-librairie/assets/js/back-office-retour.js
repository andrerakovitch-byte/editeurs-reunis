/*
 * Le bouton retour du back-office (19 déc. 2026, piste R1) : la flèche de la case qui coiffe le rail ramène à la page
 * du back-office où l'on était juste avant. Chaque onglet tient sa pile des pages vues (sessionStorage), avec leur nom
 * (la dernière étape du chemin de la barre), pour que la flèche dise où elle mène. Une page rechargée ou enregistrée
 * (l'adresse ne change que par « message=1 ») ne compte pas pour une nouvelle page ; revenir en arrière dépile.
 * Quand la page d'avant est aussi celle d'où l'on vient, le navigateur y revient lui-même : on y retrouve l'endroit
 * où l'on était dans la page.
 */
( function () {
	'use strict';

	var textes = window.erRetour || {};
	var CLE = 'er-retour-pile';
	var BRUIT = [ 'message', 'updated', 'deleted', 'trashed', 'untrashed', 'ids', 'locked', 'terminee', 'settings-updated',
		'activate', 'activated', 'deactivate', 'deactivated', '_wpnonce', '_wp_http_referer', 'er_nav' ];

	// L'adresse d'une page, sans ce qui ne la change pas (les avis après un enregistrement, les jetons).
	function nette( adresse ) {
		var u;
		try {
			u = new URL( adresse, window.location.href );
		} catch ( e ) {
			return '';
		}
		BRUIT.forEach( function ( p ) {
			u.searchParams.delete( p );
		} );
		return u.pathname + ( u.search ? u.search : '' );
	}

	function lire() {
		try {
			var pile = JSON.parse( window.sessionStorage.getItem( CLE ) || '[]' );
			return Array.isArray( pile ) ? pile : [];
		} catch ( e ) {
			return [];
		}
	}

	function ecrire( pile ) {
		try {
			window.sessionStorage.setItem( CLE, JSON.stringify( pile.slice( -30 ) ) );
		} catch ( e ) {}
	}

	var etape = document.querySelector( '#wp-admin-bar-er-chemin .er-chemin-ici' );
	var titre = ( etape ? etape.textContent : document.title.split( ' ‹ ' )[ 0 ] ).trim();
	var ici = nette( window.location.href );
	var pile = lire();
	var n = pile.length;

	if ( n && pile[ n - 1 ].u === ici ) {
		pile[ n - 1 ].t = titre;
	} else if ( n > 1 && pile[ n - 2 ].u === ici ) {
		pile.pop();
		pile[ pile.length - 1 ].t = titre;
	} else {
		pile.push( { u: ici, t: titre } );
	}
	ecrire( pile );

	var noeud = document.getElementById( 'wp-admin-bar-er-retour' );
	var lien = noeud && noeud.querySelector( 'a' );
	if ( ! lien ) {
		return;
	}
	var avant = pile.length > 1 ? pile[ pile.length - 2 ] : null;
	if ( ! avant ) {
		lien.removeAttribute( 'href' );
		lien.setAttribute( 'aria-disabled', 'true' );
		lien.setAttribute( 'title', textes.avant || '' );
		return;
	}
	var dit = avant.t && textes.vers ? textes.vers.replace( '%s', avant.t ) : ( textes.avant || '' );
	noeud.classList.remove( 'est-inactif' );
	lien.setAttribute( 'href', avant.u );
	lien.setAttribute( 'title', dit );
	var mots = lien.querySelector( '.er-retour__mots' );
	if ( mots ) {
		mots.textContent = dit;
	}
	lien.addEventListener( 'click', function ( e ) {
		if ( e.metaKey || e.ctrlKey || e.shiftKey || e.button ) {
			return;
		}
		if ( document.referrer && nette( document.referrer ) === avant.u && window.history.length > 1 ) {
			e.preventDefault();
			window.history.back();
		}
	} );
}() );
