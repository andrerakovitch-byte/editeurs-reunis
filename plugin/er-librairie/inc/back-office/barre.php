<?php
/**
 * La barre du haut du back-office : le chemin et le comptoir (18 déc. 2026 ; canevas « Le site au propre », page
 * « Le back-office », planches « La barre du haut 6 »).
 *
 * À gauche, le logo au-dessus de la colonne du menu ; un filet tombé sur le bord du menu ; puis l'endroit où l'on est,
 * à l'aplomb du titre de la page (« Livres › Le Maître et Marguerite »). À droite, une seule recherche (les livres, les
 * auteurs, les commandes ; pour la rédaction, ses articles, ses événements, ses pages), où mène la touche « / » ; ce
 * qui attend (« 3 commandes à préparer », ou les brouillons de la rédaction), qui mène au tableau de bord ; le prénom.
 *
 * La même barre sur le site (barre.css), où « Back-office » et « Modifier ce livre » (cette page, cet article…)
 * prennent la place du chemin. Au téléphone, WordPress ne montre que le logo et ce qu'on ajoute exprès.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le libellé d'une entrée du menu, sans la pastille qui compte (« Commandes <span class="awaiting-mod">3</span> »).
 *
 * @param string $libelle Le libellé du menu.
 */
function er_barre_libelle( $libelle ) {
	$libelle = preg_replace( '/<span\b.*$/s', '', (string) $libelle );
	return trim( html_entity_decode( wp_strip_all_tags( $libelle ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * L'adresse d'une entrée du menu, comme WordPress la calcule pour le menu : un fichier (« edit.php?post_type=product »)
 * tel quel ; une page d'extension sous un fichier, « fichier&page=… » ; sinon « admin.php?page=… ».
 *
 * @param string $slug   L'entrée.
 * @param string $parent L'entrée du menu dont elle dépend.
 */
function er_barre_adresse( $slug, $parent = '' ) {
	$slug   = str_replace( '&amp;', '&', (string) $slug );
	$parent = str_replace( '&amp;', '&', (string) $parent );
	if ( false !== strpos( $slug, '.php' ) ) {
		return admin_url( $slug );
	}
	if ( false !== strpos( $parent, '.php' ) && 0 !== strpos( $parent, 'admin.php' ) ) {
		return admin_url( add_query_arg( 'page', $slug, $parent ) );
	}
	return admin_url( 'admin.php?page=' . $slug );
}

/**
 * Les étapes du chemin, de l'entrée du menu à ce qu'on modifie : l'entrée (« Livres ») ; l'entrée du sous-menu quand
 * ce n'est pas la première (« Auteurs », « Ajouter un livre ») ; ce qu'on modifie (le titre d'un livre, « Commande
 * n° 1042 », le nom d'un auteur).
 *
 * @param array  $menu       Le menu ($menu).
 * @param array  $sous_menus Les sous-menus ($submenu).
 * @param string $parent     L'entrée du menu ($parent_file).
 * @param string $sous       L'entrée du sous-menu ($submenu_file, ou la page d'extension).
 * @param array  $objet      Ce qu'on modifie : array( libellé, « livre » ou '' ), ou array().
 * @return array[] Des array( 'libelle' => …, 'adresse' => …, 'livre' => bool ).
 */
function er_barre_etapes( $menu, $sous_menus, $parent, $sous, $objet = array() ) {
	$haut = null;
	foreach ( (array) $menu as $entree ) {
		if ( isset( $entree[2] ) && (string) $entree[2] === (string) $parent ) {
			$haut = $entree;
			break;
		}
	}
	if ( ! $haut ) {
		return array();
	}
	$liste  = array_values( (array) ( $sous_menus[ $parent ] ?? array() ) );
	$etapes = array(
		array(
			'libelle' => er_barre_libelle( $haut[0] ),
			'adresse' => $liste ? er_barre_adresse( $liste[0][2], $parent ) : er_barre_adresse( $parent ),
			'livre'   => false,
		),
	);
	foreach ( $liste as $i => $entree ) {
		if ( $i > 0 && '' !== (string) $sous && isset( $entree[2] ) && (string) $entree[2] === (string) $sous ) {
			$etapes[] = array(
				'libelle' => er_barre_libelle( $entree[0] ),
				'adresse' => er_barre_adresse( $entree[2], $parent ),
				'livre'   => false,
			);
			break;
		}
	}
	if ( $objet && '' !== (string) $objet[0] ) {
		$etapes[] = array(
			'libelle' => (string) $objet[0],
			'adresse' => '',
			'livre'   => 'livre' === ( $objet[1] ?? '' ),
		);
	}
	return array_values(
		array_filter(
			$etapes,
			function ( $etape ) {
				return '' !== $etape['libelle'];
			}
		)
	);
}

/**
 * Le nom d'un article qu'on modifie : son titre (« livre » pour un livre), ou le numéro d'une commande.
 *
 * @param int $id L'article.
 */
function er_barre_objet_article( $id ) {
	$article = $id ? get_post( $id ) : null;
	if ( ! $article ) {
		return array();
	}
	if ( 'shop_order' === $article->post_type ) {
		return er_barre_objet_commande( $id );
	}
	$titre = trim( html_entity_decode( (string) $article->post_title, ENT_QUOTES, 'UTF-8' ) );
	return array( '' !== $titre ? $titre : __( '(sans titre)', 'er-librairie' ), 'product' === $article->post_type ? 'livre' : '' );
}

/**
 * Le nom d'une commande : « Commande n° 1042 ».
 *
 * @param int $id La commande.
 */
function er_barre_objet_commande( $id ) {
	$commande = function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : null;
	if ( ! $commande ) {
		return array();
	}
	/* translators: %s : le numéro de la commande. */
	return array( sprintf( __( 'Commande n° %s', 'er-librairie' ), $commande->get_order_number() ), '' );
}

/**
 * Ce qu'on modifie sur la page en cours, d'après son adresse (lecture seule : rien n'est enregistré).
 */
function er_barre_objet() {
	global $pagenow, $plugin_page;
	// phpcs:disable WordPress.Security.NonceVerification -- On lit l'adresse pour nommer la page, sans rien changer.
	if ( 'post.php' === $pagenow && isset( $_GET['post'] ) ) {
		return er_barre_objet_article( absint( $_GET['post'] ) );
	}
	if ( 'er-fiche' === $plugin_page && ! empty( $_GET['livre'] ) ) {
		return er_barre_objet_article( absint( $_GET['livre'] ) );
	}
	if ( 'wc-orders' === $plugin_page && isset( $_GET['action'] ) ) {
		$action = sanitize_key( wp_unslash( $_GET['action'] ) );
		if ( 'edit' === $action && ! empty( $_GET['id'] ) ) {
			return er_barre_objet_commande( absint( $_GET['id'] ) );
		}
		if ( 'new' === $action ) {
			return array( __( 'Nouvelle commande', 'er-librairie' ), '' );
		}
	}
	if ( 'term.php' === $pagenow && ! empty( $_GET['tag_ID'] ) && ! empty( $_GET['taxonomy'] ) ) {
		$terme = get_term( absint( $_GET['tag_ID'] ), sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) );
		return ( $terme && ! is_wp_error( $terme ) ) ? array( html_entity_decode( $terme->name, ENT_QUOTES, 'UTF-8' ), '' ) : array();
	}
	if ( 'user-edit.php' === $pagenow && ! empty( $_GET['user_id'] ) ) {
		$personne = get_userdata( absint( $_GET['user_id'] ) );
		return $personne ? array( $personne->display_name, '' ) : array();
	}
	// phpcs:enable
	return array();
}

/**
 * L'entrée du menu où l'on est ($parent_file). Une page sans parent (la fiche du livre) la perd en route : elle la
 * donne par le filtre « er_parent_ici » (fiche-admin.php).
 *
 * @return string
 */
function er_bo_parent_ici() {
	global $parent_file;
	return (string) apply_filters( 'er_parent_ici', (string) $parent_file );
}

/**
 * Le chemin de la page en cours. Le menu est déjà calculé quand la barre s'écrit (menu-header.php passe avant).
 */
function er_barre_chemin() {
	global $menu, $submenu, $submenu_file, $plugin_page;
	$sous   = $submenu_file ? $submenu_file : (string) $plugin_page;
	$etapes = er_barre_etapes( $menu, $submenu, er_bo_parent_ici(), (string) $sous, er_barre_objet() );
	if ( ! $etapes && function_exists( 'get_admin_page_title' ) ) {
		$titre = er_barre_libelle( get_admin_page_title() );
		if ( '' !== $titre ) {
			$etapes = array(
				array(
					'libelle' => $titre,
					'adresse' => '',
					'livre'   => false,
				),
			);
		}
	}
	// Le menu par espaces : l'espace en tête du chemin (« La boutique › Livres »).
	if ( $etapes && function_exists( 'er_nav_donnees' ) ) {
		$etapes = er_nav_chemin( $etapes, er_nav_donnees() );
	}
	// Une page hors du menu (une conversation de l'assistant) dit elle-même son chemin.
	return apply_filters( 'er_barre_chemin', $etapes );
}

/**
 * Le chemin écrit : des liens, sauf la dernière étape, à l'encre ; un titre de livre en Inter moyen.
 *
 * @param array[] $etapes Les étapes.
 */
function er_barre_chemin_html( $etapes ) {
	$morceaux = array();
	$dernier  = count( $etapes ) - 1;
	foreach ( $etapes as $i => $etape ) {
		$classe = 'er-chemin-etape' . ( $etape['livre'] ? ' est-livre' : '' ) . ( empty( $etape['espace'] ) ? '' : ' er-chemin-espace' );
		if ( $i === $dernier || '' === $etape['adresse'] ) {
			$morceaux[] = '<span class="' . $classe . ( $i === $dernier ? ' er-chemin-ici' : '' ) . '">' . esc_html( $etape['libelle'] ) . '</span>';
		} else {
			$morceaux[] = '<a class="' . $classe . '" href="' . esc_url( $etape['adresse'] ) . '">' . esc_html( $etape['libelle'] ) . '</a>';
		}
	}
	return '<span class="er-chemin">' . implode( '<span class="er-chemin-sep" aria-hidden="true">›</span>', $morceaux ) . '</span>';
}

/**
 * Ce qui attend : les commandes à préparer pour la librairie, les brouillons pour la rédaction.
 *
 * @return array array( libellé, adresse ), ou array() s'il n'y a rien.
 */
function er_barre_attente() {
	$tableau = admin_url( 'admin.php?page=er-tableau' );
	if ( current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_orders_count' ) ) {
		$n = (int) wc_orders_count( 'processing' );
		/* translators: %s : le nombre de commandes. */
		return $n ? array( sprintf( _n( '%s commande à préparer', '%s commandes à préparer', $n, 'er-librairie' ), number_format_i18n( $n ) ), $tableau ) : array();
	}
	if ( current_user_can( 'edit_posts' ) ) {
		$n = 0;
		foreach ( er_barre_types_redaction() as $type ) {
			$compte = wp_count_posts( $type );
			$n     += (int) ( $compte->draft ?? 0 );
		}
		/* translators: %s : le nombre de brouillons. */
		return $n ? array( sprintf( _n( '%s brouillon', '%s brouillons', $n, 'er-librairie' ), number_format_i18n( $n ) ), $tableau ) : array();
	}
	return array();
}

/**
 * Ce que la rédaction écrit : le journal, les événements, les expositions, les pages.
 */
function er_barre_types_redaction() {
	return array_values( array_filter( array( 'post', 'er_evenement', 'er_exposition', 'page' ), 'post_type_exists' ) );
}

/**
 * À droite, après la recherche : ce qui attend. Les entrées de droite s'écrivent de gauche à droite dans l'ordre où
 * elles sont ajoutées ; WordPress 7.2 ajoute le prénom plus tard (rang 9991), qui reste donc au bout.
 *
 * @param WP_Admin_Bar $barre La barre.
 */
function er_barre_ajouter_attente( $barre ) {
	$attente = er_barre_attente();
	if ( $attente ) {
		$barre->add_node(
			array(
				'id'     => 'er-attente',
				'parent' => 'top-secondary',
				'title'  => '<span class="er-attente-point" aria-hidden="true"></span>' . esc_html( $attente[0] ),
				'href'   => $attente[1],
			)
		);
	}
}

/**
 * Sur le site, ce qu'on modifie de la page où l'on est : un livre (sa fiche), un article, une page, un événement, la
 * fiche d'une personne, un rayon ; pour l'accueil et les pages faites d'un gabarit, ce gabarit dans l'éditeur du site
 * (pour qui peut le changer). WordPress a déjà calculé les adresses (ses entrées « edit », rang 80, et
 * « site-editor », rang 40) : on en reprend l'adresse, avec un libellé qui dit quoi.
 *
 * @param WP_Admin_Bar $barre La barre.
 * @return array array( libellé, adresse ), ou array().
 */
function er_barre_modifier( $barre ) {
	$wp      = $barre->get_node( 'edit' );
	$gabarit = $barre->get_node( 'site-editor' );
	$objet   = get_queried_object();
	if ( is_front_page() && $gabarit && ! empty( $gabarit->href ) ) {
		return array( __( 'Modifier la page', 'er-librairie' ), $gabarit->href );
	}
	if ( $wp && ! empty( $wp->href ) ) {
		$libelles = array(
			'product'       => __( 'Modifier ce livre', 'er-librairie' ),
			'post'          => __( 'Modifier cet article', 'er-librairie' ),
			'page'          => __( 'Modifier cette page', 'er-librairie' ),
			'er_evenement'  => __( 'Modifier cet événement', 'er-librairie' ),
			'er_exposition' => __( 'Modifier cette exposition', 'er-librairie' ),
			'auteur'        => __( 'Modifier cette fiche', 'er-librairie' ),
			'product_cat'   => __( 'Modifier ce rayon', 'er-librairie' ),
		);
		$cle      = '';
		if ( $objet instanceof WP_Post ) {
			$cle = $objet->post_type;
		} elseif ( $objet instanceof WP_Term ) {
			$cle = $objet->taxonomy;
		}
		$libelle = $libelles[ $cle ] ?? wp_strip_all_tags( (string) $wp->title );
		return array( '' !== trim( $libelle ) ? $libelle : __( 'Modifier', 'er-librairie' ), $wp->href );
	}
	if ( $gabarit && ! empty( $gabarit->href ) ) {
		return array( __( 'Modifier la page', 'er-librairie' ), $gabarit->href );
	}
	return array();
}

// Les morceaux de la barre. Dans le back-office : le chemin ; sur le site : « Back-office » et « Modifier ce livre ».
// Partout : la recherche et ce qui attend. Ils s'ajoutent avant le prénom (rang 9991 dans WordPress 7.2).
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		if ( ! is_user_logged_in() ) {
			return;
		}
		if ( is_admin() ) {
			$etapes = er_barre_chemin();
			if ( $etapes ) {
				$barre->add_node(
					array(
						'id'    => 'er-chemin',
						'title' => er_barre_chemin_html( $etapes ),
					)
				);
			}
		} elseif ( current_user_can( 'read' ) ) {
			$modifier = er_barre_modifier( $barre );
			$titre    = '<span class="er-chemin"><a class="er-chemin-etape er-site-loin" href="' . esc_url( admin_url( 'admin.php?page=er-accueil' ) ) . '">'
				. esc_html__( 'Back-office', 'er-librairie' ) . '</a>';
			if ( $modifier ) {
				$titre .= '<span class="er-chemin-sep er-site-loin" aria-hidden="true">·</span><a class="er-chemin-etape er-chemin-action" href="' . esc_url( $modifier[1] ) . '">'
					. esc_html( $modifier[0] ) . '</a>';
			}
			$barre->add_node(
				array(
					'id'    => 'er-site',
					'title' => $titre . '</span>',
				)
			);
		}

		$livres    = current_user_can( 'edit_products' );
		$commandes = current_user_can( 'edit_shop_orders' );
		if ( ! $livres && ! $commandes && ! current_user_can( 'edit_posts' ) ) {
			er_barre_ajouter_attente( $barre );
			return;
		}
		// Sur l'accueil, la grande recherche remplace celle de la barre.
		if ( is_admin() && function_exists( 'er_accueil_ici' ) && er_accueil_ici() ) {
			er_barre_ajouter_attente( $barre );
			return;
		}
		if ( $livres ) {
			$invite = $commandes ? __( 'Chercher un livre, un auteur, une commande', 'er-librairie' ) : __( 'Chercher un livre, un auteur', 'er-librairie' );
		} else {
			$invite = __( 'Chercher un article, un événement, une page', 'er-librairie' );
		}
		// La recherche de BerdIAev (André, 19 déc. 2026) : dans le back-office comme sur le site, la première ligne des
		// résultats lui pose la question. Dans le back-office, assistant.js la reçoit ; sur le site, la barre ouvre la
		// conversation dans le back-office (back-office-barre.js).
		$ia         = function_exists( 'er_ia_peut' ) && er_ia_peut();
		$demander   = $ia ? ' data-demander' : '';
		$etiquette  = $ia
			/* translators: %s : « Chercher un livre, un auteur ». */
			? sprintf( __( '%s, ou demander à BerdIAev', 'er-librairie' ), $invite )
			: $invite;
		$formulaire = '<form class="er-chercher" role="search" method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '"' . $demander . '>'
			. ( $livres ? '<input type="hidden" name="post_type" value="product">' : '' )
			. '<input id="er-chercher-champ" class="er-chercher-champ" type="text" name="s" autocomplete="off" spellcheck="false"'
			. ' placeholder="' . esc_attr( $ia ? __( 'Chercher ou demander à BerdIAev', 'er-librairie' ) : $invite ) . '" aria-label="' . esc_attr( $etiquette ) . '" role="combobox"'
			. ' aria-autocomplete="list" aria-expanded="false" aria-controls="er-chercher-resultats">'
			. '<kbd class="er-chercher-touche" aria-hidden="true">/</kbd>'
			. '<div id="er-chercher-resultats" class="er-chercher-resultats" role="listbox" hidden></div>'
			. '</form>';
		$barre->add_node(
			array(
				'id'     => 'er-chercher',
				'parent' => 'top-secondary',
				'title'  => $formulaire,
				'meta'   => array( 'tabindex' => -1 ),
			)
		);
		er_barre_ajouter_attente( $barre );
	},
	1002
);

/**
 * Le script de la barre (la recherche ; le menu au téléphone dans le back-office), dans le back-office et sur le site.
 */
function er_barre_script() {
	if ( ! is_admin_bar_showing() || ! is_user_logged_in() ) {
		return;
	}
	wp_enqueue_script( 'er-barre', plugins_url( 'assets/js/back-office-barre.js', dirname( __DIR__ ) ), array(), er_bo_version( 'assets/js/back-office-barre.js' ), true );
	$livres = current_user_can( 'edit_products' );
	wp_localize_script(
		'er-barre',
		'erBarre',
		array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'jeton' => wp_create_nonce( 'er_barre' ),
			/* translators: %s : ce qui a été tapé. */
			'rien'  => __( 'Rien pour « %s ».', 'er-librairie' ),
			'tout'  => $livres
				/* translators: %s : ce qui a été tapé. */
				? __( 'Tous les livres pour « %s » · Entrée', 'er-librairie' )
				/* translators: %s : ce qui a été tapé. */
				: __( 'Tous les articles pour « %s » · Entrée', 'er-librairie' ),
			// L'assistant, dans le back-office : la première ligne des résultats lui pose la question.
			/* translators: %s : ce qui a été tapé. */
			'demander'     => __( 'Demander à BerdIAev : « %s »', 'er-librairie' ),
			'demanderSous' => __( 'Il cherche dans le back-office et sur le web, et te répond.', 'er-librairie' ),
			'entree'       => __( 'Entrée', 'er-librairie' ),
			// Sur le site, la barre commence elle-même la conversation, avec la page où l'on est, puis l'ouvre dans
			// le back-office (assistant.js n'est chargé que là).
			'ia'           => ! is_admin() && function_exists( 'er_ia_peut' ) && er_ia_peut() ? er_barre_ia_site() : null,
		)
	);
}

