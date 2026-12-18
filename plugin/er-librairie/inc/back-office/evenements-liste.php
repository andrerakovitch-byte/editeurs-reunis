<?php
/**
 * La liste des événements au back-office, « M1 · l'agenda et le mois à côté » (18 déc. 2026, Figma, page
 * « Événements — propositions ») : les rencontres à venir en cartes (la date, l'entrée, la jauge des places), les
 * brouillons sans date à part, les rencontres passées par mois ; à droite, le mois en cours et le suivant, les jours
 * de rencontre en pervenche. Pas d'explications à l'écran (André : « on n'a pas trop besoin des explications »).
 *
 * Elle remplace la liste de WordPress, gardée derrière « Toutes les rencontres passées » (?classique=1).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* Ce qui se calcule sans WordPress ------------------------------------------------------------------------------- */

/**
 * Les semaines d'un mois, du lundi au dimanche : sept jours par semaine, 0 pour les cases hors du mois.
 *
 * @param int $annee L'année.
 * @param int $mois  Le mois (1 à 12).
 * @return int[][]
 */
function er_bo_evt_grille( $annee, $mois ) {
	$premier  = new DateTimeImmutable( sprintf( '%04d-%02d-01', $annee, $mois ) );
	$decalage = (int) $premier->format( 'N' ) - 1;
	$jours    = (int) $premier->format( 't' );
	$cases    = array_merge( array_fill( 0, $decalage, 0 ), range( 1, $jours ) );
	while ( count( $cases ) % 7 ) {
		$cases[] = 0;
	}
	return array_chunk( $cases, 7 );
}

/**
 * Un prix d'entrée : « 10 € », « 7,50 € ».
 *
 * @param string|float $prix Le prix.
 */
function er_bo_evt_euros( $prix ) {
	$prix = (float) $prix;
	return number_format( $prix, floor( $prix ) === $prix ? 0 : 2, ',', "\u{202F}" ) . "\u{00A0}€";
}

/**
 * L'entrée, en mots : « Entrée libre », « Gratuite, sur inscription », « Billetterie, 10 € ».
 *
 * @param string $inscription libre, gratuite ou billetterie.
 * @param string $prix        Le prix, pour la billetterie.
 */
function er_bo_evt_entree( $inscription, $prix = '' ) {
	switch ( $inscription ) {
		case 'libre':
			return __( 'Entrée libre', 'er-librairie' );
		case 'gratuite':
			return __( 'Gratuite, sur inscription', 'er-librairie' );
		case 'billetterie':
			return '' !== (string) $prix ? __( 'Billetterie', 'er-librairie' ) . ', ' . er_bo_evt_euros( $prix ) : __( 'Billetterie', 'er-librairie' );
	}
	return '';
}

/**
 * Les places prises : « 21 places réservées sur 60 », « 1 place réservée », « Aucune place réservée sur 50 ».
 *
 * @param int $pris   Les places prises.
 * @param int $places Les places en tout (0 : sans limite).
 */
function er_bo_evt_places( $pris, $places ) {
	$pris = max( 0, (int) $pris );
	if ( 0 === $pris ) {
		$texte = __( 'Aucune place réservée', 'er-librairie' );
	} else {
		/* translators: %d: le nombre de places réservées */
		$texte = sprintf( _n( '%d place réservée', '%d places réservées', $pris, 'er-librairie' ), $pris );
	}
	return $places > 0 ? $texte . ' ' . sprintf( /* translators: %d: le nombre de places */ __( 'sur %d', 'er-librairie' ), (int) $places ) : $texte;
}

/**
 * Le mois en abrégé, à la française : « janv. », « mai », « sept. ».
 *
 * @param int $mois Le mois (1 à 12).
 */
