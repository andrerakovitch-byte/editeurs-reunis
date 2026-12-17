<?php
/**
 * Les nouveautés : une mention qui ne dure pas (17 déc. 2026, point 11 de la critique de la bêta : « Nouveauté » est
 * partout, donc ne veut plus rien dire ; « règle la question 11 », André).
 *
 * Sur Wix, le bandeau « Nouveauté » se posait à l'arrivée d'un livre et ne se retirait jamais : à l'import, 118 livres
 * le portaient, parus de 1979 à 2026. Désormais la mention dure six mois. Le jour où un livre la reçoit est noté
 * (er_nouveaute_depuis, AAAA-MM-JJ), et une tâche quotidienne la retire une fois le délai passé : l'équipe n'a qu'à
 * étiqueter les livres qui arrivent.
 *
 * Pour les livres importés, le jour de l'arrivée est inconnu : l'année de parution en tient lieu. Un livre de l'année
 * ou de la précédente garde la mention, pour six mois ; les autres la perdent, y compris ceux dont l'année manque. Ce
 * rattrapage passe une fois ; la liste des livres qui ont perdu la mention est gardée (option er_nouveautes_retirees)
 * pour pouvoir la leur rendre. Un import qui reposerait la mention (un nouvel export de Wix) suit la même règle.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_NOUVEAUTE_MOIS      = 6;
const ER_NOUVEAUTES_VERSION  = 1;
const ER_NOUVEAUTE_DEPUIS    = 'er_nouveaute_depuis';
const ER_NOUVEAUTE_ETIQUETTE = 'nouveaute';

/**
 * Combien de mois un livre reste une nouveauté.
 */
function er_nouveaute_mois() {
	return max( 1, (int) apply_filters( 'er_nouveaute_mois', ER_NOUVEAUTE_MOIS ) );
}

/**
 * L'année de parution d'un livre, la plus récente si le champ en donne plusieurs (« 1972, rééd. 2019 ») ; 0 sinon.
 *
 * @param int $id Le livre.
 */
function er_nouveaute_annee( $id ) {
	preg_match_all( '/\b(1[4-9]\d\d|20\d\d)\b/', (string) get_post_meta( $id, 'er_annee', true ), $m );
	return $m[1] ? max( array_map( 'intval', $m[1] ) ) : 0;
}

/**
 * Un livre paru cette année ou l'an dernier : ce qui tient lieu de date d'arrivée quand on ne la connaît pas.
 *
 * @param int $id Le livre.
 */
function er_nouveaute_parution_recente( $id ) {
	return er_nouveaute_annee( $id ) >= (int) wp_date( 'Y' ) - 1;
}

/**
 * L'identifiant de la mention « Nouveauté » dans les étiquettes, 0 si elle n'existe pas.
 */
function er_nouveaute_terme() {
	$terme = get_term_by( 'slug', ER_NOUVEAUTE_ETIQUETTE, 'product_tag' );
	return $terme ? (int) $terme->term_taxonomy_id : 0;
}

/**
 * Les livres qui portent la mention, dans toutes les langues du site.
 *
 * @param array $en_plus Ce qu'on ajoute à la demande (une meta_query).
 * @return int[]
 */
function er_nouveautes_livres( $en_plus = array() ) {
	return array_map(
		'intval',
		get_posts(
			array_merge(
				array(
					'post_type'      => 'product',
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'lang'           => '',
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'taxonomy' => 'product_tag',
							'field'    => 'slug',
							'terms'    => array( ER_NOUVEAUTE_ETIQUETTE ),
						),
					),
				),
				$en_plus
			)
		)
	);
}

/**
 * Retire la mention d'un livre.
 *
 * @param int $id Le livre.
 */
function er_nouveaute_retirer( $id ) {
	wp_remove_object_terms( $id, ER_NOUVEAUTE_ETIQUETTE, 'product_tag' );
	delete_post_meta( $id, ER_NOUVEAUTE_DEPUIS );
}

