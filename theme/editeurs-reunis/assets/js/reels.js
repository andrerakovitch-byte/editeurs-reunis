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
 * - « Partager cette vidéo » : la fiche monte du bas de la vidéo ; les logos (WhatsApp, Instagram, Facebook, le
 *   courriel), « Copier le lien », « Partager en story » (l'image verticale, dessinée ici : partagée au téléphone,
 *   téléchargée ailleurs).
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
				v.removeAttribute( 'autoplay' );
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
	var ouverte = -1; // L'épisode dont la fiche « Partager » est ouverte.
	var ouvreur = null; // Le bouton qui l'a ouverte (le focus y revient).
	var tactile = window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches;
	// La lecture est automatique, sans le son (André, 3 déc. 2026 : « sur téléphone, lance la lecture automatique,
	// sans le son ») ; seule une pause demandée l'arrête, jusqu'au prochain épisode.
	var pauseVoulue = false;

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
		fermerFeuille( false );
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
		pauseVoulue = false;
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
				if ( ouverte === i ) {
					fermerFeuille( false );
					return;
				}
				if ( i !== courant ) {
					aller( i, true );
				} else if ( v.paused ) {
					pauseVoulue = false;
					lire( v );
				} else {
					pauseVoulue = true;
					v.pause();
				}
			} );
			// La vidéo prête, ou revenue après une coupure : elle repart, sauf pause demandée.
			v.addEventListener( 'canplay', function () {
				if ( i === courant && v.paused && ! pauseVoulue ) {
					lire( v );
				}
			} );
		}
		d.querySelector( '.er-reels-lecture' ).addEventListener( 'click', function () {
			if ( i !== courant ) {
				aller( i, true );
				return;
			}
			if ( v.paused ) {
				pauseVoulue = false;
				lire( v );
			} else {
				pauseVoulue = true;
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
		// « Partager cette vidéo » (à gauche), ou le picto du coin (au téléphone) : la fiche monte du bas de la vidéo.
		d.querySelectorAll( '.er-reels-partager, .er-reels-partager-picto' ).forEach( function ( bouton ) {
			bouton.addEventListener( 'click', function () {
				if ( ouverte === i ) {
					fermerFeuille( true );
					return;
				}
				if ( i !== courant ) {
					aller( i, true );
				}
				ouvrirFeuille( i, bouton );
			} );
		} );
		var feuille = d.querySelector( '.er-reels-feuille' );
		if ( ! feuille ) {
			return;
		}
		feuille.querySelector( '.er-reels-fermer' ).addEventListener( 'click', function () {
			fermerFeuille( true );
		} );
		var copier = feuille.querySelector( '.er-reels-copier' );
		copier.addEventListener( 'click', function () {
			copierLien( d, copier );
		} );
		// Instagram n'a pas de partage par adresse : le partage du téléphone, sinon le lien copié et Instagram ouvert.
		var insta = feuille.querySelector( '.er-reels-reseau-instagram' );
		if ( insta ) {
			insta.addEventListener( 'click', function ( e ) {
				if ( navigator.share && tactile ) {
					e.preventDefault();
					navigator.share( { title: d.getAttribute( 'data-titre' ), url: d.getAttribute( 'data-lien' ) } ).catch( function () {} );
					return;
				}
				copierLien( d, copier );
			} );
		}
		var story = feuille.querySelector( '.er-reels-story' );
		story.addEventListener( 'click', function () {
			partagerStory( d, story );
		} );
	} );

	// La fiche « Partager » : une seule ouverte à la fois ; la croix, Échap, un clic ailleurs ou un autre épisode la
	// referment.
	function ouvrirFeuille( i, bouton ) {
		fermerFeuille( false );
		var f = diapos[ i ] && diapos[ i ].querySelector( '.er-reels-feuille' );
		if ( ! f ) {
			return;
		}
		ouverte = i;
		ouvreur = bouton;
		f.hidden = false;
		void f.offsetHeight; // la fiche part d'en bas : on laisse le navigateur la poser avant de la faire monter
		f.classList.add( 'est-ouverte' );
		diapos[ i ].querySelectorAll( '.er-reels-partager, .er-reels-partager-picto' ).forEach( function ( b ) {
			b.setAttribute( 'aria-expanded', 'true' );
		} );
		var premier = f.querySelector( '.er-reels-reseau' );
		if ( premier ) {
			premier.focus( { preventScroll: true } );
		}
	}
	function fermerFeuille( rendre ) {
		if ( ouverte < 0 ) {
			return;
		}
		var d = diapos[ ouverte ];
		var f = d.querySelector( '.er-reels-feuille' );
		f.classList.remove( 'est-ouverte' );
		window.setTimeout( function () {
			if ( ! f.classList.contains( 'est-ouverte' ) ) {
				f.hidden = true;
			}
		}, calme ? 0 : 280 );
		d.querySelectorAll( '.er-reels-partager, .er-reels-partager-picto' ).forEach( function ( b ) {
			b.setAttribute( 'aria-expanded', 'false' );
		} );
		if ( rendre && ouvreur ) {
			ouvreur.focus( { preventScroll: true } );
		}
		ouverte = -1;
		ouvreur = null;
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ouverte >= 0 ) {
			e.preventDefault();
			fermerFeuille( true );
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		// Les clics du script (le lien qui télécharge l'image de story) ne comptent pas.
		if ( e.isTrusted && ouverte >= 0 && ! e.target.closest( '.er-reels-feuille, .er-reels-partager, .er-reels-partager-picto' ) ) {
			fermerFeuille( false );
		}
	} );

	// « Copier le lien » : le lien de l'épisode ; la ligne dit « Lien copié » un moment.
	function copierLien( d, bouton ) {
		if ( ! navigator.clipboard || ! navigator.clipboard.writeText ) {
			return;
		}
		navigator.clipboard.writeText( d.getAttribute( 'data-lien' ) ).then( function () {
			var mot = bouton.querySelector( '.er-reels-copier-mot' );
			if ( ! mot ) {
				return;
			}
			if ( ! mot.hasAttribute( 'data-avant' ) ) {
				mot.setAttribute( 'data-avant', mot.textContent );
			}
			mot.textContent = scene.getAttribute( 'data-copie' );
			window.clearTimeout( bouton.attente );
			bouton.attente = window.setTimeout( function () {
				mot.textContent = mot.getAttribute( 'data-avant' );
			}, 2500 );
		}, function () {} );
	}

	// « Partager en story » : l'image verticale (1 080 × 1 920, planche « S1 · L'affiche ») : l'affiche de la vidéo, un
	// fondu noir en bas, la série, le titre en Garamond (les titres d'œuvres en italique), « Centre Soljenitsyne » en
	// grand.
	// Au téléphone, son partage propose Instagram, WhatsApp ou Facebook ; ailleurs, l'image se télécharge.
	function chargerImage( src ) {
		return new Promise( function ( ok, ko ) {
			var img = new Image();
			img.crossOrigin = 'anonymous';
			img.onload = function () {
				ok( img );
			};
			img.onerror = ko;
			img.src = src;
		} );
	}
	function lignesTitre( ctx, texte, corps, large ) {
		// Les mots, faits de morceaux chacun avec son style (*…* : italique ; « d’*Août* » reste un seul mot), puis les
		// lignes qui tiennent dans la largeur. On ne coupe qu'aux espaces ordinaires : les insécables tiennent.
		var mots = [];
		var mot = null;
		texte.split( '*' ).forEach( function ( morceau, k ) {
			morceau.split( /([ \t\n]+)/ ).forEach( function ( bout ) {
				if ( ! bout ) {
					return;
				}
				if ( /^[ \t\n]+$/.test( bout ) ) {
					mot = null;
					return;
				}
				if ( ! mot ) {
					mot = [];
					mots.push( mot );
				}
				mot.push( { t: bout, em: 1 === k % 2 } );
			} );
		} );
		var police = function ( em ) {
			return ( em ? 'italic ' : '' ) + '400 ' + corps + 'px "EB Garamond", Garamond, serif';
		};
		var lignes = [];
		var ligne = [];
		var largeur = 0;
		ctx.font = police( false );
		var espace = ctx.measureText( ' ' ).width;
		mots.forEach( function ( m ) {
			var l = 0;
			m.forEach( function ( r ) {
				ctx.font = police( r.em );
				r.l = ctx.measureText( r.t ).width;
				l += r.l;
			} );
			if ( ligne.length && largeur + espace + l > large ) {
				lignes.push( ligne );
				ligne = [];
				largeur = 0;
			}
			largeur += ( ligne.length ? espace : 0 ) + l;
			ligne.push( m );
		} );
		if ( ligne.length ) {
			lignes.push( ligne );
		}
		return { lignes: lignes, police: police, espace: espace };
	}
	function dessinerStory( d ) {
		var W = 1080;
		var H = 1920;
		var c = document.createElement( 'canvas' );
		c.width = W;
		c.height = H;
		var ctx = c.getContext( '2d' );
		var creme = '#FEFCF8';
		var polices = [ '400 100px "EB Garamond"', 'italic 400 100px "EB Garamond"', '400 36px Montserrat' ];
		var charge = document.fonts && document.fonts.load ? Promise.all( polices.map( function ( p ) {
			return document.fonts.load( p );
		} ) ).catch( function () {} ) : Promise.resolve();
		var affiche = d.getAttribute( 'data-affiche' );
		return Promise.all( [ charge, affiche ? chargerImage( affiche ) : Promise.resolve( null ) ] ).then( function ( r ) {
			var img = r[ 1 ];
			ctx.fillStyle = '#000';
			ctx.fillRect( 0, 0, W, H );
			if ( img ) {
				var k = Math.max( W / img.naturalWidth, H / img.naturalHeight );
				var w = img.naturalWidth * k;
				var h = img.naturalHeight * k;
				ctx.drawImage( img, ( W - w ) / 2, ( H - h ) / 2, w, h );
			}
			var fondu = ctx.createLinearGradient( 0, H * 0.42, 0, H );
			fondu.addColorStop( 0, 'rgba(0, 0, 0, 0)' );
			fondu.addColorStop( 1, 'rgba(0, 0, 0, 0.85)' );
			ctx.fillStyle = fondu;
			ctx.fillRect( 0, H * 0.42, W, H * 0.58 );
			// De bas en haut (la planche S1 au quadruple) : le logo, « Centre Soljenitsyne », à 98 px (la taille qu'André
			// lui a donnée, la même que dans l'image de partage, inc/image-partage.php), 72 px, le titre, 32 px, la série.
			var gauche = 80;
			ctx.textBaseline = 'alphabetic';
			ctx.fillStyle = creme;
			ctx.font = '400 98px "EB Garamond", Garamond, serif';
			if ( 'letterSpacing' in ctx ) {
				ctx.letterSpacing = '-1.2px';
			}
			ctx.fillText( scene.getAttribute( 'data-site' ) || '', gauche, H - 104 - 22 );
			if ( 'letterSpacing' in ctx ) {
				ctx.letterSpacing = '0px';
			}
			var t = lignesTitre( ctx, d.getAttribute( 'data-titre-story' ) || d.getAttribute( 'data-titre' ) || '', 100, W - 2 * gauche );
			var interligne = 102;
			var bas = H - 104 - 114 - 72; // le bas du titre
			t.lignes.forEach( function ( ligne, n ) {
				var x = gauche;
				var base = bas - 28 - ( t.lignes.length - 1 - n ) * interligne;
				ligne.forEach( function ( m ) {
					m.forEach( function ( r ) {
						ctx.font = t.police( r.em );
						ctx.fillText( r.t, x, base );
						x += r.l;
					} );
					x += t.espace;
				} );
			} );
			var serie = scene.getAttribute( 'data-serie' );
			if ( serie ) {
				ctx.font = '400 36px Montserrat, "Helvetica Neue", Arial, sans-serif';
				ctx.fillStyle = 'rgba(254, 252, 248, 0.72)';
				if ( 'letterSpacing' in ctx ) {
					ctx.letterSpacing = '2px';
				}
				ctx.fillText( serie.toLocaleUpperCase( document.documentElement.lang || 'fr' ), gauche, bas - t.lignes.length * interligne - 32 - 10 );
			}
			return new Promise( function ( ok, ko ) {
				c.toBlob( function ( b ) {
					if ( b ) {
						ok( b );
					} else {
						ko( new Error( 'story' ) );
					}
				}, 'image/jpeg', 0.92 );
			} );
		} );
	}
	function partagerStory( d, bouton ) {
		if ( bouton.classList.contains( 'est-en-cours' ) ) {
			return;
		}
		bouton.classList.add( 'est-en-cours' );
		var nom = ( d.getAttribute( 'data-nom' ) || 'video' ) + '-story.jpg';
		var fin = function () {
			bouton.classList.remove( 'est-en-cours' );
		};
		dessinerStory( d ).then( function ( blob ) {
			var fichier = window.File ? new File( [ blob ], nom, { type: 'image/jpeg' } ) : null;
			if ( fichier && navigator.canShare && navigator.canShare( { files: [ fichier ] } ) ) {
				return navigator.share( { files: [ fichier ], title: d.getAttribute( 'data-titre' ) } ).catch( function () {} );
			}
			var a = document.createElement( 'a' );
			a.href = URL.createObjectURL( blob );
			a.download = nom;
			document.body.appendChild( a );
			a.click();
			a.remove();
			window.setTimeout( function () {
				URL.revokeObjectURL( a.href );
			}, 4000 );
		} ).catch( function () {
			// L'affiche refusée au dessin (une autre origine, sans permission) : on ouvre l'affiche elle-même.
			var affiche = d.getAttribute( 'data-affiche' );
			if ( affiche ) {
				window.open( affiche, '_blank', 'noopener' );
			}
		} ).then( fin, fin );
	}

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

	// Quand le navigateur refuse la lecture automatique (au téléphone, l'iPhone en mode économie d'énergie, par exemple),
	// le premier geste dans la page la lance, toujours sans le son ; et la vidéo repart quand on revient dans la page.
	function relancer( e ) {
		var v = video( courant );
		if ( ! v || ! v.paused || pauseVoulue ) {
			return;
		}
		// La vidéo et ses boutons ont leur propre geste (lire, mettre en pause, le son) : on ne le double pas.
		if ( e && e.target && e.target.closest && e.target.closest( '.er-reels-lecteur, .er-reels-lecture, .er-reels-son' ) ) {
			return;
		}
		v.muted = ! avecSon;
		lire( v );
	}
	[ 'touchend', 'pointerup', 'keydown' ].forEach( function ( type ) {
		document.addEventListener( type, relancer, { capture: true, passive: true } );
	} );
	document.addEventListener( 'visibilitychange', function () {
		if ( ! document.hidden ) {
			relancer();
		}
	} );
	window.addEventListener( 'pageshow', function ( e ) {
		if ( e.persisted ) {
			relancer();
		}
	} );

	// Une phrase cliquée : la vidéo y revient.
	textes.forEach( function ( bloc, i ) {
		bloc.addEventListener( 'click', function ( e ) {
			var vers = e.target.closest( '.er-reels-vers' );
			var v = video( i );
			if ( ! vers || ! v || i !== courant ) {
				return;
			}
			v.currentTime = parseFloat( vers.getAttribute( 'data-a' ) ) || 0;
			pauseVoulue = false;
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
