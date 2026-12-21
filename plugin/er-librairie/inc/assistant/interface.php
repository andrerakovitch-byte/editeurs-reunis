<?php
/**
 * L'assistant du back-office : ce qu'on en voit, côté serveur. La grande boîte de l'accueil (A1 retravaillé, 19 déc. :
 * chercher ou demander, joindre une photo ou un fichier) et ce que l'assistant peut prendre en charge, d'après les
 * vraies données ; les conversations dans la colonne de l'accueil ; la page d'une conversation et celle de toutes ;
 * les réglages. Le panneau, à droite des autres pages, est écrit par assistant.js.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les pictos de l'assistant : un trait de 1,5 sur une grille de 24.
 *
 * @param string $nom    Le picto.
 * @param int    $taille La taille.
 * @return string
 */
function er_ia_picto( $nom, $taille = 18 ) {
	$traits = array(
		'bulle'    => '<path d="M4.5 5.25h15v10.5h-8.25L7.5 19.5v-3.75h-3z"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01" stroke-width="2.2"/>',
		'fleche'   => '<path d="M12 19.5V5.25M6 11.25l6-6 6 6"/>',
		'trombone' => '<path d="M16.5 7.5l-7.25 7.25a2 2 0 1 0 2.83 2.83l7.6-7.6a4 4 0 0 0-5.66-5.66l-7.6 7.6a6 6 0 0 0 8.49 8.49L20 15.5"/>',
		'plus'     => '<path d="M12 5.25v13.5M5.25 12h13.5"/>',
	);
	return '<svg width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
		. ( $traits[ $nom ] ?? '' ) . '</svg>';
}

/**
 * Les couleurs d'un espace, en variables (celles du menu) : style="--er-c:…".
 *
 * @param string $espace L'espace.
 * @return string L'attribut, échappé ; '' sans espace connu.
 */
function er_ia_style( $espace ) {
	return '' !== (string) $espace && function_exists( 'er_nav_style' ) ? er_nav_style( $espace ) : '';
}

/**
 * Ce que le navigateur sait de l'assistant.
 *
 * @param string     $scene        accueil, page ou panneau.
 * @param array|null $conversation La conversation de la page.
 * @return array
 */