/**
 * Ce qu'il faut à la barre du site pour demander à BerdIAev : l'adresse de l'API, le jeton, la page des
 * conversations, et la page où l'on est.
 *
 * @return array
 */
function er_barre_ia_site() {
	$uri   = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$titre = wp_strip_all_tags( wp_get_document_title() );
	return array(
		'rest'   => esc_url_raw( rest_url( 'er/v1/assistant/' ) ),
		'jeton'  => wp_create_nonce( 'wp_rest' ),
		'page'   => admin_url( 'admin.php?page=er-assistant' ),
		'ici'    => array(
			/* translators: %s : le titre de la page du site. */
			'chemin'  => sprintf( __( 'Le site › %s', 'er-librairie' ), $titre ),
			'adresse' => home_url( $uri ),
			'espace'  => 'site',
		),
		'erreur' => __( 'BerdIAev n’a pas pu commencer la conversation.', 'er-librairie' ),
	);
}
add_action( 'admin_enqueue_scripts', 'er_barre_script' );
add_action( 'wp_enqueue_scripts', 'er_barre_script' );

/**
 * Les livres qu'une recherche trouve : par le titre, par l'ISBN, par le nom d'un auteur ; cinq au plus.
 *
 * @param string $q       Ce qui a été tapé.
 * @param int[]  $auteurs Les auteurs trouvés.
 * @return int[]
 */
