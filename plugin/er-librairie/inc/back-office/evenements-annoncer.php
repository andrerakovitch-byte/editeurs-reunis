<?php
/**
 * Annoncer une rencontre, pas à pas : « C2 » (18 déc. 2026, Figma, page « Événements — propositions »). Cinq étapes,
 * l'essentiel, qui, l'entrée, le texte et l'image, vérifier et publier ; à droite, ce qui est déjà rempli. Chaque pas
 * enregistre : la rencontre est un brouillon dès qu'elle a un titre, et le billet suit (er_evt_billet_synchroniser).
 * Le même pas à pas modifie une rencontre qui vient ; l'éditeur complet reste pour le reste (vidéos, texte relu).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* Ce qui se calcule sans WordPress ------------------------------------------------------------------------------- */

/**
 * Les étapes : numéro → nom.
 *
 * @return array<int, string>
 */
function er_ann_etapes() {
	return array(
		1 => __( 'L’essentiel', 'er-librairie' ),
		2 => __( 'Qui', 'er-librairie' ),
		3 => __( 'L’entrée', 'er-librairie' ),
		4 => __( 'Le texte et l’image', 'er-librairie' ),
		5 => __( 'Vérifier et publier', 'er-librairie' ),
	);
}

/**
 * Où va-t-on après un pas : l'étape suivante, la précédente, la même (enregistrer), une étape choisie, ou 0 pour
 * publier.
 *
 * @param string $aller  suivante, precedente, brouillon, publier ou etape-N.
 * @param int    $etape  L'étape en cours.
 */
function er_ann_aller( $aller, $etape ) {
	$n = count( er_ann_etapes() );
	if ( 'publier' === $aller ) {
		return 0;
	}
	if ( 'suivante' === $aller ) {
		return min( $n, $etape + 1 );
	}
	if ( 'precedente' === $aller ) {
		return max( 1, $etape - 1 );
	}
	if ( preg_match( '/^etape-(\d)$/', (string) $aller, $m ) ) {
		return max( 1, min( $n, (int) $m[1] ) );
	}
	return $etape;
}

/**
 * Le début d'une rencontre, tel que les champs le gardent (« AAAA-MM-JJ HH:MM »), à partir du jour et de l'heure ;
 * sans jour, rien ; sans heure, minuit (l'heure ne se dit pas).
 *
 * @param string $jour  AAAA-MM-JJ.
 * @param string $heure HH:MM.
 */
function er_ann_debut( $jour, $heure ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $jour, $j ) || ! checkdate( (int) $j[2], (int) $j[3], (int) $j[1] ) ) {
		return '';
	}
	return $jour . ' ' . ( er_ann_heure( $heure ) ?: '00:00' );
}

/**
 * La fin : une heure, le même jour que le début (ou un autre jour, pour ce qui dure) ; sans heure, rien.
 *
 * @param string $jour     Le jour du début.
 * @param string $heure    L'heure de fin.
 * @param string $jour_fin Un autre jour, s'il y en a un.
 */
function er_ann_fin( $jour, $heure, $jour_fin = '' ) {
	$h = er_ann_heure( $heure );
	if ( ! $h ) {
		return '';
	}
	$debut = er_ann_debut( $jour_fin ? $jour_fin : $jour, $h );
	return '' === $debut ? '' : $debut;
}

/**
 * Une heure « HH:MM » valable, ou rien.
 *
 * @param string $heure L'heure saisie.
 */
function er_ann_heure( $heure ) {
	if ( ! preg_match( '/^(\d{1,2}):(\d{2})/', trim( (string) $heure ), $m ) || (int) $m[1] > 23 || (int) $m[2] > 59 ) {
		return '';
	}
	return sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] );
}

/**
 * Des noms, séparés par des virgules (ou des points-virgules, des retours à la ligne) : sans blancs en trop, sans
 * doublons.
 *
 * @param string $texte Les noms.
 * @return string[]
 */
function er_ann_noms( $texte ) {
	$noms = array();
	foreach ( preg_split( '/[,;\n]+/u', (string) $texte ) as $nom ) {
		$nom = trim( preg_replace( '/\s+/u', ' ', $nom ) );
		if ( '' !== $nom && ! isset( $noms[ mb_strtolower( $nom ) ] ) ) {
			$noms[ mb_strtolower( $nom ) ] = $nom;
		}
	}
	return array_values( $noms );
}

/**
 * Le texte se modifie-t-il ici ? Oui s'il n'a que des paragraphes, des intertitres, des listes, des citations ;
 * une image, une vidéo ou un bloc du site le renvoient à l'éditeur complet, pour ne rien perdre.
 *
 * @param string $contenu Le texte de la rencontre.
 */
function er_ann_texte_simple( $contenu ) {
	preg_match_all( '#<!--\s+wp:([a-z0-9-]+/)?([a-z0-9-]+)#', (string) $contenu, $m, PREG_SET_ORDER );
	foreach ( $m as $bloc ) {
		if ( '' !== $bloc[1] && 'core/' !== $bloc[1] ) {
			return false;
		}
		if ( ! in_array( $bloc[2], array( 'paragraph', 'heading', 'list', 'list-item', 'quote', 'separator', 'freeform' ), true ) ) {
			return false;
		}
	}
	return ! preg_match( '#<(img|iframe|video|audio|figure|script|form)\b#i', (string) $contenu );
}

/**
 * Le texte réduit à ce qui compte pour savoir s'il a changé : sans les paragraphes ni les retours à la ligne que
 * l'éditeur de texte ajoute ou retire de lui-même.
 *
 * @param string $html Le texte.
 */
function er_ann_normaliser( $html ) {
	$texte = preg_replace( '#</?p(\s[^>]*)?>|<br\s*/?>|&nbsp;|\x{00A0}#u', ' ', (string) $html );
	return trim( preg_replace( '/\s+/u', ' ', $texte ) );
}

/**
 * Le texte sans les marques des blocs, pour l'éditeur de texte.
 *
 * @param string $contenu Le texte.
 */
