<?php
/**
 * Les ventes, d'une boutique à l'autre (décisions du 21 déc. 2026, André) : ce qui reste après la bascule de Wix.
 *
 * - **Les numéros.** Une commande venue de Wix garde son numéro (10001, 10002…), gardé dans `_er_numero` ; le site
 *   continue la même suite, sans trou : une commande reçoit le numéro suivant quand elle devient réelle (payée, en
 *   attente d'un virement, ou terminée), pas à sa création, pour qu'un panier abandonné n'en consomme pas. La suite
 *   commence quand l'import de Wix l'a posée (`er_numero_suivant`) ; avant, les commandes gardent le numéro de
 *   WooCommerce. L'identifiant interne de WooCommerce ne change pas : il est partagé avec les pages et les livres.
 *   La recherche des commandes trouve une commande par son numéro.
 * - **Les lignes libres.** Une vente Wix dont le titre n'avait pas de fiche garde son nom et la clé de ce nom
 *   (`_er_wix_cle`) ; quand une fiche de même titre et de même auteur paraît, elle reprend ces lignes d'elle-même.
 * - **Les meilleures ventes.** Le tri « Les meilleures ventes » de la librairie lit le compteur de ventes de chaque
 *   livre (`total_sales`) : il compte désormais les douze derniers mois, recomptés chaque nuit (WooCommerce l'augmente
 *   entre-temps à chaque commande). Les billets des rencontres gardent le leur, qui compte les places prises.
 *
 * L'import lui-même est dans l'extension de la bascule (er-bascule/inc/ventes-wix.php).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* Les numéros --------------------------------------------------------------------------------------------------- */

/**
 * Le numéro affiché d'une commande : le sien (Wix ou la suite), sinon celui de WooCommerce.
 *
 * @param string   $numero   Le numéro de WooCommerce.
 * @param WC_Order $commande La commande.
 */
function er_ventes_numero_affiche( $numero, $commande ) {
	if ( ! is_object( $commande ) || ! method_exists( $commande, 'get_meta' ) ) {
		return $numero;
	}
	$propre = (string) $commande->get_meta( '_er_numero' );
	return '' !== $propre ? $propre : $numero;
}
add_filter( 'woocommerce_order_number', 'er_ventes_numero_affiche', 10, 2 );

/**
 * Le prochain numéro de la suite, pris d'un seul coup en base (deux commandes au même instant n'ont pas le même), ou 0
 * si la suite n'est pas encore posée.
 */
