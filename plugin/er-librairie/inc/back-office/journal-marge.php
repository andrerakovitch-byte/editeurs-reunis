<?php
/**
 * La marge de la page d'écriture d'un article (20 déc. 2026 ; Figma, page « La page d'écriture — propositions »,
 * écrans F1 à F6) : à droite du texte, une marge à onglets (Relecture, Notes, Langues, Diffusion, Publication), un
 * rail pour passer de l'une à l'autre (assets/js/journal-editeur.js). « Enregistrer » remplace « Publier » en haut :
 * on publie depuis la marge « Publication », qui montre les créneaux du journal.
 *
 * Ici : les créneaux de parution (les jours de parution des semaines qui viennent, et ce qui y est déjà prévu), l'heure
 * prévue d'un brouillon (er_heure), les mots de la page et le rebaptême des boutons de WordPress.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les créneaux de parution de quelques semaines : chaque semaine, ses jours de parution et ceux où un article est
 * déjà prévu, avec les articles prévus ce jour-là.
 *
 * @param DateTimeImmutable $lundi    Le lundi de la première semaine.
 * @param int               $semaines Combien de semaines.
 * @param int[]             $parution Les jours de parution (1 lundi … 7 dimanche).
 * @param array             $par_jour Les articles prévus, par jour (Y-m-d) : [ [ 'id' => …, 'titre' => … ], … ].
 * @param string            $auj      Aujourd'hui (Y-m-d).
 * @return array[] [ 'titre' => « du 21 au 27 décembre », 'jours' => [ [ 'jour', 'court', 'passe', 'articles' ] ] ].
 */
function er_jnl_creneaux_de( $lundi, $semaines, $parution, $par_jour, $auj ) {
	$courts = er_jnl_mois( true );
	$liste  = array();
	for ( $s = 0; $s < $semaines; $s++ ) {
		$l     = $lundi->modify( '+' . ( 7 * $s ) . ' days' );
		$jours = array();
		foreach ( er_jnl_jours_semaine( $l, $parution, array_keys( $par_jour ) ) as $jour ) {
			$d       = new DateTimeImmutable( $jour, $l->getTimezone() );
			$jours[] = array(
				'jour'     => $jour,
				'court'    => er_jnl_jour_court( $d ) . ' ' . $courts[ (int) $d->format( 'n' ) ],
				'passe'    => $jour < $auj,
				'articles' => array_values( $par_jour[ $jour ] ?? array() ),
			);
		}
		$liste[] = array(
			'titre' => er_jnl_titre_semaine( $l ),
			'jours' => $jours,
		);
	}
	return $liste;
}

/**
 * Les créneaux de parution autour d'un article : cette semaine et les deux suivantes, sans l'article ni ses
 * traductions.
 *
 * @param int $id L'article.
 * @return array[] Voir er_jnl_creneaux_de().
 */
function er_jnl_creneaux( $id ) {
	$fuseau   = wp_timezone();
	$auj      = new DateTimeImmutable( 'today', $fuseau );
	$lundi    = $auj->modify( '-' . ( (int) $auj->format( 'N' ) - 1 ) . ' days' );
	$semaines = 3;
	$fin      = $lundi->modify( '+' . ( 7 * $semaines ) . ' days' );
	$exclus   = array( (int) $id );
	if ( $id && function_exists( 'pll_get_post_translations' ) ) {
		$exclus = array_merge( $exclus, array_map( 'intval', array_values( (array) pll_get_post_translations( $id ) ) ) );
	}
	$posts = get_posts(
		array(
			'post_type'    => 'post',
			'post_status'  => array( 'future', 'publish', 'draft', 'pending' ),
			'numberposts'  => 200,
			'post__not_in' => $exclus,
			'lang'         => '',
		)
	);
	$posts    = function_exists( 'er_jnl_une_par_traduction' ) ? er_jnl_une_par_traduction( $posts ) : $posts;
	$par_jour = array();
	foreach ( $posts as $p ) {
		if ( in_array( $p->post_status, array( 'future', 'publish' ), true ) ) {
			$jour = ( new DateTimeImmutable( '@' . (int) get_post_timestamp( $p ) ) )->setTimezone( $fuseau )->format( 'Y-m-d' );
		} else {
			$jour = (string) get_post_meta( $p->ID, 'er_prevu', true );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $jour ) || $jour < $lundi->format( 'Y-m-d' ) || $jour >= $fin->format( 'Y-m-d' ) ) {
			continue;
		}
		$titre               = html_entity_decode( (string) $p->post_title, ENT_QUOTES, 'UTF-8' );
		$par_jour[ $jour ][] = array(
			'id'    => (int) $p->ID,
			'titre' => '' !== trim( $titre ) ? $titre : __( 'Sans titre', 'er-librairie' ),
		);
	}
	$parution = er_jnl_parution( get_option( 'er_journal_jours', '2,5' ) );
	return er_jnl_creneaux_de( $lundi, $semaines, $parution, $par_jour, $auj->format( 'Y-m-d' ) );
}

