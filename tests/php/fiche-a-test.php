<?php
/**
 * La page d'un livre en piste A : les mots de la tête, de la scène, de l'index et de la rangée
 * (er-librairie/inc/fiche-mots.php).
 *
 * @package er-librairie
 */

/**
 * Un titre se compare sans accents, sans casse, sans guillemets ni astérisques ; l'élision reste.
 */
function test_fiche_a_un_titre_se_compare_a_sa_forme_simple() {
	egal( 'l\'archipel du goulag', er_fiche_norme( '*L’Archipel du Goulag*' ) );
	egal( er_fiche_norme( 'Le Premier Cercle' ), er_fiche_norme( 'Le premier cercle' ) );
	egal( 'архипелаг гулаг', er_fiche_norme( '« Архипелаг ГУЛаг »' ) );
	egal( 'солженицын', er_fiche_norme( 'Солженицын' ) );
	egal( 'еще', er_fiche_norme( 'Ещё' ), 'le ё se lit е' );
	egal( 'soljenitsyne', er_fiche_norme( 'Soljénitsyne' ) );
}

/**
 * Un moment de vidéo se dit en minutes et secondes, puis en heures et minutes.
 */
function test_fiche_a_un_moment_de_video() {
	egal( '0 min 53', er_fiche_temps( 53.3 ) );
	egal( '2 min 05', er_fiche_temps( 125 ) );
	egal( '1 h 02', er_fiche_temps( 3725 ) );
	egal( '0 min 00', er_fiche_temps( -4 ) );
}

/**
 * Les lignes qui redisent la fiche s'en vont ; une vraie phrase reste, même courte, même avec une date.
 */
function test_fiche_a_les_redites_de_la_presentation() {
	$archipel = array( 'L’Archipel du Goulag', 'Fayard', 'Points poche', 'Natalia Soljénitsyne', 'Alexandre Soljenitsyne' );
	vrai( er_fiche_redite( 'Traduit du russe, préface inédite de Natalia Soljénitsyne, Fayard, collection Points poche n° 3281, 2011, 910 p.', $archipel ), 'la ligne d’édition de L’Archipel' );
	vrai( er_fiche_redite( 'Éditions La Coopérative, 2021.', array( 'Éditions La Coopérative' ) ), 'l’éditeur et l’année' );
	vrai( ! er_fiche_redite( 'Prix Nobel de littérature 1970.', $archipel ), 'un prix n’est pas une redite' );
	vrai( ! er_fiche_redite( 'Роман', $archipel ), 'un mot sans renseignement n’en est pas une' );
	vrai( ! er_fiche_redite( 'Choisis et traduits du russe, du biélorusse, du polonais, du tchèque, du slovaque, du bulgare et de l’ukrainien par Louis Leger, avec des gravures d’Ivan Bilibine.', array( 'Louis Léger', 'Ivan Bilibine' ) ), 'une vraie phrase reste' );
	vrai( ! er_fiche_redite( 'Publié en 1882, ce livre intitulé « Recueil de contes populaires slaves » n’a jamais été réédité.', array( 'Éditions La Coopérative' ) ), 'une date dans une phrase' );
}

/**
 * Le contenu d'une citation passe en italique, ses guillemets restent en romain.
 */
function test_fiche_a_les_citations_en_italique() {
	egal( '50 ans : «&nbsp;<em>Aux millions de tués</em>&nbsp;»', str_replace( "\u{00A0}", '&nbsp;', er_fiche_citations( "50 ans : «\u{00A0}Aux millions de tués\u{00A0}»" ) ) );
	egal( 'Sans citation', er_fiche_citations( 'Sans citation' ) );
}

/**
 * Les titres des raisons de la rangée, et leurs mots dans la phrase.
 */
