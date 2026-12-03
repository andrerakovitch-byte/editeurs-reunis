<?php
/**
 * La page d'une rencontre (3 déc. 2026, planche « E3 · La phrase » du canevas « Les vidéos sur le site — propositions »,
 * avec « X1 · Le texte sous la salle » posé dessus, retenues par André).
 *
 * À venir : la rencontre se dit en une phrase, en grand Garamond (la date en gris, le titre, avec qui), comme « À venir »
 * sur « Nos événements » ; puis une barre, entre deux filets, avec l'entrée, le lieu et la langue à gauche, le nombre de
 * places et « Réserver » à droite (le billet de la rencontre, qui va au panier). Dessous, l'affiche en couleur, dans
 * son format, à côté du chapô et du texte.
 *
 * Passée : la vidéo d'abord, sur toute la largeur (l'image que montre YouTube et le bouton de lecture, carré ; YouTube
 * ne se charge qu'au clic, sans témoins), puis la phrase ; l'affiche passe en noir et blanc. Quand la rencontre a son
 * texte (la transcription que le script tire de la vidéo, petit à petit), il vient sous la présentation : le sommaire
 * dans la marge, le texte en trois langues, chaque passage avec sa minute (un clic y mène la vidéo) et qui parle, les six
 * premiers passages dépliés ; et la vidéo a ses sous-titres. Au bas de la page, d'autres rencontres à revoir.
 *
 * Les blocs (er/rencontre-*) se placent dans le gabarit single-er_evenement du thème ; le script, sur la page d'une
 * rencontre, est assets/js/rencontre.js du thème.
 *
 * Le texte d'une rencontre a le format du texte minuté des vidéos (er_media_texte_minute()) : des phrases minutées
 * (« cues » : a, b, fr, en, ru ; « qui » pour qui parle, s'il le dit ; « q » pour une question), les débuts de
 * paragraphe, les chapitres. Il s'importe par wp er evenements texte.
 *
 * @package er-librairie
 */

/**
 * La rencontre se dit en une phrase : « Lundi 30 novembre, 19 h, rencontre avec l'historien Nicolas Werth. » La date et
 * l'heure en gris (l'année quand ce n'est pas celle-ci, toujours pour une rencontre passée), puis le titre, et avec qui
 * quand le titre ne le dit pas.
 *
 * @param int $id La rencontre.
 */
function er_rcn_phrase( $id ) {
	$d      = er_evt_date( $id );
	$passee = er_evt_passee( $id );
	$quand  = '';
	if ( $d ) {
		$cette_annee = $d->format( 'Y' ) === wp_date( 'Y', null, er_evt_fuseau() );
		$quand       = er_evt_en_lettres( $d, $cette_annee && ! $passee ? __( 'l j F', 'er-librairie' ) : __( 'l j F Y', 'er-librairie' ) );
		if ( '00:00' !== $d->format( 'H:i' ) ) {
			$quand .= ', ' . er_evt_heure( $d );
		}
		$quand = er_evt_insecables( $quand );
	}
	$brut  = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	$titre = er_evt_titre_phrase( $brut );
	// Avec qui, quand le titre ne nomme personne de ceux qui parlent.
	$noms = array();
	foreach ( wp_get_post_terms( $id, 'er_intervenant' ) as $t ) {
		if ( ! er_evt_anime( $t, $id ) && false === mb_stripos( $brut, $t->name ) ) {
			$noms[] = $t->name;
		}
	}
	$avec = '';
	if ( $noms && count( $noms ) === count( er_evt_intervenants( $id ) ) ) {
		$dernier = array_pop( $noms );
		$liste   = $noms ? sprintf( /* translators: 1: des noms, 2: le dernier */ __( '%1$s et %2$s', 'er-librairie' ), implode( ', ', $noms ), $dernier ) : $dernier;
		/* translators: %s: les intervenants */
		$avec = ', ' . esc_html( sprintf( __( 'avec %s', 'er-librairie' ), $liste ) );
	}
	$phrase = ( '' !== $quand ? '<span class="er-rcn-quand">' . esc_html( $quand ) . ',</span> ' : '' ) . $titre . er_evt_langue_ru( $avec );
	$phrase = preg_replace_callback( '/^((?:<[^>]+>)*)(\p{Ll})/u', fn( $m ) => $m[1] . mb_strtoupper( $m[2] ), $phrase );
	return rtrim( $phrase, '.' ) . '.';
}

