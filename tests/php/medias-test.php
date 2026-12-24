<?php
/**
 * Les vidéos sous-titrées, verticales ou couchées (er-librairie/inc/medias.php) : la version montrée suit la langue du
 * site, sinon le français ; le texte d'une vidéo couchée aussi.
 *
 * @package er-librairie
 */

function test_versions_lues_ligne_a_ligne() {
	er_test_article(
		901,
		array(
			'post_title' => 'La caisse de la YMCA',
			'metas'      => array( 'er_versions' => "fr | https://exemple.org/caisse-fr.mp4\n EN|https://exemple.org/caisse-en.mp4 \nru | pas un lien\n\n" ),
		)
	);
	egal(
		array(
			'fr' => 'https://exemple.org/caisse-fr.mp4',
			'en' => 'https://exemple.org/caisse-en.mp4',
		),
		er_media_versions( 901 )
	);
}

function test_la_version_suit_la_langue_du_site_sinon_le_francais() {
	er_test_article(
		902,
		array(
			'post_title' => 'Iouri Annenkov, de Lénine à Boulgakov',
			'metas'      => array(
				'er_format'   => 'vertical',
				'er_versions' => "fr | https://exemple.org/a-fr.mp4\nen | https://exemple.org/a-en.mp4",
			),
		)
	);
	vrai( er_media_vertical( 902 ), 'une vidéo verticale' );
	$GLOBALS['er_test_locale'] = 'en_GB';
	egal( 'https://exemple.org/a-en.mp4', er_media_video( 902 ) );
	$GLOBALS['er_test_locale'] = 'ru_RU';
	egal( 'https://exemple.org/a-fr.mp4', er_media_video( 902 ), 'pas de version russe : la française' );
	$GLOBALS['er_test_locale'] = 'fr_FR';
}

function test_sans_versions_le_lien_principal() {
	er_test_article(
		903,
		array(
			'post_title' => 'Un entretien',
			'metas'      => array( 'er_lien' => "Le film | https://www.youtube.com/watch?v=abc\nhttps://exemple.org/autre" ),
		)
	);
	egal( false, er_media_vertical( 903 ) );
	egal( 'https://www.youtube.com/watch?v=abc', er_media_video( 903 ) );
}

function test_le_manifeste_dit_si_la_video_est_couchee() {
	egal( 'vertical', er_media_format_du_manifeste( array( 'ident' => 'reel-tolstoi' ) ), 'sans format : un Reel' );
	egal( '', er_media_format_du_manifeste( array( 'format' => 'horizontal' ) ) );
	egal( '', er_media_format_du_manifeste( array( 'format' => 'Paysage' ) ) );
	egal( 'vertical', er_media_format_du_manifeste( array( 'format' => 'vertical' ) ) );
}

function test_une_video_couchee_se_montre_dans_la_langue_du_site() {
	er_test_article(
		904,
		array(
			'post_title' => 'Sergueï Gouriev, lecteur de Soljenitsyne',
			'post_type'  => 'er_media',
			'metas'      => array(
				'er_versions' => "fr | https://exemple.org/gouriev-fr.mp4\nen | https://exemple.org/gouriev-en.mp4\nru | https://exemple.org/gouriev-ru.mp4",
				'_affiche'    => 'https://exemple.org/affiche-gouriev.jpg',
			),
		)
	);
	$GLOBALS['er_test_locale'] = 'en_GB';
	$html                      = er_media_bloc_lecteur( 904 );
	$GLOBALS['er_test_locale'] = 'fr_FR';
	vrai( false !== strpos( $html, 'src="https://exemple.org/gouriev-en.mp4"' ), 'la version anglaise' );
	vrai( false !== strpos( $html, 'er-media-couchee' ) && false !== strpos( $html, 'width="1280" height="720"' ), 'couchée' );
	vrai( false === strpos( $html, 'er-media-vertical' ), 'pas debout' );
	vrai( false !== strpos( $html, 'poster="https://exemple.org/affiche-gouriev.jpg"' ), 'l’affiche' );
}

