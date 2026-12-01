<?php
/**
 * Title: Page rédigée : les conditions générales de vente
 * Slug: editeurs-reunis/redige-cgv
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: Un projet de conditions générales de vente : ce que la loi impose et que le site applique ; l'identité du vendeur et le médiateur entre crochets.
 *
 * Écrit sur la page « Conditions générales de vente » tant qu'elle est une ébauche (inc/pages-redigees.php). C'est un
 * projet : à compléter (les crochets) et à faire relire avant la mise en ligne. Les règles citées sont celles que le
 * site applique déjà (er-librairie/inc/prix-du-livre.php, vente-a-distance.php).
 *
 * @package editeurs-reunis
 */

$er_l = static fn( $chemin ) => esc_url( home_url( $chemin ) );

echo er_r_chapo( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les conditions dans lesquelles la librairie Les Éditeurs réunis vend ses livres sur ce site.',
	'[Projet&nbsp;: à compléter et à faire relire avant la mise en ligne.]'
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Le vendeur',
	array(
		'[Raison sociale, forme juridique et capital], 11, rue de la Montagne-Sainte-Geneviève, 75005 Paris. [Immatriculation&nbsp;: RCS et SIRET.] [Numéro de TVA intracommunautaire.] Courriel&nbsp;: <a href="mailto:les-editeurs-reunis@orange.fr">les-editeurs-reunis@orange.fr</a>.',
		'Ces conditions s’appliquent à toute commande passée sur ce site par un particulier. Elles peuvent changer&nbsp;: celles qui valent pour une commande sont celles en vigueur le jour où elle est passée.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les livres et leurs prix',
	array(
		'Les prix sont en euros, toutes taxes comprises&nbsp;; les livres portent une TVA de 5,5&nbsp;%. Les frais de port s’ajoutent, et sont indiqués avant le paiement.',
		'Un livre neuf se vend au prix fixé par son éditeur (loi du 10 août 1981 relative au prix du livre). Expédié, il ne peut faire l’objet d’aucune remise (loi du 8 juillet 2014). Seul un livre édité depuis plus de deux ans, et dont le dernier approvisionnement remonte à plus de six mois, peut être soldé. Les livres d’YMCA-Press, que la maison vend elle-même, ne le sont jamais.',
		'Un livre d’occasion porte la mention «&nbsp;Occasion&nbsp;», jusque dans le panier et la commande&nbsp;; son prix est libre.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'La commande et le paiement',
	array(
		'Vous choisissez vos livres, puis, dans le panier, l’adresse et le mode de livraison. Le bouton «&nbsp;Commander et payer&nbsp;» vous engage à payer la commande. Un courriel la confirme.',
		'Le paiement se fait en ligne, par carte bancaire, au moment de la commande. Il passe par Stripe&nbsp;: la librairie ne voit ni ne garde votre numéro de carte.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'La livraison',
	array(
		'Les pays desservis, les délais et les tarifs sont sur la page <a href="' . $er_l( '/livraison-et-retours/' ) . '">Livraison et retours</a>. Une commande qui contient des livres neufs pour moins de 35&nbsp;€ paie au moins 3&nbsp;€ de frais de port (arrêté du 4 avril 2023).',
		'Les livres voyagent aux risques de la librairie jusqu’à ce que vous les receviez.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Le droit de rétractation',
	array(
		'Vous avez quatorze jours, à compter de la réception des livres, pour renoncer à votre commande, sans avoir à vous justifier.',
		'Pour cela, le site met à votre disposition une fonction de rétractation en ligne&nbsp;: le lien <a href="' . $er_l( '/retractation/' ) . '">Renoncer au contrat ici</a>, en bas de chaque page, dans votre compte, dans le détail de chaque commande et dans les courriels de commande. Vous y indiquez votre nom, la commande et l’adresse où recevoir la réponse, puis vous confirmez&nbsp;; un accusé de réception, avec la date et l’heure de votre déclaration, vous est envoyé aussitôt par courriel. Ni compte ni motif ne sont demandés.',
		'Vous renvoyez les livres dans les quatorze jours qui suivent, à l’adresse de la librairie. [Les frais de retour&nbsp;: à préciser.] Nous vous remboursons dans les quatorze jours qui suivent votre déclaration, par le moyen de paiement utilisé&nbsp;; nous pouvons attendre d’avoir reçu les livres.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les garanties',
	array(
		'Les livres vendus bénéficient de la garantie légale de conformité (articles L.&nbsp;217-3 et suivants du Code de la consommation) et de la garantie des vices cachés (articles 1641 et suivants du Code civil). Un livre abîmé ou qui n’est pas celui commandé&nbsp;: écrivez-nous.',
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Vos données, un litige',
	array(
		'Ce que nous faisons de vos données est dit dans la <a href="' . $er_l( '/politique-de-confidentialite/' ) . '">politique de confidentialité</a>.',
		'En cas de litige, écrivez-nous d’abord&nbsp;: nous chercherons une solution. Vous pouvez aussi recourir gratuitement à un médiateur de la consommation&nbsp;: [nom et coordonnées du médiateur&nbsp;: à désigner]. Ces conditions sont soumises au droit français.',
	)
);

echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'Livraison et retours'           => '/livraison-et-retours/',
		'Renoncer au contrat ici'        => '/retractation/',
		'Politique de confidentialité'   => '/politique-de-confidentialite/',
		'Mentions légales'               => '/mentions-legales/',
	)
);
unset( $er_l );
