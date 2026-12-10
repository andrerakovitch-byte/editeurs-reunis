<?php
/**
 * Les corrections du catalogue posées par le code, une fois : une faute relevée dans une fiche, corrigée au passage
 * suivant, seulement si la fiche porte encore la faute (ce que l'équipe a corrigé elle-même n'est pas touché). Les
 * corrections en nombre passent par le recoupement (er-bascule, donnees/corrections-fiches.tsv).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_CORRECTIONS_VERSION = 1;

/**
 * Les corrections : le livre (son identifiant d'adresse), son titre fautif, son titre juste, sa nouvelle adresse
 * (l'ancienne y mène : WordPress la garde dans _wp_old_slug).
 *
 * @return array[]
 */
function er_corrections_catalogue() {
	return array(
		// Relevée le 10 déc. 2026 sur la page d'Andreï Platonov (« corrige les deux erreurs », André).
		array(
			'slug'    => 'l-a-mer-de-jouvence',
			'avant'   => 'L a Mer de jouvence',
			'titre'   => 'La Mer de jouvence',
			'adresse' => 'la-mer-de-jouvence',
		),
	);
}

add_action(
	'init',
	function () {
		if ( (int) get_option( 'er_corrections_version' ) >= ER_CORRECTIONS_VERSION || get_transient( 'er_corrections_verrou' ) ) {
			return;
		}
		set_transient( 'er_corrections_verrou', 1, 60 );
		foreach ( er_corrections_catalogue() as $c ) {
			$livre = get_page_by_path( $c['slug'], OBJECT, 'product' );
			if ( $livre && trim( html_entity_decode( $livre->post_title, ENT_QUOTES, 'UTF-8' ) ) === $c['avant'] ) {
				wp_update_post(
					array(
						'ID'         => $livre->ID,
						'post_title' => $c['titre'],
						'post_name'  => $c['adresse'],
					)
				);
			}
		}
		update_option( 'er_corrections_version', ER_CORRECTIONS_VERSION );
		delete_transient( 'er_corrections_verrou' );
	},
	80
);
