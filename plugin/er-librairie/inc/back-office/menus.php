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
		array( 'er-accueil', 'er-tableau', 'index.php' ),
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

/**
 * L'ordre du sous-menu des livres (planche « Habillage B ») : tous les livres, ajouter, les rayons, les mentions, les
 * auteurs, les éditeurs, les collections, puis le reste des classements et les outils ; ce qui n'est pas prévu vient
 * après, dans l'ordre de WordPress.
 *
 * @param string[] $entrees Les adresses du sous-menu.
 * @return string[]
 */
function er_bo_ordre_sous_menu_livres( $entrees ) {
	$ordre = array(
		'edit.php?post_type=product', 'post-new.php?post_type=product', 'taxonomy=product_cat', 'taxonomy=product_tag',
		'taxonomy=auteur', 'taxonomy=er_editeur', 'taxonomy=er_collection', 'taxonomy=er_sujet', 'taxonomy=er_ecriture',
		'taxonomy=er_periode', 'taxonomy=langue', 'er-couvertures', 'er-phrases',
	);
	$rang  = function ( $entree ) use ( $ordre ) {
		foreach ( $ordre as $i => $aiguille ) {
			if ( $entree === $aiguille || ( false !== strpos( $aiguille, '=' ) && false !== strpos( $entree, $aiguille . '&' ) ) || ( 0 === strpos( $aiguille, 'er-' ) && $entree === $aiguille ) ) {
				return $i;
			}
		}
		return count( $ordre );
	};
	$places = array();
	foreach ( array_values( $entrees ) as $i => $entree ) {
		$places[] = array( $rang( $entree ), $i, $entree );
	}
	sort( $places );
	return array_column( $places, 2 );
}