function er_barre_livres( $q, $auteurs ) {
	$base = array(
		'post_type'      => 'product',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page' => 5,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'lang'           => '',
	);
	$ids    = array();
	$isbn   = preg_replace( '/[^0-9Xx]/', '', $q );
	$chiffr = strlen( preg_replace( '/\D/', '', $q ) );
	if ( $chiffr >= 4 && strlen( $isbn ) >= 4 ) {
		$ids = get_posts(
			$base + array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'OR',
					array(
						'key'     => '_global_unique_id',
						'value'   => $isbn,
						'compare' => 'LIKE',
					),
					array(
						'key'     => '_sku',
						'value'   => $isbn,
						'compare' => 'LIKE',
					),
				),
			)
		);
	}
	$ids = array_merge(
		$ids,
		get_posts(
			$base + array(
				's'              => $q,
				'search_columns' => array( 'post_title' ),
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		)
	);
	if ( $auteurs && count( array_unique( $ids ) ) < 5 ) {
		$ids = array_merge(
			$ids,
			get_posts(
				$base + array(
					'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'taxonomy' => 'auteur',
							'terms'    => $auteurs,
						),
					),
					'orderby'   => 'date',
					'order'     => 'DESC',
				)
			)
		);
	}
	return array_slice( array_values( array_unique( array_map( 'intval', $ids ) ) ), 0, 5 );
}

