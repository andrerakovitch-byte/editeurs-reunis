<?php
/**
 * L'habillage du back-office : B, « le papier » (17 déc. 2026, planche « Habillage B »). Le menu sur le beige du site,
 * la page en cours marquée d'un trait d'encre ; l'Inter pour tout, titres compris (André, 19 déc. : seul « Bonjour »
 * de l'accueil reste en Garamond) ; les boutons à l'encre, carrés ; les liens en pervenche foncée. La feuille : assets/css/back-office.css.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * La version d'une feuille ou d'un script de l'extension : la date de son fichier. Avec un numéro fixe, le navigateur
 * et le cache de Kinsta gardaient l'ancienne feuille après un déploiement (18 déc. 2026).
 *
 * @param string $chemin Le chemin dans l'extension (assets/css/back-office.css).
 */
function er_bo_version( $chemin ) {
	$fichier = dirname( __DIR__, 2 ) . '/' . $chemin;
	return is_readable( $fichier ) ? (string) filemtime( $fichier ) : '1';
}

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
		wp_enqueue_style( 'er-back-office', plugins_url( 'assets/css/back-office.css', dirname( __DIR__ ) ), array(), er_bo_version( 'assets/css/back-office.css' ) );
		wp_add_inline_style( 'er-back-office', er_bo_caracteres() );
		if ( is_admin_bar_showing() ) {
			wp_enqueue_style( 'er-barre', plugins_url( 'assets/css/barre.css', dirname( __DIR__ ) ), array( 'admin-bar', 'er-back-office' ), er_bo_version( 'assets/css/barre.css' ) );
		}
		// Le menu par espaces (espaces.php), après la barre : il la colore.
		wp_enqueue_style( 'er-nav', plugins_url( 'assets/css/nav.css', dirname( __DIR__ ) ), is_admin_bar_showing() ? array( 'er-barre' ) : array( 'er-back-office' ), er_bo_version( 'assets/css/nav.css' ) );
	}
);

// La barre du haut, la même sur le site (la libraire y passe d'une page à sa fiche).
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_admin_bar_showing() ) {
			wp_enqueue_style( 'er-barre', plugins_url( 'assets/css/barre.css', dirname( __DIR__ ) ), array( 'admin-bar' ), er_bo_version( 'assets/css/barre.css' ) );
		}
	}
);

// La liste des livres, comme sur la planche « Habillage B » (17 et 18 déc. 2026) : la couverture, le livre (le titre en
// Garamond italique, l'auteur dessous), le prix, le stock, le rayon, la mention ; rien d'autre (les auteurs, langues,
// sujets, éditeurs, collections et drapeaux de Polylang écrasaient la liste). Les traductions passent par le
// formulaire complet.
add_filter(
	'manage_edit-product_columns',
	function ( $colonnes ) {
		$gardees = array(
			'cb'          => $colonnes['cb'] ?? '<input type="checkbox" />',
			'thumb'       => $colonnes['thumb'] ?? '',
			'name'        => __( 'Livre', 'er-librairie' ),
			'price'       => $colonnes['price'] ?? __( 'Prix', 'er-librairie' ),
			'is_in_stock' => $colonnes['is_in_stock'] ?? __( 'Stock', 'er-librairie' ),
			'product_cat' => __( 'Rayon', 'er-librairie' ),
			'product_tag' => __( 'Mention', 'er-librairie' ),
		);
		return array_intersect_key( $gardees, $colonnes + array( 'name' => 1, 'product_cat' => 1, 'product_tag' => 1 ) );
	},
	999
);
// L'auteur sous le titre (WooCommerce écrit le titre à la priorité 10, dans la même colonne).
add_action(
	'manage_product_posts_custom_column',
	function ( $colonne, $id ) {
		if ( 'name' !== $colonne || ! taxonomy_exists( 'auteur' ) ) {
			return;
		}
		$noms = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
		if ( $noms && ! is_wp_error( $noms ) ) {
			$russe = preg_match( '/\p{Cyrillic}/u', implode( '', $noms ) ) ? ' lang="ru"' : '';
			echo '<span class="er-liste-auteurs"' . $russe . '>' . esc_html( implode( ', ', $noms ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	11,
	2
);
// Les filtres : les rayons, les mentions, le stock (ni le type de produit, ni la marque, ni l'état des traductions).
add_filter(
	'woocommerce_products_admin_list_table_filters',
	function ( $filtres ) {
		$neufs = array();
		if ( isset( $filtres['product_category'] ) ) {
			$neufs['product_category'] = $filtres['product_category'];
		}
		$neufs['er_mention'] = function () {
			if ( ! taxonomy_exists( 'product_tag' ) ) {
				return;
			}
			wp_dropdown_categories(
				array(
					'taxonomy'        => 'product_tag',
					'name'            => 'product_tag',
					'value_field'     => 'slug',
					'show_option_all' => __( 'Toutes les mentions', 'er-librairie' ),
					'hide_empty'      => false,
					'selected'        => isset( $_GET['product_tag'] ) ? sanitize_title( wp_unslash( $_GET['product_tag'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
					'orderby'         => 'name',
				)
			);
		};
		if ( isset( $filtres['stock_status'] ) ) {
			$neufs['stock_status'] = $filtres['stock_status'];
		}
		return $neufs;
	},
	99
);
// Les mots des filtres et des vues, sur la liste des livres seulement (des chaînes en clair : pas de traduction dans
// un filtre de traduction).
add_filter(
	'gettext',
	function ( $traduction, $texte, $domaine ) {
		if ( 'woocommerce' !== $domaine || ! isset( $GLOBALS['pagenow'] ) || 'edit.php' !== $GLOBALS['pagenow'] || 'product' !== ( $GLOBALS['typenow'] ?? '' ) ) {
			return $traduction;
		}
		$mots = array(
			'Select a category'      => 'Tous les rayons',
			'Filter by stock status' => 'Tout le stock',
		);
		return $mots[ $texte ] ?? $traduction;
	},
	10,
	3
);
add_filter(
	'views_edit-product',
	function ( $vues ) {
		$vues = array_intersect_key( (array) $vues, array_flip( array( 'all', 'publish', 'draft', 'pending', 'private', 'future', 'trash' ) ) );
		if ( isset( $vues['publish'] ) ) {
			$vues['publish'] = preg_replace( '/Publiés?|Published/u', __( 'En ligne', 'er-librairie' ), $vues['publish'], 1 );
		}
		return $vues;
	},
	99
);

// Le pied du back-office : rien (« Merci de faire de WordPress votre outil de création »).
// En dernier : l'extension de Kinsta remet sinon « Merci de votre création avec WordPress et de votre hébergement chez Kinsta ».
add_filter( 'admin_footer_text', '__return_empty_string', PHP_INT_MAX );
add_filter( 'update_footer', fn( $texte ) => current_user_can( 'update_core' ) ? $texte : '', 99 );