// Les rayons et les mentions s'appellent ainsi partout (WooCommerce : « Catégories », « Étiquettes »).
add_filter(
	'woocommerce_taxonomy_args_product_cat',
	function ( $args ) {
		$args['labels'] = array_merge(
			(array) ( $args['labels'] ?? array() ),
			array(
				'name'          => __( 'Rayons', 'er-librairie' ),
				'singular_name' => __( 'Rayon', 'er-librairie' ),
				'menu_name'     => __( 'Rayons', 'er-librairie' ),
				'all_items'     => __( 'Tous les rayons', 'er-librairie' ),
				'edit_item'     => __( 'Modifier le rayon', 'er-librairie' ),
				'add_new_item'  => __( 'Ajouter un rayon', 'er-librairie' ),
				'search_items'  => __( 'Chercher un rayon', 'er-librairie' ),
				'parent_item'   => __( 'Rayon parent', 'er-librairie' ),
			)
		);
		return $args;
	}
);
add_filter(
	'woocommerce_taxonomy_args_product_tag',
	function ( $args ) {
		$args['labels'] = array_merge(
			(array) ( $args['labels'] ?? array() ),
			array(
				'name'          => __( 'Mentions', 'er-librairie' ),
				'singular_name' => __( 'Mention', 'er-librairie' ),
				'menu_name'     => __( 'Mentions', 'er-librairie' ),
				'all_items'     => __( 'Toutes les mentions', 'er-librairie' ),
				'edit_item'     => __( 'Modifier la mention', 'er-librairie' ),
				'add_new_item'  => __( 'Ajouter une mention', 'er-librairie' ),
				'search_items'  => __( 'Chercher une mention', 'er-librairie' ),
			)
		);
		return $args;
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
		// Le tableau de bord ouvre son propre sous-menu (Mises à jour…) : sa première entrée, qui répétait « Tableau de
		// bord » sous « Tableau de bord », s'appelle « Les cartes » (« Accueil » est désormais une page à part).
		foreach ( (array) ( $submenu['er-tableau'] ?? array() ) as $j => $sous ) {
			if ( 'er-tableau' === ( $sous[2] ?? '' ) ) {
				$submenu['er-tableau'][ $j ][0] = __( 'Les cartes', 'er-librairie' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
		foreach ( (array) ( $submenu['woocommerce'] ?? array() ) as $j => $sous ) {
			// L'accueil de WooCommerce (ses conseils, Jetpack) ouvrait « Commandes » : il sort du menu, la liste des
			// commandes devient la première entrée (André, 18 déc.). La page reste à son adresse.
			if ( in_array( $sous[2], array( 'wc-admin', 'admin.php?page=wc-admin' ), true ) ) {
				unset( $submenu['woocommerce'][ $j ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				continue;
			}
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
		if ( isset( $submenu['edit.php?post_type=product'] ) ) {
			$par_adresse = array();
			foreach ( $submenu['edit.php?post_type=product'] as $sous ) {
				$par_adresse[ $sous[2] ] = $sous;
			}
			$submenu['edit.php?post_type=product'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			foreach ( er_bo_ordre_sous_menu_livres( array_keys( $par_adresse ) ) as $i => $adresse ) {
				$submenu['edit.php?post_type=product'][ ( $i + 1 ) * 5 ] = $par_adresse[ $adresse ]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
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

// La barre du haut, comme sur la planche (André, 18 déc. : « retire ») : le nom du site à gauche, le compte à droite ;
// sur le site, « Modifier » en plus. Tout le reste s'en va, pour tous les profils : les mises à jour, la palette de
// commandes, le filtre des langues de Polylang, le cache de Kinsta, la pastille « En ligne » de WooCommerce… Les mises
// à jour restent sous Tableau de bord, le cache de Kinsta dans le menu.
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		$gardes = array( 'site-name', 'my-account', 'menu-toggle', 'top-secondary', 'root-default', 'er-chemin', 'er-site', 'er-attente', 'er-chercher', 'er-menu-mobile' );
		foreach ( (array) $barre->get_nodes() as $noeud ) {
			$parent = (string) ( $noeud->parent ?? '' );
			if ( in_array( $noeud->id, $gardes, true ) ) {
				continue;
			}
			if ( '' === $parent || 'root-default' === $parent || 'top-secondary' === $parent ) {
				$barre->remove_node( $noeud->id );
			}
		}
		// Sous le logo, rien à dérouler : il mène au tableau de bord. Sur le site, WordPress y pendait « Tableau de
		// bord », « Extensions », « Thèmes », écrits presque blancs sur le blanc (André, 18 déc.).
		$sous_logo = array( 'site-name' );
		do {
			$avant = count( $sous_logo );
			foreach ( (array) $barre->get_nodes() as $noeud ) {
				if ( in_array( (string) ( $noeud->parent ?? '' ), $sous_logo, true ) && ! in_array( $noeud->id, $sous_logo, true ) ) {
					$sous_logo[] = $noeud->id;
				}
			}
		} while ( count( $sous_logo ) > $avant );
		foreach ( array_slice( $sous_logo, 1 ) as $id ) {
			$barre->remove_node( $id );
		}
	},
	PHP_INT_MAX
);
// À gauche de la barre, le logo du Centre Soljenitsyne (le dessin calé sur le C, puis le nom en Garamond) plutôt que le
// nom du site, « Les Éditeurs réunis » (André, 18 déc.). Le dessin vient de la médiathèque, par le thème. Partout, il
// mène à l'accueil du back-office ; le site, c'est le bouton « Voir le site » en bas du menu.
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		if ( ! $barre->get_node( 'site-name' ) ) {
			return;
		}
		$dessin = function_exists( 'er_logo_carre' ) ? er_logo_carre() : '';
		$barre->add_node(
			array(
				'id'    => 'site-name',
				'title' => '<span class="er-barre-logo">' . $dessin . esc_html_x( 'Centre Soljenitsyne', 'logo en Garamond', 'er-librairie' ) . '</span>',
				'href'  => admin_url( 'admin.php?page=er-accueil' ),
				'meta'  => array( 'title' => __( 'Accueil', 'er-librairie' ) ),
			)
		);
	},
	1000
);

// En bas du menu, un gros bouton « Voir le site » (André, 18 déc.) : le logo mène désormais au tableau de bord. Il
// reste au bas de l'écran ; menu replié, il ne garde que sa flèche. Il ouvre le site dans un nouvel onglet.
add_action(
	'adminmenu',
	function () {
		echo '<li id="er-voir-le-site"><a href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">'
			. '<span class="er-voir-le-site-mots">' . esc_html__( 'Voir le site', 'er-librairie' ) . '</span>'
			. '<span class="er-voir-le-site-fleche" aria-hidden="true">↗</span>'
			. '<span class="screen-reader-text">' . esc_html__( '(nouvel onglet)', 'er-librairie' ) . '</span></a></li>';
	}
);

// À droite de la barre, « Bonjour, [prénom] » sans portrait, comme sur la planche B (dans le back-office, le prénom
// seul et un chevron, planche « La barre du haut 6 ») ; dessous, « Mon profil » et « Se déconnecter ». Le bloc de
// WordPress (grand portrait, nom, « Modifier le profil ») s'écrivait en blanc sur le papier : on ne voyait plus que le
// portrait gris (André, 18 déc.). WordPress 7.2 n'ajoute le prénom qu'au rang 9991 (avant : 7) : on passe après.
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		if ( ! $barre->get_node( 'my-account' ) ) {
			return;
		}
		$moi    = wp_get_current_user();
		$prenom = trim( (string) $moi->first_name );
		if ( '' === $prenom ) {
			$prenom = '' !== trim( (string) $moi->display_name ) ? (string) $moi->display_name : (string) $moi->user_login;
		}
		$barre->add_node(
			array(
				'id'    => 'my-account',
				'title' => '<span class="er-bonjour">' . esc_html__( 'Bonjour,', 'er-librairie' ) . ' </span><span class="er-prenom">' . esc_html( $prenom ) . '</span>'
					. '<span class="er-chevron" aria-hidden="true"></span>',
				'meta'  => array(
					'class'      => 'er-compte',
					'menu_title' => $prenom,
				),
			)
		);
		$sortie = $barre->get_node( 'logout' );
		$barre->remove_node( 'user-info' );
		$barre->remove_node( 'logout' );
		if ( current_user_can( 'read' ) ) {
			$barre->add_node(
				array(
					'parent' => 'user-actions',
					'id'     => 'er-mon-profil',
					'title'  => esc_html__( 'Mon profil', 'er-librairie' ),
					'href'   => get_edit_profile_url( $moi->ID ),
				)
			);
		}
		if ( $sortie ) {
			$barre->add_node( (array) $sortie );
		}
	},
	9995
);

// Sans le filtre des langues dans la barre, les listes montrent toutes les langues (Polylang garde le dernier choix).
add_action(
	'admin_init',
	function () {
		$id = get_current_user_id();
		if ( $id && '' !== (string) get_user_meta( $id, 'pll_filter_content', true ) ) {
			update_user_meta( $id, 'pll_filter_content', '' );
		}
	}
);

// La barre du haut : le nom du site seul, sans « Voir le site » ni le logo de WordPress.
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		foreach ( array( 'wp-logo', 'view-site', 'view-store', 'archive', 'comments', 'new-content', 'updates', 'customize', 'search' ) as $noeud ) {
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
