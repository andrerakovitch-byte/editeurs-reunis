<?php
/**
 * La scène et « Autour de… » sur la page d'un livre (piste A, l'index, retenue le 24 déc. 2026 ; Figma, page « La page
 * d'un livre — L'Archipel (24 décembre) », cadre « Les règles du gabarit »).
 *
 * La scène, sous la présentation : un seul moment fort, choisi dans cet ordre.
 * 1. Une mise en avant choisie par l'équipe : un article du journal coché « Mettre en avant sur la page du livre »
 *    dans Berdiaev (la méta er_en_avant de l'article : les livres où il paraît).
 * 2. Sinon, un passage de vidéo ou de podcast qui nomme le livre, joué sur place dans un encart sobre : la vidéo sans
 *    le son, à partir du bon moment, son titre, quelques lignes de son texte qui défilent avec la voix.
 * 3. Sinon, pour un livre de la maison, YMCA-Press et les autres livres de sa collection ; la rencontre de lancement
 *    passe alors en tête de l'index.
 * 4. Sinon, une rencontre consacrée au livre.
 * 5. Sinon, rien.
 *
 * « Autour de… », l'index : les contenus du livre (et des autres éditions de la même œuvre), les articles, les
 * rencontres, les vidéos et les podcasts qui le citent dans leurs données (er_livres) ou le nomment dans leur texte
 * minuté, au moment près ; s'il en a moins de trois, ceux de l'auteur, du sujet (« Autour de ») ou de la collection,
 * chacun sous son propre titre. La scène n'y revient pas. À droite, l'image de la ligne qu'on survole ; une ligne de
 * vidéo cliquée s'y joue, sans le son, au moment où le livre est nommé, son texte défilant dessous. Le sous-menu ne
 * paraît qu'à partir de six lignes et deux groupes ; sans aucun contenu, la section disparaît.
 *
 * Un livre qui a un dossier (inc/fiche-dossier.php) n'a pas de scène, et son index ne garde que les contenus reliés
 * après coup, que le dossier ne montre pas ; d'ordinaire aucun, et la section disparaît.
 *
 * Les blocs : er/fiche-scene et er/fiche-autour (patterns/fiche-livre.php du thème) ; le dessin :
 * assets/css/60-fiche-a.css ; le jeu (les lecteurs, l'index) : assets/js/fiche-livre.js, du thème.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* La mise en avant choisie par l'équipe ------------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		// Les livres sur la page desquels l'article paraît en scène : une valeur par livre (Berdiaev, la fiche de
		// l'article, « Mettre en avant sur la page du livre »).
		register_post_meta(
			'post',
			'er_en_avant',
			array(
				'type'              => 'integer',
				'single'            => false,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => fn( $permis, $cle_meta, $id ) => current_user_can( 'edit_post', $id ),
			)
		);
	}
);

/**
 * L'article que l'équipe met en avant sur la page d'un livre : le plus récent des articles parus qui le désignent.
 *
 * @param int $id Le livre.
 */
function er_autour_en_avant( $id ) {
	$ids = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'   => 'er_en_avant',
					'value' => (int) $id,
					'type'  => 'NUMERIC',
				),
			),
			'lang'        => function_exists( 'pll_current_language' ) && pll_current_language() ? pll_current_language() : '',
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/* Les livres nommés dans les textes minutés --------------------------------------------------------------------- */

/**
 * Les livres que nomment les vidéos et les podcasts dans leur texte minuté (leurs notes « livre ») : titre ramené à sa
 * forme de comparaison → [ vidéo → c (le sous-titre qui le nomme d'abord), a (son début, en secondes), n (combien de
 * fois), au (les noms de famille de l'auteur, ramenés) ]. Gardé douze heures, refait quand une vidéo change.
 *
 * @return array
 */
function er_autour_mentions() {
	$garde = get_transient( 'er_autour_mentions' );
	if ( is_array( $garde ) ) {
		return $garde;
	}
	$index = array();
	$ids   = function_exists( 'er_media_texte_minute' ) && post_type_exists( 'er_media' ) ? get_posts(
		array(
			'post_type'      => 'er_media',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'lang'           => '',
		)
	) : array();
	foreach ( $ids as $mid ) {
		$mid   = (int) $mid;
		$texte = er_media_texte_minute( $mid );
		if ( ! $texte ) {
			continue;
		}
		foreach ( $texte['notes'] as $note ) {
			if ( 'livre' !== ( $note['type'] ?? '' ) ) {
				continue;
			}
			$cue    = (int) ( $note['cue'] ?? 0 );
			$auteur = array();
			foreach ( (array) ( $note['auteur'] ?? array() ) as $a ) {
				$mots     = explode( ' ', er_fiche_norme( $a ) );
				$auteur[] = (string) end( $mots );
			}
			$cles = array_unique( array_filter( array_map( 'er_fiche_norme', (array) ( $note['titre'] ?? array() ) ) ) );
			foreach ( $cles as $cle ) {
				if ( isset( $index[ $cle ][ $mid ] ) ) {
					++$index[ $cle ][ $mid ]['n'];
					continue;
				}
				$index[ $cle ][ $mid ] = array(
					'c'  => $cue,
					'a'  => (float) ( $texte['cues'][ $cue ]['a'] ?? 0 ),
					'n'  => 1,
					'au' => array_values( array_unique( array_filter( $auteur, 'strlen' ) ) ),
				);
			}
		}
	}
	set_transient( 'er_autour_mentions', $index, 12 * HOUR_IN_SECONDS );
	return $index;
}
add_action( 'save_post_er_media', fn() => delete_transient( 'er_autour_mentions' ) );

/**
 * Les noms de famille des auteurs de livres, ramenés à leur forme de comparaison, dans toutes leurs graphies
 * (Soljénitsyne, Soljenitsyne, Солженицын).
 *
 * @param int[] $ids Les livres.
 * @return string[]
 */
function er_autour_noms( $ids ) {
	$noms = array();
	foreach ( $ids as $pid ) {
		$termes = wp_get_post_terms( $pid, 'auteur' );
		foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
			foreach ( array_merge( array( $t->name ), function_exists( 'er_autres_graphies' ) ? er_autres_graphies( $t->term_id ) : array() ) as $nom ) {
				$mots   = explode( ' ', er_fiche_norme( $nom ) );
				$noms[] = (string) end( $mots );
			}
		}
	}
	return array_values( array_unique( array_filter( $noms, 'strlen' ) ) );
}

/**
 * Les vidéos et les podcasts qui nomment un livre (ou une autre édition de la même œuvre) : vidéo → la mention la plus
 * tôt. Quand la note donne un auteur, ce doit être celui du livre ; sans auteur, un titre d'un seul mot ne suffit pas.
 *
 * @param int[] $famille Le livre et ses autres éditions.
 * @return array
 */
function er_autour_nommes( $famille ) {
	$cles = array();
	foreach ( $famille as $pid ) {
		$cles[] = er_fiche_norme( get_the_title( $pid ) );
		$cles[] = er_fiche_norme( (string) get_post_meta( $pid, 'er_titre_fr', true ) );
	}
	$noms    = er_autour_noms( $famille );
	$index   = er_autour_mentions();
	$trouves = array();
	foreach ( array_unique( array_filter( $cles, 'strlen' ) ) as $cle ) {
		foreach ( $index[ $cle ] ?? array() as $mid => $m ) {
			$bon = $m['au'] ? (bool) array_intersect( $m['au'], $noms ) : false !== strpos( $cle, ' ' );
			if ( $bon && ( ! isset( $trouves[ $mid ] ) || $m['a'] < $trouves[ $mid ]['a'] ) ) {
				$trouves[ (int) $mid ] = $m;
			}
		}
	}
	return $trouves;
}

