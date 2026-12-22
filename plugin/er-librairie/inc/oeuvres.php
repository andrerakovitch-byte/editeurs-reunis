<?php
/**
 * Les œuvres (22 déc. 2026, « on fait les œuvres tout de suite », André) : un livre en vente est une édition ; l'œuvre
 * est ce qu'il publie, une seule fois pour toutes ses éditions, langues et traductions. L'Archipel du Goulag est une
 * œuvre ; l'originale russe de 1973 chez YMCA-Press, les éditions françaises et les poches en sont des éditions. C'est
 * aussi le modèle que la BnF a pris en juin 2026.
 *
 * - L'œuvre est un classement des livres, er_oeuvre, qui ne se traduit pas : une seule fiche, ses titres dans les trois
 *   langues en champs (le nom du terme est le titre français ; er_titre_ru, er_titre_en), son titre original et sa
 *   langue, sa première parution, ses auteurs (les identifiants des fiches d'auteur, er_auteurs), Wikidata et la notice
 *   d'œuvre de la BnF.
 * - Un livre a une œuvre au plus.
 * - Un identifiant (Wikidata, BnF) ne sert qu'à une œuvre : la seconde est refusée.
 * - Les articles, les rencontres et les vidéos peuvent porter des œuvres : la page de l'œuvre les montrera (« Autour de
 *   cette œuvre »). Pas encore de page publique : elle viendra avec sa maquette.
 * - Les autres éditions d'un livre (editions.php) lisent d'abord son œuvre.
 * - Les moteurs de recherche : le livre dit de quelle œuvre il est une édition (exampleOfWork, donnees-structurees.php).
 * - Le regroupement des fiches existantes : wp er oeuvres proposer (rien ne change, le relevé), wp er oeuvres poser,
 *   wp er oeuvres retirer (défait ce que le regroupement a posé, et lui seul). Les mêmes règles que les autres
 *   éditions : mêmes auteurs et même titre, ou le titre français d'une édition russe qui est celui d'une édition
 *   française. Les volumes (même titre de base, titres entiers différents) sont listés, jamais réunis d'office.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les champs de la fiche d'une œuvre : clé → libellé, aide.
 *
 * @return array<string,array{0:string,1:string}>
 */
function er_oeuvre_champs() {
	return array(
		'er_titre_ru'          => array( __( 'Titre en russe', 'er-librairie' ), __( '« Архипелаг ГУЛАГ » : le nom de la fiche est le titre en français.', 'er-librairie' ) ),
		'er_titre_en'          => array( __( 'Titre en anglais', 'er-librairie' ), __( '« The Gulag Archipelago ».', 'er-librairie' ) ),
		'er_titre_original'    => array( __( 'Titre original', 'er-librairie' ), __( 'Dans la langue de l’auteur, s’il n’est ni le français, ni le russe, ni l’anglais.', 'er-librairie' ) ),
		'er_langue_originale'  => array( __( 'Langue originale', 'er-librairie' ), __( '« russe », « français »…', 'er-librairie' ) ),
		'er_premiere_parution' => array( __( 'Première parution', 'er-librairie' ), __( 'L’année : « 1973 ».', 'er-librairie' ) ),
		'er_wikidata'          => array( __( 'Wikidata', 'er-librairie' ), __( 'L’identifiant (« Q1061436 ») ou le lien.', 'er-librairie' ) ),
		'er_bnf'               => array( __( 'Notice d’œuvre de la BnF', 'er-librairie' ), __( 'Le lien de la notice, ou son identifiant (« cb12345678x »).', 'er-librairie' ) ),
	);
}

/**
 * Un identifiant Wikidata, tiré d'un lien ou d'une saisie : « Q1061436 », sinon ''.
 *
 * @param string $texte La saisie.
 */
function er_oeuvre_qid( $texte ) {
	return preg_match( '/\b(Q[1-9]\d*)\b/i', (string) $texte, $m ) ? strtoupper( $m[1] ) : '';
}

