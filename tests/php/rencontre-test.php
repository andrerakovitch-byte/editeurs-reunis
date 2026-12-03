<?php
/**
 * La page d'une rencontre (inc/rencontre.php) : la phrase, la barre de réservation, la vidéo, le texte de la rencontre.
 *
 * @package editeurs-reunis
 */

/**
 * Un texte minuté pour les essais : trois passages, deux chapitres, qui parle.
 */
function er_test_texte_rencontre() {
	return array(
		'cues'        => array(
			array( 'a' => 0.5, 'b' => 4.0, 'fr' => 'Bonsoir à tous.', 'en' => 'Good evening, everyone.', 'ru' => 'Добрый вечер.', 'qui' => 'Tatiana Victoroff' ),
			array( 'a' => 4.2, 'b' => 9.0, 'fr' => 'Nous accueillons Maria Matalaev.', 'en' => 'We welcome Maria Matalaev.', 'ru' => 'У нас в гостях Мария Маталаева.' ),
			array( 'a' => 70.0, 'b' => 75.5, 'fr' => 'J’ai traduit *À deux* en un an.', 'en' => 'I translated *À deux* in a year.', 'ru' => 'Я перевела книгу за год.', 'qui' => 'Maria Matalaev' ),
			array( 'a' => 76.0, 'b' => 80.0, 'fr' => 'Irina Antonovna m’a beaucoup aidée.', 'en' => 'Irina Antonovna helped me a lot.', 'ru' => 'Ирина Антоновна мне очень помогла.' ),
			array( 'a' => 3700.0, 'b' => 3705.0, 'fr' => 'Une question du public ?', 'en' => 'A question from the audience?', 'ru' => 'Вопрос из зала?', 'q' => true ),
		),
		'paragraphes' => array( 0, 2, 4 ),
		'chapitres'   => array(
			array( 'cue' => 0, 'a' => 0.5, 'fr' => 'L’accueil', 'en' => 'Welcome', 'ru' => 'Приветствие' ),
			array( 'cue' => 4, 'a' => 3700.0, 'fr' => 'Les questions du public', 'en' => 'Questions from the audience', 'ru' => 'Вопросы из зала' ),
		),
	);
}

function test_rencontre_la_phrase_a_venir_et_passee() {
	$an = (int) gmdate( 'Y' ) + 1;
	er_test_article(
		9301,
		array(
			'post_type'  => 'er_evenement',
			'post_title' => 'Rencontre avec l’historien Nicolas Werth',
			'metas'      => array( 'er_debut' => $an . '-11-30 19:00' ),
		)
	);
	$phrase = er_rcn_phrase( 9301 );
	vrai( 0 === strpos( $phrase, '<span class="er-rcn-quand">' ), 'la date d’abord, en gris' );
	vrai( false !== strpos( $phrase, "30\u{00A0}novembre " . $an . ", 19\u{00A0}h,</span> rencontre avec l’historien Nicolas Werth." ), 'puis le titre, en bas de casse au milieu de la phrase : ' . $phrase );

	er_test_article(
		9302,
		array(
			'post_type'  => 'er_evenement',
			'post_title' => 'Rencontre autour du livre À deux',
			'metas'      => array( 'er_debut' => '2026-09-21 18:30' ),
		)
	);
	$GLOBALS['er_test_termes_de'][9302]['er_intervenant'] = array( (object) array( 'name' => 'Maria Matalaev', 'slug' => 'maria-matalaev', 'term_id' => 1 ) );
	$phrase = er_rcn_phrase( 9302 );
	vrai( false !== strpos( $phrase, "21\u{00A0}septembre 2026, 18\u{00A0}h\u{00A0}30" ), 'passée : avec l’année' );
	vrai( false !== strpos( $phrase, 'rencontre autour du livre À deux, avec Maria Matalaev.' ), 'avec qui, quand le titre ne le dit pas : ' . $phrase );
}

function test_rencontre_la_tete_d_une_rencontre_passee_et_filmee() {
	er_test_article(
		9303,
		array(
			'post_type'  => 'er_evenement',
			'post_title' => 'Rencontre autour du livre À deux',
			'metas'      => array(
				'er_debut'  => '2026-09-21 18:30',
				'er_forme'  => 'Rencontre',
				'er_videos' => 'Rencontre | https://www.youtube.com/watch?v=52FgMmvkYKE',
			),
		)
	);
	$tete = er_rcn_bloc_tete( 9303 );
	vrai( false !== strpos( $tete, 'data-youtube="52FgMmvkYKE"' ), 'la vidéo YouTube en tête' );
	vrai( false !== strpos( $tete, 'https://i.ytimg.com/vi/52FgMmvkYKE/maxresdefault.jpg' ), 'avec l’image que montre YouTube' );
	vrai( false === strpos( $tete, '<iframe' ), 'YouTube ne se charge qu’au clic' );
	vrai( strpos( $tete, 'er-rcn-video' ) < strpos( $tete, 'er-rcn-phrase' ), 'la vidéo, puis la phrase' );
	vrai( false === strpos( $tete, 'er-rcn-barre' ), 'pas de réservation pour une rencontre passée' );
	vrai( false === strpos( $tete, 'er-rcn-st' ), 'sans texte, pas de sous-titres' );
}

