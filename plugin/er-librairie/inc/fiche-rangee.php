<?php
/**
 * « D'un livre à l'autre », la rangée qui défile au bas de la page d'un livre (variation D, choisie le 24 déc. 2026 ;
 * Figma, page « La page d'un livre — L'Archipel (24 décembre) », « Les livres suggérés, en variations ») : jusqu'à dix
 * livres groupés par raison, chaque raison sous son titre (« Du même auteur », « Sur Alexandre Soljenitsyne », « Sur le
 * même thème : l'histoire littéraire »), une phrase qui les dit toutes ; le trait et les deux flèches dès qu'elle
 * dépasse l'écran, poussée du doigt au téléphone. Elle remplace « Pour aller plus loin » et la colonne « Du même
 * auteur ».
 *
 * Les raisons viennent du moteur de « Pour aller plus loin » (continuer.php, continuer-modules.php) et des livres du
 * même auteur (recommandations.php). Les autres éditions du livre n'y sont pas (le bloc des éditions les montre), ni
 * les livres de la scène (fiche-autour.php). Les livres sont toujours présentés par la carte habituelle : la
 * couverture (ou sa couverture typographique), le titre, l'auteur, le prix ; sous un titre russe, son titre français.
 *
 * Le bloc : er/fiche-rangee ; le dessin : assets/css/60-fiche-a.css du thème ; le défilement : assets/js/fiche-livre.js.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Un livre en carte habituelle : la couverture, le titre (et son titre français sous un titre russe), l'auteur, le
 * prix. Sous un titre russe du même auteur que le livre de la page, le titre français tient la place de l'auteur.
 *
 * @param int   $pid          Le livre.
 * @param int[] $auteurs_page Les auteurs du livre de la page.
 */
function er_rangee_carte( $pid, $auteurs_page = array() ) {
	$p = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
	if ( ! $p || 'publish' !== $p->get_status() ) {
		return '';
	}
	$titre   = html_entity_decode( wp_strip_all_tags( get_the_title( $pid ) ), ENT_QUOTES, 'UTF-8' );
	$russe   = (bool) preg_match( '/\p{Cyrillic}/u', $titre );
	$glose   = $russe && 'ru' !== er_fiche_langue() ? trim( html_entity_decode( (string) $p->get_meta( 'er_titre_fr' ), ENT_QUOTES, 'UTF-8' ), " «»\"\u{00A0}" ) : '';
	$termes  = function_exists( 'er_termes' ) ? er_termes( $pid, 'auteur' ) : array();
	$noms    = array();
	$ids     = array();
	foreach ( array_slice( $termes, 0, 2 ) as $t ) {
		$noms[] = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
		$ids[]  = (int) $t->term_id;
	}
	if ( ! $termes && function_exists( 'er_collectif_en_tete' ) ) {
		$noms[] = trim( wp_strip_all_tags( html_entity_decode( er_collectif_en_tete( $pid, false ), ENT_QUOTES, 'UTF-8' ) ) );
	}
	$noms    = array_filter( $noms, 'strlen' );
	$meme    = $ids && ! array_diff( $ids, array_map( 'intval', (array) $auteurs_page ) );
	$auteur  = $noms && ( '' === $glose || ! $meme ) ? '<span class="er-alautre__auteur">' . er_continuer_cyrillique( esc_html( implode( ', ', $noms ) ) ) . '</span>' : '';
	$image   = function_exists( 'er_carte_couverture' ) ? er_carte_couverture( $p, '(max-width: 781px) 42vw, 200px' ) : '';
	return '<li class="er-alautre__livre"><a href="' . esc_url( $p->get_permalink() ) . '">'
		. '<span class="er-alautre__case">' . $image . '</span>'
		. '<span class="er-alautre__nom"' . ( $russe ? ' lang="ru"' : '' ) . '>' . esc_html( wptexturize( $titre ) ) . '</span>'
		. ( '' !== $glose ? '<span class="er-alautre__glose" lang="fr">' . esc_html( $glose ) . '</span>' : '' )
		. $auteur
		. ( function_exists( 'er_reco_prix' ) ? er_reco_prix( $p ) : '' )
		. '</a></li>';
}