/**
 * Un texte contient-il l'un de ces titres (en mots entiers, à la forme de comparaison) ?
 *
 * @param string   $texte  Le texte.
 * @param string[] $titres Les titres.
 */
function er_autour_contient( $texte, $titres ) {
	$texte = ' ' . er_fiche_norme( $texte ) . ' ';
	foreach ( $titres as $t ) {
		$t = er_fiche_norme( $t );
		if ( '' !== $t && false !== strpos( $texte, ' ' . $t . ' ' ) ) {
			return true;
		}
	}
	return false;
}

/* Les lignes ---------------------------------------------------------------------------------------------------- */

/**
 * Le texte d'un sous-titre dans la langue de la page, sinon en français.
 *
 * @param array  $cue    Le sous-titre.
 * @param string $langue La langue.
 */
function er_autour_cue_texte( $cue, $langue ) {
	foreach ( array( $langue, 'fr' ) as $l ) {
		if ( ! empty( $cue[ $l ] ) ) {
			return trim( (string) $cue[ $l ] );
		}
	}
	return '';
}

/**
 * Un morceau de texte minuté en HTML : échappé, *un titre* en italique.
 *
 * @param string $texte Le texte.
 */
function er_autour_vers_html( $texte ) {
	return (string) preg_replace( '/\*([^*]+)\*/u', '<em>$1</em>', esc_html( (string) $texte ) );
}

/**
 * Un titre de contenu en HTML : les citations en italique (les guillemets en romain), le titre du livre et ceux des
 * autres livres de la librairie aussi ; le cyrillique dans sa langue.
 *
 * @param string   $titre  Le titre, en texte.
 * @param string[] $titres Les titres du livre de la page (les plus longs d'abord).
 */
function er_autour_titre_html( $titre, $titres ) {
	$html = er_fiche_citations( esc_html( (string) $titre ) );
	foreach ( $titres as $t ) {
		$t   = esc_html( $t );
		$pos = '' !== $t ? strpos( $html, $t ) : false;
		if ( false !== $pos ) {
			// Déjà en italique (le titre est toute la citation, ou dans une citation) : on n'y touche pas.
			$avant = substr( $html, 0, $pos );
			if ( substr_count( $avant, '<em>' ) <= substr_count( $avant, '</em>' ) ) {
				$html = substr_replace( $html, '<em>' . $t . '</em>', $pos, strlen( $t ) );
			}
			break;
		}
	}
	if ( function_exists( 'er_italiques_titres' ) ) {
		$html = er_italiques_titres( $html );
	}
	return function_exists( 'er_continuer_cyrillique' ) ? er_continuer_cyrillique( $html ) : $html;
}

/**
 * Le fichier son d'un podcast, quand on peut l'écouter sur place (un .mp3, pas une page de SoundCloud) ; '' sinon.
 *
 * @param int $mid Le podcast.
 */
function er_autour_son( $mid ) {
	foreach ( function_exists( 'er_media_liens' ) ? er_media_liens( $mid ) : array() as $l ) {
		if ( preg_match( '#^https://\S+\.(mp3|m4a|ogg|oga)(\?\S*)?$#i', (string) ( $l[1] ?? '' ) ) ) {
			return (string) $l[1];
		}
	}
	return '';
}

/**
 * Le lien d'une série de podcasts : sa partie de la page « Nos podcasts » (une série n'a pas de page à elle, son
 * adresse mène à l'accueil). '' sans série.
 *
 * @param WP_Term|false $terme La série (er_serie).
 */
function er_autour_lien_serie( $terme ) {
	if ( ! $terme instanceof WP_Term ) {
		return '';
	}
	$page = get_page_by_path( 'centre-culturel/podcasts' );
	$page = $page && function_exists( 'er_traduction' ) ? get_post( er_traduction( $page->ID ) ) : $page;
	return ( $page ? (string) get_permalink( $page ) : home_url( '/centre-culturel/podcasts/' ) ) . '#serie-' . rawurlencode( $terme->slug );
}

/**
 * Les lignes de l'index que le dossier du livre ne montre pas ; toutes quand il n'a pas de dossier.
 *
 * @param int   $id     Le livre.
 * @param array $lignes Les lignes (er_autour_ligne).
 * @return array
 */
function er_autour_hors_dossier( $id, $lignes ) {
	$montres = er_dossier_montres( $id );
	return $montres ? array_values( array_filter( $lignes, fn( $l ) => ! in_array( (int) $l['cid'], $montres, true ) ) ) : $lignes;
}

/**
 * De quoi jouer un contenu sur place : une vidéo ou un podcast, à partir du passage qui nomme le livre (ou du début),
 * avec ses sous-titres ; une rencontre filmée dont la vidéo est un fichier, du début, sans texte. Null sinon.
 *
 * @param int        $cid     Le contenu.
 * @param array|null $mention La mention du livre dans son texte (er_autour_nommes).
 * @return array|null source, debut, fin (0 : au bout), debout, audio, vers ([ début, texte ]), nomme, page.
 */
function er_autour_lecture( $cid, $mention ) {
	$type = get_post_type( $cid );
	if ( 'er_evenement' === $type ) {
		if ( ! function_exists( 'er_evt_videos' ) || ! function_exists( 'er_evt_passee' ) || ! er_evt_passee( $cid ) ) {
			return null;
		}
		foreach ( er_evt_videos( $cid ) as $v ) {
			$lien = is_array( $v ) ? (string) ( $v[1] ?? '' ) : '';
			if ( preg_match( '#^https://\S+\.(mp4|m4v|webm)(\?\S*)?$#i', $lien ) ) {
				return array(
					'source' => $lien,
					'debut'  => 0.0,
					'fin'    => 0.0,
					'debout' => false,
					'audio'  => false,
					'vers'   => array(),
					'nomme'  => 0.0,
					'page'   => (string) get_permalink( $cid ),
				);
			}
		}
		return null;
	}
	if ( 'er_media' !== $type || ! function_exists( 'er_media_video' ) ) {
		return null;
	}
	$podcast = 'podcast' === get_post_meta( $cid, 'er_genre', true );
	$source  = $podcast ? er_autour_son( $cid ) : er_media_video( $cid );
	if ( '' === $source || ( ! $podcast && ! preg_match( '#\.(mp4|m4v|webm)(\?|$)#i', $source ) ) ) {
		return null;
	}
	$texte  = function_exists( 'er_media_texte_minute' ) ? er_media_texte_minute( $cid ) : null;
	$cues   = $texte ? $texte['cues'] : array();
	$p      = er_fiche_passage( $cues, $mention ? (int) $mention['c'] : 0 );
	$langue = er_fiche_langue();
	$vers   = array();
	for ( $k = $p['de']; $k <= $p['a']; $k++ ) {
		$t = er_autour_cue_texte( $cues[ $k ], $langue );
		if ( '' !== $t ) {
			$vers[] = array( (float) ( $cues[ $k ]['a'] ?? 0 ), $t );
		}
	}
	$nomme = $mention ? (float) $mention['a'] : 0.0;
	$page  = (string) get_permalink( $cid );
	return array(
		'source' => $source,
		'debut'  => $p['debut'],
		'fin'    => $p['fin'],
		'debout' => function_exists( 'er_media_vertical' ) && er_media_vertical( $cid ),
		'audio'  => $podcast,
		'vers'   => $vers,
		'nomme'  => $nomme,
		'page'   => $nomme >= 1 ? add_query_arg( 't', (int) floor( $nomme ), $page ) : $page,
	);
}

