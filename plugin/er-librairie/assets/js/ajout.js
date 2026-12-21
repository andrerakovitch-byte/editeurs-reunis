/**
 * « Ajouter un produit » (inc/back-office/ajout.php ; Figma, « Boutique — ajouter un produit », A, C, D) : le
 * pré-module qui vient avant la fiche. Partout où un lien mène à l'ajout d'un livre, il s'ouvre par-dessus la page
 * (A) ; au téléphone, en plein écran, l'appareil photo ouvert sur le code-barres (D). On tape un ISBN ou un titre ;
 * ce que la librairie a déjà s'affiche, avec « + exemplaires » ; puis BerdIAev fait la fiche (window.erIA.demander,
 * assistant.js), ou l'on remplit soi-même la fiche, l'ISBN ou le titre déjà dedans.
 *
 * window.erAjout.blocBarre(isbn) : le bloc « ajouter ce livre » de la recherche de la barre (C, back-office-barre.js).
 */
( function () {
	'use strict';

	var R = window.erAjout;
	if ( ! R || ! R.rest ) {
		return;
	}
	var M = R.mots || {};
	var SVG = 'http://www.w3.org/2000/svg';
	var PICTOS = {
		loupe: '<circle cx="10.5" cy="10.5" r="6.25"/><path d="M15.2 15.2 20 20"/>',
		code: '<path d="M4.5 6v12M7.5 6v12M10 6v12M13.5 6v12M16 6v12M19.5 6v12"/><path d="M3 4.5h3M18 4.5h3M3 19.5h3M18 19.5h3" stroke-width="1.2"/>',
		crayon: '<path d="M15.75 4.5l3.75 3.75L8.25 19.5H4.5v-3.75z"/><path d="M13.5 6.75l3.75 3.75"/>',
		moins: '<path d="M5.25 12h13.5"/>',
		plus: '<path d="M12 5.25v13.5M5.25 12h13.5"/>',
		fermer: '<path d="M6 6l12 12M18 6 6 18"/>',
		coche: '<path d="M5 12.5l4.5 4.5L19 7.5"/>'
	};

	function el( balise, classe, texte ) {
		var n = document.createElement( balise );
		if ( classe ) {
			n.className = classe;
		}
		if ( texte ) {
			n.textContent = texte;
		}
		return n;
	}

	function picto( nom, taille, epaisseur ) {
		var s = document.createElementNS( SVG, 'svg' );
		s.setAttribute( 'viewBox', '0 0 24 24' );
		s.setAttribute( 'width', taille || 18 );
		s.setAttribute( 'height', taille || 18 );
		s.setAttribute( 'fill', 'none' );
		s.setAttribute( 'stroke', 'currentColor' );
		s.setAttribute( 'stroke-width', epaisseur || 1.6 );
		s.setAttribute( 'stroke-linecap', 'square' );
		s.setAttribute( 'aria-hidden', 'true' );
		s.setAttribute( 'focusable', 'false' );
		s.innerHTML = PICTOS[ nom ];
		return s;
	}

	function bouton( classe, texte, nomPicto ) {
		var b = el( 'button', classe );
		b.type = 'button';
		if ( nomPicto ) {
			b.appendChild( picto( nomPicto, 16, 1.8 ) );
		}
		if ( texte ) {
			b.appendChild( el( 'span', '', texte ) );
		}
		return b;
	}

	function fmt( modele ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return ( modele || '' ).replace( /%(\d)\$s|%[sd]/g, function ( tout, n ) {
			return String( n ? args[ n - 1 ] : args[ i++ ] );
		} );
	}

	function exemplaires( n ) {
		return fmt( 1 === n ? M.unEx : M.desEx, n );
	}

	// Un ISBN tapé ou lu, en ISBN à 13 chiffres ; '' s'il ne tombe pas juste (le même calcul que ajout.php).
	function isbn13( texte ) {
		var b = String( texte || '' ).replace( /[\s\-‐‑–]/g, '' ).toUpperCase();
		var s = 0;
		var i;
		if ( /^97[89]\d{10}$/.test( b ) ) {
			for ( i = 0; i < 12; i++ ) {
				s += +b[ i ] * ( i % 2 ? 3 : 1 );
			}
			return ( 10 - s % 10 ) % 10 === +b[ 12 ] ? b : '';
		}
		if ( /^\d{9}[\dX]$/.test( b ) ) {
			for ( i = 0; i < 10; i++ ) {
				s += ( 'X' === b[ i ] ? 10 : +b[ i ] ) * ( 10 - i );
			}
			if ( s % 11 ) {
				return '';
			}
			var d = '978' + b.slice( 0, 9 );
			s = 0;
			for ( i = 0; i < 12; i++ ) {
				s += +d[ i ] * ( i % 2 ? 3 : 1 );
			}
			return d + ( ( 10 - s % 10 ) % 10 );
		}
		return '';
	}

	function iaPossible() {
		return !! ( R.ia && window.erIA && 'function' === typeof window.erIA.demander );
	}

	// Le nom, tout en Inter, « IA » clair sur la pervenche ; le visage dans son carré.
	function nomClair() {
		var n = el( 'span', 'er-ajout-nom' );
		n.appendChild( el( 'span', '', 'Berd' ) );
		n.appendChild( el( 'span', 'er-ajout-nom__ia', 'IA' ) );
		n.appendChild( el( 'span', '', 'ev' ) );
		return n;
	}

	function boutonIA( classe ) {
		var b = el( 'button', 'er-ajout-bouton er-ajout-bouton--ia' + ( classe ? ' ' + classe : '' ) );
		b.type = 'button';
		if ( R.portrait ) {
			var av = el( 'span', 'er-ajout-av' );
			av.style.backgroundImage = 'url("' + String( R.portrait ).replace( /["\\]/g, '' ) + '")';
			b.appendChild( av );
		}
		var t = el( 'span', 'er-ajout-bouton__mots' );
		t.appendChild( document.createTextNode( ( M.laisserFaire || '' ) + ' ' ) );
		t.appendChild( nomClair() );
		b.appendChild( t );
		return b;
	}

	// Le nombre d'exemplaires : −, le nombre, +.
	function compteur( depart, quand ) {
		var n = depart || 1;
		var boite = el( 'span', 'er-ajout-compteur' );
		var moins = bouton( 'er-ajout-compteur__bouton', '', 'moins' );
		var plus = bouton( 'er-ajout-compteur__bouton', '', 'plus' );
		moins.setAttribute( 'aria-label', M.moins || '−' );
		plus.setAttribute( 'aria-label', M.plus || '+' );
		var champ = el( 'input', 'er-ajout-compteur__n' );
		champ.type = 'text';
		champ.inputMode = 'numeric';
		champ.setAttribute( 'aria-label', M.exemplaires || '' );
		champ.value = String( n );
		function poser( v, depuisChamp ) {
			n = Math.max( 1, Math.min( 999, parseInt( v, 10 ) || 1 ) );
			if ( ! depuisChamp ) {
				champ.value = String( n );
			}
			moins.disabled = n <= 1;
			if ( quand ) {
				quand( n );
			}
		}
		moins.addEventListener( 'click', function () {
			poser( n - 1 );
		} );
		plus.addEventListener( 'click', function () {
			poser( n + 1 );
		} );
		champ.addEventListener( 'input', function () {
			champ.value = champ.value.replace( /\D/g, '' ).slice( 0, 3 );
			poser( champ.value, true );
		} );
		champ.addEventListener( 'blur', function () {
			champ.value = String( n );
		} );
		boite.appendChild( moins );
		boite.appendChild( champ );
		boite.appendChild( plus );
		poser( n );
		return {
			noeud: boite,
			valeur: function () {
				return n;
			}
		};
	}

	// La fiche à remplir soi-même, l'ISBN ou le titre et les exemplaires déjà dedans.
	function adresseFiche( q, isbn, n ) {
		var u = new URL( R.fiche, window.location.href );
		var brut = String( q || '' ).trim();
		if ( isbn ) {
			u.searchParams.set( 'pre_isbn', isbn );
		} else if ( /^[\d\s\-X]{10,17}$/i.test( brut ) ) {
			u.searchParams.set( 'pre_isbn', brut );
		} else if ( brut ) {
			u.searchParams.set( 'pre_titre', brut );
		}
		if ( n ) {
			u.searchParams.set( 'pre_stock', String( n ) );
		}
		return u.toString();
	}

	function demandeIA( q, isbn, n ) {
		return isbn ? fmt( M.demandeIsbn, isbn, exemplaires( n ) ) : fmt( M.demandeTitre, String( q ).trim(), exemplaires( n ) );
	}

	function appel( adresse, options ) {
		options = options || {};
		options.credentials = 'same-origin';
		options.headers = Object.assign( { 'X-WP-Nonce': R.jeton }, options.headers || {} );
		return fetch( adresse, options ).then( function ( reponse ) {
			return reponse.json().then( function ( donnees ) {
				if ( ! reponse.ok ) {
					throw donnees || {};
				}
				return donnees;
			} );
		} );
	}

	/* ------------------------------------------------------------------------------------------------------------
	 * Le code-barres : BarcodeDetector là où il existe (Chrome sur Android), sinon ZXing, chargé à la demande
	 * (l'iPhone). On ne lit que les EAN-13 d'un livre (978, 979), au centre de l'image.
	 * ------------------------------------------------------------------------------------------------------------ */
	var lecteur = null;

	function charger( adresse ) {
		return new Promise( function ( ok, non ) {
			if ( window.ZXing ) {
				ok();
				return;
			}
			var s = document.createElement( 'script' );
			s.src = adresse;
			s.async = true;
			s.onload = function () {
				ok();
			};
			s.onerror = non;
			document.head.appendChild( s );
		} );
	}

	function lecteurZXing() {
		return charger( R.zxing ).then( function () {
			var Z = window.ZXing;
			var indices = new Map();
			indices.set( Z.DecodeHintType.POSSIBLE_FORMATS, [ Z.BarcodeFormat.EAN_13 ] );
			indices.set( Z.DecodeHintType.TRY_HARDER, true );
			var z = new Z.MultiFormatReader();
			z.setHints( indices );
			var toile = document.createElement( 'canvas' );
			var ctx = toile.getContext( '2d', { willReadFrequently: true } );
			return {
				detect: function ( video ) {
					var w = video.videoWidth;
					var h = video.videoHeight;
					if ( ! w || ! h ) {
						return Promise.resolve( [] );
					}
					// La bande du milieu, là où est le cadre ; pas plus de 960 points de large.
					var sw = Math.round( w * 0.86 );
					var sh = Math.round( h * 0.5 );
					var e = Math.min( 1, 960 / sw );
					toile.width = Math.round( sw * e );
					toile.height = Math.round( sh * e );
					ctx.drawImage( video, ( w - sw ) / 2, ( h - sh ) / 2, sw, sh, 0, 0, toile.width, toile.height );
					try {
						var source = new Z.HTMLCanvasElementLuminanceSource( toile );
						var r = z.decode( new Z.BinaryBitmap( new Z.HybridBinarizer( source ) ), indices );
						return Promise.resolve( [ { rawValue: r.getText() } ] );
					} catch ( err ) {
						return Promise.resolve( [] );
					} finally {
						z.reset();
					}
				}
			};
		} );
	}

	function preparerLecteur() {
		if ( lecteur ) {
			return Promise.resolve( lecteur );
		}
		var p;
		if ( 'BarcodeDetector' in window && window.BarcodeDetector.getSupportedFormats ) {
			p = window.BarcodeDetector.getSupportedFormats()
				.then( function ( formats ) {
					return formats.indexOf( 'ean_13' ) >= 0 ? new window.BarcodeDetector( { formats: [ 'ean_13' ] } ) : lecteurZXing();
				} )
				.catch( lecteurZXing );
		} else {
			p = lecteurZXing();
		}
		return p.then( function ( l ) {
			lecteur = l;
			return l;
		} );
	}

	function cameraPossible() {
		return !! ( navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.isSecureContext !== false );
	}

	function auTelephone() {
		return window.matchMedia( '(max-width: 782px)' ).matches;
	}

	/* ------------------------------------------------------------------------------------------------------------
	 * La fenêtre (A), plein écran au téléphone (D).
	 * ------------------------------------------------------------------------------------------------------------ */
	var F = null;

	function construire() {
		var racine = el( 'div', 'er-ajout' );
		racine.hidden = true;
		racine.style.setProperty( '--er-ajout-c', R.couleur || '#A9564D' );
		var voile = el( 'div', 'er-ajout__voile' );
		var boite = el( 'div', 'er-ajout__boite' );
		boite.setAttribute( 'role', 'dialog' );
		boite.setAttribute( 'aria-modal', 'true' );
		boite.setAttribute( 'aria-labelledby', 'er-ajout-titre' );
		boite.tabIndex = -1;

		var tete = el( 'div', 'er-ajout__tete' );
		var fermer = bouton( 'er-ajout__fermer', '', 'fermer' );
		fermer.setAttribute( 'aria-label', M.fermer || '' );
		var titre = el( 'h2', 'er-ajout__titre', M.titre );
		titre.id = 'er-ajout-titre';
		tete.appendChild( titre );
		tete.appendChild( fermer );

		// Le viseur : la vidéo, le cadre, le trait ; un mot s'il n'y a pas d'appareil photo.
		var viseur = el( 'div', 'er-ajout__viseur' );
		var video = el( 'video', 'er-ajout__video' );
		video.setAttribute( 'playsinline', '' );
		video.setAttribute( 'muted', '' );
		video.muted = true;
		video.autoplay = true;
		var cadre = el( 'span', 'er-ajout__cadre' );
		cadre.appendChild( el( 'span', 'er-ajout__trait' ) );
		var dit = el( 'p', 'er-ajout__dit' );
		dit.setAttribute( 'role', 'status' );
		viseur.appendChild( video );
		viseur.appendChild( cadre );
		viseur.appendChild( dit );

		var corps = el( 'div', 'er-ajout__corps' );

		// Ce qu'on a lu (au téléphone, après le code-barres) : la couverture, l'ISBN, ce qu'on en sait.
		var luBloc = el( 'div', 'er-ajout__lu' );
		var luCouv = el( 'span', 'er-ajout__couv er-ajout__couv--grande' );
		var luTextes = el( 'div', 'er-ajout__lu-textes' );
		luTextes.appendChild( el( 'span', 'er-ajout__petit', 'ISBN' ) );
		var luIsbn = el( 'span', 'er-ajout__lu-isbn' );
		luTextes.appendChild( luIsbn );
		luBloc.appendChild( luCouv );
		luBloc.appendChild( luTextes );

		var ou = el( 'p', 'er-ajout__ou', 'ou' );
		var champBoite = el( 'label', 'er-ajout__champ' );
		champBoite.appendChild( picto( 'loupe', 18 ) );
		var champ = el( 'input', 'er-ajout__saisie' );
		champ.type = 'text';
		champ.autocomplete = 'off';
		champ.spellcheck = false;
		champ.placeholder = M.place || '';
		champ.setAttribute( 'aria-label', M.place || '' );
		champBoite.appendChild( champ );
		var scanner = bouton( 'er-ajout__scanner', '', 'code' );
		scanner.setAttribute( 'aria-label', M.scanner || '' );
		scanner.title = M.scanner || '';
		scanner.hidden = ! cameraPossible();
		champBoite.appendChild( scanner );

		var etat = el( 'p', 'er-ajout__etat' );
		etat.setAttribute( 'role', 'status' );
		etat.hidden = true;

		var deja = el( 'div', 'er-ajout__deja' );
		deja.hidden = true;

		var nombre = el( 'div', 'er-ajout__nombre' );
		nombre.appendChild( el( 'span', 'er-ajout__nombre-mot', M.exemplaires ) );
		var compte = compteur( 1, function () {
			majBoutonsDeja();
		} );
		nombre.appendChild( compte.noeud );

		var actions = el( 'div', 'er-ajout__actions' );
		var ia = boutonIA();
		var main = bouton( 'er-ajout-bouton er-ajout-bouton--main', M.main, 'crayon' );
		actions.appendChild( ia );
		actions.appendChild( main );

		var bas = el( 'div', 'er-ajout__bas' );
		var encore = bouton( 'er-ajout__encore', M.encore );
		var autre = el( 'a', 'er-ajout__autre', M.autre );
		if ( R.autre ) {
			autre.href = R.autre;
		} else {
			autre.hidden = true;
		}
		bas.appendChild( encore );
		bas.appendChild( autre );

		corps.appendChild( luBloc );
		corps.appendChild( ou );
		corps.appendChild( champBoite );
		corps.appendChild( etat );
		corps.appendChild( deja );
		corps.appendChild( nombre );
		corps.appendChild( actions );
		corps.appendChild( bas );

		boite.appendChild( tete );
		boite.appendChild( viseur );
		boite.appendChild( corps );
		racine.appendChild( voile );
		racine.appendChild( boite );
		document.body.appendChild( racine );

		F = {
			racine: racine,
			boite: boite,
			viseur: viseur,
			video: video,
			dit: dit,
			luCouv: luCouv,
			luIsbn: luIsbn,
			luTextes: luTextes,
			champBoite: champBoite,
			champ: champ,
			scanner: scanner,
			etat: etat,
			deja: deja,
			compte: compte,
			ia: ia,
			main: main,
			encore: encore,
			mode: 'saisie',
			res: null,
			q: '',
			requete: null,
			minuterie: 0,
			flux: null,
			boucle: 0,
			dernier: '',
			ignorerJusqua: 0,
			avant: null
		};

		voile.addEventListener( 'click', fermerFenetre );
		fermer.addEventListener( 'click', fermerFenetre );
		champ.addEventListener( 'input', function () {
			window.clearTimeout( F.minuterie );
			F.minuterie = window.setTimeout( chercher, 220 );
			majBoutons();
		} );
		champ.addEventListener( 'focus', function () {
			if ( 'scan' === F.mode ) {
				passer( 'saisie' );
			}
		} );
		champ.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' !== e.key || e.isComposing ) {
				return;
			}
			e.preventDefault();
			if ( e.shiftKey || ia.hidden || ia.disabled ) {
				main.click();
			} else {
				ia.click();
			}
		} );
		scanner.addEventListener( 'click', function () {
			passer( 'scan' );
		} );
		encore.addEventListener( 'click', function () {
			// Le livre qu'on vient de lire est sans doute encore devant l'objectif : on l'ignore trois secondes.
			F.ignorerJusqua = Date.now() + 3000;
			champ.value = '';
			F.res = null;
			F.q = '';
			afficher();
			passer( 'scan' );
		} );
		ia.addEventListener( 'click', function () {
			if ( ! iaPossible() ) {
				return;
			}
			var q = champ.value;
			var res = resultatActuel();
			var texte = demandeIA( q, res && res.isbn, compte.valeur() );
			fermerFenetre();
			window.erIA.demander( texte );
		} );
		main.addEventListener( 'click', function () {
			var res = resultatActuel();
			window.location.href = adresseFiche( champ.value, res && res.isbn, compte.valeur() );
		} );
		racine.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				e.preventDefault();
				e.stopPropagation();
				fermerFenetre();
			} else if ( 'Tab' === e.key ) {
				garderFocus( e );
			}
		} );
		document.addEventListener( 'visibilitychange', function () {
			if ( document.hidden ) {
				arreterCamera();
			} else if ( ! racine.hidden && 'scan' === F.mode ) {
				demarrerCamera();
			}
		} );
	}

	// Le focus reste dans la fenêtre.
	function garderFocus( e ) {
		var possibles = Array.prototype.filter.call(
			F.boite.querySelectorAll( 'button, a[href], input' ),
			function ( n ) {
				return ! n.disabled && null !== n.offsetParent;
			}
		);
		if ( ! possibles.length ) {
			return;
		}
		var premier = possibles[ 0 ];
		var dernier = possibles[ possibles.length - 1 ];
		if ( e.shiftKey && document.activeElement === premier ) {
			e.preventDefault();
			dernier.focus();
		} else if ( ! e.shiftKey && document.activeElement === dernier ) {
			e.preventDefault();
			premier.focus();
		}
	}

	// Le résultat, s'il répond encore à ce qui est tapé.
	function resultatActuel() {
		return F.res && F.q === F.champ.value.trim() ? F.res : null;
	}

	function ouvrirFenetre( depuis ) {
		if ( ! F ) {
			construire();
		}
		// Au téléphone, la feuille « Ajouter » se referme (telephone.js).
		var feuille = document.getElementById( 'er-ajouter' );
		if ( feuille && ! feuille.hidden ) {
			var v = feuille.querySelector( '[data-er-fermer]' );
			if ( v ) {
				v.click();
			}
		}
		F.avant = depuis || document.activeElement;
		F.champ.value = '';
		F.res = null;
		F.q = '';
		F.compte.noeud.querySelector( 'input' ).value = '1';
		F.compte.noeud.querySelector( 'input' ).dispatchEvent( new Event( 'input' ) );
		F.racine.hidden = false;
		document.documentElement.classList.add( 'er-ajout-ouvert' );
		afficher();
		passer( auTelephone() && cameraPossible() ? 'scan' : 'saisie' );
	}

	function fermerFenetre() {
		if ( ! F || F.racine.hidden ) {
			return;
		}
		arreterCamera();
		F.racine.hidden = true;
		document.documentElement.classList.remove( 'er-ajout-ouvert' );
		if ( F.requete ) {
			F.requete.abort();
		}
		if ( F.avant && F.avant.focus && document.contains( F.avant ) ) {
			F.avant.focus( { preventScroll: true } );
		}
	}

	// scan : le viseur ; saisie : la boîte ; lu : l'ISBN lu, et les deux façons de faire.
	function passer( mode ) {
		F.mode = mode;
		F.racine.setAttribute( 'data-mode', mode );
		if ( 'scan' === mode ) {
			F.dit.textContent = '';
			demarrerCamera();
			F.boite.focus( { preventScroll: true } );
		} else {
			arreterCamera();
			if ( 'saisie' === mode && document.activeElement !== F.champ && ! auTelephone() ) {
				F.champ.focus();
			}
		}
		afficher();
	}

	function demarrerCamera() {
		if ( F.flux || ! cameraPossible() ) {
			if ( ! cameraPossible() ) {
				F.dit.textContent = M.pasDeCamera || '';
			}
			return;
		}
		navigator.mediaDevices
			.getUserMedia( {
				video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
				audio: false
			} )
			.then( function ( flux ) {
				if ( F.racine.hidden || 'scan' !== F.mode ) {
					flux.getTracks().forEach( function ( t ) {
						t.stop();
					} );
					return;
				}
				F.flux = flux;
				F.video.srcObject = flux;
				var lecture = F.video.play();
				if ( lecture && lecture.catch ) {
					lecture.catch( function () {} );
				}
				return preparerLecteur().then( function () {
					lire();
				} );
			} )
			.catch( function ( e ) {
				F.dit.textContent = e && 'NotAllowedError' === e.name ? M.refus || '' : M.pasDeCamera || '';
				F.racine.classList.add( 'est-sans-camera' );
			} );
	}

	function arreterCamera() {
		window.clearTimeout( F && F.boucle );
		if ( F && F.flux ) {
			F.flux.getTracks().forEach( function ( t ) {
				t.stop();
			} );
			F.flux = null;
			F.video.srcObject = null;
		}
	}

	function lire() {
		if ( ! F.flux || 'scan' !== F.mode || ! lecteur ) {
			return;
		}
		var debut = Date.now();
		lecteur
			.detect( F.video )
			.then( function ( codes ) {
				var isbn = '';
				( codes || [] ).some( function ( c ) {
					isbn = isbn13( c.rawValue );
					return !! isbn;
				} );
				if ( isbn && F.flux && ! ( isbn === F.dernier && Date.now() < F.ignorerJusqua ) ) {
					lu( isbn );
					return;
				}
				F.boucle = window.setTimeout( lire, Math.max( 60, 180 - ( Date.now() - debut ) ) );
			} )
			.catch( function () {
				F.boucle = window.setTimeout( lire, 400 );
			} );
	}

	function lu( isbn ) {
		if ( navigator.vibrate ) {
			navigator.vibrate( 30 );
		}
		F.dernier = isbn;
		F.champ.value = isbn;
		passer( 'lu' );
		chercher();
	}

	function chercher() {
		var q = F.champ.value.trim();
		if ( F.requete ) {
			F.requete.abort();
		}
		if ( q.length < 2 ) {
			F.res = null;
			F.q = q;
			afficher();
			return;
		}
		F.requete = new AbortController();
		appel( R.rest + ( R.rest.indexOf( '?' ) >= 0 ? '&' : '?' ) + 'q=' + encodeURIComponent( q ), { signal: F.requete.signal } )
			.then( function ( res ) {
				if ( F.champ.value.trim() !== q ) {
					return;
				}
				F.res = res;
				F.q = q;
				afficher();
			} )
			.catch( function () {} );
	}

	// Une ligne de « déjà à la librairie » : la couverture, le titre, l'auteur et le stock ; « + exemplaires ».
	function ligneDeja( livre ) {
		var l = el( 'div', 'er-ajout__ligne' );
		var couv = el( 'span', 'er-ajout__couv' );
		if ( livre.image ) {
			var img = el( 'img' );
			img.src = livre.image;
			img.alt = '';
			couv.appendChild( img );
		}
		var textes = el( 'a', 'er-ajout__textes' );
		textes.href = livre.adresse;
		textes.appendChild( el( 'span', 'er-ajout__livre', livre.titre ) );
		var sous = el( 'span', 'er-ajout__sous' );
		function majSous( stock ) {
			var morceaux = [];
			if ( livre.auteurs ) {
				morceaux.push( livre.auteurs );
			}
			morceaux.push( null === stock || undefined === stock ? M.nonSuivi : fmt( M.enStock, stock ) );
			if ( livre.statut ) {
				morceaux.push( livre.statut );
			}
			sous.textContent = morceaux.join( ' · ' );
		}
		majSous( livre.stock );
		textes.appendChild( sous );
		var plus = bouton( 'er-ajout__plus', '' );
		plus.addEventListener( 'click', function () {
			var n = F.compte.valeur();
			plus.disabled = true;
			appel( R.rest + '/exemplaires', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( { id: livre.id, nombre: n } )
			} )
				.then( function ( r ) {
					livre.stock = r.stock;
					majSous( r.stock );
					plus.classList.add( 'est-fait' );
					plus.textContent = '';
					plus.appendChild( picto( 'coche', 14, 2.2 ) );
					plus.appendChild( el( 'span', '', '+' + n ) );
					window.setTimeout( function () {
						plus.classList.remove( 'est-fait' );
						plus.disabled = false;
						majBoutonsDeja();
					}, 2400 );
				} )
				.catch( function ( e ) {
					plus.disabled = false;
					window.alert( ( e && e.message ) || M.erreur || '' );
				} );
		} );
		l.appendChild( couv );
		l.appendChild( textes );
		l.appendChild( plus );
		l._plus = plus;
		return l;
	}

	function majBoutonsDeja() {
		if ( ! F ) {
			return;
		}
		var n = F.compte.valeur();
		Array.prototype.forEach.call( F.deja.querySelectorAll( '.er-ajout__plus' ), function ( b ) {
			if ( b.classList.contains( 'est-fait' ) ) {
				return;
			}
			b.textContent = '+ ' + exemplaires( n );
		} );
	}

	function majBoutons() {
		var q = F.champ.value.trim();
		var res = resultatActuel();
		var existe = !! ( res && res.isbn && res.livres && res.livres.length );
		F.ia.hidden = ! iaPossible() || existe;
		F.ia.disabled = ! q || !! ( res && res.faux );
		F.main.hidden = existe;
	}

	function afficher() {
		var res = resultatActuel();
		var q = F.champ.value.trim();
		var livres = ( res && res.livres ) || [];
		var existe = !! ( res && res.isbn && livres.length );

		// L'état de l'ISBN : sous la boîte, ou, l'ISBN lu, sous le numéro.
		if ( 'lu' === F.mode && F.etat.parentNode !== F.luTextes ) {
			F.luTextes.appendChild( F.etat );
		} else if ( 'lu' !== F.mode && F.etat.previousSibling !== F.champBoite ) {
			F.champBoite.after( F.etat );
		}
		F.etat.textContent = '';
		F.etat.className = 'er-ajout__etat';
		F.etat.hidden = true;
		if ( res && res.faux ) {
			F.etat.textContent = M.isbnFaux;
			F.etat.classList.add( 'est-faux' );
			F.etat.hidden = false;
		} else if ( res && res.isbn && ! existe ) {
			var ok = el( 'span', 'er-ajout__ok' );
			ok.appendChild( picto( 'coche', 14, 2.2 ) );
			ok.appendChild( el( 'span', '', 'lu' === F.mode ? M.pasEncore : M.isbnOk ) );
			F.etat.appendChild( ok );
			if ( 'lu' !== F.mode ) {
				F.etat.appendChild( el( 'span', 'er-ajout__point', ' · ' + M.pasEncore ) );
			}
			F.etat.hidden = false;
		}

		// Ce que la librairie a déjà.
		F.deja.textContent = '';
		F.deja.hidden = ! livres.length;
		if ( livres.length ) {
			F.deja.appendChild( el( 'p', 'er-ajout__lab', M.deja ) );
			livres.forEach( function ( livre ) {
				F.deja.appendChild( ligneDeja( livre ) );
			} );
			majBoutonsDeja();
		}

		// Ce qu'on a lu.
		// Les chiffres seuls : les tirets d'un ISBN dépendent de la table des éditeurs.
		F.luIsbn.textContent = res && res.isbn ? res.isbn : q;
		F.luCouv.textContent = '';
		if ( existe && livres[ 0 ].image ) {
			var img = el( 'img' );
			img.src = livres[ 0 ].image;
			img.alt = '';
			F.luCouv.appendChild( img );
		}
		F.racine.classList.toggle( 'est-existant', existe );
		F.racine.classList.toggle( 'a-du-texte', !! q );
		majBoutons();
	}

	// Tout lien vers l'ajout d'un livre (le bouton de la boutique, l'accueil, la feuille du téléphone, le menu) ouvre
	// le pré-module. Une traduction (from_post, new_lang) et le formulaire complet gardent leur chemin.
	function estAjout( a ) {
		var u;
		try {
			u = new URL( a.href, window.location.href );
		} catch ( e ) {
			return false;
		}
		return /\/post-new\.php$/.test( u.pathname ) &&
			'product' === u.searchParams.get( 'post_type' ) &&
			! u.searchParams.get( 'complet' ) && ! u.searchParams.get( 'new_lang' ) && ! u.searchParams.get( 'from_post' ) &&
			u.origin === window.location.origin;
	}

	document.addEventListener(
		'click',
		function ( e ) {
			if ( e.defaultPrevented || 0 !== e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
				return;
			}
			var a = e.target.closest && e.target.closest( 'a[href]' );
			if ( ! a || a.target === '_blank' || ! estAjout( a ) ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			ouvrirFenetre( a );
		},
		true
	);

	/* ------------------------------------------------------------------------------------------------------------
	 * C : dans la recherche de la barre, un ISBN valable qui n'est pas à la librairie.
	 * ------------------------------------------------------------------------------------------------------------ */
	R.ouvrir = ouvrirFenetre;
	R.isbn13 = isbn13;
	R.blocBarre = function ( isbn ) {
		var bloc = el( 'div', 'er-ajout-barre' );
		bloc.style.setProperty( '--er-ajout-c', R.couleur || '#A9564D' );
		bloc.appendChild( el( 'p', 'er-ajout__lab er-ajout__lab--espace', M.ajouterCe ) );
		var etat = el( 'p', 'er-ajout__etat' );
		var ok = el( 'span', 'er-ajout__ok' );
		ok.appendChild( picto( 'coche', 14, 2.2 ) );
		ok.appendChild( el( 'span', '', M.isbnOk ) );
		etat.appendChild( ok );
		etat.appendChild( el( 'span', 'er-ajout__point', ' · ' + M.pasEncore ) );
		bloc.appendChild( etat );
		var rangee = el( 'div', 'er-ajout-barre__rangee' );
		var compte = compteur( 1 );
		var avecIA = iaPossible();
		var ia = boutonIA( 'er-ajout-bouton--petit' );
		var main = bouton( 'er-ajout-bouton er-ajout-bouton--main er-ajout-bouton--petit', M.aLaMain, 'crayon' );
		function faireIA() {
			if ( iaPossible() ) {
				window.erIA.demander( demandeIA( isbn, isbn, compte.valeur() ) );
			}
		}
		function faireMain() {
			window.location.href = adresseFiche( isbn, isbn, compte.valeur() );
		}
		ia.addEventListener( 'click', faireIA );
		main.addEventListener( 'click', faireMain );
		if ( avecIA ) {
			rangee.appendChild( ia );
		}
		rangee.appendChild( main );
		rangee.appendChild( el( 'span', 'er-ajout-barre__vide' ) );
		rangee.appendChild( compte.noeud );
		bloc.appendChild( rangee );
		var touches = el( 'p', 'er-ajout-barre__touches' );
		( avecIA ? M.touches : M.touchesMain ).split( ' · ' ).forEach( function ( t ) {
			var span = el( 'span' );
			t.split( 'BerdIAev' ).forEach( function ( morceau, i ) {
				if ( i ) {
					var nom = nomClair();
					nom.classList.add( 'er-ajout-nom--sombre' );
					span.appendChild( nom );
				}
				span.appendChild( document.createTextNode( morceau ) );
			} );
			touches.appendChild( span );
		} );
		return {
			noeud: bloc,
			touches: touches,
			entree: function ( maj ) {
				if ( maj || ! avecIA ) {
					faireMain();
				} else {
					faireIA();
				}
			}
		};
	};
}() );