/**
 * L'heure prévue d'un brouillon (« 09:00 ») : une heure juste ou une demi-heure, entre 6 h et 23 h 30.
 *
 * @param string $h L'heure.
 * @return string L'heure, ou '' si elle ne va pas.
 */
function er_jnl_heure_prevue( $h ) {
	return preg_match( '/^(0[6-9]|1\d|2[0-3]):(00|30)$/', (string) $h ) ? (string) $h : '';
}

add_action(
	'init',
	function () {
		// L'heure à laquelle un brouillon doit paraître, avec er_prevu (le jour) : la marge « Publication ».
		register_post_meta(
			'post',
			'er_heure',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'er_jnl_heure_prevue',
				'auth_callback'     => fn( $permis, $cle_meta, $id ) => current_user_can( 'edit_post', $id ),
			)
		);
	}
);

// L'heure prévue ne vaut plus quand l'article est programmé ou paru (le jour prévu s'en va de même : journal-liste.php).
add_action(
	'transition_post_status',
	function ( $nouveau, $ancien, $p ) {
		if ( 'post' === $p->post_type && $nouveau !== $ancien && in_array( $nouveau, array( 'future', 'publish' ), true ) ) {
			delete_post_meta( $p->ID, 'er_heure' );
		}
	},
	10,
	3
);

/**
 * Les boutons de WordPress, en haut de la page : « Enregistrer » partout (le brouillon, l'article en attente, l'article
 * paru) ; « Publier… » et « Soumettre à la relecture » s'effacent, la marge « Publication » les remplace. Écrit avant
 * que l'éditeur ne s'ouvre, pour que les boutons naissent avec leur nom.
 */
function er_jnl_marge_script_tete() {
	$enregistrer = wp_json_encode( __( 'Enregistrer', 'er-librairie' ) );
	return '( function () {'
		. 'if ( ! window.wp || ! wp.hooks ) { return; }'
		. 'var noms = { "Save draft": 1, "Save as pending": 1, "Update": 1, "Save": 1 };'
		. 'wp.hooks.addFilter( "i18n.gettext_default", "er/journal-enregistrer", function ( traduit, texte ) {'
		. 'return noms[ texte ] ? ' . $enregistrer . ' : traduit; } );'
		. '}() );';
}

add_action(
	'enqueue_block_editor_assets',
	function () {
		if ( ! function_exists( 'er_jnl_dans_editeur' ) || ! er_jnl_dans_editeur() ) {
			return;
		}
		wp_add_inline_script( 'wp-hooks', er_jnl_marge_script_tete(), 'after' );
	},
	5
);

/**
 * Ce que la marge doit savoir de l'article et du journal.
 *
 * @param WP_Post|null $post L'article.
 * @return array
 */
