<?php
/**
 * Title: Page rédigée : Nos vidéos
 * Slug: editeurs-reunis/redige-videos
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: La page « Nos vidéos » du centre : quelques lignes, puis la liste (le bloc er/medias de l'extension).
 *
 * Écrit sur la page « Nos vidéos » tant qu'elle est une ébauche (inc/pages-redigees.php).
 *
 * @package editeurs-reunis
 */

echo er_r_chapo( 'Les rencontres du centre, à revoir, et les vidéos tournées par ses bénévoles.', 'Chacune a sa page, avec ce qui l’entoure sur le site.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
echo er_r_section( 'Les vidéos du centre', array( 'On y retrouve les rencontres filmées au 11, rue de la Montagne-Sainte-Geneviève, et les séries que des bénévoles du centre consacrent à la littérature et à l’histoire russes.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
echo er_r_bloc( '<!-- wp:er/medias {"genre":"video"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'Nos événements'       => '/centre-culturel/evenements/',
		'Nos podcasts' => '/centre-culturel/podcasts/',
		'Le journal du centre' => '/journal/',
		'Le centre culturel'   => '/centre-culturel/',
	)
);
