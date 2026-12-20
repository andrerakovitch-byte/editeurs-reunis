<?php
/**
 * Le back-office au téléphone : la navigation G (20 déc. 2026 ; Figma, page « Berdiaev mobile — refonte du
 * 20 décembre », rangée « Navigation G »).
 *
 * Sous 782 px, en haut : le menu à gauche (≡), le logo au centre, la loupe à droite. En bas, cinq entrées, les mêmes
 * pour tout le monde : l'accueil, l'agenda, l'objectif au centre (une photo, que BerdIAev lit), « Ajouter » (une
 * feuille de ce qu'on a le droit de créer), BerdIAev. Le menu s'ouvre depuis la gauche : le prénom et le profil, puis
 * les espaces rangés par maison (la librairie, YMCA-Press, le centre, en commun), chacun avec ce qui y attend ; celui où
 * l'on est, déplié sur ses pages. Le bouton « Ajouter » des tableaux de bord s'efface : on ajoute toujours au même
 * endroit (André, 20 déc. : « Ajouter est toujours à la même place, important »).
 *
 * Remplace le menu en pleine page du 18 décembre (« B »). Les échanges (la quatrième entrée de la rangée F, montée en
 * haut à droite dans la G) attendent leur messagerie : rien ne s'affiche tant qu'elle n'existe pas.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les maisons du menu, dans l'ordre, et leurs espaces. Un espace qui n'y figure pas (un module qui en ajouterait un)
 * va « en commun ».
 *
 * @return array[] array( nom, array( clés d'espaces ) ).
 */
function er_tel_maisons() {
	return array(
		array( __( 'La librairie', 'er-librairie' ), array( 'boutique' ) ),
		array( 'YMCA-Press', array( 'editions' ) ),
		array( __( 'Le centre', 'er-librairie' ), array( 'evenements', 'journal', 'videos' ) ),
		array( __( 'En commun', 'er-librairie' ), array( 'site', 'stats', 'reglages' ) ),
	);
}

/**
 * Les espaces de la personne rangés par maison, sans l'accueil (il a son entrée en bas) ; une maison vide s'efface.
 *
 * @param array[] $espaces er_nav_donnees() : par espace, ses entrées.
 * @return array[] array( 'nom' => …, 'espaces' => array( clé => entrées ) ).
 */
function er_tel_ranger( $espaces ) {
	$maisons = er_tel_maisons();
	$connus  = array_merge( array( 'accueil' ), ...array_column( $maisons, 1 ) );
	$reste   = array_diff( array_keys( $espaces ), $connus );
	$rangees = array();
	foreach ( $maisons as $i => list( $nom, $cles ) ) {
		if ( count( $maisons ) - 1 === $i ) {
			$cles = array_merge( $cles, $reste );
		}
		$siens = array();
		foreach ( $cles as $cle ) {
			if ( ! empty( $espaces[ $cle ] ) ) {
				$siens[ $cle ] = $espaces[ $cle ];
			}
		}
		if ( $siens ) {
			$rangees[] = array(
				'nom'     => $nom,
				'espaces' => $siens,
			);
		}
	}
	return $rangees;
}

/**
 * Ce qui attend dans un espace : la somme des nombres de ses pages (les commandes à préparer, les commentaires…).
 *
 * @param array[] $entrees Les entrées de l'espace.
 * @return int
 */
function er_tel_compte( $entrees ) {
	return (int) array_sum( array_map( 'intval', array_column( (array) $entrees, 'compte' ) ) );
}

/**
 * Les ajouts permis, dans l'ordre de la feuille : ce qu'on crée le plus souvent d'abord.
 *
 * @param array[] $permis er_nav_ajouts_permis().
 * @return array[] Les mêmes, rangés.
 */
function er_tel_ajouts( $permis ) {
	$ordre = array( 'rencontre', 'livre', 'article', 'exposition', 'video', 'page', 'media', 'compte' );
	$range = array();
	foreach ( $ordre as $cle ) {
		if ( isset( $permis[ $cle ] ) ) {
			$range[ $cle ] = $permis[ $cle ];
		}
	}
	return $range + (array) $permis;
}

/**
 * Le nom du profil, à côté du prénom en tête du menu.
 *
 * @return string
 */
