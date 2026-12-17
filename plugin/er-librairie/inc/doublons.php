<?php
/**
 * Les doublons du catalogue, réunis une fois (17 déc. 2026 : « vérifie les doublons », puis « oui », André, pour les deux
 * cas sûrs relevés par « Chercher les doublons », outils/doublons.py).
 *
 * Une fiche en double est fondue dans celle qu'on garde : ses rayons, ses personnes et ses classements s'ajoutent, ses
 * champs de la librairie (er_…) comblent ceux qui manquent, les paragraphes de sa présentation que l'autre n'a pas
 * passent à la suite, et son adresse mène désormais à la fiche gardée (_wp_old_slug). Elle-même part à la corbeille :
 * les commandes qui la citent la gardent. Les livres sont désignés par leur référence Wix (stable d'un import à l'autre).
 *
 * Et les erreurs d'ISBN du même relevé : un ISBN porté par deux livres différents n'est gardé que par le bon (vérifié chez
 * les libraires), l'autre fiche le perd en attendant le sien.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_DOUBLONS_VERSION = 1;

/**
 * Les fiches à réunir : la référence de la fiche gardée, celle de la fiche fondue.
 *
 * @return array[]
 */
function er_doublons_fusions() {
	return array(
		// « Верность », Евгения Каннак (YMCA-Press, 1992) : même ISBN, même prix ; l'autrice aussi était en double.
		array( 'garder' => 'WIX-8B22F871', 'fondre' => 'WIX-22EADC63' ),
		// « Correspondance avec Alexandre Soljenitsyne et Nadejda Mandelstam », Chalamov (Verdier) : même ISBN, même prix ;
		// on garde le titre entier.
		array( 'garder' => 'WIX-09B0F62B', 'fondre' => 'WIX-BED1DC08' ),
	);
}

/**
 * Les champs à corriger : la référence, le champ, la valeur fautive, la juste (vide : on retire).
 *
 * @return array[]
 */
function er_doublons_corrections() {
	return array(
		// 9782490982448 est l'ISBN du « Roi famine » d'Andreïev (Mesures, trad. André Markowicz, paru le 9 janvier 2024,
		// 176 pages : La Procure, Side) ; la fiche des « Élégies du Nord » le portait aussi.
		array( 'sku' => 'WIX-84C0C3E0', 'champ' => 'isbn', 'avant' => '9782490982448', 'apres' => '' ),
		array( 'sku' => 'WIX-571C6E14', 'champ' => 'er_annee', 'avant' => '2023', 'apres' => '2024' ),
		array( 'sku' => 'WIX-571C6E14', 'champ' => 'er_pages', 'avant' => '192', 'apres' => '176' ),
	);
}

/**
 * Un texte de présentation ramené à sa forme de comparaison.
 *
 * @param string $html Le texte.
 */
function er_doublons_texte( $html ) {
	$t = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}\x{202F}]+/u', ' ', $t ) );
}

/**
 * Les paragraphes de la présentation fondue que la fiche gardée n'a pas (ni son titre, ni un paragraphe déjà présent).
 *
 * @param string $garde Le texte gardé.
 * @param string $fondu Le texte fondu.
 * @param string $titre Le titre de la fiche gardée.
 * @return string Les paragraphes à ajouter, en HTML.
 */
function er_doublons_paragraphes( $garde, $fondu, $titre ) {
	$deja   = mb_strtolower( er_doublons_texte( $garde ), 'UTF-8' );
	$titre  = mb_strtolower( er_doublons_texte( $titre ), 'UTF-8' );
	$ajouts = '';
	foreach ( preg_split( '/<\/p>|<br\s*\/?>|\n\s*\n/i', (string) $fondu ) as $morceau ) {
		$t = er_doublons_texte( $morceau );
		$c = mb_strtolower( $t, 'UTF-8' );
		if ( '' === $t || $c === $titre || false !== mb_strpos( $deja, mb_substr( $c, 0, 60 ) ) ) {
			continue;
		}
		$ajouts .= '<p>' . esc_html( $t ) . '</p>';
		$deja   .= ' ' . $c;
	}
	return $ajouts;
}

/**
 * Fond une fiche dans une autre.
 *
 * @param int $garde_id La fiche gardée.
 * @param int $fondu_id La fiche fondue.
 * @return bool Fait ou non.
 */
