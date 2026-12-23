/**
 * La page d'une rencontre (les blocs er/rencontre-* de l'extension, inc/rencontre.php ; planches E3 et X1).
 *
 * - Le moins et le plus du nombre de places.
 * - Sous l'affiche accrochée, la phrase de la rencontre quand on a défilé.
 * - La vidéo YouTube : l'image, puis, au clic, la vidéo (youtube-nocookie) à la place ; YouTube ne se charge pas avant.
 * - Quand la rencontre a son texte : les sous-titres sur la vidéo, le passage qu'on entend marqué (et la phrase,
 *   soulignée de pervenche), « Le texte suit la vidéo », un clic sur une minute ou un chapitre y mène la vidéo ; les six
 *   premiers passages dépliés, « Lire tout le texte » pour le reste ; « Chercher dans la rencontre ».
 *
 * La vidéo se pilote par les messages de l'iframe de YouTube (enablejsapi), sans charger sa bibliothèque.
 */
( function () {
	'use strict';

	// Le nombre de places.
	document.querySelectorAll( '.er-evt-pas' ).forEach( function ( bouton ) {
		bouton.addEventListener( 'click', function () {
			var champ = bouton.parentNode.querySelector( 'input' );
			if ( ! champ ) {
				return;
			}
			var min = parseInt( champ.min, 10 ) || 1;
			var max = parseInt( champ.max, 10 ) || 10;
			var n = ( parseInt( champ.value, 10 ) || min ) + parseInt( bouton.dataset.pas, 10 );
			champ.value = Math.min( max, Math.max( min, n ) );
			champ.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
	} );

	// Sous l'affiche accrochée, la phrase de la rencontre, une fois la grande phrase du haut sortie de l'écran.
	var rappel = document.querySelector( '.er-rcn-rappel' );
	var grande = document.querySelector( '.er-rcn-phrase' );
	if ( rappel && grande && 'IntersectionObserver' in window ) {
		new IntersectionObserver( function ( entrees ) {
			var e = entrees[ 0 ];
			rappel.classList.toggle( 'est-visible', ! e.isIntersecting && e.boundingClientRect.top < 0 );
		} ).observe( grande );
	} else if ( rappel ) {
		rappel.classList.add( 'est-visible' );
	}

	var boite = document.querySelector( '.er-rcn-video[data-youtube]' );
	var texte = document.querySelector( '.er-rcn-texte' );
	var lien = boite && boite.querySelector( '.er-rcn-video-lire' );
	var iframe = null;
	var temps = 0;
	var entendu = false;

	// L'image de YouTube : la grande quand elle existe, sinon la moyenne (la grande manque à certaines vidéos).
	var image = lien && lien.querySelector( 'img' );
	if ( image ) {
		var repli = function () {
			if ( image.src.indexOf( 'maxresdefault' ) !== -1 ) {
				image.src = image.src.replace( 'maxresdefault', 'hqdefault' );
			}
		};
		var verifier = function () {
			if ( image.naturalWidth && image.naturalWidth <= 120 ) {
				repli();
			}
		};
		image.addEventListener( 'error', repli );
		image.addEventListener( 'load', verifier );
		if ( image.complete ) {
			verifier();
		}
	}

	function commande( fonction, args ) {
		if ( iframe && iframe.contentWindow ) {
			iframe.contentWindow.postMessage( JSON.stringify( { event: 'command', func: fonction, args: args || [], id: 1, channel: 'widget' } ), '*' );
		}
	}

	function ecouter() {
		if ( iframe && iframe.contentWindow ) {
			iframe.contentWindow.postMessage( JSON.stringify( { event: 'listening', id: 1, channel: 'widget' } ), '*' );
		}
	}

	// Lancer la vidéo (à un moment donné) : la première fois, l'iframe prend la place de l'image.
	function lancer( debut ) {
		if ( ! boite ) {
			return;
		}
		if ( iframe ) {
			if ( typeof debut === 'number' ) {
				commande( 'seekTo', [ debut, true ] );
			}
			commande( 'playVideo' );
			return;
		}
		var params = new URLSearchParams( { autoplay: '1', enablejsapi: '1', rel: '0', playsinline: '1', origin: window.location.origin } );
		if ( typeof debut === 'number' && debut > 0 ) {
			params.set( 'start', String( Math.floor( debut ) ) );
		}
		iframe = document.createElement( 'iframe' );
		iframe.src = 'https://www.youtube-nocookie.com/embed/' + boite.dataset.youtube + '?' + params.toString();
		var nom = lien.querySelector( '.screen-reader-text' );
		iframe.title = nom ? nom.textContent : '';
		iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
		iframe.allowFullscreen = true;
		iframe.addEventListener( 'load', function () {
			ecouter();
			// YouTube répond quand il est prêt : on redemande quelques fois.
			var essais = 0;
			var relance = window.setInterval( function () {
				essais++;
				if ( entendu || essais > 10 ) {
					window.clearInterval( relance );
					return;
				}
				ecouter();
			}, 500 );
		} );
		lien.replaceWith( iframe );
		montrerSousTitres();
	}

	// Une adresse ?t=90 (un chapitre, dans les résultats de Google) : la vidéo part de ce moment-là.
	var depart = parseInt( new URLSearchParams( window.location.search ).get( 't' ), 10 );
	if ( lien ) {
		lien.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			lancer( depart > 0 ? depart : undefined );
		} );
	}

	// Ce que dit YouTube : le moment de la vidéo.
	window.addEventListener( 'message', function ( e ) {
		if ( ! iframe || e.source !== iframe.contentWindow ) {
			return;
		}
		var donnees;
		try {
			donnees = typeof e.data === 'string' ? JSON.parse( e.data ) : e.data;
		} catch ( erreur ) {
			return;
		}
		entendu = true;
		if ( donnees && donnees.info && typeof donnees.info.currentTime === 'number' ) {
			temps = donnees.info.currentTime;
			suivre( temps );
		}
	} );

	/* Le texte et les sous-titres ---------------------------------------------------------------------------------- */
	var cues = [];
	var donneesCues = texte && texte.querySelector( '.er-rcn-cues' );
	if ( donneesCues ) {
		try {
			cues = JSON.parse( donneesCues.textContent ) || [];
		} catch ( erreur ) {
			cues = [];
		}
	}
	var sousTitre = boite && boite.querySelector( '.er-rcn-sous-titre' );
	var choixSt = boite && boite.querySelector( '.er-rcn-st' );
	var stActifs = true;

	function montrerSousTitres() {
		if ( choixSt && cues.length ) {
			choixSt.hidden = false;
		}
	}
	if ( choixSt ) {
		choixSt.addEventListener( 'click', function () {
			stActifs = ! stActifs;
			choixSt.setAttribute( 'aria-pressed', stActifs ? 'true' : 'false' );
			if ( ! stActifs && sousTitre ) {
				sousTitre.hidden = true;
			}
		} );
	}

	// La phrase dite au moment t (les phrases sont dans l'ordre).
	function phraseA( t ) {
		var bas = 0;
		var haut = cues.length - 1;
		var trouve = -1;
		while ( bas <= haut ) {
			var milieu = ( bas + haut ) >> 1;
			if ( cues[ milieu ][ 0 ] <= t ) {
				trouve = milieu;
				bas = milieu + 1;
			} else {
				haut = milieu - 1;
			}
		}
		return trouve >= 0 && t < cues[ trouve ][ 1 ] + 0.4 ? trouve : -1;
	}

	var passages = texte ? Array.prototype.slice.call( texte.querySelectorAll( '.er-rcn-passage' ) ) : [];
	var phrases = texte ? Array.prototype.slice.call( texte.querySelectorAll( '.er-rcn-phrase-dite' ) ) : [];
	var caseSuivre = texte && texte.querySelector( '.er-rcn-suivre input' );
	var enCours = null;
	var phraseEnCours = null;
	var visible = false;
	if ( texte && 'IntersectionObserver' in window ) {
		new IntersectionObserver( function ( entrees ) {
			visible = entrees[ 0 ].isIntersecting;
		} ).observe( texte );
	}

	function suivre( t ) {
		// Les sous-titres.
		if ( sousTitre && cues.length ) {
			var k = phraseA( t );
			if ( stActifs && k >= 0 ) {
				sousTitre.textContent = cues[ k ][ 2 ];
				sousTitre.hidden = false;
			} else {
				sousTitre.hidden = true;
			}
		}
		if ( ! passages.length ) {
			return;
		}
		// Le passage qu'on entend.
		var actuel = null;
		for ( var i = 0; i < passages.length; i++ ) {
			if ( parseFloat( passages[ i ].dataset.a ) <= t ) {
				actuel = passages[ i ];
			} else {
				break;
			}
		}
		if ( actuel !== enCours ) {
			if ( enCours ) {
				enCours.classList.remove( 'est-en-cours' );
			}
			enCours = actuel;
			if ( enCours ) {
				enCours.classList.add( 'est-en-cours' );
				// Le texte suit la vidéo quand on le lit (la partie est à l'écran) et qu'on ne cherche pas.
				if ( caseSuivre && caseSuivre.checked && visible && ! texte.classList.contains( 'est-cherche' ) ) {
					if ( texte.classList.contains( 'est-replie' ) && passages.indexOf( enCours ) >= 6 ) {
						deplier();
					}
					var r = enCours.getBoundingClientRect();
					if ( r.top < 80 || r.bottom > window.innerHeight - 40 ) {
						enCours.scrollIntoView( { block: 'center', behavior: 'smooth' } );
					}
				}
			}
		}
		// La phrase, soulignée.
		var phrase = null;
		for ( var j = 0; j < phrases.length; j++ ) {
			if ( parseFloat( phrases[ j ].dataset.a ) <= t ) {
				phrase = phrases[ j ];
			} else {
				break;
			}
		}
		if ( phrase !== phraseEnCours ) {
			if ( phraseEnCours ) {
				phraseEnCours.classList.remove( 'est-dite' );
			}
			phraseEnCours = phrase;
			if ( phraseEnCours ) {
				phraseEnCours.classList.add( 'est-dite' );
			}
		}
	}

	// Un clic sur une minute ou un chapitre : la vidéo y va (on remonte la voir).
	if ( texte ) {
		texte.addEventListener( 'click', function ( e ) {
			var cible = e.target.closest( '[data-a]' );
			if ( ! cible || ( cible.tagName !== 'A' ) || ! boite ) {
				return;
			}
			e.preventDefault();
			var a = parseFloat( cible.dataset.a ) || 0;
			boite.scrollIntoView( { block: 'start', behavior: 'smooth' } );
			lancer( a );
			suivre( a );
		} );
	}

	// Les six premiers passages, puis « Lire tout le texte ».
	var tout = texte && texte.querySelector( '.er-rcn-tout' );
	function deplier() {
		texte.classList.remove( 'est-replie' );
		if ( tout ) {
			tout.hidden = true;
		}
	}
	if ( texte && passages.length > 6 && tout ) {
		texte.classList.add( 'est-replie' );
		tout.hidden = false;
		tout.addEventListener( 'click', deplier );
	}

	// Chercher dans la rencontre : seuls les passages qui contiennent les mots restent.
	var champ = texte && texte.querySelector( '.er-rcn-chercher input' );
	var trouves = texte && texte.querySelector( '.er-rcn-trouves' );
	function sansAccents( s ) {
		return s.normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ).toLowerCase();
	}
	if ( champ ) {
		var index = passages.map( function ( p ) {
			return sansAccents( p.textContent );
		} );
		var attente = null;
		champ.addEventListener( 'input', function () {
			window.clearTimeout( attente );
			attente = window.setTimeout( function () {
				var q = sansAccents( champ.value.trim() );
				if ( q.length < 2 ) {
					texte.classList.remove( 'est-cherche' );
					passages.forEach( function ( p ) {
						p.classList.remove( 'est-trouve' );
					} );
					trouves.hidden = true;
					return;
				}
				var n = 0;
				passages.forEach( function ( p, i ) {
					var oui = index[ i ].indexOf( q ) !== -1;
					p.classList.toggle( 'est-trouve', oui );
					n += oui ? 1 : 0;
				} );
				texte.classList.add( 'est-cherche' );
				trouves.textContent = n === 0 ? trouves.dataset.aucun : ( n === 1 ? trouves.dataset.un : trouves.dataset.plusieurs.replace( '%d', String( n ) ) );
				trouves.hidden = false;
			}, 150 );
		} );
	}
} )();
