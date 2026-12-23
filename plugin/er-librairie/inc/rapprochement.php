<?php
/**
 * Le service de rapprochement (23 déc. 2026) : une bibliothèque, un chercheur, une autre base confronte sa liste de
 * noms ou de titres aux fiches du site, dans OpenRefine ou tout outil qui parle la « Reconciliation Service API »
 * (version 0.2 du groupe du W3C). Il reçoit pour chaque ligne les fiches candidates, avec leur identifiant pérenne
 * (identifiants-perennes.php) et un score ; puis il peut demander leurs données (Wikidata, BnF, dates, ISBN…).
 *
 * Adresse : /wp-json/er/v1/rapprocher. Les noms se comparent comme dans la recherche du site (er_cle_recherche : sans
 * accents, les deux alphabets, les transcriptions françaises et anglaises ramenées à une forme commune), sur toutes
 * les graphies d'une personne et tous les titres d'une œuvre.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les genres qu'on peut rapprocher, et leur nom.
 */
function er_rap_types() {
	return array(
		'personne' => __( 'Personne', 'er-librairie' ),
		'oeuvre'   => __( 'Œuvre', 'er-librairie' ),
		'livre'    => __( 'Livre (une édition)', 'er-librairie' ),
	);
}

/**
 * Les données qu'on peut demander pour une fiche, par genre : clé → nom.
 */
function er_rap_proprietes() {
	return array(
		'personne' => array(
			'uri'       => 'Identifiant pérenne',
			'url'       => 'Page',
			'wikidata'  => 'Wikidata',
			'bnf'       => 'BnF',
			'viaf'      => 'VIAF',
			'idref'     => 'IdRef',
			'isni'      => 'ISNI',
			'naissance' => 'Naissance',
			'mort'      => 'Mort',
			'graphies'  => 'Autres graphies',
		),
		'oeuvre'   => array(
			'uri'               => 'Identifiant pérenne',
			'url'               => 'Page',
			'wikidata'          => 'Wikidata',
			'bnf'               => 'BnF',
			'premiere_parution' => 'Première parution',
			'langue_originale'  => 'Langue originale',
			'titre_ru'          => 'Titre russe',
		),
		'livre'    => array(
			'uri'     => 'Identifiant pérenne',
			'url'     => 'Page',
			'isbn'    => 'ISBN',
			'annee'   => 'Année',
			'editeur' => 'Éditeur',
			'pages'   => 'Pages',
			'oeuvre'  => 'Œuvre (identifiant pérenne)',
		),
	);
}

/**
 * Les mots d'une clé de recherche.
 *
 * @param string $cle La clé.
 * @return string[]
 */
function er_rap_mots( $cle ) {
	return array_values( array_filter( explode( ' ', (string) $cle ), 'strlen' ) );
}

/**
 * Le score d'une fiche pour une requête, de 0 à 100 : la clé exacte, 100 ; tous les mots de la requête dans la fiche
 * (« Soljenitsyne » pour « Alexandre Soljenitsyne »), ou tous ceux de la fiche dans la requête, un peu moins à chaque
 * mot de trop ; sinon la part des mots communs.
 *
 * @param string   $cle  La clé de la requête (er_cle_recherche).
 * @param string[] $cles Les clés de la fiche (son nom, ses graphies, ses titres).
 */
function er_rap_score( $cle, $cles ) {
	$q     = er_rap_mots( $cle );
	$mieux = 0;
	if ( ! $q ) {
		return 0;
	}
	foreach ( $cles as $c ) {
		if ( $c === $cle ) {
			return 100;
		}
		$f = er_rap_mots( $c );
		if ( ! $f ) {
			continue;
		}
		$communs = count( array_intersect( $q, $f ) );
		if ( count( $q ) === $communs ) {
			$s = 90 - 5 * ( count( $f ) - $communs );
		} elseif ( count( $f ) === $communs ) {
			$s = 85 - 5 * ( count( $q ) - $communs );
		} else {
			$s = (int) round( 70 * $communs / max( count( $q ), count( $f ) ) );
		}
		$mieux = max( $mieux, $s );
	}
	return max( 0, $mieux );
}

/**
 * Le score corrigé par les données jointes à la requête : une année ou un identifiant qui concorde le confirme, une
 * année qui contredit l'abaisse.
 *
 * @param int   $score      Le score des noms.
 * @param array $fiche      La fiche de l'index (ses données).
 * @param array $proprietes Les données de la requête : [ pid => valeur ].
 */
