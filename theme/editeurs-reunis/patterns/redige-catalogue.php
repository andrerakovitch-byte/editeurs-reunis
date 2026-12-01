<?php
/**
 * Title: Page rédigée : le catalogue d'YMCA-Press
 * Slug: editeurs-reunis/redige-catalogue
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: Le catalogue de la maison : ce qu'elle a publié, ses revues, et ses livres en vente à la librairie (texte d'essai).
 *
 * Écrit sur la page « Le catalogue » (/ymca-press/catalogue/) tant qu'elle est une ébauche (inc/pages-redigees.php).
 * Les faits viennent de « Un siècle d'histoire » et de la page d'essai d'YMCA-Press ; les livres en vente, de la
 * librairie (les livres dont l'éditeur est YMCA-Press).
 *
 * @package editeurs-reunis
 */

// Un livre de la bêta, par son identifiant (1306 : L’Archipel du Goulag ; 1517 : Из-под глыб) ; ailleurs, la librairie.
$er_livre = static fn( $id ) => esc_url( get_permalink( $id ) ? get_permalink( $id ) : home_url( '/librairie/' ) );

echo er_r_chapo( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Un siècle de livres russes publiés en exil, dont une partie est toujours en vente à la librairie.',
	'La philosophie de l’émigration, la littérature interdite en URSS, les revues, et quelques livres neufs, en russe et en français.'
);

echo er_r_module( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'pt-livres',
	array(
		'er_pt_livres_titre' => 'En vente à la librairie',
		'er_pt_livres_choix' => 'editeur="ymca-press" nombre="12"',
		'er_pt_livres_lien'  => array( home_url( '/editeur/ymca-press/' ), 'Tous les livres de la maison' ),
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'La pensée russe en exil',
	array(
		'Née à Prague en 1921, installée à Paris en 1925, la maison publie d’abord les philosophes que le pouvoir soviétique a chassés&nbsp;: Berdiaev, Boulgakov, Frank, Lossky, Fedotov. De 1925 à 1940, elle fait paraître quelque deux cent cinquante titres.',
		'Ce que l’exil a pensé là, à l’écart de toute censure, la Russie ne le découvrira qu’à la fin des années 1980, quand ces livres pourront enfin y rentrer.',
	),
	array(),
	true
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'La littérature interdite',
	array(
		'Après la guerre, ce sont les manuscrits qui passent la frontière. La maison imprime en russe ce que Moscou interdit, souvent pour la première fois&nbsp;: <em>Le Maître et Marguerite</em> de Boulgakov en 1967, <em>Cœur de chien</em> en 1969, <em>Tchevengour</em> de Platonov, les souvenirs de Nadejda Mandelstam et de Lydia Tchoukovskaïa, les récits de Chalamov.',
		'Le 28 décembre 1973 paraît <a href="' . $er_livre( 1306 ) . '"><em>L’Archipel du Goulag</em></a>&nbsp;; en 1974, <a href="' . $er_livre( 1517 ) . '"><em lang="ru">Из-под глыб</em></a> réunit autour de Soljenitsyne des textes écrits en URSS.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les revues',
	array(
		'Berdiaev dirige de 1925 à 1940 la revue <em lang="ru">Путь</em> (<em>La Voie</em>). <em lang="ru">Вестник</em>, le Messager des étudiants chrétiens russes, né la même année, devient l’une des tribunes de la maison, qui le fait toujours vivre. [Les numéros disponibles, l’abonnement&nbsp;: à compléter.]',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Aujourd’hui',
	array(
		'La maison réédite les livres qui ont fait son nom, publie des anthologies bilingues de la poésie russe et quelques livres neufs. Ses livres en vente se commandent sur le site ou à la librairie, au 11, rue de la Montagne-Sainte-Geneviève. Un titre ancien n’y figure pas&nbsp;? Écrivez-nous&nbsp;: <a href="mailto:les-editeurs-reunis@orange.fr">les-editeurs-reunis@orange.fr</a>. [Ce qu’on peut encore trouver des titres épuisés&nbsp;: à préciser.]',
	),
	array( 'Notre histoire' => home_url( '/ymca-press/histoire/' ) )
);

echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'La maison d’édition'   => '/ymca-press/',
		'Un siècle d’histoire'  => '/ymca-press/histoire/',
		'Les Amis d’YMCA-Press' => '/ymca-press/amis-ymca-press/',
		'La librairie'          => '/librairie/',
		'Le centre culturel'    => '/centre-culturel/',
	)
);
unset( $er_livre );