/**
 * Une ligne de l'index : ce qu'il faut pour la montrer, la ranger et la jouer.
 *
 * @param int        $cid     Le contenu.
 * @param array|null $mention La mention du livre dans son texte.
 * @param string[]   $titres  Les titres du livre de la page.
 * @param array      $c       Le contenu dans l'index du catalogue (lv : les livres qu'il cite).
 * @param int[]      $famille Le livre et ses autres éditions.
 * @return array
 */
function er_autour_ligne( $cid, $mention, $titres, $c = array(), $famille = array() ) {
	$type  = (string) get_post_type( $cid );
	$texte = html_entity_decode( get_the_title( $cid ), ENT_QUOTES, 'UTF-8' );
	$lv    = array_map( 'intval', (array) ( $c['lv'] ?? array() ) );
	$l     = array(
		'cid'     => (int) $cid,
		'type'    => $type,
		'texte'   => $texte,
		'titre'   => er_autour_titre_html( $texte, $titres ),
		'lien'    => (string) get_permalink( $cid ),
		'image'   => (int) get_post_thumbnail_id( $cid ),
		'date'    => (int) get_post_timestamp( $cid ),
		'nomme'   => null !== $mention,
		'lie'     => (bool) array_intersect( $famille, $lv ),
		'livres'  => count( $lv ),
		'lecture' => er_autour_lecture( $cid, $mention ),
		'serie'   => null,
		'filmee'  => false,
	);
	if ( 'er_evenement' === $type ) {
		$debut       = function_exists( 'er_evt_date' ) ? er_evt_date( $cid ) : null;
		$passee      = ! function_exists( 'er_evt_passee' ) || er_evt_passee( $cid );
		$l['genre']  = $passee ? 'rencontre' : 'avenir';
		$l['date']   = $debut ? $debut->getTimestamp() : $l['date'];
		$l['filmee'] = function_exists( 'er_evt_videos' ) && (bool) er_evt_videos( $cid );
		$l['sur']    = $passee ? __( 'Rencontre au centre', 'er-librairie' ) : __( 'Rencontre à venir', 'er-librairie' );
		$l['droite'] = function_exists( 'er_evt_quand' ) ? er_evt_quand( $cid, false ) : get_the_date( __( 'j F Y', 'er-librairie' ), $cid );
	} elseif ( 'er_media' === $type ) {
		$podcast     = 'podcast' === get_post_meta( $cid, 'er_genre', true );
		$debout      = function_exists( 'er_media_vertical' ) && er_media_vertical( $cid );
		$series      = $podcast && taxonomy_exists( 'er_serie' ) ? wp_get_post_terms( $cid, 'er_serie' ) : array();
		$l['serie']  = $series && ! is_wp_error( $series ) ? $series[0] : null;
		$l['genre']  = $podcast ? 'podcast' : 'video';
		$l['sur']    = $podcast ? __( 'Podcast', 'er-librairie' ) : ( $debout ? __( 'Vidéo courte', 'er-librairie' ) : __( 'Vidéo', 'er-librairie' ) );
		$l['sur']   .= $l['serie'] ? ' · ' . html_entity_decode( $l['serie']->name, ENT_QUOTES, 'UTF-8' ) : '';
		/* translators: %s: un moment de la vidéo (« 0 min 53 »). */
		$l['droite'] = $mention ? sprintf( __( 'à %s', 'er-librairie' ), er_fiche_temps( $mention['a'] ) ) : ( $podcast ? get_the_date( __( 'j F Y', 'er-librairie' ), $cid ) : __( 'Vidéo', 'er-librairie' ) );
	} else {
		$signe       = trim( (string) get_post_meta( $cid, 'er_signature', true ) );
		$l['genre']  = 'article';
		$l['sur']    = '' !== $signe ? $signe : __( 'Le journal du centre', 'er-librairie' );
		$l['droite'] = get_the_date( __( 'j F Y', 'er-librairie' ), $cid );
	}
	return $l;
}

/* Le choix : la scène, puis l'index ----------------------------------------------------------------------------- */

/**
 * Les livres de la scène d'un livre de la maison : les autres livres de sa collection ; sinon ceux de sa série, les
 * livres d'YMCA-Press dont le titre commence comme le sien (les volumes de l'Anthologie de la poésie russe) ; sinon
 * d'autres livres d'YMCA-Press. Et le titre qui les présente, en HTML.
 *
 * @param int   $id      Le livre.
 * @param int[] $famille Le livre et ses autres éditions.
 * @return array{livres:int[],titre:string}
 */
function er_autour_maison( $id, $famille ) {
	$co     = function_exists( 'er_collection_du_livre' ) ? er_collection_du_livre( $id ) : array( 'termes' => array() );
	$terme  = $co['termes'] ? $co['termes'][0] : null;
	$livres = $terme && function_exists( 'er_reco_livres' ) ? er_reco_livres( array( array( 'taxonomy' => 'er_collection', 'terms' => array( (int) $terme->term_id ) ) ), $famille, 3 ) : array();
	/* translators: %s: le nom de la collection. */
	$titre = $terme ? er_fiche_citations( esc_html( sprintf( __( 'Dans la collection « %s »', 'er-librairie' ), html_entity_decode( $terme->name, ENT_QUOTES, 'UTF-8' ) ) ) ) : '';
	if ( ! $livres && function_exists( 'er_continuer_index' ) ) {
		$titres = array();
		foreach ( er_continuer_index()['livres'] ?? array() as $pid => $l ) {
			if ( ! in_array( (int) $pid, $famille, true ) && 'ymca press' === er_fiche_norme( (string) ( $l['ed'] ?? '' ) ) && ! empty( $l['t'] ) ) {
				$titres[ (int) $pid ] = (string) $l['t'];
			}
		}
		$serie = er_fiche_serie( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), $titres );
		if ( $serie['titres'] ) {
			$livres = array_slice( $serie['titres'], 0, 3 );
			usort( $livres, fn( $a, $b ) => strnatcmp( $titres[ $a ], $titres[ $b ] ) );
			/* translators: %s: « de l'Anthologie de la poésie russe ». */
			$titre = sprintf( esc_html__( 'Les autres volumes %s, chez YMCA‑Press', 'er-librairie' ), er_continuer_html( er_fiche_de_titre( $serie['tete'] ) ) );
		}
	}
	if ( ! $livres && function_exists( 'er_reco_livres' ) ) {
		$ymca   = get_term_by( 'name', 'YMCA-Press', 'er_editeur' );
		$livres = $ymca ? er_reco_livres( array( array( 'taxonomy' => 'er_editeur', 'terms' => array( (int) $ymca->term_id ) ) ), $famille, 3 ) : array();
		$titre  = esc_html__( 'D’autres livres de la maison', 'er-librairie' );
	}
	return array(
		'livres' => array_map( 'intval', $livres ),
		'titre'  => $titre,
	);
}

/**
 * La scène d'un livre (voir en tête du fichier), ou null.
 *
 * @param int      $id      Le livre.
 * @param array    $lignes  Ses lignes (er_autour_ligne), par contenu.
 * @param string[] $titres  Ses titres.
 * @param int[]    $famille Le livre et ses autres éditions.
 * @return array|null type (article, passage, maison, rencontre), cid, et ce que demande son dessin.
 */
