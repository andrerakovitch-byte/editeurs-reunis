<?php
/**
 * La page « Nos vidéos » (/centre-culturel/videos/) : la planche « L1 · Le sommaire » du canevas « Les vidéos sur le
 * site — propositions », retenue le 2 décembre 2026 (« code L1 stp à la place de l'ébauche qui est encore sur le
 * site », André).
 *
 * Sous la tête de la page type (le titre en grand, gabarit « Page de texte »), la bande en sommaire, puis :
 * - chaque série de vidéos verticales (les Reels : « Histoires de YMCA-Press ») sur le fond doux, ses épisodes debout
 *   en 9:16 sur cinq colonnes, numérotés ; au survol, la vidéo se lance sans le son, dans la langue du site ;
 * - « Les rencontres, à revoir » : les rencontres filmées, couchées en 16:9 sur trois colonnes, avec leur date et qui
 *   y parlait ; les six dernières, puis « Voir les … rencontres » ;
 * - les entretiens (les vidéos longues à surtitres, inc/surtitres.php : « Entretiens », 3 déc. 2026, « mets la vidéo
 *   dans une nouvelle série Entretiens stp sur la page vidéos », André), une section par série, juste après les Reels :
 *   couchés en 16:9, deux par rangée, avec leur chapô ;
 * - « Et aussi » : les autres vidéos, avec leur série.
 * Les sections alternent le fond doux et le blanc.
 * Ni durée ni langue (André). Le titre d'une série : sa description, sinon son nom (la bande garde le nom).
 *
 * Au téléphone, la planche « T1 · Le rail » corrigée par André (3 déc. 2026) : « Nos vidéos » sur une ligne, sans la
 * bande ; les épisodes en rail, qu'on fait glisser ; les rencontres en lignes, trois d'abord ; « Et aussi » en rail.
 *
 * Écrite sur la page par patterns/redige-videos.php (le code court [er_page_videos]) ; les styles :
 * assets/css/48-page-videos.css ; le survol et « Voir les … » : assets/js/page-videos.js.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * Combien de cartes avant « Voir les … ».
 */
const ER_PV_D_ABORD = 6;

/**
 * Combien de rencontres avant « Voir les … », au téléphone (planche « T1 · Le rail », André, 3 déc. 2026).
 */
const ER_PV_D_ABORD_TEL = 3;

/**
 * Le titre de la série des Reels, celui de la planche (André, 2 déc. 2026 ; raccourci le 3 déc. : « L’histoire
 * d’YMCA-Press ») : posé dans sa description, qu'on peut ensuite changer dans Vidéos et podcasts › Séries.
 */
add_action(
	'init',
	function () {
		if ( (int) get_option( 'er_pv_titre_serie' ) >= 2 || ! taxonomy_exists( 'er_serie' ) ) {
			return;
		}
		$terme = get_term_by( 'name', 'Histoires de YMCA-Press', 'er_serie' );
		if ( ! $terme ) {
			return; // Pas encore importée : on regardera au prochain passage.
		}
		// Raccourci par André le 3 déc. 2026 (planche « T1 · Le rail ») ; un titre changé à la main reste tel quel.
		$avant = array( '', 'L’histoire de la maison d’édition YMCA-Press' );
		if ( in_array( trim( (string) $terme->description ), $avant, true ) ) {
			wp_update_term( $terme->term_id, 'er_serie', array( 'description' => 'L’histoire d’YMCA-Press' ) );
		}
		update_option( 'er_pv_titre_serie', 2, false );
	},
	50
);

/**
 * Les vidéos verticales, rangées par série : [ terme => [ posts ] ], dans l'ordre des épisodes.
 */
function er_pv_series_verticales() {
	$q      = new WP_Query(
		array(
			'post_type'      => 'er_media',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => 'er_format', 'value' => 'vertical' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			),
		)
	);
	$series = array();
	update_post_thumbnail_cache( $q );
	foreach ( $q->posts as $p ) {
		$termes = wp_get_post_terms( $p->ID, 'er_serie' );
		$cle    = $termes && ! is_wp_error( $termes ) ? $termes[0]->term_id : 0;
		if ( ! isset( $series[ $cle ] ) ) {
			$series[ $cle ] = array(
				'terme' => $cle ? $termes[0] : null,
				'posts' => array(),
			);
		}
		$series[ $cle ]['posts'][] = $p;
	}
	return $series;
}