function er_ia_reglages_navigateur( $scene, $conversation ) {
	$couleurs = array();
	foreach ( er_nav_espaces() as $cle => $e ) {
		$couleurs[ $cle ] = array( $e['couleur'], $e['teinte'], $e['bord'] );
	}
	return array(
		'scene'        => $scene,
		'rest'         => esc_url_raw( rest_url( 'er/v1/assistant/' ) ),
		'jeton'        => wp_create_nonce( 'wp_rest' ),
		'nom'          => er_ia_nom(),
		'images'       => er_ia_images(),
		'attente'      => er_ia_en_attente(),
		'accueil'      => admin_url( 'admin.php?page=er-accueil' ),
		'page'         => admin_url( 'admin.php?page=er-assistant' ),
		'couleurs'     => $couleurs,
		'conversation' => $conversation ? er_ia_pour_navigateur( $conversation ) : null,
		'ici'          => array(),
		'mots'         => array(
			'demander'     => __( 'Demander quelque chose…', 'er-librairie' ),
			'repondu'      => __( 'a répondu.', 'er-librairie' ),
			'aConfirmer'   => __( 'Une action attend ta confirmation.', 'er-librairie' ),
			'voir'         => __( 'Voir', 'er-librairie' ),
			'repondre'     => __( 'Répondre…', 'er-librairie' ),
			'envoyer'      => __( 'Envoyer', 'er-librairie' ),
			'joindre'      => __( 'Photo, fichier', 'er-librairie' ),
			// Une photo envoyée sans un mot (l'objectif, au téléphone).
			'photo'        => __( 'Que faire de cette photo ?', 'er-librairie' ),
			'travaille'    => __( 'BerdIAev réfléchit', 'er-librairie' ),
			'etape'        => __( '%d étape', 'er-librairie' ),
			'etapes'       => __( '%d étapes', 'er-librairie' ),
			'sources'      => __( 'Sources :', 'er-librairie' ),
			'reessayer'    => __( 'Réessayer', 'er-librairie' ),
			'fait'         => __( 'Fait.', 'er-librairie' ),
			'refuse'       => __( 'Annulé : rien n’a été changé.', 'er-librairie' ),
			'laisse'       => __( 'Laissé de côté : rien n’a été changé.', 'er-librairie' ),
			'echec'        => __( 'Cela n’a pas pu être fait.', 'er-librairie' ),
			'ici'          => __( 'Sur cette page : %s', 'er-librairie' ),
			'conversations' => __( 'Les conversations', 'er-librairie' ),
			'chercherConv' => __( 'Chercher une conversation', 'er-librairie' ),
			'aucune'       => __( 'Aucune conversation pour l’instant.', 'er-librairie' ),
			'toutes'       => __( 'Toutes les conversations →', 'er-librairie' ),
			'nouvelle'     => __( 'Nouvelle conversation', 'er-librairie' ),
			'fermer'       => __( 'Fermer', 'er-librairie' ),
			'ouvrir'       => __( 'Ouvrir en grand', 'er-librairie' ),
			'note'         => __( 'Il te demande avant de changer quoi que ce soit.', 'er-librairie' ),
			'supprimer'    => __( 'Supprimer', 'er-librairie' ),
			'supprimerQ'   => __( 'Supprimer cette conversation ? Elle disparaîtra pour de bon.', 'er-librairie' ),
			'tropLourd'    => __( 'Ce fichier est trop lourd (5 Mo pour une image, 10 Mo pour un PDF).', 'er-librairie' ),
			'pasCeType'    => __( 'Seules les images et les PDF peuvent être joints.', 'er-librairie' ),
			'erreur'       => __( 'Quelque chose s’est mal passé. Réessaie.', 'er-librairie' ),
			'occupe'       => __( 'Il travaille encore : un instant.', 'er-librairie' ),
			'retirer'      => __( 'Retirer', 'er-librairie' ),
			'avant'        => __( 'avant :', 'er-librairie' ),
			'vide'         => __( 'vide', 'er-librairie' ),
			'aujourdhui'   => __( 'Aujourd’hui', 'er-librairie' ),
			'plusTot'      => __( 'Plus tôt', 'er-librairie' ),
			'videPanneau'  => __( 'Pose ta question : il sait sur quelle page tu es, et peut chercher dans tout le back-office.', 'er-librairie' ),
			// La fiche d'un nouveau livre (D « La fiche en grand »).
			'trouves'      => __( '%d renseignements trouvés', 'er-librairie' ),
			'trouve1'      => __( '%d renseignement trouvé', 'er-librairie' ),
			'aVoir'        => __( '%d à voir', 'er-librairie' ),
			'relireFiche'  => __( 'Relire la fiche', 'er-librairie' ),
			'nouveauLivre' => __( 'Nouveau livre', 'er-librairie' ),
			'proposePar'   => __( '· proposé par %s', 'er-librairie' ),
			'aCompleter'   => __( 'à compléter', 'er-librairie' ),
			'retirerCouv'  => __( 'Retirer la couverture', 'er-librairie' ),
			'exemplaires'  => __( 'exemplaires', 'er-librairie' ),
			'notes'        => __( 'les notes de %s', 'er-librairie' ),
			'cestLeBon'    => __( 'C’est le bon', 'er-librairie' ),
			'corriger'     => __( 'Corriger', 'er-librairie' ),
			'verifie'      => __( 'vérifié par toi', 'er-librairie' ),
			'corrige'      => __( 'corrigé', 'er-librairie' ),
			'pasTrouves'   => __( 'Pas trouvés', 'er-librairie' ),
			'enVente'      => __( 'Mettre en vente tout de suite', 'er-librairie' ),
			'fermerFiche'  => __( 'Fermer', 'er-librairie' ),
			'titreRequis'  => __( 'Il faut un titre.', 'er-librairie' ),
			'prixPourVendre' => __( 'Il faut un prix pour le mettre en vente.', 'er-librairie' ),
		),
	);
}

/**
 * La page où l'on est, pour l'assistant : son chemin (« La boutique › Commandes › n° 75 »), son adresse, son espace.
 *
 * @return array
 */
function er_ia_ici() {
	$etapes = function_exists( 'er_barre_chemin' ) ? er_barre_chemin() : array();
	$espace = function_exists( 'er_nav_donnees' ) ? er_nav_espace_ici( er_nav_donnees() ) : '';
	$uri    = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$uri    = remove_query_arg( array( '_wpnonce', '_wp_http_referer', 'message', 'updated', 'settings-updated' ), $uri );
	return array(
		'chemin'  => implode( ' › ', wp_list_pluck( $etapes, 'libelle' ) ),
		'adresse' => $uri,
		'espace'  => $espace,
	);
}

