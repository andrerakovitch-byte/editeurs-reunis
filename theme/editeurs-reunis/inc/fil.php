<?php
/**
 * Le fil d'Ariane, le même sur tout le site (version A, retenue le 1er décembre 2026 ; le canevas, page « resumes »,
 * rangée « Le fil d'Ariane ») : le chemin en petites capitales, comme les surtitres du site, ses étapes séparées par
 * des barres obliques couleur de filet.
 *
 * - Le chemin part de la maison, pas de l'accueil : Librairie, Maison d'édition, Centre culturel, ou Journal pour le
 *   journal du centre (les quatre entrées du menu du haut).
 * - Il ne redit pas la page où l'on est : il s'arrête avant elle. Sur la page d'une maison, il n'y a donc pas de fil.
 * - Sans chemin (une page commune sans page au-dessus), pas de fil.
 *
 * Il s'affiche dans la tête des pages (er_tete_page(), inc/tete.php), en haut de la page d'un livre, d'une page de
 * texte, d'une page de modules ou d'exemple, d'un article, d'une rencontre, d'une exposition et d'une vidéo (le bloc
 * editeurs-reunis/fil). Pas sur l'accueil. Le dessin : assets/css/42-fil-ariane.css.
 *
 * @package editeurs-reunis
 */

/**
 * Une racine du fil : une entrée du menu du haut.
 *
 * @param string $racine librairie, ymca, centre, journal.
 * @return array{maison:string,texte:string,lien:string}|null
 */
function er_fil_racine( $racine ) {
	switch ( $racine ) {
		case 'librairie':
			return array(
				'maison' => 'librairie',
				'texte'  => _x( 'Librairie', 'menu du haut', 'editeurs-reunis' ),
				'lien'   => html_entity_decode( er_lien( 'librairie/' ), ENT_QUOTES, 'UTF-8' ),
			);
		case 'ymca':
			return array(
				'maison' => 'ymca',
				'texte'  => _x( 'Maison d’édition', 'menu du haut', 'editeurs-reunis' ),
				'lien'   => html_entity_decode( er_lien( 'ymca-press/' ), ENT_QUOTES, 'UTF-8' ),
			);
		case 'centre':
			return array(
				'maison' => 'centre',
				'texte'  => _x( 'Centre culturel', 'menu du haut', 'editeurs-reunis' ),
				'lien'   => html_entity_decode( er_lien( 'centre-culturel/' ), ENT_QUOTES, 'UTF-8' ),
			);
		case 'journal':
			return array(
				'maison' => 'centre',
				'texte'  => _x( 'Journal', 'menu du haut', 'editeurs-reunis' ),
				'lien'   => function_exists( 'er_journal_lien' ) ? er_journal_lien() : html_entity_decode( er_lien( 'journal/' ), ENT_QUOTES, 'UTF-8' ),
			);
	}
	return null;
}

/**
 * Une page du site comme étape du fil, par son chemin français : son titre (dans la langue de la page) et son adresse.
 *
 * @param string $chemin Le chemin de la page (« centre-culturel/evenements »).
 * @return array{texte:string,lien:string}|null
 */
function er_fil_page( $chemin ) {
	$page = get_page_by_path( $chemin );
	if ( ! $page ) {
		return null;
	}
	$id = function_exists( 'er_traduction' ) ? er_traduction( $page->ID ) : $page->ID;
	return array(
		'texte' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'lien'  => get_permalink( $id ),
	);
}

/**
 * Les ancêtres d'un terme, du plus haut au plus proche, comme étapes du fil.
 *
 * @param WP_Term $t Le terme.
 * @return array
 */
function er_fil_ancetres_terme( $t ) {
	$etapes = array();
	foreach ( array_reverse( get_ancestors( $t->term_id, $t->taxonomy, 'taxonomy' ) ) as $parent ) {
		$p    = get_term( $parent, $t->taxonomy );
		$lien = $p instanceof WP_Term ? get_term_link( $p ) : '';
		if ( $p instanceof WP_Term && ! is_wp_error( $lien ) ) {
			$etapes[] = array(
				'texte' => html_entity_decode( $p->name, ENT_QUOTES, 'UTF-8' ),
				'lien'  => $lien,
			);
		}
	}
	return $etapes;
}

