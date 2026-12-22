<?php
/**
 * Les exports du catalogue (plugin/er-librairie/inc/exports.php).
 *
 * @package editeurs-reunis
 */

/**
 * Un livre tel que er_donnees_livre() le donne.
 *
 * @param array $plus Ce qui change.
 */
function er_test_livre_export( $plus = array() ) {
	return array_merge(
		array(
			'id'            => 1306,
			'url'           => 'https://exemple.fr/livre/arkhipelag/',
			'titre'         => 'Архипелаг ГУЛаг',
			'titre_fr'      => 'L’Archipel du Goulag',
			'nature'        => '',
			'auteurs'       => array( array( 'id' => 86, 'nom' => 'Alexandre Soljenitsyne', 'url' => 'https://exemple.fr/auteur/a/', 'wikidata' => 'Q34474' ) ),
			'traducteurs'   => array(),
			'direction'     => array(),
			'illustrateurs' => array(),
			'contributeurs' => array(),
			'editeur'       => array( 'id' => 3, 'nom' => 'YMCA-Press', 'url' => '' ),
			'collection'    => '',
			'annee'         => 1989,
			'isbn'          => '9782850651113',
			'pages'         => 581,
			'format'        => 'Broché',
			'langues'       => array( 'ru' ),
			'langue_nom'    => 'En russe',
			'texte'         => 'integral',
			'oeuvre'        => array( 'id' => 3918, 'titre' => 'L’Archipel du Goulag', 'url' => '', 'wikidata' => 'Q369944' ),
			'rayons'        => array( 'Histoire' ),
			'sujets'        => array(),
			'prix'          => 30.0,
			'devise'        => 'EUR',
			'disponibilite' => 'en_stock',
			'etat'          => 'neuf',
			'image'         => '',
			'resume'        => 'L’édition de YMCA-Press, en russe.',
			'modifie'       => '2026-12-22T10:00:00+00:00',
		),
		$plus
	);
}

function test_exports_les_noms_pour_un_catalogue() {
	egal( array( 'Soljenitsyne', 'Alexandre' ), er_exports_nom_inverse( 'Alexandre Soljenitsyne' ) );
	egal( array( 'de Gandillac', 'Maurice' ), er_exports_nom_inverse( 'Maurice de Gandillac' ), 'la particule va avec le nom' );
	egal( array( 'Ilf et Pétrov', '' ), er_exports_nom_inverse( 'Ilf et Pétrov' ), 'un duo reste entier' );
	egal( array( 'Voltaire', '' ), er_exports_nom_inverse( 'Voltaire' ) );
	egal( 'rus', er_exports_langue_639( 'ru' ) );
	egal( 'chu', er_exports_langue_639( 'cu' ) );
}

function test_exports_le_csv_garde_virgules_et_guillemets() {
	$csv = er_exports_csv( array( array( 'titre' => 'Crime, et « châtiment »', 'n' => 2 ), array( 'titre' => 'Dit "ainsi"', 'n' => 3 ) ) );
	egal( "titre,n\n\"Crime, et « châtiment »\",2\n\"Dit \"\"ainsi\"\"\",3\n", $csv );
}

function test_exports_une_notice_unimarc() {
	$xml = er_exports_unimarc( array( er_test_livre_export() ) );
	$doc = simplexml_load_string( $xml );
	vrai( false !== $doc, 'du XML bien formé' );
	$doc->registerXPathNamespace( 'm', 'http://www.loc.gov/MARC21/slim' );
	egal( '9782850651113', (string) $doc->xpath( '//m:datafield[@tag="010"]/m:subfield[@code="a"]' )[0] );
	egal( 'Архипелаг ГУЛаг', (string) $doc->xpath( '//m:datafield[@tag="200"]/m:subfield[@code="a"]' )[0] );
	egal( 'Soljenitsyne', (string) $doc->xpath( '//m:datafield[@tag="700"]/m:subfield[@code="a"]' )[0] );
	egal( 'rus', (string) $doc->xpath( '//m:datafield[@tag="101"]/m:subfield[@code="a"]' )[0] );
	$cent = (string) $doc->xpath( '//m:datafield[@tag="100"]/m:subfield[@code="a"]' )[0];
	egal( 36, strlen( $cent ), 'la zone 100 fait 36 caractères' );
	egal( 'ca', substr( $cent, 34, 2 ), 'un titre en cyrillique' );
	egal( 24, strlen( (string) $doc->xpath( '//m:leader' )[0] ), 'le guide fait 24 caractères' );
}

function test_exports_onix() {
	$xml = er_exports_onix( array( er_test_livre_export(), er_test_livre_export( array( 'id' => 2, 'isbn' => '' ) ) ) );
	$doc = simplexml_load_string( $xml );
	vrai( false !== $doc, 'du XML bien formé' );
	egal( 1, count( $doc->Product ), 'seulement les livres qui ont un ISBN' );
	egal( '9782850651113', (string) $doc->Product->ProductIdentifier->IDValue );
	egal( 'BC', (string) $doc->Product->DescriptiveDetail->ProductForm, 'broché' );
	egal( 'rus', (string) $doc->Product->DescriptiveDetail->Language->LanguageCode );
	egal( '30.00', (string) $doc->Product->ProductSupply->SupplyDetail->Price->PriceAmount );
}

function test_exports_quickstatements() {
	$qs = er_exports_quickstatements( array( er_test_livre_export(), er_test_livre_export( array( 'titre' => 'Sans œuvre', 'oeuvre' => null ) ) ) );
	vrai( false !== strpos( $qs, "LAST\tP629\tQ369944" ), 'l’œuvre' );
	vrai( false !== strpos( $qs, "LAST\tP123\tQ4195152" ), 'YMCA Press' );
	vrai( false !== strpos( $qs, "LAST\tP1476\tru:\"Архипелаг ГУЛаг\"" ), 'le titre, en russe' );
	vrai( false !== strpos( $qs, "LAST\tP577\t+1989-00-00T00:00:00Z/9" ), 'l’année' );
	vrai( false !== strpos( $qs, "LAST\tP50\tQ34474" ), 'l’auteur' );
	vrai( false !== strpos( $qs, '#   Sans œuvre' ), 'le livre sans œuvre attend, en commentaire' );
	egal( 1, substr_count( $qs, 'CREATE' ) );
}
