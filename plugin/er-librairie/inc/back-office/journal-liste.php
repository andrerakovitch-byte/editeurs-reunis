<?php
/**
 * Le journal au back-office : la liste et le chemin de fer (20 déc. 2026 ; Figma, page « Le journal — la rédaction »,
 * écrans J1 et J2). Une seule page, « Articles », qui remplace la liste de WordPress (gardée derrière ?classique=1).
 *
 * - En haut, une ligne : les onglets par état (Tout, Idées, En cours, À relire, Programmés, Publiés), puis « Liste »,
 *   « Chemin de fer » et « Écrire un article ».
 * - La liste (J1) : les articles par état, un par groupe de traductions (« FR · RU ») ; à côté, celui qu'on a choisi,
 *   avec ce qui manque avant de le publier (le chapô, le genre, le crédit de la photo, la version russe…).
 * - Le chemin de fer (J2) : à gauche, ce qui n'a pas de date ; à droite, quatre semaines, les jours de parution
 *   (er_journal_jours, le mardi et le vendredi par défaut) et ceux où quelque chose est prévu. On glisse un article sur
 *   un jour : un brouillon y prend une date prévue (er_prevu), un article programmé y change de jour (l'heure reste).
 *   Le « + » d'un jour vide écrit un article prévu ce jour-là.
 *
 * Les états : une idée est un brouillon marqué er_idee (« Noter une idée ») ; « Écrire » en fait un article en cours.
 * À relire, c'est « En attente de relecture » (ce que propose un bénévole) ; programmé et publié, ceux de WordPress.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* Ce qui se calcule sans WordPress ------------------------------------------------------------------------------- */

/**
 * Les états d'un article : le mot (dans la liste), l'onglet, le titre de son groupe, sa couleur.
 *
 * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
 */
function er_jnl_etats() {
	return array(
		'relire' => array( __( 'à relire', 'er-librairie' ), __( 'À relire', 'er-librairie' ), __( 'à relire', 'er-librairie' ), '#A9564D' ),
		'cours'  => array( __( 'en cours', 'er-librairie' ), __( 'En cours', 'er-librairie' ), __( 'en cours', 'er-librairie' ), '#B07A1E' ),
		'prog'   => array( __( 'programmé', 'er-librairie' ), __( 'Programmés', 'er-librairie' ), __( 'programmés', 'er-librairie' ), '#3F6E98' ),
		'idee'   => array( __( 'idée', 'er-librairie' ), __( 'Idées', 'er-librairie' ), __( 'idées', 'er-librairie' ), '#8C8C87' ),
		'publie' => array( __( 'publié', 'er-librairie' ), __( 'Publiés', 'er-librairie' ), __( 'publiés récemment', 'er-librairie' ), '#3F7E5C' ),
	);
}

/**
 * L'état d'un article, d'après son statut dans WordPress.
 *
 * @param string $statut draft, pending, future, publish…
 * @param bool   $idee   Marqué comme idée.
 * @return string idee, cours, relire, prog, publie ou '' (corbeille, brouillon automatique).
 */
function er_jnl_etat( $statut, $idee = false ) {
	switch ( $statut ) {
		case 'publish':
		case 'private':
			return 'publie';
		case 'future':
			return 'prog';
		case 'pending':
			return 'relire';
		case 'draft':
			return $idee ? 'idee' : 'cours';
	}
	return '';
}

/**
 * Les jours de la semaine, du lundi (1) au dimanche (7) : en entier, en court.
 *
 * @param bool $court « mar. » plutôt que « mardi ».
 * @return string[]
 */
function er_jnl_jours( $court = false ) {
	return $court
		? array( 1 => __( 'lun.', 'er-librairie' ), __( 'mar.', 'er-librairie' ), __( 'mer.', 'er-librairie' ), __( 'jeu.', 'er-librairie' ), __( 'ven.', 'er-librairie' ), __( 'sam.', 'er-librairie' ), __( 'dim.', 'er-librairie' ) )
		: array( 1 => __( 'lundi', 'er-librairie' ), __( 'mardi', 'er-librairie' ), __( 'mercredi', 'er-librairie' ), __( 'jeudi', 'er-librairie' ), __( 'vendredi', 'er-librairie' ), __( 'samedi', 'er-librairie' ), __( 'dimanche', 'er-librairie' ) );
}

/**
 * Les mois, de janvier (1) à décembre : en entier, en court.
 *
 * @param bool $court « déc. » plutôt que « décembre ».
 * @return string[]
 */
function er_jnl_mois( $court = false ) {
	return $court
		? array( 1 => __( 'janv.', 'er-librairie' ), __( 'févr.', 'er-librairie' ), __( 'mars', 'er-librairie' ), __( 'avr.', 'er-librairie' ), __( 'mai', 'er-librairie' ), __( 'juin', 'er-librairie' ), __( 'juil.', 'er-librairie' ), __( 'août', 'er-librairie' ), __( 'sept.', 'er-librairie' ), __( 'oct.', 'er-librairie' ), __( 'nov.', 'er-librairie' ), __( 'déc.', 'er-librairie' ) )
		: array( 1 => __( 'janvier', 'er-librairie' ), __( 'février', 'er-librairie' ), __( 'mars', 'er-librairie' ), __( 'avril', 'er-librairie' ), __( 'mai', 'er-librairie' ), __( 'juin', 'er-librairie' ), __( 'juillet', 'er-librairie' ), __( 'août', 'er-librairie' ), __( 'septembre', 'er-librairie' ), __( 'octobre', 'er-librairie' ), __( 'novembre', 'er-librairie' ), __( 'décembre', 'er-librairie' ) );
}

/**
 * Le quantième : « 1er », « 22 ».
 *
 * @param DateTimeInterface $d Le jour.
 */
function er_jnl_quantieme( $d ) {
	$j = (int) $d->format( 'j' );
	return 1 === $j ? __( '1er', 'er-librairie' ) : (string) $j;
}

/**
 * L'heure, à la française : « 9 h », « 18 h 30 ».
 *
 * @param DateTimeInterface $d Le moment.
 */
function er_jnl_heure( $d ) {
	$m = $d->format( 'i' );
	return $d->format( 'G' ) . "\u{00A0}h" . ( '00' === $m ? '' : "\u{00A0}" . $m );
}

/**
 * Un jour dans le chemin de fer : « mar. 22 », « ven. 1er ».
 *
 * @param DateTimeInterface $d Le jour.
 */
function er_jnl_jour_court( $d ) {
	return er_jnl_jours( true )[ (int) $d->format( 'N' ) ] . ' ' . er_jnl_quantieme( $d );
}

/**
 * Une date de parution : « mardi 22 décembre, 9 h » (l'année si ce n'est pas celle de $maintenant).
 *
 * @param DateTimeInterface $d          Le moment.
 * @param DateTimeInterface $maintenant Le moment présent.
 */
function er_jnl_date_longue( $d, $maintenant ) {
	$annee = $d->format( 'Y' ) !== $maintenant->format( 'Y' ) ? ' ' . $d->format( 'Y' ) : '';
	return er_jnl_jours()[ (int) $d->format( 'N' ) ] . ' ' . er_jnl_quantieme( $d ) . ' ' . er_jnl_mois()[ (int) $d->format( 'n' ) ] . $annee . ', ' . er_jnl_heure( $d );
}

/**
 * Le titre d'une semaine : « du 21 au 27 décembre », « du 28 déc. au 3 janv. », « du 1er au 7 février ».
 *
 * @param DateTimeImmutable $lundi Le lundi.
 */
function er_jnl_titre_semaine( $lundi ) {
	$dimanche = $lundi->modify( '+6 days' );
	if ( $lundi->format( 'n' ) === $dimanche->format( 'n' ) ) {
		/* translators: 1: le premier jour, 2: le dernier, 3: le mois */
		return sprintf( __( 'du %1$s au %2$s %3$s', 'er-librairie' ), er_jnl_quantieme( $lundi ), er_jnl_quantieme( $dimanche ), er_jnl_mois()[ (int) $lundi->format( 'n' ) ] );
	}
	$courts = er_jnl_mois( true );
	/* translators: 1: le premier jour, 2: son mois, 3: le dernier jour, 4: son mois */
	return sprintf( __( 'du %1$s %2$s au %3$s %4$s', 'er-librairie' ), er_jnl_quantieme( $lundi ), $courts[ (int) $lundi->format( 'n' ) ], er_jnl_quantieme( $dimanche ), $courts[ (int) $dimanche->format( 'n' ) ] );
}