// Un livre reçoit la mention : on note le jour. Pendant un import, un livre trop ancien (ou sans année) ne la garde pas.
add_action(
	'set_object_terms',
	function ( $id, $termes, $tt_ids, $taxonomie, $ajout, $anciens ) {
		unset( $termes );
		if ( 'product_tag' !== $taxonomie || 'product' !== get_post_type( $id ) ) {
			return;
		}
		$tt = er_nouveaute_terme();
		if ( ! $tt ) {
			return;
		}
		$avant = in_array( $tt, array_map( 'intval', (array) $anciens ), true );
		$apres = in_array( $tt, array_map( 'intval', (array) $tt_ids ), true ) || ( $ajout && $avant );
		if ( $apres && ! $avant ) {
			if ( doing_action( 'woocommerce_product_import_inserted_product_object' ) && ! er_nouveaute_parution_recente( $id ) ) {
				er_nouveaute_retirer( $id );
				return;
			}
			update_post_meta( $id, ER_NOUVEAUTE_DEPUIS, wp_date( 'Y-m-d' ) );
		} elseif ( $avant && ! $apres ) {
			delete_post_meta( $id, ER_NOUVEAUTE_DEPUIS );
		}
	},
	10,
	6
);

// La mention retirée à la main (ou par la tâche) : la date n'a plus lieu d'être.
add_action(
	'deleted_term_relationships',
	function ( $id, $tt_ids, $taxonomie ) {
		if ( 'product_tag' === $taxonomie && in_array( er_nouveaute_terme(), array_map( 'intval', (array) $tt_ids ), true ) ) {
			delete_post_meta( $id, ER_NOUVEAUTE_DEPUIS );
		}
	},
	10,
	3
);

/**
 * La tâche quotidienne : retire la mention des livres qui l'ont depuis plus de six mois. Un livre étiqueté sans date
 * (avant ce module, ou par une voie qui n'est pas passée par WordPress) prend la date du jour.
 */
function er_nouveautes_expirer() {
	$limite  = wp_date( 'Y-m-d', strtotime( '-' . er_nouveaute_mois() . ' months' ) );
	$retires = 0;
	foreach ( er_nouveautes_livres() as $id ) {
		$depuis = (string) get_post_meta( $id, ER_NOUVEAUTE_DEPUIS, true );
		if ( '' === $depuis ) {
			update_post_meta( $id, ER_NOUVEAUTE_DEPUIS, wp_date( 'Y-m-d' ) );
		} elseif ( $depuis < $limite ) {
			er_nouveaute_retirer( $id );
			++$retires;
		}
	}
	if ( $retires && function_exists( 'er_continuer_perimer' ) ) {
		er_continuer_perimer();
	}
}
add_action( 'er_nouveautes_expirer', 'er_nouveautes_expirer' );

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'er_nouveautes_expirer' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'er_nouveautes_expirer' );
		}
	}
);

// Le rattrapage des livres importés de Wix, une fois.
add_action(
	'init',
	function () {
		if ( (int) get_option( 'er_nouveautes_version' ) >= ER_NOUVEAUTES_VERSION || get_transient( 'er_nouveautes_verrou' ) || ! taxonomy_exists( 'product_tag' ) || ! er_nouveaute_terme() ) {
			return;
		}
		set_transient( 'er_nouveautes_verrou', 1, 5 * MINUTE_IN_SECONDS );
		$retirees = (array) get_option( 'er_nouveautes_retirees', array() );
		$gardees  = 0;
		foreach ( er_nouveautes_livres() as $id ) {
			if ( er_nouveaute_parution_recente( $id ) ) {
				if ( '' === (string) get_post_meta( $id, ER_NOUVEAUTE_DEPUIS, true ) ) {
					update_post_meta( $id, ER_NOUVEAUTE_DEPUIS, wp_date( 'Y-m-d' ) );
				}
				++$gardees;
				continue;
			}
			$retirees[ $id ] = array(
				'titre' => get_the_title( $id ),
				'annee' => er_nouveaute_annee( $id ),
				'le'    => wp_date( 'Y-m-d' ),
			);
			er_nouveaute_retirer( $id );
		}
		update_option( 'er_nouveautes_retirees', $retirees, false );
		update_option( 'er_nouveautes_rattrapage', array( 'gardees' => $gardees, 'retirees' => count( $retirees ), 'le' => wp_date( 'Y-m-d' ) ), false );
		update_option( 'er_nouveautes_version', ER_NOUVEAUTES_VERSION );
		if ( function_exists( 'er_continuer_perimer' ) ) {
			er_continuer_perimer();
		}
		delete_transient( 'er_nouveautes_verrou' );
	},
	85
);
