<?php
/**
 * Le menu par espaces (19 déc. 2026 ; Figma, pages « Menu par type — propositions » et « Menu — aquarelles
 * profondes ») : l'accueil, la boutique, les éditions, le journal, les événements, les vidéos, le site, les réglages,
 * chacun de sa couleur (les aquarelles profondes : garance, ocre, indigo, vert de vessie, violet, terre de Sienne, gris
 * de Payne).
 *
 * Le rail (R2), retenu le 19 déc. après l'essai de l'accordéon (« on va garder le rail, c'est beaucoup plus clair ») :
 * une colonne de carrés à pictos pour changer d'espace ; à côté, les pages de l'espace où l'on est. Le carré choisi
 * se prolonge dans la colonne, comme l'onglet d'un classeur.
 *
 * La page où l'on est prend la couleur profonde de son espace, texte en papier (« en plus foncé, pas plus clair, pour
 * donner du sens au menu ») ; la barre du haut aussi. L'espace se lit du clair au foncé : la teinte, puis la couleur
 * pleine. Le menu de WordPress reste calculé (le chemin et le menu du téléphone s'en servent) ; sur ordinateur, il cède
 * la place à celui-ci. Au téléphone, la navigation G (telephone.php) : le menu depuis la gauche, une barre en bas.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les espaces, dans l'ordre du menu : leur nom, leur nom court (sous le carré du rail) et leurs couleurs. La couleur
 * profonde porte la page choisie et la barre ; la teinte (la couleur mêlée au papier, à 80 %) le fond de l'espace ouvert ;
 * le bord, un cran plus sombre que la teinte, entoure les carrés du rail. L'accueil n'a pas de couleur : l'encre.
 *
 * @return array[]
 */
function er_nav_espaces() {
	// Un module peut changer les couleurs d'un espace (BerdIAev met l'accueil à la pervenche).
	return apply_filters( 'er_nav_espaces', er_nav_espaces_de_base() );
}

/**
 * Les espaces, tels que définis ici.
 *
 * @return array
 */
function er_nav_espaces_de_base() {
	return array(
		'accueil'    => array(
			'nom'     => __( 'L’accueil', 'er-librairie' ),
			'court'   => __( 'Accueil', 'er-librairie' ),
			'couleur' => '',
			'teinte'  => '#ECEAE4',
			'bord'    => '#C9C6BF',
		),
		'boutique'   => array(
			'nom'     => __( 'La boutique', 'er-librairie' ),
			'court'   => __( 'Boutique', 'er-librairie' ),
			'couleur' => '#A9564D',
			'teinte'  => '#EDDBD6',
			'bord'    => '#DEB9AF',
		),
		'editions'   => array(
			'nom'     => __( 'Les éditions', 'er-librairie' ),
			'court'   => __( 'Éditions', 'er-librairie' ),
			'couleur' => '#8C6A1F',
			'teinte'  => '#E7DFCD',
			'bord'    => '#D7C9A9',
		),
		'journal'    => array(
			'nom'     => __( 'Le journal', 'er-librairie' ),
			'court'   => __( 'Journal', 'er-librairie' ),
			'couleur' => '#3F6E98',
			'teinte'  => '#D8E0E5',
			'bord'    => '#B7C7D0',
		),
		'evenements' => array(
			'nom'     => __( 'Les événements', 'er-librairie' ),
			'court'   => __( 'Événements', 'er-librairie' ),
			'couleur' => '#3F7E5C',
			'teinte'  => '#D8E3D9',
			'bord'    => '#B9CDBA',
		),
		'videos'     => array(
			'nom'     => __( 'Les vidéos', 'er-librairie' ),
			'court'   => __( 'Vidéos', 'er-librairie' ),
			'couleur' => '#6E5B9E',
			'teinte'  => '#E1DCE6',
			'bord'    => '#C6BCD0',
		),
		'site'       => array(
			'nom'     => __( 'Le site', 'er-librairie' ),
			'court'   => __( 'Site', 'er-librairie' ),
			'couleur' => '#9A5A28',
			'teinte'  => '#EADCCE',
			'bord'    => '#DBC2A8',
		),
		// Les statistiques (André, 19 déc. : « transforme le tableau de bord en un espace stats […], on développera plus
		// tard ») : le tableau de bord et les statistiques de WooCommerce. Le bleu canard, la seule teinte qui manquait.
		'stats'      => array(
			'nom'     => __( 'Les statistiques', 'er-librairie' ),
			'court'   => __( 'Stats', 'er-librairie' ),
			'couleur' => '#2B6F75',
			'teinte'  => '#D6E3E3',
			'bord'    => '#B4CDCE',
		),
		'reglages'   => array(
			'nom'     => __( 'Les réglages', 'er-librairie' ),
			'court'   => __( 'Réglages', 'er-librairie' ),
			'couleur' => '#6F6B63',
			'teinte'  => '#E1DFDA',
			'bord'    => '#CAC6BC',
		),
	);
}

/**
 * Ce qu'on peut ajouter, espace par espace : le libellé dans le panneau du « + » (« Un livre »), celui du bouton en tête
 * de la colonne (« Ajouter un produit »), l'adresse et le droit qu'il faut. Le premier de chaque espace est son bouton.
 *
 * @return array[]
 */