function er_ann_sans_blocs( $contenu ) {
	$texte = preg_replace( '#<!--\s+/?wp:[^>]*-->#', '', (string) $contenu );
	return trim( preg_replace( "/\n{3,}/", "\n\n", $texte ) );
}

/* Les adresses --------------------------------------------------------------------------------------------------- */

/**
 * L'adresse du pas à pas.
 *
 * @param int   $id    La rencontre (0 : une nouvelle).
 * @param int   $etape L'étape.
 * @param array $args  D'autres paramètres.
 */
function er_ann_url( $id, $etape = 1, $args = array() ) {
	$params = array( 'page' => 'er-annoncer' );
	if ( $id ) {
		$params['evenement'] = (int) $id;
	}
	$params['etape'] = (int) $etape;
	return add_query_arg( array_merge( $params, $args ), admin_url( 'admin.php' ) );
}

/* Ce qu'on sait d'une rencontre ---------------------------------------------------------------------------------- */

/**
 * Les valeurs des champs, pour le formulaire et le récapitulatif.
 *
 * @param WP_Post|null $p    La rencontre.
 * @param string       $jour Un jour proposé (le calendrier de la liste).
 * @return array<string, mixed>
 */
function er_ann_valeurs( $p, $jour = '' ) {
	$v = array(
		'titre'        => '',
		'jour'         => $jour,
		'debut'        => '',
		'fin'          => '',
		'jour_fin'     => '',
		'lieu'         => '',
		'forme'        => '',
		'langue'       => '',
		'intervenants' => array(),
		'animation'    => array(),
		'cycle'        => 0,
		'inscription'  => 'libre',
		'prix'         => '',
		'places'       => '',
		'etat'         => '',
		'chapo'        => '',
		'texte'        => '',
		'image'        => 0,
		'livres'       => '',
		'statut'       => 'nouveau',
	);
	if ( ! $p ) {
		return $v;
	}
	$id      = $p->ID;
	$debut   = er_evt_date( $id );
	$fin     = er_evt_date( $id, 'er_fin' );
	$m       = function ( $cle ) use ( $id ) {
		return (string) get_post_meta( $id, $cle, true );
	};
	$animent = er_ann_noms( $m( 'er_animation' ) );
	$tous    = wp_get_post_terms( $id, 'er_intervenant', array( 'fields' => 'names' ) );
	$tous    = is_wp_error( $tous ) ? array() : $tous;
	$cle     = function ( $nom ) {
		return mb_strtolower( trim( $nom ) );
	};
	$cycles  = wp_get_post_terms( $id, 'er_cycle', array( 'fields' => 'ids' ) );
	return array(
		'titre'        => $p->post_title,
		'jour'         => $debut ? $debut->format( 'Y-m-d' ) : $jour,
		'debut'        => $debut && '00:00' !== $debut->format( 'H:i' ) ? $debut->format( 'H:i' ) : '',
		'fin'          => $fin ? $fin->format( 'H:i' ) : '',
		'jour_fin'     => $fin && $debut && $fin->format( 'Y-m-d' ) !== $debut->format( 'Y-m-d' ) ? $fin->format( 'Y-m-d' ) : '',
		'lieu'         => er_evt_lieu( $id ),
		'forme'        => $m( 'er_forme' ),
		'langue'       => $m( 'er_langue' ),
		'intervenants' => array_values( array_filter( $tous, fn( $n ) => ! in_array( $cle( $n ), array_map( $cle, $animent ), true ) ) ),
		'animation'    => $animent,
		'cycle'        => $cycles && ! is_wp_error( $cycles ) ? (int) $cycles[0] : 0,
		'inscription'  => $m( 'er_inscription' ) ? $m( 'er_inscription' ) : 'libre',
		'prix'         => $m( 'er_prix' ),
		'places'       => $m( 'er_places' ),
		'etat'         => $m( 'er_etat' ),
		'chapo'        => $p->post_excerpt,
		'texte'        => $p->post_content,
		'image'        => (int) get_post_thumbnail_id( $id ),
		'livres'       => $m( 'er_livres' ),
		'statut'       => $p->post_status,
	);
}

/**
 * Les langues d'une rencontre.
 */
function er_ann_langues() {
	return array(
		''         => '—',
		'francais' => __( 'En français', 'er-librairie' ),
		'russe'    => __( 'En russe', 'er-librairie' ),
		'bilingue' => __( 'En français et en russe', 'er-librairie' ),
		'anglais'  => __( 'En anglais', 'er-librairie' ),
	);
}

/**
 * Les formes déjà employées, les plus fréquentes d'abord.
 *
 * @return string[]
 */
function er_ann_formes() {
	$formes = get_transient( 'er_ann_formes' );
	if ( false === $formes ) {
		global $wpdb;
		// phpcs:disable WordPress.DB -- une requête fixe, sans rien qui vienne du dehors.
		$formes = $wpdb->get_col(
			"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'er_forme' AND meta_value <> '' GROUP BY meta_value ORDER BY COUNT(*) DESC LIMIT 20"
		);
		// phpcs:enable
		set_transient( 'er_ann_formes', $formes, DAY_IN_SECONDS );
	}
	return array_unique( array_merge( array( 'Rencontre', 'Présentation', 'Conférence', 'Lecture', 'Soirée' ), (array) $formes ) );
}

/**
 * Les noms proposés dans les champs « Intervenants » et « Anime la rencontre » : les personnes déjà intervenues, puis
 * toutes les autres (er_intervenants_proposes).
 *
 * @return string[]
 */
function er_ann_noms_proposes() {
	$intervenants = array();
	$termes       = get_terms(
		array(
			'taxonomy'   => 'er_intervenant',
			'hide_empty' => true,
			'lang'       => '',
		)
	);
	foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
		$intervenants[ $t->slug ] = array( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), (int) $t->count );
	}
	$personnes = array();
	$termes    = get_terms(
		array(
			'taxonomy'   => 'auteur',
			'hide_empty' => false,
			'lang'       => '',
		)
	);
	foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
		$personnes[ $t->slug ] = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
	}
	return er_intervenants_proposes( $intervenants, $personnes );
}

