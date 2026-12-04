<?php
/**
 * Le volet du panier (PA1, canevas « Le parcours d'achat », retenu le 4 déc. 2026 : « le bouton x doit se trouver au
 * même endroit que le bouton panier pour faire l'interrupteur on / off »).
 *
 * - « Ajouter au panier », partout (la page d'un livre, son bandeau, les cartes, les pages rédigées) met le livre au
 *   panier sans quitter la page et ouvre le volet : « Ajouté au panier », le livre ajouté en tête, le reste du panier,
 *   le sous-total, « Commander » ; « Voir le panier » et « Continuer mes achats » dessous.
 * - Le sac de l'en-tête ouvre et ferme le volet, à la même place : ouvert, il devient une croix (comme le menu ≡, qui
 *   devient × sur le plan). Le volet s'ouvre à droite, sous la barre du nom, qui reste en vue ; un voile sur la page.
 * - Au téléphone, où la barre n'a pas de sac, le volet monte du bas de l'écran, avec sa poignée et sa croix ; on le
 *   referme en le faisant glisser vers le bas, d'un toucher sur le voile ou par la croix.
 * - Dans le volet : la quantité (− et +) et « Retirer », lus et écrits dans l'API du magasin de WooCommerce ; le compte
 *   en une ligne au bas (il était dans l'ancien panneau du sac).
 *
 * Le volet est le même sur toutes les pages (la page est en cache) : il se remplit à l'ouverture. Pas sur le panier ni
 * sur la caisse, où le sac mène au panier. Le dessin : assets/css/55-volet-panier.css ; le script :
 * assets/js/volet-panier.js.
 *
 * @package editeurs-reunis
 */

/**
 * Le volet a-t-il sa place sur cette page ? Pas sur le panier ni sur la caisse (ni sur la commande reçue).
 */
function er_volet_ici() {
	if ( ! function_exists( 'WC' ) ) {
		return false;
	}
	return ! ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) );
}

/**
 * Les pictos du volet : la croix et la coche.
 *
 * @param string $nom 'croix' ou 'coche'.
 */
function er_volet_picto( $nom ) {
	$traits = array(
		'croix' => '<path d="M6 6l12 12M18 6L6 18"/>',
		'coche' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
	);
	return '<svg class="er-volet-' . esc_attr( $nom ) . '" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $traits[ $nom ] . '</svg>';
}

/**
 * Le volet, vide : le script le remplit depuis l'API du magasin.
 */
