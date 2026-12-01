<?php
/**
 * Title: Page rédigée : Nos podcasts
 * Slug: editeurs-reunis/redige-podcasts
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: La page « Nos podcasts » du centre : quelques lignes, puis la liste (le bloc er/medias de l'extension).
 *
 * Écrit sur la page « Nos podcasts » tant qu'elle est une ébauche (inc/pages-redigees.php).
 *
 * @package editeurs-reunis
 */

echo er_r_chapo( 'Le podcast du centre&nbsp;: «&nbsp;<em>Les secrets de L’Archipel du Goulag</em>&nbsp;», pour comprendre les mystères d’un livre hors du commun.', 'Les épisodes s’écoutent ici, chacun sur sa page.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
echo er_r_section( 'Le podcast', array( '[Présentation de la série&nbsp;: qui la raconte, combien d’épisodes, où l’écouter ailleurs (applications de podcasts). À compléter.]' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
echo er_r_bloc( '<!-- wp:er/medias {"genre":"podcast"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'Nos événements'       => '/centre-culturel/evenements/',
		'Nos vidéos' => '/centre-culturel/videos/',
		'Le journal du centre' => '/journal/',
		'Le centre culturel'   => '/centre-culturel/',
	)
);
