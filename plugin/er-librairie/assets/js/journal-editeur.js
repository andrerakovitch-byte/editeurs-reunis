/**
 * Le journal, dans l'éditeur d'un article (inc/back-office/journal-editeur.php) :
 * - « Fiche », à droite (J3) : l'article (genre, sujets, signature, jour prévu), la une (l'image et son crédit), les
 *   livres et les personnes dont il parle, les langues ;
 * - la feuille « Publier » (J5) : ce qui manque, où l'annoncer (à la une, dans la prochaine lettre, sur les réseaux),
 *   les langues. Elle s'ouvre seule quand on vient de « Programmer… » dans la liste.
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
	var PluginPrePublishPanel = E.PluginPrePublishPanel || EP.PluginPrePublishPanel;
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
	function fermerFeuille() {
		var e = wp.data.dispatch( 'core/editor' );
		var ep = wp.data.dispatch( 'core/edit-post' );
		if ( e && e.closePublishSidebar ) {
			e.closePublishSidebar();
		} else if ( ep && ep.closePublishSidebar ) {
			ep.closePublishSidebar();
		}
	}
	function ouvrirFeuille() {
		var e = wp.data.dispatch( 'core/editor' );
		var ep = wp.data.dispatch( 'core/edit-post' );
		if ( e && e.openPublishSidebar ) {
			e.openPublishSidebar();
		} else if ( ep && ep.openPublishSidebar ) {
			ep.openPublishSidebar();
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
		return el( 'div', { className: 'er-fiche__livres' },
			el( 'ul', { className: 'er-fiche__lignes' }, refs.map( function ( r ) {
				var l = livres.filter( function ( x ) {
					return x.ref === r;
				} )[ 0 ];
				return el( 'li', { key: r },
					el( 'span', { className: 'er-fiche__picto est-livre' }, el( Picto, { nom: 'livre' } ) ),
					el( 'span', { className: 'er-fiche__mots' }, el( 'span', null, l ? l.titre : r ), l && l.auteurs ? el( 'span', { className: 'er-fiche__discret' }, l.auteurs ) : null ),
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

	/* La feuille « Publier » (J5) ------------------------------------------------------------------------------ */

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

	function Manque() {
		var a = useArticle();
		var m = manques( a );
		if ( ! m.length || ! PluginPrePublishPanel ) {
			return null;
		}
		return el( PluginPrePublishPanel, { className: 'er-feuille-manque', title: M.manque, initialOpen: true, icon: false },
			el( 'ul', { className: 'er-feuille__manques' }, m.map( function ( x, i ) {
				var geste = null;
				if ( x.fiche ) {
					geste = el( C.Button, { variant: 'link', onClick: function () {
						fermerFeuille();
						ouvrirFiche();
					} }, M.renseigner );
				} else if ( x.lien ) {
					geste = el( 'a', { href: x.lien, target: '_blank', rel: 'noopener' }, x.mot );
				}
				return el( 'li', { key: i }, el( Picto, { nom: 'alerte', taille: 16 } ), el( 'span', null, x.texte ), geste );
			} ) ) );
	}

	function Annoncer() {
		var a = useArticle();
		if ( ! PluginPrePublishPanel ) {
			return null;
		}
		var case_ = function ( props ) {
			return el( C.CheckboxControl, Object.assign( { __nextHasNoMarginBottom: true }, props ) );
		};
		return el( PluginPrePublishPanel, { className: 'er-feuille-annoncer', title: M.annoncer, initialOpen: true, icon: false },
			case_( {
				label: M.aLaUne,
				help: R.une ? M.aLaPlace.replace( '%s', R.une ) : undefined,
				checked: a.sticky,
				onChange: function ( v ) {
					editer( { sticky: v } );
				}
			} ),
			case_( {
				label: M.lettre,
				checked: '1' === a.meta.er_lettre,
				onChange: function ( v ) {
					editerMeta( 'er_lettre', v ? '1' : '' );
				}
			} ),
			case_( {
				label: M.reseaux,
				checked: '1' === a.meta.er_reseaux,
				onChange: function ( v ) {
					editerMeta( 'er_reseaux', v ? '1' : '' );
				}
			} ) );
	}

	wp.plugins.registerPlugin( 'er-journal-fiche', {
		icon: 'id-alt',
		render: function () {
			return el( wp.element.Fragment, null,
				PluginSidebarMoreMenuItem ? el( PluginSidebarMoreMenuItem, { target: 'er-fiche', icon: 'id-alt' }, M.fiche ) : null,
				el( PluginSidebar, { name: 'er-fiche', title: M.fiche, icon: 'id-alt', className: 'er-fiche-panneau' }, el( Fiche ) ),
				el( Manque ),
				el( Annoncer ) );
		}
	} );

	/* Relire (J4) ---------------------------------------------------------------------------------------------- */

	var RL = R.relire || null;
	var rt = wp.richText;
	var useSync = wp.element.useSyncExternalStore;
	var RELIRE = 'er-journal-relire/er-relire';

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
		return el( 'div', { className: 'er-relire__note est-' + n.genre },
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

	function Fautes() {
		var f = useFautes();
		var api = window.erRelectureApi;
		if ( ! api || ! f ) {
			return null;
		}
		var genres = [ 'orthographe', 'grammaire', 'typographie', 'style' ];
		var couleurs = { orthographe: '#C0392B', grammaire: '#B07A1E', typographie: '#3F6E98', style: '#6E5B9E' };
		var comptes = genres.map( function ( g ) {
			return [ g, f.fautes.filter( function ( x ) {
				return x.genre === g;
			} ).length ];
		} ).filter( function ( g ) {
			return g[ 1 ];
		} );
		var ouvrir = function () {
			var ep = wp.data.dispatch( 'core/edit-post' );
			if ( ep && ep.openGeneralSidebar ) {
				ep.openGeneralSidebar( 'er-relecture/er-relecture' );
			} else if ( wp.data.dispatch( 'core/interface' ) ) {
				wp.data.dispatch( 'core/interface' ).enableComplementaryArea( 'core', 'er-relecture/er-relecture' );
			}
		};
		return el( 'div', { className: 'er-relire__fautes' },
			el( 'p', { className: 'er-relire__fautes-haut' }, el( 'span', null, M.fautesTitre ),
				f.relu ? el( C.Button, { variant: 'link', onClick: ouvrir }, M.toutVoir ) : null ),
			f.relu ? el( 'p', { className: 'er-relire__comptes' }, comptes.length ? comptes.map( function ( g ) {
				return el( 'span', { key: g[ 0 ], style: { '--er-g': couleurs[ g[ 0 ] ] } }, el( 'span', { className: 'er-relire__carre', 'aria-hidden': true } ), ( M.genres || {} )[ g[ 0 ] ] || g[ 0 ], ' ', el( 'b', null, g[ 1 ] ) );
			} ) : M.aucuneFaute ) : el( C.Button, { variant: 'secondary', isBusy: f.enCours, disabled: f.enCours, onClick: function () {
				api.relire();
			} }, M.relireFautes ) );
	}

	function Relire() {
		var a = useArticle();
		var r = useRelecture();
		var occupe = useState( false );
		var erreur = useState( '' );
		var mot = useState( '' );
		var envoi = useState( false );
		var intro = null;
		if ( 'pending' === a.statut && RL.auteur && ! RL.moi ) {
			var leMot = ( a.meta.er_mot || '' ).trim();
			intro = el( 'div', { className: 'er-relire__intro' },
				el( 'p', null, ( leMot ? M.proposeMot : M.proposePar ).replace( '%1$s', RL.auteur ).replace( '%2$s', RL.propose ) ),
				leMot ? el( 'blockquote', { className: 'er-relire__mot' }, '« ', el( 'em', null, leMot ), ' »' ) : null );
		} else if ( RL.renvoi && 'draft' === a.statut ) {
			intro = el( 'div', { className: 'er-relire__intro' },
				el( 'p', null, ( RL.renvoi.mot ? M.renvoyeMot : M.renvoyePar ).replace( '%1$s', RL.renvoi.par ).replace( '%2$s', RL.renvoi.quand ) ),
				RL.renvoi.mot ? el( 'blockquote', { className: 'er-relire__mot' }, '« ', el( 'em', null, RL.renvoi.mot ), ' »' ) : null );
		}
		var ouvertes = r.notes.filter( function ( n ) {
			return 'ouvert' === n.etat;
		} );
		var reglees = r.notes.length - ouvertes.length;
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
		var renvoyer = function () {
			envoi[ 1 ]( true );
			erreur[ 1 ]( '' );
			var ed = wp.data.select( 'core/editor' );
			var avant = ed.isEditedPostDirty() ? wp.data.dispatch( 'core/editor' ).savePost() : Promise.resolve();
			Promise.resolve( avant ).then( function () {
				return wp.apiFetch( { path: '/er/v1/journal/renvoyer', method: 'POST', data: { id: a.id, mot: mot[ 0 ] } } );
			} ).then( function () {
				window.location.reload();
			}, function ( e ) {
				envoi[ 1 ]( false );
				erreur[ 1 ]( ( e && e.message ) || '' );
			} );
		};
		var peutRenvoyer = 'pending' === a.statut && RL.relecteur && ! RL.moi;
		return el( 'div', { className: 'er-relire' },
			intro,
			el( Fautes ),
			RL.ia ? el( 'div', { className: 'er-relire__ia' },
				el( C.Button, { className: 'er-relire__bouton-ia', variant: 'secondary', isBusy: occupe[ 0 ], disabled: occupe[ 0 ], onClick: lancer },
					( r.quand ? M.relireEncore : M.relireIA ).replace( 'BerdIAev', '' ), nomIA() ),
				occupe[ 0 ] ? el( 'p', { className: 'er-relire__discret' }, M.enRelecture ) : null,
				r.quand && ! occupe[ 0 ] ? el( 'p', { className: 'er-relire__discret' }, M.reluIA.replace( '%1$s', r.quandTexte || '' ).replace( 'de %2$s', de( r.par ) ).replace( '%2$s', r.par ) ) : null ) : null,
			erreur[ 0 ] ? el( C.Notice, { status: 'error', isDismissible: false }, erreur[ 0 ] ) : null,
			r.quand && ! r.notes.length && ! occupe[ 0 ] ? el( 'p', { className: 'er-relire__discret' }, M.rienIA ) : null,
			ouvertes.map( function ( n ) {
				return el( Note, { key: n.id, n: n } );
			} ),
			reglees ? el( 'p', { className: 'er-relire__discret' }, M.reglees.replace( '%d', reglees ) ) : null,
			peutRenvoyer ? el( 'div', { className: 'er-relire__renvoi' },
				el( C.TextareaControl, {
					__nextHasNoMarginBottom: true,
					label: M.motPour.replace( '%s', RL.auteur ),
					value: mot[ 0 ],
					onChange: mot[ 1 ],
					rows: 3
				} ),
				el( C.Button, { variant: 'secondary', isBusy: envoi[ 0 ], disabled: envoi[ 0 ], onClick: renvoyer }, M.renvoyer ) ) : null );
	}

	// Le bénévole qui envoie l'article à relire y joint un mot.
	function MotRelecture() {
		var a = useArticle();
		if ( ! PluginPrePublishPanel || ! RL || RL.publier ) {
			return null;
		}
		return el( PluginPrePublishPanel, { className: 'er-feuille-mot', title: M.motRelecture, initialOpen: true, icon: false },
			el( C.TextareaControl, {
				__nextHasNoMarginBottom: true,
				label: M.motRelecture,
				hideLabelFromVision: true,
				placeholder: M.motAide,
				value: a.meta.er_mot || '',
				onChange: function ( v ) {
					editerMeta( 'er_mot', v );
				},
				rows: 3
			} ) );
	}

	if ( RL ) {
		wp.plugins.registerPlugin( 'er-journal-relire', {
			icon: 'visibility',
			render: function () {
				return el( wp.element.Fragment, null,
					PluginSidebarMoreMenuItem ? el( PluginSidebarMoreMenuItem, { target: 'er-relire', icon: 'visibility' }, M.relire ) : null,
					el( PluginSidebar, { name: 'er-relire', title: M.relire, icon: 'visibility', className: 'er-relire-panneau' }, el( Relire ) ),
					el( MotRelecture ) );
			}
		} );
	}

	// À l'ouverture : la fiche à la place des réglages de WordPress (pas si on a fermé le panneau ou choisi un autre) ;
	// la feuille « Publier » si l'on vient de « Programmer… ».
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
				var aRelire = RL && RL.relecteur && ! RL.moi && 'pending' === ed.getEditedPostAttribute( 'status' );
				if ( aRelire ) {
					var ep = wp.data.dispatch( 'core/edit-post' );
					if ( ep && ep.openGeneralSidebar ) {
						ep.openGeneralSidebar( RELIRE );
					} else if ( wp.data.dispatch( 'core/interface' ) ) {
						wp.data.dispatch( 'core/interface' ).enableComplementaryArea( 'core', RELIRE );
					}
				} else if ( actif && /(^|\/)(document|block)$/.test( actif ) ) {
					ouvrirFiche();
				}
				if ( relecture.notes.length ) {
					souligner();
				}
				if ( R.publier ) {
					ouvrirFeuille();
				}
			}, 300 );
		} );
	} );
}( window.wp ) );