/**
 * Quand une chose s'est faite, au plus court : « à l’instant », « il y a 12 min », « il y a 2 h », « hier, 18 h »,
 * « jeudi » (dans la semaine), « le 12 décembre », « le 12 décembre 2025 ».
 *
 * @param int          $moment     L'horodatage.
 * @param int          $maintenant Le moment présent.
 * @param DateTimeZone $fuseau     Le fuseau du site.
 */
function er_jnl_moment( $moment, $maintenant, $fuseau ) {
	$d      = ( new DateTimeImmutable( '@' . $moment ) )->setTimezone( $fuseau );
	$n      = ( new DateTimeImmutable( '@' . $maintenant ) )->setTimezone( $fuseau );
	$ecart  = $maintenant - $moment;
	$jours  = (int) $d->setTime( 0, 0 )->diff( $n->setTime( 0, 0 ) )->format( '%r%a' );
	$minute = 60;
	if ( $ecart < $minute ) {
		return __( 'à l’instant', 'er-librairie' );
	}
	if ( 0 === $jours && $ecart < 3600 ) {
		/* translators: %d: un nombre de minutes */
		return sprintf( __( 'il y a %d min', 'er-librairie' ), intdiv( $ecart, $minute ) );
	}
	if ( 0 === $jours ) {
		/* translators: %d: un nombre d'heures */
		return sprintf( __( 'il y a %d h', 'er-librairie' ), intdiv( $ecart, 3600 ) );
	}
	if ( 1 === $jours ) {
		/* translators: %s: l'heure (« 18 h ») */
		return sprintf( __( 'hier, %s', 'er-librairie' ), er_jnl_heure( $d ) );
	}
	if ( $jours > 1 && $jours < 7 ) {
		return er_jnl_jours()[ (int) $d->format( 'N' ) ];
	}
	$annee = $d->format( 'Y' ) !== $n->format( 'Y' ) ? ' ' . $d->format( 'Y' ) : '';
	/* translators: %s: une date (« 12 décembre ») */
	return sprintf( __( 'le %s', 'er-librairie' ), er_jnl_quantieme( $d ) . ' ' . er_jnl_mois()[ (int) $d->format( 'n' ) ] . $annee );
}

/**
 * Ce que dit la liste à côté du titre : qui a proposé l'article, quand on l'a modifié, quand il paraîtra.
 *
 * @param string       $etat       L'état (er_jnl_etat()).
 * @param array        $a          L'article : auteur, modifie, cree, date (horodatages).
 * @param int          $maintenant Le moment présent.
 * @param DateTimeZone $fuseau     Le fuseau.
 */
function er_jnl_quand( $etat, $a, $maintenant, $fuseau ) {
	switch ( $etat ) {
		case 'relire':
			/* translators: 1: un prénom, 2: quand */
			return sprintf( __( 'proposé par %1$s · %2$s', 'er-librairie' ), $a['auteur'], er_jnl_moment( $a['modifie'], $maintenant, $fuseau ) );
		case 'cours':
			if ( ! empty( $a['renvoi'] ) ) {
				/* translators: 1: un prénom, 2: quand */
				return sprintf( __( 'renvoyé par %1$s · %2$s', 'er-librairie' ), $a['renvoi']['par'], er_jnl_moment( $a['renvoi']['quand'], $maintenant, $fuseau ) );
			}
			/* translators: %s: quand (« il y a 2 h », « hier, 18 h ») */
			return sprintf( __( 'modifié %s', 'er-librairie' ), er_jnl_moment( $a['modifie'], $maintenant, $fuseau ) );
		case 'idee':
			/* translators: %s: quand (« le 12 décembre ») */
			return sprintf( __( 'notée %s', 'er-librairie' ), er_jnl_moment( $a['cree'], $maintenant, $fuseau ) );
		case 'prog':
			return er_jnl_date_longue( ( new DateTimeImmutable( '@' . $a['date'] ) )->setTimezone( $fuseau ), ( new DateTimeImmutable( '@' . $maintenant ) )->setTimezone( $fuseau ) );
		case 'publie':
			/* translators: %s: quand */
			return sprintf( __( 'publié %s', 'er-librairie' ), er_jnl_moment( $a['date'], $maintenant, $fuseau ) );
	}
	return '';
}

/**
 * Les jours d'une semaine dans le chemin de fer : les jours de parution et ceux où quelque chose est prévu.
 *
 * @param DateTimeImmutable $lundi    Le lundi.
 * @param int[]             $parution Les jours de parution (1 lundi … 7 dimanche).
 * @param string[]          $occupes  Les jours où quelque chose est prévu (Y-m-d), de toutes les semaines.
 * @return string[] Les jours (Y-m-d), dans l'ordre.
 */
function er_jnl_jours_semaine( $lundi, $parution, $occupes ) {
	$jours = array();
	for ( $i = 0; $i < 7; $i++ ) {
		$d = $lundi->modify( '+' . $i . ' days' );
		if ( in_array( (int) $d->format( 'N' ), $parution, true ) || in_array( $d->format( 'Y-m-d' ), $occupes, true ) ) {
			$jours[] = $d->format( 'Y-m-d' );
		}
	}
	return $jours;
}

/**
 * Les jours de parution du journal (er_journal_jours : « 2,5 », le mardi et le vendredi).
 *
 * @param string $reglage Le réglage.
 * @return int[]
 */
function er_jnl_parution( $reglage ) {
	$jours = array_values( array_unique( array_filter( array_map( 'intval', explode( ',', (string) $reglage ) ), fn( $j ) => $j >= 1 && $j <= 7 ) ) );
	sort( $jours );
	return $jours ? $jours : array( 2, 5 );
}

/**
 * Le jour où un article se place dans le chemin de fer : sa date s'il est programmé ou publié, sinon sa date prévue.
 *
 * @param array $a L'article (etat, date en Y-m-d local, prevu).
 * @return string Y-m-d, ou '' (sans date).
 */
function er_jnl_jour_de( $a ) {
	if ( in_array( $a['etat'], array( 'prog', 'publie' ), true ) ) {
		return $a['jour'];
	}
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $a['prevu'] ) ? $a['prevu'] : '';
}

/**
 * Ce qu'il faut voir avant de publier : chaque point, réglé (ok), à faire (manque) ou pour mémoire (neutre).
 *
 * @param array $f Ce qu'on sait de l'article : titre, chapo, genre, image (bool), credit (bool|null : null si la
 *                 photo est une couverture), livres (nombre), langue, langues (les codes).
 * @return array[] [ état, texte, point ] ; le point : titre, genre, image, credit, livres ou langue.
 */
function er_jnl_controles( $f ) {
	$c = array();
	if ( '' === $f['titre'] ) {
		$c[] = array( 'manque', __( 'Pas encore de titre', 'er-librairie' ), 'titre' );
	} elseif ( '' === $f['chapo'] ) {
		$c[] = array( 'manque', __( 'Chapô à écrire', 'er-librairie' ), 'titre' );
	} else {
		$c[] = array( 'ok', __( 'Titre et chapô', 'er-librairie' ), 'titre' );
	}
	/* translators: %s: le genre, en minuscules (« critique ») */
	$c[] = '' !== $f['genre'] ? array( 'ok', sprintf( __( 'Genre : %s', 'er-librairie' ), mb_strtolower( $f['genre'] ) ), 'genre' ) : array( 'manque', __( 'Genre à choisir', 'er-librairie' ), 'genre' );
	if ( ! $f['image'] ) {
		$c[] = array( 'manque', __( 'Pas d’image de une', 'er-librairie' ), 'image' );
	} elseif ( false === $f['credit'] ) {
		$c[] = array( 'manque', __( 'Image de une sans crédit', 'er-librairie' ), 'credit' );
	} else {
		$c[] = array( 'ok', __( 'Image de une', 'er-librairie' ), 'image' );
	}
	/* translators: %d: le nombre de livres */
	$c[] = $f['livres'] ? array( 'ok', sprintf( _n( '%d livre lié', '%d livres liés', $f['livres'], 'er-librairie' ), $f['livres'] ), 'livres' ) : array( 'neutre', __( 'Aucun livre lié', 'er-librairie' ), 'livres' );
	$autre = 'ru' === $f['langue'] ? 'fr' : 'ru';
	if ( in_array( $autre, $f['langues'], true ) ) {
		$c[] = array( 'ok', 'ru' === $autre ? __( 'Version russe', 'er-librairie' ) : __( 'Version française', 'er-librairie' ), 'langue' );
	} elseif ( $f['bilingue'] ) {
		$c[] = array( 'manque', 'ru' === $autre ? __( 'Pas encore de version russe', 'er-librairie' ) : __( 'Pas encore de version française', 'er-librairie' ), 'langue' );
	}
	return $c;
}

