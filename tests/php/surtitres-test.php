<?php
/**
 * La page d'une vidéo longue (theme/editeurs-reunis/inc/surtitres.php) et la vidéo seule d'une vidéo couchée
 * (er-librairie/inc/medias.php) : le texte, les données des surtitres, les chapitres, les cartons.
 *
 * @package editeurs-reunis
 */

function test_surtitres_la_video_seule_d_une_video_couchee() {
	er_test_article(
		911,
		array(
			'post_type' => 'er_media',
			'metas'     => array( 'er_lien' => 'https://exemple.org/gouriev.mp4' ),
		)
	);
	egal( 'https://exemple.org/gouriev.mp4', er_media_video_seule( 911 ) );
	er_test_article(
		912,
		array(
			'post_type' => 'er_media',
			'metas'     => array(
				'er_lien'     => 'https://exemple.org/gouriev-fr.mp4',
				'er_versions' => "fr | https://exemple.org/gouriev-fr.mp4\nen | https://exemple.org/gouriev-en.mp4",
			),
		)
	);
	egal( '', er_media_video_seule( 912 ), 'une version sous-titrée n’est pas la vidéo seule' );
	er_test_article(
		913,
		array(
			'post_type' => 'er_media',
			'metas'     => array(
				'er_lien'   => 'https://exemple.org/reel.mp4',
				'er_format' => 'vertical',
			),
		)
	);
	egal( '', er_media_video_seule( 913 ), 'un Reel n’a pas de page à surtitres' );
	er_test_article(
		914,
		array(
			'post_type' => 'er_media',
			'metas'     => array( 'er_lien' => 'https://www.youtube.com/watch?v=abc' ),
		)
	);
	egal( '', er_media_video_seule( 914 ), 'une vidéo YouTube non plus' );
}

function test_surtitres_la_page_s_il_y_a_la_video_seule_et_le_texte() {
	er_test_article(
		915,
		array(
			'post_type' => 'er_media',
			'metas'     => array(
				'er_lien'  => 'https://exemple.org/gouriev.mp4',
				'er_ident' => 'entretien-gouriev',
			),
		)
	);
	egal( 'https://exemple.org/gouriev.mp4', er_surtitres_video( 915 ) );
	er_test_article(
		916,
		array(
			'post_type' => 'er_media',
			'metas'     => array( 'er_lien' => 'https://exemple.org/sans-texte.mp4' ),
		)
	);
	egal( '', er_surtitres_video( 916 ), 'sans texte minuté, la page ordinaire' );
}

function test_surtitres_le_texte_de_l_entretien() {
	er_test_article( 917, array( 'metas' => array( 'er_ident' => 'entretien-gouriev' ) ) );
	$t = er_media_texte_minute( 917 );
	egal( 4, count( $t['chapitres'] ), 'quatre chapitres' );
	egal( 2, count( $t['cartons'] ), 'le titre et la fin' );
	$html = er_surtitres_texte( $t, 'fr' );
	egal( 4, substr_count( $html, '<h3 class="er-st-chapitre"' ), 'un intertitre par chapitre' );
	vrai( false !== strpos( $html, 'id="er-st-ch-1">La première lecture</h3>' ), 'le premier chapitre' );
	egal( count( $t['cues'] ), substr_count( $html, 'class="er-st-vers"' ), 'chaque réplique, une fois' );
	vrai( false !== strpos( $html, '<p class="er-st-question"><a class="er-st-vers" href="#er-salle" data-i="0" data-a="1.17">Bonjour, Sergueï Maratovitch.</a>' ), 'la question de Mélanie, en italique' );
	vrai( false !== strpos( $html, '<em>L’Archipel du Goulag</em>' ), 'les titres d’œuvres en italique' );
	vrai( false !== strpos( er_surtitres_texte( $t, 'ru' ), 'Добрый день, Сергей Маратович.' ), 'en russe' );
	vrai( false !== strpos( $html, 'er-st-note-livre' ), 'l’encart du livre' );
}