function test_le_texte_d_un_entretien_dans_la_langue_voulue() {
	$texte = array(
		'cues'        => array(
			array( 'a' => 0, 'q' => true, 'fr' => 'Avez-vous lu *L’Archipel* ?', 'en' => 'Did you read *The Archipelago*?', 'ru' => 'Вы читали «Архипелаг»?' ),
			array( 'a' => 2, 'fr' => 'Oui,', 'en' => 'Yes,', 'ru' => 'Да,' ),
			array( 'a' => 3, 'fr' => 'sous la perestroïka.', 'en' => 'under perestroika.', 'ru' => '' ),
		),
		'paragraphes' => array( 0, 1 ),
		'notes'       => array(),
	);
	egal(
		'<p class="er-media-question"><strong>Did you read <em>The Archipelago</em>?</strong></p><p>Yes, under perestroika.</p>',
		er_media_texte_html( $texte, 'en' )
	);
	egal( '<p class="er-media-question"><strong>Вы читали «Архипелаг»?</strong></p><p>Да, sous la perestroïka.</p>', er_media_texte_html( $texte, 'ru' ), 'une réplique sans russe : le français' );
}

function test_la_page_d_un_entretien_prend_son_texte_minute() {
	er_test_article(
		905,
		array(
			'post_type' => 'er_media',
			'metas'     => array( 'er_ident' => 'entretien-gouriev' ),
		)
	);
	$GLOBALS['er_test_id'] = 905;
	$GLOBALS['er_test_locale'] = 'ru_RU';
	$html = apply_filters( 'the_content', '<p>Le texte enregistré.</p>' );
	$GLOBALS['er_test_locale'] = 'fr_FR';
	vrai( false !== strpos( $html, 'Добрый день, Сергей Маратович.' ), 'le texte en russe' );
	vrai( false === strpos( $html, 'Le texte enregistré' ), 'à la place du texte enregistré' );
	egal( 1, substr_count( $html, '<p class="er-media-question"><strong>Добрый день' ), 'la première question en gras' );
	er_test_article(
		906,
		array(
			'post_type' => 'er_media',
			'metas'     => array(
				'er_ident'  => 'reel-tolstoi',
				'er_format' => 'vertical',
			),
		)
	);
	$GLOBALS['er_test_id'] = 906;
	egal( '<p>Un Reel.</p>', apply_filters( 'the_content', '<p>Un Reel.</p>' ), 'un Reel garde sa page' );
	unset( $GLOBALS['er_test_id'] );
}

function test_le_titre_et_le_chapo_d_une_video_dans_une_autre_langue() {
	er_test_article(
		907,
		array(
			'post_type' => 'er_media',
			'metas'     => array( 'er_ident' => 'entretien-gouriev' ),
		)
	);
	egal( 'Sergei Guriev, a reader of Solzhenitsyn', er_media_en_langue( 907, 'titre', 'en' ) );
	vrai( 0 === strpos( er_media_en_langue( 907, 'chapo', 'en' ), 'For the fiftieth anniversary of *The Gulag Archipelago*' ), 'le chapô, le titre d’œuvre entre astérisques' );
	egal( '', er_media_en_langue( 907, 'titre', 'fr' ), 'en français, le titre du contenu' );
	vrai( er_media_texte_en( 907, 'ru' ), 'le texte existe en russe' );
	vrai( ! er_media_texte_en( 907, 'it' ), 'mais pas en italien' );
}

function test_une_video_dans_une_autre_langue_se_partage_dans_cette_langue() {
	er_test_article(
		908,
		array(
			'post_type' => 'er_media',
			'metas'     => array( 'er_ident' => 'entretien-gouriev' ),
		)
	);
	egal( 'https://exemple.test/?p=908', er_media_adresse( 908 ), 'en français, l’adresse seule' );
	$GLOBALS['er_test_interface'] = 'en';
	egal( 'https://exemple.test/?p=908&langue=en', er_media_adresse( 908 ) );
	er_test_article( 909, array( 'post_type' => 'er_media' ) );
	egal( 'https://exemple.test/?p=909', er_media_adresse( 909 ), 'sans texte en anglais, l’adresse seule' );
	unset( $GLOBALS['er_test_interface'] );
}