/**
 * Le rayon d'un livre, avec ses rayons parents : le plus profond de ses rayons (« Littérature », puis « Nouvelles et
 * récits »), sans « Non classé ».
 *
 * @param int $id Le livre.
 * @return array
 */
function er_fil_rayons_du_livre( $id ) {
	$termes = get_the_terms( $id, 'product_cat' );
	if ( ! $termes || is_wp_error( $termes ) ) {
		return array();
	}
	$non_classe = (int) get_option( 'default_product_cat' );
	$meilleur   = null;
	$profondeur = -1;
	foreach ( $termes as $t ) {
		if ( (int) $t->term_id === $non_classe ) {
			continue;
		}
		$n = count( get_ancestors( $t->term_id, 'product_cat', 'taxonomy' ) );
		if ( $n > $profondeur ) {
			$meilleur   = $t;
			$profondeur = $n;
		}
	}
	if ( ! $meilleur ) {
		return array();
	}
	$lien = get_term_link( $meilleur );
	return array_merge(
		er_fil_ancetres_terme( $meilleur ),
		is_wp_error( $lien ) ? array() : array(
			array(
				'texte' => html_entity_decode( $meilleur->name, ENT_QUOTES, 'UTF-8' ),
				'lien'  => $lien,
			),
		)
	);
}

/**
 * La racine et le chemin de la page où l'on est.
 *
 * @return array{0:string,1:array}|null La racine (librairie, ymca, centre, journal ; '' pour aucune maison) et les
 *                                      étapes après elle ; null : pas de fil (l'accueil, une page introuvable).
 */
function er_fil_de_la_page() {
	if ( is_front_page() || is_404() ) {
		return null;
	}
	$objet = get_queried_object();

	// Le journal du centre : il part du Journal, puis le genre de l'article ou les ancêtres de la rubrique.
	if ( is_singular( 'post' ) ) {
		$etapes = array();
		$genre  = function_exists( 'er_journal_genre' ) ? er_journal_genre( get_queried_object_id() ) : null;
		$lien   = $genre ? get_term_link( $genre ) : '';
		if ( $genre && ! is_wp_error( $lien ) ) {
			$etapes[] = array(
				'texte' => html_entity_decode( $genre->name, ENT_QUOTES, 'UTF-8' ),
				'lien'  => $lien,
			);
		}
		return array( 'journal', $etapes );
	}
	if ( is_home() ) {
		return array( 'journal', array() );
	}
	if ( ( is_category() || is_tag() || is_tax( 'er_genre' ) ) && $objet instanceof WP_Term ) {
		return array( 'journal', er_fil_ancetres_terme( $objet ) );
	}

	// Un livre : la librairie, puis son rayon et les rayons au-dessus.
	if ( is_singular( 'product' ) ) {
		return array( 'librairie', er_fil_rayons_du_livre( get_queried_object_id() ) );
	}

	// Une rencontre, une exposition, une vidéo ou un podcast : le centre, puis la page qui les rassemble.
	$listes = array(
		'er_evenement'  => 'centre-culturel/evenements',
		'er_exposition' => 'centre-culturel/expositions',
	);
	if ( is_singular( 'er_media' ) ) {
		$listes['er_media'] = 'podcast' === get_post_meta( get_queried_object_id(), 'er_genre', true ) ? 'centre-culturel/podcasts' : 'centre-culturel/videos';
	}
	foreach ( $listes as $type => $chemin ) {
		if ( is_singular( $type ) ) {
			$page   = er_fil_page( $chemin );
			$etapes = $page ? array( $page ) : array();
			// Un épisode de podcast : sa série, qui mène à son volet de la page des podcasts (PE5, 3 déc. 2026).
			$series = 'er_media' === $type && $page ? wp_get_post_terms( get_queried_object_id(), 'er_serie' ) : array();
			if ( $series && ! is_wp_error( $series ) ) {
				$etapes[] = array(
					'texte' => html_entity_decode( $series[0]->name, ENT_QUOTES, 'UTF-8' ),
					'lien'  => $page['lien'] . '#serie-' . rawurlencode( $series[0]->slug ),
				);
			}
			return array( 'centre', $etapes );
		}
	}

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return array( 'librairie', array() );
	}
	if ( $objet instanceof WP_Term ) {
		if ( 'er_sujet' === $objet->taxonomy ) {
			// Un sujet traverse les trois maisons : « Sujet », sans maison.
			return array( '', array( array( 'texte' => __( 'Sujet', 'editeurs-reunis' ) ) ) );
		}
		// Une œuvre (22 déc. 2026) : la librairie, puis son auteur.
		if ( 'er_oeuvre' === $objet->taxonomy ) {
			$auteurs = function_exists( 'er_oeuvre_auteurs' ) ? er_oeuvre_auteurs( $objet->term_id ) : array();
			$lien    = $auteurs ? get_term_link( $auteurs[0] ) : '';
			$etapes  = $auteurs && ! is_wp_error( $lien ) ? array(
				array(
					'texte' => html_entity_decode( $auteurs[0]->name, ENT_QUOTES, 'UTF-8' ),
					'lien'  => $lien,
				),
			) : array();
			return array( 'librairie', $etapes );
		}
		if ( in_array( $objet->taxonomy, get_object_taxonomies( 'product' ), true ) ) {
			return array( 'librairie', er_fil_ancetres_terme( $objet ) );
		}
		$maison = function_exists( 'er_maison' ) ? er_maison() : '';
		return array( $maison, er_fil_ancetres_terme( $objet ) );
	}
	if ( is_page() && $objet instanceof WP_Post ) {
		$maison = function_exists( 'er_maison' ) ? er_maison() : '';
		$etapes = array();
		// Les pages au-dessus, sans la page d'accueil de la maison (la racine la représente).
		$racines = array( 'centre-culturel', 'ymca-press' );
		foreach ( array_reverse( get_post_ancestors( $objet ) ) as $parent ) {
			$chemin = trim( (string) get_page_uri( $parent ), '/' );
			if ( in_array( $chemin, $racines, true ) || (int) $parent === (int) get_option( 'woocommerce_shop_page_id' ) ) {
				continue;
			}
			$etapes[] = array(
				'texte' => html_entity_decode( get_the_title( $parent ), ENT_QUOTES, 'UTF-8' ),
				'lien'  => get_permalink( $parent ),
			);
		}
		return array( $maison, $etapes );
	}
	if ( is_search() ) {
		return function_exists( 'is_woocommerce' ) && is_woocommerce() ? array( 'librairie', array() ) : null;
	}
	return null;
}

