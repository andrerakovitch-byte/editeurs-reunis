<?php
/**
 * Livres › ISBN à relever (22 déc. 2026, « oui », André) : à la librairie, le téléphone à la main, les livres en stock
 * qui n'ont pas d'ISBN, un par un. On cherche le livre dans la liste (titre, auteur, éditeur), on passe son code-barres
 * devant l'appareil photo (le lecteur d'« Ajouter un produit », ajout.js : BarcodeDetector, sinon ZXing) ou l'on tape
 * le numéro ; l'ISBN est vérifié (sa clé) et posé. « Pas d'ISBN » pour un livre qui n'en porte pas (les anciens
 * YMCA-Press, beaucoup de brochures) : on ne le cherche plus (er_sans_isbn), les exports le disent. L'année se tape au
 * passage, quand la fiche n'en a pas. Chaque geste s'annule tant que la page est ouverte.
 *
 * Ce qui reste : les notices (notices.py) retrouveront pages, année et sujets à partir des ISBN posés ici.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Un livre n'a pas d'ISBN, de l'aveu de qui l'a eu en main.
 *
 * @param int $id Le livre.
 */
function er_sans_isbn( $id ) {
	return '' !== (string) get_post_meta( (int) $id, 'er_sans_isbn', true );
}

/**
 * Les livres à relever : en stock, sans ISBN, pas marqués « pas d'ISBN », parus depuis 1970 ou sans année (avant,
 * l'ISBN n'existait pas), hors revues, calendriers et objets ; rangés par rayon, puis par titre.
 *
 * @return array[] Chacun : id, titre, auteurs, editeur, annee, rayon, image.
 */
function er_releve_livres() {
	$ids    = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => array( 'publish', 'private' ),
			'numberposts' => -1,
			'fields'      => 'ids',
			'lang'        => '',
		)
	);
	$livres = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p || ! $p->is_in_stock() || '' !== er_isbn( $p ) || er_sans_isbn( $id ) || $p->get_meta( 'er_evenement' ) ) {
			continue;
		}
		$nature = function_exists( 'er_nature_du_livre' ) ? (string) er_nature_du_livre( $id ) : '';
		if ( 'revue' === $nature || ( function_exists( 'er_nature_hors_livre' ) && er_nature_hors_livre( $nature ) ) ) {
			continue;
		}
		$annee = preg_match( '/\b(1[4-9]\d\d|20\d\d)\b/', (string) $p->get_meta( 'er_annee' ), $m ) ? (int) $m[1] : 0;
		if ( $annee && $annee < 1970 ) {
			continue;
		}
		$ed      = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $id ) : array( 'termes' => array(), 'texte' => '' );
		$rayons  = wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'names' ) );
		$auteurs = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
		$image   = wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' );
		$livres[] = array(
			'id'      => (int) $id,
			'titre'   => html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ),
			'auteurs' => is_wp_error( $auteurs ) ? '' : html_entity_decode( implode( ', ', $auteurs ), ENT_QUOTES, 'UTF-8' ),
			'editeur' => html_entity_decode( $ed['termes'] ? $ed['termes'][0]->name : trim( (string) $ed['texte'] ), ENT_QUOTES, 'UTF-8' ),
			'annee'   => $annee,
			'rayon'   => $rayons && ! is_wp_error( $rayons ) ? html_entity_decode( $rayons[0], ENT_QUOTES, 'UTF-8' ) : __( 'Sans rayon', 'er-librairie' ),
			'image'   => $image ? $image : '',
		);
	}
	usort( $livres, fn( $a, $b ) => array( $a['rayon'], remove_accents( mb_strtolower( $a['titre'] ) ) ) <=> array( $b['rayon'], remove_accents( mb_strtolower( $b['titre'] ) ) ) );
	return $livres;
}

/**
 * Pose un ISBN sur un livre : dans le champ GTIN de WooCommerce, ou, si un autre livre l'a déjà (la même édition,
 * neuve et d'occasion), dans er_isbn (fiche.php).
 *
 * @param WC_Product $p    Le livre.
 * @param string     $isbn L'ISBN à 13 chiffres, vérifié.
 * @return string '' ou le titre de l'autre livre qui a le même ISBN.
 */
