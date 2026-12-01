<?php
/**
 * Title: Page rédigée : les Amis d'YMCA-Press
 * Slug: editeurs-reunis/redige-amis
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: L'association des Amis d'YMCA-Press : les bénévoles, l'adhésion, les partenaires (texte d'essai, l'adhésion entre crochets).
 *
 * Écrit sur la page « Les Amis d'YMCA-Press » (/ymca-press/amis-ymca-press/) tant qu'elle est une ébauche
 * (inc/pages-redigees.php). Ce qu'on sait : l'équipe est bénévole, l'association aide à faire vivre les trois
 * maisons, les partenaires (le pied du site). Ce qu'on ne sait pas encore (l'adhésion, son montant, ce qu'elle
 * apporte) reste entre crochets.
 *
 * @package editeurs-reunis
 */

echo er_r_chapo( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Notre équipe est uniquement composée de bénévoles.',
	'L’Association des Amis d’YMCA-Press les réunit, et aide à faire vivre la librairie, la maison d’édition et le centre culturel.'
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Ce que font les Amis',
	array(
		'Tenir la librairie, accueillir les rencontres, accrocher les expositions, filmer et monter les vidéos du centre&nbsp;: tout cela se fait grâce à ceux qui donnent de leur temps. [Ce que l’association finance et organise elle-même&nbsp;: à compléter.]',
	),
	array(),
	true
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Adhérer',
	array(
		'[Le montant de l’adhésion, et ce qu’elle apporte aux adhérents&nbsp;: à compléter.]',
		'[Comment adhérer&nbsp;: à la librairie, par virement ou en ligne&nbsp;: à préciser.]',
		'Pour toute question, écrivez-nous&nbsp;: <a href="mailto:les-editeurs-reunis@orange.fr">les-editeurs-reunis@orange.fr</a>, ou passez nous voir au 11, rue de la Montagne-Sainte-Geneviève, du mardi au samedi, de 10&nbsp;h&nbsp;30 à 18&nbsp;h&nbsp;30.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Donner de son temps',
	array(
		'Tenir la librairie un après-midi, aider aux rencontres, traduire, filmer&nbsp;: [les besoins du moment, et à qui s’adresser&nbsp;: à compléter].',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Nos partenaires',
	array(
		'L’ACER-MJO, à Paris (15<sup>e</sup>), et la Fondation Michalski, à Montricher (Suisse).',
	)
);

echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'La maison d’édition'  => '/ymca-press/',
		'Un siècle d’histoire' => '/ymca-press/histoire/',
		'Le centre culturel'   => '/centre-culturel/',
		'Nous trouver'         => '/nous-trouver/',
	)
);