function er_jnl_marge_donnees( $post ) {
	$id     = $post ? (int) $post->ID : 0;
	$fuseau = wp_timezone();
	// Les numéros de version : ceux que l'éditeur ne donne plus directement.
	$revisions = $id ? wp_get_post_revisions( $id, array( 'fields' => 'ids' ) ) : array();
	$publier   = isset( $_GET['er-publier'] ); // phpcs:ignore WordPress.Security.NonceVerification -- ouvrir la marge « Publication », en lecture.
	return array(
		'creneaux'   => er_jnl_creneaux( $id ),
		'heure'      => $id ? er_jnl_heure_prevue( (string) get_post_meta( $id, 'er_heure', true ) ) : '',
		'decalage'   => (int) $fuseau->getOffset( new DateTimeImmutable( 'now', $fuseau ) ),
		'aujourdhui' => ( new DateTimeImmutable( 'now', $fuseau ) )->format( 'Y-m-d' ),
		'jours'      => array_values( er_jnl_jours( true ) ),
		'joursLongs' => array_values( er_jnl_jours() ),
		'mois'       => array_values( er_jnl_mois() ),
		'moisCourts' => array_values( er_jnl_mois( true ) ),
		'onglet'     => $publier ? 'publication' : '',
		'versions'   => count( (array) $revisions ),
		'comparer'   => $revisions ? admin_url( 'revision.php?revision=' . (int) reset( $revisions ) ) : '',
		'mots'       => array(
			'marge'        => __( 'Marge', 'er-librairie' ),
			'premier'      => __( '1er', 'er-librairie' ),
			'onglets'      => array(
				'relecture'   => __( 'Relecture', 'er-librairie' ),
				'notes'       => __( 'Notes', 'er-librairie' ),
				'langues'     => __( 'Langues', 'er-librairie' ),
				'diffusion'   => __( 'Diffusion', 'er-librairie' ),
				'publication' => __( 'Publication', 'er-librairie' ),
			),
			'tout'         => __( 'tout', 'er-librairie' ),
			'fautes'       => __( 'fautes', 'er-librairie' ),
			'style'        => __( 'style', 'er-librairie' ),
			/* translators: %s: l'heure */
			'reluFautes'   => __( 'relu à %s', 'er-librairie' ),
			'enCours'      => __( 'relecture en cours…', 'er-librairie' ),
			'rienARedire'  => __( 'Rien à redire.', 'er-librairie' ),
			'etats'        => array(
				'brouillon' => __( 'brouillon', 'er-librairie' ),
				'relire'    => __( 'à relire', 'er-librairie' ),
				'programme' => __( 'programmé', 'er-librairie' ),
				'publie'    => __( 'publié', 'er-librairie' ),
			),
			'paraitra'     => __( 'paraîtra', 'er-librairie' ),
			'cetArticle'   => __( 'cet article', 'er-librairie' ),
			'libre'        => __( 'libre', 'er-librairie' ),
			'choisir'      => __( 'Choisir', 'er-librairie' ),
			'autreJour'    => __( 'le jour', 'er-librairie' ),
			'heure'        => __( 'l’heure', 'er-librairie' ),
			'enMemeTemps'  => __( 'en même temps', 'er-librairie' ),
			'dejaParue'    => __( 'déjà parue', 'er-librairie' ),
			'programmee'   => __( 'programmée', 'er-librairie' ),
			'brouillonV'   => __( 'en brouillon', 'er-librairie' ),
			'aRelireV'     => __( 'à relire', 'er-librairie' ),
			'pasTraduite'  => __( 'pas encore traduite', 'er-librairie' ),
			'avantParaitre' => __( 'avant de paraître', 'er-librairie' ),
			'toutEstLa'    => __( 'Titre, chapô, genre, image et crédit', 'er-librairie' ),
			'annonce'      => __( 'Annoncé dans la lettre et sur les réseaux', 'er-librairie' ),
			'annonceLettre' => __( 'Annoncé dans la lettre', 'er-librairie' ),
			'annonceReseaux' => __( 'Annoncé sur les réseaux', 'er-librairie' ),
			'pasAnnonce'   => __( 'Pas encore annoncé', 'er-librairie' ),
			'voir'         => __( 'Voir', 'er-librairie' ),
			/* translators: 1: le jour (« mar. 22 déc. »), 2: l'heure (« 9 h ») */
			'programmer'   => __( 'Programmer pour %1$s, %2$s', 'er-librairie' ),
			'choisirJour'  => __( 'Choisir un jour', 'er-librairie' ),
			'dejaPasse'    => __( 'Ce moment est passé', 'er-librairie' ),
			'publierMaintenant' => __( 'Publier maintenant', 'er-librairie' ),
			/* translators: %s: la date (« mardi 22 décembre, 9 h ») */
			'programmeLe'  => __( 'Programmé pour %s.', 'er-librairie' ),
			/* translators: %s: la date (« mardi 22 décembre, 9 h ») */
			'paruLe'       => __( 'Paru le %s.', 'er-librairie' ),
			'deprogrammer' => __( 'Le repasser en brouillon', 'er-librairie' ),
			'proposer'     => __( 'Proposer à la relecture', 'er-librairie' ),
			'propose'      => __( 'Proposé à la relecture. L’équipe le programmera.', 'er-librairie' ),
			'enregistrement' => __( 'Enregistrement…', 'er-librairie' ),
			'versions'     => __( 'versions', 'er-librairie' ),
			/* translators: %d: un nombre de versions */
			'nVersions'    => __( '%d versions enregistrées', 'er-librairie' ),
			'comparer'     => __( 'Comparer', 'er-librairie' ),
			'aucuneVersion' => __( 'Une seule version pour l’instant.', 'er-librairie' ),
			'lettreReseaux' => __( 'où l’annoncer', 'er-librairie' ),
			'notesEquipe'  => __( 'le mot', 'er-librairie' ),
		),
	);
}