/**
 * Une ligne de résultat pour un livre : le titre, puis les auteurs, le prix, le stock (et l'état s'il n'est pas en
 * ligne).
 *
 * @param int $id Le livre.
 */
function er_barre_ligne_livre( $id ) {
	$produit = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
	$adresse = get_edit_post_link( $id, 'raw' );
	if ( ! $produit || ! $adresse ) {
		return null;
	}
	$noms   = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
	$prix   = '' !== (string) $produit->get_price() ? html_entity_decode( wp_strip_all_tags( wc_price( $produit->get_price() ) ), ENT_QUOTES, 'UTF-8' ) : '';
	$etat   = get_post_status( $id );
	$statut = 'publish' !== $etat && get_post_status_object( $etat ) ? get_post_status_object( $etat )->label : '';
	return array(
		'titre'   => html_entity_decode( get_post_field( 'post_title', $id ), ENT_QUOTES, 'UTF-8' ),
		'sous'    => implode(
			' · ',
			array_filter(
				array(
					is_array( $noms ) ? implode( ', ', $noms ) : '',
					$prix,
					$produit->is_in_stock() ? __( 'En stock', 'er-librairie' ) : __( 'Épuisé pour l’instant', 'er-librairie' ),
					$statut,
				)
			)
		),
		'id'      => (int) $id,
		'adresse' => $adresse,
		'livre'   => true,
		'image'   => (string) get_the_post_thumbnail_url( $id, 'thumbnail' ),
	);
}

