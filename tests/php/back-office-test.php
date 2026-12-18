<?php
/**
 * Le back-office : les profils, l'ordre du menu, le tableau de bord (er-librairie/inc/back-office/).
 *
 * @package er-librairie
 */

function test_back_office_la_libraire_a_les_livres_et_les_commandes_seulement() {
	$libraire = er_profils()['er_libraire']['droits'];
	foreach ( array( 'edit_products', 'publish_products', 'edit_shop_orders', 'edit_others_shop_orders', 'upload_files', 'view_admin_dashboard', 'assign_product_terms' ) as $droit ) {
		vrai( ! empty( $libraire[ $droit ] ), 'la libraire a ' . $droit );
	}
	foreach ( array( 'edit_posts', 'edit_pages', 'manage_options', 'manage_woocommerce', 'delete_shop_orders', 'list_users' ) as $droit ) {
		vrai( empty( $libraire[ $droit ] ), 'la libraire n’a pas ' . $droit );
	}
}

function test_back_office_la_redaction_n_a_ni_livres_ni_commandes() {
	$redaction = er_profils()['er_redaction']['droits'];
	vrai( ! empty( $redaction['edit_posts'] ) && ! empty( $redaction['edit_others_pages'] ), 'la rédaction écrit les articles et les pages' );
	vrai( empty( $redaction['edit_products'] ) && empty( $redaction['edit_shop_orders'] ) && empty( $redaction['manage_options'] ), 'ni livres, ni commandes, ni réglages' );
}

function test_back_office_le_menu_en_parties() {
	$admin = array( 'index.php', 'er-tableau', 'separator1', 'edit.php', 'upload.php', 'edit.php?post_type=page', 'edit-comments.php', 'woocommerce',
		'edit.php?post_type=product', 'edit.php?post_type=er_evenement', 'edit.php?post_type=er_exposition', 'edit.php?post_type=er_media',
		'separator2', 'themes.php', 'plugins.php', 'users.php', 'options-general.php', 'separator-last', 'er-filet-1', 'er-filet-2', 'er-filet-3' );
	egal(
		array( 'er-tableau', 'index.php', 'er-filet-1', 'woocommerce', 'edit.php?post_type=product', 'er-filet-2', 'edit.php?post_type=er_evenement',
			'edit.php?post_type=er_exposition', 'edit.php', 'edit.php?post_type=er_media', 'edit.php?post_type=page', 'upload.php', 'er-filet-3',
			'edit-comments.php', 'themes.php', 'plugins.php', 'users.php', 'options-general.php' ),
		er_bo_ordre_menu( $admin ),
		'l’administrateur : la librairie, la rédaction, le reste'
	);
	egal(
		array( 'er-tableau', 'er-filet-1', 'woocommerce', 'edit.php?post_type=product', 'upload.php', 'er-filet-2', 'profile.php' ),
		er_bo_ordre_menu( array( 'er-tableau', 'upload.php', 'woocommerce', 'edit.php?post_type=product', 'profile.php', 'separator1', 'er-filet-1', 'er-filet-2', 'er-filet-3' ) ),
		'la libraire : les médias ferment la librairie'
	);
}

function test_back_office_quand_une_commande_est_arrivee() {
	$paris      = new DateTimeZone( 'Europe/Paris' );
	$maintenant = ( new DateTimeImmutable( '2026-12-17 16:30', $paris ) )->getTimestamp();
	$t          = fn( $date ) => ( new DateTimeImmutable( $date, $paris ) )->getTimestamp();
	egal( 'ce matin, 9 h 12', er_tableau_quand( $t( '2026-12-17 09:12' ), $maintenant, $paris ) );
	egal( 'cet après-midi, 14 h', er_tableau_quand( $t( '2026-12-17 14:00' ), $maintenant, $paris ) );
	egal( 'hier, 18 h 40', er_tableau_quand( $t( '2026-12-16 18:40' ), $maintenant, $paris ) );
	egal( 'lundi, 10 h 05', er_tableau_quand( $t( '2026-12-14 10:05' ), $maintenant, $paris ) );
	egal( 'le 1er décembre, 11 h', er_tableau_quand( $t( '2026-12-01 11:00' ), $maintenant, $paris ) );
	egal( 'le 30 décembre 2025, 8 h 30', er_tableau_quand( $t( '2025-12-30 08:30' ), $maintenant, $paris ) );
}