/**
 * Un identifiant de la BnF, tiré d'un lien ARK ou d'une saisie : « cb12345678x », sinon ''.
 *
 * @param string $texte La saisie.
 */
function er_oeuvre_bnf( $texte ) {
	return preg_match( '/\b(cb\d{8}[\dx])\b/i', (string) $texte, $m ) ? strtolower( $m[1] ) : '';
}

add_action(
	'init',
	function () {
		register_taxonomy(
			'er_oeuvre',
			array( 'product', 'post', 'er_evenement', 'er_media' ),
			array(
				'labels'             => array(
					'name'          => __( 'Œuvres', 'er-librairie' ),
					'singular_name' => __( 'Œuvre', 'er-librairie' ),
					'search_items'  => __( 'Chercher une œuvre', 'er-librairie' ),
					'all_items'     => __( 'Toutes les œuvres', 'er-librairie' ),
					'edit_item'     => __( 'Modifier l’œuvre', 'er-librairie' ),
					'view_item'     => __( 'Voir l’œuvre', 'er-librairie' ),
					'add_new_item'  => __( 'Ajouter une œuvre', 'er-librairie' ),
					'not_found'     => __( 'Aucune œuvre', 'er-librairie' ),
					'menu_name'     => __( 'Œuvres', 'er-librairie' ),
					'back_to_items' => __( '← Toutes les œuvres', 'er-librairie' ),
				),
				// Pas encore de page publique : elle viendra avec sa maquette.
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_nav_menus'  => false,
				'show_tagcloud'      => false,
				'show_admin_column'  => true,
				'show_in_rest'       => true,
				'hierarchical'       => false,
				'rewrite'            => false,
				'query_var'          => false,
				// Le compte d'une œuvre, ce sont ses éditions : pas les articles ni les rencontres qui en parlent.
				'update_count_callback' => function_exists( 'er_compter_livres' ) ? 'er_compter_livres' : '',
			)
		);
	},
	9
);

// Une seule fiche par œuvre, dans toutes les langues : Polylang ne la traduit pas (wpml-config.xml le dit aussi).
add_filter(
	'pll_get_taxonomies',
	function ( $taxonomies ) {
		unset( $taxonomies['er_oeuvre'] );
		return $taxonomies;
	}
);

/* La fiche de l'œuvre ------------------------------------------------------------------------------------------- */

add_action(
	'er_oeuvre_add_form_fields',
	function () {
		wp_nonce_field( 'er_oeuvre', 'er_oeuvre_jeton' );
		foreach ( er_oeuvre_champs() as $cle => list( $libelle, $aide ) ) {
			printf(
				'<div class="form-field"><label for="%1$s">%2$s</label><input type="text" id="%1$s" name="%1$s" value=""><p>%3$s</p></div>',
				esc_attr( $cle ),
				esc_html( $libelle ),
				esc_html( $aide )
			);
		}
	}
);

add_action(
	'er_oeuvre_edit_form_fields',
	function ( $terme ) {
		wp_nonce_field( 'er_oeuvre', 'er_oeuvre_jeton' );
		foreach ( er_oeuvre_champs() as $cle => list( $libelle, $aide ) ) {
			printf(
				'<tr class="form-field"><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="text" id="%1$s" name="%1$s" value="%3$s"><p class="description">%4$s</p></td></tr>',
				esc_attr( $cle ),
				esc_html( $libelle ),
				esc_attr( (string) get_term_meta( $terme->term_id, $cle, true ) ),
				esc_html( $aide )
			);
		}
		$editions = er_oeuvre_editions( $terme->term_id, array( 'publish', 'draft', 'private' ) );
		$liens    = array();
		foreach ( $editions as $id ) {
			$liens[] = '<a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) ) . '</a>';
		}
		printf(
			'<tr class="form-field"><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Éditions', 'er-librairie' ),
			$liens ? implode( '<br>', $liens ) : esc_html__( 'Aucune pour l’instant : l’œuvre se choisit dans la fiche du livre.', 'er-librairie' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé plus haut.
		);
	}
);

