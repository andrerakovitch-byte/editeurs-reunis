/**
 * Livres › ISBN à relever (inc/back-office/releve-isbn.php) : la liste des livres en stock sans ISBN, par rayon ; on
 * cherche le livre, on lit son code-barres (BarcodeDetector, sinon ZXing, comme ajout.js) ou l'on tape le numéro, et
 * l'ISBN est posé ; « Pas d'ISBN » pour un livre qui n'en porte pas ; chaque geste s'annule.
 */
( function () {
	'use strict';

	var R = window.erReleve;
	var racine = document.getElementById( 'er-releve' );
	if ( ! R || ! racine ) {
		return;
	}
	var M = R.mots || {};
	var faits = {};

	function el( balise, classe, texte ) {
		var n = document.createElement( balise );
		if ( classe ) {
			n.className = classe;
		}
		if ( undefined !== texte && null !== texte ) {
			n.textContent = texte;
		}
		return n;
	}

	function fmt( mot, n ) {
		return String( mot || '' ).replace( '%d', n );
	}

	function plat( t ) {
		return String( t || '' )
			.toLowerCase()
			.normalize( 'NFD' )
			.replace( /[\u0300-\u036f]/g, '' )
			.replace( /ё/g, 'е' );
	}

	/** Un ISBN tapé ou lu, en ISBN à 13 chiffres ; '' si sa clé ne tombe pas juste (comme er_ajout_isbn). */
	function isbn13( texte ) {
		var b = String( texte || '' ).toUpperCase().replace( /[\s\-‐‑–]/g, '' );
		var s = 0;
		var i;
		if ( /^97[89]\d{10}$/.test( b ) ) {
			for ( i = 0; i < 12; i++ ) {
				s += +b[ i ] * ( i % 2 ? 3 : 1 );
			}
			return ( 10 - ( s % 10 ) ) % 10 === +b[ 12 ] ? b : '';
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
			return d + ( ( 10 - ( s % 10 ) ) % 10 );
		}
		return '';
	}

	function envoyer( donnees ) {
		var f = new FormData();
		f.append( 'action', 'er_releve_isbn' );
		f.append( '_ajax_nonce', R.jeton );
		Object.keys( donnees ).forEach( function ( k ) {
			f.append( k, donnees[ k ] );
		} );
		return fetch( R.ajax, { method: 'POST', credentials: 'same-origin', body: f } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( j ) {
				if ( ! j || ! j.success ) {
					throw new Error( ( j && j.data && j.data.mot ) || M.erreur );
				}
				return j.data || {};
			} );
	}

	/* ---------------------------------------------------------------------------------------------------------- *
	 * La liste.
	 * ---------------------------------------------------------------------------------------------------------- */
	var barre = el( 'div', 'er-releve__barre' );
	var chercher = el( 'input', 'er-releve__chercher' );
	chercher.type = 'search';
	chercher.placeholder = M.chercher;
	chercher.setAttribute( 'aria-label', M.chercher );
	var compte = el( 'p', 'er-releve__compte' );
	compte.setAttribute( 'role', 'status' );
	barre.appendChild( chercher );
	barre.appendChild( compte );
	var liste = el( 'div', 'er-releve__liste' );
	var vide = el( 'p', 'er-releve__vide', M.rien );
	vide.hidden = true;
	racine.textContent = '';
	racine.appendChild( barre );
	racine.appendChild( liste );
	racine.appendChild( vide );

	var lignes = [];
	var groupes = {};
	R.livres.forEach( function ( l ) {
		if ( ! groupes[ l.rayon ] ) {
			var g = el( 'section', 'er-releve__groupe' );
			var h = el( 'h2', 'er-releve__rayon', l.rayon );
			g.appendChild( h );
			liste.appendChild( g );
			groupes[ l.rayon ] = { section: g, titre: h, lignes: [] };
		}
		var ligne = construireLigne( l );
		groupes[ l.rayon ].section.appendChild( ligne.noeud );
		groupes[ l.rayon ].lignes.push( ligne );
		lignes.push( ligne );
	} );

	function construireLigne( l ) {
		var n = el( 'article', 'er-releve__livre' );
		var couv = el( 'span', 'er-releve__couv' );
		if ( l.image ) {
			var img = el( 'img' );
			img.src = l.image;
			img.alt = '';
			img.loading = 'lazy';
			couv.appendChild( img );
		}
		var textes = el( 'div', 'er-releve__textes' );
		textes.appendChild( el( 'span', 'er-releve__titre', l.titre ) );
		textes.appendChild( el( 'span', 'er-releve__plus', [ l.auteurs, l.editeur, l.annee || '' ].filter( Boolean ).join( ' · ' ) ) );

		var gestes = el( 'form', 'er-releve__gestes' );
		gestes.noValidate = true;
		var lire = el( 'button', 'er-releve__lire button', '' );
		lire.type = 'button';
		lire.setAttribute( 'aria-label', M.scanner );
		lire.title = M.scanner;
		lire.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4.5 6v12M7.5 6v12M10 6v12M13.5 6v12M16 6v12M19.5 6v12"/></svg>';
		lire.hidden = ! cameraPossible();
		var isbn = el( 'input', 'er-releve__isbn' );
		isbn.type = 'text';
		isbn.inputMode = 'numeric';
		isbn.autocomplete = 'off';
		isbn.placeholder = M.isbn;
		isbn.setAttribute( 'aria-label', M.isbn + ' — ' + l.titre );
		var annee = el( 'input', 'er-releve__annee' );
		annee.type = 'text';
		annee.inputMode = 'numeric';
		annee.maxLength = 4;
		annee.placeholder = M.annee;
		annee.setAttribute( 'aria-label', M.annee + ' — ' + l.titre );
		annee.hidden = !! l.annee;
		var poser = el( 'button', 'er-releve__poser button button-primary', M.poser );
		poser.type = 'submit';
		var sans = el( 'button', 'er-releve__sans button', M.sans );
		sans.type = 'button';
		gestes.classList.toggle( 'est-sans-annee', annee.hidden );
		gestes.classList.toggle( 'est-sans-lecteur', lire.hidden );
		gestes.appendChild( lire );
		gestes.appendChild( isbn );
		gestes.appendChild( annee );
		gestes.appendChild( poser );
		gestes.appendChild( sans );

		var dit = el( 'p', 'er-releve__dit' );
		dit.setAttribute( 'role', 'status' );

		n.appendChild( couv );
		n.appendChild( textes );
		n.appendChild( gestes );
		n.appendChild( dit );

		var ligne = { livre: l, noeud: n, cle: plat( [ l.titre, l.auteurs, l.editeur ].join( ' ' ) ), champ: isbn, dit: dit, annee: annee };

		function occupe( oui ) {
			[ lire, isbn, annee, poser, sans ].forEach( function ( b ) {
				b.disabled = oui;
			} );
		}

		function fini( quoi, numero, mot ) {
			faits[ l.id ] = { quoi: quoi, isbn: numero || '' };
			n.classList.add( 'est-fait' );
			gestes.hidden = true;
			dit.textContent = '';
			dit.appendChild( el( 'span', 'er-releve__coche', '✓ ' ) );
			dit.appendChild( document.createTextNode( 'isbn' === quoi ? M.fait + ' : ' + numero : M.faitSans ) );
			if ( mot ) {
				dit.appendChild( el( 'span', 'er-releve__note', ' ' + mot ) );
			}
			var defaire = el( 'button', 'er-releve__annuler button-link', M.annuler );
			defaire.type = 'button';
			defaire.addEventListener( 'click', function () {
				defaire.disabled = true;
				envoyer( { id: l.id, geste: 'annuler', isbn: numero || '' } )
					.then( function () {
						delete faits[ l.id ];
						n.classList.remove( 'est-fait' );
						gestes.hidden = false;
						occupe( false );
						dit.textContent = '';
						compter();
					} )
					.catch( function ( e ) {
						defaire.disabled = false;
						dit.appendChild( el( 'span', 'er-releve__erreur', ' ' + e.message ) );
					} );
			} );
			dit.appendChild( document.createTextNode( ' ' ) );
			dit.appendChild( defaire );
			compter();
		}

		ligne.poser = function () {
			var numero = isbn13( isbn.value );
			if ( ! numero ) {
				dit.textContent = M.cle;
				dit.className = 'er-releve__dit est-erreur';
				isbn.focus();
				return;
			}
			dit.className = 'er-releve__dit';
			occupe( true );
			envoyer( { id: l.id, geste: 'isbn', isbn: numero, annee: annee.value.trim() } )
				.then( function ( r ) {
					fini( 'isbn', r.isbn || numero, r.mot );
				} )
				.catch( function ( e ) {
					occupe( false );
					dit.textContent = e.message;
					dit.className = 'er-releve__dit est-erreur';
				} );
		};

		gestes.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			ligne.poser();
		} );
		sans.addEventListener( 'click', function () {
			occupe( true );
			envoyer( { id: l.id, geste: 'sans', annee: annee.value.trim() } )
				.then( function () {
					fini( 'sans' );
				} )
				.catch( function ( e ) {
					occupe( false );
					dit.textContent = e.message;
					dit.className = 'er-releve__dit est-erreur';
				} );
		} );
		lire.addEventListener( 'click', function () {
			ouvrirLecteur( ligne );
		} );
		return ligne;
	}

	function compter() {
		var n = Object.keys( faits ).length;
		compte.textContent = fmt( M.reste, R.livres.length - n ) + ( n ? ' · ' + fmt( M.faits, n ) : '' );
	}

	function filtrer() {
		var mots = plat( chercher.value ).split( /\s+/ ).filter( Boolean );
		var visibles = 0;
		Object.keys( groupes ).forEach( function ( r ) {
			var g = groupes[ r ];
			var dans = 0;
			g.lignes.forEach( function ( li ) {
				var ok = mots.every( function ( m ) {
					return li.cle.indexOf( m ) >= 0;
				} );
				li.noeud.hidden = ! ok;
				dans += ok ? 1 : 0;
			} );
			g.section.hidden = ! dans;
			visibles += dans;
		} );
		vide.hidden = visibles > 0;
	}

	chercher.addEventListener( 'input', filtrer );
	compter();

	/* ---------------------------------------------------------------------------------------------------------- *
	 * Le lecteur de code-barres : plein écran, l'appareil photo de dos ; un ISBN lu va dans la ligne et s'enregistre.
	 * ---------------------------------------------------------------------------------------------------------- */
	var lecteur = null;
	var L = null;

	function cameraPossible() {
		return !! ( navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.isSecureContext !== false );
	}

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
					var sw = Math.round( w * 0.86 );
					var sh = Math.round( h * 0.5 );
					var e = Math.min( 1, 960 / sw );
					toile.width = Math.round( sw * e );
					toile.height = Math.round( sh * e );
					ctx.drawImage( video, ( w - sw ) / 2, ( h - sh ) / 2, sw, sh, 0, 0, toile.width, toile.height );
					try {
						var r = z.decode( new Z.BinaryBitmap( new Z.HybridBinarizer( new Z.HTMLCanvasElementLuminanceSource( toile ) ) ), indices );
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

	function construireLecteur() {
		var fond = el( 'div', 'er-releve__lecteur' );
		fond.hidden = true;
		fond.setAttribute( 'role', 'dialog' );
		fond.setAttribute( 'aria-modal', 'true' );
		var titre = el( 'p', 'er-releve__lecteur-titre' );
		var fermer = el( 'button', 'er-releve__fermer', '×' );
		fermer.type = 'button';
		fermer.setAttribute( 'aria-label', M.fermer );
		var video = el( 'video', 'er-releve__video' );
		video.setAttribute( 'playsinline', '' );
		video.setAttribute( 'muted', '' );
		video.muted = true;
		video.autoplay = true;
		var cadre = el( 'span', 'er-releve__cadre' );
		cadre.appendChild( el( 'span', 'er-releve__trait' ) );
		var dit = el( 'p', 'er-releve__lecteur-dit', M.visez );
		dit.setAttribute( 'role', 'status' );
		fond.appendChild( video );
		fond.appendChild( cadre );
		fond.appendChild( titre );
		fond.appendChild( fermer );
		fond.appendChild( dit );
		document.body.appendChild( fond );
		fermer.addEventListener( 'click', fermerLecteur );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! fond.hidden ) {
				fermerLecteur();
			}
		} );
		return { fond: fond, titre: titre, video: video, dit: dit, flux: null, boucle: 0, ligne: null };
	}

	function ouvrirLecteur( ligne ) {
		L = L || construireLecteur();
		L.ligne = ligne;
		L.titre.textContent = ligne.livre.titre;
		L.dit.textContent = M.visez;
		L.fond.hidden = false;
		document.documentElement.classList.add( 'er-releve-ouvert' );
		navigator.mediaDevices
			.getUserMedia( { video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false } )
			.then( function ( flux ) {
				if ( L.fond.hidden ) {
					flux.getTracks().forEach( function ( t ) {
						t.stop();
					} );
					return;
				}
				L.flux = flux;
				L.video.srcObject = flux;
				var lecture = L.video.play();
				if ( lecture && lecture.catch ) {
					lecture.catch( function () {} );
				}
				return preparerLecteur().then( lire );
			} )
			.catch( function ( e ) {
				L.dit.textContent = e && 'NotAllowedError' === e.name ? M.refus : M.pasDeCamera;
			} );
	}

	function fermerLecteur() {
		if ( ! L ) {
			return;
		}
		window.clearTimeout( L.boucle );
		if ( L.flux ) {
			L.flux.getTracks().forEach( function ( t ) {
				t.stop();
			} );
			L.flux = null;
			L.video.srcObject = null;
		}
		L.fond.hidden = true;
		document.documentElement.classList.remove( 'er-releve-ouvert' );
		if ( L.ligne ) {
			L.ligne.champ.focus();
		}
	}

	function lire() {
		if ( ! L || ! L.flux || ! lecteur ) {
			return;
		}
		var debut = Date.now();
		lecteur
			.detect( L.video )
			.then( function ( codes ) {
				var trouve = '';
				var autre = false;
				( codes || [] ).forEach( function ( c ) {
					var n = isbn13( c.rawValue );
					if ( n ) {
						trouve = n;
					} else if ( /^\d{13}$/.test( String( c.rawValue ) ) ) {
						autre = true;
					}
				} );
				if ( trouve ) {
					if ( navigator.vibrate ) {
						navigator.vibrate( 30 );
					}
					var ligne = L.ligne;
					ligne.champ.value = trouve;
					fermerLecteur();
					ligne.poser();
					return;
				}
				if ( autre ) {
					L.dit.textContent = M.pasUnIsbn;
				}
				L.boucle = window.setTimeout( lire, Math.max( 60, 180 - ( Date.now() - debut ) ) );
			} )
			.catch( function () {
				L.boucle = window.setTimeout( lire, 400 );
			} );
	}
} )();