/**
 * La forme et le cycle au-dessus de la phrase, et « à venir » : « Rencontre · Поэт и время · à venir ».
 *
 * @param int  $id     La rencontre.
 * @param bool $passee Passée.
 */
function er_rcn_surtitre( $id, $passee ) {
	$parties = array();
	$forme   = (string) get_post_meta( $id, 'er_forme', true );
	$parties[] = esc_html( '' !== $forme ? $forme : __( 'Rencontre', 'er-librairie' ) );
	foreach ( wp_get_post_terms( $id, 'er_cycle' ) as $cycle ) {
		$parties[] = '<a href="' . esc_url( er_evt_page_liste( array( 'cycle' => $cycle->slug ) ) . '#archive' ) . '">' . er_evt_langue_ru( esc_html( $cycle->name ) ) . '</a>';
	}
	if ( ! $passee ) {
		$parties[] = esc_html__( 'à venir', 'er-librairie' );
	}
	return '<p class="er-rcn-sur">' . implode( ' · ', $parties ) . '</p>';
}

/**
 * L'entrée, en mots : « Payante » (ou son prix), « Libre, sur inscription », « Libre, sans inscription » ; et ce qui
 * reste de places quand il en reste peu.
 *
 * @param int $id La rencontre.
 */
function er_evt_entree( $id ) {
	$inscription = (string) get_post_meta( $id, 'er_inscription', true );
	$billet      = er_evt_billet( $id );
	$entree      = '';
	if ( 'billetterie' === $inscription ) {
		$prix   = (string) get_post_meta( $id, 'er_prix', true );
		$entree = '' !== $prix && function_exists( 'wc_price' ) ? er_evt_prix( $prix ) : __( 'Payante', 'er-librairie' );
	} elseif ( 'gratuite' === $inscription ) {
		$entree = __( 'Libre, sur inscription', 'er-librairie' );
	} elseif ( 'libre' === $inscription ) {
		$entree = __( 'Libre, sans inscription', 'er-librairie' );
	}
	if ( $entree && $billet && $billet->managing_stock() && $billet->get_stock_quantity() > 0 && $billet->get_stock_quantity() <= 10 ) {
		/* translators: %d: le nombre de places qui restent */
		$entree .= ' · ' . sprintf( _n( 'il reste %d place', 'il reste %d places', $billet->get_stock_quantity(), 'er-librairie' ), $billet->get_stock_quantity() );
	}
	return $entree;
}

/**
 * La tête de la page : à venir, la phrase et la barre de réservation ; passée, la vidéo puis la phrase ; annulée, la
 * phrase et « Cette rencontre est annulée ».
 *
 * @param int $id La rencontre.
 */