/**
 * Les séries des vidéos à surtitres (les entretiens) : [ terme => [ posts ] ], les plus récentes d'abord, avec les
 * autres vidéos couchées de la même série. Une vidéo à surtitres sans série va dans « Entretiens ».
 *
 * @param WP_Post[] $autres Les vidéos couchées (er_pv_autres()).
 */
function er_pv_series_entretiens( $autres ) {
	if ( ! function_exists( 'er_surtitres_video' ) ) {
		return array();
	}
	// La série de chaque vidéo, et si elle a sa page à surtitres.
	$fiches = array();
	$gardes = array();
	foreach ( $autres as $p ) {
		$termes   = wp_get_post_terms( $p->ID, 'er_serie' );
		$terme    = $termes && ! is_wp_error( $termes ) ? $termes[0] : null;
		$cle      = $terme ? $terme->term_id : 0;
		$surtitre = '' !== er_surtitres_video( $p->ID );
		$fiches[] = array( $p, $terme, $cle, $surtitre );
		if ( $surtitre ) {
			$gardes[ $cle ] = true;
		}
	}
	$series = array();
	foreach ( $fiches as list( $p, $terme, $cle, $surtitre ) ) {
		// Une série qui a un entretien prend toutes ses vidéos ; sans série, les entretiens seuls.
		if ( empty( $gardes[ $cle ] ) || ( 0 === $cle && ! $surtitre ) ) {
			continue;
		}
		$series[ $cle ]            = $series[ $cle ] ?? array(
			'terme' => $terme,
			'posts' => array(),
		);
		$series[ $cle ]['posts'][] = $p;
	}
	return $series;
}

/**
 * Une carte d'entretien : l'image en 16:9 ; le titre ; le chapô. Dans la langue du site quand le texte minuté les
 * donne.
 *
 * @param WP_Post $p      Le contenu.
 * @param bool    $cachee Après les premières : cachée tant qu'on n'a pas demandé à tout voir.
 */
function er_pv_carte_entretien( $p, $cachee ) {
	$image = get_the_post_thumbnail(
		$p,
		'large',
		array(
			'alt'      => '',
			'sizes'    => '(max-width: 781px) 92vw, 46vw',
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	);
	$chapo = er_pv_chapo( $p );
	return '<li class="er-pv-couchee' . ( $cachee ? ' est-en-reserve' : '' ) . '"><a href="' . esc_url( get_permalink( $p ) ) . '">'
		. '<span class="er-pv-cadre">' . ( $image ? $image : ( function_exists( 'er_media_vignette' ) ? er_media_vignette( $p->ID ) : '' ) ) . '</span>'
		. '<span class="er-pv-titre">' . er_pv_titre( $p ) . '</span>'
		. ( '' !== $chapo ? '<span class="er-pv-chapo">' . $chapo . '</span>' : '' )
		. '</a></li>';
}

/**
 * Les autres vidéos (couchées), les plus récentes d'abord.
 */
function er_pv_autres() {
	$q = new WP_Query(
		array(
			'post_type'      => 'er_media',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'AND',
				array(
					'relation' => 'OR',
					array(
						'key'     => 'er_format',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => 'er_format',
						'value'   => 'vertical',
						'compare' => '!=',
					),
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => 'er_genre',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'   => 'er_genre',
						'value' => 'video',
					),
				),
			),
		)
	);
	update_post_thumbnail_cache( $q );
	return $q->posts;
}

/**
 * Une liste de noms : « A », « A et B », « A, B et C ».
 *
 * @param string[] $noms Les noms.
 */
function er_pv_noms( $noms ) {
	$noms = array_values( array_filter( array_map( 'trim', $noms ) ) );
	if ( count( $noms ) < 2 ) {
		return implode( '', $noms );
	}
	$dernier = array_pop( $noms );
	/* translators: 1: des noms séparés par des virgules, 2: le dernier nom. */
	return sprintf( __( '%1$s et %2$s', 'editeurs-reunis' ), implode( ', ', $noms ), $dernier );
}

/**
 * Le titre d'un contenu, en texte, avec les titres d'œuvres en italique.
 *
 * @param WP_Post|int $p Le contenu.
 */
function er_pv_titre( $p ) {
	$local = er_pv_en_langue( $p, 'titre' );
	if ( '' !== $local ) {
		return $local;
	}
	return er_pv_fines( er_titre_oeuvres( esc_html( html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ) ) );
}