function er_tel_profil() {
	$noms = array(
		'administrateur' => __( 'Administration', 'er-librairie' ),
		'libraire'       => __( 'Libraire', 'er-librairie' ),
		'redaction'      => __( 'Rédaction', 'er-librairie' ),
	);
	return $noms[ function_exists( 'er_profil' ) ? er_profil() : '' ] ?? '';
}

/**
 * Les pictos du téléphone qui ne sont pas dans ceux du menu : l'objectif, la croix, le chevron, la loupe.
 *
 * @param string $cle    La clé : un picto du menu (er_nav_pictos()) ou d'ici.
 * @param int    $taille Sa taille, en pixels.
 * @param string $classe Sa classe.
 * @return string Du SVG fixe.
 */
function er_tel_picto( $cle, $taille, $classe = '' ) {
	$ici = array(
		'objectif' => '<path d="M3.75 7.5h3.5l1.5-2.25h6.5l1.5 2.25h3.5v11.25H3.75z"/><circle cx="12" cy="12.75" r="3.5"/>',
		'croix'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'chevron'  => '<path d="M9 6l6 6-6 6"/>',
		'loupe'    => '<circle cx="10.5" cy="10.5" r="6"/><path d="M15 15l5 5"/>',
	);
	if ( ! isset( $ici[ $cle ] ) ) {
		return er_nav_picto( $cle, $taille, $classe );
	}
	return '<svg class="' . esc_attr( $classe ) . '" width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
		. ' stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $ici[ $cle ] . '</svg>';
}

/**
 * Le menu qui s'ouvre depuis la gauche : le prénom et le profil, les espaces par maison, le pied.
 *
 * @param array[] $maisons er_tel_ranger().
 * @param string  $ici     L'espace où l'on est.
 * @param array   $pied    prenom, profil, site, profil_adresse, sortie : des textes et des adresses.
 * @return string Du HTML échappé.
 */
