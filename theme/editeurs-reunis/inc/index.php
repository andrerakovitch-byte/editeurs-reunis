<?php
/**
 * L'index de l'accueil : le premier module de la page d'accueil (patterns/une-index.php).
 *
 * Retenu le 25 novembre 2026 (canevas « Une nouvelle page d'accueil, aérée », planche D1 : « code ce module à la
 * place du premier module de l'accueil », André). Deux colonnes : à gauche, les titres de ce que publient les trois
 * maisons, l'un sous l'autre, sobres ; à droite, le livre ou la photo de la ligne en cours, qui reste en place pendant
 * qu'on fait défiler la page (assets/js/une-index.js), avec en bas une seule ligne : ce que la gauche ne dit pas (un
 * éditeur et une langue, une entrée, une durée, une signature), le prix s'il y en a un, un bouton.
 *
 * Trois temps, dans cet ordre (O5, avec le titre courant T4, retenu le 2 déc. 2026 : « T4 code stp ») :
 * « Bientôt », la prochaine rencontre et les deux suivantes ; « Nouveau », la dernière parution d'YMCA-Press (de
 * l'année ou de la précédente), le dernier podcast, les sept dernières nouveautés de la librairie (la mention
 * « nouveauté ») ; « Récemment », les rencontres passées, les vidéos et les articles du journal, les dix plus récents.
 * Tout se lit dans le site à chaque affichage, rien n'est recopié.
 *
 * Le nom du temps est le titre courant : il reste accroché sous l'en-tête tant qu'on lit sa rubrique, puis la suivante
 * le pousse (22-index.css). Un seul mot, sans compte ni flèches, et plus de mois : les dates s'écrivent en entier
 * (« Lundi 30 novembre à 19 h », « 16 novembre »), André, 2 déc.
 *
 * Dans « Nouveautés », pas de « Nouveauté » répété : au-dessus du titre, ce qu'est le livre, en une ligne, son rayon,
 * sa langue, son année, son éditeur, ses pages ; l'auteur en capitales, comme dans la librairie ; et la colonne de
 * droite ne garde que l'image et le bouton, sans rien redire (D7, 2 déc. 2026 : « ok D7 stp »).
 *
 * Au-dessus des autres titres, seulement la date, ou « Podcast » (25 nov. : « enlève
 * rencontre, remplace arrivage par nouveauté ») ; le genre se comprend au bouton (« Réserver ma place », « Lire »…).
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le jour, en entier : « 16 novembre », « 1er décembre » ; l'année en plus quand ce n'est pas celle-ci (« 16 novembre
 * 2025 »). Ailleurs qu'en français, le format long de la langue (les mois ne sont plus des titres : 2 déc. 2026).
 *
 * @param int $ts Le moment.
 */
function er_index_jour( $ts ) {
	$fuseau = new DateTimeZone( 'Europe/Paris' );
	$d      = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $fuseau );
	$annee  = $d->format( 'Y' ) !== wp_date( 'Y', null, $fuseau );
	if ( 'fr' !== substr( determine_locale(), 0, 2 ) ) {
		return $annee
			? wp_date( _x( 'F j, Y', 'date d’une ligne de l’index de l’accueil, une autre année', 'editeurs-reunis' ), $ts, $fuseau )
			: wp_date( _x( 'F j', 'date d’une ligne de l’index de l’accueil', 'editeurs-reunis' ), $ts, $fuseau );
	}
	$mois = array( 1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	$j    = (int) $d->format( 'j' );
	return ( 1 === $j ? '1er' : $j ) . "\u{00A0}" . $mois[ (int) $d->format( 'n' ) ] . ( $annee ? ' ' . $d->format( 'Y' ) : '' );
}

/**
 * Le jour et l'heure d'une rencontre à venir, en entier, avec sa capitale : « Lundi 30 novembre à 19 h ».
 *
 * @param int $id La rencontre.
 * @param int $ts Son début, si la date manque au format de la barre d'informations.
 */
function er_index_quand_rencontre( $id, $ts ) {
	$quand = function_exists( 'er_info_quand' ) ? er_info_quand( $id ) : '';
	if ( '' === $quand ) {
		return $ts ? er_index_jour( $ts ) : '';
	}
	return mb_strtoupper( mb_substr( $quand, 0, 1 ) ) . mb_substr( $quand, 1 );
}

/**
 * Comment montrer une image : « livre » (posée au centre, avec une ombre) pour ce qui est plus haut que large, une
 * couverture ou une affiche ; « photo » (de bord à bord) sinon.
 *
 * @param int $image L'image (pièce jointe).
 */
function er_index_vue( $image ) {
	$src = $image ? wp_get_attachment_image_src( $image, 'medium' ) : false;
	if ( ! $src ) {
		return 'aucune';
	}
	return (int) $src[2] > 1.15 * (int) $src[1] ? 'livre' : 'photo';
}