function test_surtitres_les_donnees_du_script() {
	er_test_article( 918, array( 'metas' => array( 'er_ident' => 'entretien-gouriev' ) ) );
	$t = er_media_texte_minute( 918 );
	$d = er_surtitres_donnees( $t, 'en' );
	egal( count( $t['cues'] ), count( $d['cues'] ) );
	egal( 'Hello, Sergei Maratovich.', $d['cues'][0]['t'] );
	vrai( $d['cues'][0]['q'], 'une question' );
	vrai( $d['cues'][0]['b'] > $d['cues'][0]['a'], 'une fin après le début' );
	egal( 4, count( $d['chapitres'] ) );
	egal( (float) $t['cues'][18]['a'], $d['chapitres'][1], 'le deuxième chapitre commence à sa question' );
	egal( 'bande', $d['cartons'][0]['forme'] );
	egal( 'Sergei Guriev', $d['cartons'][0]['grand'][0]['t'] );
	egal( 'pervenche', $d['cartons'][0]['grand'][0]['c'] );
	egal( 'plein', $d['cartons'][1]['forme'] );
	egal( 'Спасибо', er_surtitres_donnees( $t, 'ru' )['cartons'][1]['grand'][0]['t'] );
	$avant = -1;
	foreach ( $d['cues'] as $c ) {
		vrai( $c['a'] >= $avant, 'dans l’ordre du temps' );
		$avant = $c['a'];
	}
}

function test_surtitres_les_cartons_et_les_chapitres_se_tiennent() {
	foreach ( glob( ER_RACINE . '/plugin/er-librairie/donnees/reels/*.json' ) as $fichier ) {
		$t = json_decode( (string) file_get_contents( $fichier ), true );
		$n = count( $t['cues'] );
		$fin = 0;
		foreach ( $t['cues'] as $i => $c ) {
			if ( isset( $c['b'] ) ) {
				vrai( $c['a'] >= $fin && $c['b'] > $c['a'], basename( $fichier ) . ' : la réplique ' . $i . ' suit la précédente' );
				$fin = $c['b'];
			}
		}
		foreach ( $t['chapitres'] ?? array() as $h ) {
			vrai( $h['cue'] >= 0 && $h['cue'] < $n && '' !== $h['fr'] && '' !== $h['en'] && '' !== $h['ru'], basename( $fichier ) . ' : un chapitre accroché, en trois langues' );
		}
		foreach ( $t['cartons'] ?? array() as $c ) {
			vrai( $c['a'] > $c['de'] && in_array( $c['forme'], array( 'bande', 'plein' ), true ), basename( $fichier ) . ' : un carton' );
		}
	}
}

function test_surtitres_le_titre_et_le_chapo_dans_les_autres_langues() {
	er_test_article( 920, array( 'metas' => array( 'er_ident' => 'entretien-gouriev' ) ) );
	$t = er_media_texte_minute( 920 );
	egal( 'Сергей Гуриев, читатель Солженицына', $t['titre']['ru'] );
	vrai( false !== strpos( er_surtitres_morceau( $t['chapo']['en'] ), '<em>The Gulag Archipelago</em>' ), 'le titre d’œuvre en italique' );
}

