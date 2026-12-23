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
 * - Tout livre a son œuvre (22 déc., « une œuvre qui n'a qu'une édition, sa page se confond avec l'édition, mais dans
 *   l'arrière-boutique les deux sont dissociées ») : à l'enregistrement, le livre rejoint l'œuvre d'une édition déjà en
 *   rayon (les mêmes règles), sinon il reçoit la sienne, « propre à ce livre ». wp er oeuvres completer le fait pour
 *   les livres d'avant.
 * - La fiche du livre (back-office/fiche-oeuvre.php) montre l'œuvre en zone à part : ce qu'on y écrit vaut pour toutes
 *   ses éditions ; les rayons, sujets, « Autour de » et époques y sont communs (changés sur une édition, recopiés sur
 *   les autres). BerdIAev y propose les autres éditions probables (mêmes auteurs, et même titre uniforme, même titre
 *   original, même titre ou mêmes personnes « Autour de ») : on relie, ou on refuse, et le refus est gardé.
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
	// La clé de contrôle : un chiffre ou une lettre de l'alphabet NOID (« cb11924607h »), pas seulement x.
	return preg_match( '/\b(cb\d{8}[0-9bcdfghjkmnpqrstvwxz])\b/i', (string) $texte, $m ) ? strtolower( $m[1] ) : '';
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
				// La page publique (22 déc. 2026, inc/oeuvre-page.php) : /oeuvre/<slug>/, ouverte dès deux éditions en
				// ligne ; sinon, son adresse mène au livre.
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_nav_menus'  => false,
				'show_tagcloud'      => false,
				'show_admin_column'  => true,
				'show_in_rest'       => true,
				'hierarchical'       => false,
				'rewrite'            => array(
					'slug'       => 'oeuvre',
					'with_front' => false,
				),
				'query_var'          => 'er_oeuvre',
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
	return $o ? er_oeuvre_ld_terme( $o ) : array();
}

/**
 * Une œuvre pour les moteurs de recherche : son titre, ses autres titres, sa première parution, sa langue, ses
 * identifiants, et son identifiant pérenne (identifiants-perennes.php).
 *
 * @param WP_Term $o L'œuvre.
 * @return array
 */
function er_oeuvre_ld_terme( $o ) {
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
	$langue = trim( (string) get_term_meta( $o->term_id, 'er_langue_originale', true ) );
	$langue = '' !== $langue && function_exists( 'er_ld_langue' ) ? er_ld_langue( sanitize_title( $langue ) ) : '';
	// La page de l'œuvre, quand elle en a une (deux éditions en ligne, inc/oeuvre-page.php) : le même @id des deux côtés.
	$page = function_exists( 'er_oeuvre_page_lien' ) ? er_oeuvre_page_lien( $o ) : '';
	return array_filter(
		array(
			'@type'         => 'Book',
			'@id'           => function_exists( 'er_id_uri' ) ? er_id_uri( 'oeuvre', $o->term_id ) : ( '' !== $page ? $page . '#oeuvre' : '' ),
			'url'           => $page,
			'name'          => $nom,
			'alternateName' => $autres,
			'datePublished' => preg_match( '/^\d{4}$/', $annee ) ? $annee : '',
			'inLanguage'    => $langue,
			'sameAs'        => $memes,
		),
		fn( $v ) => '' !== $v && array() !== $v
	);
}

/* Les anciennes adresses ----------------------------------------------------------------------------------------- */

/*
 * Une adresse publiée ne doit pas casser (22 déc. 2026) : une œuvre fondue dans une autre, ou renommée, garde son
 * ancien identifiant dans er_anciens (« ,ancien-slug,autre-slug, », le format des personnes, personnes.php), et son
 * ancienne adresse mène, pour toujours, à la page d'aujourd'hui. Une personne renommée aussi : son ancien identifiant
 * rejoint er_anciens, que er_personne_trouver() lit déjà (auteurs.php).
 */

/**
 * Les anciens identifiants d'un terme.
 *
 * @param int $terme Le terme.
 * @return string[]
 */
function er_termes_anciens( $terme ) {
	return array_values( array_filter( explode( ',', (string) get_term_meta( (int) $terme, 'er_anciens', true ) ) ) );
}

/**
 * Ajoute des anciens identifiants à un terme (sans le sien).
 *
 * @param int      $terme Le terme.
 * @param string[] $slugs Les identifiants.
 */
function er_termes_anciens_ajouter( $terme, $slugs ) {
	$t = get_term( (int) $terme );
	if ( ! $t instanceof WP_Term ) {
		return;
	}
	$anciens = array_values( array_unique( array_filter( array_merge( er_termes_anciens( $t->term_id ), array_map( 'strval', (array) $slugs ) ), fn( $s ) => '' !== $s && $s !== $t->slug ) ) );
	update_term_meta( $t->term_id, 'er_anciens', $anciens ? ',' . implode( ',', $anciens ) . ',' : '' );
}

// Renommer une œuvre ou une personne garde l'ancien identifiant.
add_action(
	'edit_terms',
	function ( $terme, $taxonomie ) {
		if ( in_array( $taxonomie, array( 'er_oeuvre', 'auteur' ), true ) ) {
			$t                                       = get_term( (int) $terme, $taxonomie );
			$GLOBALS['er_termes_avant'][ (int) $terme ] = $t instanceof WP_Term ? $t->slug : '';
		}
	},
	10,
	2
);
add_action(
	'edited_term',
	function ( $terme, $tt, $taxonomie ) {
		unset( $tt );
		$avant = $GLOBALS['er_termes_avant'][ (int) $terme ] ?? '';
		if ( '' === $avant || ! in_array( $taxonomie, array( 'er_oeuvre', 'auteur' ), true ) ) {
			return;
		}
		$t = get_term( (int) $terme, $taxonomie );
		if ( $t instanceof WP_Term && $t->slug !== $avant ) {
			er_termes_anciens_ajouter( $t->term_id, array( $avant ) );
		}
	},
	10,
	3
);