function test_back_office_la_phrase_du_jour() {
	egal( 'Aucune commande à préparer.', er_tableau_phrase( 0, 0 ) );
	egal( 'Une commande à préparer.', er_tableau_phrase( 1, 0 ) );
	egal( 'Une commande à préparer, à retirer à la librairie.', er_tableau_phrase( 1, 1 ) );
	egal( 'Trois commandes à préparer, dont un retrait à la librairie.', er_tableau_phrase( 3, 1 ) );
	egal( 'Deux commandes à préparer, toutes à retirer à la librairie.', er_tableau_phrase( 2, 2 ) );
	egal( '14 commandes à préparer, dont deux retraits à la librairie.', er_tableau_phrase( 14, 2 ) );
}

function test_back_office_le_sous_menu_des_livres() {
	egal(
		array( 'edit.php?post_type=product', 'post-new.php?post_type=product', 'edit-tags.php?taxonomy=product_cat&amp;post_type=product',
			'edit-tags.php?taxonomy=product_tag&amp;post_type=product', 'edit-tags.php?taxonomy=auteur&amp;post_type=product',
			'edit-tags.php?taxonomy=er_editeur&amp;post_type=product', 'er-couvertures', 'product_attributes', 'product-reviews' ),
		er_bo_ordre_sous_menu_livres( array( 'edit.php?post_type=product', 'post-new.php?post_type=product', 'edit-tags.php?taxonomy=auteur&amp;post_type=product',
			'product_attributes', 'edit-tags.php?taxonomy=product_cat&amp;post_type=product', 'edit-tags.php?taxonomy=product_tag&amp;post_type=product',
			'edit-tags.php?taxonomy=er_editeur&amp;post_type=product', 'er-couvertures', 'product-reviews' ) )
	);
}

function test_back_office_la_barre_libelle_sans_pastille() {
	egal( 'Commandes', er_barre_libelle( 'Commandes <span class="awaiting-mod count-3"><span class="pending-count">3</span></span>' ) );
	egal( 'L’Art de disparaître', er_barre_libelle( 'L&rsquo;Art de disparaître' ) );
}

function test_back_office_la_barre_le_chemin() {
	$menu = array(
		array( 'Livres', 'edit_products', 'edit.php?post_type=product' ),
		array( 'Commandes <span class="awaiting-mod">2</span>', 'edit_shop_orders', 'woocommerce' ),
	);
	$sous = array(
		'edit.php?post_type=product' => array(
			array( 'Tous les livres', 'edit_products', 'edit.php?post_type=product' ),
			array( 'Auteurs', 'manage_product_terms', 'edit-tags.php?taxonomy=auteur&amp;post_type=product' ),
			array( 'Couvertures', 'edit_products', 'er-couvertures' ),
		),
		'woocommerce'                => array( array( 'Toutes les commandes', 'edit_shop_orders', 'wc-orders' ) ),
	);
	$livres = 'edit.php?post_type=product';

	// La liste des livres : « Livres » seul, la première entrée du sous-menu ne se répète pas.
	egal( array( 'Livres' ), array_column( er_barre_etapes( $menu, $sous, $livres, $livres ), 'libelle' ) );

	// La fiche d'un livre : son titre en dernier, sans lien, en Garamond italique.
	$fiche = er_barre_etapes( $menu, $sous, $livres, $livres, array( 'Le Maître et Marguerite', 'livre' ) );
	egal( array( 'Livres', 'Le Maître et Marguerite' ), array_column( $fiche, 'libelle' ) );
	egal( 'https://exemple.test/wp-admin/edit.php?post_type=product', $fiche[0]['adresse'] );
	vrai( $fiche[1]['livre'] && '' === $fiche[1]['adresse'], 'le titre du livre est la dernière étape, sans lien' );

	// Un auteur : la liste des auteurs entre les deux.
	$auteur = er_barre_etapes( $menu, $sous, $livres, 'edit-tags.php?taxonomy=auteur&amp;post_type=product', array( 'Ossip Mandelstam', '' ) );
	egal( array( 'Livres', 'Auteurs', 'Ossip Mandelstam' ), array_column( $auteur, 'libelle' ) );
	egal( 'https://exemple.test/wp-admin/edit-tags.php?taxonomy=auteur&post_type=product', $auteur[1]['adresse'] );

	// Une page de l'extension sous la liste des livres.
	egal( 'https://exemple.test/wp-admin/edit.php?post_type=product&page=er-couvertures', er_barre_etapes( $menu, $sous, $livres, 'er-couvertures' )[1]['adresse'] );

	// Une commande : la pastille ôtée, l'adresse de la première entrée du sous-menu.
	$commande = er_barre_etapes( $menu, $sous, 'woocommerce', 'wc-orders', array( 'Commande n° 1042', '' ) );
	egal( array( 'Commandes', 'Commande n° 1042' ), array_column( $commande, 'libelle' ) );
	egal( 'https://exemple.test/wp-admin/admin.php?page=wc-orders', $commande[0]['adresse'] );

	// Une page hors du menu : pas de chemin.
	egal( array(), er_barre_etapes( $menu, $sous, 'options-general.php', '' ) );
}

