<?php
/**
 * La page d'une vidéo longue, couchée (planche « H4 · Les sous-titres dans l'image » du canevas « Les vidéos sur le
 * site — propositions », retenue par André le 4 déc. 2026, après la planche H2 des surtitres, « perturbante ») : une
 * seule vidéo, sans sous-titres incrustés, quelle que soit la langue.
 *
 * Sur la bande noire de la salle, la vidéo et, sur l'image, la phrase qu'on entend en sous-titre, dans la langue du
 * site, dans le cartouche bleu nuit des Reels (un bouton les masque). Dessous, les commandes : lire, reculer de 10 s,
 * passer à la question suivante, la frise (un segment par question ; au survol, comme les chapitres de YouTube, la
 * question posée à ce moment et le minutage), le son et son volume, les sous-titres, le plein écran. Le plein écran
 * prend l'image et ses commandes, posées sur l'image et effacées quand la souris ne bouge plus ; sur l'iPhone, dont le
 * plein écran est celui du téléphone, la vidéo reçoit les sous-titres en piste de texte. Les cartons de la vidéo (son
 * titre au début, le remerciement à la fin) sont écrits par la page, dans la langue du site, sur les aplats que la
 * vidéo garde vides.
 *
 * En dessous, sur le papier : à gauche, accrochés, la série, le titre, « Partager cette vidéo → », le chapô et le
 * sommaire (les questions, « André, 4 déc. 2026 ») ; à droite, le texte de la vidéo, les chapitres en intertitres, les
 * questions en italique, la phrase qu'on entend soulignée de pervenche, les personnes et les livres nommés en encarts.
 * Un clic sur une phrase ou une question y mène la vidéo. Ni durée affichée, ni langue, ni pastille.
 *
 * Sans script : la vidéo garde les commandes du navigateur, le texte se lit tel quel.
 *
 * Elle sert à une vidéo couchée qui a sa vidéo seule (er_media_video_seule()) et son texte minuté
 * (er_media_texte_minute()) ; le script est assets/js/surtitres.js.
 *
 * @package editeurs-reunis
 */

/**
 * La vidéo affichée a-t-elle sa page à surtitres ? Son fichier vidéo, sinon rien.
 *
 * @param int $id Le contenu.
 */
function er_surtitres_video( $id ) {
	if ( 'er_media' !== get_post_type( $id ) || ! function_exists( 'er_media_video_seule' ) || ! function_exists( 'er_media_texte_minute' ) ) {
		return '';
	}
	$video = er_media_video_seule( $id );
	return '' !== $video && er_media_texte_minute( $id ) ? $video : '';
}

/**
 * La page affichée est-elle une vidéo à surtitres ? (Le script ne se charge que là.)
 */
function er_surtitres_ici() {
	return is_singular( 'er_media' ) && '' !== er_surtitres_video( (int) get_queried_object_id() );
}

// Une vidéo couchée qui a sa vidéo seule et son texte prend le gabarit des surtitres
// (templates/single-er_media-surtitres.html).
add_filter(
	'single_template_hierarchy',
	function ( $gabarits ) {
		$objet = get_queried_object();
		if ( $objet instanceof WP_Post && '' !== er_surtitres_video( $objet->ID ) ) {
			array_unshift( $gabarits, 'single-er_media-surtitres.php' );
		}
		return $gabarits;
	}
);

add_action(
	'init',
	function () {
		register_block_type(
			'editeurs-reunis/surtitres',
			array(
				'api_version'     => 3,
				'title'           => __( 'La vidéo et ses surtitres', 'editeurs-reunis' ),
				'render_callback' => function () {
					return is_singular( 'er_media' ) ? er_surtitres_page( get_queried_object_id() ) : '';
				},
			)
		);
	}
);

/**
 * Un morceau de texte : échappé, *…* en italique, les traits d'union tenus (er_reels_morceau()).
 *
 * @param string $texte Le texte.
 */
function er_surtitres_morceau( $texte ) {
	if ( function_exists( 'er_reels_morceau' ) ) {
		return er_reels_morceau( $texte );
	}
	return preg_replace( '/\*([^*]+)\*/u', '<em>$1</em>', esc_html( (string) $texte ) );
}

