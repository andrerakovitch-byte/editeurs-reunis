<?php
/**
 * La page d'un Reel (2 déc. 2026, planche « U9 · En noir, les flèches au bord » du canevas « Les vidéos sur le site —
 * propositions », avec les retouches d'André) : l'humeur de TikTok, en grand écran, dans le noir de la salle.
 *
 * Sous l'en-tête habituel et le sous-menu du centre, les vidéos de la série en fil (sans compteur d'épisodes) : chacune prend la hauteur de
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
 * 2 déc. 2026) : le nom seul, ou la couverture, le titre et l'auteur (jamais le prix hors de la librairie) ; un lien
 * quand le site a sa page (la page d'auteur, sa biographie ; le livre de la boutique). Les noms et les titres en
 * Garamond, les titres de livres en italique.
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
		$sous    = $auteur; // Pas de prix hors de la librairie (André, 2 déc. 2026).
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
 * @param string $nom    son, muet, pause, lire, haut, bas, partager, courriel, lien, croix.
 * @param int    $taille La taille, en px.
 */
function er_reels_picto( $nom, $taille = 24 ) {
	$traits    = array(
		'son'      => '<path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/>',
		'muet'     => '<path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="m22 9-6 6"/><path d="m16 9 6 6"/>',
		'pause'    => '<path d="M8 5v14"/><path d="M16 5v14"/>',
		'lire'     => '<path d="M7 4.5v15l12-7.5z"/>',
		'haut'     => '<path d="M5 15l7-7 7 7"/>',
		'bas'      => '<path d="M5 9l7 7 7-7"/>',
		'partager' => '<path d="M12 3v12"/><path d="M8 7l4-4 4 4"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/>',
		'courriel' => '<rect x="3" y="5" width="18" height="14"/><path d="M3 7l9 6 9-6"/>',
		'lien'     => '<path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/>',
		'croix'    => '<path d="M6 6l12 12"/><path d="M18 6L6 18"/>',
	);
	$epaisseur = array(
		'pause'    => '2.2',
		'courriel' => '1.6',
		'croix'    => '1.6',
	);
	return '<svg class="er-reels-picto er-reels-picto-' . esc_attr( $nom ) . '" width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . ( $epaisseur[ $nom ] ?? '1.7' ) . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $traits[ $nom ] . '</svg>';
}

/**
 * Le logo d'un réseau, en une couleur (celle du texte) : les dessins de simple-icons (CC0), sans leur nom (André,
 * 3 déc. 2026 : « enlève les noms des réseaux sociaux, c'est redondant »).
 *
 * @param string $nom    whatsapp, instagram, facebook.
 * @param int    $taille La taille, en px.
 */
