<?php
/**
 * Le parcours d'achat (theme/editeurs-reunis/inc/achat.php) : les réglages des blocs du panier et de la caisse, passés
 * dans les attributs data-* que lit leur script ; les couleurs des courriels.
 *
 * @package editeurs-reunis
 */

function test_un_attribut_pose_sur_un_bloc() {
	egal( '<div data-button-label="Commander" class="x"></div>', er_achat_poser( '<div class="x"></div>', 'button-label', 'Commander' ), 'ajouté sur la première balise' );
	egal(
		'<div class="x" data-title="Vos coordonnées"><div data-title="b"></div></div>',
		er_achat_poser( '<div class="x" data-title="Contact"><div data-title="b"></div></div>', 'title', 'Vos coordonnées' ),
		'remplacé une seule fois, la balise intérieure intacte'
	);
	egal( '<div data-content="A &amp; B"></div>', er_achat_poser( '<div></div>', 'content', 'A & B' ), 'échappé' );
}

function test_les_blocs_du_panier_et_de_la_caisse_sont_regles() {
	$rendre = fn( $nom, $html ) => apply_filters( 'render_block', $html, array( 'blockName' => $nom ) );
	egal( '', $rendre( 'woocommerce/cart-cross-sells-block', '<div class="wp-block-woocommerce-cart-cross-sells-block"></div>' ), 'pas de ventes croisées' );
	egal( '', $rendre( 'woocommerce/cart-express-payment-block', '<div></div>' ), 'pas de paiement express dans le panier' );
	vrai( str_contains( $rendre( 'woocommerce/proceed-to-checkout-block', '<div class="p"></div>' ), 'data-button-label="Commander"' ), '« Commander »' );
	vrai( str_contains( $rendre( 'woocommerce/checkout', '<div class="wp-block-woocommerce-checkout"></div>' ), 'data-show-form-step-numbers="true"' ), 'les étapes numérotées' );
	vrai( str_contains( $rendre( 'woocommerce/checkout-payment-block', '<div></div>' ), 'data-title="Le paiement"' ), 'le titre du paiement' );
	egal( '<p>x</p>', $rendre( 'core/paragraph', '<p>x</p>' ), 'les autres blocs, intacts' );
}

function test_les_courriels_sur_le_papier_du_site() {
	egal( '#1C1C1C', apply_filters( 'pre_option_woocommerce_email_base_color', false ) );
	egal( '#F2EDE3', apply_filters( 'pre_option_woocommerce_email_background_color', false ) );
	vrai( str_contains( er_achat_courriel_css( '' ), '.wc-item-meta-label { display: none !important; }' ), 'l’auteur sans son libellé' );
	egal( 'Merci pour votre commande', apply_filters( 'woocommerce_email_heading_customer_processing_order', 'x' ) );
}