function er_nav_ajouts() {
	return array(
		'livre'      => array( 'boutique', __( 'Un produit', 'er-librairie' ), __( 'Ajouter un produit', 'er-librairie' ), 'post-new.php?post_type=product', 'edit_products' ),
		'article'    => array( 'journal', __( 'Un article', 'er-librairie' ), __( 'Écrire un article', 'er-librairie' ), 'post-new.php', 'edit_posts' ),
		'rencontre'  => array( 'evenements', __( 'Une rencontre', 'er-librairie' ), __( 'Annoncer une rencontre', 'er-librairie' ), 'edit.php?post_type=er_evenement&page=er-annoncer', 'edit_posts' ),
		'exposition' => array( 'evenements', __( 'Une exposition', 'er-librairie' ), __( 'Ajouter une exposition', 'er-librairie' ), 'post-new.php?post_type=er_exposition', 'edit_posts' ),
		'video'      => array( 'videos', __( 'Une vidéo', 'er-librairie' ), __( 'Ajouter une vidéo', 'er-librairie' ), 'post-new.php?post_type=er_media', 'edit_posts' ),
		'page'       => array( 'site', __( 'Une page', 'er-librairie' ), __( 'Ajouter une page', 'er-librairie' ), 'post-new.php?post_type=page', 'edit_pages' ),
		'media'      => array( 'site', __( 'Une image', 'er-librairie' ), __( 'Ajouter un média', 'er-librairie' ), 'media-new.php', 'upload_files' ),
		'compte'     => array( 'reglages', __( 'Un compte', 'er-librairie' ), __( 'Créer un compte', 'er-librairie' ), 'user-new.php', 'create_users' ),
	);
}

/**
 * Les ajouts permis à la personne connectée, dans l'ordre de er_nav_ajouts() ; les éditions reprennent le livre.
 *
 * @param callable $peut Le contrôle des droits (current_user_can) ; les types absents (pas de vidéos) sont écartés.
 * @return array[] Par clé : espace, mot, bouton, adresse (complète).
 */
function er_nav_ajouts_permis( $peut ) {
	$types  = array(
		'exposition' => 'er_exposition',
		'rencontre'  => 'er_evenement',
		'video'      => 'er_media',
	);
	$permis  = array();
	foreach ( er_nav_ajouts() as $cle => list( $espace, $mot, $bouton, $adresse, $droit ) ) {
		if ( ! $peut( $droit ) || ( isset( $types[ $cle ] ) && ! post_type_exists( $types[ $cle ] ) ) ) {
			continue;
		}
		$permis[ $cle ] = array(
			'espace'  => $espace,
			'mot'     => $mot,
			'bouton'  => $bouton,
			'adresse' => admin_url( $adresse ),
		);
	}
	return $permis;
}

/**
 * Le bouton en tête de la colonne d'un espace : son premier ajout (les éditions : un livre). Rien à l'accueil.
 *
 * @param string  $espace L'espace.
 * @param array[] $permis er_nav_ajouts_permis().
 * @return array|null
 */
function er_nav_ajout_de( $espace, $permis ) {
	$cherche = 'editions' === $espace ? 'boutique' : $espace;
	foreach ( $permis as $ajout ) {
		if ( $ajout['espace'] === $cherche ) {
			return $ajout;
		}
	}
	return null;
}

/**
 * L'espace d'une entrée du menu de WordPress, d'après son adresse. Ce qui n'est pas prévu (une extension qu'on
 * ajouterait) va dans les réglages : rien ne se perd.
 *
 * @param string $slug L'entrée (« edit.php?post_type=product », « woocommerce », « mlang »…).
 * @return string La clé de l'espace.
 */
function er_nav_espace_de( $slug ) {
	$slug  = str_replace( '&amp;', '&', (string) $slug );
	$fixes = array(
		'er-accueil'                      => 'accueil',
		'er-tableau'                      => 'stats',
		'index.php'                       => 'accueil',
		'edit.php?post_type=product'      => 'boutique',
		'er-catalogue'                    => 'editions',
		'edit.php'                        => 'journal',
		'edit.php?post_type=er_evenement' => 'evenements',
		'edit.php?post_type=er_exposition' => 'evenements',
		'edit.php?post_type=er_media'     => 'videos',
		'edit.php?post_type=page'         => 'site',
		'upload.php'                      => 'site',
		'themes.php'                      => 'site',
		'edit-comments.php'               => 'site',
		'nav-menus.php'                   => 'site',
		'site-editor.php'                 => 'site',
	);
	if ( isset( $fixes[ $slug ] ) ) {
		return $fixes[ $slug ];
	}
	// Le tableau de bord d'un espace (espace.php) : « er-espace-boutique » va dans la boutique.
	if ( 0 === strpos( $slug, 'er-espace-' ) && isset( er_nav_espaces_de_base()[ substr( $slug, 10 ) ] ) ) {
		return substr( $slug, 10 );
	}
	// Les statistiques de WooCommerce rejoignent le tableau de bord.
	if ( false !== strpos( $slug, 'path=/analytics' ) ) {
		return 'stats';
	}
	// WooCommerce : les commandes, le marketing, les paiements.
	if ( 0 === strpos( $slug, 'woocommerce' ) || 0 === strpos( $slug, 'wc-' ) || false !== strpos( $slug, 'page=wc-' ) || false !== strpos( $slug, 'post_type=shop_' ) ) {
		return 'boutique';
	}
	return 'reglages';
}

