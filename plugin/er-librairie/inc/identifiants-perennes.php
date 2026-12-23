<?php
/**
 * Les identifiants pérennes (23 déc. 2026, André : « la meilleure base de données ordonnée de tout l'internet »).
 *
 * Chaque fiche a un identifiant qui ne change jamais, indépendant de son adresse lisible (qui suit le nom) :
 * https://…/id/personne/86, /id/oeuvre/12, /id/livre/2345, /id/traduction/7, /id/editeur/5, /id/rencontre/…,
 * /id/exposition/…, /id/article/…, /id/video/…, /id/exemplaire/…. C'est l'identifiant des données structurées (@id),
 * des exports et du service de rapprochement, celui qu'on cite et que Wikidata peut porter.
 *
 * - /id/<genre>/<n> renvoie à la page (303, l'usage des données liées : l'identifiant nomme la chose, la page la
 *   décrit) ; avec « .json », ou à qui demande du JSON-LD, il donne les données de la fiche.
 * - Une fiche fondue dans une autre (deux fiches pour une personne, une œuvre) : son identifiant mène pour toujours à
 *   la fiche gardée (301). Une fiche supprimée : 410, « elle a existé ».
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les genres de fiches : genre → [ term ou post, classement ou type de contenu ].
 *
 * @return array<string,array{0:string,1:string}>
 */
function er_id_genres() {
	return array(
		'personne'   => array( 'term', 'auteur' ),
		'oeuvre'     => array( 'term', 'er_oeuvre' ),
		'traduction' => array( 'term', 'er_expression' ),
		'editeur'    => array( 'term', 'er_editeur' ),
		'livre'      => array( 'post', 'product' ),
		'exemplaire' => array( 'post', 'er_exemplaire' ),
		'rencontre'  => array( 'post', 'er_evenement' ),
		'exposition' => array( 'post', 'er_exposition' ),
		'article'    => array( 'post', 'post' ),
		'video'      => array( 'post', 'er_media' ),
	);
}

/**
 * L'adresse de base des identifiants : celle du site, sans la langue (un identifiant n'a pas de langue).
 */
function er_id_base() {
	return untrailingslashit( (string) get_option( 'home' ) ) . '/id/';
}

/**
 * L'identifiant pérenne d'une fiche.
 *
 * @param string $genre personne, oeuvre, livre…
 * @param int    $n     Son numéro (l'identifiant de WordPress).
 */
function er_id_uri( $genre, $n ) {
	return (int) $n > 0 && isset( er_id_genres()[ $genre ] ) ? er_id_base() . $genre . '/' . (int) $n : '';
}

/**
 * Le genre et le numéro d'une fiche (un terme ou un contenu), ou null.
 *
 * @param WP_Term|WP_Post $objet La fiche.
 * @return array{0:string,1:int}|null
 */
function er_id_de( $objet ) {
	foreach ( er_id_genres() as $genre => list( $sorte, $nom ) ) {
		if ( 'term' === $sorte && $objet instanceof WP_Term && $objet->taxonomy === $nom ) {
			return array( $genre, (int) $objet->term_id );
		}
		if ( 'post' === $sorte && $objet instanceof WP_Post && $objet->post_type === $nom ) {
			return array( $genre, (int) $objet->ID );
		}
	}
	return null;
}

/**
 * L'identifiant pérenne d'une fiche donnée par son objet ('' s'il n'en a pas).
 *
 * @param WP_Term|WP_Post $objet La fiche.
 */
function er_id_uri_de( $objet ) {
	$g = er_id_de( $objet );
	return $g ? er_id_uri( $g[0], $g[1] ) : '';
}

/**
 * Lit un identifiant pérenne (« https://…/id/personne/86 », « personne/86 ») : [ genre, numéro ], ou null.
 *
 * @param string $texte L'identifiant.
 */
