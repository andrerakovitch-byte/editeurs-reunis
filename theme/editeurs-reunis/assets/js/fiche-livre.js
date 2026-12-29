/**
 * La page d'un livre en piste A (24 déc. 2026 ; er-librairie/inc/fiche-autour.php et fiche-rangee.php).
 *
 * Les lecteurs sobres (la scène, la colonne de « Autour de… ») : la vidéo part sans le son quand on arrive dessus, au
 * passage qui nomme le livre, et y revient à la fin du passage ; les lignes de son texte défilent avec la voix, la
 * phrase entendue soulignée ; un clic sur une phrase y ramène la vidéo. Un podcast attend qu'on le lance. Rien ne part
 * seul quand on a demandé moins d'animations.
 *
 * L'index : le sous-menu montre un groupe ou tous ; à droite, l'image de la ligne qu'on survole ; une ligne de vidéo
 * cliquée se joue dans la colonne (un second clic mène à sa page). Au téléphone, sans colonne, les liens mènent aux
 * pages.
 *
 * La rangée « D'un livre à l'autre » : les deux flèches avancent ou reculent d'un livre, le trait dit la part qu'on
 * voit et où l'on en est ; sans débordement, ni trait ni flèches. Sans ce script, elle défile au doigt ou au pavé.
 */