/**
 * Le chapô d'un contenu (HTML, les titres d'œuvres en italique), dans la langue du site si le texte minuté le donne.
 *
 * @param WP_Post $p Le contenu.
 */
function er_pv_chapo( $p ) {
	$local = er_pv_en_langue( $p, 'chapo' );
	if ( '' !== $local ) {
		return $local;
	}
	return has_excerpt( $p ) ? er_pv_fines( wp_kses( $p->post_excerpt, array( 'em' => array() ) ) ) : '';
}

/**
 * Le titre ou le chapô d'une vidéo en anglais ou en russe, tiré de son texte minuté (medias.php de l'extension), en
 * HTML ; rien en français ou sans traduction.
 *
 * @param WP_Post|int $p     Le contenu.
 * @param string      $champ « titre » ou « chapo ».
 */
function er_pv_en_langue( $p, $champ ) {
	if ( ! function_exists( 'er_media_en_langue' ) || ! function_exists( 'er_langue' ) ) {
		return '';
	}
	$id    = is_object( $p ) ? $p->ID : (int) $p;
	$local = 'er_media' === get_post_type( $id ) ? er_media_en_langue( $id, $champ, er_langue() ) : '';
	return '' !== $local ? preg_replace( '/\*([^*]+)\*/u', '<em>$1</em>', esc_html( $local ) ) : '';
}

/**
 * En français, les espaces insécables : fine avant « ? ! ; » et dans les guillemets, insécable avant le deux-points
 * (sur le téléphone, « Paris ? » laissait le point d'interrogation seul en début de ligne).
 *
 * @param string $html Le texte (HTML sans attributs : titre, chapô).
 */
function er_pv_fines( $html ) {
	if ( function_exists( 'er_langue' ) && 'fr' !== er_langue() ) {
		return $html;
	}
	$html = preg_replace( '/[ \x{00A0}]+([?!;»])/u', "\u{202F}$1", $html );
	$html = preg_replace( '/«[ \x{00A0}]+/u', "«\u{202F}", $html );
	return preg_replace( '/[ \x{202F}]+:/u', "\u{00A0}:", $html );
}

/**
 * Une carte debout : l'affiche, la vidéo au survol ; le titre ; le chapô. Sans numéro d'épisode (André, 2 déc. 2026 :
 * pas de compteur d'épisodes).
 *
 * @param WP_Post $p Le contenu.
 */
