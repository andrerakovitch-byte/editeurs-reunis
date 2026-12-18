<?php
/**
 * Le tableau de bord : B, « la file du jour » (17 déc. 2026, planche « Tableau de bord B »). Le jour en grand, une phrase
 * qui dit ce qu'il y a à faire, puis chaque commande à préparer avec ses livres et leurs couvertures, et un bouton pour
 * la terminer ; à droite, ce qu'il faut surveiller : les livres épuisés depuis peu, les fiches à compléter, les
 * commandes en attente de paiement. La rédaction y trouve les prochaines rencontres et ses brouillons.
 *
 * Il remplace celui de WordPress pour tout le monde ; l'administrateur garde l'ancien sous le sien.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Un nombre en lettres, jusqu'à douze ; au-delà, en chiffres.
 *
 * @param int  $n       Le nombre.
 * @param bool $feminin « une » plutôt que « un ».
 */
function er_tableau_en_lettres( $n, $feminin = false ) {
	$mots = array( 'aucun', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze' );
	if ( $n < 0 || $n > 12 ) {
		return (string) $n;
	}
	$mot = $mots[ $n ];
	return $feminin && $n <= 1 ? ( 0 === $n ? 'aucune' : 'une' ) : $mot;
}

/**
 * L'heure à la française : « 9 h 12 », « 18 h ».
 *
 * @param DateTimeInterface $quand Le moment.
 */
function er_tableau_heure( $quand ) {
	$minutes = (int) $quand->format( 'i' );
	return (int) $quand->format( 'G' ) . ' h' . ( $minutes ? ' ' . $quand->format( 'i' ) : '' );
}

/**
 * Quand une commande est arrivée, dit simplement : « ce matin, 9 h 12 », « hier, 18 h 40 », « lundi, 10 h 05 »,
 * « le 2 décembre, 11 h ».
 *
 * @param int          $moment     L'horodatage de la commande.
 * @param int          $maintenant L'horodatage du moment présent.
 * @param DateTimeZone $fuseau     Le fuseau du site.
 */
function er_tableau_quand( $moment, $maintenant, $fuseau ) {
	$quand = ( new DateTimeImmutable( '@' . $moment ) )->setTimezone( $fuseau );
	$jour  = ( new DateTimeImmutable( '@' . $maintenant ) )->setTimezone( $fuseau )->setTime( 0, 0 );
	$ecart = (int) $jour->diff( $quand->setTime( 0, 0 ) )->format( '%r%a' );
	$heure = er_tableau_heure( $quand );
	if ( 0 === $ecart ) {
		$h = (int) $quand->format( 'G' );
		return ( $h < 12 ? 'ce matin' : ( $h < 18 ? 'cet après-midi' : 'ce soir' ) ) . ', ' . $heure;
	}
	if ( -1 === $ecart ) {
		return 'hier, ' . $heure;
	}
	$jours = array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' );
	if ( $ecart > -7 && $ecart < 0 ) {
		return $jours[ (int) $quand->format( 'w' ) ] . ', ' . $heure;
	}
	$mois = array( 1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	$date = 'le ' . ( '1' === $quand->format( 'j' ) ? '1er' : $quand->format( 'j' ) ) . ' ' . $mois[ (int) $quand->format( 'n' ) ];
	if ( $quand->format( 'Y' ) !== $jour->format( 'Y' ) ) {
		$date .= ' ' . $quand->format( 'Y' );
	}
	return $date . ', ' . $heure;
}

/**
 * La phrase sous le jour : « Trois commandes à préparer, dont un retrait à la librairie. »
 *
 * @param int $commandes Les commandes à préparer.
 * @param int $retraits  Celles qui se retirent à la librairie.
 */
function er_tableau_phrase( $commandes, $retraits ) {
	if ( 0 === $commandes ) {
		return 'Aucune commande à préparer.';
	}
	$phrase = ucfirst( er_tableau_en_lettres( $commandes, true ) ) . ( $commandes > 1 ? ' commandes à préparer' : ' commande à préparer' );
	if ( $retraits > 0 ) {
		$phrase .= $retraits === $commandes
			? ( $commandes > 1 ? ', toutes à retirer à la librairie' : ', à retirer à la librairie' )
			: ', dont ' . er_tableau_en_lettres( $retraits ) . ( $retraits > 1 ? ' retraits' : ' retrait' ) . ' à la librairie';
	}
	return $phrase . '.';
}

/**
 * Comment une commande part : retrait à la librairie, billet (rien à envoyer) ou envoi.
 *
 * @param WC_Order $commande La commande.
 * @return string retrait, billet ou envoi.
 */
function er_tableau_mode( $commande ) {
	foreach ( $commande->get_shipping_methods() as $methode ) {
		if ( in_array( $methode->get_method_id(), array( 'local_pickup', 'pickup_location' ), true ) ) {
			return 'retrait';
		}
	}
	foreach ( $commande->get_items() as $ligne ) {
		$produit = $ligne->get_product();
		if ( $produit && ! $produit->is_virtual() ) {
			return 'envoi';
		}
	}
	return 'billet';
}

/**
 * Ce qui manque aux fiches : sans ISBN, sans année, sans éditeur, couverture trop petite ou absente. Recompté au
 * plus toutes les heures.
 *
 * @return array<string, int>
 */
function er_tableau_manques() {
	$manques = get_transient( 'er_tableau_manques' );
	if ( is_array( $manques ) ) {
		return $manques;
	}
	global $wpdb;
	// Des requêtes sans valeur venue de l'extérieur : les noms des tables et des clés sont écrits ici.
	// phpcs:disable WordPress.DB
	$livres  = "SELECT p.ID FROM {$wpdb->posts} p WHERE p.post_type = 'product' AND p.post_status = 'publish'
		AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} e WHERE e.post_id = p.ID AND e.meta_key = 'er_evenement' AND e.meta_value <> '' )";
	$sans    = fn( $cles ) => "SELECT COUNT(*) FROM ( $livres ) l WHERE NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = l.ID AND m.meta_key IN ( $cles ) AND m.meta_value <> '' )";
	$manques = array(
		'isbn'    => (int) $wpdb->get_var( $sans( "'_global_unique_id', 'er_isbn'" ) ), // phpcs:ignore WordPress.DB
		'annee'   => (int) $wpdb->get_var( $sans( "'er_annee'" ) ), // phpcs:ignore WordPress.DB
		'editeur' => (int) $wpdb->get_var( // phpcs:ignore WordPress.DB
			"SELECT COUNT(*) FROM ( $livres ) l WHERE NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = l.ID AND m.meta_key = 'er_editeur' AND m.meta_value <> '' )
			AND NOT EXISTS ( SELECT 1 FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id WHERE r.object_id = l.ID AND t.taxonomy = 'er_editeur' )"
		),
	);
	$couvertures = 0;
	if ( function_exists( 'er_couverture_qualite' ) ) {
		$ids = array_map( 'intval', $wpdb->get_col( $livres ) );
		update_meta_cache( 'post', $ids );
		foreach ( $ids as $id ) {
			$couvertures += in_array( er_couverture_qualite( $id ), array( 'petite', 'absente' ), true ) ? 1 : 0;
		}
	}
	// phpcs:enable WordPress.DB
	$manques['couverture'] = $couvertures;
	set_transient( 'er_tableau_manques', $manques, HOUR_IN_SECONDS );
	return $manques;
}

