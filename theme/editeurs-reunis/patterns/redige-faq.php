<?php
/**
 * Title: Page rédigée : les questions fréquentes
 * Slug: editeurs-reunis/redige-faq
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: Les questions qu'on pose à la librairie, par thème (texte d'essai ; ce qu'on ne sait pas, entre crochets).
 *
 * Écrit sur la page « Questions fréquentes » (/faq/) tant qu'elle est une ébauche (inc/pages-redigees.php). Les
 * réponses suivent ce que fait le site : le prix unique et les frais de port (er-librairie/inc/prix-du-livre.php), la
 * rétractation en ligne (vente-a-distance.php), le paiement par Stripe.
 *
 * @package editeurs-reunis
 */

$er_l = static fn( $chemin ) => esc_url( home_url( $chemin ) );

echo er_r_chapo( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les questions qu’on nous pose le plus souvent, sur les livres, les commandes et le centre.',
	'Une autre question&nbsp;? Écrivez-nous&nbsp;: les-editeurs-reunis@orange.fr.'
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les livres',
	array(
		er_r_question( 'Tous les livres de la librairie sont-ils sur le site&nbsp;?', 'Non&nbsp;: une grande partie de nos livres n’est qu’à la librairie, en particulier les livres de poche et le coin des livres d’occasion. Si vous ne trouvez pas un titre, écrivez-nous ou passez nous voir.' ),
		er_r_question( 'Avez-vous des livres en russe&nbsp;?', 'Oui&nbsp;: en russe, en français et en édition bilingue. Le filtre «&nbsp;Langue&nbsp;» de la <a href="' . $er_l( '/librairie/' ) . '">librairie</a> les sépare.' ),
		er_r_question( 'Pourquoi n’y a-t-il pas de remise sur les livres neufs&nbsp;?', 'Un livre neuf se vend au prix fixé par l’éditeur, partout en France&nbsp;: c’est la loi sur le prix unique du livre. Seuls les livres d’occasion, et certains livres anciens soldés comme la loi le permet, ont un autre prix. Les livres d’YMCA-Press n’ont jamais de remise.' ),
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'Les commandes',
	array(
		er_r_question( 'Comment payer&nbsp;?', 'Par carte bancaire, en ligne, au moment de la commande. Le paiement passe par Stripe&nbsp;: nous ne voyons jamais votre numéro de carte.' ),
		er_r_question( 'Combien coûte la livraison&nbsp;?', 'Les tarifs sont donnés dans le panier, avant de payer. La loi impose au moins 3&nbsp;€ de frais de port quand les livres neufs d’une commande font moins de 35&nbsp;€. [Les tarifs et les pays desservis&nbsp;: à compléter.] Voir <a href="' . $er_l( '/livraison-et-retours/' ) . '">Livraison et retours</a>.' ),
		er_r_question( 'Peut-on retirer sa commande à la librairie&nbsp;?', '[Pas pour l’instant&nbsp;: les commandes du site sont expédiées. À confirmer.]' ),
		er_r_question( 'J’ai changé d’avis&nbsp;: que faire&nbsp;?', 'Vous avez quatorze jours, à compter de la réception de votre commande, pour renoncer à votre achat sans donner de raison&nbsp;: remplissez le formulaire <a href="' . $er_l( '/retractation/' ) . '">Renoncer au contrat ici</a>, que vous trouvez aussi en bas de chaque page. Vous recevez aussitôt un accusé de réception par courriel.' ),
	)
);

echo er_r_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	'La librairie et le centre',
	array(
		er_r_question( 'Où êtes-vous, et quand&nbsp;?', 'Au 11, rue de la Montagne-Sainte-Geneviève, dans le 5<sup>e</sup> arrondissement de Paris (métro Maubert–Mutualité, ligne 10), du mardi au samedi, de 10&nbsp;h&nbsp;30 à 18&nbsp;h&nbsp;30.' ),
		er_r_question( 'Faut-il réserver pour une rencontre&nbsp;?', '[Comment réserver, et si l’entrée est libre&nbsp;: à préciser.] Le programme est dans <a href="' . $er_l( '/centre-culturel/evenements/' ) . '">Nos événements</a>.' ),
		er_r_question( 'Le site existe-t-il en russe et en anglais&nbsp;?', 'Oui, en français, en russe et en anglais&nbsp;: le choix de la langue est en haut de chaque page. [Les traductions sont en cours.]' ),
	)
);

echo er_r_plus_loin( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
	array(
		'Livraison et retours'          => '/livraison-et-retours/',
		'Conditions générales de vente' => '/conditions-generales-de-vente/',
		'Nous trouver'                  => '/nous-trouver/',
		'La librairie'                  => '/librairie/',
	)
);
unset( $er_l );