function test_une_video_dont_le_texte_est_dans_la_langue_n_a_pas_la_mention() {
	er_test_article(
		910,
		array(
			'post_type' => 'er_media',
			'metas'     => array( 'er_ident' => 'entretien-gouriev' ),
		)
	);
	$GLOBALS['er_test_id']   = 910;
	$GLOBALS['er_test_page'] = array( 'id' => 910 );
	vrai( apply_filters( 'er_texte_dans_la_langue', false, 'ru' ), 'le texte existe en russe' );
	vrai( ! apply_filters( 'er_texte_dans_la_langue', false, 'it' ), 'pas en italien' );
	$GLOBALS['er_test_locale'] = 'en_GB';
	$parties                   = apply_filters( 'document_title_parts', array( 'title' => 'Sergueï Gouriev, lecteur de Soljenitsyne' ) );
	$GLOBALS['er_test_locale'] = 'fr_FR';
	egal( 'Sergei Guriev, a reader of Solzhenitsyn', $parties['title'], 'le titre de l’onglet' );
	unset( $GLOBALS['er_test_id'], $GLOBALS['er_test_page'] );
}

/* Les épisodes de podcast d'un paquet (wp er videos importer) -------------------------------------------------- */

function test_un_fichier_son_n_est_pas_une_page() {
	vrai( er_media_est_un_son( 'https://exemple.org/uploads/a-livre-ouvert-01.mp3' ), 'un mp3' );
	vrai( er_media_est_un_son( 'https://exemple.org/333270.MP3?jeton=1' ), 'en capitales, avec une requête' );
	vrai( ! er_media_est_un_son( 'https://soundcloud.com/editeursreunis/episode-4-linstruction' ), 'une page de SoundCloud' );
	vrai( ! er_media_est_un_son( 'https://exemple.org/entretien.mp4' ), 'une vidéo' );
}

function test_la_fiche_d_un_episode_de_soundcloud_se_complete() {
	$champs = er_media_champs_episode(
		array(
			'titre' => 'Épisode 1 : Le Triton de l’Archipel',
			'texte' => "Que vient faire un triton au goulag ?\n\nLes camps & leurs récits.",
			'date'  => '2020-11-18 17:28:10',
		),
		'',
		false
	);
	egal( 'Épisode 1 : Le Triton de l’Archipel', $champs['post_title'] );
	egal( sanitize_title( 'Épisode 1 : Le Triton de l’Archipel' ), $champs['post_name'], 'l’adresse suit le titre' );
	egal(
		'<!-- wp:paragraph --><p>Que vient faire un triton au goulag ?</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Les camps &amp; leurs récits.</p><!-- /wp:paragraph -->',
		$champs['post_content'],
		'un bloc par paragraphe'
	);
	egal( array( '2020-11-18 17:28:10', '2020-11-18 16:28:10' ), array( $champs['post_date'], $champs['post_date_gmt'] ), 'la date de parution, et en temps universel' );
}

function test_ce_que_l_equipe_a_ecrit_dans_la_fiche_reste() {
	$champs = er_media_champs_episode(
		array(
			'titre' => 'Épisode 4 : L’instruction',
			'texte' => 'Une présentation du paquet.',
			'date'  => '2020-12-02 16:47:06',
		),
		'<!-- wp:paragraph --><p>Une présentation écrite au back-office.</p><!-- /wp:paragraph -->',
		true
	);
	egal( array( 'post_title', 'post_name' ), array_keys( $champs ), 'ni le texte ni la date' );
}

function test_un_episode_qui_a_son_fichier_n_est_pas_repris() {
	er_test_article(
		911,
		array(
			'post_type' => 'er_media',
			'metas'     => array(
				'er_ident' => 'soundcloud:episode-4-linstruction',
				'er_lien'  => 'https://exemple.org/uploads/a-livre-ouvert-04.mp3',
			),
		)
	);
	$GLOBALS['er_test_get_posts'] = array( get_post( 911 ) );
	$entree                       = array(
		'ident' => 'soundcloud:episode-4-linstruction',
		'titre' => 'Épisode 4 : L’instruction',
		'son'   => 'a-livre-ouvert-04.mp3',
	);
	egal( 'a déjà son fichier (911), laissé tel quel', er_media_poser_episode( $entree, '/tmp', '2026-12-24 09:00:00' ) );
	unset( $GLOBALS['er_test_get_posts'] );
	vrai( is_wp_error( er_media_poser_episode( array_merge( $entree, array( 'son' => 'manifeste.json' ) ), '/tmp', '' ) ), 'sans fichier son : refusé' );
	vrai( is_wp_error( er_media_poser_episode( array_merge( $entree, array( 'ident' => '' ) ), '/tmp', '' ) ), 'sans identifiant : refusé' );
}
