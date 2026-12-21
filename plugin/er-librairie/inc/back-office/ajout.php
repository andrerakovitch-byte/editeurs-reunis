<?php
/**
 * « Ajouter un produit » (21 déc. 2026 ; Figma, page « Boutique — ajouter un produit », A, C et D retenues par André) :
 * avant la fiche, un pré-module. On tape un ISBN ou un titre (au téléphone, on scanne le code-barres) ; ce qui est déjà
 * à la librairie s'affiche, avec « + exemplaires » ; puis on laisse faire BerdIAev (il fait la fiche, qu'on relit en
 * grand) ou on remplit soi-même (la fiche, avec l'ISBN ou le titre et les exemplaires déjà dedans).
 *
 * A : une fenêtre par-dessus la page, partout où l'on ajoute un livre (le bouton de la boutique, l'accueil, le « + »
 * du rail) ; C : dans la recherche de la barre, un ISBN valable qui n'est pas à la librairie propose de l'ajouter ;
 * D : au téléphone, la même fenêtre en plein écran, l'appareil photo ouvert sur le code-barres (BarcodeDetector, ou
 * ZXing là où il manque : l'iPhone ; assets/zxing).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Un ISBN tapé ou lu (tirets, espaces, ISBN à 10 chiffres), en ISBN à 13 chiffres ; '' s'il ne tombe pas juste.
 *
 * @param string $texte Ce qui a été tapé ou lu.
 * @return string
 */
function er_ajout_isbn( $texte ) {
	$brut = strtoupper( preg_replace( '/[\s\-‐‑–]/u', '', (string) $texte ) );
	if ( preg_match( '/^97[89]\d{10}$/', $brut ) ) {
		$somme = 0;
		for ( $i = 0; $i < 12; $i++ ) {
			$somme += (int) $brut[ $i ] * ( $i % 2 ? 3 : 1 );
		}
		return ( 10 - $somme % 10 ) % 10 === (int) $brut[12] ? $brut : '';
	}
	if ( preg_match( '/^\d{9}[\dX]$/', $brut ) ) {
		$somme = 0;
		for ( $i = 0; $i < 10; $i++ ) {
			$somme += ( 'X' === $brut[ $i ] ? 10 : (int) $brut[ $i ] ) * ( 10 - $i );
		}
		if ( 0 !== $somme % 11 ) {
			return '';
		}
		$debut = '978' . substr( $brut, 0, 9 );
		$somme = 0;
		for ( $i = 0; $i < 12; $i++ ) {
			$somme += (int) $debut[ $i ] * ( $i % 2 ? 3 : 1 );
		}
		return $debut . ( ( 10 - $somme % 10 ) % 10 );
	}
	return '';
}

/**
 * L'ISBN à 10 chiffres d'un ISBN 978 (les fiches anciennes l'ont parfois gardé) ; '' sinon.
 *
 * @param string $isbn Un ISBN à 13 chiffres.
 * @return string
 */
function er_ajout_isbn10( $isbn ) {
	if ( ! preg_match( '/^978(\d{9})\d$/', (string) $isbn, $m ) ) {
		return '';
	}
	$somme = 0;
	for ( $i = 0; $i < 9; $i++ ) {
		$somme += (int) $m[1][ $i ] * ( 10 - $i );
	}
	$cle = ( 11 - $somme % 11 ) % 11;
	return $m[1] . ( 10 === $cle ? 'X' : (string) $cle );
}

/**
 * Ce qui a été tapé a-t-il l'air d'un ISBN (10 ou 13 chiffres) ?
 *
 * @param string $texte Ce qui a été tapé.
 * @return bool
 */
function er_ajout_air_isbn( $texte ) {
	return 1 === preg_match( '/^(\d{9}[\dX]|\d{13})$/', strtoupper( preg_replace( '/[\s\-‐‑–]/u', '', (string) $texte ) ) );
}

/**
 * Un livre de la librairie, pour la liste « déjà à la librairie ».
 *
 * @param int $id Le livre.
 * @return array|null
 */
