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
