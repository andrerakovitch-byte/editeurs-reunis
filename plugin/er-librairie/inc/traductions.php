<?php
/**
 * Les traductions d'une œuvre (23 déc. 2026, le modèle des bibliothèques, IFLA LRM) : entre l'œuvre (L'Archipel du
 * Goulag) et ses éditions (tel livre, tel ISBN), le texte qu'elles impriment, dans une langue, d'une main : le texte
 * russe, la traduction française de Geneviève Johannet, une version abrégée. Deux éditions du même texte (la grande et
 * la poche) partagent leur traduction.
 *
 * Une traduction est un terme caché du classement er_expression (Produits › Traductions), rattaché à ses éditions :
 * l'œuvre (er_oeuvre_id), les langues (er_langues, « fr », « ru+fr »), les traducteurs (er_traducteurs : des
 * personnes), le texte (er_texte : intégral, abrégé, extraits) et si c'est le texte original (er_original). Elle se
 * déduit du livre, jamais ne se saisit : dès qu'un livre change (son œuvre, sa langue, ses traducteurs, son texte), il
 * retrouve la sienne. Sans traducteur connu, un livre n'en reçoit une que si c'est le texte original (sa langue est la
 * langue originale de l'œuvre ; à défaut, le russe) : deux traductions inconnues ne se confondent pas.
 *
 * Toutes, d'un coup : wp er traductions completer [appliquer]. Ses données : /id/traduction/<n>, et l'export
 * traductions.csv / traductions.json.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_TRAD = 'er_expression';

add_action(
	'init',
	function () {
		register_taxonomy(
			ER_TRAD,
			'product',
			array(
				'labels'            => array(
					'name'          => __( 'Traductions', 'er-librairie' ),
					'singular_name' => __( 'Traduction', 'er-librairie' ),
					'menu_name'     => __( 'Traductions', 'er-librairie' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => true,
				'show_in_nav_menus' => false,
				'show_tagcloud'     => false,
				'show_in_rest'      => false,
				'show_admin_column' => false,
				'meta_box_cb'       => false,
				'hierarchical'      => false,
				'rewrite'           => false,
				'query_var'         => false,
			)
		);
	}
);

/**
 * La langue d'un texte en adjectif : « française » (une traduction), « français » (un texte), « russe ».
 *
 * @param string $code     Le code (fr, ru…).
 * @param bool   $masculin Pour « texte » plutôt que « traduction ».
 */
function er_trad_adjectif( $code, $masculin = false ) {
	$a = array(
		'fr' => array( __( 'française', 'er-librairie' ), __( 'français', 'er-librairie' ) ),
		'ru' => array( __( 'russe', 'er-librairie' ), __( 'russe', 'er-librairie' ) ),
		'en' => array( __( 'anglaise', 'er-librairie' ), __( 'anglais', 'er-librairie' ) ),
		'de' => array( __( 'allemande', 'er-librairie' ), __( 'allemand', 'er-librairie' ) ),
		'it' => array( __( 'italienne', 'er-librairie' ), __( 'italien', 'er-librairie' ) ),
		'uk' => array( __( 'ukrainienne', 'er-librairie' ), __( 'ukrainien', 'er-librairie' ) ),
		'cu' => array( __( 'slavonne', 'er-librairie' ), __( 'slavon', 'er-librairie' ) ),
	);
	return isset( $a[ $code ] ) ? $a[ $code ][ $masculin ? 1 : 0 ] : $code;
}

/**
 * Les noms d'une liste de personnes : « A », « A et B », « A, B et C ».
 *
 * @param string[] $noms Les noms.
 */
function er_trad_et( $noms ) {
	$noms = array_values( $noms );
	if ( count( $noms ) < 2 ) {
		return (string) ( $noms[0] ?? '' );
	}
	$dernier = array_pop( $noms );
	return implode( ', ', $noms ) . ' ' . __( 'et', 'er-librairie' ) . ' ' . $dernier;
}

