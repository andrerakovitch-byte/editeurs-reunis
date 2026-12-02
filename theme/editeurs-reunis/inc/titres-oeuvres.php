<?php
/**
 * Les titres des livres en italique dans les titres des rencontres, des articles et des épisodes (2 déc. 2026 : « la
 * plupart des titres de livre du module à la une ne sont pas en italique »). Les titres des livres de la librairie y
 * sont reconnus comme dans les titres liés (er-librairie, liens-livres.php : er_italiques_titres), mais mis en
 * italique sans lien : ces titres sont souvent eux-mêmes des liens. La fiche d'un livre garde son titre tel quel.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le titre d'une rencontre, d'un article ou d'un épisode, en HTML, ses titres d'œuvres en italique.
 *
 * @param string $html Le titre, déjà échappé (il peut porter ses balises).
 */
function er_titre_oeuvres( $html ) {
	return function_exists( 'er_italiques_titres' ) ? er_italiques_titres( $html ) : $html;
}

// Le titre d'une page, d'un article ou d'une rencontre (le bloc Titre de WordPress), sauf sur la fiche d'un livre.
add_filter(
	'render_block_core/post-title',
	function ( $html, $bloc, $instance = null ) {
		$id = $instance && isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_the_ID();
		if ( is_admin() || 'product' === get_post_type( $id ) ) {
			return $html;
		}
		return er_titre_oeuvres( $html );
	},
	20,
	3
);
