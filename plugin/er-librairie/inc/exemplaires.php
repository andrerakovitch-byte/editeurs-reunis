<?php
/**
 * Les exemplaires (23 déc. 2026, le dernier étage du modèle des bibliothèques, IFLA LRM) : non plus « le livre »
 * (l'édition, sa fiche), mais tel volume qu'on a en main, avec ce qui n'appartient qu'à lui : son état, une dédicace,
 * un ex-libris, des annotations, d'où il vient, où il est rangé, s'il est en vente, vendu ou gardé au fonds.
 *
 * Un exemplaire est un contenu caché (Produits › Exemplaires), rattaché à son livre (er_livre). On le saisit depuis
 * l'écran des exemplaires, ou depuis la fiche complète du livre (la boîte « Exemplaires »). Rien n'en sort au public,
 * sauf ce qu'on coche (« Montrer au public » : son état, sa dédicace, son ex-libris, ses annotations) ; jamais d'où il
 * vient ni où il est rangé. Son identifiant pérenne : /id/exemplaire/<n>, qui mène à la page du livre.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_EXEMPLAIRE = 'er_exemplaire';

/**
 * Les champs d'un exemplaire : clé → libellé, genre (texte, long, choix, case), aide, public.
 */
function er_exemplaire_champs() {
	return array(
		'er_etat'        => array( __( 'État', 'er-librairie' ), 'choix', '', true ),
		'er_dedicace'    => array( __( 'Dédicace', 'er-librairie' ), 'long', __( 'Le texte, et qui l’a écrite pour qui : « À Nikita Struve, son ami, A. Soljenitsyne ».', 'er-librairie' ), true ),
		'er_ex_libris'   => array( __( 'Ex-libris', 'er-librairie' ), 'texte', __( 'Le tampon, l’étiquette, le nom à la main.', 'er-librairie' ), true ),
		'er_annotations' => array( __( 'Annotations', 'er-librairie' ), 'long', __( 'Les notes dans les marges, les soulignements : de qui, où.', 'er-librairie' ), true ),
		'er_origine'     => array( __( 'D’où il vient', 'er-librairie' ), 'long', __( 'Ses propriétaires successifs, un don, un achat : pour nous seuls, jamais montré.', 'er-librairie' ), false ),
		'er_statut'      => array( __( 'Statut', 'er-librairie' ), 'choix', '', false ),
		'er_emplacement' => array( __( 'Où il est rangé', 'er-librairie' ), 'texte', __( '« Réserve, étagère 3 » : pour nous seuls.', 'er-librairie' ), false ),
		'er_public'      => array( __( 'Montrer au public', 'er-librairie' ), 'case', __( 'Son état, sa dédicace, son ex-libris et ses annotations, dans ses données (jamais d’où il vient ni où il est rangé).', 'er-librairie' ), false ),
	);
}

/**
 * Les choix d'un champ.
 *
 * @param string $cle er_etat ou er_statut.
 */
function er_exemplaire_choix( $cle ) {
	if ( 'er_etat' === $cle ) {
		return array(
			''           => '—',
			'neuf'       => __( 'Neuf', 'er-librairie' ),
			'tres_bon'   => __( 'Très bon état', 'er-librairie' ),
			'bon'        => __( 'Bon état', 'er-librairie' ),
			'correct'    => __( 'État correct', 'er-librairie' ),
			'use'        => __( 'Usé', 'er-librairie' ),
		);
	}
	return array(
		'vente'   => __( 'En vente', 'er-librairie' ),
		'reserve' => __( 'Réservé', 'er-librairie' ),
		'vendu'   => __( 'Vendu', 'er-librairie' ),
		'fonds'   => __( 'Gardé au fonds', 'er-librairie' ),
	);
}

