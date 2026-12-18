/**
 * Le tableau de bord E, « les cartes » : ranger les cartes. « Ranger les cartes » fait paraître, sur chacune, de quoi
 * l'avancer, la reculer ou la retirer ; on peut aussi la tirer à sa place. « Ajouter une carte » remet une carte
 * retirée. L'ordre se garde dans le compte de chacun (admin-ajax, er_tdb_ranger).
 */
( function () {
	'use strict';

	const tableau = document.querySelector( '.er-tableau' );
	const reglage = window.erTableau;
	if ( ! tableau || ! reglage ) {
		return;
	}
	const grille = tableau.querySelector( '.er-cartes' );
	const ranger = tableau.querySelector( '[data-er-ranger]' );
	const ajouter = tableau.querySelector( '[data-er-ajouter]' );
	const liste = tableau.querySelector( '.er-tableau__a-ajouter' );
	const cachees = new Set( reglage.cachees || [] );
	let ordre = ( reglage.ordre || [] ).slice();

	const cartes = () => Array.from( grille.querySelectorAll( '.er-carte' ) );

	// L'ordre complet : les cartes visibles dans l'ordre de la page, les cartes retirées gardant leur place.
	function recomposer() {
		const vues = cartes().map( ( c ) => c.dataset.carte );
		let k = 0;
		ordre = ordre.map( ( c ) => ( cachees.has( c ) ? c : vues[ k++ ] ) ).filter( Boolean );
		vues.slice( k ).forEach( ( c ) => ordre.push( c ) );
	}

	function garder( extra ) {
		const corps = new URLSearchParams();
		corps.append( 'action', 'er_tdb_ranger' );
		corps.append( 'jeton', reglage.jeton );
		Object.entries( extra || {} ).forEach( ( [ cle, valeur ] ) => corps.append( cle, valeur ) );
		ordre.forEach( ( c ) => corps.append( 'ordre[]', c ) );
		cachees.forEach( ( c ) => corps.append( 'cachees[]', c ) );
		return fetch( reglage.ajax, { method: 'POST', credentials: 'same-origin', body: corps } );
	}

	function modeRanger( actif ) {
		tableau.classList.toggle( 'est-a-ranger', actif );
		ranger.setAttribute( 'aria-pressed', actif ? 'true' : 'false' );
		ranger.textContent = actif ? reglage.textes.fini : reglage.textes.ranger;
		cartes().forEach( ( c ) => {
			c.draggable = actif;
		} );
	}

	ranger.addEventListener( 'click', () => modeRanger( ! tableau.classList.contains( 'est-a-ranger' ) ) );

	// La liste des cartes retirées.
	function ouvrirListe( ouverte ) {
		liste.hidden = ! ouverte;
		ajouter.setAttribute( 'aria-expanded', ouverte ? 'true' : 'false' );
	}
	ajouter.addEventListener( 'click', () => ouvrirListe( liste.hidden ) );
	document.addEventListener( 'click', ( e ) => {
		if ( ! liste.hidden && ! liste.contains( e.target ) && e.target !== ajouter ) {
			ouvrirListe( false );
		}
	} );
	liste.addEventListener( 'click', ( e ) => {
		const remettre = e.target.closest( '[data-er-remettre]' );
		if ( remettre ) {
			cachees.delete( remettre.dataset.erRemettre );
			garder().then( () => window.location.reload() );
			return;
		}
		if ( e.target.closest( '[data-er-origine]' ) && window.confirm( reglage.textes.origine ) ) {
			garder( { origine: '1' } ).then( () => window.location.reload() );
		}
	} );

	// Avancer, reculer, retirer.
	grille.addEventListener( 'click', ( e ) => {
		const bouton = e.target.closest( '.er-carte__bouton' );
		if ( ! bouton ) {
			return;
		}
		const carte = bouton.closest( '.er-carte' );
		if ( bouton.hasAttribute( 'data-er-fermer' ) ) {
			const titre = carte.querySelector( '.er-carte__titre' ).textContent;
			cachees.add( carte.dataset.carte );
			carte.remove();
			const remettre = document.createElement( 'button' );
			remettre.type = 'button';
			remettre.dataset.erRemettre = carte.dataset.carte;
			remettre.textContent = titre;
			const plus = document.createElement( 'span' );
			plus.setAttribute( 'aria-hidden', 'true' );
			plus.textContent = '+';
			remettre.appendChild( plus );
			liste.insertBefore( remettre, liste.querySelector( '[data-er-origine]' ) );
			ajouter.disabled = false;
		} else if ( '-1' === bouton.dataset.erBouger && carte.previousElementSibling ) {
			grille.insertBefore( carte, carte.previousElementSibling );
			bouton.focus();
		} else if ( '1' === bouton.dataset.erBouger && carte.nextElementSibling ) {
			grille.insertBefore( carte.nextElementSibling, carte );
			bouton.focus();
		}
		recomposer();
		garder();
	} );

	// Tirer une carte à sa place.
	let tiree = null;
	grille.addEventListener( 'dragstart', ( e ) => {
		tiree = e.target.closest( '.er-carte' );
		if ( ! tiree ) {
			return;
		}
		tiree.classList.add( 'est-tiree' );
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData( 'text/plain', tiree.dataset.carte );
	} );
	grille.addEventListener( 'dragover', ( e ) => {
		if ( ! tiree ) {
			return;
		}
		e.preventDefault();
		const cible = e.target.closest( '.er-carte' );
		if ( ! cible || cible === tiree ) {
			return;
		}
		const r = cible.getBoundingClientRect();
		const apres = e.clientX - r.left > r.width / 2;
		grille.insertBefore( tiree, apres ? cible.nextElementSibling : cible );
	} );
	grille.addEventListener( 'drop', ( e ) => e.preventDefault() );
	grille.addEventListener( 'dragend', () => {
		if ( ! tiree ) {
			return;
		}
		tiree.classList.remove( 'est-tiree' );
		tiree = null;
		recomposer();
		garder();
	} );

	// « Préparer → » : vers la carte des commandes, ou vers la liste quand elle est retirée.
	tableau.addEventListener( 'click', ( e ) => {
		const lien = e.target.closest( '[data-er-vers]' );
		if ( lien && ! document.getElementById( 'er-carte-' + lien.dataset.erVers ) ) {
			e.preventDefault();
			window.location.href = lien.dataset.erSinon;
		}
	} );
}() );