/**
 * Le nombre qu'une entrée affiche (« Extensions 4 », « Commentaires 2 ») : WordPress le met dans le libellé, en
 * « count-4 ». Zéro s'il n'y en a pas.
 *
 * @param string $libelle Le libellé du menu, avec sa pastille.
 * @return int
 */
function er_nav_compte( $libelle ) {
	return preg_match( '/\bcount-(\d+)\b/', (string) $libelle, $m ) ? (int) $m[1] : 0;
}

/**
 * Le menu de WordPress rangé par espaces. Chaque entrée garde son sous-menu (les rayons, les auteurs sous « Livres »…),
 * montré sous l'entrée où l'on est. Les éditions ont « Le catalogue » : les livres d'YMCA-Press, la liste des livres
 * filtrée sur l'éditeur.
 *
 * @param array  $menu       Le menu ($menu), dans son ordre.
 * @param array  $sous_menus Les sous-menus ($submenu).
 * @param string $haut_ici   L'entrée où l'on est (« er-catalogue » pour le catalogue).
 * @param string $sous_ici   L'entrée du sous-menu où l'on est.
 * @param string $catalogue  L'adresse du catalogue d'YMCA-Press, ou '' (pas d'éditeur, ou pas le droit aux livres).
 * @return array[] Par espace, dans l'ordre de er_nav_espaces(), ses entrées : slug, libelle, adresse, compte, ici, sous.
 */
function er_nav_ranger( $menu, $sous_menus, $haut_ici, $sous_ici, $catalogue = '' ) {
	$espaces = array_fill_keys( array_keys( er_nav_espaces() ), array() );
	foreach ( (array) $menu as $item ) {
		$slug = (string) ( $item[2] ?? '' );
		if ( '' === $slug || 0 === strpos( $slug, 'separator' ) || 0 === strpos( $slug, 'er-filet' ) || false !== strpos( (string) ( $item[4] ?? '' ), 'wp-menu-separator' ) ) {
			continue;
		}
		$libelle = er_barre_libelle( $item[0] ?? '' );
		if ( '' === $libelle ) {
			continue;
		}
		$ici  = $slug === (string) $haut_ici;
		$sous = array();
		foreach ( array_values( (array) ( $sous_menus[ $slug ] ?? array() ) ) as $s ) {
			$mot = er_barre_libelle( $s[0] ?? '' );
			if ( '' === $mot || ! isset( $s[2] ) ) {
				continue;
			}
			$sous[] = array(
				'slug'    => (string) $s[2],
				'libelle' => $mot,
				'adresse' => er_barre_adresse( $s[2], $slug ),
				'compte'  => er_nav_compte( $s[0] ?? '' ),
				'ici'     => $ici && (string) $s[2] === (string) $sous_ici,
			);
		}
		$espaces[ er_nav_espace_de( $slug ) ][] = array(
			'slug'    => $slug,
			'libelle' => $libelle,
			'adresse' => $sous ? $sous[0]['adresse'] : er_barre_adresse( $slug ),
			'compte'  => er_nav_compte( $item[0] ?? '' ),
			'ici'     => $ici,
			'sous'    => $sous,
		);
		if ( 'edit.php?post_type=product' === $slug && '' !== (string) $catalogue ) {
			$espaces['editions'][] = array(
				'slug'    => 'er-catalogue',
				'libelle' => __( 'Le catalogue', 'er-librairie' ),
				'adresse' => (string) $catalogue,
				'compte'  => 0,
				'ici'     => 'er-catalogue' === (string) $haut_ici,
				'sous'    => array(),
			);
		}
	}
	return array_filter( $espaces );
}

/**
 * Les espaces qui ont leur tableau de bord (espace.php) : la première entrée de leur menu, celle où mène le rail
 * (André, 19 déc. 2026 : « le tableau de bord devient qu'une entrée parmi d'autres […], celle sur laquelle on tombe en
 * premier »). L'accueil et les statistiques ont déjà le leur.
 *
 * @return string[]
 */
function er_nav_tableaux_espaces() {
	return array( 'boutique', 'editions', 'journal', 'evenements', 'videos', 'site', 'reglages' );
}

/**
 * Le menu rangé, avec en tête de chaque espace son tableau de bord, choisi quand on y est.
 *
 * @param array[] $espaces er_nav_ranger().
 * @param string  $haut    L'entrée où l'on est (« er-espace-boutique » sur le tableau de bord de la boutique).
 * @return array[]
 */
function er_nav_tableaux( $espaces, $haut ) {
	foreach ( er_nav_tableaux_espaces() as $cle ) {
		if ( empty( $espaces[ $cle ] ) ) {
			continue;
		}
		$slug = 'er-espace-' . $cle;
		array_unshift(
			$espaces[ $cle ],
			array(
				'slug'    => $slug,
				'libelle' => __( 'Tableau de bord', 'er-librairie' ),
				'adresse' => admin_url( 'admin.php?page=' . $slug ),
				'compte'  => 0,
				'ici'     => $slug === (string) $haut,
				'sous'    => array(),
			)
		);
	}
	return $espaces;
}