/**
 * La langue des contenus nouveaux (Polylang) : celle de la rencontre, sinon la langue par défaut.
 *
 * @param int $id La rencontre.
 */
function er_ann_langue_contenu( $id ) {
	if ( $id && function_exists( 'pll_get_post_language' ) && pll_get_post_language( $id ) ) {
		return (string) pll_get_post_language( $id );
	}
	return function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '';
}

/**
 * Les intervenants : des personnes, retrouvées sous toutes leurs graphies, sinon une fiche nouvelle
 * (inc/intervenants.php). Les fiches créées et les noms qui désignent plusieurs personnes sont retenus un moment, pour
 * que la page suivante le dise.
 *
 * @param string[] $noms Les noms.
 * @return int[]
 */
function er_ann_termes( $noms ) {
	$r = er_intervenants_depuis_noms( $noms );
	if ( $r['nouvelles'] || $r['ambigus'] ) {
		set_transient(
			'er_ann_personnes_' . get_current_user_id(),
			array(
				'nouvelles' => array_map( fn( $p ) => (int) $p->term_id, $r['nouvelles'] ),
				'ambigus'   => $r['ambigus'],
			),
			10 * MINUTE_IN_SECONDS
		);
	}
	return $r['ids'];
}

/**
 * Ce que la page dit des intervenants qu'on vient d'enregistrer : les fiches de personnes créées (à relire, pour
 * qu'aucune ne double une fiche qui existait sous un autre nom), les noms écartés.
 *
 * @param int[]    $nouvelles Les personnes créées.
 * @param string[] $ambigus   Les noms qui désignent plusieurs personnes.
 */
function er_ann_avis_personnes( $nouvelles, $ambigus ) {
	$h = '';
	$liens = array();
	foreach ( $nouvelles as $id ) {
		$t = get_term( (int) $id, 'auteur' );
		if ( $t instanceof WP_Term ) {
			$liens[] = '<a href="' . esc_url( (string) get_edit_term_link( $t->term_id, 'auteur' ) ) . '">' . esc_html( $t->name ) . '</a>';
		}
	}
	if ( $liens ) {
		$h .= '<div class="notice notice-info is-dismissible"><p>' . esc_html( _n( 'Nouvelle fiche de personne :', 'Nouvelles fiches de personnes :', count( $liens ), 'er-librairie' ) ) . ' ' . implode( ', ', $liens ) . '. '
			. esc_html__( 'Si elle existait déjà sous un autre nom, ajoute ce nom à ses autres graphies et réunis les deux fiches.', 'er-librairie' ) . '</p></div>';
	}
	if ( $ambigus ) {
		$h .= '<div class="notice notice-warning"><p>' . esc_html(
			sprintf(
				/* translators: %s: les noms */
				_n( '« %s » désigne plusieurs personnes : choisis la bonne dans la liste.', '« %s » désignent chacun plusieurs personnes : choisis les bonnes dans la liste.', count( $ambigus ), 'er-librairie' ),
				implode( ' », « ', $ambigus )
			)
		) . '</p></div>';
	}
	return $h;
}

/* La page -------------------------------------------------------------------------------------------------------- */

/**
 * Un champ de texte, avec son étiquette.
 *
 * @param string $nom      Le nom du champ.
 * @param string $etiquette L'étiquette.
 * @param string $valeur   La valeur.
 * @param array  $attrs    D'autres attributs (type, list, placeholder…), et 'aide' : une précision après l'étiquette.
 */
function er_ann_champ( $nom, $etiquette, $valeur, $attrs = array() ) {
	$aide = $attrs['aide'] ?? '';
	unset( $attrs['aide'] );
	$attrs += array( 'type' => 'text' );
	$h      = '<p class="er-ann__champ er-ann__champ--' . esc_attr( $nom ) . '"><label for="er-ann-' . esc_attr( $nom ) . '">' . esc_html( $etiquette )
		. ( $aide ? ' <span>' . esc_html( $aide ) . '</span>' : '' ) . '</label><input id="er-ann-' . esc_attr( $nom ) . '" name="' . esc_attr( $nom ) . '" value="' . esc_attr( $valeur ) . '"';
	foreach ( $attrs as $a => $val ) {
		$h .= ' ' . esc_attr( $a ) . ( true === $val ? '' : '="' . esc_attr( $val ) . '"' );
	}
	return $h . '></p>';
}

/**
 * Un bouton qui enregistre et mène ailleurs.
 *
 * @param string $aller  Où.
 * @param string $texte  Le texte.
 * @param string $classe La classe.
 */
function er_ann_bouton( $aller, $texte, $classe = 'button' ) {
	return '<button type="submit" name="aller" value="' . esc_attr( $aller ) . '" class="' . esc_attr( $classe ) . '">' . esc_html( $texte ) . '</button>';
}

/**
 * Le jour et l'heure, en mots.
 *
 * @param array $v Les valeurs.
 */
function er_ann_quand( $v ) {
	$debut = er_ann_debut( $v['jour'], $v['debut'] );
	if ( '' === $debut ) {
		return '';
	}
	$fin = er_ann_fin( $v['jour'], $v['fin'], $v['jour_fin'] );
	$d   = new DateTimeImmutable( $debut, er_evt_fuseau() );
	return er_bo_evt_horaire( $d, $fin ? new DateTimeImmutable( $fin, er_evt_fuseau() ) : null, new DateTimeImmutable( '2000-01-01', er_evt_fuseau() ) );
}

/**
 * Ce qui est rempli, étape par étape : [ étape => [ [ nom, valeur ] ] ].
 *
 * @param array $v Les valeurs.
 */