/**
 * Le texte qu'imprime un livre, d'après sa fiche : de quoi retrouver (ou créer) sa traduction. Null, avec la raison,
 * quand on ne peut pas le dire.
 *
 * @param array $l œuvre (WP_Term), langues (codes), traducteurs (WP_Term[] des personnes), traducteurs_texte (le
 *                 champ libre, faute de personnes), texte (integral, abrege, extraits), langue_originale (code de
 *                 l'œuvre, ou ''), russe_traduit (un livre russe de cette œuvre a un traducteur).
 * @return array{cle: string, nom: string, langues: string, original: bool, texte: string, traducteurs: int[]}|array{raison: string}
 */
function er_trad_decrire( $l ) {
	$oeuvre = $l['oeuvre'] ?? null;
	if ( ! $oeuvre instanceof WP_Term ) {
		return array( 'raison' => 'sans œuvre' );
	}
	$langues = array_values( array_unique( array_filter( (array) ( $l['langues'] ?? array() ) ) ) );
	if ( ! $langues ) {
		return array( 'raison' => 'sans langue' );
	}
	$code        = implode( '+', $langues );
	$personnes   = (array) ( $l['traducteurs'] ?? array() );
	$libre       = trim( (string) ( $l['traducteurs_texte'] ?? '' ) );
	$texte       = in_array( $l['texte'] ?? '', array( 'abrege', 'extraits' ), true ) ? $l['texte'] : '';
	$originale   = (string) ( $l['langue_originale'] ?? '' );
	$traducteurs = array_map( fn( $p ) => (int) $p->term_id, $personnes );
	sort( $traducteurs );
	$original = ! $personnes && '' === $libre && 1 === count( $langues )
		&& ( '' !== $originale ? $originale === $langues[0] : ( 'ru' === $langues[0] && empty( $l['russe_traduit'] ) ) );
	if ( ! $personnes && '' === $libre && ! $original ) {
		return array( 'raison' => 'traducteur inconnu' );
	}
	$qui = $personnes ? 'p' . implode( ',', $traducteurs ) : ( '' !== $libre ? 't' . ( function_exists( 'er_cle_recherche' ) ? er_cle_recherche( $libre ) : mb_strtolower( $libre ) ) : 'original' );
	$nom = html_entity_decode( $oeuvre->name, ENT_QUOTES, 'UTF-8' ) . ' — ';
	if ( $original ) {
		/* translators: la langue, en adjectif (« russe »). */
		$nom .= sprintf( __( 'texte %s', 'er-librairie' ), er_trad_adjectif( $langues[0], true ) );
	} else {
		$noms = $personnes ? array_map( fn( $p ) => html_entity_decode( $p->name, ENT_QUOTES, 'UTF-8' ), $personnes ) : array( $libre );
		$nom .= count( $langues ) > 1
			? sprintf(
				/* translators: 1: les langues (« russe-française »), 2: les traducteurs. */
				__( 'édition bilingue %1$s, traduction de %2$s', 'er-librairie' ),
				implode( '-', array_map( 'er_trad_adjectif', $langues ) ),
				er_trad_et( $noms )
			)
			: sprintf(
				/* translators: 1: la langue (« française »), 2: les traducteurs. */
				__( 'traduction %1$s de %2$s', 'er-librairie' ),
				er_trad_adjectif( $langues[0] ),
				er_trad_et( $noms )
			);
	}
	if ( 'abrege' === $texte ) {
		$nom .= ', ' . ( $original ? __( 'abrégé', 'er-librairie' ) : __( 'abrégée', 'er-librairie' ) );
	} elseif ( 'extraits' === $texte ) {
		$nom .= ', ' . __( 'extraits', 'er-librairie' );
	}
	return array(
		'cle'         => $oeuvre->term_id . '|' . $code . '|' . $qui . '|' . $texte,
		'nom'         => $nom,
		'langues'     => $code,
		'original'    => $original,
		'texte'       => $texte,
		'traducteurs' => $traducteurs,
		'oeuvre'      => (int) $oeuvre->term_id,
	);
}

/**
 * Ce qu'il faut savoir d'un livre pour er_trad_decrire().
 *
 * @param int $id Le livre.
 */