/**
 * L'espace où l'on est : celui de l'entrée choisie ; l'accueil sinon (ou le premier espace, pour qui n'a pas
 * l'accueil).
 *
 * @param array[] $espaces er_nav_ranger().
 * @return string
 */
function er_nav_espace_ici( $espaces ) {
	foreach ( $espaces as $cle => $entrees ) {
		foreach ( $entrees as $entree ) {
			if ( $entree['ici'] ) {
				return (string) $cle;
			}
		}
	}
	return isset( $espaces['accueil'] ) ? 'accueil' : (string) array_key_first( $espaces );
}

/**
 * Les pictos du rail et des pages : un trait de 1,5 sur une grille de 24, comme ceux de l'accueil.
 *
 * @return string[]
 */
function er_nav_pictos() {
	return array(
		'accueil'      => '<path d="M4.5 11 12 4.75 19.5 11v8.75h-5v-5.25h-5v5.25h-5z"/>',
		'boutique'     => '<path d="M5.25 8.25h13.5l-1 12H6.25z"/><path d="M9 8.25V7a3 3 0 0 1 6 0v1.25"/>',
		'editions'     => '<path d="M12 6.75C10 5.25 7 5 4.25 5.5v12.75c2.75-.5 5.75-.25 7.75 1.25 2-1.5 5-1.75 7.75-1.25V5.5C17 5 14 5.25 12 6.75z"/><path d="M12 6.75v12.75"/>',
		'journal'      => '<path d="M4.5 5.25h11.25v13.5a1.5 1.5 0 0 1-1.5 1.5H6a1.5 1.5 0 0 1-1.5-1.5z"/><path d="M15.75 9h3.75v9.75a1.5 1.5 0 0 1-3 0"/><path d="M7.5 9h5.25M7.5 12h5.25M7.5 15h3.5"/>',
		'evenements'   => '<path d="M3.75 5.25h16.5v15H3.75z"/><path d="M3.75 9.75h16.5M8.25 3v4.5M15.75 3v4.5"/>',
		'videos'       => '<path d="M3.75 5.25h16.5v13.5H3.75z"/><path d="M10.25 9.25v5.5l4.75-2.75z" fill="currentColor"/>',
		'site'         => '<circle cx="12" cy="12" r="8"/><path d="M4 12h16M12 4c2.2 2.4 3.3 5 3.3 8s-1.1 5.6-3.3 8c-2.2-2.4-3.3-5-3.3-8S9.8 6.4 12 4z"/>',
		'reglages'     => '<path d="M4.5 7h8.25M17.25 7h2.25M4.5 12h3M11.25 12h8.25M4.5 17h10.5M18.75 17h.75"/><circle cx="15" cy="7" r="2"/><circle cx="9.5" cy="12" r="2"/><circle cx="16.75" cy="17" r="2"/>',
		'stats'        => '<path d="M4.5 19.5h15"/><path d="M7 16.5v-5M12 16.5V6.75M17 16.5v-8"/>',
		'tableau'      => '<path d="M4.5 4.5h6v6h-6zM13.5 4.5h6v6h-6zM4.5 13.5h6v6h-6zM13.5 13.5h6v6h-6z"/>',
		'commandes'    => '<path d="M3.75 7.5 12 3.75l8.25 3.75v9L12 20.25 3.75 16.5z"/><path d="M3.75 7.5 12 11.25l8.25-3.75M12 11.25v9"/>',
		'livres'       => '<path d="M6 3.75h11.25v16.5H7.5A1.5 1.5 0 0 1 6 18.75z"/><path d="M6 17.25h11.25"/><path d="M9.75 7.5h4.5"/>',
		'statistiques' => '<path d="M4.5 19.5h15"/><path d="M7 16.5v-5M12 16.5V6.75M17 16.5v-8"/>',
		'marketing'    => '<path d="M4.5 10v4h3l7.5 4.5v-13L7.5 10z"/><path d="M18.25 9.5a3.5 3.5 0 0 1 0 5"/>',
		'paiements'    => '<path d="M3.75 6.75h16.5v10.5H3.75z"/><path d="M3.75 10.5h16.5M7 14.25h3"/>',
		'expositions'  => '<path d="M4.5 4.5h15v15h-15z"/><path d="M4.5 15.75l4.5-4.5 3.75 3.75 2.25-2.25 4.5 4.5"/>',
		'page'         => '<path d="M6.75 3.75h7.5l3.75 3.75v12.75H6.75z"/><path d="M14.25 3.75V7.5H18M9.75 12h4.5M9.75 15h4.5"/>',
		'medias'       => '<path d="M6.75 6.75h13.5v12H6.75z"/><path d="M3.75 15.75v-12h13.5"/><path d="M6.75 16.5l4-3.75 3 2.5 2.25-1.75 4.25 3.5"/>',
		'apparence'    => '<path d="M19.5 4.5 11.25 12.75"/><path d="M11.25 12.75c-1.5-1.5-4.25-1-5 1.4-.45 1.45-1 2.85-2.5 3.6 2.4 1.2 6.4 1.1 7.65-1 .7-1.2.6-2.9-.15-4z"/>',
		'commentaires' => '<path d="M4.5 5.25h15v10.5h-8.25L7.5 19.5v-3.75h-3z"/>',
		'comptes'      => '<circle cx="12" cy="8.25" r="3.5"/><path d="M5.25 20c0-3.75 3-6.25 6.75-6.25S18.75 16.25 18.75 20"/>',
		'extensions'   => '<path d="M9 3.75v4.5M15 3.75v4.5"/><path d="M6.75 8.25h10.5v3a5.25 5.25 0 0 1-10.5 0z"/><path d="M12 16.5v3.75"/>',
		'outils'       => '<path d="M14.5 4.25a4.25 4.25 0 0 0-4 5.75L4.5 16v3.5H8l6-6a4.25 4.25 0 0 0 5.75-4L17 12.25l-2.75-.5-.5-2.75z"/>',
		'langues'      => '<path d="M4.5 6h8.25M8.6 4.25V6M11 6c-.75 3.25-2.75 5.75-6.5 7M6.5 8.5c1 1.9 2.75 3.4 5 4.25"/><path d="M12.75 20.25l3.75-9 3.75 9M14 17.25h5"/>',
		'cache'        => '<path d="M13.25 3.75 6 13.5h5.5l-.75 6.75L18 10.5h-5.5z"/>',
		'point'        => '<circle cx="12" cy="12" r="2.25"/>',
		'plus'         => '<path d="M12 5.25v13.5M5.25 12h13.5"/>',
		'retour'       => '<path d="M19.5 12h-15M10.5 6l-6 6 6 6"/>',
	);
}