/* Les articles -------------------------------------------------------------------------------------------------- */

/**
 * Le prénom d'un compte (celui du tableau de bord s'il existe).
 *
 * @param int $id Le compte.
 */
function er_jnl_prenom( $id ) {
	if ( function_exists( 'er_tdb_prenom' ) ) {
		return (string) er_tdb_prenom( $id );
	}
	$u = get_userdata( $id );
	return $u ? (string) $u->display_name : '';
}

/**
 * Les langues d'un article et de ses traductions (« fr », « ru »).
 *
 * @param int $id L'article.
 * @return string[]
 */
function er_jnl_langues( $id ) {
	if ( ! function_exists( 'pll_get_post_translations' ) ) {
		return array();
	}
	$groupe = pll_get_post_translations( $id );
	if ( ! $groupe && function_exists( 'pll_get_post_language' ) && pll_get_post_language( $id ) ) {
		$groupe = array( pll_get_post_language( $id ) => $id );
	}
	$ordre = function_exists( 'pll_languages_list' ) ? (array) pll_languages_list() : array_keys( $groupe );
	return array_values( array_intersect( $ordre, array_keys( (array) $groupe ) ) );
}

/**
 * Le site parle-t-il russe ?
 */
function er_jnl_bilingue() {
	return function_exists( 'pll_languages_list' ) && in_array( 'ru', (array) pll_languages_list(), true );
}

/**
 * Le crédit d'une photo : ce qu'on a écrit, '' s'il manque, null si l'image est une couverture de livre (elle n'en
 * demande pas).
 *
 * @param int $image La pièce jointe.
 * @return string|null
 */
function er_jnl_credit( $image ) {
	if ( function_exists( 'er_ja_forme' ) && 'livre' === er_ja_forme( $image ) ) {
		return null;
	}
	return trim( (string) get_post_meta( $image, 'er_credit', true ) );
}

/**
 * Ce que la page sait d'un article.
 *
 * @param WP_Post $p          L'article.
 * @param int     $maintenant Le moment présent.
 * @return array
 */
function er_jnl_article( $p, $maintenant ) {
	$fuseau = wp_timezone();
	$etat   = er_jnl_etat( $p->post_status, '1' === get_post_meta( $p->ID, 'er_idee', true ) );
	$genres = wp_get_post_terms( $p->ID, 'er_genre', array( 'fields' => 'names' ) );
	$date   = (int) get_post_timestamp( $p );
	$a      = array(
		'id'         => (int) $p->ID,
		'etat'       => $etat,
		'titre'      => html_entity_decode( (string) $p->post_title, ENT_QUOTES, 'UTF-8' ),
		'chapo'      => trim( wp_strip_all_tags( (string) $p->post_excerpt ) ),
		'genre'      => is_wp_error( $genres ) || ! $genres ? '' : (string) $genres[0],
		'signature'  => trim( (string) get_post_meta( $p->ID, 'er_signature', true ) ),
		'auteur'     => er_jnl_prenom( (int) $p->post_author ),
		'modifie'    => (int) get_post_timestamp( $p, 'modified' ),
		'cree'       => $date,
		'date'       => $date,
		'jour'       => ( new DateTimeImmutable( '@' . $date ) )->setTimezone( $fuseau )->format( 'Y-m-d' ),
		'prevu'      => (string) get_post_meta( $p->ID, 'er_prevu', true ),
		'langue'     => function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $p->ID ) : '',
		'langues'    => er_jnl_langues( $p->ID ),
		'une'        => is_sticky( $p->ID ),
		'image'      => (int) get_post_thumbnail_id( $p->ID ),
		'livres'     => count( array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $p->ID, 'er_livres', true ) ) ) ) ),
		'modifiable' => current_user_can( 'edit_post', $p->ID ),
		'mot'        => 'pending' === $p->post_status ? trim( (string) get_post_meta( $p->ID, 'er_mot', true ) ) : '',
		'renvoi'     => 'draft' === $p->post_status && function_exists( 'er_jnl_renvoi' ) ? er_jnl_renvoi( $p->ID ) : null,
	);
	// Les brouillons ont la date du jour où on les a commencés : c'est celle de l'idée, pas une date de parution.
	if ( ! in_array( $etat, array( 'prog', 'publie' ), true ) ) {
		$a['jour'] = '';
	}
	$a['quand'] = er_jnl_quand( $etat, $a, $maintenant, $fuseau );
	return $a;
}

/**
 * Un seul article par groupe de traductions : celui de la langue par défaut, sinon le premier venu.
 *
 * @param WP_Post[] $posts Les articles.
 * @return WP_Post[]
 */
function er_jnl_une_par_traduction( $posts ) {
	if ( ! function_exists( 'pll_get_post_translations' ) ) {
		return $posts;
	}
	$defaut = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : 'fr';
	$garde  = array();
	foreach ( $posts as $p ) {
		$groupe = pll_get_post_translations( $p->ID );
		$cle    = $groupe ? min( $groupe ) : $p->ID;
		if ( ! isset( $garde[ $cle ] ) || ( isset( $groupe[ $defaut ] ) && (int) $groupe[ $defaut ] === (int) $p->ID ) ) {
			$garde[ $cle ] = $p;
		}
	}
	return array_values( $garde );
}

/**
 * Les articles de la page, rangés par état : ce qui n'est pas publié, et les derniers parus.
 *
 * @param int $publies Combien d'articles publiés.
 * @return array<string, array[]> Par état (er_jnl_etats()), les articles dans l'ordre où la liste les montre.
 */
function er_jnl_articles( $publies ) {
	$maintenant = time();
	$posts      = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => array( 'draft', 'pending', 'future' ),
			'numberposts' => 300,
			'orderby'     => 'modified',
			'order'       => 'DESC',
			'lang'        => '',
		)
	);
	if ( $publies ) {
		$posts = array_merge(
			$posts,
			get_posts(
				array(
					'post_type'   => 'post',
					'post_status' => 'publish',
					'numberposts' => $publies,
					'orderby'     => 'date',
					'order'       => 'DESC',
					'lang'        => '',
				)
			)
		);
	}
	$par_etat = array_fill_keys( array_keys( er_jnl_etats() ), array() );
	foreach ( er_jnl_une_par_traduction( $posts ) as $p ) {
		$a = er_jnl_article( $p, $maintenant );
		if ( isset( $par_etat[ $a['etat'] ] ) ) {
			$par_etat[ $a['etat'] ][] = $a;
		}
	}
	usort( $par_etat['prog'], fn( $x, $y ) => $x['date'] <=> $y['date'] );
	usort( $par_etat['idee'], fn( $x, $y ) => $y['cree'] <=> $x['cree'] );
	usort( $par_etat['publie'], fn( $x, $y ) => $y['date'] <=> $x['date'] );
	return $par_etat;
}

/* Les morceaux de la page ---------------------------------------------------------------------------------------- */

/**
 * Les pictos de la page (ceux du menu, et quelques-uns d'ici).
 *
 * @param string $cle    Le picto.
 * @param int    $taille Sa taille.
 * @param string $classe Sa classe.
 */