function er_autour_scene( $id, $lignes, $titres, $famille ) {
	$article = er_autour_en_avant( $id );
	if ( $article ) {
		return array(
			'type' => 'article',
			'cid'  => $article,
		);
	}
	// Un passage qui nomme le livre : une vidéo plutôt qu'un podcast, une vidéo courte de la maison plutôt qu'un long
	// entretien, sauf si l'entretien porte sur le livre (son titre le dit) ; le livre nommé tôt, plutôt que tard.
	$meilleur = 0;
	$score    = -INF;
	foreach ( $lignes as $cid => $l ) {
		if ( 'er_media' !== $l['type'] || ! $l['nomme'] || ! $l['lecture'] ) {
			continue;
		}
		$s = ( er_autour_contient( $l['texte'], $titres ) ? 8 : 0 ) + ( $l['lecture']['debout'] ? 4 : 0 ) + ( $l['lecture']['audio'] ? 0 : 2 ) - $l['lecture']['nomme'] / 1000;
		if ( $s > $score ) {
			$score    = $s;
			$meilleur = (int) $cid;
		}
	}
	if ( $meilleur ) {
		return array(
			'type'  => 'passage',
			'cid'   => $meilleur,
			'ligne' => $lignes[ $meilleur ],
		);
	}
	if ( function_exists( 'er_carte_maison' ) && er_carte_maison( $id )[1] ) {
		$maison = er_autour_maison( $id, $famille );
		if ( $maison['livres'] ) {
			return array_merge(
				array(
					'type' => 'maison',
					'cid'  => 0,
				),
				$maison
			);
		}
	}
	// Une rencontre consacrée au livre : son titre le nomme, ou elle ne cite que lui ; la prochaine, sinon la dernière.
	$rencontre = 0;
	$cle       = null;
	foreach ( $lignes as $cid => $l ) {
		if ( 'er_evenement' !== $l['type'] || ! ( er_autour_contient( $l['texte'], $titres ) || ( $l['lie'] && 1 === $l['livres'] ) ) ) {
			continue;
		}
		$rang = 'avenir' === $l['genre'] ? array( 0, $l['date'] ) : array( 1, -$l['date'] );
		if ( null === $cle || $rang < $cle ) {
			$cle       = $rang;
			$rencontre = (int) $cid;
		}
	}
	return $rencontre ? array(
		'type'  => 'rencontre',
		'cid'   => $rencontre,
		'ligne' => $lignes[ $rencontre ],
	) : null;
}

/**
 * Les lignes propres au livre, en groupes : à venir, à écouter, à voir, les rencontres, le journal (les rencontres en
 * tête pour un livre de la maison : celle du lancement d'abord). Les épisodes d'une même série de podcasts tiennent
 * en une ligne.
 *
 * @param array    $lignes Les lignes, par contenu.
 * @param bool     $maison Un livre de la maison.
 * @param string[] $titres Les titres du livre.
 * @return array[] cle, titre, lignes.
 */
function er_autour_grouper( $lignes, $maison, $titres ) {
	$series = array();
	foreach ( $lignes as $cid => $l ) {
		if ( 'podcast' === $l['genre'] && $l['serie'] ) {
			$series[ (int) $l['serie']->term_id ][] = $cid;
		}
	}
	foreach ( $series as $cids ) {
		if ( count( $cids ) < 2 ) {
			continue;
		}
		usort( $cids, fn( $a, $b ) => $lignes[ $a ]['date'] <=> $lignes[ $b ]['date'] );
		$l       = $lignes[ $cids[0] ];
		$nom     = html_entity_decode( $l['serie']->name, ENT_QUOTES, 'UTF-8' );
		$lien    = er_autour_lien_serie( $l['serie'] );
		$l['sur']    = __( 'Podcast', 'er-librairie' );
		$l['texte']  = $nom;
		$l['titre']  = er_autour_titre_html( $nom, $titres );
		$l['lien']   = '' !== $lien ? $lien : $l['lien'];
		/* translators: %d: un nombre d'épisodes. */
		$l['droite']  = sprintf( _n( '%d épisode', '%d épisodes', count( $cids ), 'er-librairie' ), count( $cids ) );
		$l['lecture'] = null;
		$l['date']    = max( array_map( fn( $c ) => $lignes[ $c ]['date'], $cids ) );
		foreach ( $cids as $c ) {
			unset( $lignes[ $c ] );
		}
		$lignes[ $cids[0] ] = $l;
	}
	$genres = array(
		'avenir'    => 'avenir',
		'podcast'   => 'ecouter',
		'video'     => 'voir',
		'rencontre' => 'rencontres',
		'article'   => 'journal',
	);
	$par    = array_fill_keys( array( 'avenir', 'ecouter', 'voir', 'rencontres', 'journal' ), array() );
	foreach ( $lignes as $l ) {
		$par[ $genres[ $l['genre'] ] ][] = $l;
	}
	usort( $par['avenir'], fn( $a, $b ) => $a['date'] <=> $b['date'] );
	foreach ( array( 'ecouter', 'voir', 'rencontres', 'journal' ) as $k ) {
		usort( $par[ $k ], fn( $a, $b ) => $b['date'] <=> $a['date'] );
	}
	$ordre   = $maison ? array( 'avenir', 'rencontres', 'ecouter', 'voir', 'journal' ) : array( 'avenir', 'ecouter', 'voir', 'rencontres', 'journal' );
	$groupes = array();
	foreach ( $ordre as $k ) {
		$n = count( $par[ $k ] );
		if ( ! $n ) {
			continue;
		}
		$filmees = ! array_filter( $par[ $k ], fn( $l ) => ! $l['filmee'] );
		$nommees = ! array_filter( $par[ $k ], fn( $l ) => $l['lie'] );
		$titre   = array(
			'avenir'     => _n( 'La prochaine rencontre', 'Les prochaines rencontres', $n, 'er-librairie' ),
			'ecouter'    => __( 'À écouter', 'er-librairie' ),
			'voir'       => $nommees ? __( 'Le livre nommé dans les vidéos du centre', 'er-librairie' ) : __( 'À voir', 'er-librairie' ),
			'rencontres' => $filmees ? _n( 'Revoir la rencontre', 'Revoir les rencontres', $n, 'er-librairie' ) : _n( 'La rencontre au centre', 'Les rencontres au centre', $n, 'er-librairie' ),
			'journal'    => __( 'À lire dans le journal', 'er-librairie' ),
		)[ $k ];
		$groupes[] = array(
			'cle'    => $k,
			'titre'  => $titre,
			'lignes' => array_slice( $par[ $k ], 0, 8 ),
		);
	}
	return $groupes;
}

/**
 * Quand le livre a moins de trois lignes à lui : celles de son auteur, de son sujet (« Autour de ») ou de sa
 * collection, chacune sous son titre (« Cécile Vaissié dans le journal », « Sur Jean-Paul Sartre », « Autour de la
 * collection »), trois au plus chacune.
 *
 * @param int      $id        Le livre.
 * @param array    $index     L'index du catalogue (er_continuer_index).
 * @param callable $dans_page Le contenu est-il dans la langue de la page ?
 * @param int[]    $exclus    Les contenus déjà montrés (et la scène).
 * @param string[] $titres    Les titres du livre.
 * @param int[]    $famille   Le livre et ses autres éditions.
 * @param int      $place     Combien de lignes au plus.
 * @return array[] cle, titre, lignes.
 */
