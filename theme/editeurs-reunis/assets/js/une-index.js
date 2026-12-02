/**
 * L'index de l'accueil (patterns/une-index.php, inc/index.php) : la colonne de droite montre la ligne en cours.
 *
 * La ligne en cours est celle qui passe sous le repère, aux trois dixièmes de l'écran sous l'en-tête, pendant qu'on
 * fait défiler la page ; la souris, ou le clavier, la choisit aussi. La colonne reste accrochée sous l'en-tête
 * (position: sticky) : ce script l'accroche au bas de l'en-tête tel qu'il est et lui donne toute la hauteur sous
 * l'en-tête, pour que sa bande (le prix, le bouton) soit au bas de l'écran une fois accrochée ; avant, le bas de
 * l'écran la coupe. Au téléphone, la colonne est cachée et les titres restent noirs.
 *
 * Il accroche aussi le titre courant (le nom du temps de chaque rubrique, T4, 2 déc. 2026) au bas de l'en-tête, sur
 * l'ordinateur comme au téléphone, et lui donne son ombre une fois accroché.
 */
( function () {
	'use strict';

	var index = document.querySelector( '.er-index' );
	if ( ! index ) {
		return;
	}
	var colonne = index.querySelector( '.er-index-image' );
	var lignes = Array.prototype.slice.call( index.querySelectorAll( '.er-index-ligne' ) );
	var titres = Array.prototype.slice.call( index.querySelectorAll( '.er-index-rubrique-titre' ) );
	var panneaux = Array.prototype.slice.call( index.querySelectorAll( '.er-index-panneau' ) );
	if ( ! colonne || ! lignes.length || lignes.length !== panneaux.length ) {
		return;
	}
	var entete = document.querySelector( 'header.er-haut' );
	var actif = 0;
	var attente = false;

	function enService() {
		return colonne.offsetWidth > 0;
	}

	function montrer( i ) {
		if ( i === actif ) {
			return;
		}
		lignes[ actif ].classList.remove( 'est-actif' );
		panneaux[ actif ].classList.remove( 'est-actif' );
		actif = i;
		lignes[ actif ].classList.add( 'est-actif' );
		panneaux[ actif ].classList.add( 'est-actif' );
	}

	// Le haut de la colonne quand elle est accrochée : le bas de l'en-tête, tel qu'il est à l'écran.
	function accroche() {
		if ( entete ) {
			return Math.max( 0, Math.round( entete.getBoundingClientRect().bottom ) );
		}
		return parseFloat( window.getComputedStyle( colonne ).top ) || 0;
	}

	function suivre() {
		attente = false;
		var haut = accroche();
		index.style.setProperty( '--er-index-haut', haut + 'px' );
		titres.forEach( function ( titre ) {
			var r = titre.getBoundingClientRect();
			titre.classList.toggle( 'est-colle', r.top <= haut + 1 && r.bottom > haut );
		} );
		var pilote = enService();
		index.classList.toggle( 'est-pilote', pilote );
		if ( ! pilote ) {
			return;
		}
		colonne.style.top = haut + 'px';
		// Toujours toute la hauteur sous l'en-tête, même avant d'être accrochée : l'image n'est pas réduite pour tenir
		// sous la phrase, c'est le bas de l'écran qui la coupe (Y3b, 26 nov.).
		colonne.style.setProperty( '--er-index-h', Math.max( 360, window.innerHeight - haut ) + 'px' );

		var repere = haut + ( window.innerHeight - haut ) * 0.3;
		var choisie = 0;
		for ( var k = 0; k < lignes.length; k++ ) {
			if ( lignes[ k ].getBoundingClientRect().top <= repere ) {
				choisie = k;
			} else {
				break;
			}
		}
		montrer( choisie );
	}

	function planifier() {
		if ( ! attente ) {
			attente = true;
			window.requestAnimationFrame( suivre );
		}
	}

	lignes.forEach( function ( ligne, k ) {
		ligne.addEventListener( 'mousemove', function () {
			if ( enService() ) {
				montrer( k );
			}
		} );
		ligne.addEventListener( 'focusin', function () {
			if ( enService() ) {
				montrer( k );
			}
		} );
	} );
	window.addEventListener( 'scroll', planifier, { passive: true } );
	window.addEventListener( 'resize', planifier );
	if ( document.fonts && document.fonts.ready ) {
		document.fonts.ready.then( planifier );
	}
	suivre();
}() );