/**
 * Le picto d'une page, d'après son entrée ; un simple point pour ce qui n'est pas prévu.
 *
 * @param string $slug L'entrée.
 * @return string La clé du picto.
 */
function er_nav_picto_de( $slug ) {
	$slug  = str_replace( '&amp;', '&', (string) $slug );
	$fixes = array(
		'er-accueil'                       => 'accueil',
		'er-tableau'                       => 'tableau',
		'index.php'                        => 'tableau',
		'woocommerce'                      => 'commandes',
		'edit.php?post_type=product'       => 'livres',
		'er-catalogue'                     => 'editions',
		'woocommerce-marketing'            => 'marketing',
		'edit.php'                         => 'journal',
		'edit.php?post_type=er_evenement'  => 'evenements',
		'edit.php?post_type=er_exposition' => 'expositions',
		'edit.php?post_type=er_media'      => 'videos',
		'edit.php?post_type=page'          => 'page',
		'upload.php'                       => 'medias',
		'themes.php'                       => 'apparence',
		'edit-comments.php'                => 'commentaires',
		'users.php'                        => 'comptes',
		'profile.php'                      => 'comptes',
		'plugins.php'                      => 'extensions',
		'tools.php'                        => 'outils',
		'options-general.php'              => 'reglages',
	);
	if ( isset( $fixes[ $slug ] ) ) {
		return $fixes[ $slug ];
	}
	if ( 0 === strpos( $slug, 'er-espace-' ) ) {
		return 'tableau';
	}
	if ( false !== strpos( $slug, 'analytics' ) ) {
		return 'statistiques';
	}
	if ( false !== strpos( $slug, 'checkout' ) || false !== strpos( $slug, 'payments' ) ) {
		return 'paiements';
	}
	if ( 0 === strpos( $slug, 'mlang' ) ) {
		return 'langues';
	}
	if ( false !== strpos( $slug, 'kinsta' ) ) {
		return 'cache';
	}
	return 'point';
}

/**
 * Le picto d'un ajout, dans le panneau du « + ».
 *
 * @param string $cle La clé de l'ajout (er_nav_ajouts()).
 * @return string La clé du picto.
 */
function er_nav_picto_ajout( $cle ) {
	$pictos = array(
		'livre'      => 'livres',
		'article'    => 'journal',
		'rencontre'  => 'evenements',
		'exposition' => 'expositions',
		'video'      => 'videos',
		'page'       => 'page',
		'media'      => 'medias',
		'compte'     => 'comptes',
	);
	return $pictos[ $cle ] ?? 'plus';
}

/**
 * Un picto, à la couleur du texte (currentColor).
 *
 * @param string $cle    La clé (er_nav_pictos()).
 * @param int    $taille Sa taille, en pixels.
 * @param string $classe Sa classe.
 * @return string Du SVG fixe.
 */
function er_nav_picto( $cle, $taille, $classe ) {
	$pictos = er_nav_pictos();
	return '<svg class="' . esc_attr( $classe ) . '" width="' . (int) $taille . '" height="' . (int) $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
		. ' stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
		. ( $pictos[ $cle ] ?? $pictos['point'] ) . '</svg>';
}

/**
 * Les couleurs d'un espace, en variables : --er-c la couleur profonde, --er-t la teinte, --er-b le bord des carrés.
 * L'accueil : l'encre, un carré de papier au trait d'encre secondaire.
 *
 * @param string $cle La clé de l'espace.
 * @return string L'attribut style, précédé d'une espace.
 */
function er_nav_style( $cle ) {
	// « neutre » (le « + » du rail et ce qu'il ouvre) : le papier et l'encre, quelle que soit la couleur de l'accueil.
	$def = er_nav_espaces()[ $cle ] ?? er_nav_espaces_de_base()['accueil'];
	if ( '' === $def['couleur'] ) {
		return ' style="--er-c:#1C1C1C;--er-t:' . esc_attr( $def['teinte'] ) . ';--er-b:' . esc_attr( $def['bord'] ) . ';--er-carre:#FEFCF8;--er-trait:#4A4A48"';
	}
	return ' style="--er-c:' . esc_attr( $def['couleur'] ) . ';--er-t:' . esc_attr( $def['teinte'] ) . ';--er-b:' . esc_attr( $def['bord'] ) . '"';
}

