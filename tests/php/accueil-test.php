<?php
/**
 * L'accueil du back-office (er-librairie/inc/back-office/accueil.php) : ce que dit le champ vide, la place dans le menu.
 *
 * @package er-librairie
 */

function test_accueil_ce_que_dit_la_recherche() {
	egal( 'Chercher un livre, une commande, un client, une rencontre', er_accueil_invite( true, true, true, true ), 'l’administrateur' );
	egal( 'Chercher un livre, une commande, un client', er_accueil_invite( true, true, false, true ), 'la libraire' );
	egal( 'Chercher une rencontre', er_accueil_invite( false, false, true, true ), 'la rédaction' );
	egal( 'Chercher un article', er_accueil_invite( false, false, true, false ), 'la rédaction, sans les événements' );
	egal( '', er_accueil_invite( false, false, false, false ), 'personne : pas de champ' );
}

function test_accueil_en_tete_du_menu() {
	egal(
		array( 'er-accueil', 'er-tableau', 'er-filet-1', 'woocommerce', 'edit.php?post_type=product', 'upload.php' ),
		er_bo_ordre_menu( array( 'er-tableau', 'upload.php', 'woocommerce', 'er-accueil', 'edit.php?post_type=product' ) ),
		'l’accueil, puis le tableau de bord, puis la librairie'
	);
}

function test_accueil_le_bonjour_vient_mot_apres_mot() {
	egal( '<span class="er-mot" style="--i:0">Bonjour,</span> <span class="er-mot" style="--i:1">André</span>', er_accueil_mots( 'Bonjour, André' ) );
	egal( 3, substr_count( er_accueil_mots( "Bonjour,  Jean  Pierre " ), 'class="er-mot"' ), 'un prénom composé : un mot de plus, sans mot vide' );
	vrai( false !== strpos( er_accueil_mots( 'Bonjour, <b>' ), '&lt;b&gt;' ), 'le prénom est échappé' );
}
