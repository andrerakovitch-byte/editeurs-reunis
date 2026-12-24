<?php
/**
 * « Autres éditions » sur la page d'un livre (17 déc. 2026, « intègre un module autre édition pour un même livre à la
 * page produit », André) : sous « Ajouter au panier », là où l'on choisit, les autres fiches du même livre, chacune
 * avec sa couverture, son éditeur et son année, ce qui la distingue (collection, format, langue, occasion) et son prix.
 *
 * Le même livre : mêmes auteurs et même titre (er_autres_editions, fiche.php), et la même œuvre dans l'autre langue
 * (er_continuer_editions, l'index de « Pour aller plus loin », qui rapproche « Патриот » de « Patriote »). La ligne
 * « Autres éditions » de la fiche et le module « Dans une autre édition » de « Pour aller plus loin » disparaissent :
 * le module les remplace. Le bloc : er/fiche-editions ; le dessin : 58-fiche-editions.css du thème.
 *
 * En piste A (24 déc. 2026) : « Les éditions de L'Archipel du Goulag en librairie », des cartes, celle de la page
 * d'abord, cernée de noir ; en tête de chaque autre, ce qui la distingue (la traduction française, l'édition russe, le
 * texte abrégé…) ; le dessin, par-dessus : 60-fiche-a.css.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les autres éditions d'un livre, dans l'ordre du module : la même langue d'abord, puis celles en stock, puis les plus
 * récentes.
 *
 * @param int $id Le livre.
 * @return int[]
 */
function er_editions_du_livre( $id ) {
	// L'œuvre du livre (oeuvres.php), quand il en a une : ses éditions, telles qu'on les a réunies.
	$oeuvre = function_exists( 'er_oeuvre_du_livre' ) ? er_oeuvre_du_livre( $id ) : null;
	$ids    = $oeuvre ? er_oeuvre_editions( $oeuvre->term_id ) : er_autres_editions( $id )['editions'];
	if ( ! $oeuvre && function_exists( 'er_continuer_index' ) && function_exists( 'er_continuer_editions' ) ) {
		$ix = er_continuer_index();
		if ( isset( $ix['livres'][ $id ] ) ) {
			$ids = array_merge( $ids, er_continuer_editions( $id, $ix )['editions'] );
		}
	}
	$langue = wp_get_post_terms( $id, 'langue', array( 'fields' => 'ids' ) );
	$langue = is_wp_error( $langue ) ? array() : array_map( 'intval', $langue );
	$rangs  = array();
	foreach ( array_unique( array_map( 'intval', $ids ) ) as $autre ) {
		$p = $autre !== (int) $id ? wc_get_product( $autre ) : null;
		if ( ! $p || 'publish' !== $p->get_status() || ! $p->is_visible() ) {
			continue;
		}
		$sienne         = wp_get_post_terms( $autre, 'langue', array( 'fields' => 'ids' ) );
		$sienne         = is_wp_error( $sienne ) ? array() : array_map( 'intval', $sienne );
		$annee          = function_exists( 'er_nouveaute_annee' ) ? er_nouveaute_annee( $autre ) : 0;
		$rangs[ $autre ] = array( $sienne === $langue ? 0 : 1, $p->is_in_stock() ? 0 : 1, -$annee, $autre );
	}
	uasort( $rangs, fn( $a, $b ) => $a <=> $b );
	return array_keys( $rangs );
}

/**
 * Ce qui décrit une édition : sa parution (« Folio, 2023 ») et ce qui la distingue (collection, format, langue quand
 * elle diffère du livre de la page, occasion).
 *
 * @param int   $autre  L'édition.
 * @param int[] $langue Les langues du livre de la page.
 * @return array{parution: string, details: string[]}
 */
