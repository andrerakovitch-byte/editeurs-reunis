<?php
/**
 * La page d'un Reel (2 déc. 2026, planche « U9 · En noir, les flèches au bord » du canevas « Les vidéos sur le site —
 * propositions », avec les retouches d'André) : l'humeur de TikTok, en grand écran, dans le noir de la salle.
 *
 * Sous l'en-tête habituel et le sous-menu du centre, les épisodes de la série en fil : chacun prend la hauteur de
 * l'écran, on fait défiler pour passer au suivant, et le défilement s'arrête sur chaque épisode. Le fil tourne en
 * boucle (André, 2 déc. 2026) : après le dernier épisode revient le premier, avant le premier le dernier. À gauche, calés en bas,
 * la série et l'épisode, le titre en Garamond, le chapô en deux tons et « Partager » ; au milieu, la vidéo, avec ses
 * pictos (la lecture, le son) ; au bord droit de la page, les flèches des épisodes voisins, centrées dans la hauteur ;
 * à droite, le texte de la vidéo, qui suit la parole : la phrase
 * qu'on entend à l'encre, à hauteur de lecture ; les personnes et les livres nommés, en encarts bleu pervenche clair,
 * après le paragraphe qui les nomme, pâlis jusqu'au moment où on les nomme. Ni durée, ni langue, ni pastille ronde.
 * Au téléphone, la vidéo prend l'écran, le titre et le chapô par-dessus ; le texte s'efface (les sous-titres sont dans
 * la vidéo).
 *
 * Le gabarit « single-er_media-reel » sert aux vidéos verticales ; les autres vidéos gardent le leur. Le texte minuté
 * vient de l'extension (er_media_texte_minute()) ; le script, de assets/js/reels.js.
 *
 * @package editeurs-reunis
 */

// Une vidéo verticale prend le gabarit des Reels (templates/single-er_media-reel.html).
add_filter(
	'single_template_hierarchy',
	function ( $gabarits ) {
		$objet = get_queried_object();
		if ( $objet instanceof WP_Post && 'er_media' === $objet->post_type && function_exists( 'er_media_vertical' ) && er_media_vertical( $objet->ID ) ) {
			array_unshift( $gabarits, 'single-er_media-reel.php' );
		}
		return $gabarits;
	}
);

add_action(
	'init',
	function () {
		register_block_type(
			'editeurs-reunis/reels',
			array(
				'api_version'     => 3,
				'title'           => __( 'Les Reels en fil', 'editeurs-reunis' ),
				'render_callback' => function () {
					return is_singular( 'er_media' ) ? er_reels_page( get_queried_object_id() ) : '';
				},
			)
		);
	}
);

/**
 * Un Reel est-il la page affichée ? (Le script ne se charge que là.)
 */
function er_reels_ici() {
	return is_singular( 'er_media' ) && function_exists( 'er_media_vertical' ) && er_media_vertical( get_queried_object_id() );
}

/**
 * Les épisodes du fil : les vidéos verticales de la même série, dans l'ordre des épisodes ; sans série, la vidéo seule.
 *
 * @param int $id La vidéo affichée.
 * @return array{serie:WP_Term|null,episodes:WP_Post[]}
 */
