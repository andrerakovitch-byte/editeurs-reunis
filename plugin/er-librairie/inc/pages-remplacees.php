<?php
/**
 * Les pages d'exemple remplacées (André, 10 déc. 2026 : « traiter les pages biographiques et toutes les pages et les
 * mettre en données ») : les maquettes posées telles quelles sur la bêta (er-bascule, donnees/semer.php), avec leurs
 * liens vides, laissent la place à de vraies pages, faites de données.
 *
 * - La biographie d'une personne va dans sa fiche (donnees/personnes/, auteurs-essai.php) : sa page d'auteur est son
 *   article de l'encyclopédie (la règle du 24 nov. 2026). La maquette de l'encyclopédie mène à cette page.
 * - Une maquette qui a déjà sa vraie page (« Une vidéo », depuis les vraies vidéos) mène à celle-ci.
 *
 * Une fois, au passage suivant : la maquette, tant qu'elle est encore la maquette (son bandeau « Page d'exemple »),
 * passe en brouillon (rien n'est effacé, elle se republie d'un clic) ; son adresse mène pour toujours à sa remplaçante.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_PAGES_REMPLACEES_VERSION = 1;

/**
 * Les maquettes remplacées : leur chemin → l'adresse de leur remplaçante (un chemin du site).
 *
 * @return array<string,string>
 */
function er_pages_remplacees() {
	return array(
		'librairie/encyclopedie/soljenitsyne' => '/auteur/alexandre-soljenitsyne/',
		'librairie/encyclopedie/platonov'     => '/auteur/andrei-platonov/',
		'centre-culturel/videos/une-video'    => '/centre-culturel/videos/',
	);
}

/**
 * Une maquette est-elle encore la maquette ? Son bandeau « Page d'exemple » (er-exemple-note).
 *
 * @param WP_Post $page La page.
 */
function er_page_est_maquette( $page ) {
	return $page instanceof WP_Post && false !== strpos( (string) $page->post_content, 'er-exemple-note' );
}

add_action(
	'init',
	function () {
		if ( (int) get_option( 'er_pages_remplacees_version' ) >= ER_PAGES_REMPLACEES_VERSION || get_transient( 'er_pages_remplacees_verrou' ) ) {
			return;
		}
		set_transient( 'er_pages_remplacees_verrou', 1, 60 );
		foreach ( array_keys( er_pages_remplacees() ) as $chemin ) {
			$page = get_page_by_path( $chemin );
			if ( er_page_est_maquette( $page ) && 'publish' === $page->post_status ) {
				wp_update_post(
					array(
						'ID'          => $page->ID,
						'post_status' => 'draft',
					)
				);
			}
		}
		update_option( 'er_pages_remplacees_version', ER_PAGES_REMPLACEES_VERSION );
		delete_transient( 'er_pages_remplacees_verrou' );
	},
	70
);

// L'adresse d'une maquette remplacée mène à sa remplaçante (avant les redirections de la bascule, priorité 9).
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() && ! ( is_page() && er_page_est_maquette( get_queried_object() ) ) ) {
			return;
		}
		$chemin = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
		$pages  = er_pages_remplacees();
		if ( isset( $pages[ $chemin ] ) ) {
			wp_safe_redirect( home_url( $pages[ $chemin ] ), 301 );
			exit;
		}
	},
	8
);
