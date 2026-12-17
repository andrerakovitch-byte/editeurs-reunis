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
		wp_enqueue_style( 'er-connexion', plugins_url( 'assets/css/connexion.css', dirname( __DIR__ ) ), array( 'login' ), '1.0.0' );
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
		$style  = $dessin ? ' style="--er-dessin: url(\'' . esc_url( $dessin ) . '\')"' : '';
		echo '<div class="er-connexion-logo" aria-hidden="true">'
			. ( $dessin ? '<span class="er-connexion-dessin"' . $style . '></span>' : '' )
			. esc_html_x( 'Centre Soljenitsyne', 'logo en Garamond', 'er-librairie' ) . '</div>';
	}
);
add_filter( 'login_headerurl', fn() => home_url( '/' ) );
add_filter( 'login_headertext', fn() => get_bloginfo( 'name' ) );

// « Se souvenir de moi » : « Rester connecté », sur cette page seulement.
add_filter(
	'gettext',
	function ( $traduction, $texte, $domaine ) {
		if ( 'default' === $domaine && 'Remember Me' === $texte && isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
			return __( 'Rester connecté', 'er-librairie' );
		}
		return $traduction;
	},
	10,
	3
);
