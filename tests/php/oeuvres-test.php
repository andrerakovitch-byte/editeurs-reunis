<?php
/**
 * Les œuvres (plugin/er-librairie/inc/oeuvres.php) : le regroupement des fiches en œuvres, et les identifiants.
 *
 * @package editeurs-reunis
 */

/**
 * Un livre pour le regroupement.
 *
 * @param string $titre   Le titre.
 * @param int[]  $auteurs Les auteurs.
 * @param string $langue  La langue.
 * @param string $fr      Le titre français d'une édition russe.
 * @param int    $oeuvre  L'œuvre qu'il porte déjà.
 */
function er_test_livre_oeuvre( $titre, $auteurs, $langue = 'francais', $fr = '', $oeuvre = 0 ) {
	return array(
		'titre'   => $titre,
		'fr'      => $fr,
		'auteurs' => $auteurs,
		'langue'  => $langue,
		'oeuvre'  => $oeuvre,
	);
}

function test_oeuvres_meme_titre_memes_auteurs() {
	$r = er_oeuvres_regrouper(
		array(
			1 => er_test_livre_oeuvre( 'L’Archipel du Goulag', array( 7 ) ),
			2 => er_test_livre_oeuvre( 'L\'archipel du goulag', array( 7 ) ),
			3 => er_test_livre_oeuvre( 'Le Premier Cercle', array( 7 ) ),
		)
	);
	egal( array( array( 'ids' => array( 1, 2 ), 'oeuvres' => array() ) ), $r['groupes'], 'deux éditions du même titre, une œuvre ; le livre seul reste seul' );
}

function test_oeuvres_autres_auteurs_pas_reunis() {
	$r = er_oeuvres_regrouper(
		array(
			1 => er_test_livre_oeuvre( 'Poèmes', array( 3 ) ),
			2 => er_test_livre_oeuvre( 'Poèmes', array( 4 ) ),
		)
	);
	egal( array(), $r['groupes'], 'même titre, autres auteurs : deux œuvres' );
}

function test_oeuvres_traduction_par_le_titre_francais() {
	$r = er_oeuvres_regrouper(
		array(
			1 => er_test_livre_oeuvre( 'Архипелаг ГУЛАГ', array( 7 ), 'russe', '« L’Archipel du Goulag »' ),
			2 => er_test_livre_oeuvre( 'L’Archipel du Goulag : 1918-1956', array( 7 ) ),
		)
	);
	egal( array( 1, 2 ), $r['groupes'][0]['ids'] ?? array(), 'le titre français de l’édition russe est celui de l’édition française' );
}

function test_oeuvres_traduction_meme_langue_pas_reunie() {
	$r = er_oeuvres_regrouper(
		array(
			1 => er_test_livre_oeuvre( 'Recueil', array( 7 ), 'russe', 'Archipel' ),
			2 => er_test_livre_oeuvre( 'Archipel', array( 7 ), 'russe' ),
		)
	);
	egal( array(), $r['groupes'], 'la traduction suppose deux langues' );
}

function test_oeuvres_volumes_a_part() {
	$r = er_oeuvres_regrouper(
		array(
			1 => er_test_livre_oeuvre( 'Œuvres : tome 1', array( 9 ) ),
			2 => er_test_livre_oeuvre( 'Œuvres : tome 2', array( 9 ) ),
		)
	);
	egal( array(), $r['groupes'], 'deux volumes ne sont pas deux éditions' );
	egal( array( array( 1, 2 ) ), $r['volumes'], 'les volumes sont listés à part' );
}

function test_oeuvres_oeuvre_deja_posee() {
	$r = er_oeuvres_regrouper(
		array(
			1 => er_test_livre_oeuvre( 'Le Maître et Marguerite', array( 5 ), 'francais', '', 40 ),
			2 => er_test_livre_oeuvre( 'Мастер и Маргарита', array( 5 ), 'russe', '', 40 ),
			3 => er_test_livre_oeuvre( 'Le Maître et Marguerite', array( 5 ) ),
		)
	);
	egal( array( array( 'ids' => array( 1, 2, 3 ), 'oeuvres' => array( 40 ) ) ), $r['groupes'], 'les livres de la même œuvre restent ensemble, et la nouvelle édition la rejoint' );
}

function test_oeuvres_conflit_signale() {
	$r = er_oeuvres_regrouper(
		array(
			1 => er_test_livre_oeuvre( 'Cœur de chien', array( 5 ), 'francais', '', 41 ),
			2 => er_test_livre_oeuvre( 'Cœur de chien', array( 5 ), 'francais', '', 42 ),
		)
	);
	egal( array( 41, 42 ), $r['groupes'][0]['oeuvres'] ?? array(), 'deux œuvres pour un même livre : à revoir' );
}

function test_oeuvres_titres_du_groupe() {
	$livres = array(
		1 => er_test_livre_oeuvre( 'Архипелаг ГУЛАГ', array( 7 ), 'russe', 'L’Archipel du Goulag' ),
		2 => er_test_livre_oeuvre( 'L’Archipel du Goulag', array( 7 ) ),
	);
	egal( array( 'fr' => 'L’Archipel du Goulag', 'ru' => 'Архипелаг ГУЛАГ' ), er_oeuvres_titres( $livres, array( 1, 2 ) ), 'le titre d’une édition française, celui d’une édition russe' );
	$russes = array( 1 => er_test_livre_oeuvre( 'Мастер и Маргарита', array( 5 ), 'russe', '« Le Maître et Marguerite »' ) );
	egal( 'Le Maître et Marguerite', er_oeuvres_titres( $russes, array( 1 ) )['fr'], 'sans édition française, le titre français d’une édition russe' );
}

function test_oeuvres_identifiants() {
	egal( 'Q1061436', er_oeuvre_qid( 'https://www.wikidata.org/wiki/q1061436' ), 'Wikidata, depuis le lien' );
	egal( '', er_oeuvre_qid( 'Archipel' ), 'pas d’identifiant' );
	egal( 'cb12345678x', er_oeuvre_bnf( 'https://catalogue.bnf.fr/ark:/12148/CB12345678X' ), 'la BnF, depuis le lien ARK' );
}
