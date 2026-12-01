<?php
/**
 * Title: Page rédigée : le centre culturel
 * Slug: editeurs-reunis/redige-centre-culturel
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: La page d'accueil du centre culturel, d'après ce qu'on sait du centre (texte d'essai).
 *
 * Écrit sur la page « Le centre culturel » (/centre-culturel/) tant qu'elle est une ébauche (inc/pages-redigees.php).
 * Les faits : l'ouverture en 2016, le nom d'Alexandre Soljenitsyne, les rencontres plusieurs fois par semaine, les
 * expositions, les enregistrements ; la phrase du chapô est celle d'André (26 nov. 2026).
 *
 * @package editeurs-reunis
 */

$er_l = static fn( $chemin ) => esc_url( home_url( $chemin ) );
// Un livre de la bêta, par son identifiant (1306 : L’Archipel du Goulag) ; ailleurs, la librairie.
$er_livre = static fn( $id ) => esc_url( get_permalink( $id ) ? get_permalink( $id ) : home_url( '/librairie/' ) );

echo er_r_chapo( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Le Centre culturel Alexandre Soljenitsyne accueille, au 11, rue de la Montagne-Sainte-Geneviève, des rencontres avec des auteurs et des expositions.',
	'Il œuvre pour la liberté de création littéraire et la sauvegarde de la mémoire de la dissidence.'
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Un lieu pour la littérature libre',
	array(
		'Le centre a ouvert en 2016, à côté de la librairie des Éditeurs réunis et de la maison d’édition YMCA-Press. Il porte le nom du plus célèbre des auteurs que la maison a publiés&nbsp;: c’est à Paris, chez YMCA-Press, que parut <a href="' . $er_livre( 1306 ) . '"><em>L’Archipel du Goulag</em></a>, le 28 décembre 1973.',
		'On y vient écouter un écrivain, un traducteur, un historien&nbsp;; voir des photographies, des peintures, des archives&nbsp;; découvrir un livre qui vient de paraître. Les rencontres ont lieu plusieurs fois par semaine, et la salle est souvent pleine.',
		'Ce que le centre défend est ce que la maison d’édition défend depuis un siècle&nbsp;: qu’un écrivain puisse écrire ce qu’il voit, et un lecteur lire sans demander la permission.',
	),
	array(),
	true
);

echo er_r_module( 'pt-rendez-vous' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Des rencontres, plusieurs fois par semaine',
	array(
		'Présentations de livres, lectures, conférences, débats&nbsp;: les rencontres réunissent autour d’un livre ceux qui l’ont écrit, traduit ou édité, et ceux qui le lisent. Certaines forment des cycles, comme les conférences de 2023 sur la pensée russe face à l’oppression.',
		'Les rencontres passées restent sur le site, avec leur enregistrement quand il y en a un. [Comment réserver sa place&nbsp;: à préciser.]',
	),
	array( 'Le programme' => home_url( '/centre-culturel/evenements/' ) )
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les expositions',
	array(
		'Peintures, gravures, photographies et archives&nbsp;: les expositions sont accrochées au 11, rue de la Montagne-Sainte-Geneviève. La dernière en date, «&nbsp;<em>Je m’appelle la guerre</em>&nbsp;», montrait les photographies de Victoria Ivleva.',
	),
	array( 'Nos expositions' => home_url( '/centre-culturel/expositions/' ) )
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'À revoir, à réécouter',
	array(
		'Les rencontres enregistrées, les vidéos tournées par les bénévoles du centre, et un podcast&nbsp;: «&nbsp;<em>Les secrets de L’Archipel du Goulag</em>&nbsp;», pour comprendre les mystères d’un livre hors du commun.',
	),
	array(
		'Nos vidéos'   => home_url( '/centre-culturel/videos/' ),
		'Nos podcasts' => home_url( '/centre-culturel/podcasts/' ),
	)
);

echo er_r_module( 'pt-journal' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.

echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'Nos événements'                 => '/centre-culturel/evenements/',
		'Nos expositions'                => '/centre-culturel/expositions/',
		'Le journal du centre'           => '/journal/',
		'La maison d’édition YMCA-Press' => '/ymca-press/',
		'La librairie'                   => '/librairie/',
		'Nous trouver'                   => '/nous-trouver/',
	)
);
unset( $er_l, $er_livre );
