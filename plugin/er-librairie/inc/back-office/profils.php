<?php
/**
 * Les profils du back-office (17 déc. 2026, canevas « Le site au propre », page « Le back-office », planche « Les
 * profils »). André : « le simplifier selon les profils utilisateurs pour que la libraire n'ait accès qu'à la gestion
 * des commandes et la librairie ».
 *
 * - Libraire : les commandes et les livres (prix, stock, ISBN, couverture, classements), les médias. Rien d'autre : ni
 *   les pages, ni le journal, ni les réglages. Les livres de YMCA-Press sont des livres comme les autres.
 * - Rédaction : le centre culturel (rencontres, expositions), le journal, les vidéos et les pages ; ni les commandes ni
 *   les livres. Les droits d'un éditeur de WordPress, sous un nom qui dit ce qu'il fait.
 * - Administrateur : tout, comme avant.
 *
 * Le menu ne montre que ce qu'un profil peut faire (menus.php), et une adresse tapée à la main n'ouvre pas le reste :
 * ce sont les droits qui décident, pas le menu.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

// Un numéro de plus quand la liste des droits change : les rôles sont refaits une fois, au chargement suivant.
const ER_PROFILS_VERSION = 1;

/**
 * Les profils et leurs droits.
 *
 * @return array<string, array{nom: string, droits: array<string, bool>}>
 */
function er_profils() {
	$livres    = array(
		'read_product', 'edit_product', 'delete_product', 'edit_products', 'edit_others_products', 'edit_published_products',
		'edit_private_products', 'publish_products', 'read_private_products', 'delete_products', 'delete_published_products',
		'delete_private_products', 'delete_others_products', 'manage_product_terms', 'edit_product_terms',
		'delete_product_terms', 'assign_product_terms',
	);
	// Les commandes : les voir, les traiter, les rembourser ; pas les supprimer (une commande annulée le reste).
	$commandes = array(
		'read_shop_order', 'edit_shop_order', 'edit_shop_orders', 'edit_others_shop_orders', 'edit_published_shop_orders',
		'edit_private_shop_orders', 'publish_shop_orders', 'read_private_shop_orders',
	);
	// view_admin_dashboard : sans edit_posts ni manage_woocommerce, WooCommerce renverrait la libraire vers « Mon compte ».
	$libraire  = array_merge( array( 'read', 'upload_files', 'view_admin_dashboard' ), $livres, $commandes );
	$redaction = array(
		'read', 'upload_files', 'unfiltered_html', 'manage_categories', 'moderate_comments',
		'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_private_posts', 'publish_posts', 'read_private_posts',
		'delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts',
		'edit_pages', 'edit_others_pages', 'edit_published_pages', 'edit_private_pages', 'publish_pages', 'read_private_pages',
		'delete_pages', 'delete_others_pages', 'delete_published_pages', 'delete_private_pages',
	);
	return array(
		'er_libraire'  => array(
			'nom'    => __( 'Libraire', 'er-librairie' ),
			'droits' => array_fill_keys( $libraire, true ),
		),
		'er_redaction' => array(
			'nom'    => __( 'Rédaction', 'er-librairie' ),
			'droits' => array_fill_keys( $redaction, true ),
		),
	);
}

/**
 * Le profil d'un compte, pour le menu et le tableau de bord : administrateur, libraire, redaction (ou autre).
 *
 * @param WP_User|null $compte Le compte (celui qui est connecté par défaut).
 */
function er_profil( $compte = null ) {
	$compte = $compte ? $compte : wp_get_current_user();
	$roles  = $compte ? (array) $compte->roles : array();
	if ( in_array( 'administrator', $roles, true ) ) {
		return 'administrateur';
	}
	if ( in_array( 'er_libraire', $roles, true ) || in_array( 'shop_manager', $roles, true ) ) {
		return 'libraire';
	}
	if ( in_array( 'er_redaction', $roles, true ) || in_array( 'editor', $roles, true ) ) {
		return 'redaction';
	}
	return 'autre';
}

// Les rôles, refaits quand la liste change (une fois : l'option garde la version).
add_action(
	'init',
	function () {
		if ( (int) get_option( 'er_profils_version' ) >= ER_PROFILS_VERSION ) {
			return;
		}
		foreach ( er_profils() as $role => $profil ) {
			remove_role( $role );
			add_role( $role, $profil['nom'], $profil['droits'] );
		}
		update_option( 'er_profils_version', ER_PROFILS_VERSION );
	},
	20
);

/**
 * Les classements des livres (auteurs, éditeurs, collections, sujets, époques, langues, rôles) : par défaut, WordPress
 * demande edit_posts pour en poser un sur un livre, et manage_categories pour en créer. La libraire n'a ni l'un ni
 * l'autre. Ils demandent désormais er_classer et er_gerer_classements, que l'on a dès qu'on peut écrire un livre ou un
 * article (ou gérer leurs classements) : rien ne change pour les autres comptes.
 */
add_filter(
	'register_taxonomy_args',
	function ( $args, $taxonomie, $types ) {
		if ( in_array( $taxonomie, array( 'product_cat', 'product_tag', 'product_brand', 'product_type', 'product_visibility', 'product_shipping_class', 'language', 'post_translations', 'term_language', 'term_translations' ), true ) ) {
			return $args;
		}
		if ( ! in_array( 'product', (array) $types, true ) || 0 === strpos( $taxonomie, 'pa_' ) ) {
			return $args;
		}
		$args['capabilities'] = array(
			'manage_terms' => 'er_gerer_classements',
			'edit_terms'   => 'er_gerer_classements',
			'delete_terms' => 'er_gerer_classements',
			'assign_terms' => 'er_classer',
		);
		return $args;
	},
	10,
	3
);
add_filter(
	'user_has_cap',
	function ( $droits ) {
		if ( ! empty( $droits['edit_posts'] ) || ! empty( $droits['edit_products'] ) ) {
			$droits['er_classer'] = true;
		}
		if ( ! empty( $droits['manage_categories'] ) || ! empty( $droits['manage_product_terms'] ) ) {
			$droits['er_gerer_classements'] = true;
		}
		return $droits;
	}
);

// La barre d'administration sur le site : WooCommerce la cache à qui n'a pas edit_posts ; la libraire la garde, pour
// passer de la page d'un livre à sa fiche.
add_filter( 'woocommerce_disable_admin_bar', fn( $cacher ) => current_user_can( 'edit_products' ) ? false : $cacher );
