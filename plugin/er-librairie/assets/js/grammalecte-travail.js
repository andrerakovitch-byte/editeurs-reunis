/**
 * Le correcteur Grammalecte dans un worker (assets/grammalecte, GPL 3) : il charge ses règles et son dictionnaire une
 * fois, puis relit des morceaux de texte (un par bloc de l'éditeur) et rend leurs fautes, avec leur genre
 * (orthographe, grammaire, typographie, style) et ce qu'il propose à la place. Rien ne sort du navigateur.
 *
 * Messages reçus : { commande: 'init', base, mots, options } puis { commande: 'verifier', id, segments: [ { id, texte } ] }.
 * Messages rendus : { commande: 'pret' }, { commande: 'erreur', message }, { commande: 'resultat', id, fautes }.
 */
/* global importScripts, gc_engine, conj, phonet, mfsp, thesaurus, helpers */
( function () {
	'use strict';

	var FICHIERS = [
		'graphspell/helpers.js', 'graphspell/str_transform.js', 'graphspell/char_player.js', 'graphspell/lexgraph_fr.js',
		'graphspell/ibdawg.js', 'graphspell/spellchecker.js', 'text.js', 'graphspell/tokenizer.js', 'fr/conj.js', 'fr/mfsp.js',
		'fr/phonet.js', 'fr/thesaurus.js', 'fr/cregex.js', 'fr/gc_options.js', 'fr/gc_functions.js', 'fr/gc_rules.js',
		'fr/gc_rules_graph.js', 'fr/gc_engine.js'
	];

	// Les options de Grammalecte, rangées par genre (son menu : typographie ; noms et verbes ; style).
	var GENRES = {
		typo: 'typographie', apos: 'typographie', eepi: 'typographie', esp: 'typographie', tab: 'typographie',
		nbsp: 'typographie', maj: 'typographie', minis: 'typographie', virg: 'typographie', poncfin: 'typographie',
		tu: 'typographie', num: 'typographie', unit: 'typographie', nf: 'typographie', liga: 'typographie',
		mapos: 'typographie', chim: 'typographie', ocr: 'typographie',
		bs: 'style', pleo: 'style', eleu: 'style', neg: 'style', redon1: 'style', redon2: 'style'
	};

	var correcteur = null;
	var mots = {};

	function propositionsOrtho( mot ) {
		var it = correcteur.suggest( mot );
		var r = it.next();
		while ( ! r.done ) {
			if ( r.value && r.value.length ) {
				return r.value.slice( 0, 5 );
			}
			r = it.next();
		}
		return [];
	}

	function relire( segments ) {
		var fautes = [];
		segments.forEach( function ( s ) {
			var t = String( s.texte || '' );
			if ( ! t.trim() ) {
				return;
			}
			( gc_engine.parse( t, 'FR', false, null, false ) || [] ).forEach( function ( g ) {
				fautes.push( {
					segment: s.id,
					debut: g.nStart,
					fin: g.nEnd,
					message: String( g.sMessage || '' ),
					propositions: ( g.aSuggestions || [] ).slice( 0, 5 ),
					genre: GENRES[ g.sType ] || 'grammaire',
					regle: String( g.sRuleId || g.sType || '' )
				} );
			} );
			( correcteur.parseParagraph( t ) || [] ).forEach( function ( o ) {
				fautes.push( {
					segment: s.id,
					debut: o.nStart,
					fin: o.nEnd,
					message: mots.inconnu || '',
					propositions: propositionsOrtho( o.sValue ),
					genre: 'orthographe',
					regle: 'ORTHOGRAPHE'
				} );
			} );
		} );
		return fautes;
	}

	self.onmessage = function ( e ) {
		var d = e.data || {};
		if ( 'init' === d.commande ) {
			try {
				var base = String( d.base );
				mots = d.mots || {};
				importScripts.apply( null, FICHIERS.map( function ( f ) {
					return base + f;
				} ) );
				conj.init( helpers.loadFile( base + 'fr/conj_data.json' ) );
				phonet.init( helpers.loadFile( base + 'fr/phonet_data.json' ) );
				mfsp.init( helpers.loadFile( base + 'fr/mfsp_data.json' ) );
				thesaurus.init( helpers.loadFile( base + 'fr/thesaurus1_data.json' ), helpers.loadFile( base + 'fr/thesaurus2_data.json' ) );
				gc_engine.load( 'JavaScript', 'aHSL', base + 'graphspell/_dictionaries' );
				if ( d.options ) {
					gc_engine.setOptions( new Map( Object.keys( d.options ).map( function ( k ) {
						return [ k, !! d.options[ k ] ];
					} ) ) );
				}
				correcteur = gc_engine.getSpellChecker();
				self.postMessage( { commande: 'pret' } );
			} catch ( err ) {
				self.postMessage( { commande: 'erreur', message: String( ( err && err.message ) || err ) } );
			}
			return;
		}
		if ( 'verifier' === d.commande ) {
			try {
				self.postMessage( { commande: 'resultat', id: d.id, fautes: relire( d.segments || [] ) } );
			} catch ( err ) {
				self.postMessage( { commande: 'resultat', id: d.id, fautes: [], erreur: String( ( err && err.message ) || err ) } );
			}
		}
	};
}() );