/**
 * Une ligne de l'index, avec ce qu'il faut par défaut.
 *
 * @param array $ligne Les champs.
 */
function er_index_ligne( $ligne ) {
	return $ligne + array(
		'maison'      => 'centre',
		'quand'       => '',
		'ts'          => 0,
		'titre'       => '',
		'lien'        => '',
		'image'       => 0,
		'vue'         => 'aucune',
		'produit'     => null, // Pour la couverture typographique.
		'legende'     => array(),
		'prix'        => '',
		'action'      => '',
		'action_lien' => '',
		'grand'       => false,
		'vue_sur'     => '', // Sans image, en haut de l'aplat : « Podcast · à livre ouvert » (P1).
	);
}

/**
 * Ce qu'est un livre, en un mot : le plus précis de ses rayons, un rayon de genre ou de thème plutôt qu'une époque
 * (« Roman » plutôt que « Les contemporains » : les groupes de sous-rayons du menu, la méta « er_groupe »), au
 * singulier quand le rayon est un pluriel de genre (« Romans », « Essais »).
 *
 * @param int $id Le livre.
 */
function er_index_rayon( $id ) {
	$termes = get_the_terms( $id, 'product_cat' );
	if ( ! $termes || is_wp_error( $termes ) ) {
		return '';
	}
	$non_classe = (int) get_option( 'default_product_cat' );
	$temps      = array( 'Par époque', 'Par période', 'Par âge' );
	$meilleur   = null;
	$score      = null;
	foreach ( $termes as $t ) {
		if ( (int) $t->term_id === $non_classe ) {
			continue;
		}
		$groupe = (string) get_term_meta( $t->term_id, 'er_groupe', true );
		$rang   = 'Par genre' === $groupe ? 0 : ( in_array( $groupe, $temps, true ) ? 2 : 1 );
		$s      = array( $rang, -count( get_ancestors( $t->term_id, 'product_cat', 'taxonomy' ) ) );
		if ( null === $score || $s < $score ) {
			$meilleur = $t;
			$score    = $s;
		}
	}
	if ( ! $meilleur ) {
		return '';
	}
	$singuliers = array(
		'romans'           => _x( 'Roman', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' ),
		'romans-jeunesse'  => _x( 'Roman', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' ),
		'essais'           => _x( 'Essai', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' ),
		'biographies'      => _x( 'Biographie', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' ),
		'recit-de-voyage'  => _x( 'Récit de voyage', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' ),
		'albums'           => _x( 'Album', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' ),
		'dictionnaires'    => _x( 'Dictionnaire', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' ),
		'guides-de-voyage' => _x( 'Guide de voyage', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' ),
		'livres-audio'     => _x( 'Livre audio', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' ),
	);
	return isset( $singuliers[ $meilleur->slug ] ) ? $singuliers[ $meilleur->slug ] : html_entity_decode( $meilleur->name, ENT_QUOTES, 'UTF-8' );
}

/**
 * Un livre des nouveautés (D7, 2 déc. 2026 : « ok D7 stp ») : au-dessus du titre, ce qu'en dit sa fiche, en une ligne,
 * son rayon, sa langue, « en poche », son année, son éditeur, ses pages (« Poésie · bilingue russe-français · 1999 ·
 * Éditions Circé · 353 pages ») ; l'auteur en capitales, comme dans la librairie ; à droite, l'image seule et « Voir
 * le livre » : rien n'y redit la gauche (ni prix ni panier sur l'accueil, 28 nov. 2026 : plus sérieux, moins commerce).
 *
 * @param WC_Product $produit Le livre.
 */
function er_index_livre( $produit ) {
	$id      = $produit->get_id();
	$ed      = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $id ) : array( 'termes' => array(), 'texte' => (string) $produit->get_meta( 'er_editeur' ) );
	$editeur = $ed['termes'] ? $ed['termes'][0]->name : trim( wp_strip_all_tags( $ed['texte'] ) );
	$editeur = html_entity_decode( $editeur, ENT_QUOTES, 'UTF-8' );
	$ymca    = (bool) preg_match( '/ymca|имка/iu', $editeur );
	$fr      = 'fr' === substr( determine_locale(), 0, 2 );
	$langues = wp_get_post_terms( $id, 'langue', array( 'fields' => 'names' ) );
	$langue  = '';
	if ( $langues && ! is_wp_error( $langues ) ) {
		$langue = mb_strtolower( html_entity_decode( $langues[0], ENT_QUOTES, 'UTF-8' ), 'UTF-8' );
		$langue = $fr && false === strpos( $langue, ' ' ) && false === strpos( $langue, 'bilingue' ) ? 'en ' . $langue : $langue;
	}
	$details = array( er_index_rayon( $id ), $langue );
	if ( 'poche' === mb_strtolower( trim( (string) $produit->get_meta( 'er_format' ) ), 'UTF-8' ) ) {
		$details[] = _x( 'en poche', 'un livre, dans l’index de l’accueil', 'editeurs-reunis' );
	}
	$details[] = trim( (string) $produit->get_meta( 'er_annee' ) );
	$details[] = $editeur;
	$pages     = (int) $produit->get_meta( 'er_pages' );
	if ( $pages ) {
		/* translators: %s: un nombre de pages */
		$details[] = sprintf( _n( '%s page', '%s pages', $pages, 'editeurs-reunis' ), number_format_i18n( $pages ) );
	}
	$details = array_values( array_filter( $details, fn( $d ) => '' !== $d ) );
	if ( $details ) {
		$details[0] = mb_strtoupper( mb_substr( $details[0], 0, 1 ) ) . mb_substr( $details[0], 1 );
	}
	$titre   = wptexturize( $produit->get_name() );
	$auteurs = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
	$auteurs = is_array( $auteurs ) ? array_slice( $auteurs, 0, 2 ) : array();
	$ru      = preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '';
	$image   = (int) $produit->get_image_id();
	$typo    = function_exists( 'er_couverture_a_remplacer' ) && er_couverture_a_remplacer( $produit );
	return er_index_ligne(
		array(
			'maison'      => $ymca ? 'ymca' : 'librairie',
			'quand'       => $details ? implode( ' · ', $details ) : __( 'Nouveauté', 'editeurs-reunis' ),
			'ts'          => (int) get_post_time( 'U', true, $id ),
			'titre'       => '<em' . $ru . '>' . esc_html( $titre ) . '</em>' . ( $auteurs ? ' <span class="er-index-qui est-auteur">' . esc_html( implode( ', ', $auteurs ) ) . '</span>' : '' ),
			'lien'        => get_permalink( $id ),
			'image'       => $typo ? 0 : $image,
			'vue'         => $typo || ! $image ? 'typo' : 'livre',
			'produit'     => $produit,
			'legende'     => array(), // Tout est à gauche : la droite garde son image en plein (D7).
			'action'      => __( 'Voir le livre', 'editeurs-reunis' ),
			'action_lien' => get_permalink( $id ),
		)
	);
}

/**
 * Une rencontre : à venir, son entrée et sa langue, « Réserver ma place » ; passée, sa langue, « Revoir » si elle a
 * un enregistrement. Sans affiche, la couverture du premier livre lié, dite en bas.
 *
 * @param WP_Post $p       La rencontre.
 * @param bool    $a_venir À venir.
 */
function er_index_rencontre( $p, $a_venir ) {
	$id    = $p->ID;
	$debut = function_exists( 'er_evt_date' ) ? er_evt_date( $id ) : null;
	$etat  = (string) get_post_meta( $id, 'er_etat', true );
	$image = (int) get_post_thumbnail_id( $id );
	$parts = array();
	if ( ! $image && function_exists( 'wc_get_product' ) ) {
		foreach ( array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $id, 'er_livres', true ) ) ) ) as $ref ) {
			$livre = wc_get_product( ctype_digit( $ref ) ? (int) $ref : wc_get_product_id_by_sku( $ref ) );
			if ( $livre && 'publish' === $livre->get_status() && $livre->get_image_id() ) {
				$image = (int) $livre->get_image_id();
				$ed    = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $livre->get_id() ) : array( 'termes' => array(), 'texte' => '' );
				$ed    = $ed['termes'] ? $ed['termes'][0]->name : trim( wp_strip_all_tags( $ed['texte'] ) );
				/* translators: %s: le titre du livre lié à la rencontre (en italique). */
				$parts[] = sprintf( __( 'Le livre : %s', 'editeurs-reunis' ), '<em>' . esc_html( wptexturize( $livre->get_name() ) ) . '</em>' . ( $ed ? ' (' . esc_html( $ed ) . ')' : '' ) );
				break;
			}
		}
	}
	$prix   = '';
	$action = __( 'La rencontre', 'editeurs-reunis' );
	$lien   = get_permalink( $id );
	if ( 'annule' === $etat ) {
		$parts[] = esc_html__( 'Annulée', 'editeurs-reunis' );
	} elseif ( $a_venir ) {
		$inscription = (string) get_post_meta( $id, 'er_inscription', true );
		$billet      = function_exists( 'er_evt_billet' ) ? er_evt_billet( $id ) : null;
		if ( 'complet' === $etat || ( $billet && ! $billet->is_in_stock() ) ) {
			$parts[] = esc_html__( 'Complet', 'editeurs-reunis' );
		} elseif ( 'billetterie' === $inscription ) {
			$tarif = (string) get_post_meta( $id, 'er_prix', true );
			$prix  = '' !== $tarif && function_exists( 'er_evt_prix' ) ? er_evt_prix( $tarif ) : '';
		} elseif ( 'gratuite' === $inscription ) {
			$parts[] = esc_html__( 'Entrée libre, sur inscription', 'editeurs-reunis' );
		} elseif ( 'libre' === $inscription ) {
			$parts[] = esc_html__( 'Entrée libre', 'editeurs-reunis' );
		}
		if ( 'complet' !== $etat && $billet && $billet->is_purchasable() && $billet->is_in_stock() ) {
			$action = 'gratuite' === $inscription ? __( 'M’inscrire', 'editeurs-reunis' ) : __( 'Réserver ma place', 'editeurs-reunis' );
		}
	} elseif ( function_exists( 'er_evt_videos' ) && er_evt_videos( $id ) ) {
		$action = __( 'Revoir', 'editeurs-reunis' );
		$lien  .= '#revoir';
	}
	$langue = function_exists( 'er_evt_langue' ) ? er_evt_langue( $id ) : '';
	if ( $langue ) {
		$parts[] = esc_html( $parts ? mb_strtolower( mb_substr( $langue, 0, 1 ) ) . mb_substr( $langue, 1 ) : $langue );
	}
	$titre = wptexturize( get_the_title( $id ) );
	return er_index_ligne(
		array(
			'maison'      => 'centre',
			'quand'       => $a_venir ? er_index_quand_rencontre( $id, $debut ? $debut->getTimestamp() : 0 ) : ( $debut ? er_index_jour( $debut->getTimestamp() ) : '' ),
			'ts'          => $debut ? $debut->getTimestamp() : (int) get_post_time( 'U', true, $id ),
			'titre'       => '<span' . ( preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '' ) . '>' . esc_html( $titre ) . '</span>',
			'lien'        => get_permalink( $id ),
			'image'       => $image,
			'vue'         => er_index_vue( $image ),
			'legende'     => $parts,
			'prix'        => $prix,
			'action'      => $action,
			'action_lien' => $lien,
		)
	);
}

/**
 * Le titre d'une vidéo ou d'un podcast, comme un livre et son auteur (la taille de G1, le système de G2, retenus par
 * André le 1er déc. 2026) : ce qui suit la dernière virgule d'un épisode de podcast (« Épisode 1 : Le récit de
 * l'arrestation, L'Archipel du Goulag »), ou le nom de la série quand le titre finit par lui, passe dessous, en
 * italique : c'est une œuvre (R1, 1er déc. 2026).
 *
 * @param string $titre Le titre, typographié.
 * @param string $serie Le nom de sa série, ou ''.
 * @param bool   $apres_virgule Un podcast : ce qui suit la dernière virgule passe dessous.
 */
function er_index_titre_media( $titre, $serie, $apres_virgule = false ) {
	$lang = preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '';
	// Un épisode de podcast nomme le livre dont il parle après la dernière virgule : ce livre-là passe dessous.
	$i = $apres_virgule ? mb_strrpos( $titre, ', ' ) : false;
	if ( false !== $i && $i > 0 ) {
		return '<span' . $lang . '>' . esc_html( mb_substr( $titre, 0, $i ) ) . '</span> <span class="er-index-qui est-oeuvre">' . esc_html( mb_substr( $titre, $i + 2 ) ) . '</span>';
	}
	$net  = function ( $t ) {
		$t = html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' );
		return mb_strtolower( trim( str_replace( array( '’', '‘' ), "'", $t ) ) );
	};
	if ( '' !== $serie ) {
		foreach ( array( ', ', ' – ', ' — ' ) as $sep ) {
			$i = mb_strrpos( $titre, $sep );
			if ( false !== $i && $net( mb_substr( $titre, $i + mb_strlen( $sep ) ) ) === $net( $serie ) ) {
				return '<span' . $lang . '>' . esc_html( mb_substr( $titre, 0, $i ) ) . '</span> <span class="er-index-qui est-oeuvre">' . esc_html( mb_substr( $titre, $i + mb_strlen( $sep ) ) ) . '</span>';
			}
		}
	}
	return '<span' . $lang . '>' . esc_html( $titre ) . '</span>';
}

/**
 * Une vidéo ou un podcast du centre : sa série et sa durée, « Regarder » ou « Écouter ».
 *
 * @param WP_Post $p     Le contenu.
 * @param string  $quand « Podcast », ou vide (la date).
 */
function er_index_media( $p, $quand = '' ) {
	$id      = $p->ID;
	$podcast = 'podcast' === get_post_meta( $id, 'er_genre', true );
	$parts   = array();
	$series  = wp_get_post_terms( $id, 'er_serie', array( 'fields' => 'names' ) );
	if ( $series && ! is_wp_error( $series ) ) {
		$parts[] = esc_html( $series[0] );
	}
	$duree = (int) get_post_meta( $id, 'er_duree', true );
	if ( $duree ) {
		/* translators: %d: une durée, en minutes */
		$parts[] = esc_html( sprintf( __( '%d min', 'editeurs-reunis' ), $duree ) );
	}
	$image = (int) get_post_thumbnail_id( $id );
	$titre = wptexturize( get_the_title( $id ) );
	$ts    = (int) get_post_time( 'U', true, $id );
	return er_index_ligne(
		array(
			'quand'       => '' !== $quand ? $quand : er_index_jour( $ts ),
			'ts'          => $ts,
			'titre'       => er_index_titre_media( $titre, $series && ! is_wp_error( $series ) ? (string) $series[0] : '', $podcast ),
			'lien'        => get_permalink( $id ),
			'image'       => $image,
			'vue'         => er_index_vue( $image ),
			'legende'     => $parts,
			'action'      => $podcast ? __( 'Écouter', 'editeurs-reunis' ) : __( 'Regarder', 'editeurs-reunis' ),
			'action_lien' => get_permalink( $id ),
			'vue_sur'     => er_index_genre_media( $p ),
		)
	);
}

/**
 * Le podcast des nouveautés (D7) : « Podcast », sa série et sa date, au-dessus du titre (« Podcast · à livre ouvert ·
 * 23 novembre ») ; une série qui s'appelle « Les podcasts … » perd ses premiers mots, pour ne pas dire deux fois
 * « podcast ».
 *
 * @param WP_Post $p Le podcast.
 */
function er_index_details_podcast( $p ) {
	return er_index_genre_media( $p ) . ' · ' . er_index_jour( (int) get_post_time( 'U', true, $p->ID ) );
}

/**
 * Le genre d'une vidéo ou d'un podcast et sa série, courte : « Podcast · À livre ouvert », « Vidéo · À voix haute ».
 *
 * @param WP_Post $p Le contenu.
 */
function er_index_genre_media( $p ) {
	$podcast = 'podcast' === get_post_meta( $p->ID, 'er_genre', true );
	$bouts   = array( $podcast ? __( 'Podcast', 'editeurs-reunis' ) : __( 'Vidéo', 'editeurs-reunis' ) );
	$series  = wp_get_post_terms( $p->ID, 'er_serie', array( 'fields' => 'names' ) );
	if ( $series && ! is_wp_error( $series ) ) {
		$serie   = html_entity_decode( $series[0], ENT_QUOTES, 'UTF-8' );
		$court   = preg_replace( '/^(les|the)\s+(podcasts?|vidéos?|videos?)\s+/iu', '', $serie );
		// « Podcast · À livre ouvert » : le nom de la série garde sa capitale une fois l'article ôté (les libellés ne sont
		// plus en capitales depuis le passage à l'Inter, 9 déc. 2026).
		$bouts[] = mb_strtoupper( mb_substr( $court, 0, 1 ) ) . mb_substr( $court, 1 );
	}
	return implode( ' · ', array_filter( $bouts ) );
}

/**
 * Un article du journal : son genre, sa signature, son temps de lecture, « Lire ».
 *
 * @param WP_Post $p L'article.
 */
function er_index_article( $p ) {
	$id    = $p->ID;
	$parts = array();
	$genre = function_exists( 'er_journal_genre' ) ? er_journal_genre( $id ) : null;
	if ( $genre ) {
		$parts[] = esc_html( $genre->name );
	}
	$signature = trim( (string) get_post_meta( $id, 'er_signature', true ) );
	if ( $signature ) {
		/* translators: %s: le nom de qui signe l'article */
		$parts[] = esc_html( sprintf( $parts ? __( 'par %s', 'editeurs-reunis' ) : __( 'Par %s', 'editeurs-reunis' ), $signature ) );
	}
	if ( function_exists( 'er_journal_lecture' ) ) {
		$min = er_journal_lecture( $id );
		/* translators: %d: des minutes */
		$parts[] = esc_html( sprintf( _n( '%d min de lecture', '%d min de lecture', $min, 'editeurs-reunis' ), $min ) );
	}
	$image = (int) get_post_thumbnail_id( $id );
	$titre = wptexturize( get_the_title( $id ) );
	$ts    = (int) get_post_time( 'U', true, $id );
	return er_index_ligne(
		array(
			'quand'       => er_index_jour( $ts ),
			'ts'          => $ts,
			'titre'       => '<span' . ( preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '' ) . '>' . esc_html( $titre ) . '</span>',
			'lien'        => get_permalink( $id ),
			'image'       => $image,
			'vue'         => er_index_vue( $image ),
			'legende'     => $parts,
			'action'      => __( 'Lire', 'editeurs-reunis' ),
			'action_lien' => get_permalink( $id ),
		)
	);
}

/**
 * Les livres de la librairie montrés en vitrine (ni billets de rencontre, ni livres cachés), selon d'autres critères.
 *
 * @param array $args Ce qui s'ajoute à la requête.
 * @return WC_Product[]
 */
function er_index_produits( $args ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return array();
	}
	$tax = isset( $args['tax_query'] ) ? $args['tax_query'] : array();
	unset( $args['tax_query'] );
	$q = new WP_Query(
		$args + array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'tax_query'           => array_merge( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'relation' => 'AND',
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'slug',
						'terms'    => array( 'exclude-from-catalog' ),
						'operator' => 'NOT IN',
					),
				),
				$tax
			),
		)
	);
	return array_values( array_filter( array_map( 'wc_get_product', $q->posts ) ) );
}