/* L'accueil -------------------------------------------------------------------------------------------------------- */

/**
 * La grande boîte de l'accueil : chercher (Entrée, les résultats au fil de la frappe) ou demander (le bouton,
 * ⌘ Entrée, ou la première ligne des résultats) ; une photo ou un fichier se joint à la demande.
 *
 * @param string $invite Ce que la recherche trouve (« Chercher un livre, une commande »), ou ''.
 * @param bool   $livres Cherche-t-on d'abord dans les livres ?
 * @return string
 */
function er_ia_accueil_boite( $invite, $livres ) {
	$texte = '' !== $invite
		/* translators: %s : « Chercher un livre, une commande ». */
		? sprintf( __( '%s… ou demander à BerdIAev', 'er-librairie' ), $invite )
		: __( 'Demander à BerdIAev', 'er-librairie' );
	// Le personnage dépasse de derrière la boîte, le doigt levé (s'il est dans la médiathèque).
	$en_pied = er_ia_images()['en_pied'];
	$corps   = '' !== $en_pied ? '<div class="ia-corps" aria-hidden="true"><img src="' . esc_url( $en_pied ) . '" alt=""></div>' : '';
	return '<form id="demander" class="er-chercher er-chercher--accueil ia-boite ia-boite--accueil" role="search" method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '" data-demander>'
		. $corps
		. ( $livres ? '<input type="hidden" name="post_type" value="product">' : '' )
		. '<textarea id="er-accueil-champ" class="er-chercher-champ ia-boite__champ" name="s" rows="1" autocomplete="off" enterkeyhint="search"'
		. ' placeholder="' . esc_attr( $texte ) . '" aria-label="' . esc_attr( $texte ) . '" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="er-accueil-resultats"></textarea>'
		. '<div class="ia-pieces" hidden></div>'
		. '<div class="ia-boite__pied">'
		. '<label class="ia-joindre"><input type="file" class="ia-joindre__fichier" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf" multiple>'
		. er_ia_picto( 'trombone', 17 ) . '<span>' . esc_html__( 'Photo, fichier', 'er-librairie' ) . '</span></label>'
		. '<span class="ia-boite__aide">' . ( '' !== $invite ? '<kbd>' . esc_html__( 'Entrée', 'er-librairie' ) . '</kbd> ' . esc_html__( 'chercher', 'er-librairie' ) . '<span class="ia-sep">·</span>' : '' )
		. '<kbd class="ia-touche-demander">⌘ ' . esc_html__( 'Entrée', 'er-librairie' ) . '</kbd> ' . esc_html__( 'demander', 'er-librairie' ) . '</span>'
		. '<button type="button" class="ia-demander-bouton">' . esc_html__( 'Demander', 'er-librairie' ) . er_ia_picto( 'fleche', 16 ) . '</button>'
		. '</div>'
		. '<div id="er-accueil-resultats" class="er-chercher-resultats" role="listbox" hidden></div>'
		. '</form>';
}

/**
 * La recherche que les lecteurs ont faite le plus souvent sans rien trouver (deux fois au moins), et la demande à
 * BerdIAev qui va avec : partagée par ses idées et par « Ce qui attend » à l'accueil.
 *
 * @return array|null mot, fois, demande.
 */
function er_ia_recherche_vide() {
	if ( ! current_user_can( 'edit_products' ) || ! function_exists( 'er_recherches_vides_regrouper' ) ) {
		return null;
	}
	$recherches = er_recherches_vides_regrouper( get_option( 'er_recherches_vides', array() ) );
	$premiere   = $recherches ? reset( $recherches ) : null;
	if ( ! $premiere || (int) $premiere['fois'] < 2 ) {
		return null;
	}
	$mot = (string) $premiere['texte'];
	return array(
		'mot'     => $mot,
		'fois'    => (int) $premiere['fois'],
		/* translators: %s : ce qui a été cherché. */
		'demande' => sprintf( __( 'Des lecteurs ont cherché « %s » sur le site sans rien trouver. Pourquoi ? Avons-nous quelque chose qui y répond ?', 'er-librairie' ), $mot ),
	);
}

