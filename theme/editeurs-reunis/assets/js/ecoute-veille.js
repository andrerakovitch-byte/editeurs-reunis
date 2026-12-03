/**
 * La veille de l'écoute (inc/ecoute.php l'écrit en ligne, tout en haut de la page, avant les autres scripts).
 *
 * Quand la barre d'écoute change de page sans la recharger (assets/js/ecoute.js), elle relance les scripts de la
 * maison sur le contenu neuf. Ceux-ci posent des écouteurs sur la fenêtre, le document et les requêtes média, des
 * minuteries, des observateurs du corps de page : relancés tels quels, ils s'empileraient (un menu qui s'ouvre et se referme dans le
 * même clic). La veille note ce que posent les scripts de la maison, et ce que posent ensuite leurs propres rappels ;
 * erEcVeille.vider() défait le tout, juste avant la relance. Les scripts d'ailleurs (jQuery, WooCommerce) ne sont
 * pas touchés.
 */
( function () {
	'use strict';
	if ( window.erEcVeille || ! window.EventTarget || ! window.WeakMap ) {
		return;
	}
	var MAISON = /\/wp-content\/(themes\/editeurs-reunis|plugins\/er-)/;
	var attendre = window.setTimeout;
	var proto = window.EventTarget.prototype;
	var ajouter = proto.addEventListener;
	var retirer = proto.removeEventListener;
	var notes = [];
	var observateurs = [];
	var enveloppes = new WeakMap();
	var courant = null;
	var generation = 0;

	// Le script de la maison qui s'exécute, ou dont un rappel s'exécute ; sinon rien.
	function proprietaire() {
		if ( courant ) {
			return courant;
		}
		var s = document.currentScript;
		var src = s && s.src;
		return src && MAISON.test( src ) && ! /\/assets\/js\/ecoute\.js/.test( src ) ? src : null;
	}
	function global( cible ) {
		return cible === window || cible === document || cible === document.documentElement || cible === document.body || !! window.MediaQueryList && cible instanceof window.MediaQueryList;
	}
	function sous( p, gen, f ) {
		return function () {
			if ( gen !== generation ) {
				return undefined;
			}
			var avant = courant;
			courant = p;
			try {
				return f.apply( this, arguments );
			} finally {
				courant = avant;
			}
		};
	}

	proto.addEventListener = function ( type, fn, opts ) {
		var p = fn && global( this ) ? proprietaire() : null;
		if ( ! p ) {
			return ajouter.call( this, type, fn, opts );
		}
		var f = 'function' === typeof fn ? fn : function ( e ) {
			return fn.handleEvent( e );
		};
		var w = enveloppes.get( fn );
		if ( ! w ) {
			w = sous( p, generation, f );
			enveloppes.set( fn, w );
		}
		notes.push( [ this, type, w, opts ] );
		ajouter.call( this, type, w, opts );
		// Relancé après coup, un script qui attend le chargement de la page l'attendrait pour rien : on le prévient.
		var cible = this;
		if ( 'complete' === document.readyState && ( ( 'load' === type || 'pageshow' === type ) && cible === window || 'DOMContentLoaded' === type && ( cible === document || cible === window ) ) ) {
			attendre( function () {
				w.call( cible, new window.Event( type ) );
			}, 0 );
		}
	};
	proto.removeEventListener = function ( type, fn, opts ) {
		var w = fn && enveloppes.get( fn );
		if ( w ) {
			retirer.call( this, type, w, opts );
		}
		return retirer.call( this, type, fn, opts );
	};

	// Les minuteries et les images d'animation : celles d'avant la relance s'éteignent d'elles-mêmes.
	[ 'setTimeout', 'setInterval', 'requestAnimationFrame' ].forEach( function ( nom ) {
		var origine = window[ nom ];
		if ( ! origine ) {
			return;
		}
		window[ nom ] = function ( fn ) {
			var p = 'function' === typeof fn ? proprietaire() : null;
			var args = Array.prototype.slice.call( arguments );
			if ( p ) {
				var gen = generation;
				var f = sous( p, gen, fn );
				var id;
				args[ 0 ] = function () {
					if ( gen !== generation && 'setInterval' === nom ) {
						window.clearInterval( id );
						return undefined;
					}
					return f.apply( this, arguments );
				};
				id = origine.apply( window, args );
				return id;
			}
			return origine.apply( window, args );
		};
	} );

	// Les observateurs du corps de page, qui lui survit.
	if ( window.MutationObserver ) {
		var observer = window.MutationObserver.prototype.observe;
		window.MutationObserver.prototype.observe = function ( cible ) {
			if ( global( cible ) && proprietaire() ) {
				observateurs.push( this );
			}
			return observer.apply( this, arguments );
		};
	}

	window.erEcVeille = {
		vider: function () {
			generation++;
			notes.forEach( function ( n ) {
				retirer.call( n[ 0 ], n[ 1 ], n[ 2 ], n[ 3 ] );
			} );
			observateurs.forEach( function ( o ) {
				o.disconnect();
			} );
			notes = [];
			observateurs = [];
			enveloppes = new WeakMap();
		}
	};
}() );
