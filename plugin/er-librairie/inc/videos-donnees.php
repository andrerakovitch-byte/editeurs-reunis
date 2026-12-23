<?php
/**
 * Les vidéos en données (23 déc. 2026, André : « utilise la transcription pour multiplier les métadonnées, pour
 * qu'elles apparaissent dans les résultats vidéo de Google »).
 *
 * Chaque vidéo du site devient un VideoObject : celles de « Vidéos et podcasts » (les entretiens, les Reels, les
 * conversations filmées) et les enregistrements des rencontres. Leur texte minuté (la transcription) en donne le plus :
 * la transcription entière (transcript), la durée, les chapitres en extraits (Clip : les « moments clés » que Google
 * montre sous une vidéo, chacun à son adresse ?t=), les personnes et les livres nommés (mentions, reliés à leurs
 * pages), les langues où on peut la lire ; sans chapitres, Google peut trouver lui-même les moments clés
 * (SeekToAction). Et, d'ailleurs : la vignette, la date, la série, les personnes et les sujets, la rencontre filmée
 * (recordedAt), le centre qui la publie. La page d'une vidéo démarre au moment que donne ?t= (les scripts du thème,
 * et er_vid_depart() pour les lecteurs de YouTube que la page pose elle-même).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Une durée en secondes, au format ISO 8601 (« PT18M24S »).
 *
 * @param float $secondes La durée.
 */
function er_vid_duree_iso( $secondes ) {
	$s = (int) round( (float) $secondes );
	if ( $s <= 0 ) {
		return '';
	}
	$h = intdiv( $s, 3600 );
	$m = intdiv( $s % 3600, 60 );
	$r = $s % 60;
	return 'PT' . ( $h ? $h . 'H' : '' ) . ( $m ? $m . 'M' : '' ) . ( $r || ( ! $h && ! $m ) ? $r . 'S' : '' );
}

/**
 * La fin d'un texte minuté, en secondes : la fin de sa dernière phrase (b), sinon son début.
 *
 * @param array $texte Le texte minuté (er_media_texte_minute).
 */
function er_vid_fin( $texte ) {
	$fin = 0.0;
	foreach ( (array) ( $texte['cues'] ?? array() ) as $c ) {
		$fin = max( $fin, (float) ( $c['b'] ?? $c['a'] ?? 0 ) );
	}
	return $fin;
}

/**
 * Les langues où le texte se lit (fr, en, ru), d'après sa première phrase.
 *
 * @param array $texte Le texte minuté.
 * @return string[]
 */
function er_vid_langues( $texte ) {
	$premiere = (array) ( $texte['cues'][0] ?? array() );
	return array_values( array_filter( array( 'fr', 'en', 'ru' ), fn( $l ) => ! empty( $premiere[ $l ] ) && is_string( $premiere[ $l ] ) ) );
}

/**
 * La transcription en texte suivi, dans une langue (le français à défaut) : un paragraphe par début de paragraphe, les
 * astérisques des titres ôtés.
 *
 * @param array  $texte  Le texte minuté.
 * @param string $langue fr, en ou ru.
 */
function er_vid_transcription( $texte, $langue = 'fr' ) {
	$cues   = array_values( (array) ( $texte['cues'] ?? array() ) );
	$debuts = array_values( array_unique( array_merge( array( 0 ), array_map( 'intval', (array) ( $texte['paragraphes'] ?? array() ) ) ) ) );
	sort( $debuts );
	$paragraphes = array();
	foreach ( $debuts as $k => $debut ) {
		$fin    = $debuts[ $k + 1 ] ?? count( $cues );
		$phrase = array();
		for ( $i = $debut; $i < $fin && isset( $cues[ $i ] ); $i++ ) {
			$t = $cues[ $i ][ $langue ] ?? $cues[ $i ]['fr'] ?? '';
			if ( is_string( $t ) && '' !== trim( $t ) ) {
				$phrase[] = trim( str_replace( '*', '', $t ) );
			}
		}
		if ( $phrase ) {
			$paragraphes[] = implode( ' ', $phrase );
		}
	}
	return implode( "\n\n", $paragraphes );
}

