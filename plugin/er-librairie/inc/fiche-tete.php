<?php
/**
 * La tête de la page d'un livre en piste A (24 déc. 2026 ; Figma, page « La page d'un livre — L'Archipel (24
 * décembre) ») et les règles de sa présentation.
 *
 * Au-dessus du titre, une ligne de mentions : les mentions de la librairie (Nouveauté, Rare…), puis ce qui dit
 * l'édition, l'éditeur, l'année, la langue quand ce n'est pas le français, un texte abrégé, les pages
 * (er/fiche-mentions). Sous un titre russe, son titre français (er/fiche-glose). Sous l'achat, la ligne du retrait à
 * la librairie (er/fiche-retrait), gratuite quand la boutique le propose sans frais.
 *
 * La présentation : les paragraphes qui ne font que redire les renseignements de la fiche s'en vont (« Traduit du
 * russe, préface de…, Fayard, 2011, 910 p. ») ; une présentation vide ou presque (« Роман ») laisse la place à celle
 * de l'œuvre, sinon à celle d'une autre édition, avec sa source dessous.
 *
 * Le dessin : assets/css/60-fiche-a.css du thème.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * La langue de la page, sans Polylang sous la main : fr.
 */
function er_fiche_langue() {
	return function_exists( 'er_langue' ) ? (string) er_langue() : 'fr';
}

/**
 * Le titre français d'un livre au titre russe, à montrer sous lui (pas sur une page en russe) ; '' sinon.
 *
 * @param int $id Le livre.
 */
function er_fiche_glose( $id ) {
	$titre = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	if ( 'ru' === er_fiche_langue() || ! preg_match( '/\p{Cyrillic}/u', $titre ) ) {
		return '';
	}
	return trim( html_entity_decode( (string) get_post_meta( $id, 'er_titre_fr', true ), ENT_QUOTES, 'UTF-8' ), " «»\"\u{00A0}" );
}

/**
 * Le nom d'un livre dans une phrase : son titre, ou son titre français sous un titre russe.
 *
 * @param int $id Le livre.
 */
function er_fiche_nom( $id ) {
	$glose = er_fiche_glose( $id );
	return '' !== $glose ? $glose : html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
}

/**
 * La ligne de mentions, au-dessus du titre : les mentions de la librairie, en liens ; puis l'éditeur, l'année, la
 * langue (hors du français), un texte abrégé ou des extraits, les pages.
 *
 * @param int $id Le livre.
 */
