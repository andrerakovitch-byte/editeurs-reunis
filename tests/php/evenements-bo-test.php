<?php
/**
 * Les événements au back-office : la liste « M1 » et le pas à pas « C2 » (er-librairie/inc/back-office/evenements-*).
 *
 * @package er-librairie
 */

function test_evenements_bo_la_grille_d_un_mois() {
	$decembre = er_bo_evt_grille( 2026, 12 );
	egal( 5, count( $decembre ), 'décembre 2026 : cinq semaines' );
	egal( array( 0, 1, 2, 3, 4, 5, 6 ), $decembre[0], 'le 1er décembre 2026 est un mardi' );
	egal( array( 28, 29, 30, 31, 0, 0, 0 ), $decembre[4] );
	$janvier = er_bo_evt_grille( 2027, 1 );
	egal( array( 0, 0, 0, 0, 1, 2, 3 ), $janvier[0], 'le 1er janvier 2027 est un vendredi' );
	egal( 13, $janvier[2][2], 'le mercredi 13 janvier 2027' );
	egal( 4, count( er_bo_evt_grille( 2021, 2 ) ), 'février 2021 tient en quatre semaines' );
}

function test_evenements_bo_l_entree_et_les_places() {
	egal( 'Entrée libre', er_bo_evt_entree( 'libre' ) );
	egal( 'Gratuite, sur inscription', er_bo_evt_entree( 'gratuite', '0' ) );
	egal( "Billetterie, 10\u{00A0}€", er_bo_evt_entree( 'billetterie', '10' ) );
	egal( "Billetterie, 7,50\u{00A0}€", er_bo_evt_entree( 'billetterie', '7.5' ) );
	egal( 'Billetterie', er_bo_evt_entree( 'billetterie', '' ) );
	egal( '', er_bo_evt_entree( '' ) );
	egal( '21 places réservées sur 60', er_bo_evt_places( 21, 60 ) );
	egal( '1 place réservée sur 50', er_bo_evt_places( 1, 50 ) );
	egal( 'Aucune place réservée sur 50', er_bo_evt_places( 0, 50 ) );
	egal( '9 places réservées', er_bo_evt_places( 9, 0 ), 'sans limite' );
}

function test_evenements_bo_l_horaire() {
	$paris = new DateTimeZone( 'Europe/Paris' );
	$d     = fn( $s ) => new DateTimeImmutable( $s, $paris );
	$auj   = $d( '2026-12-18 20:00' );
	egal( 'Mercredi 13 janvier, 19 h – 20 h 30', er_bo_evt_horaire( $d( '2027-01-13 19:00' ), $d( '2027-01-13 20:30' ), $auj ) );
	egal( 'Mardi 26 janvier, 19 h', er_bo_evt_horaire( $d( '2027-01-26 19:00' ), null, $auj ) );
	egal( 'Vendredi 1er janvier', er_bo_evt_horaire( $d( '2027-01-01 00:00' ), null, $auj ), 'sans heure' );
	egal( 'Mercredi 3 novembre 2027, 18 h 30', er_bo_evt_horaire( $d( '2027-11-03 18:30' ), null, $auj ), 'l’année, quand c’est loin' );
	egal( 'Lundi 30 novembre, 19 h', er_bo_evt_horaire( $d( '2026-11-30 19:00' ), $d( '2026-12-02 19:00' ), $auj ), 'une fin un autre jour ne se dit pas' );
	egal( 'mer.', er_bo_evt_jour_court( $d( '2027-01-13' ) ) );
	egal( 'janv.', er_bo_evt_mois_court( 1 ) );
	egal( 'Décembre 2026', er_bo_evt_mois_titre( 2026, 12 ) );
}