function er_trad_lire_livre( $id ) {
	$oeuvre = function_exists( 'er_oeuvre_du_livre' ) ? er_oeuvre_du_livre( $id ) : null;
	$orig   = $oeuvre ? trim( (string) get_term_meta( $oeuvre->term_id, 'er_langue_originale', true ) ) : '';
	$code   = '' !== $orig && function_exists( 'er_ld_langue' ) ? er_ld_langue( sanitize_title( $orig ) ) : '';
	return array(
		'oeuvre'            => $oeuvre,
		'langues'           => function_exists( 'er_donnees_langues_livre' ) ? er_donnees_langues_livre( $id ) : array(),
		'traducteurs'       => function_exists( 'er_personnes_du_livre' ) ? er_personnes_du_livre( $id, 'er_traduction' ) : array(),
		'traducteurs_texte' => (string) get_post_meta( $id, 'er_traducteur', true ),
		'texte'             => (string) get_post_meta( $id, 'er_texte', true ),
		'langue_originale'  => is_string( $code ) ? $code : '',
		'russe_traduit'     => $oeuvre ? er_trad_russe_traduit( $oeuvre->term_id ) : false,
	);
}

/**
 * Une édition russe de cette œuvre a-t-elle un traducteur ? Alors le russe n'est pas sa langue originale.
 *
 * @param int $oeuvre L'œuvre.
 */
function er_trad_russe_traduit( $oeuvre ) {
	static $vu = array();
	if ( ! isset( $vu[ $oeuvre ] ) ) {
		$vu[ $oeuvre ] = false;
		foreach ( function_exists( 'er_oeuvre_editions' ) ? er_oeuvre_editions( $oeuvre, array( 'publish', 'draft', 'private' ) ) : array() as $e ) {
			if ( array( 'ru' ) === er_donnees_langues_livre( $e ) && er_personnes_du_livre( $e, 'er_traduction' ) ) {
				$vu[ $oeuvre ] = true;
			}
		}
	}
	return $vu[ $oeuvre ];
}

/**
 * La traduction qui porte cette clé, créée si besoin.
 *
 * @param array $d Ce que rend er_trad_decrire().
 * @return int Le terme, ou 0.
 */