function er_fiche_mentions( $id ) {
	$parts = array();
	$tags  = function_exists( 'er_termes' ) ? er_termes( $id, 'product_tag' ) : wp_get_post_terms( $id, 'product_tag' );
	foreach ( is_array( $tags ) ? $tags : array() as $t ) {
		$lien    = get_term_link( $t );
		$nom     = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
		$parts[] = is_wp_error( $lien ) ? '<span>' . esc_html( $nom ) . '</span>'
			: '<a class="er-fiche-mentions__mention er-fiche-mentions__mention--' . esc_attr( $t->slug ) . '" href="' . esc_url( $lien ) . '">' . esc_html( $nom ) . '</a>';
	}
	$maison = function_exists( 'er_carte_maison' ) ? er_carte_maison( $id )[0] : '';
	$annee  = function_exists( 'er_nouveaute_annee' ) ? (int) er_nouveaute_annee( $id ) : 0;
	if ( ! $annee && function_exists( 'er_carte_annee' ) ) {
		$annee = (int) er_carte_annee( (string) get_post_meta( $id, 'er_annee', true ) );
	}
	$langue = '';
	$sa     = wp_get_post_terms( $id, 'langue' );
	if ( $sa && ! is_wp_error( $sa ) && 'francais' !== $sa[0]->slug ) {
		$langue = function_exists( 'er_carte_langue' ) ? er_carte_langue( $sa[0]->slug, html_entity_decode( $sa[0]->name, ENT_QUOTES, 'UTF-8' ) ) : $sa[0]->name;
		$langue = mb_strtolower( mb_substr( $langue, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $langue, 1, null, 'UTF-8' );
	}
	$textes = array(
		'abrege'   => __( 'texte abrégé', 'er-librairie' ),
		'extraits' => __( 'extraits', 'er-librairie' ),
	);
	$texte  = $textes[ (string) get_post_meta( $id, 'er_texte', true ) ] ?? '';
	$pages  = (int) get_post_meta( $id, 'er_pages', true );
	foreach ( array( $maison, $annee ? (string) $annee : '', $langue, $texte ) as $mot ) {
		if ( '' !== trim( (string) $mot ) ) {
			$parts[] = '<span' . ( preg_match( '/\p{Cyrillic}/u', $mot ) ? ' lang="ru"' : '' ) . '>' . esc_html( $mot ) . '</span>';
		}
	}
	if ( $pages > 0 ) {
		/* translators: %s: le nombre de pages. */
		$parts[] = '<span>' . esc_html( str_replace( ' ', "\u{00A0}", sprintf( _n( '%s page', '%s pages', $pages, 'er-librairie' ), number_format_i18n( $pages ) ) ) ) . '</span>';
	}
	if ( ! $parts ) {
		return '';
	}
	return '<p class="er-fiche-mentions">' . implode( '', $parts ) . '</p>';
}

/**
 * Le retrait à la librairie est-il gratuit ? Vrai quand la boutique le propose sans frais (le retrait des blocs de
 * WooCommerce, ou un « Retrait en magasin » d'une zone de livraison). Gardé une heure.
 */
function er_fiche_retrait_gratuit() {
	static $oui = null;
	if ( null !== $oui ) {
		return $oui;
	}
	$garde = get_transient( 'er_retrait_gratuit' );
	if ( false !== $garde ) {
		$oui = '1' === $garde;
		return $oui;
	}
	$oui      = false;
	$gratuit  = fn( $cout ) => '' === trim( (string) $cout ) || 0.0 === (float) str_replace( ',', '.', (string) $cout );
	$reglages = get_option( 'woocommerce_pickup_location_settings', array() );
	if ( is_array( $reglages ) && 'yes' === ( $reglages['enabled'] ?? '' ) && $gratuit( $reglages['cost'] ?? '' ) && get_option( 'pickup_location_pickup_locations' ) ) {
		$oui = true;
	}
	if ( ! $oui && class_exists( 'WC_Shipping_Zones' ) ) {
		$zones   = WC_Shipping_Zones::get_zones();
		$zones[] = array( 'shipping_methods' => ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ) );
		foreach ( $zones as $z ) {
			foreach ( (array) ( $z['shipping_methods'] ?? array() ) as $m ) {
				if ( is_object( $m ) && 'local_pickup' === $m->id && 'yes' === $m->enabled && $gratuit( $m->get_option( 'cost' ) ) ) {
					$oui = true;
					break 2;
				}
			}
		}
	}
	set_transient( 'er_retrait_gratuit', $oui ? '1' : '0', HOUR_IN_SECONDS );
	return $oui;
}

/**
 * La ligne du retrait, sous l'achat.
 *
 * @param int $id Le livre.
 */
function er_fiche_retrait( $id ) {
	$p      = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
	$achat  = $p && $p->is_purchasable() && $p->is_in_stock();
	$phrase = $achat && er_fiche_retrait_gratuit()
		? __( 'Retrait gratuit à la librairie, 11, rue de la Montagne-Sainte-Geneviève, du mardi au samedi.', 'er-librairie' )
		: __( 'Vous pouvez aussi le demander à la librairie, 11, rue de la Montagne-Sainte-Geneviève, du mardi au samedi.', 'er-librairie' );
	// Le stock, comme WooCommerce le dit (« 2 en stock », « Épuisé pour l'instant ») ; « En stock » quand il se tait.
	$stock = '';
	if ( $p ) {
		$dispo = $p->get_availability();
		$stock = trim( wp_strip_all_tags( (string) ( $dispo['availability'] ?? '' ) ) );
		if ( '' === $stock && $p->is_in_stock() ) {
			$stock = __( 'En stock', 'er-librairie' );
		}
	}
	return ( '' !== $stock ? '<p class="er-fiche-dispo">' . esc_html( $stock ) . '</p>' : '' ) . '<p class="er-fiche-retrait">' . esc_html( $phrase ) . '</p>';
}