function test_rencontre_la_barre_d_une_rencontre_a_venir() {
	$an = (int) gmdate( 'Y' ) + 1;
	er_test_article(
		9304,
		array(
			'post_type'  => 'er_evenement',
			'post_title' => 'Rencontre avec l’historien Nicolas Werth',
			'metas'      => array(
				'er_debut'       => $an . '-11-30 19:00',
				'er_inscription' => 'billetterie',
				'er_langue'      => 'francais',
			),
		)
	);
	$tete = er_rcn_bloc_tete( 9304 );
	vrai( false !== strpos( $tete, 'er-rcn-barre' ), 'la barre de réservation' );
	vrai( false !== strpos( $tete, 'Entrée : payante' ), 'l’entrée' );
	vrai( false !== strpos( $tete, 'Montagne-Sainte-Geneviève' ) && false !== strpos( $tete, ' · en français' ), 'le lieu et la langue' );
	vrai( false !== strpos( $tete, 'à venir</p>' ), '« à venir » dans le surtitre' );
	vrai( false === strpos( $tete, 'er-rcn-video' ), 'pas de vidéo avant la rencontre' );
}

function test_rencontre_le_texte_de_la_rencontre() {
	er_test_article(
		9305,
		array(
			'post_type'  => 'er_evenement',
			'post_title' => 'Rencontre autour du livre À deux',
			'metas'      => array(
				'er_debut'        => '2026-09-21 18:30',
				'er_langue'       => 'francais',
				'er_videos'       => 'https://youtu.be/52FgMmvkYKE',
				'er_texte_minute' => wp_json_encode( er_test_texte_rencontre() ),
				'er_texte_relu'   => '1',
			),
		)
	);
	$texte = er_rcn_bloc_texte( 9305 );
	vrai( false !== strpos( $texte, 'Le texte de la rencontre' ), 'le titre' );
	vrai( false !== strpos( $texte, 'Transcrit automatiquement, puis relu.' ), 'relu : la page le dit' );
	vrai( 3 === preg_match_all( '/class="er-rcn-passage[" ]/', $texte ), 'un passage par paragraphe' );
	vrai( false !== strpos( $texte, '>1:10</a>' ) && false !== strpos( $texte, '>1:01:40</a>' ), 'les minutes, heures comprises' );
	vrai( false !== strpos( $texte, '<p class="er-rcn-qui">Maria Matalaev</p>' ), 'qui parle' );
	vrai( false !== strpos( $texte, '<em>À deux</em>' ), 'les titres en italique' );
	vrai( false !== strpos( $texte, 'er-rcn-passage est-question' ), 'la question du public' );
	vrai( false !== strpos( $texte, 'Les questions du public' ) && false !== strpos( $texte, 'er-rcn-sommaire' ), 'le sommaire' );
	vrai( false !== strpos( $texte, 'aria-current="true" lang="fr">Français' ) && false !== strpos( $texte, 'texte=en#texte' ), 'les trois langues' );
	vrai( false !== strpos( $texte, 'La rencontre était en français ; l’anglais et le russe sont traduits.' ), 'd’où vient chaque langue' );
	vrai( false !== strpos( $texte, '[0.5,4,"Bonsoir à tous."]' ), 'les phrases minutées pour les sous-titres' );

	$tete = er_rcn_bloc_tete( 9305 );
	vrai( false !== strpos( $tete, 'er-rcn-sous-titre' ) && false !== strpos( $tete, 'er-rcn-st' ), 'avec le texte, les sous-titres' );

	$_GET['texte'] = 'ru';
	$russe         = er_rcn_bloc_texte( 9305 );
	unset( $_GET['texte'] );
	vrai( false !== strpos( $russe, 'Ирина Антоновна мне очень помогла.' ) && false !== strpos( $russe, 'data-langue="ru"' ), 'le texte en russe' );

	er_test_article( 9306, array( 'post_type' => 'er_evenement', 'post_title' => 'Sans texte', 'metas' => array( 'er_debut' => '2026-09-21 18:30' ) ) );
	vrai( '' === er_rcn_bloc_texte( 9306 ), 'sans texte, rien' );
}

function test_rencontre_l_import_du_texte_verifie_le_fichier() {
	er_test_article( 9307, array( 'post_type' => 'er_evenement', 'post_title' => 'Une rencontre', 'metas' => array() ) );
	vrai( is_wp_error( er_rcn_importer_texte( 9307, '{"cues":[]}' ) ), 'sans phrases, refusé' );
	vrai( is_wp_error( er_rcn_importer_texte( 9307, '{"cues":[{"fr":"sans minute"}]}' ) ), 'une phrase sans minute, refusée' );
	$retour = er_rcn_importer_texte( 9307, wp_json_encode( er_test_texte_rencontre() ), true );
	vrai( is_string( $retour ) && false !== strpos( $retour, '5 phrases (fr, en, ru), 2 chapitres' ), 'accepté : ' . ( is_string( $retour ) ? $retour : 'erreur' ) );
	vrai( '1' === get_post_meta( 9307, 'er_texte_relu', true ), 'relu' );
}

function test_rencontre_la_phrase_suit_l_affiche() {
	er_test_article( 9308, array( 'post_type' => 'er_evenement', 'post_title' => 'Rencontre avec l’historien Nicolas Werth', 'metas' => array( 'er_debut' => '2026-11-30 19:00' ) ) );
	$GLOBALS['er_test_affiches'][9308] = '<img src="affiche.jpg" alt="">';
	$bloc = er_rcn_bloc_affiche( 9308 );
	vrai( false !== strpos( $bloc, 'er-rcn-affiche est-passee' ), 'passée : l’affiche en noir et blanc' );
	vrai( false !== strpos( $bloc, '<p class="er-rcn-rappel" aria-hidden="true"><span class="er-rcn-quand">' ), 'la phrase sous l’affiche, pour quand on défile' );
}

function test_rencontre_la_minute() {
	vrai( '0:00' === er_rcn_minute( 0 ) && '1:48' === er_rcn_minute( 108.9 ) && '58:40' === er_rcn_minute( 3520 ) && '1:02:07' === er_rcn_minute( 3727 ), 'les minutes comme on les lit' );
}