/**
 * Ce que l'assistant peut prendre en charge, d'après les vraies données du moment : trois idées au plus. Chacune :
 * espace, ce qu'on lit, sa mesure, la demande envoyée, sa clé (fiches, recherche, rencontre, commandes).
 *
 * @return array[]
 */
function er_ia_idees() {
	$idees = array();
	if ( current_user_can( 'edit_products' ) && function_exists( 'er_tableau_manques' ) ) {
		$manques = er_tableau_manques();
		if ( ! empty( $manques['annee'] ) ) {
			$idees[] = array(
				'boutique',
				__( 'Compléter l’année des fiches qui n’en ont pas', 'er-librairie' ),
				/* translators: %s : le nombre de fiches. */
				sprintf( _n( '%s fiche', '%s fiches', $manques['annee'], 'er-librairie' ), number_format_i18n( $manques['annee'] ) ),
				__( 'Complète l’année des fiches de livres qui n’en ont pas.', 'er-librairie' ),
				'fiches',
			);
		}
	}
	$recherche = er_ia_recherche_vide();
	if ( $recherche ) {
		$idees[] = array(
			'site',
			/* translators: %s : ce qui a été cherché. */
			sprintf( __( 'Comprendre pourquoi « %s » ne donne rien', 'er-librairie' ), $recherche['mot'] ),
			/* translators: %d : combien de fois. */
			sprintf( _n( 'cherché %d fois', 'cherché %d fois', $recherche['fois'], 'er-librairie' ), $recherche['fois'] ),
			$recherche['demande'],
			'recherche',
		);
	}
	if ( current_user_can( 'edit_posts' ) && function_exists( 'er_tdb_rencontres' ) ) {
		foreach ( er_tdb_rencontres( 3 ) as $r ) {
			$debut = function_exists( 'er_evt_date' ) ? er_evt_date( $r->ID ) : null;
			if ( ! $debut ) {
				continue;
			}
			$quand   = wp_date( 'j F', $debut->getTimestamp() );
			$idees[] = array(
				'evenements',
				/* translators: %s : la date (« 18 janvier »). */
				sprintf( __( 'Préparer l’annonce de la rencontre du %s pour le journal', 'er-librairie' ), $quand ),
				ucfirst( wp_date( 'l', $debut->getTimestamp() ) ),
				/* translators: 1 : le titre de la rencontre ; 2 : son identifiant. */
				sprintf( __( 'Prépare un brouillon d’article pour le journal qui annonce la rencontre « %1$s » (id %2$d).', 'er-librairie' ), er_ia_clair( $r->post_title ), $r->ID ),
				'rencontre',
			);
			break;
		}
	}
	if ( count( $idees ) < 3 && current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_orders_count' ) ) {
		$a_preparer = (int) wc_orders_count( 'processing' );
		if ( $a_preparer ) {
			$idees[] = array(
				'boutique',
				__( 'Faire le point sur les commandes à préparer', 'er-librairie' ),
				/* translators: %s : le nombre de commandes. */
				sprintf( _n( '%s à préparer', '%s à préparer', $a_preparer, 'er-librairie' ), number_format_i18n( $a_preparer ) ),
				__( 'Fais le point sur les commandes à préparer : lesquelles attendent depuis longtemps, et qu’est-ce qui part en envoi ou en retrait ?', 'er-librairie' ),
				'commandes',
			);
		}
	}
	return array_slice( $idees, 0, 3 );
}

/**
 * Les idées, en liste, à l'accueil.
 *
 * @param string[] $sauf Les clés des idées que la page montre déjà ailleurs.
 * @return string
 */
function er_ia_accueil_idees( $sauf = array() ) {
	$idees = array_filter( er_ia_idees(), fn( $i ) => ! in_array( $i[4] ?? '', (array) $sauf, true ) );
	if ( ! $idees ) {
		return '';
	}
	/* translators: %s : le nom de l'assistant. */
	$h = '<div class="ia-idees"><p class="ia-idees__titre">' . sprintf( esc_html__( '%s peut s’en charger', 'er-librairie' ), er_ia_nom_html() ) . '</p><ul>';
	foreach ( $idees as list( $espace, $texte, $mesure, $demande ) ) {
		$h .= '<li><button type="button" class="ia-idee" data-demande="' . esc_attr( $demande ) . '"' . er_ia_style( $espace ) . '><span class="ia-carre"></span>'
			// Les guillemets ne se séparent pas de ce qu'ils citent, au bout d'une ligne.
			. '<span class="ia-idees__mot">' . str_replace( array( '« ', ' »' ), array( "«\u{00A0}", "\u{00A0}»" ), esc_html( $texte ) ) . '</span><span class="ia-idees__meta">' . esc_html( $mesure ) . '</span>'
			. '<span class="ia-idees__fleche" aria-hidden="true">→</span></button></li>';
	}
	return $h . '</ul></div>';
}

