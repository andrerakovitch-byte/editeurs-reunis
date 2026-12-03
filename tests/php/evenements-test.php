<?php
/**
 * Les rencontres : qui anime n'est pas un intervenant comme les autres (evenements.php).
 *
 * @package er-tests
 */

function test_qui_anime_une_rencontre() {
	er_test_article( 9101, array( 'post_title' => 'Présentation des Cahiers de Voronej', 'metas' => array( 'er_animation' => 'Tatiana Victoroff, Дмитрий Макаров' ) ) );
	$victoroff = new WP_Term( array( 'name' => 'Tatiana Victoroff', 'slug' => 'tatiana-victoroff' ) );
	$schneider = new WP_Term( array( 'name' => 'Jean-Claude Schneider', 'slug' => 'jean-claude-schneider' ) );
	$makarov   = new WP_Term( array( 'name' => 'Дмитрий Макаров', 'slug' => 'dmitrii-makarov' ) );
	vrai( er_evt_anime( $victoroff, 9101 ), 'Tatiana Victoroff anime' );
	vrai( er_evt_anime( $makarov, 9101 ), 'un nom en cyrillique aussi' );
	vrai( ! er_evt_anime( $schneider, 9101 ), 'Jean-Claude Schneider intervient' );
	er_test_article( 9102, array( 'post_title' => 'Rencontre sans animation' ) );
	vrai( ! er_evt_anime( $victoroff, 9102 ), 'sans le champ, personne n’anime' );
}

function test_evenements_a_venir_en_une_phrase() {
	er_test_article( 9201, array( 'post_title' => 'Rencontre avec Catherine Géry', 'metas' => array( 'er_debut' => gmdate( 'Y' ) . '-10-05 18:30' ) ) );
	er_test_article( 9202, array( 'post_title' => 'Présentation des traductions des Cahiers de Voronej', 'metas' => array( 'er_debut' => gmdate( 'Y' ) . '-11-01 19:00' ) ) );
	er_test_article( 9203, array( 'post_title' => 'Alexeï Makouchinski parle d’Innokenti Annenski', 'metas' => array( 'er_debut' => ( (int) gmdate( 'Y' ) + 1 ) . '-01-12 19:00', 'er_etat' => 'annule' ) ) );
	$phrase = er_evt_phrase( array( get_post( 9201 ), get_post( 9202 ), get_post( 9203 ) ) );
	vrai( 0 === strpos( $phrase, "<span class=\"er-evts-quand\">Lundi 5\u{00A0}octobre, 18\u{00A0}h\u{00A0}30</span>" ) || false !== strpos( $phrase, "5\u{00A0}octobre, 18\u{00A0}h\u{00A0}30</span>" ), 'la date en gris, l’heure à la française' );
	vrai( 1 === preg_match( '/^<span class="er-evts-quand">\p{Lu}/u', $phrase ), 'la phrase commence par une capitale' );
	vrai( false !== strpos( $phrase, '>rencontre avec Catherine Géry</a>' ), '« rencontre » en bas de casse au milieu de la phrase' );
	vrai( false !== strpos( $phrase, "1er\u{00A0}novembre" ), 'le premier du mois : « 1er »' );
	vrai( false !== strpos( $phrase, ( (int) gmdate( 'Y' ) + 1 ) . ", 19\u{00A0}h" ), 'l’année quand ce n’est pas celle-ci' );
	vrai( false !== strpos( $phrase, '>Alexeï Makouchinski' ), 'un nom propre garde sa capitale' );
	vrai( false !== strpos( $phrase, '(annulée)' ), 'une rencontre annulée le dit' );
	egal( 2, substr_count( $phrase, "\u{202F}; " ), 'des points-virgules précédés d’une espace fine insécable' );
	vrai( '.' === substr( $phrase, -1 ), 'un point au bout' );
}

function test_evenements_la_carte_d_une_rencontre_passee() {
	er_test_article( 9211, array( 'post_title' => 'Soirée hommage à Véronique Schiltz', 'metas' => array( 'er_debut' => '2026-06-08 19:00', 'er_videos' => 'https://www.youtube.com/watch?v=abc' ) ) );
	$GLOBALS['er_test_affiches'][9211] = '<img src="affiche.jpg" width="819" height="1024" alt="">';
	$carte = er_evt_carte( get_post( 9211 ) );
	vrai( false !== strpos( $carte, '<span class="er-evt-affiche"><img src="affiche.jpg" width="819" height="1024"' ), 'l’affiche de la fiche, dans son format' );
	vrai( false !== strpos( $carte, '8 juin<span class="er-evt-carte-annee"> 2026</span>' ), 'la date, l’année à part (cachée au téléphone)' );
	vrai( false !== strpos( $carte, '<span class="er-evt-revoir">' ) && false !== strpos( $carte, 'Revoir</span></a>' ), 'filmée : « Revoir » sous le titre' );
	vrai( false !== strpos( $carte, 'er-evt-filmee' ), 'la carte d’une rencontre filmée se reconnaît' );
	er_test_article( 9212, array( 'post_title' => 'Cycle de conférences', 'metas' => array( 'er_debut' => '2026-04-01 19:00', 'er_etat' => 'annule' ) ) );
	$carte = er_evt_carte( get_post( 9212 ) );
	vrai( false !== strpos( $carte, 'er-evt-affiche-jour">1er</span>' ), 'sans affiche, la date en grand' );
	vrai( false !== strpos( $carte, 'Annulée' ) && false === strpos( $carte, 'er-evt-revoir' ), 'annulée, sans « Revoir »' );
}