function er_jnl_picto( $cle, $taille, $classe = '' ) {
	$ici = array(
		'photo'   => '<path d="M3.75 5.25h16.5v13.5H3.75z"/><path d="M3.75 16.5l4.5-4.5 3.75 3.75 2.25-2.25 6 5.25"/><circle cx="15.75" cy="9.25" r="1.5"/>',
		'ok'      => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'manque'  => '<path d="M12 4.5 20.25 19.5H3.75z"/><path d="M12 10v4M12 16.75v.5"/>',
		'neutre'  => '<path d="M7.5 12h9"/>',
		'oeil'    => '<path d="M2.75 12S6 5.75 12 5.75 21.25 12 21.25 12 18 18.25 12 18.25 2.75 12 2.75 12z"/><circle cx="12" cy="12" r="3"/>',
		'etoile'  => '<path d="M12 4.5l2.3 4.7 5.2.75-3.75 3.65.9 5.15L12 16.3l-4.65 2.45.9-5.15L4.5 9.95l5.2-.75z"/>',
		'gauche'  => '<path d="M14.5 6.5 9 12l5.5 5.5"/>',
		'droite'  => '<path d="M9.5 6.5 15 12l-5.5 5.5"/>',
		'crayon'  => '<path d="M15.5 5.25l3.25 3.25L8.5 18.75H5.25V15.5z"/>',
		'monde'   => '<circle cx="12" cy="12" r="8.25"/><path d="M3.75 12h16.5M12 3.75c2.25 2.25 3.25 5 3.25 8.25S14.25 18 12 20.25C9.75 18 8.75 15.25 8.75 12S9.75 6 12 3.75z"/>',
	);
	if ( ! isset( $ici[ $cle ] ) ) {
		return er_nav_picto( $cle, $taille, $classe );
	}
	return '<svg class="' . esc_attr( $classe ) . '" width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
		. ' stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $ici[ $cle ] . '</svg>';
}

/**
 * L'adresse de la page, avec ce qu'on lui demande.
 *
 * @param array $args onglet, vue, article, depuis.
 */
function er_jnl_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'er-journal' ), array_filter( $args ) ), admin_url( 'admin.php' ) );
}

/**
 * La pastille d'un état : le carré de sa couleur et son nom.
 *
 * @param string $etat L'état.
 */
function er_jnl_pastille( $etat ) {
	$e = er_jnl_etats()[ $etat ] ?? null;
	return $e ? '<span class="er-jnl__etat" style="--er-e:' . esc_attr( $e[3] ) . '"><span class="er-jnl__carre" aria-hidden="true"></span>' . esc_html( $e[0] ) . '</span>' : '';
}

/**
 * Les langues d'un article, comme la liste les montre : « FR · RU ».
 *
 * @param string[] $langues Les codes.
 */
function er_jnl_langues_texte( $langues ) {
	return implode( ' · ', array_map( 'strtoupper', $langues ) );
}

/**
 * Le titre d'un article, ou ce qui en tient lieu.
 *
 * @param array $a L'article.
 */
function er_jnl_titre( $a ) {
	if ( '' !== $a['titre'] ) {
		return $a['titre'];
	}
	return 'idee' === $a['etat'] ? __( '(idée sans titre)', 'er-librairie' ) : __( '(sans titre)', 'er-librairie' );
}

/**
 * Une ligne de la liste (J1).
 *
 * @param array  $a      L'article.
 * @param bool   $choisi Est-ce celui qu'on regarde.
 * @param string $onglet L'onglet, pour l'adresse.
 */
function er_jnl_ligne( $a, $choisi, $onglet ) {
	$meta = array_filter( array( $a['genre'], $a['signature'], $a['quand'] ) );
	return '<li><a class="er-jnl__ligne' . ( $choisi ? ' est-choisie' : '' ) . '" href="' . esc_url( er_jnl_url( array( 'onglet' => 'tout' === $onglet ? '' : $onglet, 'article' => $a['id'] ) ) ) . '" data-article="' . (int) $a['id'] . '" data-editer="' . esc_url( $a['modifiable'] ? (string) get_edit_post_link( $a['id'], 'raw' ) : '' ) . '"' . ( $choisi ? ' aria-current="true"' : '' ) . '>'
		. '<span class="er-jnl__mots"><span class="er-jnl__titre">' . esc_html( er_jnl_titre( $a ) ) . '</span>'
		. ( $meta ? '<span class="er-jnl__meta">' . esc_html( implode( ' · ', $meta ) ) . '</span>' : '' ) . '</span>'
		. ( $a['une'] ? '<span class="er-jnl__une" title="' . esc_attr__( 'À la une', 'er-librairie' ) . '">' . er_jnl_picto( 'etoile', 14 ) . '<span class="screen-reader-text">' . esc_html__( 'À la une', 'er-librairie' ) . '</span></span>' : '' )
		. '<span class="er-jnl__langues">' . esc_html( er_jnl_langues_texte( $a['langues'] ) ) . '</span>'
		. er_jnl_pastille( $a['etat'] ) . '</a></li>';
}

/**
 * L'adresse qui crée la version d'un article dans une autre langue (Polylang).
 *
 * @param int    $id     L'article.
 * @param string $langue La langue (« ru »).
 */
function er_jnl_lien_traduction( $id, $langue ) {
	$p = get_post( $id );
	if ( ! $p ) {
		return '';
	}
	if ( function_exists( 'PLL' ) && isset( PLL()->links, PLL()->model ) && method_exists( PLL()->links, 'get_new_post_translation_link' ) ) {
		$l = PLL()->model->get_language( $langue );
		if ( $l ) {
			// Polylang 3.9 attend l'article ; les versions d'avant, son numéro (20 déc. 2026 : un numéro faisait planter
			// l'éditeur des articles).
			try {
				return (string) PLL()->links->get_new_post_translation_link( $p, $l, 'raw' );
			} catch ( TypeError $e ) {
				try {
					return (string) PLL()->links->get_new_post_translation_link( $p->ID, $l, 'raw' );
				} catch ( TypeError $e ) {
					return '';
				}
			}
		}
	}
	return '';
}

/**
 * Un bouton du détail (les classes de l'espace : er-espace__bouton).
 *
 * @param string $mot    Le mot.
 * @param string $url    L'adresse.
 * @param string $genre  plein, ou ''.
 * @param string $picto  Un picto.
 */
function er_jnl_bouton( $mot, $url, $genre = '', $picto = '' ) {
	return '<a class="er-espace__bouton' . ( 'plein' === $genre ? ' est-plein' : '' ) . '" href="' . esc_url( $url ) . '">' . ( $picto ? er_jnl_picto( $picto, 16 ) : '' ) . esc_html( $mot ) . '</a>';
}

/**
 * Le détail d'un article (J1, à droite) : son état, son image de une, son genre, son titre, son chapô, ce qui manque
 * avant de le publier et ses gestes.
 *
 * @param array $a L'article.
 */
