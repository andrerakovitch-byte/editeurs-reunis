/**
 * Le journal au back-office (inc/back-office/journal-liste.php) :
 * - la liste : un article choisi montre son détail à droite, sans recharger (↑ et ↓, J et K pour passer de l'un à
 *   l'autre ; Entrée l'ouvre) ; sur un écran étroit, il s'ouvre directement ;
 * - le chemin de fer : on glisse une carte sur un jour (ou dans « sans date ») ; la page le dit au serveur, et remet la
 *   carte à sa place s'il refuse ;
 * - les boutons « … avec BerdIAev » passent la question au panneau de BerdIAev.
 */
( function () {
	'use strict';

	var page = document.querySelector( '.er-jnl' );
	if ( ! page ) {
		return;
	}
	var R = window.erJournal || {};
	var M = R.mots || {};

	/* La liste ------------------------------------------------------------------------------------------------- */

	var detail = page.querySelector( '.er-jnl__detail' );
	var etroit = window.matchMedia( '(max-width: 960px)' );

	function lignes() {
		return Array.prototype.slice.call( page.querySelectorAll( '.er-jnl__ligne' ) );
	}

	function choisir( ligne, garder ) {
		var id = ligne.getAttribute( 'data-article' );
		var actuelle = page.querySelector( '.er-jnl__ligne.est-choisie' );
		if ( actuelle === ligne ) {
			return;
		}
		var modele = document.getElementById( 'er-jnl-detail-' + id );
		if ( ! modele || ! detail ) {
			window.location.href = ligne.href;
			return;
		}
		// Le détail affiché retourne dans son modèle ; celui qu'on choisit prend sa place.
		if ( actuelle ) {
			var ancien = document.createElement( 'template' );
			ancien.id = 'er-jnl-detail-' + actuelle.getAttribute( 'data-article' );
			while ( detail.firstChild ) {
				ancien.content.appendChild( detail.firstChild );
			}
			page.appendChild( ancien );
			actuelle.classList.remove( 'est-choisie' );
			actuelle.removeAttribute( 'aria-current' );
		}
		detail.appendChild( document.importNode( modele.content, true ) );
		modele.parentNode.removeChild( modele );
		ligne.classList.add( 'est-choisie' );
		ligne.setAttribute( 'aria-current', 'true' );
		if ( ! garder && window.history && window.history.replaceState ) {
			try {
				window.history.replaceState( null, '', ligne.href );
			} catch ( err ) {}
		}
	}

	page.addEventListener( 'click', function ( e ) {
		var ligne = e.target.closest( '.er-jnl__ligne' );
		if ( ligne && ! e.metaKey && ! e.ctrlKey && ! e.shiftKey && 0 === e.button ) {
			e.preventDefault();
			// Sur un écran étroit, pas de détail à côté : on ouvre l'article.
			if ( etroit.matches && ligne.getAttribute( 'data-editer' ) ) {
				window.location.href = ligne.getAttribute( 'data-editer' );
				return;
			}
			choisir( ligne );
			return;
		}
		var demande = e.target.closest( '[data-er-demander]' );
		if ( demande ) {
			var formulaire = document.querySelector( '#wpadminbar form.er-chercher[data-demander]' );
			if ( formulaire ) {
				formulaire.dispatchEvent( new CustomEvent( 'er-demander', { detail: { texte: demande.getAttribute( 'data-er-demander' ) } } ) );
			}
		}
	} );

	// Un double-clic ouvre l'article.
	page.addEventListener( 'dblclick', function ( e ) {
		var ligne = e.target.closest( '.er-jnl__ligne' );
		if ( ligne && ligne.getAttribute( 'data-editer' ) ) {
			window.location.href = ligne.getAttribute( 'data-editer' );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		var cible = e.target;
		if ( e.metaKey || e.ctrlKey || e.altKey || ( cible && ( /^(INPUT|TEXTAREA|SELECT)$/.test( cible.tagName ) || cible.isContentEditable ) ) ) {
			return;
		}
		var toutes = lignes();
		if ( ! toutes.length ) {
			return;
		}
		var i = toutes.indexOf( page.querySelector( '.er-jnl__ligne.est-choisie' ) );
		var pas = 'ArrowDown' === e.key || 'j' === e.key ? 1 : ( 'ArrowUp' === e.key || 'k' === e.key ? -1 : 0 );
		if ( pas ) {
			e.preventDefault();
			var suivante = toutes[ Math.max( 0, Math.min( toutes.length - 1, i + pas ) ) ];
			choisir( suivante );
			suivante.focus();
			suivante.scrollIntoView( { block: 'nearest' } );
		} else if ( 'Enter' === e.key && i >= 0 && toutes[ i ] === document.activeElement && toutes[ i ].getAttribute( 'data-editer' ) ) {
			e.preventDefault();
			window.location.href = toutes[ i ].getAttribute( 'data-editer' );
		}
	} );

	/* Le chemin de fer ----------------------------------------------------------------------------------------- */

	var annonce = page.querySelector( '[data-er-annonce]' );
	var tiree = null;
	var origine = null;
	var suivante = null;

	var efface = 0;
	function dire( texte ) {
		if ( annonce ) {
			annonce.textContent = texte;
			window.clearTimeout( efface );
			efface = window.setTimeout( function () {
				annonce.textContent = '';
			}, 4000 );
		}
	}

	function recompter() {
		var sans = page.querySelector( '.er-jnl__sans' );
		if ( sans ) {
			sans.querySelector( '.er-jnl__nombre' ).textContent = sans.querySelectorAll( '.er-jnl__carte' ).length;
		}
	}

	function cases( el ) {
		var zone = el.closest( '[data-jour]' );
		if ( ! zone ) {
			return null;
		}
		return zone.classList.contains( 'er-jnl__cases' ) ? zone : zone.querySelector( '.er-jnl__cases' );
	}

	function poser( carte, dans, avant ) {
		var vide = dans.querySelector( '.er-jnl__vide' );
		dans.insertBefore( carte, avant && avant.parentNode === dans ? avant : vide );
		recompter();
	}

	page.addEventListener( 'dragstart', function ( e ) {
		var carte = e.target.closest && e.target.closest( '.er-jnl__carte[data-placable]' );
		if ( ! carte ) {
			return;
		}
		tiree = carte;
		origine = carte.parentNode;
		suivante = carte.nextSibling;
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData( 'text/plain', carte.getAttribute( 'data-article' ) );
		window.requestAnimationFrame( function () {
			carte.classList.add( 'est-tiree' );
		} );
		page.classList.add( 'est-en-train' );
	} );

	page.addEventListener( 'dragend', function () {
		if ( tiree ) {
			tiree.classList.remove( 'est-tiree' );
		}
		page.classList.remove( 'est-en-train' );
		Array.prototype.forEach.call( page.querySelectorAll( '.est-survolee' ), function ( z ) {
			z.classList.remove( 'est-survolee' );
		} );
		tiree = null;
	} );

	page.addEventListener( 'dragover', function ( e ) {
		if ( ! tiree ) {
			return;
		}
		var zone = cases( e.target );
		if ( ! zone ) {
			return;
		}
		// Un article programmé ne revient pas « sans date » par ici.
		if ( '' === zone.closest( '[data-jour]' ).getAttribute( 'data-jour' ) && 'prog' === tiree.getAttribute( 'data-etat' ) ) {
			return;
		}
		e.preventDefault();
		e.dataTransfer.dropEffect = 'move';
		Array.prototype.forEach.call( page.querySelectorAll( '.est-survolee' ), function ( z ) {
			if ( z !== zone ) {
				z.classList.remove( 'est-survolee' );
			}
		} );
		zone.classList.add( 'est-survolee' );
	} );

	page.addEventListener( 'drop', function ( e ) {
		if ( ! tiree ) {
			return;
		}
		var zone = cases( e.target );
		if ( ! zone ) {
			return;
		}
		e.preventDefault();
		var jour = zone.closest( '[data-jour]' ).getAttribute( 'data-jour' );
		var carte = tiree;
		var de = origine;
		var apres = suivante;
		if ( zone === de ) {
			return;
		}
		poser( carte, zone, null );
		carte.classList.add( 'est-en-attente' );
		window.fetch( R.placer, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': R.jeton },
			body: JSON.stringify( { id: parseInt( carte.getAttribute( 'data-article' ), 10 ), jour: jour } )
		} ).then( function ( r ) {
			return r.json().then( function ( d ) {
				if ( ! r.ok ) {
					throw new Error( ( d && d.message ) || M.erreur );
				}
				return d;
			} );
		} ).then( function () {
			carte.classList.remove( 'est-en-attente' );
			var titre = zone.closest( '.er-jnl__jour' );
			dire( jour ? ( M.place || '%s' ).replace( '%s', titre ? titre.querySelector( 'h3' ).textContent : jour ) : M.retire );
		} ).catch( function ( err ) {
			carte.classList.remove( 'est-en-attente' );
			poser( carte, de, apres );
			dire( err.message || M.erreur );
			carte.classList.add( 'est-refusee' );
			window.setTimeout( function () {
				carte.classList.remove( 'est-refusee' );
			}, 1600 );
		} );
	} );
}() );