/* La présentation ------------------------------------------------------------------------------------------------ */

/**
 * Les renseignements de la fiche qu'une présentation peut redire : le titre, l'éditeur, la collection, les
 * personnes, le format, l'ISBN.
 *
 * @param int $id Le livre.
 * @return string[]
 */
function er_fiche_resume_infos( $id ) {
	$infos = array( get_the_title( $id ), (string) get_post_meta( $id, 'er_titre_fr', true ), (string) get_post_meta( $id, 'er_editeur', true ), (string) get_post_meta( $id, 'er_collection', true ), (string) get_post_meta( $id, 'er_format', true ), (string) get_post_meta( $id, 'er_isbn', true ) );
	foreach ( array( 'er_editeur', 'er_collection' ) as $taxonomie ) {
		$termes = taxonomy_exists( $taxonomie ) ? wp_get_post_terms( $id, $taxonomie, array( 'fields' => 'names' ) ) : array();
		$infos  = array_merge( $infos, is_wp_error( $termes ) ? array() : $termes );
	}
	$roles = function_exists( 'er_roles_personnes' ) ? array_keys( er_roles_personnes() ) : array();
	foreach ( array_merge( array( 'auteur' ), $roles ) as $taxonomie ) {
		$termes = taxonomy_exists( $taxonomie ) ? wp_get_post_terms( $id, $taxonomie ) : array();
		foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
			$infos[] = $t->name;
			foreach ( function_exists( 'er_autres_graphies' ) ? er_autres_graphies( $t->term_id ) : array() as $g ) {
				$infos[] = $g;
			}
		}
	}
	return array_values( array_filter( array_map( fn( $i ) => wp_strip_all_tags( html_entity_decode( (string) $i, ENT_QUOTES, 'UTF-8' ) ), $infos ), 'strlen' ) );
}

/**
 * Une présentation sans les paragraphes qui redisent la fiche.
 *
 * @param string $html Le HTML de la présentation.
 * @param int    $id   Le livre dont elle est la présentation.
 */
function er_fiche_resume_sans_redites( $html, $id ) {
	$infos = er_fiche_resume_infos( $id );
	return (string) preg_replace_callback(
		'#<p\b[^>]*>(.*?)</p>\s*#su',
		fn( $m ) => er_fiche_redite( wp_strip_all_tags( $m[1] ), $infos ) ? '' : $m[0],
		(string) $html
	);
}

/**
 * La présentation de l'œuvre, pour un livre dont la présentation est vide ou presque : la description de l'œuvre,
 * sinon la présentation la plus fournie d'une autre édition (en français d'abord).
 *
 * @param int $id Le livre.
 * @return array{html:string,source:string}|null
 */
