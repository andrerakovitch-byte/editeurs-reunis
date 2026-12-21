<?php
/**
 * Le tableau de bord : E, « les cartes » (18 déc. 2026, planche « Tableau de bord E »). « Bonjour » et le jour, une
 * phrase qui dit ce qu'il y a à faire, puis une grille de cartes : les ventes du jour, de la semaine et du mois, les
 * commandes à préparer, les meilleures ventes, ce qui attend un paiement, les épuisés, les fiches à compléter, les
 * recherches sans résultat, les rencontres et l'exposition, l'éphéméride d'YMCA-Press, le journal, les vidéos,
 * l'équipe, les pays et les langues des livres vendus, des raccourcis. Chacun voit les cartes de son travail (la
 * libraire celles de la librairie, la rédaction celles du centre et du journal), les range et ferme celles dont il
 * n'a pas l'usage ; l'ordre se garde dans son compte (er_tdb_cartes). Les chiffres : tableau-chiffres.php.
 *
 * Il remplace celui de WordPress pour tout le monde ; l'administrateur garde l'ancien sous le sien.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/tableau-chiffres.php';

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
		// Une ligne libre (un livre vendu sur Wix sans fiche ici) part par la poste dès que la commande a un port.
		if ( ! $produit && $commande->get_shipping_methods() ) {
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

// Le tableau de bord remplace celui de WordPress, et se suffit (André, 19 déc. : « on n'a pas besoin des autres dans
// le menu ») : les mises à jour passent dans les réglages ; celui de WordPress reste à son adresse
// (index.php?classique=1), hors du menu.
add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Tableau de bord', 'er-librairie' ), __( 'Tableau de bord', 'er-librairie' ), 'read', 'er-tableau', 'er_tableau_page', 'dashicons-dashboard', 2 );
		remove_menu_page( 'index.php' );
		if ( current_user_can( 'update_core' ) ) {
			add_submenu_page( 'options-general.php', __( 'Mises à jour', 'er-librairie' ), __( 'Mises à jour', 'er-librairie' ), 'update_core', 'update-core.php' );
		}
	},
	5
);
// Sur la page des mises à jour, le menu marque les réglages (WordPress la range sous son ancien tableau de bord).
add_filter(
	'parent_file',
	function ( $parent ) {
		global $pagenow, $submenu_file;
		if ( 'update-core.php' === $pagenow ) {
			$submenu_file = 'update-core.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			return 'options-general.php';
		}
		return $parent;
	}
);
add_action(
	'load-index.php',
	function () {
		if ( empty( $_GET['classique'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( admin_url( 'admin.php?page=er-accueil' ) ); // L'accueil, où l'on arrive en se connectant.
			exit;
		}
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

add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( 'toplevel_page_er-tableau' !== $ecran ) {
			return;
		}
		wp_enqueue_style( 'er-tableau', plugins_url( 'assets/css/tableau.css', dirname( __DIR__ ) ), array( 'er-back-office' ), er_bo_version( 'assets/css/tableau.css' ) );
		wp_enqueue_script( 'er-tableau', plugins_url( 'assets/js/tableau.js', dirname( __DIR__ ) ), array(), er_bo_version( 'assets/js/tableau.js' ), true );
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
		// Depuis le tableau de bord de la boutique (espace.php), on y revient.
		$retour = isset( $_POST['retour'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['retour'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( add_query_arg( 'terminee', $id, '' !== $retour ? $retour : admin_url( 'admin.php?page=er-tableau' ) ) );
		exit;
	}
);

// Ranger les cartes : l'ordre et les cartes fermées se gardent dans le compte de chacun.
add_action(
	'wp_ajax_er_tdb_ranger',
	function () {
		check_ajax_referer( 'er_tdb_ranger', 'jeton' );
		if ( ! empty( $_POST['origine'] ) ) {
			delete_user_meta( get_current_user_id(), 'er_tdb_cartes' );
			wp_send_json_success();
		}
		$ordre   = isset( $_POST['ordre'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['ordre'] ) ) : array();
		$cachees = isset( $_POST['cachees'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['cachees'] ) ) : array();
		$permises = array_keys( er_tdb_cartes() );
		update_user_meta(
			get_current_user_id(),
			'er_tdb_cartes',
			array(
				'ordre'   => array_values( array_intersect( $ordre, $permises ) ),
				'cachees' => array_values( array_intersect( $cachees, $permises ) ),
			)
		);
		wp_send_json_success();
	}
);

/* Les pièces des cartes ------------------------------------------------------------------------------------------- */

/**
 * Un grand chiffre, et ce qu'il compte dessous.
 *
 * @param string $chiffre Le chiffre.
 * @param string $sous    Ce qu'il compte.
 * @param string $plus    Une précision, plus discrète.
 */
function er_tdb_chiffre( $chiffre, $sous = '', $plus = '' ) {
	return '<p class="er-chiffre">' . esc_html( $chiffre ) . '</p>'
		. ( '' !== $sous ? '<p class="er-chiffre__sous">' . esc_html( $sous ) . '</p>' : '' )
		. ( '' !== $plus ? '<p class="er-chiffre__plus">' . esc_html( $plus ) . '</p>' : '' );
}

/**
 * Des bâtons : un par heure, un par jour. Ceux qui ne sont pas encore venus, un simple trait.
 *
 * @param float[] $valeurs   Les valeurs.
 * @param int     $courant   L'indice du bâton d'aujourd'hui (ou de l'heure qu'il est), en bleu.
 * @param string  $classe    Une classe de plus.
 */
function er_tdb_batons( $valeurs, $courant, $classe = '' ) {
	$valeurs = array_values( $valeurs );
	$max     = max( 1, max( $valeurs ) );
	$h       = 40;
	$rects   = '';
	foreach ( $valeurs as $i => $val ) {
		$x = $i * 10 + 1.5;
		if ( $i > $courant ) {
			$rects .= '<rect class="est-a-venir" x="' . sprintf( '%.1F', $x ) . '" y="' . ( $h - 1.5 ) . '" width="7" height="1.5"/>';
			continue;
		}
		$haut   = $val > 0 ? max( 2, ( $h - 2 ) * $val / $max ) : 1.5;
		$rects .= '<rect' . ( $i === $courant ? ' class="est-courant"' : '' ) . ' x="' . sprintf( '%.1F', $x ) . '" y="' . sprintf( '%.1F', $h - $haut ) . '" width="7" height="' . sprintf( '%.1F', $haut ) . '"/>';
	}
	return '<svg class="er-batons' . ( $classe ? ' ' . esc_attr( $classe ) : '' ) . '" viewBox="0 0 ' . ( count( $valeurs ) * 10 ) . ' ' . $h . '" preserveAspectRatio="none" aria-hidden="true">' . $rects . '</svg>';
}

/**
 * Une courbe fine sur un aplat pâle, le dernier point en bleu.
 *
 * @param float[] $valeurs Les valeurs, dans l'ordre.
 */
function er_tdb_courbe( $valeurs ) {
	$valeurs = array_values( $valeurs );
	if ( count( $valeurs ) < 2 ) {
		array_unshift( $valeurs, 0 );
	}
	$n    = count( $valeurs );
	$max  = max( 1, max( $valeurs ) );
	$w    = 200;
	$h    = 44;
	$pts  = array();
	$coor = array();
	foreach ( $valeurs as $i => $val ) {
		$x      = $w * $i / ( $n - 1 );
		$y      = 3 + ( $h - 6 ) * ( 1 - $val / $max );
		$coor[] = array( $x, $y );
		$pts[]  = sprintf( '%.1F,%.1F', $x, $y );
	}
	list( $x, $y ) = end( $coor );
	return '<div class="er-courbe"><svg viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" aria-hidden="true">'
		. '<polygon class="er-courbe__aire" points="0,' . $h . ' ' . implode( ' ', $pts ) . ' ' . $w . ',' . $h . '"/>'
		. '<polyline class="er-courbe__ligne" vector-effect="non-scaling-stroke" points="' . implode( ' ', $pts ) . '"/></svg>'
		. '<span class="er-courbe__point" style="' . esc_attr( sprintf( 'left: %.2F%%; top: %.2F%%', 100 * $x / $w, 100 * $y / $h ) ) . '"></span></div>';
}