function test_back_office_le_menu_au_telephone_se_range_en_trois_tailles() {
	$filet = fn( $n ) => array( '', 'read', 'er-filet-' . $n, '', 'wp-menu-separator er-filet' );
	$menu  = array(
		array( 'Tableau de bord', 'read', 'er-tableau' ),
		$filet( 1 ),
		array( 'Commandes <span class="awaiting-mod">1</span>', 'edit_shop_orders', 'woocommerce' ),
		array( 'Livres', 'edit_products', 'edit.php?post_type=product' ),
		$filet( 2 ),
		array( 'Événements', 'edit_posts', 'edit.php?post_type=er_evenement' ),
		array( 'Journal', 'edit_posts', 'edit.php' ),
		$filet( 3 ),
		array( 'Réglages', 'manage_options', 'options-general.php' ),
		array( 'Mon profil', 'read', 'profile.php' ),
		array( 'Utilisateurs', 'list_users', 'users.php' ),
	);
	$noms  = fn( $liste ) => array_map( fn( $e ) => er_barre_libelle( $e[0] ), $liste );
	$r     = er_mm_ranger( $menu );
	egal( array( 'Tableau de bord', 'Commandes', 'Livres' ), $noms( $r['grand'] ) );
	egal( array( 'Événements', 'Journal' ), $noms( $r['moyen'] ) );
	egal( array( 'Réglages', 'Utilisateurs' ), $noms( $r['reste'] ), '« Mon profil » va au pied' );

	// La rédaction : son travail passe en grand, juste après le tableau de bord.
	$r = er_mm_ranger( array( $menu[0], $filet( 1 ), $menu[5], $menu[6], $filet( 2 ), $menu[9] ) );
	egal( array( 'Tableau de bord', 'Événements', 'Journal' ), $noms( $r['grand'] ) );
	egal( array(), $r['moyen'] );
	egal( array(), $r['reste'] );
}

function test_back_office_le_tableau_de_bord_compte_en_euros_et_en_mots() {
	egal( "3\u{202F}790\u{00A0}€", er_tdb_euros( 3789.6 ) );
	egal( "186\u{00A0}€", er_tdb_euros( 186 ) );
	egal( '6 livres, 5 commandes', er_tdb_livres_commandes( 6, 5 ) );
	egal( '1 livre, 1 commande', er_tdb_livres_commandes( 1, 1 ) );
	egal( 'aucune vente pour l’instant', er_tdb_livres_commandes( 0, 0 ) );
	egal( '+ 32 %', er_tdb_variation( 1000, 1320 ) );
	egal( '− 5 %', er_tdb_variation( 1000, 950 ) );
	egal( 'autant', er_tdb_variation( 1000, 1003 ) );
	egal( '', er_tdb_variation( 0, 500 ), 'un mois d’avant sans vente : pas d’écart' );
}

