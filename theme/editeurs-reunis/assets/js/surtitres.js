/**
 * La page d'une vidéo longue (inc/surtitres.php, planche H4) : les commandes de la vidéo, le sous-titre sur l'image
 * (et la piste de texte du plein écran de l'iPhone), la frise découpée par question avec son aperçu au survol, le plein
 * écran avec ses commandes, les cartons écrits sur la vidéo, la phrase qu'on entend soulignée dans le texte, la
 * question en cours dans le sommaire ; un clic sur une phrase ou une question y mène la vidéo. « Partager cette
 * vidéo → » ouvre la fiche de partage.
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
	var questions = donnees.questions || [];
	var ecran = salle.querySelector( '.er-st-ecran' );
	var cadre = salle.querySelector( '.er-st-cadre' );
	var lancer = salle.querySelector( '.er-st-lancer' );
	var commandes = salle.querySelector( '.er-st-commandes' );
	var boutonLecture = salle.querySelector( '.er-st-lecture' );
	var boutonReculer = salle.querySelector( '.er-st-reculer' );
	var boutonSuivante = salle.querySelector( '.er-st-suivante' );
	var boutonSon = salle.querySelector( '.er-st-son' );
	var volume = salle.querySelector( '.er-st-volume' );
	var boutonSt = salle.querySelector( '.er-st-st' );
	var boutonPlein = salle.querySelector( '.er-st-plein' );
	var zone = salle.querySelector( '.er-st-frise-zone' );
	var frise = salle.querySelector( '.er-st-frise' );
	var fait = salle.querySelector( '.er-st-frise-fait' );
	var bulle = salle.querySelector( '.er-st-bulle' );
	var sous = salle.querySelector( '.er-st-sous' );
	var carton = salle.querySelector( '.er-st-carton' );
	var vers = Array.prototype.slice.call( document.querySelectorAll( '.er-st-vers' ) );
	var notes = Array.prototype.slice.call( document.querySelectorAll( '.er-st-note' ) );
	var sommaire = Array.prototype.slice.call( document.querySelectorAll( '.er-st-sommaire a[data-a]' ) );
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
	// La question posée à un moment : la dernière commencée (la première avant elle).
	function questionA( t ) {
		var n = 0;
		questions.forEach( function ( q, i ) {
			if ( q.a <= t + 0.05 ) {
				n = i;
			}
		} );
		return n;
	}

	// La frise : un segment par question, séparés d'un blanc, chacun avec sa part déjà vue.
	var segments = [];
	function poserSegments() {
		if ( ! video.duration || segments.length ) {
			return;
		}
		var debuts = questions.length ? questions.map( function ( q ) {
			return q.a;
		} ) : [ 0 ];
		debuts[ 0 ] = 0;
		debuts.forEach( function ( a, i ) {
			var b = i + 1 < debuts.length ? debuts[ i + 1 ] : video.duration;
			var seg = document.createElement( 'span' );
			seg.className = 'er-st-segment';
			seg.style.left = ( ( a / video.duration ) * 100 ).toFixed( 3 ) + '%';
			seg.style.width = ( ( ( b - a ) / video.duration ) * 100 ).toFixed( 3 ) + '%';
			if ( 0 === i ) {
				seg.style.borderLeftWidth = '0';
			}
			if ( i === debuts.length - 1 ) {
				seg.style.borderRightWidth = '0';
			}
			var lu = document.createElement( 'span' );
			lu.className = 'er-st-segment-fait';
			seg.appendChild( lu );
			frise.appendChild( seg );
			segments.push( { a: a, b: b, el: seg, lu: lu } );
		} );
		frise.classList.add( 'est-decoupee' );
	}
	function majFrise( t ) {
		if ( ! video.duration ) {
			return;
		}
		fait.style.width = Math.min( 100, ( t / video.duration ) * 100 ).toFixed( 2 ) + '%';
		segments.forEach( function ( g ) {
			g.lu.style.width = ( Math.max( 0, Math.min( 1, ( t - g.a ) / ( g.b - g.a ) ) ) * 100 ).toFixed( 2 ) + '%';
		} );
	}

	// Au survol de la frise, comme les chapitres de YouTube : le segment s'épaissit, et au-dessus, la question posée à
	// ce moment et le minutage.
	function mmss( t ) {
		var s = Math.floor( t % 60 );
		return Math.floor( t / 60 ) + ':' + ( s < 10 ? '0' : '' ) + s;
	}
	var survole = -1;
	frise.addEventListener( 'mousemove', function ( e ) {
		var r = frise.getBoundingClientRect();
		if ( ! video.duration || ! r.width ) {
			return;
		}
		var x = Math.max( 0, Math.min( r.width, e.clientX - r.left ) );
		var t = ( x / r.width ) * video.duration;
		var n = questionA( t );
		if ( n !== survole ) {
			survole = n;
			segments.forEach( function ( g, i ) {
				g.el.classList.toggle( 'est-survole', i === n );
			} );
			bulle.querySelector( '.er-st-bulle-q' ).innerHTML = questions[ n ] ? morceau( questions[ n ].t ) : '';
		}
		bulle.querySelector( '.er-st-bulle-temps' ).textContent = mmss( t );
		bulle.hidden = false;
		var demi = bulle.offsetWidth / 2;
		var zr = zone.getBoundingClientRect();
		var gauche = r.left - zr.left + x;
		bulle.style.left = Math.max( demi, Math.min( zr.width - demi, gauche ) ).toFixed( 0 ) + 'px';
	} );
	frise.addEventListener( 'mouseleave', function () {
		bulle.hidden = true;
		survole = -1;
		segments.forEach( function ( g ) {
			g.el.classList.remove( 'est-survole' );
		} );
	} );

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

	// À chaque moment : la frise, le carton, le sous-titre ; quand la réplique change, le texte et le sommaire.
	var vu = -2;
	function maj() {
		var t = video.currentTime || 0;
		majFrise( t );
		majCarton( t );
		var k = courant( t );
		sous.hidden = k < 0 || ! cues[ k ] || t > cues[ k ].b + 0.4;
		if ( k === vu ) {
			return;
		}
		vu = k;
		var c = cues[ k ];
		sous.innerHTML = c ? morceau( c.t ) : '';
		sous.classList.toggle( 'est-question', !! ( c && c.q ) );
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
		var q = -1;
		sommaire.forEach( function ( el, i ) {
			if ( k >= 0 && parseFloat( el.getAttribute( 'data-a' ) ) <= cues[ k ].a + 0.05 ) {
				q = i;
			}
		} );
		sommaire.forEach( function ( el, i ) {
			if ( i === q ) {
				el.setAttribute( 'aria-current', 'true' );
			} else {
				el.removeAttribute( 'aria-current' );
			}
		} );
	}

	// Pendant la lecture, une image sur deux plutôt que quatre fois par seconde : le sous-titre change avec la voix.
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
		reveiller();
	} );
	video.addEventListener( 'pause', function () {
		salle.classList.remove( 'est-en-lecture' );
		boutonLecture.setAttribute( 'aria-label', salle.getAttribute( 'data-lire' ) );
		reveiller();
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
		poserSegments();
		maj();
	} );
	if ( video.readyState >= 1 ) {
		poserSegments();
	}

	// Une adresse ?t=90 (un chapitre, dans les résultats de Google) : la vidéo attend à ce moment-là qu'on la lance.
	var depart = parseInt( new URLSearchParams( window.location.search ).get( 't' ), 10 );
	if ( depart > 0 ) {
		var poser = function () {
			try {
				video.currentTime = depart;
			} catch ( e ) {}
			maj();
		};
		if ( video.readyState >= 1 ) {
			poser();
		} else {
			video.addEventListener( 'loadedmetadata', poser, { once: true } );
		}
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
	boutonReculer.addEventListener( 'click', function () {
		aller( Math.max( 0, ( video.currentTime || 0 ) - 10 ) );
	} );
	boutonSuivante.addEventListener( 'click', function () {
		var t = video.currentTime || 0;
		for ( var i = 0; i < questions.length; i++ ) {
			if ( questions[ i ].a > t + 0.5 ) {
				aller( questions[ i ].a );
				return;
			}
		}
	} );
	frise.addEventListener( 'click', function ( e ) {
		var r = frise.getBoundingClientRect();
		if ( ! video.duration || ! r.width ) {
			return;
		}
		aller( Math.max( 0, Math.min( 0.995, ( e.clientX - r.left ) / r.width ) ) * video.duration );
	} );

	// Le son, et son volume (le curseur ; à zéro, la vidéo est muette).
	function majSon() {
		var muet = video.muted || 0 === video.volume;
		salle.classList.toggle( 'est-muette', muet );
		boutonSon.setAttribute( 'aria-label', salle.getAttribute( muet ? 'data-son' : 'data-muet' ) );
		volume.value = muet ? 0 : video.volume;
	}
	boutonSon.addEventListener( 'click', function () {
		if ( video.muted || 0 === video.volume ) {
			video.muted = false;
			if ( 0 === video.volume ) {
				video.volume = 1;
			}
		} else {
			video.muted = true;
		}
		majSon();
	} );
	volume.addEventListener( 'input', function () {
		var v = parseFloat( volume.value ) || 0;
		video.volume = v;
		video.muted = 0 === v;
		majSon();
	} );

	// Les sous-titres sur l'image : montrés d'abord ; le choix est gardé pour la visite suivante.
	function majSt( montres ) {
		salle.classList.toggle( 'sans-sous-titres', ! montres );
		boutonSt.setAttribute( 'aria-pressed', montres ? 'true' : 'false' );
		if ( piste ) {
			piste.mode = montres && piste.mode === 'showing' ? 'showing' : 'hidden';
		}
	}
	var gardes = true;
	try {
		gardes = '0' !== window.localStorage.getItem( 'er-sous-titres' );
	} catch ( e ) {}
	boutonSt.addEventListener( 'click', function () {
		var montres = salle.classList.contains( 'sans-sous-titres' );
		majSt( montres );
		try {
			window.localStorage.setItem( 'er-sous-titres', montres ? '1' : '0' );
		} catch ( e ) {}
	} );

	// Le plein écran : l'image et ses commandes, posées sur l'image, qui s'effacent quand la souris ne bouge plus. Sur
	// l'iPhone (pas de plein écran d'un élément), celui du téléphone, avec la piste de texte ci-dessous.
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
	majSt( gardes );
	video.addEventListener( 'webkitbeginfullscreen', function () {
		if ( piste && ! salle.classList.contains( 'sans-sous-titres' ) ) {
			piste.mode = 'showing';
		}
	} );
	video.addEventListener( 'webkitendfullscreen', function () {
		if ( piste ) {
			piste.mode = 'hidden';
		}
	} );
	function enPlein() {
		return ( document.fullscreenElement || document.webkitFullscreenElement ) === ecran;
	}
	boutonPlein.addEventListener( 'click', function () {
		if ( document.fullscreenElement || document.webkitFullscreenElement ) {
			( document.exitFullscreen || document.webkitExitFullscreen ).call( document );
			return;
		}
		var demande = ecran.requestFullscreen || ecran.webkitRequestFullscreen;
		if ( demande ) {
			var p = demande.call( ecran );
			if ( p && p.catch ) {
				p.catch( function () {} );
			}
			return;
		}
		if ( video.webkitEnterFullscreen ) {
			video.webkitEnterFullscreen();
		}
	} );
	var attente = 0;
	function reveiller() {
		ecran.classList.remove( 'est-calme' );
		window.clearTimeout( attente );
		if ( enPlein() && ! video.paused ) {
			attente = window.setTimeout( function () {
				if ( ! bulle.hidden || ecran.querySelector( '.er-st-commandes:hover, .er-st-commandes :focus-visible' ) ) {
					reveiller();
					return;
				}
				ecran.classList.add( 'est-calme' );
			}, 2600 );
		}
	}
	ecran.addEventListener( 'mousemove', reveiller );
	ecran.addEventListener( 'keydown', reveiller );
	function surPlein() {
		var plein = enPlein();
		ecran.classList.toggle( 'est-plein-ecran', plein );
		boutonPlein.setAttribute( 'aria-label', salle.getAttribute( plein ? 'data-sortir' : 'data-plein' ) );
		reveiller();
	}
	document.addEventListener( 'fullscreenchange', surPlein );
	document.addEventListener( 'webkitfullscreenchange', surPlein );

	// Une phrase ou une question : la vidéo y va ; si la salle n'est plus à l'écran, on y remonte.
	function remonter() {
		var r = ecran.getBoundingClientRect();
		if ( r.top < 0 || r.bottom > window.innerHeight ) {
			window.scrollTo( { top: Math.max( 0, window.scrollY + salle.getBoundingClientRect().top ), behavior: calme ? 'auto' : 'smooth' } );
		}
	}
	vers.concat( sommaire ).forEach( function ( el ) {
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
