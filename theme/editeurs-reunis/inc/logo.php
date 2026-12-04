<?php
/**
 * Le nom du centre, dans l'en-tête et le plan (≡) (1er déc. 2026, 22 h 50). Le pied a le sien, en très grand, toujours
 * en Garamond (G4, 2 déc. 2026 ; inc/pied.php).
 *
 * André : « code cette dernière option », puis « propose deux versions sur le site avec les deux logos ». Les deux
 * noms sont écrits dans la page, et la feuille assets/css/46-logo-garamond.css n'en montre qu'un :
 *
 * - par défaut, « Centre Soljenitsyne » en EB Garamond, sur une ligne (le logotype des affiches) ;
 * - avec ?logo=capitales, le nom en capitales espacées, sur deux lignes, tel qu'il était ;
 * - ?logo=garamond revient au Garamond.
 *
 * Le choix reste pour la suite de la visite (le navigateur s'en souvient), et la page reste la même pour tous : le
 * cache de Kinsta n'y voit qu'une page. Les quatre rubriques de la barre sont en Garamond dans les deux versions.
 *
 * @package editeurs-reunis
 */

/**
 * Ce qu'il y a dans le lien du nom : les deux versions, l'une cachée par la feuille de style.
 */
function er_logo_contenu() {
	return '<span class="er-logo-cs">' . er_logo_carre() . esc_html_x( 'Centre Soljenitsyne', 'logo en Garamond', 'editeurs-reunis' ) . '</span>'
		. '<span class="er-logo-caps"><span>' . esc_html_x( 'Centre culturel', 'logo, première ligne', 'editeurs-reunis' ) . '</span> <span>' . esc_html_x( 'Alexandre Soljenitsyne', 'logo, seconde ligne', 'editeurs-reunis' ) . '</span></span>';
}

/**
 * Le carré du portrait, devant le nom en Garamond (4 déc. 2026, canevas « La librairie sur le système », page « Le
 * logo du Centre Soljenitsyne »). La vignette du portrait de Soljenitsyne au fusain, le cadre du dessin centré dans le
 * carré (D2). Sur le clair, son fond est un parchemin (V2 : « Utilise V2 pour les communications en blanc style onglet
 * carte lettres etc entête »), qui se détache du fond du site ; il est un peu remonté (« remonte légèrement le logo de
 * V1 et V2 comme pour V5a »). Sa place est dans assets/css/46-logo-garamond.css.
 *
 * L'image n'est pas dans le dépôt, qui est public, et le dessin n'est pas à nous : elle est dans la médiathèque. Le
 * site prend centre-soljenitsyne-carre-v2 (le carré parchemin) s'il est là ; sinon centre-soljenitsyne-carre (le carré
 * ivoire), dont la feuille de style teint l'ivoire en parchemin (est-teinte). Sans l'un ni l'autre, le nom reste seul.
 *
 * @return string Le carré et son image, ou une chaîne vide.
 */
function er_logo_carre() {
	list( $id, $teinte ) = er_logo_carre_image();
	$url = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	if ( ! $url ) {
		return '';
	}
	return '<span class="er-logo-carre' . ( $teinte ? ' est-teinte' : '' ) . '"><img src="' . esc_url( $url ) . '" width="150" height="150" alt="" decoding="async"></span>';
}

/**
 * L'image du carré dans la médiathèque : le parchemin d'abord, l'ivoire à défaut (à teindre).
 *
 * @return array L'identifiant de l'image (0 sans image) et s'il faut la teindre.
 */
function er_logo_carre_image() {
	$trouve = get_transient( 'er_logo_carre_2' );
	if ( false === $trouve || ! is_array( $trouve ) ) {
		$trouve = array( 0, false );
		foreach ( array( 'centre-soljenitsyne-carre-v2' => false, 'centre-soljenitsyne-carre' => true ) as $nom => $teinte ) {
			$ids = get_posts(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'name'           => $nom,
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			if ( $ids ) {
				$trouve = array( (int) $ids[0], $teinte );
				break;
			}
		}
		set_transient( 'er_logo_carre_2', $trouve, $trouve[0] ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
	}
	return array( (int) $trouve[0], (bool) $trouve[1] );
}

/**
 * L'icône de l'onglet : le carré parchemin, tant que le site n'a pas d'icône réglée dans l'administration (Réglages,
 * Général). Seulement l'image du parchemin : l'ivoire ne se teint pas dans un onglet.
 */
function er_logo_onglet() {
	if ( has_site_icon() ) {
		return;
	}
	list( $id, $teinte ) = er_logo_carre_image();
	if ( ! $id || $teinte ) {
		return;
	}
	$petit = wp_get_attachment_image_url( $id, 'thumbnail' );
	if ( $petit ) {
		printf( '<link rel="icon" href="%1$s" sizes="150x150">' . "\n" . '<link rel="apple-touch-icon" href="%1$s">' . "\n", esc_url( $petit ) );
	}
}
add_action( 'wp_head', 'er_logo_onglet', 5 );

/**
 * Une image ajoutée ou retirée de la médiathèque : le carré est cherché de nouveau à la page suivante.
 */
function er_logo_carre_oublier() {
	delete_transient( 'er_logo_carre' );
	delete_transient( 'er_logo_carre_2' );
}
add_action( 'add_attachment', 'er_logo_carre_oublier' );
add_action( 'delete_attachment', 'er_logo_carre_oublier' );

/**
 * Le choix de la version, avant que la page ne s'affiche (sans quoi on verrait un nom puis l'autre) : l'adresse
 * d'abord (?logo=capitales ou ?logo=garamond), sinon ce que le navigateur a gardé de la visite.
 */
function er_logo_choix() {
	wp_print_inline_script_tag(
		"(function(){try{var p=new URLSearchParams(location.search).get('logo');"
		. "if(p==='capitales'||p==='garamond'){localStorage.setItem('er-logo',p);}"
		. "if(localStorage.getItem('er-logo')==='capitales'){document.documentElement.classList.add('er-logo-capitales');}"
		. '}catch(e){}})();'
	);
}
add_action( 'wp_head', 'er_logo_choix', 1 );