function er_autour_voisins( $id, $index, $dans_page, $exclus, $titres, $famille, $place ) {
	$livre   = $index['livres'][ $id ] ?? array();
	$groupes = array();
	$choisir = function ( $garder ) use ( $index, $dans_page, &$exclus ) {
		$cids = array();
		foreach ( $index['contenus'] ?? array() as $cid => $c ) {
			if ( ! in_array( (int) $cid, $exclus, true ) && $dans_page( $c ) && $garder( $c ) ) {
				$cids[ (int) $cid ] = (int) ( $c['d'] ?? 0 );
			}
		}
		arsort( $cids );
		return array_keys( $cids );
	};
	$personnes = array();
	foreach ( array_slice( (array) ( $livre['a'] ?? array() ), 0, 2 ) as $p ) {
		$personnes[] = array( (int) $p, 'auteur' );
	}
	foreach ( array_slice( (array) ( $livre['ab'] ?? array() ), 0, 2 ) as $p ) {
		$personnes[] = array( (int) $p, 'autour' );
	}
	foreach ( $personnes as list( $p, $sorte ) ) {
		$t = $place > 0 ? get_term( $p, 'auteur' ) : null;
		if ( ! $t || is_wp_error( $t ) ) {
			continue;
		}
		$cids = array_slice( $choisir( fn( $c ) => in_array( $p, array_map( 'intval', (array) ( $c['a'] ?? array() ) ), true ) ), 0, min( 3, $place ) );
		if ( ! $cids ) {
			continue;
		}
		$lignes  = array_map( fn( $cid ) => er_autour_ligne( $cid, null, $titres, $index['contenus'][ $cid ], $famille ), $cids );
		$nom     = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
		$journal = ! array_filter( $lignes, fn( $l ) => 'article' !== $l['genre'] );
		/* translators: %s: le nom d'une personne. */
		$titre     = 'auteur' === $sorte && $journal ? sprintf( __( '%s dans le journal', 'er-librairie' ), $nom ) : sprintf( __( 'Sur %s', 'er-librairie' ), $nom );
		$groupes[] = array(
			'cle'    => 'p' . $p,
			'titre'  => $titre,
			'lignes' => $lignes,
		);
		$exclus    = array_merge( $exclus, $cids );
		$place    -= count( $cids );
	}
	$co = $place > 0 && function_exists( 'er_collection_du_livre' ) ? er_collection_du_livre( $id ) : array( 'termes' => array() );
	if ( $co['termes'] ) {
		$voisins = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 60,
				'fields'         => 'ids',
				'post__not_in'   => $famille,
				'tax_query'      => array( array( 'taxonomy' => 'er_collection', 'terms' => array( (int) $co['termes'][0]->term_id ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'lang'           => '',
			)
		);
		$voisins = array_map( 'intval', $voisins );
		$cids    = $voisins ? array_slice( $choisir( fn( $c ) => (bool) array_intersect( $voisins, array_map( 'intval', (array) ( $c['lv'] ?? array() ) ) ) ), 0, min( 3, $place ) ) : array();
		if ( $cids ) {
			$groupes[] = array(
				'cle'    => 'collection',
				'titre'  => __( 'Autour de la collection', 'er-librairie' ),
				'lignes' => array_map( fn( $cid ) => er_autour_ligne( $cid, null, $titres, $index['contenus'][ $cid ], $famille ), $cids ),
			);
		}
	}
	return $groupes;
}

/**
 * Tout ce qui entoure un livre : sa scène, son index en groupes, son nom dans une phrase. Calculé une fois par page.
 *
 * @param int $id Le livre.
 * @return array{scene:array|null,groupes:array[],nom:string}
 */
function er_autour( $id ) {
	static $faits = array();
	$id = (int) $id;
	if ( isset( $faits[ $id ] ) ) {
		return $faits[ $id ];
	}
	$faits[ $id ] = array(
		'scene'   => null,
		'groupes' => array(),
		'nom'     => er_fiche_nom( $id ),
	);
	if ( ! function_exists( 'er_continuer_index' ) ) {
		return $faits[ $id ];
	}
	$index   = er_continuer_index();
	$langue  = er_fiche_langue();
	$famille = array_values( array_unique( array_map( 'intval', array_merge( array( $id ), function_exists( 'er_editions_du_livre' ) ? er_editions_du_livre( $id ) : array() ) ) ) );
	$titres  = array();
	foreach ( $famille as $pid ) {
		$titres[] = html_entity_decode( get_the_title( $pid ), ENT_QUOTES, 'UTF-8' );
		$titres[] = trim( html_entity_decode( (string) get_post_meta( $pid, 'er_titre_fr', true ), ENT_QUOTES, 'UTF-8' ), " «»\"\u{00A0}" );
	}
	$titres = array_values( array_unique( array_filter( $titres, fn( $t ) => mb_strlen( $t, 'UTF-8' ) >= 3 ) ) );
	usort( $titres, fn( $a, $b ) => mb_strlen( $b, 'UTF-8' ) <=> mb_strlen( $a, 'UTF-8' ) );

	$dans_page = fn( $c ) => '' === (string) ( $c['lg'] ?? '' ) || $langue === (string) $c['lg'];
	$nommes    = er_autour_nommes( $famille );
	$propres   = array();
	foreach ( $index['contenus'] ?? array() as $cid => $c ) {
		if ( $dans_page( $c ) && array_intersect( $famille, array_map( 'intval', (array) ( $c['lv'] ?? array() ) ) ) ) {
			$propres[ (int) $cid ] = $nommes[ $cid ] ?? null;
		}
	}
	foreach ( $nommes as $mid => $m ) {
		if ( ! isset( $propres[ $mid ] ) && isset( $index['contenus'][ $mid ] ) && $dans_page( $index['contenus'][ $mid ] ) ) {
			$propres[ (int) $mid ] = $m;
		}
	}
	$lignes = array();
	foreach ( $propres as $cid => $m ) {
		$lignes[ $cid ] = er_autour_ligne( $cid, $m, $titres, $index['contenus'][ $cid ] ?? array(), $famille );
	}

	$scene = er_autour_scene( $id, $lignes, $titres, $famille );
	if ( $scene && $scene['cid'] ) {
		unset( $lignes[ $scene['cid'] ] );
	}
	$groupes = er_autour_grouper( $lignes, $scene && 'maison' === $scene['type'], $titres );
	$n       = array_sum( array_map( fn( $g ) => count( $g['lignes'] ), $groupes ) );
	if ( $n < 3 ) {
		$exclus  = array_merge( array_keys( $propres ), $scene && $scene['cid'] ? array( (int) $scene['cid'] ) : array() );
		$groupes = array_merge( $groupes, er_autour_voisins( $id, $index, $dans_page, $exclus, $titres, $famille, 9 - $n ) );
	}
	$faits[ $id ]['scene']   = $scene;
	$faits[ $id ]['groupes'] = $groupes;
	return $faits[ $id ];
}

/* Le dessin ------------------------------------------------------------------------------------------------------ */

/**
 * Un picto au trait (les mêmes que la page d'un Reel) : pause, lire, muet, son.
 *
 * @param string $nom    Le picto.
 * @param int    $taille Sa taille, en px.
 */
function er_autour_picto( $nom, $taille = 20 ) {
	$chemins = array(
		'pause' => array( 'M8 5v14', 'M16 5v14' ),
		'lire'  => array( 'M7 4.8v14.4L19 12z' ),
		'muet'  => array( 'M11 5 6 9H2v6h4l5 4V5z', 'm22 9-6 6', 'm16 9 6 6' ),
		'son'   => array( 'M11 5 6 9H2v6h4l5 4V5z', 'M15.5 8.5a5 5 0 0 1 0 7', 'M18.5 5.5a9.5 9.5 0 0 1 0 13' ),
	);
	$traits = '';
	foreach ( $chemins[ $nom ] ?? array() as $d ) {
		$traits .= '<path d="' . esc_attr( $d ) . '"/>';
	}
	return '<svg class="er-lecteur__picto er-lecteur__picto--' . esc_attr( $nom ) . '" width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . ( 'pause' === $nom ? '2.2' : '1.7' ) . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $traits . '</svg>';
}

/**
 * Le cadre d'un lecteur : la vidéo (sans le son, sur son affiche), ou l'image d'un podcast et son bouton ; les
 * boutons ; le trait qui avance.
 *
 * @param array  $lecture De quoi jouer (er_autour_lecture).
 * @param int    $image   L'image du contenu.
 * @param string $titre   Le titre du contenu, en texte.
 */
function er_autour_cadre( $lecture, $image, $titre ) {
	$trait = '<span class="er-lecteur__trait" aria-hidden="true"><span></span></span>';
	if ( $lecture['audio'] ) {
		return '<div class="er-lecteur__cadre est-carre">'
			. ( $image ? wp_get_attachment_image(
				$image,
				'medium_large',
				false,
				array(
					'alt'     => '',
					'loading' => 'lazy',
				)
			) : '' )
			. '<audio class="er-lecteur__media" preload="none" data-src="' . esc_url( $lecture['source'] ) . '"></audio>'
			. '<button type="button" class="er-lecteur__bouton er-lecteur__pause est-arrete" aria-label="' . esc_attr__( 'Écouter le passage', 'er-librairie' ) . '" data-lire="' . esc_attr__( 'Écouter le passage', 'er-librairie' ) . '" data-pause="' . esc_attr__( 'Mettre en pause', 'er-librairie' ) . '">' . er_autour_picto( 'pause' ) . er_autour_picto( 'lire' ) . '</button>'
			. $trait . '</div>';
	}
	$affiche = $image ? (string) wp_get_attachment_image_url( $image, $lecture['debout'] ? 'medium_large' : 'large' ) : '';
	return '<div class="er-lecteur__cadre ' . ( $lecture['debout'] ? 'est-debout' : 'est-couche' ) . '">'
		. '<video class="er-lecteur__media" muted playsinline preload="none"' . ( '' !== $affiche ? ' poster="' . esc_url( $affiche ) . '"' : '' ) . ' data-src="' . esc_url( $lecture['source'] ) . '" aria-label="' . esc_attr( $titre ) . '"></video>'
		. '<button type="button" class="er-lecteur__bouton er-lecteur__pause est-arrete" aria-label="' . esc_attr__( 'Lire la vidéo', 'er-librairie' ) . '" data-lire="' . esc_attr__( 'Lire la vidéo', 'er-librairie' ) . '" data-pause="' . esc_attr__( 'Mettre en pause', 'er-librairie' ) . '">' . er_autour_picto( 'pause' ) . er_autour_picto( 'lire' ) . '</button>'
		. '<button type="button" class="er-lecteur__bouton er-lecteur__son" aria-pressed="false" aria-label="' . esc_attr__( 'Mettre le son', 'er-librairie' ) . '" data-muet="' . esc_attr__( 'Mettre le son', 'er-librairie' ) . '" data-son="' . esc_attr__( 'Couper le son', 'er-librairie' ) . '">' . er_autour_picto( 'muet' ) . er_autour_picto( 'son' ) . '</button>'
		. $trait . '</div>';
}

/**
 * Les lignes du texte qui défilent avec la voix ; '' sans texte.
 *
 * @param array $lecture De quoi jouer.
 */
function er_autour_defile( $lecture ) {
	if ( ! $lecture['vers'] ) {
		return '';
	}
	$html = '';
	foreach ( $lecture['vers'] as $v ) {
		$html .= '<span class="er-lecteur__vers" data-a="' . esc_attr( (string) $v[0] ) . '">' . er_autour_vers_html( $v[1] ) . '</span> ';
	}
	return '<div class="er-lecteur__defile"><p>' . rtrim( $html ) . '</p></div>';
}

/**
 * Les attributs d'un lecteur : où commencer, où reboucler, s'il part seul (une vidéo, sans le son) ou au clic (un
 * podcast).
 *
 * @param array $lecture De quoi jouer.
 */
function er_autour_attributs( $lecture ) {
	return ' data-debut="' . esc_attr( (string) round( $lecture['debut'], 2 ) ) . '" data-fin="' . esc_attr( (string) round( $lecture['fin'], 2 ) ) . '" data-auto="' . ( $lecture['audio'] ? '0' : '1' ) . '"';
}

/**
 * Le lien sous une scène ou un lecteur.
 *
 * @param string $lien  L'adresse.
 * @param string $texte Le texte.
 */
function er_autour_fleche( $lien, $texte ) {
	return '<p class="er-scene__lien"><a href="' . esc_url( $lien ) . '">' . esc_html( $texte ) . "\u{00A0}→</a></p>";
}

/**
 * La scène d'un livre ; '' sans scène, ou quand le livre a un dossier.
 *
 * @param int $id Le livre.
 */
function er_autour_scene_html( $id ) {
	if ( er_dossier( $id ) ) {
		return '';
	}
	$a     = er_autour( $id );
	$scene = $a['scene'];
	if ( ! $scene ) {
		return '';
	}
	$titres = array();
	foreach ( array( get_the_title( $id ), (string) get_post_meta( $id, 'er_titre_fr', true ) ) as $t ) {
		$titres[] = html_entity_decode( $t, ENT_QUOTES, 'UTF-8' );
	}
	$titres = array_values( array_filter( $titres, 'strlen' ) );
	$cid    = (int) $scene['cid'];
	$entete = function ( $sur, $titre_html, $lien ) {
		return '<p class="er-scene__sur">' . esc_html( $sur ) . '</p>'
			. '<h2 class="er-scene__titre" id="er-scene-titre"><a href="' . esc_url( $lien ) . '">' . $titre_html . '</a></h2>';
	};
	$visuel = '';
	$texte  = '';
	$classe = 'er-scene er-scene--' . $scene['type'];
	$attrs  = '';
	if ( 'article' === $scene['type'] ) {
		$image = (int) get_post_thumbnail_id( $cid );
		if ( $image ) {
			$legende = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $image ) ) );
			$credit  = trim( (string) get_post_meta( $image, 'er_credit', true ) );
			$dessous = trim( $legende . ( '' !== $legende && '' !== $credit ? ' · ' : '' ) . $credit );
			$visuel  = '<figure class="er-scene__image">' . wp_get_attachment_image(
				$image,
				'large',
				false,
				array(
					'loading' => 'lazy',
					'sizes'   => '(max-width: 781px) 100vw, 520px',
				)
			) . ( '' !== $dessous ? '<figcaption>' . esc_html( $dessous ) . '</figcaption>' : '' ) . '</figure>';
		}
		$signe  = trim( (string) get_post_meta( $cid, 'er_signature', true ) );
		$meta   = array_filter( array( $signe, get_the_date( __( 'j F Y', 'er-librairie' ), $cid ) ), 'strlen' );
		$minutes = function_exists( 'er_journal_lecture' ) ? er_journal_lecture( $cid ) : 0;
		if ( $minutes ) {
			/* translators: %d: des minutes. */
			$meta[] = sprintf( _n( '%d min de lecture', '%d min de lecture', $minutes, 'er-librairie' ), $minutes );
		}
		$chapo = has_excerpt( $cid ) ? wp_trim_words( get_the_excerpt( $cid ), 45, '…' ) : '';
		$texte = $entete( __( 'À lire dans le journal', 'er-librairie' ), er_autour_titre_html( html_entity_decode( get_the_title( $cid ), ENT_QUOTES, 'UTF-8' ), $titres ), (string) get_permalink( $cid ) )
			. '<p class="er-scene__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>'
			. ( '' !== $chapo ? '<p class="er-scene__chapo">' . er_autour_titre_html( html_entity_decode( $chapo, ENT_QUOTES, 'UTF-8' ), $titres ) . '</p>' : '' )
			. er_autour_fleche( (string) get_permalink( $cid ), __( 'Lire l’article', 'er-librairie' ) );
	} elseif ( 'passage' === $scene['type'] ) {
		$l       = $scene['ligne'];
		$lecture = $l['lecture'];
		$classe .= ' er-lecteur' . ( $lecture['debout'] ? ' est-debout' : '' ) . ( $lecture['audio'] ? ' est-audio' : '' );
		$attrs   = er_autour_attributs( $lecture );
		$visuel  = er_autour_cadre( $lecture, $l['image'], $l['texte'] );
		$texte   = $entete( $lecture['audio'] ? __( 'Le livre dans un podcast du centre', 'er-librairie' ) : __( 'Le livre dans une vidéo du centre', 'er-librairie' ), $l['titre'], $lecture['page'] )
			. er_autour_defile( $lecture )
			. er_autour_fleche( $lecture['page'], $lecture['audio'] ? __( 'L’épisode en entier', 'er-librairie' ) : __( 'La page de la vidéo', 'er-librairie' ) );
	} elseif ( 'maison' === $scene['type'] ) {
		$livres = '';
		$auteurs = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'ids' ) );
		foreach ( $scene['livres'] as $pid ) {
			$livres .= function_exists( 'er_rangee_carte' ) ? er_rangee_carte( $pid, is_wp_error( $auteurs ) ? array() : $auteurs ) : '';
		}
		er_fiche_montres( $scene['livres'] );
		$maison  = function_exists( 'er_lien' ) ? er_lien( 'ymca-press' ) : esc_url( home_url( '/ymca-press/' ) );
		$catalog = function_exists( 'er_lien' ) ? er_lien( 'ymca-press/catalogue' ) : esc_url( home_url( '/ymca-press/catalogue/' ) );
		$visuel  = '<p class="er-scene__sur">' . esc_html__( 'Une édition de la maison', 'er-librairie' ) . '</p>'
			. '<h2 class="er-scene__maison" id="er-scene-titre">YMCA‑Press</h2>'
			. '<p class="er-scene__phrase">' . wp_kses( __( 'Ce livre est une édition YMCA-Press, la maison qui a publié <em>L’Archipel du Goulag</em> en 1973, ici même, au 11, rue de la Montagne-Sainte-Geneviève.', 'er-librairie' ), array( 'em' => array() ) ) . '</p>'
			. '<p class="er-scene__lien"><a href="' . $maison . '">' . esc_html__( 'La maison d’édition', 'er-librairie' ) . "\u{00A0}→</a></p>"
			. '<p class="er-scene__lien"><a href="' . $catalog . '">' . esc_html__( 'Le catalogue', 'er-librairie' ) . "\u{00A0}→</a></p>";
		$texte   = '<h3 class="er-scene__collection">' . $scene['titre'] . '</h3>'
			. '<ul class="er-scene__livres">' . $livres . '</ul>';
	} else {
		$l      = $scene['ligne'];
		$debut  = function_exists( 'er_evt_date' ) ? er_evt_date( $cid ) : null;
		$jour   = $debut ? (string) preg_replace( '/^1(?=\s)/u', '1er', wp_date( __( 'j F', 'er-librairie' ), $debut->getTimestamp(), $debut->getTimezone() ) ) : '';
		$visuel = $debut ? '<p class="er-scene__date" aria-hidden="true"><span>' . esc_html( $jour ) . '</span> <span>' . esc_html( wp_date( 'Y', $debut->getTimestamp(), $debut->getTimezone() ) ) . '</span></p>' : '';
		$avenir = 'avenir' === $l['genre'];
		$suite  = $avenir ? __( 'Venir à la rencontre', 'er-librairie' ) : ( $l['filmee'] ? __( 'Revoir la rencontre', 'er-librairie' ) : __( 'La rencontre', 'er-librairie' ) );
		$texte  = $entete( $avenir ? __( 'Une rencontre à venir au centre', 'er-librairie' ) : __( 'Le livre présenté au centre', 'er-librairie' ), $l['titre'], $l['lien'] )
			. ( $avenir && function_exists( 'er_evt_quand' ) ? '<p class="er-scene__meta">' . esc_html( er_evt_quand( $cid ) ) . '</p>' : '' )
			. er_autour_fleche( $l['lien'], $suite );
	}
	return '<section class="' . esc_attr( $classe ) . ' alignfull" aria-labelledby="er-scene-titre"' . $attrs . '><div class="er-scene__g">'
		. ( '' !== $visuel ? '<div class="er-scene__visuel">' . $visuel . '</div>' : '' )
		. '<div class="er-scene__texte">' . $texte . '</div></div></section>';
}