/**
 * Les chapitres en extraits (Clip) : leur titre, leur début et leur fin, et l'adresse qui lance la vidéo à leur début.
 * Au moins deux chapitres, sinon rien (un seul n'est pas un moment clé).
 *
 * @param array  $texte   Le texte minuté.
 * @param string $adresse L'adresse de la page.
 * @param string $langue  La langue des titres (fr à défaut).
 */
function er_vid_extraits( $texte, $adresse, $langue = 'fr' ) {
	$cues      = array_values( (array) ( $texte['cues'] ?? array() ) );
	$chapitres = array_values(
		array_filter(
			(array) ( $texte['chapitres'] ?? array() ),
			fn( $c ) => isset( $cues[ (int) ( $c['cue'] ?? -1 ) ] ) && '' !== trim( (string) ( $c[ $langue ] ?? $c['fr'] ?? '' ) )
		)
	);
	if ( count( $chapitres ) < 2 ) {
		return array();
	}
	$fin      = (int) ceil( er_vid_fin( $texte ) );
	$extraits = array();
	foreach ( $chapitres as $k => $c ) {
		$debut = (int) floor( (float) $cues[ (int) $c['cue'] ]['a'] );
		$apres = isset( $chapitres[ $k + 1 ] ) ? (int) floor( (float) $cues[ (int) $chapitres[ $k + 1 ]['cue'] ]['a'] ) : $fin;
		if ( $apres <= $debut ) {
			continue;
		}
		$extraits[] = array(
			'@type'       => 'Clip',
			'name'        => trim( str_replace( '*', '', (string) ( $c[ $langue ] ?? $c['fr'] ) ) ),
			'startOffset' => $debut,
			'endOffset'   => $apres,
			'url'         => add_query_arg( 't', $debut, $adresse ),
		);
	}
	return count( $extraits ) >= 2 ? $extraits : array();
}

/**
 * Les personnes et les livres que nomme le texte (ses notes), chacun une fois : une personne qui a sa page y est
 * reliée (son @id), un livre porte son auteur.
 *
 * @param array $texte Le texte minuté.
 * @return array[]
 */
function er_vid_mentions( $texte ) {
	$vus      = array();
	$mentions = array();
	foreach ( (array) ( $texte['notes'] ?? array() ) as $n ) {
		$type = (string) ( $n['type'] ?? '' );
		if ( 'personne' === $type ) {
			$nom = trim( (string) ( $n['nom']['fr'] ?? '' ) );
			if ( '' === $nom || isset( $vus[ 'p' . $nom ] ) ) {
				continue;
			}
			$vus[ 'p' . $nom ] = true;
			$t                 = function_exists( 'er_personne_trouver' ) ? er_personne_trouver( $nom ) : null;
			$mentions[]        = $t && function_exists( 'er_ld_nom' ) ? array_merge( er_ld_nom( $t ), array( 'name' => $nom ) ) : array( '@type' => 'Person', 'name' => $nom );
		} elseif ( 'livre' === $type ) {
			$titre = trim( str_replace( '*', '', (string) ( $n['titre']['fr'] ?? '' ) ) );
			if ( '' === $titre || isset( $vus[ 'l' . $titre ] ) ) {
				continue;
			}
			$vus[ 'l' . $titre ] = true;
			$auteur              = trim( (string) ( $n['auteur']['fr'] ?? '' ) );
			$mentions[]          = array_filter(
				array(
					'@type'  => 'Book',
					'name'   => $titre,
					'author' => '' !== $auteur ? array( '@type' => 'Person', 'name' => $auteur ) : '',
				)
			);
		}
	}
	return $mentions;
}

/**
 * Un VideoObject, de ce qu'on sait d'une vidéo. Les champs vides tombent.
 *
 * @param array $v nom, description, adresse, vignettes, date, duree (secondes), fichier (contentUrl), youtube
 *                 (l'identifiant), langue, texte (le texte minuté, ou null), personnes, mots, serie, rencontre (@id),
 *                 cherchable (la page démarre à ?t=).
 */
