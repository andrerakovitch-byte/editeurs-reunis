<?php
/**
 * Les vidéos du centre, qui défilent de côté : le module de l'accueil qui suit le journal.
 *
 * Retenu le 2 décembre 2026 (planche « B2 · Le grand titre » du canevas « Les vidéos sur le site — propositions » :
 * « B2 code stp ajoute l'accueil stp », André). Sur le fond doux, après le blanc du journal : un grand titre en
 * Garamond, puis, sur une seule ligne, les vidéos verticales (les Reels, la série « Histoires de YMCA-Press »), chacune
 * debout en 9:16 avec sa série, son titre et son chapô ; à leur suite, les entretiens (les vidéos à surtitres :
 * « ajoute les vidéos que tu as traitées sur la page d'accueil directement stp, à la suite des réels », André, 3 déc.
 * 2026), couchés en 16:9 ; au bout, la dernière rencontre filmée, couchée en 16:9. Ni
 * durée ni langue : la vidéo est celle de la langue du site (er_media_video, l'extension). Au survol, elle se lance sans
 * le son ; en bas, le trait qui avance et les deux flèches, à droite (assets/js/une-videos-defile.js). Sans JavaScript,
 * la ligne défile au doigt ou au pavé, et les affiches restent immobiles.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * La dernière rencontre filmée (une vidéo, pas un son), avec son image.
 *
 * @return WP_Post|null
 */
function er_videos_defile_rencontre() {
	if ( ! defined( 'ER_EVT' ) || ! function_exists( 'er_evt_videos' ) || ! function_exists( 'er_media_genre_du_lien' ) ) {
		return null;
	}
	$rencontres = get_posts(
		array(
			'post_type'      => ER_EVT,
			'post_status'    => 'publish',
			'posts_per_page' => 12,
			'meta_query'     => array( array( 'key' => 'er_videos', 'value' => 'http', 'compare' => 'LIKE' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_key'       => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'meta_value',
			'order'          => 'DESC',
		)
	);
	foreach ( $rencontres as $r ) {
		if ( ! has_post_thumbnail( $r ) ) {
			continue;
		}
		foreach ( er_evt_videos( $r->ID ) as list( , $url ) ) {
			if ( 'video' === er_media_genre_du_lien( $url ) ) {
				return $r;
			}
		}
	}
	return null;
}

/**
 * Les entretiens : les vidéos couchées qui ont leur page à surtitres (inc/surtitres.php), avec leur affiche, les plus
 * récentes d'abord.
 *
 * @return WP_Post[]
 */
function er_videos_defile_entretiens() {
	if ( ! function_exists( 'er_surtitres_video' ) ) {
		return array();
	}
	$q = new WP_Query(
		array(
			'post_type'           => 'er_media',
			'post_status'         => 'publish',
			'posts_per_page'      => 40,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => 'er_format',
					'value'   => 'vertical',
					'compare' => '!=',
				),
			),
			'orderby'             => 'date',
			'order'               => 'DESC',
		)
	);
	update_post_thumbnail_cache( $q );
	$entretiens = array();
	foreach ( $q->posts as $p ) {
		if ( has_post_thumbnail( $p ) && '' !== er_surtitres_video( $p->ID ) ) {
			$entretiens[] = $p;
		}
	}
	return array_slice( $entretiens, 0, 4 );
}

/**
 * Le module.
 */