function er_ann_rempli( $v ) {
	$langues = er_ann_langues();
	$cycle   = $v['cycle'] ? get_term( $v['cycle'], 'er_cycle' ) : null;
	$entree  = er_bo_evt_entree( $v['inscription'], $v['prix'] );
	if ( $entree && in_array( $v['inscription'], array( 'gratuite', 'billetterie' ), true ) && (int) $v['places'] > 0 ) {
		/* translators: %d: le nombre de places */
		$entree .= ' · ' . sprintf( __( '%d places', 'er-librairie' ), (int) $v['places'] );
	}
	$etats = array(
		'complet' => __( 'Complète', 'er-librairie' ),
		'annule'  => __( 'Annulée', 'er-librairie' ),
	);
	return array(
		1 => array_filter(
			array(
				array( __( 'Titre', 'er-librairie' ), $v['titre'] ),
				array( __( 'Quand', 'er-librairie' ), er_ann_quand( $v ) ),
				array( __( 'Où', 'er-librairie' ), $v['lieu'] ? $v['lieu'] : ( $v['titre'] ? __( 'Au centre', 'er-librairie' ) : '' ) ),
				array( __( 'Forme, langue', 'er-librairie' ), implode( ' · ', array_filter( array( $v['forme'], $v['langue'] ? mb_strtolower( $langues[ $v['langue'] ] ?? '' ) : '' ) ) ) ),
			),
			fn( $l ) => '' !== $l[1]
		),
		2 => array_filter(
			array(
				array( __( 'Qui', 'er-librairie' ), implode( ', ', $v['intervenants'] ) ),
				array( __( 'Anime la rencontre', 'er-librairie' ), implode( ', ', $v['animation'] ) ),
				array( __( 'Cycle', 'er-librairie' ), $cycle && ! is_wp_error( $cycle ) ? $cycle->name : '' ),
			),
			fn( $l ) => '' !== $l[1]
		),
		3 => array_filter(
			array(
				array( __( 'Entrée', 'er-librairie' ), $entree ),
				array( __( 'État', 'er-librairie' ), $etats[ $v['etat'] ] ?? '' ),
			),
			fn( $l ) => '' !== $l[1]
		),
		4 => array_filter(
			array(
				array( __( 'Chapô', 'er-librairie' ), wp_trim_words( $v['chapo'], 24 ) ),
				array( __( 'Le texte', 'er-librairie' ), $v['texte'] ? wp_trim_words( wp_strip_all_tags( $v['texte'] ), 24 ) : '' ),
				array( __( 'Image', 'er-librairie' ), $v['image'] ? __( 'Choisie', 'er-librairie' ) : '' ),
				array( __( 'Livres liés', 'er-librairie' ), $v['livres'] ),
			),
			fn( $l ) => '' !== $l[1]
		),
	);
}

/**
 * Les champs d'une étape.
 *
 * @param int          $etape L'étape.
 * @param array        $v     Les valeurs.
 * @param WP_Post|null $p     La rencontre.
 */
