<?php
/**
 * Le texte d'un podcast (er-librairie/inc/medias-texte.php) : un fichier de sous-titres recousu en phrases et en
 * paragraphes, les personnes et les livres nommés.
 *
 * @package er-librairie
 */

function test_texte_srt_recousu_en_phrases() {
	$srt   = "1\n00:00:00,500 --> 00:00:02,000\nEn 1958, Soljenitsyne commence\n\n2\n00:00:02,100 --> 00:00:04,000\nun livre qu’il ne devait pas écrire.\n\n3\n00:00:06,000 --> 00:00:08,500\nPersonne ne le sait ?\n\n4\n00:00:08,600 --> 00:00:10,000\n<i>Presque</i> personne.";
	$texte = er_media_texte_lire( $srt );
	egal( 3, count( $texte['cues'] ), 'trois phrases' );
	egal( 0.5, $texte['cues'][0]['a'] );
	egal( 'En 1958, Soljenitsyne commence un livre qu’il ne devait pas écrire.', $texte['cues'][0]['fr'] );
	egal( 'Presque personne.', $texte['cues'][2]['fr'], 'les balises ôtées' );
	egal( array( 0, 1 ), $texte['paragraphes'], 'un paragraphe après le silence de deux secondes' );
}

function test_texte_vtt_et_heures() {
	$vtt   = "WEBVTT\n\n01:02:03.250 --> 01:02:05.000\nUne heure plus tard.\n\n62:10.000 --> 62:12.000\nEncore.";
	$texte = er_media_texte_lire( $vtt );
	egal( 3723.25, $texte['cues'][0]['a'] );
	egal( 3730.0, $texte['cues'][1]['a'] );
}

function test_texte_json_des_reels_garde_tel_quel() {
	$texte = er_media_texte_lire( '{"cues":[{"a":0.3,"fr":"Bonjour."}],"paragraphes":[0],"notes":[{"cue":0,"type":"personne","nom":{"fr":"Iouri Annenkov"}}]}' );
	egal( 'Bonjour.', $texte['cues'][0]['fr'] );
	egal( 1, count( $texte['notes'] ) );
	egal( null, er_media_texte_lire( "  \n " ) );
	egal( null, er_media_texte_lire( 'du texte sans temps' ) );
}

function test_texte_notes_personnes_en_entier_et_livres() {
	$cues  = array(
		array( 'fr' => 'Soljenitsyne seul ne compte pas.' ),
		array( 'fr' => 'Alexandre Soljenitsyne écrit, caché.' ),
		array( 'fr' => 'Puis paraît l’Archipel du goulag, à Paris.' ),
		array( 'fr' => 'Alexandre  Soljenitsyne, encore.' ),
	);
	$notes = er_media_texte_notes( $cues, array( 'Alexandre Soljenitsyne', 'Soljenitsyne', 'Nikita Struve' ), array( array( 'L’Archipel du Goulag', 'Alexandre Soljenitsyne' ) ) );
	egal( 2, count( $notes ) );
	egal( array( 1, 'personne' ), array( $notes[0]['cue'], $notes[0]['type'] ), 'nommé en entier, la première fois' );
	egal( array( 2, 'livre' ), array( $notes[1]['cue'], $notes[1]['type'] ), 'le titre, sans les majuscules' );
}