/* La colonne de l'accueil ------------------------------------------------------------------------------------------ */

/**
 * Les conversations, dans la colonne du menu de l'accueil, sous un filet.
 *
 * @return string Le HTML, échappé.
 */
function er_ia_colonne() {
	$liste = er_ia_conversations( 5 );
	$ici   = er_ia_page_conversation();
	$h     = '<div class="ia-col"><div class="ia-col-tete"><span>' . esc_html__( 'Conversations', 'er-librairie' ) . '</span>'
		. '<a class="ia-col-nouvelle" href="' . esc_url( admin_url( 'admin.php?page=er-accueil#demander' ) ) . '" title="' . esc_attr__( 'Nouvelle conversation', 'er-librairie' ) . '">'
		. er_ia_picto( 'plus', 15 ) . '<span class="screen-reader-text">' . esc_html__( 'Nouvelle conversation', 'er-librairie' ) . '</span></a></div>';
	if ( ! $liste ) {
		return $h . '<p class="ia-col-vide">' . esc_html__( 'Les questions posées à BerdIAev viendront ici.', 'er-librairie' ) . '</p></div>';
	}
	$h .= '<ul class="ia-col-liste">';
	foreach ( $liste as $c ) {
		$est  = $ici && (int) $ici['id'] === $c['id'];
		$etat = er_ia_etat_libelle( $c );
		$h   .= '<li><a class="ia-col-conv' . ( $est ? ' est-ici' : '' ) . '" href="' . esc_url( $c['adresse'] ) . '"' . ( $est ? ' aria-current="page"' : '' ) . er_ia_style( $c['espace'] ) . '>'
			. '<span class="ia-carre"></span><span class="ia-col-conv__mots"><span class="ia-col-conv__titre">' . esc_html( $c['titre'] ) . '</span>'
			. ( '' !== $etat ? '<span class="ia-col-conv__etat' . ( 'attend' === $c['etat'] ? ' est-attente' : '' ) . '">' . esc_html( $etat ) . '</span>' : '' )
			. '</span></a></li>';
	}
	return $h . '</ul><a class="ia-col-toutes" href="' . esc_url( admin_url( 'admin.php?page=er-assistant' ) ) . '">' . esc_html__( 'Toutes les conversations →', 'er-librairie' ) . '</a></div>';
}

/* Les pages -------------------------------------------------------------------------------------------------------- */

/**
 * La boîte où l'on répond (la page d'une conversation ; le panneau a la sienne, écrite par le script).
 *
 * @return string
 */
function er_ia_boite_reponse() {
	return '<form class="ia-boite ia-boite--suite">'
		. '<textarea class="ia-boite__champ" rows="1" placeholder="' . esc_attr__( 'Répondre…', 'er-librairie' ) . '" aria-label="' . esc_attr__( 'Répondre', 'er-librairie' ) . '"></textarea>'
		. '<div class="ia-pieces" hidden></div>'
		. '<div class="ia-boite__pied">'
		. '<label class="ia-joindre"><input type="file" class="ia-joindre__fichier" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf" multiple>'
		. er_ia_picto( 'trombone', 17 ) . '<span>' . esc_html__( 'Photo, fichier', 'er-librairie' ) . '</span></label>'
		. '<span class="ia-boite__aide"><kbd>' . esc_html__( 'Entrée', 'er-librairie' ) . '</kbd> ' . esc_html__( 'envoyer', 'er-librairie' ) . '<span class="ia-sep">·</span><kbd>Maj ' . esc_html__( 'Entrée', 'er-librairie' ) . '</kbd> ' . esc_html__( 'à la ligne', 'er-librairie' ) . '</span>'
		. '<button type="submit" class="ia-demander-bouton">' . esc_html__( 'Envoyer', 'er-librairie' ) . er_ia_picto( 'fleche', 16 ) . '</button>'
		. '</div></form>';
}

