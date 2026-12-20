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
				'autour'      => __( 'Autour', 'er-librairie' ),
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
			// Autour.
			'liens'        => __( 'liens', 'er-librairie' ),
			'agenda'       => __( 'agenda', 'er-librairie' ),
			'stock'        => __( 'stock', 'er-librairie' ),
			'livresCites'  => __( 'livres du catalogue', 'er-librairie' ),
			'personnesCitees' => __( 'personnes', 'er-librairie' ),
			'dansLaFiche'  => __( 'dans la fiche', 'er-librairie' ),
			'ajouterFiche' => __( 'Ajouter à la fiche', 'er-librairie' ),
			'toutAjouter'  => __( 'Tout ajouter à la fiche', 'er-librairie' ),
			'encyclopedie' => __( 'l’encyclopédie', 'er-librairie' ),
			'ouvrir'       => __( 'Ouvrir', 'er-librairie' ),
			'lecture'      => __( 'lecture du texte…', 'er-librairie' ),
			'rienAutour'   => __( 'Ni livre du catalogue ni personne du site dans le texte.', 'er-librairie' ),
			'aucuneRencontre' => __( 'Pas de rencontre à venir autour de ces livres ni de ces personnes.', 'er-librairie' ),
			// La fiche à gauche, et dans la page.
			'texteDe'      => __( 'Texte', 'er-librairie' ),
			'signature'    => __( 'la signature', 'er-librairie' ),
			'paraitraCol'  => __( 'Paraîtra', 'er-librairie' ),
			'personnesCol' => __( 'Personnes', 'er-librairie' ),
			'sujetsCol'    => __( 'Sujets', 'er-librairie' ),
			'auteurBio'    => __( 'L’auteur', 'er-librairie' ),
			'bioPlace'     => __( 'Quelques lignes sur qui signe le texte. *Un titre* entre astérisques passe en italique.', 'er-librairie' ),
			/* translators: %s: le titre d'un autre article */
			'reprendre'    => __( 'Reprendre sa présentation de « %s »', 'er-librairie' ),
			'finTexte'     => __( 'Prendre la fin du texte', 'er-librairie' ),
			'pasDeDate'    => __( 'pas encore de date', 'er-librairie' ),
			/* translators: %s: la date */
			'paruCourt'    => __( 'paru le %s', 'er-librairie' ),
			/* translators: %s: la date */
			'programmeCourt' => __( 'programmé pour le %s', 'er-librairie' ),
			'genreVide'    => __( 'Genre', 'er-librairie' ),
			'chapo'        => __( 'Le chapô', 'er-librairie' ),
			'choisirImage' => __( 'Choisir l’image de une', 'er-librairie' ),
			'utiliser'     => __( 'Utiliser cette image', 'er-librairie' ),
			'changer'      => __( 'Changer', 'er-librairie' ),
			'retirerImage' => __( 'Retirer', 'er-librairie' ),
			'legende'      => __( 'Légende de la photo', 'er-librairie' ),
			'creditPlace'  => __( 'Photo : …', 'er-librairie' ),
			'notesEquipe'  => __( 'le mot', 'er-librairie' ),
		),
	);
}

/* Autour : ce que l'article cite (les livres du catalogue, les personnes), leur stock, les rencontres à venir -------- */

/**
 * Les livres et les personnes qu'un texte lié cite, dans l'ordre, chacun une fois : les liens qu'y ont posés les titres
 * liés (data-livre) et les noms liés (une adresse en https://er.invalid/personne/…, voir er_jnl_autour()).
 *
 * @param string $html Le texte, ses liens posés.
 * @return array{livres: int[], personnes: int[]}
 */
function er_jnl_autour_lus( $html ) {
	$livres    = array();
	$personnes = array();
	if ( preg_match_all( '#<a class="er-lien-livre"[^>]*\bdata-livre="(\d+)"#', (string) $html, $m ) ) {
		$livres = array_values( array_unique( array_map( 'intval', $m[1] ) ) );
	}
	if ( preg_match_all( '#<a class="er-lien-nom" href="https://er\.invalid/personne/(\d+)"#', (string) $html, $m ) ) {
		$personnes = array_values( array_unique( array_map( 'intval', $m[1] ) ) );
	}
	return array(
		'livres'    => $livres,
		'personnes' => $personnes,
	);
}

/**
 * Ce qu'on sait du stock d'un livre : en stock (et combien, si la boutique les compte), épuisé, en commande.
 *
 * @param string   $statut  instock, outofstock, onbackorder.
 * @param int|null $nombre  Combien, si la boutique les compte.
 * @return array{etat: string, texte: string, alerte: bool}
 */
