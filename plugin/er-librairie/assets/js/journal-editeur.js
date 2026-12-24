/**
 * Le journal, dans l'éditeur d'un article (inc/back-office/journal-editeur.php, journal-marge.php) :
 * - « Fiche » (J3) : l'article (genre, sujets, signature, jour prévu), la une (l'image et son crédit), les livres et
 *   les personnes dont il parle, les langues ;
 * - « Marge » (F1 à F6), à droite du texte, avec son rail : Relecture (les fautes et les remarques de BerdIAev, dans
 *   l'ordre du texte), Notes (le mot de qui propose, le renvoi, les versions), Langues, Diffusion, Publication (les
 *   créneaux du journal, l'heure, les langues qui paraissent avec, ce qui manque ; programmer, publier, proposer à la
 *   relecture). « Enregistrer » remplace « Publier » en haut ; « Programmer… » dans la liste ouvre « Publication ».
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data ) {
		return;
	}
	var el = wp.element.createElement;
	var C = wp.components;
	var E = wp.editor || {};
	var EP = wp.editPost || {};
	var R = window.erFiche || {};
	var M = R.mots || {};
	var useSelect = wp.data.useSelect;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var PluginSidebar = E.PluginSidebar || EP.PluginSidebar;
	var PluginSidebarMoreMenuItem = E.PluginSidebarMoreMenuItem || EP.PluginSidebarMoreMenuItem;
	var FICHE = 'er-journal-fiche/er-fiche';

	function editer( champs ) {
		wp.data.dispatch( 'core/editor' ).editPost( champs );
	}
	function editerMeta( cle, valeur ) {
		var meta = {};
		meta[ cle ] = valeur;
		editer( { meta: meta } );
	}
	function ouvrirFiche() {
		var ep = wp.data.dispatch( 'core/edit-post' );
		if ( ep && ep.openGeneralSidebar ) {
			ep.openGeneralSidebar( FICHE );
		} else if ( wp.data.dispatch( 'core/interface' ) ) {
			wp.data.dispatch( 'core/interface' ).enableComplementaryArea( 'core', FICHE );
		}
	}

	// Ce que la fiche et la feuille lisent de l'article.
	function useArticle() {
		return useSelect( function ( s ) {
			var ed = s( 'core/editor' );
			var image = ed.getEditedPostAttribute( 'featured_media' );
			var media = image ? s( 'core' ).getEntityRecord( 'root', 'media', image ) : null;
			return {
				id: ed.getCurrentPostId(),
				statut: ed.getEditedPostAttribute( 'status' ),
				statutEnregistre: ed.getCurrentPostAttribute( 'status' ),
				date: ed.getEditedPostAttribute( 'date' ) || '',
				titre: ed.getEditedPostAttribute( 'title' ) || '',
				chapo: ed.getEditedPostAttribute( 'excerpt' ) || '',
				genres: ed.getEditedPostAttribute( 'er_genre' ) || [],
				meta: ed.getEditedPostAttribute( 'meta' ) || {},
				sticky: !! ed.getEditedPostAttribute( 'sticky' ),
				image: image || 0,
				media: media,
				listeGenres: s( 'core' ).getEntityRecords( 'taxonomy', 'er_genre', { per_page: 100, hide_empty: false, context: 'view' } ) || []
			};
		}, [] );
	}

	function Section( props ) {
		return el( 'section', { className: 'er-fiche__section' },
			el( 'h3', { className: 'er-fiche__titre' }, props.titre ),
			props.children );
	}

	function Picto( props ) {
		var chemins = {
			livre: 'M6.75 3.75h10.5v16.5H6.75zM9.75 3.75v16.5',
			personne: 'M12 4.75a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7zM5.25 20c0-3.75 3-6.25 6.75-6.25S18.75 16.25 18.75 20',
			croix: 'M6 6l12 12M18 6 6 18',
			alerte: 'M12 4.5 20.25 19.5H3.75zM12 10v4M12 16.75v.5'
		};
		return el( 'svg', { width: props.taille || 17, height: props.taille || 17, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': true, focusable: false },
			el( 'path', { d: chemins[ props.nom ] } ) );
	}

	/* La fiche (J3) -------------------------------------------------------------------------------------------- */

	function Genre( props ) {
		var a = props.a;
		var options = [ { label: M.aucunGenre, value: '' } ].concat( a.listeGenres.map( function ( t ) {
			return { label: t.name, value: String( t.id ) };
		} ) );
		return el( C.SelectControl, {
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
			label: M.genre,
			value: a.genres.length ? String( a.genres[ 0 ] ) : '',
			options: options,
			onChange: function ( v ) {
				editer( { er_genre: v ? [ parseInt( v, 10 ) ] : [] } );
			}
		} );
	}

	function Credit( props ) {
		var a = props.a;
		var depart = a.media && a.media.meta ? ( a.media.meta.er_credit || '' ) : '';
		var etat = useState( depart );
		var valeur = etat[ 0 ];
		var changer = etat[ 1 ];
		useEffect( function () {
			changer( depart );
		}, [ a.image, depart ] );
		if ( ! a.image || ! a.media ) {
			return null;
		}
		var enregistrer = function () {
			if ( valeur.trim() === depart ) {
				return;
			}
			wp.data.dispatch( 'core' ).saveEntityRecord( 'root', 'media', { id: a.image, meta: { er_credit: valeur.trim() } } );
		};
		return el( 'div', { className: 'er-fiche__credit' },
			el( C.TextControl, {
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
				label: M.credit,
				value: valeur,
				onChange: changer,
				onBlur: enregistrer,
				onKeyDown: function ( e ) {
					if ( 'Enter' === e.key ) {
						e.preventDefault();
						enregistrer();
					}
				}
			} ),
			'' === depart ? el( 'p', { className: 'er-fiche__alerte' }, el( Picto, { nom: 'alerte', taille: 15 } ), M.sansCredit ) : null );
	}

	function Livres( props ) {
		var refs = ( props.a.meta.er_livres || '' ).split( ',' ).map( function ( r ) {
			return r.trim();
		} ).filter( Boolean );
		var connus = useState( R.livres || [] );
		var cherche = useState( '' );
		var trouves = useState( null );
		var livres = connus[ 0 ];
		useEffect( function () {
			var manquent = refs.filter( function ( r ) {
				return ! livres.some( function ( l ) {
					return l.ref === r;
				} );
			} );
			if ( manquent.length ) {
				wp.apiFetch( { path: '/er/v1/journal/livres?refs=' + encodeURIComponent( manquent.join( ',' ) ) } ).then( function ( l ) {
					connus[ 1 ]( livres.concat( l ) );
				} );
			}
		}, [ refs.join( ',' ) ] );
		useEffect( function () {
			var q = cherche[ 0 ].trim();
			if ( q.length < 2 ) {
				trouves[ 1 ]( null );
				return undefined;
			}
			var minuterie = window.setTimeout( function () {
				wp.apiFetch( { path: '/er/v1/journal/livres?q=' + encodeURIComponent( q ) } ).then( function ( l ) {
					trouves[ 1 ]( l );
				} );
			}, 300 );
			return function () {
				window.clearTimeout( minuterie );
			};
		}, [ cherche[ 0 ] ] );
		var ecrire = function ( liste ) {
			editerMeta( 'er_livres', liste.join( ',' ) );
		};
		// « Mettre en avant sur la page du livre » (la piste A de la page d'un livre, 24 déc. 2026) : l'article y prend la
		// place de la scène, sous la présentation. La méta er_en_avant : les identifiants des livres.
		var enAvant = ( props.a.meta.er_en_avant || [] ).map( Number );
		var avancer = function ( id, oui ) {
			var liste = enAvant.filter( function ( x ) {
				return x !== id;
			} );
			if ( oui ) {
				liste.push( id );
			}
			editerMeta( 'er_en_avant', liste );
		};
		return el( 'div', { className: 'er-fiche__livres' },
			el( 'ul', { className: 'er-fiche__lignes' }, refs.map( function ( r ) {
				var l = livres.filter( function ( x ) {
					return x.ref === r;
				} )[ 0 ];
				return el( 'li', { key: r },
					l && l.image ? el( 'img', { className: 'er-fiche__couv', src: l.image, alt: '' } ) : el( 'span', { className: 'er-fiche__picto est-livre' }, el( Picto, { nom: 'livre' } ) ),
					el( 'span', { className: 'er-fiche__mots' }, el( 'span', null, l ? l.titre : r ), l && l.auteurs ? el( 'span', { className: 'er-fiche__discret' }, l.auteurs ) : null,
						l && l.id ? el( 'label', { className: 'er-fiche__avant' },
							el( 'input', { type: 'checkbox', checked: enAvant.indexOf( Number( l.id ) ) >= 0, onChange: function ( e ) {
								avancer( Number( l.id ), e.target.checked );
							} } ),
							M.enAvant ) : null ),
					el( 'button', { type: 'button', className: 'er-fiche__retirer', 'aria-label': M.retirer + ' : ' + ( l ? l.titre : r ), onClick: function () {
						ecrire( refs.filter( function ( x ) {
							return x !== r;
						} ) );
					} }, el( Picto, { nom: 'croix', taille: 14 } ) ) );
			} ) ),
			el( 'div', { className: 'er-fiche__chercher' },
				el( C.TextControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					label: M.chercherLivre,
					hideLabelFromVision: true,
					placeholder: M.chercherLivre,
					value: cherche[ 0 ],
					onChange: cherche[ 1 ]
				} ),
				trouves[ 0 ] ? el( 'ul', { className: 'er-fiche__trouves', role: 'listbox' }, trouves[ 0 ].length ? trouves[ 0 ].map( function ( l ) {
					return el( 'li', { key: l.id },
						el( 'button', { type: 'button', role: 'option', 'aria-selected': false, onClick: function () {
							if ( refs.indexOf( l.ref ) < 0 ) {
								connus[ 1 ]( livres.concat( [ l ] ) );
								ecrire( refs.concat( [ l.ref ] ) );
							}
							cherche[ 1 ]( '' );
						} }, el( 'span', null, l.titre ), l.auteurs ? el( 'span', { className: 'er-fiche__discret' }, l.auteurs ) : null ) );
				} ) : el( 'li', { className: 'er-fiche__discret est-rien' }, M.aucunLivre ) ) : null ) );
	}

	function demanderIA( texte ) {
		var f = document.querySelector( '#wpadminbar form.er-chercher[data-demander]' );
		if ( f ) {
			f.dispatchEvent( new CustomEvent( 'er-demander', { detail: { texte: texte } } ) );
		}
	}

	function Langues( props ) {
		var a = props.a;
		var langues = R.langues || [];
		var aTraduire = langues.filter( function ( l ) {
			return 'a_traduire' === l.etat;
		} );
		var ia = R.ia && a.id && document.querySelector( '#wpadminbar form.er-chercher[data-demander]' );
		return el( 'div', null,
			el( 'ul', { className: 'er-fiche__lignes est-langues' }, langues.map( function ( l ) {
				var droite;
				if ( 'ici' === l.etat ) {
					droite = el( 'span', { className: 'er-fiche__discret' }, M.ici );
				} else if ( 'traduit' === l.etat ) {
					droite = l.lien ? el( 'a', { href: l.lien }, M.traduit ) : null;
				} else {
					droite = l.lien ? el( 'a', { className: 'est-a-traduire', href: l.lien }, M.aTraduire ) : el( 'span', { className: 'est-a-traduire' }, M.aTraduire );
				}
				return el( 'li', { key: l.code, lang: l.code }, el( 'span', { className: 'er-fiche__mots' }, l.nom ), droite );
			} ) ),
			ia && aTraduire.length ? el( 'div', { className: 'er-fiche__gestes' }, aTraduire.map( function ( l ) {
				return el( C.Button, { key: l.code, className: 'er-fiche__ia', variant: 'secondary', onClick: function () {
					demanderIA( M.demandeIA.replace( '%1$s', a.titre ).replace( '%2$d', a.id ).replace( '%3$s', ( M.enLangue || {} )[ l.code ] || l.nom ) );
				} }, M.traduireIA );
			} ) ) : null );
	}

	function Fiche() {
		var a = useArticle();
		var meta = a.meta;
		var Sujets = E.PostTaxonomiesFlatTermSelector;
		var ImageUne = E.PostFeaturedImage;
		var programme = 'future' === a.statut || 'publish' === a.statut;
		return el( 'div', { className: 'er-fiche' },
			el( Section, { titre: M.article },
				el( Genre, { a: a } ),
				Sujets ? el( 'div', { className: 'er-fiche__champ' }, el( Sujets, { slug: 'er_sujet' } ) ) : null,
				el( C.TextControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					label: M.signature,
					value: meta.er_signature || '',
					onChange: function ( v ) {
						editerMeta( 'er_signature', v );
					}
				} ),
				programme ? null : el( C.TextControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					type: 'date',
					label: M.prevu,
					value: meta.er_prevu || '',
					onChange: function ( v ) {
						editerMeta( 'er_prevu', v || '' );
					}
				} ) ),
			el( Section, { titre: M.une },
				ImageUne ? el( 'div', { className: 'er-fiche__une' }, el( ImageUne ) ) : null,
				el( Credit, { a: a } ) ),
			el( Section, { titre: M.liens },
				el( Livres, { a: a } ),
				Sujets ? el( 'div', { className: 'er-fiche__champ est-personnes' }, el( Sujets, { slug: 'auteur' } ) ) : null ),
			( R.langues || [] ).length > 1 ? el( Section, { titre: M.langues }, el( Langues, { a: a } ) ) : null );
	}

	/* Ce qui manque avant de paraître (la marge « Publication ») --------------------------------------------- */

	// Ce qui manque : le titre, le chapô, le genre, l'image et son crédit, l'autre langue.
	function manques( a ) {
		var m = [];
		if ( ! a.titre.trim() ) {
			m.push( { texte: M.titre } );
		}
		if ( ! a.chapo.trim() ) {
			m.push( { texte: M.chapo } );
		}
		if ( ! a.genres.length ) {
			m.push( { texte: M.sansGenre, fiche: true } );
		}
		if ( ! a.image ) {
			m.push( { texte: M.sansImage, fiche: true } );
		} else if ( a.media && a.media.meta && ! ( a.media.meta.er_credit || '' ).trim() ) {
			m.push( { texte: M.creditManque, fiche: true } );
		}
		// L'autre langue de la maison : le russe pour un article en français, le français pour un article en russe.
		var ici = ( R.langues || [] ).filter( function ( l ) {
			return 'ici' === l.etat;
		} )[ 0 ];
		var autre = ici && 'ru' === ici.code ? 'fr' : 'ru';
		( R.langues || [] ).forEach( function ( l ) {
			if ( 'a_traduire' === l.etat && autre === l.code ) {
				m.push( { texte: M.sansVersion.replace( '%s', ( M.adjectifs || {} )[ l.code ] || l.nom ), lien: l.lien, mot: M.commencer } );
			}
		} );
		return m;
	}

	wp.plugins.registerPlugin( 'er-journal-fiche', {
		icon: 'id-alt',
		render: function () {
			return el( wp.element.Fragment, null,
				PluginSidebarMoreMenuItem ? el( PluginSidebarMoreMenuItem, { target: 'er-fiche', icon: 'id-alt' }, M.fiche ) : null,
				el( PluginSidebar, { name: 'er-fiche', title: M.fiche, icon: 'id-alt', className: 'er-fiche-panneau' }, el( Fiche ) ) );
		}
	} );

	/* Les remarques de BerdIAev (J4), lues par la marge « Relecture » ------------------------------------------ */

	var RL = R.relire || null;
	var rt = wp.richText;
	var useSync = wp.element.useSyncExternalStore;

	function nomIA() {
		return el( 'span', { className: 'er-relire__nom' }, 'Berd', el( 'span', { className: 'est-ia' }, 'IA' ), 'ev' );
	}

	// Les remarques de BerdIAev, partagées par le panneau (qui se démonte quand on le ferme) et les soulignés.
	var relecture = ( RL && RL.relecture ) || { quand: 0, par: '', notes: [] };
	var ecoutes = new Set();
	function poser( r ) {
		relecture = r;
		souligner();
		ecoutes.forEach( function ( f ) {
			f();
		} );
	}
	function useRelecture() {
		return useSync( function ( f ) {
			ecoutes.add( f );
			return function () {
				ecoutes.delete( f );
			};
		}, function () {
			return relecture;
		} );
	}
	var rien = function () {
		return function () {};
	};
	function useFautes() {
		var api = window.erRelectureApi;
		return useSync( api ? api.ecouter : rien, api ? api.etat : function () {
			return null;
		} );
	}

	function contenuDe( b ) {
		var c = b && b.attributes ? b.attributes.content : '';
		if ( 'string' === typeof c ) {
			return c;
		}
		return c && 'function' === typeof c.toHTMLString ? c.toHTMLString() : ( c ? String( c ) : '' );
	}
	function blocsTexte() {
		var liste = [];
		( function parcourir( blocs ) {
			( blocs || [] ).forEach( function ( b ) {
				var c = b.attributes ? b.attributes.content : undefined;
				if ( undefined !== c && null !== c && ( 'string' === typeof c || 'function' === typeof c.toHTMLString ) ) {
					liste.push( { id: b.clientId, texte: rt.create( { html: contenuDe( b ) } ).text } );
				}
				parcourir( b.innerBlocks );
			} );
		}( wp.data.select( 'core/block-editor' ).getBlocks() ) );
		return liste;
	}
	function trouver( extrait ) {
		var blocs = blocsTexte();
		for ( var i = 0; i < blocs.length; i++ ) {
			var debut = blocs[ i ].texte.indexOf( extrait );
			if ( debut >= 0 ) {
				return { bloc: blocs[ i ].id, debut: debut, fin: debut + extrait.length };
			}
		}
		return null;
	}

	// Dans le texte : un fond ocre sur un fait douteux, un souligné bleu sur une tournure.
	function souligner() {
		var A = wp.data.dispatch( 'core/annotations' );
		if ( ! A || ! A.__experimentalAddAnnotation ) {
			return;
		}
		A.__experimentalRemoveAnnotationsBySource( 'er-ia-fait' );
		A.__experimentalRemoveAnnotationsBySource( 'er-ia-langue' );
		relecture.notes.forEach( function ( n ) {
			var p = 'ouvert' === n.etat ? trouver( n.extrait ) : null;
			if ( p ) {
				A.__experimentalAddAnnotation( {
					id: 'er-ia-' + n.id,
					source: 'er-ia-' + n.genre,
					blockClientId: p.bloc,
					richTextIdentifier: 'content',
					range: { start: p.debut, end: p.fin }
				} );
			}
		} );
	}
	// Le texte change : les soulignés se replacent, une seconde après.
	var dernierTexte = null;
	var minuterie = 0;
	wp.data.subscribe( function () {
		if ( ! relecture.notes.length ) {
			return;
		}
		var blocs = wp.data.select( 'core/block-editor' ).getBlocks();
		if ( blocs === dernierTexte ) {
			return;
		}
		dernierTexte = blocs;
		window.clearTimeout( minuterie );
		minuterie = window.setTimeout( souligner, 1000 );
	} );

	function voir( n ) {
		var p = trouver( n.extrait );
		var B = wp.data.dispatch( 'core/block-editor' );
		if ( p ) {
			B.selectBlock( p.bloc );
			if ( B.selectionChange ) {
				B.selectionChange( p.bloc, 'content', p.debut, p.fin );
			}
		}
	}

	function regler( n, etat ) {
		poser( Object.assign( {}, relecture, { notes: relecture.notes.map( function ( x ) {
			return x.id === n.id ? Object.assign( {}, x, { etat: etat } ) : x;
		} ) } ) );
		wp.apiFetch( { path: '/er/v1/journal/relire/note', method: 'POST', data: { id: wp.data.select( 'core/editor' ).getCurrentPostId(), note: n.id, etat: etat } } );
	}

	function remplacer( n ) {
		var p = trouver( n.extrait );
		var B = wp.data.select( 'core/block-editor' );
		var bloc = p ? B.getBlock( p.bloc ) : null;
		if ( ! bloc ) {
			return false;
		}
		var valeur = rt.create( { html: contenuDe( bloc ) } );
		if ( valeur.text.slice( p.debut, p.fin ) !== n.extrait ) {
			return false;
		}
		var nouvelle = rt.insert( valeur, n.proposition, p.debut, p.fin );
		wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( p.bloc, { content: rt.toHTMLString( { value: nouvelle } ) } );
		return true;
	}

	function texteArticle( a ) {
		return [ a.titre, a.chapo.replace( /<[^>]+>/g, '' ) ].concat( blocsTexte().map( function ( b ) {
			return b.texte;
		} ) ).filter( function ( t ) {
			return t && t.trim();
		} ).join( '\n\n' );
	}

	// Les titres d'œuvres que BerdIAev met entre astérisques passent en italique.
	function italiques( texte ) {
		return String( texte ).split( /\*([^*]+)\*/ ).map( function ( morceau, i ) {
			return i % 2 ? el( 'em', { key: i }, morceau ) : morceau;
		} );
	}
	// « de André » → « d’André ».
	function de( prenom ) {
		return ( /^[aeiouyhàâäéèêëîïôöûüœæ]/i.test( prenom ) ? 'd’' : 'de ' ) + prenom;
	}

	function Note( props ) {
		var n = props.n;
		var sources = useState( false );
		var introuvable = useState( false );
		var gestes = [];
		if ( 'fait' === n.genre ) {
			if ( n.sources && n.sources.length ) {
				gestes.push( el( C.Button, { key: 's', variant: 'link', onClick: function () {
					sources[ 1 ]( ! sources[ 0 ] );
				}, 'aria-expanded': sources[ 0 ] }, M.sources ) );
			}
			gestes.push( el( C.Button, { key: 'v', variant: 'link', className: 'est-discret', onClick: function () {
				regler( n, 'verifie' );
			} }, M.verifie ) );
		} else {
			gestes.push( el( C.Button, { key: 'r', variant: 'link', onClick: function () {
				if ( remplacer( n ) ) {
					regler( n, 'remplace' );
				} else {
					introuvable[ 1 ]( true );
				}
			} }, M.remplacer ) );
			gestes.push( el( C.Button, { key: 'g', variant: 'link', className: 'est-discret', onClick: function () {
				regler( n, 'garde' );
			} }, M.garder ) );
		}
		return el( 'div', { className: 'er-carte er-relire__note est-' + n.genre },
			el( 'p', { className: 'er-relire__qui' }, el( 'span', { className: 'er-relire__marque', 'aria-hidden': true }, 'IA' ), nomIA() ),
			el( 'button', { type: 'button', className: 'er-relire__extrait', onClick: function () {
				voir( n );
			} }, '« ' + n.extrait + ' »' ),
			el( 'p', { className: 'er-relire__message' }, italiques( n.message ) ),
			'langue' === n.genre ? el( 'p', { className: 'er-relire__proposition' }, '« ', italiques( n.proposition ), ' »' ) : null,
			sources[ 0 ] ? el( 'ul', { className: 'er-relire__sources' }, n.sources.map( function ( u ) {
				var hote = u;
				try {
					hote = new URL( u ).hostname.replace( /^www\./, '' );
				} catch ( e ) {}
				return el( 'li', { key: u }, el( 'a', { href: u, target: '_blank', rel: 'noopener noreferrer' }, hote ) );
			} ) ) : null,
			introuvable[ 0 ] ? el( 'p', { className: 'er-relire__alerte' }, M.introuvable ) : null,
			el( 'div', { className: 'er-relire__gestes' }, gestes ) );
	}

	/* La marge (Figma, « La page d'écriture — propositions », F1 à F6) --------------------------------------------- */

	var MG = R.marge || {};
	var MM = MG.mots || {};
	var MARGE = 'er-journal-marge/er-marge';
	var ONGLETS = [ 'relecture', 'notes', 'autour', 'langues', 'diffusion', 'publication' ];
	var COULEURS = { orthographe: '#C0392B', grammaire: '#B07A1E', typographie: '#3F6E98', style: '#6E5B9E' };

	var DESSINS = {
		relecture: [ 'M3.75 13.5 6 7.5l2.25 6M4.5 11.75h3M10.5 7.5v6h2.25a1.5 1.5 0 0 0 0-3H10.5h1.9a1.5 1.5 0 0 0 0-3zM20.25 8.25a2.6 2.6 0 0 0-4.5 2.25 2.6 2.6 0 0 0 4.5 2.25', 'M9 17.25l2.25 2.25 4.5-4.5' ],
		notes: [ 'M4.5 5.25h15v10.5h-8.25L7.5 19.5v-3.75h-3z' ],
		autour: [ 'M10.5 13.5a3.75 3.75 0 0 0 5.3 0l3-3a3.75 3.75 0 0 0-5.3-5.3l-1 1', 'M13.5 10.5a3.75 3.75 0 0 0-5.3 0l-3 3a3.75 3.75 0 0 0 5.3 5.3l1-1' ],
		livre: [ 'M6 3.75h11.25v16.5H7.5A1.5 1.5 0 0 1 6 18.75z', 'M6 17.25h11.25', 'M9.75 7.5h4.5' ],
		personne: [ 'M12 4.75a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7z', 'M5.25 20c0-3.75 3-6.25 6.75-6.25S18.75 16.25 18.75 20' ],
		photo: [ 'M3.75 5.25h16.5v13.5H3.75z', 'M3.75 16.5l4.5-4.5 3.75 3.75 2.25-2.25 6 5.25', 'M15.75 7.75a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3z' ],
		langues: [ 'M4.5 6h8.25M8.6 4.25V6M11 6c-.75 3.25-2.75 5.75-6.5 7M6.5 8.5c1 1.9 2.75 3.4 5 4.25', 'M12.75 20.25l3.75-9 3.75 9M14 17.25h5' ],
		diffusion: [ 'M4.5 10v4h3l7.5 4.5v-13L7.5 10z', 'M18.25 9.5a3.5 3.5 0 0 1 0 5' ],
		publication: [ 'M3.75 5.25h16.5v15H3.75z', 'M3.75 9.75h16.5M8.25 3v4.5M15.75 3v4.5' ],
		marge: [ 'M4.5 5.25h15v13.5h-15zM14.25 5.25v13.5' ],
		coche: [ 'M5 12.5l4.5 4.5L19 7.5' ],
		alerte: [ 'M12 4.5 20.25 19.5H3.75z', 'M12 10v4M12 16.75v.5' ]
	};
	function Dessin( props ) {
		var t = props.taille || 20;
		return el( 'svg', { width: t, height: t, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: props.trait || 1.6, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': true, focusable: false },
			DESSINS[ props.nom ].map( function ( d, i ) {
				return el( 'path', { key: i, d: d } );
			} ) );
	}

	// L'onglet ouvert, partagé par la marge (qui se démonte quand on la ferme) et ce qui l'ouvre.
	var onglet = MG.onglet || 'relecture';
	var ecoutesOnglet = new Set();
	function choisirOnglet( o ) {
		onglet = o;
		ecoutesOnglet.forEach( function ( f ) {
			f();
		} );
	}
	function useOnglet() {
		return useSync( function ( f ) {
			ecoutesOnglet.add( f );
			return function () {
				ecoutesOnglet.delete( f );
			};
		}, function () {
			return onglet;
		} );
	}
	function ouvrirMarge( o ) {
		if ( o ) {
			choisirOnglet( o );
		}
		var ep = wp.data.dispatch( 'core/edit-post' );
		if ( ep && ep.openGeneralSidebar ) {
			ep.openGeneralSidebar( MARGE );
		} else if ( wp.data.dispatch( 'core/interface' ) ) {
			wp.data.dispatch( 'core/interface' ).enableComplementaryArea( 'core', MARGE );
		}
	}

	// Les dates, à la française : « mar. 22 déc. », « mardi 22 décembre », « 9 h », « 18 h 30 ».
	function jourDe( iso ) {
		var p = String( iso ).split( '-' ).map( function ( x ) {
			return parseInt( x, 10 );
		} );
		return new Date( Date.UTC( p[ 0 ], p[ 1 ] - 1, p[ 2 ] ) );
	}
	function quantieme( j ) {
		return 1 === j ? ( MM.premier || '1er' ) : String( j );
	}
	function jourCourt( iso ) {
		var d = jourDe( iso );
		return ( MG.jours || [] )[ ( d.getUTCDay() + 6 ) % 7 ] + ' ' + quantieme( d.getUTCDate() ) + ' ' + ( MG.moisCourts || [] )[ d.getUTCMonth() ];
	}
	function jourLong( iso ) {
		var d = jourDe( iso );
		return ( MG.joursLongs || [] )[ ( d.getUTCDay() + 6 ) % 7 ] + ' ' + quantieme( d.getUTCDate() ) + ' ' + ( MG.mois || [] )[ d.getUTCMonth() ];
	}
	function heureCourte( h ) {
		var p = String( h || '' ).split( ':' );
		return parseInt( p[ 0 ], 10 ) + '\u00a0h' + ( '00' === p[ 1 ] || ! p[ 1 ] ? '' : '\u00a0' + p[ 1 ] );
	}
	// L'heure qu'il est, à la pendule du site (« 2026-12-22T09:00:00 »), comme la date d'un article.
	function maintenant() {
		return new Date( Date.now() + ( MG.decalage || 0 ) * 1000 ).toISOString().slice( 0, 19 );
	}
	function lHeure( d ) {
		return d.getHours() + '\u00a0h\u00a0' + ( d.getMinutes() < 10 ? '0' : '' ) + d.getMinutes();
	}
	var HEURES = ( function () {
		var h = [];
		for ( var i = 6; i < 24; i++ ) {
			h.push( ( i < 10 ? '0' : '' ) + i + ':00', ( i < 10 ? '0' : '' ) + i + ':30' );
		}
		return h;
	}() );

	function enregistrer() {
		return Promise.resolve( wp.data.dispatch( 'core/editor' ).savePost() ).then( function () {
			if ( ! wp.data.select( 'core/editor' ).didPostSaveRequestSucceed() ) {
				throw new Error( '' );
			}
		} );
	}

	function SousMenu( props ) {
		return el( 'div', { className: 'er-marge__sous', role: 'tablist' }, props.items.map( function ( it ) {
			var actif = it.cle === props.actif;
			return el( 'button', { key: it.cle, type: 'button', role: 'tab', 'aria-selected': actif, className: actif ? 'est-actif' : '', onClick: function () {
				props.choisir( it.cle );
			} }, it.mot, undefined !== it.n && '' !== it.n ? el( 'span', { className: 'er-marge__n' }, ' ', it.n ) : null );
		} ) );
	}

	/* Relecture : les fautes et les remarques de BerdIAev, dans l'ordre du texte -------------------------------- */

	function CarteFaute( props ) {
		var f = props.f;
		var api = window.erRelectureApi;
		var mots = api.mots || {};
		var c = api.contexte( f );
		return el( 'div', { className: 'er-carte est-' + f.genre, style: { '--er-c': COULEURS[ f.genre ] || '#C0392B' } },
			el( 'p', { className: 'er-carte__qui' }, mots[ f.genre ] || f.genre ),
			el( 'button', { type: 'button', className: 'er-carte__extrait', onClick: function () {
				api.voir( f );
			} }, c.avant, el( 'mark', null, c.mot ), c.apres ),
			el( 'p', { className: 'er-carte__message' }, f.court || f.message ),
			el( 'div', { className: 'er-carte__gestes' },
				f.propositions.slice( 0, 3 ).map( function ( p, i ) {
					return el( 'button', { key: i, type: 'button', className: 'er-carte__proposition', onClick: function () {
						api.corriger( f, p );
					} }, p );
				} ),
				el( 'button', { type: 'button', className: 'er-carte__lien est-discret', onClick: function () {
					api.ignorer( f );
				} }, mots.ignorer ),
				'orthographe' === f.genre ? el( 'button', { type: 'button', className: 'er-carte__lien est-discret', onClick: function () {
					api.dictionnaire( f );
				} }, mots.dictionnaire ) : null ) );
	}

	function useRemarques() {
		var r = useRelecture();
		var f = useFautes();
		useSelect( function ( s ) {
			return s( 'core/block-editor' ).getBlocks();
		}, [] );
		var ordre = {};
		wp.data.select( 'core/block-editor' ).getClientIdsWithDescendants().forEach( function ( id, i ) {
			ordre[ id ] = i;
		} );
		var items = [];
		( f ? f.fautes : [] ).forEach( function ( x ) {
			items.push( { cle: x.id, groupe: 'style' === x.genre ? 'style' : 'fautes', rang: undefined === ordre[ x.bloc ] ? 1e6 : ordre[ x.bloc ], debut: x.debut, f: x } );
		} );
		// Une remarque sur le titre vient en tête ; celle dont le passage a changé, à la fin.
		var titre = wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' ) || '';
		r.notes.filter( function ( n ) {
			return 'ouvert' === n.etat;
		} ).forEach( function ( n ) {
			var p = trouver( n.extrait );
			var rang = 1e6;
			if ( p && undefined !== ordre[ p.bloc ] ) {
				rang = ordre[ p.bloc ];
			} else if ( n.extrait && titre.indexOf( n.extrait ) >= 0 ) {
				rang = -1;
			}
			items.push( { cle: 'ia-' + n.id, groupe: 'ia', rang: rang, debut: p ? p.debut : 0, n: n } );
		} );
		items.sort( function ( x, y ) {
			return x.rang - y.rang || x.debut - y.debut;
		} );
		return { items: items, r: r, f: f };
	}

	function MargeRelecture() {
		var a = useArticle();
		var rem = useRemarques();
		var r = rem.r;
		var f = rem.f;
		var api = window.erRelectureApi;
		var sous = useState( 'tout' );
		var occupe = useState( false );
		var erreur = useState( '' );
		// Les fautes se relisent d'elles-mêmes à la première ouverture (Grammalecte, dans le navigateur).
		useEffect( function () {
			if ( api && f && ! f.relu && ! f.enCours ) {
				api.relire();
			}
		}, [] );
		var compte = function ( g ) {
			return rem.items.filter( function ( i ) {
				return i.groupe === g;
			} ).length;
		};
		var items = [ { cle: 'tout', mot: MM.tout, n: rem.items.length }, { cle: 'fautes', mot: MM.fautes, n: compte( 'fautes' ) } ];
		if ( RL && RL.ia ) {
			items.push( { cle: 'ia', mot: nomIA(), n: compte( 'ia' ) } );
		}
		if ( compte( 'style' ) ) {
			items.push( { cle: 'style', mot: MM.style, n: compte( 'style' ) } );
		}
		var visibles = 'tout' === sous[ 0 ] ? rem.items : rem.items.filter( function ( i ) {
			return i.groupe === sous[ 0 ];
		} );
		var lancer = function () {
			occupe[ 1 ]( true );
			erreur[ 1 ]( '' );
			wp.apiFetch( { path: '/er/v1/journal/relire', method: 'POST', data: { id: a.id, texte: texteArticle( a ) } } ).then( function ( resultat ) {
				occupe[ 1 ]( false );
				poser( resultat );
			}, function ( e ) {
				occupe[ 1 ]( false );
				erreur[ 1 ]( ( e && e.message ) || '' );
			} );
		};
		var etatFautes = null;
		if ( f && f.enCours ) {
			etatFautes = el( 'span', { className: 'er-marge__discret' }, MM.enCours );
		} else if ( f && f.relu ) {
			etatFautes = el( 'span', { className: 'er-marge__discret' }, MM.reluFautes.replace( '%s', lHeure( f.relu ) ) );
		} else if ( api ) {
			etatFautes = el( 'button', { type: 'button', className: 'er-marge__bouton', onClick: function () {
				api.relire();
			} }, M.relireFautes );
		}
		return el( 'div', null,
			el( SousMenu, { items: items, actif: sous[ 0 ], choisir: sous[ 1 ] } ),
			el( 'div', { className: 'er-marge__tete' },
				RL && RL.ia ? el( 'button', { type: 'button', className: 'er-marge__ia', disabled: occupe[ 0 ], 'aria-busy': occupe[ 0 ], onClick: lancer },
					( r.quand ? M.relireEncore : M.relireIA ).replace( 'BerdIAev', '' ), nomIA() ) : null,
				etatFautes ),
			occupe[ 0 ] ? el( 'p', { className: 'er-marge__discret' }, M.enRelecture ) : null,
			r.quand && ! occupe[ 0 ] && ( 'ia' === sous[ 0 ] || 'tout' === sous[ 0 ] ) ? el( 'p', { className: 'er-marge__discret' }, M.reluIA.replace( '%1$s', r.quandTexte || '' ).replace( 'de %2$s', de( r.par ) ).replace( '%2$s', r.par ) ) : null,
			erreur[ 0 ] ? el( 'p', { className: 'er-marge__alerte' }, erreur[ 0 ] ) : null,
			f && f.erreur ? el( 'p', { className: 'er-marge__alerte' }, f.erreur ) : null,
			visibles.map( function ( i ) {
				return i.f ? el( CarteFaute, { key: i.cle, f: i.f } ) : el( Note, { key: i.cle, n: i.n } );
			} ),
			! visibles.length && f && f.relu && ! f.enCours ? el( 'p', { className: 'er-marge__vide' }, MM.rienARedire ) : null );
	}

	/* Notes : le mot de celui qui propose, le renvoi avec ses notes, les versions ---------------------------- */

	function MargeNotes() {
		var a = useArticle();
		var mot = useState( '' );
		var envoi = useState( false );
		var erreur = useState( '' );
		var intro = null;
		if ( RL && 'pending' === a.statutEnregistre && RL.auteur && ! RL.moi ) {
			var leMot = ( a.meta.er_mot || '' ).trim();
			intro = el( 'div', { className: 'er-marge__bloc' },
				el( 'p', null, ( leMot ? M.proposeMot : M.proposePar ).replace( '%1$s', RL.auteur ).replace( '%2$s', RL.propose ) ),
				leMot ? el( 'blockquote', { className: 'er-marge__mot' }, '« ', el( 'em', null, leMot ), ' »' ) : null );
		} else if ( RL && RL.renvoi && 'draft' === a.statutEnregistre ) {
			intro = el( 'div', { className: 'er-marge__bloc' },
				el( 'p', null, ( RL.renvoi.mot ? M.renvoyeMot : M.renvoyePar ).replace( '%1$s', RL.renvoi.par ).replace( '%2$s', RL.renvoi.quand ) ),
				RL.renvoi.mot ? el( 'blockquote', { className: 'er-marge__mot' }, '« ', el( 'em', null, RL.renvoi.mot ), ' »' ) : null );
		}
		var peutRenvoyer = RL && 'pending' === a.statutEnregistre && RL.relecteur && ! RL.moi;
		var renvoyer = function () {
			envoi[ 1 ]( true );
			erreur[ 1 ]( '' );
			var ed = wp.data.select( 'core/editor' );
			var avant = ed.isEditedPostDirty() ? enregistrer() : Promise.resolve();
			avant.then( function () {
				return wp.apiFetch( { path: '/er/v1/journal/renvoyer', method: 'POST', data: { id: a.id, mot: mot[ 0 ] } } );
			} ).then( function () {
				window.location.reload();
			}, function ( e ) {
				envoi[ 1 ]( false );
				erreur[ 1 ]( ( e && e.message ) || '' );
			} );
		};
		return el( 'div', null,
			intro || peutRenvoyer ? el( 'h3', { className: 'er-marge__titre' }, MM.notesEquipe ) : null,
			intro,
			peutRenvoyer ? el( 'div', { className: 'er-marge__bloc' },
				el( 'label', { className: 'er-marge__etiquette', htmlFor: 'er-marge-renvoi' }, M.motPour.replace( '%s', RL.auteur ) ),
				el( 'textarea', { id: 'er-marge-renvoi', className: 'er-marge__champ', rows: 3, value: mot[ 0 ], onChange: function ( e ) {
					mot[ 1 ]( e.target.value );
				} } ),
				el( 'button', { type: 'button', className: 'er-marge__bouton', disabled: envoi[ 0 ], onClick: renvoyer }, M.renvoyer ) ) : null,
			erreur[ 0 ] ? el( 'p', { className: 'er-marge__alerte' }, erreur[ 0 ] ) : null,
			el( 'h3', { className: 'er-marge__titre' }, MM.versions ),
			MG.versions > 1 ? el( 'p', { className: 'er-marge__ligne' }, el( 'span', null, MM.nVersions.replace( '%d', MG.versions ) ),
				MG.comparer ? el( 'a', { className: 'er-marge__lien', href: MG.comparer }, MM.comparer ) : null ) : el( 'p', { className: 'er-marge__discret' }, MM.aucuneVersion ) );
	}

	/* Langues, Diffusion -------------------------------------------------------------------------------------- */

	function MargeLangues() {
		var a = useArticle();
		return el( 'div', { className: 'er-marge__langues' }, el( 'h3', { className: 'er-marge__titre' }, M.langues ), el( Langues, { a: a } ) );
	}

	function Case( props ) {
		return el( 'label', { className: 'er-marge__case' + ( props.desactivee ? ' est-desactivee' : '' ) },
			el( 'input', { type: 'checkbox', checked: !! props.cochee, disabled: !! props.desactivee, onChange: function ( e ) {
				props.changer( e.target.checked );
			} } ),
			el( 'span', { className: 'er-marge__case-mot' }, props.mot ),
			props.aide ? el( 'span', { className: 'er-marge__case-aide' }, props.aide ) : null );
	}

	function MargeDiffusion() {
		var a = useArticle();
		return el( 'div', null,
			el( 'h3', { className: 'er-marge__titre' }, MM.lettreReseaux ),
			el( Case, { mot: M.lettre, cochee: '1' === a.meta.er_lettre, changer: function ( v ) {
				editerMeta( 'er_lettre', v ? '1' : '' );
			} } ),
			el( Case, { mot: M.reseaux, cochee: '1' === a.meta.er_reseaux, changer: function ( v ) {
				editerMeta( 'er_reseaux', v ? '1' : '' );
			} } ) );
	}

	/* Publication : quand, avec quoi, ce qui manque ; programmer, publier, proposer à la relecture ------------- */

	function etatDe( statut ) {
		if ( 'pending' === statut ) {
			return 'relire';
		}
		if ( 'future' === statut ) {
			return 'programme';
		}
		if ( 'publish' === statut || 'private' === statut ) {
			return 'publie';
		}
		return 'brouillon';
	}

	function MargePublication() {
		var a = useArticle();
		var enCours = useSelect( function ( s ) {
			return s( 'core/editor' ).isSavingPost();
		}, [] );
		var avec = useState( {} );
		var erreur = useState( '' );
		var statut = a.statutEnregistre;
		var etat = etatDe( statut );
		var publier = ! RL || RL.publier;
		var programme = 'programme' === etat;
		var jour = programme || 'publie' === etat ? String( a.date || '' ).slice( 0, 10 ) : ( a.meta.er_prevu || '' );
		var heure = programme || 'publie' === etat ? String( a.date || '' ).slice( 11, 16 ) : ( a.meta.er_heure || MG.heure || '09:00' );
		if ( HEURES.indexOf( heure ) < 0 && ! programme && 'publie' !== etat ) {
			heure = '09:00';
		}
		var quand = jour ? jour + 'T' + heure + ':00' : '';
		var choisir = function ( j, h ) {
			if ( programme ) {
				editer( { date: j + 'T' + h + ':00' } );
			} else {
				editer( { meta: Object.assign( {}, { er_prevu: j, er_heure: h } ) } );
			}
		};
		var autres = ( R.langues || [] ).filter( function ( l ) {
			return 'ici' !== l.etat;
		} );
		var traductions = function ( st, date ) {
			var ids = Object.keys( avec[ 0 ] ).filter( function ( id ) {
				return avec[ 0 ][ id ];
			} );
			return Promise.all( ids.map( function ( id ) {
				return wp.apiFetch( { path: '/wp/v2/posts/' + id, method: 'POST', data: { status: st, date: date } } );
			} ) );
		};
		var agir = function ( champs, apres ) {
			erreur[ 1 ]( '' );
			editer( champs );
			enregistrer().then( apres || function () {}, function ( e ) {
				erreur[ 1 ]( ( e && e.message ) || '' );
			} ).catch( function ( e ) {
				erreur[ 1 ]( ( e && e.message ) || '' );
			} );
		};
		var programmer = function () {
			var st = quand > maintenant() ? 'future' : 'publish';
			agir( { date: quand, status: st }, function () {
				return traductions( st, quand );
			} );
		};
		var publierMaintenant = function () {
			var d = maintenant();
			agir( { date: d, status: 'publish' }, function () {
				return traductions( 'publish', d );
			} );
		};
		var deprogrammer = function () {
			agir( { status: 'draft', meta: Object.assign( {}, { er_prevu: jour, er_heure: HEURES.indexOf( heure ) >= 0 ? heure : '09:00' } ) } );
		};
		var proposer = function () {
			agir( { status: 'pending' } );
		};
		var m = manques( a );

		// Les créneaux : les jours de parution des semaines qui viennent.
		var creneaux = ( MG.creneaux || [] ).map( function ( s, k ) {
			var jours = s.jours.filter( function ( j ) {
				return ! j.passe || j.jour === jour;
			} );
			if ( ! jours.length ) {
				return null;
			}
			return el( 'div', { key: k, className: 'er-marge__semaine' },
				el( 'p', { className: 'er-marge__petit' }, s.titre ),
				jours.map( function ( j ) {
					var ici = j.jour === jour;
					var corps;
					if ( ici ) {
						corps = el( 'span', { className: 'er-creneau__case est-ici' }, MM.cetArticle );
					} else if ( j.articles.length ) {
						corps = el( 'span', { className: 'er-creneau__case est-pris', title: j.articles.map( function ( x ) {
							return x.titre;
						} ).join( ' · ' ) }, j.articles.map( function ( x ) {
							return x.titre;
						} ).join( ' · ' ) );
					} else {
						corps = el( 'button', { type: 'button', className: 'er-creneau__case est-libre', disabled: 'publie' === etat, onClick: function () {
							choisir( j.jour, heure );
						} }, el( 'span', null, MM.libre ), el( 'span', { className: 'er-marge__lien' }, MM.choisir ) );
					}
					return el( 'div', { key: j.jour, className: 'er-creneau' }, el( 'span', { className: 'er-creneau__jour' }, j.court ), corps );
				} ) );
		} );

		var langues = el( 'div', { className: 'er-marge__liste' },
			el( Case, { mot: ( R.langues || [] ).filter( function ( l ) {
				return 'ici' === l.etat;
			} ).map( function ( l ) {
				return l.nom;
			} )[ 0 ] || '—', aide: MM.cetArticle, cochee: true, desactivee: true, changer: function () {} } ),
			autres.map( function ( l ) {
				if ( 'traduit' !== l.etat ) {
					return el( Case, { key: l.code, mot: l.nom, aide: MM.pasTraduite, cochee: false, desactivee: true, changer: function () {} } );
				}
				var parue = 'publish' === l.statut;
				var aide = { publish: MM.dejaParue, future: MM.programmee, pending: MM.aRelireV }[ l.statut ] || MM.brouillonV;
				return el( Case, { key: l.code, mot: l.nom, aide: aide, cochee: parue || !! avec[ 0 ][ l.id ], desactivee: parue || ! publier || 'publie' === etat, changer: function ( v ) {
					var x = Object.assign( {}, avec[ 0 ] );
					x[ l.id ] = v;
					avec[ 1 ]( x );
				} } );
			} ) );

		var gestes;
		if ( ! publier ) {
			gestes = 'relire' === etat ? el( 'p', { className: 'er-marge__discret' }, MM.propose ) : el( 'div', { className: 'er-marge__bloc' },
				el( 'label', { className: 'er-marge__etiquette', htmlFor: 'er-marge-mot' }, M.motRelecture ),
				el( 'textarea', { id: 'er-marge-mot', className: 'er-marge__champ', rows: 3, placeholder: M.motAide, value: a.meta.er_mot || '', onChange: function ( e ) {
					editerMeta( 'er_mot', e.target.value );
				} } ),
				el( 'button', { type: 'button', className: 'er-marge__bouton est-plein', disabled: enCours, onClick: proposer }, enCours ? MM.enregistrement : MM.proposer ) );
		} else if ( 'publie' === etat ) {
			gestes = el( 'p', { className: 'er-marge__discret' }, MM.paruLe.replace( '%s', jourLong( jour ) + ', ' + heureCourte( heure ) ) );
		} else if ( programme ) {
			gestes = el( 'div', { className: 'er-marge__gestes' },
				el( 'p', null, MM.programmeLe.replace( '%s', jourLong( jour ) + ', ' + heureCourte( heure ) ) ),
				el( 'button', { type: 'button', className: 'er-marge__lien', disabled: enCours, onClick: publierMaintenant }, MM.publierMaintenant ),
				el( 'button', { type: 'button', className: 'er-marge__lien est-discret', disabled: enCours, onClick: deprogrammer }, MM.deprogrammer ) );
		} else {
			var passe = quand && quand <= maintenant();
			var libelle = ! jour ? MM.choisirJour : ( passe ? MM.dejaPasse : MM.programmer.replace( '%1$s', jourCourt( jour ) ).replace( '%2$s', heureCourte( heure ) ) );
			gestes = el( 'div', { className: 'er-marge__gestes' },
				el( 'button', { type: 'button', className: 'er-marge__bouton est-plein est-large', disabled: ! jour || passe || enCours, onClick: programmer }, enCours ? MM.enregistrement : libelle ),
				el( 'button', { type: 'button', className: 'er-marge__lien', disabled: enCours, onClick: publierMaintenant }, MM.publierMaintenant ) );
		}

		var annonce;
		if ( '1' === a.meta.er_lettre && '1' === a.meta.er_reseaux ) {
			annonce = MM.annonce;
		} else if ( '1' === a.meta.er_lettre ) {
			annonce = MM.annonceLettre;
		} else if ( '1' === a.meta.er_reseaux ) {
			annonce = MM.annonceReseaux;
		} else {
			annonce = MM.pasAnnonce;
		}

		return el( 'div', null,
			el( 'p', { className: 'er-marge__etats' }, [ 'brouillon', 'relire', 'programme', 'publie' ].map( function ( e, i ) {
				return el( wp.element.Fragment, { key: e }, i ? el( 'span', { className: 'er-marge__fleche', 'aria-hidden': true }, '→' ) : null,
					el( 'span', { className: e === etat ? 'est-actif' : '' }, ( MM.etats || {} )[ e ] ) );
			} ) ),
			'publie' !== etat ? el( 'div', null,
				el( 'h3', { className: 'er-marge__titre' }, MM.paraitra ),
				creneaux,
				el( 'div', { className: 'er-marge__quand' },
					el( 'label', null, el( 'span', { className: 'screen-reader-text' }, MM.autreJour ),
						el( 'input', { type: 'date', className: 'er-marge__champ', value: jour, min: MG.aujourdhui, onChange: function ( e ) {
							if ( e.target.value ) {
								choisir( e.target.value, heure );
							}
						} } ) ),
					el( 'label', null, el( 'span', { className: 'screen-reader-text' }, MM.heure ),
						el( 'select', { className: 'er-marge__champ', value: HEURES.indexOf( heure ) >= 0 ? heure : '', onChange: function ( e ) {
							choisir( jour || MG.aujourdhui, e.target.value );
						} }, HEURES.indexOf( heure ) < 0 ? el( 'option', { value: '' }, heureCourte( heure ) ) : null, HEURES.map( function ( h ) {
							return el( 'option', { key: h, value: h }, heureCourte( h ) );
						} ) ) ) ) ) : null,
			( R.langues || [] ).length > 1 && 'publie' !== etat ? el( 'div', null, el( 'h3', { className: 'er-marge__titre' }, MM.enMemeTemps ), langues ) : null,
			publier ? el( Case, { mot: M.aLaUne, aide: R.une && ! a.sticky ? M.aLaPlace.replace( '%s', R.une ) : '', cochee: a.sticky, changer: function ( v ) {
				editer( { sticky: v } );
			} } ) : null,
			el( 'h3', { className: 'er-marge__titre' }, MM.avantParaitre ),
			m.length ? el( 'ul', { className: 'er-marge__manques' }, m.map( function ( x, i ) {
				var geste = null;
				if ( x.fiche ) {
					geste = el( 'button', { type: 'button', className: 'er-marge__lien', onClick: ouvrirFiche }, M.renseigner );
				} else if ( x.lien ) {
					geste = el( 'a', { className: 'er-marge__lien', href: x.lien, target: '_blank', rel: 'noopener' }, x.mot );
				}
				return el( 'li', { key: i }, el( Dessin, { nom: 'alerte', taille: 15, trait: 2 } ), el( 'span', null, x.texte ), geste );
			} ) ) : el( 'p', { className: 'er-marge__ok' }, el( Dessin, { nom: 'coche', taille: 15, trait: 2 } ), MM.toutEstLa ),
			el( 'p', { className: 'er-marge__ligne est-filet' }, el( 'span', null, annonce ), el( 'button', { type: 'button', className: 'er-marge__lien', onClick: function () {
				choisirOnglet( 'diffusion' );
			} }, MM.voir ) ),
			erreur[ 0 ] ? el( 'p', { className: 'er-marge__alerte' }, erreur[ 0 ] ) : null,
			gestes );
	}

	/* Autour : les livres et les personnes que le site liera, leur stock, les rencontres à venir ---------------- */

	// Ce que le texte cite, lu par le serveur avec les règles du site (journal-marge.php) : partagé par la marge et le
	// rail (son compteur).
	var autour = { livres: [], personnes: [], rencontres: [], enCours: false, lu: null, quand: null, erreur: '' };
	var ecoutesAutour = new Set();
	function changerAutour( p ) {
		autour = Object.assign( {}, autour, p );
		ecoutesAutour.forEach( function ( f ) {
			f();
		} );
	}
	function useAutour() {
		return useSync( function ( f ) {
			ecoutesAutour.add( f );
			return function () {
				ecoutesAutour.delete( f );
			};
		}, function () {
			return autour;
		} );
	}
	function texteAutour() {
		var ed = wp.data.select( 'core/editor' );
		return ( ed.getEditedPostAttribute( 'excerpt' ) || '' ) + '\n' + ( ed.getEditedPostContent() || '' );
	}
	function lireAutour( forcer ) {
		var html = texteAutour();
		if ( autour.enCours || ( ! forcer && html === autour.lu ) ) {
			return;
		}
		changerAutour( { enCours: true, erreur: '' } );
		wp.apiFetch( { path: '/er/v1/journal/autour', method: 'POST', data: { html: html } } ).then( function ( r ) {
			changerAutour( { enCours: false, lu: html, quand: new Date(), livres: r.livres || [], personnes: r.personnes || [], rencontres: r.rencontres || [] } );
		}, function ( e ) {
			changerAutour( { enCours: false, erreur: ( e && e.message ) || '' } );
		} );
	}

	// Ce qui est déjà dans la fiche : les références des livres (er_livres), les personnes (la taxonomie « auteur »).
	function useDansFiche() {
		return useSelect( function ( s ) {
			var t = s( 'core' ).getTaxonomy( 'auteur' );
			var base = t && t.rest_base ? t.rest_base : 'auteur';
			var ed = s( 'core/editor' );
			return {
				base: base,
				refs: String( ( ed.getEditedPostAttribute( 'meta' ) || {} ).er_livres || '' ).split( ',' ).map( function ( r ) {
					return r.trim();
				} ).filter( Boolean ),
				personnes: ed.getEditedPostAttribute( base ) || []
			};
		}, [] );
	}
	function livreDansFiche( f, l ) {
		return f.refs.indexOf( l.ref ) >= 0 || f.refs.indexOf( String( l.id ) ) >= 0;
	}
	function ajouterALaFiche( f, livres, personnes ) {
		var refs = f.refs.slice();
		livres.forEach( function ( l ) {
			if ( ! livreDansFiche( { refs: refs }, l ) ) {
				refs.push( l.ref );
			}
		} );
		var champs = { meta: { er_livres: refs.join( ',' ) } };
		var ids = f.personnes.slice();
		personnes.forEach( function ( p ) {
			if ( ids.indexOf( p.id ) < 0 ) {
				ids.push( p.id );
			}
		} );
		champs[ f.base ] = ids;
		editer( champs );
	}

	function MargeAutour() {
		var x = useAutour();
		var f = useDansFiche();
		var sous = useState( 'tout' );
		var contenu = useSelect( function ( s ) {
			return s( 'core/editor' ).getEditedPostContent() + '|' + ( s( 'core/editor' ).getEditedPostAttribute( 'excerpt' ) || '' );
		}, [] );
		// Le texte change : on le relit deux secondes et demie après la dernière frappe.
		useEffect( function () {
			var t = window.setTimeout( function () {
				lireAutour( false );
			}, null === autour.lu ? 0 : 2500 );
			return function () {
				window.clearTimeout( t );
			};
		}, [ contenu ] );
		var hors = {
			livres: x.livres.filter( function ( l ) {
				return ! livreDansFiche( f, l );
			} ),
			personnes: x.personnes.filter( function ( p ) {
				return f.personnes.indexOf( p.id ) < 0;
			} )
		};
		var alertes = x.livres.filter( function ( l ) {
			return l.stock && l.stock.alerte;
		} );
		var items = [
			{ cle: 'tout', mot: MM.tout },
			{ cle: 'liens', mot: MM.liens, n: x.livres.length + x.personnes.length },
			{ cle: 'agenda', mot: MM.agenda, n: x.rencontres.length },
			{ cle: 'stock', mot: MM.stock, n: alertes.length || '' }
		];
		var voir = function ( c ) {
			return 'tout' === sous[ 0 ] || c === sous[ 0 ];
		};
		var dans = function ( oui, ajouter ) {
			return oui ? el( 'span', { className: 'er-autour__dans' }, el( Dessin, { nom: 'coche', taille: 14, trait: 2 } ), MM.dansLaFiche )
				: el( 'button', { type: 'button', className: 'er-marge__lien', onClick: ajouter }, MM.ajouterFiche );
		};
		var vignette = function ( l ) {
			return l.image ? el( 'img', { className: 'er-autour__couv', src: l.image, alt: '' } ) : el( 'span', { className: 'er-autour__couv est-vide' }, el( Dessin, { nom: 'livre', taille: 13 } ) );
		};
		var rien = ! x.enCours && null !== x.lu && ! x.livres.length && ! x.personnes.length;
		return el( 'div', null,
			el( SousMenu, { items: items, actif: sous[ 0 ], choisir: sous[ 1 ] } ),
			el( 'p', { className: 'er-marge__ligne' },
				el( 'span', { className: 'er-marge__discret' }, x.enCours ? MM.lecture : ( x.quand ? MM.reluFautes.replace( '%s', lHeure( x.quand ) ) : '' ) ),
				hors.livres.length + hors.personnes.length > 1 ? el( 'button', { type: 'button', className: 'er-marge__lien', onClick: function () {
					ajouterALaFiche( f, hors.livres, hors.personnes );
				} }, MM.toutAjouter ) : null ),
			x.erreur ? el( 'p', { className: 'er-marge__alerte' }, x.erreur ) : null,
			rien ? el( 'p', { className: 'er-marge__vide' }, MM.rienAutour ) : null,
			voir( 'liens' ) && x.livres.length ? el( 'div', null, el( 'h3', { className: 'er-marge__titre' }, MM.livresCites ),
				x.livres.map( function ( l ) {
					return el( 'div', { key: l.id, className: 'er-autour' }, vignette( l ),
						el( 'span', { className: 'er-autour__mots' }, el( 'em', { className: 'er-autour__titre' }, l.titre ), el( 'span', { className: 'er-autour__sous' }, l.auteurs ) ),
						dans( livreDansFiche( f, l ), function () {
							ajouterALaFiche( f, [ l ], [] );
						} ) );
				} ) ) : null,
			voir( 'liens' ) && x.personnes.length ? el( 'div', null, el( 'h3', { className: 'er-marge__titre' }, MM.personnesCitees ),
				x.personnes.map( function ( p ) {
					return el( 'div', { key: p.id, className: 'er-autour' }, el( 'span', { className: 'er-autour__visage' }, el( Dessin, { nom: 'personne', taille: 14 } ) ),
						el( 'span', { className: 'er-autour__mots' }, el( 'span', null, p.nom ), p.lien ? el( 'a', { className: 'er-autour__sous', href: p.lien, target: '_blank', rel: 'noopener' }, MM.encyclopedie ) : null ),
						dans( f.personnes.indexOf( p.id ) >= 0, function () {
							ajouterALaFiche( f, [], [ p ] );
						} ) );
				} ) ) : null,
			voir( 'agenda' ) && ( x.rencontres.length || 'agenda' === sous[ 0 ] ) ? el( 'div', null, el( 'h3', { className: 'er-marge__titre' }, MM.agenda ),
				x.rencontres.length ? x.rencontres.map( function ( r ) {
					return el( 'div', { key: r.id, className: 'er-autour' }, el( 'span', { className: 'er-autour__visage' }, el( Dessin, { nom: 'publication', taille: 14 } ) ),
						el( 'span', { className: 'er-autour__mots' }, el( 'span', null, r.titre ), el( 'span', { className: 'er-autour__sous' }, r.quand ) ),
						r.lien ? el( 'a', { className: 'er-marge__lien', href: r.lien, target: '_blank', rel: 'noopener' }, MM.ouvrir ) : null );
				} ) : el( 'p', { className: 'er-marge__discret' }, MM.aucuneRencontre ) ) : null,
			voir( 'stock' ) && x.livres.length ? el( 'div', null, el( 'h3', { className: 'er-marge__titre' }, MM.stock ),
				x.livres.map( function ( l ) {
					return el( 'div', { key: l.id, className: 'er-autour' }, vignette( l ),
						el( 'span', { className: 'er-autour__mots' }, el( 'em', { className: 'er-autour__titre' }, l.titre ),
							el( 'span', { className: 'er-autour__sous' + ( l.stock && l.stock.alerte ? ' est-alerte' : '' ) }, l.stock ? l.stock.texte : '' ) ) );
				} ) ) : null );
	}

	/* La marge : son contenu, son rail ------------------------------------------------------------------------ */

	function useComptes() {
		var a = useArticle();
		var rem = useRemarques();
		var ici = ( R.langues || [] ).filter( function ( l ) {
			return 'ici' === l.etat;
		} )[ 0 ];
		var autre = ici && 'ru' === ici.code ? 'fr' : 'ru';
		var x = useAutour();
		var f = useDansFiche();
		return {
			relecture: rem.items.length,
			autour: x.livres.filter( function ( l ) {
				return ! livreDansFiche( f, l );
			} ).length + x.personnes.filter( function ( p ) {
				return f.personnes.indexOf( p.id ) < 0;
			} ).length,
			notes: RL && 'pending' === a.statutEnregistre && RL.relecteur && ! RL.moi ? 1 : 0,
			langues: ( R.langues || [] ).filter( function ( l ) {
				return 'a_traduire' === l.etat && autre === l.code;
			} ).length,
			diffusion: 0,
			publication: 'publie' === etatDe( a.statutEnregistre ) ? 0 : manques( a ).length
		};
	}

	function Marge() {
		var o = useOnglet();
		var n = useComptes();
		var contenus = { relecture: MargeRelecture, notes: MargeNotes, autour: MargeAutour, langues: MargeLangues, diffusion: MargeDiffusion, publication: MargePublication };
		return el( 'div', { className: 'er-marge' },
			el( 'div', { className: 'er-marge__corps', role: 'tabpanel' }, el( contenus[ o ] || MargeRelecture ) ),
			el( 'nav', { className: 'er-marge__rail', 'aria-label': MM.marge }, ONGLETS.map( function ( cle ) {
				var actif = cle === o;
				var mot = ( MM.onglets || {} )[ cle ];
				return el( 'button', { key: cle, type: 'button', className: 'er-marge__onglet' + ( actif ? ' est-actif' : '' ), 'aria-pressed': actif, 'aria-label': n[ cle ] ? mot + ' (' + n[ cle ] + ')' : mot, onClick: function () {
					choisirOnglet( cle );
				} },
					el( 'span', { className: 'er-marge__picto est-' + cle }, el( Dessin, { nom: cle, taille: 19 } ),
						n[ cle ] ? el( 'span', { className: 'er-marge__badge est-' + cle }, n[ cle ] > 99 ? '99+' : n[ cle ] ) : null ),
					el( 'span', { className: 'er-marge__mot-onglet' }, ( MM.onglets || {} )[ cle ] ) );
			} ) ) );
	}

	wp.plugins.registerPlugin( 'er-journal-marge', {
		icon: el( Dessin, { nom: 'marge' } ),
		render: function () {
			return el( wp.element.Fragment, null,
				PluginSidebarMoreMenuItem ? el( PluginSidebarMoreMenuItem, { target: 'er-marge', icon: el( Dessin, { nom: 'marge' } ) }, MM.marge ) : null,
				el( PluginSidebar, { name: 'er-marge', title: MM.marge, icon: el( Dessin, { nom: 'marge' } ), className: 'er-marge-panneau' }, el( Marge ) ) );
		}
	} );

	/* La fiche à gauche du texte ; le genre, le chapô, la photo de une dans la page (proposition E) ------------- */

	// La colonne de gauche vit hors du cadre de la page, posée sur sa marge gauche, et ne défile pas (comme la fiche
	// d'un article sur le site) ; le genre, le chapô et la photo vivent dans le cadre, autour du titre.
	var noeudColonne = null;
	function trouverColonne() {
		var ve = document.querySelector( '.editor-visual-editor' );
		if ( ! ve ) {
			return null;
		}
		if ( ! noeudColonne || noeudColonne.parentNode !== ve ) {
			noeudColonne = noeudColonne || document.createElement( 'div' );
			noeudColonne.className = 'er-colonne';
			ve.appendChild( noeudColonne );
		}
		return noeudColonne;
	}
	var noeudsPage = null;
	function trouverPage() {
		var cadre = document.querySelector( 'iframe[name="editor-canvas"]' );
		var doc = cadre ? cadre.contentDocument : document;
		var h1 = doc ? doc.querySelector( '.editor-post-title, .wp-block-post-title' ) : null;
		if ( ! h1 ) {
			return null;
		}
		var titre = h1.closest( '.editor-editor-canvas__post-title-wrapper, .edit-post-visual-editor__post-title-wrapper' ) || h1;
		var n = noeudsPage && noeudsPage.doc === doc ? noeudsPage : { doc: doc, dessus: doc.createElement( 'div' ), dessous: doc.createElement( 'div' ), apres: doc.createElement( 'div' ) };
		n.dessus.className = 'er-dans-page est-dessus';
		n.dessous.className = 'er-dans-page est-dessous';
		n.apres.className = 'er-dans-page est-apres';
		// Sous le texte (les blocs) : la présentation de l'auteur.
		var texte = doc.querySelector( '.is-root-container' );
		if ( texte && texte.parentNode && texte.nextSibling !== n.apres ) {
			texte.parentNode.insertBefore( n.apres, texte.nextSibling );
		}
		if ( titre.previousSibling !== n.dessus ) {
			titre.parentNode.insertBefore( n.dessus, titre );
		}
		if ( titre.nextSibling !== n.dessous ) {
			titre.parentNode.insertBefore( n.dessous, titre.nextSibling );
		}
		noeudsPage = n;
		return n;
	}
	function useNoeud( trouver ) {
		var s = useState( null );
		useEffect( function () {
			var verifier = function () {
				var n = trouver();
				s[ 1 ]( function ( avant ) {
					return avant === n ? avant : n;
				} );
			};
			verifier();
			var t = window.setInterval( verifier, 800 );
			return function () {
				window.clearInterval( t );
			};
		}, [] );
		return s[ 0 ];
	}

	function paraitraTexte( a ) {
		var etat = etatDe( a.statutEnregistre );
		if ( 'publie' === etat || 'programme' === etat ) {
			var d = String( a.date || '' );
			return ( 'publie' === etat ? MM.paruCourt : MM.programmeCourt ).replace( '%s', jourLong( d.slice( 0, 10 ) ) + ', ' + heureCourte( d.slice( 11, 16 ) ) );
		}
		if ( a.meta.er_prevu ) {
			return jourLong( a.meta.er_prevu ) + ', ' + heureCourte( a.meta.er_heure || MG.heure || '09:00' );
		}
		return MM.pasDeDate;
	}

	function Colonne() {
		var a = useArticle();
		var Termes = E.PostTaxonomiesFlatTermSelector;
		return el( 'div', { className: 'er-colonne__corps' },
			el( 'div', { className: 'er-colonne__ligne' },
				el( 'label', { className: 'er-colonne__etiquette', htmlFor: 'er-colonne-signature' }, MM.texteDe ),
				el( 'input', { id: 'er-colonne-signature', className: 'er-colonne__valeur', type: 'text', placeholder: MM.signature, value: a.meta.er_signature || '', onChange: function ( e ) {
					editerMeta( 'er_signature', e.target.value );
				} } ) ),
			el( 'div', { className: 'er-colonne__ligne' },
				el( 'span', { className: 'er-colonne__etiquette' }, MM.paraitraCol ),
				el( 'button', { type: 'button', className: 'er-colonne__valeur est-bouton', onClick: function () {
					ouvrirMarge( 'publication' );
				} }, paraitraTexte( a ) ) ),
			el( 'div', { className: 'er-colonne__livres' }, el( Livres, { a: a } ) ),
			Termes ? el( 'div', { className: 'er-colonne__termes' }, el( 'span', { className: 'er-colonne__etiquette' }, MM.personnesCol ), el( Termes, { slug: 'auteur' } ) ) : null,
			Termes ? el( 'div', { className: 'er-colonne__termes' }, el( 'span', { className: 'er-colonne__etiquette' }, MM.sujetsCol ), el( Termes, { slug: 'er_sujet' } ) ) : null );
	}

	// Le genre, au-dessus du titre : « Critique ⌄ ».
	function Genre_page() {
		var a = useArticle();
		return el( 'label', { className: 'er-genre-page' },
			el( 'span', { className: 'screen-reader-text' }, M.genre ),
			el( 'select', { value: a.genres.length ? String( a.genres[ 0 ] ) : '', onChange: function ( e ) {
				editer( { er_genre: e.target.value ? [ parseInt( e.target.value, 10 ) ] : [] } );
			} },
				el( 'option', { value: '' }, MM.genreVide ),
				a.listeGenres.map( function ( t ) {
					return el( 'option', { key: t.id, value: String( t.id ) }, t.name );
				} ) ) );
	}

	// Une zone de texte qui grandit avec ce qu'on y écrit.
	function Grandit( props ) {
		var ref = wp.element.useRef( null );
		useEffect( function () {
			var t = ref.current;
			if ( t ) {
				t.style.height = 'auto';
				t.style.height = t.scrollHeight + 'px';
			}
		} );
		return el( 'textarea', Object.assign( { ref: ref, rows: 1 }, props ) );
	}

	function Une_page() {
		var a = useArticle();
		var m = a.media;
		var legende = m && m.caption ? ( undefined !== m.caption.raw ? m.caption.raw : String( m.caption.rendered || '' ).replace( /<[^>]+>/g, '' ).trim() ) : '';
		var credit = m && m.meta ? ( m.meta.er_credit || '' ) : '';
		var l = useState( legende );
		var c = useState( credit );
		useEffect( function () {
			l[ 1 ]( legende );
			c[ 1 ]( credit );
		}, [ a.image, legende, credit ] );
		var choisir = function () {
			var media = window.wp && window.wp.media;
			if ( ! media ) {
				return;
			}
			var cadre = media( { title: MM.choisirImage, button: { text: MM.utiliser }, library: { type: 'image' }, multiple: false } );
			cadre.on( 'select', function () {
				var x = cadre.state().get( 'selection' ).first();
				if ( x ) {
					editer( { featured_media: x.get( 'id' ) } );
				}
			} );
			cadre.open();
		};
		var garder = function ( champs ) {
			wp.data.dispatch( 'core' ).saveEntityRecord( 'root', 'media', Object.assign( { id: a.image }, champs ) );
		};
		if ( ! a.image ) {
			return el( 'button', { type: 'button', className: 'er-une-page est-vide', onClick: choisir }, el( Dessin, { nom: 'photo', taille: 26 } ), el( 'span', null, MM.choisirImage ) );
		}
		var src = m ? ( ( m.media_details && m.media_details.sizes && ( m.media_details.sizes.large || m.media_details.sizes.medium_large ) ) || {} ).source_url || m.source_url : '';
		return el( 'figure', { className: 'er-une-page' },
			src ? el( 'img', { src: src, alt: '' } ) : el( 'div', { className: 'er-une-page__vide' } ),
			el( 'figcaption', { className: 'er-une-page__bas' },
				el( 'input', { className: 'er-une-page__legende', type: 'text', placeholder: MM.legende, value: l[ 0 ], onChange: function ( e ) {
					l[ 1 ]( e.target.value );
				}, onBlur: function () {
					if ( l[ 0 ].trim() !== legende ) {
						garder( { caption: l[ 0 ].trim() } );
					}
				} } ),
				el( 'input', { className: 'er-une-page__credit' + ( credit ? '' : ' est-manque' ), type: 'text', placeholder: MM.creditPlace, value: c[ 0 ], onChange: function ( e ) {
					c[ 1 ]( e.target.value );
				}, onBlur: function () {
					if ( c[ 0 ].trim() !== credit ) {
						garder( { meta: { er_credit: c[ 0 ].trim() } } );
					}
				} } ),
				el( 'span', { className: 'er-une-page__gestes' },
					el( 'button', { type: 'button', onClick: choisir }, MM.changer ),
					el( 'button', { type: 'button', onClick: function () {
						editer( { featured_media: 0 } );
					} }, MM.retirerImage ) ) ) );
	}

	function Dessous_page() {
		var a = useArticle();
		return el( wp.element.Fragment, null,
			el( Grandit, { className: 'er-chapo-page', placeholder: MM.chapo, value: a.chapo.replace( /<[^>]+>/g, '' ), 'aria-label': MM.chapo, onChange: function ( e ) {
				editer( { excerpt: e.target.value } );
			} } ),
			el( Une_page ) );
	}

	// La fin d'un texte venu de Wix : après le dernier filet, quelques paragraphes (de 40 à 1 200 signes) ; juste avant,
	// un paragraphe court sans point final, qui est la signature (comme er_ja_detacher_fin() sur le site).
	function versTexte( html ) {
		var t = document.createElement( 'textarea' );
		t.innerHTML = String( html ).replace( /<\/?(em|i|cite)\b[^>]*>/gi, '*' ).replace( /<br\s*\/?>/gi, '\n' ).replace( /<[^>]+>/g, '' );
		return t.value.trim();
	}
	function finDuTexte() {
		var blocs = wp.data.select( 'core/block-editor' ).getBlocks();
		var i = -1;
		blocs.forEach( function ( b, k ) {
			if ( 'core/separator' === b.name ) {
				i = k;
			}
		} );
		if ( i < 0 || i === blocs.length - 1 ) {
			return null;
		}
		var apres = blocs.slice( i + 1 );
		if ( apres.some( function ( b ) {
			return 'core/paragraph' !== b.name;
		} ) ) {
			return null;
		}
		var paragraphes = apres.map( function ( b ) {
			return versTexte( contenuDe( b ) );
		} );
		var longueur = paragraphes.join( ' ' ).replace( /\*/g, '' ).length;
		if ( longueur < 40 || longueur > 1200 ) {
			return null;
		}
		var avant = blocs[ i - 1 ];
		var signe = null;
		if ( avant && 'core/paragraph' === avant.name ) {
			var nom = versTexte( contenuDe( avant ) ).replace( /\*/g, '' );
			if ( nom.length >= 2 && nom.length <= 60 && ! /[.!?:;…]\s*$/.test( nom ) ) {
				signe = { id: avant.clientId, texte: nom };
			}
		}
		return {
			blocs: [ blocs[ i ].clientId ].concat( apres.map( function ( b ) {
				return b.clientId;
			} ) ),
			bio: paragraphes.join( '\n\n' ),
			signe: signe
		};
	}
	function prendreFin( fin, a ) {
		var signature = ( a.meta.er_signature || '' ).trim();
		var retirer = fin.blocs.slice();
		var meta = { er_bio: fin.bio };
		if ( fin.signe && ( ! signature || signature === fin.signe.texte ) ) {
			retirer.unshift( fin.signe.id );
			meta.er_signature = fin.signe.texte;
		}
		editer( { meta: meta } );
		wp.data.dispatch( 'core/block-editor' ).removeBlocks( retirer, false );
	}

	function Bio_page() {
		var a = useArticle();
		useSelect( function ( sel ) {
			return sel( 'core/block-editor' ).getBlocks();
		}, [] );
		var signature = ( a.meta.er_signature || '' ).trim();
		var bio = a.meta.er_bio || '';
		var vide = ! bio.trim();
		var precedente = useState( null );
		// La présentation que la même signature a déjà dans un autre article.
		useEffect( function () {
			if ( ! vide || ! signature ) {
				precedente[ 1 ]( null );
				return undefined;
			}
			var t = window.setTimeout( function () {
				wp.apiFetch( { path: '/er/v1/journal/bio?signature=' + encodeURIComponent( signature ) + '&exclure=' + a.id } ).then( function ( r ) {
					precedente[ 1 ]( r && r.texte ? r : null );
				}, function () {
					precedente[ 1 ]( null );
				} );
			}, 600 );
			return function () {
				window.clearTimeout( t );
			};
		}, [ signature, vide ] );
		var fin = vide ? finDuTexte() : null;
		var p = precedente[ 0 ];
		return el( 'section', { className: 'er-bio-page' },
			el( 'p', { className: 'er-bio-page__etiquette' }, MM.auteurBio ),
			el( Grandit, { className: 'er-bio-page__texte', placeholder: MM.bioPlace, 'aria-label': MM.auteurBio, value: bio, onChange: function ( e ) {
				editerMeta( 'er_bio', e.target.value );
			} } ),
			p || fin ? el( 'p', { className: 'er-bio-page__gestes' },
				p ? el( 'button', { type: 'button', onClick: function () {
					editerMeta( 'er_bio', p.texte );
				} }, MM.reprendre.replace( '%s', p.titre ) ) : null,
				fin ? el( 'button', { type: 'button', onClick: function () {
					prendreFin( fin, a );
				} }, MM.finTexte ) : null ) : null );
	}

	function DansLaPage() {
		var colonne = useNoeud( trouverColonne );
		var page = useNoeud( trouverPage );
		// La colonne ne s'affiche que si la page a la place de la porter (la même mesure, dans le cadre, la décale).
		useEffect( function () {
			if ( ! colonne || ! window.ResizeObserver ) {
				return undefined;
			}
			var o = new window.ResizeObserver( function () {
				colonne.classList.toggle( 'est-visible', colonne.parentNode && colonne.parentNode.clientWidth >= 960 );
			} );
			o.observe( colonne.parentNode );
			return function () {
				o.disconnect();
			};
		}, [ colonne ] );
		var createPortal = wp.element.createPortal;
		return el( wp.element.Fragment, null,
			colonne ? createPortal( el( Colonne ), colonne ) : null,
			page ? createPortal( el( Genre_page ), page.dessus ) : null,
			page ? createPortal( el( Dessous_page ), page.dessous ) : null,
			page ? createPortal( el( Bio_page ), page.apres ) : null );
	}

	wp.plugins.registerPlugin( 'er-journal-page', {
		render: function () {
			return el( DansLaPage );
		}
	} );

	// L'état enregistré de l'article, sur la page : les boutons de WordPress s'y règlent (« Publier… » s'efface).
	var statutVu = null;
	wp.data.subscribe( function () {
		var ed = wp.data.select( 'core/editor' );
		var st = ed && ed.getCurrentPostAttribute ? ed.getCurrentPostAttribute( 'status' ) : '';
		if ( st && st !== statutVu ) {
			statutVu = st;
			document.body.setAttribute( 'data-er-statut', st );
		}
	} );

	// À l'ouverture : la marge à la place des réglages de WordPress (pas si on a fermé le panneau ou choisi un autre),
	// sur « Notes » pour qui relit un article proposé, sur « Publication » si l'on vient de « Programmer… ».
	wp.domReady( function () {
		var fait = false;
		var arret = wp.data.subscribe( function () {
			var ed = wp.data.select( 'core/editor' );
			if ( fait || ! ed || ! ed.getCurrentPostId() ) {
				return;
			}
			fait = true;
			window.setTimeout( function () {
				arret();
				var inter = wp.data.select( 'core/interface' );
				var actif = inter ? inter.getActiveComplementaryArea( 'core' ) || inter.getActiveComplementaryArea( 'core/edit-post' ) : null;
				var aRelire = RL && RL.relecteur && ! RL.moi && 'pending' === ed.getCurrentPostAttribute( 'status' );
				// La première fois, la marge s'ouvre même si la fiche était restée ouverte.
				var vue = false;
				try {
					vue = !! window.localStorage.getItem( 'er-marge-vue' );
					window.localStorage.setItem( 'er-marge-vue', '1' );
				} catch ( e ) {}
				if ( MG.onglet ) {
					ouvrirMarge( MG.onglet );
				} else if ( ! vue || ! actif || /(^|\/)(document|block|er-relire|er-relecture)$/.test( actif ) ) {
					ouvrirMarge( aRelire ? 'notes' : 'relecture' );
				}
				if ( relecture.notes.length ) {
					souligner();
				}
				// Ce que le texte cite, pour le compteur d'« Autour ».
				window.setTimeout( function () {
					lireAutour( false );
				}, 1500 );
			}, 300 );
		} );
	} );
}( window.wp ) );
