<?php
/**
 * L'article de l'encyclopédie, dessin B2 (retenu par André le 1er déc. 2026, planche « B2 » du canevas « La librairie
 * sur le système ») : comme un livre de la maison. La tête au centre (le chapitre, le grand titre, le nom russe, le
 * chapô) ; le sommaire ; le texte resserré au format de la page YMCA-Press, sur la colonne du milieu du triptyque, en
 * Garamond 26, justifié, coupé ; beaucoup d'air ; les portraits en bandes beiges, le poème, la notion et un livre en
 * encadré (« Voir le livre », sans prix ni auteur, la retouche d'André) ; les livres du chapitre ; la suite.
 *
 * Le gabarit « Article de l'encyclopédie » (templates/page-encyclopedie.html), les styles (assets/css/43-encyclopedie.css),
 * les morceaux ci-dessous, et la page d'essai : L'Âge d'argent (patterns/essai-age-d-argent.php), à la place de sa
 * maquette, tant que personne ne l'a retouchée dans l'éditeur.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

const ER_EN_AGE_VERSION = 1;

/**
 * Une partie : son numéro, son intertitre (avec son ancre, pour le sommaire), ses paragraphes.
 *
 * @param int    $numero     Le numéro.
 * @param string $ancre      L'ancre.
 * @param string $titre      L'intertitre.
 * @param array  $paragraphes Les paragraphes, en HTML.
 */
function er_en_partie( $numero, $ancre, $titre, $paragraphes ) {
	$html = "<!-- wp:group {\"className\":\"er-en-partie\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group er-en-partie\">\n"
		. er_en_p( (string) $numero, 'er-en-num' )
		. '<!-- wp:heading {"anchor":"' . esc_attr( $ancre ) . '","className":"er-en-intertitre"} -->' . "\n"
		. '<h2 class="wp-block-heading er-en-intertitre" id="' . esc_attr( $ancre ) . '">' . $titre . "</h2>\n<!-- /wp:heading -->\n";
	foreach ( $paragraphes as $p ) {
		$html .= er_en_p( $p );
	}
	return $html . "</div>\n<!-- /wp:group -->\n\n";
}

/**
 * Un paragraphe.
 *
 * @param string $html   Le texte, en HTML.
 * @param string $classe Sa classe.
 */
function er_en_p( $html, $classe = '' ) {
	$attr = '' !== $classe ? ' {"className":"' . $classe . '"}' : '';
	return "<!-- wp:paragraph{$attr} -->\n<p" . ( '' !== $classe ? ' class="' . esc_attr( $classe ) . '"' : '' ) . '>' . $html . "</p>\n<!-- /wp:paragraph -->\n";
}

/**
 * Une bande de portraits, sur le beige, de marge à marge.
 *
 * @param string $titre    Son petit titre (« Les symbolistes »).
 * @param array  $figures  array( initiale, nom, dates, une ligne, école ).
 */
function er_en_bande( $titre, $figures ) {
	$cartes = '';
	foreach ( $figures as $f ) {
		list( $initiale, $nom, $dates, $phrase, $ecole ) = $f;
		$cartes .= '<div class="er-en-figure"><div class="er-en-figure-portrait er-en-ecole-' . esc_attr( sanitize_title( $ecole ) ) . '" aria-hidden="true"><span lang="ru">' . esc_html( $initiale ) . '</span></div>'
			. '<p class="er-en-figure-nom">' . esc_html( $nom ) . '</p><p class="er-en-figure-dates">' . esc_html( $dates . ' · ' . $ecole ) . '</p>'
			. '<p class="er-en-figure-phrase">' . wp_kses_post( $phrase ) . '</p></div>';
	}
	return "<!-- wp:html -->\n<section class=\"er-en-bande alignfull\"><p class=\"er-en-bande-titre\">" . esc_html( $titre ) . '</p><div class="er-en-figures">' . $cartes . "</div></section>\n<!-- /wp:html -->\n\n";
}

/**
 * Un encadré : une notion, un lieu, « Le saviez-vous ? ».
 *
 * @param string $sur   Son petit titre.
 * @param string $titre Son titre.
 * @param string $russe Le mot russe.
 * @param string $texte Une phrase ou deux.
 */
function er_en_notion( $sur, $titre, $russe, $texte ) {
	return "<!-- wp:html -->\n<aside class=\"er-en-notion\"><p class=\"er-en-notion-sur\">" . esc_html( $sur ) . '</p><p class="er-en-notion-titre">' . esc_html( $titre )
		. ( '' !== $russe ? ' <span lang="ru">' . esc_html( $russe ) . '</span>' : '' ) . '</p><p class="er-en-notion-texte">' . wp_kses_post( $texte ) . "</p></aside>\n<!-- /wp:html -->\n\n";
}

/**
 * Un livre en encadré, au fil du texte : « À la librairie », la couverture, le titre, « Voir le livre ». Sans prix ni
 * auteur (la retouche d'André sur B2). [er_en_livre slug="les-douze"]
 *
 * @param array $att slug : le livre.
 */