function er_jnl_stock_texte( $statut, $nombre ) {
	if ( 'outofstock' === $statut ) {
		return array(
			'etat'   => 'epuise',
			'texte'  => __( 'épuisé', 'er-librairie' ),
			'alerte' => true,
		);
	}
	if ( 'onbackorder' === $statut ) {
		return array(
			'etat'   => 'commande',
			'texte'  => __( 'en commande', 'er-librairie' ),
			'alerte' => true,
		);
	}
	if ( null !== $nombre ) {
		return array(
			'etat'   => 'stock',
			/* translators: %d: un nombre d'exemplaires */
			'texte'  => sprintf( _n( '%d exemplaire', '%d exemplaires', max( 1, (int) $nombre ), 'er-librairie' ), (int) $nombre ),
			'alerte' => (int) $nombre <= 1,
		);
	}
	return array(
		'etat'   => 'stock',
		'texte'  => __( 'en stock', 'er-librairie' ),
		'alerte' => false,
	);
}

/**
 * Les rencontres à venir qui touchent aux livres ou aux personnes d'un article : un livre lié à la rencontre, un
 * intervenant qui est l'une des personnes.
 *
 * @param int[] $livres    Les livres.
 * @param int[] $personnes Les personnes (termes « auteur »).
 * @return array[] id, titre, quand, lien.
 */