/**
 * Les rubriques de l'index : [ titre, lignes ], les trois temps (O5) : « Bientôt », « Nouveau », « Récemment ». Une
 * rubrique sans ligne ne se montre pas.
 */
function er_index_rubriques() {
	$bientot    = array();
	$nouveau    = array();
	$maintenant = ( new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Paris' ) ) )->modify( '-2 hours' )->format( 'Y-m-d H:i' );
	$rencontres = function ( $a_venir, $nombre ) use ( $maintenant ) {
		$q = new WP_Query(
			array(
				'post_type'      => 'er_evenement',
				'post_status'    => 'publish',
				'posts_per_page' => $nombre,
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'debut' => array(
						'key'     => 'er_debut',
						'value'   => $maintenant,
						'compare' => $a_venir ? '>=' : '<',
					),
					array(
						'key'     => 'er_debut',
						'value'   => '',
						'compare' => '!=',
					),
				),
				'orderby'        => array( 'debut' => $a_venir ? 'ASC' : 'DESC' ),
			)
		);
		return $q->posts;
	};

	// La prochaine rencontre et les deux suivantes.
	$prochaines = $rencontres( true, 3 );
	$vitrine    = function_exists( 'er_beta_vitrine' ) ? er_beta_vitrine( 'rencontre' ) : 0;
	if ( ! $prochaines && $vitrine ) {
		$prochaines = array( get_post( $vitrine ) ); // La vitrine de la bêta (inc/beta.php), comme à venir.
	} else {
		$vitrine = 0;
	}
	foreach ( $prochaines as $rang => $p ) {
		$bientot[] = array( 'grand' => 0 === $rang ) + er_index_rencontre( $p, true );
	}

	// La dernière parution d'YMCA-Press, de l'année ou de la précédente.
	$annee  = (int) wp_date( 'Y' );
	$ymca   = er_index_produits(
		array(
			'posts_per_page' => 1,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => 'er_editeur',
					'field'    => 'slug',
					'terms'    => array( 'ymca-press' ),
				),
			),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'annee' => array(
					'key'     => 'er_annee',
					'value'   => array( (string) ( $annee - 1 ), (string) $annee ),
					'compare' => 'IN',
				),
			),
			'orderby'        => array(
				'annee' => 'DESC',
				'date'  => 'DESC',
			),
		)
	);
	if ( ! $ymca ) { // L'éditeur écrit en clair, pour une fiche qui n'a pas encore son classement.
		$ymca = er_index_produits(
			array(
				'posts_per_page' => 1,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'AND',
					'annee'    => array(
						'key'     => 'er_annee',
						'value'   => array( (string) ( $annee - 1 ), (string) $annee ),
						'compare' => 'IN',
					),
					array(
						'key'     => 'er_editeur',
						'value'   => 'YMCA',
						'compare' => 'LIKE',
					),
				),
				'orderby'        => array(
					'annee' => 'DESC',
					'date'  => 'DESC',
				),
			)
		);
	}
	$vus    = array();
	foreach ( $ymca as $produit ) {
		$nouveau[] = er_index_livre( $produit );
		$vus[]  = $produit->get_id();
	}

	// Le dernier podcast.
	$podcasts = new WP_Query(
		array(
			'post_type'      => 'er_media',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => 'er_genre', 'value' => 'podcast' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $podcasts->posts as $p ) {
		$nouveau[] = array_merge( er_index_media( $p ), array( 'quand' => er_index_details_podcast( $p ), 'legende' => array() ) );
	}

	// Les sept dernières nouveautés de la librairie.
	foreach (
		er_index_produits(
			array(
				'posts_per_page' => 7,
				'post__not_in'   => $vus, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
				'orderby'        => 'date',
				'order'          => 'DESC',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'product_tag',
						'field'    => 'slug',
						'terms'    => array( 'nouveaute' ),
					),
				),
			)
		) as $produit
	) {
		$nouveau[] = er_index_livre( $produit );
	}

	// Ce qui s'est passé : les rencontres, les vidéos, les articles, les dix plus récents.
	$passe = array();
	foreach ( $rencontres( false, 8 ) as $p ) {
		if ( $vitrine && (int) $p->ID === (int) $vitrine ) {
			continue;
		}
		$passe[] = er_index_rencontre( $p, false );
	}
	$videos = new WP_Query(
		array(
			'post_type'      => 'er_media',
			'post_status'    => 'publish',
			'posts_per_page' => 4,
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => 'er_genre', 'value' => 'video' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $videos->posts as $p ) {
		$passe[] = er_index_media( $p );
	}
	$articles = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 6,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);
	foreach ( $articles->posts as $p ) {
		$passe[] = er_index_article( $p );
	}
	usort( $passe, fn( $a, $b ) => $b['ts'] <=> $a['ts'] );
	$passe = array_slice( $passe, 0, 10 );

	$rubriques = array(
		array( __( 'Bientôt', 'editeurs-reunis' ), $bientot ),
		array( __( 'Nouveautés', 'editeurs-reunis' ), $nouveau ),
		array( __( 'Récemment', 'editeurs-reunis' ), $passe ),
	);
	return array_values( array_filter( $rubriques, fn( $r ) => (bool) $r[1] ) );
}