function er_ajout_livre( $id ) {
	$produit = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
	if ( ! $produit || ! current_user_can( 'edit_product', $id ) ) {
		return null;
	}
	$noms = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
	return array(
		'id'      => (int) $id,
		'titre'   => html_entity_decode( $produit->get_name(), ENT_QUOTES, 'UTF-8' ),
		'auteurs' => is_array( $noms ) ? implode( ', ', $noms ) : '',
		'stock'   => $produit->managing_stock() ? (int) $produit->get_stock_quantity() : null,
		'image'   => (string) get_the_post_thumbnail_url( $id, 'thumbnail' ),
		'adresse' => function_exists( 'er_fiche_adresse' ) ? er_fiche_adresse( $id ) : (string) get_edit_post_link( $id, 'raw' ),
		'statut'  => 'publish' === $produit->get_status() ? '' : (string) ( get_post_status_object( $produit->get_status() )->label ?? '' ),
	);
}

/**
 * Ce que la librairie a déjà pour ce qui a été tapé : par l'ISBN exact, sinon par le titre et l'auteur.
 *
 * @param string $q Ce qui a été tapé.
 * @return array isbn (à 13 chiffres, ou ''), faux (un ISBN qui ne tombe pas juste), livres.
 */
function er_ajout_trouver( $q ) {
	$q     = trim( (string) $q );
	$isbn  = er_ajout_isbn( $q );
	$faux  = '' === $isbn && er_ajout_air_isbn( $q );
	$ids   = array();
	$base  = array(
		'post_type'      => 'product',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page' => 6,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'lang'           => '',
	);
	if ( '' !== $isbn ) {
		$valeurs = array_values( array_filter( array_unique( array( $isbn, er_ajout_isbn10( $isbn ), strtoupper( preg_replace( '/[\s\-]/', '', $q ) ) ) ) ) );
		$ids     = get_posts(
			$base + array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'OR',
					array(
						'key'     => '_global_unique_id',
						'value'   => $valeurs,
						'compare' => 'IN',
					),
					array(
						'key'     => 'er_isbn',
						'value'   => $valeurs,
						'compare' => 'IN',
					),
					array(
						'key'     => '_sku',
						'value'   => $valeurs,
						'compare' => 'IN',
					),
				),
			)
		);
	} elseif ( ! $faux && mb_strlen( $q ) >= 2 && function_exists( 'er_barre_livres' ) ) {
		$termes = get_terms(
			array(
				'taxonomy'   => 'auteur',
				'name__like' => $q,
				'number'     => 5,
				'hide_empty' => false,
				'lang'       => '',
			)
		);
		$ids    = er_barre_livres( $q, is_array( $termes ) ? wp_list_pluck( $termes, 'term_id' ) : array() );
		// Plusieurs mots (« markowicz an II ») : chacun doit se trouver dans le titre ou chez l'auteur.
		$mots = array_filter( preg_split( '/\s+/u', mb_strtolower( $q ) ), fn( $m ) => mb_strlen( $m ) >= 2 );
		if ( count( $mots ) > 1 ) {
			$ids = array_merge( $ids, er_ajout_par_mots( $mots, $base ) );
		}
	}
	$livres = array_values( array_filter( array_map( 'er_ajout_livre', array_slice( array_values( array_unique( array_map( 'intval', $ids ) ) ), 0, 6 ) ) ) );
	return array(
		'isbn'   => $isbn,
		'faux'   => $faux,
		'livres' => $livres,
	);
}

/**
 * Pour la recherche de la barre (C) : un ISBN tapé, valable ou non, et s'il est déjà à la librairie ; null si ce n'est
 * pas un ISBN, ou pour qui n'ajoute pas de livres.
 *
 * @param string $q Ce qui a été tapé.
 * @return array|null isbn, faux, existe.
 */
function er_ajout_pour_barre( $q ) {
	if ( ! current_user_can( 'edit_products' ) || ! er_ajout_air_isbn( $q ) ) {
		return null;
	}
	$t = er_ajout_trouver( $q );
	return array(
		'isbn'   => $t['isbn'],
		'faux'   => $t['faux'],
		'existe' => (bool) $t['livres'],
	);
}

/**
 * Les livres dont le titre et les auteurs, ensemble, contiennent tous ces mots.
 *
 * @param string[] $mots Les mots, en minuscules.
 * @param array    $base La requête de base.
 * @return int[]
 */