function er_id_lire( $texte ) {
	if ( preg_match( '#(?:^|/id/)([a-z]+)/(\d+)(?:\.json)?/?$#', trim( (string) $texte ), $m ) && isset( er_id_genres()[ $m[1] ] ) ) {
		return array( $m[1], (int) $m[2] );
	}
	return null;
}

/* Ce que deviennent les fiches ------------------------------------------------------------------------------- */

/**
 * Le registre des fiches fondues ou supprimées : « genre:numéro » → numéro de la fiche gardée, ou 0 (supprimée).
 *
 * @param array|null $nouveau Le registre à écrire, ou null pour le lire.
 */
function er_id_suivis( $nouveau = null ) {
	if ( null !== $nouveau ) {
		update_option( 'er_ids_suivis', $nouveau, false );
		return $nouveau;
	}
	$r = get_option( 'er_ids_suivis', array() );
	return is_array( $r ) ? $r : array();
}

/**
 * Une fiche fondue dans une autre : son identifiant mènera à la fiche gardée.
 *
 * @param string $genre  Le genre.
 * @param int    $fondue La fiche fondue.
 * @param int    $gardee La fiche gardée.
 */
function er_id_fusionner( $genre, $fondue, $gardee ) {
	$r = er_id_suivis();
	$r[ $genre . ':' . (int) $fondue ] = (int) $gardee;
	// Celles qui menaient déjà à la fondue mènent à la gardée.
	foreach ( $r as $cle => $vers ) {
		if ( 0 === strpos( $cle, $genre . ':' ) && (int) $vers === (int) $fondue ) {
			$r[ $cle ] = (int) $gardee;
		}
	}
	er_id_suivis( $r );
}

/**
 * Où mène un identifiant qui n'a plus sa fiche : le numéro de la fiche gardée, 0 si elle a été supprimée, null si on
 * ne la connaît pas.
 *
 * @param array  $suivis Le registre (er_id_suivis).
 * @param string $genre  Le genre.
 * @param int    $n      Le numéro.
 * @return int|null
 */
function er_id_devenue( $suivis, $genre, $n ) {
	$cle = $genre . ':' . (int) $n;
	return array_key_exists( $cle, $suivis ) ? (int) $suivis[ $cle ] : null;
}

// Une fiche supprimée (sans avoir été fondue) : son identifiant dira qu'elle a existé.
add_action(
	'delete_term',
	function ( $id, $tt, $taxonomie ) {
		foreach ( er_id_genres() as $genre => list( $sorte, $nom ) ) {
			if ( 'term' === $sorte && $nom === $taxonomie ) {
				$r = er_id_suivis();
				if ( ! array_key_exists( $genre . ':' . (int) $id, $r ) ) {
					$r[ $genre . ':' . (int) $id ] = 0;
					er_id_suivis( $r );
				}
			}
		}
	},
	5,
	3
);
add_action(
	'before_delete_post',
	function ( $id ) {
		$p = get_post( $id );
		$g = $p instanceof WP_Post ? er_id_de( $p ) : null;
		if ( $g && ! in_array( $p->post_status, array( 'auto-draft', 'draft' ), true ) ) {
			$r = er_id_suivis();
			if ( ! array_key_exists( $g[0] . ':' . $g[1], $r ) ) {
				$r[ $g[0] . ':' . $g[1] ] = 0;
				er_id_suivis( $r );
			}
		}
	}
);

/* L'adresse /id/… ------------------------------------------------------------------------------------------------ */

add_action(
	'init',
	function () {
		add_rewrite_rule( '^id/([a-z]+)/([0-9]+)(\.json)?/?$', 'index.php?er_id_genre=$matches[1]&er_id_n=$matches[2]&er_id_json=$matches[3]', 'top' );
	}
);
add_filter(
	'query_vars',
	function ( $vars ) {
		return array_merge( $vars, array( 'er_id_genre', 'er_id_n', 'er_id_json' ) );
	}
);

