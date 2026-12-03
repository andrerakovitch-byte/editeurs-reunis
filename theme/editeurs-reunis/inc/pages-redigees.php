<?php
/**
 * Les pages rédigées (1er déc. 2026) : les pages du site restées à l'état d'ébauche (« Cette page est une ébauche :
 * son texte est à écrire », posé à la création du site, ou le modèle anglais de WordPress pour la politique de
 * confidentialité) reçoivent un texte d'essai, mis en page avec les modules de la page type. Chaque texte est un
 * pattern (patterns/redige-*.php) : il dit ce qu'on sait, et met entre crochets ce qu'on ne sait pas encore.
 *
 * Une page n'est écrite que si elle est encore une ébauche, ou si son contenu est celui que ce code y a écrit la
 * dernière fois : une page que l'équipe a remplie ou retouchée dans l'éditeur passe avant, et n'est plus touchée.
 * Son titre ne change pas. Une page absente n'est pas créée.
 *
 * Les petites fonctions er_r_*() écrivent les modules de la page type (assets/css/32-page-type.css) pour ces patterns.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * La version des textes : on l'augmente pour récrire les pages qui n'ont pas été retouchées.
 */
const ER_PAGES_REDIGEES_VERSION = 9;

/**
 * Les pages rédigées : leur chemin, le pattern qui les écrit, leur gabarit.
 */
function er_pages_redigees() {
	return array(
		'centre-culturel'               => array( 'redige-centre-culturel', 'page-texte' ),
		'centre-culturel/videos'        => array( 'redige-videos', 'page-texte' ),
		'centre-culturel/podcasts'      => array( 'redige-podcasts', 'page-ecoute' ),
		'ymca-press/catalogue'          => array( 'redige-catalogue', 'page-texte' ),
		'ymca-press/amis-ymca-press'    => array( 'redige-amis', 'page-texte' ),
		'faq'                           => array( 'redige-faq', 'page-texte' ),
		'livraison-et-retours'          => array( 'redige-livraison', 'page-texte' ),
		'conditions-generales-de-vente' => array( 'redige-cgv', 'page-texte' ),
		'mentions-legales'              => array( 'redige-mentions', 'page-texte' ),
		'politique-de-confidentialite'  => array( 'redige-confidentialite', 'page-texte' ),
	);
}

/**
 * Les photos des pages rédigées, comme la page d'YMCA-Press (André, 1er déc. 2026) : trois photos de la
 * Comédie-Française sur le triptyque, sous la tête ; pour les pages longues, une photo sur le triptyque avant une
 * section (son rang, la photo, ses colonnes). Des photos d'ambiance, sans légende ; elles restent dans la médiathèque
 * de la bêta, jamais dans le dépôt (inc/page-type.php, er_pt_photo()).
 */
function er_pages_redigees_photos() {
	// Pas la page des podcasts : elle a son aplat (PC2, 3 déc. 2026), et le triptyque s'y affichait en très grand.
	return array(
		'redige-centre-culturel' => array( array( 'bleu-nuit', 'visage', 'fenetre' ), array( 3, 'or-brun', '23' ) ),
		'redige-catalogue'       => array( array( 'or-brun', 'creme', 'orange' ), array( 3, 'fenetre', '12' ) ),
		'redige-amis'            => array( array( 'fenetre', 'ciel-pale', 'visage' ), array( 3, 'orange', '23' ) ),
		'redige-faq'             => array( array( 'ciel-pale', 'or-brun', 'bleu-nuit' ), array( 3, 'creme', '12' ) ),
		'redige-livraison'       => array( array( 'orange', 'fenetre', 'creme' ) ),
		'redige-cgv'             => array( array( 'creme', 'visage', 'ciel-pale' ), array( 4, 'bleu-nuit', '23' ) ),
		'redige-mentions'        => array( array( 'bleu-nuit', 'orange', 'fenetre' ) ),
		'redige-confidentialite' => array( array( 'fenetre', 'creme', 'visage' ), array( 4, 'or-brun', '12' ) ),
	);
}

