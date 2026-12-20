/**
 * La page de connexion de Berdiaev (connexion.php) : ce qu'on écrit dans chaque champ, dit dedans ; l'erreur sous le
 * champ en cause ; « Se connecter → » ; et, en se connectant, le halo qui respire sur l'IA le temps de vérifier
 * (connexion.css). L'entrée de BerdIAev sur l'accueil se jouera de nouveau (elle n'a lieu qu'une fois par session).
 */
( function () {
	'use strict';

	var mots = window.erConnexion || {};
	var champ = document.getElementById( 'user_login' );
	var mdp = document.getElementById( 'user_pass' );
	if ( champ && mots.adresse && ! champ.placeholder ) {
		champ.placeholder = mots.adresse;
	}
	if ( mdp && mots.mdp && ! mdp.placeholder ) {
		mdp.placeholder = mots.mdp;
	}

	var formulaire = document.getElementById( 'loginform' );
	if ( ! formulaire ) {
		return;
	}

	// Le message (une erreur, « Vous êtes déconnecté ») sous le mot de passe, comme sur la maquette.
	var mur = formulaire.querySelector( '.user-pass-wrap' );
	if ( mur ) {
		var apres = mur;
		document.querySelectorAll( '#login > #login_error, #login > .notice.message' ).forEach( function ( message ) {
			apres.after( message );
			apres = message;
		} );
	}

	var bouton = document.getElementById( 'wp-submit' );
	if ( bouton && bouton.value && bouton.value.indexOf( '→' ) < 0 ) {
		bouton.value = bouton.value + '  →';
	}

	formulaire.addEventListener( 'submit', function () {
		document.body.classList.add( 'er-attend' );
		try {
			window.sessionStorage.removeItem( 'er-entree' );
		} catch ( e ) {
			// Sans sessionStorage, l'accueil n'a pas d'entrée : rien à faire.
		}
	} );
}() );
