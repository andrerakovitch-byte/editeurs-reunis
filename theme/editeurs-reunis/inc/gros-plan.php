<?php
/**
 * Le gros plan d'un épisode (3 déc. 2026, planches « PE5 · Variante : les ondes d'un bord à l'autre » et « PE7 · PE5,
 * le texte ouvert » du canevas « Les podcasts sur le site », PE4 au téléphone) : la page d'un épisode que la barre
 * d'écoute sait jouer.
 *
 * Sous le fil, un aplat noir de la hauteur de l'écran. Les ondes le traversent d'un bord à l'autre, en gros plan autour
 * de l'instant : elles défilent, l'instant reste au milieu, sous un trait blanc et le temps. Dessous, la phrase qu'on
 * entend, en grand, la précédente au-dessus en gris (quand l'épisode a son texte, relu). En bas, la série, l'épisode et
 * le titre ; la frise de tout l'épisode, la vitesse, −15 s, la lecture, +30 s, le fichier ; « Lire tout le texte » et
 * « Partager cet épisode ». La croix ramène aux podcasts ; les flèches, au bord droit, passent aux épisodes voisins.
 * « Lire tout le texte » fait remonter les ondes en bandeau et ouvre le texte au milieu, en colonne de lecture : les
 * minutes dans la marge, la phrase qu'on entend allumée sur un voile pervenche, les personnes et les livres nommés en
 * encarts (ceux des Reels) ; le bas ne bouge pas. Au téléphone (PE4), tout se range en colonne : « Épisode 1 » et le
 * chevron qui referme, la carte des ondes et des commandes, le titre, puis le texte qui suit la voix.
 *
 * Le son, c'est la barre d'écoute (inc/ecoute.php, assets/js/ecoute.js) : le gros plan la pilote et la suit, et elle
 * s'efface tant qu'il montre l'épisode qui joue. Le texte : la transcription collée dans la fiche de l'épisode,
 * montrée une fois relue (er-librairie/inc/medias-texte.php). Le script : assets/js/gros-plan.js ; les styles :
 * assets/css/54-gros-plan.css. Sous l'aplat, sur le papier, le reste de la page à la manière d'une rencontre (planche E3) :
 * la pochette de la série dans la marge, le texte de l'épisode et ses étiquettes, puis les modules (les livres de la
 * série, « À lire, à revoir »).
 *
 * @package editeurs-reunis
 */

/**
 * La série d'un épisode que la barre sait jouer : [ la série (celle de er_pc_series()), son rang ], sinon null.
 *
 * @param int $id L'épisode.
 */
function er_gp_serie( $id ) {
	static $vus = array();
	$id = (int) $id;
	if ( array_key_exists( $id, $vus ) ) {
		return $vus[ $id ];
	}
	$vus[ $id ] = null;
	if ( 'er_media' !== get_post_type( $id ) || 'podcast' !== get_post_meta( $id, 'er_genre', true ) || ! function_exists( 'er_ec_source' ) || '' === er_ec_source( $id ) || ! function_exists( 'er_pc_series' ) ) {
		return null;
	}
	foreach ( er_pc_series() as $serie ) {
		foreach ( $serie['episodes'] as $i => $ep ) {
			if ( (int) $ep->ID === $id ) {
				$vus[ $id ] = array( $serie, $i );
				return $vus[ $id ];
			}
		}
	}
	return null;
}

/**
 * La page qu'on regarde est-elle le gros plan d'un épisode ?
 */
function er_gp_ici() {
	return is_singular( 'er_media' ) && null !== er_gp_serie( get_queried_object_id() );
}

// Son gabarit (templates/single-er_media-ecoute.html).
add_filter(
	'single_template_hierarchy',
	function ( $gabarits ) {
		if ( er_gp_ici() ) {
			array_unshift( $gabarits, 'single-er_media-ecoute.php' );
		}
		return $gabarits;
	}
);

