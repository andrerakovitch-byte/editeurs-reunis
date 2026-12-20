<?php
/**
 * La page de connexion de Berdiaev, A « La scène » (20 déc. 2026, retouchée par André dans Figma) : une bande de
 * pervenche en haut, une boîte blanche au milieu (« Se connecter », les deux champs sans libellés, « Se souvenir de
 * moi » et « Mot de passe oublié ? », le bouton), BerdIAev debout derrière elle, à droite ; au-dessus de la boîte, le
 * nom ; dessous, les langues (« fr · ru ») et « Aller sur le site → ».
 *
 * L'animation, « 3 · La lueur » avec « la lumière qui passe » (André, 20 déc.) : à l'arrivée, une lueur parcourt le nom
 * lettre après lettre et s'attarde en halo sur l'« IA » ; ensuite, de loin en loin, un souffle de halo sur l'IA. Un mot
 * de passe faux : rien ne tremble ; le cadre du champ rougit, la phrase paraît dessous, BerdIAev penche à peine la tête.
 * En se connectant, le halo respire sur l'IA le temps de vérifier ; puis, là où le navigateur sait le faire (transition
 * entre deux pages), la bande devient la scène de l'accueil et la boîte, la grande boîte de recherche, et BerdIAev fait
 * de nouveau son entrée (accueil.php).
 *
 * L'image de BerdIAev n'est pas dans le dépôt : c'est berdiaev-en-pied, dans la médiathèque (er_ia_images()). Sans
 * elle, la page reste sans personnage. La fenêtre de reconnexion (interim-login) garde la page de WordPress.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * L'action en cours sur wp-login.php (« login », « lostpassword », « rp »…).
 *
 * @return string
 */
function er_connexion_action() {
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification
	return '' === $action ? 'login' : $action;
}

/**
 * La fenêtre de reconnexion, qui garde la page de WordPress ?
 *
 * @return bool
 */
function er_connexion_reconnexion() {
	return isset( $_REQUEST['interim-login'] ); // phpcs:ignore WordPress.Security.NonceVerification
}

add_action(
	'login_enqueue_scripts',
	function () {
		wp_enqueue_style( 'er-connexion', plugins_url( 'assets/css/connexion.css', dirname( __DIR__ ) ), array( 'login' ), er_bo_version( 'assets/css/connexion.css' ) );
		if ( function_exists( 'er_bo_caracteres' ) ) {
			wp_add_inline_style( 'er-connexion', er_bo_caracteres() );
		}
		if ( er_connexion_reconnexion() ) {
			return;
		}
		wp_enqueue_script( 'er-connexion', plugins_url( 'assets/js/connexion.js', dirname( __DIR__ ) ), array(), er_bo_version( 'assets/js/connexion.js' ), true );
		wp_localize_script(
			'er-connexion',
			'erConnexion',
			array(
				'adresse' => __( 'Adresse e-mail', 'er-librairie' ),
				'mdp'     => __( 'Mot de passe', 'er-librairie' ),
			)
		);
	}
);

/**
 * Le nom, lettre par lettre (la lueur passe sur chacune, à son rang --i), l'« IA » à part.
 *
 * @return string Du HTML.
 */
function er_connexion_nom_html() {
	$html = '';
	foreach ( array( 'B', 'e', 'r', 'd', 'I', 'A', 'e', 'v' ) as $i => $lettre ) {
		$span = '<span class="er-connexion-l" style="--i:' . (int) $i . '">' . esc_html( $lettre ) . '</span>';
		if ( 4 === $i ) {
			$html .= '<span class="er-connexion-ia">';
		}
		$html .= $span;
		if ( 5 === $i ) {
			$html .= '</span>';
		}
	}
	return '<span class="er-connexion-nom" aria-hidden="true">' . $html . '</span>';
}

/**
 * Les langues, en deux lettres (« fr · ru ») : la langue de la page, puis des liens (wp-login.php retient la langue
 * choisie par ?wp_lang=). Rien s'il n'y en a qu'une.
 *
 * @return string Du HTML.
 */
function er_connexion_langues_html() {
	$langues = er_connexion_langues();
	if ( count( $langues ) < 2 ) {
		return '';
	}
	$ici  = determine_locale();
	$mots = array();
	foreach ( $langues as $code => $nom ) {
		$court  = substr( $code, 0, 2 );
		$mots[] = $code === $ici
			? '<span aria-current="true" title="' . esc_attr( $nom ) . '">' . esc_html( $court ) . '</span>'
			: '<a href="' . esc_url( add_query_arg( 'wp_lang', $code, wp_login_url() ) ) . '" lang="' . esc_attr( $court ) . '" title="' . esc_attr( $nom ) . '">' . esc_html( $court ) . '</a>';
	}
	return '<span class="er-connexion-langues">' . implode( '<span class="er-connexion-point" aria-hidden="true">·</span>', $mots ) . '</span>';
}

// Avant la boîte : la bande, le nom et les langues, BerdIAev.
add_action(
	'login_header',
	function () {
		if ( er_connexion_reconnexion() ) {
			return;
		}
		$images  = function_exists( 'er_ia_images' ) ? er_ia_images() : array();
		$en_pied = (string) ( $images['en_pied'] ?? '' );
		echo '<div class="er-connexion-bande" aria-hidden="true"></div>'
			. '<div class="er-connexion-tete">' . er_connexion_nom_html() . '</div>' // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans cette fonction.
			. ( '' !== $en_pied ? '<img class="er-connexion-perso" src="' . esc_url( $en_pied ) . '" alt="" decoding="async">' : '' );
	}
);
// Le titre de WordPress (son logo) devient le nom de l'outil, pour les lecteurs d'écran ; on le cache à l'œil.
add_filter( 'login_headerurl', fn() => home_url( '/' ) );
add_filter( 'login_headertext', fn() => function_exists( 'er_ia_nom' ) ? er_ia_nom() : 'BerdIAev' );

