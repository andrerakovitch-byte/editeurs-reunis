<?php
/**
 * Title: Page rédigée : les mentions légales
 * Slug: editeurs-reunis/redige-mentions
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: Un projet de mentions légales : l'éditeur du site, la publication, l'hébergeur, les droits ; ce qu'on ne sait pas, entre crochets.
 *
 * Écrit sur la page « Mentions légales » tant qu'elle est une ébauche (inc/pages-redigees.php). C'est un projet : à
 * compléter (les crochets) et à faire relire avant la mise en ligne.
 *
 * @package editeurs-reunis
 */

echo er_r_chapo( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Qui publie ce site, et qui l’héberge.',
	'[Projet&nbsp;: à compléter et à faire relire avant la mise en ligne.]'
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'L’éditeur du site',
	array(
		'[Raison sociale, forme juridique et capital], 11, rue de la Montagne-Sainte-Geneviève, 75005 Paris. [Immatriculation&nbsp;: RCS et SIRET.] [Numéro de TVA intracommunautaire.]',
		'Courriel&nbsp;: <a href="mailto:les-editeurs-reunis@orange.fr">les-editeurs-reunis@orange.fr</a>. [Téléphone.]',
		'Directeur ou directrice de la publication&nbsp;: [nom].',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'L’hébergeur',
	array(
		'Kinsta. [Raison sociale complète, adresse et téléphone de l’hébergeur&nbsp;: à compléter.]',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les droits',
	array(
		'Les textes et les photographies de ce site appartiennent à leurs auteurs. [Les crédits des photographies&nbsp;: à compléter.] Ils ne peuvent être reproduits sans leur accord.',
		'Les couvertures des livres sont montrées pour présenter les livres en vente&nbsp;; elles restent la propriété de leurs éditeurs et de leurs auteurs.',
	)
);

echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'Conditions générales de vente' => '/conditions-generales-de-vente/',
		'Politique de confidentialité'  => '/politique-de-confidentialite/',
		'Nous trouver'                  => '/nous-trouver/',
	)
);