function er_trad_trouver_ou_creer( $d ) {
	$deja = get_terms(
		array(
			'taxonomy'   => ER_TRAD,
			'hide_empty' => false,
			'fields'     => 'ids',
			'number'     => 1,
			'lang'       => '',
			'meta_query' => array( array( 'key' => 'er_cle', 'value' => $d['cle'] ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( $deja && ! is_wp_error( $deja ) ) {
		$id = (int) $deja[0];
		$t  = get_term( $id, ER_TRAD );
		if ( $t instanceof WP_Term && $t->name !== $d['nom'] ) {
			wp_update_term( $id, ER_TRAD, array( 'name' => $d['nom'] ) ); // Un traducteur renommé, une œuvre retitrée.
		}
		return $id;
	}
	$cree = wp_insert_term( $d['nom'], ER_TRAD, array( 'slug' => 'traduction-' . $d['oeuvre'] . '-' . substr( md5( $d['cle'] ), 0, 8 ) ) );
	if ( is_wp_error( $cree ) ) {
		return 0;
	}
	$id = (int) $cree['term_id'];
	foreach ( array(
		'er_cle'         => $d['cle'],
		'er_oeuvre_id'   => $d['oeuvre'],
		'er_langues'     => $d['langues'],
		'er_original'    => $d['original'] ? '1' : '',
		'er_texte'       => $d['texte'],
		'er_traducteurs' => implode( ',', $d['traducteurs'] ),
	) as $cle => $valeur ) {
		update_term_meta( $id, $cle, $valeur );
	}
	return $id;
}

/**
 * Rattache un livre à sa traduction (ou l'en détache, si elle ne se dit plus).
 *
 * @param int  $id        Le livre.
 * @param bool $appliquer Écrire, sinon seulement dire.
 * @return array La description (er_trad_decrire), avec « avant » : la traduction qu'il avait.
 */
function er_trad_rattacher( $id, $appliquer = true ) {
	$d      = er_trad_decrire( er_trad_lire_livre( $id ) );
	$avant  = wp_get_post_terms( $id, ER_TRAD, array( 'fields' => 'ids' ) );
	$avant  = is_wp_error( $avant ) ? array() : array_map( 'intval', $avant );
	$d['avant'] = $avant;
	if ( ! $appliquer ) {
		return $d;
	}
	$terme = isset( $d['cle'] ) ? er_trad_trouver_ou_creer( $d ) : 0;
	if ( array( $terme ) !== $avant && ( $terme || $avant ) ) {
		wp_set_object_terms( $id, $terme ? array( $terme ) : array(), ER_TRAD );
	}
	foreach ( array_diff( $avant, array( $terme ) ) as $vieille ) {
		$t = get_term( $vieille, ER_TRAD );
		if ( $t instanceof WP_Term && 0 === (int) $t->count ) {
			wp_delete_term( $vieille, ER_TRAD ); // Plus aucune édition : elle n'existe plus (son identifiant répond 410).
		}
	}
	$d['terme'] = $terme;
	return $d;
}

// Un livre qui change (son œuvre, sa langue, ses traducteurs, son texte) retrouve sa traduction, à la fin de la page.
add_action(
	'set_object_terms',
	function ( $id, $termes, $tt_ids, $taxonomie ) {
		if ( in_array( $taxonomie, array( 'er_oeuvre', 'langue', 'er_traduction' ), true ) && 'product' === get_post_type( $id ) ) {
			$GLOBALS['er_trad_a_revoir'][ (int) $id ] = true;
		}
	},
	30,
	4
);
foreach ( array( 'added_post_meta', 'updated_post_meta' ) as $er_trad_crochet ) {
	add_action(
		$er_trad_crochet,
		function ( $mid, $id, $cle ) {
			if ( in_array( $cle, array( 'er_texte', 'er_traducteur' ), true ) ) {
				$GLOBALS['er_trad_a_revoir'][ (int) $id ] = true;
			}
		},
		10,
		3
	);
}
unset( $er_trad_crochet );
add_action(
	'shutdown',
	function () {
		if ( empty( $GLOBALS['er_trad_a_revoir'] ) || ! taxonomy_exists( ER_TRAD ) ) {
			return;
		}
		foreach ( array_keys( $GLOBALS['er_trad_a_revoir'] ) as $id ) {
			if ( 'product' === get_post_type( $id ) ) {
				er_trad_rattacher( $id );
			}
		}
		$GLOBALS['er_trad_a_revoir'] = array();
	}
);

/* Ses données ----------------------------------------------------------------------------------------------------- */

/**
 * Une traduction, en bref, pour la fiche d'un livre.
 *
 * @param WP_Term $t La traduction.
 */
function er_trad_courte( $t ) {
	$ids = array_filter( array_map( 'intval', explode( ',', (string) get_term_meta( $t->term_id, 'er_traducteurs', true ) ) ) );
	return array(
		'id'          => (int) $t->term_id,
		'uri'         => function_exists( 'er_id_uri' ) ? er_id_uri( 'traduction', $t->term_id ) : '',
		'nom'         => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
		'langues'     => array_values( array_filter( explode( '+', (string) get_term_meta( $t->term_id, 'er_langues', true ) ) ) ),
		'original'    => '1' === (string) get_term_meta( $t->term_id, 'er_original', true ),
		'texte'       => (string) get_term_meta( $t->term_id, 'er_texte', true ),
		'traducteurs' => array_values(
			array_filter(
				array_map(
					function ( $p ) {
						$p = get_term( $p, 'auteur' );
						return $p instanceof WP_Term && function_exists( 'er_donnees_personne_courte' ) ? er_donnees_personne_courte( $p ) : null;
					},
					$ids
				)
			)
		),
	);
}

/**
 * Une traduction, telle qu'elle sort du site (l'export) : en plus, son œuvre et ses éditions.
 *
 * @param WP_Term $t La traduction.
 */
function er_trad_donnees( $t ) {
	$o        = get_term( (int) get_term_meta( $t->term_id, 'er_oeuvre_id', true ), 'er_oeuvre' );
	$editions = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'publish',
			'numberposts' => 200,
			'fields'      => 'ids',
			'lang'        => '',
			'tax_query'   => array( array( 'taxonomy' => ER_TRAD, 'terms' => array( (int) $t->term_id ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return array_merge(
		er_trad_courte( $t ),
		array(
			'oeuvre'   => $o instanceof WP_Term ? array(
				'id'    => (int) $o->term_id,
				'uri'   => function_exists( 'er_id_uri' ) ? er_id_uri( 'oeuvre', $o->term_id ) : '',
				'titre' => html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' ),
			) : null,
			'editions' => array_map(
				fn( $e ) => array(
					'id'  => (int) $e,
					'uri' => function_exists( 'er_id_uri' ) ? er_id_uri( 'livre', $e ) : '',
				),
				array_map( 'intval', $editions )
			),
		)
	);
}

/**
 * Les traductions qui ont au moins une édition publiée, pour l'export.
 *
 * @return WP_Term[]
 */
function er_trad_toutes() {
	$t = get_terms(
		array(
			'taxonomy'   => ER_TRAD,
			'hide_empty' => true,
			'lang'       => '',
			'orderby'    => 'term_id',
		)
	);
	return is_wp_error( $t ) ? array() : array_values( array_filter( $t, fn( $x ) => er_trad_donnees( $x )['editions'] ) );
}

/**
 * Une traduction en JSON-LD (/id/traduction/<n>) : une œuvre (CreativeWork) traduite d'une autre, par ses
 * traducteurs, dans sa langue, et ses éditions.
 *
 * @param WP_Term $t La traduction.
 */
function er_trad_ld( $t ) {
	$d    = er_trad_donnees( $t );
	$code = count( $d['langues'] ) > 1 ? $d['langues'] : ( $d['langues'][0] ?? '' );
	$lien = $d['oeuvre'] ? array( '@id' => $d['oeuvre']['uri'] ) : '';
	return array_filter(
		array(
			'@type'             => 'CreativeWork',
			'name'              => $d['nom'],
			'inLanguage'        => $code,
			'translationOfWork' => $d['original'] ? '' : $lien,
			'exampleOfWork'     => $d['original'] ? $lien : '',
			'translator'        => array_map( fn( $p ) => array( '@id' => $p['uri'] ), $d['traducteurs'] ),
			'abridged'          => 'abrege' === $d['texte'] ? true : '',
			'workExample'       => array_map( fn( $e ) => array( '@id' => $e['uri'] ), $d['editions'] ),
			'url'               => function_exists( 'er_id_page' ) ? er_id_page( $t ) : '',
		),
		fn( $v ) => '' !== $v && array() !== $v
	);
}

add_filter(
	'er_id_donnees',
	function ( $d, $genre, $f ) {
		return 'traduction' === $genre && $f instanceof WP_Term ? er_trad_ld( $f ) : $d;
	},
	10,
	3
);

/* Toutes, d'un coup ----------------------------------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Les traductions de tous les livres : wp er traductions completer [appliquer].
	 *
	 * @param array $args « appliquer ».
	 */
	WP_CLI::add_command(
		'er traductions completer',
		function ( $args ) {
			$appliquer = in_array( 'appliquer', $args, true );
			$ids       = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => array( 'publish', 'draft', 'private' ),
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'lang'           => '',
				)
			);
			$raisons   = array();
			$cles      = array();
			$changes   = 0;
			foreach ( $ids as $id ) {
				$d = er_trad_rattacher( (int) $id, $appliquer );
				if ( isset( $d['raison'] ) ) {
					$raisons[ $d['raison'] ] = ( $raisons[ $d['raison'] ] ?? 0 ) + 1;
					continue;
				}
				$cles[ $d['cle'] ][] = (int) $id;
				if ( $appliquer && array( $d['terme'] ) !== $d['avant'] ) {
					++$changes;
				}
			}
			$partagees = array_filter( $cles, fn( $l ) => count( $l ) > 1 );
			WP_CLI::log( sprintf( '%d livres ont une traduction, en %d traductions (%d partagées par plusieurs éditions).', array_sum( array_map( 'count', $cles ) ), count( $cles ), count( $partagees ) ) );
			foreach ( $raisons as $r => $n ) {
				WP_CLI::log( sprintf( '  %d sans traduction : %s', $n, $r ) );
			}
			WP_CLI::success( $appliquer ? sprintf( '%d livres rattachés ou changés.', $changes ) : 'Rien d’écrit : « appliquer » pour le faire.' );
		}
	);
}
