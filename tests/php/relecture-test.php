<?php
/**
 * La relecture des fautes (er-librairie/inc/back-office/relecture.php) : la langue, le genre d'une faute, ce que le
 * panneau reçoit, les mots du dictionnaire de la maison.
 *
 * @package er-librairie
 */

function test_relecture_la_langue_de_l_article() {
	egal( 'fr', er_rel_langue_lt( 'fr' ) );
	egal( 'ru-RU', er_rel_langue_lt( 'ru' ) );
	egal( 'en-GB', er_rel_langue_lt( 'en_GB' ) );
	egal( 'auto', er_rel_langue_lt( '' ), 'sans langue connue : LanguageTool la devine' );
}

function test_relecture_le_genre_d_une_faute() {
	egal( 'orthographe', er_rel_genre( array( 'issueType' => 'misspelling' ) ) );
	egal( 'typographie', er_rel_genre( array( 'issueType' => 'typographical', 'category' => array( 'id' => 'TYPOGRAPHY' ) ) ) );
	egal( 'typographie', er_rel_genre( array( 'issueType' => 'uncategorized', 'category' => array( 'id' => 'PUNCTUATION' ) ) ) );
	egal( 'style', er_rel_genre( array( 'issueType' => 'style' ) ) );
	egal( 'grammaire', er_rel_genre( array( 'issueType' => 'grammar', 'category' => array( 'id' => 'GRAMMAR' ) ) ) );
}

function test_relecture_les_fautes_que_recoit_le_panneau() {
	$fautes = er_rel_fautes(
		array(
			'matches' => array(
				array(
					'message'      => 'Faute de frappe <b>possible</b>.',
					'shortMessage' => 'Faute de frappe',
					'offset'       => 3,
					'length'       => 6,
					'replacements' => array( array( 'value' => 'faisait' ), array( 'value' => 'fessait' ), array( 'value' => '' ), array( 'value' => 'a' ), array( 'value' => 'b' ), array( 'value' => 'c' ), array( 'value' => 'd' ) ),
					'rule'         => array( 'id' => 'HUNSPELL_RULE', 'issueType' => 'misspelling', 'category' => array( 'id' => 'TYPOS' ) ),
				),
				array( 'offset' => 10, 'length' => 0, 'message' => 'vide' ),
			),
		)
	);
	egal( 1, count( $fautes ), 'une faute sans longueur est écartée' );
	egal( array( 'faisait', 'fessait', 'a', 'b', 'c' ), $fautes[0]['propositions'], 'cinq propositions au plus, sans les vides' );
	egal( 'Faute de frappe possible.', $fautes[0]['message'], 'sans balise' );
	egal( array( 3, 6, 'orthographe', 'HUNSPELL_RULE' ), array( $fautes[0]['debut'], $fautes[0]['longueur'], $fautes[0]['genre'], $fautes[0]['regle'] ) );
	egal( array(), er_rel_fautes( array() ) );
}

function test_relecture_un_mot_pour_le_dictionnaire_de_la_maison() {
	egal( 'Berdiaev', er_rel_mot( '  Berdiaev ' ) );
	egal( 'Jean Paul', er_rel_mot( "Jean \n Paul" ) );
	egal( 'Soljenitsyne', er_rel_mot( '<b>Soljenitsyne</b>' ) );
	egal( '', er_rel_mot( str_repeat( 'a', 81 ) ), 'trop long' );
}

function test_relecture_grammalecte_a_tous_ses_fichiers() {
	$racine  = dirname( __DIR__, 2 ) . '/plugin/er-librairie/';
	$travail = file_get_contents( $racine . 'assets/js/grammalecte-travail.js' );
	preg_match_all( "~'((?:graphspell|fr)/[a-z0-9_/-]+\.(?:js|json)|text\.js)'~", $travail, $m );
	vrai( count( $m[1] ) >= 20, 'le worker nomme ses fichiers' );
	foreach ( $m[1] as $f ) {
		vrai( is_file( $racine . 'assets/grammalecte/' . $f ), 'le worker charge ' . $f );
	}
	vrai( is_file( $racine . 'assets/grammalecte/graphspell/_dictionaries/fr-allvars.json' ), 'le dictionnaire français' );
	vrai( is_file( $racine . 'assets/grammalecte/LICENSE.txt' ), 'la licence de Grammalecte l’accompagne' );
}