/**
 * Une page rédigée, illustrée : le triptyque en tête, et la photo de milieu avant sa section.
 *
 * @param string $pattern Le pattern de la page.
 * @param string $html    Son contenu.
 */
function er_r_illustrer( $pattern, $html ) {
	$photos = er_pages_redigees_photos();
	if ( empty( $photos[ $pattern ] ) || ! function_exists( 'er_pt_photo' ) ) {
		return $html;
	}
	list( $haut ) = $photos[ $pattern ];
	$groupe       = static function ( $classe, $dedans ) {
		return '<!-- wp:group {"align":"full","className":"er-pt er-pt-photos ' . $classe . '","layout":{"type":"default"}} -->' . "\n"
			. '<div class="wp-block-group alignfull er-pt er-pt-photos ' . $classe . '">' . "\n" . $dedans . "</div>\n<!-- /wp:group -->\n\n";
	};
	if ( isset( $photos[ $pattern ][1] ) ) {
		list( $rang, $nom, $colonnes ) = $photos[ $pattern ][1];
		$marque = '<!-- wp:group {"align":"full","className":"er-pt er-pt-texte';
		$pos    = -1;
		for ( $n = 0; $n < $rang; $n++ ) {
			$pos = strpos( $html, $marque, $pos + 1 );
			if ( false === $pos ) {
				break;
			}
		}
		if ( false !== $pos && $pos >= 0 ) {
			$html = substr( $html, 0, $pos ) . $groupe( 'er-pt-sur-triptyque', er_pt_photo( $nom, '', $colonnes ) ) . substr( $html, $pos );
		}
	}
	return $groupe( 'er-pt-triptyque', implode( '', array_map( 'er_pt_photo', $haut ) ) ) . $html;
}

/**
 * Le contenu d'une page est-il encore une ébauche ? Une page d'exemple (la maquette du canevas posée par semer.php,
 * sous son bandeau « Page d'exemple ») en est une aussi : la page Nos vidéos l'était encore (2 déc. 2026).
 *
 * @param string $contenu Le contenu de la page.
 */
function er_page_est_ebauche( $contenu ) {
	$contenu = (string) $contenu;
	return false !== strpos( $contenu, 'Cette page est une ébauche' )
		|| false !== strpos( $contenu, 'Suggested text:' )
		|| false !== strpos( $contenu, 'class="er-exemple-note"' )
		|| '' === trim( wp_strip_all_tags( strip_shortcodes( $contenu ) ) );
}

/**
 * La page française d'un chemin : avec Polylang, une traduction peut porter le même slug, et get_page_by_path() rend
 * la première trouvée.
 *
 * @param string $chemin Le chemin de la page.
 * @return WP_Post|null
 */
function er_page_redigee_francaise( $chemin ) {
	$page = get_page_by_path( $chemin );
	if ( $page && function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ) {
		$fr = (int) pll_get_post( $page->ID, pll_default_language() );
		if ( $fr && $fr !== (int) $page->ID ) {
			$page = get_post( $fr );
		}
	}
	return $page instanceof WP_Post ? $page : null;
}

/**
 * Écrit une page rédigée, si elle est encore une ébauche (ou telle que ce code l'a laissée).
 *
 * @param string $chemin  Le chemin de la page (« ymca-press/catalogue »).
 * @param string $pattern Le pattern qui l'écrit.
 * @param string $gabarit Le gabarit de la page.
 */