function test_les_entretiens_ont_leur_section_sur_nos_videos() {
	$serie = (object) array(
		'term_id'     => 41,
		'name'        => 'Entretiens',
		'slug'        => 'entretiens',
		'description' => '',
	);
	$autre = (object) array(
		'term_id' => 42,
		'name'    => 'Lectures',
		'slug'    => 'lectures',
	);
	er_test_article(
		931,
		array(
			'post_type' => 'er_media',
			'metas'     => array(
				'er_ident' => 'entretien-gouriev',
				'er_lien'  => 'https://exemple.org/gouriev.mp4',
			),
		)
	);
	er_test_article( 932, array( 'post_type' => 'er_media', 'metas' => array( 'er_lien' => 'https://www.youtube.com/watch?v=a' ) ) );
	er_test_article( 933, array( 'post_type' => 'er_media', 'metas' => array( 'er_lien' => 'https://www.youtube.com/watch?v=b' ) ) );
	er_test_article( 934, array( 'post_type' => 'er_media', 'metas' => array( 'er_lien' => 'https://www.youtube.com/watch?v=c' ) ) );
	$GLOBALS['er_test_termes_de'][931]['er_serie'] = array( $serie );
	$GLOBALS['er_test_termes_de'][932]['er_serie'] = array( $serie );
	$GLOBALS['er_test_termes_de'][933]['er_serie'] = array( $autre );
	$posts  = array_map( 'get_post', array( 931, 932, 933, 934 ) );
	$series = er_pv_series_entretiens( $posts );
	egal( array( 41 ), array_keys( $series ), 'une section : la série qui a un entretien' );
	egal( array( 931, 932 ), array_map( fn( $p ) => $p->ID, $series[41]['posts'] ), 'avec les autres vidéos de la série' );
	unset( $GLOBALS['er_test_termes_de'][931], $GLOBALS['er_test_termes_de'][932], $GLOBALS['er_test_termes_de'][933] );
}

function test_surtitres_les_questions_de_l_entretien() {
	$t = json_decode( file_get_contents( dirname( __DIR__, 2 ) . '/plugin/er-librairie/donnees/reels/entretien-gouriev.json' ), true );
	$q = er_surtitres_questions( $t, 'fr' );
	egal( array( 0, 18, 38, 51 ), array_column( $q, 'cue' ), 'les quatre questions, au début de leurs chapitres' );
	egal( 'Pourriez-vous nous dire quand vous avez lu *L’Archipel du Goulag* pour la première fois et quelle impression il vous a faite ?', $q[0]['t'], 'la phrase qui demande, sans le bonjour' );
	egal( 'Le temps de *L’Archipel* est-il révolu ?', $q[3]['t'], 'sans « Une dernière question. »' );
	$ru = er_surtitres_questions( $t, 'ru' );
	egal( 'Время «Архипелага» закончилось?', $ru[3]['t'], 'les guillemets d’un titre ne coupent pas la phrase' );

	$m = json_decode( file_get_contents( dirname( __DIR__, 2 ) . '/plugin/er-librairie/donnees/reels/entretien-markowicz.json' ), true );
	$qm = er_surtitres_questions( $m, 'fr' );
	foreach ( $qm as $x ) {
		vrai( ! empty( $m['cues'][ $x['cue'] ]['q'] ), 'chaque question est une réplique de l’intervieweuse' );
	}
	vrai( ! in_array( 'Alors, on change la question ?', array_column( $qm, 't' ), true ), 'pas les relances au fil d’une réponse' );
	vrai( in_array( 'Quels sont les cinq livres que vous recommanderiez à un lecteur francophone ? C’est peut-être une tâche impossible ?', array_column( $qm, 't' ), true ), 'les cinq livres' );

	$d = er_surtitres_donnees( $t, 'en' );
	egal( 4, count( $d['questions'] ), 'les questions, pour la frise' );
	egal( 'And how did the book influence your life?', $d['questions'][2]['t'] );
	$html = er_surtitres_texte( $t, 'fr' );
	vrai( false !== strpos( $html, '<div class="er-st-para" id="er-st-q-2">' ), 'chaque question a son ancre, pour le sommaire' );
	$h  = json_decode( file_get_contents( dirname( __DIR__, 2 ) . '/plugin/er-librairie/donnees/reels/entretien-hamant.json' ), true );
	$qh = er_surtitres_questions( $h, 'fr' );
	egal( array( 0, 12, 25 ), array_column( $qh, 'cue' ), 'trois questions, sans le « Merci beaucoup » de la fin' );
	egal( 'Pourriez-vous nous raconter quand vous avez lu *L’Archipel du Goulag* et quelle impression cette lecture a produite sur vous ?', $qh[0]['t'] );
}