function test_evenements_bo_le_sous_menu() {
	$entrees = array(
		array( 'Tous les événements', 'edit_posts', 'edit.php?post_type=er_evenement' ),
		array( 'Ajouter', 'edit_posts', 'post-new.php?post_type=er_evenement' ),
		array( 'Cycles', 'manage_categories', 'edit-tags.php?taxonomy=er_cycle&amp;post_type=er_evenement' ),
		array( 'Intervenants', 'manage_categories', 'edit-tags.php?taxonomy=er_intervenant&amp;post_type=er_evenement' ),
		array( 'Tous les événements', 'edit_posts', 'er-evenements' ),
		array( 'Ajouter un événement', 'edit_posts', 'er-annoncer' ),
	);
	egal( array( 'er-evenements', 'er-annoncer', 'edit-tags.php?taxonomy=er_cycle&amp;post_type=er_evenement', 'edit-tags.php?taxonomy=er_intervenant&amp;post_type=er_evenement' ), array_column( er_bo_evt_ordre_sous_menu( $entrees ), 2 ) );
}

function test_evenements_bo_les_pas() {
	egal( 2, er_ann_aller( 'suivante', 1 ) );
	egal( 5, er_ann_aller( 'suivante', 5 ), 'pas d’étape après la dernière' );
	egal( 1, er_ann_aller( 'precedente', 1 ) );
	egal( 3, er_ann_aller( 'precedente', 4 ) );
	egal( 4, er_ann_aller( 'brouillon', 4 ), 'enregistrer : on reste' );
	egal( 2, er_ann_aller( 'etape-2', 5 ) );
	egal( 5, er_ann_aller( 'etape-9', 1 ) );
	egal( 0, er_ann_aller( 'publier', 5 ) );
}

function test_evenements_bo_le_jour_et_l_heure() {
	egal( '2027-01-13 19:00', er_ann_debut( '2027-01-13', '19:00' ) );
	egal( '2027-01-13 09:05', er_ann_debut( '2027-01-13', '9:05' ) );
	egal( '2027-01-13 00:00', er_ann_debut( '2027-01-13', '' ), 'sans heure : minuit, qui ne se dit pas' );
	egal( '', er_ann_debut( '', '19:00' ), 'sans jour : à dater' );
	egal( '', er_ann_debut( '2027-02-30', '19:00' ) );
	egal( '2027-01-13 20:30', er_ann_fin( '2027-01-13', '20:30' ) );
	egal( '', er_ann_fin( '2027-01-13', '' ) );
	egal( '2027-01-20 18:00', er_ann_fin( '2027-01-13', '18:00', '2027-01-20' ), 'ce qui dure finit un autre jour' );
	egal( '', er_ann_heure( '25:00' ) );
}

function test_evenements_bo_les_noms() {
	egal( array( 'Georges Nivat', 'Дмитрий Макаров' ), er_ann_noms( " Georges  Nivat, Дмитрий Макаров ;georges nivat,\n" ) );
	egal( array(), er_ann_noms( ' , ' ) );
}

function test_evenements_bo_le_texte_se_modifie_ici_ou_dans_l_editeur() {
	vrai( er_ann_texte_simple( '' ), 'un texte vide' );
	vrai( er_ann_texte_simple( "<p>Une soirée.</p>\n<p>Deux.</p>" ), 'du texte sans blocs' );
	vrai( er_ann_texte_simple( "<!-- wp:paragraph -->\n<p>Un</p>\n<!-- /wp:paragraph -->\n<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">Deux</h3>\n<!-- /wp:heading -->" ), 'des paragraphes et des intertitres' );
	vrai( ! er_ann_texte_simple( '<!-- wp:embed {"url":"https://youtu.be/x"} --><figure></figure><!-- /wp:embed -->' ), 'une vidéo' );
	vrai( ! er_ann_texte_simple( '<!-- wp:er/evenement-infos /-->' ), 'un bloc du site' );
	vrai( ! er_ann_texte_simple( '<p><img src="a.jpg"></p>' ), 'une image' );
	egal( "<p>Un</p>\n\n<h3>Deux</h3>", er_ann_sans_blocs( "<!-- wp:paragraph -->\n<p>Un</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h3>Deux</h3>\n<!-- /wp:heading -->" ) );
	egal( er_ann_normaliser( "<p>Un  texte</p>\n<p>Deux</p>" ), er_ann_normaliser( "Un texte\n\nDeux" ), 'les paragraphes que l’éditeur retire ne comptent pas' );
	vrai( er_ann_normaliser( '<p>Un</p>' ) !== er_ann_normaliser( '<p>Un autre</p>' ), 'un mot de plus compte' );
}
