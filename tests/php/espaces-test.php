<?php
/**
 * Le menu par espaces (er-librairie/inc/back-office/espaces.php) : où va chaque entrée, ce qui est choisi, le chemin.
 *
 * @package er-librairie
 */

/**
 * Un menu comme celui de l'administrateur, dans l'ordre de er_bo_ordre_menu().
 */
function er_test_nav_menu() {
	return array(
		array( 'Accueil', 'read', 'er-accueil' ),
		array( 'Tableau de bord', 'read', 'er-tableau' ),
		array( '', 'read', 'er-filet-1', '', 'wp-menu-separator er-filet' ),
		array( 'Commandes', 'edit_shop_orders', 'woocommerce' ),
		array( 'Livres', 'edit_products', 'edit.php?post_type=product' ),
		array( 'Statistiques', 'view_woocommerce_reports', 'wc-admin&path=/analytics/overview' ),
		array( 'Événements', 'edit_posts', 'edit.php?post_type=er_evenement' ),
		array( 'Expositions', 'edit_posts', 'edit.php?post_type=er_exposition' ),
		array( 'Journal', 'edit_posts', 'edit.php' ),
		array( 'Vidéos et podcasts', 'edit_posts', 'edit.php?post_type=er_media' ),
		array( 'Pages', 'edit_pages', 'edit.php?post_type=page' ),
		array( 'Médias', 'upload_files', 'upload.php' ),
		array( 'Extensions <span class="update-plugins count-4"><span class="plugin-count">4</span></span>', 'activate_plugins', 'plugins.php' ),
		array( 'Langues', 'manage_options', 'mlang' ),
	);
}

/**
 * Les sous-menus du menu d'essai.
 */
function er_test_nav_sous_menus() {
	return array(
		'woocommerce'                => array( array( 'Toutes les commandes', 'edit_shop_orders', 'wc-orders' ) ),
		'edit.php?post_type=product' => array(
			array( 'Tous les livres', 'edit_products', 'edit.php?post_type=product' ),
			array( 'Ajouter un livre', 'edit_products', 'post-new.php?post_type=product' ),
			array( 'Auteurs', 'edit_products', 'edit-tags.php?taxonomy=auteur&amp;post_type=product' ),
			array( 'Couvertures', 'edit_products', 'er-couvertures' ),
		),
	);
}

function test_espaces_chaque_entree_a_son_espace() {
	egal( 'stats', er_nav_espace_de( 'er-tableau' ), 'le tableau de bord, aux statistiques' );
	egal( 'stats', er_nav_espace_de( 'wc-admin&amp;path=/analytics/overview' ), 'les statistiques de WooCommerce aussi' );
	egal( 'boutique', er_nav_espace_de( 'woocommerce' ), 'les commandes' );
	egal( 'boutique', er_nav_espace_de( 'admin.php?page=wc-settings&tab=checkout&from=PAYMENTS_MENU_ITEM' ), 'les paiements' );
	egal( 'journal', er_nav_espace_de( 'edit.php' ), 'le journal' );
	egal( 'evenements', er_nav_espace_de( 'edit.php?post_type=er_exposition' ), 'les expositions' );
	egal( 'videos', er_nav_espace_de( 'edit.php?post_type=er_media' ), 'les vidéos' );
	egal( 'site', er_nav_espace_de( 'upload.php' ), 'les médias' );
	egal( 'reglages', er_nav_espace_de( 'une-extension-inconnue' ), 'ce qui n’est pas prévu' );
	egal( 4, er_nav_compte( 'Extensions <span class="update-plugins count-4"><span class="plugin-count">4</span></span>' ), 'le nombre' );
	egal( 0, er_nav_compte( 'Commentaires <span class="awaiting-mod count-0">0</span>' ), 'rien qui attend' );
}

