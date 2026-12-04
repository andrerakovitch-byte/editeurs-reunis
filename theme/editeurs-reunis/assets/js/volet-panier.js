/**
 * Le volet du panier (inc/volet-panier.php, PA1 du 4 déc. 2026) :
 *
 * - le sac de l'en-tête ouvre et ferme le volet, à la même place (il devient une croix) ; le volet s'ouvre à droite,
 *   sous la barre du nom ; au téléphone (pas de sac dans la barre), il monte du bas de l'écran et se referme d'un
 *   glissement vers le bas, d'un toucher sur le voile ou par sa croix ; Échap le referme partout ;
 * - « Ajouter au panier » ouvre le volet sans quitter la page : le formulaire de la page d'un livre et les liens
 *   « ?add-to-cart= » passent par l'API du magasin ; les cartes (assets/js/rayonnage.js) ajoutent elles-mêmes et le
 *   disent (wc-blocks_added_to_cart) ; le livre ajouté vient en tête, sous « Ajouté au panier » ;
 * - dans le volet : la quantité (− et +) et « Retirer », écrits dans l'API du magasin (avec son jeton, lu dans la
 *   réponse à la lecture du panier) ; la pastille du sac suit.
 *
 * Sans script, le sac mène au panier (son lien de repli) et « Ajouter au panier » recharge la page.
 */
