<?php
/**
 * Les données du catalogue telles qu'elles sortent du site (plugin/er-librairie/inc/donnees.php).
 *
 * @package editeurs-reunis
 */

function test_donnees_le_texte_garde_ses_blancs() {
	egal( 'Traduit du russe par Natalia Soljénitsyne. Fayard, 910 p.', er_donnees_texte( '<p>Traduit du russe par Natalia Soljénitsyne</p><p>Fayard, 910&nbsp;p.</p>' ), 'deux paragraphes ne se collent pas : un point entre eux' );
	egal( 'Une question ? Une réponse', er_donnees_texte( '<p>Une question ?</p><p>Une réponse</p>' ), 'pas de point après une ponctuation' );
	egal( 'Une ligne puis une autre', er_donnees_texte( "Une ligne<br>puis\n\n une autre<!-- wp:paragraph -->" ) );
}

function test_donnees_le_texte_court() {
	egal( 'Un texte court', er_donnees_court( 'Un texte court', 50 ) );
	egal( 'Immense fresque de…', er_donnees_court( 'Immense fresque de l’univers concentrationnaire', 22 ), 'coupé au dernier mot' );
}

function test_donnees_les_identifiants() {
	egal( 'Q181883', er_donnees_qid( 'https://www.wikidata.org/wiki/Q181883' ) );
	egal( 'cb11924607h', er_donnees_bnf( 'https://catalogue.bnf.fr/ark:/12148/cb11924607h' ) );
	egal( 'cb11924607h', er_donnees_bnf( '11924607h' ), 'les huit chiffres et la clé, comme Wikidata les donne' );
	egal( '', er_donnees_bnf( '12005128' ), 'sans sa clé, rien' );
	egal( '41837493', er_donnees_viaf( 'https://viaf.org/viaf/41837493/' ) );
	egal( '026799693', er_donnees_idref( 'https://www.idref.fr/026799693' ) );
	egal( '0000000121222350', er_donnees_isni( '0000 0001 2122 2350' ) );
	egal(
		array( 'https://www.wikidata.org/wiki/Q181883', 'https://catalogue.bnf.fr/ark:/12148/cb11924607h' ),
		er_donnees_liens_ids( array( 'wikidata' => 'Q181883', 'bnf' => 'cb11924607h', 'viaf' => '' ) )
	);
}

function test_donnees_le_format() {
	egal( 'Paperback', er_donnees_format( 'Poche' ) );
	egal( 'Paperback', er_donnees_format( 'Broché' ) );
	egal( 'Hardcover', er_donnees_format( 'Relié sous jaquette' ) );
	egal( '', er_donnees_format( '14 × 21 cm' ), 'une mesure ne dit pas le format' );
}

function test_identifiants_les_champs_que_valider_remplit() {
	egal( array( 'er_wikidata', 'er_bnf', 'er_viaf', 'er_idref', 'er_isni', 'er_naissance', 'er_deces' ), array_keys( er_ident_champs( 'personne' ) ) );
	vrai( isset( er_ident_champs( 'oeuvre' )['er_premiere_parution'] ), 'une œuvre : aussi sa première parution' );
	vrai( ! isset( er_ident_champs( 'personne' )['er_premiere_parution'] ), 'jamais pour une personne' );
}