/**
 * Les questions de l'entretien : chaque suite de répliques de l'intervieweuse qui ouvre un paragraphe et à laquelle on
 * répond (ni les relances au fil d'une réponse, ni le remerciement de la fin). Pour chacune, sa première réplique, son début, et ce qu'elle demande : ses phrases
 * à point d'interrogation, sinon sa dernière phrase (« André, 4 déc. 2026 : le titre, c'est la question en cours »).
 *
 * @param array  $texte  Le texte minuté.
 * @param string $langue La langue.
 * @return array[] [ 'cue' => int, 'a' => float, 't' => string (*…* : un titre d'œuvre) ]
 */
function er_surtitres_questions( $texte, $langue ) {
	$cues   = $texte['cues'];
	$ouvres = array_flip( array_map( 'intval', array_merge( array( 0 ), (array) ( $texte['paragraphes'] ?? array() ) ) ) );
	foreach ( (array) ( $texte['chapitres'] ?? array() ) as $h ) {
		$ouvres[ (int) ( $h['cue'] ?? 0 ) ] = true;
	}
	$questions = array();
	foreach ( $cues as $i => $c ) {
		if ( empty( $c['q'] ) || ! isset( $ouvres[ $i ] ) || ( $i > 0 && ! empty( $cues[ $i - 1 ]['q'] ) ) ) {
			continue;
		}
		$bloc = array();
		for ( $j = $i; isset( $cues[ $j ] ) && ! empty( $cues[ $j ]['q'] ); $j++ ) {
			$bloc[] = er_reels_en( $cues[ $j ], $langue );
		}
		if ( ! isset( $cues[ $j ] ) ) {
			continue; // le remerciement de la fin : personne n'y répond
		}
		$phrases = preg_split( '/(?<=[.?!…])\s+|(?<=[.?!…] »)\s+|(?<=[.?!…]\x{a0}»)\s+/u', trim( implode( ' ', $bloc ) ), -1, PREG_SPLIT_NO_EMPTY );
		$demande = array_values( array_filter( $phrases, fn( $p ) => (bool) preg_match( '/\?\*?\s*»?\*?$/u', trim( $p ) ) ) );
		$questions[] = array(
			'cue' => (int) $i,
			'a'   => (float) $c['a'],
			't'   => implode( ' ', $demande ? $demande : array_slice( $phrases, -1 ) ),
		);
	}
	return $questions;
}

/**
 * Les espaces insécables de la ponctuation française (avant ? ! : ; », après «), pour qu'un sous-titre ou l'aperçu de
 * la frise ne commence jamais une ligne par un point d'interrogation. EB Garamond n'a pas l'espace fine : l'insécable.
 *
 * @param string $t Le texte.
 */
function er_surtitres_insecables( $t ) {
	return preg_replace( array( '/ ([?!:;»])/u', '/« /u' ), array( "\u{a0}$1", "«\u{a0}" ), (string) $t );
}

/**
 * Les données du script : les répliques dans la langue voulue (le début, la fin, le texte, une question ?), les
 * questions (la frise et son aperçu), les débuts des chapitres et les cartons.
 *
 * @param array  $texte  Le texte minuté.
 * @param string $langue La langue.
 */