/**
 * Une ligne de l'index : surtitre, titre, et à droite la date ou le moment ; au téléphone, sa vignette. Une vidéo qui
 * se joue sur place porte son lecteur, prêt à poser dans la colonne de droite.
 *
 * @param array $l La ligne.
 */
function er_autour_ligne_html( $l ) {
	$lecture = $l['lecture'];
	$jeu     = '';
	if ( $lecture && ! $lecture['audio'] ) {
		$jeu = '<template class="er-autourde__jeu"><div class="er-lecteur er-autourde__lecteur' . ( $lecture['debout'] ? ' est-debout' : '' ) . '"' . er_autour_attributs( $lecture ) . '>'
			. er_autour_cadre( $lecture, $l['image'], $l['texte'] )
			. '<p class="er-autourde__jeu-titre">' . $l['titre'] . '</p>'
			. er_autour_defile( $lecture )
			. er_autour_fleche( $lecture['page'], 'er_evenement' === $l['type'] ? __( 'La page de la rencontre', 'er-librairie' ) : __( 'La page de la vidéo', 'er-librairie' ) )
			. '</div></template>';
	}
	$vignette = $l['image'] ? '<span class="er-autourde__vignette" aria-hidden="true">' . wp_get_attachment_image(
		$l['image'],
		'thumbnail',
		false,
		array(
			'alt'     => '',
			'loading' => 'lazy',
		)
	) . '</span>' : '';
	return '<li class="er-autourde__ligne' . ( $jeu ? ' est-jouable' : '' ) . '"' . ( $l['image'] ? ' data-vue="' . (int) $l['cid'] . '"' : '' ) . '>'
		. '<a class="er-autourde__lien" href="' . esc_url( $l['lien'] ) . '">'
		. '<span class="er-autourde__mots"><span class="er-autourde__ligne-sur">' . esc_html( $l['sur'] ) . '</span>'
		. '<span class="er-autourde__ligne-titre">' . $l['titre'] . '</span></span>'
		. '<span class="er-autourde__droite" data-moment="' . esc_attr( $l['droite'] ) . '"' . ( $jeu ? ' data-en-lecture="' . esc_attr__( 'En lecture', 'er-librairie' ) . '"' : '' ) . '>' . esc_html( $l['droite'] ) . '</span>'
		. $vignette . '</a>' . $jeu . '</li>';
}

