/**
 * La page d'une vidéo longue (inc/surtitres.php) : les commandes de la vidéo, les surtitres sous l'image, le sous-titre
 * sur l'image en plein écran (et la piste de texte du plein écran de l'iPhone), les cartons écrits sur la vidéo, la
 * phrase qu'on entend soulignée dans le texte, le chapitre en cours dans le sommaire ; un clic sur une phrase ou un
 * chapitre y mène la vidéo. « Partager cette vidéo → » ouvre la fiche de partage.
 */
( function () {
	'use strict';

	var salle = document.querySelector( '.er-st-salle' );
	if ( ! salle ) {
		return;
	}
	var video = salle.querySelector( '.er-st-video' );
	var source = salle.querySelector( '.er-st-donnees' );
	var donnees;
	try {
		donnees = JSON.parse( source.textContent );
	} catch ( e ) {
		return;
	}
	var cues = donnees.cues || [];
	var ecran = salle.querySelector( '.er-st-ecran' );
	var cadre = salle.querySelector( '.er-st-cadre' );
	var lancer = salle.querySelector( '.er-st-lancer' );
	var commandes = salle.querySelector( '.er-st-commandes' );
	var boutonLecture = salle.querySelector( '.er-st-lecture' );
	var boutonSon = salle.querySelector( '.er-st-son' );
	var boutonPlein = salle.querySelector( '.er-st-plein' );
	var frise = salle.querySelector( '.er-st-frise' );
	var fait = salle.querySelector( '.er-st-frise-fait' );
	var lignes = {
		avant: salle.querySelector( '.er-st-avant' ),
		ici: salle.querySelector( '.er-st-ici' ),
		apres: salle.querySelector( '.er-st-apres' ),
	};
	var sous = salle.querySelector( '.er-st-sous' );
	var carton = salle.querySelector( '.er-st-carton' );
	var vers = Array.prototype.slice.call( document.querySelectorAll( '.er-st-vers' ) );
	var notes = Array.prototype.slice.call( document.querySelectorAll( '.er-st-note' ) );
	var chapitres = Array.prototype.slice.call( document.querySelectorAll( '.er-st-sommaire a[data-a]' ) );
	var calme = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// Les commandes du site remplacent celles du navigateur.
	video.removeAttribute( 'controls' );
	commandes.hidden = false;
	lancer.hidden = false;
	salle.classList.add( 'est-active' );

	// Un texte : échappé, *…* en italique.
	function morceau( t ) {
		return String( t )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /\*([^*]+)\*/g, '<em>$1</em>' );
	}
	function ecrire( el, i ) {
		if ( ! el ) {
			return;
		}
		var c = cues[ i ];
		el.innerHTML = c ? morceau( c.t ) : '';
		el.classList.toggle( 'est-question', !! ( c && c.q ) );
	}

	// La réplique en cours : la dernière commencée (rien avant la première, ni avant qu'on lance la vidéo).
	var lance = false;
	function courant( t ) {
		if ( ! lance ) {
			return -1;
		}
		var bas = 0;
		var haut = cues.length - 1;
		var k = -1;
		while ( bas <= haut ) {
			var m = ( bas + haut ) >> 1;
			if ( cues[ m ].a <= t + 0.05 ) {
				k = m;
				bas = m + 1;
			} else {
				haut = m - 1;
			}
		}
		return k;
	}

	// Les repères des chapitres sur la frise, une fois la durée connue.
	function poserReperes() {
		if ( ! video.duration || frise.querySelector( '.er-st-frise-repere' ) ) {
			return;
		}
		( donnees.chapitres || [] ).slice( 1 ).forEach( function ( a ) {
			var r = document.createElement( 'span' );
			r.className = 'er-st-frise-repere';
			r.style.left = ( ( a / video.duration ) * 100 ).toFixed( 3 ) + '%';
			frise.appendChild( r );
		} );
	}

	// Les cartons : écrits une fois, montrés à leur moment.
	var cartons = ( donnees.cartons || [] ).map( function ( c ) {
		var grand = c.grand.map( function ( g ) {
			return '<span class="er-st-carton-' + g.c + '">' + morceau( g.t ) + '</span>';
		} ).join( ' ' );
		return {
			de: c.de,
			a: c.a,
			forme: c.forme,
			html: '<span class="er-st-carton-dedans"><span class="er-st-carton-grand">' + grand + '</span>' + ( c.petit ? '<span class="er-st-carton-petit">' + morceau( c.petit ) + '</span>' : '' ) + '</span>',
		};
	} );
	var cartonVu = -1;
	function majCarton( t ) {
		var n = -1;
		cartons.forEach( function ( c, i ) {
			if ( t >= c.de && t < c.a ) {
				n = i;
			}
		} );
		if ( n === cartonVu ) {
			return;
		}
		cartonVu = n;
		cadre.classList.toggle( 'avec-bande', n >= 0 && 'bande' === cartons[ n ].forme );
		if ( n < 0 ) {
			carton.hidden = true;
			carton.innerHTML = '';
			return;
		}
		carton.className = 'er-st-carton er-st-carton-' + cartons[ n ].forme;
		carton.innerHTML = cartons[ n ].html;
		carton.hidden = false;
	}

	// À chaque moment : la frise, le carton, et, quand la réplique change, les surtitres, le texte, le sommaire.
	var vu = -2;
	function maj() {
		var t = video.currentTime || 0;
		if ( video.duration ) {
			fait.style.width = Math.min( 100, ( t / video.duration ) * 100 ).toFixed( 2 ) + '%';
		}
		majCarton( t );
		var k = courant( t );
		if ( k === vu ) {
			return;
		}
		vu = k;
		ecrire( lignes.avant, k - 1 );
		ecrire( lignes.ici, k );
		ecrire( lignes.apres, k >= 0 ? k + 1 : -1 );
		ecrire( sous, k );
		sous.hidden = k < 0 || ! cues[ k ] || t > cues[ k ].b + 0.4;
		vers.forEach( function ( el ) {
			var ici = parseInt( el.getAttribute( 'data-i' ), 10 ) === k;
			el.classList.toggle( 'est-ici', ici );
			if ( ici ) {
				el.setAttribute( 'aria-current', 'true' );
			} else {
				el.removeAttribute( 'aria-current' );
			}
		} );
		notes.forEach( function ( el ) {
			el.classList.toggle( 'est-venue', parseFloat( el.getAttribute( 'data-a' ) ) <= t + 0.05 );
		} );
		var ch = -1;
		chapitres.forEach( function ( el, i ) {
			if ( k >= 0 && parseFloat( el.getAttribute( 'data-a' ) ) <= cues[ k ].a + 0.05 ) {
				ch = i;
			}
		} );
		chapitres.forEach( function ( el, i ) {
			if ( i === ch ) {
				el.setAttribute( 'aria-current', 'true' );
			} else {
				el.removeAttribute( 'aria-current' );
			}
		} );
	}

	// Pendant la lecture, une image sur deux plutôt que quatre fois par seconde : le surtitre change avec la voix.
	var boucle = 0;
	function tourner() {
		maj();
		boucle = video.paused ? 0 : window.requestAnimationFrame( tourner );
	}
	function lire() {
		var p = video.play();
		if ( p && p.catch ) {
			p.catch( function () {} );
		}
	}
	function aller( a ) {
		lance = true;
		try {
			video.currentTime = Math.max( 0, a + 0.01 );
		} catch ( e ) {}
		lire();
		maj();
	}

	video.addEventListener( 'play', function () {
		lance = true;
		salle.classList.add( 'est-en-lecture' );
		lancer.hidden = true;
		boutonLecture.setAttribute( 'aria-label', salle.getAttribute( 'data-pause' ) );
		if ( ! boucle ) {
			boucle = window.requestAnimationFrame( tourner );
		}
	} );
	video.addEventListener( 'pause', function () {
		salle.classList.remove( 'est-en-lecture' );
		boutonLecture.setAttribute( 'aria-label', salle.getAttribute( 'data-lire' ) );
		maj();
	} );
	video.addEventListener( 'ended', function () {
		lancer.hidden = false;
	} );
	video.addEventListener( 'timeupdate', function () {
		if ( video.paused ) {
			maj();
		}
	} );
	video.addEventListener( 'loadedmetadata', function () {
		poserReperes();
		maj();
	} );
	if ( video.readyState >= 1 ) {
		poserReperes();
	}

	function basculer() {
		if ( video.paused ) {
			lire();
		} else {
			video.pause();
		}
	}
	video.addEventListener( 'click', basculer );
	lancer.addEventListener( 'click', lire );
	boutonLecture.addEventListener( 'click', basculer );
	boutonSon.addEventListener( 'click', function () {
		video.muted = ! video.muted;
		salle.classList.toggle( 'est-muette', video.muted );
		boutonSon.setAttribute( 'aria-label', salle.getAttribute( video.muted ? 'data-son' : 'data-muet' ) );
	} );
	frise.addEventListener( 'click', function ( e ) {
		var r = frise.getBoundingClientRect();
		if ( ! video.duration || ! r.width ) {
			return;
		}
		aller( Math.max( 0, Math.min( 0.995, ( e.clientX - r.left ) / r.width ) ) * video.duration );
	} );

	// Le plein écran : la vidéo et son sous-titre sur l'image. Sur l'iPhone (pas de plein écran d'un élément), celui du
	// téléphone, avec la piste de texte ci-dessous.
	var piste = null;
	if ( video.addTextTrack && window.VTTCue ) {
		try {
			piste = video.addTextTrack( 'subtitles', '', salle.getAttribute( 'data-langue' ) || 'fr' );
			cues.forEach( function ( c ) {
				piste.addCue( new window.VTTCue( c.a, c.b, String( c.t ).replace( /\*/g, '' ) ) );
			} );
			piste.mode = 'hidden';
		} catch ( e ) {
			piste = null;
		}
	}
	video.addEventListener( 'webkitbeginfullscreen', function () {
		if ( piste ) {
			piste.mode = 'showing';
		}
	} );
	video.addEventListener( 'webkitendfullscreen', function () {
		if ( piste ) {
			piste.mode = 'hidden';
		}
	} );
	boutonPlein.addEventListener( 'click', function () {
		var demande = cadre.requestFullscreen || cadre.webkitRequestFullscreen;
		if ( document.fullscreenElement || document.webkitFullscreenElement ) {
			( document.exitFullscreen || document.webkitExitFullscreen ).call( document );
			return;
		}
		if ( demande ) {
			var p = demande.call( cadre );
			if ( p && p.catch ) {
				p.catch( function () {} );
			}
			return;
		}
		if ( video.webkitEnterFullscreen ) {
			video.webkitEnterFullscreen();
		}
	} );
	function surPlein() {
		var plein = ( document.fullscreenElement || document.webkitFullscreenElement ) === cadre;
		cadre.classList.toggle( 'est-plein-ecran', plein );
	}
	document.addEventListener( 'fullscreenchange', surPlein );
	document.addEventListener( 'webkitfullscreenchange', surPlein );

	// Une phrase ou un chapitre : la vidéo y va ; si la salle n'est plus à l'écran, on y remonte.
	function remonter() {
		var r = ecran.getBoundingClientRect();
		if ( r.top < 0 || r.bottom > window.innerHeight ) {
			window.scrollTo( { top: Math.max( 0, window.scrollY + salle.getBoundingClientRect().top ), behavior: calme ? 'auto' : 'smooth' } );
		}
	}
	vers.forEach( function ( el ) {
		el.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			aller( parseFloat( el.getAttribute( 'data-a' ) ) || 0 );
			remonter();
		} );
	} );
	chapitres.forEach( function ( el ) {
		el.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			aller( parseFloat( el.getAttribute( 'data-a' ) ) || 0 );
			remonter();
		} );
	} );

	// « Partager cette vidéo → » : la fiche (les logos, « Copier le lien ») s'ouvre sous la ligne ; la croix, Échap ou
	// un clic ailleurs la referment.
	var partage = document.querySelector( '.er-st-partage' );
	var boutonPartager = partage && partage.querySelector( '.er-st-partager' );
	var feuille = partage && partage.querySelector( '.er-reels-feuille' );
	if ( boutonPartager && feuille ) {
		var ouvrir = function () {
			feuille.hidden = false;
			void feuille.offsetHeight;
			feuille.classList.add( 'est-ouverte' );
			boutonPartager.setAttribute( 'aria-expanded', 'true' );
			var premier = feuille.querySelector( '.er-reels-reseau' );
			if ( premier ) {
				premier.focus( { preventScroll: true } );
			}
		};
		var fermer = function ( rendre ) {
			if ( feuille.hidden ) {
				return;
			}
			feuille.classList.remove( 'est-ouverte' );
			feuille.hidden = true;
			boutonPartager.setAttribute( 'aria-expanded', 'false' );
			if ( rendre ) {
				boutonPartager.focus( { preventScroll: true } );
			}
		};
		boutonPartager.addEventListener( 'click', function () {
			if ( feuille.hidden ) {
				ouvrir();
			} else {
				fermer( true );
			}
		} );
		var croix = feuille.querySelector( '.er-reels-fermer' );
		if ( croix ) {
			croix.addEventListener( 'click', function () {
				fermer( true );
			} );
		}
		var copier = feuille.querySelector( '.er-reels-copier' );
		var copierLien = function () {
			if ( ! navigator.clipboard || ! navigator.clipboard.writeText ) {
				return;
			}
			navigator.clipboard.writeText( partage.getAttribute( 'data-lien' ) ).then( function () {
				var mot = copier && copier.querySelector( '.er-reels-copier-mot' );
				if ( ! mot ) {
					return;
				}
				if ( ! mot.hasAttribute( 'data-avant' ) ) {
					mot.setAttribute( 'data-avant', mot.textContent );
				}
				mot.textContent = salle.getAttribute( 'data-copie' );
				window.clearTimeout( copier.attente );
				copier.attente = window.setTimeout( function () {
					mot.textContent = mot.getAttribute( 'data-avant' );
				}, 2500 );
			}, function () {} );
		};
		if ( copier ) {
			copier.addEventListener( 'click', copierLien );
		}
		// Instagram n'a pas de partage par adresse : le partage du téléphone, sinon le lien copié.
		var insta = feuille.querySelector( '.er-reels-reseau-instagram' );
		if ( insta ) {
			insta.addEventListener( 'click', function ( e ) {
				if ( navigator.share && window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches ) {
					e.preventDefault();
					navigator.share( { title: partage.getAttribute( 'data-titre' ), url: partage.getAttribute( 'data-lien' ) } ).catch( function () {} );
					return;
				}
				copierLien();
			} );
		}
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! feuille.hidden ) {
				e.preventDefault();
				fermer( true );
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( e.isTrusted && ! feuille.hidden && ! e.target.closest( '.er-st-partage' ) ) {
				fermer( false );
			}
		} );
	}

	maj();
}() );