function er_page_redigee( $chemin, $pattern, $gabarit ) {
	$option = 'er_redige_' . sanitize_key( str_replace( '/', '_', $chemin ) );
	if ( (int) get_option( $option . '_version' ) >= ER_PAGES_REDIGEES_VERSION ) {
		return;
	}
	$page = er_page_redigee_francaise( $chemin );
	if ( ! $page ) {
		return; // Une page absente n'est pas créée ; on regardera de nouveau au prochain passage.
	}
	$empreinte = (string) get_option( $option . '_empreinte' );
	$a_nous    = '' !== $empreinte && md5( (string) $page->post_content ) === $empreinte;
	if ( ! $a_nous && ! er_page_est_ebauche( $page->post_content ) ) {
		update_option( $option . '_version', ER_PAGES_REDIGEES_VERSION, false ); // Remplie par l'équipe : elle passe avant.
		return;
	}
	$id = wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => er_r_illustrer( $pattern, er_pt_pattern_rendu( $pattern ) ),
		),
		true
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', $gabarit );
		update_option( $option . '_version', ER_PAGES_REDIGEES_VERSION, false );
		update_option( $option . '_empreinte', md5( (string) get_post_field( 'post_content', $id, 'raw' ) ), false );
	}
}

add_action(
	'init',
	function () {
		if ( wp_installing() || ! function_exists( 'er_pt_pattern_rendu' ) ) {
			return;
		}
		if ( (int) get_option( 'er_redige_verrou' ) > time() - 60 ) {
			return;
		}
		update_option( 'er_redige_verrou', time(), false );
		foreach ( er_pages_redigees() as $chemin => $page ) {
			er_page_redigee( $chemin, $page[0], $page[1] );
		}
		delete_option( 'er_redige_verrou' );
	},
	41
);

// L'état des pages rédigées, en lecture seule (?er_redige=etat) : pour vérifier d'ici ce que le code a fait.
add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['er_redige'] ) || 'etat' !== $_GET['er_redige'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$etat = array();
		foreach ( array_keys( er_pages_redigees() ) as $chemin ) {
			$option = 'er_redige_' . sanitize_key( str_replace( '/', '_', $chemin ) );
			$brute  = get_page_by_path( $chemin );
			$page   = er_page_redigee_francaise( $chemin );
			$etat[ $chemin ] = array(
				'trouvee'  => $brute ? (int) $brute->ID : 0,
				'francaise' => $page ? (int) $page->ID : 0,
				'ebauche'  => $page ? er_page_est_ebauche( $page->post_content ) : null,
				'version'  => (int) get_option( $option . '_version' ),
				'ecrite'   => '' !== (string) get_option( $option . '_empreinte' ),
			);
		}
		wp_send_json( array( 'version' => ER_PAGES_REDIGEES_VERSION, 'verrou' => (int) get_option( 'er_redige_verrou' ), 'pages' => $etat ) );
	}
);

/* Les modules, pour les patterns ------------------------------------------------------------------------------- */

/**
 * Un paragraphe (son HTML est écrit dans le thème).
 *
 * @param string $html   Le texte, avec ses liens et ses italiques.
 * @param string $classe Une classe (er-pt-amorce).
 */
function er_r_p( $html, $classe = '' ) {
	$attr = '' !== $classe ? ' {"className":"' . $classe . '"}' : '';
	return "<!-- wp:paragraph{$attr} -->\n<p" . ( '' !== $classe ? ' class="' . esc_attr( $classe ) . '"' : '' ) . '>' . $html . "</p>\n<!-- /wp:paragraph -->\n";
}

/**
 * Le chapô en deux tons : la première phrase à l'encre, la suite en gris.
 *
 * @param string $premiere La première phrase.
 * @param string $suite    La suite.
 */
function er_r_chapo( $premiere, $suite = '' ) {
	return "<!-- wp:group {\"align\":\"full\",\"className\":\"er-pt er-pt-intro\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group alignfull er-pt er-pt-intro\">\n"
		. er_r_p( $premiere . ( '' !== $suite ? ' <span class="er-pt-chapo-suite">' . $suite . '</span>' : '' ), 'er-pt-chapo' )
		. "</div>\n<!-- /wp:group -->\n\n";
}

/**
 * Des boutons au contour.
 *
 * @param array $boutons array( texte => adresse ).
 */
function er_r_boutons( $boutons ) {
	if ( ! $boutons ) {
		return '';
	}
	$html = "<!-- wp:buttons {\"className\":\"er-pt-boutons\"} -->\n<div class=\"wp-block-buttons er-pt-boutons\">";
	foreach ( $boutons as $texte => $adresse ) {
		$html .= '<!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $adresse ) . '">' . esc_html( $texte ) . '</a></div><!-- /wp:button -->';
	}
	return $html . "</div>\n<!-- /wp:buttons -->\n";
}