function test_back_office_le_tableau_de_bord_fait_des_parts_qui_font_cent() {
	$parts = er_tdb_parts( array( 'France' => 64, 'Allemagne' => 9, 'Suisse' => 7, 'Belgique' => 6, 'Royaume-Uni' => 4, 'États-Unis' => 4, 'Italie' => 3, 'Japon' => 3 ), 6 );
	egal( array( 'France', 'Allemagne', 'Suisse', 'Belgique', 'Royaume-Uni', 'États-Unis', 'Ailleurs' ), array_column( $parts, 0 ) );
	egal( 100, array_sum( array_column( $parts, 1 ) ) );
	egal( 6, $parts[6][1], 'le reste ensemble, à la fin' );

	// Trois tiers : 34, 33, 33 (au plus fort reste), jamais 99.
	egal( 100, array_sum( array_column( er_tdb_parts( array( 'a' => 1, 'b' => 1, 'c' => 1 ) ), 1 ) ) );
	egal( array(), er_tdb_parts( array() ) );
	egal( array( array( 'en russe', 100 ) ), er_tdb_parts( array( 'en russe' => 5, 'en français' => 0 ), 3, 'autres' ) );
}

function test_back_office_chacun_range_ses_cartes() {
	$origine = array( 'aujourdhui', 'semaine', 'mois', 'commandes', 'journal' );

	// Rien de rangé : l'ordre d'origine.
	egal( $origine, er_tdb_ranger( $origine, '' )['visibles'] );

	// Son ordre à lui, une carte fermée ; une carte qu'il ne peut plus voir s'en va.
	$r = er_tdb_ranger( $origine, array( 'ordre' => array( 'commandes', 'aujourdhui', 'semaine', 'mois', 'journal', 'ancienne' ), 'cachees' => array( 'mois' ) ) );
	egal( array( 'commandes', 'aujourdhui', 'semaine', 'journal' ), $r['visibles'] );
	egal( array( 'mois' ), $r['cachees'] );
	egal( array( 'commandes', 'aujourdhui', 'semaine', 'mois', 'journal' ), $r['ordre'], 'la carte fermée garde sa place' );

	// Une carte nouvelle se met après celle qui la précède d'origine.
	$r = er_tdb_ranger( array( 'aujourdhui', 'semaine', 'pays', 'journal' ), array( 'ordre' => array( 'journal', 'semaine', 'aujourdhui' ) ) );
	egal( array( 'journal', 'semaine', 'pays', 'aujourdhui' ), $r['visibles'] );
}

function test_back_office_l_ephemeride_d_ymca_press() {
	$paris = new DateTimeZone( 'Europe/Paris' );
	$dates = array( array( '12-28', 1973, 'paraît <i>L’Archipel du Goulag</i>', 'D’après le catalogue' ) );

	$d = er_tdb_ephemeride_choisir( $dates, new DateTimeImmutable( '2026-12-18 13:35', $paris ) );
	egal( 10, $d['dans'] );
	egal( 1973, $d['annee'] );
	egal( 'Dans dix jours', er_tdb_dans( $d['dans'] ) );
	egal( 0, er_tdb_ephemeride_choisir( $dates, new DateTimeImmutable( '2026-12-28 08:00', $paris ) )['dans'] );
	egal( 'Aujourd’hui', er_tdb_dans( 0 ) );
	egal( 'Demain', er_tdb_dans( 1 ) );

	// Le lendemain, la prochaine est dans un an : trop loin.
	egal( null, er_tdb_ephemeride_choisir( $dates, new DateTimeImmutable( '2026-12-29', $paris ) ) );
	// Un mois avant, tout juste.
	egal( 30, er_tdb_ephemeride_choisir( $dates, new DateTimeImmutable( '2026-11-28', $paris ) )['dans'] );
}

function test_back_office_la_langue_des_livres_vendus() {
	egal( 'bilingue-russe-francais', er_tdb_langue( array( 'russe', 'bilingue-russe-francais' ) ) );
	egal( 'russe', er_tdb_langue( array( 'francais', 'russe' ) ) );
	egal( 'anglais', er_tdb_langue( array( 'anglais' ) ) );
	egal( 'autres', er_tdb_langue( array() ) );
	egal( 'en russe', er_tdb_langue_libelle( 'russe' ) );
	egal( 'bilingues', er_tdb_langue_libelle( 'bilingue-russe-francais' ) );
	egal( 'autres', er_tdb_langue_libelle( 'autres' ) );
}
