<?php
/**
 * Les métadonnées des vidéos (videos-donnees.php), de l'auteur d'un article (journal-auteurs.php) et des expositions
 * (donnees-structurees.php), 23 déc. 2026.
 *
 * @package editeurs-reunis
 */

/**
 * Un petit texte minuté : trois chapitres, deux paragraphes, une personne et un livre nommés.
 */
function er_test_texte_minute() {
	return array(
		'cues'        => array(
			array( 'a' => 0.5, 'b' => 4.0, 'fr' => 'Bonjour.', 'en' => 'Hello.', 'ru' => 'Здравствуйте.' ),
			array( 'a' => 4.2, 'b' => 60.0, 'fr' => 'J’ai lu *L’Archipel du Goulag* en secret.', 'en' => 'I read it.', 'ru' => 'Я читал.' ),
			array( 'a' => 61.0, 'b' => 130.0, 'fr' => 'Puis vint Memorial.', 'en' => 'Then Memorial.', 'ru' => 'Потом.' ),
			array( 'a' => 131.0, 'b' => 185.4, 'fr' => 'Fin.', 'en' => 'End.', 'ru' => 'Конец.' ),
		),
		'paragraphes' => array( 0, 2 ),
		'chapitres'   => array(
			array( 'cue' => 0, 'fr' => 'Lu en grand secret' ),
			array( 'cue' => 2, 'fr' => 'Memorial' ),
			array( 'cue' => 3, 'fr' => 'La fin' ),
		),
		'notes'       => array(
			array( 'cue' => 1, 'type' => 'livre', 'titre' => array( 'fr' => 'L’Archipel du Goulag' ), 'auteur' => array( 'fr' => 'Alexandre Soljenitsyne' ) ),
			array( 'cue' => 1, 'type' => 'livre', 'titre' => array( 'fr' => 'L’Archipel du Goulag' ), 'auteur' => array( 'fr' => 'Alexandre Soljenitsyne' ) ),
		),
	);
}

function test_videos_la_duree_au_format_iso() {
	egal( '', er_vid_duree_iso( 0 ) );
	egal( 'PT59S', er_vid_duree_iso( 59 ) );
	egal( 'PT1M', er_vid_duree_iso( 60 ) );
	egal( 'PT18M24S', er_vid_duree_iso( 1104.04 ) );
	egal( 'PT1H2M5S', er_vid_duree_iso( 3725 ) );
}

function test_videos_la_transcription_en_paragraphes() {
	$t = er_test_texte_minute();
	egal( "Bonjour. J’ai lu L’Archipel du Goulag en secret.\n\nPuis vint Memorial. Fin.", er_vid_transcription( $t ) );
	egal( array( 'fr', 'en', 'ru' ), er_vid_langues( $t ) );
	egal( 185.4, er_vid_fin( $t ) );
}

function test_videos_les_chapitres_en_moments_cles() {
	$clips = er_vid_extraits( er_test_texte_minute(), 'https://exemple.test/v/' );
	egal( 3, count( $clips ) );
	egal( array( 'Lu en grand secret', 0, 61, 'https://exemple.test/v/?t=0' ), array( $clips[0]['name'], $clips[0]['startOffset'], $clips[0]['endOffset'], $clips[0]['url'] ) );
	egal( array( 131, 186 ), array( $clips[2]['startOffset'], $clips[2]['endOffset'] ), 'le dernier finit avec la vidéo' );
	$un = er_test_texte_minute();
	$un['chapitres'] = array( array( 'cue' => 0, 'fr' => 'Tout' ) );
	egal( array(), er_vid_extraits( $un, 'https://exemple.test/v/' ), 'un seul chapitre : pas de moments clés' );
}

function test_videos_les_livres_nommes_une_fois() {
	$m = er_vid_mentions( er_test_texte_minute() );
	egal( 1, count( $m ) );
	egal( array( 'Book', 'L’Archipel du Goulag', 'Alexandre Soljenitsyne' ), array( $m[0]['@type'], $m[0]['name'], $m[0]['author']['name'] ) );
}

function test_videos_l_objet_video() {
	$v = er_vid_objet(
		array(
			'nom'     => 'Yves Hamant, L’Archipel lu en secret',
			'adresse' => 'https://exemple.test/v/',
			'date'    => '2026-12-01T10:00:00+01:00',
			'fichier' => 'https://exemple.test/v.mp4',
			'langue'  => 'fr',
			'texte'   => er_test_texte_minute(),
		)
	);
	egal( 'VideoObject', $v['@type'] );
	egal( 'PT3M5S', $v['duration'], 'la durée tirée du texte' );
	egal( array( 'en', 'ru' ), $v['subtitleLanguage'] );
	egal( 3, count( $v['hasPart'] ) );
	vrai( 0 === strpos( $v['description'], 'Bonjour.' ), 'sans chapô, le début de la transcription' );
	vrai( ! isset( $v['potentialAction'] ), 'des chapitres : pas besoin que Google les cherche' );
	$yt = er_vid_objet(
		array(
			'nom'        => 'Une rencontre',
			'adresse'    => 'https://exemple.test/r/',
			'youtube'    => 'mbhgGjQa6dw',
			'duree'      => 2520,
			'cherchable' => true,
		)
	);
	egal( 'https://www.youtube.com/embed/mbhgGjQa6dw', $yt['embedUrl'] );
	egal( 'https://i.ytimg.com/vi/mbhgGjQa6dw/maxresdefault.jpg', $yt['thumbnailUrl'][0] );
	egal( 'https://exemple.test/r/?t={seek_to_second_number}', $yt['potentialAction']['target'] );
	egal( 'ru', er_vid_langue_du_titre( 'Александр Скидан. Беседу с поэтом ведет Петр' ) );
}