function er_surtitres_donnees( $texte, $langue ) {
	$en    = function ( $valeurs ) use ( $langue ) {
		$t = function_exists( 'er_reels_en' ) ? er_reels_en( $valeurs, $langue ) : ( is_array( $valeurs ) ? (string) ( $valeurs[ $langue ] ?? $valeurs['fr'] ?? '' ) : (string) $valeurs );
		return er_surtitres_insecables( $t );
	};
	$cues  = array();
	$suite = $texte['cues'];
	foreach ( $suite as $i => $c ) {
		$fin    = isset( $c['b'] ) ? (float) $c['b'] : ( isset( $suite[ $i + 1 ] ) ? (float) $suite[ $i + 1 ]['a'] : (float) $c['a'] + 4 );
		$cues[] = array(
			'a' => (float) $c['a'],
			'b' => $fin,
			't' => $en( $c ),
			'q' => ! empty( $c['q'] ),
		);
	}
	$chapitres = array();
	foreach ( $texte['chapitres'] as $h ) {
		$k = (int) ( $h['cue'] ?? 0 );
		if ( isset( $suite[ $k ] ) ) {
			$chapitres[] = (float) $suite[ $k ]['a'];
		}
	}
	$cartons = array();
	foreach ( $texte['cartons'] as $c ) {
		$grand = array();
		foreach ( (array) ( $c['grand'] ?? array() ) as $g ) {
			$grand[] = array(
				't' => $en( $g['t'] ?? '' ),
				'c' => 'pervenche' === ( $g['c'] ?? '' ) ? 'pervenche' : 'blanc',
			);
		}
		$cartons[] = array(
			'de'    => (float) ( $c['de'] ?? 0 ),
			'a'     => (float) ( $c['a'] ?? 0 ),
			'forme' => 'plein' === ( $c['forme'] ?? '' ) ? 'plein' : 'bande',
			'grand' => $grand,
			'petit' => $en( $c['petit'] ?? '' ),
		);
	}
	return array(
		'cues'      => $cues,
		'questions' => array_map(
			fn( $q ) => array(
				'a' => $q['a'],
				't' => er_surtitres_insecables( $q['t'] ),
			),
			er_surtitres_questions( $texte, $langue )
		),
		'chapitres' => $chapitres,
		'cartons'   => $cartons,
	);
}

/**
 * Un encart : une personne (sa page d'auteur) ou un livre (sa fiche dans la librairie), sans prix.
 *
 * @param array  $n      La note.
 * @param float  $debut  Le début de la réplique qui la nomme.
 * @param string $langue La langue.
 */
function er_surtitres_note( $n, $debut, $langue ) {
	$livre = 'livre' === ( $n['type'] ?? '' );
	$titre = er_reels_en( $livre ? ( $n['titre'] ?? '' ) : ( $n['nom'] ?? '' ), $langue );
	$sous  = $livre ? er_reels_en( $n['auteur'] ?? '', $langue ) : '';
	$lien  = '';
	$image = '';
	if ( $livre ) {
		$produit = er_reels_produit( (array) ( $n['titre'] ?? array() ) );
		$lien    = $produit ? (string) get_permalink( $produit ) : '';
		$image   = $produit ? get_the_post_thumbnail(
			$produit,
			'thumbnail',
			array(
				'alt'     => '',
				'loading' => 'lazy',
			)
		) : '';
	} else {
		$lien = er_reels_personne( (array) ( $n['nom'] ?? array() ) );
	}
	$dedans = ( $livre ? '<span class="er-st-note-cadre">' . ( $image ? $image : '<span class="er-st-note-vide"></span>' ) . '</span>' : '' )
		. '<span class="er-st-note-texte"><span class="er-st-note-titre">' . esc_html( $titre ) . '</span>'
		. ( '' !== $sous ? '<span class="er-st-note-sous">' . esc_html( $sous ) . '</span>' : '' ) . '</span>'
		. ( $lien ? '<span class="er-st-note-fleche" aria-hidden="true">→</span>' : '' );
	$classe = 'er-st-note' . ( $livre ? ' er-st-note-livre' : '' );
	$a      = ' data-a="' . esc_attr( (string) $debut ) . '"';
	return $lien
		? '<a class="' . $classe . '" href="' . esc_url( $lien ) . '"' . $a . '>' . $dedans . '</a>'
		: '<div class="' . $classe . '"' . $a . '>' . $dedans . '</div>';
}

/**
 * Le texte de la vidéo : un paragraphe par début, les chapitres en intertitres, les questions en italique ; chaque
 * réplique est un lien vers la salle, que le script fait aller au moment de la phrase.
 *
 * @param array  $texte  Le texte minuté.
 * @param string $langue La langue.
 */