function er_ventes_numero_prendre() {
	global $wpdb;
	if ( false === get_option( 'er_numero_suivant' ) ) {
		return 0;
	}
	if ( defined( 'DATABASE_TYPE' ) && 'sqlite' === DATABASE_TYPE ) {
		// Une copie locale sur SQLite, sans LAST_INSERT_ID( expr ) : lire puis écrire suffit à un seul utilisateur.
		$numero = (int) get_option( 'er_numero_suivant' );
		update_option( 'er_numero_suivant', $numero + 1, false );
		return $numero;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$fait = $wpdb->query( "UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID( option_value + 1 ) WHERE option_name = 'er_numero_suivant'" );
	if ( ! $fait ) {
		return 0;
	}
	wp_cache_delete( 'er_numero_suivant', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' ) - 1;
}

/**
 * Pose (ou avance) le début de la suite : jamais en arrière.
 *
 * @param int $suivant Le premier numéro libre.
 */
function er_ventes_numero_reprendre( $suivant ) {
	$actuel = (int) get_option( 'er_numero_suivant', 0 );
	if ( (int) $suivant > $actuel ) {
		update_option( 'er_numero_suivant', (int) $suivant, false );
	}
}

/**
 * Une commande qui devient réelle reçoit le numéro suivant.
 *
 * @param int      $id       La commande.
 * @param string   $avant    L'état d'avant.
 * @param string   $apres    L'état nouveau.
 * @param WC_Order $commande La commande.
 */
function er_ventes_numeroter( $id, $avant, $apres, $commande ) {
	if ( ! empty( $GLOBALS['er_ventes_import'] ) || ! in_array( $apres, array( 'processing', 'on-hold', 'completed' ), true ) ) {
		return;
	}
	if ( ! $commande instanceof WC_Order || 'shop_order' !== $commande->get_type() || '' !== (string) $commande->get_meta( '_er_numero' ) ) {
		return;
	}
	$numero = er_ventes_numero_prendre();
	if ( $numero > 0 ) {
		$commande->update_meta_data( '_er_numero', (string) $numero );
		$commande->save_meta_data();
	}
}
add_action( 'woocommerce_order_status_changed', 'er_ventes_numeroter', 5, 4 );

/**
 * Les commandes (pas les remboursements) qui ont une méta, ou une valeur de cette méta, ou qui ne l'ont pas : dans les
 * tables de commandes de WooCommerce comme dans les articles de WordPress (où wc_get_orders() ignore « meta_query »).
 *
 * @param string      $cle    La méta.
 * @param string|null $valeur La valeur cherchée ; null : la méta existe (ou non, avec $existe à false).
 * @param bool        $existe Avec une valeur nulle : les commandes qui ont la méta, ou celles qui ne l'ont pas.
 * @param int         $limite Combien au plus (-1 : toutes).
 * @return int[]
 */
function er_ventes_commandes_par_meta( $cle, $valeur = null, $existe = true, $limite = -1 ) {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return array();
	}
	$condition = null === $valeur
		? array( 'key' => $cle, 'compare' => $existe ? 'EXISTS' : 'NOT EXISTS' )
		: array( 'key' => $cle, 'value' => (string) $valeur );
	$statuts   = array_keys( wc_get_order_statuses() );
	if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
		$ids = wc_get_orders(
			array(
				'type'       => 'shop_order',
				'status'     => $statuts,
				'limit'      => $limite,
				'return'     => 'ids',
				'meta_query' => array( $condition ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	} else {
		$ids = get_posts(
			array(
				'post_type'        => 'shop_order',
				'post_status'      => $statuts,
				'numberposts'      => $limite,
				'fields'           => 'ids',
				'meta_query'       => array( $condition ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'suppress_filters' => true,
			)
		);
	}
	return array_map( 'intval', $ids );
}

/**
 * Les commandes qui portent ce numéro (Wix ou la suite).
 *
 * @param string $terme Ce qu'on cherche.
 * @return int[]
 */
function er_ventes_par_numero( $terme ) {
	$terme = trim( (string) $terme );
	return ctype_digit( $terme ) ? er_ventes_commandes_par_meta( '_er_numero', $terme, true, 5 ) : array();
}

// La liste des commandes (tables de WooCommerce) : un numéro cherché mène à sa commande.
add_filter(
	'woocommerce_order_list_table_prepare_items_query_args',
	function ( $args ) {
		$ids = isset( $args['s'] ) ? er_ventes_par_numero( $args['s'] ) : array();
		if ( 1 === count( $ids ) ) {
			$args['s'] = (string) $ids[0];
		}
		return $args;
	}
);

// La même chose quand les commandes sont encore des articles de WordPress.
add_filter(
	'woocommerce_shop_order_search_results',
	function ( $ids, $terme ) {
		return array_values( array_unique( array_merge( (array) $ids, er_ventes_par_numero( $terme ) ) ) );
	},
	10,
	2
);

/* Les lignes libres --------------------------------------------------------------------------------------------- */

/**
 * Les clés sous lesquelles une fiche reprend des lignes libres : le titre et les auteurs (« Les Douze - Alexandre
 * Blok » dans Wix), ou le titre seul pour un livre sans auteur (une revue, un manuel).
 *
 * @param int $fiche La fiche.
 * @return string[]
 */
function er_ventes_cles_fiche( $fiche ) {
	$titre   = get_the_title( $fiche );
	$auteurs = wp_get_post_terms( $fiche, 'auteur', array( 'fields' => 'names' ) );
	$auteurs = is_wp_error( $auteurs ) ? array() : $auteurs;
	$cles    = $auteurs
		? array( er_cle_recherche( $titre . ' ' . implode( ' ', $auteurs ) ), er_cle_recherche( $titre . ' ' . implode( ' ', array_reverse( $auteurs ) ) ) )
		: array( er_cle_recherche( $titre ) );
	return array_values( array_unique( array_filter( $cles ) ) );
}

/**
 * Une fiche publiée reprend les lignes libres de son titre.
 *
 * @param int $fiche La fiche.
 * @return int Les lignes reprises.
 */
function er_ventes_relier_fiche( $fiche ) {
	global $wpdb;
	if ( 'publish' !== get_post_status( $fiche ) || ! function_exists( 'er_cle_recherche' ) ) {
		return 0;
	}
	$cles = er_ventes_cles_fiche( $fiche );
	if ( ! $cles ) {
		return 0;
	}
	$table = $wpdb->prefix . 'woocommerce_order_itemmeta';
	$marques = implode( ',', array_fill( 0, count( $cles ), '%s' ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
	$lignes = $wpdb->get_col( $wpdb->prepare( "SELECT order_item_id FROM {$table} WHERE meta_key = '_er_wix_cle' AND meta_value IN ( {$marques} )", $cles ) );
	$reprises = 0;
	foreach ( $lignes as $ligne ) {
		$item = WC_Order_Factory::get_order_item( (int) $ligne );
		if ( ! $item instanceof WC_Order_Item_Product || $item->get_product_id() ) {
			continue;
		}
		$item->set_product_id( (int) $fiche );
		$item->delete_meta_data( '_er_wix_cle' );
		$item->save();
		// Les statistiques de WooCommerce relisent la commande.
		do_action( 'woocommerce_schedule_import', $item->get_order_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		++$reprises;
	}
	return $reprises;
}

foreach ( array( 'woocommerce_new_product', 'woocommerce_update_product' ) as $er_ventes_crochet ) {
	add_action( $er_ventes_crochet, fn( $id ) => er_ventes_relier_fiche( (int) $id ) );
}
unset( $er_ventes_crochet );

/* Les meilleures ventes ----------------------------------------------------------------------------------------- */

/**
 * Recompte les ventes de chaque livre sur les douze derniers mois (`total_sales`, que lit le tri « Les meilleures
 * ventes ») : les exemplaires vendus moins les remboursés. Les billets des rencontres n'y passent pas.
 *
 * @return int Les livres qui ont des ventes.
 */
function er_ventes_douze_mois() {
	global $wpdb;
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return 0;
	}
	$ventes = array();
	$ids    = wc_get_orders(
		array(
			'type'         => 'shop_order',
			'status'       => array( 'processing', 'on-hold', 'completed', 'refunded' ),
			'limit'        => -1,
			'return'       => 'ids',
			'date_created' => '>=' . ( time() - YEAR_IN_SECONDS ),
		)
	);
	foreach ( $ids as $id ) {
		$commande = wc_get_order( $id );
		if ( ! $commande ) {
			continue;
		}
		foreach ( $commande->get_items() as $ligne ) {
			$livre = (int) $ligne->get_product_id();
			$n     = (int) $ligne->get_quantity() - abs( (int) $commande->get_qty_refunded_for_item( $ligne->get_id() ) );
			if ( $livre && $n > 0 ) {
				$ventes[ $livre ] = ( $ventes[ $livre ] ?? 0 ) + $n;
			}
		}
	}
	// Ceux qui avaient des ventes et n'en ont plus sur douze mois repassent à zéro.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$avant = array_map( 'intval', $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'total_sales' AND meta_value > 0" ) );
	$store = WC_Data_Store::load( 'product' );
	foreach ( array_unique( array_merge( $avant, array_keys( $ventes ) ) ) as $livre ) {
		if ( 'product' !== get_post_type( $livre ) || '' !== (string) get_post_meta( $livre, 'er_evenement', true ) ) {
			continue;
		}
		$n = $ventes[ $livre ] ?? 0;
		if ( (int) get_post_meta( $livre, 'total_sales', true ) !== $n ) {
			$store->update_product_sales( $livre, $n, 'set' );
		}
	}
	return count( $ventes );
}
add_action( 'er_ventes_douze_mois', 'er_ventes_douze_mois' );

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'er_ventes_douze_mois' ) ) {
			wp_schedule_event( strtotime( 'tomorrow 04:10' ), 'daily', 'er_ventes_douze_mois' );
		}
	}
);
