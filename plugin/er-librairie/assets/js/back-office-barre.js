/*
 * La recherche de la barre du haut, dans le back-office (18 déc. 2026, planches « La barre du haut 6 ») ; la même dans
 * le menu au téléphone (B, « la pleine page »), qui s'ouvre et se ferme ici aussi. La recherche : les livres,
 * les auteurs, les commandes (ou, pour la rédaction, ses articles, événements et pages), par groupes, au fil de la
 * frappe. La touche « / » y mène ; les flèches choisissent une ligne, Entrée l'ouvre ; sans ligne choisie, Entrée
 * cherche dans la liste des livres (ou des articles). Échap referme.
 */
( function () {
	'use strict';

	var reglages = window.erBarre || {};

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

	// Une recherche : celle de la barre, et celle du menu au téléphone.
	function brancher( champ ) {
		var formulaire = champ.form;
		var panneau = formulaire && formulaire.querySelector( '.er-chercher-resultats' );
		if ( ! panneau || ! reglages.ajax ) {
			return;
		}
		var prefixe = champ.id + '-ligne-';
		var minuterie = 0;
		var requete = null;
		var lignes = [];
		var choix = -1;
		var dernier = '';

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

		// Avec l'assistant (data-demander), la première ligne propose de lui poser la question : dans le back-office,
		// assistant.js écoute l'événement « er-demander » sur le formulaire ; sur le site, la barre commence elle-même
		// la conversation (avec la page où l'on est) et l'ouvre dans le back-office.
		function demander( q ) {
			ouvrir( false );
			if ( reglages.ia && reglages.ia.rest ) {
				demanderDuSite( q );
				return;
			}
			formulaire.dispatchEvent( new CustomEvent( 'er-demander', { detail: { texte: q } } ) );
		}

		function demanderDuSite( q ) {
			if ( ! q || formulaire.classList.contains( 'est-en-route' ) ) {
				return;
			}
			formulaire.classList.add( 'est-en-route' );
			fetch( reglages.ia.rest + 'conversations', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': reglages.ia.jeton },
				body: JSON.stringify( { texte: q, pieces: [], ici: reglages.ia.ici || {} } )
			} )
				.then( function ( reponse ) {
					return reponse.json().then( function ( donnees ) {
						if ( ! reponse.ok || ! donnees || ! donnees.id ) {
							throw donnees || {};
						}
						return donnees;
					} );
				} )
				.then( function ( conv ) {
					window.location.href = reglages.ia.page + '&conversation=' + conv.id;
				} )
				.catch( function ( e ) {
					formulaire.classList.remove( 'est-en-route' );
					window.alert( ( e && e.message ) || reglages.ia.erreur || '' );
				} );
		}

		function ligneDemander( q ) {
			var a = element( 'a', 'er-chercher-ligne er-chercher-demander' );
			a.href = '#';
			a.id = prefixe + lignes.length;
			a.setAttribute( 'role', 'option' );
			a.setAttribute( 'aria-selected', 'false' );
			a.dataset.demander = q;
			var textes = element( 'span', 'er-chercher-textes' );
			textes.appendChild( element( 'span', 'er-chercher-titre', ( reglages.demander || '%s' ).replace( '%s', q ) ) );
			if ( reglages.demanderSous ) {
				textes.appendChild( element( 'span', 'er-chercher-sous', reglages.demanderSous ) );
			}
			a.appendChild( textes );
			var mac = /Mac|iPhone|iPad/.test( navigator.platform || navigator.userAgent || '' );
			a.appendChild( element( 'kbd', 'er-chercher-touche-demander', ( mac ? '⌘' : 'Ctrl' ) + ' ' + ( reglages.entree || 'Entrée' ) ) );
			a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				demander( q );
			} );
			a.addEventListener( 'mousemove', function () {
				marquer( lignes.indexOf( a ) );
			} );
			panneau.appendChild( a );
			lignes.push( a );
		}

		function afficher( groupes, q ) {
			panneau.textContent = '';
			lignes = [];
			if ( formulaire.hasAttribute( 'data-demander' ) ) {
				ligneDemander( q );
			}
			if ( ! groupes.length ) {
				panneau.appendChild( element( 'p', 'er-chercher-rien', ( reglages.rien || '' ).replace( '%s', q ) ) );
			}
			groupes.forEach( function ( groupe ) {
				panneau.appendChild( element( 'p', 'er-chercher-groupe', groupe.titre ) );
				( groupe.items || [] ).forEach( function ( item ) {
					var a = element( 'a', 'er-chercher-ligne' );
					a.href = item.adresse;
					a.id = prefixe + lignes.length;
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
			if ( requete ) {
				requete.abort();
			}
			if ( q.length < 2 ) {
				panneau.textContent = '';
				lignes = [];
				ouvrir( false );
				return;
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
			if ( panneau.firstChild && champ.value.trim().length >= 2 ) {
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
			} else if ( 'Enter' === e.key && ( e.metaKey || e.ctrlKey ) ) {
				// ⌘ Entrée : la question part à l'assistant ; dans le back-office, assistant.js s'en charge.
				if ( reglages.ia && formulaire.hasAttribute( 'data-demander' ) ) {
					e.preventDefault();
					demander( champ.value.trim() );
				}
				return;
			} else if ( 'Enter' === e.key && choix >= 0 && lignes[ choix ] && ! panneau.hidden ) {
				e.preventDefault();
				if ( lignes[ choix ].dataset.demander ) {
					demander( lignes[ choix ].dataset.demander );
				} else {
					window.location.href = lignes[ choix ].href;
				}
			} else if ( 'Enter' === e.key && 'TEXTAREA' === champ.tagName && ! e.shiftKey ) {
				// La grande boîte de l'accueil est une zone de texte : Entrée y cherche, Maj Entrée va à la ligne.
				e.preventDefault();
				if ( champ.value.trim() ) {
					formulaire.submit();
				}
			} else if ( 'Escape' === e.key && ! panneau.hidden ) {
				e.stopPropagation();
				ouvrir( false );
			} else if ( 'Escape' === e.key ) {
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
	}

	Array.prototype.forEach.call( document.querySelectorAll( '.er-chercher .er-chercher-champ' ), brancher );

	// « / » mène à la recherche visible, sauf quand on écrit déjà quelque part.
	document.addEventListener( 'keydown', function ( e ) {
		if ( '/' !== e.key || e.ctrlKey || e.metaKey || e.altKey ) {
			return;
		}
		var cible = e.target;
		var balise = cible && cible.tagName;
		if ( cible && ( cible.isContentEditable || 'INPUT' === balise || 'TEXTAREA' === balise || 'SELECT' === balise ) ) {
			return;
		}
		var champs = Array.prototype.filter.call( document.querySelectorAll( '.er-chercher-champ' ), function ( c ) {
			return null !== c.offsetParent;
		} );
		if ( champs.length ) {
			e.preventDefault();
			champs[ 0 ].focus();
			champs[ 0 ].select();
		}
	} );

	// Le menu au téléphone : une page entière ; une entrée qui a des pages s'ouvre sur la sienne.
	var menu = document.getElementById( 'er-mm' );
	var bouton = document.querySelector( '#wp-admin-bar-er-menu-mobile > .ab-item' );
	if ( ! menu || ! bouton ) {
		return;
	}
	var corps = menu.querySelector( '.er-mm-corps' );
	bouton.setAttribute( 'role', 'button' );
	bouton.setAttribute( 'aria-expanded', 'false' );
	bouton.setAttribute( 'aria-controls', 'er-mm' );

	function montrer( page ) {
		menu.setAttribute( 'data-page', page );
		Array.prototype.forEach.call( menu.querySelectorAll( '.er-mm-page' ), function ( section ) {
			section.hidden = section.getAttribute( 'data-page' ) !== page;
		} );
		corps.scrollTop = 0;
	}

	function ouvrirMenu() {
		montrer( 'menu' );
		menu.hidden = false;
		document.documentElement.classList.add( 'er-mm-ouvert' );
		bouton.setAttribute( 'aria-expanded', 'true' );
		menu.querySelector( '.er-mm-fermer' ).focus();
	}

	function fermerMenu() {
		menu.hidden = true;
		document.documentElement.classList.remove( 'er-mm-ouvert' );
		bouton.setAttribute( 'aria-expanded', 'false' );
		bouton.focus();
	}

	bouton.addEventListener( 'click', function ( e ) {
		e.preventDefault();
		ouvrirMenu();
	} );

	menu.addEventListener( 'click', function ( e ) {
		var vers = e.target.closest( '[data-ouvre]' );
		if ( vers ) {
			e.preventDefault();
			montrer( vers.getAttribute( 'data-ouvre' ) );
			return;
		}
		if ( e.target.closest( '.er-mm-fermer' ) ) {
			fermerMenu();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key || menu.hidden ) {
			return;
		}
		if ( 'menu' !== menu.getAttribute( 'data-page' ) ) {
			montrer( 'menu' );
		} else {
			fermerMenu();
		}
	} );

	// Un grand écran (le téléphone tourné, la fenêtre élargie) referme la page.
	window.matchMedia( '(min-width: 783px)' ).addEventListener( 'change', function ( m ) {
		if ( m.matches && ! menu.hidden ) {
			fermerMenu();
		}
	} );
}() );
