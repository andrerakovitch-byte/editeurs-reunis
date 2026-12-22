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

/**
 * Un livre pour les propositions de BerdIAev.
 *
 * @param string $titre   Le titre.
 * @param int[]  $auteurs Les auteurs.
 * @param int    $oeuvre  Son œuvre.
 * @param array  $plus    Le reste : autour, uniforme, original, fr.
 */
function er_test_candidat( $titre, $auteurs, $oeuvre, $plus = array() ) {
	return array_merge(
		array(
			'titre'    => $titre,
			'fr'       => '',
			'auteurs'  => $auteurs,
			'langue'   => 'francais',
			'oeuvre'   => $oeuvre,
			'autour'   => array(),
			'uniforme' => '',
			'original' => '',
		),
		$plus
	);
}

function test_oeuvres_candidats_merejkovski_par_autour_de() {
	// Le cas de la bêta (22 déc.) : le même roman sous deux titres français, que le regroupement par titre n'a pas vu.
	$livres = array(
		10 => er_test_candidat( 'Le roman de Léonard de Vinci', array( 5 ), 100, array( 'autour' => array( 'leonard-de-vinci' ) ) ),
		11 => er_test_candidat( 'La Résurrection des Dieux', array( 5 ), 101, array( 'autour' => array( 'leonard-de-vinci' ) ) ),
		12 => er_test_candidat( 'Naissance des Dieux', array( 5 ), 102 ),
	);
	$c = er_oeuvres_candidats_calcul( 10, $livres );
	egal( 1, count( $c ), 'une seule proposition : le roman sur Léonard' );
	egal( 11, $c[0]['id'] ?? 0, 'La Résurrection des Dieux' );
	egal( array( 'autour' ), $c[0]['raisons'] ?? array(), 'par les personnes « Autour de »' );
}

function test_oeuvres_candidats_le_titre_uniforme_d_abord() {
	$livres = array(
		1 => er_test_candidat( 'L’Archipel du Goulag', array( 7 ), 1, array( 'uniforme' => 'Arhipelag GULag' ) ),
		2 => er_test_candidat( 'Архипелаг ГУЛаг', array( 7 ), 2, array( 'uniforme' => 'Arhipelag GULag', 'langue' => 'russe' ) ),
		3 => er_test_candidat( 'L’Archipel du Goulag', array( 7 ), 3 ),
	);
	$c = er_oeuvres_candidats_calcul( 1, $livres );
	egal( array( 2, 3 ), array_column( $c, 'id' ), 'le titre uniforme passe avant le même titre' );
	egal( array( 'uniforme' ), $c[0]['raisons'], 'par le titre uniforme' );
}

function test_oeuvres_candidats_ni_autres_auteurs_ni_meme_oeuvre_ni_refus() {
	$livres = array(
		1 => er_test_candidat( 'Poèmes', array( 3 ), 1 ),
		2 => er_test_candidat( 'Poèmes', array( 4 ), 2 ),
		3 => er_test_candidat( 'Poèmes', array( 3 ), 1 ),
		4 => er_test_candidat( 'Poèmes', array( 3 ), 4 ),
	);
	egal( array( 4 ), array_column( er_oeuvres_candidats_calcul( 1, $livres ), 'id' ), 'autres auteurs, même œuvre : rien' );
	egal( array(), er_oeuvres_candidats_calcul( 1, $livres, array( er_oeuvres_paire( 4, 1 ) => '2026-12-22' ) ), 'un refus gardé ne revient pas' );
	egal( array(), er_oeuvres_candidats_calcul( 1, array( 1 => er_test_candidat( 'Poèmes', array(), 1 ), 2 => er_test_candidat( 'Poèmes', array(), 2 ) ) ), 'sans auteur, pas de proposition' );
}

function test_oeuvres_candidats_une_proposition_par_oeuvre() {
	$livres = array(
		1 => er_test_candidat( 'Récits de la Kolyma', array( 8 ), 1 ),
		2 => er_test_candidat( 'Récits de la Kolyma', array( 8 ), 9 ),
		3 => er_test_candidat( 'Récits de la Kolyma', array( 8 ), 9 ),
	);
	egal( array( 2 ), array_column( er_oeuvres_candidats_calcul( 1, $livres ), 'id' ), 'deux éditions de la même autre œuvre : une proposition' );
}

function test_oeuvres_ecarts_entre_editions() {
	$facettes = array(
		10 => array( 'er_sujet' => array( 1, 2 ), 'product_cat' => array( 5 ) ),
		11 => array( 'er_sujet' => array( 1, 2, 3 ), 'product_cat' => array( 5 ) ),
	);
	egal( array( 'er_sujet' => array( 3 ) ), er_oeuvre_ecarts( $facettes ), 'Orthodoxie n’est que sur l’édition de 1926' );
	egal( array(), er_oeuvre_ecarts( array( 10 => $facettes[10] ) ), 'une seule édition : pas d’écart' );
}

function test_oeuvres_fusion_complete_les_manques() {
	$garde    = array( 'er_titre_ru' => 'Воскресшие боги', 'er_wikidata' => '', 'description' => '' );
	$absorbee = array( 'er_titre_ru' => 'Autre', 'er_wikidata' => 'Q42', 'description' => 'Le roman de Léonard.' );
	egal( array( 'er_wikidata' => 'Q42', 'description' => 'Le roman de Léonard.' ), er_oeuvre_meta_fusion( $garde, $absorbee ), 'ce qui manque vient de l’autre, rien n’est écrasé' );
}