function er_jnl_detail( $a ) {
	$id     = $a['id'];
	$credit = $a['image'] ? er_jnl_credit( $a['image'] ) : '';
	$h      = '<div class="er-jnl__haut">' . er_jnl_pastille( $a['etat'] ) . '<span>' . esc_html( $a['quand'] ) . '</span></div>';
	// Le mot qui accompagne l'article : celui du bénévole qui l'envoie à relire, ou celui du relecteur qui le renvoie.
	$mot = '' !== ( $a['mot'] ?? '' ) ? $a['mot'] : (string) ( $a['renvoi']['mot'] ?? '' );
	if ( '' !== $mot ) {
		$h .= '<blockquote class="er-jnl__mot">« <em>' . esc_html( $mot ) . '</em> »</blockquote>';
	}
	$h     .= $a['image']
		? '<div class="er-jnl__image">' . wp_get_attachment_image( $a['image'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '420px' ) ) . '</div>'
		: '<div class="er-jnl__image est-vide">' . er_jnl_picto( 'photo', 30 ) . '</div>';
	$h     .= ( '' !== $a['genre'] ? '<p class="er-jnl__genre">' . esc_html( $a['genre'] ) . '</p>' : '' )
		. '<h2 class="er-jnl__h2">' . esc_html( er_jnl_titre( $a ) ) . '</h2>'
		. ( '' !== $a['chapo'] ? '<p class="er-jnl__chapo">' . esc_html( wp_trim_words( $a['chapo'], 40 ) ) . '</p>' : '' );

	if ( 'publie' !== $a['etat'] && 'idee' !== $a['etat'] ) {
		$controles = er_jnl_controles(
			array(
				'titre'    => $a['titre'],
				'chapo'    => $a['chapo'],
				'genre'    => $a['genre'],
				'image'    => (bool) $a['image'],
				'credit'   => null === $credit ? null : '' !== $credit,
				'livres'   => $a['livres'],
				'langue'   => $a['langue'],
				'langues'  => $a['langues'],
				'bilingue' => er_jnl_bilingue(),
			)
		);
		// Ce qui manque et se règle ailleurs : le crédit dans la fiche de l'image, l'autre langue dans un nouvel article.
		$faire = array();
		if ( $a['modifiable'] && $a['image'] && current_user_can( 'edit_post', $a['image'] ) ) {
			$faire['credit'] = array( __( 'Le renseigner', 'er-librairie' ), (string) get_edit_post_link( $a['image'], 'raw' ) );
		}
		$autre_langue = 'ru' === $a['langue'] ? 'fr' : 'ru';
		$traduire     = $a['modifiable'] ? er_jnl_lien_traduction( $id, $autre_langue ) : '';
		if ( '' !== $traduire ) {
			$faire['langue'] = array( __( 'La commencer', 'er-librairie' ), $traduire );
		}
		$h .= '<h3 class="er-jnl__section">' . esc_html__( 'avant de publier', 'er-librairie' ) . '</h3><ul class="er-jnl__controles">';
		foreach ( $controles as list( $etat, $texte, $point ) ) {
			$lien = 'manque' === $etat && isset( $faire[ $point ] ) ? '<a class="er-jnl__faire" href="' . esc_url( $faire[ $point ][1] ) . '">' . esc_html( $faire[ $point ][0] ) . '</a>' : '';
			$h   .= '<li class="est-' . esc_attr( $etat ) . '">' . er_jnl_picto( $etat, 17 ) . '<span>' . esc_html( $texte ) . '</span>' . $lien . '</li>';
		}
		$h .= '</ul>';
	}

	$editer = $a['modifiable'] ? (string) get_edit_post_link( $id, 'raw' ) : '';
	$gestes = array();
	$ia     = array();
	switch ( $a['etat'] ) {
		case 'relire':
		case 'cours':
			if ( $editer ) {
				$gestes[] = 'relire' === $a['etat'] ? er_jnl_bouton( __( 'Relire', 'er-librairie' ), $editer, 'plein', 'oeil' ) : er_jnl_bouton( __( 'Écrire', 'er-librairie' ), $editer, 'plein', 'crayon' );
				if ( current_user_can( 'publish_posts' ) ) {
					$gestes[] = er_jnl_bouton( __( 'Programmer…', 'er-librairie' ), add_query_arg( 'er-publier', 1, $editer ) );
				}
			} else {
				$gestes[] = er_jnl_bouton( __( 'Aperçu', 'er-librairie' ), (string) get_preview_post_link( $id ), 'plein', 'oeil' );
			}
			/* translators: 1: le titre, 2: le numéro de l'article */
			$ia[] = array( __( 'Relire avec BerdIAev', 'er-librairie' ), sprintf( __( 'Relis l’article « %1$s » (n° %2$d) : signale-moi les dates et les faits douteux, les tournures venues de l’anglais et ce qui manque, sans rien corriger toi-même.', 'er-librairie' ), er_jnl_titre( $a ), $id ) );
			break;
		case 'idee':
			if ( $editer ) {
				$gestes[] = er_jnl_bouton( __( 'Écrire', 'er-librairie' ), wp_nonce_url( add_query_arg( array( 'action' => 'er_jnl_ecrire', 'article' => $id ), admin_url( 'admin-post.php' ) ), 'er_jnl_ecrire_' . $id ), 'plein', 'crayon' );
			}
			break;
		case 'prog':
			if ( $editer ) {
				$gestes[] = er_jnl_bouton( __( 'Ouvrir', 'er-librairie' ), $editer, 'plein', 'crayon' );
			}
			$gestes[] = er_jnl_bouton( __( 'Aperçu', 'er-librairie' ), (string) get_preview_post_link( $id ), '', 'oeil' );
			break;
		case 'publie':
			$gestes[] = er_jnl_bouton( __( 'Voir sur le site', 'er-librairie' ), (string) get_permalink( $id ), 'plein', 'monde' );
			if ( $editer ) {
				$gestes[] = er_jnl_bouton( __( 'Modifier', 'er-librairie' ), $editer, '', 'crayon' );
			}
			break;
	}
	// La version russe (ou française) : la créer, ou la demander à BerdIAev.
	$autre = 'ru' === $a['langue'] ? 'fr' : 'ru';
	if ( er_jnl_bilingue() && 'idee' !== $a['etat'] && ! in_array( $autre, $a['langues'], true ) && $a['modifiable'] ) {
		/* translators: 1: le titre, 2: le numéro de l'article */
		$ia[] = array( __( 'Traduire avec BerdIAev', 'er-librairie' ), sprintf( 'ru' === $autre ? __( 'Traduis en russe l’article « %1$s » (n° %2$d).', 'er-librairie' ) : __( 'Traduis en français l’article « %1$s » (n° %2$d).', 'er-librairie' ), er_jnl_titre( $a ), $id ) );
	}
	$h .= '<div class="er-jnl__gestes">' . implode( '', $gestes ) . '</div>';
	if ( $ia && function_exists( 'er_espace_ia' ) && er_espace_ia() ) {
		$h .= '<div class="er-jnl__gestes">';
		foreach ( $ia as list( $mot, $question ) ) {
			$h .= '<button type="button" class="er-espace__bouton est-ia" data-er-demander="' . esc_attr( $question ) . '"><span>' . ( function_exists( 'er_espace_nom_ia' ) ? er_espace_nom_ia( $mot ) : esc_html( $mot ) ) . '</span></button>';
		}
		$h .= '</div>';
	}
	return $h;
}

/**
 * Une carte du chemin de fer (J2) : le genre (ou « Idée »), le titre, la signature, les langues ; le bord de la
 * couleur de son état. On la glisse d'un jour à l'autre si on a le droit de la modifier.
 *
 * @param array $a L'article.
 */
function er_jnl_carte( $a ) {
	$e        = er_jnl_etats()[ $a['etat'] ];
	$placable = $a['modifiable'] && 'publie' !== $a['etat'] && ( 'prog' !== $a['etat'] || current_user_can( 'publish_posts' ) );
	$sur      = 'idee' === $a['etat'] ? __( 'Idée', 'er-librairie' ) : $a['genre'];
	$editer   = $a['modifiable'] ? (string) get_edit_post_link( $a['id'], 'raw' ) : (string) get_permalink( $a['id'] );
	return '<a class="er-jnl__carte" href="' . esc_url( $editer ) . '" style="--er-e:' . esc_attr( $e[3] ) . '" data-article="' . (int) $a['id'] . '" data-etat="' . esc_attr( $a['etat'] ) . '"' . ( $placable ? ' draggable="true" data-placable' : '' ) . '>'
		. '<span class="er-jnl__carte-haut"><span>' . esc_html( $sur ) . '</span>' . ( $a['une'] ? er_jnl_picto( 'etoile', 14 ) : '' ) . '</span>'
		. '<span class="er-jnl__carte-titre">' . esc_html( er_jnl_titre( $a ) ) . '</span>'
		. '<span class="er-jnl__carte-bas"><span>' . esc_html( $a['signature'] ) . '</span><span>' . esc_html( er_jnl_langues_texte( $a['langues'] ) ) . '</span></span>'
		. '<span class="screen-reader-text">' . esc_html( $e[0] ) . '</span></a>';
}

/**
 * Le chemin de fer (J2).
 *
 * @param array<string, array[]> $par_etat Les articles par état.
 * @param string                 $onglet   L'onglet (un état, ou « tout »).
 * @param DateTimeImmutable      $lundi    Le lundi de la première semaine.
 * @param int                    $semaines Combien de semaines.
 */
