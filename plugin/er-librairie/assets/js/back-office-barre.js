/*
 * La recherche de la barre du haut, dans le back-office (18 déc. 2026, planches « La barre du haut 6 ») : les livres,
 * les auteurs, les commandes (ou, pour la rédaction, ses articles, événements et pages), par groupes, au fil de la
 * frappe. La touche « / » y mène ; les flèches choisissent une ligne, Entrée l'ouvre ; sans ligne choisie, Entrée
 * cherche dans la liste des livres (ou des articles). Échap referme.
 */
( function () {
	'use strict';

	var reglages = window.erBarre || {};
	var champ = document.getElementById( 'er-chercher-champ' );
	var panneau = document.getElementById( 'er-chercher-resultats' );
	if ( ! champ || ! panneau || ! reglages.ajax ) {
		return;
	}
	var formulaire = champ.form;
	var minuterie = 0;
	var requete = null;
	var lignes = [];
	var choix = -1;
	var dernier = '';

	function element( balise, classe, texte ) {
		var n = document.createElement( balise );
		if ( classe ) {
			n.className = classe;
		}
		if ( texte ) {
			n.textContent = texte;
		}
		return n;
	}

	function ouvrir( oui ) {
		panneau.hidden = ! oui;
		champ.setAttribute( 'aria-expanded', oui ? 'true' : 'false' );
	}

	function marquer( i ) {
		choix = i;
		lignes.forEach( function ( a, j ) {
			a.classList.toggle( 'est-choisi', j === i );
			a.setAttribute( 'aria-selected', j === i ? 'true' : 'false' );
		} );
		if ( lignes[ i ] ) {
			champ.setAttribute( 'aria-activedescendant', lignes[ i ].id );
			lignes[ i ].scrollIntoView( { block: 'nearest' } );
		} else {
			champ.removeAttribute( 'aria-activedescendant' );
		}
	}

	function afficher( groupes, q ) {
		panneau.textContent = '';
		lignes = [];
		if ( ! groupes.length ) {
			panneau.appendChild( element( 'p', 'er-chercher-rien', ( reglages.rien || '' ).replace( '%s', q ) ) );
		}
		groupes.forEach( function ( groupe ) {
			panneau.appendChild( element( 'p', 'er-chercher-groupe', groupe.titre ) );
			( groupe.items || [] ).forEach( function ( item ) {
				var a = element( 'a', 'er-chercher-ligne' );
				a.href = item.adresse;
				a.id = 'er-chercher-ligne-' + lignes.length;
				a.setAttribute( 'role', 'option' );
				a.setAttribute( 'aria-selected', 'false' );
				if ( item.livre ) {
					var couverture = element( 'span', 'er-chercher-couv' );
					if ( item.image ) {
						var image = element( 'img' );
						image.src = item.image;
						image.alt = '';
						image.loading = 'lazy';
						couverture.appendChild( image );
					}
					a.appendChild( couverture );
				}
				var textes = element( 'span', 'er-chercher-textes' );
				textes.appendChild( element( 'span', 'er-chercher-titre' + ( item.livre ? ' est-livre' : '' ), item.titre ) );
				if ( item.sous ) {
					textes.appendChild( element( 'span', 'er-chercher-sous', item.sous ) );
				}
				a.appendChild( textes );
				a.addEventListener( 'mousemove', function () {
					marquer( lignes.indexOf( a ) );
				} );
				panneau.appendChild( a );
				lignes.push( a );
			} );
		} );
		var tout = element( 'button', 'er-chercher-tout', ( reglages.tout || '' ).replace( '%s', q ) );
		tout.type = 'submit';
		panneau.appendChild( tout );
		marquer( -1 );
		ouvrir( true );
	}

	function chercher() {
		var q = champ.value.trim();
		if ( q === dernier && ! panneau.hidden ) {
			return;
		}
		dernier = q;
		if ( q.length < 2 ) {
			if ( requete ) {
				requete.abort();
			}
			panneau.textContent = '';
			lignes = [];
			ouvrir( false );
			return;
		}
		if ( requete ) {
			requete.abort();
		}
		requete = new AbortController();
		var adresse = reglages.ajax + '?action=er_barre_chercher&jeton=' + encodeURIComponent( reglages.jeton ) + '&q=' + encodeURIComponent( q );
		fetch( adresse, { credentials: 'same-origin', signal: requete.signal } )
			.then( function ( reponse ) {
				return reponse.json();
			} )
			.then( function ( reponse ) {
				if ( reponse && reponse.success && champ.value.trim() === q ) {
					afficher( reponse.data.groupes || [], q );
				}
			} )
			.catch( function () {} );
	}

	champ.addEventListener( 'input', function () {
		window.clearTimeout( minuterie );
		minuterie = window.setTimeout( chercher, 160 );
	} );

	champ.addEventListener( 'focus', function () {
		if ( lignes.length || panneau.firstChild ) {
			ouvrir( true );
		}
	} );

	champ.addEventListener( 'keydown', function ( e ) {
		if ( 'ArrowDown' === e.key && lignes.length ) {
			e.preventDefault();
			ouvrir( true );
			marquer( Math.min( choix + 1, lignes.length - 1 ) );
		} else if ( 'ArrowUp' === e.key && lignes.length ) {
			e.preventDefault();
			marquer( Math.max( choix - 1, -1 ) );
		} else if ( 'Enter' === e.key && choix >= 0 && lignes[ choix ] && ! panneau.hidden ) {
			e.preventDefault();
			window.location.href = lignes[ choix ].href;
		} else if ( 'Escape' === e.key ) {
			ouvrir( false );
			champ.blur();
		}
	} );

	formulaire.addEventListener( 'submit', function ( e ) {
		if ( ! champ.value.trim() ) {
			e.preventDefault();
		}
	} );

	document.addEventListener( 'click', function ( e ) {
		if ( ! formulaire.contains( e.target ) ) {
			ouvrir( false );
		}
	} );

	// « / » mène à la recherche, sauf quand on écrit déjà quelque part.
	document.addEventListener( 'keydown', function ( e ) {
		if ( '/' !== e.key || e.ctrlKey || e.metaKey || e.altKey ) {
			return;
		}
		var cible = e.target;
		var balise = cible && cible.tagName;
		if ( cible && ( cible.isContentEditable || 'INPUT' === balise || 'TEXTAREA' === balise || 'SELECT' === balise ) ) {
			return;
		}
		e.preventDefault();
		champ.focus();
		champ.select();
	} );
}() );