/**
 * La fiche d'un identifiant, si elle existe et se montre : un terme, ou un contenu publié.
 *
 * @param string $genre Le genre.
 * @param int    $n     Le numéro.
 * @return WP_Term|WP_Post|null
 */
function er_id_fiche( $genre, $n ) {
	$g = er_id_genres()[ $genre ] ?? null;
	if ( ! $g ) {
		return null;
	}
	if ( 'term' === $g[0] ) {
		$t = get_term( (int) $n, $g[1] );
		return $t instanceof WP_Term ? $t : null;
	}
	$p = get_post( (int) $n );
	if ( ! $p instanceof WP_Post || $p->post_type !== $g[1] || 'publish' !== $p->post_status ) {
		return null;
	}
	// Un exemplaire n'existe au public que si on l'a voulu (exemplaires.php).
	if ( 'er_exemplaire' === $p->post_type && ! ( function_exists( 'er_exemplaire_public' ) && er_exemplaire_public( $p->ID ) ) ) {
		return null;
	}
	return $p;
}

/**
 * La page d'une fiche : celle qu'on lit (une traduction et un exemplaire n'ont pas la leur : la page de leur œuvre ou de
 * leur livre).
 *
 * @param WP_Term|WP_Post $f La fiche.
 */
function er_id_page( $f ) {
	if ( $f instanceof WP_Term && 'er_expression' === $f->taxonomy ) {
		$o = get_term( (int) get_term_meta( $f->term_id, 'er_oeuvre_id', true ), 'er_oeuvre' );
		return $o instanceof WP_Term && function_exists( 'er_oeuvre_page_lien' ) ? er_oeuvre_page_lien( $o ) : '';
	}
	if ( $f instanceof WP_Post && 'er_exemplaire' === $f->post_type ) {
		$livre = (int) get_post_meta( $f->ID, 'er_livre', true );
		return $livre ? (string) get_permalink( $livre ) : '';
	}
	if ( $f instanceof WP_Term && 'er_oeuvre' === $f->taxonomy && function_exists( 'er_oeuvre_page_lien' ) ) {
		$lien = er_oeuvre_page_lien( $f );
		if ( '' !== $lien ) {
			return $lien;
		}
	}
	$lien = $f instanceof WP_Term ? get_term_link( $f ) : get_permalink( $f );
	return is_wp_error( $lien ) ? '' : (string) $lien;
}

/**
 * Les données d'une fiche, en JSON-LD (ce que montre sa page ; le filtre er_id_donnees y ajoute les autres genres).
 *
 * @param string          $genre Le genre.
 * @param WP_Term|WP_Post $f     La fiche.
 */