// L'ancienne adresse d'une œuvre : vers l'œuvre d'aujourd'hui.
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}
		$chemin = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! preg_match( '#(?:^|/)oeuvre/([^/]+)$#', $chemin, $m ) ) {
			return;
		}
		$slug    = strtolower( sanitize_title( rawurldecode( $m[1] ) ) );
		$termes  = get_terms(
			array(
				'taxonomy'   => 'er_oeuvre',
				'hide_empty' => false,
				'number'     => 1,
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => 'er_anciens',
						'value'   => ',' . $slug . ',',
						'compare' => 'LIKE',
					),
				),
			)
		);
		$lien = $termes && ! is_wp_error( $termes ) ? get_term_link( $termes[0] ) : '';
		if ( $lien && ! is_wp_error( $lien ) ) {
			wp_safe_redirect( $lien, 301 );
			exit;
		}
	}
);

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

	$entiers   = array();
	$bases     = array();
	$trads     = array();
	$oeuvres   = array();
	$uniformes = array();
	foreach ( $livres as $id => $l ) {
		$id            = (int) $id;
		$parent[ $id ] = $id;
		$auteurs       = array_map( 'intval', (array) ( $l['auteurs'] ?? array() ) );
		sort( $auteurs );
		if ( ! empty( $l['oeuvre'] ) ) {
			$oeuvres[ (int) $l['oeuvre'] ][] = $id;
		}
		// La notice d'œuvre de la BnF ou du Sudoc (le titre uniforme, notices.py) : la même, c'est la même œuvre.
		if ( '' !== (string) ( $l['uniforme_id'] ?? '' ) ) {
			$uniformes[ (string) $l['uniforme_id'] ][] = $id;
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
	foreach ( array_merge( array_values( $oeuvres ), array_values( $uniformes ) ) as $ids ) {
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
			'langue'      => $langues && ! is_wp_error( $langues ) ? (string) $langues[0] : '',
			'oeuvre'      => $oeuvre ? (int) $oeuvre->term_id : 0,
			'uniforme_id' => (string) get_post_meta( $id, 'er_titre_uniforme_id', true ),
		);
	}
	return $livres;
}

/**
 * Une œuvre faite d'office et laissée telle quelle : créée pour un livre seul ou par le regroupement, sans rien
 * d'écrit à la main (présentation, titre anglais ou original, langue, Wikidata, BnF). Une œuvre détachée à la main
 * n'en est pas une.
 *
 * @param int $oeuvre L'œuvre.
 */
function er_oeuvre_auto_vide( $oeuvre ) {
	if ( ! in_array( (string) get_term_meta( (int) $oeuvre, 'er_oeuvre_source', true ), array( 'propre', 'regroupement' ), true ) ) {
		return false;
	}
	$c = er_oeuvre_lire( (int) $oeuvre );
	foreach ( array( 'description', 'er_titre_en', 'er_titre_original', 'er_langue_originale', 'er_wikidata', 'er_bnf' ) as $cle ) {
		if ( '' !== trim( (string) ( $c[ $cle ] ?? '' ) ) ) {
			return false;
		}
	}
	return true;
}

/**
 * L'œuvre où fondre les œuvres d'un groupe, ou 0 si le groupe est à revoir à la main : deux œuvres remplies, ou un
 * refus gardé entre deux de ses livres.
 *
 * @param array $groupe Le groupe (er_oeuvres_regrouper()).
 */
