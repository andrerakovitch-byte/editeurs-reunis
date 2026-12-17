<?php
/**
 * L'habillage du back-office : B, « le papier » (17 déc. 2026, planche « Habillage B »). Le menu sur le beige du site,
 * la page en cours marquée d'un trait d'encre ; l'Inter pour tout, l'EB Garamond pour les titres des pages et des
 * livres ; les boutons à l'encre, carrés ; les liens en pervenche foncée. La feuille : assets/css/back-office.css.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les caractères du site, servis par le thème (assets/fonts), pour le back-office et la page de connexion.
 */
function er_bo_caracteres() {
	static $css = null;
	if ( null !== $css ) {
		return $css;
	}
	$css    = '';
	$polices = trailingslashit( get_theme_file_uri( 'assets/fonts' ) );
	// L'Inter : les faces de theme.json, chacune avec ses plages de caractères (latin, latin étendu, cyrillique).
	$familles = function_exists( 'wp_get_global_settings' ) ? (array) wp_get_global_settings( array( 'typography', 'fontFamilies', 'theme' ) ) : array();
	foreach ( $familles as $famille ) {
		foreach ( (array) ( $famille['fontFace'] ?? array() ) as $face ) {
			$src = (string) ( is_array( $face['src'] ) ? reset( $face['src'] ) : $face['src'] );
			if ( 0 !== strpos( $src, 'file:./assets/fonts/' ) ) {
				continue;
			}
			$css .= sprintf(
				"@font-face{font-family:'%s';font-style:%s;font-weight:%s;font-display:swap;src:url('%s') format('woff2');%s}",
				esc_attr( trim( (string) $face['fontFamily'], "'\"" ) ),
				esc_attr( $face['fontStyle'] ?? 'normal' ),
				esc_attr( (string) ( $face['fontWeight'] ?? '400' ) ),
				esc_url( $polices . basename( $src ) ),
				empty( $face['unicodeRange'] ) ? '' : 'unicode-range:' . esc_attr( $face['unicodeRange'] ) . ';'
			);
		}
	}
	// L'EB Garamond : les faces de la feuille du thème (36-titres-garamond.css), leurs adresses rendues absolues.
	$feuille = get_theme_file_path( 'assets/css/36-titres-garamond.css' );
	if ( is_readable( $feuille ) && preg_match_all( '/@font-face\s*\{[^}]*\}/', (string) file_get_contents( $feuille ), $faces ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		$css .= str_replace( 'url("../fonts/', 'url("' . $polices, implode( '', $faces[0] ) );
	}
	return $css;
}

add_action(
	'admin_enqueue_scripts',
	function () {
		wp_enqueue_style( 'er-back-office', plugins_url( 'assets/css/back-office.css', dirname( __DIR__ ) ), array(), '1.0.0' );
		wp_add_inline_style( 'er-back-office', er_bo_caracteres() );
	}
);

// La barre du haut garde l'habillage sur le site aussi (la libraire y passe d'une page à sa fiche).
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_admin_bar_showing() ) {
			wp_enqueue_style( 'er-back-office-barre', plugins_url( 'assets/css/back-office-barre.css', dirname( __DIR__ ) ), array( 'admin-bar' ), '1.0.0' );
		}
	}
);

// Les colonnes de la liste des livres : la référence Wix, la vedette et la date n'aident pas la libraire.
add_filter(
	'manage_edit-product_columns',
	function ( $colonnes ) {
		unset( $colonnes['sku'], $colonnes['featured'], $colonnes['date'] );
		if ( isset( $colonnes['product_cat'] ) ) {
			$colonnes['product_cat'] = __( 'Rayon', 'er-librairie' );
		}
		if ( isset( $colonnes['product_tag'] ) ) {
			$colonnes['product_tag'] = __( 'Mention', 'er-librairie' );
		}
		return $colonnes;
	},
	99
);

// Un seul jeu de couleurs pour tous (celui de WordPress, que la feuille recouvre) : un compte réglé sur « Moderne »
// gardait des bandes bleues. Le choix disparaît de la page du profil.
add_filter( 'get_user_option_admin_color', fn() => 'fresh' );
remove_action( 'admin_color_scheme_picker', 'admin_color_scheme_picker' );

// Le pied du back-office : rien (« Merci de faire de WordPress votre outil de création »).
add_filter( 'admin_footer_text', '__return_empty_string' );
add_filter( 'update_footer', fn( $texte ) => current_user_can( 'update_core' ) ? $texte : '', 99 );