function er_editions_description( $autre, $langue ) {
	$ed      = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $autre ) : array( 'termes' => array(), 'texte' => (string) get_post_meta( $autre, 'er_editeur', true ) );
	$editeur = $ed['termes'] ? html_entity_decode( $ed['termes'][0]->name, ENT_QUOTES, 'UTF-8' ) : trim( (string) $ed['texte'] );
	$co      = function_exists( 'er_collection_du_livre' ) ? er_collection_du_livre( $autre ) : array( 'termes' => array(), 'texte' => (string) get_post_meta( $autre, 'er_collection', true ) );
	$coll    = $co['termes'] ? html_entity_decode( $co['termes'][0]->name, ENT_QUOTES, 'UTF-8' ) : trim( (string) $co['texte'] );
	$annee   = function_exists( 'er_nouveaute_annee' ) ? er_nouveaute_annee( $autre ) : 0;
	$annee   = $annee ? (string) $annee : trim( (string) get_post_meta( $autre, 'er_annee', true ) );

	$details = array();
	if ( '' !== $coll && mb_strtolower( $coll, 'UTF-8' ) !== mb_strtolower( $editeur, 'UTF-8' ) ) {
		$details[] = $coll;
	}
	$format = trim( (string) get_post_meta( $autre, 'er_format', true ) );
	if ( '' !== $format && mb_strlen( $format, 'UTF-8' ) <= 24 ) {
		$details[] = $format;
	}
	$sienne = wp_get_post_terms( $autre, 'langue' );
	if ( $sienne && ! is_wp_error( $sienne ) && ! in_array( (int) $sienne[0]->term_id, $langue, true ) ) {
		$details[] = mb_strtolower( mb_substr( $sienne[0]->name, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $sienne[0]->name, 1, null, 'UTF-8' );
	}
	if ( has_term( 'occasion', 'product_tag', $autre ) ) {
		$details[] = __( 'd’occasion', 'er-librairie' );
	}
	$parution = implode( ', ', array_filter( array( $editeur, $annee ), 'strlen' ) );
	if ( '' === $parution ) {
		$parution = $details ? array_shift( $details ) : __( 'Une autre édition', 'er-librairie' );
	}
	return array(
		'parution' => $parution,
		'details'  => $details,
	);
}

/**
 * Ce qui distingue une autre édition du livre de la page, en tête de sa carte : « La traduction française »,
 * « L'édition russe », « L'édition bilingue », « Le texte abrégé », « D'occasion »… (piste A, 24 déc. 2026).
 *
 * @param int      $autre  L'édition.
 * @param string[] $langue Les langues du livre de la page (slugs).
 * @param string   $texte  Le texte du livre de la page (er_texte : integral, abrege, extraits ou rien).
 */
function er_editions_etiquette( $autre, $langue, $texte ) {
	if ( has_term( 'occasion', 'product_tag', $autre ) ) {
		return __( 'D’occasion', 'er-librairie' );
	}
	$sienne = wp_get_post_terms( $autre, 'langue', array( 'fields' => 'slugs' ) );
	$sienne = is_wp_error( $sienne ) ? array() : $sienne;
	if ( $sienne && $sienne !== $langue ) {
		if ( in_array( 'bilingue-russe-francais', $sienne, true ) ) {
			return __( 'L’édition bilingue', 'er-librairie' );
		}
		if ( in_array( 'francais', $sienne, true ) ) {
			return in_array( 'russe', $langue, true ) ? __( 'La traduction française', 'er-librairie' ) : __( 'L’édition française', 'er-librairie' );
		}
		if ( in_array( 'russe', $sienne, true ) ) {
			return __( 'L’édition russe', 'er-librairie' );
		}
		if ( in_array( 'anglais', $sienne, true ) ) {
			return __( 'L’édition anglaise', 'er-librairie' );
		}
		return __( 'Dans une autre langue', 'er-librairie' );
	}
	$le_sien = (string) get_post_meta( $autre, 'er_texte', true );
	if ( 'abrege' === $le_sien && 'abrege' !== $texte ) {
		return __( 'Le texte abrégé', 'er-librairie' );
	}
	if ( 'integral' === $le_sien && 'abrege' === $texte ) {
		return __( 'Le texte intégral', 'er-librairie' );
	}
	if ( 'extraits' === $le_sien && 'extraits' !== $texte ) {
		return __( 'Des extraits', 'er-librairie' );
	}
	return __( 'Une autre édition', 'er-librairie' );
}

/**
 * Les deux lignes d'une édition dans sa carte : sa parution (« YMCA-Press, 1989 », sa collection) ; puis sa langue, sa
 * traduction, son texte, ses pages (« en français · traduit par Louis Martinez · 988 pages »).
 *
 * @param int $pid L'édition.
 * @return string[] Les deux lignes, en texte.
 */