function er_ann_champs( $etape, $v, $p ) {
	$h = '';
	switch ( $etape ) {
		case 1:
			$h .= er_ann_champ( 'titre', __( 'Titre', 'er-librairie' ), $v['titre'], array( 'required' => true, 'class' => 'er-ann__titre', 'autocomplete' => 'off' ) );
			$h .= '<div class="er-ann__rangee">' . er_ann_champ( 'jour', __( 'Date', 'er-librairie' ), $v['jour'], array( 'type' => 'date' ) )
				. er_ann_champ( 'debut', __( 'Début', 'er-librairie' ), $v['debut'], array( 'type' => 'time', 'step' => 300 ) )
				. er_ann_champ( 'fin', __( 'Fin', 'er-librairie' ), $v['fin'], array( 'type' => 'time', 'step' => 300, 'aide' => __( 'facultatif', 'er-librairie' ) ) );
			if ( $v['jour_fin'] ) {
				$h .= er_ann_champ( 'jour_fin', __( 'Dernier jour', 'er-librairie' ), $v['jour_fin'], array( 'type' => 'date' ) );
			}
			$h       .= '</div>';
			$ailleurs = '' !== $v['lieu'];
			$h       .= '<fieldset class="er-ann__groupe"><legend>' . esc_html__( 'Où', 'er-librairie' ) . '</legend>'
				. '<label class="er-ann__choix-simple"><input type="radio" name="ou" value="centre"' . checked( ! $ailleurs, true, false ) . '> <span>' . esc_html__( 'Au centre', 'er-librairie' ) . '<small>' . esc_html( ER_ADRESSE ) . '</small></span></label>'
				. '<label class="er-ann__choix-simple"><input type="radio" name="ou" value="ailleurs"' . checked( $ailleurs, true, false ) . '> <span>' . esc_html__( 'Ailleurs', 'er-librairie' ) . '</span></label>'
				. '<p class="er-ann__champ er-ann__champ--lieu" data-er-si="ou=ailleurs"><label class="screen-reader-text" for="er-ann-lieu">' . esc_html__( 'Le lieu', 'er-librairie' ) . '</label>'
				. '<input id="er-ann-lieu" name="lieu" value="' . esc_attr( $v['lieu'] ) . '" placeholder="' . esc_attr__( 'Le lieu, l’adresse', 'er-librairie' ) . '"></p></fieldset>';
			$h       .= '<div class="er-ann__rangee">' . er_ann_champ( 'forme', __( 'Forme', 'er-librairie' ), $v['forme'], array( 'list' => 'er-ann-formes', 'autocomplete' => 'off' ) );
			$h       .= '<datalist id="er-ann-formes">';
			foreach ( er_ann_formes() as $f ) {
				$h .= '<option value="' . esc_attr( $f ) . '"></option>';
			}
			$h .= '</datalist><p class="er-ann__champ"><label for="er-ann-langue">' . esc_html__( 'Langue', 'er-librairie' ) . '</label><select id="er-ann-langue" name="langue">';
			foreach ( er_ann_langues() as $cle => $nom ) {
				$h .= '<option value="' . esc_attr( $cle ) . '"' . selected( $v['langue'], $cle, false ) . '>' . esc_html( $nom ) . '</option>';
			}
			$h .= '</select></p></div>';
			break;

		case 2:
			$h .= '<datalist id="er-ann-intervenants">';
			foreach ( er_ann_noms_proposes() as $n ) {
				$h .= '<option value="' . esc_attr( $n ) . '"></option>';
			}
			$h .= '</datalist>';
			$h .= er_ann_champ( 'intervenants', __( 'Intervenants', 'er-librairie' ), implode( ', ', $v['intervenants'] ), array( 'list' => 'er-ann-intervenants', 'data-er-jetons' => true, 'autocomplete' => 'off', 'aide' => __( 'un nom nouveau reçoit sa fiche de personne', 'er-librairie' ) ) );
			$h .= er_ann_champ( 'animation', __( 'Anime la rencontre', 'er-librairie' ), implode( ', ', $v['animation'] ), array( 'list' => 'er-ann-intervenants', 'data-er-jetons' => true, 'autocomplete' => 'off', 'aide' => __( 'facultatif', 'er-librairie' ) ) );
			$cycles = get_terms(
				array(
					'taxonomy'   => 'er_cycle',
					'hide_empty' => false,
					'orderby'    => 'count',
					'order'      => 'DESC',
					'lang'       => er_ann_langue_contenu( $p ? $p->ID : 0 ),
				)
			);
			$h     .= '<p class="er-ann__champ"><label for="er-ann-cycle">' . esc_html__( 'Cycle', 'er-librairie' ) . ' <span>' . esc_html__( 'facultatif', 'er-librairie' ) . '</span></label><select id="er-ann-cycle" name="cycle"><option value="0">—</option>';
			foreach ( is_wp_error( $cycles ) ? array() : $cycles as $c ) {
				$h .= '<option value="' . (int) $c->term_id . '"' . selected( $v['cycle'], $c->term_id, false ) . er_bo_evt_lang( $c->name ) . '>' . esc_html( $c->name ) . '</option>';
			}
			$h .= '</select></p>';
			break;

		case 3:
			$choix = array(
				'libre'       => __( 'Entrée libre', 'er-librairie' ),
				'gratuite'    => __( 'Gratuite, sur inscription', 'er-librairie' ),
				'billetterie' => __( 'Billetterie', 'er-librairie' ),
			);
			$h    .= '<fieldset class="er-ann__cartes"><legend class="screen-reader-text">' . esc_html__( 'L’entrée', 'er-librairie' ) . '</legend>';
			foreach ( $choix as $cle => $nom ) {
				$h .= '<label class="er-ann__carte"><input type="radio" name="inscription" value="' . esc_attr( $cle ) . '"' . checked( $v['inscription'], $cle, false ) . '> <span>' . esc_html( $nom ) . '</span></label>';
			}
			$h     .= '</fieldset><div class="er-ann__rangee">';
			$h     .= '<div data-er-si="inscription=billetterie">' . er_ann_champ( 'prix', __( 'Prix de l’entrée', 'er-librairie' ), $v['prix'], array( 'type' => 'number', 'min' => 0, 'step' => '0.5', 'inputmode' => 'decimal', 'aide' => '€' ) ) . '</div>';
			$h     .= '<div data-er-si="inscription=gratuite inscription=billetterie">' . er_ann_champ( 'places', __( 'Places', 'er-librairie' ), $v['places'], array( 'type' => 'number', 'min' => 0, 'step' => 1, 'placeholder' => __( 'sans limite', 'er-librairie' ) ) ) . '</div>';
			$billet = $p ? er_evt_billet( $p->ID ) : null;
			if ( $billet && (int) $billet->get_total_sales() > 0 ) {
				$h .= '<p class="er-ann__deja">' . esc_html( er_bo_evt_places( (int) $billet->get_total_sales(), 0 ) ) . '</p>';
			}
			$h .= '</div>';
			if ( $p && 'publish' === $p->post_status ) {
				$etats = array(
					''        => __( 'Prévue', 'er-librairie' ),
					'complet' => __( 'Complète', 'er-librairie' ),
					'annule'  => __( 'Annulée', 'er-librairie' ),
				);
				$h    .= '<fieldset class="er-ann__groupe er-ann__groupe--ligne"><legend>' . esc_html__( 'État', 'er-librairie' ) . '</legend>';
				foreach ( $etats as $cle => $nom ) {
					$h .= '<label class="er-ann__choix-simple"><input type="radio" name="etat" value="' . esc_attr( $cle ) . '"' . checked( $v['etat'], $cle, false ) . '> <span>' . esc_html( $nom ) . '</span></label>';
				}
				$h .= '</fieldset>';
			}
			break;

		case 4:
			$h .= '<p class="er-ann__champ"><label for="er-ann-chapo">' . esc_html__( 'Chapô', 'er-librairie' ) . '</label><textarea id="er-ann-chapo" name="chapo" rows="3">' . esc_textarea( $v['chapo'] ) . '</textarea></p>';
			$h .= '<div class="er-ann__champ er-ann__champ--texte"><p class="er-ann__etiquette">' . esc_html__( 'Le texte', 'er-librairie' ) . '</p>';
			if ( er_ann_texte_simple( $v['texte'] ) ) {
				$texte = er_ann_sans_blocs( $v['texte'] );
				ob_start();
				wp_editor(
					$texte,
					'er-ann-texte',
					array(
						'textarea_name' => 'texte',
						'textarea_rows' => 14,
						'media_buttons' => false,
						'quicktags'     => false,
						'teeny'         => false,
						'tinymce'       => array(
							'toolbar1'      => 'formatselect,bold,italic,link,blockquote,bullist,numlist,undo,redo',
							'toolbar2'      => '',
							'block_formats' => __( 'Paragraphe', 'er-librairie' ) . '=p;' . __( 'Intertitre', 'er-librairie' ) . '=h3',
						),
					)
				);
				$h .= ob_get_clean() . '<input type="hidden" name="texte_empreinte" value="' . esc_attr( md5( er_ann_normaliser( $texte ) ) ) . '">';
			} else {
				$h .= '<div class="er-ann__texte-lu">' . wp_kses_post( wp_trim_words( wp_strip_all_tags( $v['texte'] ), 60 ) ) . '</div>'
					. '<p><a class="button" href="' . esc_url( (string) get_edit_post_link( $p->ID, 'url' ) ) . '">' . esc_html__( 'Modifier le texte dans l’éditeur complet', 'er-librairie' ) . '</a></p>';
			}
			$h    .= '</div>';
			$image = $v['image'] ? wp_get_attachment_image( $v['image'], 'medium', false, array( 'alt' => '' ) ) : '';
			$h    .= '<div class="er-ann__champ er-ann__image" data-er-image><p class="er-ann__etiquette">' . esc_html__( 'Image', 'er-librairie' ) . '</p>'
				. '<input type="hidden" name="image" value="' . (int) $v['image'] . '">'
				. '<div class="er-ann__image-vue" data-er-image-vue>' . $image . '</div>'
				. '<p class="er-ann__image-boutons"><button type="button" class="button" data-er-image-choisir>' . esc_html( $image ? __( 'Changer d’image', 'er-librairie' ) : __( 'Choisir une image', 'er-librairie' ) ) . '</button>'
				. '<button type="button" class="button-link" data-er-image-retirer' . ( $image ? '' : ' hidden' ) . '>' . esc_html__( 'Retirer', 'er-librairie' ) . '</button></p></div>';
			$h    .= er_ann_champ( 'livres', __( 'Livres liés', 'er-librairie' ), $v['livres'], array( 'placeholder' => __( 'Références ou identifiants, séparés par des virgules', 'er-librairie' ) ) );
			break;

		case 5:
			$rempli = er_ann_rempli( $v );
			foreach ( er_ann_etapes() as $n => $nom ) {
				if ( 5 === $n ) {
					continue;
				}
				$h .= '<section class="er-ann__verif"><div class="er-ann__verif-tete"><h3>' . esc_html( $nom ) . '</h3>' . er_ann_bouton( 'etape-' . $n, __( 'Modifier', 'er-librairie' ), 'button-link' ) . '</div>';
				if ( $rempli[ $n ] ) {
					$h .= '<dl>';
					foreach ( $rempli[ $n ] as list( $cle, $val ) ) {
						$h .= '<dt>' . esc_html( $cle ) . '</dt><dd' . er_bo_evt_lang( $val ) . '>' . esc_html( $val ) . '</dd>';
					}
					$h .= '</dl>';
				} else {
					$h .= '<p class="er-ann__vide">—</p>';
				}
				$h .= '</section>';
			}
			break;
	}
	return $h;
}