add_action(
	'init',
	function () {
		// Le gros plan ; sous lui, sur le papier, la pochette de la série dans la marge et les livres dont elle parle
		// (la page d'une rencontre, planche E3 : la même grille, les mêmes modules).
		foreach ( array(
			'editeurs-reunis/gros-plan'          => array( __( 'Le gros plan d’un épisode', 'editeurs-reunis' ), 'er_gp_html' ),
			'editeurs-reunis/gros-plan-pochette' => array( __( 'La pochette de la série d’un épisode', 'editeurs-reunis' ), 'er_gp_pochette' ),
			'editeurs-reunis/gros-plan-livres'   => array( __( 'Les livres de la série d’un épisode', 'editeurs-reunis' ), 'er_gp_livres' ),
		) as $nom => list( $titre, $rendu ) ) {
			register_block_type(
				$nom,
				array(
					'api_version'     => 3,
					'title'           => $titre,
					'uses_context'    => array( 'postId' ),
					'render_callback' => function ( $attributs, $contenu, $bloc ) use ( $rendu ) {
						$id = isset( $bloc->context['postId'] ) ? (int) $bloc->context['postId'] : (int) get_the_ID();
						return call_user_func( $rendu, $id );
					},
				)
			);
		}
	}
);

/**
 * Sous le gros plan, dans la marge : la pochette de la série, qui mène à son volet de la page des podcasts (comme
 * l'affiche d'une rencontre).
 *
 * @param int $id L'épisode.
 */
function er_gp_pochette( $id ) {
	$trouve = er_gp_serie( $id );
	if ( ! $trouve ) {
		return '';
	}
	$terme = $trouve[0]['terme'];
	$image = (int) get_term_meta( $terme->term_id, 'er_pochette', true );
	$img   = $image ? wp_get_attachment_image(
		$image,
		'medium_large',
		false,
		array(
			'alt'     => '',
			'loading' => 'lazy',
		)
	) : '';
	if ( ! $img ) {
		return '';
	}
	$nom = html_entity_decode( $terme->name, ENT_QUOTES, 'UTF-8' );
	return '<figure class="er-rcn-affiche er-gp-pochette"><a href="' . esc_url( er_lien( 'centre-culturel/podcasts/' ) . '#serie-' . rawurlencode( $terme->slug ) ) . '" aria-label="' . esc_attr( $nom ) . '">' . $img . '</a>'
		. '<figcaption class="er-gp-pochette-nom">' . esc_html( $nom ) . '</figcaption></figure>';
}

/**
 * Sous le gros plan : les livres dont parle la série (ceux de sa fiche), en module « À la librairie », comme sur la page
 * d'une rencontre. Sans prix ni panier, hors de la librairie.
 *
 * @param int $id L'épisode.
 */
function er_gp_livres( $id ) {
	$trouve = er_gp_serie( $id );
	if ( ! $trouve || ! function_exists( 'er_pc_livres' ) ) {
		return '';
	}
	$html = '';
	foreach ( er_pc_livres( $trouve[0]['terme'] ) as $pid ) {
		$auteurs = wp_get_post_terms( $pid, 'auteur', array( 'fields' => 'names' ) );
		$html   .= '<li class="er-evt-livre"><a href="' . esc_url( get_permalink( $pid ) ) . '">'
			. '<span class="er-evt-livre-couverture">' . get_the_post_thumbnail(
				$pid,
				'woocommerce_thumbnail',
				array(
					'alt'     => '',
					'loading' => 'lazy',
				)
			) . '</span>'
			. '<span class="er-evt-livre-auteur">' . esc_html( implode( ', ', is_wp_error( $auteurs ) ? array() : $auteurs ) ) . '</span>'
			. '<span class="er-evt-livre-titre">' . esc_html( html_entity_decode( get_the_title( $pid ), ENT_QUOTES, 'UTF-8' ) ) . '</span></a></li>';
	}
	return $html ? '<section class="er-evt-livres"><h2 class="er-evt-section">' . esc_html__( 'À la librairie', 'editeurs-reunis' ) . '</h2><ul>' . $html . '</ul></section>' : '';
}