function er_rcn_bloc_tete( $id ) {
	if ( ER_EVT !== get_post_type( $id ) ) {
		return '';
	}
	$passee  = er_evt_passee( $id );
	$annulee = 'annule' === get_post_meta( $id, 'er_etat', true );
	$html    = '';
	if ( function_exists( 'wc_print_notices' ) && function_exists( 'WC' ) && WC()->session ) {
		$html .= wc_print_notices( true ); // « Le billet a été ajouté au panier ».
	}
	if ( $passee && ! $annulee ) {
		$html .= er_rcn_video( $id );
	}
	$html .= '<header class="er-rcn-tete">' . er_rcn_surtitre( $id, $passee )
		. '<h1 class="er-rcn-phrase">' . er_rcn_phrase( $id ) . '</h1></header>';
	if ( $annulee ) {
		return '<div class="er-rcn-haut alignwide">' . $html . '<p class="er-rcn-etat er-rcn-annulee">' . esc_html__( 'Cette rencontre est annulée.', 'er-librairie' ) . '</p></div>';
	}
	if ( ! $passee ) {
		$lieu    = er_evt_lieu( $id );
		$trouver = get_page_by_path( 'nous-trouver' );
		$ligne   = '' !== $lieu ? esc_html( $lieu ) : esc_html__( 'Au centre, 11, rue de la Montagne-Sainte-Geneviève, Paris 5e', 'er-librairie' );
		$langue  = er_evt_langue( $id );
		$ligne  .= '' !== $langue ? ' · ' . esc_html( mb_strtolower( $langue ) ) : '';
		$ligne  .= $trouver && '' === $lieu ? ' · <a href="' . esc_url( get_permalink( $trouver ) ) . '">' . esc_html__( 'Nous trouver', 'er-librairie' ) . '</a>' : '';
		$entree  = er_evt_entree( $id );
		$html   .= '<div class="er-rcn-barre"><p class="er-rcn-entree">'
			. ( '' !== $entree ? '<span class="er-rcn-entree-mot">' . esc_html( sprintf( /* translators: %s: l'entrée (« payante », « libre, sur inscription ») */ __( 'Entrée : %s', 'er-librairie' ), mb_strtolower( $entree ) ) ) . '</span>' : '' )
			. '<span class="er-rcn-lieu">' . $ligne . '</span></p>' . er_evt_action( $id ) . '</div>';
	}
	return '<div class="er-rcn-haut alignwide' . ( $passee ? ' est-passee' : '' ) . '">' . $html . '</div>';
}

/**
 * L'identifiant d'une vidéo YouTube, ou ''.
 *
 * @param string $url Le lien.
 */
function er_rcn_youtube( $url ) {
	return preg_match( '#(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|live/|shorts/))([A-Za-z0-9_-]{11})#', $url, $m ) ? $m[1] : '';
}

/**
 * La vidéo de la rencontre (la première de ses liens), sur toute la largeur. YouTube : l'image qu'il montre avant la
 * lecture et le bouton de lecture, un carré noir ; au clic, le script met la vidéo à la place (youtube-nocookie), sans
 * script, le lien mène à YouTube. Ailleurs : le lecteur du site (er_evt_lecteur()).
 *
 * @param int $id La rencontre.
 */
function er_rcn_video( $id ) {
	$videos = er_evt_videos( $id );
	if ( ! $videos ) {
		return '';
	}
	list( $legende, $url ) = $videos[0];
	$yt                     = er_rcn_youtube( $url );
	$titre                  = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	if ( '' === $yt ) {
		return '<div class="er-rcn-video">' . er_evt_lecteur( $url ) . '</div>';
	}
	$texte = er_rcn_texte_minute( $id );
	$st    = '';
	if ( $texte ) {
		$langue = er_rcn_langue_texte( $id );
		$noms   = er_media_langues();
		$st     = '<p class="er-rcn-sous-titre" hidden></p>'
			. '<button type="button" class="er-rcn-st" aria-pressed="true" hidden><span class="er-rcn-st-marque" aria-hidden="true">ST</span>'
			. '<span class="screen-reader-text">' . esc_html__( 'Sous-titres', 'er-librairie' ) . ' : </span>' . esc_html( $noms[ $langue ] ?? '' ) . '</button>';
	}
	return '<div class="er-rcn-video" data-youtube="' . esc_attr( $yt ) . '">'
		. '<a class="er-rcn-video-lire" href="' . esc_url( 'https://www.youtube.com/watch?v=' . $yt ) . '" rel="noopener">'
		. '<img src="' . esc_url( 'https://i.ytimg.com/vi/' . $yt . '/maxresdefault.jpg' ) . '" alt="" width="1280" height="720" loading="eager" decoding="async" referrerpolicy="no-referrer">'
		. '<span class="er-rcn-jouer"><svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M6 3.5v17l14-8.5z"/></svg>'
		. '<span class="screen-reader-text">' . esc_html( sprintf( /* translators: %s: le titre de la rencontre */ __( 'Lire la vidéo : %s', 'er-librairie' ), '' !== $legende ? $legende : $titre ) ) . '</span></span></a>'
		. $st . '</div>';
}