/**
 * La page « Annoncer une rencontre ».
 */
function er_ann_page() {
	// phpcs:disable WordPress.Security.NonceVerification -- la page, en lecture.
	$id    = isset( $_GET['evenement'] ) ? absint( $_GET['evenement'] ) : 0;
	$etape = isset( $_GET['etape'] ) ? max( 1, min( 5, absint( $_GET['etape'] ) ) ) : 1;
	$jour  = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';
	$p     = $id ? get_post( $id ) : null;
	if ( $id && ( ! $p || ER_EVT !== $p->post_type || ! current_user_can( 'edit_post', $id ) ) ) {
		wp_die( esc_html__( 'Cette rencontre ne se modifie pas d’ici.', 'er-librairie' ) );
	}
	if ( ! $p ) {
		$etape = 1;
	}
	$v       = er_ann_valeurs( $p, preg_match( '/^\d{4}-\d{2}-\d{2}$/', $jour ) ? $jour : '' );
	$publiee = $p && 'publish' === $p->post_status;
	$etapes  = er_ann_etapes();

	echo '<div class="wrap er-ann"><div class="er-ann__tete"><h1>' . esc_html( $publiee ? __( 'Modifier la rencontre', 'er-librairie' ) : __( 'Annoncer une rencontre', 'er-librairie' ) ) . '</h1><p class="er-ann__statut">';
	if ( $p && ! $publiee ) {
		$modifie = get_post_timestamp( $p, 'modified' );
		$jour_m  = wp_date( 'Y-m-d', $modifie, er_evt_fuseau() ) === wp_date( 'Y-m-d', null, er_evt_fuseau() );
		/* translators: %s: l'heure (« 20 h 12 ») ou le jour (« 12 décembre ») */
		echo esc_html( sprintf( $jour_m ? __( 'Brouillon enregistré à %s', 'er-librairie' ) : __( 'Brouillon enregistré le %s', 'er-librairie' ), $jour_m ? er_tableau_heure( ( new DateTimeImmutable( '@' . $modifie ) )->setTimezone( er_evt_fuseau() ) ) : wp_date( 'j F', $modifie, er_evt_fuseau() ) ) );
	}
	if ( $p ) {
		echo '<a href="' . esc_url( (string) get_edit_post_link( $p->ID, 'url' ) ) . '">' . esc_html__( 'L’éditeur complet', 'er-librairie' ) . '</a>';
	}
	echo '</p></div>';

	$erreurs = array(
		'titre' => __( 'Il manque le titre.', 'er-librairie' ),
		'prix'  => __( 'Il manque le prix de l’entrée.', 'er-librairie' ),
	);
	$erreur  = isset( $_GET['erreur'] ) ? sanitize_key( wp_unslash( $_GET['erreur'] ) ) : '';
	if ( isset( $erreurs[ $erreur ] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $erreurs[ $erreur ] ) . '</p></div>';
	}
	if ( ! empty( $_GET['double'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Rencontre dupliquée.', 'er-librairie' ) . '</p></div>';
	}
	$avis = get_transient( 'er_ann_personnes_' . get_current_user_id() );
	if ( is_array( $avis ) ) {
		delete_transient( 'er_ann_personnes_' . get_current_user_id() );
		echo er_ann_avis_personnes( (array) ( $avis['nouvelles'] ?? array() ), (array) ( $avis['ambigus'] ?? array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans er_ann_avis_personnes.
	}
	// phpcs:enable

	echo '<form class="er-ann__formulaire" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	// Entrée, dans un champ : la suite (au dernier pas, enregistrer), pas le premier bouton venu.
	echo '<button type="submit" name="aller" value="' . esc_attr( 5 === $etape ? 'brouillon' : 'suivante' ) . '" class="er-ann__defaut" tabindex="-1" aria-hidden="true">' . esc_html__( 'Continuer', 'er-librairie' ) . '</button>';
	echo '<input type="hidden" name="action" value="er_annoncer"><input type="hidden" name="evenement" value="' . (int) $id . '"><input type="hidden" name="etape" value="' . (int) $etape . '">';
	wp_nonce_field( 'er_annoncer', 'er_annoncer_jeton' );

	echo '<ol class="er-ann__etapes">';
	foreach ( $etapes as $n => $nom ) {
		$etat = $n === $etape ? 'est-ici' : ( $n < $etape ? 'est-fait' : '' );
		$rond = $n < $etape ? '<svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="M2.5 6.2 L5 8.6 L9.6 3.6" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>' : (string) $n;
		$quel = $n < $etape ? '' : ' data-chiffre="' . (int) $n . '"'; // Pour centrer chaque chiffre à l'œil (evenements.css).
		echo '<li class="' . esc_attr( $etat ) . '"' . ( $n === $etape ? ' aria-current="step"' : '' ) . '>';
		if ( $p && $n !== $etape ) {
			echo '<button type="submit" name="aller" value="etape-' . (int) $n . '"><span class="er-ann__rond"' . $quel . '>' . $rond . '</span><span class="er-ann__nom">' . esc_html( $nom ) . '</span></button>'; // phpcs:ignore WordPress.Security.EscapeOutput -- un SVG fixe ou un chiffre, un attribut fait d'un entier.
		} else {
			echo '<span><span class="er-ann__rond"' . $quel . '>' . $rond . '</span><span class="er-ann__nom">' . esc_html( $nom ) . '</span></span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- un SVG fixe ou un chiffre, un attribut fait d'un entier.
		}
		echo '</li>';
	}
	echo '</ol>';

	$questions = array(
		1 => __( 'Quoi, quand, où ?', 'er-librairie' ),
		2 => __( 'Qui parle ?', 'er-librairie' ),
		3 => __( 'Comment entre-t-on ?', 'er-librairie' ),
		4 => __( 'Le texte et l’image', 'er-librairie' ),
		5 => __( 'Tout est-il juste ?', 'er-librairie' ),
	);
	echo '<div class="er-ann__corps"><div class="er-ann__principal"><h2>' . esc_html( $questions[ $etape ] ) . '</h2>';
	echo er_ann_champs( $etape, $v, $p ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.

	echo '<div class="er-ann__boutons"><div>';
	if ( $etape > 1 ) {
		echo er_ann_bouton( 'precedente', '‹ ' . $etapes[ $etape - 1 ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
	}
	echo '</div><div>';
	echo er_ann_bouton( 'brouillon', $publiee ? __( 'Enregistrer', 'er-librairie' ) : __( 'Enregistrer le brouillon', 'er-librairie' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
	if ( $etape < 5 ) {
		/* translators: %s: l'étape suivante */
		echo er_ann_bouton( 'suivante', sprintf( __( 'Continuer : %s', 'er-librairie' ), mb_strtolower( $etapes[ $etape + 1 ], 'UTF-8' ) ) . ' →', 'button button-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
	} elseif ( ! $publiee ) {
		echo er_ann_bouton( 'publier', current_user_can( 'publish_posts' ) ? __( 'Publier', 'er-librairie' ) : __( 'Proposer à la relecture', 'er-librairie' ), 'button button-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
	}
	echo '</div></div></div>';

	echo '<aside class="er-ann__cote">';
	if ( 5 === $etape ) {
		echo er_ann_apercu( $v ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
	} else {
		$rempli = er_ann_rempli( $v );
		$lignes = '';
		foreach ( $rempli as $n => $champs ) {
			if ( $n === $etape ) {
				continue;
			}
			foreach ( $champs as list( $cle, $val ) ) {
				$lignes .= '<dt>' . esc_html( $cle ) . '</dt><dd' . er_bo_evt_lang( $val ) . '>' . esc_html( $val ) . '</dd>';
			}
		}
		if ( $lignes ) {
			echo '<div class="er-ann__rempli"><p class="er-ann__cote-titre">' . esc_html__( 'Déjà rempli', 'er-librairie' ) . '</p><dl>' . $lignes . '</dl></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- échappé plus haut.
		}
	}
	echo '</aside></div></form></div>';
}

/**
 * La rencontre telle qu'elle paraîtra dans la liste du site : la date, le titre, la forme et l'entrée.
 *
 * @param array $v Les valeurs.
 */
function er_ann_apercu( $v ) {
	$quand = er_ann_quand( $v );
	$image = $v['image'] ? wp_get_attachment_image( $v['image'], 'medium', false, array( 'alt' => '' ) ) : '';
	$bas   = implode( ' · ', array_filter( array( $v['forme'], er_bo_evt_entree( $v['inscription'], $v['prix'] ) ) ) );
	return '<div class="er-ann__apercu"><p class="er-ann__cote-titre">' . esc_html__( 'Aperçu', 'er-librairie' ) . '</p><div class="er-ann__apercu-carte">' . $image
		. '<p class="er-ann__apercu-quand">' . esc_html( $quand ? $quand : __( 'Date à venir', 'er-librairie' ) ) . '</p>'
		. '<p class="er-ann__apercu-titre"' . er_bo_evt_lang( $v['titre'] ) . '>' . esc_html( $v['titre'] ) . '</p>'
		. ( $bas ? '<p class="er-ann__apercu-bas">' . esc_html( $bas ) . '</p>' : '' ) . '</div></div>';
}

/* L'enregistrement ----------------------------------------------------------------------------------------------- */

add_action(
	'admin_post_er_annoncer',
	function () {
		check_admin_referer( 'er_annoncer', 'er_annoncer_jeton' );
		$id    = isset( $_POST['evenement'] ) ? absint( $_POST['evenement'] ) : 0;
		$etape = isset( $_POST['etape'] ) ? max( 1, min( 5, absint( $_POST['etape'] ) ) ) : 1;
		$aller = isset( $_POST['aller'] ) ? sanitize_key( wp_unslash( $_POST['aller'] ) ) : 'brouillon';
		if ( ! current_user_can( 'edit_posts' ) || ( $id && ( ER_EVT !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) ) ) {
			wp_die( esc_html__( 'Cette rencontre ne se modifie pas d’ici.', 'er-librairie' ) );
		}
		$champ = function ( $nom ) {
			return isset( $_POST[ $nom ] ) ? wp_unslash( $_POST[ $nom ] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification -- nettoyé à l'usage, jeton vérifié plus haut.
		};

		$titre = null !== $champ( 'titre' ) ? sanitize_text_field( $champ( 'titre' ) ) : null;
		if ( 1 === $etape && '' === (string) $titre ) {
			wp_safe_redirect( er_ann_url( $id, 1, array( 'erreur' => 'titre' ) ) );
			exit;
		}
		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'   => ER_EVT,
					'post_status' => 'draft',
					'post_title'  => $titre,
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				wp_die( esc_html( $id->get_error_message() ) );
			}
			if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
				pll_set_post_language( $id, pll_default_language() );
			}
		}

		$article = array( 'ID' => $id );
		$erreur  = '';
		switch ( $etape ) {
			case 1:
				$article['post_title'] = $titre;
				$jour                  = sanitize_text_field( (string) $champ( 'jour' ) );
				update_post_meta( $id, 'er_debut', er_ann_debut( $jour, sanitize_text_field( (string) $champ( 'debut' ) ) ) );
				update_post_meta( $id, 'er_fin', er_ann_fin( $jour, sanitize_text_field( (string) $champ( 'fin' ) ), sanitize_text_field( (string) $champ( 'jour_fin' ) ) ) );
				update_post_meta( $id, 'er_lieu', 'ailleurs' === $champ( 'ou' ) ? sanitize_text_field( (string) $champ( 'lieu' ) ) : '' );
				update_post_meta( $id, 'er_forme', sanitize_text_field( (string) $champ( 'forme' ) ) );
				$langue = sanitize_key( (string) $champ( 'langue' ) );
				update_post_meta( $id, 'er_langue', isset( er_ann_langues()[ $langue ] ) ? $langue : '' );
				delete_transient( 'er_ann_formes' );
				break;
			case 2:
				$intervenants = er_ann_noms( sanitize_text_field( (string) $champ( 'intervenants' ) ) );
				$animation    = er_ann_noms( sanitize_text_field( (string) $champ( 'animation' ) ) );
				wp_set_post_terms( $id, er_ann_termes( array_merge( $intervenants, $animation ) ), 'er_intervenant' );
				update_post_meta( $id, 'er_animation', implode( ', ', $animation ) );
				$cycle = absint( $champ( 'cycle' ) );
				wp_set_post_terms( $id, $cycle ? array( $cycle ) : array(), 'er_cycle' );
				break;
			case 3:
				$inscription = sanitize_key( (string) $champ( 'inscription' ) );
				$inscription = in_array( $inscription, array( 'libre', 'gratuite', 'billetterie' ), true ) ? $inscription : 'libre';
				$prix        = trim( (string) $champ( 'prix' ) );
				$prix        = '' === $prix ? '' : (string) ( function_exists( 'wc_format_decimal' ) ? wc_format_decimal( str_replace( ',', '.', $prix ) ) : (float) str_replace( ',', '.', $prix ) );
				$places      = trim( (string) $champ( 'places' ) );
				update_post_meta( $id, 'er_inscription', $inscription );
				update_post_meta( $id, 'er_prix', 'billetterie' === $inscription ? $prix : '' );
				update_post_meta( $id, 'er_places', 'libre' === $inscription || '' === $places ? '' : (string) absint( $places ) );
				if ( null !== $champ( 'etat' ) ) {
					$etat = sanitize_key( (string) $champ( 'etat' ) );
					update_post_meta( $id, 'er_etat', in_array( $etat, array( 'complet', 'annule' ), true ) ? $etat : '' );
				}
				if ( 'billetterie' === $inscription && '' === $prix && 'precedente' !== $aller ) {
					$erreur = 'prix';
				}
				break;
			case 4:
				$article['post_excerpt'] = sanitize_textarea_field( (string) $champ( 'chapo' ) );
				if ( null !== $champ( 'texte' ) ) {
					$texte = (string) $champ( 'texte' );
					if ( md5( er_ann_normaliser( $texte ) ) !== (string) $champ( 'texte_empreinte' ) ) {
						$article['post_content'] = wp_kses_post( $texte );
					}
				}
				$image = absint( $champ( 'image' ) );
				if ( $image && wp_attachment_is_image( $image ) ) {
					set_post_thumbnail( $id, $image );
				} else {
					delete_post_thumbnail( $id );
				}
				update_post_meta( $id, 'er_livres', sanitize_text_field( (string) $champ( 'livres' ) ) );
				break;
		}

		$cible = $erreur ? $etape : er_ann_aller( $aller, $etape );
		if ( 0 === $cible ) {
			$article['post_status'] = current_user_can( 'publish_posts' ) ? 'publish' : 'pending';
		}
		wp_update_post( $article );
		er_evt_billet_synchroniser( $id );
		delete_transient( 'er_evt_annees' );

		if ( 0 === $cible ) {
			wp_safe_redirect( 'publish' === get_post_status( $id ) ? er_bo_evt_url( array( 'publiee' => $id ) ) : er_bo_evt_url() );
			exit;
		}
		$args = array();
		if ( $erreur ) {
			$args['erreur'] = $erreur;
		}
		wp_safe_redirect( er_ann_url( $id, $cible, $args ) );
		exit;
	}
);

/* La place dans le menu ------------------------------------------------------------------------------------------ */

add_action(
	'admin_menu',
	function () {
		$GLOBALS['er_bo_evt_ecrans'][] = add_submenu_page( 'edit.php?post_type=' . ER_EVT, __( 'Annoncer une rencontre', 'er-librairie' ), __( 'Ajouter un événement', 'er-librairie' ), 'edit_posts', 'er-annoncer', 'er_ann_page' );
	},
	21
);
// « Ajouter » (WordPress) mène au pas à pas ; l'éditeur complet reste à ?classique=1.
add_action(
	'load-post-new.php',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification -- une redirection, en lecture.
		if ( isset( $_GET['post_type'] ) && ER_EVT === $_GET['post_type'] && empty( $_GET['classique'] ) ) {
			wp_safe_redirect( er_ann_url( 0, 1 ) );
			exit;
		}
	}
);
