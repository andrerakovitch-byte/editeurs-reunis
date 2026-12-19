<?php
/**
 * Le menu du back-office au téléphone : B, « la pleine page » (18 déc. 2026 ; canevas « Le site au propre », page
 * « Le back-office », planche « Back-office au téléphone · B »).
 *
 * Sous 782 px, le menu de WordPress (ses icônes, son sous-menu sur fond noir) cède la place à une page entière : en
 * tête, le logo et « Fermer » ; la recherche de la barre ; la librairie en grand en Garamond (le tableau de bord, les
 * commandes, les livres), la rédaction un cran dessous, le reste sur une ligne ; en bas, « Voir le site » et le compte.
 * Une entrée qui a des pages (Livres : Tous les livres, Ajouter un livre, Auteurs…) s'ouvre sur sa propre page, avec
 * « ‹ Menu » pour revenir. La barre du téléphone montre le logo et « Menu ≡ ».
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le menu rangé pour le téléphone : les entrées entre les filets, en trois tailles. Les deux premières parties (le
 * tableau de bord, puis la librairie, ou la rédaction pour la rédaction) en grand ; la suivante un cran dessous ; le
 * reste sur une ligne. « Mon profil » va au pied, avec « Se déconnecter ».
 *
 * @param array $menu Le menu ($menu), dans l'ordre où il s'affiche.
 * @return array array( 'grand' => [...], 'moyen' => [...], 'reste' => [...] ), des entrées du menu.
 */
function er_mm_ranger( $menu ) {
	$parties = array( array() );
	foreach ( (array) $menu as $entree ) {
		$classe = (string) ( $entree[4] ?? '' );
		if ( false !== strpos( $classe, 'wp-menu-separator' ) ) {
			if ( $parties[ count( $parties ) - 1 ] ) {
				$parties[] = array();
			}
			continue;
		}
		if ( '' === er_barre_libelle( $entree[0] ?? '' ) || 'profile.php' === ( $entree[2] ?? '' ) ) {
			continue;
		}
		$parties[ count( $parties ) - 1 ][] = $entree;
	}
	$parties = array_values( array_filter( $parties ) );
	return array(
		'grand' => array_merge( $parties[0] ?? array(), $parties[1] ?? array() ),
		'moyen' => $parties[2] ?? array(),
		'reste' => array_merge( array(), ...array_slice( $parties, 3 ) ),
	);
}

/**
 * Le nombre de commandes à préparer, pour qui les prépare.
 */
