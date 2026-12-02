/**
 * La page d'un Reel (inc/reels.php, assets/css/49-reels.css) : le fil des épisodes et leur texte.
 *
 * - L'épisode en vue joue (sans le son tant qu'on ne l'a pas mis) ; les autres attendent, leur vidéo ne se charge
 *   qu'au moment où l'on y arrive. L'adresse de la page suit l'épisode en vue.
 * - Le fil tourne en boucle, sans fin de liste : une copie du dernier épisode avant le premier, une copie du premier
 *   après le dernier ; quand le défilement s'arrête sur une copie, le fil saute, sans qu'on le voie, sur l'épisode
 *   qu'elle copie.
 * - Les pictos de la vidéo : la lecture, le son (pour tous les épisodes) ; les flèches au bord : les épisodes voisins.
 * - Le texte suit la parole : la phrase qu'on entend à l'encre, à un tiers de la hauteur ; les personnes et les livres
 *   prennent leur couleur quand on les nomme. Une phrase cliquée y ramène la vidéo.
 * - « Partager » : le partage du téléphone, sinon le lien copié.
 * - À l'arrivée, la page descend jusqu'au fil, qui prend l'écran sous la ligne accrochée et le sous-menu.
 */
( function () {
	'use strict';
	var scene = document.querySelector( '.er-reels' );
	if ( ! scene ) {
		return;
	}
	var fil = scene.querySelector( '.er-reels-fil' );
	var diapos = Array.prototype.slice.call( scene.querySelectorAll( '.er-reels-diapo' ) );
	var textes = Array.prototype.slice.call( scene.querySelectorAll( '.er-reels-texte' ) );
	var calme = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	// La boucle : les copies aux deux bouts (sans leur vidéo, l'affiche suffit le temps d'y passer).
	var boucle = diapos.length > 1;
	if ( boucle ) {
		var copie = function ( d ) {
			var c = d.cloneNode( true );
			c.classList.remove( 'est-en-vue' );
			c.classList.add( 'est-copie' );
			c.setAttribute( 'aria-hidden', 'true' );
			c.setAttribute( 'inert', '' );
			c.querySelectorAll( 'h1' ).forEach( function ( h ) {
				var h2 = document.createElement( 'h2' );
				h2.className = h.className;
				h2.innerHTML = h.innerHTML;
				h.replaceWith( h2 );
			} );
			c.querySelectorAll( 'video' ).forEach( function ( v ) {
				v.removeAttribute( 'src' );
				v.removeAttribute( 'data-src' );
				v.preload = 'none';
			} );
			return c;
		};
		fil.insertBefore( copie( diapos[ diapos.length - 1 ] ), diapos[ 0 ] );
		fil.appendChild( copie( diapos[ 0 ] ) );
	}
	var decalage = boucle ? 1 : 0; // La place d'un épisode dans le fil, copie du dernier comprise.
	var courant = -1;
	var avecSon = false;
	var phrase = -1;

	function video( i ) {
		return diapos[ i ] ? diapos[ i ].querySelector( '.er-reels-lecteur' ) : null;
	}

	function lire( v ) {
		if ( ! v ) {
			return;
		}
		var p = v.play();
		if ( p && p.catch ) {
			p.catch( function () {
				// La lecture refusée (le son sans geste de l'utilisateur) : on la reprend sans le son.
				if ( ! v.muted ) {
					v.muted = true;
					avecSon = false;
					majSon();
					v.play().catch( function () {} );
				}
			} );
		}
	}

	function majSon() {
		scene.classList.toggle( 'avec-son', avecSon );
		scene.querySelectorAll( '.er-reels-son' ).forEach( function ( b ) {
			b.setAttribute( 'aria-label', avecSon ? b.getAttribute( 'data-couper' ) : b.getAttribute( 'data-mettre' ) );
		} );
	}

	function majLecture( i ) {
		var v = video( i );
		var d = diapos[ i ];
		if ( ! v || ! d ) {
			return;
		}
		var enPause = v.paused;
		d.classList.toggle( 'est-en-pause', enPause );
		var b = d.querySelector( '.er-reels-lecture' );
		if ( b ) {
			b.setAttribute( 'aria-label', enPause ? b.getAttribute( 'data-lire' ) : b.getAttribute( 'data-pause' ) );
		}
	}

	// Le texte de l'épisode en vue : la phrase qu'on entend, les notes déjà nommées.
	function suivre( i, t, centrer ) {
		var bloc = textes[ i ];
		if ( ! bloc ) {
			return;
		}
		var vers = bloc.querySelectorAll( '.er-reels-vers' );
		var k = -1;
		for ( var j = 0; j < vers.length; j++ ) {
			if ( parseFloat( vers[ j ].getAttribute( 'data-a' ) ) <= t + 0.05 ) {
				k = j;
			} else {
				break;
			}
		}
		if ( k < 0 ) {
			k = 0;
		}
		bloc.querySelectorAll( '.er-reels-note' ).forEach( function ( n ) {
			n.classList.toggle( 'est-venue', parseFloat( n.getAttribute( 'data-a' ) ) <= t + 0.05 );
		} );
		if ( k === phrase && ! centrer ) {
			return;
		}
		if ( vers[ phrase ] ) {
			vers[ phrase ].classList.remove( 'est-en-cours' );
		}
		phrase = k;
		if ( ! vers[ k ] ) {
			return;
		}
		vers[ k ].classList.add( 'est-en-cours' );
		var y = Math.max( 0, vers[ k ].offsetTop - bloc.clientHeight * 0.36 );
		bloc.scrollTo( { top: y, behavior: calme || centrer === 'net' ? 'auto' : 'smooth' } );
	}

	function activer( i ) {
		if ( i === courant || ! diapos[ i ] ) {
			return;
		}
		diapos.forEach( function ( d, j ) {
			var v = video( j );
			d.classList.toggle( 'est-en-vue', j === i );
			if ( j !== i && v && ! v.paused ) {
				v.pause();
			}
		} );
		textes.forEach( function ( b, j ) {
			b.hidden = j !== i;
		} );
		courant = i;
		phrase = -1;
		var v = video( i );
		if ( v ) {
			if ( ! v.getAttribute( 'src' ) && v.getAttribute( 'data-src' ) ) {
				v.setAttribute( 'src', v.getAttribute( 'data-src' ) );
				v.preload = 'metadata';
			}
			v.muted = ! avecSon;
			lire( v );
			suivre( i, v.currentTime || 0, 'net' );
		}
		var d = diapos[ i ];
		var lien = d.getAttribute( 'data-lien' );
		if ( lien && window.history && window.history.replaceState && lien !== window.location.href ) {
			window.history.replaceState( null, '', lien );
			document.title = d.getAttribute( 'data-titre' ) + ' – ' + document.title.split( ' – ' ).pop();
		}
	}

	// Aller à un épisode ; au-delà des bouts, par la copie (le défilement continue dans le même sens).
	function aller( i, doux ) {
		var n = diapos.length;
		var place = i + decalage;
		if ( ! boucle ) {
			if ( ! diapos[ i ] ) {
				return;
			}
		} else if ( i < 0 || i >= n ) {
			place = i < 0 ? 0 : n + 1;
			i = ( i + n ) % n;
		}
		fil.scrollTo( { top: place * fil.clientHeight, behavior: doux && ! calme ? 'smooth' : 'auto' } );
		activer( i );
	}

	// Le défilement du fil : l'épisode qui occupe l'écran devient l'épisode en vue ; arrêté sur une copie, le fil
	// saute sur l'épisode qu'elle copie (la même image : on ne voit rien).
	var attente = null;
	var arret = null;
	function recaler() {
		var n = diapos.length;
		var place = Math.round( fil.scrollTop / Math.max( 1, fil.clientHeight ) );
		if ( boucle && ( 0 === place || n + 1 === place ) ) {
			fil.scrollTo( { top: ( 0 === place ? n : 1 ) * fil.clientHeight, behavior: 'auto' } );
		}
	}
	fil.addEventListener(
		'scroll',
		function () {
			window.clearTimeout( arret );
			arret = window.setTimeout( recaler, 140 );
			if ( attente ) {
				return;
			}
			attente = window.requestAnimationFrame( function () {
				attente = null;
				var n = diapos.length;
				var place = Math.round( fil.scrollTop / Math.max( 1, fil.clientHeight ) );
				var i = place - decalage;
				if ( boucle ) {
					i = ( i + n ) % n;
				}
				activer( Math.max( 0, Math.min( n - 1, i ) ) );
			} );
		},
		{ passive: true }
	);
	if ( 'onscrollend' in window ) {
		fil.addEventListener( 'scrollend', function () {
			window.clearTimeout( arret );
			recaler();
		} );
	}

	diapos.forEach( function ( d, i ) {
		var v = video( i );
		if ( v ) {
			v.addEventListener( 'timeupdate', function () {
				if ( i !== courant ) {
					return;
				}
				var barre = d.querySelector( '.er-reels-progres' );
				if ( barre && v.duration ) {
					barre.style.width = ( ( v.currentTime / v.duration ) * 100 ).toFixed( 2 ) + '%';
				}
				suivre( i, v.currentTime, false );
			} );
			v.addEventListener( 'play', function () {
				majLecture( i );
			} );
			v.addEventListener( 'pause', function () {
				majLecture( i );
			} );
			v.addEventListener( 'click', function () {
				if ( i !== courant ) {
					aller( i, true );
				} else if ( v.paused ) {
					lire( v );
				} else {
					v.pause();
				}
			} );
		}
		d.querySelector( '.er-reels-lecture' ).addEventListener( 'click', function () {
			if ( i !== courant ) {
				aller( i, true );
				return;
			}
			if ( v.paused ) {
				lire( v );
			} else {
				v.pause();
			}
		} );
		d.querySelector( '.er-reels-son' ).addEventListener( 'click', function () {
			avecSon = ! avecSon;
			diapos.forEach( function ( x, j ) {
				var w = video( j );
				if ( w ) {
					w.muted = ! avecSon;
				}
			} );
			majSon();
			if ( avecSon && i === courant ) {
				lire( v );
			}
		} );
		// « Partager » : le bouton à gauche, ou le picto sous les flèches (au téléphone).
		d.querySelectorAll( '.er-reels-partager, .er-reels-partager-picto' ).forEach( function ( bouton ) {
			bouton.addEventListener( 'click', function () {
				var lien = d.getAttribute( 'data-lien' );
				if ( navigator.share ) {
					navigator.share( { title: d.getAttribute( 'data-titre' ), url: lien } ).catch( function () {} );
					return;
				}
				if ( ! navigator.clipboard || ! navigator.clipboard.writeText ) {
					return;
				}
				navigator.clipboard.writeText( lien ).then( function () {
					var mot = bouton.querySelector( '.er-reels-partager-mot' );
					var copie = scene.getAttribute( 'data-copie' );
					var avant = mot ? mot.textContent : bouton.getAttribute( 'aria-label' );
					if ( mot ) {
						mot.textContent = copie;
					} else {
						bouton.setAttribute( 'aria-label', copie );
					}
					window.setTimeout( function () {
						if ( mot ) {
							mot.textContent = avant;
						} else {
							bouton.setAttribute( 'aria-label', avant );
						}
					}, 2500 );
				}, function () {} );
			} );
		} );
	} );

	// Les flèches, au bord de la page : l'épisode voisin de celui en vue (le fil tourne en boucle).
	var avant = scene.querySelector( '.er-reels-nav .er-reels-avant' );
	var apres = scene.querySelector( '.er-reels-nav .er-reels-apres' );
	if ( avant ) {
		avant.addEventListener( 'click', function () {
			aller( courant - 1, true );
		} );
	}
	if ( apres ) {
		apres.addEventListener( 'click', function () {
			aller( courant + 1, true );
		} );
	}

	// Une phrase cliquée : la vidéo y revient.
	textes.forEach( function ( bloc, i ) {
		bloc.addEventListener( 'click', function ( e ) {
			var vers = e.target.closest( '.er-reels-vers' );
			var v = video( i );
			if ( ! vers || ! v || i !== courant ) {
				return;
			}
			v.currentTime = parseFloat( vers.getAttribute( 'data-a' ) ) || 0;
			lire( v );
			suivre( i, v.currentTime, true );
		} );
	} );

	// La hauteur du fil : l'écran sous le sous-menu accroché, mesuré (sa place et sa hauteur réelles, la ligne de
	// l'en-tête au-dessus), pour que la vidéo tombe juste au milieu, 44 px dessus et dessous, quelle que soit la
	// fenêtre. Recalculée quand la fenêtre change de taille ; le fil se recale sur l'épisode en vue.
	var bande = document.querySelector( '.er-reels-page .er-bande' );
	function dessus() {
		if ( ! bande ) {
			return 0;
		}
		var haut = parseFloat( getComputedStyle( bande ).top );
		return ( isNaN( haut ) ? 0 : haut ) + bande.getBoundingClientRect().height;
	}
	function caler() {
		var place = Math.round( fil.scrollTop / Math.max( 1, fil.clientHeight ) );
		scene.style.setProperty( '--er-reels-haut', Math.max( 420, Math.round( window.innerHeight - dessus() ) ) + 'px' );
		fil.scrollTop = place * fil.clientHeight;
	}

	// L'arrivée : le fil prend l'écran sous le sous-menu (sauf si l'on revient dans la page, déjà défilée) ; l'épisode
	// demandé.
	var depart = parseInt( scene.getAttribute( 'data-courant' ), 10 ) || 0;
	caler();
	fil.scrollTop = ( depart + decalage ) * fil.clientHeight;
	function descendre() {
		window.scrollTo( { top: scene.getBoundingClientRect().top + window.scrollY - dessus(), behavior: 'instant' } );
	}
	if ( window.scrollY < 8 ) {
		descendre();
		// L'en-tête s'accroche une fois la page défilée (assets/js/entete.js) : on remesure, puis on se recale.
		window.requestAnimationFrame( function () {
			caler();
			descendre();
		} );
	}
	var redim = null;
	window.addEventListener( 'resize', function () {
		window.clearTimeout( redim );
		redim = window.setTimeout( caler, 120 );
	} );
	activer( depart );
	majSon();
}() );
