/**
 * Le dossier d'un livre, en diapos (29 déc. 2026 ; er-librairie/inc/fiche-dossier.php).
 *
 * Une piste par question : les deux flèches et le trait, comme la rangée « D'un livre à l'autre » (une flèche avance
 * d'une diapo) ; les onglets mènent au début de chaque groupe, celui de la diapo qu'on voit est souligné. Sur un écran
 * étroit, la piste prend la hauteur de la diapo qu'on voit ; au téléphone, seule celle-ci montre son texte. Un passage
 * s'écoute sur place, du bon moment ; un seul à la fois.
 * Sans ce script, la piste défile au doigt ou au pavé, et les liens mènent aux pages.
 */
( function () {
	'use strict';

	var reduit = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var etroit = window.matchMedia( '(max-width: 1099px)' );

	/* Les pistes --------------------------------------------------------------------------------------------------- */

	document.querySelectorAll( '.er-planches' ).forEach( function ( bloc ) {
		var piste = bloc.querySelector( '.er-planches__piste' );
		var diapos = piste ? Array.prototype.slice.call( piste.querySelectorAll( '.er-planche' ) ) : [];
		var menu = bloc.querySelector( '.er-planches__onglets' );
		var onglets = menu ? Array.prototype.slice.call( menu.querySelectorAll( 'button' ) ) : [];
		var fleches = bloc.querySelectorAll( '.er-alautre__fleche' );
		var ici = -1;
		var attente = 0;
		if ( diapos.length < 2 || 2 !== fleches.length ) {
			return;
		}

		function place( i ) {
			return diapos[ i ].offsetLeft - diapos[ 0 ].offsetLeft;
		}
		function aller( i ) {
			piste.scrollTo( {
				left: place( Math.max( 0, Math.min( diapos.length - 1, i ) ) ),
				behavior: reduit.matches ? 'auto' : 'smooth',
			} );
		}
		function hauteur() {
			// Sur un écran étroit, les diapos n'ont pas toutes la même hauteur : la piste suit celle qu'on voit.
			var style = window.getComputedStyle( piste );
			var marge = 'border-box' === style.boxSizing ? parseFloat( style.paddingBottom ) || 0 : 0;
			piste.style.height = etroit.matches ? Math.ceil( diapos[ ici ].getBoundingClientRect().height + marge ) + 'px' : '';
		}
		function maj() {
			attente = 0;
			var x = piste.scrollLeft;
			var max = piste.scrollWidth - piste.clientWidth;
			var i = 0;
			for ( var k = 1; k < diapos.length; k++ ) {
				if ( Math.abs( place( k ) - x ) < Math.abs( place( i ) - x ) ) {
					i = k;
				}
			}
			var vu = Math.min( 1, max > 2 && place( 1 ) * 2 <= piste.clientWidth ? piste.clientWidth / piste.scrollWidth : 1 / diapos.length );
			bloc.style.setProperty( '--er-rg-w', ( vu * 100 ).toFixed( 3 ) + '%' );
			bloc.style.setProperty( '--er-rg-x', ( ( max > 0 ? Math.min( 1, x / max ) : 0 ) * ( 1 - vu ) * 100 ).toFixed( 3 ) + '%' );
			fleches[ 0 ].disabled = x <= 2;
			fleches[ 1 ].disabled = x >= max - 2 || i === diapos.length - 1;
			bloc.classList.toggle( 'est-courte', max <= 2 );
			if ( i === ici ) {
				return;
			}
			ici = i;
			diapos.forEach( function ( d, k ) {
				d.classList.toggle( 'est-la', k === ici );
			} );
			hauteur();
			var courant = null;
			onglets.forEach( function ( o ) {
				if ( Number( o.getAttribute( 'data-diapo' ) ) <= ici ) {
					courant = o;
				}
			} );
			onglets.forEach( function ( o ) {
				if ( o === courant ) {
					o.setAttribute( 'aria-current', 'true' );
				} else {
					o.removeAttribute( 'aria-current' );
				}
			} );
			if ( courant && menu.scrollWidth > menu.clientWidth ) {
				menu.scrollTo( {
					left: courant.offsetLeft - menu.offsetLeft - ( menu.clientWidth - courant.offsetWidth ) / 2,
					behavior: reduit.matches ? 'auto' : 'smooth',
				} );
			}
		}
		function plusTard() {
			if ( ! attente ) {
				attente = window.requestAnimationFrame( maj );
			}
		}

		fleches.forEach( function ( fleche ) {
			fleche.hidden = false;
			fleche.addEventListener( 'click', function () {
				aller( ici + Number( fleche.getAttribute( 'data-sens' ) ) );
			} );
		} );
		if ( menu ) {
			menu.hidden = false;
			menu.addEventListener( 'click', function ( e ) {
				var onglet = e.target.closest( 'button' );
				if ( onglet ) {
					aller( Number( onglet.getAttribute( 'data-diapo' ) ) );
				}
			} );
		}
		piste.addEventListener( 'scroll', plusTard, { passive: true } );
		window.addEventListener( 'resize', function () {
			ici = -1;
			plusTard();
		} );
		if ( 'ResizeObserver' in window ) {
			// Une image ou la police arrive : la hauteur de la diapo change.
			var suivi = new window.ResizeObserver( function () {
				if ( ici >= 0 ) {
					hauteur();
				}
			} );
			diapos.forEach( function ( d ) {
				suivi.observe( d );
			} );
		}
		bloc.classList.add( 'est-pilotee' );
		maj();
	} );

	/* Écouter un passage ------------------------------------------------------------------------------------------- */

	var enCours = null;

	document.querySelectorAll( '.er-son' ).forEach( function ( racine ) {
		var son = racine.querySelector( 'audio' );
		var bouton = racine.querySelector( '.er-son__bouton' );
		var mots = racine.querySelector( '.er-son__mots' );
		var trait = racine.querySelector( '.er-son__trait > span' );
		var debut = parseFloat( racine.getAttribute( 'data-debut' ) ) || 0;
		if ( ! son || ! bouton ) {
			return;
		}
		function etat() {
			var arrete = son.paused;
			racine.classList.toggle( 'est-en-cours', ! arrete );
			bouton.classList.toggle( 'est-arrete', arrete );
			mots.textContent = bouton.getAttribute( arrete ? 'data-lire' : 'data-pause' );
		}
		bouton.addEventListener( 'click', function () {
			if ( ! son.paused ) {
				son.pause();
				return;
			}
			if ( enCours && enCours !== son ) {
				enCours.pause();
			}
			document.querySelectorAll( '.er-dossier video' ).forEach( function ( v ) {
				if ( ! v.muted ) {
					v.pause();
				}
			} );
			enCours = son;
			if ( ! son.getAttribute( 'src' ) ) {
				son.addEventListener( 'loadedmetadata', function () {
					if ( debut && son.currentTime < debut ) {
						son.currentTime = debut;
					}
				}, { once: true } );
				son.setAttribute( 'src', son.getAttribute( 'data-src' ) + ( debut ? '#t=' + debut : '' ) );
				racine.classList.add( 'a-joue' );
			}
			var promesse = son.play();
			if ( promesse && promesse.catch ) {
				promesse.catch( etat );
			}
		} );
		son.addEventListener( 'play', etat );
		son.addEventListener( 'pause', etat );
		son.addEventListener( 'ended', etat );
		son.addEventListener( 'timeupdate', function () {
			if ( trait && son.duration > debut ) {
				trait.style.width = Math.max( 0, Math.min( 100, ( ( son.currentTime - debut ) / ( son.duration - debut ) ) * 100 ) ).toFixed( 2 ) + '%';
			}
		} );
	} );
} )();