function er_mm_a_preparer() {
	return ( current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_orders_count' ) ) ? (int) wc_orders_count( 'processing' ) : 0;
}

/**
 * Une entrée du menu : son libellé, son adresse (celle de sa première page), ses pages s'il en a plusieurs.
 *
 * @param array $entree     L'entrée du menu.
 * @param array $sous_menus Les sous-menus ($submenu).
 */
function er_mm_entree( $entree, $sous_menus ) {
	$slug  = (string) $entree[2];
	$liste = array_values( (array) ( $sous_menus[ $slug ] ?? array() ) );
	$pages = array();
	foreach ( $liste as $sous ) {
		$libelle = er_barre_libelle( $sous[0] ?? '' );
		if ( '' !== $libelle ) {
			$pages[] = array(
				'libelle' => $libelle,
				'slug'    => (string) $sous[2],
				'adresse' => er_barre_adresse( $sous[2], $slug ),
			);
		}
	}
	return array(
		'libelle' => er_barre_libelle( $entree[0] ),
		'slug'    => $slug,
		'adresse' => $pages ? $pages[0]['adresse'] : er_barre_adresse( $slug ),
		'pages'   => count( $pages ) > 1 ? $pages : array(),
	);
}

/**
 * La page entière du menu, écrite au pied du back-office ; cachée tant qu'on ne l'ouvre pas, et sur un grand écran.
 */
function er_mm_page() {
	global $menu, $submenu, $parent_file, $submenu_file, $plugin_page;
	$rangees = er_mm_ranger( $menu );
	$ici     = (string) $parent_file;
	$ici_bas = $submenu_file ? (string) $submenu_file : (string) $plugin_page;
	$n       = er_mm_a_preparer();
	$moi     = wp_get_current_user();
	$prenom  = trim( (string) $moi->first_name );
	if ( '' === $prenom ) {
		$prenom = '' !== trim( (string) $moi->display_name ) ? (string) $moi->display_name : (string) $moi->user_login;
	}
	$pages_html = '';
	$compteur   = 0;

	$ligne = function ( $entree ) use ( $submenu, $ici, $ici_bas, $n, &$pages_html, &$compteur ) {
		$e      = er_mm_entree( $entree, $submenu );
		$apres  = '';
		$id     = '';
		$classe = 'er-mm-entree' . ( $e['slug'] === $ici ? ' est-ici' : '' );
		if ( 'woocommerce' === $e['slug'] && $n ) {
			/* translators: %s : le nombre de commandes à préparer. */
			$apres .= '<span class="er-mm-attente">' . esc_html( sprintf( __( '%s à préparer', 'er-librairie' ), number_format_i18n( $n ) ) ) . '</span>';
		} elseif ( 'er-accueil' === $e['slug'] && function_exists( 'er_ia_peut' ) && er_ia_peut() && er_ia_en_attente() ) {
			/* translators: %s : le nombre de conversations de BerdIAev qui attendent une confirmation. */
			$apres .= '<span class="er-mm-attente">' . esc_html( sprintf( __( '%s à confirmer', 'er-librairie' ), number_format_i18n( er_ia_en_attente() ) ) ) . '</span>';
		} elseif ( $e['slug'] === $ici ) {
			$apres .= '<span class="er-mm-ici">' . esc_html__( 'ici', 'er-librairie' ) . '</span>';
		}
		if ( ! $e['pages'] ) {
			return '<li><a class="' . $classe . '" href="' . esc_url( $e['adresse'] ) . '"><span>' . esc_html( $e['libelle'] ) . '</span>' . $apres . '</a></li>';
		}
		++$compteur;
		$id   = 'er-mm-page-' . $compteur;
		$sous = '';
		foreach ( $e['pages'] as $i => $page ) {
			$la         = $e['slug'] === $ici && ( $page['slug'] === $ici_bas || ( 0 === $i && '' === $ici_bas ) );
			$sous      .= '<li><a class="er-mm-sous-entree' . ( $la ? ' est-ici' : '' ) . '" href="' . esc_url( $page['adresse'] ) . '"><span>' . esc_html( $page['libelle'] ) . '</span>'
				. ( $la ? '<span class="er-mm-ici">' . esc_html__( 'ici', 'er-librairie' ) . '</span>' : '' ) . '</a></li>';
		}
		$pages_html .= '<section class="er-mm-page" data-page="' . esc_attr( $id ) . '" hidden>'
			. '<h2 class="er-mm-titre">' . esc_html( $e['libelle'] ) . '</h2><ul class="er-mm-sous">' . $sous . '</ul></section>';
		return '<li><button type="button" class="' . $classe . '" data-ouvre="' . esc_attr( $id ) . '"><span>' . esc_html( $e['libelle'] ) . '</span>'
			. '<span class="er-mm-apres">' . $apres . '<span class="er-mm-chevron" aria-hidden="true"></span></span></button></li>';
	};

	$grand = '';
	foreach ( $rangees['grand'] as $entree ) {
		$grand .= $ligne( $entree );
	}
	$moyen = '';
	foreach ( $rangees['moyen'] as $entree ) {
		$moyen .= $ligne( $entree );
	}
	$reste = array();
	foreach ( $rangees['reste'] as $entree ) {
		$e       = er_mm_entree( $entree, $submenu );
		$reste[] = '<a href="' . esc_url( $e['adresse'] ) . '">' . esc_html( $e['libelle'] ) . '</a>';
	}

	$livres = current_user_can( 'edit_products' );
	$invite = $livres ? __( 'Chercher un livre, une commande', 'er-librairie' ) : __( 'Chercher un article, une page', 'er-librairie' );
	$dessin = function_exists( 'er_logo_carre' ) ? er_logo_carre() : '';

	echo '<div id="er-mm" class="er-mm" data-page="menu" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Menu', 'er-librairie' ) . '" hidden>'
		. '<div class="er-mm-tete">'
		. '<a class="er-mm-logo" href="' . esc_url( admin_url( 'admin.php?page=er-accueil' ) ) . '">' . wp_kses_post( $dessin ) . esc_html_x( 'Centre Soljenitsyne', 'logo en Garamond', 'er-librairie' ) . '</a>'
		. '<button type="button" class="er-mm-retour" data-ouvre="menu"><span class="er-mm-chevron est-retour" aria-hidden="true"></span>' . esc_html__( 'Menu', 'er-librairie' ) . '</button>'
		. '<button type="button" class="er-mm-fermer">' . esc_html__( 'Fermer', 'er-librairie' ) . '<span class="er-mm-croix" aria-hidden="true"></span></button>'
		. '</div><div class="er-mm-corps">'
		. '<section class="er-mm-page" data-page="menu">'
		. '<form class="er-chercher er-chercher--mm" role="search" method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '">'
		. ( $livres ? '<input type="hidden" name="post_type" value="product">' : '' )
		. '<span class="er-mm-loupe" aria-hidden="true"></span>'
		. '<input id="er-mm-champ" class="er-chercher-champ" type="search" name="s" autocomplete="off" spellcheck="false" enterkeyhint="search"'
		. ' placeholder="' . esc_attr( $invite ) . '" aria-label="' . esc_attr( $invite ) . '" role="combobox" aria-autocomplete="list"'
		. ' aria-expanded="false" aria-controls="er-mm-resultats">'
		. '<div id="er-mm-resultats" class="er-chercher-resultats" role="listbox" hidden></div></form>'
		. ( $grand ? '<ul class="er-mm-grand">' . $grand . '</ul>' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit plus haut, chaque morceau échappé.
		. ( $moyen ? '<ul class="er-mm-moyen">' . $moyen . '</ul>' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- idem.
		. ( $reste ? '<p class="er-mm-reste">' . implode( '<span aria-hidden="true"> · </span>', $reste ) . '</p>' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- idem.
		. '</section>'
		. $pages_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- idem.
		. '</div><div class="er-mm-pied">'
		. '<a class="er-mm-site" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener"><span>' . esc_html__( 'Voir le site', 'er-librairie' ) . '</span><span aria-hidden="true">↗</span></a>'
		. '<p class="er-mm-compte"><strong>' . esc_html( $prenom ) . '</strong><span><a href="' . esc_url( get_edit_profile_url( $moi->ID ) ) . '">' . esc_html__( 'Mon profil', 'er-librairie' ) . '</a>'
		. '<span aria-hidden="true"> · </span><a href="' . esc_url( wp_logout_url() ) . '">' . esc_html__( 'Se déconnecter', 'er-librairie' ) . '</a></span></p>'
		. '</div></div>';
}

add_action(
	'admin_footer',
	function () {
		if ( is_admin_bar_showing() ) {
			er_mm_page();
		}
	}
);

// Dans la barre du téléphone, « Menu ≡ » à droite ; caché sur un grand écran.
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		if ( ! is_admin() ) {
			return;
		}
		// Les conversations de BerdIAev qui attendent une réponse : un nombre à côté du mot.
		$attente = function_exists( 'er_ia_peut' ) && er_ia_peut() ? er_ia_en_attente() : 0;
		$barre->add_node(
			array(
				'id'     => 'er-menu-mobile',
				'parent' => 'top-secondary',
				'title'  => '<span class="er-mm-mot">' . esc_html__( 'Menu', 'er-librairie' ) . '</span>'
					. ( $attente ? '<span class="ia-badge ia-badge--barre" data-ia-badge>' . (int) $attente . '</span>' : '' )
					. '<span class="er-mm-burger" aria-hidden="true"><i></i><i></i><i></i></span>',
				'href'   => '#er-mm',
			)
		);
	},
	1003
);