/**
 * Une section : un intertitre, son texte (le premier paragraphe en amorce si on le veut), des boutons.
 *
 * @param string $titre       L'intertitre ('' : aucun).
 * @param array  $paragraphes Les paragraphes (HTML).
 * @param array  $boutons     array( texte => adresse ).
 * @param bool   $amorce      Le premier paragraphe en amorce.
 */
function er_r_section( $titre, $paragraphes, $boutons = array(), $amorce = false ) {
	$html = "<!-- wp:group {\"align\":\"full\",\"className\":\"er-pt er-pt-texte er-pt-filet\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group alignfull er-pt er-pt-texte er-pt-filet\">\n";
	if ( '' !== $titre ) {
		$html .= "<!-- wp:heading {\"className\":\"er-pt-intertitre\"} -->\n<h2 class=\"wp-block-heading er-pt-intertitre\">" . $titre . "</h2>\n<!-- /wp:heading -->\n";
	}
	$html .= "<!-- wp:group {\"className\":\"er-pt-corps\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group er-pt-corps\">\n";
	foreach ( array_values( $paragraphes ) as $i => $p ) {
		$html .= er_r_p( $p, $amorce && 0 === $i ? 'er-pt-amorce' : '' );
	}
	return $html . er_r_boutons( $boutons ) . "</div>\n<!-- /wp:group -->\n</div>\n<!-- /wp:group -->\n\n";
}

/**
 * Une question et sa réponse : la question en gras, la réponse dessous.
 *
 * @param string $question La question.
 * @param string $reponse  La réponse (HTML).
 */
function er_r_question( $question, $reponse ) {
	return '<strong>' . $question . '</strong><br>' . $reponse;
}

/**
 * Un module de la page type (patterns/pt-*.php), avec ses réglages.
 *
 * @param string $nom      Le pattern (pt-livres, pt-journal, pt-rendez-vous…).
 * @param array  $reglages Ses variables ($er_pt_livres_titre…).
 */
function er_r_module( $nom, $reglages = array() ) {
	extract( $reglages, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract -- les variables que lit le module.
	ob_start();
	include get_template_directory() . '/patterns/' . sanitize_file_name( $nom ) . '.php';
	return (string) ob_get_clean() . "\n";
}

/**
 * Un bloc tel quel (une liste du site : les vidéos, les podcasts).
 *
 * @param string $bloc Le bloc (« <!-- wp:er/medias {…} /--> »).
 */
function er_r_bloc( $bloc ) {
	return "<!-- wp:group {\"align\":\"full\",\"className\":\"er-pt er-pt-liste er-pt-filet\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group alignfull er-pt er-pt-liste er-pt-filet\">\n" . $bloc . "\n</div>\n<!-- /wp:group -->\n\n";
}

/**
 * « Pour aller plus loin » : les pages voisines, en grands mots.
 *
 * @param array $liens array( texte => chemin ).
 */
function er_r_plus_loin( $liens ) {
	$html = "<!-- wp:group {\"align\":\"full\",\"className\":\"er-pt er-pt-plus-loin er-pt-filet\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group alignfull er-pt er-pt-plus-loin er-pt-filet\">\n"
		. er_r_p( 'Pour aller plus loin', 'er-pt-plus-loin-titre' )
		. "<!-- wp:list {\"className\":\"er-pt-liens\"} -->\n<ul class=\"wp-block-list er-pt-liens\">";
	foreach ( $liens as $texte => $chemin ) {
		$html .= '<!-- wp:list-item --><li><a href="' . esc_url( home_url( $chemin ) ) . '">' . esc_html( $texte ) . '</a></li><!-- /wp:list-item -->';
	}
	return $html . "</ul>\n<!-- /wp:list -->\n</div>\n<!-- /wp:group -->\n";
}