function er_tel_tiroir_html( $maisons, $ici, $pied ) {
	$defs = er_nav_espaces();
	$h    = '<div id="er-tiroir" class="er-tiroir" hidden><div class="er-tiroir__voile" data-er-fermer></div>'
		. '<nav class="er-tiroir__boite" aria-label="' . esc_attr__( 'Menu', 'er-librairie' ) . '" tabindex="-1">'
		. '<div class="er-tiroir__tete"><p class="er-tiroir__qui"><strong>' . esc_html( $pied['prenom'] ) . '</strong>'
		. ( '' !== $pied['profil'] ? '<span aria-hidden="true"> · </span>' . esc_html( $pied['profil'] ) : '' ) . '</p>'
		. '<button type="button" class="er-tiroir__fermer" data-er-fermer>' . er_tel_picto( 'croix', 22 ) . '<span class="screen-reader-text">' . esc_html__( 'Fermer le menu', 'er-librairie' ) . '</span></button></div>'
		. '<div class="er-tiroir__corps">';
	foreach ( $maisons as $maison ) {
		$h .= '<p class="er-tiroir__maison">' . esc_html( $maison['nom'] ) . '</p><ul class="er-tiroir__espaces">';
		foreach ( $maison['espaces'] as $cle => $entrees ) {
			$ouvert = $cle === $ici;
			$n      = er_tel_compte( $entrees );
			$court  = $defs[ $cle ]['court'] ?? $cle;
			$h     .= '<li class="er-tiroir__espace' . ( $ouvert ? ' est-ouvert' : '' ) . '"' . er_nav_style( $cle ) . '>'
				. '<div class="er-tiroir__ligne"><a class="er-tiroir__lien" href="' . esc_url( $entrees[0]['adresse'] ) . '">'
				. '<span class="er-tiroir__carre">' . er_nav_picto( $cle, 20, 'er-tiroir__picto' ) . '</span>'
				. '<span class="er-tiroir__nom">' . esc_html( $court ) . '</span>'
				. ( $n ? '<span class="er-tiroir__compte">' . (int) $n . '</span>' : '' ) . '</a>';
			if ( count( $entrees ) > 1 ) {
				$h .= '<button type="button" class="er-tiroir__deplier" aria-expanded="' . ( $ouvert ? 'true' : 'false' ) . '" aria-controls="er-tiroir-' . esc_attr( $cle ) . '">'
					. er_tel_picto( 'chevron', 18 )
					/* translators: %s : le nom de l'espace (« Boutique »). */
					. '<span class="screen-reader-text">' . esc_html( sprintf( __( 'Les pages de « %s »', 'er-librairie' ), $court ) ) . '</span></button>';
			}
			$h .= '</div>';
			if ( count( $entrees ) > 1 ) {
				$h .= '<ul class="er-tiroir__pages" id="er-tiroir-' . esc_attr( $cle ) . '"' . ( $ouvert ? '' : ' hidden' ) . '>';
				foreach ( $entrees as $entree ) {
					$sous_ici = $entree['ici'] && in_array( true, array_column( $entree['sous'], 'ici' ), true );
					$h       .= '<li><a class="er-tiroir__page' . ( $entree['ici'] ? ' est-ici' : '' ) . '" href="' . esc_url( $entree['adresse'] ) . '"'
						. ( $entree['ici'] && ! $sous_ici ? ' aria-current="page"' : '' ) . '><span>' . esc_html( $entree['libelle'] ) . '</span>'
						. ( $entree['compte'] ? '<span class="er-tiroir__compte">' . (int) $entree['compte'] . '</span>' : '' ) . '</a>';
					if ( $entree['ici'] && count( $entree['sous'] ) > 1 ) {
						$h .= '<ul class="er-tiroir__sous">';
						foreach ( $entree['sous'] as $sous ) {
							$h .= '<li><a class="er-tiroir__page' . ( $sous['ici'] ? ' est-ici' : '' ) . '" href="' . esc_url( $sous['adresse'] ) . '"' . ( $sous['ici'] ? ' aria-current="page"' : '' ) . '>'
								. '<span>' . esc_html( $sous['libelle'] ) . '</span>'
								. ( $sous['compte'] ? '<span class="er-tiroir__compte">' . (int) $sous['compte'] . '</span>' : '' ) . '</a></li>';
						}
						$h .= '</ul>';
					}
					$h .= '</li>';
				}
				$h .= '</ul>';
			}
			$h .= '</li>';
		}
		$h .= '</ul>';
	}
	return $h . '</div><div class="er-tiroir__pied">'
		. '<a class="er-tiroir__site" href="' . esc_url( $pied['site'] ) . '" target="_blank" rel="noopener"><span>' . esc_html__( 'Voir le site', 'er-librairie' ) . '</span><span aria-hidden="true">↗</span></a>'
		. '<p class="er-tiroir__compte-perso"><a href="' . esc_url( $pied['profil_adresse'] ) . '">' . esc_html__( 'Mon profil', 'er-librairie' ) . '</a><span aria-hidden="true"> · </span>'
		. '<a href="' . esc_url( $pied['sortie'] ) . '">' . esc_html__( 'Se déconnecter', 'er-librairie' ) . '</a></p>'
		. '</div></nav></div>';
}

/**
 * La feuille « Ajouter » : une case par ce qu'on a le droit de créer, à la couleur de son espace.
 *
 * @param array[] $ajouts er_tel_ajouts().
 * @return string Du HTML échappé ; '' sans ajout.
 */
function er_tel_feuille_html( $ajouts ) {
	if ( ! $ajouts ) {
		return '';
	}
	$h = '<div id="er-ajouter" class="er-feuille" hidden><div class="er-feuille__voile" data-er-fermer></div>'
		. '<div class="er-feuille__boite" role="dialog" aria-modal="true" aria-labelledby="er-ajouter-titre" tabindex="-1">'
		. '<div class="er-feuille__tete"><h2 id="er-ajouter-titre" class="er-feuille__titre">' . esc_html__( 'Ajouter', 'er-librairie' ) . '</h2>'
		. '<button type="button" class="er-feuille__fermer" data-er-fermer>' . er_tel_picto( 'croix', 22 ) . '<span class="screen-reader-text">' . esc_html__( 'Fermer', 'er-librairie' ) . '</span></button></div>'
		. '<ul class="er-feuille__cases">';
	foreach ( $ajouts as $cle => $ajout ) {
		$h .= '<li><a class="er-feuille__case" href="' . esc_url( $ajout['adresse'] ) . '"' . er_nav_style( $ajout['espace'] ) . '>'
			. '<span class="er-feuille__carre">' . er_nav_picto( 'editions' === $ajout['espace'] ? 'livres' : er_nav_picto_ajout( $cle ), 26, 'er-feuille__picto' ) . '</span>'
			. '<span class="er-feuille__mot">' . esc_html( $ajout['mot'] ) . '</span></a></li>';
	}
	return $h . '</ul></div></div>';
}

