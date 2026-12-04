<?php
/**
 * Le parcours d'achat, après le volet du panier (inc/volet-panier.php) : la page du panier (PA2), la caisse (PA3), la
 * commande reçue (PA4), le courriel de commande (PA5). Canevas « Le parcours d'achat », retenu le 4 déc. 2026.
 *
 * - Le panier et la caisse restent les blocs de WooCommerce (le contenu des deux pages) : les gabarits du thème
 *   (templates/page-cart.html, page-checkout.html) leur donnent le grand titre en Garamond, et quelques réglages des
 *   blocs passent ici, dans les attributs data-* que lit leur script (comme le bouton « Commander et payer », dans
 *   l'extension : vente-a-distance.php) : « Commander », pas de ventes croisées, les étapes numérotées et leurs titres.
 * - La caisse a son en-tête réduit : le nom, « Paiement sécurisé », « Retour au panier » (patterns/en-tete-caisse.php).
 * - On commande sans compte : l'adresse électronique suffit.
 * - La commande reçue : « Merci. », le numéro, ce qui va se passer jusqu'à la rétractation, le récapitulatif, de quoi
 *   rester sur le site (templates/order-confirmation.html, [er_commande_recue]).
 * - Les courriels de WooCommerce sur le papier du site : les couleurs, le Garamond des titres, les textes de la
 *   confirmation ; le nom de l'auteur sous chaque livre (inc/volet-panier.php le garde sur la commande).
 *
 * Ce qu'on ne sait pas encore (le délai de préparation) reste entre crochets. Le dessin : assets/css/56-achat.css.
 *
 * @package editeurs-reunis
 */

/* Les réglages des blocs du panier et de la caisse ------------------------------------------------------------- */

/**
 * Pose (ou remplace) un attribut data-* sur la première balise d'un bloc.
 *
 * @param string $html   Le HTML du bloc.
 * @param string $nom    Le nom de l'attribut, sans « data- ».
 * @param string $valeur Sa valeur.
 */
function er_achat_poser( $html, $nom, $valeur ) {
	$attribut = 'data-' . $nom . '="' . esc_attr( $valeur ) . '"';
	$motif    = '/\sdata-' . preg_quote( $nom, '/' ) . '="[^"]*"/';
	if ( preg_match( $motif, $html ) ) {
		return (string) preg_replace_callback( $motif, fn() => ' ' . $attribut, $html, 1 );
	}
	return (string) preg_replace_callback( '/<div\b/', fn() => '<div ' . $attribut, $html, 1 );
}

/**
 * Les réglages, bloc par bloc : un attribut à poser, ou rien (le bloc disparaît).
 */
function er_achat_reglages() {
	return array(
		// Le panier.
		'woocommerce/proceed-to-checkout-block'          => array( 'button-label' => __( 'Commander', 'editeurs-reunis' ) ),
		'woocommerce/cart-order-summary-heading-block'   => array( 'content' => __( 'Récapitulatif', 'editeurs-reunis' ) ),
		'woocommerce/cart-cross-sells-block'             => null,
		'woocommerce/cart-express-payment-block'         => null,
		'woocommerce/cart-accepted-payment-methods-block' => null,
		// La caisse : les étapes numérotées, leurs titres ; le retour au panier est dans l'en-tête.
		'woocommerce/checkout'                           => array( 'show-form-step-numbers' => 'true' ),
		'woocommerce/checkout-contact-information-block' => array( 'title' => __( 'Vos coordonnées', 'editeurs-reunis' ) ),
		'woocommerce/checkout-shipping-method-block'     => array( 'title' => __( 'Livraison ou retrait', 'editeurs-reunis' ) ),
		'woocommerce/checkout-shipping-address-block'    => array( 'title' => __( 'L’adresse de livraison', 'editeurs-reunis' ) ),
		'woocommerce/checkout-billing-address-block'     => array( 'title' => __( 'L’adresse de facturation', 'editeurs-reunis' ) ),
		'woocommerce/checkout-shipping-methods-block'    => array( 'title' => __( 'La livraison', 'editeurs-reunis' ) ),
		'woocommerce/checkout-pickup-options-block'      => array( 'title' => __( 'Le retrait', 'editeurs-reunis' ) ),
		'woocommerce/checkout-payment-block'             => array( 'title' => __( 'Le paiement', 'editeurs-reunis' ) ),
		'woocommerce/checkout-actions-block'             => array( 'show-return-to-cart' => 'false' ),
	);
}