function er_reels_logo( $nom, $taille = 24 ) {
	$dessins = array(
		'whatsapp'  => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z',
		'instagram' => 'M7.0301.084c-1.2768.0602-2.1487.264-2.911.5634-.7888.3075-1.4575.72-2.1228 1.3877-.6652.6677-1.075 1.3368-1.3802 2.127-.2954.7638-.4956 1.6365-.552 2.914-.0564 1.2775-.0689 1.6882-.0626 4.947.0062 3.2586.0206 3.6671.0825 4.9473.061 1.2765.264 2.1482.5635 2.9107.308.7889.72 1.4573 1.388 2.1228.6679.6655 1.3365 1.0743 2.1285 1.38.7632.295 1.6361.4961 2.9134.552 1.2773.056 1.6884.069 4.9462.0627 3.2578-.0062 3.668-.0207 4.9478-.0814 1.28-.0607 2.147-.2652 2.9098-.5633.7889-.3086 1.4578-.72 2.1228-1.3881.665-.6682 1.0745-1.3378 1.3795-2.1284.2957-.7632.4966-1.636.552-2.9124.056-1.2809.0692-1.6898.063-4.948-.0063-3.2583-.021-3.6668-.0817-4.9465-.0607-1.2797-.264-2.1487-.5633-2.9117-.3084-.7889-.72-1.4568-1.3876-2.1228C21.2982 1.33 20.628.9208 19.8378.6165 19.074.321 18.2017.1197 16.9244.0645 15.6471.0093 15.236-.005 11.977.0014 8.718.0076 8.31.0215 7.0301.0839m.1402 21.6932c-1.17-.0509-1.8053-.2453-2.2287-.408-.5606-.216-.96-.4771-1.3819-.895-.422-.4178-.6811-.8186-.9-1.378-.1644-.4234-.3624-1.058-.4171-2.228-.0595-1.2645-.072-1.6442-.079-4.848-.007-3.2037.0053-3.583.0607-4.848.05-1.169.2456-1.805.408-2.2282.216-.5613.4762-.96.895-1.3816.4188-.4217.8184-.6814 1.3783-.9003.423-.1651 1.0575-.3614 2.227-.4171 1.2655-.06 1.6447-.072 4.848-.079 3.2033-.007 3.5835.005 4.8495.0608 1.169.0508 1.8053.2445 2.228.408.5608.216.96.4754 1.3816.895.4217.4194.6816.8176.9005 1.3787.1653.4217.3617 1.056.4169 2.2263.0602 1.2655.0739 1.645.0796 4.848.0058 3.203-.0055 3.5834-.061 4.848-.051 1.17-.245 1.8055-.408 2.2294-.216.5604-.4763.96-.8954 1.3814-.419.4215-.8181.6811-1.3783.9-.4224.1649-1.0577.3617-2.2262.4174-1.2656.0595-1.6448.072-4.8493.079-3.2045.007-3.5825-.006-4.848-.0608M16.953 5.5864A1.44 1.44 0 1 0 18.39 4.144a1.44 1.44 0 0 0-1.437 1.4424M5.8385 12.012c.0067 3.4032 2.7706 6.1557 6.173 6.1493 3.4026-.0065 6.157-2.7701 6.1506-6.1733-.0065-3.4032-2.771-6.1565-6.174-6.1498-3.403.0067-6.156 2.771-6.1496 6.1738M8 12.0077a4 4 0 1 1 4.008 3.9921A3.9996 3.9996 0 0 1 8 12.0077',
		'facebook'  => 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z',
	);
	return '<svg class="er-reels-logo" width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="' . $dessins[ $nom ] . '"/></svg>';
}

/**
 * La fiche « Partager » d'un épisode (planche « P7·4 · Sur la vidéo », 3 déc. 2026) : elle monte du bas de la vidéo,
 * sur un voile noir flouté. Les logos seuls (WhatsApp, Instagram, Facebook, le courriel) et la croix ; « Copier le
 * lien » ; « Partager en story », avec l'aperçu de l'image verticale (le script la dessine : assets/js/reels.js).
 *
 * @param string $titre      Le titre, en texte.
 * @param string $titre_html Le titre, en HTML (les titres d'œuvres en italique).
 * @param string $lien       L'adresse de l'épisode.
 * @param string $affiche    L'affiche de la vidéo (vide s'il n'y en a pas).
 */
