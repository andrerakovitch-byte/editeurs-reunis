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
 * logo du Centre Soljenitsyne », planche CS2, version R1a ; André : « r1a je préfère je crois », puis « oui mets le en
 * ligne »). La vignette ivoire du portrait de Soljenitsyne au fusain, le cadre du dessin centré dans le carré (D2,
 * planche CS1 : « d2 stp » ; au centre de gravité de l'encre, il paraissait un peu à gauche).
 *
 * L'image n'est pas dans le dépôt, qui est public, et le dessin n'est pas à nous : elle est dans la médiathèque, sous
 * le nom de fichier centre-soljenitsyne-carre (PNG carré). Tant qu'elle n'y est pas, le nom reste seul, comme avant.
 * Sa place (0,65 em de côté, 0,049 em sous la ligne de base) est dans assets/css/46-logo-garamond.css.
 *
 * @return string La balise de l'image, ou une chaîne vide.
 */
function er_logo_carre() {
	$id = get_transient( 'er_logo_carre' );
	if ( false === $id ) {
		$trouve = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'name'           => 'centre-soljenitsyne-carre',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$id     = $trouve ? (int) $trouve[0] : 0;
		set_transient( 'er_logo_carre', $id, $id ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
	}
	$id  = (int) $id;
	$url = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	if ( ! $url ) {
		return '';
	}
	return '<img class="er-logo-carre" src="' . esc_url( $url ) . '" width="150" height="150" alt="" decoding="async">';
}

/**
 * Une image ajoutée ou retirée de la médiathèque : le carré est cherché de nouveau à la page suivante.
 */
function er_logo_carre_oublier() {
	delete_transient( 'er_logo_carre' );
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