function test_espaces_rangement_et_page_choisie() {
	$espaces = er_nav_ranger( er_test_nav_menu(), er_test_nav_sous_menus(), 'edit.php?post_type=product', 'er-couvertures', 'https://exemple.test/wp-admin/edit.php?post_type=product&er_editeur=ymca-press' );
	egal( array( 'accueil', 'boutique', 'editions', 'journal', 'evenements', 'videos', 'site', 'stats', 'reglages' ), array_keys( $espaces ), 'les espaces, dans l’ordre' );
	egal( array( 'Commandes', 'Livres' ), array_column( $espaces['boutique'], 'libelle' ), 'la boutique' );
	egal( array( 'Tableau de bord', 'Statistiques' ), array_column( $espaces['stats'], 'libelle' ), 'les statistiques' );
	egal( array( 'Le catalogue' ), array_column( $espaces['editions'], 'libelle' ), 'les éditions : le catalogue d’YMCA-Press' );
	egal( 'boutique', er_nav_espace_ici( $espaces ), 'on est dans la boutique' );
	egal( array( false, true ), array_column( $espaces['boutique'], 'ici' ), 'Livres est choisi' );
	egal( array( false, false, false, true ), array_column( $espaces['boutique'][1]['sous'], 'ici' ), 'les couvertures, dans les livres' );
	egal( 'https://exemple.test/wp-admin/edit.php?post_type=product&page=er-couvertures', $espaces['boutique'][1]['sous'][3]['adresse'], 'l’adresse d’une page d’extension' );
	egal( 'https://exemple.test/wp-admin/admin.php?page=wc-orders', $espaces['boutique'][0]['adresse'], 'Commandes mène à sa première page' );
	egal( 4, $espaces['reglages'][0]['compte'], 'les extensions à mettre à jour' );

	$rail = er_nav_html( $espaces, 'https://exemple.test/' );
	vrai( false !== strpos( $rail, '<nav id="er-nav" class="er-nav est-colore"' ), 'la barre prend la couleur' );
	vrai( false === strpos( $rail, 'er-colonne__titre' ), 'la colonne, sans titre : le rail dit où l’on est' );
	vrai( 1 === substr_count( $rail, 'er-rail__espace est-ici' ), 'un seul carré choisi' );
	vrai( false !== strpos( $rail, 'class="est-ici" aria-current="page" href="https://exemple.test/wp-admin/edit.php?post_type=product&amp;page=er-couvertures"' ), 'la page du sous-menu, en gras' );
}

function test_espaces_catalogue_et_chemin() {
	$espaces = er_nav_ranger( er_test_nav_menu(), er_test_nav_sous_menus(), 'er-catalogue', '', 'https://exemple.test/wp-admin/edit.php?post_type=product&er_editeur=ymca-press' );
	egal( 'editions', er_nav_espace_ici( $espaces ), 'le catalogue est aux éditions' );
	egal( array( false, false ), array_column( $espaces['boutique'], 'ici' ), 'pas aux livres de la boutique' );
	$chemin = er_nav_chemin(
		array(
			array(
				'libelle' => 'Livres',
				'adresse' => 'x',
				'livre'   => false,
			),
		),
		$espaces
	);
	egal( array( 'Les éditions', 'Le catalogue' ), array_column( $chemin, 'libelle' ), 'le chemin : les éditions, le catalogue' );

	$accueil = er_nav_ranger( er_test_nav_menu(), er_test_nav_sous_menus(), 'er-accueil', 'er-accueil' );
	egal( array(), $accueil['editions'] ?? array(), 'sans éditeur, pas d’éditions' );
	$etapes = array(
		array(
			'libelle' => 'Accueil',
			'adresse' => '',
			'livre'   => false,
		),
	);
	egal( array(), er_nav_chemin( $etapes, $accueil ), 'à l’accueil, pas de chemin' );
	vrai( false === strpos( er_nav_html( $accueil, 'https://exemple.test/' ), 'est-colore' ), 'à l’accueil, la barre reste de papier' );
	vrai( false !== strpos( er_nav_html( $accueil, 'https://exemple.test/' ), '<p class="er-colonne__titre">L’accueil</p>' ), 'à l’accueil, la colonne de l’accueil' );
	vrai( false === strpos( er_nav_html( $accueil, 'https://exemple.test/' ), 'er-nav__pages' ), 'sa seule page n’est pas redite sous le titre' );
}