function er_reels_episodes( $id ) {
	$termes = wp_get_post_terms( $id, 'er_serie' );
	$serie  = $termes && ! is_wp_error( $termes ) ? $termes[0] : null;
	if ( ! $serie ) {
		return array(
			'serie'    => null,
			'episodes' => array( get_post( $id ) ),
		);
	}
	$q = new WP_Query(
		array(
			'post_type'      => 'er_media',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'no_found_rows'  => true,
			'tax_query'      => array( array( 'taxonomy' => 'er_serie', 'terms' => $serie->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_query'     => array( array( 'key' => 'er_format', 'value' => 'vertical' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			),
		)
	);
	update_post_thumbnail_cache( $q );
	$episodes = $q->posts;
	if ( ! in_array( (int) $id, wp_list_pluck( $episodes, 'ID' ), true ) ) {
		$episodes = array( get_post( $id ) ); // Une vidéo pas encore publiée, vue en aperçu.
	}
	return array(
		'serie'    => $serie,
		'episodes' => $episodes,
	);
}

/**
 * Un morceau de texte des sous-titres : échappé, *l'italique* entre astérisques, et les mots à trait d'union d'un seul
 * tenant (« a-t-elle » ne se coupe pas en fin de ligne).
 *
 * @param string $texte Le texte.
 */
function er_reels_morceau( $texte ) {
	$html = preg_replace( '/\*([^*]+)\*/u', '<em>$1</em>', esc_html( (string) $texte ) );
	return preg_replace( '/(?<=\p{L})-(?=\p{L})/u', "-\u{2060}", (string) $html );
}

/**
 * Une valeur dans la langue du site, sinon en français, sinon la première.
 *
 * @param mixed  $valeurs { fr, en, ru } ou une chaîne.
 * @param string $langue  La langue.
 */
function er_reels_en( $valeurs, $langue ) {
	if ( ! is_array( $valeurs ) ) {
		return (string) $valeurs;
	}
	if ( ! empty( $valeurs[ $langue ] ) ) {
		return (string) $valeurs[ $langue ];
	}
	return ! empty( $valeurs['fr'] ) ? (string) $valeurs['fr'] : (string) reset( $valeurs );
}

/**
 * Le livre de la boutique qui porte l'un de ces titres (en français, en russe, en anglais), s'il y en a un.
 *
 * @param array $titres { fr, en, ru }.
 */
function er_reels_produit( $titres ) {
	static $vus = array();
	foreach ( array( 'fr', 'ru', 'en' ) as $l ) {
		$t = isset( $titres[ $l ] ) ? (string) $titres[ $l ] : '';
		if ( '' === $t ) {
			continue;
		}
		if ( ! array_key_exists( $t, $vus ) ) {
			$ids        = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'title'          => $t,
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			$vus[ $t ] = $ids ? (int) $ids[0] : 0;
		}
		if ( $vus[ $t ] ) {
			return $vus[ $t ];
		}
	}
	return 0;
}

/**
 * La page d'une personne sur le site (sa page d'auteur), s'il y en a une.
 *
 * @param array $noms { fr, en, ru }.
 */
function er_reels_personne( $noms ) {
	foreach ( (array) $noms as $nom ) {
		$terme = '' !== (string) $nom ? get_term_by( 'name', (string) $nom, 'auteur' ) : false;
		if ( $terme && ! is_wp_error( $terme ) ) {
			$lien = get_term_link( $terme );
			return is_wp_error( $lien ) ? '' : $lien;
		}
	}
	return '';
}

/**
 * Une note : une personne ou un livre nommé dans la vidéo, en encart bleu pervenche clair, sans étiquette (André,
 * 2 déc. 2026) : le nom seul, ou la couverture, le titre, l'auteur et le prix ; un lien quand le site a sa page (la page
 * d'auteur, sa biographie ; le livre de la boutique).
 *
 * @param array  $n      { type: personne|livre, nom | titre, auteur }.
 * @param float  $debut  Le début du sous-titre qui la nomme, en secondes.
 * @param string $langue La langue.
 */
function er_reels_note( $n, $debut, $langue ) {
	$fleche = '<span class="er-reels-note-fleche" aria-hidden="true">→</span>';
	if ( 'livre' === ( $n['type'] ?? '' ) ) {
		$titre   = er_reels_en( $n['titre'] ?? '', $langue );
		$auteur  = er_reels_en( $n['auteur'] ?? '', $langue );
		$produit = er_reels_produit( (array) ( $n['titre'] ?? array() ) );
		$lien    = $produit ? get_permalink( $produit ) : '';
		$image   = $produit ? get_the_post_thumbnail(
			$produit,
			'thumbnail',
			array(
				'alt'     => '',
				'loading' => 'lazy',
			)
		) : '';
		$prix    = '';
		if ( $produit && function_exists( 'wc_get_product' ) ) {
			$p    = wc_get_product( $produit );
			$prix = $p ? trim( html_entity_decode( wp_strip_all_tags( $p->get_price_html() ), ENT_QUOTES, 'UTF-8' ) ) : '';
		}
		$sous   = implode( ' · ', array_filter( array( $auteur, $prix ) ) );
		$dedans = '<span class="er-reels-note-cadre">' . ( $image ? $image : '<span class="er-reels-note-vide"></span>' ) . '</span>'
			. '<span class="er-reels-note-texte"><span class="er-reels-note-titre">' . esc_html( $titre ) . '</span>'
			. ( '' !== $sous ? '<span class="er-reels-note-sous">' . esc_html( $sous ) . '</span>' : '' ) . '</span>'
			. ( $lien ? $fleche : '' );
		$classe = 'er-reels-note er-reels-note-livre';
	} else {
		$noms   = (array) ( $n['nom'] ?? array() );
		$lien   = er_reels_personne( $noms );
		$dedans = '<span class="er-reels-note-titre">' . esc_html( er_reels_en( $noms, $langue ) ) . '</span>' . ( $lien ? $fleche : '' );
		$classe = 'er-reels-note er-reels-note-personne';
	}
	$a = ' data-a="' . esc_attr( (string) $debut ) . '"';
	return $lien
		? '<a class="' . $classe . '" href="' . esc_url( $lien ) . '"' . $a . '>' . $dedans . '</a>'
		: '<div class="' . $classe . '"' . $a . '>' . $dedans . '</div>';
}

/**
 * Le texte d'un épisode : les paragraphes, les sous-titres à la suite (un clic sur l'un y ramène la vidéo : un plus,
 * pour la souris ; des boutons ne se suivraient pas dans la ligne, Chrome en fait des blocs), les notes après le
 * paragraphe qui les nomme.
 *
 * @param array  $texte  Le texte minuté (er_media_texte_minute()).
 * @param string $langue La langue.
 */
function er_reels_texte( $texte, $langue ) {
	$cues   = $texte['cues'];
	$debuts = array_values( array_unique( array_merge( array( 0 ), $texte['paragraphes'] ) ) );
	sort( $debuts );
	$notes = array();
	foreach ( $texte['notes'] as $n ) {
		$notes[ (int) ( $n['cue'] ?? 0 ) ][] = $n;
	}
	$html = '';
	foreach ( $debuts as $k => $debut ) {
		$fin    = isset( $debuts[ $k + 1 ] ) ? $debuts[ $k + 1 ] : count( $cues );
		$vers   = '';
		$encart = '';
		for ( $i = $debut; $i < $fin; $i++ ) {
			$a     = (float) ( $cues[ $i ]['a'] ?? 0 );
			$t     = er_reels_en( $cues[ $i ], $langue );
			$vers .= '<span class="er-reels-vers" data-a="' . esc_attr( (string) $a ) . '">' . er_reels_morceau( $t ) . '</span> ';
			foreach ( $notes[ $i ] ?? array() as $n ) {
				$encart .= er_reels_note( $n, $a, $langue );
			}
		}
		$html .= '<div class="er-reels-para"><p>' . rtrim( $vers ) . '</p>' . ( '' !== $encart ? '<div class="er-reels-notes">' . $encart . '</div>' : '' ) . '</div>';
	}
	return $html;
}

/**
 * Un picto au trait.
 *
 * @param string $nom    son, muet, pause, lire, haut, bas, partager.
 * @param int    $taille La taille, en px.
 */
function er_reels_picto( $nom, $taille = 24 ) {
	$traits = array(
		'son'      => '<path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/>',
		'muet'     => '<path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="m22 9-6 6"/><path d="m16 9 6 6"/>',
		'pause'    => '<path d="M8 5v14"/><path d="M16 5v14"/>',
		'lire'     => '<path d="M7 4.5v15l12-7.5z"/>',
		'haut'     => '<path d="M5 15l7-7 7 7"/>',
		'bas'      => '<path d="M5 9l7 7 7-7"/>',
		'partager' => '<path d="M12 3v12"/><path d="M8 7l4-4 4 4"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/>',
	);
	return '<svg class="er-reels-picto er-reels-picto-' . esc_attr( $nom ) . '" width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . ( 'pause' === $nom ? '2.2' : '1.7' ) . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $traits[ $nom ] . '</svg>';
}

/**
 * Le chapô en deux tons : la première phrase à l'encre, la suite en gris.
 *
 * @param string $html Le chapô (HTML simple).
 */
function er_reels_chapo( $html ) {
	if ( preg_match( '/^(.+?[.?!…])\s+(?=[\p{Lu}«<])(.+)$/us', $html, $m ) ) {
		return $m[1] . ' <span class="er-reels-chapo-suite">' . $m[2] . '</span>';
	}
	return $html;
}

/**
 * La page d'un Reel : le sous-menu du centre, puis le fil des épisodes et leur texte.
 *
 * @param int $id La vidéo affichée.
 */
function er_reels_page( $id ) {
	$fil      = er_reels_episodes( $id );
	$episodes = $fil['episodes'];
	$total    = count( $episodes );
	$langue   = function_exists( 'er_langue' ) ? er_langue() : 'fr';
	$serie    = $fil['serie'] ? $fil['serie']->name : '';
	$diapos   = '';
	$textes   = '';
	$courant  = 0;
	foreach ( $episodes as $i => $p ) {
		$ici = (int) $p->ID === (int) $id;
		if ( $ici ) {
			$courant = $i;
		}
		$titre  = function_exists( 'er_pv_titre' ) ? er_pv_titre( $p ) : esc_html( get_the_title( $p ) );
		$chapo  = has_excerpt( $p ) ? wp_kses( $p->post_excerpt, array( 'em' => array() ) ) : '';
		$chapo  = function_exists( 'er_pv_fines' ) ? er_pv_fines( $chapo ) : $chapo;
		$video  = function_exists( 'er_media_video' ) ? er_media_video( $p->ID ) : '';
		$affi   = get_the_post_thumbnail_url( $p, 'large' );
		$lien   = get_permalink( $p );
		$balise = $ici ? 'h1' : 'h2';
		/* translators: 1: le numéro de l'épisode, 2: le nombre d'épisodes */
		$numero  = sprintf( __( 'Épisode %1$d sur %2$d', 'editeurs-reunis' ), $i + 1, $total );
		$numero  = '' !== $serie ? $serie . ' · ' . $numero : $numero;
		$diapos .= '<article class="er-reels-diapo' . ( $ici ? ' est-en-vue' : '' ) . '" data-i="' . (int) $i . '" data-lien="' . esc_url( $lien ) . '" data-titre="' . esc_attr( wp_strip_all_tags( $titre ) ) . '">'
			. '<div class="er-reels-infos">'
			. '<p class="er-reels-numero">' . esc_html( $numero ) . '</p>'
			. '<' . $balise . ' class="er-reels-titre">' . $titre . '</' . $balise . '>'
			. ( '' !== $chapo ? '<p class="er-reels-chapo">' . er_reels_chapo( $chapo ) . '</p>' : '' )
			. '<button type="button" class="er-reels-partager">' . er_reels_picto( 'partager', 18 ) . '<span class="er-reels-partager-mot">' . esc_html__( 'Partager', 'editeurs-reunis' ) . '</span></button>'
			. '</div>'
			. '<div class="er-reels-video">'
			. '<video class="er-reels-lecteur"' . ( $ici ? ' src="' . esc_url( $video ) . '" preload="metadata"' : ' data-src="' . esc_url( $video ) . '" preload="none"' )
			. ( $affi ? ' poster="' . esc_url( $affi ) . '"' : '' ) . ' muted loop playsinline></video>'
			. '<span class="er-reels-voile er-reels-voile-haut" aria-hidden="true"></span><span class="er-reels-voile er-reels-voile-bas" aria-hidden="true"></span>'
			. '<span class="er-reels-coin"><button type="button" class="er-reels-picto-bouton er-reels-partager-picto" aria-label="' . esc_attr__( 'Partager', 'editeurs-reunis' ) . '">' . er_reels_picto( 'partager', 24 ) . '</button></span>'
			. '<button type="button" class="er-reels-picto-bouton er-reels-lecture" aria-label="' . esc_attr__( 'Mettre en pause', 'editeurs-reunis' ) . '" data-pause="' . esc_attr__( 'Mettre en pause', 'editeurs-reunis' ) . '" data-lire="' . esc_attr__( 'Lire la vidéo', 'editeurs-reunis' ) . '">' . er_reels_picto( 'pause' ) . er_reels_picto( 'lire' ) . '</button>'
			. '<button type="button" class="er-reels-picto-bouton er-reels-son" aria-label="' . esc_attr__( 'Mettre le son', 'editeurs-reunis' ) . '" data-mettre="' . esc_attr__( 'Mettre le son', 'editeurs-reunis' ) . '" data-couper="' . esc_attr__( 'Couper le son', 'editeurs-reunis' ) . '">' . er_reels_picto( 'muet' ) . er_reels_picto( 'son' ) . '</button>'
			. '<span class="er-reels-progres" aria-hidden="true"></span>'
			. '</div>'
			. '</article>';
		$texte   = function_exists( 'er_media_texte_minute' ) ? er_media_texte_minute( $p->ID ) : null;
		$textes .= '<div class="er-reels-texte" data-i="' . (int) $i . '"' . ( $ici ? '' : ' hidden' ) . '>'
			. ( $texte ? '<div class="er-reels-defile">' . er_reels_texte( $texte, $langue ) . '</div>' : '' )
			. '</div>';
	}

	$entrees = array();
	foreach ( ( function_exists( 'er_pages_des_maisons' ) ? er_pages_des_maisons()['centre'] : array() ) as $chemin => $libelle ) {
		$entrees[] = array(
			'texte'   => $libelle,
			'lien'    => er_lien( $chemin ),
			'courant' => 'centre-culturel/videos/' === $chemin,
		);
	}
	$bande = function_exists( 'er_bande_page' ) ? er_bande_page(
		array(
			'maison'  => 'centre',
			'nom'     => __( 'Nos vidéos', 'editeurs-reunis' ),
			'entrees' => $entrees,
			'libelle' => __( 'Le centre culturel', 'editeurs-reunis' ),
		)
	) : '';

	return $bande
		. '<section class="er-reels alignfull" data-courant="' . (int) $courant . '" data-copie="' . esc_attr__( 'Lien copié', 'editeurs-reunis' ) . '" aria-label="' . esc_attr( '' !== $serie ? $serie : __( 'Les Reels', 'editeurs-reunis' ) ) . '">'
		. '<div class="er-reels-fil" tabindex="-1">' . $diapos . '</div>'
		. '<div class="er-reels-nav">'
		. '<button type="button" class="er-reels-picto-bouton er-reels-avant" aria-label="' . esc_attr__( 'Épisode précédent', 'editeurs-reunis' ) . '"' . ( 1 === $total ? ' disabled' : '' ) . '>' . er_reels_picto( 'haut', 32 ) . '</button>'
		. '<button type="button" class="er-reels-picto-bouton er-reels-apres" aria-label="' . esc_attr__( 'Épisode suivant', 'editeurs-reunis' ) . '"' . ( 1 === $total ? ' disabled' : '' ) . '>' . er_reels_picto( 'bas', 32 ) . '</button>'
		. '</div>'
		. '<aside class="er-reels-textes" aria-label="' . esc_attr__( 'Le texte de la vidéo', 'editeurs-reunis' ) . '">' . $textes . '</aside>'
		. '</section>';
}