add_filter(
	'render_block',
	function ( $html, $bloc ) {
		$nom      = $bloc['blockName'] ?? '';
		$reglages = er_achat_reglages();
		if ( ! $nom || ! array_key_exists( $nom, $reglages ) ) {
			return $html;
		}
		if ( null === $reglages[ $nom ] ) {
			return '';
		}
		foreach ( $reglages[ $nom ] as $attribut => $valeur ) {
			$html = er_achat_poser( (string) $html, $attribut, $valeur );
		}
		return $html;
	},
	10,
	2
);

// On commande sans compte (l'adresse électronique suffit) ; « Se connecter » pour qui en a un.
add_filter( 'pre_option_woocommerce_enable_guest_checkout', fn() => 'yes' );
add_filter( 'pre_option_woocommerce_enable_checkout_login_reminder', fn() => 'yes' );

/**
 * Le grand titre du panier, de la caisse : en Garamond, comme les pages types.
 *
 * @param array $attributs « quoi » : panier ou caisse.
 */
function er_achat_titre( $attributs = array() ) {
	$quoi   = is_array( $attributs ) && isset( $attributs['quoi'] ) ? $attributs['quoi'] : 'panier';
	$titres = array(
		'panier' => __( 'Votre panier', 'editeurs-reunis' ),
		'caisse' => __( 'La commande', 'editeurs-reunis' ),
	);
	return '<h1 class="er-achat-titre alignwide">' . esc_html( $titres[ $quoi ] ?? $titres['panier'] ) . '</h1>';
}
add_shortcode( 'er_achat_titre', 'er_achat_titre' );

/**
 * Trois lignes qui rassurent, sous le récapitulatif du panier (assets/js/achat.js les y range).
 */
function er_achat_rassurer() {
	$lignes = array(
		__( 'Paiement sécurisé par Stripe : la librairie ne voit jamais votre numéro de carte.', 'editeurs-reunis' ),
		__( 'Quatorze jours pour changer d’avis, sans avoir à vous justifier.', 'editeurs-reunis' ),
		__( 'Le prix des livres neufs est fixé par l’éditeur, partout le même (prix unique du livre).', 'editeurs-reunis' ),
	);
	$html = '';
	foreach ( $lignes as $l ) {
		$html .= '<li>' . esc_html( $l ) . '</li>';
	}
	return '<ul class="er-achat-rassurer">' . $html . '</ul>';
}
add_shortcode( 'er_achat_rassurer', 'er_achat_rassurer' );

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			wp_enqueue_script(
				'editeurs-reunis-achat',
				get_theme_file_uri( 'assets/js/achat.js' ),
				array(),
				wp_get_theme()->get( 'Version' ) . '.' . filemtime( get_theme_file_path( 'assets/js/achat.js' ) ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
	}
);

/**
 * L'en-tête de la caisse : le nom, « Paiement sécurisé », « Retour au panier ».
 */
function er_achat_entete_caisse() {
	$cadenas = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="10.5" width="14" height="10" rx="1.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/></svg>';
	$logo    = function_exists( 'er_logo_contenu' ) ? er_logo_contenu() : esc_html( get_bloginfo( 'name' ) );
	return '<div class="er-barre er-caisse-barre"><div class="er-caisse-dedans">'
		. '<p class="er-logo"><a href="' . er_lien() . '" rel="home">' . $logo . '</a></p>'
		. '<p class="er-caisse-outils"><span class="er-caisse-sur">' . $cadenas . esc_html__( 'Paiement sécurisé', 'editeurs-reunis' ) . '</span>'
		. '<a href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'Retour au panier', 'editeurs-reunis' ) . '</a></p>'
		. '</div></div>';
}
add_shortcode( 'er_achat_entete_caisse', 'er_achat_entete_caisse' );

/* La commande reçue ---------------------------------------------------------------------------------------------- */

/**
 * La commande de la page de remerciement, si la clé de l'adresse est la sienne (comme la page de WooCommerce).
 */