function er_oeuvres_groupe_fusionnable( $groupe ) {
	$refus = (array) get_option( 'er_oeuvres_refus', array() );
	$ids   = array_values( $groupe['ids'] );
	foreach ( $ids as $i => $a ) {
		foreach ( array_slice( $ids, $i + 1 ) as $b ) {
			if ( isset( $refus[ er_oeuvres_paire( $a, $b ) ] ) ) {
				return 0;
			}
		}
	}
	$remplies = array_values( array_filter( array_map( 'intval', $groupe['oeuvres'] ), fn( $o ) => ! er_oeuvre_auto_vide( $o ) ) );
	if ( count( $remplies ) > 1 ) {
		return 0;
	}
	if ( $remplies ) {
		return $remplies[0];
	}
	// Toutes faites d'office : celle qui a le plus d'éditions, puis celle qui porte un titre français, puis la plus
	// ancienne.
	$rangs = array();
	foreach ( array_map( 'intval', $groupe['oeuvres'] ) as $o ) {
		$t           = get_term( $o, 'er_oeuvre' );
		$rangs[ $o ] = array( -count( er_oeuvre_editions( $o, array( 'publish', 'draft', 'private' ) ) ), $t instanceof WP_Term && preg_match( '/\p{Cyrillic}/u', $t->name ) ? 1 : 0, $o );
	}
	asort( $rangs );
	return (int) array_key_first( $rangs );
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
		// Plusieurs œuvres pour un même groupe : celles qu'on a faites d'office (rien d'écrit dessus) se fondent dans la
		// seule qui a été remplie, ou dans la plus ancienne. Deux œuvres remplies, ou un refus entre deux de ses
		// livres : à revoir à la main.
		$garde = er_oeuvres_groupe_fusionnable( $groupe );
		if ( ! $garde ) {
			return 0;
		}
		foreach ( $groupe['oeuvres'] as $o ) {
			if ( (int) $o !== $garde ) {
				er_oeuvres_fusionner( $garde, (int) $o );
			}
		}
		$groupe['oeuvres'] = array( $garde );
		foreach ( $groupe['ids'] as $id ) {
			$livres[ $id ]['oeuvre'] = er_oeuvre_du_livre( $id ) ? (int) er_oeuvre_du_livre( $id )->term_id : 0;
		}
	}
	$oeuvre = $groupe['oeuvres'] ? (int) $groupe['oeuvres'][0] : 0;
	if ( ! $oeuvre ) {
		$titres = er_oeuvres_titres( $livres, $groupe['ids'] );
		$oeuvre = er_oeuvre_creer( $titres['fr'], (array) $livres[ $groupe['ids'][0] ]['auteurs'], 'regroupement', $titres['ru'] );
		if ( ! $oeuvre ) {
			return 0;
		}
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

/* Tout livre a son œuvre ----------------------------------------------------------------------------------------- */

/**
 * Crée une œuvre : son titre (le nom du terme, sous un slug libre), ses auteurs, d'où elle vient.
 *
 * @param string $titre    Le titre en français.
 * @param int[]  $auteurs  Les fiches d'auteur.
 * @param string $source   regroupement, propre (un livre seul), detachee.
 * @param string $titre_ru Le titre russe, s'il diffère.
 * @return int L'œuvre, 0 en cas d'échec.
 */
function er_oeuvre_creer( $titre, $auteurs, $source, $titre_ru = '' ) {
	$titre = trim( html_entity_decode( (string) $titre, ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $titre ) {
		return 0;
	}
	$slug = sanitize_title( $titre );
	$base = '' !== $slug ? $slug : 'oeuvre';
	$slug = $base;
	for ( $n = 2; get_term_by( 'slug', $slug, 'er_oeuvre' ); $n++ ) {
		$slug = $base . '-' . $n;
	}
	$cree = wp_insert_term( $titre, 'er_oeuvre', array( 'slug' => $slug ) );
	if ( is_wp_error( $cree ) ) {
		return 0;
	}
	$oeuvre  = (int) $cree['term_id'];
	$auteurs = array_values( array_unique( array_map( 'intval', (array) $auteurs ) ) );
	sort( $auteurs );
	update_term_meta( $oeuvre, 'er_oeuvre_source', $source );
	update_term_meta( $oeuvre, 'er_auteurs', $auteurs );
	if ( '' !== trim( (string) $titre_ru ) && trim( (string) $titre_ru ) !== $titre ) {
		update_term_meta( $oeuvre, 'er_titre_ru', trim( (string) $titre_ru ) );
	}
	return $oeuvre;
}

/**
 * Un livre qui a droit à une œuvre : une fiche de livre, ni billet, ni revue, ni calendrier, ni objet.
 *
 * @param int $id Le livre.
 */
function er_oeuvre_eligible( $id ) {
	if ( 'product' !== get_post_type( $id ) || in_array( get_post_status( $id ), array( 'auto-draft', 'trash', 'inherit' ), true ) ) {
		return false;
	}
	if ( get_post_meta( $id, 'er_evenement', true ) ) {
		return false;
	}
	$nature = function_exists( 'er_nature_du_livre' ) ? er_nature_du_livre( $id ) : '';
	return ! in_array( $nature, array( 'revue', 'calendrier', 'objet' ), true );
}

/**
 * Un livre pour le regroupement et les propositions : titre, titre français, auteurs, langue, œuvre.
 *
 * @param int $id Le livre.
 * @return array
 */
function er_oeuvre_donnees_livre( $id ) {
	$auteurs = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'ids' ) );
	$langues = taxonomy_exists( 'langue' ) ? wp_get_post_terms( $id, 'langue', array( 'fields' => 'slugs' ) ) : array();
	$autour  = taxonomy_exists( 'er_autour' ) ? wp_get_post_terms( $id, 'er_autour', array( 'fields' => 'slugs' ) ) : array();
	$oeuvre  = er_oeuvre_du_livre( $id );
	$auteurs = is_wp_error( $auteurs ) ? array() : array_map( 'intval', $auteurs );
	sort( $auteurs );
	$autour = is_wp_error( $autour ) ? array() : $autour;
	sort( $autour );
	return array(
		'titre'    => get_the_title( $id ),
		'fr'       => (string) get_post_meta( $id, 'er_titre_fr', true ),
		'auteurs'  => $auteurs,
		'langue'   => $langues && ! is_wp_error( $langues ) ? (string) $langues[0] : '',
		'oeuvre'   => $oeuvre ? (int) $oeuvre->term_id : 0,
		'autour'   => $autour,
		// Le titre uniforme de la BnF ou du Sudoc (le titre original de l'œuvre, quelle que soit la traduction), quand
		// les notices l'ont rapporté.
		'uniforme'    => (string) get_post_meta( $id, 'er_titre_uniforme', true ),
		'uniforme_id' => (string) get_post_meta( $id, 'er_titre_uniforme_id', true ),
		'original'    => $oeuvre ? (string) get_term_meta( $oeuvre->term_id, 'er_titre_original', true ) : '',
	);
}

/**
 * Les livres qui partagent un auteur avec celui-ci (lui compris), pour les règles du regroupement.
 *
 * @param int   $id      Le livre.
 * @param int[] $auteurs Ses auteurs.
 * @return array Identifiant → er_oeuvre_donnees_livre().
 */