function er_ajout_par_mots( $mots, $base ) {
	$plus_long = array_reduce( $mots, fn( $a, $m ) => mb_strlen( $m ) > mb_strlen( $a ) ? $m : $a, '' );
	$candidats = get_posts(
		array_merge(
			$base,
			array(
				's'              => $plus_long,
				'posts_per_page' => 40,
			)
		)
	);
	$termes    = get_terms(
		array(
			'taxonomy'   => 'auteur',
			'name__like' => $plus_long,
			'number'     => 5,
			'hide_empty' => false,
			'lang'       => '',
			'fields'     => 'ids',
		)
	);
	if ( is_array( $termes ) && $termes ) {
		$candidats = array_merge(
			$candidats,
			get_posts(
				array_merge(
					$base,
					array(
						'posts_per_page' => 40,
						'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
							array(
								'taxonomy' => 'auteur',
								'terms'    => $termes,
							),
						),
					)
				)
			)
		);
	}
	$garde = array();
	foreach ( array_unique( array_map( 'intval', $candidats ) ) as $id ) {
		$noms  = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
		$texte = mb_strtolower( get_the_title( $id ) . ' ' . ( is_array( $noms ) ? implode( ' ', $noms ) : '' ) );
		if ( count( array_filter( $mots, fn( $m ) => false !== mb_strpos( $texte, $m ) ) ) === count( $mots ) ) {
			$garde[] = $id;
		}
	}
	return $garde;
}

/**
 * Des exemplaires en plus pour un livre de la librairie : son stock monte d'autant (ou, s'il n'était pas suivi, le
 * devient). Un geste de la personne, pas de BerdIAev.
 *
 * @param int $id     Le livre.
 * @param int $nombre Les exemplaires.
 * @return array|WP_Error stock, texte.
 */
function er_ajout_exemplaires( $id, $nombre ) {
	$produit = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
	if ( ! $produit || ! current_user_can( 'edit_product', $id ) ) {
		return new WP_Error( 'er_ajout_livre', __( 'Ce livre n’existe pas, ou vous ne pouvez pas le modifier.', 'er-librairie' ), array( 'status' => 403 ) );
	}
	$nombre = (int) $nombre;
	if ( $nombre < 1 || $nombre > 999 ) {
		return new WP_Error( 'er_ajout_nombre', __( 'Nombre d’exemplaires invalide.', 'er-librairie' ), array( 'status' => 400 ) );
	}
	if ( $produit->managing_stock() && function_exists( 'wc_update_product_stock' ) ) {
		$stock = (int) wc_update_product_stock( $produit, $nombre, 'increase' );
	} else {
		$produit->set_manage_stock( true );
		$produit->set_stock_quantity( $nombre );
		$produit->save();
		$stock = $nombre;
	}
	return array(
		'stock' => $stock,
		/* translators: %s : le nombre d'exemplaires. */
		'texte' => sprintf( _n( '%s en stock', '%s en stock', $stock, 'er-librairie' ), number_format_i18n( $stock ) ),
	);
}