/**
 * « Autour de… », l'index d'un livre ; '' sans contenu.
 *
 * @param int $id Le livre.
 */
function er_autour_bloc( $id ) {
	$a       = er_autour( $id );
	$groupes = array();
	foreach ( $a['groupes'] as $g ) {
		$g['lignes'] = er_autour_hors_dossier( $id, $g['lignes'] );
		if ( $g['lignes'] ) {
			$groupes[] = $g;
		}
	}
	if ( ! $groupes ) {
		return '';
	}
	$n      = 0;
	$listes = '';
	$vues   = '';
	$vus    = array();
	foreach ( $groupes as $k => $g ) {
		$lignes = '';
		foreach ( $g['lignes'] as $l ) {
			$lignes .= er_autour_ligne_html( $l );
			++$n;
			if ( $l['image'] && ! isset( $vus[ $l['cid'] ] ) ) {
				$vus[ $l['cid'] ] = true;
				$vues            .= '<figure class="er-autourde__vue' . ( 1 === count( $vus ) ? ' est-vue' : '' ) . '" data-vue="' . (int) $l['cid'] . '">' . wp_get_attachment_image(
					$l['image'],
					'medium_large',
					false,
					array(
						'alt'     => '',
						'loading' => 'lazy',
						'sizes'   => '360px',
					)
				) . '<figcaption>' . $l['titre'] . '</figcaption></figure>';
			}
		}
		$titre_id = 'er-autourde-groupe-' . ( $k + 1 );
		$listes  .= '<section class="er-autourde__groupe" data-groupe="' . esc_attr( $g['cle'] ) . '" aria-labelledby="' . esc_attr( $titre_id ) . '">'
			. '<h3 class="er-autourde__groupe-titre" id="' . esc_attr( $titre_id ) . '">' . esc_html( $g['titre'] ) . '</h3>'
			. '<ul class="er-autourde__lignes">' . $lignes . '</ul></section>';
	}
	$menu = '';
	if ( $n >= 6 && count( $groupes ) >= 2 ) {
		$menu = '<div class="er-autourde__menu" role="group" aria-label="' . esc_attr__( 'Montrer', 'er-librairie' ) . '" hidden>'
			. '<button type="button" aria-pressed="true" data-groupe="">' . esc_html__( 'Tout', 'er-librairie' ) . '</button>';
		foreach ( $groupes as $g ) {
			$menu .= '<button type="button" aria-pressed="false" data-groupe="' . esc_attr( $g['cle'] ) . '">' . esc_html( $g['titre'] ) . '</button>';
		}
		$menu .= '</div>';
	}
	$titre = function_exists( 'er_continuer_de' ) && function_exists( 'er_continuer_html' )
		? er_continuer_html( 'Autour ' . er_fiche_de_titre( $a['nom'] ) )
		/* translators: %s: le titre du livre. */
		: sprintf( esc_html__( 'Autour de %s', 'er-librairie' ), '<em>' . esc_html( $a['nom'] ) . '</em>' );
	return '<section class="er-autourde alignfull' . ( '' === $vues ? ' sans-images' : '' ) . '" aria-labelledby="er-autourde-titre">'
		. '<div class="er-autourde__tete"><p class="er-autourde__sur">' . esc_html__( 'Sur le site et dans le journal', 'er-librairie' ) . '</p>'
		. '<h2 class="er-autourde__titre" id="er-autourde-titre">' . $titre . '</h2>' . $menu . '</div>'
		. '<div class="er-autourde__g"><div class="er-autourde__liste">' . $listes . '</div>'
		. ( '' !== $vues ? '<aside class="er-autourde__cote" aria-label="' . esc_attr__( 'Aperçu', 'er-librairie' ) . '"><div class="er-autourde__colle">' . $vues . '<div class="er-autourde__lecture" hidden></div></div></aside>' : '' )
		. '</div></section>';
}