function er_oeuvre_voisins( $id, $auteurs ) {
	$livres = array( (int) $id => er_oeuvre_donnees_livre( $id ) );
	if ( ! $auteurs ) {
		return $livres;
	}
	$ids = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => array( 'publish', 'draft', 'private' ),
			'numberposts' => 400,
			'fields'      => 'ids',
			'lang'        => '',
			'exclude'     => array( (int) $id ),
			'tax_query'   => array( array( 'taxonomy' => 'auteur', 'terms' => array_map( 'intval', $auteurs ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	update_object_term_cache( $ids, 'product' );
	update_postmeta_cache( $ids );
	foreach ( $ids as $autre ) {
		if ( er_oeuvre_eligible( (int) $autre ) ) {
			$livres[ (int) $autre ] = er_oeuvre_donnees_livre( (int) $autre );
		}
	}
	return $livres;
}

/**
 * Le groupe d'un livre selon les règles du regroupement (mêmes auteurs et même titre, ou la traduction par le titre
 * français), parmi les livres de ses auteurs : les éditions, et les œuvres qu'elles portent déjà.
 *
 * @param int $id Le livre.
 * @return array{livres: array, groupe: array{ids:int[], oeuvres:int[]}|null}
 */
function er_oeuvre_trouver( $id ) {
	$livre = er_oeuvre_donnees_livre( $id );
	if ( ! $livre['auteurs'] ) {
		return array( 'livres' => array(), 'groupe' => null );
	}
	$livres = er_oeuvre_voisins( $id, $livre['auteurs'] );
	foreach ( er_oeuvres_regrouper( $livres )['groupes'] as $g ) {
		if ( in_array( (int) $id, $g['ids'], true ) ) {
			return array( 'livres' => $livres, 'groupe' => $g );
		}
	}
	return array( 'livres' => $livres, 'groupe' => null );
}

/**
 * Donne une œuvre au livre qui n'en a pas : celle de sa traduction (Polylang), sinon celle d'une édition déjà en rayon,
 * sinon une œuvre à lui. Un livre détaché à la main ne rejoint rien d'office.
 *
 * @param int $id Le livre.
 * @return int L'œuvre (0 : pas de livre, ou pas d'œuvre pour lui).
 */
function er_oeuvre_propre( $id ) {
	$id = (int) $id;
	if ( ! taxonomy_exists( 'er_oeuvre' ) || ! er_oeuvre_eligible( $id ) ) {
		return 0;
	}
	$deja = er_oeuvre_du_livre( $id );
	if ( $deja ) {
		return (int) $deja->term_id;
	}
	$oeuvre = 0;
	if ( function_exists( 'pll_get_post_translations' ) ) {
		foreach ( (array) pll_get_post_translations( $id ) as $trad ) {
			$o = (int) $trad !== $id ? er_oeuvre_du_livre( (int) $trad ) : null;
			if ( $o ) {
				$oeuvre = (int) $o->term_id;
				break;
			}
		}
	}
	$rejoint = false;
	if ( ! $oeuvre && ! get_post_meta( $id, 'er_oeuvre_detache', true ) ) {
		// Une édition déjà en rayon : son œuvre ; plusieurs éditions sans œuvre encore : la leur, créée pour elles.
		$t = er_oeuvre_trouver( $id );
		$g = $t['groupe'];
		if ( $g ) {
			$rejoint = (bool) $g['oeuvres'];
			$oeuvre  = er_oeuvres_poser_groupe( $t['livres'], $g );
		}
	}
	if ( ! $oeuvre ) {
		$l      = er_oeuvre_donnees_livre( $id );
		$titres = er_oeuvres_titres( array( $id => $l ), array( $id ) );
		$oeuvre = er_oeuvre_creer( $titres['fr'], $l['auteurs'], 'propre', $titres['ru'] );
	}
	if ( $oeuvre && ! er_oeuvre_du_livre( $id ) ) {
		wp_set_object_terms( $id, array( $oeuvre ), 'er_oeuvre', false );
	}
	// La nouvelle édition hérite de ce que disent les autres (rayons, sujets, « Autour de », époques), et le leur apporte.
	if ( $rejoint ) {
		er_oeuvre_harmoniser( $oeuvre );
	}
	return $oeuvre;
}

// Après l'enregistrement d'un livre (par la fiche, BerdIAev, un import), une fois ses auteurs posés : son œuvre. Les
// auteurs se posent souvent après l'enregistrement du livre lui-même : on attend la fin de la requête.
add_action(
	'save_post_product',
	function ( $id, $post ) {
		static $file = null;
		if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || 'auto-draft' === $post->post_status ) {
			return;
		}
		if ( null === $file ) {
			$file = array();
			add_action(
				'shutdown',
				function () use ( &$file ) {
					foreach ( array_keys( $file ) as $livre ) {
						er_oeuvre_propre( (int) $livre );
					}
				}
			);
		}
		$file[ (int) $id ] = true;
	},
	30,
	2
);

/**
 * Les classements que l'œuvre partage entre ses éditions : les rayons, les sujets, « Autour de », les époques.
 *
 * @return string[]
 */
function er_oeuvre_facettes() {
	return array_values( array_filter( array( 'product_cat', 'er_sujet', 'er_autour', 'er_ecriture', 'er_periode' ), 'taxonomy_exists' ) );
}

/**
 * Les classements communs d'un livre : taxonomie → identifiants des termes, triés.
 *
 * @param int $id Le livre.
 * @return array<string,int[]>
 */
function er_oeuvre_facettes_de( $id ) {
	$f = array();
	foreach ( er_oeuvre_facettes() as $tax ) {
		$t = $id ? wp_get_post_terms( (int) $id, $tax, array( 'fields' => 'ids' ) ) : array();
		$t = is_wp_error( $t ) ? array() : array_map( 'intval', $t );
		sort( $t );
		$f[ $tax ] = $t;
	}
	return $f;
}

/**
 * Les autres éditions d'un livre, par son œuvre (brouillons et fiches cachées compris).
 *
 * @param int $id Le livre.
 * @return int[]
 */
function er_oeuvre_soeurs( $id ) {
	$o = er_oeuvre_du_livre( $id );
	return $o ? array_values( array_diff( er_oeuvre_editions( $o->term_id, array( 'publish', 'draft', 'private' ) ), array( (int) $id ) ) ) : array();
}

/**
 * Recopie les classements communs d'un livre sur les autres éditions de son œuvre.
 *
 * @param int $id Le livre.
 * @return int Combien d'éditions ont changé.
 */
function er_oeuvre_propager( $id ) {
	$f = er_oeuvre_facettes_de( $id );
	$n = 0;
	foreach ( er_oeuvre_soeurs( $id ) as $autre ) {
		if ( er_oeuvre_facettes_de( $autre ) === $f ) {
			continue;
		}
		foreach ( $f as $tax => $termes ) {
			wp_set_object_terms( $autre, $termes, $tax, false );
		}
		clean_post_cache( $autre );
		++$n;
	}
	return $n;
}

/**
 * Ce que les éditions d'une œuvre ne disent pas toutes : taxonomie → termes qu'une édition porte et pas une autre.
 *
 * @param array<int,array<string,int[]>> $facettes Livre → er_oeuvre_facettes_de().
 * @return array<string,int[]>
 */
function er_oeuvre_ecarts( $facettes ) {
	$ecarts = array();
	if ( count( $facettes ) < 2 ) {
		return $ecarts;
	}
	$taxes = array();
	foreach ( $facettes as $f ) {
		$taxes = array_unique( array_merge( $taxes, array_keys( $f ) ) );
	}
	foreach ( $taxes as $tax ) {
		$tous     = array();
		$communs  = null;
		foreach ( $facettes as $f ) {
			$t       = array_map( 'intval', (array) ( $f[ $tax ] ?? array() ) );
			$tous    = array_merge( $tous, $t );
			$communs = null === $communs ? $t : array_intersect( $communs, $t );
		}
		$diff = array_values( array_diff( array_unique( $tous ), (array) $communs ) );
		if ( $diff ) {
			sort( $diff );
			$ecarts[ $tax ] = $diff;
		}
	}
	return $ecarts;
}

/**
 * Réunit sur toutes les éditions d'une œuvre ce que l'une d'elles dit : les classements communs mis en commun.
 *
 * @param int $oeuvre L'œuvre.
 */
function er_oeuvre_harmoniser( $oeuvre ) {
	$editions = er_oeuvre_editions( $oeuvre, array( 'publish', 'draft', 'private' ) );
	$union    = array();
	foreach ( $editions as $id ) {
		foreach ( er_oeuvre_facettes_de( $id ) as $tax => $t ) {
			$union[ $tax ] = array_values( array_unique( array_merge( $union[ $tax ] ?? array(), $t ) ) );
		}
	}
	foreach ( $editions as $id ) {
		foreach ( $union as $tax => $t ) {
			wp_set_object_terms( $id, $t, $tax, false );
		}
		clean_post_cache( $id );
	}
}

/**
 * Deux fiches d'œuvre en une : les champs de la première, complétés par ceux de la seconde là où ils manquent.
 *
 * @param array $garde    Champ → valeur (er_oeuvre_champs(), description).
 * @param array $absorbee Champ → valeur.
 * @return array Les champs à écrire sur l'œuvre gardée (ceux qui changent).
 */
function er_oeuvre_meta_fusion( $garde, $absorbee ) {
	$ecrire = array();
	foreach ( $absorbee as $cle => $valeur ) {
		if ( '' === trim( (string) ( $garde[ $cle ] ?? '' ) ) && '' !== trim( (string) $valeur ) ) {
			$ecrire[ $cle ] = $valeur;
		}
	}
	return $ecrire;
}

/**
 * Les champs d'une œuvre, pour la fusion : ses métadonnées et sa présentation.
 *
 * @param int $oeuvre L'œuvre.
 * @return array
 */
function er_oeuvre_lire( $oeuvre ) {
	$t = get_term( (int) $oeuvre, 'er_oeuvre' );
	$c = array( 'description' => $t instanceof WP_Term ? (string) $t->description : '' );
	foreach ( array_keys( er_oeuvre_champs() ) as $cle ) {
		$c[ $cle ] = (string) get_term_meta( (int) $oeuvre, $cle, true );
	}
	return $c;
}

/**
 * Réunit deux œuvres : les éditions de la seconde passent à la première, ses champs complètent les manques, la seconde
 * disparaît. Un identifiant ne peut pas exister deux fois : la seconde rend les siens avant.
 *
 * @param int $garde    L'œuvre gardée.
 * @param int $absorbee L'œuvre réunie à la première.
 * @return int L'œuvre gardée, 0 si rien n'a été fait.
 */
function er_oeuvres_fusionner( $garde, $absorbee ) {
	$garde    = (int) $garde;
	$absorbee = (int) $absorbee;
	if ( ! $garde || ! $absorbee || $garde === $absorbee || ! get_term( $garde, 'er_oeuvre' ) instanceof WP_Term ) {
		return 0;
	}
	$ecrire = er_oeuvre_meta_fusion( er_oeuvre_lire( $garde ), er_oeuvre_lire( $absorbee ) );
	foreach ( er_oeuvre_editions( $absorbee, array( 'publish', 'draft', 'private' ) ) as $id ) {
		wp_set_object_terms( $id, array( $garde ), 'er_oeuvre', false );
		delete_post_meta( $id, 'er_oeuvre_detache' );
	}
	foreach ( get_objects_in_term( $absorbee, 'er_oeuvre' ) as $objet ) {
		// Les articles, rencontres et vidéos qui parlaient de la seconde parlent de la première.
		wp_set_object_terms( (int) $objet, array( $garde ), 'er_oeuvre', true );
	}
	// Son adresse, et celles qu'elle avait déjà gardées, mènent pour toujours à l'œuvre gardée.
	$fondue = get_term( $absorbee, 'er_oeuvre' );
	if ( $fondue instanceof WP_Term ) {
		er_termes_anciens_ajouter( $garde, array_merge( array( $fondue->slug ), er_termes_anciens( $absorbee ) ) );
	}
	// Son identifiant pérenne mène pour toujours à l'œuvre gardée (identifiants-perennes.php).
	if ( function_exists( 'er_id_fusionner' ) ) {
		er_id_fusionner( 'oeuvre', $absorbee, $garde );
	}
	// Ce que la gardée reprend garde sa source (provenance.php) : lue avant que l'absorbée ne disparaisse.
	$origine = function_exists( 'er_prov_lire' ) ? er_prov_lire( 'term', $absorbee ) : array();
	wp_delete_term( $absorbee, 'er_oeuvre' );
	if ( function_exists( 'er_prov_ouvrir' ) ) {
		er_prov_ouvrir( 'fusion', (string) $absorbee, 'sure' );
	}
	foreach ( $ecrire as $cle => $valeur ) {
		if ( 'description' === $cle ) {
			wp_update_term( $garde, 'er_oeuvre', array( 'description' => $valeur ) );
		} elseif ( 'er_provenance' !== $cle ) {
			update_term_meta( $garde, $cle, $valeur );
		}
	}
	if ( function_exists( 'er_prov_fermer' ) ) {
		er_prov_fermer();
		er_prov_fusionner( 'term', $absorbee, $garde, $origine );
	}
	return $garde;
}

/**
 * L'œuvre gardée quand deux se réunissent : celle qui a le plus d'éditions, puis celle qu'on a remplie à la main
 * (présentation, identifiants), puis la plus ancienne.
 *
 * @param array $a array( 'id', 'editions', 'remplie' ).
 * @param array $b Idem.
 * @return int
 */
function er_oeuvres_laquelle_garder( $a, $b ) {
	foreach ( array( 'editions', 'remplie' ) as $cle ) {
		if ( (int) $a[ $cle ] !== (int) $b[ $cle ] ) {
			return (int) $a[ $cle ] > (int) $b[ $cle ] ? (int) $a['id'] : (int) $b['id'];
		}
	}
	return min( (int) $a['id'], (int) $b['id'] );
}

/**
 * Relie deux livres : leurs œuvres n'en font plus qu'une.
 *
 * @param int $id    Le livre.
 * @param int $autre L'autre édition.
 * @return int L'œuvre commune, 0 si rien n'a été fait.
 */
function er_oeuvres_relier( $id, $autre ) {
	$a = er_oeuvre_propre( $id );
	$b = er_oeuvre_propre( $autre );
	if ( ! $a || ! $b ) {
		return 0;
	}
	if ( $a === $b ) {
		return $a;
	}
	$fiche = function ( $o ) {
		$c = er_oeuvre_lire( $o );
		return array(
			'id'       => $o,
			'editions' => count( er_oeuvre_editions( $o, array( 'publish', 'draft', 'private' ) ) ),
			'remplie'  => ( '' !== trim( $c['description'] ) || '' !== $c['er_wikidata'] || '' !== $c['er_bnf'] ) ? 1 : 0,
		);
	};
	$garde = er_oeuvres_laquelle_garder( $fiche( $a ), $fiche( $b ) );
	return er_oeuvres_fusionner( $garde, $garde === $a ? $b : $a );
}

/**
 * Détache un livre de son œuvre : il reçoit la sienne, et ne rejoindra plus les autres éditions d'office.
 *
 * @param int $id Le livre.
 * @return int Sa nouvelle œuvre.
 */
function er_oeuvre_detacher( $id ) {
	foreach ( er_oeuvre_soeurs( $id ) as $autre ) {
		er_oeuvres_refuser( $id, $autre );
	}
	wp_set_object_terms( (int) $id, array(), 'er_oeuvre', false );
	update_post_meta( (int) $id, 'er_oeuvre_detache', 1 );
	$l      = er_oeuvre_donnees_livre( $id );
	$titres = er_oeuvres_titres( array( (int) $id => $l ), array( (int) $id ) );
	$oeuvre = er_oeuvre_creer( $titres['fr'], $l['auteurs'], 'detachee', $titres['ru'] );
	if ( $oeuvre ) {
		wp_set_object_terms( (int) $id, array( $oeuvre ), 'er_oeuvre', false );
	}
	return $oeuvre;
}

/**
 * La clé d'une paire de livres, dans un ordre fixe.
 *
 * @param int $a Un livre.
 * @param int $b L'autre.
 */
function er_oeuvres_paire( $a, $b ) {
	return min( (int) $a, (int) $b ) . '-' . max( (int) $a, (int) $b );
}

/**
 * Garde le refus : « ces deux livres ne sont pas la même œuvre ». BerdIAev ne le proposera plus.
 *
 * @param int $a Un livre.
 * @param int $b L'autre.
 */
function er_oeuvres_refuser( $a, $b ) {
	$refus = (array) get_option( 'er_oeuvres_refus', array() );
	$refus[ er_oeuvres_paire( $a, $b ) ] = gmdate( 'Y-m-d' );
	update_option( 'er_oeuvres_refus', $refus, false );
}

/**
 * Les propositions de BerdIAev pour un livre, sans rien lire ni écrire : les livres des mêmes auteurs, d'une autre
 * œuvre, qui en sont probablement une autre édition, et pourquoi.
 *
 * - Mêmes auteurs, toujours (une œuvre n'a pas deux listes d'auteurs).
 * - Puis l'une de ces raisons, de la plus sûre à la moins sûre : le même titre uniforme (BnF, Sudoc), le même titre
 *   original sur leurs œuvres, le même titre entier (pas les volumes d'une série), ou la traduction par le titre
 *   français, les mêmes personnes « Autour de ».
 *
 * @param int   $id     Le livre.
 * @param array $livres Identifiant → er_oeuvre_donnees_livre() (le livre compris).
 * @param array $refus  Paires refusées (er_oeuvres_paire() → date).
 * @return array<int,array{id:int, raisons:string[], score:int}> Une proposition par œuvre, la meilleure d'abord.
 */
function er_oeuvres_candidats_calcul( $id, $livres, $refus = array() ) {
	$id = (int) $id;
	if ( empty( $livres[ $id ] ) || empty( $livres[ $id ]['auteurs'] ) ) {
		return array();
	}
	$moi   = $livres[ $id ];
	$cle    = fn( $t ) => er_cle_recherche( er_oeuvres_base( trim( (string) $t, " «»\"\t" ) ) );
	$entier = fn( $t ) => er_cle_recherche( html_entity_decode( trim( (string) $t, " «»\"\t" ), ENT_QUOTES, 'UTF-8' ) );
	$poids = array( 'uniforme' => 4, 'original' => 4, 'titre' => 3, 'autour' => 2 );
	$par   = array();
	foreach ( $livres as $autre => $l ) {
		$autre = (int) $autre;
		if ( $autre === $id || isset( $refus[ er_oeuvres_paire( $id, $autre ) ] ) ) {
			continue;
		}
		if ( ( (int) $moi['oeuvre'] && (int) $moi['oeuvre'] === (int) $l['oeuvre'] ) || (array) $l['auteurs'] !== (array) $moi['auteurs'] ) {
			continue;
		}
		$raisons = array();
		$meme_id = '' !== (string) ( $moi['uniforme_id'] ?? '' ) && (string) $moi['uniforme_id'] === (string) ( $l['uniforme_id'] ?? '' );
		if ( $meme_id || ( '' !== trim( (string) $moi['uniforme'] ) && $cle( $moi['uniforme'] ) === $cle( $l['uniforme'] ) ) ) {
			$raisons[] = 'uniforme';
		}
		if ( '' !== trim( (string) $moi['original'] ) && $cle( $moi['original'] ) === $cle( $l['original'] ) ) {
			$raisons[] = 'original';
		}
		// Les titres entiers : deux volumes (« tome 1 », « tome 2 ») ne sont pas deux éditions.
		$titres_moi   = array_filter( array( $entier( $moi['titre'] ), $entier( $moi['fr'] ) ), fn( $k ) => strlen( $k ) >= 4 );
		$titres_autre = array_filter( array( $entier( $l['titre'] ), $entier( $l['fr'] ) ), fn( $k ) => strlen( $k ) >= 4 );
		if ( array_intersect( $titres_moi, $titres_autre ) ) {
			$raisons[] = 'titre';
		}
		if ( $moi['autour'] && (array) $moi['autour'] === (array) $l['autour'] ) {
			$raisons[] = 'autour';
		}
		if ( ! $raisons ) {
			continue;
		}
		$score = array_sum( array_map( fn( $r ) => $poids[ $r ], $raisons ) );
		$o     = (int) $l['oeuvre'] ? 'o' . (int) $l['oeuvre'] : 'l' . $autre;
		if ( ! isset( $par[ $o ] ) || $score > $par[ $o ]['score'] ) {
			$par[ $o ] = array(
				'id'      => $autre,
				'raisons' => $raisons,
				'score'   => $score,
			);
		}
	}
	$liste = array_values( $par );
	usort( $liste, fn( $a, $b ) => array( $b['score'], $a['id'] ) <=> array( $a['score'], $b['id'] ) );
	return $liste;
}

/**
 * Les propositions de BerdIAev pour un livre (er_oeuvres_candidats_calcul()), sur le catalogue.
 *
 * @param int $id  Le livre.
 * @param int $max Combien au plus.
 * @return array
 */
function er_oeuvres_candidats( $id, $max = 3 ) {
	if ( ! er_oeuvre_eligible( $id ) ) {
		return array();
	}
	$moi = er_oeuvre_donnees_livre( $id );
	if ( ! $moi['auteurs'] ) {
		return array();
	}
	$livres = er_oeuvre_voisins( $id, $moi['auteurs'] );
	return array_slice( er_oeuvres_candidats_calcul( $id, $livres, (array) get_option( 'er_oeuvres_refus', array() ) ), 0, $max );
}

/**
 * L'œuvre choisie dans la liste « Changer d'œuvre » : « Titre — Auteur (n° 123) » → 123.
 *
 * @param string $texte Ce qui a été choisi ou tapé.
 */
function er_oeuvre_choix_id( $texte ) {
	return preg_match( '/\(n°\s*(\d+)\)\s*$/u', trim( (string) $texte ), $m ) ? (int) $m[1] : 0;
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
		$conflits = array_filter( $r['groupes'], fn( $g ) => count( $g['oeuvres'] ) > 1 && ! er_oeuvres_groupe_fusionnable( $g ) );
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
			$etat   = count( $g['oeuvres'] ) > 1 ? ( er_oeuvres_groupe_fusionnable( $g ) ? 'œuvres à fondre' : 'À REVOIR' ) : ( $g['oeuvres'] ? 'œuvre existante' : 'à créer' );
			if ( $poser && 'À REVOIR' !== $etat ) {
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
	 * Donne son œuvre à chaque livre qui n'en a pas : celle d'une édition déjà en rayon (les règles du regroupement),
	 * sinon la sienne.
	 */
	WP_CLI::add_command(
		'er oeuvres completer',
		function () {
			$rejoint = 0;
			$creees  = 0;
			$avant   = (int) wp_count_terms( array( 'taxonomy' => 'er_oeuvre', 'hide_empty' => false ) );
			foreach ( er_librairie_ids() as $id ) {
				if ( er_oeuvre_du_livre( $id ) || ! er_oeuvre_eligible( $id ) ) {
					continue;
				}
				$n = (int) wp_count_terms( array( 'taxonomy' => 'er_oeuvre', 'hide_empty' => false ) );
				if ( er_oeuvre_propre( $id ) ) {
					if ( (int) wp_count_terms( array( 'taxonomy' => 'er_oeuvre', 'hide_empty' => false ) ) > $n ) {
						++$creees;
					} else {
						++$rejoint;
					}
				}
			}
			if ( function_exists( 'er_continuer_perimer' ) ) {
				er_continuer_perimer();
			}
			WP_CLI::success( sprintf( '%d livres ont reçu leur œuvre, %d ont rejoint une œuvre existante ; %d œuvres avant, %d maintenant.', $creees, $rejoint, $avant, (int) wp_count_terms( array( 'taxonomy' => 'er_oeuvre', 'hide_empty' => false ) ) ) );
		}
	);

	/**
	 * L'aperçu de la zone de l'œuvre d'un livre, en HTML (sans la liste des œuvres) : pour la relire hors du
	 * back-office. wp er oeuvres apercu <slug du livre>.
	 *
	 * @param array $args Le slug du livre.
	 */
	WP_CLI::add_command(
		'er oeuvres apercu',
		function ( $args ) {
			$livre = get_page_by_path( (string) ( $args[0] ?? '' ), OBJECT, 'product' );
			if ( ! $livre || ! function_exists( 'er_fiche_oeuvre_zone' ) ) {
				WP_CLI::error( 'Pas de livre à ce slug.' );
			}
			ob_start();
			er_fiche_oeuvre_zone( (int) $livre->ID );
			WP_CLI::log( (string) preg_replace( '#<datalist id="er-fiche-oeuvres">.*?</datalist>#s', '', (string) ob_get_clean() ) );
		}
	);

	/**
	 * Défait « completer » : les œuvres propres à un livre, sauf celles qu'on a remplies depuis (une présentation, un
	 * titre, une date, un identifiant).
	 */
	WP_CLI::add_command(
		'er oeuvres retirer-propres',
		function () {
			$termes = get_terms(
				array(
					'taxonomy'   => 'er_oeuvre',
					'hide_empty' => false,
					'fields'     => 'ids',
					'meta_query' => array( array( 'key' => 'er_oeuvre_source', 'value' => 'propre' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			$n      = 0;
			$gardes = 0;
			foreach ( is_array( $termes ) ? $termes : array() as $t ) {
				$c = er_oeuvre_lire( (int) $t );
				unset( $c['er_titre_ru'] ); // Posé à la création, depuis le titre russe du livre.
				$remplie = array_filter( $c, fn( $v ) => '' !== trim( (string) $v ) );
				if ( $remplie ) {
					++$gardes;
					continue;
				}
				foreach ( er_oeuvre_editions( (int) $t, array( 'publish', 'draft', 'private' ) ) as $id ) {
					wp_set_object_terms( $id, array(), 'er_oeuvre', false );
				}
				if ( ! is_wp_error( wp_delete_term( (int) $t, 'er_oeuvre' ) ) ) {
					++$n;
				}
			}
			WP_CLI::success( sprintf( '%d œuvres propres retirées ; %d remplies depuis, gardées.', $n, $gardes ) );
		}
	);

	/**
	 * Le relevé des propositions de BerdIAev sur tout le catalogue : les paires de livres probablement de la même œuvre,
	 * et pourquoi. Rien ne change.
	 */
	WP_CLI::add_command(
		'er oeuvres a-relier',
		function () {
			$refus  = (array) get_option( 'er_oeuvres_refus', array() );
			$vues   = array();
			$noms   = array(
				'uniforme' => 'même titre uniforme',
				'original' => 'même titre original',
				'titre'    => 'même titre',
				'autour'   => 'mêmes personnes « Autour de »',
			);
			$titre  = fn( $id ) => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
			$lignes = array();
			foreach ( er_librairie_ids() as $id ) {
				foreach ( er_oeuvres_candidats( $id, 5 ) as $c ) {
					$p = er_oeuvres_paire( $id, $c['id'] );
					if ( isset( $vues[ $p ] ) ) {
						continue;
					}
					$vues[ $p ] = true;
					$lignes[]   = array( $c['score'], sprintf( '— %s  ⟷  %s · %s', $titre( $id ), $titre( $c['id'] ), implode( ', ', array_map( fn( $r ) => $noms[ $r ], $c['raisons'] ) ) ) );
				}
			}
			usort( $lignes, fn( $a, $b ) => $b[0] <=> $a[0] );
			WP_CLI::log( sprintf( '%d paires à relier (ou à refuser) ; %d refus gardés.', count( $lignes ), count( $refus ) ) );
			WP_CLI::log( '' );
			foreach ( $lignes as $l ) {
				WP_CLI::log( $l[1] );
			}
		}
	);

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