/**
 * Les pages d'un espace : une ligne par entrée (son picto dans le rail), le nombre qui attend ; sous l'entrée où l'on
 * est, son sous-menu, quand il a plus d'une page.
 *
 * @param array[] $entrees Les entrées de l'espace.
 * @param bool    $pictos  Avec les pictos (le rail).
 * @return string
 */
function er_nav_lignes( $entrees, $pictos ) {
	$h = '';
	foreach ( $entrees as $entree ) {
		$sous_ici = $entree['ici'] && in_array( true, array_column( $entree['sous'], 'ici' ), true );
		$h       .= '<li><a class="er-nav__page' . ( $entree['ici'] ? ' est-ici' : '' ) . '" href="' . esc_url( $entree['adresse'] ) . '"'
			. ( $entree['ici'] && ! $sous_ici ? ' aria-current="page"' : '' ) . '>'
			. ( $pictos ? er_nav_picto( er_nav_picto_de( $entree['slug'] ), 18, 'er-nav__picto' ) : '' )
			. '<span class="er-nav__mot">' . esc_html( $entree['libelle'] ) . '</span>'
			. ( $entree['compte'] ? '<span class="er-nav__compte">' . (int) $entree['compte'] . '</span>' : '' ) . '</a>';
		if ( $entree['ici'] && count( $entree['sous'] ) > 1 ) {
			$h .= '<ul class="er-nav__sous">';
			foreach ( $entree['sous'] as $sous ) {
				$h .= '<li><a' . ( $sous['ici'] ? ' class="est-ici" aria-current="page"' : '' ) . ' href="' . esc_url( $sous['adresse'] ) . '">'
					. '<span class="er-nav__mot">' . esc_html( $sous['libelle'] ) . '</span>'
					. ( $sous['compte'] ? '<span class="er-nav__compte">' . (int) $sous['compte'] . '</span>' : '' ) . '</a></li>';
			}
			$h .= '</ul>';
		}
		$h .= '</li>';
	}
	return $h;
}

/**
 * Le rail : les carrés des espaces, puis le « + » qui ouvre tout ce qu'on peut ajouter, « Voir le site » au bas ; à
 * côté, la colonne des pages de l'espace où l'on est, son tableau de bord en tête (son bouton « Ajouter » est passé
 * sur le tableau de bord, à droite : André, 19 déc.). Le « + » ouvert, la colonne montre les ajouts à la place des
 * pages (sans script : la case à cocher du <details>, lue par :has()).
 *
 * @param array[] $espaces er_nav_ranger().
 * @param string  $site    L'adresse du site (« Voir le site »).
 * @param array[] $permis  Les ajouts permis (er_nav_ajouts_permis()).
 * @return string Le HTML, échappé.
 */
function er_nav_html( $espaces, $site, $permis = array() ) {
	if ( ! $espaces ) {
		return '';
	}
	$defs = er_nav_espaces();
	$ici  = er_nav_espace_ici( $espaces );
	$h    = '<nav id="er-nav" class="er-nav' . ( '' !== $defs[ $ici ]['couleur'] ? ' est-colore' : '' ) . '" aria-label="' . esc_attr__( 'Menu principal', 'er-librairie' ) . '">';
	$h   .= '<div class="er-rail">';
	foreach ( $espaces as $cle => $entrees ) {
		$est = $cle === $ici;
		// Un nombre sur le carré, quand un module en donne un (à l'accueil : les conversations qui attendent).
		$badge = (int) apply_filters( 'er_nav_rail_badge', 0, $cle );
		$h    .= '<a class="er-rail__espace' . ( $est ? ' est-ici' : '' ) . '" href="' . esc_url( $entrees[0]['adresse'] ) . '"' . er_nav_style( $cle )
			. ( $est ? ' aria-current="true"' : '' ) . '>'
			. '<span class="er-rail__carre">' . er_nav_picto( $cle, 20, 'er-rail__picto' )
			. ( $badge > 0 ? '<span class="er-rail__badge" data-ia-badge>' . (int) $badge . '</span>' : '' ) . '</span>'
			. '<span class="er-rail__nom">' . esc_html( $defs[ $cle ]['court'] ) . '</span></a>';
	}
	if ( $permis ) {
		$h .= '<details class="er-rail__ajouter"><summary class="er-rail__espace er-rail__plus"' . er_nav_style( 'neutre' ) . '>'
			. '<span class="er-rail__carre">' . er_nav_picto( 'plus', 20, 'er-rail__picto' ) . '</span>'
			. '<span class="er-rail__nom">' . esc_html__( 'Ajouter', 'er-librairie' ) . '</span></summary></details>';
	}
	$h .= '<a class="er-rail__site" href="' . esc_url( $site ) . '" target="_blank" rel="noopener" title="' . esc_attr__( 'Voir le site', 'er-librairie' ) . '">'
		. '<span aria-hidden="true">↗</span><span class="screen-reader-text">' . esc_html__( 'Voir le site (nouvel onglet)', 'er-librairie' ) . '</span></a>';
	$h     .= '</div>';
	// Sous les pages, ce qu'un module y ajoute (à l'accueil, les conversations de l'assistant) : du HTML échappé.
	$fin = (string) apply_filters( 'er_nav_colonne_fin', '', $ici );
	// Ni titre ni bouton en tête de la colonne (André, 19 déc. : le titre est « redondant » avec le rail, et « on a
	// ajouter à gauche et à droite déjà ») : les pages de l'espace, son tableau de bord en premier. L'accueil n'a qu'une
	// page, qui ne se redit pas (« au moins deux accueil de trop ») : son titre, s'il n'a rien d'autre à montrer.
	$seule  = 'accueil' === $ici && count( $espaces[ $ici ] ) < 2;
	$titre  = $seule && '' === $fin;
	$h     .= '<div class="er-colonne' . ( $titre ? '' : ' er-colonne--sans-titre' ) . '"' . er_nav_style( $ici ) . '>'
		. ( $titre ? '<p class="er-colonne__titre">' . esc_html( $defs[ $ici ]['nom'] ) . '</p>' : '' )
		. ( $seule ? '' : '<ul class="er-nav__pages">' . er_nav_lignes( $espaces[ $ici ], true ) . '</ul>' )
		. $fin . '</div>';
	if ( $permis ) {
		$h .= '<div class="er-colonne er-colonne--ajouts"' . er_nav_style( 'neutre' ) . '><p class="er-colonne__titre">' . esc_html__( 'Ajouter', 'er-librairie' ) . '</p><ul class="er-nav__pages">';
		foreach ( $permis as $cle => $ajout ) {
			$h .= '<li><a class="er-nav__page" href="' . esc_url( $ajout['adresse'] ) . '"' . er_nav_style( $ajout['espace'] ) . '>'
				. er_nav_picto( 'editions' === $ajout['espace'] ? 'livres' : er_nav_picto_ajout( $cle ), 18, 'er-nav__picto' )
				. '<span class="er-nav__mot">' . esc_html( $ajout['mot'] ) . '</span></a></li>';
		}
		$h .= '</ul></div>';
	}
	return $h . '</nav>';
}