/**
 * Les raisons de la rangée, chacune avec ses livres : d'abord les autres volumes ou numéros, puis « Du même auteur »,
 * puis les raisons du moteur dans son ordre ; dix livres en tout, cinq au plus pour la première raison, quatre pour
 * les suivantes ; chaque livre une fois.
 *
 * @param int $id Le livre.
 * @return array[] titre (avec les marques {{ }} du moteur), mots (la raison en quelques mots), livres.
 */
function er_rangee_raisons( $id ) {
	$exclus  = array_merge( array( (int) $id ), function_exists( 'er_editions_du_livre' ) ? array_map( 'intval', er_editions_du_livre( $id ) ) : array(), er_fiche_montres() );
	$modules = function_exists( 'er_continuer' ) ? er_continuer( $id )['modules'] : array();
	// Assez de livres du même auteur pour en choisir cinq dans la langue du livre de la page.
	$auteur  = function_exists( 'er_recommandations' ) ? array_map( 'intval', er_recommandations( $id, 24 )['auteur'] ) : array();
	$siens   = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'ids' ) );
	$siens   = is_wp_error( $siens ) ? array() : array_map( 'intval', $siens );
	$cites   = array();
	$avant   = array();
	$apres   = array();
	foreach ( $modules as $m ) {
		if ( in_array( $m['type'], array( 'langue', 'centre', 'exposition' ), true ) || ! $m['livres'] ) {
			continue;
		}
		if ( 'auteur' === $m['type'] ) {
			$auteur = array_merge( array_map( 'intval', $m['livres'] ), $auteur );
			continue;
		}
		// Un livre cité dans la présentation, du même auteur : en tête de « Du même auteur ».
		if ( 'cite' === $m['type'] && $siens ) {
			$memes       = array_values(
				array_filter(
					array_map( 'intval', $m['livres'] ),
					function ( $pid ) use ( $siens ) {
						$les_siens = wp_get_post_terms( $pid, 'auteur', array( 'fields' => 'ids' ) );
						return ! is_wp_error( $les_siens ) && array_intersect( $siens, array_map( 'intval', $les_siens ) );
					}
				)
			);
			$cites       = array_merge( $cites, $memes );
			$m['livres'] = array_values( array_diff( array_map( 'intval', $m['livres'] ), $memes ) );
			if ( ! $m['livres'] ) {
				continue;
			}
		}
		if ( in_array( $m['type'], array( 'volumes', 'numeros' ), true ) ) {
			$avant[] = $m;
		} else {
			$apres[] = $m;
		}
	}
	// Du même auteur : les livres dans la langue du livre de la page d'abord (sous un livre en français, l'édition
	// russe en dernier), comme la colonne qu'elle remplace.
	$langues   = function ( $pid ) {
		$l = wp_get_post_terms( $pid, 'langue', array( 'fields' => 'slugs' ) );
		return is_wp_error( $l ) ? array() : (array) $l;
	};
	$la_sienne = $langues( $id );
	$etranger  = function ( $pid ) use ( $langues, $la_sienne ) {
		$l = $langues( $pid );
		if ( in_array( 'bilingue-russe-francais', $l, true ) || in_array( 'bilingue-russe-francais', $la_sienne, true ) ) {
			return 0;
		}
		return (int) ( ( in_array( 'francais', $la_sienne, true ) && in_array( 'russe', $l, true ) && ! in_array( 'francais', $l, true ) )
			|| ( in_array( 'russe', $la_sienne, true ) && in_array( 'francais', $l, true ) && ! in_array( 'russe', $l, true ) ) );
	};
	$auteur = array_values( array_unique( $auteur ) );
	usort( $auteur, fn( $a, $b ) => $etranger( $a ) <=> $etranger( $b ) );
	$auteur = array_values( array_unique( array_merge( $cites, $auteur ) ) );
	$liste = $avant;
	if ( $auteur ) {
		$liste[] = array(
			'type'   => 'auteur',
			'sur'    => '',
			'titre'  => '',
			'livres' => $auteur,
		);
	}
	$liste   = array_merge( $liste, $apres );
	$vus     = $exclus;
	$reste   = 10;
	$raisons = array();
	foreach ( $liste as $m ) {
		if ( $reste <= 0 ) {
			break;
		}
		$livres = array();
		foreach ( array_unique( array_map( 'intval', $m['livres'] ) ) as $pid ) {
			$p = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
			if ( in_array( $pid, $vus, true ) || ! $p || 'publish' !== $p->get_status() || ! $p->is_visible() ) {
				continue;
			}
			$livres[] = $pid;
			if ( count( $livres ) >= min( $reste, $raisons ? 4 : 5 ) ) {
				break;
			}
		}
		if ( ! $livres ) {
			continue;
		}
		$vus       = array_merge( $vus, $livres );
		$reste    -= count( $livres );
		$titre     = er_fiche_raison_titre( $m, count( $livres ) );
		$deja      = array_search( $titre, array_column( $raisons, 'titre' ), true );
		if ( false !== $deja ) {
			$raisons[ $deja ]['livres'] = array_merge( $raisons[ $deja ]['livres'], $livres );
			continue;
		}
		$raisons[] = array(
			'titre'  => $titre,
			'mots'   => er_fiche_raison_mots( $m, count( $livres ) ),
			'livres' => $livres,
		);
	}
	return $raisons;
}

