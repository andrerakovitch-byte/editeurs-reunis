<?php
/**
 * Le menu du back-office (17 déc. 2026, planches « Les profils » et « Habillage B ») : des intitulés en français clair
 * (Livres, Commandes, Journal), et des parties séparées d'un filet. André : « ajoute un séparateur pour la partie
 * librairie et rédaction aussi ».
 *
 *     Tableau de bord
 *     ——— Commandes, Livres                                     la librairie
 *     ——— Événements, Expositions, Journal, Vidéos et podcasts,  la rédaction
 *         Pages, Médias
 *     ——— le reste : Apparence, Extensions, Utilisateurs, Réglages…
 *
 * Chacun ne voit que ce que son profil permet (profils.php) ; la libraire a donc Tableau de bord, Commandes, Livres,
 * Médias et Mon profil. La barre du haut ne garde que le nom du site (« enlève voir le site »).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * L'ordre du menu : les parties, et un filet entre deux parties qui ne sont pas vides.
 *
 * @param string[] $presents Les entrées du menu (leur adresse), dans l'ordre de WordPress.
 * @return string[] Les entrées dans le nouvel ordre, avec les filets (er-filet-1, er-filet-2, er-filet-3).
 */
function er_bo_ordre_menu( $presents ) {
	$parties = array(
		array( 'er-tableau', 'index.php' ),
		array( 'woocommerce', 'edit.php?post_type=product' ),
		array( 'edit.php?post_type=er_evenement', 'edit.php?post_type=er_exposition', 'edit.php', 'edit.php?post_type=er_media', 'edit.php?post_type=page' ),
	);
	$rangees = array();
	foreach ( $parties as $i => $partie ) {
		$rangees[ $i ] = array_values( array_intersect( $partie, $presents ) );
	}
	// Les médias ferment la partie de la rédaction ; sans elle (la libraire), celle de la librairie.
	if ( in_array( 'upload.php', $presents, true ) ) {
		$rangees[ $rangees[2] ? 2 : 1 ][] = 'upload.php';
	}
	$places   = array_merge( ...array_values( $parties ) );
	$places[] = 'upload.php';
	$reste    = array();
	foreach ( $presents as $entree ) {
		if ( ! in_array( $entree, $places, true ) && 0 !== strpos( $entree, 'separator' ) && 0 !== strpos( $entree, 'er-filet' ) ) {
			$reste[] = $entree;
		}
	}
	$rangees[] = $reste;
	$ordre     = array();
	$n         = 0;
	foreach ( $rangees as $rangee ) {
		if ( ! $rangee ) {
			continue;
		}
		if ( $ordre ) {
			$ordre[] = 'er-filet-' . ( ++$n );
		}
		$ordre = array_merge( $ordre, $rangee );
	}
	return $ordre;
}

// Les intitulés : les produits sont des livres, les articles le journal.
add_filter(
	'woocommerce_register_post_type_product',
	function ( $args ) {
		$args['labels'] = array_merge(
			(array) ( $args['labels'] ?? array() ),
			array(
				'name'               => __( 'Livres', 'er-librairie' ),
				'singular_name'      => __( 'Livre', 'er-librairie' ),
				'menu_name'          => __( 'Livres', 'er-librairie' ),
				'all_items'          => __( 'Tous les livres', 'er-librairie' ),
				'add_new'            => __( 'Ajouter un livre', 'er-librairie' ),
				'add_new_item'       => __( 'Ajouter un livre', 'er-librairie' ),
				'edit_item'          => __( 'Modifier le livre', 'er-librairie' ),
				'new_item'           => __( 'Nouveau livre', 'er-librairie' ),
				'view_item'          => __( 'Voir le livre', 'er-librairie' ),
				'search_items'       => __( 'Chercher un livre', 'er-librairie' ),
				'not_found'          => __( 'Aucun livre', 'er-librairie' ),
				'not_found_in_trash' => __( 'Aucun livre dans la corbeille', 'er-librairie' ),
			)
		);
		return $args;
	}
);
add_filter(
	'post_type_labels_post',
	function ( $etiquettes ) {
		$etiquettes->name         = __( 'Journal', 'er-librairie' );
		$etiquettes->menu_name    = __( 'Journal', 'er-librairie' );
		$etiquettes->all_items    = __( 'Tous les articles', 'er-librairie' );
		$etiquettes->add_new      = __( 'Écrire un article', 'er-librairie' );
		$etiquettes->add_new_item = __( 'Écrire un article', 'er-librairie' );
		return $etiquettes;
	}
);

// Les entrées, les filets et ce que la libraire n'a pas à voir.
add_action(
	'admin_menu',
	function () {
		global $menu, $submenu;
		foreach ( (array) $menu as $i => $entree ) {
			if ( 'woocommerce' === ( $entree[2] ?? '' ) ) {
				$menu[ $i ][0] = __( 'Commandes', 'er-librairie' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
			if ( 'profile.php' === ( $entree[2] ?? '' ) ) {
				$menu[ $i ][0] = __( 'Mon profil', 'er-librairie' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
		foreach ( (array) ( $submenu['woocommerce'] ?? array() ) as $j => $sous ) {
			if ( in_array( $sous[2], array( 'wc-orders', 'edit.php?post_type=shop_order' ), true ) ) {
				$submenu['woocommerce'][ $j ][0] = __( 'Toutes les commandes', 'er-librairie' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
		for ( $n = 1; $n <= 3; $n++ ) {
			$menu[ 'er-filet-' . $n ] = array( '', 'read', 'er-filet-' . $n, '', 'wp-menu-separator er-filet' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
		// Les filets de WordPress et de WooCommerce cèdent la place aux nôtres.
		foreach ( (array) $menu as $i => $entree ) {
			if ( 0 === strpos( (string) ( $entree[2] ?? '' ), 'separator' ) ) {
				unset( $menu[ $i ] );
			}
		}
		if ( 'administrateur' !== er_profil() ) {
			remove_submenu_page( 'edit.php?post_type=product', 'product_attributes' );
			remove_submenu_page( 'edit.php?post_type=product', 'product-reviews' );
			remove_submenu_page( 'edit.php?post_type=product', 'edit-tags.php?taxonomy=product_brand&amp;post_type=product' );
			remove_submenu_page( 'edit.php?post_type=product', 'edit-tags.php?taxonomy=product_brand&post_type=product' );
		}
	},
	999
);
add_filter( 'custom_menu_order', '__return_true' );
add_filter( 'menu_order', fn( $ordre ) => er_bo_ordre_menu( (array) $ordre ), 999 );

// La barre du haut : le nom du site seul, sans « Voir le site » ni le logo de WordPress.
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		foreach ( array( 'wp-logo', 'view-site', 'view-store', 'comments', 'new-content', 'updates', 'customize', 'search' ) as $noeud ) {
			if ( 'updates' === $noeud && current_user_can( 'update_core' ) ) {
				continue;
			}
			$barre->remove_node( $noeud );
		}
		if ( is_admin() ) {
			$barre->remove_node( 'dashboard' );
			$barre->remove_node( 'appearance' );
		}
	},
	999
);