function er_en_livre( $att = array() ) {
	$att = shortcode_atts( array( 'slug' => '' ), $att, 'er_en_livre' );
	$p   = '' !== $att['slug'] ? get_page_by_path( sanitize_title( $att['slug'] ), OBJECT, 'product' ) : null;
	$l   = $p && function_exists( 'wc_get_product' ) ? wc_get_product( $p->ID ) : null;
	if ( ! $l || 'publish' !== $l->get_status() ) {
		return '';
	}
	$titre = html_entity_decode( $l->get_name(), ENT_QUOTES, 'UTF-8' );
	$lien  = get_permalink( $l->get_id() );
	$image = $l->get_image_id() ? wp_get_attachment_image_url( $l->get_image_id(), 'medium' ) : '';
	$lang  = preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '';
	return '<aside class="er-en-encart"><a class="er-en-encart-couv" href="' . esc_url( $lien ) . '" tabindex="-1" aria-hidden="true">'
		. ( $image ? '<img src="' . esc_url( $image ) . '" alt="" loading="lazy">' : '<span class="er-r-couverture-vide"><span>' . esc_html( $titre ) . '</span></span>' ) . '</a>'
		. '<div class="er-en-encart-texte"><p class="er-en-encart-sur">' . esc_html__( 'À la librairie', 'editeurs-reunis' ) . '</p><p class="er-en-encart-titre"' . $lang . '>' . esc_html( $titre ) . '</p></div>'
		. '<a class="er-en-encart-bouton" href="' . esc_url( $lien ) . '">' . esc_html__( 'Voir le livre', 'editeurs-reunis' ) . '</a></aside>';
}
add_shortcode( 'er_en_livre', 'er_en_livre' );

/**
 * La suite : le chapitre d'avant, les douze points (le chapitre en cours plein), le chapitre d'après.
 *
 * @param int    $courant  Le chapitre en cours.
 * @param array  $avant    array( numéro en lettres, titre, adresse ou '' ).
 * @param array  $apres    Idem.
 */
function er_en_suite( $courant, $avant, $apres ) {
	$cote = function ( $c, $sens ) {
		$haut = 'avant' === $sens ? '← ' . sprintf( /* translators: %s : le numéro du chapitre, en lettres. */ __( 'Chapitre %s', 'editeurs-reunis' ), $c[0] ) : sprintf( /* translators: %s : le numéro du chapitre, en lettres. */ __( 'Chapitre %s', 'editeurs-reunis' ), $c[0] ) . ' →';
		$titre = '' !== $c[2] ? '<a href="' . esc_url( $c[2] ) . '">' . esc_html( $c[1] ) . '</a>' : esc_html( $c[1] );
		return '<div class="er-en-suite-' . $sens . '"><p class="er-en-suite-sur">' . esc_html( $haut ) . '</p><p class="er-en-suite-titre">' . $titre . '</p></div>';
	};
	$points = '';
	for ( $i = 1; $i <= 12; $i++ ) {
		$points .= '<span' . ( $i === (int) $courant ? ' class="est-courant"' : '' ) . '></span>';
	}
	return "<!-- wp:html -->\n<nav class=\"er-en-suite\" aria-label=\"" . esc_attr__( 'Les chapitres', 'editeurs-reunis' ) . '">' . $cote( $avant, 'avant' )
		. '<div class="er-en-suite-points" aria-hidden="true">' . $points . '</div>' . $cote( $apres, 'apres' ) . "</nav>\n<!-- /wp:html -->\n";
}

/**
 * La page d'essai : L'Âge d'argent prend le dessin B2, à la place de sa maquette (une page d'exemple, plugin
 * er-bascule), tant que personne ne l'a retouchée ; elle suit ensuite les versions du dessin.
 */
function er_en_essai() {
	if ( (int) get_option( 'er_en_age_version' ) >= ER_EN_AGE_VERSION || wp_installing() || get_transient( 'er_en_age_verrou' ) ) {
		return;
	}
	set_transient( 'er_en_age_verrou', 1, 60 );
	$page = null;
	foreach ( array( 'librairie/encyclopedie/age-d-argent', 'encyclopedie/age-d-argent' ) as $chemin ) {
		$page = get_page_by_path( $chemin );
		if ( $page ) {
			break;
		}
	}
	if ( $page && function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ) {
		$fr   = (int) pll_get_post( $page->ID, pll_default_language() );
		$page = $fr ? get_post( $fr ) : $page;
	}
	if ( ! $page instanceof WP_Post ) {
		delete_transient( 'er_en_age_verrou' );
		return; // La page n'existe pas ici : rien à faire, on regardera au prochain passage.
	}
	$empreinte = (string) get_option( 'er_en_age_empreinte' );
	$a_nous    = '' !== $empreinte && md5( $page->post_content ) === $empreinte;
	$maquette  = false !== strpos( $page->post_content, 'er-exemple' );
	if ( $a_nous || $maquette ) {
		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => er_pt_pattern_rendu( 'essai-age-d-argent' ),
			)
		);
		update_post_meta( $page->ID, '_wp_page_template', 'page-encyclopedie' );
		update_option( 'er_en_age_empreinte', md5( (string) get_post_field( 'post_content', $page->ID, 'raw' ) ), false );
	}
	update_option( 'er_en_age_version', ER_EN_AGE_VERSION, false );
	delete_transient( 'er_en_age_verrou' );
}
add_action( 'init', 'er_en_essai', 42 );