function test_espaces_ajouter() {
	$tout   = er_nav_ajouts_permis( fn( $droit ) => true );
	$libraire = er_nav_ajouts_permis( fn( $droit ) => in_array( $droit, array( 'edit_products', 'upload_files' ), true ) );
	egal( array( 'livre', 'article', 'rencontre', 'exposition', 'video', 'page', 'media', 'compte' ), array_keys( $tout ), 'l’administrateur peut tout ajouter' );
	egal( array( 'livre', 'media' ), array_keys( $libraire ), 'la libraire : un livre, un média' );
	egal( 'Ajouter un produit', er_nav_ajout_de( 'editions', $tout )['bouton'], 'les éditions ajoutent un livre' );
	egal( 'Annoncer une rencontre', er_nav_ajout_de( 'evenements', $tout )['bouton'], 'les événements : une rencontre d’abord' );
	egal( null, er_nav_ajout_de( 'accueil', $tout ), 'pas de bouton à l’accueil' );
	egal( 'https://exemple.test/wp-admin/edit.php?post_type=er_evenement&page=er-annoncer', $tout['rencontre']['adresse'], 'annoncer une rencontre' );

	$espaces = er_nav_ranger( er_test_nav_menu(), er_test_nav_sous_menus(), 'edit.php?post_type=product', 'edit.php?post_type=product' );
	$html    = er_nav_html( $espaces, 'https://exemple.test/', $tout );
	vrai( false === strpos( $html, 'er-colonne__ajouter' ), 'plus de bouton en tête de la colonne : il est sur le tableau de bord' );
	vrai( false !== strpos( $html, '<details class="er-rail__ajouter">' ), 'le « + » sous les réglages' );
	vrai( 8 === substr_count( substr( $html, strpos( $html, 'er-colonne--ajouts' ) ), '<li>' ), 'le panneau : les huit ajouts' );
	vrai( false === strpos( er_nav_html( $espaces, 'https://exemple.test/' ), 'er-rail__ajouter' ), 'rien à ajouter : pas de « + »' );
}

function test_espaces_le_tableau_de_bord_en_tete() {
	$haut    = 'er-espace-boutique';
	$espaces = er_nav_tableaux( er_nav_ranger( er_test_nav_menu(), er_test_nav_sous_menus(), $haut, $haut ), $haut );
	egal( array( 'Tableau de bord', 'Commandes', 'Livres' ), array_column( $espaces['boutique'], 'libelle' ), 'la boutique commence par son tableau de bord' );
	egal( 'https://exemple.test/wp-admin/admin.php?page=er-espace-boutique', $espaces['boutique'][0]['adresse'], 'son adresse' );
	egal( 'boutique', er_nav_espace_ici( $espaces ), 'on est dans la boutique' );
	egal( array( true, false, false ), array_column( $espaces['boutique'], 'ici' ), 'le tableau de bord est choisi' );
	egal( 'Tableau de bord', $espaces['journal'][0]['libelle'], 'le journal aussi' );
	egal( array( 'Tableau de bord', 'Statistiques' ), array_column( $espaces['stats'], 'libelle' ), 'les statistiques gardent le leur' );
	egal( 'er-accueil', $espaces['accueil'][0]['slug'], 'l’accueil reste l’accueil' );
	egal( 'boutique', er_nav_espace_de( 'er-espace-boutique' ), 'il va dans son espace' );
	egal( 'tableau', er_nav_picto_de( 'er-espace-site' ), 'avec le picto du tableau' );

	$rail = er_nav_html( $espaces, 'https://exemple.test/' );
	vrai( false !== strpos( $rail, 'class="er-rail__espace est-ici" href="https://exemple.test/wp-admin/admin.php?page=er-espace-boutique"' ), 'le carré de la boutique mène à son tableau de bord' );
	vrai( false !== strpos( $rail, '<a class="er-nav__page est-ici" href="https://exemple.test/wp-admin/admin.php?page=er-espace-boutique" aria-current="page">' ), 'la première ligne de la colonne, choisie' );

	$chemin = er_nav_chemin(
		array(
			array(
				'libelle' => 'Tableau de bord : Boutique',
				'adresse' => '',
				'livre'   => false,
			),
		),
		$espaces
	);
	egal( array( 'La boutique' ), array_column( $chemin, 'libelle' ), 'le chemin ne dit que l’espace' );
}

function test_espaces_le_menu_affiche_porte_le_tableau_de_bord() {
	// Le menu réellement écrit (er_nav_donnees) passe par er_nav_tableaux : la fonction seule ne suffit pas.
	global $menu, $submenu, $plugin_page, $pagenow;
	list( $menu, $submenu, $plugin_page, $pagenow ) = array( er_test_nav_menu(), er_test_nav_sous_menus(), 'er-espace-boutique', 'admin.php' );
	$espaces = er_nav_donnees();
	egal( 'Tableau de bord', $espaces['boutique'][0]['libelle'], 'la boutique du menu écrit commence par son tableau de bord' );
	egal( 'boutique', er_nav_espace_ici( $espaces ), 'et on y est' );
	list( $menu, $submenu, $plugin_page, $pagenow ) = array( null, null, null, null );
}