function er_surtitres_texte( $texte, $langue ) {
	$cues   = $texte['cues'];
	$debuts = $texte['paragraphes'];
	$ouvre  = array();
	foreach ( $texte['chapitres'] as $n => $h ) {
		$k            = (int) ( $h['cue'] ?? 0 );
		$ouvre[ $k ]  = $n;
		$debuts[]     = $k;
	}
	$debuts = array_values( array_unique( array_merge( array( 0 ), array_map( 'intval', $debuts ) ) ) );
	sort( $debuts );
	$ancres = array();
	foreach ( er_surtitres_questions( $texte, $langue ) as $n => $q ) {
		$ancres[ $q['cue'] ] = $n + 1;
	}
	$notes = array();
	foreach ( $texte['notes'] as $n ) {
		$notes[ (int) ( $n['cue'] ?? 0 ) ][] = $n;
	}
	$html = '';
	foreach ( $debuts as $j => $debut ) {
		$fin = isset( $debuts[ $j + 1 ] ) ? $debuts[ $j + 1 ] : count( $cues );
		if ( $debut >= count( $cues ) ) {
			break;
		}
		if ( isset( $ouvre[ $debut ] ) ) {
			$n     = $ouvre[ $debut ];
			$html .= '<h3 class="er-st-chapitre" id="er-st-ch-' . (int) ( $n + 1 ) . '">' . esc_html( er_reels_en( $texte['chapitres'][ $n ], $langue ) ) . '</h3>';
		}
		$vers   = '';
		$encart = '';
		for ( $i = $debut; $i < $fin; $i++ ) {
			$a     = (float) ( $cues[ $i ]['a'] ?? 0 );
			$vers .= '<a class="er-st-vers" href="#er-salle" data-i="' . (int) $i . '" data-a="' . esc_attr( (string) $a ) . '">' . er_surtitres_morceau( er_reels_en( $cues[ $i ], $langue ) ) . '</a> ';
			foreach ( $notes[ $i ] ?? array() as $n ) {
				$encart .= er_surtitres_note( $n, $a, $langue );
			}
		}
		$question = ! empty( $cues[ $debut ]['q'] );
		$html    .= '<div class="er-st-para"' . ( isset( $ancres[ $debut ] ) ? ' id="er-st-q-' . (int) $ancres[ $debut ] . '"' : '' ) . '><p' . ( $question ? ' class="er-st-question"' : '' ) . '>' . rtrim( $vers ) . '</p>'
			. ( '' !== $encart ? '<div class="er-st-notes">' . $encart . '</div>' : '' ) . '</div>';
	}
	return $html;
}

/**
 * Le picto du plein écran (les autres viennent de er_reels_picto()).
 */
function er_surtitres_picto_plein() {
	return '<svg class="er-reels-picto er-st-picto-entrer" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M4 9V4h5"/><path d="M20 9V4h-5"/><path d="M4 15v5h5"/><path d="M20 15v5h-5"/></svg>';
}

/**
 * Les pictos des commandes de la salle : le plein écran (y entrer, en sortir), reculer de 10 s, la question suivante,
 * les sous-titres.
 *
 * @param string $nom Le picto.
 */
function er_surtitres_picto( $nom ) {
	$traits = 'fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"';
	$dedans = array(
		'sortir'    => '<svg width="20" height="20" viewBox="0 0 24 24" ' . $traits . '><path d="M9 4v5H4"/><path d="M15 4v5h5"/><path d="M9 20v-5H4"/><path d="M15 20v-5h5"/></svg>',
		'reculer'   => '<svg width="24" height="24" viewBox="0 0 24 24" ' . $traits . '><path d="M4.5 12a7.5 7.5 0 1 0 2.2-5.3"/><path d="M4.5 3.5v3.7h3.7"/><text x="12.2" y="15.6" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-size="7.5" font-weight="700" fill="currentColor" stroke="none">10</text></svg>',
		'suivante'  => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M5 4.5v15l10-7.5z"/><rect x="16.5" y="4.5" width="2.5" height="15"/></svg>',
		'sous-titres' => '<svg width="24" height="24" viewBox="0 0 24 24" ' . $traits . '><rect x="3" y="5.5" width="18" height="13"/><path d="M7 12.5h4"/><path d="M13.5 12.5h3.5"/><path d="M7 15.5h10"/></svg>',
	);
	return isset( $dedans[ $nom ] ) ? str_replace( '<svg ', '<svg class="er-reels-picto er-st-picto-' . $nom . '" aria-hidden="true" focusable="false" ', $dedans[ $nom ] ) : '';
}

/**
 * La page : la bande du centre, la salle, puis le texte.
 *
 * @param int $id La vidéo.
 */