/**
 * L'image d'une ligne, à la taille voulue ; la couverture typographique pour un livre sans bonne photo.
 *
 * @param array  $ligne  La ligne.
 * @param string $taille La taille de WordPress.
 * @param string $sizes  L'attribut sizes.
 * @param bool   $paresseuse Chargée quand elle approche.
 */
function er_index_image( $ligne, $taille, $sizes, $paresseuse = true ) {
	if ( 'typo' === $ligne['vue'] ) {
		return $ligne['produit'] && function_exists( 'er_couverture_typo' ) ? er_couverture_typo( $ligne['produit'] ) : '';
	}
	if ( ! $ligne['image'] ) {
		return '';
	}
	return wp_get_attachment_image(
		$ligne['image'],
		$taille,
		false,
		array(
			'alt'      => '',
			'sizes'    => $sizes,
			'loading'  => $paresseuse ? 'lazy' : 'eager',
			'decoding' => 'async',
		)
	);
}

/**
 * Sans image, l'aplat de la maison dit la ligne en Garamond (P1, 2 déc. 2026 : « P1 stp ») : en haut, en petites
 * capitales, le genre et la série ; en bas, « Épisode 1 » en italique, le titre seul, puis l'œuvre ou l'auteur en
 * italique, en blanc adouci (il était en gris sur le bleu, presque illisible).
 *
 * @param array $l La ligne.
 */
