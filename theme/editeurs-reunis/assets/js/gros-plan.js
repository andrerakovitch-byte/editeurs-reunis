/**
 * Le gros plan d'un épisode (inc/gros-plan.php, planches PE5, PE7 et PE4) : il pilote la barre d'écoute
 * (assets/js/ecoute.js, window.erEcouteApi) et la suit, par l'évènement « er:ecoute ».
 *
 * Les ondes défilent autour de l'instant (une barre pour deux secondes, l'instant au milieu, sous le trait) ; on les
 * fait glisser pour se déplacer, un clic y saute. La frise du bas montre tout l'épisode. Avec un texte : la phrase
 * qu'on entend en sous-titre ; « Lire tout le texte » l'ouvre en colonne, qui suit la voix tant qu'on ne la fait pas
 * défiler soi-même ; un clic sur une phrase y ramène l'écoute. Tant que le gros plan montre l'épisode qui joue, la
 * barre s'efface.
 */
( function () {
	'use strict';

	var sec = document.querySelector( '.er-gp' );
	var api = window.erEcouteApi;
	if ( ! sec ) {
		return;
	}
	var T = window.erGrosPlan || {};
	var cle = sec.getAttribute( 'data-gp' );
	var id = parseInt( sec.getAttribute( 'data-gp-id' ), 10 );
	var dureeDite = parseInt( sec.getAttribute( 'data-gp-duree' ), 10 ) || 0;
	var q = function ( s ) {
		return sec.querySelector( s );
	};
	var ondes = q( '.er-gp-ondes' );
	var toile = q( '.er-gp-toile' );
	var curseur = q( '.er-gp-curseur' );
	var instant = q( '.er-gp-instant' );
	var frise = q( '.er-gp-frise' );
	var friseToile = q( '.er-gp-frise-toile' );
	var friseTrait = q( '.er-gp-frise-trait' );
	var ecoule = q( '.er-gp-ecoule' );
	var total = q( '.er-gp-total' );
	var lecture = q( '.er-gp-lecture' );
	var vitesseB = q( '.er-gp-vitesse' );
	var ouvrir = q( '.er-gp-ouvrir' );
	var texte = q( '.er-gp-texte' );
	var defile = q( '.er-gp-texte-defile' );
	var sous = q( '.er-gp-sous' );
	var vers = Array.prototype.slice.call( sec.querySelectorAll( '.er-gp-vers' ) );
	var notes = Array.prototype.slice.call( sec.querySelectorAll( '.er-reels-note' ) );
	var debuts = vers.map( function ( v ) {
		return parseFloat( v.getAttribute( 'data-a' ) ) || 0;
	} );

	// Sans la barre d'écoute (le script n'a pas pu se charger), le bouton ouvre le fichier.
	if ( ! api ) {
		sec.classList.add( 'est-sans-ecoute' );
		lecture.addEventListener( 'click', function () {
			window.location.href = q( '.er-gp-fichier' ).href;
		} );
		return;
	}

	/* Le temps --------------------------------------------------------------------------------------------------- */

	var tIci = api.position( id ) || 0; // L'endroit montré quand l'épisode ne joue pas.
	var glisse = null; // Le temps pendant qu'on fait glisser les ondes.

	function courant() {
		var e = api.etat();
		return e && e.id === id ? e : null;
	}
	function maintenant() {
		if ( null !== glisse ) {
			return glisse;
		}
		var e = courant();
		return e ? e.t : tIci;
	}
	function duree() {
		var e = courant();
		return ( e && e.duree ) || dureeDite;
	}
	function temps( s ) {
		s = Math.max( 0, Math.floor( s || 0 ) );
		var h = Math.floor( s / 3600 );
		var m = Math.floor( ( s % 3600 ) / 60 );
		var r = s % 60;
		return ( h ? h + ':' + ( m < 10 ? '0' : '' ) + m : m ) + ':' + ( r < 10 ? '0' : '' ) + r;
	}
	function format( modele ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var n = 0;
		return String( modele || '' ).replace( /%(\d\$)?[sd]/g, function ( m, pos ) {
			return String( args[ pos ? parseInt( pos, 10 ) - 1 : n++ ] );
		} );
	}
	function borner( t ) {
		var d = duree();
		return Math.max( 0, d ? Math.min( d - 0.5, t ) : t );
	}
	function aller( t ) {
		t = borner( t );
		if ( courant() ) {
			api.aller( t );
		} else {
			tIci = t;
			peindre();
		}
	}

	/* Les ondes : toujours les mêmes pour un épisode, une barre pour deux secondes ------------------------------- */

	var hauteurs = [];
	var graine = id % 997 || 7;
	var enveloppe = 0.6;
	function hauteur( i ) {
		while ( hauteurs.length <= i ) {
			graine = ( graine * 16807 ) % 2147483647;
			var r = graine / 2147483647;
			var k = hauteurs.length;
			enveloppe = Math.min( 1, Math.max( 0.3, enveloppe + ( r - 0.5 ) * 0.3 ) );
			hauteurs.push( enveloppe * ( 0.45 + 0.55 * Math.abs( Math.sin( k * 0.7 + r * 3 ) ) ) );
		}
		return hauteurs[ i ];
	}
	var BLANC = '#FEFCF8';
	var PALE = 'rgba(254, 252, 248, 0.2)';
	var PAS = 10; // px par barre
	var PAR_SECONDE = PAS / 2;

	function preparer( c ) {
		var r = c.getBoundingClientRect();
		var dpr = window.devicePixelRatio || 1;
		var l = Math.max( 1, Math.round( r.width * dpr ) );
		var h = Math.max( 1, Math.round( r.height * dpr ) );
		if ( c.width !== l || c.height !== h ) {
			c.width = l;
			c.height = h;
		}
		var ctx = c.getContext( '2d' );
		ctx.setTransform( dpr, 0, 0, dpr, 0, 0 );
		ctx.clearRect( 0, 0, r.width, r.height );
		return { ctx: ctx, l: r.width, h: r.height };
	}

	function peindreOndes( t ) {
		var p = preparer( toile );
		if ( ! p.l ) {
			return;
		}
		var milieu = p.l / 2;
		var d = duree();
		var dernier = d ? Math.ceil( d / 2 ) : Infinity;
		var premier = Math.max( 0, Math.floor( ( t - milieu / PAR_SECONDE ) / 2 ) - 1 );
		var fin = Math.min( dernier, Math.ceil( ( t + milieu / PAR_SECONDE ) / 2 ) + 1 );
		var larg = PAS * 0.56;
		for ( var i = premier; i < fin; i++ ) {
			var x = milieu + ( i * 2 - t ) * PAR_SECONDE;
			var hh = Math.max( 4, hauteur( i ) * p.h * 0.92 );
			p.ctx.fillStyle = i * 2 + 1 <= t ? BLANC : PALE;
			p.ctx.fillRect( x + ( PAS - larg ) / 2, ( p.h - hh ) / 2, larg, hh );
		}
	}

	var friseH = [];
	function peindreFrise( t ) {
		var p = preparer( friseToile );
		if ( ! p.l ) {
			return;
		}
		var n = 120;
		if ( ! friseH.length ) {
			var g = ( id * 7 ) % 997 || 11;
			var env = 0.5;
			for ( var k = 0; k < n; k++ ) {
				g = ( g * 16807 ) % 2147483647;
				var r = g / 2147483647;
				env = Math.min( 1, Math.max( 0.15, env + ( r - 0.5 ) * 0.35 ) );
				friseH.push( env * ( 0.3 + 0.7 * Math.abs( Math.sin( k * 0.9 + r * 2 ) ) ) );
			}
		}
		var d = duree();
		var part = d ? Math.min( 1, t / d ) : 0;
		var pas = p.l / n;
		for ( var i = 0; i < n; i++ ) {
			var hh = Math.max( 2, friseH[ i ] * p.h );
			p.ctx.fillStyle = ( i + 0.5 ) / n <= part ? BLANC : 'rgba(254, 252, 248, 0.26)';
			p.ctx.fillRect( i * pas + pas * 0.25, ( p.h - hh ) / 2, pas * 0.5, hh );
		}
		friseTrait.style.left = ( part * 100 ) + '%';
	}

	/* Le texte : la phrase qu'on entend -------------------------------------------------------------------------- */

	var phrase = -2;
	var suivreDepuis = 0; // On a fait défiler le texte soi-même : il ne suit plus la voix pendant quelques secondes.
	function laPhrase( t ) {
		var bas = 0;
		var haut = debuts.length - 1;
		var k = -1;
		while ( bas <= haut ) {
			var m = ( bas + haut ) >> 1;
			if ( debuts[ m ] <= t + 0.05 ) {
				k = m;
				bas = m + 1;
			} else {
				haut = m - 1;
			}
		}
		return k;
	}
	function texteDe( k ) {
		return vers[ k ] ? vers[ k ].textContent : '';
	}
	function suivreTexte( t ) {
		if ( ! vers.length ) {
			return;
		}
		var k = laPhrase( t );
		notes.forEach( function ( n ) {
			n.classList.toggle( 'est-venue', parseFloat( n.getAttribute( 'data-a' ) ) <= t + 0.05 );
		} );
		if ( k === phrase ) {
			return;
		}
		if ( vers[ phrase ] ) {
			vers[ phrase ].classList.remove( 'est-en-cours' );
		}
		phrase = k;
		if ( sous ) {
			sous.querySelector( '.er-gp-sous-avant' ).textContent = texteDe( k - 1 );
			sous.querySelector( '.er-gp-sous-ici' ).textContent = k < 0 ? texteDe( 0 ) : texteDe( k );
			sous.querySelector( '.er-gp-sous-apres' ).textContent = texteDe( k < 0 ? 1 : k + 1 );
			sous.classList.toggle( 'est-avant', k < 0 );
		}
		if ( vers[ k ] ) {
			vers[ k ].classList.add( 'est-en-cours' );
			if ( texte && ! texte.hidden && Date.now() > suivreDepuis ) {
				var boite = defile.getBoundingClientRect();
				var v = vers[ k ].getBoundingClientRect();
				var reduit = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
				defile.scrollTo( { top: defile.scrollTop + ( v.top - boite.top ) - boite.height * 0.38, behavior: reduit ? 'auto' : 'smooth' } );
			}
		}
	}

	/* Tout repeindre --------------------------------------------------------------------------------------------- */

	function peindre() {
		var t = maintenant();
		var d = duree();
		var e = courant();
		var joue = !! ( e && e.joue );
		peindreOndes( t );
		peindreFrise( t );
		instant.textContent = temps( t );
		ecoule.textContent = temps( t );
		total.textContent = d ? temps( d ) : '';
		curseur.setAttribute( 'aria-valuemax', String( Math.round( d ) ) );
		curseur.setAttribute( 'aria-valuenow', String( Math.round( t ) ) );
		curseur.setAttribute( 'aria-valuetext', d ? format( T.sur, temps( t ), temps( d ) ) : temps( t ) );
		sec.classList.toggle( 'est-en-lecture', joue );
		suivreTexte( t );
	}

	var dernierEtat = '';
	function etatChange() {
		var e = courant();
		var joue = !! ( e && e.joue );
		var v = e ? e.vitesse : api.vitesseVoulue();
		var cle2 = ( e ? 'c' : 'x' ) + joue + v;
		if ( cle2 === dernierEtat ) {
			return;
		}
		dernierEtat = cle2;
		lecture.innerHTML = joue ? '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M8 5v14"/><path d="M16 5v14"/></svg>' : '<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7.5 5v14l11.5-7z" fill="currentColor"/></svg>';
		lecture.setAttribute( 'aria-label', joue ? T.pause : T.lire );
		var mot = String( v ).replace( '.', ',' ) + '×';
		vitesseB.textContent = mot;
		vitesseB.setAttribute( 'aria-label', format( T.vitesse, mot ) );
		cacherLaBarre();
		if ( joue ) {
			boucle();
		}
	}

	var enBoucle = false;
	function boucle() {
		if ( enBoucle ) {
			return;
		}
		enBoucle = true;
		var tour = function () {
			var e = courant();
			if ( ! e || ! e.joue || ! sec.isConnected ) {
				enBoucle = false;
				peindre();
				return;
			}
			peindre();
			window.requestAnimationFrame( tour );
		};
		window.requestAnimationFrame( tour );
	}

	document.addEventListener( 'er:ecoute', function () {
		var e = courant();
		if ( e ) {
			tIci = e.t;
		}
		etatChange();
		if ( ! enBoucle ) {
			peindre();
		}
	} );

	/* La barre s'efface tant que le gros plan montre l'épisode qui joue ------------------------------------------ */

	var aLEcran = true;
	function cacherLaBarre() {
		api.cacher( aLEcran && !! courant() );
	}
	if ( window.IntersectionObserver ) {
		new window.IntersectionObserver( function ( entrees ) {
			aLEcran = entrees[ 0 ].intersectionRatio >= 0.35;
			cacherLaBarre();
		}, { threshold: [ 0, 0.35, 0.6 ] } ).observe( sec );
	}

	/* Les commandes ---------------------------------------------------------------------------------------------- */

	lecture.addEventListener( 'click', function () {
		if ( courant() ) {
			api.basculer();
		} else {
			api.lancer( cle, tIci );
		}
	} );
	q( '.er-gp-recul' ).addEventListener( 'click', function () {
		if ( courant() ) {
			api.sauter( -15 );
		} else {
			aller( tIci - 15 );
		}
	} );
	q( '.er-gp-avance' ).addEventListener( 'click', function () {
		if ( courant() ) {
			api.sauter( 30 );
		} else {
			aller( tIci + 30 );
		}
	} );
	var VITESSES = [ 1, 1.25, 1.5, 2, 0.75 ];
	vitesseB.addEventListener( 'click', function () {
		var e = courant();
		var v = e ? e.vitesse : api.vitesseVoulue();
		var i = VITESSES.indexOf( v );
		api.vitesse( VITESSES[ ( i + 1 ) % VITESSES.length ] );
		dernierEtat = '';
		etatChange();
	} );

	// Les ondes : glisser pour se déplacer, cliquer pour sauter, les flèches du clavier.
	var depart = null;
	curseur.addEventListener( 'pointerdown', function ( e ) {
		if ( e.button ) {
			return;
		}
		depart = { x: e.clientX, t: maintenant(), bouge: false };
		try {
			curseur.setPointerCapture( e.pointerId );
		} catch ( err ) {}
	} );
	curseur.addEventListener( 'pointermove', function ( e ) {
		if ( ! depart ) {
			return;
		}
		var dx = e.clientX - depart.x;
		if ( ! depart.bouge && Math.abs( dx ) > 4 ) {
			depart.bouge = true;
			sec.classList.add( 'est-glisse' );
		}
		if ( depart.bouge ) {
			glisse = borner( depart.t - dx / PAR_SECONDE );
			peindre();
		}
	} );
	function lacher( e ) {
		if ( ! depart ) {
			return;
		}
		var fin = depart.bouge ? glisse : depart.t + ( e.clientX - curseur.getBoundingClientRect().left - curseur.clientWidth / 2 ) / PAR_SECONDE;
		depart = null;
		glisse = null;
		sec.classList.remove( 'est-glisse' );
		if ( 'pointercancel' !== e.type ) {
			aller( fin );
		}
		peindre();
	}
	curseur.addEventListener( 'pointerup', lacher );
	curseur.addEventListener( 'pointercancel', lacher );
	curseur.addEventListener( 'keydown', function ( e ) {
		var pas = { ArrowLeft: -5, ArrowDown: -5, ArrowRight: 5, ArrowUp: 5, PageDown: -30, PageUp: 30 }[ e.key ];
		if ( pas ) {
			e.preventDefault();
			aller( maintenant() + pas );
		} else if ( 'Home' === e.key ) {
			e.preventDefault();
			aller( 0 );
		} else if ( 'End' === e.key ) {
			e.preventDefault();
			aller( duree() - 1 );
		}
	} );
	frise.addEventListener( 'click', function ( e ) {
		var r = frise.getBoundingClientRect();
		if ( r.width && duree() ) {
			aller( ( ( e.clientX - r.left ) / r.width ) * duree() );
		}
	} );
	frise.style.cursor = 'pointer';

	// Le texte : ouvrir, refermer ; une phrase cliquée y ramène l'écoute.
	if ( ouvrir && texte ) {
		ouvrir.addEventListener( 'click', function () {
			var ouvert = texte.hidden;
			texte.hidden = ! ouvert;
			sec.classList.toggle( 'est-texte-ouvert', ouvert );
			ouvrir.setAttribute( 'aria-expanded', ouvert ? 'true' : 'false' );
			ouvrir.querySelector( '.er-gp-lien-mot' ).textContent = ouvert ? T.fermer : T.ouvrir;
			ouvrir.querySelector( '.er-gp-lien-fleche' ).textContent = ouvert ? '⌃' : '→';
			phrase = -2;
			suivreDepuis = 0;
			window.setTimeout( peindre, 30 );
		} );
		[ 'wheel', 'touchmove', 'keydown' ].forEach( function ( type ) {
			defile.addEventListener( type, function () {
				suivreDepuis = Date.now() + 6000;
			}, { passive: true } );
		} );
	}
	sec.addEventListener( 'click', function ( e ) {
		var v = e.target.closest && e.target.closest( '.er-gp-vers' );
		if ( ! v ) {
			return;
		}
		var a = parseFloat( v.getAttribute( 'data-a' ) ) || 0;
		suivreDepuis = 0;
		if ( courant() ) {
			api.aller( a );
		} else {
			api.lancer( cle, a );
		}
	} );

	// Partager : la feuille du téléphone quand il y en a une, sinon les adresses et « Copier le lien ».
	var partager = q( '.er-gp-partager' );
	var partage = q( '.er-gp-partage' );
	partager.addEventListener( 'click', function () {
		var tactile = window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches;
		if ( tactile && navigator.share ) {
			navigator.share( { title: document.title, url: q( '.er-gp-copier' ).getAttribute( 'data-lien' ) } ).catch( function () {} );
			return;
		}
		var ouvert = partage.hidden;
		partage.hidden = ! ouvert;
		partager.setAttribute( 'aria-expanded', ouvert ? 'true' : 'false' );
	} );
	q( '.er-gp-copier' ).addEventListener( 'click', function () {
		var b = this;
		var fait = function () {
			if ( ! b.hasAttribute( 'data-mot' ) ) {
				b.setAttribute( 'data-mot', b.textContent );
			}
			b.textContent = T.copie;
			window.setTimeout( function () {
				b.textContent = b.getAttribute( 'data-mot' );
			}, 2400 );
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( b.getAttribute( 'data-lien' ) ).then( fait, function () {} );
		}
	} );

	// La place change (la fenêtre, le texte qui s'ouvre) : on repeint.
	if ( window.ResizeObserver ) {
		new window.ResizeObserver( function () {
			peindre();
		} ).observe( ondes );
	} else {
		window.addEventListener( 'resize', peindre );
	}

	etatChange();
	peindre();
}() );