/**
 * Une jauge fine : ce qui est pris sur le tout.
 *
 * @param float  $part  La part, de 0 à 1.
 * @param string $ton   encre ou pervenche.
 */
function er_tdb_jauge( $part, $ton = 'encre' ) {
	return '<span class="er-jauge er-jauge--' . esc_attr( $ton ) . '"><span style="' . esc_attr( sprintf( 'width: %.1F%%', 100 * max( 0, min( 1, $part ) ) ) ) . '"></span></span>';
}

/**
 * La couverture d'un livre, petite.
 *
 * @param int $livre Le livre.
 */
function er_tdb_couverture( $livre ) {
	$image = (int) get_post_thumbnail_id( $livre );
	return $image
		? wp_get_attachment_image( $image, array( 64, 96 ), false, array( 'class' => 'er-couv', 'alt' => '', 'loading' => 'lazy' ) )
		: '<span class="er-couv er-couv--vide"></span>';
}

/**
 * Un titre, en italique quand c'est un livre, avec sa langue quand il est en cyrillique.
 *
 * @param string $titre  Le titre.
 * @param string $classe La classe.
 */
function er_tdb_titre( $titre, $classe = 'er-titre-livre' ) {
	$titre = html_entity_decode( (string) $titre, ENT_QUOTES, 'UTF-8' );
	return '<span class="' . esc_attr( $classe ) . '"' . ( preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '' ) . '>' . esc_html( $titre ) . '</span>';
}

/**
 * Les auteurs d'un livre, en une ligne.
 *
 * @param int $livre Le livre.
 */
function er_tdb_auteurs( $livre ) {
	$noms = wp_get_post_terms( $livre, 'auteur', array( 'fields' => 'names' ) );
	if ( ! $noms || is_wp_error( $noms ) ) {
		return '';
	}
	$noms = implode( ', ', $noms );
	return '<span class="er-auteur"' . ( preg_match( '/\p{Cyrillic}/u', $noms ) ? ' lang="ru"' : '' ) . '>' . esc_html( $noms ) . '</span>';
}

/**
 * Une ligne qui mène quelque part : le texte à gauche, la flèche à droite.
 *
 * @param string $html    Le texte (déjà échappé).
 * @param string $adresse Où elle mène.
 * @param string $signe   La flèche, ou un « + ».
 */
function er_tdb_ligne( $html, $adresse, $signe = '→' ) {
	return '<a class="er-ligne" href="' . esc_url( $adresse ) . '"><span class="er-ligne__texte">' . $html . '</span><span class="er-ligne__signe" aria-hidden="true">' . esc_html( $signe ) . '</span></a>';
}

/**
 * Rien à montrer : une phrase discrète.
 *
 * @param string $texte La phrase.
 */
function er_tdb_vide( $texte ) {
	return '<p class="er-carte__vide">' . esc_html( $texte ) . '</p>';
}

/**
 * Le prénom de quelqu'un (sinon le nom qu'il affiche).
 *
 * @param WP_User|int $qui Le compte.
 */
function er_tdb_prenom( $qui ) {
	$compte = $qui instanceof WP_User ? $qui : get_userdata( (int) $qui );
	if ( ! $compte ) {
		return '';
	}
	$prenom = trim( (string) get_user_meta( $compte->ID, 'first_name', true ) );
	return '' !== $prenom ? $prenom : $compte->display_name;
}

/* Les données partagées ------------------------------------------------------------------------------------------- */

/**
 * Les commandes à préparer (les plus anciennes d'abord).
 */
function er_tdb_a_preparer() {
	static $commandes = null;
	if ( null === $commandes ) {
		$commandes = function_exists( 'wc_get_orders' ) ? wc_get_orders(
			array(
				'status'  => array( 'processing' ),
				'limit'   => 30,
				'orderby' => 'date',
				'order'   => 'ASC',
				'type'    => 'shop_order',
			)
		) : array();
	}
	return $commandes;
}

/**
 * Les prochaines rencontres (pas les expositions), brouillons compris.
 *
 * @param int $n Combien.
 */