function er_volet_panier() {
	$panier = wc_get_cart_url();
	$caisse = wc_get_checkout_url();
	$compte = wc_get_page_permalink( 'myaccount' );
	$livres = wc_get_page_permalink( 'shop' );
	return '<div class="er-volet-voile" hidden></div>'
		. '<aside class="er-volet" id="er-volet" hidden aria-labelledby="er-volet-titre" tabindex="-1">'
		. '<div class="er-volet-poignee" aria-hidden="true"></div>'
		. '<div class="er-volet-tete">'
		. '<p class="er-volet-ajoute" role="status" hidden>' . er_volet_picto( 'coche' ) . '<span>' . esc_html__( 'Ajouté au panier', 'editeurs-reunis' ) . '</span></p>'
		// La croix du volet ne sert qu'au téléphone : ailleurs, c'est le sac de l'en-tête, devenu croix, qui referme.
		. '<button type="button" class="er-volet-fermer" aria-label="' . esc_attr__( 'Fermer le panier', 'editeurs-reunis' ) . '">' . er_volet_picto( 'croix' ) . '</button></div>'
		. '<h2 class="er-volet-titre" id="er-volet-titre">' . esc_html__( 'Votre panier', 'editeurs-reunis' ) . '</h2>'
		. '<div class="er-volet-liste" aria-live="polite"'
		. ' data-moins="' . esc_attr__( 'Un exemplaire de moins : %s', 'editeurs-reunis' ) . '"'
		. ' data-plus="' . esc_attr__( 'Un exemplaire de plus : %s', 'editeurs-reunis' ) . '"'
		. ' data-retirer="' . esc_attr__( 'Retirer', 'editeurs-reunis' ) . '"'
		. ' data-retirer-titre="' . esc_attr__( 'Retirer du panier : %s', 'editeurs-reunis' ) . '"'
		. ' data-quantite="' . esc_attr__( 'Quantité', 'editeurs-reunis' ) . '"'
		. ' data-erreur="' . esc_attr__( 'Le panier n’a pas pu être mis à jour. Réessayez dans un instant.', 'editeurs-reunis' ) . '">'
		. '<p class="er-volet-attente">' . esc_html__( 'Votre panier…', 'editeurs-reunis' ) . '</p></div>'
		. '<div class="er-volet-vide" hidden><p>' . esc_html__( 'Votre panier est vide.', 'editeurs-reunis' ) . '</p>'
		. '<a href="' . esc_url( $livres ) . '">' . esc_html__( 'Toute la librairie →', 'editeurs-reunis' ) . '</a></div>'
		. '<div class="er-volet-bas" hidden>'
		. '<p class="er-volet-sous-total"><span>' . esc_html__( 'Sous-total', 'editeurs-reunis' ) . '</span><span class="er-volet-montant"></span></p>'
		. '<p class="er-volet-note">' . esc_html__( 'La livraison se choisit à la caisse.', 'editeurs-reunis' ) . '</p>'
		. '<a class="er-volet-commander" href="' . esc_url( $caisse ) . '">' . esc_html__( 'Commander', 'editeurs-reunis' ) . '</a>'
		. '<p class="er-volet-liens"><a href="' . esc_url( $panier ) . '">' . esc_html__( 'Voir le panier', 'editeurs-reunis' ) . '</a>'
		. '<button type="button" class="er-volet-continuer">' . esc_html__( 'Continuer mes achats', 'editeurs-reunis' ) . '</button></p></div>'
		. '<p class="er-volet-compte"><a href="' . esc_url( $compte ) . '">' . ( is_user_logged_in() ? esc_html__( 'Mon compte', 'editeurs-reunis' ) : esc_html__( 'Me connecter à mon compte', 'editeurs-reunis' ) ) . '</a></p>'
		. '</aside>';
}

add_action(
	'wp_footer',
	function () {
		if ( er_volet_ici() ) {
			echo er_volet_panier(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé dans er_volet_panier().
		}
	},
	5
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! er_volet_ici() ) {
			return;
		}
		wp_enqueue_script(
			'editeurs-reunis-volet-panier',
			get_theme_file_uri( 'assets/js/volet-panier.js' ),
			array(),
			wp_get_theme()->get( 'Version' ) . '.' . filemtime( get_theme_file_path( 'assets/js/volet-panier.js' ) ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_localize_script(
			'editeurs-reunis-volet-panier',
			'erVolet',
			array(
				'magasin' => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
				'ajouter' => class_exists( 'WC_AJAX' ) ? esc_url_raw( WC_AJAX::get_endpoint( 'add_to_cart' ) ) : '',
			)
		);
	}
);

/**
 * L'auteur sous le titre, dans le volet, le panier et la caisse : une donnée de la ligne du panier (« Auteur »), que
 * l'API du magasin donne avec chaque livre et que les blocs de WooCommerce affichent sous le nom (le libellé est caché
 * par la feuille de style : on ne voit que le nom, en capitales). Le même nom est gardé sur la ligne de la commande,
 * pour la commande reçue et les courriels.
 */
add_filter(
	'woocommerce_get_item_data',
	function ( $donnees, $ligne ) {
		$auteurs = function_exists( 'er_em_auteurs' ) && ! empty( $ligne['product_id'] ) ? er_em_auteurs( (int) $ligne['product_id'] ) : '';
		if ( '' !== $auteurs ) {
			$donnees[] = array(
				'key'   => __( 'Auteur', 'editeurs-reunis' ),
				'value' => $auteurs,
			);
		}
		return $donnees;
	},
	10,
	2
);
add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $item, $cle, $ligne ) {
		$auteurs = function_exists( 'er_em_auteurs' ) && ! empty( $ligne['product_id'] ) ? er_em_auteurs( (int) $ligne['product_id'] ) : '';
		if ( '' !== $auteurs ) {
			$item->add_meta_data( __( 'Auteur', 'editeurs-reunis' ), $auteurs, true );
		}
	},
	10,
	3
);