add_action(
	'init',
	function () {
		register_post_type(
			ER_EXEMPLAIRE,
			array(
				'labels'              => array(
					'name'          => __( 'Exemplaires', 'er-librairie' ),
					'singular_name' => __( 'Exemplaire', 'er-librairie' ),
					'add_new_item'  => __( 'Ajouter un exemplaire', 'er-librairie' ),
					'edit_item'     => __( 'L’exemplaire', 'er-librairie' ),
					'menu_name'     => __( 'Exemplaires', 'er-librairie' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=product',
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'supports'            => array( 'title' ),
				'capability_type'     => 'product',
				'map_meta_cap'        => true,
			)
		);
	}
);

/**
 * Le livre d'un exemplaire.
 *
 * @param int $id L'exemplaire.
 */
function er_exemplaire_livre( $id ) {
	return (int) get_post_meta( $id, 'er_livre', true );
}

/**
 * Les exemplaires d'un livre.
 *
 * @param int $livre Le livre.
 * @return int[]
 */
function er_exemplaires_du_livre( $livre ) {
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'   => ER_EXEMPLAIRE,
				'post_status' => array( 'publish', 'draft', 'private' ),
				'numberposts' => 100,
				'fields'      => 'ids',
				'meta_key'    => 'er_livre', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => (int) $livre, // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		)
	);
}

/* La saisie ------------------------------------------------------------------------------------------------------- */

add_action(
	'add_meta_boxes_' . ER_EXEMPLAIRE,
	function () {
		add_meta_box( 'er-exemplaire', __( 'L’exemplaire', 'er-librairie' ), 'er_exemplaire_boite', ER_EXEMPLAIRE, 'normal', 'high' );
	}
);

/**
 * La boîte d'un exemplaire : son livre, puis ses champs.
 *
 * @param WP_Post $post L'exemplaire.
 */
function er_exemplaire_boite( $post ) {
	wp_nonce_field( 'er_exemplaire', 'er_exemplaire_jeton' );
	$livre = er_exemplaire_livre( $post->ID );
	if ( ! $livre && isset( $_GET['er_livre'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$livre = absint( $_GET['er_livre'] ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	echo '<table class="form-table"><tbody>';
	echo '<tr><th scope="row"><label for="er_livre">' . esc_html__( 'Le livre', 'er-librairie' ) . '</label></th><td>'
		. '<input type="number" min="1" id="er_livre" name="er_livre" value="' . esc_attr( $livre ? (string) $livre : '' ) . '" class="small-text"> '
		. ( $livre ? '<a href="' . esc_url( (string) get_edit_post_link( $livre ) ) . '">' . esc_html( html_entity_decode( get_the_title( $livre ), ENT_QUOTES, 'UTF-8' ) ) . '</a>' : '' )
		. '<p class="description">' . esc_html__( 'Le numéro de sa fiche de livre (dans l’adresse de la fiche).', 'er-librairie' ) . '</p></td></tr>';
	foreach ( er_exemplaire_champs() as $cle => list( $libelle, $genre, $aide ) ) {
		$valeur = (string) get_post_meta( $post->ID, $cle, true );
		echo '<tr><th scope="row"><label for="' . esc_attr( $cle ) . '">' . esc_html( $libelle ) . '</label></th><td>';
		switch ( $genre ) {
			case 'choix':
				echo '<select id="' . esc_attr( $cle ) . '" name="' . esc_attr( $cle ) . '">';
				foreach ( er_exemplaire_choix( $cle ) as $v => $l ) {
					echo '<option value="' . esc_attr( $v ) . '"' . selected( $valeur, $v, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
				break;
			case 'long':
				echo '<textarea id="' . esc_attr( $cle ) . '" name="' . esc_attr( $cle ) . '" rows="3" class="large-text">' . esc_textarea( $valeur ) . '</textarea>';
				break;
			case 'case':
				echo '<label><input type="checkbox" id="' . esc_attr( $cle ) . '" name="' . esc_attr( $cle ) . '" value="1"' . checked( '1', $valeur, false ) . '> ' . esc_html__( 'Oui', 'er-librairie' ) . '</label>';
				break;
			default:
				echo '<input type="text" id="' . esc_attr( $cle ) . '" name="' . esc_attr( $cle ) . '" value="' . esc_attr( $valeur ) . '" class="regular-text">';
		}
		if ( $aide ) {
			echo '<p class="description">' . esc_html( $aide ) . '</p>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

add_action(
	'save_post_' . ER_EXEMPLAIRE,
	function ( $id ) {
		if ( ! isset( $_POST['er_exemplaire_jeton'] ) || ! wp_verify_nonce( sanitize_key( $_POST['er_exemplaire_jeton'] ), 'er_exemplaire' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$livre = isset( $_POST['er_livre'] ) ? absint( $_POST['er_livre'] ) : 0;
		update_post_meta( $id, 'er_livre', 'product' === get_post_type( $livre ) ? $livre : 0 );
		foreach ( er_exemplaire_champs() as $cle => list( , $genre ) ) {
			$brut = isset( $_POST[ $cle ] ) ? wp_unslash( $_POST[ $cle ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			switch ( $genre ) {
				case 'choix':
					$valeur = array_key_exists( $brut, er_exemplaire_choix( $cle ) ) ? $brut : '';
					break;
				case 'long':
					$valeur = sanitize_textarea_field( $brut );
					break;
				case 'case':
					$valeur = '' !== $brut ? '1' : '';
					break;
				default:
					$valeur = sanitize_text_field( $brut );
			}
			update_post_meta( $id, $cle, $valeur );
		}
	}
);

// Sur la fiche complète du livre : ses exemplaires, et de quoi en ajouter un.
add_action(
	'add_meta_boxes_product',
	function ( $post ) {
		add_meta_box(
			'er-exemplaires',
			__( 'Exemplaires', 'er-librairie' ),
			function ( $post ) {
				$liste = er_exemplaires_du_livre( $post->ID );
				if ( ! $liste ) {
					echo '<p class="description">' . esc_html__( 'Aucun exemplaire décrit : un exemplaire, c’est un volume qu’on a en main, avec sa dédicace, son ex-libris, ses annotations.', 'er-librairie' ) . '</p>';
				}
				echo '<ul>';
				foreach ( $liste as $e ) {
					$statut = er_exemplaire_choix( 'er_statut' )[ (string) get_post_meta( $e, 'er_statut', true ) ] ?? '';
					echo '<li><a href="' . esc_url( (string) get_edit_post_link( $e ) ) . '">' . esc_html( get_the_title( $e ) ? get_the_title( $e ) : '#' . $e ) . '</a>' . ( $statut ? ' — ' . esc_html( $statut ) : '' ) . '</li>';
				}
				echo '</ul><p><a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=' . ER_EXEMPLAIRE . '&er_livre=' . (int) $post->ID ) ) . '">' . esc_html__( 'Ajouter un exemplaire', 'er-librairie' ) . '</a></p>';
			},
			'product',
			'side',
			'low'
		);
	}
);

/* Ses données ----------------------------------------------------------------------------------------------------- */

/**
 * Un exemplaire montré au public ? Seulement si on l'a coché, et rattaché à un livre publié.
 *
 * @param int $id L'exemplaire.
 */
function er_exemplaire_public( $id ) {
	$livre = er_exemplaire_livre( $id );
	return '1' === (string) get_post_meta( $id, 'er_public', true ) && $livre && 'publish' === get_post_status( $livre );
}

/**
 * Un exemplaire en JSON-LD (/id/exemplaire/<n>) : un objet unique (IndividualProduct) de tel livre, son état, et ce
 * qu'on a choisi de montrer ; jamais d'où il vient ni où il est rangé.
 *
 * @param WP_Post $p L'exemplaire.
 */
function er_exemplaire_ld( $p ) {
	if ( ! er_exemplaire_public( $p->ID ) ) {
		return array();
	}
	$etat      = (string) get_post_meta( $p->ID, 'er_etat', true );
	$condition = array(
		'neuf'     => 'https://schema.org/NewCondition',
		'tres_bon' => 'https://schema.org/UsedCondition',
		'bon'      => 'https://schema.org/UsedCondition',
		'correct'  => 'https://schema.org/UsedCondition',
		'use'      => 'https://schema.org/DamagedCondition',
	);
	$notes     = array();
	foreach ( array( 'er_etat', 'er_dedicace', 'er_ex_libris', 'er_annotations' ) as $cle ) {
		$v = trim( (string) get_post_meta( $p->ID, $cle, true ) );
		if ( '' !== $v ) {
			$libelle = er_exemplaire_champs()[ $cle ][0];
			$notes[] = $libelle . ' : ' . ( 'er_etat' === $cle ? er_exemplaire_choix( 'er_etat' )[ $v ] ?? $v : $v );
		}
	}
	$livre = er_exemplaire_livre( $p->ID );
	return array_filter(
		array(
			'@type'         => 'IndividualProduct',
			'name'          => html_entity_decode( get_the_title( $livre ), ENT_QUOTES, 'UTF-8' ) . ( $p->post_title ? ' — ' . $p->post_title : '' ),
			'description'   => implode( "\n", $notes ),
			'itemCondition' => $condition[ $etat ] ?? '',
			'isRelatedTo'   => function_exists( 'er_id_uri' ) ? array( '@id' => er_id_uri( 'livre', $livre ) ) : '',
			'url'           => (string) get_permalink( $livre ),
		),
		fn( $v ) => '' !== $v && array() !== $v
	);
}

add_filter(
	'er_id_donnees',
	function ( $d, $genre, $f ) {
		return 'exemplaire' === $genre && $f instanceof WP_Post ? er_exemplaire_ld( $f ) : $d;
	},
	10,
	3
);