/**
 * La barre du bas : l'accueil, l'agenda, l'objectif, « Ajouter », BerdIAev. Une entrée dont la personne n'a pas
 * l'usage (pas d'agenda pour qui n'édite pas les événements, ni objectif ni BerdIAev sans l'assistant) s'efface.
 *
 * @param array $bas accueil, agenda (array( adresse, ici ) ou null), ajouter (bool), ia (null, ou array( ici,
 *                   attente, avatar ) : avatar, du HTML échappé).
 * @return string Du HTML échappé.
 */
function er_tel_bas_html( $bas ) {
	$lien = function ( $entree, $picto, $mot ) {
		if ( ! $entree ) {
			return '';
		}
		return '<a class="er-bas__entree' . ( $entree[1] ? ' est-ici' : '' ) . '" href="' . esc_url( $entree[0] ) . '"' . ( $entree[1] ? ' aria-current="page"' : '' ) . '>'
			. er_tel_picto( $picto, 24, 'er-bas__picto' ) . '<span class="er-bas__mot">' . esc_html( $mot ) . '</span></a>';
	};
	$h  = '<nav class="er-bas" aria-label="' . esc_attr__( 'Raccourcis', 'er-librairie' ) . '">';
	$h .= $lien( $bas['accueil'], 'accueil', __( 'Accueil', 'er-librairie' ) );
	$h .= $lien( $bas['agenda'], 'evenements', __( 'Agenda', 'er-librairie' ) );
	if ( $bas['ia'] ) {
		$h .= '<label class="er-bas__objectif"><input type="file" class="er-bas__photo" accept="image/*" capture="environment">'
			. '<span class="er-bas__noir">' . er_tel_picto( 'objectif', 26 ) . '</span>'
			. '<span class="screen-reader-text">' . esc_html__( 'Photographier, pour BerdIAev', 'er-librairie' ) . '</span></label>';
	}
	if ( $bas['ajouter'] ) {
		$h .= '<button type="button" class="er-bas__entree" data-er-ouvre="er-ajouter" aria-expanded="false" aria-controls="er-ajouter">'
			. er_tel_picto( 'plus', 24, 'er-bas__picto er-bas__plus' ) . er_tel_picto( 'croix', 24, 'er-bas__picto er-bas__croix' )
			. '<span class="er-bas__mot">' . esc_html__( 'Ajouter', 'er-librairie' ) . '</span></button>';
	}
	if ( $bas['ia'] ) {
		list( $ici, $attente, $avatar ) = $bas['ia'];

		$h .= '<button type="button" class="er-bas__entree er-bas__ia' . ( $ici ? ' est-ici' : '' ) . '" data-er-ia>'
			. '<span class="er-bas__portrait">' . $avatar . '<span class="ia-badge ia-badge--petit" data-ia-badge' . ( $attente ? '' : ' hidden' ) . '>' . ( $attente > 9 ? '9+' : (int) $attente ) . '</span></span>'
			. '<span class="er-bas__mot">' . ( function_exists( 'er_ia_nom_html' ) ? er_ia_nom_html() : 'BerdIAev' ) . '</span></button>';
	}
	return $h . '</nav>';
}

/**
 * Montrer la barre du bas sur cette page : partout dans le back-office, sauf dans l'éditeur de blocs, qui a la sienne.
 * Le menu (≡), lui, s'ouvre partout.
 *
 * @return bool
 */
function er_tel_montrer() {
	static $oui = null;
	if ( null === $oui ) {
		$ecran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$oui   = is_admin() && is_admin_bar_showing() && ! ( $ecran && method_exists( $ecran, 'is_block_editor' ) && $ecran->is_block_editor() );
	}
	return $oui;
}

/**
 * Ce que la barre du bas montre pour la personne connectée, sur la page où elle est.
 *
 * @return array Voir er_tel_bas_html().
 */