function er_tdb_rencontres( $n = 3 ) {
	static $memo = array();
	if ( ! isset( $memo[ $n ] ) ) {
		$memo[ $n ] = post_type_exists( 'er_evenement' ) ? get_posts(
			array(
				'post_type'   => 'er_evenement',
				'post_status' => array( 'publish', 'future', 'draft' ),
				'numberposts' => $n,
				'lang'        => '',
				'meta_key'    => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'     => 'meta_value',
				'order'       => 'ASC',
				'meta_query'  => array( array( 'key' => 'er_debut', 'value' => wp_date( 'Y-m-d' ), 'compare' => '>=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		) : array();
	}
	return $memo[ $n ];
}

/* Les cartes ------------------------------------------------------------------------------------------------------ */

/**
 * Toutes les cartes que la personne peut voir, dans l'ordre d'origine : [ titre, largeur sur douze, ton, haute, espace ].
 * L'espace (celui du menu, espaces.php) donne à la carte ses touches de couleur (André, 19 déc.).
 *
 * @return array<string, array{titre: string, largeur: int, ton: string, haute: bool, espace: string}>
 */
function er_tdb_cartes() {
	$boutique  = current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_get_orders' );
	$livres    = current_user_can( 'edit_products' );
	$redaction = current_user_can( 'edit_posts' );
	$toutes    = array(
		'aujourdhui' => array( __( 'Aujourd’hui', 'er-librairie' ), 3, '', $boutique, 'boutique' ),
		'semaine'    => array( __( 'Cette semaine', 'er-librairie' ), 3, '', $boutique, 'boutique' ),
		'mois'       => array( __( 'Ce mois-ci', 'er-librairie' ), 3, '', $boutique, 'boutique' ),
		'a-preparer' => array( __( 'À préparer', 'er-librairie' ), 3, 'pervenche', $boutique, 'boutique' ),
		'commandes'  => array( __( 'Les commandes à préparer', 'er-librairie' ), 7, 'haute', $boutique, 'boutique' ),
		'meilleures' => array( __( 'Les meilleures ventes du mois', 'er-librairie' ), 5, '', $boutique, 'boutique' ),
		'attente'    => array( __( 'En attente de paiement', 'er-librairie' ), 5, '', $boutique, 'boutique' ),
		'epuises'    => array( __( 'Épuisés depuis peu', 'er-librairie' ), 4, '', $livres, 'boutique' ),
		'fiches'     => array( __( 'Fiches à compléter', 'er-librairie' ), 4, '', $livres, 'boutique' ),
		'recherches' => array( __( 'Cherché sur le site sans être trouvé', 'er-librairie' ), 4, '', $livres, 'site' ),
		'rencontres' => array( __( 'Prochainement au centre', 'er-librairie' ), 6, '', $redaction && post_type_exists( 'er_evenement' ), 'evenements' ),
		'exposition' => array( __( 'Exposition en cours', 'er-librairie' ), 3, '', $redaction && post_type_exists( 'er_exposition' ), 'evenements' ),
		'ephemeride' => array( __( 'L’éphéméride', 'er-librairie' ), 3, 'pervenche', $livres || $redaction, 'editions' ),
		'journal'    => array( __( 'Le journal', 'er-librairie' ), 4, '', $redaction, 'journal' ),
		'videos'     => array( __( 'Vidéos et podcasts', 'er-librairie' ), 4, '', $redaction && post_type_exists( 'er_media' ), 'videos' ),
		'equipe'     => array( __( 'L’équipe', 'er-librairie' ), 4, '', $livres || $redaction, 'reglages' ),
		'pays'       => array( __( 'Où partent les livres', 'er-librairie' ), 5, '', $boutique, 'boutique' ),
		'langues'    => array( __( 'En russe, en français', 'er-librairie' ), 4, '', $boutique, 'boutique' ),
		'raccourcis' => array( __( 'Raccourcis', 'er-librairie' ), 3, '', $livres || $redaction || current_user_can( 'create_users' ), 'accueil' ),
	);
	$cartes = array();
	foreach ( $toutes as $id => list( $titre, $largeur, $ton, $droit, $espace ) ) {
		if ( $droit ) {
			$cartes[ $id ] = array(
				'titre'   => $titre,
				'largeur' => $largeur,
				'ton'     => 'pervenche' === $ton ? 'pervenche' : '',
				'haute'   => 'haute' === $ton,
				'espace'  => $espace,
			);
		}
	}
	return $cartes;
}

/**
 * Le contenu d'une carte : [ 'corps' => HTML, 'lien' => [ texte, adresse ], 'titre' => … ], ou null pour ne pas la
 * montrer du tout (une éphéméride sans date à fêter).
 *
 * @param string $id La carte.
 * @return array|null
 */
function er_tdb_contenu( $id ) {
	$fonction = 'er_tdb_carte_' . str_replace( '-', '_', $id );
	return function_exists( $fonction ) ? call_user_func( $fonction ) : null;
}

/**
 * Une carte, avec ses boutons pour la ranger.
 *
 * @param string $id      La carte.
 * @param array  $carte   Sa description (er_tdb_cartes).
 * @param array  $contenu Son contenu (er_tdb_contenu).
 */
function er_tdb_carte( $id, $carte, $contenu ) {
	$titre   = $contenu['titre'] ?? $carte['titre'];
	$espace  = $carte['espace'] ?? 'accueil';
	$classes = 'er-carte er-carte--' . $carte['largeur'] . ' er-carte--' . $espace . ( $carte['haute'] ? ' er-carte--haute' : '' ) . ( $carte['ton'] ? ' er-carte--' . $carte['ton'] : '' );
	$lien    = ! empty( $contenu['lien'] ) ? '<a class="er-carte__lien" href="' . esc_url( $contenu['lien'][1] ) . '">' . esc_html( $contenu['lien'][0] ) . '</a>' : '';
	$ranger  = '<span class="er-carte__ranger">'
		/* translators: %s: le titre de la carte */
		. '<button type="button" class="er-carte__bouton" data-er-bouger="-1" aria-label="' . esc_attr( sprintf( __( 'Avancer « %s »', 'er-librairie' ), $titre ) ) . '">←</button>'
		/* translators: %s: le titre de la carte */
		. '<button type="button" class="er-carte__bouton" data-er-bouger="1" aria-label="' . esc_attr( sprintf( __( 'Reculer « %s »', 'er-librairie' ), $titre ) ) . '">→</button>'
		/* translators: %s: le titre de la carte */
		. '<button type="button" class="er-carte__bouton" data-er-fermer aria-label="' . esc_attr( sprintf( __( 'Retirer « %s »', 'er-librairie' ), $titre ) ) . '">×</button></span>';
	return '<section class="' . esc_attr( $classes ) . '" id="er-carte-' . esc_attr( $id ) . '" data-carte="' . esc_attr( $id ) . '"' . ( function_exists( 'er_nav_style' ) ? er_nav_style( $espace ) : '' ) . ' aria-labelledby="er-carte-' . esc_attr( $id ) . '-titre">'
		. '<header class="er-carte__tete"><h2 class="er-carte__titre" id="er-carte-' . esc_attr( $id ) . '-titre">' . esc_html( $titre ) . '</h2>' . $lien . $ranger . '</header>'
		. '<div class="er-carte__corps">' . $contenu['corps'] . '</div></section>';
}

/**
 * Aujourd'hui : ce qu'on a vendu, et heure par heure.
 */
function er_tdb_carte_aujourdhui() {
	$v     = er_tdb_ventes()['jour'];
	$heure = (int) wp_date( 'G' );
	return array(
		'corps' => er_tdb_chiffre( er_tdb_euros( $v['montant'] ), er_tdb_livres_commandes( $v['livres'], $v['commandes'] ) )
			. '<div class="er-carte__graphe">' . er_tdb_batons( $v['parts'], $heure, 'er-batons--heures' ) . '</div>'
			/* translators: %s: l'heure qu'il est */
			. '<p class="er-carte__legende">' . esc_html( sprintf( __( 'de minuit à %s', 'er-librairie' ), er_tableau_heure( new DateTimeImmutable( 'now', wp_timezone() ) ) ) ) . '</p>',
	);
}

/**
 * Cette semaine : du lundi à aujourd'hui, jour par jour.
 */
function er_tdb_carte_semaine() {
	$v        = er_tdb_ventes()['semaine'];
	$courant  = (int) wp_date( 'N' ) - 1;
	$jours    = '';
	$initiales = array( 'L', 'M', 'M', 'J', 'V', 'S', 'D' );
	foreach ( $initiales as $i => $l ) {
		$jours .= '<span' . ( $i === $courant ? ' class="est-courant"' : '' ) . '>' . esc_html( $l ) . '</span>';
	}
	return array(
		'corps' => er_tdb_chiffre( er_tdb_euros( $v['montant'] ), er_tdb_livres_commandes( $v['livres'], $v['commandes'] ) )
			. '<div class="er-carte__graphe er-carte__graphe--jours">' . er_tdb_batons( $v['parts'], $courant ) . '<p class="er-batons__jours" aria-hidden="true">' . $jours . '</p></div>',
	);
}

/**
 * Ce mois-ci : le total, l'écart avec le mois d'avant à la même date, et la courbe des jours.
 */
function er_tdb_carte_mois() {
	$ventes = er_tdb_ventes();
	$v      = $ventes['mois'];
	$mois   = (int) wp_date( 'n' );
	$avant  = er_tdb_mois( 1 === $mois ? 12 : $mois - 1 );
	$ecart  = er_tdb_variation( $ventes['mois_avant'], $v['montant'] );
	$phrase = 'autant' === $ecart
		/* translators: %s: le mois d'avant */
		? sprintf( __( 'autant qu’en %s, à la même date', 'er-librairie' ), $avant )
		/* translators: 1: l'écart, 2: le mois d'avant */
		: ( '' !== $ecart ? sprintf( __( '%1$s sur %2$s, à la même date', 'er-librairie' ), $ecart, $avant ) : er_tdb_livres_commandes( $v['livres'], $v['commandes'] ) );
	return array(
		'titre' => ucfirst( er_tdb_mois( $mois ) ),
		'corps' => er_tdb_chiffre( er_tdb_euros( $v['montant'] ), $phrase ) . '<div class="er-carte__graphe">' . er_tdb_courbe( $v['parts'] ) . '</div>',
	);
}

/**
 * À préparer : combien, dont combien de retraits, et les couvertures des livres qui attendent.
 */
function er_tdb_carte_a_preparer() {
	$commandes = er_tdb_a_preparer();
	$retraits  = count( array_filter( $commandes, fn( $c ) => 'retrait' === er_tableau_mode( $c ) ) );
	$n         = count( $commandes );
	$sous      = 0 === $n ? __( 'rien à préparer', 'er-librairie' ) : ( $n > 1 ? __( 'commandes', 'er-librairie' ) : __( 'commande', 'er-librairie' ) );
	if ( $retraits ) {
		$sous .= $retraits === $n ? ( $n > 1 ? ', toutes à retirer' : ', à retirer' ) : ', dont ' . er_tableau_en_lettres( $retraits ) . ( $retraits > 1 ? ' retraits' : ' retrait' );
	}
	$couvertures = '';
	$vues        = 0;
	foreach ( $commandes as $commande ) {
		foreach ( $commande->get_items() as $ligne ) {
			$produit = $ligne->get_product();
			if ( $produit && $vues < 8 ) {
				$couvertures .= er_tdb_couverture( $produit->get_parent_id() ? $produit->get_parent_id() : $produit->get_id() );
				++$vues;
			}
		}
	}
	return array(
		'corps' => er_tdb_chiffre( (string) $n, $sous ) . ( $couvertures ? '<div class="er-couvertures">' . $couvertures . '</div>' : '' )
			. ( $n ? '<a class="er-carte__suite" href="#er-carte-commandes" data-er-vers="commandes" data-er-sinon="' . esc_url( admin_url( 'admin.php?page=wc-orders&status=wc-processing' ) ) . '">' . esc_html__( 'Préparer →', 'er-librairie' ) . '</a>' : '' ),
	);
}

/**
 * Les commandes à préparer, chacune avec ses livres et le bouton qui la termine.
 */
function er_tdb_carte_commandes() {
	$commandes  = er_tdb_a_preparer();
	$fuseau     = wp_timezone();
	$maintenant = time();
	if ( ! $commandes ) {
		return array(
			'corps' => er_tdb_vide( __( 'Rien à préparer pour l’instant.', 'er-librairie' ) ),
			'lien'  => array( __( 'Toutes les commandes →', 'er-librairie' ), admin_url( 'admin.php?page=wc-orders' ) ),
		);
	}
	$corps = '';
	foreach ( array_slice( $commandes, 0, 8 ) as $commande ) {
		$mode    = er_tableau_mode( $commande );
		$client  = trim( $commande->get_formatted_billing_full_name() );
		$infos   = array( 'reçue ' . er_tableau_quand( $commande->get_date_created() ? $commande->get_date_created()->getTimestamp() : $maintenant, $maintenant, $fuseau ) );
		$infos[] = '' !== $client ? $client : __( 'client sans nom', 'er-librairie' );
		$infos[] = 'retrait' === $mode ? __( 'Retrait à la librairie', 'er-librairie' ) : ( 'billet' === $mode ? __( 'Billet, rien à envoyer', 'er-librairie' ) : ( $commande->get_shipping_method() ? $commande->get_shipping_method() : __( 'Envoi', 'er-librairie' ) ) );
		$bouton  = 'retrait' === $mode ? __( 'Marquer comme retirée', 'er-librairie' ) : ( 'billet' === $mode ? __( 'Terminer', 'er-librairie' ) : __( 'Marquer comme expédiée', 'er-librairie' ) );
		$corps  .= '<article class="er-commande"><header class="er-commande__tete"><span><span class="er-commande__numero">'
			/* translators: %s: le numéro de la commande */
			. esc_html( sprintf( __( 'Commande n° %s', 'er-librairie' ), $commande->get_order_number() ) ) . '</span>'
			. '<span class="er-commande__infos">' . esc_html( implode( ' · ', $infos ) ) . '</span></span>'
			. '<span class="er-commande__total">' . wp_kses_post( $commande->get_formatted_order_total() ) . '</span></header>';
		foreach ( $commande->get_items() as $ligne ) {
			$corps .= er_tableau_ligne( $ligne, $commande );
		}
		if ( $commande->get_customer_note() ) {
			$corps .= '<p class="er-commande__note">« ' . esc_html( $commande->get_customer_note() ) . ' »</p>';
		}
		$corps .= '<form class="er-commande__actions" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
			. '<input type="hidden" name="action" value="er_tableau_terminer"><input type="hidden" name="commande" value="' . (int) $commande->get_id() . '">'
			. wp_nonce_field( 'er_tableau_terminer_' . $commande->get_id(), '_wpnonce', true, false )
			. '<button type="submit" class="button button-primary">' . esc_html( $bouton ) . '</button>'
			. '<a class="button" href="' . esc_url( $commande->get_edit_order_url() ) . '">' . esc_html__( 'Voir la commande', 'er-librairie' ) . '</a></form></article>';
	}
	if ( count( $commandes ) > 8 ) {
		/* translators: %d: le nombre de commandes qui restent */
		$corps .= '<a class="er-carte__suite" href="' . esc_url( admin_url( 'admin.php?page=wc-orders&status=wc-processing' ) ) . '">' . esc_html( sprintf( __( 'Et %d autres →', 'er-librairie' ), count( $commandes ) - 8 ) ) . '</a>';
	}
	return array(
		'corps' => $corps,
		'lien'  => array( __( 'Toutes les commandes →', 'er-librairie' ), admin_url( 'admin.php?page=wc-orders' ) ),
	);
}

/**
 * Les meilleures ventes du mois : les cinq livres les plus vendus.
 */
function er_tdb_carte_meilleures() {
	$livres = array_slice( er_tdb_ventes()['livres'], 0, 5, true );
	/* translators: %s: le mois */
	$titre = sprintf( __( 'Les meilleures ventes de %s', 'er-librairie' ), er_tdb_mois( (int) wp_date( 'n' ) ) );
	if ( preg_match( '/^[aeiouyàâéèêîôû]/u', er_tdb_mois( (int) wp_date( 'n' ) ) ) ) {
		/* translators: %s: le mois, qui commence par une voyelle */
		$titre = sprintf( __( 'Les meilleures ventes d’%s', 'er-librairie' ), er_tdb_mois( (int) wp_date( 'n' ) ) );
	}
	$corps = '';
	$rang  = 0;
	foreach ( $livres as $livre => $n ) {
		++$rang;
		$corps .= '<a class="er-livre" href="' . esc_url( (string) get_edit_post_link( $livre ) ) . '"><span class="er-livre__rang">' . $rang . '</span>' . er_tdb_couverture( $livre )
			. '<span class="er-livre__mots">' . er_tdb_titre( get_the_title( $livre ) ) . er_tdb_auteurs( $livre ) . '</span>'
			/* translators: %d: le nombre d'exemplaires */
			. '<span class="er-livre__nombre">' . esc_html( sprintf( __( '%d ex.', 'er-librairie' ), $n ) ) . '</span></a>';
	}
	return array(
		'titre' => $titre,
		'corps' => $corps ? $corps : er_tdb_vide( __( 'Rien de vendu ce mois-ci pour l’instant.', 'er-librairie' ) ),
		'lien'  => array( __( 'Tout le classement →', 'er-librairie' ), admin_url( 'admin.php?page=wc-admin&path=/analytics/products&period=month' ) ),
	);
}

/**
 * Les commandes en attente de paiement (un virement annoncé, un paiement interrompu).
 */
function er_tdb_carte_attente() {
	$attente = wc_get_orders(
		array(
			'status'  => array( 'on-hold', 'pending' ),
			'limit'   => 5,
			'orderby' => 'date',
			'order'   => 'ASC',
			'type'    => 'shop_order',
		)
	);
	if ( ! $attente ) {
		return array( 'corps' => er_tdb_vide( __( 'Aucune commande en attente de paiement.', 'er-librairie' ) ) );
	}
	$corps = '';
	foreach ( $attente as $commande ) {
		$depuis = $commande->get_date_created() ? max( 0, (int) floor( ( time() - $commande->get_date_created()->getTimestamp() ) / DAY_IN_SECONDS ) ) : 0;
		/* translators: %d: le nombre de jours */
		$quand  = 0 === $depuis ? __( 'depuis aujourd’hui', 'er-librairie' ) : sprintf( _n( 'depuis %d jour', 'depuis %d jours', $depuis, 'er-librairie' ), $depuis );
		$corps .= er_tdb_ligne( esc_html( 'n° ' . $commande->get_order_number() . ' · ' . ( $commande->get_payment_method_title() ? $commande->get_payment_method_title() . ' · ' : '' ) . $quand ), $commande->get_edit_order_url() );
	}
	$corps .= '<p class="er-carte__legende">' . esc_html__( 'Elles attendent leur paiement avant d’être préparées.', 'er-librairie' ) . '</p>';
	return array( 'corps' => $corps );
}

/**
 * Les livres épuisés depuis peu (les billets mis à part).
 */
function er_tdb_carte_epuises() {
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
	$corps = '';
	foreach ( $epuises as $livre ) {
		$corps .= '<a class="er-carte__titre-lien" href="' . esc_url( (string) get_edit_post_link( $livre->ID ) ) . '">' . er_tdb_titre( get_the_title( $livre ) ) . '</a>';
	}
	return array(
		'corps' => $corps ? $corps : er_tdb_vide( __( 'Aucun livre épuisé.', 'er-librairie' ) ),
		'lien'  => array( __( 'Tous →', 'er-librairie' ), admin_url( 'edit.php?post_type=product&stock_status=outofstock' ) ),
	);
}

/**
 * Les fiches à compléter, avec une barre pour la taille de chaque manque.
 */
function er_tdb_carte_fiches() {
	$manques = er_tableau_manques();
	$lignes  = array(
		array( $manques['isbn'], _n( 'fiche sans ISBN', 'fiches sans ISBN', $manques['isbn'], 'er-librairie' ), 'edit.php?post_type=product&er_manque=isbn' ),
		array( $manques['couverture'], _n( 'couverture trop petite ou absente', 'couvertures trop petites ou absentes', $manques['couverture'], 'er-librairie' ), 'edit.php?post_type=product&page=er-couvertures' ),
		array( $manques['editeur'], _n( 'fiche sans éditeur', 'fiches sans éditeur', $manques['editeur'], 'er-librairie' ), 'edit.php?post_type=product&er_manque=editeur' ),
		array( $manques['annee'], _n( 'fiche sans année', 'fiches sans année', $manques['annee'], 'er-librairie' ), 'edit.php?post_type=product&er_manque=annee' ),
	);
	$max   = max( 1, max( array_column( $lignes, 0 ) ) );
	$corps = '';
	foreach ( $lignes as list( $n, $libelle, $lien ) ) {
		if ( $n ) {
			$corps .= '<a class="er-manque" href="' . esc_url( admin_url( $lien ) ) . '"><span class="er-manque__texte"><b>' . esc_html( number_format_i18n( $n ) ) . '</b> ' . esc_html( $libelle ) . '</span><span class="er-ligne__signe" aria-hidden="true">→</span>'
				. er_tdb_jauge( $n / $max, 'encre-2' ) . '</a>';
		}
	}
	return array( 'corps' => $corps ? $corps : er_tdb_vide( __( 'Toutes les fiches sont complètes.', 'er-librairie' ) ) );
}

/**
 * Ce que les lecteurs ont cherché sans le trouver.
 */
function er_tdb_carte_recherches() {
	$liste = function_exists( 'er_recherches_vides_regrouper' ) ? array_slice( er_recherches_vides_regrouper( get_option( 'er_recherches_vides', array() ) ), 0, 4, true ) : array();
	$corps = '';
	foreach ( $liste as $r ) {
		$texte  = (string) $r['texte'];
		$corps .= '<p class="er-recherche"><span class="er-recherche__texte"' . ( preg_match( '/\p{Cyrillic}/u', $texte ) ? ' lang="ru"' : '' ) . '>« ' . esc_html( $texte ) . ' »</span>'
			/* translators: %d: combien de fois */
			. '<span class="er-recherche__fois">' . esc_html( sprintf( _n( '%d fois', '%d fois', (int) $r['fois'], 'er-librairie' ), (int) $r['fois'] ) ) . '</span></p>';
	}
	return array(
		'corps' => $corps ? $corps : er_tdb_vide( __( 'Rien pour l’instant.', 'er-librairie' ) ),
		'lien'  => array( __( 'Toutes →', 'er-librairie' ), admin_url( 'admin.php?page=er-recherches-vides' ) ),
	);
}

/**
 * Les trois prochaines rencontres : la date en grand, les places réservées.
 */
function er_tdb_carte_rencontres() {
	$corps = '';
	foreach ( er_tdb_rencontres( 3 ) as $r ) {
		$debut = function_exists( 'er_evt_date' ) ? er_evt_date( $r->ID ) : null;
		$quand = $debut ? ucfirst( wp_date( 'l j F', $debut->getTimestamp() ) ) . ( '00:00' !== $debut->format( 'H:i' ) ? ', ' . er_tableau_heure( $debut ) : '' ) : __( 'Date à venir', 'er-librairie' );
		$abr   = array( 1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.' );
		$places = (int) get_post_meta( $r->ID, 'er_places', true );
		$billet = function_exists( 'er_evt_billet' ) ? er_evt_billet( $r->ID ) : null;
		$prises = $billet ? (int) $billet->get_total_sales() : 0;
		$jauge  = '';
		if ( $places > 0 ) {
			/* translators: 1: les places réservées, 2: toutes les places */
			$jauge = er_tdb_jauge( $prises / $places ) . '<span class="er-rencontre__places">' . esc_html( sprintf( _n( '%1$d place réservée sur %2$d', '%1$d places réservées sur %2$d', $prises, 'er-librairie' ), $prises, $places ) ) . '</span>';
		} elseif ( $billet ) {
			/* translators: %d: les places réservées */
			$jauge = '<span class="er-rencontre__places">' . esc_html( sprintf( _n( '%d place réservée', '%d places réservées', $prises, 'er-librairie' ), $prises ) ) . '</span>';
		}
		$corps .= '<a class="er-rencontre" href="' . esc_url( (string) get_edit_post_link( $r->ID ) ) . '">'
			. ( $debut ? '<span class="er-rencontre__date"><span class="er-rencontre__jour">' . esc_html( $debut->format( 'j' ) ) . '</span><span class="er-rencontre__mois">' . esc_html( $abr[ (int) $debut->format( 'n' ) ] ) . '</span></span>' : '<span class="er-rencontre__date"></span>' )
			. '<span class="er-rencontre__mots"><span class="er-rencontre__quand">' . esc_html( $quand ) . ( 'publish' !== $r->post_status ? ' · ' . esc_html__( 'brouillon', 'er-librairie' ) : '' ) . '</span>'
			. er_tdb_titre( get_the_title( $r ), 'er-rencontre__titre' ) . $jauge . '</span></a>';
	}
	return array(
		'corps' => $corps ? $corps : er_tdb_vide( __( 'Rien d’annoncé pour l’instant.', 'er-librairie' ) ),
		'lien'  => array( __( 'Annoncer une rencontre →', 'er-librairie' ), admin_url( 'post-new.php?post_type=er_evenement' ) ),
	);
}

/**
 * L'exposition en cours (sinon la prochaine) : combien de jours encore, et son image.
 */
function er_tdb_carte_exposition() {
	$aujourdhui = wp_date( 'Y-m-d' );
	$requete    = array(
		'post_type'   => 'er_exposition',
		'post_status' => array( 'publish', 'future' ),
		'numberposts' => 1,
		'lang'        => '',
		'meta_key'    => 'er_fin', // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'     => 'meta_value',
		'order'       => 'ASC',
	);
	$en_cours   = get_posts(
		array_merge(
			$requete,
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => 'er_debut', 'value' => $aujourdhui . ' 23:59', 'compare' => '<=' ),
					array( 'key' => 'er_fin', 'value' => $aujourdhui, 'compare' => '>=' ),
				),
			)
		)
	);
	$titre    = __( 'Exposition en cours', 'er-librairie' );
	$expo     = $en_cours ? $en_cours[0] : null;
	$prochain = false;
	if ( ! $expo ) {
		$suivantes = get_posts(
			array_merge(
				$requete,
				array(
					'meta_key'   => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_query' => array( array( 'key' => 'er_debut', 'value' => $aujourdhui, 'compare' => '>' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			)
		);
		$expo      = $suivantes ? $suivantes[0] : null;
		$prochain  = (bool) $expo;
		$titre     = $expo ? __( 'Prochaine exposition', 'er-librairie' ) : $titre;
	}
	if ( ! $expo ) {
		return array(
			'corps' => er_tdb_vide( __( 'Aucune exposition en cours ni annoncée.', 'er-librairie' ) ),
			'lien'  => array( __( 'Annoncer →', 'er-librairie' ), admin_url( 'post-new.php?post_type=er_exposition' ) ),
		);
	}
	$debut = function_exists( 'er_evt_date' ) ? er_evt_date( $expo->ID ) : null;
	$fin   = function_exists( 'er_evt_date' ) ? er_evt_date( $expo->ID, 'er_fin' ) : null;
	$jour  = new DateTimeImmutable( 'today', wp_timezone() );
	$texte = '';
	$part  = 0;
	if ( $prochain && $debut ) {
		/* translators: %s: le premier jour */
		$texte = sprintf( __( 'À partir du %s', 'er-librairie' ), wp_date( 'j F', $debut->getTimestamp() ) );
	} elseif ( $fin ) {
		$reste = (int) $jour->diff( $fin->setTime( 0, 0 ) )->format( '%a' );
		/* translators: 1: le dernier jour, 2: le nombre de jours */
		$texte = sprintf( _n( 'Jusqu’au %1$s · encore %2$d jour', 'Jusqu’au %1$s · encore %2$d jours', $reste, 'er-librairie' ), wp_date( 'j F', $fin->getTimestamp() ), $reste );
		$part  = $debut && $fin > $debut ? ( time() - $debut->getTimestamp() ) / ( $fin->getTimestamp() - $debut->getTimestamp() ) : 0;
	}
	$image = get_the_post_thumbnail( $expo->ID, 'medium_large', array( 'class' => 'er-expo__image', 'alt' => '' ) );
	return array(
		'titre' => $titre,
		'corps' => '<a class="er-expo" href="' . esc_url( (string) get_edit_post_link( $expo->ID ) ) . '">' . er_tdb_titre( get_the_title( $expo ), 'er-expo__titre' )
			. ( $texte ? '<span class="er-expo__quand">' . esc_html( $texte ) . '</span>' : '' ) . ( $part > 0 ? er_tdb_jauge( $part, 'pervenche' ) : '' ) . $image . '</a>',
	);
}

/**
 * L'éphéméride : une date d'YMCA-Press dans le mois qui vient ; sinon un livre de la maison paru il y a cinquante,
 * cent, soixante-quinze… ans. Rien à fêter : pas de carte.
 */
function er_tdb_carte_ephemeride() {
	$aujourdhui = new DateTimeImmutable( 'now', wp_timezone() );
	$date       = er_tdb_ephemeride_choisir( er_tdb_ephemeride_dates(), $aujourdhui );
	if ( $date ) {
		$quand = ( 1 === $date['jour'] ? '1er' : $date['jour'] ) . ' ' . er_tdb_mois( $date['mois'] ) . ' ' . $date['annee'];
		return array(
			'corps' => '<p class="er-ephemeride">' . esc_html( 'Le ' . $quand . ' ' ) . wp_kses( $date['texte'], array( 'i' => array() ) ) . '.</p>'
				. '<p class="er-ephemeride__quand">' . esc_html( er_tdb_dans( $date['dans'] ) ) . '</p>'
				. ( $date['source'] ? '<p class="er-ephemeride__source">' . esc_html( $date['source'] ) . '</p>' : '' ),
		);
	}
	$livre = er_tdb_ephemeride_livre( $aujourdhui );
	if ( ! $livre ) {
		return null;
	}
	$ans = array(
		100 => 'cent',
		75  => 'soixante-quinze',
		60  => 'soixante',
		50  => 'cinquante',
		40  => 'quarante',
		25  => 'vingt-cinq',
	);
	return array(
		'corps' => '<p class="er-ephemeride">' . esc_html( 'Il y a ' . $ans[ $livre['ans'] ] . ' ans, YMCA-Press publiait ' ) . er_tdb_titre( get_the_title( $livre['id'] ), 'er-ephemeride__titre' ) . '.</p>'
			. er_tdb_auteurs( $livre['id'] )
			. '<p class="er-ephemeride__source">' . esc_html( sprintf( 'En %d, d’après sa fiche', $livre['annee'] ) ) . '</p>',
		'lien'  => array( __( 'La fiche →', 'er-librairie' ), (string) get_edit_post_link( $livre['id'] ) ),
	);
}

/**
 * Un livre d'YMCA-Press paru il y a cent, soixante-quinze, soixante, cinquante, quarante ou vingt-cinq ans ; le même
 * toute la journée.
 *
 * @param DateTimeImmutable $aujourdhui Le jour.
 * @return array|null [ 'id', 'ans', 'annee' ].
 */
function er_tdb_ephemeride_livre( $aujourdhui ) {
	$cle   = 'er_tdb_ephemeride_' . $aujourdhui->format( 'Ymd' );
	$garde = get_transient( $cle );
	if ( is_array( $garde ) ) {
		return $garde ? $garde : null;
	}
	$maison = array();
	$noms   = get_terms(
		array(
			'taxonomy'   => 'er_editeur',
			'hide_empty' => true,
		)
	);
	foreach ( is_wp_error( $noms ) ? array() : $noms as $terme ) {
		if ( function_exists( 'er_editeur_cle' ) && in_array( er_editeur_cle( $terme->name ), array( 'ymcapress', 'imkapress', 'имкапресс' ), true ) ) {
			$maison[] = (int) $terme->term_id;
		}
	}
	$trouve = array();
	foreach ( $maison ? array( 100, 75, 60, 50, 40, 25 ) : array() as $ans ) {
		$annee = (int) $aujourdhui->format( 'Y' ) - $ans;
		$ids   = get_posts(
			array(
				'post_type'   => 'product',
				'post_status' => 'publish',
				'numberposts' => 20,
				'fields'      => 'ids',
				'lang'        => '',
				'tax_query'   => array( array( 'taxonomy' => 'er_editeur', 'terms' => $maison ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_query'  => array( array( 'key' => 'er_annee', 'value' => (string) $annee, 'compare' => 'LIKE' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$ids   = array_values( array_filter( $ids, fn( $id ) => (bool) preg_match( '/\b' . $annee . '\b/', (string) get_post_meta( $id, 'er_annee', true ) ) ) );
		if ( $ids ) {
			$trouve = array(
				'id'    => (int) $ids[ (int) $aujourdhui->format( 'z' ) % count( $ids ) ],
				'ans'   => $ans,
				'annee' => $annee,
			);
			break;
		}
	}
	set_transient( $cle, $trouve, DAY_IN_SECONDS );
	return $trouve ? $trouve : null;
}

/**
 * Le journal : les brouillons, puis les derniers articles parus.
 */
function er_tdb_carte_journal() {
	$brouillons = get_posts(
		array(
			'post_type'   => array_values( array_filter( array( 'post', 'page', 'er_evenement', 'er_exposition', 'er_media' ), 'post_type_exists' ) ),
			'post_status' => array( 'draft', 'pending' ),
			'numberposts' => 3,
			'orderby'     => 'modified',
			'order'       => 'DESC',
			'lang'        => '',
		)
	);
	$parus      = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'numberposts' => 2,
			'lang'        => '',
		)
	);
	$corps = '<p class="er-carte__sous-titre">' . esc_html__( 'Les brouillons', 'er-librairie' ) . '</p>';
	if ( ! $brouillons ) {
		$corps .= er_tdb_vide( __( 'Aucun brouillon.', 'er-librairie' ) );
	}
	foreach ( $brouillons as $b ) {
		$type   = get_post_type_object( $b->post_type );
		$corps .= er_tdb_ligne( esc_html( html_entity_decode( get_the_title( $b ), ENT_QUOTES, 'UTF-8' ) ) . '<small>' . esc_html( $type ? $type->labels->singular_name : '' ) . '</small>', (string) get_edit_post_link( $b->ID ) );
	}
	if ( $parus ) {
		$corps .= '<p class="er-carte__sous-titre">' . esc_html__( 'Derniers parus', 'er-librairie' ) . '</p>';
		foreach ( $parus as $p ) {
			$corps .= '<a class="er-paru" href="' . esc_url( (string) get_edit_post_link( $p->ID ) ) . '">' . er_tdb_titre( get_the_title( $p ), 'er-paru__titre' ) . '</a>';
		}
	}
	return array(
		'corps' => $corps,
		'lien'  => array( __( 'Écrire →', 'er-librairie' ), admin_url( 'post-new.php' ) ),
	);
}

/**
 * Les dernières vidéos et les derniers podcasts.
 */
function er_tdb_carte_videos() {
	$medias = get_posts(
		array(
			'post_type'   => 'er_media',
			'post_status' => 'publish',
			'numberposts' => 3,
			'lang'        => '',
		)
	);
	$corps  = '';
	foreach ( $medias as $m ) {
		$image  = get_the_post_thumbnail( $m->ID, array( 128, 72 ), array( 'class' => 'er-video__image', 'alt' => '' ) );
		$corps .= '<a class="er-video" href="' . esc_url( (string) get_edit_post_link( $m->ID ) ) . '"><span class="er-video__vignette">' . $image . '<span class="er-video__lecture" aria-hidden="true"></span></span>'
			. er_tdb_titre( get_the_title( $m ), 'er-video__titre' ) . '</a>';
	}
	return array(
		'corps' => $corps ? $corps : er_tdb_vide( __( 'Aucune vidéo pour l’instant.', 'er-librairie' ) ),
		'lien'  => array( __( 'Ajouter →', 'er-librairie' ), admin_url( 'post-new.php?post_type=er_media' ) ),
	);
}

/**
 * L'équipe : qui a rejoint le back-office, qui a publié ou modifié quoi ces sept derniers jours.
 */
function er_tdb_carte_equipe() {
	$fuseau     = wp_timezone();
	$maintenant = time();
	$faits      = array(); // [ moment, qui, ce qu'il a fait (HTML) ].

	// Les nouveaux comptes du back-office, ce dernier mois.
	$comptes = get_users(
		array(
			'role__in' => array( 'administrator', 'editor', 'shop_manager', 'er_libraire', 'er_redaction' ),
			'orderby'  => 'registered',
			'order'    => 'DESC',
			'number'   => 5,
		)
	);
	foreach ( $comptes as $compte ) {
		$t = strtotime( $compte->user_registered . ' UTC' );
		if ( $t && $t > $maintenant - MONTH_IN_SECONDS ) {
			$faits[] = array( $t, er_tdb_prenom( $compte ), esc_html__( 'a rejoint le back-office', 'er-librairie' ) );
		}
	}

	// Les fiches touchées : regroupées par personne, par sorte et par jour (« a modifié 12 livres »).
	$sortes  = array(
		'product'       => array( 'livre', 'livres' ),
		'post'          => array( 'article du journal', 'articles du journal' ),
		'page'          => array( 'page', 'pages' ),
		'er_evenement'  => array( 'rencontre', 'rencontres' ),
		'er_exposition' => array( 'exposition', 'expositions' ),
		'er_media'      => array( 'vidéo ou podcast', 'vidéos et podcasts' ),
	);
	$touches = get_posts(
		array(
			'post_type'   => array_values( array_filter( array_keys( $sortes ), 'post_type_exists' ) ),
			'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'numberposts' => 60,
			'orderby'     => 'modified',
			'order'       => 'DESC',
			'lang'        => '',
			'date_query'  => array(
				array(
					'column' => 'post_modified_gmt',
					'after'  => '7 days ago',
				),
			),
		)
	);
	$groupes = array();
	foreach ( $touches as $p ) {
		$qui = (int) get_post_meta( $p->ID, '_edit_last', true );
		if ( ! $qui || ( 'product' === $p->post_type && '' !== (string) get_post_meta( $p->ID, 'er_evenement', true ) ) ) {
			continue; // Sans auteur connu (une importation), ou un billet, tenu à jour tout seul.
		}
		$t      = strtotime( $p->post_modified_gmt . ' UTC' );
		$publie = 'publish' === $p->post_status && abs( strtotime( $p->post_date_gmt . ' UTC' ) - $t ) < 5 * MINUTE_IN_SECONDS;
		$cle    = $qui . '|' . $p->post_type . '|' . wp_date( 'Ymd', $t ) . '|' . ( $publie ? 'p' : 'm' );
		if ( ! isset( $groupes[ $cle ] ) ) {
			$groupes[ $cle ] = array(
				't'      => $t,
				'qui'    => $qui,
				'sorte'  => $p->post_type,
				'publie' => $publie,
				'ids'    => array(),
			);
		}
		$groupes[ $cle ]['ids'][] = $p->ID;
	}
	foreach ( $groupes as $g ) {
		$verbe = $g['publie'] ? __( 'a publié', 'er-librairie' ) : __( 'a modifié', 'er-librairie' );
		$n     = count( $g['ids'] );
		if ( 1 === $n ) {
			$titre = html_entity_decode( get_the_title( $g['ids'][0] ), ENT_QUOTES, 'UTF-8' );
			$quoi  = 'product' === $g['sorte'] ? er_tdb_titre( $titre ) : esc_html( '« ' . $titre . ' »' );
		} else {
			$quoi = esc_html( $n . ' ' . $sortes[ $g['sorte'] ][1] );
		}
		$faits[] = array( $g['t'], er_tdb_prenom( $g['qui'] ), esc_html( $verbe ) . ' ' . $quoi );
	}
	usort( $faits, fn( $a, $b ) => $b[0] <=> $a[0] );
	$corps = '';
	foreach ( array_slice( $faits, 0, 4 ) as list( $t, $qui, $quoi ) ) {
		$corps .= '<p class="er-fait"><b>' . esc_html( $qui ) . '</b> ' . $quoi . '<span class="er-fait__quand">' . esc_html( er_tableau_quand( $t, $maintenant, $fuseau ) ) . '</span></p>';
	}
	return array(
		'corps' => $corps ? $corps : er_tdb_vide( __( 'Rien de neuf cette semaine.', 'er-librairie' ) ),
		'lien'  => current_user_can( 'list_users' ) ? array( __( 'Les comptes →', 'er-librairie' ), admin_url( 'users.php' ) ) : array(),
	);
}

/**
 * Où partent les livres : les pays des envois du mois.
 */
function er_tdb_carte_pays() {
	$noms  = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_countries() : array();
	$pays  = array();
	foreach ( er_tdb_ventes()['pays'] as $code => $n ) {
		$pays[ isset( $noms[ $code ] ) ? html_entity_decode( $noms[ $code ], ENT_QUOTES, 'UTF-8' ) : $code ] = $n;
	}
	$parts = er_tdb_parts( $pays, 6, __( 'Ailleurs', 'er-librairie' ) );
	$max   = $parts ? max( array_column( $parts, 1 ) ) : 1;
	$corps = '';
	foreach ( $parts as list( $nom, $p ) ) {
		$corps .= '<p class="er-part"><span class="er-part__nom">' . esc_html( $nom ) . '</span>' . er_tdb_jauge( $p / max( 1, $max ) ) . '<span class="er-part__chiffre">' . esc_html( $p . "\u{00A0}%" ) . '</span></p>';
	}
	return array(
		'corps' => $corps
			/* translators: %s: le mois */
			? $corps . '<p class="er-carte__legende">' . esc_html( sprintf( __( 'Les commandes envoyées en %s', 'er-librairie' ), er_tdb_mois( (int) wp_date( 'n' ) ) ) ) . '</p>'
			: er_tdb_vide( __( 'Aucun envoi ce mois-ci pour l’instant.', 'er-librairie' ) ),
	);
}

/**
 * En russe, en français : les livres vendus ce mois-ci, selon leur langue.
 */
function er_tdb_carte_langues() {
	$comptes = array();
	foreach ( er_tdb_ventes()['langues'] as $slug => $n ) {
		$libelle             = er_tdb_langue_libelle( $slug );
		$comptes[ $libelle ] = ( $comptes[ $libelle ] ?? 0 ) + $n;
	}
	$parts = er_tdb_parts( $comptes, 3, 'autres' );
	if ( ! $parts ) {
		return array( 'corps' => er_tdb_vide( __( 'Aucun livre vendu ce mois-ci pour l’instant.', 'er-librairie' ) ) );
	}
	$barre   = '';
	$legende = '';
	foreach ( $parts as $i => list( $nom, $p ) ) {
		$ton      = 'er-langue--' . min( $i, 3 );
		$barre   .= '<span class="' . esc_attr( $ton ) . '" style="' . esc_attr( 'flex: ' . max( 1, $p ) ) . '"></span>';
		$legende .= '<span class="er-langue"><span class="er-langue__pastille ' . esc_attr( $ton ) . '"></span>' . esc_html( $p . "\u{00A0}% " . $nom ) . '</span>';
	}
	return array(
		'corps' => '<p class="er-langues__barre">' . $barre . '</p><p class="er-langues__legende">' . $legende . '</p>'
			/* translators: %s: le mois */
			. '<p class="er-carte__legende">' . esc_html( sprintf( __( 'Les livres vendus en %s, selon leur langue.', 'er-librairie' ), er_tdb_mois( (int) wp_date( 'n' ) ) ) ) . '</p>',
	);
}

/**
 * Des raccourcis, selon ce que chacun peut faire.
 */
function er_tdb_carte_raccourcis() {
	$raccourcis = array(
		array( __( 'Ajouter un produit', 'er-librairie' ), 'post-new.php?post_type=product', current_user_can( 'edit_products' ) ),
		array( __( 'Annoncer une rencontre', 'er-librairie' ), 'post-new.php?post_type=er_evenement', current_user_can( 'edit_posts' ) && post_type_exists( 'er_evenement' ) ),
		array( __( 'Écrire dans le journal', 'er-librairie' ), 'post-new.php', current_user_can( 'edit_posts' ) ),
		array( __( 'Ajouter une vidéo', 'er-librairie' ), 'post-new.php?post_type=er_media', current_user_can( 'edit_posts' ) && post_type_exists( 'er_media' ) ),
		array( __( 'Créer un compte', 'er-librairie' ), 'user-new.php', current_user_can( 'create_users' ) ),
	);
	$corps      = '';
	foreach ( $raccourcis as list( $texte, $adresse, $droit ) ) {
		if ( $droit ) {
			$corps .= er_tdb_ligne( esc_html( $texte ), admin_url( $adresse ), '+' );
		}
	}
	return array( 'corps' => $corps );
}

/* La page --------------------------------------------------------------------------------------------------------- */

/**
 * La phrase sous « Bonjour » : le jour, ce qu'il y a à préparer, la prochaine rencontre de la semaine.
 */
function er_tdb_phrase() {
	$jour   = new DateTimeImmutable( 'now', wp_timezone() );
	$jours  = array( 'Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi' );
	$date   = $jours[ (int) $jour->format( 'w' ) ] . ' ' . ( '1' === $jour->format( 'j' ) ? '1er' : $jour->format( 'j' ) ) . ' ' . er_tdb_mois( (int) $jour->format( 'n' ) ) . '.';
	$suite  = array();
	if ( current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_get_orders' ) ) {
		$commandes = er_tdb_a_preparer();
		$retraits  = count( array_filter( $commandes, fn( $c ) => 'retrait' === er_tableau_mode( $c ) ) );
		$suite[]   = rtrim( er_tableau_phrase( count( $commandes ), $retraits ), '.' );
	}
	if ( current_user_can( 'edit_posts' ) ) {
		$prochaine = er_tdb_rencontres( 1 );
		$debut     = $prochaine && function_exists( 'er_evt_date' ) ? er_evt_date( $prochaine[0]->ID ) : null;
		if ( $debut ) {
			$dans  = (int) $jour->setTime( 0, 0 )->diff( $debut->setTime( 0, 0 ) )->format( '%r%a' );
			$quand = 0 === $dans ? 'aujourd’hui' : ( 1 === $dans ? 'demain' : ( $dans > 1 && $dans < 7 ? mb_strtolower( $jours[ (int) $debut->format( 'w' ) ] ) : '' ) );
			if ( '' !== $quand ) {
				$suite[] = 'une rencontre ' . $quand . ' au centre';
			}
		}
	}
	if ( ! $suite ) {
		return $date;
	}
	$suite[0] = ucfirst( $suite[0] );
	return $date . ' ' . implode( ' ; ', $suite ) . '.';
}

/**
 * La page du tableau de bord.
 */
function er_tableau_page() {
	$cartes  = er_tdb_cartes();
	$rangees = er_tdb_ranger( array_keys( $cartes ), get_user_meta( get_current_user_id(), 'er_tdb_cartes', true ) );

	echo '<div class="wrap er-tableau"><div class="er-tableau__tete"><div>';
	// « Bonjour » est passé à l'accueil (19 déc.) : ici, le nom de la page.
	echo '<h1 class="er-tableau__bonjour">' . esc_html__( 'Tableau de bord', 'er-librairie' ) . '</h1>';
	echo '<p class="er-tableau__phrase">' . esc_html( er_tdb_phrase() ) . '</p></div>';
	echo '<div class="er-tableau__outils"><button type="button" class="button" data-er-ranger aria-pressed="false">' . esc_html__( 'Ranger les cartes', 'er-librairie' ) . '</button>';
	echo '<button type="button" class="button" data-er-ajouter aria-expanded="false" aria-controls="er-tableau-a-ajouter"' . ( $rangees['cachees'] ? '' : ' disabled' ) . '>' . esc_html__( 'Ajouter une carte', 'er-librairie' ) . '</button>';
	echo '<div class="er-tableau__a-ajouter" id="er-tableau-a-ajouter" hidden><p>' . esc_html__( 'Les cartes retirées', 'er-librairie' ) . '</p>';
	foreach ( $rangees['cachees'] as $id ) {
		echo '<button type="button" data-er-remettre="' . esc_attr( $id ) . '">' . esc_html( $cartes[ $id ]['titre'] ) . '<span aria-hidden="true">+</span></button>';
	}
	echo '<button type="button" class="er-tableau__origine" data-er-origine>' . esc_html__( 'Remettre les cartes d’origine', 'er-librairie' ) . '</button></div></div></div>';

	if ( ! empty( $_GET['terminee'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		/* translators: %s: le numéro de la commande */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'La commande n° %s est terminée : le client en a reçu l’avis.', 'er-librairie' ), absint( $_GET['terminee'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
	}

	echo '<div class="er-cartes">';
	foreach ( $rangees['visibles'] as $id ) {
		$contenu = er_tdb_contenu( $id );
		if ( $contenu ) {
			echo er_tdb_carte( $id, $cartes[ $id ], $contenu ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	echo '</div></div>';

	wp_localize_script(
		'er-tableau',
		'erTableau',
		array(
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'jeton'   => wp_create_nonce( 'er_tdb_ranger' ),
			'ordre'   => $rangees['ordre'],
			'cachees' => $rangees['cachees'],
			'textes'  => array(
				'ranger'  => __( 'Ranger les cartes', 'er-librairie' ),
				'fini'    => __( 'Terminer', 'er-librairie' ),
				'origine' => __( 'Remettre toutes les cartes à leur place d’origine ?', 'er-librairie' ),
			),
		)
	);
}