function er_index_vue_texte( $l ) {
	// Le titre de la ligne : le titre, puis, dans la pièce « er-index-qui », l'œuvre ou l'auteur.
	$qui   = '';
	$titre = $l['titre'];
	if ( preg_match( '#^(.*?)\s*<span class="er-index-qui[^"]*">(.*)</span>\s*$#su', $titre, $m ) ) {
		$titre = $m[1];
		$qui   = $m[2];
	}
	$tete = '';
	if ( preg_match( '#^(<span[^>]*>)?\s*((?:Épisode|Episode|Эпизод|Выпуск)[\s\x{00A0}\x{202F}]*\d+)[\s\x{00A0}\x{202F}]*[:.–—-][\s\x{00A0}\x{202F}]*#u', $titre, $m ) ) {
		$tete  = $m[2];
		$titre = ( isset( $m[1] ) ? $m[1] : '' ) . mb_substr( $titre, mb_strlen( $m[0] ) );
	}
	return ( '' !== $l['vue_sur'] ? '<p class="er-index-vue-sur">' . esc_html( $l['vue_sur'] ) . '</p>' : '' )
		. '<div class="er-index-vue-bas">'
		. ( '' !== $tete ? '<p class="er-index-vue-tete">' . esc_html( $tete ) . '</p>' : '' )
		. '<p class="er-index-vue-titre">' . $titre . '</p>' // Échappé pièce à pièce, comme le titre de la ligne.
		. ( '' !== $qui ? '<p class="er-index-vue-qui">' . $qui . '</p>' : '' )
		. '</div>';
}