/**
 * L'adresse du catalogue d'YMCA-Press (les livres de l'éditeur), pour qui modifie les livres ; '' sinon.
 *
 * @return string
 */
function er_nav_catalogue() {
	static $adresse = null;
	if ( null === $adresse ) {
		$adresse = '';
		if ( current_user_can( 'edit_products' ) && taxonomy_exists( 'er_editeur' ) ) {
			$terme = get_term_by( 'name', 'YMCA-Press', 'er_editeur' );
			if ( $terme && ! is_wp_error( $terme ) ) {
				$adresse = admin_url( 'edit.php?post_type=product&er_editeur=' . rawurlencode( $terme->slug ) );
			}
		}
	}
	return $adresse;
}

/**
 * L'entrée et la page du sous-menu où l'on est, comme WordPress les marque dans son menu (_wp_menu_output) ; le
 * catalogue d'YMCA-Press quand la liste des livres est filtrée sur l'éditeur.
 *
 * @return string[] array( entrée, page du sous-menu ).
 */
function er_nav_ou() {
	global $menu, $submenu_file, $plugin_page, $self, $typenow, $pagenow;
	$moi         = isset( $self ) ? (string) $self : (string) $pagenow;
	$parent_ici  = function_exists( 'er_bo_parent_ici' ) ? er_bo_parent_ici() : (string) ( $GLOBALS['parent_file'] ?? '' );
	// phpcs:disable WordPress.Security.NonceVerification -- On lit l'adresse pour marquer le menu, sans rien changer.
	if ( 'edit.php' === $pagenow && 'product' === $typenow && ! empty( $_GET['er_editeur'] ) && '' !== er_nav_catalogue() ) {
		$terme = get_term_by( 'name', 'YMCA-Press', 'er_editeur' );
		if ( $terme && sanitize_title( wp_unslash( $_GET['er_editeur'] ) ) === $terme->slug ) {
			return array( 'er-catalogue', '' );
		}
	}
	// phpcs:enable
	// Le tableau de bord d'un espace, hors du menu de WordPress : il se marque lui-même (er_nav_tableaux).
	if ( 0 === strpos( (string) $plugin_page, 'er-espace-' ) ) {
		return array( (string) $plugin_page, (string) $plugin_page );
	}
	// Une page hors du menu (une conversation de l'assistant) : rien n'est marqué, on reste à l'accueil.
	if ( 'er-assistant' === (string) $plugin_page ) {
		return array( 'er-assistant', 'er-assistant' );
	}
	$haut = '';
	foreach ( (array) $menu as $item ) {
		$slug = (string) ( $item[2] ?? '' );
		if ( '' !== $slug && ( ( $parent_ici && $slug === $parent_ici ) || ( empty( $typenow ) && $slug === $moi ) ) ) {
			$haut = $slug;
			if ( $parent_ici && $slug === $parent_ici ) {
				break;
			}
		}
	}
	if ( isset( $submenu_file ) ) {
		$sous = (string) $submenu_file;
	} else {
		$sous = isset( $plugin_page ) ? (string) $plugin_page : $moi;
	}
	return array( $haut, $sous );
}

/**
 * Les espaces de la page en cours, calculés une fois (le menu, puis le chemin de la barre).
 *
 * @return array[]
 */