function er_editions_lignes( $pid ) {
	$d      = er_editions_description( $pid, array() );
	$co     = function_exists( 'er_collection_du_livre' ) ? er_collection_du_livre( $pid ) : array( 'termes' => array(), 'texte' => '' );
	$coll   = $co['termes'] ? html_entity_decode( $co['termes'][0]->name, ENT_QUOTES, 'UTF-8' ) : trim( (string) ( $co['texte'] ?? '' ) );
	$haut   = $d['parution'] . ( '' !== $coll && false === mb_stripos( $d['parution'], $coll, 0, 'UTF-8' ) ? ' · ' . $coll : '' );
	$bas    = array();
	$langue = wp_get_post_terms( $pid, 'langue' );
	if ( $langue && ! is_wp_error( $langue ) ) {
		$nom   = function_exists( 'er_carte_langue' ) ? er_carte_langue( $langue[0]->slug, html_entity_decode( $langue[0]->name, ENT_QUOTES, 'UTF-8' ) ) : $langue[0]->name;
		$bas[] = mb_strtolower( mb_substr( $nom, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $nom, 1, null, 'UTF-8' );
	}
	$traducteurs = function_exists( 'er_personnes_du_livre' ) && taxonomy_exists( 'er_traduction' ) ? er_personnes_du_livre( $pid, 'er_traduction' ) : array();
	if ( $traducteurs ) {
		/* translators: %s: les noms des traducteurs. */
		$bas[] = sprintf( __( 'traduit par %s', 'er-librairie' ), implode( ', ', array_map( fn( $t ) => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), array_slice( $traducteurs, 0, 2 ) ) ) );
	}
	$textes = array(
		'integral' => __( 'texte intégral', 'er-librairie' ),
		'abrege'   => __( 'texte abrégé', 'er-librairie' ),
		'extraits' => __( 'extraits', 'er-librairie' ),
	);
	$texte  = $textes[ (string) get_post_meta( $pid, 'er_texte', true ) ] ?? '';
	if ( '' !== $texte ) {
		$bas[] = $texte;
	}
	$pages = (int) get_post_meta( $pid, 'er_pages', true );
	if ( $pages > 0 ) {
		/* translators: %s: un nombre de pages. */
		$bas[] = str_replace( ' ', "\u{00A0}", sprintf( _n( '%s page', '%s pages', $pages, 'er-librairie' ), number_format_i18n( $pages ) ) );
	}
	return array( $haut, implode( ' · ', $bas ) );
}

/**
 * Une édition en carte : sa couverture en petit, ce qui la distingue, son titre, ses deux lignes, son prix. Celle de
 * la page, cernée de noir, n'est pas un lien.
 *
 * @param int    $pid      L'édition.
 * @param string $etiquette Ce qui la distingue.
 * @param bool   $ici      L'édition de la page.
 */
function er_editions_carte( $pid, $etiquette, $ici ) {
	$p = wc_get_product( $pid );
	if ( ! $p ) {
		return '';
	}
	if ( function_exists( 'er_couverture_a_remplacer' ) && er_couverture_a_remplacer( $p ) && function_exists( 'er_couverture_typo' ) ) {
		$couv = er_couverture_typo( $p );
	} else {
		$couv = $p->get_image_id() ? wp_get_attachment_image(
			$p->get_image_id(),
			'medium',
			false,
			array(
				'alt'     => '',
				'loading' => 'lazy',
				'sizes'   => '56px',
			)
		) : '';
	}
	$titre = html_entity_decode( wp_strip_all_tags( get_the_title( $pid ) ), ENT_QUOTES, 'UTF-8' );
	$lang  = fn( $t ) => preg_match( '/\p{Cyrillic}/u', $t ) ? ' lang="ru"' : '';
	list( $haut, $bas ) = er_editions_lignes( $pid );
	$prix  = function_exists( 'er_reco_prix' ) ? er_reco_prix( $p ) : esc_html( wp_strip_all_tags( wc_price( wc_get_price_to_display( $p ) ) ) );
	$dedans = ( '' !== $couv ? '<span class="er-editions__couv" aria-hidden="true">' . $couv . '</span>' : '' )
		. '<span class="er-editions__mots">'
		. '<span class="er-editions__etiquette">' . esc_html( $etiquette ) . '</span>'
		. '<span class="er-editions__nom"' . $lang( $titre ) . '>' . esc_html( wptexturize( $titre ) ) . '</span>'
		. ( '' !== $haut ? '<span class="er-editions__parution"' . $lang( $haut ) . '>' . esc_html( $haut ) . '</span>' : '' )
		. ( '' !== $bas ? '<span class="er-editions__details">' . esc_html( $bas ) . '</span>' : '' )
		. '<span class="er-editions__prix">' . $prix . '</span>'
		. '</span>';
	return '<li class="er-editions__livre' . ( $ici ? ' est-ici' : '' ) . '">'
		. ( $ici ? '<div class="er-editions__lien" aria-current="page">' . $dedans . '</div>' : '<a class="er-editions__lien" href="' . esc_url( $p->get_permalink() ) . '">' . $dedans . '</a>' )
		. '</li>';
}