/**
 * L'affiche de la rencontre, dans son format : en couleur à venir, en noir et blanc une fois passée ; dessous, la phrase
 * de la rencontre, qui reste à l'écran avec elle quand on défile.
 *
 * @param int $id La rencontre.
 */
function er_rcn_bloc_affiche( $id ) {
	if ( ER_EVT !== get_post_type( $id ) ) {
		return '';
	}
	$image = get_the_post_thumbnail(
		$id,
		'large',
		array(
			'alt'      => '',
			'decoding' => 'async',
			'sizes'    => '(max-width: 781px) 60vw, 30vw',
		)
	);
	// Sous l'affiche accrochée, la phrase de la rencontre, quand celle du haut de la page est sortie de l'écran (André,
	// 3 déc. 2026 : « accroche le titre sous la photo accrochée à gauche quand on défile la page ») ; le script la montre.
	$rappel = '<p class="er-rcn-rappel" aria-hidden="true">' . er_rcn_phrase( $id ) . '</p>';
	return ( $image ? '<figure class="er-rcn-affiche' . ( er_evt_passee( $id ) ? ' est-passee' : '' ) . '">' . $image . '</figure>' : '' ) . $rappel;
}

/**
 * Le chapô, en grand Garamond ; ses retours à la ligne gardés.
 *
 * @param int $id La rencontre.
 */
function er_rcn_bloc_chapo( $id ) {
	if ( ER_EVT !== get_post_type( $id ) || ! has_excerpt( $id ) ) {
		return '';
	}
	$chapo = trim( html_entity_decode( get_the_excerpt( $id ), ENT_QUOTES, 'UTF-8' ) );
	$chapo = function_exists( 'er_titre_oeuvres' ) ? er_titre_oeuvres( esc_html( $chapo ) ) : esc_html( $chapo );
	return '<p class="er-rcn-chapo">' . er_evt_langue_ru( nl2br( $chapo, false ) ) . '</p>';
}

/* Le texte de la rencontre ---------------------------------------------------------------------------------------- */

/**
 * Le texte minuté de la rencontre (même format que celui des vidéos), ou null.
 *
 * @param int $id La rencontre.
 */
function er_rcn_texte_minute( $id ) {
	if ( ER_EVT !== get_post_type( $id ) || '' === (string) get_post_meta( $id, 'er_texte_minute', true ) || ! function_exists( 'er_media_texte_minute' ) ) {
		return null;
	}
	return er_media_texte_minute( $id );
}

/**
 * La langue de la rencontre, en code (fr, en, ru) : celle où elle s'est tenue.
 *
 * @param int $id La rencontre.
 */
function er_rcn_langue_originale( $id ) {
	$l = (string) get_post_meta( $id, 'er_langue', true );
	return array(
		'russe'   => 'ru',
		'anglais' => 'en',
	)[ $l ] ?? 'fr';
}

/**
 * La langue où se lit le texte : celle qu'on a choisie (?texte=en), sinon celle du site.
 *
 * @param int $id La rencontre.
 */
function er_rcn_langue_texte( $id ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- un choix d'affichage.
	$voulue = isset( $_GET['texte'] ) ? sanitize_key( wp_unslash( $_GET['texte'] ) ) : '';
	if ( ! in_array( $voulue, array( 'fr', 'en', 'ru' ), true ) ) {
		$voulue = function_exists( 'er_langue' ) ? er_langue() : substr( determine_locale(), 0, 2 );
	}
	return in_array( $voulue, array( 'fr', 'en', 'ru' ), true ) ? $voulue : 'fr';
}

/**
 * Une minute, comme on la lit : 1:48, 58:40, 1:02:07.
 *
 * @param float $secondes Le moment.
 */