function er_tel_bas() {
	global $plugin_page;
	$espaces = er_nav_donnees();
	$ici     = er_nav_espace_ici( $espaces );
	$page    = (string) $plugin_page;
	$ia      = function_exists( 'er_ia_peut' ) && er_ia_peut();
	$agenda  = current_user_can( 'edit_posts' ) && post_type_exists( 'er_evenement' );
	return array(
		'accueil' => isset( $espaces['accueil'][0] ) ? array( $espaces['accueil'][0]['adresse'], 'accueil' === $ici && 'er-assistant' !== $page ) : null,
		'agenda'  => $agenda ? array( er_barre_adresse( 'er-evenements', 'edit.php?post_type=er_evenement' ), 'er-evenements' === $page ) : null,
		'ajouter' => (bool) er_nav_ajouts_permis( 'current_user_can' ),
		'ia'      => $ia ? array( 'er-assistant' === $page, er_ia_en_attente(), er_ia_avatar_html( 30 ) ) : null,
	);
}

// Au pied de chaque page : la barre du bas et la feuille « Ajouter » (pas dans l'éditeur de blocs), le menu.
add_action(
	'admin_footer',
	function () {
		if ( ! is_admin_bar_showing() ) {
			return;
		}
		$espaces = er_nav_donnees();
		$moi     = wp_get_current_user();
		$prenom  = trim( (string) $moi->first_name );
		if ( '' === $prenom ) {
			$prenom = '' !== trim( (string) $moi->display_name ) ? (string) $moi->display_name : (string) $moi->user_login;
		}
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- du HTML échappé morceau par morceau.
		if ( er_tel_montrer() ) {
			echo er_tel_bas_html( er_tel_bas() );
			echo er_tel_feuille_html( er_tel_ajouts( er_nav_ajouts_permis( 'current_user_can' ) ) );
		}
		echo er_tel_tiroir_html(
			er_tel_ranger( $espaces ),
			er_nav_espace_ici( $espaces ),
			array(
				'prenom'         => $prenom,
				'profil'         => er_tel_profil(),
				'site'           => home_url( '/' ),
				'profil_adresse' => get_edit_profile_url( $moi->ID ),
				'sortie'         => wp_logout_url(),
			)
		);
		// phpcs:enable
	}
);

// Le corps de la page sait que la barre du bas est là (la place qu'elle prend, le lanceur de BerdIAev qui s'efface).
add_filter(
	'admin_body_class',
	function ( $classes ) {
		return er_tel_montrer() ? $classes . ' er-tel' : $classes;
	}
);

// Dans la barre du haut : le menu (≡) à gauche, avant le logo ; la loupe à droite. Cachés sur un grand écran.
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		if ( ! is_admin() ) {
			return;
		}
		$barre->add_node(
			array(
				'id'    => 'er-menu-mobile',
				'title' => '<span class="er-burger" aria-hidden="true"><i></i><i></i><i></i></span><span class="screen-reader-text">' . esc_html__( 'Menu', 'er-librairie' ) . '</span>',
				'href'  => '#er-tiroir',
			)
		);
	},
	25
);
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		if ( ! is_admin() || ! $barre->get_node( 'er-chercher' ) ) {
			return;
		}
		$barre->add_node(
			array(
				'id'     => 'er-loupe',
				'parent' => 'top-secondary',
				'title'  => er_tel_picto( 'loupe', 24 ) . '<span class="screen-reader-text">' . esc_html__( 'Chercher', 'er-librairie' ) . '</span>',
				'href'   => '#er-chercher-champ',
			)
		);
	},
	1004
);

add_action(
	'admin_enqueue_scripts',
	function () {
		if ( ! is_admin_bar_showing() ) {
			return;
		}
		$base = dirname( __DIR__, 2 ) . '/er-librairie.php';
		wp_enqueue_style( 'er-telephone', plugins_url( 'assets/css/telephone.css', $base ), array( 'er-nav' ), er_bo_version( 'assets/css/telephone.css' ) );
		wp_enqueue_script( 'er-telephone', plugins_url( 'assets/js/telephone.js', $base ), array(), er_bo_version( 'assets/js/telephone.js' ), true );
	},
	20
);
