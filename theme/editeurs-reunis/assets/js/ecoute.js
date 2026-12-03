/**
 * L'écoute sur tout le site (inc/ecoute.php ; planche « PB5 », 3 déc. 2026).
 *
 * - La barre : un épisode lancé depuis la page des podcasts (un lien marqué data-ec="série|épisode") se joue ici. À
 *   l'ordinateur, la barre à la pochette qui déborde, qu'un chevron replie en pastille dans le coin (le choix est
 *   gardé) ; au téléphone, la pastille seule.
 * - D'une page à l'autre : l'écoute est gardée dans la session de l'onglet (l'épisode, la seconde, en pause ou non).
 *   Pendant qu'on écoute, les liens du site se chargent sans recharger la page entière : le contenu change, la barre
 *   et le son restent. Au moindre doute (une page qui demande d'autres scripts, une erreur), la page se charge en
 *   entier et l'écoute reprend à la seconde près ; si le navigateur refuse de la relancer seul, un toucher suffit.
 * - La seconde où l'on s'est arrêté dans chaque épisode est gardée sur l'appareil : « Reprendre à 4:12 ».
 * - Les commandes du système (écran verrouillé, touches multimédia) : Media Session.
 */
( function () {
	'use strict';

	var R = window.erEcoute || {};
	var T = R.textes || {};
	var CLE = 'er-ecoute';
	var CLE_POS = 'er-ecoute-positions';
	var CLE_REPLIE = 'er-ecoute-replie';
	var CLE_VITESSE = 'er-ecoute-vitesse';

	function lire( stockage, cle, defaut ) {
		try {
			var v = stockage.getItem( cle );
			return v ? JSON.parse( v ) : defaut;
		} catch ( e ) {
			return defaut;
		}
	}
	function ecrire( stockage, cle, valeur ) {
		try {
			if ( null === valeur ) {
				stockage.removeItem( cle );
			} else {
				stockage.setItem( cle, JSON.stringify( valeur ) );
			}
		} catch ( e ) {}
	}
	function temps( s ) {
		s = Math.max( 0, Math.floor( s || 0 ) );
		var h = Math.floor( s / 3600 );
		var m = Math.floor( ( s % 3600 ) / 60 );
		var r = s % 60;
		return ( h ? h + ':' + ( m < 10 ? '0' : '' ) : '' ) + m + ':' + ( r < 10 ? '0' : '' ) + r;
	}
	function format( modele ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( modele || '' ).replace( /%(\d+\$)?[sd]/g, function ( tout, pos ) {
			return pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
		} );
	}

	var NS = 'http://www.w3.org/2000/svg';
	function picto( d, taille ) {
		var svg = document.createElementNS( NS, 'svg' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'width', taille || 20 );
		svg.setAttribute( 'height', taille || 20 );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		svg.innerHTML = d;
		return svg;
	}
	var P = {
		lire: '<path d="M7 4.5v15l12.5-7.5z" fill="currentColor"/>',
		pause: '<path d="M8 5v14M16 5v14" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
		avant: '<path d="M6 5v14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" fill="none"/><path d="M19 5.5v13L8.5 12z" fill="currentColor"/>',
		apres: '<path d="M18 5v14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" fill="none"/><path d="M5 5.5v13L15.5 12z" fill="currentColor"/>',
		recul: '<g fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12a8 8 0 1 0 2.4-5.7"/><path d="M4 4v4.5h4.5"/></g>',
		avance: '<g fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12a8 8 0 1 1-2.4-5.7"/><path d="M20 4v4.5h-4.5"/></g>',
		bas: '<path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
		haut: '<path d="M6 15l6-6 6 6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
		croix: '<path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'
	};

	// Les ondes dessinées d'un épisode (toujours les mêmes pour lui), en attendant celles du fichier.
	function ondes( graine, n ) {
		var svg = document.createElementNS( NS, 'svg' );
		svg.setAttribute( 'viewBox', '0 0 ' + ( n * 10 ) + ' 100' );
		svg.setAttribute( 'preserveAspectRatio', 'none' );
		svg.setAttribute( 'aria-hidden', 'true' );
		var x = graine % 997 || 7;
		var env = 0.6;
		var html = '';
		for ( var i = 0; i < n; i++ ) {
			x = ( x * 16807 ) % 2147483647;
			var r = x / 2147483647;
			env = Math.min( 1, Math.max( 0.3, env + ( r - 0.5 ) * 0.3 ) );
			var v = env * ( 0.45 + 0.55 * Math.abs( Math.sin( i * 0.7 + r * 3 ) ) );
			var h = Math.max( 8, Math.round( v * 100 ) );
			html += '<rect x="' + ( i * 10 + 2.5 ) + '" y="' + ( ( 100 - h ) / 2 ) + '" width="5" height="' + h + '"/>';
		}
		svg.innerHTML = html;
		return svg;
	}

	function el( balise, classe, attrs ) {
		var e = document.createElement( balise );
		if ( classe ) {
			e.className = classe;
		}
		Object.keys( attrs || {} ).forEach( function ( k ) {
			e.setAttribute( k, attrs[ k ] );
		} );
		return e;
	}
	function bouton( classe, etiquette, d, taille ) {
		var b = el( 'button', 'er-ec-bouton ' + classe, { type: 'button', 'aria-label': etiquette } );
		b.appendChild( picto( d, taille ) );
		return b;
	}

	/* L'état ---------------------------------------------------------------------------------------------------- */

	// { serie: { slug, nom, pochette }, episodes: [ { id, n, titre, lien, src, duree } ], i, t, joue }
	var etat = lire( window.sessionStorage, CLE, null );
	var positions = lire( window.localStorage, CLE_POS, {} );
	var audio = new Audio();
	audio.preload = 'metadata';
	var barre = null;
	var refs = {};
	var derniereSauvegarde = 0;

	function episode() {
		return etat && etat.episodes ? etat.episodes[ etat.i ] : null;
	}
	function sauver( force ) {
		var maintenant = Date.now();
		if ( ! force && maintenant - derniereSauvegarde < 2000 ) {
			return;
		}
		derniereSauvegarde = maintenant;
		var ep = episode();
		if ( ! ep ) {
			ecrire( window.sessionStorage, CLE, null );
			return;
		}
		etat.t = audio.currentTime || etat.t || 0;
		etat.joue = ! audio.paused;
		ecrire( window.sessionStorage, CLE, etat );
		var d = audio.duration;
		if ( d && etat.t > d - 15 ) {
			delete positions[ ep.id ]; // Fini : on recommencera au début.
		} else if ( etat.t > 5 ) {
			positions[ ep.id ] = Math.floor( etat.t );
		}
		ecrire( window.localStorage, CLE_POS, positions );
	}

	/* La barre -------------------------------------------------------------------------------------------------- */

	function construire() {
		if ( barre ) {
			return;
		}
		barre = el( 'div', 'er-ec', { id: 'er-ec', role: 'region', 'aria-label': T.region || 'Écoute' } );
		refs.pochette = el( 'a', 'er-ec-pochette', { tabindex: '-1', 'aria-hidden': 'true' } );
		var texte = el( 'div', 'er-ec-texte' );
		refs.sur = el( 'p', 'er-ec-sur' );
		refs.titre = el( 'a', 'er-ec-titre' );
		texte.appendChild( refs.sur );
		texte.appendChild( refs.titre );
		var boutons = el( 'div', 'er-ec-boutons' );
		refs.avant = bouton( 'er-ec-avant', T.avant, P.avant, 20 );
		refs.lecture = bouton( 'er-ec-lecture', T.lire, P.lire, 20 );
		refs.apres = bouton( 'er-ec-apres', T.apres, P.apres, 20 );
		boutons.appendChild( refs.avant );
		boutons.appendChild( refs.lecture );
		boutons.appendChild( refs.apres );
		var frise = el( 'div', 'er-ec-frise' );
		refs.ondes = el( 'div', 'er-ec-ondes', { role: 'slider', tabindex: '0', 'aria-label': T.position || '', 'aria-valuemin': '0' } );
		refs.fond = el( 'span', 'er-ec-ondes-fond' );
		refs.lu = el( 'span', 'er-ec-ondes-lu' );
		refs.ondes.appendChild( refs.fond );
		refs.ondes.appendChild( refs.lu );
		var tps = el( 'div', 'er-ec-temps' );
		refs.ecoule = el( 'span', 'er-ec-ecoule' );
		refs.total = el( 'span', 'er-ec-total' );
		tps.appendChild( refs.ecoule );
		tps.appendChild( refs.total );
		frise.appendChild( refs.ondes );
		frise.appendChild( tps );
		refs.recul = bouton( 'er-ec-recul', T.recul, P.recul, 20 );
		refs.avance = bouton( 'er-ec-avance', T.avance, P.avance, 20 );
		refs.replier = bouton( 'er-ec-replier', T.replier, P.bas, 22 );
		refs.fermer = bouton( 'er-ec-fermer', T.fermer, P.croix, 18 );
		[ refs.pochette, texte, boutons, frise, refs.recul, refs.avance, refs.replier, refs.fermer ].forEach( function ( e ) {
			barre.appendChild( e );
		} );
		document.body.appendChild( barre );

		refs.lecture.addEventListener( 'click', basculer );
		refs.avant.addEventListener( 'click', precedent );
		refs.apres.addEventListener( 'click', suivant );
		refs.recul.addEventListener( 'click', function () {
			sauter( -15 );
		} );
		refs.avance.addEventListener( 'click', function () {
			sauter( 30 );
		} );
		refs.replier.addEventListener( 'click', function () {
			replier( ! barre.classList.contains( 'est-repliee' ) );
		} );
		refs.fermer.addEventListener( 'click', fermer );
		refs.ondes.addEventListener( 'click', function ( e ) {
			var r = refs.ondes.getBoundingClientRect();
			if ( audio.duration && r.width ) {
				audio.currentTime = Math.max( 0, Math.min( 1, ( e.clientX - r.left ) / r.width ) ) * audio.duration;
			}
		} );
		refs.ondes.addEventListener( 'keydown', function ( e ) {
			var pas = { ArrowLeft: -5, ArrowDown: -5, ArrowRight: 5, ArrowUp: 5, PageDown: -30, PageUp: 30 }[ e.key ];
			if ( pas ) {
				e.preventDefault();
				sauter( pas );
			} else if ( 'Home' === e.key ) {
				e.preventDefault();
				audio.currentTime = 0;
			} else if ( 'End' === e.key && audio.duration ) {
				e.preventDefault();
				audio.currentTime = Math.max( 0, audio.duration - 1 );
			}
		} );
		replier( !! lire( window.localStorage, CLE_REPLIE, false ), true );
	}

	function afficher() {
		var ep = episode();
		if ( ! ep ) {
			return;
		}
		construire();
		document.documentElement.classList.add( 'er-ec-ouverte' );
		barre.hidden = false;
		var serie = etat.serie || {};
		refs.pochette.setAttribute( 'href', ep.lien );
		refs.pochette.innerHTML = '';
		if ( serie.pochette ) {
			refs.pochette.appendChild( el( 'img', '', { src: serie.pochette, alt: '', decoding: 'async' } ) );
		} else {
			var vide = el( 'span', 'er-ec-pochette-vide' );
			vide.appendChild( ondes( ep.id, 16 ) );
			refs.pochette.appendChild( vide );
		}
		refs.sur.textContent = ( serie.nom || '' ) + ( ep.n ? ' · ' + format( T.episode, ep.n ) : '' );
		refs.titre.textContent = ep.titre;
		refs.titre.setAttribute( 'href', ep.lien );
		refs.fond.innerHTML = '';
		refs.lu.innerHTML = '';
		refs.fond.appendChild( ondes( ep.id, 90 ) );
		refs.lu.appendChild( ondes( ep.id, 90 ) );
		refs.avant.disabled = false;
		refs.apres.disabled = ! jouable( etat.i + 1 );
		progres();
		icone();
		session( ep, serie );
		marquer();
		annoncer();
	}

	function icone() {
		if ( ! barre ) {
			return;
		}
		var joue = ! audio.paused;
		refs.lecture.innerHTML = '';
		refs.lecture.appendChild( picto( joue ? P.pause : P.lire, 20 ) );
		refs.lecture.setAttribute( 'aria-label', joue ? T.pause : T.lire );
		barre.classList.toggle( 'est-en-pause', ! joue );
		marquer();
	}

	function progres() {
		if ( ! barre ) {
			return;
		}
		var ep = episode();
		var d = audio.duration || ( ep && ep.duree ? ep.duree * 60 : 0 );
		var t = audio.currentTime || ( etat && etat.t ) || 0;
		refs.ondes.style.setProperty( '--er-ec-p', ( d ? Math.min( 100, ( t / d ) * 100 ) : 0 ) + '%' );
		refs.ecoule.textContent = temps( t );
		refs.total.textContent = d ? temps( d ) : '';
		refs.ondes.setAttribute( 'aria-valuemax', String( Math.round( d ) ) );
		refs.ondes.setAttribute( 'aria-valuenow', String( Math.round( t ) ) );
		refs.ondes.setAttribute( 'aria-valuetext', d ? format( T.sur, temps( t ), temps( d ) ) : temps( t ) );
		var reprise = document.querySelector( '[data-ec-ligne].est-en-cours .er-pc-reprise' );
		if ( reprise ) {
			reprise.textContent = ( T.enCours || '' ) + ' · ' + temps( t );
		}
	}

	function replier( oui, sansSauver ) {
		construire();
		barre.classList.toggle( 'est-repliee', oui );
		document.documentElement.classList.toggle( 'er-ec-repliee', oui );
		refs.replier.innerHTML = '';
		refs.replier.appendChild( picto( oui ? P.haut : P.bas, 22 ) );
		refs.replier.setAttribute( 'aria-label', oui ? T.deplier : T.replier );
		refs.replier.setAttribute( 'aria-expanded', oui ? 'false' : 'true' );
		if ( ! sansSauver ) {
			ecrire( window.localStorage, CLE_REPLIE, oui );
		}
	}

	/* L'écoute -------------------------------------------------------------------------------------------------- */

	function jouable( i ) {
		return !! ( etat && etat.episodes[ i ] && etat.episodes[ i ].src );
	}

	function charger( i, depuis, lancer ) {
		etat.i = i;
		var ep = episode();
		audio.src = ep.src;
		audio.defaultPlaybackRate = audio.playbackRate = parseFloat( lire( window.localStorage, CLE_VITESSE, 1 ) ) || 1;
		etat.t = 'number' === typeof depuis ? depuis : ( positions[ ep.id ] || 0 );
		var poser = function () {
			if ( etat.t ) {
				try {
					audio.currentTime = etat.t;
				} catch ( e ) {}
			}
		};
		if ( audio.readyState >= 1 ) {
			poser();
		} else {
			audio.addEventListener( 'loadedmetadata', poser, { once: true } );
		}
		afficher();
		if ( lancer ) {
			jouer();
		}
		sauver( true );
	}

	function jouer() {
		var promesse = audio.play();
		if ( promesse && promesse.catch ) {
			promesse.catch( function () {
				// Le navigateur refuse de lancer le son sans un geste : la barre attend un toucher.
				if ( barre ) {
					barre.classList.add( 'est-a-relancer' );
				}
				icone();
			} );
		}
	}

	function basculer() {
		if ( audio.paused ) {
			jouer();
		} else {
			audio.pause();
		}
	}
	function sauter( s ) {
		if ( ! isNaN( audio.duration ) ) {
			audio.currentTime = Math.max( 0, Math.min( audio.duration - 0.5, audio.currentTime + s ) );
		}
	}
	function precedent() {
		if ( audio.currentTime > 5 || ! jouable( etat.i - 1 ) ) {
			audio.currentTime = 0;
			return;
		}
		charger( etat.i - 1, 0, true );
	}
	function suivant() {
		if ( jouable( etat.i + 1 ) ) {
			charger( etat.i + 1, 0, true );
		}
	}
	function fermer() {
		audio.pause();
		sauver( true );
		etat = null;
		ecrire( window.sessionStorage, CLE, null );
		if ( barre ) {
			barre.hidden = true;
		}
		document.documentElement.classList.remove( 'er-ec-ouverte' );
		if ( 'mediaSession' in navigator ) {
			navigator.mediaSession.metadata = null;
		}
		marquer();
		annoncer();
	}

	audio.addEventListener( 'play', function () {
		if ( barre ) {
			barre.classList.remove( 'est-a-relancer' );
		}
		// Un seul son à la fois : les lecteurs de la page se taisent.
		document.querySelectorAll( 'audio, video' ).forEach( function ( m ) {
			if ( ! m.paused ) {
				m.pause();
			}
		} );
		icone();
		sauver( true );
	} );
	audio.addEventListener( 'pause', function () {
		icone();
		sauver( true );
	} );
	audio.addEventListener( 'timeupdate', function () {
		progres();
		sauver();
	} );
	audio.addEventListener( 'loadedmetadata', progres );
	// Le gros plan d'un épisode (assets/js/gros-plan.js) suit l'écoute.
	[ 'play', 'pause', 'timeupdate', 'loadedmetadata', 'seeked', 'ratechange', 'ended' ].forEach( function ( type ) {
		audio.addEventListener( type, annoncer );
	} );
	audio.addEventListener( 'ended', function () {
		var ep = episode();
		if ( ep ) {
			delete positions[ ep.id ];
			ecrire( window.localStorage, CLE_POS, positions );
		}
		if ( jouable( etat.i + 1 ) ) {
			charger( etat.i + 1, 0, true );
		} else {
			icone();
			sauver( true );
		}
	} );
	audio.addEventListener( 'error', function () {
		if ( barre && audio.src ) {
			refs.sur.textContent = T.erreur || '';
		}
	} );
	window.addEventListener( 'pagehide', function () {
		sauver( true );
	} );
	// Et quand un lecteur de la page se lance (une vidéo, un enregistrement), la barre se met en pause.
	document.addEventListener( 'play', function ( e ) {
		if ( e.target !== audio && ! audio.paused ) {
			audio.pause();
		}
	}, true );

	// Les commandes du système : l'écran verrouillé, les touches multimédia.
	function session( ep, serie ) {
		if ( ! ( 'mediaSession' in navigator ) || ! window.MediaMetadata ) {
			return;
		}
		navigator.mediaSession.metadata = new window.MediaMetadata( {
			title: ep.titre,
			artist: serie.nom || '',
			album: 'Centre Soljenitsyne',
			artwork: serie.pochette ? [ { src: serie.pochette, sizes: '768x768' } ] : []
		} );
		var actions = {
			play: jouer,
			pause: function () {
				audio.pause();
			},
			previoustrack: precedent,
			nexttrack: suivant,
			seekbackward: function () {
				sauter( -15 );
			},
			seekforward: function () {
				sauter( 30 );
			}
		};
		Object.keys( actions ).forEach( function ( a ) {
			try {
				navigator.mediaSession.setActionHandler( a, actions[ a ] );
			} catch ( e ) {}
		} );
	}

	/* La page des podcasts : les liens qui jouent sur place, l'épisode en cours, « Reprendre à … » --------------- */

	function donnees() {
		var n = document.getElementById( 'er-ec-donnees' );
		if ( ! n ) {
			return null;
		}
		try {
			return JSON.parse( n.textContent );
		} catch ( e ) {
			return null;
		}
	}

	function marquer() {
		var ep = episode();
		document.querySelectorAll( '[data-ec-ligne]' ).forEach( function ( ligne ) {
			var id = parseInt( ligne.getAttribute( 'data-ec-ligne' ), 10 );
			var ici = !! ( ep && ep.id === id );
			ligne.classList.toggle( 'est-en-cours', ici );
			var rond = ligne.querySelector( '.er-pc-rond[data-ec]' );
			if ( rond ) {
				var joue = ici && ! audio.paused;
				rond.classList.toggle( 'est-en-lecture', joue );
				rond.innerHTML = '';
				rond.appendChild( picto( joue ? P.pause : P.lire, 18 ) );
				if ( ! rond.hasAttribute( 'data-ec-etiquette' ) ) {
					rond.setAttribute( 'data-ec-etiquette', rond.getAttribute( 'aria-label' ) || '' );
				}
				rond.setAttribute( 'aria-label', joue ? T.pause : rond.getAttribute( 'data-ec-etiquette' ) );
			}
			var texte = ligne.querySelector( '.er-pc-ligne-texte' );
			var reprise = ligne.querySelector( '.er-pc-reprise' );
			var pos = positions[ id ];
			var mot = ici ? ( T.enCours || '' ) + ' · ' + temps( audio.currentTime || ( etat && etat.t ) ) : ( pos ? format( T.reprendre, temps( pos ) ) : '' );
			if ( mot && texte ) {
				if ( ! reprise ) {
					reprise = el( 'p', 'er-pc-reprise' );
					texte.appendChild( reprise );
				}
				reprise.textContent = mot;
			} else if ( reprise ) {
				reprise.remove();
			}
		} );
	}

	// Lance un épisode (« série|identifiant », les données de la page) ; le même épisode : pause ou reprise.
	// depuis : la seconde où commencer (sinon là où on s'était arrêté). Faux si la page ne le connaît pas.
	function lancerCle( cle, depuis ) {
		var d = donnees();
		var morceaux = String( cle ).split( '|' );
		var serie = d && d[ morceaux[ 0 ] ];
		if ( ! serie ) {
			return false;
		}
		var i = -1;
		serie.episodes.forEach( function ( ep, j ) {
			if ( String( ep.id ) === morceaux[ 1 ] ) {
				i = j;
			}
		} );
		if ( i < 0 || ! serie.episodes[ i ].src ) {
			return false;
		}
		var cur = episode();
		if ( cur && cur.id === serie.episodes[ i ].id ) {
			if ( 'number' === typeof depuis ) {
				aller( depuis );
				jouer();
			} else {
				basculer(); // Le même épisode : le rond met en pause ou relance.
			}
			return true;
		}
		etat = { serie: { slug: morceaux[ 0 ], nom: serie.nom, pochette: serie.pochette }, episodes: serie.episodes, i: i, t: 0, joue: false };
		charger( i, depuis, true );
		return true;
	}
	function aller( t ) {
		if ( ! isNaN( audio.duration ) && audio.duration ) {
			audio.currentTime = Math.max( 0, Math.min( audio.duration - 0.5, t ) );
		} else if ( etat ) {
			etat.t = t;
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var lien = e.target.closest && e.target.closest( 'a[data-ec]' );
		if ( ! lien || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		if ( lancerCle( lien.getAttribute( 'data-ec' ) ) ) {
			e.preventDefault();
		}
	} );

	/* Pour le gros plan d'un épisode (assets/js/gros-plan.js) : l'état de l'écoute, des commandes, et l'évènement
	   « er:ecoute » sur le document à chaque changement. ------------------------------------------------------------ */

	function etatPublic() {
		var ep = episode();
		if ( ! ep ) {
			return null;
		}
		return {
			id: ep.id,
			t: audio.currentTime || etat.t || 0,
			duree: audio.duration || ( ep.duree ? ep.duree * 60 : 0 ),
			joue: ! audio.paused,
			vitesse: audio.playbackRate || 1
		};
	}
	function annoncer() {
		var ev;
		try {
			ev = new CustomEvent( 'er:ecoute', { detail: etatPublic() } );
		} catch ( e ) {
			return;
		}
		document.dispatchEvent( ev );
	}
	window.erEcouteApi = {
		etat: etatPublic,
		position: function ( id ) {
			return positions[ id ] || 0;
		},
		lancer: lancerCle,
		basculer: basculer,
		sauter: sauter,
		aller: aller,
		vitesse: function ( v ) {
			ecrire( window.localStorage, CLE_VITESSE, v );
			if ( episode() ) {
				audio.defaultPlaybackRate = audio.playbackRate = v;
			} else {
				annoncer();
			}
		},
		vitesseVoulue: function () {
			return parseFloat( lire( window.localStorage, CLE_VITESSE, 1 ) ) || 1;
		},
		// Le gros plan montre l'épisode qui joue : la barre s'efface tant qu'il est à l'écran.
		cacher: function ( oui ) {
			document.documentElement.classList.toggle( 'er-ec-cachee', !! oui );
		}
	};

	/* D'une page à l'autre sans couper le son ------------------------------------------------------------------- */

	var aPart = R.aPart || [];
	function navigable( lien ) {
		if ( ! lien || lien.target && '_self' !== lien.target || lien.hasAttribute( 'download' ) ) {
			return false;
		}
		var url;
		try {
			url = new URL( lien.href, window.location.href );
		} catch ( e ) {
			return false;
		}
		if ( url.origin !== window.location.origin || ! /^https?:$/.test( url.protocol ) ) {
			return false;
		}
		if ( url.pathname === window.location.pathname && url.search === window.location.search && url.hash ) {
			return false; // Une ancre de la même page.
		}
		if ( /\/(wp-admin|wp-login\.php|wp-json|feed)\b/.test( url.pathname ) || /\.(pdf|jpe?g|png|gif|webp|svg|zip|mp3|mp4|m4a|xml|txt)$/i.test( url.pathname ) ) {
			return false;
		}
		if ( /[?&](add-to-cart|remove_item|wc-ajax|er_redige)=/.test( url.search ) ) {
			return false;
		}
		for ( var k = 0; k < aPart.length; k++ ) {
			if ( aPart[ k ] && '/' !== aPart[ k ] && 0 === url.pathname.indexOf( aPart[ k ] ) ) {
				return false;
			}
		}
		return url;
	}

	// Les scripts qu'on peut relancer sur un contenu neuf : ceux du thème et des extensions de la maison.
	function aNous( src ) {
		return /\/wp-content\/(themes\/editeurs-reunis|plugins\/er-)/.test( src );
	}
	function sansVersion( src ) {
		return String( src ).split( '#' )[ 0 ].replace( /([?&])ver=[^&]*&?/, '$1' ).replace( /[?&]$/, '' );
	}

	var enCours = null;
	var affichee = window.location.pathname + window.location.search; // La page dont le contenu est à l'écran.
	function naviguer( url, pousser, y ) {
		var cible = url.href;
		if ( enCours ) {
			enCours.abort();
		}
		if ( pousser ) {
			// La page qu'on quitte garde l'endroit où on en était, pour le retour en arrière.
			try {
				window.history.replaceState( Object.assign( {}, window.history.state, { erEcoute: true, erY: Math.round( window.scrollY ) } ), '' );
			} catch ( e ) {}
		}
		var ctrl = window.AbortController ? new AbortController() : null;
		enCours = ctrl;
		document.documentElement.classList.add( 'er-ec-chargement' );
		window.fetch( cible, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined, headers: { 'X-Requested-With': 'er-ecoute' } } )
			.then( function ( rep ) {
				var type = rep.headers.get( 'content-type' ) || '';
				if ( ! rep.ok || -1 === type.indexOf( 'text/html' ) || rep.redirected && new URL( rep.url ).origin !== window.location.origin ) {
					throw new Error( 'page' );
				}
				return rep.text().then( function ( html ) {
					return { html: html, url: rep.url || cible };
				} );
			} )
			.then( function ( r ) {
				return remplacer( r.html, r.url, url.hash, pousser, y );
			} )
			.catch( function ( err ) {
				if ( err && 'AbortError' === err.name ) {
					return;
				}
				sauver( true );
				window.location.href = cible; // En entier ; l'écoute reprendra à la seconde.
			} )
			.then( function () {
				document.documentElement.classList.remove( 'er-ec-chargement' );
			} );
	}

	// Les feuilles de style que la page neuve demande en plus : on les attend (un peu) avant de la montrer.
	function feuillesNeuves( doc, url ) {
		var tete = document.head;
		var feuilles = {};
		tete.querySelectorAll( 'link[rel="stylesheet"]' ).forEach( function ( l ) {
			feuilles[ sansVersion( l.href ) ] = true;
		} );
		var attentes = [];
		doc.head.querySelectorAll( 'link[rel="stylesheet"]' ).forEach( function ( l ) {
			if ( feuilles[ sansVersion( new URL( l.getAttribute( 'href' ), url ).href ) ] ) {
				return;
			}
			var n = document.importNode( l, true );
			attentes.push( new Promise( function ( fin ) {
				n.addEventListener( 'load', fin );
				n.addEventListener( 'error', fin );
				window.setTimeout( fin, 2500 );
			} ) );
			tete.appendChild( n );
		} );
		return Promise.all( attentes );
	}

	function remplacer( html, url, ancre, pousser, y ) {
		var doc = new DOMParser().parseFromString( html, 'text/html' );
		if ( ! doc.body || ! doc.head ) {
			throw new Error( 'page' );
		}
		// Une page qui demande des scripts qu'on n'a pas, d'ailleurs que de la maison, ou des modules (les blocs
		// interactifs de WordPress ne se réveillent qu'au chargement) : on la charge en entier.
		if ( doc.querySelector( 'script[type="module"], script[type="importmap"]' ) ) {
			throw new Error( 'modules' );
		}
		var charges = {};
		document.querySelectorAll( 'script[src]' ).forEach( function ( s ) {
			charges[ sansVersion( s.src ) ] = true;
		} );
		var manque = Array.prototype.some.call( doc.querySelectorAll( 'script[src]' ), function ( s ) {
			var src = new URL( s.getAttribute( 'src' ), url ).href;
			return ! charges[ sansVersion( src ) ] && ! aNous( src );
		} );
		if ( manque ) {
			throw new Error( 'scripts' );
		}
		return feuillesNeuves( doc, url ).then( function () {
			return montrer( doc, url, ancre, pousser, y );
		} );
	}

	function montrer( doc, url, ancre, pousser, y ) {
		// La tête : le titre, les balises meta et les liens de la page, ses styles (ceux des blocs changent).
		document.title = doc.title;
		var tete = document.head;
		tete.querySelectorAll( 'meta[name], meta[property], link[rel="canonical"], link[rel="alternate"], link[rel="shortlink"], script[type="application/ld+json"], style' ).forEach( function ( n ) {
			if ( 'viewport' !== n.getAttribute( 'name' ) ) {
				n.remove();
			}
		} );
		doc.head.querySelectorAll( 'meta[name], meta[property], link[rel="canonical"], link[rel="alternate"], link[rel="shortlink"], script[type="application/ld+json"], style' ).forEach( function ( n ) {
			if ( 'viewport' !== n.getAttribute( 'name' ) ) {
				tete.appendChild( document.importNode( n, true ) );
			}
		} );
		[ 'lang', 'class', 'dir' ].forEach( function ( a ) {
			var v = doc.documentElement.getAttribute( a );
			if ( 'class' === a ) {
				var gardees = Array.prototype.filter.call( document.documentElement.classList, function ( c ) {
					return 0 === c.indexOf( 'er-ec-' ) && 'er-ec-cachee' !== c; // La page neuve dira si elle cache la barre.
				} );
				document.documentElement.className = ( v || '' ) + ( gardees.length ? ' ' + gardees.join( ' ' ) : '' );
			} else if ( null !== v ) {
				document.documentElement.setAttribute( a, v );
			}
		} );

		// Le corps : tout change, sauf la barre ; les scripts sont mis de côté pour être relancés dans l'ordre.
		var scripts = [];
		doc.body.querySelectorAll( 'script' ).forEach( function ( s ) {
			var type = s.getAttribute( 'type' );
			if ( ! type || /javascript|module/.test( type ) ) {
				scripts.push( s );
				s.remove();
			}
		} );
		var nouveau = doc.getElementById( 'er-ec' );
		if ( nouveau ) {
			nouveau.remove();
		}
		Array.prototype.slice.call( document.body.childNodes ).forEach( function ( n ) {
			if ( n !== barre ) {
				document.body.removeChild( n );
			}
		} );
		document.body.className = doc.body.className;
		var fragment = document.createDocumentFragment();
		Array.prototype.slice.call( doc.body.childNodes ).forEach( function ( n ) {
			fragment.appendChild( document.importNode( n, true ) );
		} );
		document.body.insertBefore( fragment, barre );

		if ( pousser ) {
			window.history.pushState( { erEcoute: true }, '', url + ( ancre && -1 === url.indexOf( '#' ) ? ancre : '' ) );
		}
		affichee = window.location.pathname + window.location.search;
		var cible = ancre ? document.getElementById( decodeURIComponent( ancre.slice( 1 ) ) ) : null;
		if ( 'number' === typeof y ) {
			window.scrollTo( 0, y );
		} else if ( cible ) {
			cible.scrollIntoView();
		} else {
			window.scrollTo( 0, 0 );
		}

		// Ce que les scripts de l'ancienne page avaient posé sur la fenêtre et le document s'en va (ecoute-veille.js).
		if ( window.erEcVeille ) {
			window.erEcVeille.vider();
		}

		// Les scripts, l'un après l'autre : ceux de la maison sont relancés sur le contenu neuf, les autres (déjà là)
		// ne le sont pas ; les scripts en ligne (leurs réglages) le sont tous.
		return scripts.reduce( function ( suite, s ) {
			return suite.then( function () {
				var src = s.getAttribute( 'src' );
				if ( src ) {
					src = new URL( src, url ).href;
					if ( ! aNous( src ) || /\/assets\/js\/ecoute\.js/.test( src ) ) {
						return null;
					}
				}
				return new Promise( function ( fin ) {
					var n = document.createElement( 'script' );
					Array.prototype.forEach.call( s.attributes, function ( a ) {
						if ( 'src' !== a.name && 'defer' !== a.name && 'async' !== a.name ) {
							n.setAttribute( a.name, a.value );
						}
					} );
					if ( src ) {
						n.async = false;
						n.onload = n.onerror = function () {
							fin();
						};
						n.src = src;
						document.body.insertBefore( n, barre );
					} else {
						n.textContent = s.textContent;
						document.body.insertBefore( n, barre );
						fin();
					}
				} );
			} );
		}, Promise.resolve() ).then( function () {
			marquer();
			var titre = document.querySelector( 'main h1, h1' );
			if ( titre ) {
				titre.setAttribute( 'tabindex', '-1' );
				titre.focus( { preventScroll: true } );
			}
			document.dispatchEvent( new CustomEvent( 'er:page' ) );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		if ( ! episode() || audio.paused || ! window.fetch || ! window.DOMParser || ! window.history.pushState ) {
			return; // Rien ne joue : la page se charge comme d'habitude (l'écoute en pause reprendra où elle en était).
		}
		var url = navigable( e.target.closest && e.target.closest( 'a[href]' ) );
		if ( ! url ) {
			return;
		}
		e.preventDefault();
		naviguer( url, true );
	} );

	window.addEventListener( 'popstate', function ( e ) {
		if ( window.location.pathname + window.location.search === affichee ) {
			return; // Seule l'ancre a changé (les onglets de la page des podcasts) : rien à charger.
		}
		if ( episode() && ! audio.paused && window.fetch ) {
			var y = e.state && 'number' === typeof e.state.erY ? e.state.erY : undefined;
			naviguer( new URL( window.location.href ), false, y );
		} else {
			sauver( true );
			window.location.reload(); // Le son est en pause : la page d'avant se recharge en entier.
		}
	} );

	/* Au chargement : l'écoute de la page d'avant -------------------------------------------------------------- */

	if ( etat && episode() && episode().src ) {
		var aRelancer = !! etat.joue;
		charger( etat.i, etat.t || 0, false );
		if ( aRelancer ) {
			jouer();
		}
	} else {
		etat = null;
		marquer();
	}
}() );