function er_jnl_rencontres_liees( $livres, $personnes ) {
	if ( ! defined( 'ER_EVT' ) || ( ! $livres && ! $personnes ) ) {
		return array();
	}
	$seuil = function_exists( 'er_bo_evt_seuil' ) ? er_bo_evt_seuil() : gmdate( 'Y-m-d H:i' );
	$ids   = get_posts(
		array(
			'post_type'   => ER_EVT,
			'post_status' => array( 'publish', 'future' ),
			'numberposts' => 60,
			'fields'      => 'ids',
			'lang'        => '',
			'meta_key'    => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
			'meta_query'  => array( array( 'key' => 'er_debut', 'value' => $seuil, 'compare' => '>=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$liees = array();
	foreach ( $ids as $id ) {
		$touche = false;
		foreach ( er_jnl_livres_de( (string) get_post_meta( $id, 'er_livres', true ) ) as $l ) {
			$touche = $touche || in_array( (int) $l['id'], $livres, true );
		}
		$intervenants = wp_get_post_terms( $id, 'er_intervenant' );
		foreach ( is_wp_error( $intervenants ) ? array() : $intervenants as $t ) {
			$auteur = function_exists( 'er_evt_personne' ) ? er_evt_personne( $t ) : null;
			$touche = $touche || ( $auteur && in_array( (int) $auteur->term_id, $personnes, true ) );
		}
		if ( $touche ) {
			$liees[] = array(
				'id'    => (int) $id,
				'titre' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
				'quand' => function_exists( 'er_evt_quand' ) ? er_evt_quand( $id ) : '',
				'lien'  => (string) get_edit_post_link( $id, 'raw' ),
			);
		}
		if ( count( $liees ) >= 4 ) {
			break;
		}
	}
	return $liees;
}

/**
 * Autour d'un article : les livres et les personnes que le site liera dans son texte (les mêmes règles que sur le
 * site : liens-livres.php, liens-personnes.php), le stock de chaque livre, les rencontres à venir qui s'y rattachent.
 *
 * @param string $html Le texte de l'article (ses blocs, le chapô).
 * @return array{livres: array[], personnes: array[], rencontres: array[]}
 */
function er_jnl_autour( $html ) {
	$lie = (string) $html;
	if ( function_exists( 'er_lier_titres' ) ) {
		er_liens_deja( null, true );
		$lie = er_lier_titres( $lie );
	}
	if ( function_exists( 'er_noms_morceau' ) && function_exists( 'er_liens_parcourir' ) ) {
		er_noms_deja( null, true );
		$sommier = er_noms_sommier();
		// L'adresse de chaque nom dit qui il est : on la relit au lieu de chercher la page de la personne.
		$lie = er_liens_parcourir(
			$lie,
			function ( $texte ) use ( $sommier ) {
				return er_noms_morceau( $texte, $sommier, fn( $id ) => 'https://er.invalid/personne/' . (int) $id );
			}
		);
	}
	$lus    = er_jnl_autour_lus( $lie );
	$livres = array();
	foreach ( $lus['livres'] as $id ) {
		$l = er_jnl_livre( $id );
		if ( ! $l ) {
			continue;
		}
		$produit     = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
		$l['stock']  = er_jnl_stock_texte(
			$produit ? (string) $produit->get_stock_status() : 'instock',
			$produit && $produit->managing_stock() ? (int) $produit->get_stock_quantity() : null
		);
		$l['image']  = (string) get_the_post_thumbnail_url( $id, 'thumbnail' );
		$livres[]    = $l;
	}
	$personnes = array();
	foreach ( $lus['personnes'] as $id ) {
		$t = get_term( $id, 'auteur' );
		if ( ! $t || is_wp_error( $t ) ) {
			continue;
		}
		$lien        = get_term_link( $t );
		$personnes[] = array(
			'id'   => (int) $t->term_id,
			'nom'  => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'lien' => is_wp_error( $lien ) ? '' : (string) $lien,
		);
	}
	return array(
		'livres'     => $livres,
		'personnes'  => $personnes,
		'rencontres' => er_jnl_rencontres_liees( $lus['livres'], $lus['personnes'] ),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'er/v1',
			'/journal/autour',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_posts' ),
				'args'                => array(
					'html' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'callback'            => fn( WP_REST_Request $r ) => er_jnl_autour( (string) $r['html'] ),
			)
		);
	}
);

/* L'auteur : la présentation de qui signe l'article (er_bio), sous le texte ----------------------------------------- */

/**
 * La présentation de l'auteur d'un article, telle que le site la montre dans « L'auteur » : un paragraphe par bloc
 * séparé d'une ligne vide, un retour à la ligne gardé ; *un titre* entre astérisques passe en italique.
 *
 * @param string $bio La présentation, en texte.
 * @return string Le HTML.
 */
function er_jnl_bio_html( $bio ) {
	$html = '';
	foreach ( preg_split( '/\R\s*\R/u', trim( (string) $bio ) ) as $paragraphe ) {
		$paragraphe = trim( $paragraphe );
		if ( '' === $paragraphe ) {
			continue;
		}
		// Le texte d'un paragraphe : les guillemets droits restent, pour que wptexturize() les courbe ensuite.
		$t     = preg_replace( '/\*([^*\n]+)\*/u', '<em>$1</em>', htmlspecialchars( $paragraphe, ENT_NOQUOTES, 'UTF-8' ) );
		$html .= '<p>' . preg_replace( '/\R/u', '<br>', $t ) . '</p>';
	}
	return $html;
}

/**
 * La dernière présentation écrite pour la même signature, dans un autre article : on la reprend d'un geste.
 *
 * @param string $signature La signature.
 * @param int    $exclure   L'article qu'on écrit.
 * @return array|null texte, titre (de l'article où on l'a écrite).
 */
function er_jnl_bio_precedente( $signature, $exclure ) {
	$signature = trim( (string) $signature );
	if ( '' === $signature ) {
		return null;
	}
	$ids = get_posts(
		array(
			'post_type'    => 'post',
			'post_status'  => array( 'publish', 'future', 'draft', 'pending' ),
			'numberposts'  => 1,
			'fields'       => 'ids',
			'lang'         => '',
			'post__not_in' => array( (int) $exclure ),
			'orderby'      => 'date',
			'order'        => 'DESC',
			'meta_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'AND',
				array(
					'key'   => 'er_signature',
					'value' => $signature,
				),
				array(
					'key'     => 'er_bio',
					'value'   => '',
					'compare' => '!=',
				),
			),
		)
	);
	if ( ! $ids ) {
		return null;
	}
	return array(
		'texte' => (string) get_post_meta( (int) $ids[0], 'er_bio', true ),
		'titre' => html_entity_decode( get_the_title( (int) $ids[0] ), ENT_QUOTES, 'UTF-8' ),
	);
}

add_action(
	'init',
	function () {
		register_post_meta(
			'post',
			'er_bio',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => fn( $permis, $cle_meta, $id ) => current_user_can( 'edit_post', $id ),
			)
		);
	}
);

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'er/v1',
			'/journal/bio',
			array(
				'methods'             => 'GET',
				'permission_callback' => fn() => current_user_can( 'edit_posts' ),
				'args'                => array(
					'signature' => array(
						'type'    => 'string',
						'default' => '',
					),
					'exclure'   => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
				'callback'            => fn( WP_REST_Request $r ) => er_jnl_bio_precedente( (string) $r['signature'], (int) $r['exclure'] ),
			)
		);
	}
);