function er_doublon_fondre( $garde_id, $fondu_id ) {
	$garde = wc_get_product( $garde_id );
	$fondu = wc_get_product( $fondu_id );
	if ( ! $garde || ! $fondu || (int) $garde_id === (int) $fondu_id ) {
		return false;
	}
	// Les classements de la fiche fondue s'ajoutent à ceux de la fiche gardée.
	$exclus = array( 'product_type', 'product_visibility', 'product_shipping_class', 'language', 'post_translations' );
	foreach ( get_object_taxonomies( 'product' ) as $taxonomie ) {
		if ( in_array( $taxonomie, $exclus, true ) || 0 === strpos( $taxonomie, 'pa_' ) ) {
			continue;
		}
		$ids = wp_get_object_terms( $fondu_id, $taxonomie, array( 'fields' => 'ids' ) );
		if ( $ids && ! is_wp_error( $ids ) ) {
			wp_set_object_terms( $garde_id, array_map( 'intval', $ids ), $taxonomie, true );
		}
	}
	// Les champs de la librairie que la fiche gardée n'a pas.
	foreach ( get_post_meta( $fondu_id ) as $cle => $valeurs ) {
		if ( 0 !== strpos( $cle, 'er_' ) || 'er_nouveaute_depuis' === $cle || '' === (string) $valeurs[0] ) {
			continue;
		}
		if ( '' === (string) get_post_meta( $garde_id, $cle, true ) ) {
			update_post_meta( $garde_id, $cle, maybe_unserialize( $valeurs[0] ) );
		}
	}
	// La présentation, la couverture.
	$garde = wc_get_product( $garde_id );
	$plus  = er_doublons_paragraphes( $garde->get_description(), $fondu->get_description(), $garde->get_name() );
	if ( '' !== $plus ) {
		$garde->set_description( $garde->get_description() . $plus );
	}
	if ( ! $garde->get_image_id() && $fondu->get_image_id() ) {
		$garde->set_image_id( $fondu->get_image_id() );
	}
	$garde->save();
	// L'adresse de la fiche fondue mène à la fiche gardée ; la fiche fondue part à la corbeille.
	$adresse = (string) get_post_field( 'post_name', $fondu_id );
	wp_trash_post( $fondu_id );
	if ( '' !== $adresse ) {
		add_post_meta( $garde_id, '_wp_old_slug', $adresse );
	}
	if ( function_exists( 'er_index_oter' ) ) {
		er_index_oter( 'livre', $fondu_id );
	}
	if ( function_exists( 'er_index_contenu' ) ) {
		er_index_contenu( $garde_id );
	}
	return true;
}

/**
 * Corrige un champ d'une fiche, seulement s'il porte encore la valeur fautive.
 *
 * @param array $c Une correction de er_doublons_corrections().
 * @return bool Fait ou non.
 */
function er_doublons_corriger( $c ) {
	$id = (int) wc_get_product_id_by_sku( $c['sku'] );
	$p  = $id ? wc_get_product( $id ) : null;
	if ( ! $p ) {
		return false;
	}
	if ( 'isbn' === $c['champ'] ) {
		$fait = false;
		if ( method_exists( $p, 'get_global_unique_id' ) && preg_replace( '/\D/', '', (string) $p->get_global_unique_id() ) === $c['avant'] ) {
			$p->set_global_unique_id( $c['apres'] );
			$fait = true;
		}
		if ( preg_replace( '/\D/', '', (string) $p->get_meta( 'er_isbn' ) ) === $c['avant'] ) {
			if ( '' === $c['apres'] ) {
				$p->delete_meta_data( 'er_isbn' );
			} else {
				$p->update_meta_data( 'er_isbn', $c['apres'] );
			}
			$fait = true;
		}
		if ( $fait ) {
			$p->save();
		}
		return $fait;
	}
	if ( trim( (string) $p->get_meta( $c['champ'] ) ) !== $c['avant'] ) {
		return false;
	}
	$p->update_meta_data( $c['champ'], $c['apres'] );
	$p->save();
	return true;
}

add_action(
	'init',
	function () {
		if ( (int) get_option( 'er_doublons_version' ) >= ER_DOUBLONS_VERSION || get_transient( 'er_doublons_verrou' ) || ! function_exists( 'wc_get_product_id_by_sku' ) ) {
			return;
		}
		set_transient( 'er_doublons_verrou', 1, 5 * MINUTE_IN_SECONDS );
		$journal = (array) get_option( 'er_doublons_journal', array() );

		// L'autrice de « Верность », en double : « Е. Каннак » se fond dans « Евгения Каннак ».
		if ( function_exists( 'er_personne_exacte' ) && function_exists( 'er_personne_fondre' ) ) {
			$garde = er_personne_exacte( 'Евгения Каннак' );
			$fondu = er_personne_exacte( 'Е. Каннак' );
			if ( $garde && $fondu && (int) $garde->term_id !== (int) $fondu->term_id ) {
				$journal[] = 'Е. Каннак → Евгения Каннак : ' . er_personne_fondre( $garde, $fondu );
				if ( function_exists( 'er_personnes_cles_perimer' ) ) {
					er_personnes_cles_perimer();
				}
				if ( function_exists( 'er_index_terme' ) ) {
					er_index_terme( $garde->term_id, 'auteur' );
				}
			}
		}

		foreach ( er_doublons_fusions() as $f ) {
			$garde_id = (int) wc_get_product_id_by_sku( $f['garder'] );
			$fondu_id = (int) wc_get_product_id_by_sku( $f['fondre'] );
			if ( $garde_id && $fondu_id && er_doublon_fondre( $garde_id, $fondu_id ) ) {
				$journal[] = $f['fondre'] . ' (' . $fondu_id . ') → ' . $f['garder'] . ' (' . $garde_id . ')';
			}
		}
		foreach ( er_doublons_corrections() as $c ) {
			if ( er_doublons_corriger( $c ) ) {
				$journal[] = $c['sku'] . ' : ' . $c['champ'] . ' ' . $c['avant'] . ' → ' . ( '' === $c['apres'] ? '(vide)' : $c['apres'] );
			}
		}

		update_option( 'er_doublons_journal', $journal, false );
		update_option( 'er_doublons_version', ER_DOUBLONS_VERSION );
		if ( function_exists( 'er_continuer_perimer' ) ) {
			er_continuer_perimer();
		}
		delete_transient( 'er_doublons_verrou' );
	},
	90
);