/* Les blocs ------------------------------------------------------------------------------------------------------ */

add_action(
	'init',
	function () {
		foreach (
			array(
				'er/fiche-scene'  => 'er_autour_scene_html',
				'er/fiche-autour' => 'er_autour_bloc',
			) as $nom => $rendu
		) {
			register_block_type(
				$nom,
				array(
					'api_version'     => 3,
					'uses_context'    => array( 'postId' ),
					'render_callback' => function ( $attributs, $contenu, $bloc ) use ( $rendu ) {
						unset( $attributs, $contenu );
						$id = isset( $bloc->context['postId'] ) ? (int) $bloc->context['postId'] : get_the_ID();
						return $id && 'product' === get_post_type( $id ) && function_exists( 'wc_get_product' ) ? $rendu( (int) $id ) : '';
					},
				)
			);
		}
	}
);

/* L'inspection, en ligne de commande ----------------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/*
	 * Ce que la page d'un livre montre en piste A, en texte : la tête (mentions, titre français, retrait), les
	 * éditions, la scène, l'index « Autour de… » et la rangée « D'un livre à l'autre ».
	 */
	WP_CLI::add_command(
		'er fiche voir',
		/**
		 * La page de livres, en texte : wp er fiche voir <slug ou identifiant>…
		 *
		 * @param array $args Les slugs ou les identifiants.
		 */
		function ( $args ) {
			$nu = fn( $html ) => trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) ) );
			foreach ( $args as $arg ) {
				$livre = ctype_digit( (string) $arg ) ? get_post( (int) $arg ) : get_page_by_path( sanitize_title( $arg ), OBJECT, 'product' );
				if ( ! $livre || 'product' !== $livre->post_type ) {
					WP_CLI::warning( 'Livre introuvable : ' . $arg );
					continue;
				}
				$id = (int) $livre->ID;
				WP_CLI::log( '' );
				WP_CLI::log( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) . ' (' . $id . ')' );
				WP_CLI::log( '  Mentions : ' . $nu( preg_replace( '#</(span|a)>(?=<)#', ' · ', er_fiche_mentions( $id ) ) ) );
				if ( '' !== er_fiche_glose( $id ) ) {
					WP_CLI::log( '  En français : ' . er_fiche_glose( $id ) );
				}
				WP_CLI::log( '  Retrait : ' . $nu( er_fiche_retrait( $id ) ) );
				$editions = er_fiche_editions( $id );
				if ( '' !== $editions && preg_match_all( '#<li class="er-editions__livre[^"]*">(.*?)</li>#su', $editions, $m ) ) {
					WP_CLI::log( '  ' . $nu( preg_replace( '#<ul.*#su', '', $editions ) ) );
					foreach ( $m[1] as $e ) {
						WP_CLI::log( '      · ' . $nu( preg_replace( '#</span>(?=<span)#', ' | ', $e ) ) );
					}
				}
				$a = er_autour( $id );
				$s = $a['scene'];
				if ( ! $s ) {
					WP_CLI::log( '  Scène : aucune' );
				} elseif ( 'maison' === $s['type'] ) {
					WP_CLI::log( '  Scène : maison, ' . $nu( $s['titre'] ) . ' — ' . implode( ' ; ', array_map( fn( $p ) => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ), $s['livres'] ) ) );
				} else {
					$l = $s['ligne'] ?? null;
					WP_CLI::log( '  Scène : ' . $s['type'] . ', ' . html_entity_decode( get_the_title( $s['cid'] ), ENT_QUOTES, 'UTF-8' ) . ( $l && $l['lecture'] ? ' (de ' . er_fiche_temps( $l['lecture']['debut'] ) . ', nommé à ' . er_fiche_temps( $l['lecture']['nomme'] ) . ', ' . count( $l['lecture']['vers'] ) . ' lignes de texte)' : '' ) );
				}
				WP_CLI::log( '  Autour ' . $nu( er_continuer_html( er_fiche_de_titre( $a['nom'] ) ) ) . ' :' . ( $a['groupes'] ? '' : ' rien' ) );
				foreach ( $a['groupes'] as $g ) {
					WP_CLI::log( '    [' . $g['cle'] . '] ' . $g['titre'] );
					foreach ( $g['lignes'] as $l ) {
						WP_CLI::log( '      · ' . $l['sur'] . ' | ' . $nu( $l['titre'] ) . ' | ' . $l['droite'] . ( $l['lecture'] ? ' | se joue de ' . er_fiche_temps( $l['lecture']['debut'] ) : '' ) . ( $l['image'] ? '' : ' | sans image' ) );
					}
				}
				$raisons = er_rangee_raisons( $id );
				WP_CLI::log( '  D’un livre à l’autre : ' . er_fiche_phrase_raisons( array_column( $raisons, 'mots' ) ) );
				foreach ( $raisons as $r ) {
					WP_CLI::log( '    ' . $nu( er_continuer_html( $r['titre'] ) ) );
					foreach ( $r['livres'] as $pid ) {
						WP_CLI::log( '      · ' . $nu( preg_replace( '#</span>(?=<span)#', ' | ', er_rangee_carte( $pid ) ) ) );
					}
				}
			}
		}
	);
}