( function () {
	'use strict';

	var reduit = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	/* Les lecteurs ------------------------------------------------------------------------------------------------ */

	function lecteur( racine, aussitot ) {
		var media = racine.querySelector( '.er-lecteur__media' );
		if ( ! media || racine.erLecteur ) {
			return racine.erLecteur || null;
		}
		var debut = parseFloat( racine.getAttribute( 'data-debut' ) ) || 0;
		var fin = parseFloat( racine.getAttribute( 'data-fin' ) ) || 0;
		var auto = '1' === racine.getAttribute( 'data-auto' );
		var pause = racine.querySelector( '.er-lecteur__pause' );
		var son = racine.querySelector( '.er-lecteur__son' );
		var trait = racine.querySelector( '.er-lecteur__trait > span' );
		var defile = racine.querySelector( '.er-lecteur__defile' );
		var vers = defile ? Array.prototype.slice.call( defile.querySelectorAll( '.er-lecteur__vers' ) ) : [];
		var moments = vers.map( function ( v ) {
			return parseFloat( v.getAttribute( 'data-a' ) ) || 0;
		} );
		var courant = -1;
		var voulu = false; // Arrêté de la main : l'écran ne le relance pas.

		function charger() {
			if ( ! media.getAttribute( 'src' ) ) {
				media.addEventListener( 'loadedmetadata', function () {
					if ( media.currentTime < debut - 0.5 || media.currentTime > debut + 1 ) {
						media.currentTime = debut;
					}
				}, { once: true } );
				media.setAttribute( 'src', media.getAttribute( 'data-src' ) + '#t=' + debut );
			}
		}
		function etat() {
			var arrete = media.paused;
			racine.classList.toggle( 'est-en-cours', ! arrete );
			if ( pause ) {
				pause.classList.toggle( 'est-arrete', arrete );
				pause.setAttribute( 'aria-label', pause.getAttribute( arrete ? 'data-lire' : 'data-pause' ) );
			}
		}
		function lire() {
			charger();
			var promesse = media.play();
			if ( promesse && promesse.catch ) {
				promesse.catch( etat );
			}
		}
		function suivre() {
			var t = media.currentTime;
			if ( fin > debut && t >= fin && ! media.paused && 'VIDEO' === media.tagName ) {
				media.currentTime = debut;
				t = debut;
			}
			if ( trait && media.duration ) {
				trait.style.width = Math.min( 100, ( t / media.duration ) * 100 ).toFixed( 2 ) + '%';
			}
			var i = -1;
			for ( var k = 0; k < moments.length; k++ ) {
				if ( moments[ k ] <= t + 0.15 ) {
					i = k;
				}
			}
			if ( i === courant ) {
				return;
			}
			courant = i;
			vers.forEach( function ( v, k ) {
				v.classList.toggle( 'est-dite', k === i );
				v.classList.toggle( 'est-passee', k < i );
			} );
			if ( defile && i >= 0 ) {
				defile.scrollTo( {
					top: Math.max( 0, vers[ i ].offsetTop - defile.clientHeight * 0.3 ),
					behavior: reduit.matches ? 'auto' : 'smooth',
				} );
			}
		}

		media.addEventListener( 'timeupdate', suivre );
		media.addEventListener( 'play', etat );
		media.addEventListener( 'pause', etat );
		media.addEventListener( 'ended', function () {
			if ( 'VIDEO' === media.tagName && ! voulu ) {
				media.currentTime = debut;
				lire();
			}
		} );
		if ( pause ) {
			pause.addEventListener( 'click', function () {
				if ( media.paused ) {
					voulu = false;
					lire();
				} else {
					voulu = true;
					media.pause();
				}
			} );
		}
		if ( son ) {
			son.addEventListener( 'click', function () {
				media.muted = ! media.muted;
				son.setAttribute( 'aria-pressed', media.muted ? 'false' : 'true' );
				son.setAttribute( 'aria-label', media.muted ? son.getAttribute( 'data-muet' ) || 'Mettre le son' : son.getAttribute( 'data-son' ) || 'Couper le son' );
				if ( media.paused ) {
					voulu = false;
					lire();
				}
			} );
		}
		vers.forEach( function ( v, k ) {
			v.addEventListener( 'click', function () {
				charger();
				media.currentTime = moments[ k ];
				voulu = false;
				lire();
			} );
		} );

		// Part seule quand on arrive dessus (une vidéo, sans le son), s'arrête quand on la quitte.
		if ( auto && ! reduit.matches && 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entrees ) {
				var e = entrees[ 0 ];
				if ( e.isIntersecting && e.intersectionRatio >= 0.35 ) {
					if ( ! voulu ) {
						lire();
					}
				} else if ( ! media.paused ) {
					media.pause();
				}
			}, { threshold: [ 0, 0.35 ] } ).observe( racine );
		}
		if ( aussitot ) {
			lire();
		}
		etat();
		racine.erLecteur = {
			arreter: function () {
				voulu = true;
				media.pause();
			},
		};
		return racine.erLecteur;
	}

	document.querySelectorAll( '.er-scene.er-lecteur, .er-planche__lecteur' ).forEach( function ( racine ) {
		lecteur( racine, false );
	} );

	/* L'index ------------------------------------------------------------------------------------------------------ */

	document.querySelectorAll( '.er-autourde' ).forEach( function ( index ) {
		var menu = index.querySelector( '.er-autourde__menu' );
		var groupes = index.querySelectorAll( '.er-autourde__groupe' );
		var cote = index.querySelector( '.er-autourde__cote' );
		var lecture = index.querySelector( '.er-autourde__lecture' );
		var vues = index.querySelectorAll( '.er-autourde__vue' );
		var enLecture = null;

		if ( menu ) {
			menu.hidden = false;
			menu.addEventListener( 'click', function ( e ) {
				var bouton = e.target.closest( 'button' );
				if ( ! bouton ) {
					return;
				}
				var cle = bouton.getAttribute( 'data-groupe' );
				menu.querySelectorAll( 'button' ).forEach( function ( b ) {
					b.setAttribute( 'aria-pressed', b === bouton ? 'true' : 'false' );
				} );
				groupes.forEach( function ( g ) {
					g.hidden = '' !== cle && g.getAttribute( 'data-groupe' ) !== cle;
				} );
			} );
		}

		function coteVisible() {
			return cote && 'none' !== window.getComputedStyle( cote ).display;
		}
		function montrer( cle ) {
			if ( index.classList.contains( 'est-en-lecture' ) ) {
				return;
			}
			vues.forEach( function ( v ) {
				v.classList.toggle( 'est-vue', v.getAttribute( 'data-vue' ) === cle );
			} );
		}
		index.querySelectorAll( '.er-autourde__ligne[data-vue]' ).forEach( function ( ligne ) {
			var cle = ligne.getAttribute( 'data-vue' );
			ligne.addEventListener( 'mouseenter', function () {
				montrer( cle );
			} );
			ligne.addEventListener( 'focusin', function () {
				montrer( cle );
			} );
		} );

		index.querySelectorAll( '.er-autourde__ligne.est-jouable' ).forEach( function ( ligne ) {
			var lien = ligne.querySelector( '.er-autourde__lien' );
			var modele = ligne.querySelector( 'template.er-autourde__jeu' );
			var droite = ligne.querySelector( '.er-autourde__droite' );
			if ( ! lien || ! modele || ! lecture ) {
				return;
			}
			lien.addEventListener( 'click', function ( e ) {
				if ( ligne === enLecture || ! coteVisible() || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
					return;
				}
				e.preventDefault();
				if ( enLecture ) {
					var avant = enLecture.querySelector( '.er-autourde__droite' );
					enLecture.classList.remove( 'est-en-lecture' );
					if ( avant ) {
						avant.textContent = avant.getAttribute( 'data-moment' );
					}
				}
				var ancien = lecture.querySelector( '.er-lecteur' );
				if ( ancien && ancien.erLecteur ) {
					ancien.erLecteur.arreter();
				}
				lecture.innerHTML = '';
				lecture.appendChild( modele.content.cloneNode( true ) );
				lecture.hidden = false;
				index.classList.add( 'est-en-lecture' );
				ligne.classList.add( 'est-en-lecture' );
				if ( droite ) {
					droite.textContent = ( droite.getAttribute( 'data-en-lecture' ) || 'En lecture' ) + ' · ' + droite.getAttribute( 'data-moment' );
				}
				enLecture = ligne;
				var racine = lecture.querySelector( '.er-lecteur' );
				if ( racine ) {
					lecteur( racine, ! reduit.matches );
				}
			} );
		} );
	} );

	/* La rangée « D'un livre à l'autre » --------------------------------------------------------------------------- */

	document.querySelectorAll( '.er-alautre' ).forEach( function ( rangee ) {
		var piste = rangee.querySelector( '.er-alautre__piste' );
		var fleches = rangee.querySelectorAll( '.er-alautre__fleche' );
		if ( ! piste || 2 !== fleches.length ) {
			return;
		}
		function pas() {
			var livre = piste.querySelector( '.er-alautre__livre' );
			var liste = piste.querySelector( '.er-alautre__livres' );
			var ecart = liste ? parseFloat( window.getComputedStyle( liste ).columnGap ) || 0 : 0;
			return livre ? livre.getBoundingClientRect().width + ecart : piste.clientWidth * 0.8;
		}
		var attente = 0;
		function maj() {
			attente = 0;
			var max = piste.scrollWidth - piste.clientWidth;
			var x = Math.max( 0, Math.min( piste.scrollLeft, max ) );
			var vu = piste.scrollWidth > 0 ? Math.min( 1, piste.clientWidth / piste.scrollWidth ) : 1;
			var ou = max > 0 ? x / max : 0;
			rangee.style.setProperty( '--er-rg-w', ( vu * 100 ).toFixed( 3 ) + '%' );
			rangee.style.setProperty( '--er-rg-x', ( ou * ( 1 - vu ) * 100 ).toFixed( 3 ) + '%' );
			fleches[ 0 ].disabled = max <= 2 || x <= 2;
			fleches[ 1 ].disabled = max <= 2 || x >= max - 2;
			rangee.classList.toggle( 'est-courte', max <= 2 );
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
					left: Number( fleche.getAttribute( 'data-sens' ) ) * pas() * 2,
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
		rangee.classList.add( 'est-pilotee' );
		maj();
	} );
} )();