/**
 * Les commandes qu'une recherche trouve : par le numéro, le nom, l'adresse e-mail ; quatre au plus, les plus récentes.
 *
 * @param string $q Ce qui a été tapé.
 */
function er_barre_commandes( $q ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return array();
	}
	$exacte = array();
	if ( ctype_digit( $q ) ) {
		$commande = wc_get_order( (int) $q );
		if ( $commande && 'shop_order' === $commande->get_type() ) {
			$exacte[] = $commande->get_id();
		}
	}
	$autres = function_exists( 'wc_order_search' ) ? array_map( 'intval', (array) wc_order_search( $q ) ) : array();
	rsort( $autres );
	$lignes = array();
	foreach ( array_slice( array_values( array_unique( array_merge( $exacte, $autres ) ) ), 0, 4 ) as $id ) {
		$commande = wc_get_order( $id );
		if ( ! $commande || 'shop_order' !== $commande->get_type() ) {
			continue;
		}
		$nom    = trim( $commande->get_formatted_billing_full_name() );
		$nom    = '' !== $nom ? $nom : $commande->get_billing_email();
		$titres = array();
		foreach ( $commande->get_items() as $article ) {
			$titres[] = $article->get_name();
		}
		$quoi = $titres ? $titres[0] . ( count( $titres ) > 1 ? ' + ' . ( count( $titres ) - 1 ) : '' ) : '';
		/* translators: 1 : le numéro de la commande ; 2 : le nom du client. */
		$titre    = sprintf( __( 'n° %1$s · %2$s', 'er-librairie' ), $commande->get_order_number(), $nom );
		$lignes[] = array(
			'id'      => (int) $commande->get_id(),
			'titre'   => $titre,
			'sous'    => implode( ', ', array_filter( array( $quoi, wc_get_order_status_name( $commande->get_status() ) ) ) ),
			'adresse' => $commande->get_edit_order_url(),
			'livre'   => false,
		);
	}
	return $lignes;
}

