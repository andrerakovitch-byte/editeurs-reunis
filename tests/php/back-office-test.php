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
