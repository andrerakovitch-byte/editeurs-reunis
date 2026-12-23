<?php
/**
 * Les années de naissance et de mort reprises de Wikidata à la validation (plugin/er-librairie/inc/identifiants.php).
 *
 * @package editeurs-reunis
 */

function test_identifiants_l_annee_unique_d_une_liste_de_dates() {
	egal( '1918', er_ident_annee_unique( array( '1918-12-11T00:00:00Z', '1918-01-01T00:00:00Z' ) ) );
	egal( '', er_ident_annee_unique( array( '1967-01-01T00:00:00Z', '1928-01-01T00:00:00Z' ) ), 'deux années : à trancher' );
	egal( '', er_ident_annee_unique( array( '-0350-01-01T00:00:00Z' ) ), 'avant notre ère' );
	egal( '', er_ident_annee_unique( array() ) );
}

function test_identifiants_ce_que_la_fiche_dit_deja() {
	vrai( er_ident_deja( 'er_naissance', 'Kislovodsk, 11 décembre 1918', '1918' ), 'la même année dans le texte saisi' );
	vrai( ! er_ident_deja( 'er_naissance', 'Kislovodsk, 11 décembre 1918', '1919' ), 'une autre année : à remplacer ou non' );
	vrai( ! er_ident_deja( 'er_deces', '', '2008' ), 'rien de saisi' );
	vrai( ! er_ident_deja( 'er_deces', '12008', '2008' ), 'pas un morceau de nombre' );
	vrai( er_ident_deja( 'er_viaf', '12345', '12345' ), 'la même valeur' );
}

function test_identifiants_les_annees_ajoutees_aux_propositions() {
	$p = array(
		'type'     => 'personne',
		'candidat' => array( 'qid' => 'Q1' ),
		'champs'   => array( 'er_wikidata' => 'Q1', 'er_naissance' => '1900' ),
		'autres'   => array( array( 'qid' => 'Q2', 'champs' => array( 'er_wikidata' => 'Q2' ) ) ),
	);
	$avec = er_ident_avec_annees(
		$p,
		array(
			'Q1' => array( 'er_naissance' => '1901', 'er_deces' => '1960' ),
			'Q2' => array( 'er_naissance' => '', 'er_deces' => '1970' ),
		)
	);
	egal( array( 'er_wikidata' => 'Q1', 'er_naissance' => '1900', 'er_deces' => '1960' ), $avec['champs'], 'ce que la proposition portait reste' );
	egal( array( 'er_wikidata' => 'Q2', 'er_deces' => '1970' ), $avec['autres'][0]['champs'], 'les autres candidats aussi, sans année vide' );
}