/**
 * Le chemin de la page où l'on est, sans la barre finale, pour reconnaître une étape qui serait elle.
 */
/**
 * Les pages qui gardent leur fil même d'un seul mot (André, 1er déc. 2026) : les pages de la librairie classées par
 * un terme (un rayon, même de premier niveau, un auteur, une langue, un éditeur, une collection) et l'encyclopédie.
 */
function er_fil_toujours() {
	$objet = get_queried_object();
	if ( $objet instanceof WP_Term ) {
		return 'er_sujet' !== $objet->taxonomy && in_array( $objet->taxonomy, get_object_taxonomies( 'product' ), true );
	}
	if ( is_page() && $objet instanceof WP_Post ) {
		return (bool) preg_match( '#(^|/)encyclopedie(/|$)#', trim( (string) get_page_uri( $objet ), '/' ) );
	}
	return false;
}

/**
 * Le chemin de la page où l'on est, sans la barre oblique de la fin.
 */
function er_fil_ici() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	return untrailingslashit( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
}

/**
 * Le fil : la racine et les étapes, jusqu'à la page où l'on est (exclue) ; rien en deçà de deux étapes.
 *
 * @param string $racine librairie, ymca, centre, journal ; '' pour aucune maison.
 * @param array  $etapes Les étapes après la racine : array( 'texte', 'lien' ).
 * @param bool   $toujours Le fil même d'un seul mot (er_fil_toujours()).
 * @return array{maison:string,etapes:array}
 */
function er_fil_chemin( $racine, $etapes, $toujours = false ) {
	$r     = er_fil_racine( $racine );
	$tout  = $r ? array_merge( array( $r ), (array) $etapes ) : (array) $etapes;
	$ici   = er_fil_ici();
	$garde = array();
	foreach ( $tout as $e ) {
		if ( ! empty( $e['lien'] ) && untrailingslashit( (string) wp_parse_url( $e['lien'], PHP_URL_PATH ) ) === $ici ) {
			break;
		}
		$garde[] = $e;
	}
	// Le fil seulement quand il y a une arborescence, au moins deux niveaux (« Librairie / Littérature »,
	// « Journal / Critique ») : un seul mot, la maison, le menu le dit déjà, et une page de texte (la FAQ, le
	// catalogue d'YMCA-Press) s'ouvre plus simplement sur son titre (André, 1er déc. 2026). Sauf les pages de la
	// librairie qui en ont toujours un (er_fil_toujours()).
	if ( ! $toujours && count( $garde ) < 2 ) {
		$garde = array();
	}
	return array(
		'maison' => $r ? $r['maison'] : 'aucune',
		'etapes' => $garde,
	);
}