/**
 * Un temps, en minutes et secondes (« 4:12 », « 1:02:05 »).
 *
 * @param int $s Les secondes.
 */
function er_gp_temps( $s ) {
	$s = max( 0, (int) $s );
	$h = intdiv( $s, 3600 );
	$m = intdiv( $s % 3600, 60 );
	return ( $h ? $h . ':' . str_pad( (string) $m, 2, '0', STR_PAD_LEFT ) : (string) $m ) . ':' . str_pad( (string) ( $s % 60 ), 2, '0', STR_PAD_LEFT );
}

/**
 * Un picto au trait, aux mesures des planches.
 *
 * @param string $nom    croix, bas, haut, recul, avance, lire, pause, fichier, fleche.
 * @param int    $taille La taille, en px.
 */
function er_gp_picto( $nom, $taille = 24 ) {
	$traits = array(
		'croix'   => '<path d="M6 6l12 12M18 6L6 18"/>',
		'bas'     => '<path d="M6 9l6 6 6-6"/>',
		'haut'    => '<path d="M6 15l6-6 6 6"/>',
		'recul'   => '<path d="M4 12a8 8 0 1 0 2.4-5.7"/><path d="M4 4v4.5h4.5"/>',
		'avance'  => '<path d="M20 12a8 8 0 1 1-2.4-5.7"/><path d="M20 4v4.5h-4.5"/>',
		'lire'    => '<path d="M7.5 5v14l11.5-7z" fill="currentColor" stroke="none"/>',
		'pause'   => '<path d="M8 5v14"/><path d="M16 5v14"/>',
		'fichier' => '<path d="M12 4v11"/><path d="m7 10 5 5 5-5"/><path d="M5 20h14"/>',
	);
	return '<svg class="er-gp-picto er-gp-picto-' . esc_attr( $nom ) . '" width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . ( 'pause' === $nom ? '2' : '1.7' ) . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $traits[ $nom ] . '</svg>';
}

/**
 * Le texte de l'épisode, pour le gros plan : les paragraphes, leur minute dans la marge, les phrases à la suite (un
 * clic sur l'une y ramène l'écoute), les personnes et les livres nommés en encarts après le paragraphe qui les nomme.
 *
 * @param array $texte Le texte minuté (er_media_texte_minute()).
 */
function er_gp_texte( $texte ) {
	$langue = function_exists( 'er_langue' ) ? er_langue() : 'fr';
	$cues   = $texte['cues'];
	$debuts = array_values( array_unique( array_merge( array( 0 ), array_map( 'intval', $texte['paragraphes'] ) ) ) );
	sort( $debuts );
	$notes = array();
	foreach ( $texte['notes'] as $n ) {
		$notes[ (int) ( $n['cue'] ?? 0 ) ][] = $n;
	}
	$html = '';
	foreach ( $debuts as $k => $debut ) {
		if ( ! isset( $cues[ $debut ] ) ) {
			continue;
		}
		$fin    = isset( $debuts[ $k + 1 ] ) ? $debuts[ $k + 1 ] : count( $cues );
		$vers   = '';
		$encart = '';
		for ( $i = $debut; $i < $fin; $i++ ) {
			$a     = (float) ( $cues[ $i ]['a'] ?? 0 );
			$t     = function_exists( 'er_reels_en' ) ? er_reels_en( $cues[ $i ], $langue ) : (string) ( $cues[ $i ]['fr'] ?? '' );
			$t     = function_exists( 'er_reels_morceau' ) ? er_reels_morceau( $t ) : esc_html( $t );
			$vers .= '<span class="er-gp-vers" data-a="' . esc_attr( (string) $a ) . '">' . $t . '</span> ';
			foreach ( $notes[ $i ] ?? array() as $n ) {
				$encart .= function_exists( 'er_reels_note' ) ? er_reels_note( $n, $a, $langue ) : '';
			}
		}
		$html .= '<div class="er-gp-para"><span class="er-gp-minute" aria-hidden="true">' . esc_html( er_gp_temps( (float) ( $cues[ $debut ]['a'] ?? 0 ) ) ) . '</span>'
			. '<p>' . rtrim( $vers ) . '</p>' . ( '' !== $encart ? '<div class="er-gp-notes">' . $encart . '</div>' : '' ) . '</div>';
	}
	return $html;
}