function er_fiche_resume_oeuvre( $id ) {
	$oeuvre = function_exists( 'er_oeuvre_du_livre' ) ? er_oeuvre_du_livre( $id ) : null;
	if ( $oeuvre && mb_strlen( wp_strip_all_tags( (string) $oeuvre->description ), 'UTF-8' ) >= 120 ) {
		return array(
			'html'   => wpautop( esc_html( wp_strip_all_tags( (string) $oeuvre->description ) ) ),
			'source' => esc_html__( 'La présentation de l’œuvre.', 'er-librairie' ),
		);
	}
	$meilleure = 0;
	$longueur  = 0;
	foreach ( function_exists( 'er_editions_du_livre' ) ? er_editions_du_livre( $id ) : array() as $autre ) {
		$texte = wp_strip_all_tags( (string) get_post_field( 'post_content', $autre ) );
		$n     = mb_strlen( $texte, 'UTF-8' ) + ( has_term( 'francais', 'langue', $autre ) ? 100000 : 0 );
		if ( mb_strlen( $texte, 'UTF-8' ) >= 160 && $n > $longueur ) {
			$meilleure = (int) $autre;
			$longueur  = $n;
		}
	}
	if ( ! $meilleure ) {
		return null;
	}
	$langues = array(
		'francais'                => __( 'l’édition française', 'er-librairie' ),
		'russe'                   => __( 'l’édition russe', 'er-librairie' ),
		'bilingue-russe-francais' => __( 'l’édition bilingue', 'er-librairie' ),
	);
	$sa      = wp_get_post_terms( $meilleure, 'langue', array( 'fields' => 'slugs' ) );
	$nom     = ! is_wp_error( $sa ) && $sa && isset( $langues[ $sa[0] ] ) ? $langues[ $sa[0] ] : __( 'une autre édition', 'er-librairie' );
	$html    = er_fiche_resume_sans_redites( apply_filters( 'the_content', (string) get_post_field( 'post_content', $meilleure ) ), $meilleure );
	return array(
		'html'   => $html,
		/* translators: %s: un lien vers l'autre édition (« l'édition française »). */
		'source' => sprintf( esc_html__( 'La présentation de l’œuvre, reprise de %s.', 'er-librairie' ), '<a href="' . esc_url( get_permalink( $meilleure ) ) . '">' . esc_html( $nom ) . '</a>' ),
	);
}

/**
 * La présentation d'un livre, ses règles appliquées (le bloc de la présentation, sur la page du livre).
 *
 * @param string $html Le bloc rendu.
 * @param int    $id   Le livre.
 */
function er_fiche_resume( $html, $id ) {
	if ( ! preg_match( '#^(\s*<div\b[^>]*>)(.*)(</div>\s*)$#su', (string) $html, $m ) ) {
		return $html;
	}
	$dedans = er_fiche_resume_sans_redites( $m[2], $id );
	if ( mb_strlen( trim( wp_strip_all_tags( $dedans ) ), 'UTF-8' ) < 60 ) {
		$oeuvre = er_fiche_resume_oeuvre( $id );
		if ( $oeuvre ) {
			$dedans = $oeuvre['html'] . '<p class="er-fiche-resume__source">' . $oeuvre['source'] . '</p>';
		}
	}
	return $m[1] . $dedans . $m[3];
}

add_filter(
	'render_block',
	function ( $html, $bloc ) {
		if ( 'core/post-content' !== ( $bloc['blockName'] ?? '' ) || false === strpos( (string) ( $bloc['attrs']['className'] ?? '' ), 'er-fiche-resume' ) ) {
			return $html;
		}
		$id = get_the_ID();
		return $id && 'product' === get_post_type( $id ) ? er_fiche_resume( $html, (int) $id ) : $html;
	},
	20,
	2
);

/* Les blocs ------------------------------------------------------------------------------------------------------ */

add_action(
	'init',
	function () {
		foreach (
			array(
				'er/fiche-mentions' => 'er_fiche_mentions',
				'er/fiche-glose'    => fn( $id ) => '' !== er_fiche_glose( $id ) ? '<p class="er-fiche-glose" lang="fr">' . esc_html( er_fiche_glose( $id ) ) . '</p>' : '',
				'er/fiche-retrait'  => 'er_fiche_retrait',
			) as $nom => $rendu
		) {
			register_block_type(
				$nom,
				array(
					'api_version'     => 3,
					'uses_context'    => array( 'postId' ),
					'render_callback' => function ( $attributs, $contenu, $bloc ) use ( $rendu ) {
						unset( $attributs, $contenu );
						$id = isset( $bloc->context['postId'] ) ? (int) $bloc->context['postId'] : get_the_ID();
						return $id && 'product' === get_post_type( $id ) ? $rendu( (int) $id ) : '';
					},
				)
			);
		}
	}
);
