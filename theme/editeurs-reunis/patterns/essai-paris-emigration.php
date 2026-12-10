<?php
/**
 * Title: Essai : le Paris de l'émigration russe (en article de l'encyclopédie)
 * Slug: editeurs-reunis/essai-paris-emigration
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: Dix lieux et trois promenades dans le Paris de l'émigration russe, dans le dessin B2 de l'article de l'encyclopédie.
 * Écrit sur la page « Le Paris de l'émigration russe » (/centre-culturel/paris-emigration/) à la place de sa maquette
 * (inc/encyclopedie.php), d'après André, 10 déc. 2026 : « traiter … toutes les pages et les mettre en données ». Le
 * texte est celui de la maquette ; ce qu'elle annonçait sans l'avoir (la carte, la série vidéo des bénévoles, deux
 * livres à trouver) n'y est plus ; l'auteur, la date, les durées des promenades et la bibliographie restent entre
 * crochets. Les titres des livres et les noms des personnes se lient d'eux-mêmes (er-librairie, liens-livres.php et
 * liens-personnes.php).
 *
 * @package editeurs-reunis
 */

$er_pe_em    = static fn( $t ) => '<em>' . $t . '</em>';
$er_pe_lieu  = static fn( $n, $nom, $ou, $texte ) => '<strong>' . $n . '. ' . $nom . '</strong>, ' . $ou . '. ' . $texte;
$er_pe_ymca  = '<a href="' . esc_url( home_url( '/ymca-press/' ) ) . '">YMCA-Press</a>';
?>
<!-- wp:group {"className":"er-en-tete","layout":{"type":"default"}} -->
<div class="wp-block-group er-en-tete">
<?php
echo er_en_p( 'Dix lieux, trois promenades', 'er-en-sur' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
?>
<!-- wp:heading {"level":1,"className":"er-en-titre"} -->
<h1 class="wp-block-heading er-en-titre">Le Paris de l’émigration russe</h1>
<!-- /wp:heading -->
<?php
echo er_en_p( '<span lang="ru">Русский Париж</span>', 'er-en-ru' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo er_en_p( 'Une cathédrale, un institut de théologie, des cafés, une cité d’artistes, des usines, un cimetière. <span class="er-en-chapo-suite">Dix lieux pour raconter la ville où s’est installée, après 1917, la Russie en exil.</span>', 'er-en-chapo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo er_en_p( 'Par [l’auteur] · [date]', 'er-en-sig' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
?>
</div>
<!-- /wp:group -->

<!-- wp:list {"className":"er-en-sommaire"} -->
<ul class="wp-block-list er-en-sommaire"><!-- wp:list-item -->
<li><a href="#la-capitale-de-l-exil">La capitale de l’exil</a></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><a href="#les-dix-lieux">Les dix lieux</a></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><a href="#trois-promenades">Trois promenades</a></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><a href="#a-lire">À lire</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<?php
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- tout est écrit dans le thème.
echo er_en_partie(
	1,
	'la-capitale-de-l-exil',
	'La capitale de l’exil',
	array(
		'Après 1917, des centaines de milliers de Russes quittent leur pays. Berlin les accueille d’abord&nbsp;; vers le milieu des années 1920, Paris devient la capitale de l’émigration. Plusieurs dizaines de milliers de Russes s’y installent&nbsp;: officiers devenus chauffeurs de taxi, ouvriers des usines de Billancourt, écrivains, théologiens, peintres, danseurs.',
		'Ils se regroupent dans le 15<sup>e</sup> et le 16<sup>e</sup> arrondissement et à Boulogne-Billancourt, et recréent une ville dans la ville&nbsp;: des églises, des écoles, des journaux quotidiens comme ' . $er_pe_em( 'Les Dernières Nouvelles' ) . ' ou ' . $er_pe_em( 'La Renaissance' ) . ', des maisons d’édition, dont ' . $er_pe_ymca . ', des cabarets, des bibliothèques.',
		'Cet article suit ces lieux un par un. Certains existent toujours et se visitent&nbsp;; d’autres ne sont plus qu’une adresse.',
	)
);
echo er_en_reperes(
	array(
		'1920'      => 'L’évacuation de Crimée&nbsp;; l’exil de masse commence.',
		'1922'      => 'Les philosophes expulsés de Russie soviétique.',
		'vers 1924' => 'Paris prend le relais de Berlin.',
		'1925'      => 'YMCA-Press et l’Institut Saint-Serge s’installent à Paris.',
	)
);
echo er_en_notion( 'Dans notre histoire', 'La naissance d’YMCA-Press', '', 'Entre Prague et Paris&nbsp;: <a href="' . esc_url( home_url( '/ymca-press/histoire/#la-naissance' ) ) . '">lire le chapitre</a>.' );
echo er_en_partie(
	2,
	'les-dix-lieux',
	'Les dix lieux',
	array(
		$er_pe_lieu( 1, 'La cathédrale Saint-Alexandre-Nevsky', '12, rue Daru (8<sup>e</sup>), consacrée en 1861', 'Bâtie bien avant l’émigration, elle en devient le cœur après 1920&nbsp;: «&nbsp;la rue Daru&nbsp;» finit par désigner l’archevêché. Picasso y épouse la danseuse Olga Khokhlova en 1918.' ),
		$er_pe_lieu( 2, 'L’Institut Saint-Serge', '93, rue de Crimée (19<sup>e</sup>), depuis 1925', 'Une ancienne église luthérienne achetée en 1924&nbsp;; l’Institut de théologie orthodoxe s’y ouvre l’année suivante, et le père Serge Boulgakov y enseigne.' ),
		$er_pe_lieu( 3, 'La librairie YMCA-Press', '11, rue de la Montagne-Sainte-Geneviève (5<sup>e</sup>)', 'Après le boulevard du Montparnasse, la maison s’installe ici. C’est ici que paraît en russe ' . $er_pe_em( 'L’Archipel du Goulag' ) . ', le 28 décembre 1973.' ),
		$er_pe_lieu( 4, 'La bibliothèque Tourguéniev', '11, rue de la Bûcherie (5<sup>e</sup>), fondée en 1875', 'La plus ancienne bibliothèque russe de Paris, fondée avec le soutien de Tourguéniev. Pillée en 1940, elle renaît après la guerre.' ),
		$er_pe_lieu( 5, 'Les cafés de Montparnasse', 'boulevard du Montparnasse (6<sup>e</sup> et 14<sup>e</sup>), dans les années 1920 et 1930', 'Les jeunes poètes et romanciers de l’émigration, Boris Poplavski ou Gaïto Gazdanov, s’y retrouvent la nuit. YMCA-Press s’installe d’abord sur ce boulevard, en 1925.' ),
		$er_pe_lieu( 6, 'La Ruche', 'passage de Dantzig (15<sup>e</sup>), ouverte en 1902', 'Une cité d’artistes où, avant même la révolution, travaillent des peintres et des sculpteurs venus de l’Empire russe&nbsp;: Chagall, Soutine, Zadkine.' ),
		$er_pe_lieu( 7, 'Le foyer de la rue de Lourmel', '77, rue de Lourmel (15<sup>e</sup>), dans les années 1930 et 1940', 'Le foyer de mère Marie Skobtsova et de l’Action orthodoxe, ouvert aux plus pauvres. Sous l’Occupation, on y cache des Juifs.' ),
		$er_pe_lieu( 8, 'L’église de la rue Olivier-de-Serres', 'rue Olivier-de-Serres (15<sup>e</sup>), dans les années 1930', 'L’église de la Présentation-de-la-Mère-de-Dieu-au-Temple, dont le peintre Ivan Kuleff a peint des icônes.' ),
		$er_pe_lieu( 9, 'Billancourt', 'Boulogne-Billancourt (Hauts-de-Seine), dans les années 1920 et 1930', 'Des milliers d’émigrés travaillent aux usines Renault&nbsp;: «&nbsp;Billancourt&nbsp;» devient le nom même de l’émigration ouvrière.' ),
		$er_pe_lieu( 10, 'Sainte-Geneviève-des-Bois', 'à 25&nbsp;km au sud de Paris (Essonne), depuis 1927', 'Autour de la Maison russe, ouverte en 1927, le cimetière où reposent Bounine, Teffi, Merejkovski, Tarkovski, Noureev&nbsp;; l’église est d’Albert Benois.' ),
	)
);
echo er_en_partie(
	3,
	'trois-promenades',
	'Trois promenades',
	array(
		'<strong>Sur la rive gauche, à pied</strong> ([2&nbsp;h&nbsp;30])&nbsp;: la librairie YMCA-Press, la bibliothèque Tourguéniev, les cafés de Montparnasse, la Ruche, l’église de la rue Olivier-de-Serres, le foyer de la rue de Lourmel.',
		'<strong>Sur la rive droite</strong> ([1&nbsp;h&nbsp;30] et un métro)&nbsp;: la cathédrale Saint-Alexandre-Nevsky, puis l’Institut Saint-Serge.',
		'<strong>Hors de Paris</strong> (une demi-journée, en RER)&nbsp;: Billancourt, puis Sainte-Geneviève-des-Bois.',
	)
);
echo er_en_partie(
	4,
	'a-lire',
	'À lire',
	array(
		'Ce Paris raconté de l’intérieur&nbsp;: ' . $er_pe_em( 'C’est moi qui souligne' ) . ', de Nina Berberova.',
	)
);
?>
<!-- wp:html -->
<section class="er-en-notes"><div><p class="er-en-notes-titre">Sources</p><p>[Bibliographie à établir.]</p></div></section>
<!-- /wp:html -->
<?php
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