function er_nav_donnees() {
	static $espaces = null;
	if ( null === $espaces ) {
		global $menu, $submenu;
		list( $haut, $sous ) = er_nav_ou();
		$espaces             = er_nav_tableaux( er_nav_ranger( $menu, $submenu, $haut, $sous, er_nav_catalogue() ), $haut );
		// « Commandes » a perdu sa pastille en changeant de nom (menus.php) : les commandes à préparer.
		if ( isset( $espaces['boutique'] ) && current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_orders_count' ) ) {
			foreach ( $espaces['boutique'] as $i => $entree ) {
				if ( 'woocommerce' === $entree['slug'] ) {
					$espaces['boutique'][ $i ]['compte'] = (int) wc_orders_count( 'processing' );
				}
			}
		}
	}
	return $espaces;
}

/**
 * Le chemin de la barre, précédé de l'espace (« La boutique › Livres ») ; au catalogue, « Les éditions › Le catalogue ».
 * Rien à l'accueil.
 *
 * @param array[] $etapes  Les étapes (er_barre_etapes()).
 * @param array[] $espaces er_nav_ranger().
 * @return array[]
 */
function er_nav_chemin( $etapes, $espaces ) {
	$ici = er_nav_espace_ici( $espaces );
	// Sur l'accueil même, pas de chemin : le rail et la page disent déjà où l'on est.
	if ( 'accueil' === $ici && 1 === count( $etapes ) ) {
		return array();
	}
	if ( ! $etapes || 'accueil' === $ici || ! isset( $espaces[ $ici ] ) ) {
		return $etapes;
	}
	foreach ( $espaces[ $ici ] as $entree ) {
		// Sur le tableau de bord de l'espace, le chemin ne dit que l'espace (« La boutique »).
		if ( $entree['ici'] && 0 === strpos( $entree['slug'], 'er-espace-' ) ) {
			return array(
				array(
					'libelle' => er_nav_espaces()[ $ici ]['nom'],
					'adresse' => '',
					'livre'   => false,
					'espace'  => true,
				),
			);
		}
		if ( $entree['ici'] && 'er-catalogue' === $entree['slug'] ) {
			$etapes[0]['libelle'] = $entree['libelle'];
			$etapes[0]['adresse'] = $entree['adresse'];
		}
	}
	array_unshift(
		$etapes,
		array(
			'libelle' => er_nav_espaces()[ $ici ]['nom'],
			'adresse' => $espaces[ $ici ][0]['adresse'],
			'livre'   => false,
			'espace'  => true,
		)
	);
	return $etapes;
}

// Sur le corps de la page : le menu de WordPress s'efface sur ordinateur, la page se cale sur le rail.
add_filter(
	'admin_body_class',
	function ( $classes ) {
		return $classes . ' er-nav';
	}
);

// Le menu, juste avant la barre du haut (WordPress l'écrit au rang 0) : la barre prend la couleur de l'espace ; le
// « IA » du logo, la même couleur, pâlie (le bord de l'espace : André, 19 déc. 2026, « la couleur fade du IA change
// selon la couleur environnante »).
add_action(
	'in_admin_header',
	function () {
		$espaces = er_nav_donnees();
		$ici     = er_nav_espace_ici( $espaces );
		$couleur = er_nav_espaces()[ $ici ]['couleur'] ?? '';
		$pale    = er_nav_espaces()[ $ici ]['bord'] ?? '';
		if ( '' !== $couleur ) {
			echo '<style id="er-nav-barre">#wpadminbar{--er-esp:' . esc_attr( $couleur ) . ( '' !== $pale ? ';--er-esp-pale:' . esc_attr( $pale ) : '' ) . '}</style>';
		}
		echo er_nav_html( $espaces, home_url( '/' ), er_nav_ajouts_permis( 'current_user_can' ) );
	},
	-1
);

// Le retour (R1, retenu le 19 déc.) : une flèche dans la case de la barre qui coiffe le rail, qui ramène à la page du
// back-office où l'on était juste avant (back-office-retour.js tient, onglet par onglet, la pile des pages vues et
// leur nom). Sans page d'avant, la flèche reste pâle. WordPress écrit le nom du site au rang 30 : on passe devant.
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		if ( ! is_admin() ) {
			return;
		}
		$barre->add_node(
			array(
				'id'    => 'er-retour',
				'title' => er_nav_picto( 'retour', 20, 'er-retour__fleche' ) . '<span class="screen-reader-text er-retour__mots">' . esc_html__( 'Revenir à la page précédente', 'er-librairie' ) . '</span>',
				'href'  => '#',
				'meta'  => array( 'class' => 'est-inactif' ),
			)
		);
	},
	20
);
add_action(
	'admin_enqueue_scripts',
	function () {
		wp_enqueue_script( 'er-retour', plugins_url( 'assets/js/back-office-retour.js', dirname( __DIR__ ) ), array(), er_bo_version( 'assets/js/back-office-retour.js' ), true );
		wp_localize_script(
			'er-retour',
			'erRetour',
			array(
				/* translators: %s : le nom de la page. */
				'vers'  => __( 'Revenir à « %s »', 'er-librairie' ),
				'avant' => __( 'Revenir à la page précédente', 'er-librairie' ),
			)
		);
	}
);
