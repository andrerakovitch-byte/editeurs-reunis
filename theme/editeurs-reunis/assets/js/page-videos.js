/**
 * La page « Nos vidéos » (inc/page-videos.php) : au survol d'un Reel (à la souris), sa vidéo se lance sans le son,
 * par-dessus l'affiche, et s'arrête quand on le quitte ; elle n'est chargée qu'à ce moment, et rien ne se lance quand on
 * a demandé moins d'animations. « Voir les … » montre le reste d'une liste : sans ce script, tout est déjà affiché.
 */
( function () {
	'use strict';

	var page = document.querySelector( '.er-page-videos' );
	if ( ! page ) {
		return;
	}
	var reduit = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var souris = window.matchMedia( '(hover: hover) and (pointer: fine)' );

	page.querySelectorAll( '.er-pv-debout' ).forEach( function ( carte ) {
		var video = carte.querySelector( '.er-pv-apercu' );
		if ( ! video ) {
			return;
		}
		video.muted = true;
		carte.addEventListener( 'mouseenter', function () {
			if ( reduit.matches || ! souris.matches ) {
				return;
			}
			if ( ! video.getAttribute( 'src' ) ) {
				video.setAttribute( 'src', video.getAttribute( 'data-src' ) );
			}
			var promesse = video.play();
			if ( promesse && promesse.then ) {
				promesse.then( function () {
					video.classList.add( 'est-en-cours' );
				} ).catch( function () {} );
			} else {
				video.classList.add( 'est-en-cours' );
			}
		} );
		carte.addEventListener( 'mouseleave', function () {
			video.classList.remove( 'est-en-cours' );
			if ( video.getAttribute( 'src' ) ) {
				video.pause();
			}
		} );
	} );

	page.querySelectorAll( '.er-pv-tout-bouton' ).forEach( function ( bouton ) {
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
			// Le focus sur la première carte qu'on vient de montrer, pour qui navigue au clavier.
			var lien = premiere && premiere.querySelector( 'a' );
			if ( lien ) {
				lien.focus( { preventScroll: true } );
			}
		} );
	} );

	page.classList.add( 'er-pv-js' );
} )();
