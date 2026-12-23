<?php
/**
 * D'où vient chaque donnée (provenance.php) et la lecture des dates (dates.php).
 *
 * @package editeurs-reunis
 */

function test_provenance_une_valeur_de_plus_en_tete_cinq_au_plus() {
	$tout = array();
	foreach ( range( 1, 7 ) as $i ) {
		$tout = er_prov_ajouter( $tout, 'er_pages', array( 'v' => (string) $i, 's' => 'bnf' ) );
	}
	egal( 5, count( $tout['er_pages'] ) );
	egal( '7', $tout['er_pages'][0]['v'], 'la plus récente d’abord' );
	$tout = er_prov_ajouter( $tout, 'er_pages', array( 'v' => '5', 's' => 'bnf' ) );
	egal( array( '5', '7', '6', '4', '3' ), wp_list_pluck( $tout['er_pages'], 'v' ), 'la même valeur de la même source ne se double pas' );
}

function test_provenance_le_contexte_ouvert_puis_ferme() {
	er_prov_ouvrir( 'wikidata', 'Q34474', 'verifiee' );
	er_prov_ouvrir( 'bnf', 'https://catalogue.bnf.fr/ark:/12148/cb1', 'sure' );
	egal( 'bnf', er_prov_contexte()['s'], 'le dernier ouvert' );
	er_prov_fermer();
	egal( 'wikidata', er_prov_contexte()['s'] );
	er_prov_fermer();
	egal( array(), er_prov_pile() );
}

function test_provenance_noter_et_ne_pas_noter_deux_fois_la_meme_valeur() {
	$GLOBALS['er_test_aujourdhui'] = '2026-12-23';
	er_test_terme( 501, 'auteur', 'nicolas-berdiaev', 'Nicolas Berdiaev' );
	er_prov_noter( 'term', 501, 'er_naissance', '1874', array( 's' => 'wikidata', 'r' => 'Q166876', 'c' => 'verifiee' ) );
	er_prov_noter( 'term', 501, 'er_naissance', '1874', array( 's' => 'saisie' ) );
	$tout = er_prov_lire( 'term', 501 );
	egal( 1, count( $tout['er_naissance'] ), 'réenregistrée telle quelle, sa source ne change pas' );
	egal( 'wikidata', $tout['er_naissance'][0]['s'] );
	er_prov_noter( 'term', 501, 'description', 'Philosophe « personnaliste », né à Kiev.', array( 's' => 'journal', 'r' => '2270' ) );
	egal( 'Philosophe « personnaliste », né à Kiev.', er_prov_lire( 'term', 501 )['description'][0]['v'], 'un texte avec des guillemets se relit' );
	unset( $GLOBALS['er_test_aujourdhui'] );
}

function test_provenance_sans_contexte_rien_ne_se_note() {
	er_prov_noter( 'term', 502, 'er_naissance', '1900' );
	egal( array(), er_prov_lire( 'term', 502 ), 'pas de source plutôt qu’une source inventée' );
}

function test_provenance_une_fiche_reunie_garde_la_source_d_origine() {
	update_term_meta( 503, ER_PROV_META, '' );
	er_prov_noter( 'term', 504, 'er_bnf', 'cb11924607h', array( 's' => 'wikidata', 'r' => 'Q34474', 'c' => 'verifiee' ) );
	$origine = er_prov_lire( 'term', 504 );
	er_prov_noter( 'term', 503, 'er_bnf', 'cb11924607h', array( 's' => 'fusion', 'r' => '504' ) );
	er_prov_noter( 'term', 503, 'er_viaf', '12345', array( 's' => 'saisie' ) );
	er_prov_fusionner( 'term', 504, 503, $origine );
	$gardee = er_prov_lire( 'term', 503 );
	egal( 'wikidata', $gardee['er_bnf'][0]['s'], 'la source d’origine, pas « une fiche réunie »' );
	egal( 1, count( $gardee['er_bnf'] ) );
	egal( 'saisie', $gardee['er_viaf'][0]['s'], 'ce que la gardée avait reste' );
}

