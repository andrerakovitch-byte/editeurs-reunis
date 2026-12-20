/**
 * La relecture des fautes, dans l'éditeur de blocs (inc/back-office/relecture.php) : un panneau « Relecture » qui
 * fait relire le texte des blocs (le français par Grammalecte, dans un worker ; le reste par LanguageTool, par le
 * serveur), liste les fautes par genre, les souligne dans le texte
 * (l'API des annotations de l'éditeur : rien n'est ajouté au contenu), et propose de les corriger, de les ignorer,
 * ou d'ajouter le mot au dictionnaire de la maison. Un bloc qu'on modifie après la relecture est relu de nouveau,
 * seul, deux secondes après la dernière frappe.
 */
( function ( wp ) {
	'use strict';

	var R = window.erRelecture || {};
	var M = R.mots || {};
	var MAX = parseInt( R.max, 10 ) || 18000;
	var SEP = '\n\n';
	var GENRES = [ 'orthographe', 'grammaire', 'typographie', 'style' ];

	/* Les outils, sans l'éditeur (essayés à part) --------------------------------------------------------------- */

	// Les blocs en lots de MAX caractères au plus, séparés par une ligne vide ; chaque lot sait où commence chaque bloc.
	function decouper( segments, max ) {
		var lots = [];
		var lot = null;
		segments.forEach( function ( s ) {
			if ( ! s.texte.trim() ) {
				return;
			}
			if ( ! lot || ( lot.texte.length + SEP.length + s.texte.length > max && lot.morceaux.length ) ) {
				lot = { texte: '', morceaux: [] };
				lots.push( lot );
			}
			var debut = lot.texte ? lot.texte.length + SEP.length : 0;
			lot.texte += ( lot.texte ? SEP : '' ) + s.texte;
			lot.morceaux.push( { id: s.id, debut: debut, fin: debut + s.texte.length } );
		} );
		return lots;
	}

	// Une faute du lot ramenée à son bloc ; null si elle déborde d'un bloc sur l'autre.
	function placer( lot, debut, longueur ) {
		for ( var i = 0; i < lot.morceaux.length; i++ ) {
			var m = lot.morceaux[ i ];
			if ( debut >= m.debut && debut + longueur <= m.fin ) {
				return { id: m.id, debut: debut - m.debut, fin: debut - m.debut + longueur };
			}
		}
		return null;
	}

	// Ce qu'il y a autour de la faute, pour la reconnaître : une quarantaine de caractères de chaque côté.
	function contexte( texte, debut, fin ) {
		var avant = texte.slice( Math.max( 0, debut - 40 ), debut );
		var apres = texte.slice( fin, fin + 40 );
		return {
			avant: ( debut > 40 ? '…' : '' ) + avant.replace( /\s+/g, ' ' ),
			mot: texte.slice( debut, fin ),
			apres: apres.replace( /\s+/g, ' ' ) + ( fin + 40 < texte.length ? '…' : '' )
		};
	}

	window.erRelectureOutils = { decouper: decouper, placer: placer, contexte: contexte };

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data || ! wp.richText ) {
		return;
	}

	var el = wp.element.createElement;
	var C = wp.components;
	var rt = wp.richText;
	var editeur = wp.editor && wp.editor.PluginSidebar ? wp.editor : wp.editPost;
	var sel = function () {
		return wp.data.select( 'core/block-editor' );
	};
	var agir = function () {
		return wp.data.dispatch( 'core/block-editor' );
	};
	var notes = function () {
		return wp.data.dispatch( 'core/annotations' );
	};

	/* L'état, partagé par le panneau (qui se démonte quand on le ferme) et l'éditeur ---------------------------- */

	// Grammalecte pour le français, tant qu'il se charge ; LanguageTool sinon.
	var enPanne = false;
	function localPossible() {
		return 'fr' === R.langue && !! R.grammalecte && !! R.travail && !! window.Worker && ! enPanne;
	}

	var etat = { fautes: [], enCours: false, erreur: '', relu: null, attente: false, moteur: localPossible() ? 'grammalecte' : 'languagetool' };
	var ecouteurs = new Set();
	function changer( p ) {
		etat = Object.assign( {}, etat, p );
		ecouteurs.forEach( function ( f ) {
			f();
		} );
	}
	function useEtat() {
		return wp.element.useSyncExternalStore( function ( f ) {
			ecouteurs.add( f );
			return function () {
				ecouteurs.delete( f );
			};
		}, function () {
			return etat;
		} );
	}

	var dictionnaire = new Set( ( R.dictionnaire || [] ).map( function ( m ) {
		return String( m ).toLowerCase();
	} ) );
	var ignorees = new Set();
	var lu = {}; // par bloc : le texte relu, et le contenu tel qu'on l'a vu en dernier
	var numero = 0;

	function contenu( bloc ) {
		var c = bloc && bloc.attributes ? bloc.attributes.content : '';
		if ( 'string' === typeof c ) {
			return c;
		}
		return c && 'function' === typeof c.toHTMLString ? c.toHTMLString() : ( c ? String( c ) : '' );
	}
	function texteDe( bloc ) {
		return rt.create( { html: contenu( bloc ) } ).text;
	}
	function avecTexte( bloc ) {
		var c = bloc.attributes ? bloc.attributes.content : undefined;
		return undefined !== c && null !== c && ( 'string' === typeof c || 'function' === typeof c.toHTMLString );
	}
	function tousLesBlocs( blocs, liste ) {
		( blocs || [] ).forEach( function ( b ) {
			if ( avecTexte( b ) ) {
				liste.push( b );
			}
			tousLesBlocs( b.innerBlocks, liste );
		} );
		return liste;
	}
	function cle( f ) {
		return f.regle + '|' + f.mot.toLowerCase();
	}
	function garder( f ) {
		return ! ignorees.has( cle( f ) ) && ! ( 'orthographe' === f.genre && dictionnaire.has( f.mot.toLowerCase() ) );
	}

	/* Les soulignés ---------------------------------------------------------------------------------------------- */

	function souligner( f ) {
		notes().__experimentalAddAnnotation( {
			id: f.id,
			source: 'er-relecture-' + f.genre,
			blockClientId: f.bloc,
			richTextIdentifier: 'content',
			range: { start: f.debut, end: f.fin }
		} );
	}
	function effacer( f ) {
		notes().__experimentalRemoveAnnotation( f.id );
	}
	function toutEffacer() {
		GENRES.forEach( function ( g ) {
			notes().__experimentalRemoveAnnotationsBySource( 'er-relecture-' + g );
		} );
	}

	/* Les deux correcteurs : chacun rend des fautes { bloc, debut, fin, message, court, propositions, genre, regle } - */

	// Grammalecte : un worker, chargé une fois (ses règles, son dictionnaire), qui relit chaque bloc à part.
	var travail = null;
	var reponses = {};
	var demande = 0;
	function grammalecte() {
		if ( travail ) {
			return travail;
		}
		travail = new Promise( function ( fin, echec ) {
			var w;
			try {
				// Par un blob : le worker peut alors charger ses fichiers même s'ils viennent d'un autre domaine (un CDN).
				w = new Worker( URL.createObjectURL( new Blob( [ 'importScripts(' + JSON.stringify( R.travail ) + ');' ], { type: 'application/javascript' } ) ) );
			} catch ( e ) {
				echec( e );
				return;
			}
			w.onmessage = function ( e ) {
				var d = e.data || {};
				if ( 'pret' === d.commande ) {
					fin( w );
				} else if ( 'erreur' === d.commande ) {
					echec( new Error( d.message ) );
				} else if ( 'resultat' === d.commande && reponses[ d.id ] ) {
					reponses[ d.id ]( d );
					delete reponses[ d.id ];
				}
			};
			w.onerror = function ( e ) {
				echec( new Error( ( e && e.message ) || 'worker' ) );
			};
			// Les règles de la maison en plus : les espaces insécables, les espaces en trop, les unités.
			w.postMessage( { commande: 'init', base: R.grammalecte, mots: { inconnu: M.inconnu }, options: { nbsp: true, esp: true, unit: true } } );
		} );
		return travail;
	}
	function relireLocal( segments ) {
		return grammalecte().then( function ( w ) {
			return new Promise( function ( fin ) {
				var id = ++demande;
				reponses[ id ] = fin;
				w.postMessage( { commande: 'verifier', id: id, segments: segments } );
			} );
		} ).then( function ( d ) {
			return ( d.fautes || [] ).map( function ( f ) {
				return { bloc: f.segment, debut: f.debut, fin: f.fin, message: f.message, court: '', propositions: f.propositions || [], genre: f.genre, regle: f.regle };
			} );
		} );
	}

	// LanguageTool : par le serveur, en lots de MAX caractères.
	function relireDistant( segments ) {
		var lots = decouper( segments, MAX );
		return Promise.all( lots.map( function ( lot ) {
			return wp.apiFetch( { path: '/er/v1/relecture', method: 'POST', data: { texte: lot.texte, langue: R.langue || 'auto' } } ).then( function ( r ) {
				return ( r.fautes || [] ).map( function ( m ) {
					var p = placer( lot, m.debut, m.longueur );
					return p ? { bloc: p.id, debut: p.debut, fin: p.fin, message: m.message, court: m.court, propositions: m.propositions || [], genre: m.genre, regle: m.regle } : null;
				} ).filter( Boolean );
			} );
		} ) ).then( function ( parLot ) {
			return [].concat.apply( [], parLot );
		} );
	}

	function correcteur( segments ) {
		if ( ! localPossible() ) {
			return relireDistant( segments );
		}
		return relireLocal( segments ).catch( function () {
			// Grammalecte ne s'est pas chargé : LanguageTool prend le relais, pour la suite aussi.
			enPanne = true;
			changer( { moteur: 'languagetool' } );
			return relireDistant( segments );
		} );
	}

	/* Relire ------------------------------------------------------------------------------------------------------ */

	// Relire des blocs (tous, sans liste) : leurs fautes remplacent celles d'avant.
	function relire( ids ) {
		var blocs = tousLesBlocs( sel().getBlocks(), [] ).filter( function ( b ) {
			return ! ids || -1 !== ids.indexOf( b.clientId );
		} );
		var textes = {};
		var segments = blocs.map( function ( b ) {
			textes[ b.clientId ] = texteDe( b );
			return { id: b.clientId, texte: textes[ b.clientId ] };
		} );
		changer( { enCours: true, erreur: '', attente: false } );
		return correcteur( segments ).then( function ( trouvees ) {
			var neuves = trouvees.filter( function ( f ) {
				return textes[ f.bloc ] !== undefined && f.fin > f.debut;
			} ).map( function ( f ) {
				return Object.assign( {}, f, { id: 'er-relecture-' + ( ++numero ), mot: textes[ f.bloc ].slice( f.debut, f.fin ) } );
			} ).filter( garder );
			var gardees = ids ? etat.fautes.filter( function ( f ) {
				return -1 === ids.indexOf( f.bloc );
			} ) : [];
			if ( ids ) {
				etat.fautes.filter( function ( f ) {
					return -1 !== ids.indexOf( f.bloc );
				} ).forEach( effacer );
			} else {
				toutEffacer();
				lu = {};
			}
			blocs.forEach( function ( b ) {
				lu[ b.clientId ] = { texte: textes[ b.clientId ], contenu: b.attributes.content };
			} );
			neuves.forEach( souligner );
			changer( { fautes: gardees.concat( neuves ), enCours: false, relu: new Date() } );
		}, function ( e ) {
			changer( { enCours: false, erreur: ( e && e.message ) || '' } );
		} );
	}

	// Une faute de moins (corrigée, ignorée) ; les autres du même bloc glissent d'autant que le texte a changé.
	function retirer( f, decalage ) {
		effacer( f );
		var reste = etat.fautes.filter( function ( x ) {
			return x.id !== f.id;
		} );
		if ( decalage ) {
			// Celles qui chevauchaient la correction n'ont plus de sens.
			reste = reste.filter( function ( x ) {
				var garde = x.bloc !== f.bloc || x.fin <= f.debut || x.debut >= f.fin;
				if ( ! garde ) {
					effacer( x );
				}
				return garde;
			} ).map( function ( x ) {
				if ( x.bloc !== f.bloc || x.debut < f.fin ) {
					return x;
				}
				effacer( x );
				var y = Object.assign( {}, x, { debut: x.debut + decalage, fin: x.fin + decalage } );
				souligner( y );
				return y;
			} );
		}
		changer( { fautes: reste } );
	}

	function corriger( f, proposition ) {
		var bloc = sel().getBlock( f.bloc );
		if ( ! bloc ) {
			return;
		}
		var valeur = rt.create( { html: contenu( bloc ) } );
		if ( valeur.text.slice( f.debut, f.fin ) !== f.mot ) {
			relire( [ f.bloc ] );
			return;
		}
		var nouvelle = rt.insert( valeur, proposition, f.debut, f.fin );
		lu[ f.bloc ] = { texte: nouvelle.text, contenu: null };
		agir().updateBlockAttributes( f.bloc, { content: rt.toHTMLString( { value: nouvelle } ) } );
		lu[ f.bloc ].contenu = sel().getBlock( f.bloc ).attributes.content;
		retirer( f, proposition.length - ( f.fin - f.debut ) );
	}

	function ignorer( f ) {
		ignorees.add( cle( f ) );
		etat.fautes.filter( function ( x ) {
			return cle( x ) === cle( f );
		} ).forEach( function ( x ) {
			retirer( x, 0 );
		} );
	}

	function auDictionnaire( f ) {
		wp.apiFetch( { path: '/er/v1/relecture/dictionnaire', method: 'POST', data: { mot: f.mot } } ).then( function () {
			dictionnaire.add( f.mot.toLowerCase() );
			etat.fautes.filter( function ( x ) {
				return 'orthographe' === x.genre && x.mot.toLowerCase() === f.mot.toLowerCase();
			} ).forEach( function ( x ) {
				retirer( x, 0 );
			} );
		}, function ( e ) {
			changer( { erreur: ( e && e.message ) || '' } );
		} );
	}

	function voir( f ) {
		agir().selectBlock( f.bloc );
		if ( agir().selectionChange ) {
			agir().selectionChange( f.bloc, 'content', f.debut, f.fin );
		}
	}

	/* Un bloc modifié après la relecture : ses fautes s'effacent ; il est relu, seul, après deux secondes ---------- */

	var aRelire = new Set();
	var minuterie = 0;
	wp.data.subscribe( function () {
		var ids = Object.keys( lu );
		if ( ! ids.length ) {
			return;
		}
		ids.forEach( function ( id ) {
			var b = sel().getBlock( id );
			if ( ! b ) {
				delete lu[ id ];
				etat.fautes.filter( function ( f ) {
					return f.bloc === id;
				} ).forEach( function ( f ) {
					retirer( f, 0 );
				} );
				return;
			}
			if ( b.attributes.content === lu[ id ].contenu ) {
				return;
			}
			lu[ id ].contenu = b.attributes.content;
			if ( texteDe( b ) === lu[ id ].texte ) {
				return;
			}
			etat.fautes.filter( function ( f ) {
				return f.bloc === id;
			} ).forEach( function ( f ) {
				retirer( f, 0 );
			} );
			aRelire.add( id );
		} );
		if ( aRelire.size ) {
			if ( ! etat.attente ) {
				changer( { attente: true } );
			}
			window.clearTimeout( minuterie );
			minuterie = window.setTimeout( function () {
				var liste = Array.from( aRelire );
				aRelire.clear();
				relire( liste );
			}, 2000 );
		}
	} );

	/* Le panneau ------------------------------------------------------------------------------------------------- */

	function heure( d ) {
		return d.getHours() + ' h ' + ( d.getMinutes() < 10 ? '0' : '' ) + d.getMinutes();
	}

	function Faute( props ) {
		var f = props.faute;
		var bloc = sel().getBlock( f.bloc );
		var c = contexte( bloc ? texteDe( bloc ) : f.mot, f.debut, f.fin );
		return el( 'div', { className: 'er-rel-faute est-' + f.genre },
			el( 'button', { type: 'button', className: 'er-rel-contexte', onClick: function () {
				voir( f );
			}, title: M.voir },
				c.avant, el( 'mark', null, c.mot ), c.apres ),
			el( 'p', { className: 'er-rel-message' }, f.court || f.message ),
			f.propositions.length ? el( 'div', { className: 'er-rel-propositions' }, f.propositions.slice( 0, 3 ).map( function ( p, i ) {
				return el( C.Button, { key: i, variant: 'secondary', size: 'compact', onClick: function () {
					corriger( f, p );
				} }, p );
			} ) ) : null,
			el( 'div', { className: 'er-rel-liens' },
				el( C.Button, { variant: 'link', onClick: function () {
					ignorer( f );
				} }, M.ignorer ),
				'orthographe' === f.genre ? el( C.Button, { variant: 'link', onClick: function () {
					auDictionnaire( f );
				} }, M.dictionnaire ) : null ) );
	}

	function Panneau() {
		var e = useEtat();
		var groupes = GENRES.map( function ( g ) {
			return [ g, e.fautes.filter( function ( f ) {
				return f.genre === g;
			} ) ];
		} ).filter( function ( g ) {
			return g[ 1 ].length;
		} );
		var etatMot = '';
		if ( e.relu && ! e.enCours ) {
			etatMot = M.relu.replace( '%s', heure( e.relu ) ) + ( e.fautes.length ? '' : ' · ' + M.aucune );
		}
		return el( 'div', { className: 'er-rel' },
			el( 'div', { className: 'er-rel-tete' },
				el( C.Button, { variant: 'primary', onClick: function () {
					relire( null );
				}, disabled: e.enCours, isBusy: e.enCours }, e.enCours ? M.enCours : M.relire ),
				etatMot ? el( 'p', { className: 'er-rel-etat' }, etatMot ) : null,
				e.attente && ! e.enCours ? el( 'p', { className: 'er-rel-etat' }, M.modifie ) : null ),
			e.erreur ? el( C.Notice, { status: 'error', isDismissible: false }, e.erreur ) : null,
			groupes.map( function ( g ) {
				return el( 'section', { key: g[ 0 ], className: 'er-rel-groupe' },
					el( 'h3', { className: 'er-rel-genre est-' + g[ 0 ] }, el( 'span', null, M[ g[ 0 ] ] ), el( 'span', { className: 'er-rel-nombre' }, g[ 1 ].length ) ),
					g[ 1 ].map( function ( f ) {
						return el( Faute, { key: f.id, faute: f } );
					} ) );
			} ),
			el( 'p', { className: 'er-rel-source' }, 'grammalecte' === e.moteur ? M.sourceLocal : M.source ) );
	}

	/* Le bouton du panneau, avec le nombre de fautes (J3) ------------------------------------------------------- */

	function Icone() {
		var n = useEtat().fautes.length;
		return el( 'span', { className: 'er-rel-icone' },
			el( C.Dashicon, { icon: 'editor-spellcheck' } ),
			n ? el( 'span', { className: 'er-rel-compte', 'aria-label': n + ' ' + M.fautes }, n > 99 ? '99+' : n ) : null );
	}

	/* La bulle d'une faute, dans le texte : on clique sur le souligné (J3) ------------------------------------- */

	var bulle = { id: '', ancre: null };
	var ecouteursBulle = new Set();
	function montrerBulle( id, ancre ) {
		bulle = { id: id, ancre: ancre };
		ecouteursBulle.forEach( function ( f ) {
			f();
		} );
	}
	function useBulle() {
		return wp.element.useSyncExternalStore( function ( f ) {
			ecouteursBulle.add( f );
			return function () {
				ecouteursBulle.delete( f );
			};
		}, function () {
			return bulle;
		} );
	}
	// Les soulignés sont des <mark id="annotation-text-…"> dans la page qu'on écrit (souvent un iframe) : un clic sur
	// l'un d'eux ouvre sa bulle.
	var documents = new WeakSet();
	function ecouter( doc ) {
		if ( ! doc || documents.has( doc ) ) {
			return;
		}
		documents.add( doc );
		doc.addEventListener( 'click', function ( e ) {
			var marque = e.target && e.target.closest ? e.target.closest( 'mark.annotation-text[id^="annotation-text-er-relecture-"]' ) : null;
			if ( marque ) {
				montrerBulle( marque.id.replace( 'annotation-text-', '' ), marque );
			} else if ( bulle.id ) {
				montrerBulle( '', null );
			}
		} );
	}
	window.setInterval( function () {
		var cadre = document.querySelector( 'iframe[name="editor-canvas"]' );
		ecouter( cadre ? cadre.contentDocument : document );
	}, 1000 );

	function Bulle() {
		var e = useEtat();
		var b = useBulle();
		if ( ! b.id || ! b.ancre || ! b.ancre.isConnected ) {
			return null;
		}
		var f = e.fautes.filter( function ( x ) {
			return x.id === b.id;
		} )[ 0 ];
		if ( ! f ) {
			return null;
		}
		var fermer = function () {
			montrerBulle( '', null );
		};
		return el( C.Popover, {
			anchor: b.ancre,
			placement: 'bottom-start',
			offset: 8,
			focusOnMount: false,
			className: 'er-rel-bulle est-' + f.genre,
			onClose: fermer
		},
			el( 'div', { className: 'er-rel-bulle-corps' },
				el( 'p', { className: 'er-rel-bulle-genre' }, M[ f.genre ] ),
				el( 'p', { className: 'er-rel-bulle-message' }, f.court || f.message ),
				f.propositions.length ? el( 'div', { className: 'er-rel-propositions' }, f.propositions.slice( 0, 3 ).map( function ( p, i ) {
					return el( C.Button, { key: i, variant: 'secondary', onClick: function () {
						fermer();
						corriger( f, p );
					} }, p );
				} ) ) : null,
				el( 'div', { className: 'er-rel-liens' },
					el( C.Button, { variant: 'link', onClick: function () {
						fermer();
						ignorer( f );
					} }, M.ignorer ),
					'orthographe' === f.genre ? el( C.Button, { variant: 'link', onClick: function () {
						fermer();
						auDictionnaire( f );
					} }, M.dictionnaire ) : null ) ) );
	}

	// Ce que le panneau « Relire » du journal lit des fautes (assets/js/journal-editeur.js).
	window.erRelectureApi = {
		etat: function () {
			return etat;
		},
		ecouter: function ( f ) {
			ecouteurs.add( f );
			return function () {
				ecouteurs.delete( f );
			};
		},
		relire: function () {
			return relire( null );
		},
		// Les gestes d'une faute, pour la marge « Relecture » du journal.
		corriger: corriger,
		ignorer: ignorer,
		dictionnaire: auDictionnaire,
		voir: voir,
		contexte: function ( f ) {
			var bloc = sel().getBlock( f.bloc );
			return contexte( bloc ? texteDe( bloc ) : f.mot, f.debut, f.fin );
		},
		mots: M
	};

	wp.plugins.registerPlugin( 'er-relecture', {
		icon: 'editor-spellcheck',
		render: function () {
			// Dans l'éditeur du journal, les fautes sont dans la marge « Relecture » (journal-editeur.js) : seule la bulle reste.
			if ( R.journal ) {
				return el( Bulle );
			}
			return el( wp.element.Fragment, null,
				editeur.PluginSidebarMoreMenuItem ? el( editeur.PluginSidebarMoreMenuItem, { target: 'er-relecture', icon: 'editor-spellcheck' }, M.titre ) : null,
				el( editeur.PluginSidebar, { name: 'er-relecture', title: M.titre, icon: el( Icone ) }, el( Panneau ) ),
				el( Bulle ) );
		}
	} );
}( window.wp ) );
