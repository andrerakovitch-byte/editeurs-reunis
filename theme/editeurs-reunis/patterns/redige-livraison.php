<?php
/**
 * Title: Page rédigée : livraison et retours
 * Slug: editeurs-reunis/redige-livraison
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: La livraison, les frais de port, la rétractation et les retours (texte d'essai ; tarifs et délais entre crochets).
 *
 * Écrit sur la page « Livraison et retours » (/livraison-et-retours/) tant qu'elle est une ébauche
 * (inc/pages-redigees.php). Ce que la loi impose et que le site applique (le minimum des frais de port, la TVA du
 * livre, la rétractation en ligne) est écrit ; les tarifs, les délais et les pays, qu'on ne connaît pas, restent entre
 * crochets.
 *
 * @package editeurs-reunis
 */

$er_l = static fn( $chemin ) => esc_url( home_url( $chemin ) );

echo er_r_chapo( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Ce qu’il faut savoir sur la livraison de vos livres, et sur ce que vous pouvez faire si vous changez d’avis.',
	'Vous avez quatorze jours pour renoncer à un achat.'
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'La livraison',
	array(
		'[Les pays desservis, les transporteurs et les délais d’expédition&nbsp;: à compléter.]',
		'Les frais de port sont calculés dans le panier, avant le paiement. La loi impose au moins 3&nbsp;€ de frais de port quand les livres neufs d’une commande font moins de 35&nbsp;€, et au moins un centime au-delà&nbsp;: la livraison d’un livre neuf n’est jamais tout à fait gratuite. [Les tarifs&nbsp;: à compléter.]',
		'Les prix sont toutes taxes comprises. Les livres, et leur livraison, portent une TVA de 5,5&nbsp;%.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Changer d’avis',
	array(
		'Vous avez quatorze jours, à compter de la réception de votre commande, pour y renoncer, sans avoir à vous justifier. Remplissez le formulaire <a href="' . $er_l( '/retractation/' ) . '">Renoncer au contrat ici</a>, que vous trouvez aussi en bas de chaque page et dans vos courriels de commande&nbsp;: votre nom, la commande, l’adresse où recevoir la réponse. Un accusé de réception vous est envoyé aussitôt par courriel.',
		'Renvoyez ensuite les livres, dans les quatorze jours et dans leur état d’origine, à la librairie&nbsp;: Les Éditeurs réunis, 11, rue de la Montagne-Sainte-Geneviève, 75005 Paris. [Qui paie le retour&nbsp;: à préciser.]',
		'Nous vous remboursons dans les quatorze jours qui suivent votre demande, par le moyen de paiement utilisé&nbsp;; nous pouvons attendre d’avoir reçu les livres.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Un livre abîmé ou une erreur',
	array(
		'Un livre arrivé abîmé, ou qui n’est pas celui que vous avez commandé&nbsp;? Écrivez-nous dans les meilleurs délais à <a href="mailto:les-editeurs-reunis@orange.fr">les-editeurs-reunis@orange.fr</a>, avec le numéro de la commande et, si possible, une photo. [Ce que fait la librairie&nbsp;: échange ou remboursement, à préciser.]',
	)
);

echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'Conditions générales de vente' => '/conditions-generales-de-vente/',
		'Questions fréquentes'          => '/faq/',
		'Renoncer au contrat ici'       => '/retractation/',
		'La librairie'                  => '/librairie/',
	)
);
unset( $er_l );
