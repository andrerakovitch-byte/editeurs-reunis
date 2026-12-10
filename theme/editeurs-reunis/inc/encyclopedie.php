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
 * Un article et un rayon peuvent ne faire qu'une page (André, 1er déc. 2026 : « l'encyclopédie permet de fusionner les
 * deux pages actuelles âge argent en une seule », au rayon) : le rayon lié à un article (le champ « L'article de
 * l'encyclopédie » de sa fiche) s'ouvre sur l'article, puis viennent « À la librairie », ses livres et leurs filtres,
 * et la suite des chapitres ; l'adresse de l'article mène au rayon.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

const ER_EN_AGE_VERSION = 2;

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
 * auteur (la retouche d'André sur B2). [er_en_livre slug="les-douze"], ou [er_en_livre id="1306"]. Un livre épuisé laisse
 * la place à une autre édition du même titre, en stock.
 *
 * @param array $att slug : le livre.
 */
function er_en_livre( $att = array() ) {
	$att = shortcode_atts(
		array(
			'slug' => '',
			'id'   => '',
		),
		$att,
		'er_en_livre'
	);
	$p   = '' !== $att['slug'] ? get_page_by_path( sanitize_title( $att['slug'] ), OBJECT, 'product' ) : ( (int) $att['id'] ? get_post( (int) $att['id'] ) : null );
	$l   = $p && function_exists( 'wc_get_product' ) ? wc_get_product( $p->ID ) : null;
	if ( ! $l || 'publish' !== $l->get_status() ) {
		return '';
	}
	$titre = html_entity_decode( $l->get_name(), ENT_QUOTES, 'UTF-8' );
	// Épuisé, alors qu'une autre édition du même titre est en stock : l'encadré montre celle-ci, comme le lien du titre
	// dans le texte (liens-livres.php) ; l'Âge d'argent menait à deux fiches des Douze (André, 10 déc. 2026).
	if ( ! $l->is_in_stock() ) {
		$autres = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'title'          => $l->get_name(),
				'posts_per_page' => 10,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'post__not_in'   => array( $l->get_id() ),
			)
		);
		foreach ( $autres as $autre ) {
			$edition = wc_get_product( $autre );
			if ( $edition && $edition->is_in_stock() ) {
				$l = $edition;
				break;
			}
		}
	}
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
 * Les repères d'un chapitre, sur une seule colonne (André, 1er déc. 2026) : la date, puis ce qui s'y passe.
 *
 * @param array  $items array( date => texte en HTML ).
 * @param string $titre Le petit titre.
 */
function er_en_reperes( $items, $titre = 'Repères' ) {
	$dl = '';
	foreach ( $items as $date => $texte ) {
		$dl .= '<div><dt>' . esc_html( $date ) . '</dt><dd>' . wp_kses_post( $texte ) . '</dd></div>';
	}
	return "<!-- wp:html -->\n<aside class=\"er-en-reperes\"><p class=\"er-en-reperes-titre\">" . esc_html( $titre ) . '</p><dl>' . $dl . "</dl></aside>\n<!-- /wp:html -->\n\n";
}

/**
 * Une photo d'archive, avec sa légende : une image du thème (assets/images) ou une des maquettes (l'extension
 * er-bascule, donnees/exemples/images). Telle qu'elle est, jamais rognée : à sa largeur (large, colonne ou petite).
 *
 * @param string $fichier Le nom du fichier.
 * @param string $legende La légende (HTML).
 * @param string $largeur large (1 100 px), colonne (680) ou petite (la colonne du texte).
 * @param string $alt     Le texte de remplacement.
 */
function er_en_photo( $fichier, $legende, $largeur = 'large', $alt = '' ) {
	$fichier = sanitize_file_name( $fichier );
	if ( file_exists( get_theme_file_path( 'assets/images/' . $fichier ) ) ) {
		$url = get_theme_file_uri( 'assets/images/' . $fichier );
	} elseif ( file_exists( WP_PLUGIN_DIR . '/er-bascule/donnees/exemples/images/' . $fichier ) ) {
		$url = plugins_url( 'donnees/exemples/images/' . $fichier, WP_PLUGIN_DIR . '/er-bascule/er-bascule.php' );
	} else {
		return '';
	}
	// Le protocole du site : la page peut s'écrire lors d'une requête en http (une vérification de l'hébergeur).
	$url = set_url_scheme( $url, (string) wp_parse_url( home_url(), PHP_URL_SCHEME ) );
	return "<!-- wp:html -->\n<figure class=\"er-en-photo er-en-photo-" . esc_attr( $largeur ) . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy">'
		. ( '' !== $legende ? '<figcaption>' . wp_kses_post( $legende ) . '</figcaption>' : '' ) . "</figure>\n<!-- /wp:html -->\n\n";
}

/**
 * Une date en très grand, sur le beige, de bord à bord (« 28 décembre 1973 »).
 *
 * @param string $sur   Le petit titre.
 * @param string $date  La date.
 * @param string $texte Une phrase ou deux (HTML ; la suite en gris dans un <span>).
 */
function er_en_date( $sur, $date, $texte ) {
	return "<!-- wp:html -->\n<section class=\"er-en-date alignfull\"><p class=\"er-en-date-sur\">" . esc_html( $sur ) . '</p><p class="er-en-date-jour">' . esc_html( $date ) . '</p><p class="er-en-date-texte">' . wp_kses_post( $texte ) . "</p></section>\n<!-- /wp:html -->\n\n";
}

/**
 * Une rangée de livres, entre deux chapitres : un livre de chacun des auteurs nommés, le plus récent en stock, sur
 * le triptyque. [er_en_rangee titre="Les penseurs de l'exil" auteurs="Berdiaev|Serge Boulgakov/Sergueï Boulgakov|Frank"] :
 * les auteurs par leur nom (ou une partie), les autres façons de l'écrire après une barre oblique. Un auteur qu'on ne
 * trouve pas est sauté ; sans aucun livre, rien. Le titre seul, sans « À la librairie » devant (André, 1er déc. 2026).
 *
 * @param array $att titre, auteurs.
 */
function er_en_rangee( $att = array() ) {
	$att = shortcode_atts(
		array(
			'titre'   => '',
			'auteurs' => '',
		),
		$att,
		'er_en_rangee'
	);
	if ( ! function_exists( 'wc_get_products' ) || ! function_exists( 'er_recherche_vue' ) ) {
		return '';
	}
	$cartes = '';
	$vus    = array();
	foreach ( array_filter( array_map( 'trim', explode( '|', $att['auteurs'] ) ) ) as $noms ) {
		$terme = null;
		foreach ( array_filter( array_map( 'trim', explode( '/', $noms ) ) ) as $nom ) {
			$termes = get_terms(
				array(
					'taxonomy'   => 'auteur',
					'name__like' => $nom,
					'hide_empty' => true,
					'orderby'    => 'count',
					'order'      => 'DESC',
					'number'     => 1,
				)
			);
			if ( $termes && ! is_wp_error( $termes ) ) {
				$terme = $termes[0];
				break;
			}
		}
		if ( ! $terme ) {
			continue;
		}
		$livres = wc_get_products(
			array(
				'status'       => 'publish',
				'limit'        => 1,
				'visibility'   => 'catalog',
				'stock_status' => 'instock',
				'orderby'      => 'date',
				'order'        => 'DESC',
				'exclude'      => $vus,
				'tax_query'    => array( array( 'taxonomy' => 'auteur', 'field' => 'term_id', 'terms' => $terme->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $livres ) {
			$vus[]   = $livres[0]->get_id();
			$cartes .= '<div class="er-en-rangee-livre">' . er_recherche_vue( $livres[0], true ) . '</div>';
		}
		if ( count( $vus ) >= 3 ) {
			break;
		}
	}
	if ( '' === $cartes ) {
		return '';
	}
	return '<section class="er-en-rangee">' . ( '' !== $att['titre'] ? '<p class="er-en-rangee-titre">' . esc_html( $att['titre'] ) . '</p>' : '' )
		. '<div class="er-en-rangee-livres">' . $cartes . '</div></section>';
}
add_shortcode( 'er_en_rangee', 'er_en_rangee' );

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
	// La version 2 : l'article et le rayon de l'Âge d'argent ne font plus qu'une page, au rayon.
	$rayon = get_term_by( 'slug', 'age-d-argent', 'product_cat' );
	if ( $rayon instanceof WP_Term && ! get_term_meta( $rayon->term_id, 'er_encyclopedie', true ) ) {
		update_term_meta( $rayon->term_id, 'er_encyclopedie', $page->ID );
	}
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

/**
 * Les pages écrites en article de l'encyclopédie, à la place de leur maquette (une page d'exemple de l'extension
 * er-bascule), tant que personne ne les a retouchées ; elles suivent ensuite les versions de leur texte. Le chemin,
 * le pattern, la version. (L'Âge d'argent a sa fonction à lui, er_en_essai(), qui lie aussi l'article à son rayon.)
 */
function er_en_pages_essai() {
	return array(
		'hist'    => array( 'ymca-press/histoire', 'essai-histoire', 4 ),
		'encyclo' => array( 'librairie/encyclopedie', 'essai-encyclopedie', 1 ),
		// Le Paris de l'émigration russe, à la place de sa maquette (10 déc. 2026 : « toutes les pages … en données »).
		'paris'   => array( 'centre-culturel/paris-emigration', 'essai-paris-emigration', 1 ),
	);
}

/**
 * Écrit les pages de er_en_pages_essai() qui en ont besoin.
 */
function er_en_poser_essais() {
	if ( wp_installing() || ! function_exists( 'er_pt_pattern_rendu' ) ) {
		return;
	}
	foreach ( er_en_pages_essai() as $cle => list( $chemin, $pattern, $version ) ) {
		if ( (int) get_option( 'er_en_' . $cle . '_version' ) >= $version || get_transient( 'er_en_' . $cle . '_verrou' ) ) {
			continue;
		}
		set_transient( 'er_en_' . $cle . '_verrou', 1, 60 );
		$page = get_page_by_path( $chemin );
		if ( $page && function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ) {
			$fr   = (int) pll_get_post( $page->ID, pll_default_language() );
			$page = $fr ? get_post( $fr ) : $page;
		}
		if ( ! $page instanceof WP_Post ) {
			delete_transient( 'er_en_' . $cle . '_verrou' );
			continue;
		}
		$empreinte = (string) get_option( 'er_en_' . $cle . '_empreinte' );
		$a_nous    = '' !== $empreinte && md5( $page->post_content ) === $empreinte;
		$maquette  = false !== strpos( $page->post_content, 'er-exemple' );
		if ( $a_nous || $maquette ) {
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => er_pt_pattern_rendu( $pattern ),
				)
			);
			update_post_meta( $page->ID, '_wp_page_template', 'page-encyclopedie' );
			update_option( 'er_en_' . $cle . '_empreinte', md5( (string) get_post_field( 'post_content', $page->ID, 'raw' ) ), false );
		}
		update_option( 'er_en_' . $cle . '_version', $version, false );
		delete_transient( 'er_en_' . $cle . '_verrou' );
	}
}
add_action( 'init', 'er_en_poser_essais', 43 );

/* L'article et son rayon, une seule page ------------------------------------------------------------------------- */

/**
 * L'article de l'encyclopédie lié à un rayon, s'il y en a un, publié (sa version française).
 *
 * @param WP_Term|mixed $terme Le rayon.
 * @return WP_Post|null
 */
function er_en_article_du_rayon( $terme ) {
	if ( ! $terme instanceof WP_Term || 'product_cat' !== $terme->taxonomy ) {
		return null;
	}
	$id = (int) get_term_meta( $terme->term_id, 'er_encyclopedie', true );
	if ( $id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$id = (int) ( pll_get_post( $id, pll_current_language() ) ?: $id );
	}
	$page = $id ? get_post( $id ) : null;
	return $page instanceof WP_Post && 'publish' === $page->post_status ? $page : null;
}

/**
 * Le rayon auquel un article de l'encyclopédie mène, s'il y en a un.
 *
 * @param int $page L'article.
 * @return WP_Term|null
 */
function er_en_rayon_de_l_article( $page ) {
	$ids = array_unique( array_filter( array( (int) $page, function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ? (int) pll_get_post( (int) $page, pll_default_language() ) : 0 ) ) );
	foreach ( $ids as $id ) {
		$termes = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 1,
				'meta_query' => array( array( 'key' => 'er_encyclopedie', 'value' => (string) $id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $termes && ! is_wp_error( $termes ) ) {
			return $termes[0];
		}
	}
	return null;
}

/**
 * L'article, en deux morceaux, pour la page du rayon : le texte (sans « Les livres de ce chapitre », que le rayon
 * montre tous), et la suite des chapitres, qui va au bas de la page, après les livres. Le sommaire de l'article mène
 * aussi aux livres.
 *
 * @param WP_Term $terme Le rayon.
 * @return array array( article, suite ), en HTML ; deux chaînes vides sans article.
 */
function er_en_rayon_morceaux( $terme ) {
	static $faits = array();
	if ( ! $terme instanceof WP_Term ) {
		return array( '', '' );
	}
	if ( isset( $faits[ $terme->term_id ] ) ) {
		return $faits[ $terme->term_id ];
	}
	$page = er_en_article_du_rayon( $terme );
	if ( ! $page ) {
		$faits[ $terme->term_id ] = array( '', '' );
		return $faits[ $terme->term_id ];
	}
	$article = '';
	$suite   = '';
	foreach ( parse_blocks( $page->post_content ) as $bloc ) {
		$classe = isset( $bloc['attrs']['className'] ) ? (string) $bloc['attrs']['className'] : '';
		if ( false !== strpos( $classe, 'er-en-livres' ) ) {
			continue;
		}
		$html = render_block( $bloc );
		if ( false !== strpos( $html, 'class="er-en-suite"' ) ) {
			$suite .= $html;
		} else {
			$article .= $html;
		}
	}
	$article = do_shortcode( $article );
	$entree  = '<li><a href="#a-la-librairie">' . esc_html__( 'À la librairie', 'editeurs-reunis' ) . '</a></li>';
	$article = preg_replace( '#(<ul[^>]*class="[^"]*er-en-sommaire[^"]*"[^>]*>.*?)(</ul>)#su', '$1' . $entree . '$2', $article, 1 );

	$faits[ $terme->term_id ] = array(
		'<div class="er-en er-en-rayon alignfull">' . $article . '</div>',
		'' !== trim( $suite ) ? '<div class="er-en er-en-rayon-suite alignfull">' . do_shortcode( $suite ) . '</div>' : '',
	);
	return $faits[ $terme->term_id ];
}

// L'adresse de l'article mène au rayon, qui le montre tout entier (sauf en aperçu, pour l'équipe).
add_action(
	'template_redirect',
	function () {
		if ( ! is_page() || is_preview() ) {
			return;
		}
		$rayon = er_en_rayon_de_l_article( get_queried_object_id() );
		if ( ! $rayon || ! er_en_article_du_rayon( $rayon ) ) {
			return;
		}
		$lien = get_term_link( $rayon );
		if ( ! is_wp_error( $lien ) ) {
			wp_safe_redirect( $lien, 302 );
			exit;
		}
	}
);

// Le champ de la fiche d'un rayon : l'article qui l'ouvre.
add_action(
	'product_cat_edit_form_fields',
	function ( $terme ) {
		$id = (int) get_term_meta( $terme->term_id, 'er_encyclopedie', true );
		echo '<tr class="form-field"><th scope="row"><label for="er_encyclopedie">' . esc_html__( 'L’article de l’encyclopédie', 'editeurs-reunis' ) . '</label></th><td>'
			. '<input type="number" min="0" name="er_encyclopedie" id="er_encyclopedie" value="' . esc_attr( $id ? (string) $id : '' ) . '" style="width: 8em">'
			. ( $id ? ' <a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>' : '' )
			. '<p class="description">' . esc_html__( 'Le numéro de la page (dans l’adresse de sa fiche, post=…). La page du rayon s’ouvre sur l’article, puis montre ses livres ; l’adresse de l’article mène au rayon. Vide : le rayon et l’article restent deux pages.', 'editeurs-reunis' ) . '</p></td></tr>';
	},
	20
);

add_action(
	'edited_product_cat',
	function ( $terme_id ) {
		if ( ! current_user_can( 'manage_product_terms' ) || ! isset( $_POST['er_encyclopedie'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		// Le formulaire du terme est déjà vérifié par WordPress (update-tag_…) avant edited_product_cat.
		$id = absint( $_POST['er_encyclopedie'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $id && 'page' === get_post_type( $id ) ) {
			update_term_meta( $terme_id, 'er_encyclopedie', $id );
		} else {
			delete_term_meta( $terme_id, 'er_encyclopedie' );
		}
	}
);