/**
 * Le module : la liste à gauche, l'image à droite.
 */
function er_index_html() {
	$rubriques = er_index_rubriques();
	if ( ! $rubriques ) {
		return '';
	}
	$liste     = '';
	$panneaux  = '';
	$rang      = 0;
	foreach ( $rubriques as list( $titre, $lignes ) ) {
		// Le nom du temps, accroché sous l'en-tête tant qu'on lit sa rubrique (T4, 2 déc. 2026).
		$liste .= '<div class="er-index-rubrique"><h3 class="er-index-rubrique-titre">' . esc_html( $titre ) . '</h3><ol class="er-index-lignes">';
		foreach ( $lignes as $l ) {
			$actif   = 0 === $rang ? ' est-actif' : '';
			$vignette = er_index_image( $l, 'woocommerce_thumbnail', '72px' );
			// Tous les titres à la même taille (26 nov.) : la prochaine rencontre n'est plus en grand, elle dépassait la phrase.
			$liste  .= '<li class="er-index-ligne' . $actif . '" data-maison="' . esc_attr( $l['maison'] ) . '">'
				. '<p class="er-index-quand"><span class="er-index-point" aria-hidden="true"></span>' . esc_html( $l['quand'] ) . '</p>'
				. '<p class="er-index-titre"><a href="' . esc_url( $l['lien'] ) . '">' . er_titre_oeuvres( $l['titre'] ) . '</a></p>' // Le titre est échappé pièce à pièce ; ses titres d'œuvres en italique.
				. ( $vignette ? '<span class="er-index-vignette est-' . esc_attr( $l['vue'] ) . '" aria-hidden="true">' . $vignette . '</span>' : '' )
				. '</li>';
			// Toujours paresseuse : l'index vient après la phrase et le triptyque, hors de l'écran au chargement (la première
			// image partait d'emblée, et WordPress lui donnait la priorité de la page ; audit du 27 nov. 2026).
			$image     = er_index_image( $l, 'photo' === $l['vue'] ? 'large' : 'medium_large', '(max-width: 781px) 1px, 45vw' );
			$panneaux .= '<div class="er-index-panneau' . $actif . '" data-maison="' . esc_attr( $l['maison'] ) . '">'
				. '<div class="er-index-vue est-' . esc_attr( $image ? $l['vue'] : 'aucune' ) . '">'
				. ( $image ? $image : er_index_vue_texte( $l ) )
				. '</div>'
				. '<div class="er-index-bande">'
				. '<p class="er-index-bande-texte">' . implode( ' · ', $l['legende'] ) . '</p>' // Échappé pièce à pièce.
				. ( '' !== $l['prix'] ? '<p class="er-index-prix">' . esc_html( $l['prix'] ) . '</p>' : '' )
				// Un ajout au panier ne se suit pas (les robots créaient des paniers et des doublons de l'accueil).
				. '<a class="er-index-bouton" href="' . esc_url( $l['action_lien'] ) . '" tabindex="-1"' . ( false !== strpos( (string) $l['action_lien'], 'add-to-cart=' ) ? ' rel="nofollow"' : '' ) . '>' . esc_html( $l['action'] ) . '</a>'
				. '</div></div>';
			++$rang;
		}
		$liste .= '</ol></div>';
	}

	// Au bout : « Le fil continue : » et où tout trouver, sans le compte des nouveautés, des rencontres et des textes
	// (André, 26 nov.) ; sur la même ligne que le bas de la colonne de l'image (22-index.css).
	$liens = array(
		array( __( 'Les nouveautés', 'editeurs-reunis' ), function_exists( 'er_mention' ) ? er_mention( 'nouveaute' ) : er_lien( 'librairie/' ) ),
		array( __( 'Les rencontres', 'editeurs-reunis' ), function_exists( 'er_evt_page_liste' ) ? esc_url( er_evt_page_liste() ) : er_lien( 'centre-culturel/evenements/' ) ),
		array( __( 'Le journal', 'editeurs-reunis' ), er_lien( 'journal/' ) ),
	);
	$fin = '<div class="er-index-fin">'
		. '<p class="er-index-liens"><span class="er-index-fil">' . esc_html__( "Le fil continue\u{00A0}:", 'editeurs-reunis' ) . '</span>' . implode( '', array_map( fn( $l ) => '<a href="' . $l[1] . '">' . esc_html( $l[0] ) . '</a>', $liens ) ) . '</p>'
		. '</div>';

	return '<section class="er-index" aria-labelledby="er-index-titre">'
		. '<h2 id="er-index-titre" class="screen-reader-text">' . esc_html__( 'L’actualité des trois maisons', 'editeurs-reunis' ) . '</h2>'
		. '<div class="er-index-deux">'
		. '<div class="er-index-liste">' . $liste . $fin . '</div>'
		. '<div class="er-index-image" aria-hidden="true">' . $panneaux . '</div>'
		. '</div></section>';
}

// Le module, en code court : le gabarit de l'accueil l'appelle dans un bloc HTML (déplié par le filtre de
// render_block_core/html, functions.php), sans attendre que la composition soit connue de WordPress.
add_shortcode( 'er_index', 'er_index_html' );
