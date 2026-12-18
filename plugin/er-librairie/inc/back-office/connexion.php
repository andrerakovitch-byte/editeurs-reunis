<?php
/**
 * La page de connexion (17 déc. 2026, planche « Connexion 2 · le logo à pleine largeur ») : sur l'encre, le logo tel
 * qu'il est défini (le dessin calé sur le C, puis « Centre Soljenitsyne » en EB Garamond, sur une ligne, comme dans
 * l'en-tête du site et sur les publications), à toute la largeur ; en bas, sur une ligne, les deux champs et
 * « Se connecter → ». Sur l'encre, le trait du dessin est le papier : l'image sert de masque.
 *
 * L'image n'est pas dans le dépôt : c'est centre-soljenitsyne-dessin, dans la médiathèque (le thème la trouve, voir
 * er_logo_image() dans inc/logo.php du thème). Sans elle, le nom reste seul.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * L'adresse du dessin du logo, ou une chaîne vide.
 */
function er_connexion_dessin() {
	if ( ! function_exists( 'er_logo_image' ) ) {
		return '';
	}
	list( $id ) = er_logo_image( array( 'centre-soljenitsyne-dessin' => false ), 'er_logo_dessin' );
	return $id ? (string) wp_get_attachment_image_url( $id, 'medium' ) : '';
}

add_action(
	'login_enqueue_scripts',
	function () {
		wp_enqueue_style( 'er-connexion', plugins_url( 'assets/css/connexion.css', dirname( __DIR__ ) ), array( 'login' ), er_bo_version( 'assets/css/connexion.css' ) );
		if ( function_exists( 'er_bo_caracteres' ) ) {
			wp_add_inline_style( 'er-connexion', er_bo_caracteres() );
		}
	}
);

// Le logo, avant le formulaire ; le titre de WordPress (son logo) devient le nom du site, pour les lecteurs d'écran.
add_action(
	'login_header',
	function () {
		$dessin = er_connexion_dessin();
		echo '<div class="er-connexion-logo" aria-hidden="true">'
			. ( $dessin ? '<span class="er-connexion-dessin" style="' . esc_attr( "--er-dessin: url('" . esc_url( $dessin ) . "')" ) . '"></span>' : '' )
			. esc_html_x( 'Centre Soljenitsyne', 'logo en Garamond', 'er-librairie' ) . '</div>';
	}
);
add_filter( 'login_headerurl', fn() => home_url( '/' ) );
add_filter( 'login_headertext', fn() => get_bloginfo( 'name' ) );

// Les mots de la planche, sur cette page seulement : « Rester connecté », « Adresse e-mail ou identifiant ».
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
		$traduction = 'Remember Me' === $texte ? __( 'Rester connecté', 'er-librairie' ) : __( 'Adresse e-mail ou identifiant', 'er-librairie' );
		$dedans     = false;
		return $traduction;
	},
	10,
	3
);

// Les langues : en mots, en bas à droite, à côté de « Mot de passe oublié ? » (la liste déroulante de WordPress est
// remplacée ; wp-login.php retient la langue choisie par ?wp_lang=).
add_filter( 'login_display_language_dropdown', '__return_false' );

/**
 * Les langues du back-office installées sur le site, dans leur propre langue.
 *
 * @return array<string, string> Code de la langue => son nom.
 */
function er_connexion_langues() {
	$noms    = array( 'fr_FR' => 'Français', 'ru_RU' => 'Русский', 'en_GB' => 'English', 'en_US' => 'English' );
	$langues = array();
	$installees = array_merge( array( 'fr_FR', 'en_US' ), get_available_languages() );
	foreach ( array_keys( $noms ) as $code ) { // L'ordre de la planche : français, russe, anglais.
		if ( in_array( $code, $installees, true ) && ! in_array( $noms[ $code ], $langues, true ) ) {
			$langues[ $code ] = $noms[ $code ];
		}
	}
	return $langues;
}

add_action(
	'login_footer',
	function () {
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification
		$lien   = 'login' === $action
			? '<a class="er-connexion-oubli" href="' . esc_url( wp_lostpassword_url() ) . '">' . esc_html__( 'Mot de passe oublié ?', 'er-librairie' ) . '</a>'
			: '<a class="er-connexion-oubli" href="' . esc_url( wp_login_url() ) . '">' . esc_html__( 'Revenir à la connexion', 'er-librairie' ) . '</a>';
		$ici    = determine_locale();
		$mots   = array();
		foreach ( er_connexion_langues() as $code => $nom ) {
			$mots[] = $code === $ici
				? '<span aria-current="true">' . esc_html( $nom ) . '</span>'
				: '<a href="' . esc_url( add_query_arg( 'wp_lang', $code, wp_login_url() ) ) . '" lang="' . esc_attr( substr( $code, 0, 2 ) ) . '">' . esc_html( $nom ) . '</a>';
		}
		echo '<div class="er-connexion-pied">' . $lien . ( count( $mots ) > 1 ? '<span class="er-connexion-langues">' . implode( ' · ', $mots ) . '</span>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
