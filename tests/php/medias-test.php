<?php
/**
 * Les vidéos verticales et leurs versions sous-titrées (er-librairie/inc/medias.php) : la version montrée suit la
 * langue du site, sinon le français.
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