/**
 * Le fil, en HTML : les étapes, séparées par des barres obliques. La maison reste dans sa classe (er-fil-librairie…).
 *
 * @param string $maison librairie, ymca, centre, aucune.
 * @param array  $etapes Les étapes : array( 'texte', 'lien' ).
 */
function er_fil_html( $maison, $etapes ) {
	if ( ! $etapes ) {
		return '';
	}
	$morceaux = array();
	foreach ( $etapes as $e ) {
		$morceaux[] = empty( $e['lien'] )
			? '<span>' . esc_html( $e['texte'] ) . '</span>'
			: '<a href="' . esc_url( $e['lien'] ) . '">' . esc_html( $e['texte'] ) . '</a>';
	}
	return '<nav class="er-fil er-fil-' . esc_attr( $maison ) . '" aria-label="' . esc_attr__( 'Fil d’Ariane', 'editeurs-reunis' ) . '">'
		. implode( '<span class="er-fil-sep" aria-hidden="true">/</span>', $morceaux ) . '</nav>';
}

/**
 * Le fil de la page où l'on est, en HTML ; '' quand il n'y en a pas.
 */
function er_fil() {
	$page = er_fil_de_la_page();
	if ( ! $page ) {
		return '';
	}
	$fil = er_fil_chemin( $page[0], $page[1], er_fil_toujours() );
	return er_fil_html( $fil['maison'], $fil['etapes'] );
}

add_action(
	'init',
	function () {
		// Le bloc du fil, pour les pages qui ont leur ouverture à elles (un livre, un article, une rencontre, une
		// exposition, une vidéo, une page de texte) : le fil seul, ou dans sa bande de marge à marge (bande, par
		// défaut). Avec, pour les moteurs de recherche, le même chemin suivi de la page (BreadcrumbList).
		register_block_type(
			'editeurs-reunis/fil',
			array(
				'api_version'     => 3,
				'title'           => __( 'Le fil d’Ariane', 'editeurs-reunis' ),
				'attributes'      => array(
					'bande' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'render_callback' => function ( $a ) {
					$page = er_fil_de_la_page();
					if ( ! $page ) {
						return '';
					}
					$fil  = er_fil_chemin( $page[0], $page[1], er_fil_toujours() );
					$html = er_fil_html( $fil['maison'], $fil['etapes'] );
					if ( '' === $html ) {
						return '';
					}
					$ld = function_exists( 'er_tete_fil_ld' ) && is_singular()
						? er_tete_fil_ld( $fil['etapes'], html_entity_decode( get_the_title( get_queried_object_id() ), ENT_QUOTES, 'UTF-8' ) )
						: '';
					// Les données structurées dans la bande : entre elle et le titre, le script prenait la marge du titre.
					return empty( $a['bande'] ) ? $html . $ld : '<div class="er-fil-bande alignfull">' . $html . $ld . '</div>';
				},
			)
		);
	}
);

// Une vidéo dont le gabarit n'a pas de fil (un Reel, un entretien en surtitres) : le chemin pour les moteurs seulement,
// le même que celui des autres vidéos (23 déc. 2026).
add_action(
	'wp_head',
	function () {
		if ( ! is_singular( 'er_media' ) || ! function_exists( 'er_tete_fil_ld' ) ) {
			return;
		}
		$id     = (int) get_queried_object_id();
		$debout = function_exists( 'er_media_vertical' ) && er_media_vertical( $id );
		$st     = function_exists( 'er_surtitres_video' ) && '' !== er_surtitres_video( $id );
		if ( ! $debout && ! $st ) {
			return;
		}
		$page = er_fil_de_la_page();
		if ( ! $page ) {
			return;
		}
		$fil = er_fil_chemin( $page[0], $page[1], true );
		echo er_tete_fil_ld( $fil['etapes'], html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encodé, balises échappées.
	}
);