/**
 * L'œuvre qui porte déjà cet identifiant, autre que celle-ci : son identifiant, sinon 0.
 *
 * @param string $cle    er_wikidata ou er_bnf.
 * @param string $valeur L'identifiant.
 * @param int    $sauf   L'œuvre qu'on enregistre.
 */
function er_oeuvre_identifiant_pris( $cle, $valeur, $sauf ) {
	if ( '' === $valeur ) {
		return 0;
	}
	$ids = get_terms(
		array(
			'taxonomy'   => 'er_oeuvre',
			'hide_empty' => false,
			'fields'     => 'ids',
			'exclude'    => array( (int) $sauf ),
			'meta_query' => array( array( 'key' => $cle, 'value' => $valeur ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return is_array( $ids ) && $ids ? (int) $ids[0] : 0;
}

/**
 * Enregistre les champs de la fiche ; un identifiant déjà porté par une autre œuvre est refusé, et on le dit.
 *
 * @param int $terme L'œuvre.
 */
function er_oeuvre_enregistrer( $terme ) {
	if ( ! isset( $_POST['er_oeuvre_jeton'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['er_oeuvre_jeton'] ) ), 'er_oeuvre' ) || ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}
	foreach ( array_keys( er_oeuvre_champs() ) as $cle ) {
		if ( ! isset( $_POST[ $cle ] ) ) {
			continue;
		}
		$valeur = trim( sanitize_text_field( wp_unslash( $_POST[ $cle ] ) ) );
		if ( 'er_wikidata' === $cle ) {
			$valeur = er_oeuvre_qid( $valeur );
		} elseif ( 'er_bnf' === $cle ) {
			$valeur = er_oeuvre_bnf( $valeur );
		}
		if ( in_array( $cle, array( 'er_wikidata', 'er_bnf' ), true ) ) {
			$autre = er_oeuvre_identifiant_pris( $cle, $valeur, $terme );
			if ( $autre ) {
				$nom = get_term( $autre, 'er_oeuvre' );
				set_transient(
					'er_oeuvre_refus_' . get_current_user_id(),
					sprintf(
						/* translators: 1: l'identifiant, 2: l'œuvre qui le porte. */
						__( 'L’identifiant %1$s est déjà celui de l’œuvre « %2$s » : il n’a pas été enregistré. Deux fiches pour la même œuvre ? Réunissez-les.', 'er-librairie' ),
						$valeur,
						$nom instanceof WP_Term ? html_entity_decode( $nom->name, ENT_QUOTES, 'UTF-8' ) : '#' . $autre
					),
					MINUTE_IN_SECONDS
				);
				continue;
			}
		}
		if ( '' === $valeur ) {
			delete_term_meta( $terme, $cle );
		} else {
			update_term_meta( $terme, $cle, $valeur );
		}
	}
}
add_action( 'created_er_oeuvre', 'er_oeuvre_enregistrer' );
add_action( 'edited_er_oeuvre', 'er_oeuvre_enregistrer' );

add_action(
	'admin_notices',
	function () {
		$refus = get_transient( 'er_oeuvre_refus_' . get_current_user_id() );
		if ( $refus ) {
			delete_transient( 'er_oeuvre_refus_' . get_current_user_id() );
			echo '<div class="notice notice-error"><p>' . esc_html( $refus ) . '</p></div>';
		}
	}
);

/* Un livre, une œuvre ------------------------------------------------------------------------------------------- */

add_action(
	'set_object_terms',
	function ( $objet, $termes, $tt_ids, $taxonomie ) {
		static $en_cours = false;
		if ( 'er_oeuvre' !== $taxonomie || $en_cours || 'product' !== get_post_type( $objet ) || count( (array) $tt_ids ) < 2 ) {
			return;
		}
		// Un livre est l'édition d'une seule œuvre : on garde la dernière choisie.
		$garde    = get_term_by( 'term_taxonomy_id', (int) end( $tt_ids ), 'er_oeuvre' );
		$en_cours = true;
		if ( $garde instanceof WP_Term ) {
			wp_set_object_terms( $objet, array( (int) $garde->term_id ), 'er_oeuvre', false );
		}
		$en_cours = false;
	},
	10,
	4
);

/**
 * L'œuvre d'un livre, ou null.
 *
 * @param int $id Le livre.
 * @return WP_Term|null
 */
function er_oeuvre_du_livre( $id ) {
	if ( ! taxonomy_exists( 'er_oeuvre' ) ) {
		return null;
	}
	$termes = wp_get_post_terms( (int) $id, 'er_oeuvre' );
	return $termes && ! is_wp_error( $termes ) ? $termes[0] : null;
}

/**
 * Les éditions d'une œuvre : les fiches de livres qui la portent.
 *
 * @param int      $oeuvre  L'œuvre.
 * @param string[] $statuts Les statuts des fiches.
 * @return int[]
 */
function er_oeuvre_editions( $oeuvre, $statuts = array( 'publish' ) ) {
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'   => 'product',
				'post_status' => $statuts,
				'numberposts' => 200,
				'fields'      => 'ids',
				'lang'        => '',
				'tax_query'   => array( array( 'taxonomy' => 'er_oeuvre', 'terms' => array( (int) $oeuvre ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		)
	);
}

/**
 * L'œuvre d'un livre pour les moteurs de recherche (exampleOfWork) : son titre, ses autres titres, sa première
 * parution, ses identifiants. Rien si le livre n'a pas d'œuvre.
 *
 * @param int $id Le livre.
 * @return array
 */
function er_oeuvre_ld( $id ) {
	$o = er_oeuvre_du_livre( $id );
	if ( ! $o ) {
		return array();
	}
	$nom    = html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' );
	$autres = array();
	foreach ( array( 'er_titre_ru', 'er_titre_en', 'er_titre_original' ) as $cle ) {
		$t = trim( (string) get_term_meta( $o->term_id, $cle, true ) );
		if ( '' !== $t && $t !== $nom && ! in_array( $t, $autres, true ) ) {
			$autres[] = $t;
		}
	}
	$memes = array();
	$qid   = (string) get_term_meta( $o->term_id, 'er_wikidata', true );
	$bnf   = (string) get_term_meta( $o->term_id, 'er_bnf', true );
	if ( '' !== $qid ) {
		$memes[] = 'https://www.wikidata.org/wiki/' . $qid;
	}
	if ( '' !== $bnf ) {
		$memes[] = 'https://catalogue.bnf.fr/ark:/12148/' . $bnf;
	}
	$annee = (string) get_term_meta( $o->term_id, 'er_premiere_parution', true );
	return array_filter(
		array(
			'@type'         => 'Book',
			'name'          => $nom,
			'alternateName' => $autres,
			'datePublished' => preg_match( '/^\d{4}$/', $annee ) ? $annee : '',
			'sameAs'        => $memes,
		),
		fn( $v ) => '' !== $v && array() !== $v
	);
}

/* Le regroupement des fiches existantes ------------------------------------------------------------------------- */

/**
 * Le titre de base : sans le sous-titre ni ce qui suit une parenthèse (la règle des autres éditions).
 *
 * @param string $titre Le titre.
 */
function er_oeuvres_base( $titre ) {
	return preg_split( '/\s[:—–-]\s|[:(]/u', html_entity_decode( (string) $titre, ENT_QUOTES, 'UTF-8' ) )[0];
}

/**
 * Regroupe des livres en œuvres, sans rien écrire : les règles des autres éditions (fiche.php, continuer-modules.php).
 *
 * - Mêmes auteurs et même titre entier : la même œuvre.
 * - Mêmes auteurs, et le titre français d'une édition (er_titre_fr) qui est le titre d'une édition dans une autre
 *   langue : la même œuvre, traduite.
 * - Deux livres qui portent déjà la même œuvre restent ensemble.
 * - Mêmes auteurs, même titre de base mais titres entiers différents : des volumes, listés à part, jamais réunis.
 *
 * @param array $livres Identifiant → array( 'titre', 'fr' (le titre français), 'auteurs' (int[]), 'langue', 'oeuvre' ).
 * @return array{groupes: array<int,array{ids:int[],oeuvres:int[]}>, volumes: array<int,int[]>}
 */
function er_oeuvres_regrouper( $livres ) {
	$parent = array();
	$trouve = function ( $x ) use ( &$parent, &$trouve ) {
		if ( $parent[ $x ] !== $x ) {
			$parent[ $x ] = $trouve( $parent[ $x ] );
		}
		return $parent[ $x ];
	};
	$unir   = function ( $a, $b ) use ( &$parent, $trouve ) {
		$ra = $trouve( $a );
		$rb = $trouve( $b );
		if ( $ra !== $rb ) {
			$parent[ max( $ra, $rb ) ] = min( $ra, $rb );
		}
	};

	$entiers = array();
	$bases   = array();
	$trads   = array();
	$oeuvres = array();
	foreach ( $livres as $id => $l ) {
		$id            = (int) $id;
		$parent[ $id ] = $id;
		$auteurs       = array_map( 'intval', (array) ( $l['auteurs'] ?? array() ) );
		sort( $auteurs );
		if ( ! empty( $l['oeuvre'] ) ) {
			$oeuvres[ (int) $l['oeuvre'] ][] = $id;
		}
		if ( ! $auteurs ) {
			continue;
		}
		$a  = implode( ',', $auteurs );
		$kt = er_cle_recherche( (string) ( $l['titre'] ?? '' ) );
		$kb = er_cle_recherche( er_oeuvres_base( (string) ( $l['titre'] ?? '' ) ) );
		if ( strlen( $kb ) < 3 ) {
			continue;
		}
		$entiers[ $a . '|' . $kt ][]  = $id;
		$bases[ $a . '|' . $kb ][ $id ] = array(
			'kt'     => $kt,
			'langue' => (string) ( $l['langue'] ?? '' ),
		);
		$fr = trim( (string) ( $l['fr'] ?? '' ), " «»\"\t" );
		$kf = '' !== $fr ? er_cle_recherche( er_oeuvres_base( $fr ) ) : '';
		if ( strlen( $kf ) >= 4 ) {
			$trads[ $a . '|' . $kf ][] = $id;
		}
	}
	foreach ( $entiers as $ids ) {
		foreach ( $ids as $autre ) {
			$unir( $ids[0], $autre );
		}
	}
	// L'autre langue : le titre français de l'un est le titre de l'autre, dans une autre langue.
	foreach ( $trads as $cle => $ids ) {
		foreach ( $ids as $id ) {
			$sienne = (string) ( $livres[ $id ]['langue'] ?? '' );
			foreach ( $bases[ $cle ] ?? array() as $autre => $b ) {
				if ( $autre !== $id && $b['langue'] !== $sienne ) {
					$unir( $id, $autre );
				}
			}
		}
	}
	foreach ( $oeuvres as $ids ) {
		foreach ( $ids as $autre ) {
			$unir( $ids[0], $autre );
		}
	}

	$composantes = array();
	foreach ( array_keys( $parent ) as $id ) {
		$composantes[ $trouve( $id ) ][] = $id;
	}
	$groupes = array();
	foreach ( $composantes as $ids ) {
		if ( count( $ids ) < 2 ) {
			continue;
		}
		sort( $ids );
		$siennes = array();
		foreach ( $ids as $id ) {
			if ( ! empty( $livres[ $id ]['oeuvre'] ) ) {
				$siennes[] = (int) $livres[ $id ]['oeuvre'];
			}
		}
		$siennes = array_values( array_unique( $siennes ) );
		sort( $siennes );
		$groupes[] = array(
			'ids'     => $ids,
			'oeuvres' => $siennes,
		);
	}
	usort( $groupes, fn( $x, $y ) => $x['ids'][0] <=> $y['ids'][0] );

	// Les volumes : même titre de base, plusieurs titres entiers, pas réunis.
	$volumes = array();
	foreach ( $bases as $membres ) {
		if ( count( array_unique( array_column( $membres, 'kt' ) ) ) < 2 ) {
			continue;
		}
		$racines = array();
		foreach ( array_keys( $membres ) as $id ) {
			$racines[ $trouve( $id ) ] = true;
		}
		if ( count( $racines ) > 1 ) {
			$ids = array_keys( $membres );
			sort( $ids );
			$volumes[] = $ids;
		}
	}
	return array(
		'groupes' => $groupes,
		'volumes' => $volumes,
	);
}

/**
 * Le titre français et le titre russe d'un groupe d'éditions : celui d'une édition en français (sinon le titre
 * français d'une édition russe, sinon le premier titre), celui d'une édition en russe.
 *
 * @param array $livres Les livres (er_oeuvres_regrouper()).
 * @param int[] $ids    Le groupe.
 * @return array{fr:string, ru:string}
 */
function er_oeuvres_titres( $livres, $ids ) {
	$fr = '';
	$ru = '';
	foreach ( $ids as $id ) {
		$l     = $livres[ $id ];
		$titre = trim( html_entity_decode( (string) $l['titre'], ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $fr && in_array( $l['langue'] ?? '', array( 'francais', 'bilingue-russe-francais' ), true ) ) {
			$fr = $titre;
		}
		if ( '' === $ru && 'russe' === ( $l['langue'] ?? '' ) ) {
			$ru = $titre;
		}
	}
	if ( '' === $fr ) {
		foreach ( $ids as $id ) {
			$glose = trim( (string) ( $livres[ $id ]['fr'] ?? '' ), " «»\"\t" );
			if ( '' !== $glose ) {
				$fr = $glose;
				break;
			}
		}
	}
	if ( '' === $fr ) {
		$fr = trim( html_entity_decode( (string) $livres[ $ids[0] ]['titre'], ENT_QUOTES, 'UTF-8' ) );
	}
	return array(
		'fr' => $fr,
		'ru' => $ru === $fr ? '' : $ru,
	);
}

/**
 * Les livres du catalogue, pour le regroupement : ni revues (chaque numéro est une œuvre), ni calendriers, ni objets.
 *
 * @return array
 */
function er_oeuvres_livres() {
	$livres = array();
	foreach ( er_librairie_ids() as $id ) {
		$nature = function_exists( 'er_nature_du_livre' ) ? er_nature_du_livre( $id ) : '';
		if ( in_array( $nature, array( 'revue', 'calendrier', 'objet' ), true ) ) {
			continue;
		}
		$auteurs = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'ids' ) );
		$langues = wp_get_post_terms( $id, 'langue', array( 'fields' => 'slugs' ) );
		$oeuvre  = er_oeuvre_du_livre( $id );
		$livres[ $id ] = array(
			'titre'   => get_the_title( $id ),
			'fr'      => (string) get_post_meta( $id, 'er_titre_fr', true ),
			'auteurs' => is_wp_error( $auteurs ) ? array() : $auteurs,
			'langue'  => $langues && ! is_wp_error( $langues ) ? (string) $langues[0] : '',
			'oeuvre'  => $oeuvre ? (int) $oeuvre->term_id : 0,
		);
	}
	return $livres;
}

/**
 * Crée l'œuvre d'un groupe (ou reprend la seule qu'il porte déjà) et la pose sur chacune de ses éditions.
 *
 * @param array $livres Les livres.
 * @param array $groupe Le groupe (er_oeuvres_regrouper()).
 * @return int L'œuvre, 0 si le groupe porte déjà plusieurs œuvres (à revoir à la main).
 */
function er_oeuvres_poser_groupe( $livres, $groupe ) {
	if ( count( $groupe['oeuvres'] ) > 1 ) {
		return 0;
	}
	$oeuvre = $groupe['oeuvres'] ? (int) $groupe['oeuvres'][0] : 0;
	if ( ! $oeuvre ) {
		$titres = er_oeuvres_titres( $livres, $groupe['ids'] );
		$slug   = sanitize_title( $titres['fr'] );
		$base   = $slug;
		for ( $n = 2; get_term_by( 'slug', $slug, 'er_oeuvre' ); $n++ ) {
			$slug = $base . '-' . $n;
		}
		$cree = wp_insert_term( $titres['fr'], 'er_oeuvre', array( 'slug' => $slug ) );
		if ( is_wp_error( $cree ) ) {
			return 0;
		}
		$oeuvre = (int) $cree['term_id'];
		update_term_meta( $oeuvre, 'er_oeuvre_source', 'regroupement' );
		if ( '' !== $titres['ru'] ) {
			update_term_meta( $oeuvre, 'er_titre_ru', $titres['ru'] );
		}
		$auteurs = array_map( 'intval', (array) $livres[ $groupe['ids'][0] ]['auteurs'] );
		sort( $auteurs );
		update_term_meta( $oeuvre, 'er_auteurs', $auteurs );
		$annees = array();
		foreach ( $groupe['ids'] as $id ) {
			$a = (string) get_post_meta( $id, 'er_premiere_parution', true );
			if ( preg_match( '/^\d{4}$/', $a ) ) {
				$annees[] = (int) $a;
			}
		}
		if ( $annees ) {
			update_term_meta( $oeuvre, 'er_premiere_parution', (string) min( $annees ) );
		}
	}
	foreach ( $groupe['ids'] as $id ) {
		if ( (int) ( $livres[ $id ]['oeuvre'] ?? 0 ) !== $oeuvre ) {
			wp_set_object_terms( $id, array( $oeuvre ), 'er_oeuvre', false );
			update_post_meta( $id, 'er_oeuvre_regroupement', 1 );
		}
	}
	return $oeuvre;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Le relevé ou la pose du regroupement : wp er oeuvres proposer | poser.
	 *
	 * @param bool $poser Poser, sinon seulement relever.
	 */
	$er_oeuvres_commande = function ( $poser ) {
		$livres   = er_oeuvres_livres();
		$r        = er_oeuvres_regrouper( $livres );
		$noms     = function ( $ids ) use ( $livres ) {
			return implode( ' | ', array_map( fn( $id ) => html_entity_decode( (string) $livres[ $id ]['titre'], ENT_QUOTES, 'UTF-8' ) . ' (' . ( '' !== $livres[ $id ]['langue'] ? $livres[ $id ]['langue'] : '?' ) . ')', $ids ) );
		};
		$auteur   = function ( $id ) use ( $livres ) {
			$a = $livres[ $id ]['auteurs'] ? get_term( (int) $livres[ $id ]['auteurs'][0], 'auteur' ) : null;
			return $a instanceof WP_Term ? html_entity_decode( $a->name, ENT_QUOTES, 'UTF-8' ) : '';
		};
		$editions = array_sum( array_map( fn( $g ) => count( $g['ids'] ), $r['groupes'] ) );
		$conflits = array_filter( $r['groupes'], fn( $g ) => count( $g['oeuvres'] ) > 1 );
		WP_CLI::log( sprintf( '%d livres lus (ni revues, ni calendriers, ni objets).', count( $livres ) ) );
		WP_CLI::log( sprintf( '%d œuvres à plusieurs éditions, %d éditions en tout ; %d groupes portent déjà plusieurs œuvres (à revoir).', count( $r['groupes'] ), $editions, count( $conflits ) ) );
		WP_CLI::log( sprintf( '%d séries de volumes (même titre de base) laissées à part.', count( $r['volumes'] ) ) );
		// La limite du regroupement : une édition russe n'est reliée à sa traduction que par son titre français.
		$sans_fr = count( array_filter( $livres, fn( $l ) => 'russe' === $l['langue'] && '' === trim( (string) $l['fr'] ) ) );
		WP_CLI::log( sprintf( '%d livres en russe sans titre français connu : leurs traductions ne peuvent pas encore être reconnues.', $sans_fr ) );
		WP_CLI::log( '' );
		$posees = 0;
		foreach ( $r['groupes'] as $g ) {
			$titres = er_oeuvres_titres( $livres, $g['ids'] );
			$etat   = count( $g['oeuvres'] ) > 1 ? 'À REVOIR' : ( $g['oeuvres'] ? 'œuvre existante' : 'à créer' );
			if ( $poser && count( $g['oeuvres'] ) <= 1 ) {
				$etat = er_oeuvres_poser_groupe( $livres, $g ) ? 'posée' : 'refusée';
				$posees += 'posée' === $etat ? 1 : 0;
			}
			WP_CLI::log( sprintf( '— %s (%s) · %s · %d éditions : %s', $titres['fr'], $auteur( $g['ids'][0] ), $etat, count( $g['ids'] ), $noms( $g['ids'] ) ) );
		}
		WP_CLI::log( '' );
		WP_CLI::log( 'Volumes laissés à part :' );
		foreach ( $r['volumes'] as $ids ) {
			WP_CLI::log( '  ' . $noms( $ids ) );
		}
		if ( $poser ) {
			if ( function_exists( 'er_continuer_perimer' ) ) {
				er_continuer_perimer();
			}
			WP_CLI::success( sprintf( '%d œuvres posées.', $posees ) );
		} else {
			WP_CLI::log( '' );
			WP_CLI::log( 'Rien n’a changé : « wp er oeuvres poser » pose ces œuvres.' );
		}
	};

	WP_CLI::add_command( 'er oeuvres proposer', fn() => $er_oeuvres_commande( false ) );
	WP_CLI::add_command( 'er oeuvres poser', fn() => $er_oeuvres_commande( true ) );

	/**
	 * Défait le regroupement, et lui seul : les œuvres qu'il a créées (er_oeuvre_source), sauf celles qu'on a depuis
	 * complétées à la main (une présentation, Wikidata, la BnF), et l'œuvre qu'il a posée sur les livres
	 * (er_oeuvre_regroupement).
	 */
	WP_CLI::add_command(
		'er oeuvres retirer',
		function () {
			$termes = get_terms(
				array(
					'taxonomy'   => 'er_oeuvre',
					'hide_empty' => false,
					'fields'     => 'ids',
					'meta_query' => array( array( 'key' => 'er_oeuvre_source', 'value' => 'regroupement' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			$n      = 0;
			$gardes = array();
			foreach ( is_array( $termes ) ? $termes : array() as $t ) {
				$o = get_term( (int) $t, 'er_oeuvre' );
				if ( $o instanceof WP_Term && ( '' !== trim( $o->description ) || get_term_meta( $o->term_id, 'er_wikidata', true ) || get_term_meta( $o->term_id, 'er_bnf', true ) ) ) {
					$gardes[] = (int) $o->term_id;
					continue;
				}
				if ( ! is_wp_error( wp_delete_term( (int) $t, 'er_oeuvre' ) ) ) {
					++$n;
				}
			}
			$livres = get_posts(
				array(
					'post_type'   => 'product',
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
					'lang'        => '',
					'meta_key'    => 'er_oeuvre_regroupement', // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			$detaches = 0;
			foreach ( $livres as $id ) {
				$o = er_oeuvre_du_livre( (int) $id );
				if ( $o && in_array( (int) $o->term_id, $gardes, true ) ) {
					continue;
				}
				wp_set_object_terms( (int) $id, array(), 'er_oeuvre', false );
				delete_post_meta( (int) $id, 'er_oeuvre_regroupement' );
				++$detaches;
			}
			if ( function_exists( 'er_continuer_perimer' ) ) {
				er_continuer_perimer();
			}
			WP_CLI::success( sprintf( '%d œuvres retirées, %d livres détachés ; %d œuvres complétées à la main gardées.', $n, $detaches, count( $gardes ) ) );
		}
	);
}