function er_rap_corriger( $score, $fiche, $proprietes ) {
	foreach ( $proprietes as $pid => $v ) {
		$v = trim( (string) $v );
		$f = trim( (string) ( $fiche[ $pid ] ?? '' ) );
		if ( '' === $v || '' === $f ) {
			continue;
		}
		if ( in_array( $pid, array( 'wikidata', 'bnf', 'isbn' ), true ) ) {
			$egal = strtoupper( preg_replace( '/[^0-9A-Za-z]/', '', $v ) ) === strtoupper( preg_replace( '/[^0-9A-Za-z]/', '', $f ) );
			$score = $egal ? 100 : $score - 30;
		} elseif ( in_array( $pid, array( 'naissance', 'mort', 'annee', 'premiere_parution' ), true ) ) {
			preg_match( '/\d{4}/', $v, $a );
			preg_match( '/\d{4}/', $f, $b );
			if ( $a && $b ) {
				$score = $a[0] === $b[0] ? min( 100, $score + 5 ) : $score - 40;
			}
		} elseif ( 'auteur' === $pid ) {
			$score = er_rap_score( er_cle_recherche( $v ), (array) ( $fiche['auteurs_cles'] ?? array() ) ) >= 85 ? min( 100, $score + 5 ) : $score - 20;
		}
	}
	return max( 0, min( 100, $score ) );
}

/**
 * L'index d'un genre : une ligne par fiche, avec ses clés de recherche et les données qui servent à juger. Gardé une
 * demi-journée ; refait quand une fiche change.
 *
 * @param string $type personne, oeuvre ou livre.
 * @return array[]
 */
function er_rap_index( $type ) {
	$cache = get_transient( 'er_rap_index_' . $type );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$index = array();
	if ( 'personne' === $type ) {
		foreach ( get_terms( array( 'taxonomy' => 'auteur', 'hide_empty' => false, 'lang' => '' ) ) as $t ) {
			$graphies = function_exists( 'er_autres_graphies' ) ? er_autres_graphies( $t->term_id ) : array();
			$ids      = function_exists( 'er_donnees_ids_personne' ) ? er_donnees_ids_personne( $t->term_id ) : array();
			$nai      = function_exists( 'er_ld_date_lieu' ) ? er_ld_date_lieu( get_term_meta( $t->term_id, 'er_naissance', true ) )['date'] : '';
			$mort     = function_exists( 'er_ld_date_lieu' ) ? er_ld_date_lieu( get_term_meta( $t->term_id, 'er_deces', true ) )['date'] : '';
			$index[]  = array(
				'id'        => (int) $t->term_id,
				'nom'       => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
				'cles'      => array_values( array_unique( array_filter( array_map( 'er_cle_recherche', array_merge( array( $t->name ), $graphies ) ) ) ) ),
				'wikidata'  => $ids['wikidata'] ?? '',
				'bnf'       => $ids['bnf'] ?? '',
				'naissance' => substr( (string) $nai, 0, 4 ),
				'mort'      => substr( (string) $mort, 0, 4 ),
				'livres'    => (int) $t->count,
			);
		}
	} elseif ( 'oeuvre' === $type ) {
		foreach ( get_terms( array( 'taxonomy' => 'er_oeuvre', 'hide_empty' => false ) ) as $o ) {
			$titres  = array( $o->name );
			foreach ( array( 'er_titre_ru', 'er_titre_en', 'er_titre_original' ) as $cle ) {
				$titres[] = (string) get_term_meta( $o->term_id, $cle, true );
			}
			$auteurs = function_exists( 'er_oeuvre_auteurs' ) ? er_oeuvre_auteurs( $o->term_id ) : array();
			$index[] = array(
				'id'                => (int) $o->term_id,
				'nom'               => html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' ),
				'cles'              => array_values( array_unique( array_filter( array_map( 'er_cle_recherche', $titres ) ) ) ),
				'auteurs'           => implode( ', ', wp_list_pluck( $auteurs, 'name' ) ),
				'auteurs_cles'      => array_map( fn( $a ) => er_cle_recherche( $a->name ), $auteurs ),
				'wikidata'          => (string) get_term_meta( $o->term_id, 'er_wikidata', true ),
				'bnf'               => (string) get_term_meta( $o->term_id, 'er_bnf', true ),
				'premiere_parution' => (string) get_term_meta( $o->term_id, 'er_premiere_parution', true ),
			);
		}
	} elseif ( 'livre' === $type ) {
		foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 'lang' => '' ) ) as $p ) {
			$auteurs = wp_get_post_terms( $p->ID, 'auteur' );
			$auteurs = is_wp_error( $auteurs ) ? array() : $auteurs;
			$produit = function_exists( 'wc_get_product' ) ? wc_get_product( $p->ID ) : null;
			$index[] = array(
				'id'           => (int) $p->ID,
				'nom'          => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
				'cles'         => array_values( array_unique( array_filter( array_map( 'er_cle_recherche', array( $p->post_title, (string) get_post_meta( $p->ID, 'er_titre_fr', true ) ) ) ) ) ),
				'auteurs'      => implode( ', ', wp_list_pluck( $auteurs, 'name' ) ),
				'auteurs_cles' => array_map( fn( $a ) => er_cle_recherche( $a->name ), $auteurs ),
				'isbn'         => $produit && function_exists( 'er_isbn' ) ? er_isbn( $produit ) : '',
				'annee'        => function_exists( 'er_nouveaute_annee' ) ? (string) er_nouveaute_annee( $p->ID ) : '',
			);
		}
	}
	set_transient( 'er_rap_index_' . $type, $index, 12 * HOUR_IN_SECONDS );
	return $index;
}

foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $er_crochet ) {
	add_action(
		$er_crochet,
		function ( $id, $tt, $taxonomie ) {
			if ( 'auteur' === $taxonomie ) {
				delete_transient( 'er_rap_index_personne' );
			} elseif ( 'er_oeuvre' === $taxonomie ) {
				delete_transient( 'er_rap_index_oeuvre' );
			}
		},
		10,
		3
	);
}
add_action(
	'save_post_product',
	function () {
		delete_transient( 'er_rap_index_livre' );
	}
);

/**
 * La description d'une fiche candidate, pour qui choisit : les années d'une personne, l'auteur et la date d'une œuvre
 * ou d'un livre.
 *
 * @param string $type  Le genre.
 * @param array  $fiche La fiche de l'index.
 */
function er_rap_description( $type, $fiche ) {
	if ( 'personne' === $type ) {
		return trim( ( $fiche['naissance'] ?? '' ) . ( '' !== ( $fiche['naissance'] ?? '' ) || '' !== ( $fiche['mort'] ?? '' ) ? '–' : '' ) . ( $fiche['mort'] ?? '' ), '–' );
	}
	return implode( ', ', array_filter( array( $fiche['auteurs'] ?? '', $fiche['premiere_parution'] ?? $fiche['annee'] ?? '', $fiche['isbn'] ?? '' ) ) );
}

/**
 * Répond à une requête de rapprochement.
 *
 * @param array $q La requête : query, type, limit, properties ([ { pid, v } ]).
 * @return array{result: array}
 */
function er_rap_repondre( $q ) {
	$types = er_rap_types();
	$type  = isset( $q['type'] ) && isset( $types[ (string) $q['type'] ] ) ? (string) $q['type'] : 'personne';
	$cle   = er_cle_recherche( (string) ( $q['query'] ?? '' ) );
	$props = array();
	foreach ( (array) ( $q['properties'] ?? array() ) as $p ) {
		if ( isset( $p['pid'] ) ) {
			$props[ (string) $p['pid'] ] = is_array( $p['v'] ?? null ) ? (string) ( $p['v']['id'] ?? reset( $p['v'] ) ) : (string) ( $p['v'] ?? '' );
		}
	}
	$limite    = max( 1, min( 25, (int) ( $q['limit'] ?? 5 ) ) );
	$candidats = array();
	foreach ( er_rap_index( $type ) as $fiche ) {
		$s = er_rap_score( $cle, $fiche['cles'] );
		if ( $props ) {
			$s = er_rap_corriger( $s, $fiche, $props );
		}
		if ( $s >= 40 ) {
			$candidats[] = array( $s, $fiche );
		}
	}
	usort( $candidats, fn( $a, $b ) => $b[0] <=> $a[0] ?: ( ( $b[1]['livres'] ?? 0 ) <=> ( $a[1]['livres'] ?? 0 ) ) );
	$candidats = array_slice( $candidats, 0, $limite );
	$resultat  = array();
	foreach ( $candidats as $i => list( $s, $fiche ) ) {
		// Sûr : un score parfait, seul en tête (le suivant loin derrière).
		$seul       = ! isset( $candidats[ $i + 1 ] ) || $candidats[ $i + 1 ][0] <= $s - 10;
		$resultat[] = array(
			'id'          => $type . '/' . $fiche['id'],
			'name'        => $fiche['nom'],
			'type'        => array(
				array(
					'id'   => $type,
					'name' => $types[ $type ],
				),
			),
			'score'       => $s,
			'match'       => 0 === $i && $s >= 95 && $seul,
			'description' => er_rap_description( $type, $fiche ),
		);
	}
	return array( 'result' => $resultat );
}