function er_id_donnees( $genre, $f ) {
	$d = array();
	switch ( $genre ) {
		case 'personne':
			$d = function_exists( 'er_ld_personne' ) ? er_ld_personne( $f ) : array();
			break;
		case 'oeuvre':
			$d = function_exists( 'er_oeuvre_ld_terme' ) ? er_oeuvre_ld_terme( $f ) : array();
			if ( $d ) {
				$auteurs          = function_exists( 'er_oeuvre_auteurs' ) ? er_oeuvre_auteurs( $f->term_id ) : array();
				$d['author']      = array_map( 'er_ld_nom', $auteurs );
				$editions         = function_exists( 'er_oeuvre_editions' ) ? er_oeuvre_editions( $f->term_id ) : array();
				$d['workExample'] = array_map( fn( $e ) => array( '@id' => er_id_uri( 'livre', $e ) ), $editions );
				$d['url']         = er_id_page( $f );
			}
			break;
		case 'editeur':
			$lien = get_term_link( $f );
			$d    = array(
				'@type' => 'Organization',
				'@id'   => er_id_uri( 'editeur', $f->term_id ),
				'name'  => html_entity_decode( $f->name, ENT_QUOTES, 'UTF-8' ),
				'url'   => is_wp_error( $lien ) ? '' : $lien,
			);
			break;
		case 'livre':
			$p = function_exists( 'wc_get_product' ) ? wc_get_product( $f->ID ) : null;
			$d = $p && function_exists( 'er_ld_livre' ) ? er_ld_livre( $p ) : array();
			break;
		case 'rencontre':
		case 'exposition':
			$d = function_exists( 'er_ld_rencontre' ) ? er_ld_rencontre( $f ) : array();
			break;
		case 'article':
			$d = function_exists( 'er_ld_article' ) ? er_ld_article( $f ) : array();
			break;
		case 'video':
			$d = function_exists( 'er_vid_media' ) ? er_vid_media( $f ) : array();
			break;
	}
	// Les genres que d'autres fichiers décrivent (traductions, exemplaires), et ce qu'ils ajoutent (les sources).
	$d = apply_filters( 'er_id_donnees', $d, $genre, $f );
	if ( ! $d ) {
		return array();
	}
	$d['@id'] = er_id_uri( $genre, $f instanceof WP_Term ? $f->term_id : $f->ID );
	return array_merge( array( '@context' => 'https://schema.org' ), array_filter( $d, fn( $v ) => '' !== $v && array() !== $v && null !== $v ) );
}

/**
 * Le client demande-t-il des données plutôt qu'une page ?
 *
 * @param string $accept L'en-tête Accept.
 */
function er_id_veut_donnees( $accept ) {
	return (bool) preg_match( '#application/(ld\+json|json)#i', (string) $accept ) && ! preg_match( '#text/html#i', (string) $accept );
}

add_action(
	'template_redirect',
	function () {
		$genre = (string) get_query_var( 'er_id_genre' );
		if ( '' === $genre ) {
			return;
		}
		$n    = (int) get_query_var( 'er_id_n' );
		$json = '' !== (string) get_query_var( 'er_id_json' ) || er_id_veut_donnees( $_SERVER['HTTP_ACCEPT'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- comparé à un motif.
		if ( ! isset( er_id_genres()[ $genre ] ) ) {
			return;
		}
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Vary: Accept' );
		$f = er_id_fiche( $genre, $n );
		if ( ! $f ) {
			$devenue = er_id_devenue( er_id_suivis(), $genre, $n );
			if ( $devenue ) {
				wp_safe_redirect( er_id_uri( $genre, $devenue ) . ( '' !== (string) get_query_var( 'er_id_json' ) ? '.json' : '' ), 301 );
				exit;
			}
			status_header( 0 === $devenue ? 410 : 404 );
			nocache_headers();
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo esc_html( 0 === $devenue ? 'Cette fiche a existé ; elle a été supprimée.' : 'Aucune fiche sous cet identifiant.' );
			exit;
		}
		if ( $json ) {
			$d = er_id_donnees( $genre, $f );
			header( 'Content-Type: application/ld+json; charset=utf-8' );
			header( 'Link: <' . esc_url_raw( er_id_page( $f ) ) . '>; rel="describedby"; type="text/html"' );
			echo wp_json_encode( $d ? $d : array( '@id' => er_id_uri( $genre, $n ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- du JSON.
			exit;
		}
		$page = er_id_page( $f );
		if ( '' === $page ) {
			status_header( 404 );
			exit;
		}
		wp_safe_redirect( $page, 303 );
		exit;
	},
	1
);

// La page d'une fiche dit son identifiant pérenne (pour les robots qui lisent les en-têtes).
add_action(
	'wp_head',
	function () {
		$o = get_queried_object();
		if ( ( $o instanceof WP_Term || ( $o instanceof WP_Post && is_singular() ) ) && er_id_uri_de( $o ) ) {
			echo '<link rel="alternate" type="application/ld+json" href="' . esc_url( er_id_uri_de( $o ) . '.json' ) . '">' . "\n";
		}
	},
	3
);
