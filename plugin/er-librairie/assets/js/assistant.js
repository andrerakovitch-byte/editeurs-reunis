/*
 * L'assistant du back-office (19 déc. 2026). Trois scènes : l'accueil (la grande boîte : chercher ou demander), la
 * page d'une conversation, et le panneau à droite de toutes les autres pages (⌘ J, ou le bouton en bas à droite).
 *
 * Le serveur fait le travail un pas à la fois (inc/assistant) : ce script envoie la demande, puis redemande un pas
 * tant que l'assistant n'a pas fini, et montre au fur et à mesure ses étapes, ses réponses et les actions qu'il
 * propose (« Enregistrer le brouillon », « Confirmer ») : rien ne change sans un clic.
 */
( function () {
	'use strict';

	var R = window.erAssistant;
	if ( ! R || ! window.fetch ) {
		return;
	}
	var M = R.mots || {};
	var MAC = /Mac|iPhone|iPad/.test( navigator.platform || navigator.userAgent || '' );

	/* Les outils ------------------------------------------------------------------------------------------------ */

	function el( balise, classe, texte ) {
		var n = document.createElement( balise );
		if ( classe ) {
			n.className = classe;
		}
		if ( null !== texte && undefined !== texte && '' !== texte ) {
			n.textContent = texte;
		}
		return n;
	}

	var TRAITS = {
		bulle: '<path d="M4.5 5.25h15v10.5h-8.25L7.5 19.5v-3.75h-3z"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01" stroke-width="2.2"/>',
		fleche: '<path d="M12 19.5V5.25M6 11.25l6-6 6 6"/>',
		trombone: '<path d="M16.5 7.5l-7.25 7.25a2 2 0 1 0 2.83 2.83l7.6-7.6a4 4 0 0 0-5.66-5.66l-7.6 7.6a6 6 0 0 0 8.49 8.49L20 15.5"/>',
		plus: '<path d="M12 5.25v13.5M5.25 12h13.5"/>',
		croix: '<path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/>',
		horloge: '<circle cx="12" cy="12" r="8"/><path d="M12 7.5V12l3 2"/>',
		coche: '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		agrandir: '<path d="M14.25 4.5h5.25v5.25M19.5 4.5l-6.75 6.75M9.75 19.5H4.5v-5.25M4.5 19.5l6.75-6.75"/>',
		loupe: '<circle cx="10.5" cy="10.5" r="6.25"/><path d="M15.2 15.2 20 20"/>'
	};

	function svg( nom, taille ) {
		var n = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		n.setAttribute( 'width', taille || 18 );
		n.setAttribute( 'height', taille || 18 );
		n.setAttribute( 'viewBox', '0 0 24 24' );
		n.setAttribute( 'fill', 'none' );
		n.setAttribute( 'stroke', 'currentColor' );
		n.setAttribute( 'stroke-width', '1.5' );
		n.setAttribute( 'stroke-linecap', 'round' );
		n.setAttribute( 'stroke-linejoin', 'round' );
		n.setAttribute( 'aria-hidden', 'true' );
		n.setAttribute( 'focusable', 'false' );
		n.innerHTML = TRAITS[ nom ] || '';
		return n;
	}

	// Les couleurs d'un espace (celles du menu), en variables sur un nœud.
	function colorer( noeud, espace ) {
		var c = espace && R.couleurs && R.couleurs[ espace ];
		if ( c && c[ 0 ] ) {
			noeud.style.setProperty( '--er-c', c[ 0 ] );
			noeud.style.setProperty( '--er-t', c[ 1 ] );
			noeud.style.setProperty( '--er-b', c[ 2 ] );
		}
	}

	function api( methode, chemin, corps ) {
		return fetch( R.rest + chemin, {
			method: methode,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': R.jeton, 'Content-Type': 'application/json' },
			body: corps ? JSON.stringify( corps ) : undefined
		} ).then( function ( reponse ) {
			return reponse.json().catch( function () {
				return null;
			} ).then( function ( donnees ) {
				if ( ! reponse.ok ) {
					var e = new Error( ( donnees && donnees.message ) || M.erreur );
					e.statut = reponse.status;
					throw e;
				}
				return donnees;
			} );
		} );
	}

	function attendre( ms ) {
		return new Promise( function ( fin ) {
			window.setTimeout( fin, ms );
		} );
	}

	function pluriel( n, un, plusieurs ) {
		return ( 1 === n ? un : plusieurs ).replace( '%d', n );
	}

	// Le nom, tout en Inter, « IA » à la pervenche ; clair sur la pervenche.
	function nomNoeud( clair ) {
		var n = el( 'span', 'ia-nom' + ( clair ? ' ia-nom--clair' : '' ) );
		n.appendChild( el( 'span', '', 'Berd' ) );
		n.appendChild( el( 'span', 'ia-nom__ia', 'IA' ) );
		n.appendChild( el( 'span', '', 'ev' ) );
		return n;
	}

	// Le portrait dans un carré de pervenche ; un picto tant qu'il n'est pas dans la médiathèque.
	function avatarNoeud( taille, classe ) {
		var a = el( 'span', 'ia-av' + ( classe ? ' ' + classe : '' ) );
		a.style.width = taille + 'px';
		a.style.height = taille + 'px';
		if ( R.images && R.images.portrait ) {
			var img = el( 'img' );
			img.src = R.images.portrait;
			img.alt = '';
			a.appendChild( img );
		} else {
			a.appendChild( svg( 'bulle', Math.round( taille * 0.6 ) ) );
		}
		return a;
	}

	// Les badges : combien de conversations attendent une réponse (le rail, le lanceur, l'horloge).
	var attente = parseInt( R.attente, 10 ) || 0;
	function montrerBadges() {
		var carre = document.querySelector( '#er-nav .er-rail__espace[href*="page=er-accueil"] .er-rail__carre' );
		if ( carre && ! carre.querySelector( '[data-ia-badge]' ) ) {
			var b = el( 'span', 'er-rail__badge' );
			b.setAttribute( 'data-ia-badge', '' );
			carre.appendChild( b );
		}
		Array.prototype.forEach.call( document.querySelectorAll( '[data-ia-badge]' ), function ( n ) {
			n.textContent = attente > 9 ? '9+' : String( attente );
			n.hidden = ! attente;
		} );
	}
	function recompter() {
		return api( 'GET', 'conversations' ).then( function ( liste ) {
			attente = ( liste || [] ).filter( function ( c ) {
				return 'attend' === c.etat;
			} ).length;
			montrerBadges();
		}, function () {} );
	}

	// « ⌘ Entrée » sur un Mac, « Ctrl Entrée » ailleurs.
	Array.prototype.forEach.call( document.querySelectorAll( '.ia-touche-demander' ), function ( k ) {
		if ( ! MAC ) {
			k.textContent = k.textContent.replace( '⌘', 'Ctrl' );
		}
	} );

	/* Le fil : ce que la conversation montre -------------------------------------------------------------------- */

	function Fil( noeud, rappels ) {
		this.noeud = noeud;
		this.rappels = rappels || {};
	}

	Fil.prototype.montrer = function ( conv, travaille ) {
		var noeud = this.noeud;
		var rappels = this.rappels;
		var enBas = noeud.scrollHeight - noeud.scrollTop - noeud.clientHeight < 80;
		// Les étapes qu'on a dépliées le restent d'un rendu à l'autre.
		var ouverts = {};
		Array.prototype.forEach.call( noeud.querySelectorAll( '[data-i]' ), function ( d ) {
			if ( d.open || d.classList.contains( 'est-ouvert' ) ) {
				ouverts[ d.getAttribute( 'data-i' ) ] = true;
			}
		} );
		noeud.textContent = '';
		var vue = ( conv && conv.vue ) || [];
		if ( ! vue.length && ! travaille && rappels.vide ) {
			noeud.appendChild( el( 'p', 'ia-vide', rappels.vide ) );
		}
		vue.forEach( function ( item, i ) {
			var dernier = i === vue.length - 1;
			// Une réponse commence : son nom, et ses étapes à droite (un clic les déplie).
			if ( 'moi' !== item.type && 'erreur' !== item.type && ( 0 === i || 'moi' === vue[ i - 1 ].type ) ) {
				var qui = el( 'p', 'ia-qui' );
				qui.appendChild( avatarNoeud( 22 ) );
				qui.appendChild( nomNoeud( false ) );
				noeud.appendChild( qui );
				if ( 'etapes' === item.type ) {
					var bouton = el( 'button', 'ia-qui__etapes', pluriel( item.liste.length, M.etape, M.etapes ) );
					bouton.type = 'button';
					bouton.setAttribute( 'data-i', i );
					var liste = el( 'ul', 'ia-etapes__liste' );
					item.liste.forEach( function ( t ) {
						var li = el( 'li' );
						li.appendChild( svg( 'coche', 14 ) );
						li.appendChild( el( 'span', '', t ) );
						liste.appendChild( li );
					} );
					var ouvrirListe = function ( oui ) {
						bouton.classList.toggle( 'est-ouvert', oui );
						bouton.setAttribute( 'aria-expanded', oui ? 'true' : 'false' );
						liste.hidden = ! oui;
					};
					ouvrirListe( !! ouverts[ i ] || ( dernier && travaille ) );
					bouton.addEventListener( 'click', function () {
						ouvrirListe( liste.hidden );
					} );
					qui.appendChild( bouton );
					noeud.appendChild( liste );
					return;
				}
			}
			if ( 'moi' === item.type ) {
				var moi = el( 'div', 'ia-moi', item.texte );
				( item.pieces || [] ).forEach( function ( nom ) {
					var piece = el( 'span', 'ia-moi__piece' );
					piece.appendChild( svg( 'trombone', 13 ) );
					piece.appendChild( el( 'span', '', nom ) );
					moi.appendChild( piece );
				} );
				noeud.appendChild( moi );
			} else if ( 'etapes' === item.type ) {
				var details = el( 'details', 'ia-etapes' );
				details.setAttribute( 'data-i', i );
				details.open = !! ouverts[ i ] || ( dernier && travaille );
				details.appendChild( el( 'summary', '', pluriel( item.liste.length, M.etape, M.etapes ) ) );
				var ul = el( 'ul' );
				item.liste.forEach( function ( t ) {
					var li = el( 'li' );
					li.appendChild( svg( 'coche', 14 ) );
					li.appendChild( el( 'span', '', t ) );
					ul.appendChild( li );
				} );
				details.appendChild( ul );
				noeud.appendChild( details );
			} else if ( 'lui' === item.type ) {
				var lui = el( 'div', 'ia-lui' );
				lui.innerHTML = item.html; // Écrit et échappé par le serveur (er_ia_html).
				if ( item.sources && item.sources.length ) {
					var sources = el( 'p', 'ia-sources', M.sources + ' ' );
					item.sources.forEach( function ( s, k ) {
						var a = el( 'a', '', s.hote || s.adresse );
						a.href = s.adresse;
						a.target = '_blank';
						a.rel = 'noopener';
						if ( s.titre ) {
							a.title = s.titre;
						}
						if ( k ) {
							sources.appendChild( document.createTextNode( ', ' ) );
						}
						sources.appendChild( a );
					} );
					lui.appendChild( sources );
				}
				noeud.appendChild( lui );
			} else if ( 'objets' === item.type ) {
				var objets = el( 'div', 'ia-objets' );
				item.liste.forEach( function ( o ) {
					var a = el( 'a', 'ia-objet' );
					a.href = o.url;
					colorer( a, o.espace );
					if ( o.livre ) {
						var couv = el( 'span', 'ia-objet__couv' );
						if ( o.image ) {
							var img = el( 'img' );
							img.src = o.image;
							img.alt = '';
							img.loading = 'lazy';
							couv.appendChild( img );
						}
						a.appendChild( couv );
					} else {
						a.appendChild( el( 'span', 'ia-carre' ) );
					}
					var mots = el( 'span', 'ia-objet__mots' );
					mots.appendChild( el( 'span', 'ia-objet__titre' + ( o.livre ? ' est-livre' : '' ), o.titre ) );
					if ( o.sous ) {
						mots.appendChild( el( 'span', 'ia-objet__sous', o.sous ) );
					}
					if ( o.sous2 ) {
						mots.appendChild( el( 'span', 'ia-objet__sous', o.sous2 ) );
					}
					a.appendChild( mots );
					a.appendChild( el( 'span', 'ia-objet__fleche', '→' ) );
					objets.appendChild( a );
				} );
				noeud.appendChild( objets );
			} else if ( 'action' === item.type ) {
				noeud.appendChild( carteAction( item, rappels ) );
			} else if ( 'erreur' === item.type ) {
				var erreur = el( 'div', 'ia-erreur' );
				erreur.appendChild( el( 'p', '', item.texte ) );
				if ( item.reprendre && dernier && rappels.reprendre ) {
					var bouton = el( 'button', 'ia-bouton', M.reessayer );
					bouton.type = 'button';
					bouton.addEventListener( 'click', rappels.reprendre );
					erreur.appendChild( bouton );
				}
				noeud.appendChild( erreur );
			}
		} );
		if ( travaille ) {
			var t = el( 'p', 'ia-travaille' );
			t.appendChild( avatarNoeud( 22 ) );
			t.appendChild( el( 'span', '', M.travaille ) );
			t.appendChild( el( 'span', 'ia-travaille__points' ) );
			noeud.appendChild( t );
		}
		if ( enBas || travaille ) {
			noeud.scrollTop = noeud.scrollHeight;
		}
	};

	/*
	 * Un nouveau livre (D « La fiche en grand », 21 déc. 2026) : la carte est courte ; « Relire la fiche » ouvre la
	 * fiche entière par-dessus la page, comme sur le site. On y corrige chaque valeur, les notes de BerdIAev sont en
	 * marge (ce dont il doute, ce qu'il n'a pas trouvé, d'où viennent les valeurs), et l'on crée le livre, en
	 * brouillon ou mis en vente. La fiche garde ce qu'on y a changé quand on la referme.
	 */
	var FICHES = {};

	function couvertureNoeud( adresse, classe ) {
		var boite = el( 'div', classe );
		if ( adresse ) {
			var img = el( 'img' );
			img.src = adresse;
			img.alt = '';
			img.referrerPolicy = 'no-referrer';
			img.addEventListener( 'error', function () {
				img.remove();
				boite.classList.add( 'est-vide' );
			} );
			boite.appendChild( img );
		} else {
			boite.classList.add( 'est-vide' );
		}
		return boite;
	}

	function carteLivre( item, rappels ) {
		var L = item.livre;
		var V = L.valeurs || {};
		var doutes = Object.keys( L.doutes || {} ).length;
		var carte = el( 'div', 'ia-action ia-action--attente ia-action--livre' );
		colorer( carte, item.espace );
		var type = el( 'p', 'ia-action__type' );
		type.appendChild( el( 'span', 'ia-carre' ) );
		type.appendChild( el( 'span', '', item.etiquette ) );
		carte.appendChild( type );
		var corps = el( 'div', 'ia-livre-carte' );
		corps.appendChild( couvertureNoeud( V.couverture, 'ia-livre-carte__couv' ) );
		var texte = el( 'div', 'ia-livre-carte__texte' );
		texte.appendChild( el( 'p', 'ia-action__titre', item.titre ) );
		if ( L.resume ) {
			texte.appendChild( el( 'p', 'ia-livre-carte__resume', L.resume ) );
		}
		corps.appendChild( texte );
		carte.appendChild( corps );
		var n = Object.keys( V ).length;
		var compte = el( 'p', 'ia-livre-carte__compte', ( 1 === n ? M.trouve1 : M.trouves ).replace( '%d', n ) );
		if ( doutes ) {
			compte.appendChild( document.createTextNode( ', ' ) );
			compte.appendChild( el( 'b', 'ia-livre-carte__a-voir', M.aVoir.replace( '%d', doutes ) ) );
		}
		compte.appendChild( document.createTextNode( '.' ) );
		carte.appendChild( compte );
		if ( item.note ) {
			carte.appendChild( el( 'p', 'ia-action__note', item.note ) );
		}
		var boutons = el( 'div', 'ia-action__boutons' );
		var relire = el( 'button', 'ia-bouton ia-bouton--encre', M.relireFiche );
		relire.type = 'button';
		relire.appendChild( svg( 'agrandir', 15 ) );
		var non = el( 'button', 'ia-bouton', item.non );
		non.type = 'button';
		relire.addEventListener( 'click', function () {
			ouvrirFiche( item, rappels, relire );
		} );
		non.addEventListener( 'click', function () {
			relire.disabled = true;
			non.disabled = true;
			fermerFiche( item.id, true );
			rappels.decider( item.id, false );
		} );
		boutons.appendChild( relire );
		boutons.appendChild( non );
		carte.appendChild( boutons );
		return carte;
	}

	function fermerFiche( id, oublier ) {
		var f = FICHES[ id ];
		if ( ! f ) {
			return;
		}
		f.voile.remove();
		f.fiche.remove();
		document.removeEventListener( 'keydown', f.clavier );
		document.body.classList.remove( 'ia-fiche-ouverte' );
		if ( f.retour && document.body.contains( f.retour ) ) {
			f.retour.focus();
		}
		if ( oublier ) {
			delete FICHES[ id ];
		}
	}

	function ouvrirFiche( item, rappels, retour ) {
		var f = FICHES[ item.id ] || construireFiche( item, rappels );
		FICHES[ item.id ] = f;
		f.retour = retour;
		document.body.appendChild( f.voile );
		document.body.appendChild( f.fiche );
		document.body.classList.add( 'ia-fiche-ouverte' );
		document.addEventListener( 'keydown', f.clavier );
		f.premier.focus();
	}

	function construireFiche( item, rappels ) {
		var L = item.livre;
		var V = L.valeurs || {};
		var C = L.champs || {};
		var S = L.sources || {};
		var D = L.doutes || {};
		var f = { saisies: {}, notes: {} };
		f.voile = el( 'div', 'ia-fiche-voile' );
		f.fiche = el( 'div', 'ia-fiche' );
		colorer( f.fiche, item.espace );
		f.fiche.setAttribute( 'role', 'dialog' );
		f.fiche.setAttribute( 'aria-modal', 'true' );
		f.fiche.setAttribute( 'aria-labelledby', 'ia-fiche-quoi-' + item.id );
		f.voile.addEventListener( 'click', function () {
			fermerFiche( item.id );
		} );
		f.clavier = function ( e ) {
			if ( 'Escape' === e.key ) {
				fermerFiche( item.id );
			}
		};

		// La tête.
		var tete = el( 'div', 'ia-fiche__tete' );
		var quoi = el( 'p', 'ia-fiche__quoi' );
		quoi.id = 'ia-fiche-quoi-' + item.id;
		quoi.appendChild( el( 'span', 'ia-carre' ) );
		quoi.appendChild( el( 'b', '', M.nouveauLivre ) );
		quoi.appendChild( el( 'span', 'ia-fiche__par', M.proposePar.replace( '%s', R.nom ) ) );
		var fermer = el( 'button', 'ia-fiche__fermer' );
		fermer.type = 'button';
		fermer.setAttribute( 'aria-label', M.fermer );
		fermer.appendChild( svg( 'croix', 18 ) );
		fermer.addEventListener( 'click', function () {
			fermerFiche( item.id );
		} );
		tete.appendChild( quoi );
		tete.appendChild( fermer );
		f.fiche.appendChild( tete );

		var milieu = el( 'div', 'ia-fiche__milieu' );

		// La couverture, sur le beige.
		var cote = el( 'div', 'ia-fiche__cote' );
		var adresseCouv = V.couverture || '';
		var couv = el( 'div' );
		var retirer = el( 'button', 'ia-fiche__lien', M.retirerCouv );
		retirer.type = 'button';
		function dessinerCouv() {
			var neuf = couvertureNoeud( adresseCouv, 'ia-fiche__couv' );
			couv.replaceWith( neuf );
			couv = neuf;
			retirer.hidden = ! adresseCouv;
		}
		retirer.addEventListener( 'click', function () {
			adresseCouv = '';
			dessinerCouv();
			noter( 'couverture' );
		} );
		cote.appendChild( couv );
		cote.appendChild( retirer );
		dessinerCouv();
		milieu.appendChild( cote );

		// Une valeur qu'on change sur place.
		function saisie( champ, classe, liste ) {
			var long = 'presentation' === champ;
			var n = el( long ? 'textarea' : 'input', 'ia-fiche__saisie' + ( classe ? ' ' + classe : '' ) );
			if ( ! long ) {
				n.type = 'text';
			} else {
				n.rows = 4;
			}
			n.value = undefined === V[ champ ] || null === V[ champ ] ? '' : String( V[ champ ] );
			n.placeholder = M.aCompleter;
			n.setAttribute( 'aria-label', C[ champ ] || champ );
			if ( liste ) {
				n.setAttribute( 'list', liste );
			}
			if ( 'exemplaires' === champ || 'pages' === champ || 'annee' === champ ) {
				n.inputMode = 'numeric';
			}
			n.addEventListener( 'input', function () {
				noter( champ );
			} );
			f.saisies[ champ ] = n;
			return n;
		}
		function liste( id, noms ) {
			var d = el( 'datalist' );
			d.id = id;
			( noms || [] ).forEach( function ( nom ) {
				var o = el( 'option' );
				o.value = nom;
				d.appendChild( o );
			} );
			return d;
		}

		var page = el( 'div', 'ia-fiche__page' );
		page.appendChild( saisie( 'titre', 'ia-fiche__titre' ) );
		page.appendChild( saisie( 'auteurs', 'ia-fiche__auteurs' ) );
		var prix = el( 'div', 'ia-fiche__prix' );
		var p1 = el( 'label', 'ia-fiche__unite' );
		p1.appendChild( saisie( 'prix', 'ia-fiche__euros' ) );
		p1.appendChild( el( 'span', '', '€' ) );
		var p2 = el( 'label', 'ia-fiche__unite ia-fiche__unite--ex' );
		p2.appendChild( saisie( 'exemplaires', 'ia-fiche__nombre' ) );
		p2.appendChild( el( 'span', '', M.exemplaires ) );
		prix.appendChild( p1 );
		prix.appendChild( p2 );
		page.appendChild( prix );
		page.appendChild( saisie( 'presentation', 'ia-fiche__presentation' ) );
		var details = el( 'dl', 'ia-fiche__details' );
		[ 'traducteur', 'editeur', 'collection', 'annee', 'isbn', 'pages', 'format', 'langue', 'rayon' ].forEach( function ( champ ) {
			var ligne = el( 'div', 'ia-fiche__ligne' );
			ligne.appendChild( el( 'dt', '', C[ champ ] || champ ) );
			var dd = el( 'dd' );
			var idListe = 'rayon' === champ ? 'ia-fiche-rayons-' + item.id : ( 'langue' === champ ? 'ia-fiche-langues-' + item.id : '' );
			dd.appendChild( saisie( champ, '', idListe ) );
			ligne.appendChild( dd );
			details.appendChild( ligne );
		} );
		page.appendChild( details );
		page.appendChild( liste( 'ia-fiche-rayons-' + item.id, L.rayons ) );
		page.appendChild( liste( 'ia-fiche-langues-' + item.id, L.langues ) );
		milieu.appendChild( page );

		// Les notes de BerdIAev, en marge.
		var marge = el( 'div', 'ia-fiche__marge' );
		marge.appendChild( el( 'p', 'ia-fiche__marge-titre', M.notes.replace( '%s', R.nom ) ) );
		var numero = 0;
		Object.keys( D ).forEach( function ( champ ) {
			numero += 1;
			var note = el( 'div', 'ia-fiche__note ia-fiche__note--doute' );
			var titre = el( 'p', 'ia-fiche__note-titre' );
			titre.appendChild( el( 'span', 'ia-fiche__note-n', String( numero ) ) );
			titre.appendChild( el( 'span', '', C[ champ ] || champ ) );
			note.appendChild( titre );
			note.appendChild( el( 'p', 'ia-fiche__note-texte', D[ champ ] ) );
			var gestes = el( 'div', 'ia-fiche__note-gestes' );
			var bon = el( 'button', 'ia-bouton ia-bouton--petit', M.cestLeBon );
			var corriger = el( 'button', 'ia-bouton ia-bouton--petit', M.corriger );
			bon.type = 'button';
			corriger.type = 'button';
			bon.addEventListener( 'click', function () {
				regler( champ, M.verifie );
			} );
			corriger.addEventListener( 'click', function () {
				var s = f.saisies[ champ ];
				if ( s ) {
					s.focus();
					s.select();
				}
			} );
			gestes.appendChild( bon );
			gestes.appendChild( corriger );
			note.appendChild( gestes );
			f.notes[ champ ] = note;
			marge.appendChild( note );
		} );
		var manquent = ( L.manquants || [] ).filter( function ( champ ) {
			return ! D[ champ ];
		} );
		if ( manquent.length ) {
			var vide = el( 'div', 'ia-fiche__note ia-fiche__note--vide' );
			vide.appendChild( el( 'p', 'ia-fiche__note-titre', M.pasTrouves ) );
			vide.appendChild( el( 'p', 'ia-fiche__note-texte', manquent.map( function ( champ ) {
				return C[ champ ] || champ;
			} ).join( ', ' ) + '.' ) );
			marge.appendChild( vide );
		}
		var parHote = {};
		Object.keys( S ).forEach( function ( champ ) {
			var h = S[ champ ].hote || S[ champ ].adresse;
			parHote[ h ] = parHote[ h ] || { adresse: S[ champ ].adresse, champs: [] };
			parHote[ h ].champs.push( C[ champ ] || champ );
		} );
		Object.keys( parHote ).forEach( function ( h ) {
			var note = el( 'div', 'ia-fiche__note ia-fiche__note--source' );
			var titre = el( 'p', 'ia-fiche__note-titre' );
			titre.appendChild( svg( 'coche', 13 ) );
			titre.appendChild( el( 'span', '', parHote[ h ].champs.join( ', ' ) ) );
			note.appendChild( titre );
			var a = el( 'a', 'ia-fiche__note-texte', h );
			a.href = parHote[ h ].adresse;
			a.target = '_blank';
			a.rel = 'noopener noreferrer';
			note.appendChild( a );
			marge.appendChild( note );
		} );
		if ( item.note ) {
			var autre = el( 'div', 'ia-fiche__note ia-fiche__note--vide' );
			autre.appendChild( el( 'p', 'ia-fiche__note-texte', item.note ) );
			marge.appendChild( autre );
		}
		milieu.appendChild( marge );
		f.fiche.appendChild( milieu );

		function regler( champ, mot ) {
			var note = f.notes[ champ ];
			if ( ! note || note.classList.contains( 'est-reglee' ) ) {
				return;
			}
			note.classList.add( 'est-reglee' );
			var gestes = note.querySelector( '.ia-fiche__note-gestes' );
			if ( gestes ) {
				var fait = el( 'p', 'ia-fiche__note-regle' );
				fait.appendChild( svg( 'coche', 13 ) );
				fait.appendChild( el( 'span', '', mot ) );
				gestes.replaceWith( fait );
			}
		}
		function noter( champ ) {
			regler( champ, M.corrige );
			message.textContent = '';
		}

		// Le pied : mettre en vente ou non, annuler, créer.
		var pied = el( 'div', 'ia-fiche__pied' );
		var vendre = null;
		if ( L.peutPublier ) {
			var case_ = el( 'label', 'ia-fiche__vendre' );
			vendre = el( 'input' );
			vendre.type = 'checkbox';
			case_.appendChild( vendre );
			case_.appendChild( el( 'span', '', M.enVente ) );
			pied.appendChild( case_ );
		}
		var message = el( 'p', 'ia-fiche__message' );
		message.setAttribute( 'role', 'alert' );
		pied.appendChild( message );
		var annuler = el( 'button', 'ia-bouton', M.fermerFiche );
		annuler.type = 'button';
		annuler.addEventListener( 'click', function () {
			fermerFiche( item.id );
		} );
		var creer = el( 'button', 'ia-bouton ia-bouton--plein', item.oui );
		creer.type = 'button';
		creer.addEventListener( 'click', function () {
			var modifs = {};
			Object.keys( f.saisies ).forEach( function ( champ ) {
				var avant = undefined === V[ champ ] || null === V[ champ ] ? '' : String( V[ champ ] );
				var apres = f.saisies[ champ ].value.trim();
				if ( apres !== avant ) {
					modifs[ champ ] = apres;
				}
			} );
			if ( adresseCouv !== ( V.couverture || '' ) ) {
				modifs.couverture = adresseCouv;
			}
			var publier = !! ( vendre && vendre.checked );
			if ( ! f.saisies.titre.value.trim() ) {
				message.textContent = M.titreRequis;
				f.saisies.titre.focus();
				return;
			}
			if ( publier && ! f.saisies.prix.value.trim() ) {
				message.textContent = M.prixPourVendre;
				f.saisies.prix.focus();
				return;
			}
			creer.disabled = true;
			fermerFiche( item.id, true );
			rappels.decider( item.id, true, { modifs: modifs, publier: publier } );
		} );
		pied.appendChild( annuler );
		pied.appendChild( creer );
		f.fiche.appendChild( pied );
		f.premier = f.saisies.titre;
		return f;
	}

	function carteAction( item, rappels ) {
		if ( item.livre && 'attente' === item.etat ) {
			return carteLivre( item, rappels );
		}
		var carte = el( 'div', 'ia-action ia-action--' + item.etat );
		colorer( carte, item.espace );
		var type = el( 'p', 'ia-action__type' );
		type.appendChild( el( 'span', 'ia-carre' ) );
		type.appendChild( el( 'span', '', item.etiquette ) );
		carte.appendChild( type );
		carte.appendChild( el( 'p', 'ia-action__titre', item.titre ) );
		if ( item.html ) {
			var texte = el( 'div', 'ia-action__texte' );
			texte.innerHTML = item.html; // Échappé par le serveur.
			carte.appendChild( texte );
		}
		if ( item.lignes && item.lignes.length ) {
			var table = el( 'table', 'ia-changements' );
			item.lignes.forEach( function ( l ) {
				var tr = el( 'tr' );
				tr.appendChild( el( 'td', 'ia-changements__titre', l.titre ) );
				tr.appendChild( el( 'td', 'ia-changements__champ', l.champ ) );
				var apres = el( 'td', 'ia-changements__valeur' );
				apres.appendChild( el( 'b', '', l.apres ) );
				if ( l.avant ) {
					apres.appendChild( el( 'span', 'ia-changements__avant', M.avant + ' ' + l.avant ) );
				}
				tr.appendChild( apres );
				var source = el( 'td', 'ia-changements__source' );
				if ( l.source ) {
					var a = el( 'a', '', l.hote || l.source );
					a.href = l.source;
					a.target = '_blank';
					a.rel = 'noopener';
					source.appendChild( a );
				}
				tr.appendChild( source );
				table.appendChild( tr );
			} );
			var defile = el( 'div', 'ia-changements__defile' );
			defile.appendChild( table );
			carte.appendChild( defile );
		}
		if ( item.note ) {
			carte.appendChild( el( 'p', 'ia-action__note', item.note ) );
		}
		if ( 'attente' === item.etat ) {
			var boutons = el( 'div', 'ia-action__boutons' );
			var oui = el( 'button', 'ia-bouton ia-bouton--plein', item.oui );
			var non = el( 'button', 'ia-bouton', item.non );
			oui.type = 'button';
			non.type = 'button';
			oui.addEventListener( 'click', function () {
				oui.disabled = true;
				non.disabled = true;
				rappels.decider( item.id, true );
			} );
			non.addEventListener( 'click', function () {
				oui.disabled = true;
				non.disabled = true;
				rappels.decider( item.id, false );
			} );
			boutons.appendChild( oui );
			boutons.appendChild( non );
			carte.appendChild( boutons );
		} else {
			var r = item.resultat || {};
			var mots = {
				faite: r.texte || M.fait,
				refusee: M.refuse,
				annulee: M.laisse,
				echec: M.echec + ( r.texte ? ' ' + r.texte : '' )
			};
			var statut = el( 'p', 'ia-action__statut' );
			if ( 'faite' === item.etat ) {
				statut.appendChild( svg( 'coche', 15 ) );
			}
			statut.appendChild( el( 'span', '', mots[ item.etat ] || '' ) );
			if ( r.lien ) {
				var lien = el( 'a', '', ' ' + ( r.lien_texte || '→' ) );
				lien.href = r.lien;
				statut.appendChild( lien );
			}
			carte.appendChild( statut );
		}
		return carte;
	}

	/* Une conversation : envoyer, avancer pas à pas, décider ------------------------------------------------------ */

	function Conversation( fil, rappels ) {
		var moi = this;
		this.conv = null;
		this.occupe = false;
		this.rappels = rappels || {};
		this.fil = new Fil( fil, {
			vide: this.rappels.vide,
			decider: function ( id, oui, plus ) {
				moi.decider( id, oui, plus );
			},
			reprendre: function () {
				moi.avancer();
			}
		} );
	}

	Conversation.prototype.rendre = function () {
		this.fil.montrer( this.conv, this.occupe || ( this.conv && 'en_cours' === this.conv.etat ) );
		if ( this.rappels.change ) {
			this.rappels.change( this.conv, this.occupe );
		}
		var etat = this.conv && this.conv.id ? this.conv.etat : '';
		if ( undefined !== this.etatVu && etat !== this.etatVu && ( 'attend' === etat || 'attend' === this.etatVu ) ) {
			recompter();
		}
		if ( this.etatVu && etat !== this.etatVu && this.rappels.etat ) {
			this.rappels.etat( this.etatVu, etat, this.conv );
		}
		this.etatVu = etat;
	};

	Conversation.prototype.charger = function ( conv ) {
		this.conv = conv;
		this.rendre();
		if ( conv && 'en_cours' === conv.etat ) {
			this.avancer();
		}
	};

	Conversation.prototype.vider = function () {
		this.conv = null;
		this.rendre();
	};

	// Une erreur du navigateur (le réseau), montrée comme celles du serveur.
	Conversation.prototype.signaler = function ( message ) {
		var conv = this.conv || { vue: [], etat: 'erreur' };
		var vue = ( conv.vue || [] ).filter( function ( item, i, tout ) {
			return ! ( 'erreur' === item.type && i === tout.length - 1 );
		} );
		vue.push( { type: 'erreur', texte: message || M.erreur, reprendre: !! this.conv } );
		this.conv = Object.assign( {}, conv, { vue: vue, etat: 'erreur' } );
		this.rendre();
	};

	Conversation.prototype.avancer = function () {
		var moi = this;
		if ( this.occupe || ! this.conv ) {
			return Promise.resolve();
		}
		this.occupe = true;
		this.rendre();
		var tour = function () {
			return api( 'POST', 'conversations/' + moi.conv.id + '/pas' ).then( function ( conv ) {
				moi.conv = conv;
				moi.rendre();
				return 'en_cours' === conv.etat ? tour() : null;
			}, function ( e ) {
				// Un autre onglet fait le pas : on attend, puis on relit.
				if ( 409 === e.statut ) {
					return attendre( 2500 ).then( function () {
						return api( 'GET', 'conversations/' + moi.conv.id );
					} ).then( function ( conv ) {
						moi.conv = conv;
						moi.rendre();
						return 'en_cours' === conv.etat ? tour() : null;
					} );
				}
				throw e;
			} );
		};
		return tour().catch( function ( e ) {
			moi.occupe = false;
			moi.signaler( e.message );
		} ).then( function () {
			moi.occupe = false;
			moi.rendre();
		} );
	};

	Conversation.prototype.creer = function ( texte, pieces ) {
		var moi = this;
		this.occupe = true;
		this.conv = { vue: [ { type: 'moi', texte: texte, pieces: pieces.map( function ( p ) {
			return p.nom;
		} ) } ], etat: 'en_cours' };
		this.rendre();
		return api( 'POST', 'conversations', { texte: texte, pieces: pieces, ici: R.ici || {} } ).then( function ( conv ) {
			moi.occupe = false;
			if ( moi.rappels.cree ) {
				moi.rappels.cree( conv );
			}
			moi.charger( conv );
			return conv;
		}, function ( e ) {
			moi.occupe = false;
			moi.conv = null;
			moi.signaler( e.message );
			throw e;
		} );
	};

	Conversation.prototype.ecrire = function ( texte, pieces ) {
		var moi = this;
		if ( ! this.conv || ! this.conv.id ) {
			return this.creer( texte, pieces );
		}
		this.occupe = true;
		var provisoire = Object.assign( {}, this.conv );
		provisoire.vue = ( provisoire.vue || [] ).concat( [ { type: 'moi', texte: texte, pieces: pieces.map( function ( p ) {
			return p.nom;
		} ) } ] );
		this.conv = provisoire;
		this.rendre();
		return api( 'POST', 'conversations/' + this.conv.id + '/messages', { texte: texte, pieces: pieces, ici: R.ici || {} } ).then( function ( conv ) {
			moi.occupe = false;
			moi.charger( conv );
		}, function ( e ) {
			moi.occupe = false;
			moi.signaler( e.message );
			throw e;
		} );
	};

	Conversation.prototype.decider = function ( id, oui, plus ) {
		var moi = this;
		var corps = { action: id, oui: oui };
		if ( plus ) {
			corps.modifs = plus.modifs || {};
			corps.publier = !! plus.publier;
		}
		return api( 'POST', 'conversations/' + this.conv.id + '/decision', corps ).then( function ( conv ) {
			moi.charger( conv );
		}, function ( e ) {
			moi.signaler( e.message );
		} );
	};

	/* Les pièces jointes ---------------------------------------------------------------------------------------- */

	// Une image trop grande est réduite (1 600 px de côté, JPEG) avant de partir : l'assistant n'en voit pas plus.
	function lireImage( fichier ) {
		return new Promise( function ( fin, echec ) {
			var url = URL.createObjectURL( fichier );
			var img = new Image();
			img.onload = function () {
				var cote = Math.max( img.naturalWidth, img.naturalHeight );
				var echelle = Math.min( 1, 1600 / cote );
				if ( 1 === echelle && fichier.size < 1500000 && /^image\/(jpeg|png|webp)$/.test( fichier.type ) ) {
					URL.revokeObjectURL( url );
					lireBrut( fichier ).then( fin, echec );
					return;
				}
				var toile = document.createElement( 'canvas' );
				toile.width = Math.round( img.naturalWidth * echelle );
				toile.height = Math.round( img.naturalHeight * echelle );
				var ctx = toile.getContext( '2d' );
				ctx.fillStyle = '#fff';
				ctx.fillRect( 0, 0, toile.width, toile.height );
				ctx.drawImage( img, 0, 0, toile.width, toile.height );
				URL.revokeObjectURL( url );
				var donnees = toile.toDataURL( 'image/jpeg', 0.86 ).split( ',' )[ 1 ];
				fin( { nom: fichier.name, type: 'image/jpeg', donnees: donnees } );
			};
			img.onerror = function () {
				URL.revokeObjectURL( url );
				echec( new Error( M.pasCeType ) );
			};
			img.src = url;
		} );
	}

	function lireBrut( fichier ) {
		return new Promise( function ( fin, echec ) {
			var lecteur = new FileReader();
			lecteur.onload = function () {
				fin( { nom: fichier.name, type: fichier.type, donnees: String( lecteur.result ).split( ',' )[ 1 ] } );
			};
			lecteur.onerror = function () {
				echec( lecteur.error );
			};
			lecteur.readAsDataURL( fichier );
		} );
	}

	function Pieces( boite ) {
		var moi = this;
		this.liste = [];
		this.zone = boite.querySelector( '.ia-pieces' );
		this.boite = boite;
		var entree = boite.querySelector( '.ia-joindre__fichier' );
		if ( ! entree || ! this.zone ) {
			return;
		}
		entree.addEventListener( 'change', function () {
			Array.prototype.forEach.call( entree.files, function ( f ) {
				moi.ajouter( f );
			} );
			entree.value = '';
		} );
	}

	Pieces.prototype.ajouter = function ( fichier ) {
		var moi = this;
		// Les photos d'un iPhone (HEIC) sont lues par le navigateur et repartent en JPEG.
		var image = /^image\/(jpeg|png|gif|webp|heic|heif)$/.test( fichier.type );
		if ( ! image && 'application/pdf' !== fichier.type ) {
			window.alert( M.pasCeType );
			return Promise.resolve();
		}
		if ( ( ! image && fichier.size > 10 * 1048576 ) || ( image && fichier.size > 25 * 1048576 ) || this.liste.length >= 3 ) {
			window.alert( M.tropLourd );
			return Promise.resolve();
		}
		return ( image && 'image/gif' !== fichier.type ? lireImage( fichier ) : lireBrut( fichier ) ).then( function ( piece ) {
			if ( piece.donnees.length * 0.75 > ( image ? 5 : 10 ) * 1048576 ) {
				window.alert( M.tropLourd );
				return;
			}
			moi.liste.push( piece );
			moi.montrer();
		}, function () {
			window.alert( M.pasCeType );
		} );
	};

	Pieces.prototype.montrer = function () {
		var moi = this;
		this.zone.textContent = '';
		this.zone.hidden = ! this.liste.length;
		this.liste.forEach( function ( p, i ) {
			var puce = el( 'span', 'ia-piece', p.nom );
			var retirer = el( 'button', 'ia-piece__retirer' );
			retirer.type = 'button';
			retirer.title = M.retirer;
			retirer.appendChild( svg( 'croix', 12 ) );
			retirer.addEventListener( 'click', function () {
				moi.liste.splice( i, 1 );
				moi.montrer();
			} );
			puce.appendChild( retirer );
			moi.zone.appendChild( puce );
		} );
	};

	Pieces.prototype.prendre = function () {
		var liste = this.liste;
		this.liste = [];
		if ( this.zone ) {
			this.montrer();
		}
		return liste;
	};

	/* Une boîte : la zone de texte qui grandit, les pièces, le bouton --------------------------------------------- */

	function Boite( formulaire, options ) {
		var moi = this;
		this.form = formulaire;
		this.champ = formulaire.querySelector( 'textarea' );
		this.bouton = formulaire.querySelector( '.ia-demander-bouton' );
		this.pieces = new Pieces( formulaire );
		this.options = options;
		var grandir = function () {
			moi.champ.style.height = 'auto';
			moi.champ.style.height = Math.min( moi.champ.scrollHeight, options.hauteur || 220 ) + 'px';
		};
		this.champ.addEventListener( 'input', grandir );
		this.champ.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' !== e.key || e.isComposing ) {
				return;
			}
			if ( e.metaKey || e.ctrlKey ) {
				e.preventDefault();
				moi.envoyer();
			} else if ( ! options.entreeCherche && ! e.shiftKey ) {
				e.preventDefault();
				moi.envoyer();
			}
		} );
		if ( this.bouton ) {
			this.bouton.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				moi.envoyer();
			} );
		}
		if ( ! options.entreeCherche ) {
			formulaire.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				moi.envoyer();
			} );
		}
		this.grandir = grandir;
	}

	Boite.prototype.envoyer = function ( texte ) {
		var moi = this;
		texte = ( undefined === texte ? this.champ.value : texte ).trim();
		// Une photo sans un mot (l'objectif, au téléphone) : la question va de soi.
		if ( ! texte && this.pieces.liste.length ) {
			texte = M.photo;
		}
		if ( ! texte || this.bloque ) {
			return;
		}
		var pieces = this.pieces.prendre();
		this.champ.value = '';
		this.grandir();
		Promise.resolve( this.options.envoyer( texte, pieces ) ).catch( function () {
			// Le message n'est pas parti : on le rend, pour ne pas le perdre.
			moi.champ.value = texte;
			moi.grandir();
		} );
	};

	Boite.prototype.bloquer = function ( oui ) {
		this.bloque = oui;
		if ( this.bouton ) {
			this.bouton.disabled = oui;
		}
		this.form.classList.toggle( 'est-bloquee', oui );
	};

	/* L'accueil ------------------------------------------------------------------------------------------------- */

	function versConversation( conv ) {
		window.location.href = R.page + '&conversation=' + conv.id;
	}

	function demarrer( texte, pieces, attente ) {
		if ( attente ) {
			attente.classList.add( 'est-en-route' );
		}
		return api( 'POST', 'conversations', { texte: texte, pieces: pieces || [], ici: R.ici || {} } ).then( versConversation, function ( e ) {
			if ( attente ) {
				attente.classList.remove( 'est-en-route' );
			}
			window.alert( e.message || M.erreur );
			throw e;
		} );
	}

	// Ce que la barre du téléphone demande à l'assistant (telephone.js) : joindre des photos, ouvrir BerdIAev. Par
	// défaut (une page sans boîte), une photo commence une conversation, et BerdIAev mène à l'accueil. Chaque scène
	// qui a sa boîte le remplace.
	function lirePieces( fichiers ) {
		var boite = { liste: [], montrer: function () {} };
		return Promise.all( Array.prototype.map.call( fichiers, function ( f ) {
			return Pieces.prototype.ajouter.call( boite, f );
		} ) ).then( function () {
			return boite.liste;
		} );
	}
	window.erIA = {
		basculer: function () {
			window.location.href = R.accueil + '#demander';
		},
		// Une demande toute faite (« Ajouter un produit », ajout.js) : une nouvelle conversation.
		demander: function ( texte ) {
			return demarrer( texte, [] );
		},
		joindre: function ( fichiers ) {
			lirePieces( fichiers ).then( function ( pieces ) {
				if ( pieces.length ) {
					demarrer( M.photo, pieces ).catch( function () {} );
				}
			} );
		}
	};
	function pourBoite( boite, avant ) {
		return {
			demander: function ( texte ) {
				return demarrer( texte, [], boite.form );
			},
			basculer: function () {
				if ( avant ) {
					avant();
				}
				boite.form.scrollIntoView( { block: 'center' } );
				boite.champ.focus( { preventScroll: true } );
			},
			joindre: function ( fichiers ) {
				if ( avant ) {
					avant();
				}
				Array.prototype.forEach.call( fichiers, function ( f ) {
					boite.pieces.ajouter( f );
				} );
				boite.champ.focus( { preventScroll: true } );
			}
		};
	}

	if ( 'accueil' === R.scene ) {
		var formAccueil = document.getElementById( 'demander' );
		if ( formAccueil ) {
			var boiteAccueil = new Boite( formAccueil, {
				entreeCherche: true,
				hauteur: 260,
				envoyer: function ( texte, pieces ) {
					return demarrer( texte, pieces, formAccueil );
				}
			} );
			formAccueil.addEventListener( 'er-demander', function ( e ) {
				boiteAccueil.envoyer( e.detail && e.detail.texte );
			} );
			if ( '#demander' === window.location.hash ) {
				boiteAccueil.champ.focus();
			}
			window.erIA = pourBoite( boiteAccueil );
		}
		// Les idées, et « Comprendre » dans ce qui attend : chacun commence une conversation.
		Array.prototype.forEach.call( document.querySelectorAll( 'button[data-demande]' ), function ( b ) {
			b.addEventListener( 'click', function () {
				b.disabled = true;
				demarrer( b.getAttribute( 'data-demande' ), [], b.closest( '.ia-idees, .ia-attend li' ) ).catch( function () {
					b.disabled = false;
				} );
			} );
		} );
	}

	/* Supprimer une conversation (sa page, la liste) ------------------------------------------------------------ */

	Array.prototype.forEach.call( document.querySelectorAll( '.ia-supprimer' ), function ( b ) {
		b.addEventListener( 'click', function () {
			if ( ! window.confirm( M.supprimerQ ) ) {
				return;
			}
			api( 'DELETE', 'conversations/' + b.getAttribute( 'data-conversation' ) ).then( function () {
				var ligne = b.closest( '.ia-liste__ligne' );
				if ( ligne ) {
					ligne.parentNode.removeChild( ligne );
				} else {
					window.location.href = R.page;
				}
			}, function ( e ) {
				window.alert( e.message );
			} );
		} );
	} );

	/* La page d'une conversation -------------------------------------------------------------------------------- */

	if ( 'page' === R.scene && R.conversation ) {
		var page = document.querySelector( '.ia-conversation' );
		var boitePage = null;
		var convPage = new Conversation( page.querySelector( '.ia-conversation__fil' ), {
			change: function ( conv, occupe ) {
				if ( boitePage ) {
					boitePage.bloquer( occupe || ( conv && 'en_cours' === conv.etat ) );
				}
			}
		} );
		boitePage = new Boite( page.querySelector( '.ia-boite--suite' ), {
			envoyer: function ( texte, pieces ) {
				return convPage.ecrire( texte, pieces );
			}
		} );
		convPage.charger( R.conversation );
		boitePage.champ.focus();
		window.erIA = pourBoite( boitePage );
	}

	/* Le panneau, partout ailleurs ------------------------------------------------------------------------------ */

	if ( 'panneau' !== R.scene ) {
		montrerBadges();
		// Sur la page d'une conversation, « Demander » depuis la recherche de la barre en commence une autre.
		Array.prototype.forEach.call( document.querySelectorAll( '#wpadminbar form.er-chercher[data-demander]' ), function ( f ) {
			f.addEventListener( 'er-demander', function ( e ) {
				if ( e.detail && e.detail.texte ) {
					demarrer( e.detail.texte, [] );
				}
			} );
		} );
		return;
	}

	var memoire = {};
	try {
		memoire = JSON.parse( window.sessionStorage.getItem( 'er-ia' ) || '{}' ) || {};
	} catch ( e ) {
		memoire = {};
	}
	function retenir() {
		try {
			window.sessionStorage.setItem( 'er-ia', JSON.stringify( memoire ) );
		} catch ( e ) {}
	}

	function outil( nom, titre ) {
		var b = el( 'button', 'ia-panneau__outil' );
		b.type = 'button';
		b.title = titre;
		b.setAttribute( 'aria-label', titre );
		b.appendChild( svg( nom, 18 ) );
		return b;
	}

	var lanceur = el( 'button', 'ia-lanceur' );
	lanceur.type = 'button';
	lanceur.title = R.nom + ' (' + ( MAC ? '⌘' : 'Ctrl' ) + ' J)';
	lanceur.setAttribute( 'aria-label', R.nom );
	lanceur.appendChild( avatarNoeud( 36 ) );
	var motLanceur = el( 'span', 'ia-lanceur__mot' );
	motLanceur.appendChild( nomNoeud( true ) );
	lanceur.appendChild( motLanceur );
	var badgeLanceur = el( 'span', 'ia-badge' );
	badgeLanceur.setAttribute( 'data-ia-badge', '' );
	lanceur.appendChild( badgeLanceur );
	var queue = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
	queue.setAttribute( 'class', 'ia-lanceur__queue' );
	queue.setAttribute( 'width', '18' );
	queue.setAttribute( 'height', '12' );
	queue.setAttribute( 'viewBox', '0 0 18 12' );
	queue.setAttribute( 'aria-hidden', 'true' );
	queue.innerHTML = '<path d="M0 0h18L3 12z" fill="currentColor"/>';
	lanceur.appendChild( queue );

	var panneau = el( 'aside', 'ia-panneau' );
	panneau.hidden = true;
	panneau.setAttribute( 'aria-label', R.nom );
	colorer( panneau, R.ici && R.ici.espace );
	var tete = el( 'header', 'ia-panneau__tete' );
	var nom = el( 'span', 'ia-panneau__nom' );
	nom.appendChild( avatarNoeud( 32, 'ia-av--clair' ) );
	var nomMots = el( 'span', 'ia-panneau__mots' );
	nomMots.appendChild( nomNoeud( true ) );
	var titreConv = el( 'span', 'ia-panneau__conv' );
	nomMots.appendChild( titreConv );
	nom.appendChild( nomMots );
	tete.appendChild( nom );
	var outils = el( 'span', 'ia-panneau__outils' );
	var bHist = outil( 'horloge', M.conversations );
	var badgeHist = el( 'span', 'ia-badge ia-badge--petit' );
	badgeHist.setAttribute( 'data-ia-badge', '' );
	bHist.appendChild( badgeHist );
	var bNouv = outil( 'plus', M.nouvelle );
	var bGrand = outil( 'agrandir', M.ouvrir );
	var bFermer = outil( 'croix', M.fermer );
	bGrand.hidden = true;
	outils.appendChild( bHist );
	outils.appendChild( bNouv );
	outils.appendChild( bGrand );
	outils.appendChild( bFermer );
	tete.appendChild( outils );
	panneau.appendChild( tete );

	var hist = el( 'div', 'ia-hist' );
	hist.hidden = true;
	panneau.appendChild( hist );

	if ( R.ici && R.ici.chemin ) {
		var ici = el( 'p', 'ia-panneau__ici' );
		ici.appendChild( el( 'span', 'ia-carre' ) );
		ici.appendChild( el( 'span', '', ( M.ici || '%s' ).replace( '%s', R.ici.chemin ) ) );
		panneau.appendChild( ici );
	}
	var filPanneau = el( 'div', 'ia-fil' );
	filPanneau.setAttribute( 'aria-live', 'polite' );
	panneau.appendChild( filPanneau );

	var pied = el( 'div', 'ia-panneau__pied' );
	var formPanneau = el( 'form', 'ia-boite ia-boite--panneau' );
	var champPanneau = el( 'textarea', 'ia-boite__champ' );
	champPanneau.rows = 1;
	champPanneau.placeholder = M.demander;
	champPanneau.setAttribute( 'aria-label', M.demander );
	formPanneau.appendChild( champPanneau );
	formPanneau.appendChild( el( 'div', 'ia-pieces' ) );
	formPanneau.querySelector( '.ia-pieces' ).hidden = true;
	var piedBoite = el( 'div', 'ia-boite__pied' );
	var joindre = el( 'label', 'ia-joindre' );
	joindre.title = M.joindre;
	var fichier = el( 'input', 'ia-joindre__fichier' );
	fichier.type = 'file';
	fichier.multiple = true;
	fichier.accept = 'image/jpeg,image/png,image/gif,image/webp,application/pdf';
	joindre.appendChild( fichier );
	joindre.appendChild( svg( 'trombone', 17 ) );
	joindre.appendChild( el( 'span', 'screen-reader-text', M.joindre ) );
	piedBoite.appendChild( joindre );
	var envoyer = el( 'button', 'ia-demander-bouton ia-envoyer' );
	envoyer.type = 'submit';
	envoyer.setAttribute( 'aria-label', M.envoyer );
	envoyer.appendChild( svg( 'fleche', 16 ) );
	piedBoite.appendChild( envoyer );
	formPanneau.appendChild( piedBoite );
	pied.appendChild( formPanneau );
	pied.appendChild( el( 'p', 'ia-pied__note', M.note ) );
	panneau.appendChild( pied );

	var carte = el( 'div', 'ia-arrivee' );
	carte.hidden = true;
	carte.setAttribute( 'role', 'status' );
	document.body.appendChild( lanceur );
	document.body.appendChild( carte );
	document.body.appendChild( panneau );
	montrerBadges();
	var minuterieCarte = 0;

	function montrerArrivee( conv ) {
		if ( ! panneau.hidden ) {
			return;
		}
		carte.textContent = '';
		carte.appendChild( avatarNoeud( 30 ) );
		var mots = el( 'span', 'ia-arrivee__mots' );
		var tete = el( 'span', 'ia-arrivee__tete' );
		tete.appendChild( nomNoeud( false ) );
		mots.appendChild( tete );
		var texte = M.aConfirmer;
		if ( 'attend' !== conv.etat ) {
			var derniere = ( conv.vue || [] ).filter( function ( v ) {
				return 'lui' === v.type;
			} ).pop();
			var tmp = document.createElement( 'div' );
			tmp.innerHTML = derniere ? derniere.html : '';
			texte = ( tmp.textContent || '' ).trim();
			texte = texte.length > 110 ? texte.slice( 0, 108 ).replace( /\s+\S*$/, '' ) + '…' : texte;
			if ( ! texte ) {
				tete.appendChild( document.createTextNode( ' ' + M.repondu ) );
			}
		}
		if ( texte ) {
			mots.appendChild( el( 'span', 'ia-arrivee__texte', texte ) );
		}
		carte.appendChild( mots );
		var voir = el( 'button', 'ia-arrivee__voir', M.voir );
		voir.type = 'button';
		voir.addEventListener( 'click', function () {
			carte.hidden = true;
			ouvrir( true );
		} );
		carte.appendChild( voir );
		carte.hidden = false;
		window.clearTimeout( minuterieCarte );
		minuterieCarte = window.setTimeout( function () {
			carte.hidden = true;
		}, 15000 );
	}

	var boitePanneau = null;
	var convPanneau = new Conversation( filPanneau, {
		vide: M.videPanneau,
		etat: function ( avant, apres, conv ) {
			if ( 'en_cours' === avant && ( 'pret' === apres || 'attend' === apres ) ) {
				montrerArrivee( conv );
			}
		},
		change: function ( conv, occupe ) {
			titreConv.textContent = conv && conv.titre ? conv.titre : '';
			bGrand.hidden = ! ( conv && conv.id );
			if ( boitePanneau ) {
				boitePanneau.bloquer( occupe || ( conv && 'en_cours' === conv.etat ) );
			}
			champPanneau.placeholder = conv && conv.id ? M.repondre : M.demander;
		},
		cree: function ( conv ) {
			memoire.id = conv.id;
			retenir();
		}
	} );
	boitePanneau = new Boite( formPanneau, {
		hauteur: 180,
		envoyer: function ( texte, pieces ) {
			return convPanneau.ecrire( texte, pieces );
		}
	} );

	function ouvrir( oui ) {
		panneau.hidden = ! oui;
		lanceur.hidden = oui;
		if ( oui ) {
			carte.hidden = true;
		}
		document.body.classList.toggle( 'ia-ouvert', oui );
		memoire.ouvert = oui;
		retenir();
		if ( oui ) {
			champPanneau.focus();
		} else {
			hist.hidden = true;
			bHist.classList.remove( 'est-ouvert' );
		}
	}

	function nouvelle() {
		memoire.id = 0;
		retenir();
		convPanneau.vider();
		hist.hidden = true;
		bHist.classList.remove( 'est-ouvert' );
		champPanneau.focus();
	}

	function ouvrirConversation( id ) {
		memoire.id = id;
		retenir();
		hist.hidden = true;
		bHist.classList.remove( 'est-ouvert' );
		return api( 'GET', 'conversations/' + id ).then( function ( conv ) {
			convPanneau.charger( conv );
		}, function () {
			nouvelle();
		} );
	}

	// L'horloge : les conversations, d'aujourd'hui puis d'avant, avec un champ pour chercher.
	function montrerHistorique() {
		hist.textContent = '';
		var chercher = el( 'label', 'ia-hist__chercher' );
		chercher.appendChild( svg( 'loupe', 16 ) );
		var champ = el( 'input' );
		champ.type = 'search';
		champ.placeholder = M.chercherConv;
		chercher.appendChild( champ );
		hist.appendChild( chercher );
		var liste = el( 'div', 'ia-hist__liste' );
		hist.appendChild( liste );
		var toutes = el( 'a', 'ia-hist__toutes', M.toutes );
		toutes.href = R.page;
		hist.appendChild( toutes );
		var conversations = [];
		var remplir = function () {
			var q = champ.value.trim().toLowerCase();
			liste.textContent = '';
			var minuit = new Date();
			minuit.setHours( 0, 0, 0, 0 );
			var groupes = [ [ M.aujourdhui, [] ], [ M.plusTot, [] ] ];
			conversations.filter( function ( c ) {
				return ! q || -1 !== c.titre.toLowerCase().indexOf( q );
			} ).forEach( function ( c ) {
				groupes[ c.quand * 1000 >= minuit.getTime() ? 0 : 1 ][ 1 ].push( c );
			} );
			if ( ! groupes[ 0 ][ 1 ].length && ! groupes[ 1 ][ 1 ].length ) {
				liste.appendChild( el( 'p', 'ia-hist__vide', M.aucune ) );
			}
			groupes.forEach( function ( g ) {
				if ( ! g[ 1 ].length ) {
					return;
				}
				liste.appendChild( el( 'p', 'ia-hist__groupe', g[ 0 ] ) );
				var ul = el( 'ul' );
				g[ 1 ].forEach( function ( c ) {
					var li = el( 'li' );
					var a = el( 'a', 'ia-hist__ligne' + ( convPanneau.conv && convPanneau.conv.id === c.id ? ' est-ici' : '' ) );
					a.href = c.adresse;
					colorer( a, c.espace );
					a.appendChild( el( 'span', 'ia-carre' ) );
					a.appendChild( el( 'span', 'ia-hist__titre', c.titre ) );
					a.appendChild( el( 'span', 'ia-hist__etat' + ( 'attend' === c.etat ? ' est-attente' : '' ), c.etat_libelle ) );
					a.addEventListener( 'click', function ( e ) {
						e.preventDefault();
						ouvrirConversation( c.id );
					} );
					li.appendChild( a );
					ul.appendChild( li );
				} );
				liste.appendChild( ul );
			} );
		};
		champ.addEventListener( 'input', remplir );
		api( 'GET', 'conversations' ).then( function ( r ) {
			conversations = r || [];
			remplir();
		}, function () {
			liste.appendChild( el( 'p', 'ia-hist__vide', M.erreur ) );
		} );
		champ.focus();
	}

	lanceur.addEventListener( 'click', function () {
		ouvrir( true );
	} );
	bFermer.addEventListener( 'click', function () {
		ouvrir( false );
	} );
	bNouv.addEventListener( 'click', nouvelle );
	bGrand.addEventListener( 'click', function () {
		if ( convPanneau.conv && convPanneau.conv.id ) {
			window.location.href = R.page + '&conversation=' + convPanneau.conv.id;
		}
	} );
	bHist.addEventListener( 'click', function () {
		var oui = hist.hidden;
		hist.hidden = ! oui;
		bHist.classList.toggle( 'est-ouvert', oui );
		if ( oui ) {
			montrerHistorique();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( ( e.metaKey || e.ctrlKey ) && ! e.altKey && ! e.shiftKey && 'j' === e.key.toLowerCase() ) {
			e.preventDefault();
			ouvrir( panneau.hidden );
		} else if ( 'Escape' === e.key && ! hist.hidden ) {
			hist.hidden = true;
			bHist.classList.remove( 'est-ouvert' );
		}
	} );

	// La recherche de la barre : « Demander à l'assistant » ouvre le panneau, sur une nouvelle conversation.
	Array.prototype.forEach.call( document.querySelectorAll( 'form.er-chercher[data-demander]' ), function ( f ) {
		var demanderDepuis = function ( texte ) {
			if ( ! texte ) {
				return;
			}
			var champ = f.querySelector( '.er-chercher-champ' );
			if ( champ ) {
				champ.value = '';
				champ.blur();
			}
			ouvrir( true );
			memoire.id = 0;
			convPanneau.vider();
			boitePanneau.envoyer( texte );
		};
		f.addEventListener( 'er-demander', function ( e ) {
			demanderDepuis( e.detail && e.detail.texte );
		} );
		var champ = f.querySelector( '.er-chercher-champ' );
		if ( champ ) {
			champ.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key && ( e.metaKey || e.ctrlKey ) ) {
					e.preventDefault();
					demanderDepuis( champ.value.trim() );
				}
			} );
		}
	} );

	// La barre du téléphone : BerdIAev ouvre et ferme le panneau ; une photo de l'objectif commence une conversation.
	// Une demande toute faite (« Ajouter un produit », ajout.js) part dans une nouvelle conversation du panneau.
	window.erIA = {
		basculer: function () {
			ouvrir( panneau.hidden );
		},
		demander: function ( texte ) {
			ouvrir( true );
			nouvelle();
			return boitePanneau.envoyer( texte );
		},
		joindre: function ( fichiers ) {
			ouvrir( true );
			nouvelle();
			Array.prototype.forEach.call( fichiers, function ( f ) {
				boitePanneau.pieces.ajouter( f );
			} );
		}
	};

	// D'une page à l'autre, le panneau reste ouvert sur la même conversation.
	if ( memoire.ouvert ) {
		ouvrir( true );
	}
	if ( memoire.id ) {
		ouvrirConversation( memoire.id );
	} else {
		convPanneau.vider();
	}
}() );