function er_surtitres_page( $id ) {
	$texte = er_media_texte_minute( $id );
	$video = er_surtitres_video( $id );
	if ( ! $texte || '' === $video ) {
		return '';
	}
	$p       = get_post( $id );
	$langue  = function_exists( 'er_langue' ) ? er_langue() : substr( determine_locale(), 0, 2 );
	$titre   = function_exists( 'er_pv_titre' ) ? er_pv_titre( $p ) : esc_html( get_the_title( $id ) );
	$chapo   = has_excerpt( $p ) ? wp_kses( $p->post_excerpt, array( 'em' => array() ) ) : '';
	$chapo   = function_exists( 'er_pv_fines' ) ? er_pv_fines( $chapo ) : $chapo;
	// En anglais et en russe, le titre et le chapô du texte minuté, s'il les donne (*…* : un titre d'œuvre).
	if ( 'fr' !== $langue && ! empty( $texte['titre'][ $langue ] ) ) {
		$titre = er_surtitres_morceau( $texte['titre'][ $langue ] );
	}
	if ( 'fr' !== $langue && ! empty( $texte['chapo'][ $langue ] ) ) {
		$chapo = er_surtitres_morceau( $texte['chapo'][ $langue ] );
	}
	$affiche = get_the_post_thumbnail_url( $id, 'full' );
	$lien    = function_exists( 'er_media_adresse' ) ? er_media_adresse( $id ) : (string) get_permalink( $id ); // dans la langue du site
	$donnees = er_surtitres_donnees( $texte, $langue );

	// La série, vers sa place sur « Nos vidéos ».
	$serie  = '';
	$series = wp_get_post_terms( $id, 'er_serie' );
	if ( $series && ! is_wp_error( $series ) ) {
		$nom   = $series[0]->name;
		$vers  = function_exists( 'er_lien' ) ? er_lien( 'centre-culturel/videos/' ) : home_url( '/centre-culturel/videos/' );
		$serie = '<p class="er-st-serie"><a href="' . esc_url( $vers . '#er-serie-' . sanitize_title( remove_accents( $nom ) ) ) . '">' . esc_html( $nom ) . '</a></p>';
	}

	// Le sommaire : les questions de l'entretien, en italique comme dans le texte.
	$sommaire = '';
	foreach ( er_surtitres_questions( $texte, $langue ) as $n => $q ) {
		$sommaire .= '<li><a href="#er-st-q-' . (int) ( $n + 1 ) . '" data-a="' . esc_attr( (string) $q['a'] ) . '"><span>' . er_surtitres_morceau( $q['t'] ) . '</span></a></li>';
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

	$picto = function ( $nom, $taille = 22 ) {
		return function_exists( 'er_reels_picto' ) ? er_reels_picto( $nom, $taille ) : '';
	};
	$bouton = function ( $classe, $mot, $dedans, $plus = '' ) {
		return '<button type="button" class="er-st-bouton ' . $classe . '" aria-label="' . esc_attr( $mot ) . '"' . $plus . '>' . $dedans . '</button>';
	};
	$salle = '<section class="er-st-salle alignfull" id="er-salle" aria-label="' . esc_attr__( 'La vidéo', 'editeurs-reunis' ) . '"'
		. ' data-lire="' . esc_attr__( 'Lire la vidéo', 'editeurs-reunis' ) . '" data-pause="' . esc_attr__( 'Mettre en pause', 'editeurs-reunis' ) . '"'
		. ' data-son="' . esc_attr__( 'Mettre le son', 'editeurs-reunis' ) . '" data-muet="' . esc_attr__( 'Couper le son', 'editeurs-reunis' ) . '"'
		. ' data-plein="' . esc_attr__( 'Plein écran', 'editeurs-reunis' ) . '" data-sortir="' . esc_attr__( 'Quitter le plein écran', 'editeurs-reunis' ) . '"'
		. ' data-copie="' . esc_attr__( 'Lien copié', 'editeurs-reunis' ) . '" data-langue="' . esc_attr( $langue ) . '">'
		. '<div class="er-st-ecran">'
		. '<div class="er-st-cadre"><div class="er-st-image">'
		. '<video class="er-st-video" src="' . esc_url( $video ) . '" controls playsinline preload="metadata" width="1280" height="720"' . ( $affiche ? ' poster="' . esc_url( $affiche ) . '"' : '' ) . '></video>'
		. '<div class="er-st-carton" aria-hidden="true" hidden></div>'
		. '<p class="er-st-sous" aria-hidden="true" hidden></p>'
		. '<button type="button" class="er-st-lancer" aria-label="' . esc_attr__( 'Lire la vidéo', 'editeurs-reunis' ) . '" hidden><span class="er-st-lancer-carre"><svg width="34" height="34" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M6 3.5v17l14-8.5z"/></svg></span></button>'
		. '</div></div>'
		. '<div class="er-st-commandes" hidden>'
		. $bouton( 'er-st-lecture', __( 'Lire la vidéo', 'editeurs-reunis' ), $picto( 'pause' ) . $picto( 'lire' ) )
		. $bouton( 'er-st-reculer', __( 'Reculer de 10 secondes', 'editeurs-reunis' ), er_surtitres_picto( 'reculer' ) )
		. $bouton( 'er-st-suivante', __( 'Passer à la question suivante', 'editeurs-reunis' ), er_surtitres_picto( 'suivante' ) )
		. '<div class="er-st-frise-zone">'
		. '<button type="button" class="er-st-frise" aria-label="' . esc_attr__( 'Aller à ce moment de la vidéo', 'editeurs-reunis' ) . '"><span class="er-st-frise-trait"></span><span class="er-st-frise-fait"></span></button>'
		. '<div class="er-st-bulle" aria-hidden="true" hidden><p class="er-st-bulle-q"></p><p class="er-st-bulle-temps"></p></div>'
		. '</div>'
		. $bouton( 'er-st-son', __( 'Couper le son', 'editeurs-reunis' ), $picto( 'son' ) . $picto( 'muet' ) )
		. '<input type="range" class="er-st-volume" min="0" max="1" step="0.05" value="1" aria-label="' . esc_attr__( 'Volume', 'editeurs-reunis' ) . '">'
		. $bouton( 'er-st-st', __( 'Sous-titres', 'editeurs-reunis' ), er_surtitres_picto( 'sous-titres' ), ' aria-pressed="true"' )
		. $bouton( 'er-st-plein', __( 'Plein écran', 'editeurs-reunis' ), er_surtitres_picto_plein() . er_surtitres_picto( 'sortir' ) )
		. '</div>'
		. '</div>'
		. '<script type="application/json" class="er-st-donnees">' . wp_json_encode( $donnees, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>'
		. '</section>';

	$feuille = function_exists( 'er_reels_feuille' ) ? er_reels_feuille( wp_strip_all_tags( $titre ), $titre, $lien, $affiche ? $affiche : '' ) : '';
	$gauche  = '<div class="er-st-gauche">' . $serie
		. '<h1 class="er-st-titre">' . $titre . '</h1>'
		. '<div class="er-st-partage" data-lien="' . esc_url( $lien ) . '" data-titre="' . esc_attr( wp_strip_all_tags( $titre ) ) . '">'
		. '<button type="button" class="er-st-partager" aria-haspopup="dialog" aria-expanded="false"><span class="er-st-partager-mot">' . esc_html__( 'Partager cette vidéo', 'editeurs-reunis' ) . '</span><span class="er-st-partager-fleche" aria-hidden="true">→</span></button>'
		. $feuille . '</div>'
		. ( '' !== $chapo ? '<p class="er-st-chapo">' . $chapo . '</p>' : '' )
		. ( '' !== $sommaire ? '<nav class="er-st-sommaire" aria-label="' . esc_attr__( 'Sommaire', 'editeurs-reunis' ) . '"><p class="er-st-etiquette">' . esc_html__( 'Sommaire', 'editeurs-reunis' ) . '</p><ol>' . $sommaire . '</ol></nav>' : '' )
		. '</div>';
	$droite  = '<div class="er-st-texte"><h2 class="er-st-texte-titre">' . esc_html__( 'Le texte de la vidéo', 'editeurs-reunis' ) . '</h2>' . er_surtitres_texte( $texte, $langue ) . '</div>';

	return $bande . $salle . '<div class="er-st-corps alignfull">' . $gauche . $droite . '</div>';
}