/**
 * Des blocs d'article (er_jnl_blocs) : nom, texte.
 *
 * @param array $lignes [ nom, texte ].
 */
function er_test_blocs( $lignes ) {
	return array_map( fn( $l ) => array( 'nom' => $l[0], 'texte' => $l[1], 'html' => '<p>' . $l[1] . '</p>', 'bloc' => array( 'innerHTML' => '<p>' . $l[1] . '</p>' ) ), $lignes );
}

function test_journal_la_presentation_de_qui_signe() {
	$bio   = 'Georges Nivat, slavisant, essayiste, professeur honoraire à l’Université de Genève. Traducteur d’André Biély, Gogol, Siniavski.';
	$blocs = er_test_blocs(
		array(
			array( 'core/paragraph', 'Le texte de l’article, qui parle longuement de poésie et de Georges Nivat lui-même, professeur.' ),
			array( 'core/paragraph', 'La suite du texte.' ),
			array( 'core/paragraph', 'Noël 2024' ),
			array( 'core/separator', '' ),
			array( 'core/paragraph', $bio ),
			array( 'core/paragraph', 'Site internet nivat.free.fr' ),
		)
	);
	egal( array( 4, 5 ), er_jnl_bio_rangs( $blocs, 'Georges Nivat' ), 'la présentation et la ligne qui la suit' );
	egal( array( 4, 5 ), er_jnl_bio_rangs( array_merge( $blocs, er_test_blocs( array( array( 'core/paragraph', '[1] Une note.' ) ) ) ), 'Georges Nivat' ), 'des notes après elle' );
	egal( array(), er_jnl_bio_rangs( array_merge( $blocs, er_test_blocs( array( array( 'core/paragraph', str_repeat( 'Et le texte reprend ici, longuement, comme si de rien n’était. ', 6 ) ) ) ) ), 'Georges Nivat' ), 'au milieu du texte, elle en fait partie' );
	egal( array(), er_jnl_bio_rangs( $blocs, 'Yves Hamant' ), 'une autre signature' );
	$legende = er_test_blocs(
		array(
			array( 'core/image', '' ),
			array( 'core/paragraph', 'Yves Hamant, auteur de ce billet, ici au Centre culturel Alexandre Soljenitsyne, tenant un exemplaire.' ),
		)
	);
	egal( array(), er_jnl_bio_rangs( $legende, 'Yves Hamant' ), 'la légende d’une photo' );
	$melange = er_test_blocs( array( array( 'core/paragraph', 'Yves Hamant. Photographies prises à Zagorsk en 1966. Professeur émérite d’études slaves, Yves Hamant fut le premier traducteur.' ) ) );
	egal( array(), er_jnl_bio_rangs( $melange, 'Yves Hamant' ), 'une légende mêlée à la présentation : on n’y touche pas' );
	$citation = er_test_blocs( array( array( 'core/paragraph', str_repeat( 'Le texte. ', 12 ) ), array( 'core/quote', $bio ), array( 'core/image', '' ) ) );
	egal( array( 1 ), er_jnl_bio_rangs( $citation, 'Georges Nivat' ), 'une présentation en citation, son portrait après' );
	$sans  = er_jnl_sans_bio( $blocs, array( 4, 5 ) );
	egal( 3, count( $sans ), 'le filet part avec elle' );
}

function test_journal_la_presentation_en_texte() {
	egal( "Georges Nivat, traducteur de *Docteur Jivago*.\nGenève\n\nSite internet", er_jnl_bio_texte( array( '<p>Georges Nivat , traducteur de <em>Docteur Jivago</em>.<br>Genève</p>', '<p>Site internet</p>' ) ) );
	egal( 'Yves Hamant, premier traducteur de *L’Archipel du goulag*, a été un maillon.', er_jnl_bio_texte( array( '<p><em>Yves Hamant, premier traducteur de </em>L’Archipel du goulag<em>, a été un maillon.</em></p>' ) ), 'tout en italique : le titre seul y reste' );
	egal( 'Cécile Vaissié est professeur des universités à Rennes 2.', er_jnl_bio_texte( array( '<p><em>Cécile Vaissié est professeur des universités à Rennes 2.</em></p>' ) ) );
	egal( "Un.\n\nDeux.", er_jnl_bio_texte( array( '<blockquote class="wp-block-quote"><p>Un.</p><p>Deux.</p></blockquote>' ) ), 'une citation, paragraphe par paragraphe' );
	vrai( er_jnl_cyrillique( 'Никита Струве, издатель' ), 'en russe' );
	vrai( ! er_jnl_cyrillique( 'Nikita Struve, éditeur' ), 'en français' );
}