function er_releve_poser_isbn( $p, $isbn ) {
	$autre = function_exists( 'wc_get_product_id_by_global_unique_id' ) ? (int) wc_get_product_id_by_global_unique_id( $isbn ) : 0;
	if ( $autre && $autre !== $p->get_id() ) {
		$p->update_meta_data( 'er_isbn', $isbn );
		$p->save();
		return html_entity_decode( get_the_title( $autre ), ENT_QUOTES, 'UTF-8' );
	}
	try {
		$p->set_global_unique_id( $isbn );
	} catch ( Exception $e ) {
		$p->update_meta_data( 'er_isbn', $isbn );
	}
	$p->save();
	return '';
}

// Les gestes de l'écran, un par appel : isbn, sans, annuler.
add_action(
	'wp_ajax_er_releve_isbn',
	function () {
		check_ajax_referer( 'er_releve_isbn' );
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$p  = $id ? wc_get_product( $id ) : null;
		if ( ! $p || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( array( 'mot' => __( 'Ce livre n’existe pas, ou vous ne pouvez pas le modifier.', 'er-librairie' ) ), 403 );
		}
		$geste = isset( $_POST['geste'] ) ? sanitize_key( wp_unslash( $_POST['geste'] ) ) : '';
		$annee = isset( $_POST['annee'] ) ? absint( wp_unslash( $_POST['annee'] ) ) : 0;
		if ( $annee >= 1450 && $annee <= (int) gmdate( 'Y' ) + 1 && ! preg_match( '/\d{4}/', (string) $p->get_meta( 'er_annee' ) ) ) {
			$p->update_meta_data( 'er_annee', (string) $annee );
			$p->update_meta_data( 'er_releve_annee', '1' );
			$p->save();
		}
		if ( 'isbn' === $geste ) {
			$isbn = function_exists( 'er_ajout_isbn' ) ? er_ajout_isbn( isset( $_POST['isbn'] ) ? sanitize_text_field( wp_unslash( $_POST['isbn'] ) ) : '' ) : '';
			if ( '' === $isbn ) {
				wp_send_json_error( array( 'mot' => __( 'Ce numéro n’est pas un ISBN : sa clé ne tombe pas juste. Vérifiez-le sur le livre.', 'er-librairie' ) ) );
			}
			if ( '' !== er_isbn( $p ) ) {
				wp_send_json_error( array( 'mot' => __( 'Ce livre a déjà un ISBN.', 'er-librairie' ) ) );
			}
			$autre = er_releve_poser_isbn( $p, $isbn );
			delete_post_meta( $id, 'er_sans_isbn' );
			wp_send_json_success(
				array(
					'isbn' => $isbn,
					/* translators: %s: le titre de l'autre livre. */
					'mot'  => '' !== $autre ? sprintf( __( 'Le même ISBN que « %s » : la même édition, deux fiches.', 'er-librairie' ), $autre ) : '',
				)
			);
		}
		if ( 'sans' === $geste ) {
			update_post_meta( $id, 'er_sans_isbn', gmdate( 'Y-m-d' ) );
			wp_send_json_success( array() );
		}
		if ( 'annuler' === $geste ) {
			// Défaire ce que cette page vient de faire : l'ISBN qu'elle a posé, ou « pas d'ISBN » ; l'année tapée.
			$isbn = isset( $_POST['isbn'] ) ? preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_POST['isbn'] ) ) ) : '';
			if ( '' !== $isbn && er_isbn( $p ) === $isbn ) {
				if ( (string) $p->get_global_unique_id() === $isbn ) {
					$p->set_global_unique_id( '' );
				}
				$p->delete_meta_data( 'er_isbn' );
			}
			if ( $p->get_meta( 'er_releve_annee' ) ) {
				$p->delete_meta_data( 'er_annee' );
				$p->delete_meta_data( 'er_releve_annee' );
			}
			$p->save();
			delete_post_meta( $id, 'er_sans_isbn' );
			wp_send_json_success( array() );
		}
		wp_send_json_error( array( 'mot' => __( 'Geste inconnu.', 'er-librairie' ) ) );
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=product', __( 'ISBN à relever', 'er-librairie' ), __( 'ISBN à relever', 'er-librairie' ), 'edit_products', 'er-releve-isbn', 'er_releve_page' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( 'product_page_er-releve-isbn' !== $ecran ) {
			return;
		}
		$base = plugins_url( '', dirname( __DIR__ ) );
		wp_enqueue_style( 'er-releve-isbn', $base . '/assets/css/releve-isbn.css', wp_style_is( 'er-back-office', 'registered' ) ? array( 'er-back-office' ) : array(), er_bo_version( 'assets/css/releve-isbn.css' ) );
		wp_enqueue_script( 'er-releve-isbn', $base . '/assets/js/releve-isbn.js', array(), er_bo_version( 'assets/js/releve-isbn.js' ), true );
		wp_localize_script(
			'er-releve-isbn',
			'erReleve',
			array(
				'ajax'   => admin_url( 'admin-ajax.php' ),
				'jeton'  => wp_create_nonce( 'er_releve_isbn' ),
				'zxing'  => $base . '/assets/zxing/zxing.min.js?v=0.23.0',
				'livres' => er_releve_livres(),
				'mots'   => array(
					'chercher'    => __( 'Chercher un titre, un auteur, un éditeur', 'er-librairie' ),
					'scanner'     => __( 'Lire le code-barres', 'er-librairie' ),
					'isbn'        => __( 'ISBN', 'er-librairie' ),
					'annee'       => __( 'Année', 'er-librairie' ),
					'poser'       => __( 'Enregistrer', 'er-librairie' ),
					'sans'        => __( 'Pas d’ISBN', 'er-librairie' ),
					'annuler'     => __( 'Annuler', 'er-librairie' ),
					'fait'        => __( 'ISBN posé', 'er-librairie' ),
					'faitSans'    => __( 'Pas d’ISBN : on ne le cherchera plus', 'er-librairie' ),
					'reste'       => __( '%d à relever', 'er-librairie' ),
					'faits'       => __( '%d faits', 'er-librairie' ),
					'rien'        => __( 'Aucun livre ne correspond.', 'er-librairie' ),
					'fermer'      => __( 'Fermer', 'er-librairie' ),
					'visez'       => __( 'Le code-barres dans le cadre', 'er-librairie' ),
					'pasDeCamera' => __( 'Pas d’appareil photo ici : tapez le numéro.', 'er-librairie' ),
					'refus'       => __( 'L’appareil photo est refusé : autorisez-le dans les réglages du navigateur, ou tapez le numéro.', 'er-librairie' ),
					'pasUnIsbn'   => __( 'Ce code n’est pas un ISBN (il ne commence ni par 978 ni par 979).', 'er-librairie' ),
					'cle'         => __( 'La clé ne tombe pas juste : vérifiez les chiffres.', 'er-librairie' ),
					'erreur'      => __( 'Le site n’a pas répondu ; réessayez.', 'er-librairie' ),
				),
			)
		);
	}
);

/**
 * L'écran : le titre, le compte, la recherche ; la liste se construit dans la page (releve-isbn.js).
 */
function er_releve_page() {
	echo '<div class="wrap er-releve">';
	echo '<h1>' . esc_html__( 'ISBN à relever', 'er-librairie' ) . '</h1>';
	echo '<p class="er-releve__intro">' . esc_html__( 'Les livres en stock qui n’ont pas d’ISBN, rangés par rayon. Cherchez le livre, lisez son code-barres ou tapez le numéro au dos ; « Pas d’ISBN » pour un livre qui n’en porte pas. Tapez l’année au passage si elle manque.', 'er-librairie' ) . '</p>';
	echo '<div class="er-releve__app" id="er-releve"><p>' . esc_html__( 'Chargement…', 'er-librairie' ) . '</p></div>';
	echo '<noscript><p>' . esc_html__( 'Cet écran a besoin de JavaScript.', 'er-librairie' ) . '</p></noscript>';
	echo '</div>';
}