function er_bo_evt_mois_court( $mois ) {
	$noms = array( '', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.' );
	return $noms[ (int) $mois ] ?? '';
}

/**
 * Le jour de la semaine en abrégé : « lun. », « mer. ».
 *
 * @param DateTimeInterface $d La date.
 */
function er_bo_evt_jour_court( $d ) {
	$noms = array( '', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.' );
	return $noms[ (int) $d->format( 'N' ) ];
}

/**
 * Le mois en toutes lettres, avec une capitale : « Décembre 2026 ».
 *
 * @param int $annee L'année.
 * @param int $mois  Le mois.
 */
function er_bo_evt_mois_titre( $annee, $mois ) {
	$noms = array( '', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre' );
	return $noms[ (int) $mois ] . ' ' . (int) $annee;
}

/**
 * L'horaire d'une rencontre : « Mercredi 13 janvier, 19 h – 20 h 30 » (l'année quand ce n'est pas la même que
 * celle d'aujourd'hui, ou passé six mois).
 *
 * @param DateTimeImmutable      $debut      Le début.
 * @param DateTimeImmutable|null $fin        La fin, le même jour.
 * @param DateTimeImmutable|null $maintenant Aujourd'hui.
 */
function er_bo_evt_horaire( $debut, $fin = null, $maintenant = null ) {
	$jours      = array( '', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche' );
	$mois       = array( '', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	$maintenant = $maintenant ? $maintenant : new DateTimeImmutable( 'now', $debut->getTimezone() );
	$loin       = abs( $debut->getTimestamp() - $maintenant->getTimestamp() ) > 183 * DAY_IN_SECONDS;
	$texte      = $jours[ (int) $debut->format( 'N' ) ] . ' ' . ( '1' === $debut->format( 'j' ) ? '1er' : $debut->format( 'j' ) ) . ' ' . $mois[ (int) $debut->format( 'n' ) ]
		. ( $loin ? ' ' . $debut->format( 'Y' ) : '' );
	if ( '00:00' === $debut->format( 'H:i' ) ) {
		return $texte;
	}
	$heure = function ( $d ) {
		return $d->format( 'G' ) . ' h' . ( '00' === $d->format( 'i' ) ? '' : ' ' . $d->format( 'i' ) );
	};
	$texte .= ', ' . $heure( $debut );
	if ( $fin && $fin->format( 'Y-m-d' ) === $debut->format( 'Y-m-d' ) && $fin > $debut ) {
		$texte .= ' – ' . $heure( $fin );
	}
	return $texte;
}

/* Les rencontres ------------------------------------------------------------------------------------------------- */

/**
 * Une seule rencontre par groupe de traductions (Polylang) : celle de la langue par défaut, sinon la première.
 *
 * @param WP_Post[] $rencontres Les rencontres.
 * @return WP_Post[]
 */
function er_bo_evt_une_par_traduction( $rencontres ) {
	if ( ! function_exists( 'pll_get_post_translations' ) || ! function_exists( 'pll_default_language' ) ) {
		return $rencontres;
	}
	$defaut = pll_default_language();
	$garde  = array();
	foreach ( $rencontres as $p ) {
		$groupe = pll_get_post_translations( $p->ID );
		$cle    = $groupe ? min( $groupe ) : $p->ID;
		if ( ! isset( $garde[ $cle ] ) || ( isset( $groupe[ $defaut ] ) && (int) $groupe[ $defaut ] === $p->ID ) ) {
			$garde[ $cle ] = $p;
		}
	}
	return array_values( $garde );
}

/**
 * Les critères de la page : ce qu'on cherche, le cycle.
 *
 * @return array{s: string, cycle: string}
 */
function er_bo_evt_criteres() {
	// phpcs:disable WordPress.Security.NonceVerification -- une recherche, en lecture.
	return array(
		's'     => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
		'cycle' => isset( $_GET['cycle'] ) ? sanitize_title( wp_unslash( $_GET['cycle'] ) ) : '',
	);
	// phpcs:enable
}

/**
 * Les arguments communs des requêtes : la recherche (dans le titre et le texte, et parmi les intervenants), le cycle.
 *
 * @param array $criteres s, cycle.
 */
function er_bo_evt_args( $criteres ) {
	$args = array(
		'post_type'        => ER_EVT,
		'lang'             => '',
		'suppress_filters' => false,
	);
	if ( '' !== $criteres['s'] ) {
		$ids = get_posts(
			array(
				'post_type'   => ER_EVT,
				'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				's'           => $criteres['s'],
				'fields'      => 'ids',
				'numberposts' => 300,
				'lang'        => '',
			)
		);
		$intervenants = get_terms(
			array(
				'taxonomy'   => 'er_intervenant',
				'name__like' => $criteres['s'],
				'fields'     => 'ids',
				'hide_empty' => true,
				'lang'       => '',
			)
		);
		if ( $intervenants && ! is_wp_error( $intervenants ) ) {
			$ids = array_merge(
				$ids,
				get_posts(
					array(
						'post_type'   => ER_EVT,
						'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
						'fields'      => 'ids',
						'numberposts' => 300,
						'lang'        => '',
						'tax_query'   => array( array( 'taxonomy' => 'er_intervenant', 'terms' => $intervenants ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
					)
				)
			);
		}
		$args['post__in'] = $ids ? array_values( array_unique( array_map( 'intval', $ids ) ) ) : array( 0 );
	}
	if ( '' !== $criteres['cycle'] ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'er_cycle', 'field' => 'slug', 'terms' => $criteres['cycle'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return $args;
}

/**
 * Le moment où une rencontre passe dans « Passées » : deux heures après son début (comme er_evt_passee).
 */
function er_bo_evt_seuil() {
	return ( new DateTimeImmutable( 'now', er_evt_fuseau() ) )->modify( '-2 hours' )->format( 'Y-m-d H:i' );
}

/**
 * Les rencontres à venir, publiées ou non, de la plus proche à la plus lointaine.
 *
 * @param array $criteres s, cycle.
 * @return WP_Post[]
 */
function er_bo_evt_a_venir( $criteres ) {
	return er_bo_evt_une_par_traduction(
		get_posts(
			er_bo_evt_args( $criteres ) + array(
				'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'numberposts' => 60,
				'meta_key'    => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'     => 'meta_value',
				'order'       => 'ASC',
				'meta_query'  => array( array( 'key' => 'er_debut', 'value' => er_bo_evt_seuil(), 'compare' => '>=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		)
	);
}

/**
 * Les rencontres sans date (des brouillons, le plus souvent), les dernières modifiées d'abord.
 *
 * @param array $criteres s, cycle.
 * @return WP_Post[]
 */
function er_bo_evt_a_dater( $criteres ) {
	return er_bo_evt_une_par_traduction(
		get_posts(
			er_bo_evt_args( $criteres ) + array(
				'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'numberposts' => 30,
				'orderby'     => 'modified',
				'order'       => 'DESC',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'OR',
					array( 'key' => 'er_debut', 'compare' => 'NOT EXISTS' ),
					array( 'key' => 'er_debut', 'value' => '' ),
				),
			)
		)
	);
}

/**
 * Les dernières rencontres passées, et combien il y en a en tout.
 *
 * @param array $criteres s, cycle.
 * @param int   $n        Combien.
 * @return array{0: WP_Post[], 1: int}
 */
function er_bo_evt_passees( $criteres, $n ) {
	$q = new WP_Query(
		er_bo_evt_args( $criteres ) + array(
			'post_status'    => 'publish',
			'posts_per_page' => $n,
			'meta_key'       => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'meta_value',
			'order'          => 'DESC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => 'er_debut', 'value' => er_bo_evt_seuil(), 'compare' => '<' ),
				array( 'key' => 'er_debut', 'value' => '', 'compare' => '!=' ),
			),
		)
	);
	$posts = er_bo_evt_une_par_traduction( $q->posts );
	return array( $posts, max( count( $posts ), (int) $q->found_posts - ( count( $q->posts ) - count( $posts ) ) ) );
}

/**
 * Les rencontres d'un mois, par jour : [ jour => [ rencontres ] ].
 *
 * @param int $annee L'année.
 * @param int $mois  Le mois.
 * @return array<int, WP_Post[]>
 */
function er_bo_evt_du_mois( $annee, $mois ) {
	$rencontres = er_bo_evt_une_par_traduction(
		get_posts(
			array(
				'post_type'        => ER_EVT,
				'post_status'      => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'numberposts'      => 100,
				'lang'             => '',
				'suppress_filters' => false,
				'meta_key'         => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'          => 'meta_value',
				'order'            => 'ASC',
				'meta_query'       => array( array( 'key' => 'er_debut', 'value' => sprintf( '%04d-%02d-', $annee, $mois ), 'compare' => 'LIKE' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		)
	);
	$jours = array();
	foreach ( $rencontres as $p ) {
		$d = er_evt_date( $p->ID );
		if ( $d ) {
			$jours[ (int) $d->format( 'j' ) ][] = $p;
		}
	}
	return $jours;
}

/* Les adresses --------------------------------------------------------------------------------------------------- */

/**
 * L'adresse de la liste, avec des critères.
 *
 * @param array $args Les paramètres.
 */
function er_bo_evt_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'er-evenements' ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Où l'on modifie une rencontre : le pas à pas pour celles qui viennent et les brouillons, l'éditeur complet pour
 * les rencontres passées (leurs vidéos, leur texte relu).
 *
 * @param WP_Post $p La rencontre.
 */
function er_bo_evt_modifier( $p ) {
	if ( 'publish' === $p->post_status && er_evt_passee( $p->ID ) ) {
		return (string) get_edit_post_link( $p->ID, 'url' );
	}
	return function_exists( 'er_ann_url' ) ? er_ann_url( $p->ID, 1 ) : (string) get_edit_post_link( $p->ID, 'url' );
}

/**
 * La liste des commandes qui contiennent le billet d'une rencontre (« Les inscrits »).
 *
 * @param WC_Product $billet Le billet.
 */
function er_bo_evt_inscrits( $billet ) {
	$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	$args = array( 's' => rawurlencode( $billet->get_name() ) );
	return $hpos
		? add_query_arg( $args + array( 'search-filter' => 'products' ), admin_url( 'admin.php?page=wc-orders' ) )
		: add_query_arg( $args + array( 'post_type' => 'shop_order' ), admin_url( 'edit.php' ) );
}

/* Les morceaux de la page ---------------------------------------------------------------------------------------- */

/**
 * Un texte en russe se balise comme tel.
 *
 * @param string $texte Le texte.
 */
function er_bo_evt_lang( $texte ) {
	return preg_match( '/\p{Cyrillic}/u', $texte ) ? ' lang="ru"' : '';
}

/**
 * Les noms des intervenants, séparés par des virgules.
 *
 * @param int $id La rencontre.
 */
function er_bo_evt_noms( $id ) {
	$noms = wp_get_post_terms( $id, 'er_intervenant', array( 'fields' => 'names' ) );
	return $noms && ! is_wp_error( $noms ) ? implode( ', ', $noms ) : '';
}

/**
 * Au-dessus du titre : la forme et le cycle.
 *
 * @param int $id La rencontre.
 */
function er_bo_evt_surtitre( $id ) {
	$parties = array_filter( array( trim( (string) get_post_meta( $id, 'er_forme', true ) ) ) );
	$cycles  = wp_get_post_terms( $id, 'er_cycle', array( 'fields' => 'names' ) );
	if ( $cycles && ! is_wp_error( $cycles ) ) {
		$parties = array_merge( $parties, $cycles );
	}
	return implode( ' · ', $parties );
}

/**
 * « Brouillon · modifiée par Mélanie ce matin, 9 h 12 ».
 *
 * @param WP_Post $p La rencontre.
 */
function er_bo_evt_brouillon( $p ) {
	$qui   = (int) get_post_meta( $p->ID, '_edit_last', true );
	$quand = er_tableau_quand( (int) get_post_timestamp( $p, 'modified' ), time(), er_evt_fuseau() );
	$etats = array(
		'pending' => __( 'En attente de relecture', 'er-librairie' ),
		'publish' => __( 'En ligne', 'er-librairie' ),
		'future'  => __( 'Programmée', 'er-librairie' ),
		'private' => __( 'Privée', 'er-librairie' ),
	);
	$etat  = $etats[ $p->post_status ] ?? __( 'Brouillon', 'er-librairie' );
	return $etat . ' · ' . ( $qui
		/* translators: 1: le prénom, 2: quand (« ce matin, 9 h 12 ») */
		? sprintf( __( 'modifiée par %1$s %2$s', 'er-librairie' ), er_tdb_prenom( $qui ), $quand )
		/* translators: %s: quand (« ce matin, 9 h 12 ») */
		: sprintf( __( 'modifiée %s', 'er-librairie' ), $quand ) );
}

/**
 * Une rencontre à venir, en carte : la date, la forme et le cycle, le titre, les intervenants, l'horaire et le lieu ;
 * à droite l'entrée et la jauge des places ; dessous, ce qu'on peut en faire.
 *
 * @param WP_Post $p La rencontre.
 */
function er_bo_evt_carte( $p ) {
	$id    = $p->ID;
	$debut = er_evt_date( $id );
	if ( ! $debut ) {
		return er_bo_evt_carte_a_dater( $p );
	}
	$etat   = (string) get_post_meta( $id, 'er_etat', true );
	$lieu   = er_evt_lieu( $id );
	$billet = er_evt_billet( $id );
	$publie = 'publish' === $p->post_status;
	$titre  = get_the_title( $p );
	$quand  = er_bo_evt_horaire( $debut, er_evt_date( $id, 'er_fin' ) ) . ' · ' . ( $lieu ? $lieu : __( 'au centre', 'er-librairie' ) );

	$sur = $publie ? er_bo_evt_surtitre( $id ) : er_bo_evt_brouillon( $p );
	$h   = '<article class="er-evt-carte' . ( $publie ? '' : ' est-brouillon' ) . ( 'annule' === $etat ? ' est-annulee' : '' ) . '">';
	$h  .= '<div class="er-evt-carte__haut"><p class="er-evt-carte__date"><span>' . esc_html( er_bo_evt_jour_court( $debut ) ) . '</span><b>' . esc_html( $debut->format( 'j' ) ) . '</b><span>'
		. esc_html( er_bo_evt_mois_court( (int) $debut->format( 'n' ) ) ) . '</span></p>';
	$h  .= '<div class="er-evt-carte__mots">' . ( $sur ? '<p class="er-evt-carte__sur' . ( $publie ? '' : ' est-discret' ) . '"' . er_bo_evt_lang( $sur ) . '>' . esc_html( $sur ) . '</p>' : '' );
	$h  .= '<h3 class="er-evt-carte__titre"' . er_bo_evt_lang( $titre ) . '><a href="' . esc_url( er_bo_evt_modifier( $p ) ) . '">' . esc_html( $titre ) . '</a></h3>';
	$noms = er_bo_evt_noms( $id );
	$h  .= ( $noms ? '<p class="er-evt-carte__qui"' . er_bo_evt_lang( $noms ) . '>' . esc_html( $noms ) . '</p>' : '' ) . '<p class="er-evt-carte__quand">' . esc_html( $quand ) . '</p></div>';

	$h .= '<div class="er-evt-carte__entree">';
	if ( 'annule' === $etat ) {
		$h .= '<p class="er-evt-carte__etat">' . esc_html__( 'Annulée', 'er-librairie' ) . '</p>';
	} else {
		$inscription = (string) get_post_meta( $id, 'er_inscription', true );
		$entree      = er_bo_evt_entree( $inscription, (string) get_post_meta( $id, 'er_prix', true ) );
		$h          .= $entree ? '<p class="er-evt-carte__entree-nom">' . esc_html( $entree ) . ( 'complet' === $etat ? ' · ' . esc_html__( 'complète', 'er-librairie' ) : '' ) . '</p>' : '';
		if ( $billet && in_array( $inscription, array( 'gratuite', 'billetterie' ), true ) ) {
			$places = (int) get_post_meta( $id, 'er_places', true );
			$pris   = (int) $billet->get_total_sales();
			if ( $places > 0 ) {
				$part = min( 100, (int) round( 100 * $pris / $places ) );
				$h   .= '<span class="er-evt-jauge" role="img" aria-label="' . esc_attr( $part . ' %' ) . '"><span style="width: ' . esc_attr( (string) $part ) . '%"></span></span>';
			}
			$h .= '<p class="er-evt-carte__places">' . esc_html( er_bo_evt_places( $pris, $places ) ) . '</p>';
		}
	}
	$h .= '</div></div>';

	$actions = array( '<a href="' . esc_url( er_bo_evt_modifier( $p ) ) . '">' . esc_html__( 'Modifier', 'er-librairie' ) . '</a>' );
	if ( $publie ) {
		$actions[] = '<a href="' . esc_url( get_permalink( $p ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Voir sur le site', 'er-librairie' ) . ' <span aria-hidden="true">↗</span></a>';
	} else {
		$actions[] = '<a href="' . esc_url( get_preview_post_link( $p ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Aperçu', 'er-librairie' ) . ' <span aria-hidden="true">↗</span></a>';
	}
	if ( $billet && current_user_can( 'edit_shop_orders' ) ) {
		$actions[] = '<a href="' . esc_url( er_bo_evt_inscrits( $billet ) ) . '">' . esc_html__( 'Les inscrits', 'er-librairie' ) . '</a>';
	}
	$actions[] = '<a href="' . esc_url( er_bo_evt_dupliquer_url( $id ) ) . '">' . esc_html__( 'Dupliquer', 'er-librairie' ) . '</a>';
	return $h . '<p class="er-evt-carte__actions">' . implode( '', $actions ) . '</p></article>';
}

/**
 * Une rencontre sans date, en carte pointillée.
 *
 * @param WP_Post $p La rencontre.
 */
function er_bo_evt_carte_a_dater( $p ) {
	$id     = $p->ID;
	$titre  = get_the_title( $p );
	$noms   = er_bo_evt_noms( $id );
	$entree = er_bo_evt_entree( (string) get_post_meta( $id, 'er_inscription', true ), (string) get_post_meta( $id, 'er_prix', true ) );
	$ligne  = implode( ' · ', array_filter( array( $noms, $entree ) ) );
	$fixer  = function_exists( 'er_ann_url' ) ? er_ann_url( $id, 1 ) : (string) get_edit_post_link( $id, 'url' );
	return '<article class="er-evt-carte est-a-dater"><div class="er-evt-carte__haut"><p class="er-evt-carte__sans-date">' . esc_html__( 'date à fixer', 'er-librairie' ) . '</p>'
		. '<div class="er-evt-carte__mots"><p class="er-evt-carte__sur est-discret">' . esc_html( er_bo_evt_brouillon( $p ) ) . '</p>'
		. '<h3 class="er-evt-carte__titre"' . er_bo_evt_lang( $titre ) . '><a href="' . esc_url( $fixer ) . '">' . esc_html( $titre ? $titre : __( '(sans titre)', 'er-librairie' ) ) . '</a></h3>'
		. ( $ligne ? '<p class="er-evt-carte__qui"' . er_bo_evt_lang( $ligne ) . '>' . esc_html( $ligne ) . '</p>' : '' ) . '</div>'
		. '<p class="er-evt-carte__fixer"><a class="button" href="' . esc_url( $fixer ) . '">' . esc_html__( 'Fixer la date', 'er-librairie' ) . '</a></p></div></article>';
}

/**
 * Une rencontre passée, en ligne : la date, le titre et les intervenants, le cycle, la vidéo.
 *
 * @param WP_Post $p La rencontre.
 */
function er_bo_evt_ligne( $p ) {
	$d = er_evt_date( $p->ID );
	if ( ! $d ) {
		return '';
	}
	$titre  = get_the_title( $p );
	$noms   = er_bo_evt_noms( $p->ID );
	$cycles = wp_get_post_terms( $p->ID, 'er_cycle', array( 'fields' => 'names' ) );
	$cycle  = $cycles && ! is_wp_error( $cycles ) ? implode( ', ', $cycles ) : '';
	$video  = er_evt_videos( $p->ID )
		? '<span class="er-evt-ligne__video"><svg width="7" height="9" viewBox="0 0 7 9" aria-hidden="true"><path d="M0 0 L7 4.5 L0 9 Z" fill="currentColor"/></svg>' . esc_html__( 'vidéo', 'er-librairie' ) . '</span>'
		: '';
	$etat   = 'annule' === get_post_meta( $p->ID, 'er_etat', true ) ? ' · ' . esc_html__( 'annulée', 'er-librairie' ) : '';
	return '<li class="er-evt-ligne"><span class="er-evt-ligne__date"><b>' . esc_html( $d->format( 'j' ) ) . '</b> ' . esc_html( er_bo_evt_mois_court( (int) $d->format( 'n' ) ) . ' · ' . er_bo_evt_jour_court( $d ) ) . '</span>'
		. '<span class="er-evt-ligne__mots"><a class="er-evt-ligne__titre" href="' . esc_url( er_bo_evt_modifier( $p ) ) . '"' . er_bo_evt_lang( $titre ) . '>' . esc_html( $titre ) . '</a>' . $etat
		. ( $noms ? '<span class="er-evt-ligne__qui"' . er_bo_evt_lang( $noms ) . '>' . esc_html( $noms ) . '</span>' : '' ) . '</span>'
		. '<span class="er-evt-ligne__cycle' . ( $cycle ? '' : ' est-vide' ) . '"' . er_bo_evt_lang( $cycle ) . '>' . esc_html( $cycle ? $cycle : '—' ) . '</span>'
		. '<span class="er-evt-ligne__marques">' . $video . '</span></li>';
}

/**
 * Un petit calendrier : les jours de rencontre en pervenche (passés : un point), aujourd'hui encadré ; un jour
 * libre à venir mène au pas à pas, la date remplie.
 *
 * @param int                $annee      L'année.
 * @param int                $mois       Le mois.
 * @param DateTimeImmutable  $aujourdhui Aujourd'hui.
 * @param array{0:string,1:string}|null $nav Les adresses du mois d'avant et d'après, pour le premier calendrier.
 */
function er_bo_evt_calendrier( $annee, $mois, $aujourdhui, $nav = null ) {
	$titre = er_bo_evt_mois_titre( $annee, $mois );
	$h     = '<section class="er-mois" aria-label="' . esc_attr( $titre ) . '"><p class="er-mois__tete">';
	if ( $nav ) {
		$h .= '<a href="' . esc_url( $nav[0] ) . '" aria-label="' . esc_attr__( 'Le mois d’avant', 'er-librairie' ) . '">‹</a>';
	}
	$h .= '<span>' . esc_html( $titre ) . '</span>';
	if ( $nav ) {
		$h .= '<a href="' . esc_url( $nav[1] ) . '" aria-label="' . esc_attr__( 'Le mois d’après', 'er-librairie' ) . '">›</a>';
	}
	$h       .= '</p><table class="er-mois__grille"><thead><tr>';
	$initiales = array( 'L' => 'lundi', 'M' => 'mardi', 'M ' => 'mercredi', 'J' => 'jeudi', 'V' => 'vendredi', 'S' => 'samedi', 'D' => 'dimanche' );
	foreach ( $initiales as $i => $jour ) {
		$h .= '<th scope="col"><abbr title="' . esc_attr( $jour ) . '">' . esc_html( trim( $i ) ) . '</abbr></th>';
	}
	$h     .= '</tr></thead><tbody>';
	$jours  = er_bo_evt_du_mois( $annee, $mois );
	$auj    = $aujourdhui->format( 'Y-m-d' );
	$ajout  = current_user_can( 'edit_posts' ) && function_exists( 'er_ann_url' );
	foreach ( er_bo_evt_grille( $annee, $mois ) as $semaine ) {
		$h .= '<tr>';
		foreach ( $semaine as $j ) {
			if ( ! $j ) {
				$h .= '<td></td>';
				continue;
			}
			$date   = sprintf( '%04d-%02d-%02d', $annee, $mois, $j );
			$classe = array( $date === $auj ? 'est-aujourdhui' : '', $date < $auj ? 'est-passe' : '' );
			if ( isset( $jours[ $j ] ) ) {
				$p        = $jours[ $j ][0];
				$titres   = implode( ' · ', array_map( 'get_the_title', $jours[ $j ] ) );
				$classe[] = $date < $auj ? 'a-eu-lieu' : 'a-une-rencontre';
				$h       .= '<td><a class="' . esc_attr( trim( implode( ' ', $classe ) ) ) . '" href="' . esc_url( er_bo_evt_modifier( $p ) ) . '" title="' . esc_attr( $titres ) . '">' . (int) $j . '</a></td>';
			} elseif ( $ajout && $date >= $auj ) {
				$h .= '<td><a class="' . esc_attr( trim( implode( ' ', $classe ) . ' est-libre' ) ) . '" href="' . esc_url( er_ann_url( 0, 1, array( 'date' => $date ) ) ) . '">' . (int) $j . '</a></td>';
			} else {
				$h .= '<td><span class="' . esc_attr( trim( implode( ' ', $classe ) ) ) . '">' . (int) $j . '</span></td>';
			}
		}
		$h .= '</tr>';
	}
	return $h . '</tbody></table></section>';
}

/* La page -------------------------------------------------------------------------------------------------------- */

/**
 * La page « Événements ».
 */
function er_bo_evt_page() {
	$criteres   = er_bo_evt_criteres();
	$cherche    = '' !== $criteres['s'] || '' !== $criteres['cycle'];
	$aujourdhui = new DateTimeImmutable( 'now', er_evt_fuseau() );
	// phpcs:ignore WordPress.Security.NonceVerification -- le mois qu'on regarde.
	$mois = isset( $_GET['mois'] ) && preg_match( '/^\d{4}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['mois'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['mois'] ) ) : $aujourdhui->format( 'Y-m' );
	$m1   = new DateTimeImmutable( $mois . '-01', er_evt_fuseau() );
	$m2   = $m1->modify( '+1 month' );

	echo '<div class="wrap er-evts"><div class="er-evts__tete"><h1>' . esc_html__( 'Événements', 'er-librairie' ) . '</h1>';
	if ( function_exists( 'er_ann_url' ) ) {
		echo '<a class="button button-primary er-evts__annoncer" href="' . esc_url( er_ann_url( 0, 1 ) ) . '">' . esc_html__( 'Annoncer une rencontre', 'er-librairie' ) . '</a>';
	}
	echo '</div>';

	// phpcs:disable WordPress.Security.NonceVerification -- des avis, après une action.
	if ( ! empty( $_GET['publiee'] ) ) {
		$id = absint( $_GET['publiee'] );
		/* translators: %s: le titre de la rencontre */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( '« %s » est en ligne.', 'er-librairie' ), get_the_title( $id ) ) ) . ' <a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Voir sur le site', 'er-librairie' ) . ' ↗</a></p></div>';
	}
	// phpcs:enable

	echo '<div class="er-evts__corps"><div class="er-evts__liste">';
	echo '<form class="er-evts__chercher" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" role="search"><input type="hidden" name="page" value="er-evenements">';
	echo '<label class="screen-reader-text" for="er-evts-s">' . esc_html__( 'Chercher une rencontre', 'er-librairie' ) . '</label>';
	echo '<input type="search" id="er-evts-s" name="s" value="' . esc_attr( $criteres['s'] ) . '" placeholder="' . esc_attr__( 'Chercher une rencontre, un intervenant', 'er-librairie' ) . '">';
	echo '<label class="screen-reader-text" for="er-evts-cycle">' . esc_html__( 'Cycle', 'er-librairie' ) . '</label><select id="er-evts-cycle" name="cycle" data-er-envoyer><option value="">' . esc_html__( 'Tous les cycles', 'er-librairie' ) . '</option>';
	$cycles = get_terms(
		array(
			'taxonomy'   => 'er_cycle',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'lang'       => function_exists( 'pll_default_language' ) ? pll_default_language() : '',
		)
	);
	foreach ( is_wp_error( $cycles ) ? array() : $cycles as $c ) {
		echo '<option value="' . esc_attr( $c->slug ) . '"' . selected( $criteres['cycle'], $c->slug, false ) . er_bo_evt_lang( $c->name ) . '>' . esc_html( $c->name ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput -- er_bo_evt_lang rend un attribut fixe.
	}
	echo '</select><button type="submit" class="button">' . esc_html__( 'Chercher', 'er-librairie' ) . '</button>';
	if ( $cherche ) {
		echo '<a class="er-evts__tout" href="' . esc_url( er_bo_evt_url() ) . '">' . esc_html__( 'Tout revoir', 'er-librairie' ) . '</a>';
	}
	echo '</form>';

	$a_venir = er_bo_evt_a_venir( $criteres );
	echo '<section class="er-evts__partie"><h2>' . esc_html__( 'À venir', 'er-librairie' ) . '</h2>';
	if ( $a_venir ) {
		foreach ( $a_venir as $p ) {
			echo er_bo_evt_carte( $p ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
		}
	} else {
		echo '<p class="er-evts__rien">' . esc_html( $cherche ? __( 'Aucune rencontre à venir ne répond.', 'er-librairie' ) : __( 'Aucune rencontre annoncée.', 'er-librairie' ) ) . '</p>';
	}
	echo '</section>';

	$a_dater = er_bo_evt_a_dater( $criteres );
	if ( $a_dater ) {
		echo '<section class="er-evts__partie"><h2>' . esc_html__( 'À dater', 'er-librairie' ) . '</h2>';
		foreach ( $a_dater as $p ) {
			echo er_bo_evt_carte_a_dater( $p ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
		}
		echo '</section>';
	}

	list( $passees, $total ) = er_bo_evt_passees( $criteres, $cherche ? 40 : 10 );
	$classique               = add_query_arg(
		array(
			'post_type' => ER_EVT,
			'classique' => 1,
		),
		admin_url( 'edit.php' )
	);
	echo '<section class="er-evts__partie"><div class="er-evts__partie-tete"><h2>' . esc_html__( 'Passées', 'er-librairie' ) . '</h2><a href="' . esc_url( $classique ) . '">' . esc_html__( 'Toutes les rencontres passées', 'er-librairie' ) . ' →</a></div>';
	$passees       = array_values( array_filter( $passees, fn( $p ) => (bool) er_evt_date( $p->ID ) ) );
	$mois_en_cours = '';
	foreach ( $passees as $p ) {
		$d = er_evt_date( $p->ID );
		$m = $d->format( 'Y-m' );
		if ( $m !== $mois_en_cours ) {
			echo ( '' === $mois_en_cours ? '' : '</ul>' ) . '<h3 class="er-evts__mois">' . esc_html( er_bo_evt_mois_titre( (int) $d->format( 'Y' ), (int) $d->format( 'n' ) ) ) . '</h3><ul class="er-evts__lignes">';
			$mois_en_cours = $m;
		}
		echo er_bo_evt_ligne( $p ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
	}
	if ( $passees ) {
		echo '</ul>';
		$reste = $total - count( $passees );
		if ( $reste > 0 ) {
			$avant = er_evt_date( end( $passees )->ID )->modify( 'first day of previous month' );
			/* translators: 1: le mois (« Septembre 2026 »), 2: le nombre de rencontres */
			echo '<p class="er-evts__plus"><a href="' . esc_url( $classique ) . '">' . esc_html( sprintf( _n( '%1$s et avant : %2$d rencontre', '%1$s et avant : %2$d rencontres', $reste, 'er-librairie' ), er_bo_evt_mois_titre( (int) $avant->format( 'Y' ), (int) $avant->format( 'n' ) ), $reste ) ) . ' →</a></p>';
		}
	} else {
		echo '<p class="er-evts__rien">' . esc_html__( 'Aucune rencontre passée ne répond.', 'er-librairie' ) . '</p>';
	}
	echo '</section></div>';

	$garder = array_filter( $criteres );
	echo '<aside class="er-evts__cote"><div class="er-evts__calendriers">';
	echo er_bo_evt_calendrier( (int) $m1->format( 'Y' ), (int) $m1->format( 'n' ), $aujourdhui, array( er_bo_evt_url( $garder + array( 'mois' => $m1->modify( '-1 month' )->format( 'Y-m' ) ) ), er_bo_evt_url( $garder + array( 'mois' => $m2->format( 'Y-m' ) ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
	echo er_bo_evt_calendrier( (int) $m2->format( 'Y' ), (int) $m2->format( 'n' ), $aujourdhui ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
	echo '</div></aside></div></div>';
}

/* Dupliquer une rencontre ---------------------------------------------------------------------------------------- */

/**
 * L'adresse qui duplique une rencontre.
 *
 * @param int $id La rencontre.
 */
function er_bo_evt_dupliquer_url( $id ) {
	return wp_nonce_url( add_query_arg( array( 'action' => 'er_evt_dupliquer', 'evenement' => $id ), admin_url( 'admin-post.php' ) ), 'er_evt_dupliquer_' . $id );
}

// Le double est un brouillon sans date : le titre, le texte, l'image, le lieu, l'entrée, le cycle, les intervenants.
add_action(
	'admin_post_er_evt_dupliquer',
	function () {
		$id = isset( $_GET['evenement'] ) ? absint( $_GET['evenement'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- le jeton se vérifie juste après.
		check_admin_referer( 'er_evt_dupliquer_' . $id );
		$p = get_post( $id );
		if ( ! $p || ER_EVT !== $p->post_type || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Cette rencontre ne peut pas être dupliquée.', 'er-librairie' ) );
		}
		$double = wp_insert_post(
			array(
				'post_type'    => ER_EVT,
				'post_status'  => 'draft',
				'post_title'   => $p->post_title,
				'post_content' => $p->post_content,
				'post_excerpt' => $p->post_excerpt,
			),
			true
		);
		if ( is_wp_error( $double ) ) {
			wp_die( esc_html( $double->get_error_message() ) );
		}
		foreach ( array( 'er_lieu', 'er_forme', 'er_langue', 'er_inscription', 'er_prix', 'er_places', 'er_animation', 'er_livres' ) as $cle ) {
			$valeur = get_post_meta( $id, $cle, true );
			if ( '' !== $valeur ) {
				update_post_meta( $double, $cle, $valeur );
			}
		}
		$image = (int) get_post_thumbnail_id( $id );
		if ( $image ) {
			set_post_thumbnail( $double, $image );
		}
		foreach ( array( 'er_cycle', 'er_intervenant' ) as $classement ) {
			wp_set_post_terms( $double, wp_get_post_terms( $id, $classement, array( 'fields' => 'ids' ) ), $classement );
		}
		if ( function_exists( 'pll_get_post_language' ) && function_exists( 'pll_set_post_language' ) && pll_get_post_language( $id ) ) {
			pll_set_post_language( $double, pll_get_post_language( $id ) );
		}
		wp_safe_redirect( function_exists( 'er_ann_url' ) ? er_ann_url( $double, 1, array( 'double' => 1 ) ) : get_edit_post_link( $double, 'url' ) );
		exit;
	}
);

/* La place dans le menu ------------------------------------------------------------------------------------------ */

// « Tous les événements » mène à cette page ; la liste de WordPress reste derrière « Toutes les rencontres passées ».
add_action(
	'admin_menu',
	function () {
		$parent                        = 'edit.php?post_type=' . ER_EVT;
		$GLOBALS['er_bo_evt_ecrans'][] = add_submenu_page( $parent, __( 'Événements', 'er-librairie' ), __( 'Tous les événements', 'er-librairie' ), 'edit_posts', 'er-evenements', 'er_bo_evt_page' );
	},
	20
);

/**
 * Le sous-menu des événements : la liste et l'ajout d'ici en tête, à la place de ceux de WordPress ; le reste
 * (cycles, intervenants…) dans l'ordre de WordPress.
 *
 * @param array[] $entrees Les entrées du sous-menu ([ titre, droit, adresse, … ]).
 * @return array[]
 */
function er_bo_evt_ordre_sous_menu( $entrees ) {
	$tete  = array();
	$reste = array();
	foreach ( $entrees as $e ) {
		$adresse = $e[2] ?? '';
		if ( in_array( $adresse, array( 'edit.php?post_type=' . ER_EVT, 'post-new.php?post_type=' . ER_EVT ), true ) ) {
			continue;
		}
		if ( 'er-evenements' === $adresse ) {
			$tete[0] = $e;
		} elseif ( 'er-annoncer' === $adresse ) {
			$tete[1] = $e;
		} else {
			$reste[] = $e;
		}
	}
	ksort( $tete );
	return array_merge( array_values( $tete ), $reste );
}
add_action(
	'admin_menu',
	function () {
		global $submenu;
		$parent = 'edit.php?post_type=' . ER_EVT;
		if ( ! empty( $submenu[ $parent ] ) ) {
			$submenu[ $parent ] = er_bo_evt_ordre_sous_menu( $submenu[ $parent ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	},
	999
);
// La liste de WordPress et l'éditeur d'une rencontre gardent « Tous les événements » en gras dans le menu.
add_filter(
	'submenu_file',
	function ( $fichier ) {
		if ( 'edit.php?post_type=' . ER_EVT === $fichier ) {
			return 'er-evenements';
		}
		return 'post-new.php?post_type=' . ER_EVT === $fichier ? 'er-annoncer' : $fichier;
	}
);
add_action(
	'load-edit.php',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- une redirection, en lecture.
		if ( ! isset( $_GET['post_type'] ) || ER_EVT !== $_GET['post_type'] ) {
			return;
		}
		$autres = array_diff( array_keys( $_GET ), array( 'post_type', 'lang' ) );
		// phpcs:enable
		if ( ! $autres ) {
			wp_safe_redirect( er_bo_evt_url() );
			exit;
		}
	}
);
add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( ! in_array( $ecran, $GLOBALS['er_bo_evt_ecrans'] ?? array(), true ) ) {
			return;
		}
		wp_enqueue_style( 'er-evenements', plugins_url( 'assets/css/evenements.css', dirname( __DIR__ ) ), array( 'er-back-office' ), er_bo_version( 'assets/css/evenements.css' ) );
		wp_enqueue_script( 'er-evenements', plugins_url( 'assets/js/evenements.js', dirname( __DIR__ ) ), array(), er_bo_version( 'assets/js/evenements.js' ), true );
		if ( isset( $_GET['page'] ) && 'er-annoncer' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_enqueue_media();
		}
	}
);