function test_provenance_les_adresses_et_les_phrases() {
	egal( 'https://www.wikidata.org/wiki/Q34474', er_prov_lien( array( 's' => 'wikidata', 'r' => 'Q34474' ) ) );
	egal( 'https://www.sudoc.fr/123', er_prov_lien( array( 's' => 'sudoc', 'r' => 'https://www.sudoc.fr/123' ) ) );
	egal( '', er_prov_lien( array( 's' => 'saisie', 'r' => '' ) ) );
	egal( 'du catalogue de la BnF', er_prov_de( 'le catalogue de la BnF' ) );
	egal( 'd’Open Library', er_prov_de( 'Open Library' ) );
	egal( 'de l’ancien site', er_prov_de( 'l’ancien site' ) );
	egal( 'de la saisie de l’équipe', er_prov_de( 'la saisie de l’équipe' ) );
	egal( 'Catalogue de la BnF', er_prov_titre( 'le catalogue de la BnF' ) );
	egal( 'Ancien site', er_prov_titre( 'l’ancien site' ) );
	egal( 'De Wikidata (Q34474), sûre', er_prov_phrase( array( 's' => 'wikidata', 'r' => 'Q34474', 'c' => 'sure', 'p' => 0, 'd' => '' ) ) );
	egal( 'Du catalogue de la BnF, sûre', er_prov_phrase( array( 's' => 'bnf', 'r' => 'https://catalogue.bnf.fr/x', 'c' => 'sure', 'p' => 0, 'd' => '' ) ) );
}

function test_provenance_le_public_ne_voit_que_les_sources_publiques() {
	$t = er_test_terme( 505, 'auteur', 'x', 'X' );
	er_prov_noter( 'term', 505, 'er_wikidata', 'Q1', array( 's' => 'wikidata', 'r' => 'Q1', 'c' => 'verifiee', 'p' => 3 ) );
	er_prov_noter( 'term', 505, 'er_isni', '0000', array( 's' => 'fusion', 'r' => '9' ) );
	er_prov_noter( 'term', 505, 'er_naissance', '', array( 's' => 'saisie' ) );
	$pub = er_prov_publiques( $t );
	egal( array( 'er_wikidata' ), wp_list_pluck( $pub, 'champ' ), 'ni la fusion, ni un champ vide' );
	egal( 'Wikidata', $pub[0]['libelle'] );
	vrai( ! isset( $pub[0]['p'] ), 'pas le nom de qui l’a validée' );
}

function test_dates_comme_on_les_ecrit() {
	$d = er_date_lire( 'Kislovodsk, 11 décembre 1918' );
	egal( array( '1918-12-11', '1918-12-11', 1918, 'Kislovodsk' ), array( $d['iso'], $d['edtf'], $d['annee'], $d['reste'] ) );
	egal( '1874~', er_date_lire( 'vers 1874' )['edtf'] );
	egal( '1874', er_date_lire( 'vers 1874' )['iso'], 'l’année seule pour les données structurées' );
	egal( '1874?', er_date_lire( 'Kiev, 1874 ?' )['edtf'] );
	egal( 'Kiev', er_date_lire( 'Kiev, 1874 ?' )['reste'] );
	egal( '187X', er_date_lire( 'années 1870' )['edtf'] );
	egal( '18XX', er_date_lire( 'XIXe siècle' )['edtf'] );
	egal( '1918-12', er_date_lire( 'décembre 1918' )['iso'] );
	egal( '1918-12-11', er_date_lire( '1918-12-11' )['iso'], 'déjà en ISO' );
	egal( '', er_date_lire( 'Paris' )['iso'] );
	egal( 'Paris', er_date_lire( 'Paris' )['reste'] );
}

function test_dates_le_calendrier_julien() {
	$d = er_date_lire( 'Kiev, 6 (18) mars 1874' );
	egal( array( '1874-03-18', '1874-03-06', 'Kiev' ), array( $d['iso'], $d['julien'], $d['reste'] ) );
	$d = er_date_lire( 'Saint-Pétersbourg, 22 février (6 mars) 1874' );
	egal( array( '1874-03-06', '1874-02-22' ), array( $d['iso'], $d['julien'] ) );
	$d = er_date_lire( '6 mars 1874 (a. s.)' );
	egal( array( '1874-03-18', '1874-03-06' ), array( $d['iso'], $d['julien'] ), 'douze jours d’écart au XIXᵉ siècle' );
	egal( array( 1918, 2, 14 ), er_date_julien_vers_gregorien( 1918, 2, 1 ), 'treize au XXᵉ : le 1er février 1918 devint le 14' );
	egal( array( 1799, 12, 31 ), er_date_julien_vers_gregorien( 1799, 12, 20 ), 'onze au XVIIIᵉ' );
}