function er_videos_defile_html() {
	if ( ! function_exists( 'er_media_video' ) ) {
		return '';
	}
	$q = new WP_Query(
		array(
			'post_type'           => 'er_media',
			'post_status'         => 'publish',
			'posts_per_page'      => 8,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'meta_query'          => array( array( 'key' => 'er_format', 'value' => 'vertical' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			// Les plus récentes d'abord ; posées ensemble, dans l'ordre de leur série.
			'orderby'             => array(
				'date'       => 'DESC',
				'menu_order' => 'ASC',
			),
		)
	);
	if ( ! $q->posts ) {
		return '';
	}
	update_post_thumbnail_cache( $q );

	$cartes = '';
	foreach ( $q->posts as $p ) {
		$id     = $p->ID;
		$series = wp_get_post_terms( $id, 'er_serie', array( 'fields' => 'names' ) );
		$serie  = $series && ! is_wp_error( $series ) ? $series[0] : '';
		$titre  = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		$chapo  = has_excerpt( $id ) ? wp_kses( $p->post_excerpt, array( 'em' => array() ) ) : '';
		$video  = er_media_video( $id );
		$image  = get_the_post_thumbnail(
			$id,
			'large',
			array(
				'alt'      => '',
				'sizes'    => '(max-width: 781px) 62vw, 240px',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
		$apercu = preg_match( '/\.(mp4|webm|m4v|mov)(\?|$)/i', $video )
			? '<video class="er-vd-apercu" data-src="' . esc_url( $video ) . '" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1"></video>'
			: '';

		$cartes .= '<li class="er-vd-carte est-debout"><a href="' . esc_url( get_permalink( $id ) ) . '">'
			. '<span class="er-vd-cadre">' . ( $image ? $image : ( function_exists( 'er_media_vignette' ) ? er_media_vignette( $id ) : '' ) ) . $apercu . '</span>'
			. ( '' !== $serie ? '<span class="er-vd-serie">' . esc_html( $serie ) . '</span>' : '' )
			. '<span class="er-vd-titre">' . er_titre_oeuvres( esc_html( $titre ) ) . '</span>'
			. ( '' !== $chapo ? '<span class="er-vd-chapo">' . $chapo . '</span>' : '' )
			. '</a></li>';
	}

	foreach ( er_videos_defile_entretiens() as $p ) {
		$id      = $p->ID;
		$series  = wp_get_post_terms( $id, 'er_serie', array( 'fields' => 'names' ) );
		$serie   = $series && ! is_wp_error( $series ) ? $series[0] : __( 'Entretiens', 'editeurs-reunis' );
		$titre   = function_exists( 'er_pv_titre' ) ? er_pv_titre( $p ) : er_titre_oeuvres( esc_html( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) ) );
		$chapo   = function_exists( 'er_pv_chapo' ) ? er_pv_chapo( $p ) : ( has_excerpt( $id ) ? wp_kses( $p->post_excerpt, array( 'em' => array() ) ) : '' );
		$cartes .= '<li class="er-vd-carte est-couchee"><a href="' . esc_url( get_permalink( $id ) ) . '">'
			. '<span class="er-vd-cadre">' . get_the_post_thumbnail(
				$id,
				'large',
				array(
					'alt'      => '',
					'sizes'    => '(max-width: 781px) 84vw, 760px',
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			) . '</span>'
			. '<span class="er-vd-serie">' . esc_html( $serie ) . '</span>'
			. '<span class="er-vd-titre">' . $titre . '</span>'
			. ( '' !== $chapo ? '<span class="er-vd-chapo">' . $chapo . '</span>' : '' )
			. '</a></li>';
	}

	$r = er_videos_defile_rencontre();
	if ( $r ) {
		$phrase  = has_excerpt( $r ) ? wp_trim_words( wp_strip_all_tags( $r->post_excerpt ), 30 ) : '';
		$cartes .= '<li class="er-vd-carte est-couchee"><a href="' . esc_url( get_permalink( $r ) ) . '">'
			. '<span class="er-vd-cadre">' . get_the_post_thumbnail(
				$r,
				'large',
				array(
					'alt'      => '',
					'sizes'    => '(max-width: 781px) 84vw, 760px',
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			) . '</span>'
			. '<span class="er-vd-serie">' . esc_html__( 'Rencontre, à revoir', 'editeurs-reunis' ) . '</span>'
			. '<span class="er-vd-titre">' . er_titre_oeuvres( esc_html( html_entity_decode( get_the_title( $r ), ENT_QUOTES, 'UTF-8' ) ) ) . '</span>'
			. ( '' !== $phrase ? '<span class="er-vd-chapo">' . esc_html( $phrase ) . '</span>' : '' )
			. '</a></li>';
	}

	$fleche = function ( $sens, $etiquette, $chemin ) {
		return '<button type="button" class="er-vd-fleche" data-sens="' . esc_attr( $sens ) . '" aria-label="' . esc_attr( $etiquette ) . '" hidden><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $chemin ) . '"/></svg></button>';
	};

	return '<section class="er-videos-defile" aria-labelledby="er-videos-defile-titre">'
		. '<div class="er-vd-tete">'
		. '<h2 id="er-videos-defile-titre" class="er-vd-sur">' . esc_html__( 'Les vidéos du centre', 'editeurs-reunis' ) . '</h2>'
		. '<a class="er-vd-tout" href="' . er_lien( 'centre-culturel/videos/' ) . '">' . esc_html__( 'Toutes les vidéos', 'editeurs-reunis' ) . '</a>'
		. '</div>'
		. '<ol class="er-vd-piste" tabindex="0" aria-label="' . esc_attr__( 'Les vidéos du centre', 'editeurs-reunis' ) . '">' . $cartes . '</ol>'
		. '<div class="er-vd-bas">'
		. '<div class="er-vd-barre" aria-hidden="true"><span></span></div>'
		. '<div class="er-vd-fleches">'
		. $fleche( '-1', __( 'Vidéos précédentes', 'editeurs-reunis' ), 'M15 5l-7 7 7 7' )
		. $fleche( '1', __( 'Vidéos suivantes', 'editeurs-reunis' ), 'M9 5l7 7-7 7' )
		. '</div></div>'
		. '</section>';
}

// En code court : le gabarit de l'accueil l'appelle dans un bloc HTML (déplié par le filtre de render_block_core/html,
// functions.php).
add_shortcode( 'er_videos_defile', 'er_videos_defile_html' );