// Le titre de la boîte, selon ce qu'on y fait.
add_filter(
	'login_message',
	function ( $message ) {
		if ( er_connexion_reconnexion() ) {
			return $message;
		}
		$titres = array(
			'login'            => __( 'Se connecter', 'er-librairie' ),
			'lostpassword'     => __( 'Mot de passe oublié', 'er-librairie' ),
			'retrievepassword' => __( 'Mot de passe oublié', 'er-librairie' ),
			'rp'               => __( 'Nouveau mot de passe', 'er-librairie' ),
			'resetpass'        => __( 'Nouveau mot de passe', 'er-librairie' ),
		);
		$action = er_connexion_action();
		return isset( $titres[ $action ] ) ? '<h2 class="er-connexion-titre">' . esc_html( $titres[ $action ] ) . '</h2>' . $message : $message;
	}
);

// Les erreurs, en une phrase courte, sous le champ en cause (connexion.js l'y place ; le champ rougit, connexion.css).
add_filter(
	'wp_login_errors',
	function ( $erreurs ) {
		if ( ! is_wp_error( $erreurs ) || er_connexion_reconnexion() ) {
			return $erreurs;
		}
		$mots = array(
			'incorrect_password' => array( 'user_pass', __( 'Ce mot de passe ne va pas.', 'er-librairie' ) ),
			'empty_password'     => array( 'user_pass', __( 'Il manque le mot de passe.', 'er-librairie' ) ),
			'invalid_username'   => array( 'user_login', __( 'Personne ne se connecte sous ce nom.', 'er-librairie' ) ),
			'invalid_email'      => array( 'user_login', __( 'Personne ne se connecte avec cette adresse.', 'er-librairie' ) ),
			'empty_username'     => array( 'user_login', __( 'Il manque l’adresse e-mail.', 'er-librairie' ) ),
		);
		foreach ( $mots as $code => list( $champ, $texte ) ) {
			if ( in_array( $code, $erreurs->get_error_codes(), true ) ) {
				$erreurs->remove( $code );
				$erreurs->add( $code, '<span data-champ="' . esc_attr( $champ ) . '">' . esc_html( $texte ) . '</span>' );
			}
		}
		return $erreurs;
	}
);
// Rien ne tremble (la boîte de WordPress secoue le formulaire) ; pas de bulle d'aide à côté de « Se souvenir de moi ».
add_filter( 'shake_error_codes', '__return_empty_array' );
add_filter( 'login_remember_me_help_text', '__return_empty_string' );

// Sous la boîte : les langues à gauche (« fr · ru » tombait sur les cheveux de BerdIAev, au-dessus), « Aller sur le
// site → » à droite.
add_filter(
	'login_site_html_link',
	fn() => er_connexion_langues_html() . '<a class="er-connexion-site" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Aller sur le site →', 'er-librairie' ) . '</a>'
);

// Les mots de la boîte, sur cette page seulement : « Se souvenir de moi », « Adresse e-mail ou identifiant » (caché à
// l'œil, lu par les lecteurs d'écran).
add_filter(
	'gettext',
	function ( $traduction, $texte, $domaine ) {
		// On ne traduit qu'au besoin, et jamais depuis soi-même : une traduction chargée trop tôt fait écrire un
		// avertissement, traduit à son tour, qui repasserait ici sans fin (la page ne répondait plus).
		static $dedans = false;
		if ( $dedans || 'default' !== $domaine || ! in_array( $texte, array( 'Remember Me', 'Username or Email Address' ), true )
			|| ! isset( $GLOBALS['pagenow'] ) || 'wp-login.php' !== $GLOBALS['pagenow'] ) {
			return $traduction;
		}
		$dedans     = true;
		$traduction = 'Remember Me' === $texte ? __( 'Se souvenir de moi', 'er-librairie' ) : __( 'Adresse e-mail ou identifiant', 'er-librairie' );
		$dedans     = false;
		return $traduction;
	},
	10,
	3
);

// Les langues sont au-dessus de la boîte : pas de liste déroulante.
add_filter( 'login_display_language_dropdown', '__return_false' );

/**
 * Les langues du back-office installées sur le site, dans leur propre langue : le français et le russe (A, « fr · ru »).
 *
 * @return array<string, string> Code de la langue => son nom.
 */
function er_connexion_langues() {
	$noms       = array( 'fr_FR' => 'Français', 'ru_RU' => 'Русский' );
	$installees = array_merge( array( 'fr_FR' ), get_available_languages() );
	return array_intersect_key( $noms, array_flip( $installees ) );
}

// « Mot de passe oublié ? » sur la ligne de « Se souvenir de moi », à droite.
add_action(
	'login_form',
	function () {
		if ( er_connexion_reconnexion() ) {
			return;
		}
		echo '<p class="er-connexion-oubli"><a href="' . esc_url( wp_lostpassword_url() ) . '">' . esc_html__( 'Mot de passe oublié ?', 'er-librairie' ) . '</a></p>';
	}
);
