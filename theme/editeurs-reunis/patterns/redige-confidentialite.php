<?php
/**
 * Title: Page rédigée : la politique de confidentialité
 * Slug: editeurs-reunis/redige-confidentialite
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: Un projet de politique de confidentialité, d'après ce que le site recueille vraiment ; les durées et les transferts entre crochets.
 *
 * Écrit sur la page « Politique de confidentialité » tant qu'elle est une ébauche, ou le modèle anglais de WordPress
 * (inc/pages-redigees.php). C'est un projet : à compléter (les crochets) et à faire relire avant la mise en ligne. Ce
 * qu'il décrit : les commandes (WooCommerce), le paiement (Stripe), le compte, la lettre, la rétractation en ligne,
 * la recherche (Algolia), l'hébergement (Kinsta).
 *
 * @package editeurs-reunis
 */

echo er_r_chapo( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Ce que le site recueille sur vous, pourquoi, et ce que vous pouvez en faire.',
	'[Projet&nbsp;: à compléter et à faire relire avant la mise en ligne.]'
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Qui en est responsable',
	array(
		'[Raison sociale], 11, rue de la Montagne-Sainte-Geneviève, 75005 Paris. Pour toute question sur vos données&nbsp;: <a href="mailto:les-editeurs-reunis@orange.fr">les-editeurs-reunis@orange.fr</a>.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Ce que nous recueillons, et pourquoi',
	array(
		er_r_question( 'Votre commande.', 'Votre nom, vos adresses de livraison et de facturation, votre courriel [et votre téléphone], et les livres commandés&nbsp;: pour préparer, expédier et facturer la commande. Les pièces comptables sont gardées dix ans, comme la loi l’impose. [Les autres durées&nbsp;: à préciser.]' ),
		er_r_question( 'Votre paiement.', 'Il passe par Stripe, qui traite votre carte bancaire&nbsp;: nous ne voyons ni ne gardons son numéro.' ),
		er_r_question( 'Votre compte.', 'Si vous en ouvrez un&nbsp;: votre courriel, votre mot de passe (protégé) et l’historique de vos commandes, tant que le compte existe. [À préciser.]' ),
		er_r_question( 'La lettre d’information.', 'Votre courriel, si vous vous inscrivez&nbsp;: seulement pour vous envoyer la lettre. Chaque lettre permet de se désinscrire.' ),
		er_r_question( 'Une rétractation.', 'Votre nom, la commande et l’adresse où recevoir la réponse&nbsp;: pour traiter votre demande et vous en accuser réception. [Durée&nbsp;: à préciser.]' ),
		er_r_question( 'Une recherche.', 'Ce que vous tapez dans la recherche est envoyé à Algolia, qui fait la recherche pour le site. [À préciser.]' ),
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Qui y a accès',
	array(
		'L’équipe de la librairie, et les services qui font tourner le site&nbsp;: Kinsta, qui l’héberge&nbsp;; Stripe, pour le paiement&nbsp;; Algolia, pour la recherche [et le transporteur, pour la livraison]. [Nous ne vendons ni ne cédons vos donnéesNous ne vendons ni ne cédons vos données. [Où ces servicesnbsp;: à confirmer.] [Où ces services traitent les données, et les garanties des transferts hors de l’Union européenne&nbsp;: à préciser.]',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les cookies',
	array(
		'Le site dépose les cookies nécessaires au panier et à la connexion à votre compte. [La mesure d’audience et les autres cookies éventuels&nbsp;: à inventorier.]',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Vos droits',
	array(
		'Vous pouvez demander à voir vos données, les corriger, les effacer, en limiter l’usage, vous opposer à leur traitement, les recevoir pour les emporter ailleurs, et retirer à tout moment un consentement donné (articles 15 à 21 du règlement général sur la protection des données). Écrivez-nous à <a href="mailto:les-editeurs-reunis@orange.fr">les-editeurs-reunis@orange.fr</a>.',
		'Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir la CNIL (<a href="https://www.cnil.fr">cnil.fr</a>).',
	)
);

echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'Conditions générales de vente' => '/conditions-generales-de-vente/',
		'Mentions légales'              => '/mentions-legales/',
		'Questions fréquentes'          => '/faq/',
	)
);
