/**
 * L'accueil, les vidéos qui défilent de côté (inc/videos-defile.php) : les deux flèches avancent ou reculent d'une
 * vidéo, et le trait en bas dit la part qu'on voit et où l'on en est. Au survol d'un Reel (à la souris), sa vidéo se
 * lance sans le son, par-dessus l'affiche, et s'arrête quand on le quitte ; elle n'est chargée qu'à ce moment. Rien ne se
 * lance quand on a demandé moins d'animations. Sans ce script, la ligne défile au doigt, au pavé ou au clavier.
 */
( function () {
	'use strict';

	var reduit = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var souris = window.matchMedia( '(hover: hover) and (pointer: fine)' );

	document.querySelectorAll( '.er-videos-defile' ).forEach( function ( module ) {
		var piste = module.querySelector( '.er-vd-piste' );
		var fleches = module.querySelectorAll( '.er-vd-fleche' );
		if ( ! piste || 2 !== fleches.length ) {
			return;
		}

		// D'une vidéo (la largeur de la première et l'écart).
		function pas() {
			var carte = piste.querySelector( '.er-vd-carte' );
			var ecart = parseFloat( window.getComputedStyle( piste ).columnGap ) || 0;
			return carte ? carte.getBoundingClientRect().width + ecart : piste.clientWidth * 0.8;
		}

		var attente = 0;
		function maj() {
			attente = 0;
			var max = piste.scrollWidth - piste.clientWidth;
			var x = Math.max( 0, Math.min( piste.scrollLeft, max ) );
			var vu = piste.scrollWidth > 0 ? Math.min( 1, piste.clientWidth / piste.scrollWidth ) : 1;
			var ou = max > 0 ? x / max : 0;
			module.style.setProperty( '--er-vd-w', ( vu * 100 ).toFixed( 3 ) + '%' );
			module.style.setProperty( '--er-vd-x', ( ou * ( 1 - vu ) * 100 ).toFixed( 3 ) + '%' );
			fleches[ 0 ].disabled = max <= 0 || x <= 2;
			fleches[ 1 ].disabled = max <= 0 || x >= max - 2;
			module.classList.toggle( 'est-court', max <= 0 );
		}
		function plusTard() {
			if ( ! attente ) {
				attente = window.requestAnimationFrame( maj );
			}
		}

		fleches.forEach( function ( fleche ) {
			fleche.hidden = false;
			fleche.addEventListener( 'click', function () {
				piste.scrollBy( {
					left: Number( fleche.getAttribute( 'data-sens' ) ) * pas(),
					behavior: reduit.matches ? 'auto' : 'smooth',
				} );
			} );
		} );
		piste.addEventListener( 'scroll', plusTard, { passive: true } );
		window.addEventListener( 'resize', plusTard );
		piste.querySelectorAll( 'img' ).forEach( function ( img ) {
			if ( ! img.complete ) {
				img.addEventListener( 'load', plusTard, { once: true } );
			}
		} );

		// L'aperçu au survol.
		piste.querySelectorAll( '.er-vd-carte.est-debout' ).forEach( function ( carte ) {
			var video = carte.querySelector( '.er-vd-apercu' );
			if ( ! video ) {
				return;
			}
			video.muted = true;
			function lancer() {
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
			}
			function arreter() {
				video.classList.remove( 'est-en-cours' );
				if ( video.getAttribute( 'src' ) ) {
					video.pause();
				}
			}
			carte.addEventListener( 'mouseenter', lancer );
			carte.addEventListener( 'mouseleave', arreter );
		} );

		module.classList.add( 'est-pilote' );
		maj();
	} );
} )();