function er_jnl_chemin_de_fer( $par_etat, $onglet, $lundi, $semaines ) {
	$garde    = fn( $a ) => 'tout' === $onglet || $onglet === $a['etat'];
	$tous     = array_merge( ...array_values( $par_etat ) );
	$fin      = $lundi->modify( '+' . ( 7 * $semaines ) . ' days' )->format( 'Y-m-d' );
	$debut    = $lundi->format( 'Y-m-d' );
	$par_jour = array();
	$sans     = array();
	foreach ( $tous as $a ) {
		$jour = er_jnl_jour_de( $a );
		if ( '' !== $jour && $jour >= $debut && $jour < $fin ) {
			$par_jour[ $jour ][] = $a;
		} elseif ( ! in_array( $a['etat'], array( 'prog', 'publie' ), true ) && ( '' === $jour || $jour < $debut ) ) {
			// Ce qui était prévu avant et n'est pas paru revient sans date, avec son ancienne date.
			$sans[] = $a;
		}
	}
	$rang = array_flip( array( 'relire', 'cours', 'idee' ) );
	usort( $sans, fn( $x, $y ) => array( $rang[ $x['etat'] ], $y['modifie'] ) <=> array( $rang[ $y['etat'] ], $x['modifie'] ) );
	$sans = array_values( array_filter( $sans, $garde ) );

	$h  = '<div class="er-jnl__fer">';
	$h .= '<section class="er-jnl__sans" data-jour=""><h2 class="er-jnl__groupe">' . esc_html__( 'sans date', 'er-librairie' ) . '<span class="er-jnl__nombre">' . count( $sans ) . '</span></h2><div class="er-jnl__cases">';
	foreach ( $sans as $a ) {
		$h .= er_jnl_carte( $a );
	}
	$h .= '</div></section><div class="er-jnl__semaines">';

	$parution = er_jnl_parution( get_option( 'er_journal_jours', '2,5' ) );
	$occupes  = array_keys( $par_jour );
	$fuseau   = wp_timezone();
	$auj      = ( new DateTimeImmutable( 'now', $fuseau ) )->format( 'Y-m-d' );
	$ecrire   = current_user_can( 'edit_posts' );
	for ( $s = 0; $s < $semaines; $s++ ) {
		$l  = $lundi->modify( '+' . ( 7 * $s ) . ' days' );
		$h .= '<section class="er-jnl__semaine"><h2 class="er-jnl__groupe est-fort">' . esc_html( er_jnl_titre_semaine( $l ) ) . '</h2>';
		foreach ( er_jnl_jours_semaine( $l, $parution, $occupes ) as $jour ) {
			$d     = new DateTimeImmutable( $jour, $fuseau );
			$passe = $jour < $auj;
			$h    .= '<div class="er-jnl__jour' . ( $passe ? ' est-passe' : '' ) . ( $jour === $auj ? ' est-aujourdhui' : '' ) . '"><h3>' . esc_html( er_jnl_jour_court( $d ) ) . '</h3>'
				. '<div class="er-jnl__cases"' . ( $passe ? '' : ' data-jour="' . esc_attr( $jour ) . '"' ) . '>';
			foreach ( $par_jour[ $jour ] ?? array() as $a ) {
				if ( $garde( $a ) ) {
					$h .= er_jnl_carte( $a );
				}
			}
			if ( ! $passe && $ecrire ) {
				/* translators: %s: le jour (« mar. 22 ») */
				$h .= '<a class="er-jnl__vide" href="' . esc_url( add_query_arg( 'er_prevu', $jour, admin_url( 'post-new.php' ) ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Écrire un article pour %s', 'er-librairie' ), er_jnl_jour_court( $d ) ) ) . '">' . er_nav_picto( 'plus', 18, '' ) . '</a>';
			}
			$h .= '</div></div>';
		}
		$h .= '</section>';
	}
	$h .= '</div>';
	return $h . '<p class="er-jnl__annonce" role="status" aria-live="polite" data-er-annonce></p></div>';
}

/**
 * Les semaines d'avant et d'après, dans la ligne du haut du chemin de fer.
 *
 * @param string            $onglet   L'onglet.
 * @param DateTimeImmutable $lundi    Le lundi de la première semaine.
 * @param int               $semaines Combien de semaines.
 */
function er_jnl_fleches( $onglet, $lundi, $semaines ) {
	$url = fn( $decalage ) => er_jnl_url(
		array(
			'onglet' => 'tout' === $onglet ? '' : $onglet,
			'vue'    => 'fer',
			'depuis' => $lundi->modify( $decalage . ' days' )->format( 'Y-m-d' ),
		)
	);
	return '<nav class="er-jnl__fleches" aria-label="' . esc_attr__( 'Les semaines', 'er-librairie' ) . '">'
		. '<a class="er-espace__bouton" href="' . esc_url( $url( -7 * $semaines ) ) . '" title="' . esc_attr__( 'Semaines précédentes', 'er-librairie' ) . '">' . er_jnl_picto( 'gauche', 18 ) . '<span class="screen-reader-text">' . esc_html__( 'Semaines précédentes', 'er-librairie' ) . '</span></a>'
		. '<a class="er-espace__bouton" href="' . esc_url( $url( 7 * $semaines ) ) . '" title="' . esc_attr__( 'Semaines suivantes', 'er-librairie' ) . '">' . er_jnl_picto( 'droite', 18 ) . '<span class="screen-reader-text">' . esc_html__( 'Semaines suivantes', 'er-librairie' ) . '</span></a></nav>';
}

/**
 * La page « Articles ».
 */
function er_jnl_page() {
	// phpcs:disable WordPress.Security.NonceVerification -- ce qu'on regarde, en lecture.
	$etats  = er_jnl_etats();
	$onglet = isset( $_GET['onglet'] ) ? sanitize_key( wp_unslash( $_GET['onglet'] ) ) : 'tout';
	$onglet = isset( $etats[ $onglet ] ) ? $onglet : 'tout';
	$vue    = isset( $_GET['vue'] ) ? sanitize_key( wp_unslash( $_GET['vue'] ) ) : '';
	if ( in_array( $vue, array( 'liste', 'fer' ), true ) ) {
		update_user_meta( get_current_user_id(), 'er_jnl_vue', $vue );
	} else {
		$vue = 'fer' === get_user_meta( get_current_user_id(), 'er_jnl_vue', true ) ? 'fer' : 'liste';
	}
	$choisi = isset( $_GET['article'] ) ? absint( $_GET['article'] ) : 0;
	$depuis = isset( $_GET['depuis'] ) ? sanitize_text_field( wp_unslash( $_GET['depuis'] ) ) : '';
	$idee   = isset( $_GET['idee'] ) ? absint( $_GET['idee'] ) : 0;
	// phpcs:enable

	$par_etat = er_jnl_articles( 'publie' === $onglet ? 40 : 12 );
	$garder   = array( 'onglet' => 'tout' === $onglet ? '' : $onglet );
	$fuseau   = wp_timezone();
	$lundi    = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $depuis ) ? new DateTimeImmutable( $depuis, $fuseau ) : new DateTimeImmutable( 'today', $fuseau );
	$lundi    = $lundi->modify( '-' . ( (int) $lundi->format( 'N' ) - 1 ) . ' days' )->setTime( 0, 0 );

	$h  = '<div class="wrap er-espace er-jnl"' . er_nav_style( 'journal' ) . ' data-vue="' . esc_attr( $vue ) . '">';
	$h .= '<div class="er-espace__ligne"><nav class="er-espace__onglets" aria-label="' . esc_attr__( 'Les articles par état', 'er-librairie' ) . '">';
	$non_publies = count( $par_etat['relire'] ) + count( $par_etat['cours'] ) + count( $par_etat['prog'] ) + count( $par_etat['idee'] );
	$h          .= '<a class="er-espace__onglet' . ( 'tout' === $onglet ? ' est-ici' : '' ) . '" href="' . esc_url( er_jnl_url( array( 'vue' => $vue ) ) ) . '"' . ( 'tout' === $onglet ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Tout', 'er-librairie' ) . '<span class="er-espace__compte">' . (int) $non_publies . '</span></a>';
	foreach ( array( 'idee', 'cours', 'relire', 'prog', 'publie' ) as $cle ) {
		$n  = count( $par_etat[ $cle ] );
		$h .= '<a class="er-espace__onglet' . ( $onglet === $cle ? ' est-ici' : '' ) . '" href="' . esc_url( er_jnl_url( array( 'onglet' => $cle, 'vue' => $vue ) ) ) . '"' . ( $onglet === $cle ? ' aria-current="page"' : '' ) . '>' . esc_html( $etats[ $cle ][1] )
			. ( 'publie' !== $cle ? '<span class="er-espace__compte">' . (int) $n . '</span>' : '' ) . '</a>';
	}
	$h .= '</nav><div class="er-espace__actions">' . ( 'fer' === $vue ? er_jnl_fleches( $onglet, $lundi, 4 ) : '' )
		. '<a class="er-espace__bouton' . ( 'liste' === $vue ? ' est-encre' : '' ) . '" href="' . esc_url( er_jnl_url( $garder + array( 'vue' => 'liste' ) ) ) . '"' . ( 'liste' === $vue ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Liste', 'er-librairie' ) . '</a>'
		. '<a class="er-espace__bouton' . ( 'fer' === $vue ? ' est-encre' : '' ) . '" href="' . esc_url( er_jnl_url( $garder + array( 'vue' => 'fer' ) ) ) . '"' . ( 'fer' === $vue ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Chemin de fer', 'er-librairie' ) . '</a>';
	if ( current_user_can( 'edit_posts' ) ) {
		$h .= '<a class="er-espace__bouton est-plein er-espace__ajouter" href="' . esc_url( admin_url( 'post-new.php' ) ) . '">' . er_nav_picto( 'plus', 16, 'er-espace__plus' ) . esc_html__( 'Écrire un article', 'er-librairie' ) . '</a>';
	}
	$h .= '</div></div><hr class="wp-header-end">';

	if ( 'fer' === $vue ) {
		echo $h . er_jnl_chemin_de_fer( $par_etat, $onglet, $lundi, 4 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- échappé morceau par morceau.
		return;
	}

	// La liste : les groupes de l'onglet, et le détail de l'article choisi (le premier par défaut).
	$groupes = 'tout' === $onglet ? array( 'relire', 'cours', 'prog', 'idee', 'publie' ) : array( $onglet );
	$montres = array();
	foreach ( $groupes as $cle ) {
		foreach ( $par_etat[ $cle ] as $a ) {
			$montres[ $a['id'] ] = $a;
		}
	}
	if ( ! isset( $montres[ $choisi ] ) ) {
		$choisi = $montres ? (int) array_key_first( $montres ) : 0;
	}
	$h .= '<div class="er-jnl__corps"><div class="er-jnl__liste">';
	foreach ( $groupes as $cle ) {
		$articles = $par_etat[ $cle ];
		if ( ! $articles && ! ( 'idee' === $cle && current_user_can( 'edit_posts' ) ) ) {
			continue;
		}
		$h .= '<section class="er-jnl__partie"><h2 class="er-jnl__groupe">' . esc_html( 'tout' === $onglet || 'publie' !== $cle ? $etats[ $cle ][2] : __( 'publiés', 'er-librairie' ) );
		$h .= 'publie' === $cle ? '<a class="er-jnl__tous" href="' . esc_url( add_query_arg( 'classique', 1, admin_url( 'edit.php?post_status=publish' ) ) ) . '">' . esc_html__( 'Tous les articles parus', 'er-librairie' ) . ' →</a>' : '<span class="er-jnl__nombre">' . count( $articles ) . '</span>';
		$h .= '</h2><ul class="er-jnl__lignes">';
		foreach ( $articles as $a ) {
			$h .= er_jnl_ligne( $a, $a['id'] === $choisi, $onglet );
		}
		$h .= '</ul>';
		if ( 'idee' === $cle && current_user_can( 'edit_posts' ) ) {
			$h .= '<form class="er-jnl__idee" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'er_jnl_idee', '_wpnonce', true, false )
				. '<input type="hidden" name="action" value="er_jnl_idee"><input type="hidden" name="onglet" value="' . esc_attr( $onglet ) . '">'
				. '<label class="screen-reader-text" for="er-jnl-idee">' . esc_html__( 'Une idée d’article', 'er-librairie' ) . '</label>'
				. '<input type="text" id="er-jnl-idee" name="titre" maxlength="200" required placeholder="' . esc_attr__( 'Noter une idée', 'er-librairie' ) . '"' . ( $idee ? ' autofocus' : '' ) . '>'
				. '<button type="submit" class="er-espace__bouton">' . er_nav_picto( 'plus', 16, '' ) . '<span class="screen-reader-text">' . esc_html__( 'Noter', 'er-librairie' ) . '</span></button></form>';
		}
		$h .= '</section>';
	}
	if ( ! $montres ) {
		$h .= '<p class="er-jnl__rien">' . esc_html( 'tout' === $onglet ? __( 'Aucun article en préparation.', 'er-librairie' ) : __( 'Aucun article ici.', 'er-librairie' ) ) . '</p>';
	}
	$h .= '</div><aside class="er-jnl__detail" aria-live="polite">';
	if ( $choisi ) {
		$h .= er_jnl_detail( $montres[ $choisi ] );
	}
	$h .= '</aside>';
	// Les autres détails attendent ici, pour passer d'un article à l'autre sans recharger.
	foreach ( $montres as $id => $a ) {
		if ( $id !== $choisi ) {
			$h .= '<template id="er-jnl-detail-' . (int) $id . '">' . er_jnl_detail( $a ) . '</template>';
		}
	}
	echo $h . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- échappé morceau par morceau.
}

/* Les gestes ----------------------------------------------------------------------------------------------------- */

// Noter une idée : un brouillon qui n'a qu'un titre, marqué er_idee.
add_action(
	'admin_post_er_jnl_idee',
	function () {
		check_admin_referer( 'er_jnl_idee' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Tu ne peux pas noter d’idée d’article.', 'er-librairie' ) );
		}
		$titre = isset( $_POST['titre'] ) ? sanitize_text_field( wp_unslash( $_POST['titre'] ) ) : '';
		if ( '' !== $titre ) {
			$id = wp_insert_post(
				array(
					'post_type'   => 'post',
					'post_status' => 'draft',
					'post_title'  => $titre,
					'meta_input'  => array( 'er_idee' => '1' ),
				),
				true
			);
			if ( ! is_wp_error( $id ) && function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
				pll_set_post_language( $id, pll_default_language() );
			}
		}
		$onglet = isset( $_POST['onglet'] ) ? sanitize_key( wp_unslash( $_POST['onglet'] ) ) : '';
		wp_safe_redirect( er_jnl_url( array( 'onglet' => 'tout' === $onglet ? '' : $onglet, 'vue' => 'liste', 'idee' => 1 ) ) );
		exit;
	}
);

// Écrire une idée : elle devient un article en cours, et l'éditeur s'ouvre.
add_action(
	'admin_post_er_jnl_ecrire',
	function () {
		$id = isset( $_GET['article'] ) ? absint( $_GET['article'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- le jeton se vérifie juste après.
		check_admin_referer( 'er_jnl_ecrire_' . $id );
		if ( ! $id || 'post' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Cet article ne peut pas être ouvert.', 'er-librairie' ) );
		}
		delete_post_meta( $id, 'er_idee' );
		wp_safe_redirect( (string) get_edit_post_link( $id, 'raw' ) );
		exit;
	}
);

/**
 * Placer un article dans le chemin de fer : un brouillon y prend une date prévue (ou la perd, s'il revient « sans
 * date ») ; un article programmé y change de jour, à la même heure.
 *
 * @param int    $id   L'article.
 * @param string $jour Y-m-d, ou ''.
 * @return array|WP_Error L'article tel que la page le montre.
 */
function er_jnl_placer( $id, $jour ) {
	$p = get_post( $id );
	if ( ! $p || 'post' !== $p->post_type || ! current_user_can( 'edit_post', $id ) ) {
		return new WP_Error( 'er_jnl_interdit', __( 'Tu ne peux pas déplacer cet article.', 'er-librairie' ), array( 'status' => 403 ) );
	}
	if ( '' !== $jour && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $jour ) ) {
		return new WP_Error( 'er_jnl_jour', __( 'Ce jour n’existe pas.', 'er-librairie' ), array( 'status' => 400 ) );
	}
	$fuseau = wp_timezone();
	if ( '' !== $jour && $jour < ( new DateTimeImmutable( 'today', $fuseau ) )->format( 'Y-m-d' ) ) {
		return new WP_Error( 'er_jnl_passe', __( 'Ce jour est passé.', 'er-librairie' ), array( 'status' => 400 ) );
	}
	if ( 'publish' === $p->post_status || 'private' === $p->post_status ) {
		return new WP_Error( 'er_jnl_paru', __( 'Cet article est déjà paru.', 'er-librairie' ), array( 'status' => 400 ) );
	}
	if ( 'future' === $p->post_status ) {
		if ( '' === $jour ) {
			return new WP_Error( 'er_jnl_programme', __( 'Un article programmé garde une date : ouvre-le pour la retirer.', 'er-librairie' ), array( 'status' => 400 ) );
		}
		if ( ! current_user_can( 'publish_posts' ) ) {
			return new WP_Error( 'er_jnl_interdit', __( 'Tu ne peux pas changer la date de parution.', 'er-librairie' ), array( 'status' => 403 ) );
		}
		$avant = new DateTimeImmutable( $p->post_date, $fuseau );
		$apres = new DateTimeImmutable( $jour . ' ' . $avant->format( 'H:i:s' ), $fuseau );
		if ( $apres->getTimestamp() <= time() ) {
			return new WP_Error( 'er_jnl_passe', __( 'Cette heure est passée.', 'er-librairie' ), array( 'status' => 400 ) );
		}
		$fait = wp_update_post(
			array(
				'ID'            => $id,
				'post_date'     => $apres->format( 'Y-m-d H:i:s' ),
				'post_date_gmt' => $apres->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
				'edit_date'     => true,
			),
			true
		);
		if ( is_wp_error( $fait ) ) {
			return $fait;
		}
	} elseif ( '' === $jour ) {
		delete_post_meta( $id, 'er_prevu' );
	} else {
		update_post_meta( $id, 'er_prevu', $jour );
	}
	return er_jnl_article( get_post( $id ), time() );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'er/v1',
			'/journal/placer',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_posts' ),
				'args'                => array(
					'id'   => array(
						'type'     => 'integer',
						'required' => true,
					),
					'jour' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'callback'            => function ( WP_REST_Request $r ) {
					$a = er_jnl_placer( (int) $r['id'], (string) $r['jour'] );
					if ( is_wp_error( $a ) ) {
						return $a;
					}
					return array(
						'id'    => $a['id'],
						'etat'  => $a['etat'],
						'quand' => $a['quand'],
					);
				},
			)
		);
	}
);

/* Les données ---------------------------------------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		// er_idee : une idée ; er_prevu : le jour où l'article doit paraître (Y-m-d) ; er_lettre, er_reseaux : où
		// l'annoncer (la feuille « Publier »). Lus et écrits par l'éditeur.
		foreach ( array( 'er_idee', 'er_prevu', 'er_lettre', 'er_reseaux' ) as $cle ) {
			register_post_meta(
				'post',
				$cle,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => fn( $permis, $cle_meta, $id ) => current_user_can( 'edit_post', $id ),
				)
			);
		}
		// Le crédit d'une photo (« Photo : Anna Petrova », « © Archives YMCA-Press »), sous l'image de une.
		register_post_meta(
			'attachment',
			'er_credit',
			array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => fn( $permis, $cle_meta, $id ) => current_user_can( 'edit_post', $id ),
			)
		);
	}
);

// Ce qui ne vaut plus : une idée qu'on envoie à relire, un jour prévu quand l'article est programmé ou paru.
add_action(
	'transition_post_status',
	function ( $nouveau, $ancien, $p ) {
		if ( 'post' !== $p->post_type || $nouveau === $ancien ) {
			return;
		}
		if ( in_array( $nouveau, array( 'pending', 'future', 'publish' ), true ) ) {
			delete_post_meta( $p->ID, 'er_idee' );
		}
		if ( in_array( $nouveau, array( 'future', 'publish' ), true ) ) {
			delete_post_meta( $p->ID, 'er_prevu' );
		}
	},
	10,
	3
);

// « + » sur un jour du chemin de fer : l'article qu'on commence est prévu ce jour-là.
add_action(
	'load-post-new.php',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification -- un jour, en lecture.
		$jour = isset( $_GET['er_prevu'] ) ? sanitize_text_field( wp_unslash( $_GET['er_prevu'] ) ) : '';
		$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
		// phpcs:enable
		if ( 'post' !== $type || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $jour ) ) {
			return;
		}
		add_action(
			'wp_insert_post',
			function ( $id, $p ) use ( $jour ) {
				if ( 'post' === $p->post_type && 'auto-draft' === $p->post_status ) {
					update_post_meta( $id, 'er_prevu', $jour );
				}
			},
			10,
			2
		);
	}
);

// Le crédit dans la fenêtre des médias, sous la légende.
add_filter(
	'attachment_fields_to_edit',
	function ( $champs, $p ) {
		if ( ! wp_attachment_is_image( $p->ID ) ) {
			return $champs;
		}
		$champs['er_credit'] = array(
			'label' => __( 'Crédit', 'er-librairie' ),
			'input' => 'text',
			'value' => (string) get_post_meta( $p->ID, 'er_credit', true ),
			'helps' => __( 'Photo : Anna Petrova · © Archives YMCA-Press', 'er-librairie' ),
		);
		return $champs;
	},
	10,
	2
);
add_filter(
	'attachment_fields_to_save',
	function ( $p, $champs ) {
		if ( isset( $champs['er_credit'] ) && current_user_can( 'edit_post', $p['ID'] ) ) {
			$credit = sanitize_text_field( $champs['er_credit'] );
			if ( '' === $credit ) {
				delete_post_meta( $p['ID'], 'er_credit' );
			} else {
				update_post_meta( $p['ID'], 'er_credit', $credit );
			}
		}
		return $p;
	},
	10,
	2
);

/* La place dans le menu ------------------------------------------------------------------------------------------ */

// « Articles » mène à cette page ; la liste de WordPress reste derrière « Tous les articles parus » (?classique=1).
add_action(
	'admin_menu',
	function () {
		$GLOBALS['er_jnl_ecran'] = add_submenu_page( 'edit.php', __( 'Articles', 'er-librairie' ), __( 'Articles', 'er-librairie' ), 'edit_posts', 'er-journal', 'er_jnl_page', 0 );
	},
	20
);
add_action(
	'admin_menu',
	function () {
		global $submenu;
		if ( empty( $submenu['edit.php'] ) ) {
			return;
		}
		$garde = array();
		foreach ( $submenu['edit.php'] as $e ) {
			if ( in_array( $e[2] ?? '', array( 'edit.php', 'post-new.php' ), true ) ) {
				continue;
			}
			if ( 'er-journal' === ( $e[2] ?? '' ) ) {
				array_unshift( $garde, $e );
			} else {
				$garde[] = $e;
			}
		}
		$submenu['edit.php'] = $garde; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	},
	999
);
// La liste de WordPress et l'éditeur d'un article gardent « Articles » en gras dans le menu.
add_filter(
	'submenu_file',
	function ( $fichier ) {
		return in_array( $fichier, array( 'edit.php', 'post-new.php' ), true ) ? 'er-journal' : $fichier;
	}
);
add_action(
	'load-edit.php',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- une redirection, en lecture.
		$type = isset( $_GET['post_type'] ) ? $_GET['post_type'] : 'post';
		if ( 'post' !== $type ) {
			return;
		}
		$autres = array_diff( array_keys( $_GET ), array( 'post_type', 'lang' ) );
		// phpcs:enable
		if ( ! $autres ) {
			wp_safe_redirect( er_jnl_url() );
			exit;
		}
	}
);
add_filter(
	'admin_body_class',
	function ( $classes ) {
		global $plugin_page;
		return 'er-journal' === $plugin_page ? $classes . ' er-espace-page er-jnl-page' : $classes;
	}
);
add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( ( $GLOBALS['er_jnl_ecran'] ?? '' ) !== $ecran ) {
			return;
		}
		$base = dirname( __DIR__, 2 ) . '/er-librairie.php';
		wp_enqueue_style( 'er-tableau', plugins_url( 'assets/css/tableau.css', $base ), array( 'er-back-office' ), er_bo_version( 'assets/css/tableau.css' ) );
		wp_enqueue_style( 'er-espace', plugins_url( 'assets/css/espace.css', $base ), array( 'er-back-office', 'er-tableau' ), er_bo_version( 'assets/css/espace.css' ) );
		wp_enqueue_style( 'er-journal', plugins_url( 'assets/css/journal.css', $base ), array( 'er-espace' ), er_bo_version( 'assets/css/journal.css' ) );
		wp_enqueue_script( 'er-journal', plugins_url( 'assets/js/journal.js', $base ), array(), er_bo_version( 'assets/js/journal.js' ), true );
		wp_localize_script(
			'er-journal',
			'erJournal',
			array(
				'placer' => rest_url( 'er/v1/journal/placer' ),
				'jeton'  => wp_create_nonce( 'wp_rest' ),
				'mots'   => array(
					'place'  => __( 'Placé le %s.', 'er-librairie' ),
					'retire' => __( 'Remis sans date.', 'er-librairie' ),
					'erreur' => __( 'Le déplacement n’a pas pu se faire.', 'er-librairie' ),
				),
			)
		);
	}
);