/**
 * Le gros plan d'un épisode.
 *
 * @param int $id L'épisode.
 */
function er_gp_html( $id ) {
	$trouve = er_gp_serie( $id );
	if ( ! $trouve ) {
		return '';
	}
	list( $serie, $rang ) = $trouve;
	$terme                = $serie['terme'];
	$episodes             = $serie['episodes'];
	$post                 = get_post( $id );
	list( $n, $titre )    = er_pc_titre_coupe( $post );
	$n                    = $n ? $n : $rang + 1;
	$src                  = er_ec_source( $id );
	$duree                = 60 * (int) get_post_meta( $id, 'er_duree', true );
	$texte                = function_exists( 'er_media_texte_relu' ) ? er_media_texte_relu( $id ) : null;
	$nom_serie            = html_entity_decode( $terme->name, ENT_QUOTES, 'UTF-8' );
	/* translators: %d: un numéro d'épisode. */
	$numero = sprintf( __( 'Épisode %d', 'editeurs-reunis' ), $n );
	$retour = er_lien( 'centre-culturel/podcasts/' ) . '#serie-' . rawurlencode( $terme->slug );

	// Les ondes, le trait de l'instant, le temps.
	$ondes = '<div class="er-gp-ondes">'
		. '<span class="er-gp-instant" aria-hidden="true">0:00</span>'
		. '<canvas class="er-gp-toile" aria-hidden="true"></canvas>'
		. '<span class="er-gp-trait" aria-hidden="true"></span>'
		. '<div class="er-gp-curseur" role="slider" tabindex="0" aria-label="' . esc_attr__( 'Position dans l’épisode', 'editeurs-reunis' ) . '" aria-valuemin="0" aria-valuemax="' . (int) $duree . '" aria-valuenow="0" aria-valuetext="0:00"></div>'
		. '</div>';

	// Le milieu : la phrase qu'on entend, ou le chapô ; le texte entier, fermé.
	$milieu = '';
	if ( $texte ) {
		$milieu .= '<div class="er-gp-sous" aria-hidden="true"><p class="er-gp-sous-avant"></p> <p class="er-gp-sous-ici"></p> <p class="er-gp-sous-apres"></p></div>'
			. '<div class="er-gp-texte" id="er-gp-texte" hidden>'
			. '<div class="er-gp-texte-tete"><span class="er-gp-texte-nom">' . esc_html__( 'Le texte de l’épisode', 'editeurs-reunis' ) . '</span>'
			. '<span class="er-gp-texte-source">' . esc_html__( 'Transcription automatique, relue', 'editeurs-reunis' ) . '</span></div>'
			. '<div class="er-gp-texte-defile" tabindex="0">' . er_gp_texte( $texte ) . '</div></div>';
	} elseif ( has_excerpt( $id ) ) {
		$milieu .= '<p class="er-gp-chapo">' . esc_html( wp_strip_all_tags( get_the_excerpt( $id ) ) ) . '</p>';
	}

	// La frise de tout l'épisode, le temps, les commandes.
	$lecteur = '<div class="er-gp-lecteur">'
		. '<div class="er-gp-frise" aria-hidden="true"><canvas class="er-gp-frise-toile"></canvas><span class="er-gp-frise-trait"></span></div>'
		. '<div class="er-gp-temps"><span class="er-gp-ecoule">0:00</span><span class="er-gp-total">' . esc_html( $duree ? er_gp_temps( $duree ) : '' ) . '</span></div>'
		. '<div class="er-gp-commandes">'
		. '<button type="button" class="er-gp-vitesse" aria-label="' . esc_attr__( 'Vitesse de lecture', 'editeurs-reunis' ) . '">1×</button>'
		. '<div class="er-gp-trois">'
		. '<button type="button" class="er-gp-bouton er-gp-recul" aria-label="' . esc_attr__( 'Reculer de 15 secondes', 'editeurs-reunis' ) . '">' . er_gp_picto( 'recul' ) . '</button>'
		. '<button type="button" class="er-gp-bouton er-gp-lecture" aria-label="' . esc_attr__( 'Écouter', 'editeurs-reunis' ) . '">' . er_gp_picto( 'lire' ) . '</button>'
		. '<button type="button" class="er-gp-bouton er-gp-avance" aria-label="' . esc_attr__( 'Avancer de 30 secondes', 'editeurs-reunis' ) . '">' . er_gp_picto( 'avance' ) . '</button>'
		. '</div>'
		. '<a class="er-gp-bouton er-gp-fichier" href="' . esc_url( $src ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__( 'Télécharger l’épisode (mp3)', 'editeurs-reunis' ) . '">' . er_gp_picto( 'fichier', 22 ) . '</a>'
		. '</div></div>';

	// « Lire tout le texte », « Partager cet épisode » et ses adresses.
	$lien     = get_permalink( $id );
	$titre_tx = wp_strip_all_tags( $titre );
	$partage  = array(
		array( 'courriel', __( 'Courriel', 'editeurs-reunis' ), 'mailto:?subject=' . rawurlencode( $titre_tx ) . '&body=' . rawurlencode( $lien ) ),
		array( 'whatsapp', 'WhatsApp', 'https://wa.me/?text=' . rawurlencode( $titre_tx . "\n" . $lien ) ),
		array( 'facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $lien ) ),
	);
	$reseaux  = '';
	foreach ( $partage as list( $cle, $nom, $adresse ) ) {
		$logo     = 'courriel' === $cle ? ( function_exists( 'er_reels_picto' ) ? er_reels_picto( 'courriel', 20 ) : '' ) : ( function_exists( 'er_reels_logo' ) ? er_reels_logo( $cle, 20 ) : '' );
		$reseaux .= '<a class="er-gp-reseau" href="' . esc_url( $adresse ) . '"' . ( 'courriel' === $cle ? '' : ' target="_blank" rel="noopener"' ) . ' aria-label="' . esc_attr( $nom ) . '">' . $logo . '</a>';
	}
	$liens = '<div class="er-gp-liens">'
		. ( $texte ? '<button type="button" class="er-gp-lien er-gp-ouvrir" aria-expanded="false" aria-controls="er-gp-texte"><span class="er-gp-lien-mot">' . esc_html__( 'Lire tout le texte', 'editeurs-reunis' ) . '</span><span class="er-gp-lien-fleche" aria-hidden="true">→</span></button>' : '' )
		. '<button type="button" class="er-gp-lien er-gp-partager" aria-expanded="false" aria-controls="er-gp-partage"><span class="er-gp-lien-mot">' . esc_html__( 'Partager cet épisode', 'editeurs-reunis' ) . '</span><span class="er-gp-lien-fleche" aria-hidden="true">→</span></button>'
		. '<div class="er-gp-partage" id="er-gp-partage" hidden><div class="er-gp-reseaux">' . $reseaux . '</div>'
		. '<button type="button" class="er-gp-copier" data-lien="' . esc_url( $lien ) . '">' . esc_html__( 'Copier le lien', 'editeurs-reunis' ) . '</button></div>'
		. '</div>';

	// Les épisodes voisins, au bord droit (comme sur la page d'un Reel).
	$voisins = '';
	foreach ( array(
		array( $rang - 1, 'haut', __( 'Épisode précédent', 'editeurs-reunis' ) ),
		array( $rang + 1, 'bas', __( 'Épisode suivant', 'editeurs-reunis' ) ),
	) as list( $j, $sens, $mot ) ) {
		if ( isset( $episodes[ $j ] ) ) {
			$voisins .= '<a class="er-gp-voisin" href="' . esc_url( get_permalink( $episodes[ $j ] ) ) . '" aria-label="' . esc_attr( $mot . ' : ' . wp_strip_all_tags( er_pc_titre_coupe( $episodes[ $j ] )[1] ) ) . '">' . er_gp_picto( $sens, 26 ) . '</a>';
		} else {
			$voisins .= '<span class="er-gp-voisin est-absent" aria-hidden="true">' . er_gp_picto( $sens, 26 ) . '</span>';
		}
	}

	$titres = function_exists( 'er_titre_oeuvres' ) ? er_titre_oeuvres( esc_html( $titre ) ) : esc_html( $titre );

	return '<section class="er-gp alignfull' . ( $texte ? ' a-un-texte' : '' ) . '" data-gp="' . esc_attr( $terme->slug . '|' . $id ) . '" data-gp-id="' . (int) $id . '" data-gp-duree="' . (int) $duree . '" aria-labelledby="er-gp-titre">'
		. '<p class="er-gp-tete-tel">' . esc_html( $numero ) . '</p>'
		. '<a class="er-gp-fermer" href="' . esc_url( $retour ) . '" aria-label="' . esc_attr__( 'Fermer : revenir aux podcasts', 'editeurs-reunis' ) . '">' . er_gp_picto( 'croix', 22 ) . er_gp_picto( 'bas', 24 ) . '</a>'
		. $ondes
		. '<div class="er-gp-milieu">' . $milieu . '</div>'
		. '<div class="er-gp-titre"><p class="er-gp-sur"><span class="er-gp-sur-serie">' . esc_html( $nom_serie ) . '</span><span class="er-gp-sur-ep"> · ' . esc_html( $numero ) . '</span></p>'
		. '<h1 class="er-gp-h1" id="er-gp-titre">' . $titres . '</h1></div>'
		. $lecteur
		. $liens
		. '<nav class="er-gp-voisins" aria-label="' . esc_attr__( 'Les épisodes voisins', 'editeurs-reunis' ) . '">' . $voisins . '</nav>'
		. '</section>'
		// Les épisodes de la série, pour la barre d'écoute.
		. '<script type="application/json" id="er-ec-donnees">' . wp_json_encode( er_ec_donnees( array( $serie ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! er_gp_ici() ) {
			return;
		}
		$fichier = get_theme_file_path( 'assets/js/gros-plan.js' );
		wp_enqueue_script(
			'editeurs-reunis-gros-plan',
			get_theme_file_uri( 'assets/js/gros-plan.js' ),
			array( 'editeurs-reunis-ecoute' ),
			wp_get_theme()->get( 'Version' ) . '.' . filemtime( $fichier ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_add_inline_script(
			'editeurs-reunis-gros-plan',
			'window.erGrosPlan = ' . wp_json_encode(
				array(
					'lire'    => __( 'Écouter', 'editeurs-reunis' ),
					'pause'   => __( 'Mettre en pause', 'editeurs-reunis' ),
					'ouvrir'  => __( 'Lire tout le texte', 'editeurs-reunis' ),
					'fermer'  => __( 'Refermer le texte', 'editeurs-reunis' ),
					/* translators: %s: une vitesse (« 1,5× »). */
					'vitesse' => __( 'Vitesse de lecture : %s', 'editeurs-reunis' ),
					'copie'   => __( 'Lien copié', 'editeurs-reunis' ),
					/* translators: 1: le temps écoulé, 2: la durée. */
					'sur'     => __( '%1$s sur %2$s', 'editeurs-reunis' ),
				)
			) . ';',
			'before'
		);
	}
);
