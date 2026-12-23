<?php
/**
 * Les identifiants pérennes (identifiants-perennes.php) et le service de rapprochement (rapprochement.php).
 *
 * @package editeurs-reunis
 */

function test_ident_perenne_l_adresse_et_sa_lecture() {
	$GLOBALS['er_test_options']['home'] = 'https://exemple.test/';
	egal( 'https://exemple.test/id/personne/86', er_id_uri( 'personne', 86 ) );
	egal( '', er_id_uri( 'chose', 86 ), 'un genre inconnu' );
	egal( '', er_id_uri( 'livre', 0 ) );
	egal( array( 'oeuvre', 12 ), er_id_lire( 'https://exemple.test/id/oeuvre/12' ) );
	egal( array( 'livre', 2345 ), er_id_lire( 'livre/2345' ) );
	egal( array( 'personne', 86 ), er_id_lire( 'https://exemple.test/id/personne/86.json' ) );
	egal( null, er_id_lire( 'https://exemple.test/auteur/soljenitsyne/' ) );
	egal( array( 'personne', 7 ), er_id_de( er_test_terme( 7, 'auteur', 'x', 'X' ) ) );
}

function test_ident_perenne_une_fiche_fondue_mene_a_la_gardee() {
	er_id_suivis( array() );
	er_id_fusionner( 'personne', 10, 20 );
	egal( 20, er_id_devenue( er_id_suivis(), 'personne', 10 ) );
	er_id_fusionner( 'personne', 20, 30 );
	egal( 30, er_id_devenue( er_id_suivis(), 'personne', 10 ), 'la chaîne suit la dernière fusion' );
	egal( null, er_id_devenue( er_id_suivis(), 'oeuvre', 10 ), 'un autre genre' );
	$r = er_id_suivis();
	$r['livre:5'] = 0;
	egal( 0, er_id_devenue( $r, 'livre', 5 ), 'supprimée' );
}

function test_ident_perenne_qui_demande_des_donnees() {
	vrai( er_id_veut_donnees( 'application/ld+json' ), 'JSON-LD' );
	vrai( er_id_veut_donnees( 'application/json' ), 'JSON' );
	vrai( ! er_id_veut_donnees( 'text/html,application/xhtml+xml,application/json;q=0.8' ), 'un navigateur' );
}

function test_rapprochement_les_scores() {
	$sol = array( er_cle_recherche( 'Alexandre Soljenitsyne' ), er_cle_recherche( 'Александр Солженицын' ) );
	egal( 100, er_rap_score( er_cle_recherche( 'Alexandre Soljénitsyne' ), $sol ), 'la même clé, accents ôtés' );
	egal( 100, er_rap_score( er_cle_recherche( 'Aleksandr Solzhenitsyn' ), $sol ), 'la transcription anglaise' );
	egal( 85, er_rap_score( er_cle_recherche( 'Soljenitsyne' ), $sol ), 'le nom seul' );
	egal( 0, er_rap_score( er_cle_recherche( 'Nikita Struve' ), $sol ) );
	$fiche = array( 'naissance' => '1918', 'wikidata' => 'Q34474' );
	egal( 90, er_rap_corriger( 85, $fiche, array( 'naissance' => '1918' ) ), 'l’année concorde' );
	egal( 45, er_rap_corriger( 85, $fiche, array( 'naissance' => '1920' ) ), 'l’année contredit' );
	egal( 100, er_rap_corriger( 60, $fiche, array( 'wikidata' => 'q34474' ) ), 'le même Wikidata' );
}

function test_rapprochement_la_presentation_du_service() {
	$m = er_rap_manifeste();
	egal( array( '0.2' ), $m['versions'] );
	egal( array( 'personne', 'oeuvre', 'livre' ), wp_list_pluck( $m['defaultTypes'], 'id' ) );
	vrai( false !== strpos( $m['view']['url'], '/id/{{id}}' ), 'la fiche par son identifiant pérenne' );
	egal( '1918–2008', er_rap_description( 'personne', array( 'naissance' => '1918', 'mort' => '2008' ) ) );
}