function er_vid_objet( $v ) {
	$texte    = is_array( $v['texte'] ?? null ) ? $v['texte'] : null;
	$adresse  = (string) ( $v['adresse'] ?? '' );
	$duree    = (float) ( $v['duree'] ?? 0 );
	$duree    = $duree > 0 ? $duree : ( $texte ? er_vid_fin( $texte ) : 0 );
	$langue   = (string) ( $v['langue'] ?? 'fr' );
	$yt       = (string) ( $v['youtube'] ?? '' );
	$extraits = $texte ? er_vid_extraits( $texte, $adresse ) : array();
	$transcr  = $texte ? er_vid_transcription( $texte, $langue ) : '';
	// Les titres d'œuvres du chapô sont entre astérisques (*L'Archipel du Goulag*) : pas dans les données.
	$desc     = trim( str_replace( '*', '', (string) ( $v['description'] ?? '' ) ) );
	if ( '' === $desc && '' !== $transcr ) {
		$desc = function_exists( 'er_donnees_court' ) ? er_donnees_court( str_replace( "\n\n", ' ', $transcr ), 300 ) : mb_substr( $transcr, 0, 300 );
	}
	$vignettes = array_values( array_unique( array_filter( array_merge( (array) ( $v['vignettes'] ?? array() ), '' !== $yt ? array( 'https://i.ytimg.com/vi/' . $yt . '/maxresdefault.jpg', 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg' ) : array() ) ) ) );
	$objet     = array(
		'@type'        => 'VideoObject',
		'@id'          => '' !== (string) ( $v['id'] ?? '' ) ? (string) $v['id'] : ( '' !== $adresse ? $adresse . '#video' . ( '' !== $yt ? '-' . $yt : '' ) : '' ),
		'name'         => str_replace( '*', '', (string) ( $v['nom'] ?? '' ) ),
		'description'  => $desc,
		'url'          => $adresse,
		'thumbnailUrl' => $vignettes,
		'uploadDate'   => (string) ( $v['date'] ?? '' ),
		'duration'     => er_vid_duree_iso( $duree ),
		'contentUrl'   => (string) ( $v['fichier'] ?? '' ),
		'embedUrl'     => '' !== $yt ? 'https://www.youtube.com/embed/' . $yt : '',
		'inLanguage'   => $langue,
		'transcript'   => $transcr,
		'hasPart'      => $extraits,
		'about'        => array_values( (array) ( $v['personnes'] ?? array() ) ),
		'mentions'     => $texte ? er_vid_mentions( $texte ) : array(),
		'keywords'     => (string) ( $v['mots'] ?? '' ),
		'isPartOf'     => '' !== (string) ( $v['serie'] ?? '' ) ? array( '@type' => 'CreativeWorkSeries', 'name' => (string) $v['serie'] ) : '',
		'recordedAt'   => '' !== (string) ( $v['rencontre'] ?? '' ) ? array( '@id' => (string) $v['rencontre'] ) : '',
		'publisher'    => function_exists( 'er_ld_centre' ) ? er_ld_centre() : '',
	);
	// Les langues où on peut aussi la lire (le texte traduit) : des sous-titres, pour les moteurs.
	if ( $texte ) {
		$autres = array_values( array_diff( er_vid_langues( $texte ), array( $langue ) ) );
		if ( $autres ) {
			$objet['subtitleLanguage'] = $autres;
		}
	}
	// Une durée inconnue (un enregistrement de rencontre sans texte) : une rencontre dure plus de deux minutes.
	if ( ! $extraits && ! empty( $v['cherchable'] ) && '' !== $adresse && ( $duree >= 120 || $duree <= 0 ) ) {
		$objet['potentialAction'] = array(
			'@type'             => 'SeekToAction',
			'target'            => $adresse . ( false === strpos( $adresse, '?' ) ? '?' : '&' ) . 't={seek_to_second_number}',
			'startOffset-input' => 'required name=seek_to_second_number',
		);
	}
	return array_filter( $objet, fn( $x ) => '' !== $x && array() !== $x && null !== $x );
}

/**
 * La langue d'une vidéo d'après son titre : le russe s'il est en cyrillique, sinon le français.
 *
 * @param string $titre Le titre.
 */
function er_vid_langue_du_titre( $titre ) {
	$lettres = preg_match_all( '/\p{L}/u', (string) $titre );
	return $lettres && preg_match_all( '/\p{Cyrillic}/u', (string) $titre ) > $lettres / 2 ? 'ru' : 'fr';
}

/**
 * Le VideoObject d'une page de « Vidéos et podcasts » (une vidéo, pas un podcast), ou rien.
 *
 * @param WP_Post $p Le contenu.
 */
function er_vid_media( $p ) {
	if ( ! $p instanceof WP_Post || 'er_media' !== $p->post_type || 'podcast' === get_post_meta( $p->ID, 'er_genre', true ) ) {
		return array();
	}
	$id      = $p->ID;
	$adresse = get_permalink( $id );
	$liens   = function_exists( 'er_media_liens' ) ? er_media_liens( $id ) : array();
	$lien    = $liens ? $liens[0][1] : '';
	$versions = function_exists( 'er_media_versions' ) ? er_media_versions( $id ) : array();
	$video    = $versions ? ( $versions['fr'] ?? reset( $versions ) ) : $lien;
	$yt      = function_exists( 'er_rcn_youtube' ) ? er_rcn_youtube( $lien ) : '';
	$titre   = html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' );
	$texte   = function_exists( 'er_media_texte_minute' ) ? er_media_texte_minute( $id ) : null;
	$auteurs = wp_get_post_terms( $id, 'auteur' );
	$series  = wp_get_post_terms( $id, 'er_serie', array( 'fields' => 'names' ) );
	$vertical = function_exists( 'er_media_vertical' ) && er_media_vertical( $id );
	return er_vid_objet(
		array(
			'id'          => function_exists( 'er_id_uri' ) ? er_id_uri( 'video', $id ) : '',
			'nom'         => $titre,
			'description' => has_excerpt( $id ) ? html_entity_decode( wp_strip_all_tags( $p->post_excerpt ), ENT_QUOTES, 'UTF-8' ) : '',
			'adresse'     => $adresse,
			'vignettes'   => array_filter( array( function_exists( 'er_partage_image' ) ? er_partage_image( $p ) : '', get_the_post_thumbnail_url( $id, 'large' ) ) ),
			'date'        => get_the_date( 'c', $id ),
			'duree'       => 60 * (int) get_post_meta( $id, 'er_duree', true ),
			'fichier'     => preg_match( '/\.(mp4|webm|m4v|mov)(\?|$)/i', (string) $video ) ? $video : '',
			'youtube'     => $yt,
			'langue'      => er_vid_langue_du_titre( $titre ),
			'texte'       => $texte,
			'personnes'   => array_map( 'er_ld_nom', is_wp_error( $auteurs ) ? array() : $auteurs ),
			'mots'        => function_exists( 'er_ld_mots' ) ? er_ld_mots( $id, array( 'er_sujet', 'er_serie' ) ) : '',
			'serie'       => $series && ! is_wp_error( $series ) ? html_entity_decode( $series[0], ENT_QUOTES, 'UTF-8' ) : '',
			'cherchable'  => ! $vertical,
		)
	);
}

/**
 * Les VideoObject des enregistrements d'une rencontre (ses vidéos de YouTube) : le premier porte le texte de la
 * rencontre, s'il y en a un ; tous, la rencontre filmée.
 *
 * @param WP_Post $p La rencontre.
 * @return array[]
 */
function er_vid_rencontre( $p ) {
	if ( ! $p instanceof WP_Post || ! defined( 'ER_EVT' ) || ER_EVT !== $p->post_type || ! function_exists( 'er_evt_videos' ) || ! function_exists( 'er_rcn_youtube' ) ) {
		return array();
	}
	$id      = $p->ID;
	$adresse = get_permalink( $id );
	$titre   = html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' );
	$debut   = function_exists( 'er_evt_date' ) ? er_evt_date( $id ) : null;
	$texte   = function_exists( 'er_rcn_texte_minute' ) ? er_rcn_texte_minute( $id ) : null;
	$langue  = function_exists( 'er_rcn_langue_originale' ) ? er_rcn_langue_originale( $id ) : 'fr';
	$termes  = wp_get_post_terms( $id, 'er_intervenant' );
	$gens    = array();
	foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
		$personne = function_exists( 'er_evt_personne' ) ? er_evt_personne( $t ) : null;
		$gens[]   = $personne ? array_merge( er_ld_nom( $personne ), array( 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) ) : array( '@type' => 'Person', 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) );
	}
	$objets = array();
	foreach ( er_evt_videos( $id ) as $i => list( $legende, $url ) ) {
		$yt = er_rcn_youtube( $url );
		if ( '' === $yt ) {
			continue;
		}
		$premier  = empty( $objets );
		$objets[] = er_vid_objet(
			array(
				'nom'         => '' !== $legende ? $legende : $titre,
				'description' => has_excerpt( $id ) ? html_entity_decode( wp_strip_all_tags( $p->post_excerpt ), ENT_QUOTES, 'UTF-8' ) : '',
				'adresse'     => $adresse,
				'vignettes'   => array_filter( array( get_the_post_thumbnail_url( $id, 'large' ) ) ),
				// La date de la rencontre : celle de l'enregistrement.
				'date'        => $debut ? $debut->format( 'c' ) : get_the_date( 'c', $id ),
				'youtube'     => $yt,
				'langue'      => $langue,
				'texte'       => $premier ? $texte : null,
				'personnes'   => $gens,
				'mots'        => function_exists( 'er_ld_mots' ) ? er_ld_mots( $id, array( 'er_sujet', 'er_cycle' ) ) : '',
				'rencontre'   => function_exists( 'er_id_uri' ) ? er_id_uri( 'rencontre', $id ) : $adresse,
				'id'          => ( function_exists( 'er_id_uri' ) ? er_id_uri( 'rencontre', $id ) : $adresse ) . '#video-' . $yt,
				'cherchable'  => $premier,
			)
		);
	}
	return $objets;
}

/**
 * Le moment où démarrer une vidéo, d'après ?t= (en secondes) ; 0 sinon.
 */
function er_vid_depart() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- un nombre, en lecture.
	return isset( $_GET['t'] ) ? max( 0, (int) $_GET['t'] ) : 0;
}

// Les lecteurs de YouTube que la page pose elle-même (une conversation filmée) démarrent au moment demandé.
add_filter(
	'embed_oembed_html',
	function ( $html, $url ) {
		$t = er_vid_depart();
		if ( ! $t || ! preg_match( '#youtube\.com|youtu\.be#', (string) $url ) ) {
			return $html;
		}
		return preg_replace_callback(
			'#src="(https://www\.youtube(?:-nocookie)?\.com/embed/[^"]+)"#',
			fn( $m ) => 'src="' . esc_url( add_query_arg( 'start', $t, html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) ) . '"',
			$html,
			1
		);
	},
	10,
	2
);

// /centre-culturel/videos-et-podcasts/, le début de l'adresse de chaque vidéo, n'était pas une page (une 404, l'audit
// du 22 déc. 2026) : il mène à la page des vidéos, dans la même langue.
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}
		$chemin = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- comparé à un motif fixe.
		if ( preg_match( '#^((?:ru|en)/)?centre-culturel/videos-et-podcasts$#', $chemin, $m ) ) {
			wp_safe_redirect( home_url( '/' . ( $m[1] ?? '' ) . 'centre-culturel/videos/' ), 301 );
			exit;
		}
	}
);