/**
 * Ce qu'une recherche trouve, par groupes, parmi ce que la personne a le droit de modifier : les livres, les auteurs,
 * les commandes, les articles (la barre, et l'assistant, qui s'en sert aussi).
 *
 * @param string $q Ce qui a été tapé (deux caractères au moins).
 * @return array[] Les groupes : titre, items (id, titre, sous, adresse, livre, image).
 */
function er_barre_groupes( $q ) {
	$groupes = array();

	if ( current_user_can( 'edit_products' ) ) {
		$termes  = get_terms(
			array(
				'taxonomy'   => 'auteur',
				'name__like' => $q,
				'number'     => 5,
				'hide_empty' => false,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'lang'       => '',
			)
		);
		$termes  = is_array( $termes ) ? $termes : array();
		$lignes  = array_values( array_filter( array_map( 'er_barre_ligne_livre', er_barre_livres( $q, wp_list_pluck( $termes, 'term_id' ) ) ) ) );
		$auteurs = array();
		foreach ( array_slice( $termes, 0, 3 ) as $terme ) {
			$requete   = new WP_Query(
				array(
					'post_type'      => 'product',
					'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'lang'           => '',
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'taxonomy' => 'auteur',
							'terms'    => array( $terme->term_id ),
						),
					),
				)
			);
			$n         = (int) $requete->found_posts;
			// Ses livres ; s'il n'en a aucun à la librairie (l'auteur d'un article, d'une conférence), sa fiche.
			$fiche     = get_edit_term_link( $terme, 'auteur' );
			$auteurs[] = array(
				'id'      => (int) $terme->term_id,
				'titre'   => html_entity_decode( $terme->name, ENT_QUOTES, 'UTF-8' ),
				/* translators: %s : le nombre de livres. */
				'sous'    => $n ? sprintf( _n( '%s livre', '%s livres', $n, 'er-librairie' ), number_format_i18n( $n ) ) : __( 'Aucun livre à la librairie', 'er-librairie' ),
				'adresse' => $n || ! $fiche ? admin_url( 'edit.php?post_type=product&taxonomy=auteur&term=' . rawurlencode( $terme->slug ) ) : $fiche,
				'livre'   => false,
			);
		}
		if ( $lignes ) {
			$groupes[] = array(
				'titre' => __( 'Livres', 'er-librairie' ),
				'items' => $lignes,
			);
		}
		if ( $auteurs ) {
			$groupes[] = array(
				'titre' => __( 'Auteurs', 'er-librairie' ),
				'items' => $auteurs,
			);
		}
	}

	if ( current_user_can( 'edit_shop_orders' ) ) {
		$commandes = er_barre_commandes( $q );
		if ( $commandes ) {
			$groupes[] = array(
				'titre' => __( 'Commandes', 'er-librairie' ),
				'items' => $commandes,
			);
		}
	}

	if ( current_user_can( 'edit_posts' ) && er_barre_types_redaction() ) {
		$lignes = array();
		$ids    = get_posts(
			array(
				'post_type'      => er_barre_types_redaction(),
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				's'              => $q,
				'search_columns' => array( 'post_title' ),
				'posts_per_page' => 5,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'lang'           => '',
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		foreach ( $ids as $id ) {
			$adresse = get_edit_post_link( $id, 'raw' );
			if ( ! $adresse ) {
				continue;
			}
			$type     = get_post_type_object( get_post_type( $id ) );
			$etat     = get_post_status( $id );
			$statut   = 'publish' !== $etat && get_post_status_object( $etat ) ? get_post_status_object( $etat )->label : '';
			$lignes[] = array(
				'id'      => (int) $id,
				'titre'   => html_entity_decode( get_post_field( 'post_title', $id ), ENT_QUOTES, 'UTF-8' ),
				'sous'    => implode( ' · ', array_filter( array( $type ? $type->labels->singular_name : '', $statut ) ) ),
				'adresse' => $adresse,
				'livre'   => false,
			);
		}
		if ( $lignes ) {
			$groupes[] = array(
				'titre' => __( 'Journal, événements, pages', 'er-librairie' ),
				'items' => $lignes,
			);
		}
	}

	return $groupes;
}

// La recherche de la barre : ce que la personne a le droit de modifier, par groupes.
add_action(
	'wp_ajax_er_barre_chercher',
	function () {
		check_ajax_referer( 'er_barre', 'jeton' );
		$q = isset( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : '';
		$donnees = array( 'groupes' => mb_strlen( $q ) < 2 ? array() : er_barre_groupes( $q ) );
		// Un ISBN qui n'est pas à la librairie : la barre propose de l'ajouter (ajout.php, C).
		$ajout = function_exists( 'er_ajout_pour_barre' ) ? er_ajout_pour_barre( $q ) : null;
		if ( $ajout ) {
			$donnees['ajout'] = $ajout;
		}
		wp_send_json_success( $donnees );
	}
);
