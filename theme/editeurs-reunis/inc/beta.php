<?php
/**
 * La bêta garde sa vitrine (André, 1er déc. 2026 : « remets en ligne le bloc expo même si l'expo est passée, on s'en
 * fiche c'est la bêta, idem pour Nicolas Werth ») : sur la bêta seulement, quand il n'y a ni exposition en cours ou à
 * venir, ni rencontre à venir, le site montre la dernière exposition et la dernière rencontre passées, comme si elles
 * étaient encore à l'affiche : l'exposition du moment de l'accueil, la barre d'informations, la phrase de l'accueil,
 * l'index, les menus, le rendez-vous des pages de texte. En ligne, rien de tout cela : ce qui est passé est passé.
 *
 * La bêta : l'hébergement de test de Kinsta (*.kinsta.cloud), ou un environnement WordPress de test ou de
 * développement ; le filtre er_beta le force dans un sens ou dans l'autre.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sommes-nous sur la bêta ?
 */
function er_beta() {
	static $beta = null;
	if ( null === $beta ) {
		$hote = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$beta = in_array( wp_get_environment_type(), array( 'staging', 'development', 'local' ), true )
			|| '.kinsta.cloud' === substr( $hote, -13 );
		$beta = (bool) apply_filters( 'er_beta', $beta );
	}
	return $beta;
}

/**
 * La vitrine de la bêta : la dernière exposition (expo) ou la dernière rencontre (rencontre) passée, publiée ; 0 hors de
 * la bêta, ou s'il n'y en a pas.
 *
 * @param string $sorte expo ou rencontre.
 */
function er_beta_vitrine( $sorte ) {
	static $faits = array();
	if ( ! er_beta() ) {
		return 0;
	}
	if ( isset( $faits[ $sorte ] ) ) {
		return $faits[ $sorte ];
	}
	$type = 'expo' === $sorte ? 'er_exposition' : 'er_evenement';
	$cle  = 'expo' === $sorte ? 'er_fin' : 'er_debut';
	$ids  = post_type_exists( $type ) ? get_posts(
		array(
			'post_type'      => $type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'fields'         => 'ids',
			'meta_key'       => $cle, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'meta_value',
			'order'          => 'DESC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => $cle,
					'value'   => wp_date( 'Y-m-d H:i' ),
					'compare' => '<',
				),
				array(
					'key'     => $cle,
					'value'   => '',
					'compare' => '!=',
				),
				array( // Pas une rencontre annulée.
					'relation' => 'OR',
					array(
						'key'     => 'er_etat',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => 'er_etat',
						'value'   => 'annule',
						'compare' => '!=',
					),
				),
			),
		)
	) : array();
	$faits[ $sorte ] = $ids ? (int) $ids[0] : 0;
	return $faits[ $sorte ];
}

/**
 * Cette rencontre est-elle la vitrine de la bêta (passée, mais montrée comme à venir) ?
 *
 * @param int $id La rencontre.
 */
function er_beta_est_vitrine( $id ) {
	return er_beta() && (int) $id && (int) $id === er_beta_vitrine( 'rencontre' );
}