function er_pv_carte_debout( $p ) {
	$video  = function_exists( 'er_media_video' ) ? er_media_video( $p->ID ) : '';
	$image  = get_the_post_thumbnail(
		$p,
		'large',
		array(
			'alt'      => '',
			'sizes'    => '(max-width: 781px) 46vw, (max-width: 1100px) 31vw, 20vw',
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	);
	$apercu = preg_match( '/\.(mp4|webm|m4v|mov)(\?|$)/i', $video )
		? '<video class="er-pv-apercu" data-src="' . esc_url( $video ) . '" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1"></video>'
		: '';
	$chapo  = has_excerpt( $p ) ? er_pv_fines( wp_kses( $p->post_excerpt, array( 'em' => array() ) ) ) : '';
	return '<li class="er-pv-debout"><a href="' . esc_url( get_permalink( $p ) ) . '">'
		. '<span class="er-pv-cadre">' . ( $image ? $image : ( function_exists( 'er_media_vignette' ) ? er_media_vignette( $p->ID ) : '' ) ) . $apercu
		. '</span>'
		. '<span class="er-pv-titre">' . er_pv_titre( $p ) . '</span>'
		. ( '' !== $chapo ? '<span class="er-pv-chapo">' . $chapo . '</span>' : '' )
		. '</a></li>';
}

/**
 * Une carte couchée : l'image en 16:9 ; un surtitre (la date, la série) ; le titre ; une ligne (qui parlait).
 *
 * @param WP_Post $p       Le contenu.
 * @param string  $surtitre Le surtitre.
 * @param string  $ligne   La ligne sous le titre.
 * @param string  $image   L'image (HTML), ou rien.
 * @param bool    $cachee  Après les premières : cachée tant qu'on n'a pas demandé à tout voir.
 */
function er_pv_carte_couchee( $p, $surtitre, $ligne, $image, $cachee ) {
	return '<li class="er-pv-couchee' . ( $cachee ? ' est-en-reserve' : '' ) . '"><a href="' . esc_url( get_permalink( $p ) ) . '">'
		. '<span class="er-pv-cadre">' . $image . '</span>'
		. ( '' !== $surtitre ? '<span class="er-pv-surtitre">' . esc_html( $surtitre ) . '</span>' : '' )
		. '<span class="er-pv-titre">' . er_pv_titre( $p ) . '</span>'
		. ( '' !== $ligne ? '<span class="er-pv-ligne">' . esc_html( $ligne ) . '</span>' : '' )
		. '</a></li>';
}

/**
 * « Voir les … » : le bouton qui montre le reste d'une liste (sans JavaScript, tout est déjà là).
 *
 * @param string $texte Le texte du bouton.
 * @param string $liste L'identifiant de la liste.
 */
function er_pv_voir_tout( $texte, $liste, $telephone = false ) {
	return '<p class="er-pv-tout' . ( $telephone ? ' est-pour-le-telephone' : '' ) . '"><button type="button" class="er-pv-tout-bouton" aria-controls="' . esc_attr( $liste ) . '" aria-expanded="false" hidden>' . esc_html( $texte ) . '</button></p>';
}

/**
 * La page.
 */
function er_page_videos() {
	$series     = er_pv_series_verticales();
	$rencontres = function_exists( 'er_media_rencontres' ) ? er_media_rencontres( 'video' ) : array();
	$autres     = er_pv_autres();
	$entretiens = er_pv_series_entretiens( $autres );
	$deja       = array();
	foreach ( $entretiens as $s ) {
		foreach ( $s['posts'] as $p ) {
			$deja[] = $p->ID;
		}
	}
	$autres = array_values( array_filter( $autres, fn( $p ) => ! in_array( $p->ID, $deja, true ) ) );

	$entrees  = array();
	$sections = '';

	foreach ( $series as $s ) {
		$terme = $s['terme'];
		$nom   = $terme ? $terme->name : __( 'Nos Reels', 'editeurs-reunis' );
		$titre = $terme && '' !== trim( (string) $terme->description ) ? trim( wp_strip_all_tags( $terme->description ) ) : $nom;
		$ancre = 'serie-' . ( $terme ? $terme->slug : 'reels' );
		$cartes = '';
		foreach ( $s['posts'] as $p ) {
			$cartes .= er_pv_carte_debout( $p );
		}
		$entrees[] = array(
			'texte'   => $nom,
			'lien'    => '#' . $ancre,
			'courant' => ! $entrees,
		);
		$sections .= '<section class="er-pv-section er-pv-serie" id="' . esc_attr( $ancre ) . '">'
			. '<h2 class="er-pv-h2">' . er_titre_oeuvres( esc_html( $titre ) ) . '</h2>'
			. '<ol class="er-pv-grille-debout">' . $cartes . '</ol></section>';
	}

	foreach ( $entretiens as $s ) {
		$terme  = $s['terme'];
		$nom    = $terme ? $terme->name : __( 'Entretiens', 'editeurs-reunis' );
		$titre  = $terme && '' !== trim( (string) $terme->description ) ? trim( wp_strip_all_tags( $terme->description ) ) : $nom;
		$ancre  = 'serie-' . ( $terme ? $terme->slug : 'entretiens' );
		$liste  = 'er-pv-liste-' . $ancre;
		$cartes = '';
		foreach ( $s['posts'] as $i => $p ) {
			$cartes .= er_pv_carte_entretien( $p, $i >= ER_PV_D_ABORD );
		}
		$entrees[] = array(
			'texte'   => $nom,
			'lien'    => '#' . $ancre,
			'courant' => ! $entrees,
		);
		$n         = count( $s['posts'] );
		$sections .= '<section class="er-pv-section er-pv-entretiens" id="' . esc_attr( $ancre ) . '">'
			. '<h2 class="er-pv-h2">' . er_titre_oeuvres( esc_html( $titre ) ) . '</h2>'
			. '<ul class="er-pv-grille-couchee" id="' . esc_attr( $liste ) . '">' . $cartes . '</ul>'
			/* translators: %d: le nombre de vidéos. */
			. ( $n > ER_PV_D_ABORD ? er_pv_voir_tout( sprintf( _n( 'Voir la %d vidéo', 'Voir les %d vidéos', $n, 'editeurs-reunis' ), $n ), $liste ) : '' )
			. '</section>';
	}

	if ( $rencontres ) {
		_prime_post_caches( array_filter( array_map( 'get_post_thumbnail_id', $rencontres ) ), false, true );
		$cartes = '';
		foreach ( $rencontres as $i => $r ) {
			$noms  = wp_get_post_terms( $r->ID, 'er_intervenant', array( 'fields' => 'names' ) );
			$avec  = $noms && ! is_wp_error( $noms ) ? sprintf( /* translators: %s: des noms. */ __( 'Avec %s', 'editeurs-reunis' ), er_pv_noms( $noms ) ) : '';
			$image = has_post_thumbnail( $r )
				? get_the_post_thumbnail(
					$r,
					'large',
					array(
						'alt'      => '',
						'sizes'    => '(max-width: 781px) 92vw, 31vw',
						'loading'  => 'lazy',
						'decoding' => 'async',
					)
				)
				: '';
			$cartes .= er_pv_carte_couchee( $r, function_exists( 'er_evt_quand' ) ? er_evt_quand( $r->ID, false ) : '', $avec, $image, $i >= ER_PV_D_ABORD );
		}
		$entrees[] = array(
			'texte'   => __( 'Les rencontres, à revoir', 'editeurs-reunis' ),
			'lien'    => '#rencontres',
			'courant' => ! $entrees,
		);
		$n         = count( $rencontres );
		$sections .= '<section class="er-pv-section er-pv-rencontres" id="rencontres">'
			. '<h2 class="er-pv-h2">' . esc_html__( 'Les rencontres, à revoir', 'editeurs-reunis' ) . '</h2>'
			. '<ul class="er-pv-grille-couchee" id="er-pv-liste-rencontres">' . $cartes . '</ul>'
			/* translators: %d: le nombre de rencontres filmées. */
			. ( $n > ER_PV_D_ABORD_TEL ? er_pv_voir_tout( sprintf( _n( 'Voir la %d rencontre', 'Voir les %d rencontres', $n, 'editeurs-reunis' ), $n ), 'er-pv-liste-rencontres', $n <= ER_PV_D_ABORD ) : '' )
			. '</section>';
	}

	if ( $autres ) {
		$cartes = '';
		foreach ( $autres as $i => $p ) {
			$serie  = wp_get_post_terms( $p->ID, 'er_serie', array( 'fields' => 'names' ) );
			$image  = get_the_post_thumbnail(
				$p,
				'large',
				array(
					'alt'      => '',
					'sizes'    => '(max-width: 781px) 92vw, 31vw',
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			);
			$image  = $image ? $image : ( function_exists( 'er_media_vignette' ) ? er_media_vignette( $p->ID ) : '' );
			$cartes .= er_pv_carte_couchee( $p, $serie && ! is_wp_error( $serie ) ? $serie[0] : '', '', $image, $i >= ER_PV_D_ABORD );
		}
		$entrees[] = array(
			'texte'   => __( 'Et aussi', 'editeurs-reunis' ),
			'lien'    => '#aussi',
			'courant' => ! $entrees,
		);
		$n         = count( $autres );
		$sections .= '<section class="er-pv-section er-pv-aussi" id="aussi">'
			. '<h2 class="er-pv-h2">' . esc_html__( 'Et aussi', 'editeurs-reunis' ) . '</h2>'
			. '<ul class="er-pv-grille-couchee" id="er-pv-liste-aussi">' . $cartes . '</ul>'
			/* translators: %d: le nombre de vidéos. */
			. ( $n > ER_PV_D_ABORD ? er_pv_voir_tout( sprintf( _n( 'Voir la %d vidéo', 'Voir les %d vidéos', $n, 'editeurs-reunis' ), $n ), 'er-pv-liste-aussi' ) : '' )
			. '</section>';
	}

	if ( '' === $sections ) {
		return '';
	}
	$bande = function_exists( 'er_bande_page' )
		? er_bande_page(
			array(
				'maison'   => 'centre',
				'nom'      => html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ),
				'sommaire' => true,
				'entrees'  => $entrees,
			)
		)
		: '';
	return $bande . '<div class="er-page-videos alignfull">' . $sections . '</div>';
}
add_shortcode( 'er_page_videos', 'er_page_videos' );