function test_oeuvres_laquelle_garder() {
	egal( 2, er_oeuvres_laquelle_garder( array( 'id' => 1, 'editions' => 1, 'remplie' => 1 ), array( 'id' => 2, 'editions' => 2, 'remplie' => 0 ) ), 'la plus éditée' );
	egal( 1, er_oeuvres_laquelle_garder( array( 'id' => 1, 'editions' => 1, 'remplie' => 1 ), array( 'id' => 2, 'editions' => 1, 'remplie' => 0 ) ), 'puis la remplie' );
	egal( 3, er_oeuvres_laquelle_garder( array( 'id' => 5, 'editions' => 1, 'remplie' => 0 ), array( 'id' => 3, 'editions' => 1, 'remplie' => 0 ) ), 'puis la plus ancienne' );
}

function test_oeuvres_choix_et_paire() {
	egal( 123, er_oeuvre_choix_id( 'La Résurrection des dieux — Dmitri Merejkovski (n° 123)' ), 'le numéro de la liste' );
	egal( 0, er_oeuvre_choix_id( 'La Résurrection des dieux' ), 'un titre tapé sans numéro' );
	egal( '4-9', er_oeuvres_paire( 9, 4 ), 'la paire dans un ordre fixe' );
}

function test_oeuvres_candidats_pas_les_volumes() {
	$livres = array(
		1 => er_test_candidat( 'Красное Колесо – Март Семнадцатого том 1', array( 7 ), 1, array( 'langue' => 'russe' ) ),
		2 => er_test_candidat( 'Красное Колесо – Март Семнадцатого том 2', array( 7 ), 2, array( 'langue' => 'russe' ) ),
	);
	egal( array(), er_oeuvres_candidats_calcul( 1, $livres ), 'deux tomes ne sont pas deux éditions' );
}

function test_oeuvres_le_titre_uniforme_reunit() {
	$livres = array(
		1 => array_merge( er_test_livre_oeuvre( 'Les abeilles grises', array( 9 ) ), array( 'uniforme_id' => 'bnf:80432609' ) ),
		2 => array_merge( er_test_livre_oeuvre( 'Серые пчелы', array( 9 ), 'russe' ), array( 'uniforme_id' => 'bnf:80432609' ) ),
		3 => array_merge( er_test_livre_oeuvre( 'Le pingouin', array( 9 ) ), array( 'uniforme_id' => 'bnf:11111111' ) ),
	);
	egal( array( array( 'ids' => array( 1, 2 ), 'oeuvres' => array() ) ), er_oeuvres_regrouper( $livres )['groupes'], 'la même notice d’œuvre de la BnF : la même œuvre, sans titre français à comparer' );
}

function test_oeuvres_candidats_par_la_notice_d_oeuvre() {
	$livres = array(
		1 => er_test_candidat( 'L’Archipel du Goulag', array( 7 ), 1, array( 'uniforme' => 'Arhipelag GULAG', 'uniforme_id' => 'bnf:12005128' ) ),
		2 => er_test_candidat( 'Архипелаг ГУЛаг', array( 7 ), 2, array( 'uniforme' => 'Arkhipelag GULag', 'uniforme_id' => 'bnf:12005128' ) ),
	);
	egal( array( 'uniforme' ), er_oeuvres_candidats_calcul( 1, $livres )[0]['raisons'] ?? array(), 'le même identifiant suffit, même translittéré autrement' );
}

function test_oeuvre_page_les_mots_de_la_tete() {
	egal( 'en russe', er_oeuvre_en_langue( 'En russe' ), 'le terme dit déjà « En »' );
	egal( 'en anglais', er_oeuvre_en_langue( 'Anglais' ), 'un nom de langue nu prend « en »' );
	egal( 'bilingue russe-français', er_oeuvre_en_langue( 'Bilingue russe-français' ) );
	egal( 'en slavon d’Église', er_oeuvre_en_langue( 'Slavon d’Église' ), 'seule l’initiale passe en bas de casse' );
	egal( 'en français et en russe', er_oeuvre_liste( array( 'en français', 'en russe' ) ) );
	egal( 'A, B et C', er_oeuvre_liste( array( 'A', 'B', '', 'C' ) ), 'les vides tombent' );
	egal( 'd’', er_oeuvre_de( 'Alexandre Soljenitsyne' ) );
	egal( 'de ', er_oeuvre_de( 'Iouri Mamleïev' ), 'Iouri se dit avec une consonne' );
	egal( 'de ', er_oeuvre_de( 'Fiodor Dostoïevski' ) );
}

function test_oeuvre_page_la_presentation_sans_l_edition() {
	$html = "<p>Traduit du russe, préface inédite de Natalia Soljénitsyne</p>\n\n<p>Fayard, collection Points poche n° 3281, 910 p.</p>\n\n<p>Immense fresque de l’univers concentrationnaire soviétique, écrite dans la clandestinité, à partir des milliers de lettres et de témoignages reçus après la publication d’<em>Une journée d’Ivan Denissovitch</em>.</p>";
	$texte = er_oeuvre_sans_edition( $html );
	vrai( false === strpos( $texte, 'Traduit' ), 'la traduction est celle d’une édition' );
	vrai( false === strpos( $texte, '910 p.' ), 'la collection et les pages aussi' );
	vrai( false !== strpos( $texte, '<em>Une journée d’Ivan Denissovitch</em>' ), 'la présentation reste, avec son italique' );
	egal( 'Une phrase courte, sans point', er_oeuvre_sans_edition( 'Une phrase courte, sans point' ), 'un paragraphe court qui ne parle pas de l’édition reste' );
	egal( 'Texte abrégé, traduit par X.', er_oeuvre_phrase( 'texte abrégé, traduit par X' ) );
}