/**
 * La liste des livres, filtrée par ce qui manque (les liens du tableau de bord) : ?er_manque=isbn, annee ou editeur.
 */
add_action(
	'pre_get_posts',
	function ( $requete ) {
		if ( ! is_admin() || ! $requete->is_main_query() || 'product' !== $requete->get( 'post_type' ) || empty( $_GET['er_manque'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$manque = sanitize_key( $_GET['er_manque'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$cles   = array(
			'isbn'    => array( '_global_unique_id', 'er_isbn' ),
			'annee'   => array( 'er_annee' ),
			'editeur' => array( 'er_editeur' ),
		);
		if ( ! isset( $cles[ $manque ] ) ) {
			return;
		}
		$conditions = array( 'relation' => 'AND' );
		foreach ( $cles[ $manque ] as $cle ) {
			$conditions[] = array(
				'relation' => 'OR',
				array( 'key' => $cle, 'compare' => 'NOT EXISTS' ),
				array( 'key' => $cle, 'value' => '', 'compare' => '=' ),
			);
		}
		$requete->set( 'meta_query', $conditions );
		if ( 'editeur' === $manque ) {
			$requete->set( 'tax_query', array( array( 'taxonomy' => 'er_editeur', 'operator' => 'NOT EXISTS' ) ) );
		}
	}
);

// Le tableau de bord remplace celui de WordPress ; l'administrateur garde l'ancien (et les mises à jour) dessous.
add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Tableau de bord', 'er-librairie' ), __( 'Tableau de bord', 'er-librairie' ), 'read', 'er-tableau', 'er_tableau_page', 'dashicons-dashboard', 2 );
		remove_menu_page( 'index.php' );
		if ( current_user_can( 'update_core' ) ) {
			add_submenu_page( 'er-tableau', __( 'Mises à jour', 'er-librairie' ), __( 'Mises à jour', 'er-librairie' ), 'update_core', 'update-core.php' );
		}
		if ( current_user_can( 'manage_options' ) ) {
			add_submenu_page( 'er-tableau', __( 'Celui de WordPress', 'er-librairie' ), __( 'Celui de WordPress', 'er-librairie' ), 'manage_options', 'index.php?classique=1' );
		}
	},
	5
);
add_action(
	'load-index.php',
	function () {
		if ( empty( $_GET['classique'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( admin_url( 'admin.php?page=er-tableau' ) );
			exit;
		}
	}
);
add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( 'toplevel_page_er-tableau' === $ecran ) {
			wp_enqueue_style( 'er-tableau', plugins_url( 'assets/css/tableau.css', dirname( __DIR__ ) ), array( 'er-back-office' ), er_bo_version( 'assets/css/tableau.css' ) );
		}
	}
);

// « Marquer comme expédiée » (ou retirée) : la commande est terminée, le client reçoit le courriel de WooCommerce.
add_action(
	'admin_post_er_tableau_terminer',
	function () {
		$id = isset( $_POST['commande'] ) ? absint( $_POST['commande'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'er_tableau_terminer_' . $id );
		$commande = function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : null;
		if ( ! $commande || ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'Cette commande ne peut pas être terminée d’ici.', 'er-librairie' ) );
		}
		if ( $commande->has_status( 'processing' ) ) {
			$commande->update_status( 'completed', __( 'Terminée depuis le tableau de bord.', 'er-librairie' ) );
		}
		wp_safe_redirect( add_query_arg( 'terminee', $id, admin_url( 'admin.php?page=er-tableau' ) ) );
		exit;
	}
);

/**
 * Une ligne de livre dans une commande : la couverture, le titre, l'auteur, la quantité et le prix.
 *
 * @param WC_Order_Item_Product $ligne La ligne.
 * @param WC_Order              $commande La commande.
 */
function er_tableau_ligne( $ligne, $commande ) {
	$produit = $ligne->get_product();
	$image   = $produit ? wp_get_attachment_image( (int) $produit->get_image_id(), array( 64, 96 ), false, array( 'class' => 'er-commande__couverture', 'alt' => '' ) ) : '';
	$auteurs = $produit ? wp_get_post_terms( $produit->get_parent_id() ? $produit->get_parent_id() : $produit->get_id(), 'auteur', array( 'fields' => 'names' ) ) : array();
	$lang    = ( $produit && preg_match( '/\p{Cyrillic}/u', $ligne->get_name() ) ) ? ' lang="ru"' : '';
	$prix    = wc_price( (float) $commande->get_item_subtotal( $ligne, true ), array( 'currency' => $commande->get_currency() ) );
	return '<div class="er-commande__livre">' . ( $image ? $image : '<span class="er-commande__couverture er-commande__couverture--vide"></span>' )
		. '<div class="er-commande__mots"><span class="er-commande__titre"' . $lang . '>' . esc_html( $ligne->get_name() ) . '</span>'
		. ( $auteurs && ! is_wp_error( $auteurs ) ? '<span class="er-commande__auteur">' . esc_html( implode( ', ', $auteurs ) ) . '</span>' : '' ) . '</div>'
		. '<span class="er-commande__quantite">' . (int) $ligne->get_quantity() . ' × ' . wp_kses_post( $prix ) . '</span></div>';
}

/**
 * La page du tableau de bord.
 */
function er_tableau_page() {
	$fuseau     = wp_timezone();
	$maintenant = time();
	$jour       = ( new DateTimeImmutable( '@' . $maintenant ) )->setTimezone( $fuseau );
	$jours      = array( 'Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi' );
	$mois       = array( 1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	$titre      = $jours[ (int) $jour->format( 'w' ) ] . ' ' . ( '1' === $jour->format( 'j' ) ? '1er' : $jour->format( 'j' ) ) . ' ' . $mois[ (int) $jour->format( 'n' ) ];
	$librairie  = current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_get_orders' );
	$redaction  = current_user_can( 'edit_posts' );

	echo '<div class="wrap er-tableau"><p class="er-tableau__sur">' . esc_html__( 'Tableau de bord', 'er-librairie' ) . '</p>';
	echo '<h1 class="er-tableau__jour">' . esc_html( $titre ) . '</h1>';
	if ( ! empty( $_GET['terminee'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'La commande n° %s est terminée : le client en a reçu l’avis.', 'er-librairie' ), absint( $_GET['terminee'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
	}

	if ( $librairie ) {
		$a_preparer = wc_get_orders( array( 'status' => array( 'processing' ), 'limit' => 30, 'orderby' => 'date', 'order' => 'ASC', 'type' => 'shop_order' ) );
		$retraits   = count( array_filter( $a_preparer, fn( $c ) => 'retrait' === er_tableau_mode( $c ) ) );
		echo '<p class="er-tableau__phrase">' . esc_html( er_tableau_phrase( count( $a_preparer ), $retraits ) ) . '</p>';
		echo '<div class="er-tableau__colonnes"><div class="er-tableau__file">';
		if ( ! $a_preparer ) {
			echo '<p class="er-tableau__vide">' . esc_html__( 'Rien à préparer pour l’instant.', 'er-librairie' ) . '</p>';
		}
		foreach ( $a_preparer as $commande ) {
			$mode    = er_tableau_mode( $commande );
			$client  = trim( $commande->get_formatted_billing_full_name() );
			$infos   = array( 'reçue ' . er_tableau_quand( $commande->get_date_created() ? $commande->get_date_created()->getTimestamp() : $maintenant, $maintenant, $fuseau ) );
			$infos[] = '' !== $client ? $client : __( 'client sans nom', 'er-librairie' );
			$infos[] = 'retrait' === $mode ? __( 'Retrait à la librairie', 'er-librairie' ) : ( 'billet' === $mode ? __( 'Billet, rien à envoyer', 'er-librairie' ) : ( $commande->get_shipping_method() ? $commande->get_shipping_method() : __( 'Envoi', 'er-librairie' ) ) );
			$bouton  = 'retrait' === $mode ? __( 'Marquer comme retirée', 'er-librairie' ) : ( 'billet' === $mode ? __( 'Terminer', 'er-librairie' ) : __( 'Marquer comme expédiée', 'er-librairie' ) );
			echo '<article class="er-commande"><header class="er-commande__tete"><span><span class="er-commande__numero">' . esc_html( sprintf( __( 'Commande n° %s', 'er-librairie' ), $commande->get_order_number() ) ) . '</span>'
				. '<span class="er-commande__infos">' . esc_html( implode( ' · ', $infos ) ) . '</span></span>'
				. '<span class="er-commande__total">' . wp_kses_post( $commande->get_formatted_order_total() ) . '</span></header>';
			foreach ( $commande->get_items() as $ligne ) {
				echo er_tableau_ligne( $ligne, $commande ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			if ( $commande->get_customer_note() ) {
				echo '<p class="er-commande__note">« ' . esc_html( $commande->get_customer_note() ) . ' »</p>';
			}
			echo '<form class="er-commande__actions" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
				. '<input type="hidden" name="action" value="er_tableau_terminer"><input type="hidden" name="commande" value="' . (int) $commande->get_id() . '">';
			wp_nonce_field( 'er_tableau_terminer_' . $commande->get_id() );
			echo '<button type="submit" class="button button-primary">' . esc_html( $bouton ) . '</button>'
				. '<a class="button" href="' . esc_url( $commande->get_edit_order_url() ) . '">' . esc_html__( 'Voir la commande', 'er-librairie' ) . '</a></form></article>';
		}
		echo '</div><aside class="er-tableau__cote"><h2 class="er-tableau__intertitre">' . esc_html__( 'À surveiller', 'er-librairie' ) . '</h2>';

		// Les livres épuisés depuis peu (les billets des rencontres mis à part).
		$epuises = get_posts(
			array(
				'post_type'   => 'product',
				'post_status' => 'publish',
				'numberposts' => 5,
				'orderby'     => 'modified',
				'order'       => 'DESC',
				'lang'        => '',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_stock_status', 'value' => 'outofstock' ),
					array( 'key' => 'er_evenement', 'compare' => 'NOT EXISTS' ),
				),
			)
		);
		if ( $epuises ) {
			echo '<div class="er-surveiller er-surveiller--pervenche"><p class="er-surveiller__titre">' . esc_html__( 'Épuisés depuis peu', 'er-librairie' ) . '</p>';
			foreach ( $epuises as $livre ) {
				$lang = preg_match( '/\p{Cyrillic}/u', $livre->post_title ) ? ' lang="ru"' : '';
				echo '<a class="er-surveiller__livre"' . $lang . ' href="' . esc_url( (string) get_edit_post_link( $livre->ID ) ) . '">' . esc_html( html_entity_decode( get_the_title( $livre ), ENT_QUOTES, 'UTF-8' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '<a class="er-surveiller__lien" href="' . esc_url( admin_url( 'edit.php?post_type=product&stock_status=outofstock' ) ) . '">' . esc_html__( 'Tous les livres épuisés →', 'er-librairie' ) . '</a></div>';
		}

		// Les fiches à compléter.
		$manques = er_tableau_manques();
		$lignes  = array(
			array( $manques['isbn'], _n( 'fiche sans ISBN', 'fiches sans ISBN', $manques['isbn'], 'er-librairie' ), 'edit.php?post_type=product&er_manque=isbn' ),
			array( $manques['couverture'], _n( 'couverture trop petite ou absente', 'couvertures trop petites ou absentes', $manques['couverture'], 'er-librairie' ), 'edit.php?post_type=product&page=er-couvertures' ),
			array( $manques['editeur'], _n( 'fiche sans éditeur', 'fiches sans éditeur', $manques['editeur'], 'er-librairie' ), 'edit.php?post_type=product&er_manque=editeur' ),
			array( $manques['annee'], _n( 'fiche sans année', 'fiches sans année', $manques['annee'], 'er-librairie' ), 'edit.php?post_type=product&er_manque=annee' ),
		);
		echo '<div class="er-surveiller"><p class="er-surveiller__titre">' . esc_html__( 'Fiches à compléter', 'er-librairie' ) . '</p>';
		foreach ( $lignes as list( $n, $libelle, $lien ) ) {
			if ( $n ) {
				echo '<a class="er-surveiller__ligne" href="' . esc_url( admin_url( $lien ) ) . '"><span>' . esc_html( number_format_i18n( $n ) . ' ' . $libelle ) . '</span><span aria-hidden="true">→</span></a>';
			}
		}
		echo '</div>';

		// Les commandes en attente de paiement.
		$attente = wc_get_orders( array( 'status' => array( 'on-hold', 'pending' ), 'limit' => 5, 'orderby' => 'date', 'order' => 'ASC', 'type' => 'shop_order' ) );
		if ( $attente ) {
			echo '<div class="er-surveiller"><p class="er-surveiller__titre">' . esc_html__( 'En attente de paiement', 'er-librairie' ) . '</p>';
			foreach ( $attente as $commande ) {
				$depuis = $commande->get_date_created() ? max( 0, (int) floor( ( $maintenant - $commande->get_date_created()->getTimestamp() ) / DAY_IN_SECONDS ) ) : 0;
				$quand  = 0 === $depuis ? __( 'depuis aujourd’hui', 'er-librairie' ) : sprintf( _n( 'depuis %d jour', 'depuis %d jours', $depuis, 'er-librairie' ), $depuis );
				echo '<a class="er-surveiller__ligne" href="' . esc_url( $commande->get_edit_order_url() ) . '"><span>' . esc_html( 'n° ' . $commande->get_order_number() . ' · ' . ( $commande->get_payment_method_title() ? $commande->get_payment_method_title() . ' · ' : '' ) . $quand ) . '</span><span aria-hidden="true">→</span></a>';
			}
			echo '</div>';
		}
		echo '</aside></div>';
	}

	if ( $redaction ) {
		er_tableau_redaction( $librairie );
	}
	echo '</div>';
}

/**
 * La partie de la rédaction : les prochaines rencontres et expositions, les brouillons.
 *
 * @param bool $apres Elle vient après celle de la librairie (un filet la sépare).
 */
function er_tableau_redaction( $apres ) {
	$types       = array_filter( array( 'er_evenement', 'er_exposition' ), 'post_type_exists' );
	$prochaines  = $types ? get_posts(
		array(
			'post_type'   => array_values( $types ),
			'post_status' => array( 'publish', 'future', 'draft' ),
			'numberposts' => 6,
			'lang'        => '',
			'meta_key'    => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
			'meta_query'  => array( array( 'key' => 'er_debut', 'value' => wp_date( 'Y-m-d' ), 'compare' => '>=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	) : array();
	$brouillons = get_posts(
		array(
			'post_type'   => array_values( array_filter( array( 'post', 'page', 'er_evenement', 'er_exposition', 'er_media' ), 'post_type_exists' ) ),
			'post_status' => array( 'draft', 'pending' ),
			'numberposts' => 6,
			'orderby'     => 'modified',
			'order'       => 'DESC',
			'lang'        => '',
		)
	);
	echo '<div class="er-tableau__redaction' . ( $apres ? ' est-apres' : '' ) . '"><div class="er-tableau__colonnes"><div>';
	echo '<h2 class="er-tableau__intertitre">' . esc_html__( 'Prochainement au centre', 'er-librairie' ) . '</h2>';
	if ( ! $prochaines ) {
		echo '<p class="er-tableau__vide">' . esc_html__( 'Rien d’annoncé pour l’instant.', 'er-librairie' ) . '</p>';
	}
	foreach ( $prochaines as $p ) {
		$debut = function_exists( 'er_evt_date' ) ? er_evt_date( $p->ID ) : null;
		$date  = $debut ? wp_date( 'l j F', $debut->getTimestamp() ) . ( '00:00' !== $debut->format( 'H:i' ) ? ', ' . er_tableau_heure( $debut ) : '' ) : '';
		echo '<a class="er-tableau__rendez-vous" href="' . esc_url( (string) get_edit_post_link( $p->ID ) ) . '"><span class="er-tableau__date">' . esc_html( $date ) . '</span>'
			. '<span class="er-tableau__nom">' . esc_html( html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ) . '</span>'
			. ( 'publish' !== $p->post_status ? '<span class="er-tableau__etat">' . esc_html__( 'brouillon', 'er-librairie' ) . '</span>' : '' ) . '</a>';
	}
	echo '</div><aside class="er-tableau__cote"><h2 class="er-tableau__intertitre">' . esc_html__( 'Les brouillons', 'er-librairie' ) . '</h2>';
	if ( ! $brouillons ) {
		echo '<p class="er-tableau__vide">' . esc_html__( 'Aucun brouillon.', 'er-librairie' ) . '</p>';
	}
	echo '<div class="er-surveiller">';
	foreach ( $brouillons as $b ) {
		$type = get_post_type_object( $b->post_type );
		echo '<a class="er-surveiller__ligne" href="' . esc_url( (string) get_edit_post_link( $b->ID ) ) . '"><span>' . esc_html( html_entity_decode( get_the_title( $b ), ENT_QUOTES, 'UTF-8' ) ) . '<small>' . esc_html( $type ? $type->labels->singular_name : '' ) . '</small></span><span aria-hidden="true">→</span></a>';
	}
	echo '</div></aside></div></div>';
}