function er_commande_recue_commande() {
	$id  = absint( get_query_var( 'order-received' ) );
	$cle = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- la clé de la commande, comparée à la sienne.
	$o   = $id ? wc_get_order( $id ) : false;
	if ( ! $o instanceof WC_Order || '' === $cle || ! hash_equals( $o->get_order_key(), $cle ) ) {
		return null;
	}
	return $o;
}

/**
 * La commande part-elle de la librairie, à retirer sur place ?
 *
 * @param WC_Order $o La commande.
 */
function er_commande_retrait( $o ) {
	foreach ( $o->get_shipping_methods() as $m ) {
		if ( in_array( $m->get_method_id(), array( 'local_pickup', 'pickup_location' ), true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Un livre de la commande, en A : la couverture, le titre en italique, l'auteur en capitales, la quantité, le prix.
 *
 * @param WC_Order_Item_Product $item La ligne.
 * @param WC_Order              $o    La commande.
 */
function er_commande_ligne( $item, $o ) {
	$p      = $item->get_product();
	$nom    = html_entity_decode( $item->get_name(), ENT_QUOTES, 'UTF-8' );
	$auteur = (string) $item->get_meta( __( 'Auteur', 'editeurs-reunis' ) );
	if ( '' === $auteur && $p && function_exists( 'er_em_auteurs' ) ) {
		$auteur = er_em_auteurs( $p->get_parent_id() ? $p->get_parent_id() : $p->get_id() );
	}
	$image = $p && $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), 'thumbnail', false, array( 'alt' => '' ) ) : '<span class="er-recue-sans"></span>';
	$ru    = fn( $s ) => preg_match( '/\p{Cyrillic}/u', $s ) ? ' lang="ru"' : '';
	$q     = (int) $item->get_quantity();
	return '<li class="er-recue-livre"><span class="er-recue-couv">' . $image . '</span><span class="er-recue-mots">'
		. '<span class="er-recue-ligne"><span class="er-recue-nom"' . $ru( $nom ) . '>' . esc_html( $nom ) . '</span>'
		. '<span class="er-recue-prix">' . wp_kses_post( $o->get_formatted_line_subtotal( $item ) ) . '</span></span>'
		. ( '' !== $auteur ? '<span class="er-recue-auteur"' . $ru( $auteur ) . '>' . esc_html( $auteur ) . '</span>' : '' )
		. ( $q > 1 ? '<span class="er-recue-q">' . esc_html( sprintf( /* translators: %d: le nombre d'exemplaires. */ _n( '%d exemplaire', '%d exemplaires', $q, 'editeurs-reunis' ), $q ) ) . '</span>' : '' )
		. '</span></li>';
}

/**
 * La page de remerciement (PA4).
 */
function er_commande_recue() {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return '';
	}
	$o = er_commande_recue_commande();

	// Le paiement n'a pas abouti : on le dit, et le bouton pour payer.
	if ( $o && $o->has_status( 'failed' ) ) {
		return '<div class="er-recue er-recue-echec alignwide"><div class="er-recue-gauche"><h1 class="er-recue-titre er-recue-titre-moyen">' . esc_html__( 'Le paiement n’a pas abouti.', 'editeurs-reunis' ) . '</h1>'
			/* translators: %s: le numéro de la commande. */
			. '<p class="er-recue-phrase">' . esc_html( sprintf( __( 'Votre commande n° %s attend son règlement. Vous pouvez réessayer, avec la même carte ou une autre.', 'editeurs-reunis' ), $o->get_order_number() ) ) . '</p>'
			. '<p><a class="er-recue-bouton" href="' . esc_url( $o->get_checkout_payment_url() ) . '">' . esc_html__( 'Payer la commande', 'editeurs-reunis' ) . '</a></p></div></div>';
	}

	$retrait = $o && er_commande_retrait( $o );
	if ( $o ) {
		/* translators: 1: le numéro de la commande, 2: l'adresse électronique. */
		$phrase = sprintf( __( 'Votre commande n° %1$s est enregistrée. Un courriel de confirmation vient de partir à %2$s.', 'editeurs-reunis' ), $o->get_order_number(), $o->get_billing_email() );
	} else {
		$phrase = __( 'Votre commande est enregistrée. Un courriel de confirmation vient de partir.', 'editeurs-reunis' );
	}

	$etapes = array(
		$retrait
			? array( __( 'La librairie prépare votre commande', 'editeurs-reunis' ), __( 'Un courriel vous prévient quand elle vous attend à la librairie.', 'editeurs-reunis' ) )
			: array( __( 'La librairie prépare votre colis', 'editeurs-reunis' ), __( '[Le délai de préparation : à préciser.]', 'editeurs-reunis' ) ),
		$retrait
			? array( __( 'Vous passez la chercher', 'editeurs-reunis' ), esc_html__( '11, rue de la Montagne-Sainte-Geneviève, Paris 5e, aux heures d’ouverture de la librairie.', 'editeurs-reunis' ) )
			: array( __( 'Un courriel vous prévient du départ du colis', 'editeurs-reunis' ), __( 'Il part à l’adresse de livraison ci-contre.', 'editeurs-reunis' ) ),
		array(
			__( 'Vous changez d’avis ?', 'editeurs-reunis' ),
			esc_html__( 'Vous avez quatorze jours après réception :', 'editeurs-reunis' ) . ' <a href="' . esc_url( function_exists( 'er_retractation_url' ) ? er_retractation_url( $o ? $o : null ) : home_url( '/retractation/' ) ) . '">'
				. esc_html( function_exists( 'er_retractation_libelle' ) ? er_retractation_libelle() : __( 'Renoncer au contrat ici', 'editeurs-reunis' ) ) . '</a>.',
		),
	);
	$suite = '';
	foreach ( $etapes as $i => $e ) {
		// Les deux premières phrases sont du texte ; la troisième porte le lien (déjà échappée ci-dessus).
		$detail = 2 === $i || ( 1 === $i && $retrait ) ? $e[1] : esc_html( $e[1] );
		$suite .= '<li><span class="er-recue-n">' . ( $i + 1 ) . '</span><span><span class="er-recue-etape">' . esc_html( $e[0] ) . '</span>'
			. '<span class="er-recue-detail">' . $detail . '</span></span></li>';
	}

	$droite = '';
	if ( $o ) {
		$livres = '';
		foreach ( $o->get_items() as $item ) {
			if ( $item instanceof WC_Order_Item_Product ) {
				$livres .= er_commande_ligne( $item, $o );
			}
		}
		$totaux = '';
		foreach ( $o->get_order_item_totals() as $cle => $t ) {
			$fort    = 'order_total' === $cle ? ' class="est-total"' : '';
			$libelle = (string) preg_replace( '/[\s\x{00a0}\x{202f}]*:\s*$/u', '', (string) $t['label'] );
			$totaux .= '<div' . $fort . '><dt>' . wp_kses_post( $libelle ) . '</dt><dd>' . wp_kses_post( $t['value'] ) . '</dd></div>';
		}
		$adresse = $retrait ? esc_html__( 'Retrait à la librairie', 'editeurs-reunis' ) : wp_kses_post( $o->get_formatted_shipping_address( '' ) );
		$droite  = '<aside class="er-recue-droite"><div class="er-recue-recap"><h2>' . esc_html__( 'Votre commande', 'editeurs-reunis' ) . '</h2>'
			. '<ul class="er-recue-livres">' . $livres . '</ul><dl class="er-recue-totaux">' . $totaux . '</dl>'
			. ( '' !== trim( wp_strip_all_tags( $adresse ) ) ? '<p class="er-recue-sur">' . ( $retrait ? esc_html__( 'Livraison', 'editeurs-reunis' ) : esc_html__( 'Livraison à', 'editeurs-reunis' ) ) . '</p><p class="er-recue-adresse">' . $adresse . '</p>' : '' )
			. '</div></aside>';
	}

	$liens = array(
		'centre-culturel/evenements/' => __( 'Les prochaines rencontres', 'editeurs-reunis' ),
		'journal/'                    => __( 'Le journal', 'editeurs-reunis' ),
		'centre-culturel/podcasts/'   => __( 'Nos podcasts', 'editeurs-reunis' ),
	);
	$attente = '';
	foreach ( $liens as $chemin => $nom ) {
		$attente .= '<li><a href="' . er_lien( $chemin ) . '"><span>' . esc_html( $nom ) . '</span><span aria-hidden="true">→</span></a></li>';
	}

	return '<div class="er-recue alignwide"><div class="er-recue-gauche">'
		. '<h1 class="er-recue-titre">' . esc_html__( 'Merci.', 'editeurs-reunis' ) . '</h1>'
		. '<p class="er-recue-phrase">' . esc_html( $phrase ) . '</p>'
		. '<h2 class="er-recue-sous-titre">' . esc_html__( 'Et maintenant', 'editeurs-reunis' ) . '</h2><ol class="er-recue-suite">' . $suite . '</ol></div>'
		. $droite . '</div>'
		. '<section class="er-recue-attente alignwide"><h2>' . ( $retrait ? esc_html__( 'En attendant', 'editeurs-reunis' ) : esc_html__( 'En attendant le colis', 'editeurs-reunis' ) ) . '</h2><ul>' . $attente . '</ul></section>';
}
add_shortcode( 'er_commande_recue', 'er_commande_recue' );

/* Les courriels -------------------------------------------------------------------------------------------------- */

// Les couleurs des courriels de WooCommerce : le papier du site, l'encre, le gris des notes.
foreach (
	array(
		'woocommerce_email_base_color'            => '#1C1C1C',
		'woocommerce_email_background_color'      => '#F2EDE3',
		'woocommerce_email_body_background_color' => '#FFFFFF',
		'woocommerce_email_text_color'            => '#1C1C1C',
		'woocommerce_email_footer_text_color'     => '#6B6B66',
	) as $er_option => $er_couleur
) {
	add_filter( 'pre_option_' . $er_option, fn() => $er_couleur );
}
unset( $er_option, $er_couleur );

/**
 * La feuille des courriels, ajoutée à celle de WooCommerce : le Garamond des titres (Georgia quand la messagerie ne
 * l'a pas), les filets fins, l'auteur en capitales sans son libellé.
 *
 * @param string $css La feuille de WooCommerce.
 */
function er_achat_courriel_css( $css ) {
	return $css . '
#wrapper { padding-top: 32px; }
#template_container { border: 1px solid #E4E0D8 !important; border-radius: 0 !important; box-shadow: none !important; }
#template_header { background: #FFFFFF !important; color: #1C1C1C !important; border-bottom: 1px solid #E4E0D8; border-radius: 0 !important; }
#template_header h1, h1, h2, h3 { font-family: "EB Garamond", Garamond, Georgia, "Times New Roman", serif !important; font-weight: 400 !important; color: #1C1C1C !important; text-shadow: none !important; letter-spacing: -0.01em; }
#template_header h1 { font-size: 34px !important; line-height: 1.15 !important; }
h2 { font-size: 24px !important; }
#body_content, #body_content_inner, td, th { font-family: Helvetica, Arial, sans-serif !important; color: #1C1C1C; }
#body_content_inner { font-size: 14px; line-height: 1.65; }
.td { border-color: #E4E0D8 !important; }
a { color: #1C1C1C !important; text-decoration: underline; }
.wc-item-meta { margin: 6px 0 0 !important; padding: 0 !important; list-style: none !important; }
.wc-item-meta li { margin: 0 !important; font-size: 10px; letter-spacing: 0.12em; text-transform: uppercase; color: #4A4A48; }
.wc-item-meta-label { display: none !important; }
.wc-item-meta p { display: inline !important; margin: 0 !important; }
#template_footer #credit { color: #6B6B66 !important; font-family: Helvetica, Arial, sans-serif !important; font-size: 12px; line-height: 1.6; }
';
}
add_filter( 'woocommerce_email_styles', 'er_achat_courriel_css', 20 );

// Les textes de la confirmation (commande payée, ou en attente d'un virement) : le ton d'une lettre de libraire.
foreach ( array( 'customer_processing_order', 'customer_on_hold_order' ) as $er_courriel ) {
	add_filter( 'woocommerce_email_heading_' . $er_courriel, fn() => __( 'Merci pour votre commande', 'editeurs-reunis' ) );
	add_filter(
		'woocommerce_email_additional_content_' . $er_courriel,
		fn() => __( 'Nous vous écrirons quand votre commande partira, ou quand elle vous attendra à la librairie. Une question ? Écrivez-nous à les-editeurs-reunis@orange.fr.', 'editeurs-reunis' )
	);
}
unset( $er_courriel );

add_filter(
	'woocommerce_email_footer_text',
	fn() => __( 'Les Éditeurs réunis · 11, rue de la Montagne-Sainte-Geneviève, 75005 Paris', 'editeurs-reunis' )
);
