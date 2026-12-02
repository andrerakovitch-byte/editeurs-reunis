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
	return '<span class="er-logo-cs">' . esc_html_x( 'Centre Soljenitsyne', 'logo en Garamond', 'editeurs-reunis' ) . '</span>'
		. '<span class="er-logo-caps"><span>' . esc_html_x( 'Centre culturel', 'logo, première ligne', 'editeurs-reunis' ) . '</span> <span>' . esc_html_x( 'Alexandre Soljenitsyne', 'logo, seconde ligne', 'editeurs-reunis' ) . '</span></span>';
}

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