/**
 * Les données demandées pour des fiches (l'extension de données de l'API) : [ identifiant => [ propriété => valeurs ] ].
 *
 * @param array $ids        Les identifiants (« personne/86 »).
 * @param array $proprietes Les propriétés demandées ([ { id } ]).
 */
function er_rap_etendre( $ids, $proprietes ) {
	$toutes = er_rap_proprietes();
	$meta   = array();
	$lignes = array();
	foreach ( (array) $ids as $id ) {
		$g = function_exists( 'er_id_lire' ) ? er_id_lire( (string) $id ) : null;
		if ( ! $g || ! isset( $toutes[ $g[0] ] ) ) {
			continue;
		}
		$d = 'personne' === $g[0] ? er_donnees_personne( $g[1] ) : ( 'oeuvre' === $g[0] ? er_donnees_oeuvre( $g[1] ) : er_donnees_livre( $g[1] ) );
		$ligne = array();
		foreach ( (array) $proprietes as $p ) {
			$pid = (string) ( $p['id'] ?? '' );
			if ( ! isset( $toutes[ $g[0] ][ $pid ] ) ) {
				continue;
			}
			$meta[ $pid ] = array( 'id' => $pid, 'name' => $toutes[ $g[0] ][ $pid ] );
			$v            = $d[ $pid ] ?? '';
			if ( 'editeur' === $pid && is_array( $v ) ) {
				$v = $v['nom'] ?? '';
			} elseif ( 'oeuvre' === $pid && is_array( $v ) ) {
				$v = function_exists( 'er_id_uri' ) ? er_id_uri( 'oeuvre', (int) ( $v['id'] ?? 0 ) ) : '';
			}
			$ligne[ $pid ] = array_map( fn( $x ) => array( 'str' => (string) $x ), array_values( array_filter( (array) $v, fn( $x ) => '' !== (string) $x && null !== $x ) ) );
		}
		$lignes[ (string) $id ] = $ligne;
	}
	return array(
		'meta' => array_values( $meta ),
		'rows' => (object) $lignes,
	);
}

/**
 * La présentation du service (ce qu'OpenRefine lit en premier).
 */
function er_rap_manifeste() {
	$base  = function_exists( 'er_id_base' ) ? er_id_base() : home_url( '/id/' );
	$types = array();
	foreach ( er_rap_types() as $id => $nom ) {
		$types[] = array(
			'id'   => $id,
			'name' => $nom,
		);
	}
	return array(
		'versions'        => array( '0.2' ),
		'name'            => 'Les Éditeurs réunis, YMCA-Press : personnes, œuvres, livres',
		'identifierSpace' => $base,
		'schemaSpace'     => 'http://schema.org/',
		'defaultTypes'    => $types,
		'view'            => array( 'url' => $base . '{{id}}' ),
		'extend'          => array(
			'propose_properties' => array(
				'service_url'  => rest_url( 'er/v1' ),
				'service_path' => '/rapprocher/proprietes',
			),
			'property_settings'  => array(),
		),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'er/v1',
			'/rapprocher',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$queries = $r->get_param( 'queries' );
					$extend  = $r->get_param( 'extend' );
					if ( null !== $queries ) {
						$queries = is_string( $queries ) ? json_decode( $queries, true ) : $queries;
						$reponse = array();
						foreach ( is_array( $queries ) ? array_slice( $queries, 0, 50, true ) : array() as $cle => $q ) {
							$reponse[ (string) $cle ] = er_rap_repondre( (array) $q );
						}
						return rest_ensure_response( (object) $reponse );
					}
					if ( null !== $extend ) {
						$extend = is_string( $extend ) ? json_decode( $extend, true ) : $extend;
						return rest_ensure_response( er_rap_etendre( (array) ( $extend['ids'] ?? array() ), (array) ( $extend['properties'] ?? array() ) ) );
					}
					return rest_ensure_response( er_rap_manifeste() );
				},
			)
		);
		register_rest_route(
			'er/v1',
			'/rapprocher/proprietes',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$type  = (string) $r->get_param( 'type' );
					$toutes = er_rap_proprietes();
					$type  = isset( $toutes[ $type ] ) ? $type : 'personne';
					$props = array();
					foreach ( $toutes[ $type ] as $id => $nom ) {
						$props[] = array(
							'id'   => $id,
							'name' => $nom,
						);
					}
					return rest_ensure_response(
						array(
							'type'       => $type,
							'properties' => $props,
						)
					);
				},
			)
		);
	}
);