/**
 * Le bloc des éditions, sous l'achat (piste A, 24 déc. 2026) : « Les éditions de L'Archipel du Goulag en librairie »,
 * cette édition d'abord, cernée, puis les autres, chacune avec ce qui la distingue ; rien tant que le livre n'en a
 * qu'une.
 *
 * @param int $id Le livre de la page.
 */
function er_fiche_editions( $id ) {
	$editions = array_slice( er_editions_du_livre( $id ), 0, 5 );
	if ( ! $editions ) {
		return '';
	}
	$langue = wp_get_post_terms( $id, 'langue', array( 'fields' => 'slugs' ) );
	$langue = is_wp_error( $langue ) ? array() : $langue;
	$texte  = (string) get_post_meta( $id, 'er_texte', true );
	$livres = er_editions_carte( $id, __( 'Cette édition', 'er-librairie' ), true );
	foreach ( $editions as $autre ) {
		$livres .= er_editions_carte( $autre, er_editions_etiquette( $autre, $langue, $texte ), false );
	}
	$nom   = function_exists( 'er_fiche_nom' ) ? er_fiche_nom( $id ) : html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	$titre = function_exists( 'er_continuer_de' ) && function_exists( 'er_continuer_html' )
		/* translators: %s: « de L'Archipel du Goulag », « du Premier Cercle ». */
		? sprintf( esc_html__( 'Les éditions %s en librairie', 'er-librairie' ), er_continuer_html( function_exists( 'er_fiche_de_titre' ) ? er_fiche_de_titre( $nom ) : er_continuer_de( '{{' . $nom . '}}' ) ) )
		: esc_html__( 'Les éditions en librairie', 'er-librairie' );
	// La page de l'œuvre, quand elle en a une (deux éditions en ligne, 22 déc. 2026, inc/oeuvre-page.php).
	$oeuvre = function_exists( 'er_oeuvre_du_livre' ) && function_exists( 'er_oeuvre_page_lien' ) ? er_oeuvre_page_lien( er_oeuvre_du_livre( $id ) ) : '';
	return '<section class="er-editions" aria-labelledby="er-editions-titre">'
		. '<h2 class="er-editions__titre er-petit-titre" id="er-editions-titre">' . $titre . '</h2>'
		. '<ul class="er-editions__liste">' . $livres . '</ul>'
		. ( '' !== $oeuvre ? '<p class="er-editions__oeuvre"><a href="' . esc_url( $oeuvre ) . '">' . esc_html__( 'Toutes les éditions de l’œuvre', 'er-librairie' ) . "\u{00A0}→</a></p>" : '' )
		. '</section>';
}

add_action(
	'init',
	function () {
		register_block_type(
			'er/fiche-editions',
			array(
				'api_version'     => 3,
				'uses_context'    => array( 'postId' ),
				'render_callback' => function ( $attributs, $contenu, $bloc ) {
					unset( $attributs, $contenu );
					$id = isset( $bloc->context['postId'] ) ? (int) $bloc->context['postId'] : get_the_ID();
					return $id && 'product' === get_post_type( $id ) ? er_fiche_editions( $id ) : '';
				},
			)
		);
	}
);