( function () {
	'use strict';

	var conf = window.erVolet || {};
	var volet = document.getElementById( 'er-volet' );
	if ( ! volet || ! conf.magasin || ! window.fetch ) {
		return;
	}
	var racine = document.documentElement;
	var voile = document.querySelector( '.er-volet-voile' );
	var liste = volet.querySelector( '.er-volet-liste' );
	var vide = volet.querySelector( '.er-volet-vide' );
	var bas = volet.querySelector( '.er-volet-bas' );
	var montant = volet.querySelector( '.er-volet-montant' );
	var ajoute = volet.querySelector( '.er-volet-ajoute' );
	var sacs = Array.prototype.slice.call( document.querySelectorAll( '[data-er-volet]' ) );
	var jeton = '';
	var panier = null;
	var enTete = null; // l'identifiant du livre qu'on vient d'ajouter : il passe en tête
	var ouvreur = null; // ce qui avait la main à l'ouverture : elle y revient à la fermeture
	var occupe = false;

	/* L'échappement et les prix. ----------------------------------------------------------------------- */

	function texte( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : String( s );
		return d.innerHTML;
	}
	function attribut( s ) {
		return texte( s ).replace( /"/g, '&quot;' ).replace( /'/g, '&#39;' );
	}
	// Un nom du magasin peut contenir du HTML : son texte seul (un <template> reste inerte).
	function enTexte( html ) {
		var t = document.createElement( 'template' );
		t.innerHTML = String( html == null ? '' : html );
		return t.content.textContent;
	}
	function prix( mineur, p ) {
		var u = p.currency_minor_unit || 0;
		var n = mineur / Math.pow( 10, u );
		var chiffres = n.toFixed( u ).replace( '.', p.currency_decimal_separator || ',' );
		chiffres = chiffres.replace( /\B(?=(\d{3})+(?!\d))/g, p.currency_thousand_separator || ' ' );
		return ( p.currency_prefix || '' ) + chiffres + ( p.currency_suffix || '' );
	}
	function cyrillique( s ) {
		return /[Ѐ-ӿ]/.test( s ) ? ' lang="ru"' : '';
	}

	/* L'API du magasin. -------------------------------------------------------------------------------- */

	function lireJeton( r ) {
		var j = r.headers.get( 'Nonce' ) || r.headers.get( 'X-WC-Store-API-Nonce' );
		if ( j ) {
			jeton = j;
		}
		return r;
	}
	function lire() {
		return window.fetch( conf.magasin + 'cart', { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( lireJeton )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'panier' );
				}
				return r.json();
			} )
			.then( recevoir );
	}
	// Une écriture : le jeton d'abord (une lecture si on ne l'a pas encore), et une seconde chance si le jeton a vieilli.
	function ecrire( chemin, corps, seconde ) {
		var envoyer = function () {
			return window.fetch( conf.magasin + chemin, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', Accept: 'application/json', Nonce: jeton },
				body: JSON.stringify( corps ),
			} ).then( lireJeton );
		};
		return ( jeton ? Promise.resolve() : lire() ).then( envoyer ).then( function ( r ) {
			if ( 403 === r.status && ! seconde ) {
				jeton = '';
				return ecrire( chemin, corps, true );
			}
			if ( ! r.ok ) {
				throw new Error( 'magasin' );
			}
			return r.json().then( recevoir );
		} );
	}

	/* Le volet rempli. ---------------------------------------------------------------------------------- */

	function pastille( n ) {
		document.querySelectorAll( '.er-sac-nombre' ).forEach( function ( el ) {
			el.textContent = String( n );
			el.hidden = ! n;
		} );
		document.querySelectorAll( '.er-menu-panier-nombre' ).forEach( function ( el ) {
			var modele = el.getAttribute( n > 1 ? 'data-plusieurs' : 'data-un' );
			if ( modele ) {
				el.textContent = modele.replace( '%d', n );
			}
		} );
	}
	function auteurDe( a ) {
		var d = ( a.item_data || [] ).filter( function ( x ) {
			return x && /^auteur/i.test( enTexte( x.name || x.key || '' ) );
		} )[ 0 ];
		return d ? enTexte( d.display || d.value || '' ) : '';
	}
	function ligne( a ) {
		var p = a.prices || {};
		var unite = parseInt( p.price, 10 ) || 0;
		var nom = enTexte( a.name );
		var auteur = auteurDe( a );
		var im = a.images && a.images[ 0 ];
		var image = im
			? '<img src="' + attribut( im.thumbnail || im.src ) + '"' + ( im.srcset ? ' srcset="' + attribut( im.srcset ) + '" sizes="64px"' : '' ) + ' alt="" loading="lazy">'
			: '<span class="er-volet-sans"></span>';
		var max = a.quantity_limits && a.quantity_limits.maximum ? a.quantity_limits.maximum : 9999;
		var modifiable = ! a.sold_individually && ( ! a.quantity_limits || false !== a.quantity_limits.editable );
		var q = parseInt( a.quantity, 10 ) || 1;
		var qte = modifiable
			? '<span class="er-volet-qte" role="group" aria-label="' + attribut( liste.dataset.quantite ) + '">'
				+ '<button type="button" data-moins' + ( q <= 1 ? ' disabled' : '' ) + ' aria-label="' + attribut( liste.dataset.moins.replace( '%s', nom ) ) + '">−</button>'
				+ '<span class="er-volet-n">' + q + '</span>'
				+ '<button type="button" data-plus' + ( q >= max ? ' disabled' : '' ) + ' aria-label="' + attribut( liste.dataset.plus.replace( '%s', nom ) ) + '">+</button></span>'
			: '';
		return '<li class="er-volet-livre" data-cle="' + attribut( a.key ) + '" data-q="' + q + '">'
			+ '<a class="er-volet-couv" href="' + attribut( a.permalink ) + '" tabindex="-1" aria-hidden="true">' + image + '</a>'
			+ '<div class="er-volet-mots"><div class="er-volet-ligne">'
			+ '<a class="er-volet-nom" href="' + attribut( a.permalink ) + '"' + cyrillique( nom ) + '>' + texte( nom ) + '</a>'
			+ '<span class="er-volet-prix">' + texte( prix( unite * q, p ) ) + '</span></div>'
			+ ( auteur ? '<p class="er-volet-auteur"' + cyrillique( auteur ) + '>' + texte( auteur ) + '</p>' : '' )
			+ '<div class="er-volet-actions">' + qte
			+ '<button type="button" class="er-volet-retirer" data-retirer aria-label="' + attribut( liste.dataset.retirerTitre.replace( '%s', nom ) ) + '">' + texte( liste.dataset.retirer ) + '</button>'
			+ '</div></div></li>';
	}
	function recevoir( p ) {
		if ( ! p || ! p.items ) {
			return p;
		}
		panier = p;
		pastille( p.items_count || 0 );
		var articles = p.items.slice();
		if ( enTete ) {
			articles.sort( function ( a, b ) {
				return ( String( b.id ) === String( enTete ) ) - ( String( a.id ) === String( enTete ) );
			} );
		}
		vide.hidden = articles.length > 0;
		bas.hidden = ! articles.length;
		liste.hidden = ! articles.length;
		if ( ! articles.length ) {
			ajoute.hidden = true;
			liste.innerHTML = '';
			return p;
		}
		// Le sous-total : les prix affichés des livres (TVA comprise, comme sur la page des livres).
		var total = 0;
		articles.forEach( function ( a ) {
			total += ( parseInt( a.prices && a.prices.price, 10 ) || 0 ) * ( parseInt( a.quantity, 10 ) || 1 );
		} );
		var focus = document.activeElement && liste.contains( document.activeElement ) ? document.activeElement : null;
		var reprendre = focus ? { cle: focus.closest( '[data-cle]' ) && focus.closest( '[data-cle]' ).dataset.cle, quoi: focus.hasAttribute( 'data-plus' ) ? 'plus' : ( focus.hasAttribute( 'data-moins' ) ? 'moins' : '' ) } : null;
		liste.innerHTML = '<ul>' + articles.map( ligne ).join( '' ) + '</ul>';
		montant.textContent = prix( total, articles[ 0 ].prices || p.totals || {} );
		// La main reste sur le bouton qu'on vient de toucher (ou sur la liste, si le livre a été retiré).
		if ( reprendre ) {
			var li = reprendre.cle ? liste.querySelector( '[data-cle="' + reprendre.cle.replace( /"/g, '' ) + '"]' ) : null;
			var b = li && reprendre.quoi ? li.querySelector( '[data-' + reprendre.quoi + ']' ) : null;
			( b && ! b.disabled ? b : volet ).focus();
		}
		return p;
	}
	function erreur() {
		var p = document.createElement( 'p' );
		p.className = 'er-volet-erreur';
		p.setAttribute( 'role', 'alert' );
		p.textContent = liste.dataset.erreur;
		liste.prepend( p );
	}

	/* Ouvrir, fermer. ---------------------------------------------------------------------------------- */

	function sacEnVue() {
		return sacs.filter( function ( s ) {
			return s.getClientRects().length > 0;
		} )[ 0 ] || null;
	}
	function placer() {
		// À côté : sous la barre du nom, qui reste en vue, son sac devenu croix. Au téléphone : en feuille, du bas.
		var sac = sacEnVue();
		var barre = document.querySelector( '.er-em-barre' );
		var b = barre ? Math.round( barre.getBoundingClientRect().bottom ) : 0;
		var cote = !! sac && b > 0;
		volet.classList.toggle( 'est-cote', cote );
		volet.classList.toggle( 'est-feuille', ! cote );
		if ( voile ) {
			voile.classList.toggle( 'est-cote', cote );
		}
		racine.style.setProperty( '--er-volet-haut', ( cote ? b : 0 ) + 'px' );
	}
	function estOuvert() {
		return racine.classList.contains( 'er-volet-ouvert' );
	}
	function ouvrir( apresAjout ) {
		ajoute.hidden = ! apresAjout;
		if ( estOuvert() ) {
			return;
		}
		ouvreur = document.activeElement;
		placer();
		volet.hidden = false;
		if ( voile ) {
			voile.hidden = false;
		}
		void volet.offsetHeight; // le volet part fermé, puis glisse
		racine.classList.add( 'er-volet-ouvert' );
		sacs.forEach( function ( s ) {
			s.setAttribute( 'aria-expanded', 'true' );
		} );
		volet.focus( { preventScroll: true } );
	}
	function fermer() {
		if ( ! estOuvert() ) {
			return;
		}
		racine.classList.remove( 'er-volet-ouvert' );
		sacs.forEach( function ( s ) {
			s.setAttribute( 'aria-expanded', 'false' );
		} );
		volet.style.transform = '';
		var fin = function () {
			if ( ! estOuvert() ) {
				volet.hidden = true;
				if ( voile ) {
					voile.hidden = true;
				}
			}
		};
		if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			fin();
		} else {
			window.setTimeout( fin, 340 );
		}
		enTete = null;
		var retour = sacEnVue() || ouvreur;
		if ( retour && retour.focus && volet.contains( document.activeElement ) ) {
			retour.focus();
		}
	}

	sacs.forEach( function ( sac ) {
		sac.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			if ( estOuvert() ) {
				fermer();
				return;
			}
			enTete = null;
			ouvrir( false );
			lire().catch( erreur );
		} );
	} );
	if ( voile ) {
		voile.addEventListener( 'click', fermer );
	}
	volet.querySelectorAll( '.er-volet-fermer, .er-volet-continuer' ).forEach( function ( b ) {
		b.addEventListener( 'click', fermer );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && estOuvert() ) {
			fermer();
		}
	} );
	window.addEventListener( 'resize', function () {
		if ( estOuvert() ) {
			placer();
		}
	} );
	// Un menu de l'en-tête qui s'ouvre referme le volet.
	document.addEventListener( 'click', function ( e ) {
		if ( estOuvert() && e.target.closest && e.target.closest( '[data-er-em], .er-loupe' ) ) {
			fermer();
		}
	} );
	window.addEventListener( 'pageshow', function ( e ) {
		if ( e.persisted ) {
			fermer();
		}
	} );

	/* La quantité et « Retirer ». --------------------------------------------------------------------- */

	liste.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		var li = b ? b.closest( '[data-cle]' ) : null;
		if ( ! li || b.disabled || occupe ) {
			return;
		}
		var cle = li.dataset.cle;
		var q = parseInt( li.dataset.q, 10 ) || 1;
		var suite;
		if ( b.hasAttribute( 'data-retirer' ) ) {
			suite = ecrire( 'cart/remove-item', { key: cle } );
		} else if ( b.hasAttribute( 'data-plus' ) ) {
			suite = ecrire( 'cart/update-item', { key: cle, quantity: q + 1 } );
		} else if ( b.hasAttribute( 'data-moins' ) ) {
			suite = ecrire( 'cart/update-item', { key: cle, quantity: Math.max( 1, q - 1 ) } );
		} else {
			return;
		}
		occupe = true;
		ajoute.hidden = true;
		li.classList.add( 'est-occupe' );
		suite.catch( erreur ).then( function () {
			occupe = false;
		} );
	} );

	/* « Ajouter au panier » : le volet s'ouvre. ---------------------------------------------------------- */

	function ajouterPuisOuvrir( id, quantite, repli ) {
		enTete = id;
		ouvrir( true );
		liste.hidden = false;
		ecrire( 'cart/add-item', { id: parseInt( id, 10 ), quantity: quantite || 1 } ).catch( function () {
			// Le magasin refuse (stock, livre retiré…) : la voie sans script, qui dit pourquoi.
			fermer();
			repli();
		} );
	}

	// Le formulaire de la page d'un livre (le bloc « Ajouter au panier » de WooCommerce).
	document.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		if ( ! form.matches || ! form.matches( 'form.cart' ) || e.defaultPrevented ) {
			return;
		}
		var champ = form.querySelector( '[name="add-to-cart"]' );
		var id = champ ? champ.value : '';
		if ( ! id || form.querySelector( '[name="variation_id"]' ) ) {
			return; // un livre à variantes : la voie de WooCommerce
		}
		var q = form.querySelector( '[name="quantity"]' );
		e.preventDefault();
		ajouterPuisOuvrir( id, q ? parseInt( q.value, 10 ) || 1 : 1, function () {
			var cache = document.createElement( 'input' );
			cache.type = 'hidden';
			cache.name = 'add-to-cart';
			cache.value = id;
			form.appendChild( cache );
			HTMLFormElement.prototype.submit.call( form );
		} );
	} );

	// Les liens « ?add-to-cart= » (les pages rédigées, la une) ; les cartes ont leur script (rayonnage.js).
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest ? e.target.closest( 'a[href*="add-to-cart="]' ) : null;
		if ( ! a || a.classList.contains( 'er-carte__ajouter' ) || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button ) {
			if ( a && a.classList.contains( 'er-carte__ajouter' ) ) {
				enTete = a.dataset.product_id || null; // l'ajout est fait par rayonnage.js, qui le dira
			}
			return;
		}
		var u;
		try {
			u = new URL( a.href, window.location.href );
		} catch ( err ) {
			return;
		}
		var id = u.searchParams.get( 'add-to-cart' );
		if ( ! id || ! /^\d+$/.test( id ) ) {
			return;
		}
		e.preventDefault();
		ajouterPuisOuvrir( id, parseInt( u.searchParams.get( 'quantity' ), 10 ) || 1, function () {
			window.location.href = a.href;
		} );
	} );

	// Un ajout fait ailleurs (les cartes du rayonnage, les blocs de WooCommerce) : le volet s'ouvre, le panier relu.
	document.body.addEventListener( 'wc-blocks_added_to_cart', function () {
		var id = enTete;
		ouvrir( true );
		enTete = id;
		lire().catch( erreur );
	} );
	document.body.addEventListener( 'wc-blocks_removed_from_cart', function () {
		lire().catch( function () {} );
	} );

	/* Au téléphone, la feuille se referme en glissant vers le bas. ------------------------------------------ */

	var depart = null;
	var ecart = 0;
	volet.addEventListener( 'touchstart', function ( e ) {
		if ( ! volet.classList.contains( 'est-feuille' ) || e.touches.length !== 1 ) {
			return;
		}
		// Partout sur la feuille, sauf dans la liste quand elle n'est pas tout en haut (on la fait défiler).
		var dansLaListe = e.target.closest( '.er-volet-liste' );
		if ( dansLaListe && liste.scrollTop > 0 ) {
			return;
		}
		depart = e.touches[ 0 ].clientY;
		ecart = 0;
	}, { passive: true } );
	volet.addEventListener( 'touchmove', function ( e ) {
		if ( null === depart ) {
			return;
		}
		ecart = Math.max( 0, e.touches[ 0 ].clientY - depart );
		if ( ecart > 4 ) {
			volet.classList.add( 'est-tire' );
			volet.style.transform = 'translateY(' + ecart + 'px)';
		}
	}, { passive: true } );
	volet.addEventListener( 'touchend', function () {
		if ( null === depart ) {
			return;
		}
		volet.classList.remove( 'est-tire' );
		depart = null;
		if ( ecart > Math.min( 120, volet.offsetHeight / 4 ) ) {
			fermer();
		} else {
			volet.style.transform = '';
		}
	} );
}() );