function test_fiche_a_les_raisons_de_la_rangee() {
	egal( 'Du même auteur', er_fiche_raison_titre( array( 'type' => 'auteur' ) ) );
	egal( 'Sur Alexandre Soljenitsyne', er_fiche_raison_titre( array( 'type' => 'sur-auteur', 'sur' => 'Sur Alexandre Soljenitsyne', 'titre' => 'Ce qu’on a écrit sur Soljenitsyne' ) ) );
	egal( 'Les mêmes années : l’après-guerre et le Dégel, 1945-1964', er_fiche_raison_titre( array( 'type' => 'epoque', 'sur' => 'Les mêmes années', 'titre' => 'L’après-guerre et le Dégel, 1945-1964' ) ) );
	egal( 'Dans le même rayon : dès 9 ans', er_fiche_raison_titre( array( 'type' => 'rayon', 'sur' => 'Dans le même rayon', 'titre' => 'Dès 9 ans' ) ) );
	egal( 'De la même main : Louis Martinez', er_fiche_raison_titre( array( 'type' => 'traduction', 'sur' => 'De la même main', 'titre' => 'Louis Martinez' ) ) );
	egal( 'Cités dans la présentation', er_fiche_raison_titre( array( 'type' => 'cite' ), 2 ) );
	egal( 'Les mêmes lieux : l’Ukraine', er_fiche_raison_titre( array( 'type' => 'sujet', 'sur' => 'Les mêmes lieux', 'titre' => 'L’Ukraine' ) ) );
	$raisons = array(
		er_fiche_raison_mots( array( 'type' => 'rayon', 'sur' => 'Dans le même rayon' ) ),
		er_fiche_raison_mots( array( 'type' => 'epoque', 'sur' => 'Écrits à la même époque' ) ),
		er_fiche_raison_mots( array( 'type' => 'sujet', 'sur' => 'Les mêmes lieux' ) ),
	);
	egal( 'Le même rayon, la même époque, les mêmes lieux.', er_fiche_phrase_raisons( $raisons ) );
	egal( 'Du même auteur, les mêmes années, le même thème.', er_fiche_phrase_raisons( array( er_fiche_raison_mots( array( 'type' => 'auteur' ) ), er_fiche_raison_mots( array( 'type' => 'epoque', 'sur' => 'Les mêmes années' ) ), er_fiche_raison_mots( array( 'type' => 'sujet', 'sur' => 'Sur le même thème' ) ), '' ) ) );
	egal( 'Sur Alexandre Soljenitsyne.', er_fiche_phrase_raisons( array( er_fiche_raison_mots( array( 'type' => 'sur-auteur', 'sur' => 'Sur Alexandre Soljenitsyne' ) ) ) ) );
}

/**
 * Un passage commence deux sous-titres avant celui qui nomme le livre, et s'arrête douze après.
 */
function test_fiche_a_le_passage_d_une_video() {
	$cues = array();
	for ( $i = 0; $i < 30; $i++ ) {
		$cues[] = array( 'a' => $i * 3.5 );
	}
	$p = er_fiche_passage( $cues, 5 );
	egal( 3, $p['de'] );
	egal( 17, $p['a'] );
	egal( 10.5, $p['debut'] );
	egal( 63.0, $p['fin'] );
	$p = er_fiche_passage( $cues, 25 );
	egal( 29, $p['a'] );
	egal( 0.0, $p['fin'], 'jusqu’au bout' );
	egal( -1, er_fiche_passage( array(), 4 )['a'] );
}

/**
 * « de » devant un titre : l'article d'un titre fait d'un nom commun, sinon la contraction du moteur.
 */
function test_fiche_a_de_devant_un_titre() {
	egal( 'de l’{{Anthologie de la poésie russe}}', er_fiche_de_titre( 'Anthologie de la poésie russe' ) );
	egal( 'du {{Journal de La Roue Rouge}}', er_fiche_de_titre( 'Journal de La Roue Rouge' ) );
	egal( 'des {{Contes populaires slaves}}', er_fiche_de_titre( 'Contes populaires slaves' ) );
	egal( 'du {{Premier Cercle}}', er_fiche_de_titre( 'Le Premier Cercle' ) );
	egal( 'de {{Sartre et l’URSS}}', er_fiche_de_titre( 'Sartre et l’URSS' ) );
}

/**
 * Une série se reconnaît au début commun des titres, de trois mots au moins.
 */
function test_fiche_a_une_serie_par_le_debut_du_titre() {
	$autres = array(
		1 => 'Anthologie de la poésie russe – XIXe siècle',
		2 => 'Anthologie de la poésie russe, la renaissance du XXe siècle',
		3 => 'Anthologie de la poésie russe du début du XXIe siècle',
		4 => 'Poésie russe',
	);
	$s      = er_fiche_serie( 'Anthologie de la poésie russe-XVIIIe siècle', $autres );
	egal( 'Anthologie de la poésie russe', $s['tete'] );
	egal( array( 1, 2, 3 ), $s['titres'] );
	egal( '', er_fiche_serie( 'Le Premier Cercle', $autres )['tete'] );
}