/**
 * La page de l'assistant : une conversation (?conversation=), ou toutes.
 */
function er_ia_page() {
	if ( ! er_ia_peut() ) {
		echo '<div class="wrap"><p>' . esc_html__( 'BerdIAev n’est pas branché.', 'er-librairie' ) . '</p></div>';
		return;
	}
	$id = isset( $_GET['conversation'] ) ? absint( $_GET['conversation'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $id ) {
		$conv = er_ia_page_conversation();
		if ( ! $conv ) {
			echo '<div class="wrap ia-liste"><p>' . esc_html__( 'Cette conversation n’existe pas, ou n’est pas la tienne.', 'er-librairie' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=er-assistant' ) ) . '">'
				. esc_html__( 'Les conversations →', 'er-librairie' ) . '</a></p></div>';
			return;
		}
		echo '<div class="wrap ia-conversation" data-conversation="' . (int) $conv['id'] . '"' . er_ia_style( $conv['espace'] ) . '>' // phpcs:ignore WordPress.Security.EscapeOutput -- un style échappé.
			. '<div class="ia-conversation__tete"><a class="ia-conversation__retour" href="' . esc_url( admin_url( 'admin.php?page=er-accueil' ) ) . '">← <span>' . esc_html__( 'Accueil', 'er-librairie' ) . '</span></a>'
			. '<p class="ia-conversation__titre">' . er_ia_avatar_html( 30, 'ia-av--clair' ) . '<span class="ia-conversation__qui">' . er_ia_nom_html() // phpcs:ignore WordPress.Security.EscapeOutput -- du HTML échappé.
			. '<span class="ia-conversation__sujet">' . esc_html( $conv['titre'] ) . '</span></span></p>'
			. '<span class="ia-conversation__outils"><button type="button" class="ia-lien ia-supprimer" data-conversation="' . (int) $conv['id'] . '">' . esc_html__( 'Supprimer', 'er-librairie' ) . '</button></span></div>'
			. '<div class="ia-conversation__fil ia-fil" aria-live="polite"></div>'
			. '<div class="ia-conversation__pied">' . er_ia_boite_reponse() // phpcs:ignore WordPress.Security.EscapeOutput -- du HTML échappé.
			. '<p class="ia-pied__note">' . esc_html__( 'Il te demande avant de changer quoi que ce soit.', 'er-librairie' ) . '</p></div></div>';
		return;
	}
	$liste = er_ia_conversations( 200 );
	echo '<div class="wrap ia-liste"><h1 class="ia-liste__titre">' . esc_html__( 'Les conversations', 'er-librairie' ) . '</h1>';
	if ( ! $liste ) {
		echo '<p class="ia-liste__vide">' . esc_html__( 'Aucune conversation pour l’instant.', 'er-librairie' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=er-accueil#demander' ) ) . '">'
			. esc_html__( 'Poser une question à BerdIAev →', 'er-librairie' ) . '</a></p></div>';
		return;
	}
	echo '<ul class="ia-liste__lignes">';
	foreach ( $liste as $c ) {
		$etat = er_ia_etat_libelle( $c );
		echo '<li class="ia-liste__ligne"' . er_ia_style( $c['espace'] ) . '><a class="ia-liste__lien" href="' . esc_url( $c['adresse'] ) . '"><span class="ia-carre"></span>' // phpcs:ignore WordPress.Security.EscapeOutput -- un style échappé.
			. '<span class="ia-liste__nom">' . esc_html( $c['titre'] ) . '</span>'
			. '<span class="ia-liste__etat' . ( 'attend' === $c['etat'] ? ' est-attente' : '' ) . '">' . esc_html( $etat ) . '</span>'
			. '<span class="ia-liste__quand">' . esc_html( wp_date( 'j F Y', $c['quand'] ) ) . '</span></a>'
			. '<button type="button" class="ia-lien ia-supprimer" data-conversation="' . (int) $c['id'] . '">' . esc_html__( 'Supprimer', 'er-librairie' ) . '</button></li>';
	}
	echo '</ul></div>';
}

/* Les réglages ----------------------------------------------------------------------------------------------------- */

/**
 * La page des réglages : la clé, le modèle, l'effort, le plafond, la recherche sur le web ; la dépense du mois ; le
 * journal des gestes confirmés.
 */
function er_ia_page_reglages() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$r       = er_ia_reglages();
	$origine = er_ia_cle_origine();
	$cle     = er_ia_cle();
	$depense = er_ia_depense();
	echo '<div class="wrap ia-reglages"><h1>' . esc_html__( 'L’assistant', 'er-librairie' ) . ' · ' . er_ia_nom_html() . '</h1>'; // phpcs:ignore WordPress.Security.EscapeOutput -- du HTML fixe.
	if ( isset( $_GET['enregistre'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Réglages enregistrés.', 'er-librairie' ) . '</p></div>';
	}
	echo '<p class="ia-reglages__intro">' . esc_html__( 'Claude, par l’API d’Anthropic. Il lit avec les droits de chaque personne et ne change rien sans sa confirmation ; ses gestes vont au journal, en bas de cette page.', 'er-librairie' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'er_ia_reglages' );
	echo '<input type="hidden" name="action" value="er_ia_reglages"><table class="form-table" role="presentation">';

	echo '<tr><th scope="row"><label for="er-ia-cle">' . esc_html__( 'Clé de l’API', 'er-librairie' ) . '</label></th><td>';
	if ( 'constante' === $origine || 'environnement' === $origine ) {
		/* translators: 1 : d'où vient la clé ; 2 : ses quatre derniers caractères. */
		echo '<p>' . esc_html( sprintf( __( 'Fournie par l’hébergement (%1$s), se termine par « …%2$s ».', 'er-librairie' ), 'constante' === $origine ? 'ER_ANTHROPIC_CLE, wp-config.php' : 'ANTHROPIC_API_KEY', substr( $cle, -4 ) ) ) . '</p>';
	} else {
		echo '<input id="er-ia-cle" name="cle" type="password" class="regular-text" autocomplete="off" spellcheck="false" placeholder="' . esc_attr( '' !== $cle ? '…' . substr( $cle, -4 ) : 'sk-ant-…' ) . '">';
		echo '<p class="description">' . esc_html( '' !== $cle ? __( 'Une clé est enregistrée. Pour la changer, colle la nouvelle ; elle ne s’affiche jamais.', 'er-librairie' ) : __( 'À créer sur console.anthropic.com (Settings › API keys), puis à coller ici. Elle ne s’affiche jamais.', 'er-librairie' ) ) . '</p>';
		if ( '' !== $cle ) {
			echo '<label><input type="checkbox" name="effacer" value="1"> ' . esc_html__( 'Effacer la clé (l’assistant s’arrête)', 'er-librairie' ) . '</label>';
		}
	}
	echo '</td></tr>';

	echo '<tr><th scope="row"><label for="er-ia-modele">' . esc_html__( 'Modèle', 'er-librairie' ) . '</label></th><td><select id="er-ia-modele" name="modele">';
	foreach ( er_ia_modeles() as $m => $libelle ) {
		echo '<option value="' . esc_attr( $m ) . '"' . selected( $r['modele'], $m, false ) . '>' . esc_html( $libelle ) . '</option>';
	}
	echo '</select></td></tr>';

	echo '<tr><th scope="row"><label for="er-ia-effort">' . esc_html__( 'Réflexion', 'er-librairie' ) . '</label></th><td><select id="er-ia-effort" name="effort">';
	foreach ( array(
		'low'    => __( 'Courte : plus rapide, moins chère', 'er-librairie' ),
		'medium' => __( 'Moyenne (recommandée)', 'er-librairie' ),
		'high'   => __( 'Longue : pour les demandes difficiles', 'er-librairie' ),
	) as $e => $libelle ) {
		echo '<option value="' . esc_attr( $e ) . '"' . selected( $r['effort'], $e, false ) . '>' . esc_html( $libelle ) . '</option>';
	}
	echo '</select></td></tr>';

	echo '<tr><th scope="row"><label for="er-ia-plafond">' . esc_html__( 'Plafond du mois', 'er-librairie' ) . '</label></th><td>'
		. '<input id="er-ia-plafond" name="plafond" type="number" min="0" step="1" class="small-text" value="' . esc_attr( (string) (int) $r['plafond'] ) . '"> $'
		/* translators: 1 : la dépense du mois ; 2 : le nombre d'appels. */
		. '<p class="description">' . esc_html( sprintf( __( 'Ce mois-ci : %1$s $ (%2$s appels), d’après les relevés de l’API. Le plafond atteint, l’assistant s’arrête jusqu’au 1er. 0 : sans plafond.', 'er-librairie' ), number_format_i18n( $depense['dollars'], 2 ), number_format_i18n( $depense['appels'] ) ) ) . '</p></td></tr>';

	$images = er_ia_images();
	echo '<tr><th scope="row">' . esc_html__( 'Le personnage', 'er-librairie' ) . '</th><td><p class="ia-reglages__images">';
	foreach ( array(
		'portrait' => array( 'berdiaev-portrait.png', __( 'le portrait', 'er-librairie' ) ),
		'en_pied'  => array( 'berdiaev-en-pied.png', __( 'le personnage en pied', 'er-librairie' ) ),
	) as $cle => list( $fichier, $libelle ) ) {
		echo '' !== $images[ $cle ]
			? '<img src="' . esc_url( $images[ $cle ] ) . '" alt="" height="64"> '
			/* translators: 1 : ce qui manque ; 2 : le nom du fichier. */
			: '<span class="description">' . esc_html( sprintf( __( 'Il manque %1$s : %2$s, à téléverser dans Médias.', 'er-librairie' ), $libelle, $fichier ) ) . '</span><br>';
	}
	echo '</p><p class="description">' . esc_html__( 'Reconnues à leur nom de fichier, dans la médiathèque (elles ne vont pas dans le dépôt, qui est public).', 'er-librairie' ) . '</p></td></tr>';

	echo '<tr><th scope="row">' . esc_html__( 'Le web', 'er-librairie' ) . '</th><td><label><input type="checkbox" name="web" value="1"' . checked( $r['web'], true, false ) . '> '
		. esc_html__( 'Chercher et lire sur le web (catalogue de la BnF, sites des éditeurs) : 1 centime la recherche', 'er-librairie' ) . '</label></td></tr>';
	echo '</table>';
	submit_button( __( 'Enregistrer', 'er-librairie' ) );
	echo '</form>';

	$journal = get_option( 'er_ia_journal', array() );
	echo '<h2>' . esc_html__( 'Le journal des gestes confirmés', 'er-librairie' ) . '</h2>';
	if ( ! $journal ) {
		echo '<p>' . esc_html__( 'Rien pour l’instant.', 'er-librairie' ) . '</p>';
	} else {
		echo '<table class="widefat striped ia-journal"><thead><tr><th>' . esc_html__( 'Quand', 'er-librairie' ) . '</th><th>' . esc_html__( 'Qui', 'er-librairie' ) . '</th><th>'
			. esc_html__( 'Quoi', 'er-librairie' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( (array) $journal, 0, 100 ) as $ligne ) {
			$qui = get_userdata( (int) $ligne['qui'] );
			echo '<tr><td>' . esc_html( wp_date( 'j F Y, G \h i', (int) $ligne['quand'] ) ) . '</td><td>' . esc_html( $qui ? $qui->display_name : '—' ) . '</td><td>'
				. ( empty( $ligne['ok'] ) ? esc_html__( 'Échec : ', 'er-librairie' ) : '' ) . esc_html( (string) $ligne['quoi'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}

add_action(
	'admin_post_er_ia_reglages',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Tu n’as pas le droit de changer ces réglages.', 'er-librairie' ) );
		}
		check_admin_referer( 'er_ia_reglages' );
		$cle = isset( $_POST['cle'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['cle'] ) ) ) : '';
		if ( ! empty( $_POST['effacer'] ) ) {
			delete_option( 'er_ia_cle' );
		} elseif ( '' !== $cle ) {
			update_option( 'er_ia_cle', $cle, false );
		}
		update_option(
			'er_ia_reglages',
			array(
				'modele'  => isset( $_POST['modele'] ) ? sanitize_text_field( wp_unslash( $_POST['modele'] ) ) : '',
				'effort'  => isset( $_POST['effort'] ) ? sanitize_key( wp_unslash( $_POST['effort'] ) ) : '',
				'plafond' => isset( $_POST['plafond'] ) ? absint( wp_unslash( $_POST['plafond'] ) ) : 40,
				'web'     => ! empty( $_POST['web'] ),
			),
			false
		);
		wp_safe_redirect( admin_url( 'options-general.php?page=er-assistant-reglages&enregistre=1' ) );
		exit;
	}
);
