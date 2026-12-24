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

function test_un_texte_deja_cale_garde_sa_coupe() {
	$vtt   = "WEBVTT - répliques\n\nNOTE paragraphe\n\n00:00:35.000 --> 00:00:38.200\nEn l’an 1949, nous sommes tombés, quelques amis et moi,\n\n00:00:38.300 --> 00:00:41.000\nsur une note remarquable.\n\nNOTE paragraphe\n\n00:00:43.000 --> 00:00:44.000\nPoissons ou tritons ?";
	$texte = er_media_texte_lire( $vtt );
	egal( 3, count( $texte['cues'] ), 'une réplique par sous-titre, même au milieu d’une phrase' );
	egal( array( 35.0, 38.2 ), array( $texte['cues'][0]['a'], $texte['cues'][0]['fin'] ) );
	egal( array( 0, 2 ), $texte['paragraphes'], 'les paragraphes que donne le fichier' );
	$sans = er_media_texte_lire( str_replace( ' - répliques', '', $vtt ) );
	egal( 2, count( $sans['cues'] ), 'un WebVTT ordinaire se recoud toujours en phrases' );
}

function test_les_espaces_insecables_du_fichier_restent() {
	$vtt   = "WEBVTT - répliques\n\n00:00:01.000 --> 00:00:02.000\n«\u{202F}*Quand  donc\u{202F}?*\u{202F}»\n\n00:00:02.000 --> 00:00:03.000\nÉpisode\u{00A0}3\u{00A0}: \tLe roman";
	$texte = er_media_texte_lire( $vtt );
	egal( "«\u{202F}*Quand donc\u{202F}?*\u{202F}»", $texte['cues'][0]['fr'], 'la ponctuation tient à son mot' );
	egal( "Épisode\u{00A0}3\u{00A0}: Le roman", $texte['cues'][1]['fr'], 'seules les espaces ordinaires se resserrent' );
}

function test_un_paquet_complete_un_episode_qui_a_son_fichier() {
	$dossier = sys_get_temp_dir();
	$vtt     = "WEBVTT - répliques\n\n00:00:01.000 --> 00:00:02.000\nLa prison ne serait pas pour moi un gouffre.";
	file_put_contents( $dossier . '/er-essai.vtt', $vtt );
	er_test_article(
		921,
		array(
			'post_type'    => 'er_media',
			'post_content' => '<!-- wp:paragraph --><p>Après des jours entiers d’instruction.</p><!-- /wp:paragraph -->',
			'metas'        => array(
				'er_ident' => 'soundcloud:episode-5-premiere-cellule',
				'er_lien'  => 'https://exemple.org/uploads/a-livre-ouvert-05.mp3',
			),
		)
	);
	$GLOBALS['er_test_get_posts'] = array( get_post( 921 ) );
	$entree                       = array(
		'genre'         => 'podcast',
		'ident'         => 'soundcloud:episode-5-premiere-cellule',
		'transcription' => 'er-essai.vtt',
		'relu'          => true,
		'generique'     => 'Musique : Guillaume Revillon & Léo Westphal.',
	);
	egal( 'complété (921) : son texte, 1 répliques, 1 paragraphes, 0 personnes et livres nommés ; son générique', er_media_poser_episode( $entree, $dossier, '' ) );
	egal( 'La prison ne serait pas pour moi un gouffre.', er_media_texte_relu( 921 )['cues'][0]['fr'], 'le texte se montre' );
	vrai( false !== strpos( get_post_field( 'post_content', 921 ), '<p>Après des jours entiers d’instruction.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Musique : Guillaume Revillon &amp; Léo Westphal.</p>' ), 'le générique, sous la présentation' );
	er_media_poser_episode( $entree, $dossier, '' );
	egal( 1, substr_count( get_post_field( 'post_content', 921 ), 'Musique' ), 'une seule fois' );

	// Un mot corrigé dans la fiche : le paquet suivant n'y touche plus.
	update_post_meta( 921, 'er_texte_source', str_replace( 'gouffre', 'abîme', $vtt ) );
	egal( 'complété (921) : son texte a été corrigé dans la fiche, laissé tel quel', er_media_poser_episode( $entree, $dossier, '' ) );
	vrai( false !== strpos( get_post_meta( 921, 'er_texte_source', true ), 'abîme' ), 'la correction reste' );
	unset( $GLOBALS['er_test_get_posts'] );
	unlink( $dossier . '/er-essai.vtt' );
}