function er_rcn_minute( $secondes ) {
	$s = (int) floor( (float) $secondes );
	$h = intdiv( $s, 3600 );
	$m = intdiv( $s % 3600, 60 );
	return $h ? sprintf( '%d:%02d:%02d', $h, $m, $s % 60 ) : sprintf( '%d:%02d', $m, $s % 60 );
}

/**
 * Le texte d'une phrase minutée dans une langue, sinon en français ; *…* en italique.
 *
 * @param array  $cue    La phrase.
 * @param string $langue fr, en ou ru.
 */
function er_rcn_dit( $cue, $langue ) {
	$texte = (string) ( ! empty( $cue[ $langue ] ) ? $cue[ $langue ] : ( $cue['fr'] ?? '' ) );
	return $texte;
}

/**
 * « Le texte de la rencontre » (planche X1) : le sommaire et les langues dans la marge, puis la recherche, « Le texte
 * suit la vidéo » et les passages (la minute, qui parle, ce qui est dit) ; les phrases minutées, pour les sous-titres
 * et pour suivre la vidéo, dans un JSON que lit le script. Rien quand la rencontre n'a pas encore son texte.
 *
 * @param int $id La rencontre.
 */
function er_rcn_bloc_texte( $id ) {
	$texte = er_rcn_texte_minute( $id );
	if ( ! $texte ) {
		return '';
	}
	$langue   = er_rcn_langue_texte( $id );
	$origine  = er_rcn_langue_originale( $id );
	$noms     = er_media_langues();
	$cues     = $texte['cues'];
	$debuts   = array_values( array_unique( array_merge( array( 0 ), $texte['paragraphes'] ) ) );
	$relu     = '1' === (string) get_post_meta( $id, 'er_texte_relu', true );
	$en_ligne = function ( $html ) {
		return er_evt_langue_ru( preg_replace( '/\*([^*]+)\*/u', '<em>$1</em>', $html ) );
	};
	sort( $debuts );

	// La marge : le titre, d'où vient le texte, les langues, le sommaire.
	$liens = array();
	foreach ( $noms as $code => $nom ) {
		$liens[] = $code === $langue
			? '<a href="#texte" aria-current="true" lang="' . esc_attr( $code ) . '">' . esc_html( $nom ) . '</a>'
			: '<a href="' . esc_url( add_query_arg( 'texte', $code ) . '#texte' ) . '" lang="' . esc_attr( $code ) . '" hreflang="' . esc_attr( $code ) . '">' . esc_html( $nom ) . '</a>';
	}
	$autres = array_values( array_diff( array_keys( $noms ), array( $origine ) ) );
	$langues_dites = array(
		'fr' => __( 'en français', 'er-librairie' ),
		'en' => __( 'en anglais', 'er-librairie' ),
		'ru' => __( 'en russe', 'er-librairie' ),
	);
	$noms_langues = array(
		'fr' => __( 'le français', 'er-librairie' ),
		'en' => __( 'l’anglais', 'er-librairie' ),
		'ru' => __( 'le russe', 'er-librairie' ),
	);
	$marge = '<div class="er-rcn-texte-marge"><h2 class="er-rcn-texte-titre">' . esc_html__( 'Le texte de la rencontre', 'er-librairie' ) . '</h2>'
		. '<p class="er-rcn-texte-note">' . esc_html( $relu ? __( 'Transcrit automatiquement, puis relu.', 'er-librairie' ) : __( 'Transcrit automatiquement.', 'er-librairie' ) ) . '</p>'
		. '<p class="er-rcn-langues"><span>' . esc_html__( 'Lire en', 'er-librairie' ) . '</span> ' . implode( '<span class="er-rcn-point" aria-hidden="true"> · </span>', $liens )
		. '<span class="er-rcn-langues-note">' . esc_html(
			sprintf(
				/* translators: 1: la langue de la rencontre (« en français »), 2: une langue (« l'anglais »), 3: une autre */
				__( 'La rencontre était %1$s ; %2$s et %3$s sont traduits.', 'er-librairie' ),
				$langues_dites[ $origine ],
				$noms_langues[ $autres[0] ],
				$noms_langues[ $autres[1] ]
			)
		) . '</span></p>';
	if ( $texte['chapitres'] ) {
		$marge .= '<nav class="er-rcn-sommaire" aria-label="' . esc_attr__( 'Sommaire', 'er-librairie' ) . '"><p class="er-rcn-sommaire-titre">' . esc_html__( 'Sommaire', 'er-librairie' ) . '</p><ol>';
		foreach ( $texte['chapitres'] as $ch ) {
			$a      = (float) ( $ch['a'] ?? ( $cues[ (int) ( $ch['cue'] ?? 0 ) ]['a'] ?? 0 ) );
			$nom    = (string) ( ! empty( $ch[ $langue ] ) ? $ch[ $langue ] : ( $ch['fr'] ?? '' ) );
			$marge .= '<li><a href="#t-' . esc_attr( (string) (int) round( $a ) ) . '" data-a="' . esc_attr( (string) $a ) . '"><span class="er-rcn-minute">' . esc_html( er_rcn_minute( $a ) ) . '</span>'
				. '<span class="er-rcn-chapitre">' . $en_ligne( esc_html( $nom ) ) . '</span></a></li>';
		}
		$marge .= '</ol></nav>';
	}
	$marge .= '</div>';

	// Les passages : un par début de paragraphe.
	$passages = '';
	foreach ( $debuts as $k => $debut ) {
		$fin = isset( $debuts[ $k + 1 ] ) ? $debuts[ $k + 1 ] : count( $cues );
		if ( ! isset( $cues[ $debut ] ) ) {
			continue;
		}
		$phrases = array();
		for ( $i = $debut; $i < $fin && isset( $cues[ $i ] ); $i++ ) {
			$phrases[] = '<span class="er-rcn-phrase-dite" data-a="' . esc_attr( (string) (float) $cues[ $i ]['a'] ) . '">' . $en_ligne( esc_html( er_rcn_dit( $cues[ $i ], $langue ) ) ) . '</span>';
		}
		$a         = (float) $cues[ $debut ]['a'];
		$b         = (float) ( $cues[ $fin - 1 ]['b'] ?? $a );
		$qui       = trim( (string) ( $cues[ $debut ]['qui'] ?? '' ) );
		$question  = ! empty( $cues[ $debut ]['q'] );
		$passages .= '<div class="er-rcn-passage' . ( $question ? ' est-question' : '' ) . '" id="t-' . esc_attr( (string) (int) round( $a ) ) . '" data-a="' . esc_attr( (string) $a ) . '" data-b="' . esc_attr( (string) $b ) . '">'
			. '<a class="er-rcn-minute" href="#t-' . esc_attr( (string) (int) round( $a ) ) . '" data-a="' . esc_attr( (string) $a ) . '">' . esc_html( er_rcn_minute( $a ) ) . '</a>'
			. '<div class="er-rcn-dit">' . ( '' !== $qui ? '<p class="er-rcn-qui">' . er_evt_langue_ru( esc_html( $qui ) ) . '</p>' : '' )
			. '<p lang="' . esc_attr( $langue ) . '">' . implode( ' ', $phrases ) . '</p></div></div>';
	}

	// Les phrases minutées, pour le script : [ début, fin, texte ].
	$minutees = array();
	foreach ( $cues as $cue ) {
		$minutees[] = array( (float) $cue['a'], (float) ( $cue['b'] ?? $cue['a'] ), wp_strip_all_tags( str_replace( '*', '', er_rcn_dit( $cue, $langue ) ) ) );
	}
	$outils = '<div class="er-rcn-outils">'
		. '<label class="er-rcn-chercher"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></svg>'
		. '<span class="screen-reader-text">' . esc_html__( 'Chercher dans la rencontre', 'er-librairie' ) . '</span>'
		. '<input type="search" placeholder="' . esc_attr__( 'Chercher dans la rencontre', 'er-librairie' ) . '" autocomplete="off"></label>'
		. '<label class="er-rcn-suivre"><input type="checkbox" checked> ' . esc_html__( 'Le texte suit la vidéo', 'er-librairie' ) . '</label>'
		. '<p class="er-rcn-trouves" aria-live="polite" data-aucun="' . esc_attr__( 'Aucun passage', 'er-librairie' ) . '" data-un="' . esc_attr__( 'Un passage', 'er-librairie' ) . '" data-plusieurs="' . esc_attr__( '%d passages', 'er-librairie' ) . '" hidden></p></div>';
	return '<section class="er-rcn-texte alignwide" id="texte" data-langue="' . esc_attr( $langue ) . '">' . $marge
		. '<div class="er-rcn-texte-corps">' . $outils . '<div class="er-rcn-passages">' . $passages . '</div>'
		. '<button type="button" class="er-rcn-tout" hidden>' . esc_html__( 'Lire tout le texte', 'er-librairie' ) . ' <span aria-hidden="true">↓</span></button></div>'
		. '<script type="application/json" class="er-rcn-cues">' . wp_json_encode( $minutees, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>'
		. '</section>';
}

/**
 * « D'autres rencontres à revoir », au bas d'une rencontre passée : les quatre dernières rencontres filmées, en
 * affiches, avec « Revoir » (les cartes de « Nos événements »).
 *
 * @param int $id La rencontre.
 */
function er_rcn_bloc_revoir( $id ) {
	if ( ER_EVT !== get_post_type( $id ) || ! er_evt_passee( $id ) ) {
		return '';
	}
	$autres = array();
	foreach ( er_evt_requete( false, array( 'video' => '1' ) ) as $p ) {
		if ( (int) $p->ID !== (int) $id && 'annule' !== get_post_meta( $p->ID, 'er_etat', true ) ) {
			$autres[] = $p;
		}
		if ( count( $autres ) >= 4 ) {
			break;
		}
	}
	if ( ! $autres ) {
		return '';
	}
	return '<section class="er-rcn-revoir alignfull"><div class="er-rcn-revoir-dedans">'
		. '<div class="er-evts-tete"><h2 class="er-evts-titre">' . esc_html__( 'D’autres rencontres à revoir', 'er-librairie' ) . '</h2>'
		. '<p class="er-rcn-revoir-tout"><a href="' . esc_url( er_evt_page_liste( array( 'video' => '1' ) ) . '#archive' ) . '">' . esc_html__( 'Toutes les rencontres filmées', 'er-librairie' ) . '</a></p></div>'
		. '<ul class="er-evts-grille">' . implode( '', array_map( 'er_evt_carte', $autres ) ) . '</ul></div></section>';
}

add_action(
	'init',
	function () {
		$blocs = array(
			'er/rencontre-tete'    => 'er_rcn_bloc_tete',
			'er/rencontre-affiche' => 'er_rcn_bloc_affiche',
			'er/rencontre-chapo'   => 'er_rcn_bloc_chapo',
			'er/rencontre-texte'   => 'er_rcn_bloc_texte',
			'er/rencontre-revoir'  => 'er_rcn_bloc_revoir',
		);
		foreach ( $blocs as $nom => $rendu ) {
			register_block_type(
				$nom,
				array(
					'api_version'     => 3,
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

/* L'import du texte ------------------------------------------------------------------------------------------------
 *
 * wp er evenements texte <rencontre> <fichier.json> [--relu] : le texte minuté que le script tire de la vidéo d'une
 * rencontre (le format des vidéos : cues, paragraphes, chapitres ; « qui » dans une phrase pour qui parle). La rencontre
 * se désigne par son identifiant ou son slug. --retirer ôte le texte.
 */

/**
 * Lit, vérifie et enregistre le texte d'une rencontre. Renvoie un message, ou une WP_Error.
 *
 * @param int    $id      La rencontre.
 * @param string $json    Le texte minuté, en JSON.
 * @param bool   $relu    Relu.
 */
function er_rcn_importer_texte( $id, $json, $relu = false ) {
	if ( ER_EVT !== get_post_type( $id ) ) {
		return new WP_Error( 'er_rcn', __( 'Ce n’est pas une rencontre.', 'er-librairie' ) );
	}
	$texte = json_decode( $json, true );
	if ( ! is_array( $texte ) || empty( $texte['cues'] ) || ! is_array( $texte['cues'] ) ) {
		return new WP_Error( 'er_rcn', __( 'Le fichier n’a pas de phrases minutées (« cues »).', 'er-librairie' ) );
	}
	foreach ( $texte['cues'] as $k => $cue ) {
		if ( ! is_array( $cue ) || ! isset( $cue['a'] ) || ! is_numeric( $cue['a'] ) || ( empty( $cue['fr'] ) && empty( $cue['ru'] ) && empty( $cue['en'] ) ) ) {
			/* translators: %d: le rang de la phrase */
			return new WP_Error( 'er_rcn', sprintf( __( 'La phrase %d n’a pas de minute ou pas de texte.', 'er-librairie' ), $k + 1 ) );
		}
	}
	update_post_meta( $id, 'er_texte_minute', wp_slash( wp_json_encode( $texte, JSON_UNESCAPED_UNICODE ) ) );
	update_post_meta( $id, 'er_texte_relu', $relu ? '1' : '' );
	$langues = array();
	foreach ( array( 'fr', 'en', 'ru' ) as $l ) {
		if ( count( array_filter( array_column( $texte['cues'], $l ) ) ) === count( $texte['cues'] ) ) {
			$langues[] = $l;
		}
	}
	/* translators: 1: le nombre de phrases, 2: les langues, 3: le nombre de chapitres */
	return sprintf( __( '%1$d phrases (%2$s), %3$d chapitres.', 'er-librairie' ), count( $texte['cues'] ), implode( ', ', $langues ), count( $texte['chapitres'] ?? array() ) );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'er evenements texte',
		function ( $args, $options ) {
			list( $qui, $fichier ) = array_pad( $args, 2, '' );
			$id = ctype_digit( (string) $qui ) ? (int) $qui : 0;
			if ( ! $id ) {
				$trouve = get_page_by_path( (string) $qui, OBJECT, ER_EVT );
				$id     = $trouve ? (int) $trouve->ID : 0;
			}
			if ( ! $id ) {
				WP_CLI::error( 'Rencontre introuvable : ' . $qui );
			}
			if ( ! empty( $options['retirer'] ) ) {
				delete_post_meta( $id, 'er_texte_minute' );
				delete_post_meta( $id, 'er_texte_relu' );
				WP_CLI::success( 'Texte retiré : ' . get_the_title( $id ) );
				return;
			}
			if ( ! is_readable( $fichier ) ) {
				WP_CLI::error( 'Fichier illisible : ' . $fichier );
			}
			$retour = er_rcn_importer_texte( $id, (string) file_get_contents( $fichier ), ! empty( $options['relu'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- un fichier local.
			if ( is_wp_error( $retour ) ) {
				WP_CLI::error( $retour->get_error_message() );
			}
			WP_CLI::success( get_the_title( $id ) . ' : ' . $retour );
		},
		array(
			'shortdesc' => 'Le texte minuté d’une rencontre (la transcription du script).',
			'synopsis'  => array(
				array(
					'type'        => 'positional',
					'name'        => 'rencontre',
					'description' => 'Son identifiant ou son slug.',
				),
				array(
					'type'        => 'positional',
					'name'        => 'fichier',
					'optional'    => true,
					'description' => 'Le texte minuté, en JSON.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'relu',
					'optional'    => true,
					'description' => 'Le texte a été relu (la page le dit).',
				),
				array(
					'type'        => 'flag',
					'name'        => 'retirer',
					'optional'    => true,
					'description' => 'Ôter le texte.',
				),
			),
		)
	);
}