add_action(
	'rest_api_init',
	function () {
		$permis = fn() => current_user_can( 'edit_products' );
		register_rest_route(
			'er/v1',
			'/ajout',
			array(
				'methods'             => 'GET',
				'permission_callback' => $permis,
				'args'                => array(
					'q' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
				'callback'            => fn( $requete ) => er_ajout_trouver( (string) $requete['q'] ),
			)
		);
		register_rest_route(
			'er/v1',
			'/ajout/exemplaires',
			array(
				'methods'             => 'POST',
				'permission_callback' => $permis,
				'args'                => array(
					'id'     => array(
						'type'     => 'integer',
						'required' => true,
					),
					'nombre' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
				'callback'            => fn( $requete ) => er_ajout_exemplaires( (int) $requete['id'], (int) $requete['nombre'] ),
			)
		);
	}
);

// Le module, partout dans le back-office, pour qui peut ajouter des livres (pas dans l'éditeur de blocs).
add_action(
	'admin_enqueue_scripts',
	function () {
		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}
		$ecran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $ecran && method_exists( $ecran, 'is_block_editor' ) && $ecran->is_block_editor() ) {
			return;
		}
		$base = plugins_url( '', dirname( __DIR__ ) );
		wp_enqueue_style( 'er-ajout', $base . '/assets/css/ajout.css', wp_style_is( 'er-back-office', 'registered' ) ? array( 'er-back-office' ) : array(), er_bo_version( 'assets/css/ajout.css' ) );
		wp_enqueue_script( 'er-ajout', $base . '/assets/js/ajout.js', array(), er_bo_version( 'assets/js/ajout.js' ), true );
		$espaces = function_exists( 'er_nav_espaces' ) ? er_nav_espaces() : array();
		$images  = function_exists( 'er_ia_images' ) ? er_ia_images() : array();
		wp_localize_script(
			'er-ajout',
			'erAjout',
			array(
				'rest'     => esc_url_raw( rest_url( 'er/v1/ajout' ) ),
				'jeton'    => wp_create_nonce( 'wp_rest' ),
				'fiche'    => function_exists( 'er_fiche_adresse' ) ? er_fiche_adresse( 0 ) : admin_url( 'post-new.php?post_type=product' ),
				'ia'       => function_exists( 'er_ia_peut' ) && er_ia_peut(),
				'portrait' => (string) ( $images['portrait'] ?? '' ),
				'couleur'  => (string) ( $espaces['boutique']['couleur'] ?? '#A9564D' ),
				'zxing'    => $base . '/assets/zxing/zxing.min.js?v=0.23.0',
				'autre'    => current_user_can( 'manage_woocommerce' ) ? admin_url( 'post-new.php?post_type=product&complet=1' ) : '',
				'mots'     => array(
					'titre'        => __( 'Ajouter un produit', 'er-librairie' ),
					'fermer'       => __( 'Fermer', 'er-librairie' ),
					'place'        => __( 'ISBN ou titre', 'er-librairie' ),
					'scanner'      => __( 'Scanner le code-barres', 'er-librairie' ),
					'deja'         => __( 'déjà à la librairie', 'er-librairie' ),
					'plusEx'       => __( '+ exemplaires', 'er-librairie' ),
					/* translators: %d : le nombre d'exemplaires. */
					'enStock'      => __( '%d en stock', 'er-librairie' ),
					'nonSuivi'     => __( 'stock non suivi', 'er-librairie' ),
					'isbnOk'       => __( 'ISBN valide', 'er-librairie' ),
					'pasEncore'    => __( 'pas encore à la librairie', 'er-librairie' ),
					'isbnFaux'     => __( 'Cet ISBN ne tombe pas juste : vérifie les chiffres.', 'er-librairie' ),
					'exemplaires'  => __( 'Exemplaires', 'er-librairie' ),
					'laisserFaire' => __( 'Laisser faire', 'er-librairie' ),
					'main'         => __( 'Remplir moi-même', 'er-librairie' ),
					'aLaMain'      => __( 'À la main', 'er-librairie' ),
					'autre'        => __( 'Un autre produit qu’un livre →', 'er-librairie' ),
					'encore'       => __( 'Scanner un autre livre', 'er-librairie' ),
					'pasDeCamera'  => __( 'L’appareil photo n’est pas disponible ici.', 'er-librairie' ),
					'refus'        => __( 'L’accès à l’appareil photo a été refusé : tape l’ISBN.', 'er-librairie' ),
					'erreur'       => __( 'Cela n’a pas pu être fait.', 'er-librairie' ),
					'ajouterCe'    => __( 'ajouter ce livre', 'er-librairie' ),
					'touches'      => __( '↵ ajouter avec BerdIAev · ⇧↵ à la main · échap fermer', 'er-librairie' ),
					'touchesMain'  => __( '↵ ajouter à la main · échap fermer', 'er-librairie' ),
					/* translators: 1 : l'ISBN ; 2 : « 4 exemplaires ». */
					'demandeIsbn'  => __( 'Ajoute à la librairie le livre d’ISBN %1$s, en %2$s.', 'er-librairie' ),
					/* translators: 1 : ce qui a été tapé ; 2 : « 4 exemplaires ». */
					'demandeTitre' => __( 'Ajoute à la librairie « %1$s », en %2$s.', 'er-librairie' ),
					/* translators: %d : le nombre. */
					'unEx'         => __( '%d exemplaire', 'er-librairie' ),
					/* translators: %d : le nombre. */
					'desEx'        => __( '%d exemplaires', 'er-librairie' ),
					'moins'        => __( 'Un de moins', 'er-librairie' ),
					'plus'         => __( 'Un de plus', 'er-librairie' ),
				),
			)
		);
	}
);