/**
 * La rangée « D'un livre à l'autre » ; '' sans livre à proposer.
 *
 * @param int $id Le livre.
 */
function er_rangee_bloc( $id ) {
	$raisons = er_rangee_raisons( $id );
	if ( ! $raisons ) {
		return '';
	}
	$auteurs = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'ids' ) );
	$auteurs = is_wp_error( $auteurs ) ? array() : array_map( 'intval', $auteurs );
	$groupes = '';
	foreach ( $raisons as $k => $r ) {
		$cartes = '';
		foreach ( $r['livres'] as $pid ) {
			$cartes .= er_rangee_carte( $pid, $auteurs );
		}
		$titre_id = 'er-alautre-raison-' . ( $k + 1 );
		$groupes .= '<div class="er-alautre__groupe" role="group" aria-labelledby="' . esc_attr( $titre_id ) . '">'
			. '<h3 class="er-alautre__raison" id="' . esc_attr( $titre_id ) . '">' . ( function_exists( 'er_continuer_html' ) ? er_continuer_html( $r['titre'] ) : esc_html( $r['titre'] ) ) . '</h3>'
			. '<ul class="er-alautre__livres">' . $cartes . '</ul></div>';
	}
	$phrase = er_fiche_phrase_raisons( array_column( $raisons, 'mots' ) );
	$fleche = function ( $sens, $etiquette, $chemin ) {
		return '<button type="button" class="er-alautre__fleche" data-sens="' . esc_attr( $sens ) . '" aria-label="' . esc_attr( $etiquette ) . '" hidden><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $chemin ) . '"/></svg></button>';
	};
	return '<section class="er-alautre alignfull" aria-labelledby="er-alautre-titre">'
		. '<div class="er-alautre__tete"><p class="er-alautre__sur">' . esc_html__( 'Pour aller plus loin', 'er-librairie' ) . '</p>'
		. '<h2 class="er-alautre__titre" id="er-alautre-titre">' . esc_html__( 'D’un livre à l’autre', 'er-librairie' ) . '</h2>'
		. ( '' !== $phrase ? '<p class="er-alautre__phrase">' . ( function_exists( 'er_continuer_html' ) ? er_continuer_html( $phrase ) : esc_html( $phrase ) ) . '</p>' : '' ) . '</div>'
		. '<div class="er-alautre__piste" tabindex="0" role="region" aria-label="' . esc_attr__( 'Les livres proposés, à faire défiler', 'er-librairie' ) . '">' . $groupes . '</div>'
		. '<div class="er-alautre__bas"><div class="er-alautre__barre" aria-hidden="true"><span></span></div>'
		. '<div class="er-alautre__fleches">' . $fleche( '-1', __( 'Livres précédents', 'er-librairie' ), 'M15 5l-7 7 7 7' ) . $fleche( '1', __( 'Livres suivants', 'er-librairie' ), 'M9 5l7 7-7 7' ) . '</div></div>'
		. '</section>';
}

add_action(
	'init',
	function () {
		register_block_type(
			'er/fiche-rangee',
			array(
				'api_version'     => 3,
				'uses_context'    => array( 'postId' ),
				'render_callback' => function ( $attributs, $contenu, $bloc ) {
					unset( $attributs, $contenu );
					$id = isset( $bloc->context['postId'] ) ? (int) $bloc->context['postId'] : get_the_ID();
					return $id && 'product' === get_post_type( $id ) && function_exists( 'wc_get_product' ) ? er_rangee_bloc( (int) $id ) : '';
				},
			)
		);
	}
);
