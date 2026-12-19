/**
 * Le tableau de bord d'un espace (inc/back-office/espace.php) : les onglets filtrent la liste, la liste choisit le
 * détail ; « Suivant », J et K passent d'une chose à l'autre ; les gestes de BerdIAev lui posent la question, comme
 * la recherche de la barre (assistant.js écoute « er-demander » sur son formulaire).
 */
( function () {
	'use strict';
	var page = document.querySelector( '.er-espace' );
	if ( ! page ) {
		return;
	}
	var onglets = Array.prototype.slice.call( page.querySelectorAll( '.er-espace__onglet' ) );
	var taches = Array.prototype.slice.call( page.querySelectorAll( '.er-espace__tache' ) );

	function detail( t ) {
		return document.getElementById( 'er-tache-' + t.getAttribute( 'data-tache' ) );
	}

	function visibles() {
		return taches.filter( function ( t ) {
			return ! t.parentNode.hidden;
		} );
	}

	// Le rang dans ce qui se voit : « 2 sur 5 ».
	function ranger() {
		var v = visibles();
		v.forEach( function ( t, i ) {
			var d = detail( t );
			if ( ! d ) {
				return;
			}
			var rang = d.querySelector( '.er-espace__rang' );
			var bouton = d.querySelector( '[data-er-suivant]' );
			if ( rang ) {
				rang.textContent = ( i + 1 ) + ' sur ' + v.length;
			}
			if ( bouton ) {
				bouton.disabled = v.length < 2;
			}
		} );
	}

	function choisir( t, focus ) {
		taches.forEach( function ( x ) {
			var oui = x === t;
			var d = detail( x );
			x.classList.toggle( 'est-choisie', oui );
			x.setAttribute( 'aria-selected', oui ? 'true' : 'false' );
			if ( d ) {
				d.hidden = ! oui;
			}
		} );
		if ( ! t ) {
			return;
		}
		if ( focus ) {
			t.focus();
		}
		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', '#' + t.getAttribute( 'data-tache' ) );
		}
	}

	function suivant( pas ) {
		var v = visibles();
		if ( ! v.length ) {
			return;
		}
		var i = v.indexOf( page.querySelector( '.er-espace__tache.est-choisie' ) );
		choisir( v[ ( i + pas + v.length ) % v.length ], true );
	}

	onglets.forEach( function ( o ) {
		o.addEventListener( 'click', function () {
			var filtre = o.getAttribute( 'data-onglet' );
			onglets.forEach( function ( x ) {
				x.classList.toggle( 'est-ici', x === o );
				x.setAttribute( 'aria-selected', x === o ? 'true' : 'false' );
			} );
			taches.forEach( function ( t ) {
				t.parentNode.hidden = 'tout' !== filtre && t.getAttribute( 'data-section' ) !== filtre;
			} );
			var choisie = page.querySelector( '.er-espace__tache.est-choisie' );
			if ( ! choisie || choisie.parentNode.hidden ) {
				choisir( visibles()[ 0 ], false );
			}
			ranger();
		} );
	} );

	taches.forEach( function ( t ) {
		t.addEventListener( 'click', function () {
			choisir( t, false );
		} );
	} );

	page.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-er-suivant]' ) ) {
			suivant( 1 );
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

	// J et K, hors des champs de saisie.
	document.addEventListener( 'keydown', function ( e ) {
		var cible = e.target;
		if ( e.metaKey || e.ctrlKey || e.altKey || ( cible && ( /^(INPUT|TEXTAREA|SELECT)$/.test( cible.tagName ) || cible.isContentEditable ) ) ) {
			return;
		}
		if ( 'j' === e.key ) {
			e.preventDefault();
			suivant( 1 );
		} else if ( 'k' === e.key ) {
			e.preventDefault();
			suivant( -1 );
		}
	} );

	// Revenir sur la page (un geste fait, la commande terminée) : la même chose, si elle attend encore.
	var ancre = window.location.hash.replace( '#', '' );
	if ( ancre ) {
		var retrouvee = taches.filter( function ( t ) {
			return t.getAttribute( 'data-tache' ) === ancre;
		} )[ 0 ];
		if ( retrouvee ) {
			choisir( retrouvee, false );
		}
	}
	ranger();
}() );