function er_reels_feuille( $titre, $titre_html, $lien, $affiche ) {
	$titre   = html_entity_decode( $titre, ENT_QUOTES, 'UTF-8' );
	$reseaux = array(
		array( 'whatsapp', 'WhatsApp', 'https://wa.me/?text=' . rawurlencode( $titre . "\n" . $lien ) ),
		array( 'instagram', 'Instagram', 'https://www.instagram.com/direct/inbox/' ), // Pas de partage par adresse : le script passe par le téléphone, ou copie le lien.
		array( 'facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $lien ) ),
	);
	$logos   = '';
	foreach ( $reseaux as $r ) {
		$logos .= '<a class="er-reels-reseau er-reels-reseau-' . $r[0] . '" href="' . esc_url( $r[2] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $r[1] ) . '">' . er_reels_logo( $r[0] ) . '</a>';
	}
	$logos .= '<a class="er-reels-reseau er-reels-reseau-courriel" href="' . esc_url( 'mailto:?subject=' . rawurlencode( $titre ) . '&body=' . rawurlencode( $lien ) ) . '" aria-label="' . esc_attr__( 'Courriel', 'editeurs-reunis' ) . '">' . er_reels_picto( 'courriel', 24 ) . '</a>';

	$mini = '<span class="er-reels-story-mini" aria-hidden="true">'
		. ( '' !== $affiche ? '<img src="' . esc_url( $affiche ) . '" alt="" loading="lazy" decoding="async">' : '' )
		. '<span class="er-reels-story-titre">' . $titre_html . '</span></span>';

	return '<div class="er-reels-feuille" role="dialog" aria-label="' . esc_attr__( 'Partager', 'editeurs-reunis' ) . '" hidden>'
		. '<div class="er-reels-feuille-haut"><div class="er-reels-reseaux">' . $logos . '</div>'
		. '<button type="button" class="er-reels-picto-bouton er-reels-fermer" aria-label="' . esc_attr__( 'Fermer', 'editeurs-reunis' ) . '">' . er_reels_picto( 'croix', 22 ) . '</button></div>'
		. '<button type="button" class="er-reels-copier">' . er_reels_picto( 'lien', 20 ) . '<span class="er-reels-copier-mot">' . esc_html__( 'Copier le lien', 'editeurs-reunis' ) . '</span></button>'
		. '<button type="button" class="er-reels-story">' . $mini
		. '<span class="er-reels-story-texte"><span class="er-reels-story-mot">' . esc_html__( 'Partager en story', 'editeurs-reunis' ) . '</span>'
		. '<span class="er-reels-story-sous">' . esc_html__( 'L’image verticale, pour Instagram, WhatsApp ou Facebook', 'editeurs-reunis' ) . '</span></span></button>'
		. '</div>';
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
		$grande = get_the_post_thumbnail_url( $p, 'full' );
		$lien   = function_exists( 'er_media_adresse' ) ? er_media_adresse( $p ) : get_permalink( $p ); // dans la langue du site
		$balise = $ici ? 'h1' : 'h2';
		$texte  = wp_strip_all_tags( $titre );
		// Le titre pour l'image de story : les titres d'œuvres entre astérisques (le script les met en italique).
		$etoile  = wp_strip_all_tags( str_replace( array( '<em>', '</em>' ), '*', $titre ) );
		$diapos .= '<article class="er-reels-diapo' . ( $ici ? ' est-en-vue' : '' ) . '" data-i="' . (int) $i . '" data-lien="' . esc_url( $lien ) . '" data-titre="' . esc_attr( $texte ) . '" data-titre-story="' . esc_attr( $etoile ) . '"'
			. ( $grande ? ' data-affiche="' . esc_url( $grande ) . '"' : '' ) . ' data-nom="' . esc_attr( $p->post_name ) . '">'
			. '<div class="er-reels-infos">'
			. ( '' !== $serie ? '<p class="er-reels-numero">' . esc_html( $serie ) . '</p>' : '' ) // La série seule : pas de compteur d'épisodes (André, 2 déc. 2026).
			. '<' . $balise . ' class="er-reels-titre">' . $titre . '</' . $balise . '>'
			. ( '' !== $chapo ? '<p class="er-reels-chapo">' . er_reels_chapo( $chapo ) . '</p>' : '' )
			// « Partager cette vidéo → », la ligne entre deux filets (planche « B3 · La ligne », 3 déc. 2026).
			. '<button type="button" class="er-reels-partager" aria-haspopup="dialog" aria-expanded="false"><span class="er-reels-partager-mot">' . esc_html__( 'Partager cette vidéo', 'editeurs-reunis' ) . '</span><span class="er-reels-partager-fleche" aria-hidden="true">→</span></button>'
			. '</div>'
			. '<div class="er-reels-video">'
			. '<video class="er-reels-lecteur"' . ( $ici ? ' src="' . esc_url( $video ) . '" preload="metadata"' : ' data-src="' . esc_url( $video ) . '" preload="none"' )
			. ( $affi ? ' poster="' . esc_url( $affi ) . '"' : '' ) . ' muted loop playsinline' . ( $ici ? ' autoplay' : '' ) . '></video>' // L'épisode demandé démarre seul, sans le son.
			. '<span class="er-reels-voile er-reels-voile-haut" aria-hidden="true"></span><span class="er-reels-voile er-reels-voile-bas" aria-hidden="true"></span>'
			. '<span class="er-reels-coin"><button type="button" class="er-reels-picto-bouton er-reels-partager-picto" aria-haspopup="dialog" aria-expanded="false" aria-label="' . esc_attr__( 'Partager', 'editeurs-reunis' ) . '">' . er_reels_picto( 'partager', 24 ) . '</button></span>'
			. '<button type="button" class="er-reels-picto-bouton er-reels-lecture" aria-label="' . esc_attr__( 'Mettre en pause', 'editeurs-reunis' ) . '" data-pause="' . esc_attr__( 'Mettre en pause', 'editeurs-reunis' ) . '" data-lire="' . esc_attr__( 'Lire la vidéo', 'editeurs-reunis' ) . '">' . er_reels_picto( 'pause' ) . er_reels_picto( 'lire' ) . '</button>'
			. '<button type="button" class="er-reels-picto-bouton er-reels-son" aria-label="' . esc_attr__( 'Mettre le son', 'editeurs-reunis' ) . '" data-mettre="' . esc_attr__( 'Mettre le son', 'editeurs-reunis' ) . '" data-couper="' . esc_attr__( 'Couper le son', 'editeurs-reunis' ) . '">' . er_reels_picto( 'muet' ) . er_reels_picto( 'son' ) . '</button>'
			. '<span class="er-reels-progres" aria-hidden="true"></span>'
			. er_reels_feuille( $texte, $titre, $lien, $affi ? $affi : '' )
			. '</div>'
			. '</article>';
		$minute  = function_exists( 'er_media_texte_minute' ) ? er_media_texte_minute( $p->ID ) : null;
		$textes .= '<div class="er-reels-texte" data-i="' . (int) $i . '"' . ( $ici ? '' : ' hidden' ) . '>'
			. ( $minute ? '<div class="er-reels-defile">' . er_reels_texte( $minute, $langue ) . '</div>' : '' )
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
		. '<section class="er-reels alignfull" data-courant="' . (int) $courant . '" data-copie="' . esc_attr__( 'Lien copié', 'editeurs-reunis' ) . '" data-serie="' . esc_attr( $serie ) . '" data-site="' . esc_attr__( 'Centre Soljenitsyne', 'editeurs-reunis' ) . '" aria-label="' . esc_attr( '' !== $serie ? $serie : __( 'Les Reels', 'editeurs-reunis' ) ) . '">'
		. '<div class="er-reels-fil" tabindex="-1">' . $diapos . '</div>'
		. '<div class="er-reels-nav">'
		. '<button type="button" class="er-reels-picto-bouton er-reels-avant" aria-label="' . esc_attr__( 'Épisode précédent', 'editeurs-reunis' ) . '"' . ( 1 === $total ? ' disabled' : '' ) . '>' . er_reels_picto( 'haut', 32 ) . '</button>'
		. '<button type="button" class="er-reels-picto-bouton er-reels-apres" aria-label="' . esc_attr__( 'Épisode suivant', 'editeurs-reunis' ) . '"' . ( 1 === $total ? ' disabled' : '' ) . '>' . er_reels_picto( 'bas', 32 ) . '</button>'
		. '</div>'
		. '<aside class="er-reels-textes" aria-label="' . esc_attr__( 'Le texte de la vidéo', 'editeurs-reunis' ) . '">' . $textes . '</aside>'
		. '</section>';
}
