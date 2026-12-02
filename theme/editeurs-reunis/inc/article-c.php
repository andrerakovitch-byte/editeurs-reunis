<?php
/**
 * La page d'un article du journal, A3 « La fiche à gauche » (canevas, page « articles », retenue le 2 déc. 2026),
 * après C « Les livres en marge » (1er déc.), dont elle garde les livres dans la marge et les photos. Le gabarit :
 * templates/single.html ; le dessin : assets/css/45-article-c.css.
 *
 * - La tête d'une page type : le fil en haut à gauche, le titre en grand, calé en bas d'un blanc de 446 px.
 * - Dessous, une grille de douze colonnes. À gauche (colonnes 1 à 3), la colonne de la fiche, accrochée quand on lit :
 *   qui signe, le genre, la date, le temps de lecture, la langue ; le livre de l'article (sa couverture, son titre,
 *   son éditeur et son prix, « Ajouter au panier ») ; les sujets en pastilles (l'ancien « Pour aller plus loin »).
 * - Plus de cadre pour une couverture : elle est dans la fiche. Une photo horizontale reste en tête, du texte à la
 *   marge ; une verticale, dans la colonne du texte.
 * - Le texte au milieu (colonnes 5 à 10, 630 px à 1 440), en Garamond 26 justifié, coupé, 16 px entre deux
 *   paragraphes, une lettrine droite sur deux lignes ; le chapô au-dessus, en deux tons. Chaque livre de la
 *   librairie que nomme un paragraphe (les titres liés, er-librairie/inc/liens-livres.php) passe dans la marge de
 *   droite (colonnes 11 et 12), à sa hauteur, sans prix, avec le « + » du panier.
 * - Les photos du texte, jamais recadrées : une verticale dans la colonne du texte, une horizontale du texte à la
 *   marge ; « Colonne 1 » ou « Colonne 3 » du triptyque (inc/photos-triptyque.php) : dans la marge de droite, à côté
 *   du texte (la colonne 1 est celle de la fiche).
 * - La fin, en attendant d'en choisir une nouvelle : la signature, les livres de l'article, « À lire, à revoir »,
 *   l'article d'avant et celui d'après.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le chapô d'un article : son extrait, la première phrase à l'encre et la suite en gris. Rien quand l'extrait ne fait
 * que reprendre le début du texte (l'import de Wix le fabrique parfois ainsi, outils/wix/journal.py).
 *
 * @param int $id L'article.
 */
function er_ja_chapo( $id ) {
	if ( ! has_excerpt( $id ) ) {
		return '';
	}
	$chapo = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( get_the_excerpt( $id ) ) ) );
	if ( '' === $chapo ) {
		return '';
	}
	$texte = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) get_post_field( 'post_content', $id ) ) ) ) );
	$debut = mb_substr( $chapo, 0, 60 );
	if ( '' !== $texte && false !== mb_strpos( mb_substr( $texte, 0, 400 ), $debut ) ) {
		return '';
	}
	$chapo = wptexturize( $chapo );
	if ( preg_match( '/^(.+?[.!?…»])(\s+)(\S.*)$/us', $chapo, $m ) ) {
		return '<p class="er-ja-chapo">' . esc_html( $m[1] ) . ' <span class="er-ja-chapo-suite">' . esc_html( $m[3] ) . '</span></p>';
	}
	return '<p class="er-ja-chapo">' . esc_html( $chapo ) . '</p>';
}

/**
 * La fiche d'un article : le genre, la date, qui signe, le temps de lecture, la langue s'il n'est pas qu'en français.
 *
 * @param int $id L'article.
 */
function er_ja_fiche( $id ) {
	$lignes = array();
	// A3 : qui signe en tête, puis le genre et la date.
	$signature = trim( (string) get_post_meta( $id, 'er_signature', true ) );
	if ( '' !== $signature ) {
		$auteur   = function_exists( 'er_personne_trouver' ) ? er_personne_trouver( $signature ) : get_term_by( 'name', $signature, 'auteur' );
		$lien     = $auteur ? get_term_link( $auteur ) : '';
		$lignes[] = array( __( 'Auteur', 'editeurs-reunis' ), $lien && ! is_wp_error( $lien ) ? '<a href="' . esc_url( $lien ) . '">' . esc_html( $signature ) . '</a>' : esc_html( $signature ) );
	}
	$genre = function_exists( 'er_journal_genre' ) ? er_journal_genre( $id ) : null;
	if ( $genre ) {
		$lien     = get_term_link( $genre );
		$lignes[] = array( __( 'Genre', 'editeurs-reunis' ), is_wp_error( $lien ) ? esc_html( $genre->name ) : '<a href="' . esc_url( $lien ) . '">' . esc_html( $genre->name ) . '</a>' );
	}
	$lignes[] = array( __( 'Date', 'editeurs-reunis' ), esc_html( get_the_date( __( 'j F Y', 'editeurs-reunis' ), $id ) ) );
	if ( function_exists( 'er_journal_lecture' ) ) {
		/* translators: %d: des minutes */
		$lignes[] = array( __( 'Lecture', 'editeurs-reunis' ), esc_html( sprintf( __( '%d min', 'editeurs-reunis' ), er_journal_lecture( $id ) ) ) );
	}
	$langues = (string) get_post_meta( $id, 'er_langues', true );
	if ( false !== strpos( $langues, 'ru' ) ) {
		$lignes[] = array( __( 'Langue', 'editeurs-reunis' ), false !== strpos( $langues, 'fr' ) ? esc_html__( 'En français et en russe', 'editeurs-reunis' ) : esc_html__( 'En russe', 'editeurs-reunis' ) );
	}
	$html = '';
	foreach ( $lignes as list( $libelle, $valeur ) ) {
		$html .= '<div class="er-ja-fiche-ligne"><dt>' . esc_html( $libelle ) . '</dt><dd>' . $valeur . '</dd></div>';
	}
	return '<dl class="er-ja-fiche">' . $html . '</dl>';
}

/**
 * La forme d'une image : « livre » (une couverture, bien plus haute que large), « verticale », « horizontale ».
 *
 * @param int $image La pièce jointe.
 */
function er_ja_forme( $image ) {
	$meta = $image ? wp_get_attachment_metadata( $image ) : false;
	if ( ! is_array( $meta ) || empty( $meta['width'] ) || empty( $meta['height'] ) ) {
		return 'horizontale';
	}
	$r = (int) $meta['height'] / (int) $meta['width'];
	return $r > 1.4 ? 'livre' : ( $r > 1 ? 'verticale' : 'horizontale' );
}

/**
 * L'image de l'article, à sa forme (voir plus haut), avec sa légende en italique.
 *
 * @param int $id L'article.
 */
function er_ja_une( $id ) {
	$image = (int) get_post_thumbnail_id( $id );
	if ( ! $image ) {
		return '';
	}
	$forme = er_ja_forme( $image );
	if ( 'livre' === $forme ) {
		return ''; // A3 : plus de cadre, la couverture est dans la fiche (er_ja_fiche_livre).
	}
	$legende = trim( (string) wp_get_attachment_caption( $image ) );
	$alt     = trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) );
	$img     = wp_get_attachment_image( $image, 'livre' === $forme ? 'large' : 'full', false, array( 'alt' => $alt, 'sizes' => 'livre' === $forme ? '(max-width: 781px) 60vw, 420px' : ( 'verticale' === $forme ? '(max-width: 781px) 100vw, 420px' : '(max-width: 781px) 100vw, 1280px' ) ) );
	$leg     = '' !== $legende ? '<figcaption class="er-ja-legende">' . wp_kses_post( wptexturize( $legende ) ) . '</figcaption>' : '';
	return '<figure class="er-ja-une er-ja-une-' . esc_attr( $forme ) . '">' . ( 'livre' === $forme ? '<span class="er-ja-une-aplat">' . $img . '</span>' : $img ) . $leg . '</figure>';
}

/**
 * Le livre de l'article : le premier de ses livres (er_livres, une référence ou un numéro), publié.
 *
 * @param int $id L'article.
 */
function er_ja_livre_principal( $id ) {
	foreach ( array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $id, 'er_livres', true ) ) ) ) as $ref ) {
		$pid = ctype_digit( $ref ) ? (int) $ref : ( function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( $ref ) : 0 );
		$p   = $pid && function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
		if ( $p && 'publish' === $p->get_status() ) {
			return $p;
		}
	}
	return null;
}

/**
 * Le livre dans la fiche (A3) : la couverture, le titre en Garamond italique, l'auteur en capitales, l'éditeur et le
 * prix, « Ajouter au panier ». Sans livre de la librairie, la couverture de l'article seule, si c'en est une.
 *
 * @param int $id L'article.
 */
function er_ja_fiche_livre( $id ) {
	$p = er_ja_livre_principal( $id );
	if ( ! $p ) {
		$image = (int) get_post_thumbnail_id( $id );
		if ( ! $image || 'livre' !== er_ja_forme( $image ) ) {
			return '';
		}
		$alt = trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) );
		return '<div class="er-ja-fiche-livre"><span class="er-ja-fiche-couv">' . wp_get_attachment_image( $image, 'medium', false, array( 'alt' => $alt, 'sizes' => '96px' ) ) . '</span></div>';
	}
	$pid     = $p->get_id();
	$titre   = html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' );
	$auteurs = wp_get_post_terms( $pid, 'auteur', array( 'fields' => 'names' ) );
	$auteurs = is_wp_error( $auteurs ) ? '' : implode( ', ', $auteurs );
	$editeur = '';
	if ( function_exists( 'er_editeur_du_livre' ) ) {
		$e       = er_editeur_du_livre( $pid );
		$editeur = $e['termes'] ? html_entity_decode( $e['termes'][0]->name, ENT_QUOTES, 'UTF-8' ) : trim( wp_strip_all_tags( $e['texte'] ) );
	}
	$prix   = trim( html_entity_decode( wp_strip_all_tags( $p->get_price_html() ), ENT_QUOTES, 'UTF-8' ) );
	$ligne  = implode( ' · ', array_filter( array( $editeur, $prix ) ) );
	$lang   = preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '';
	$lien   = get_permalink( $pid );
	$couv   = $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '96px' ) ) : '<span class="er-ja-livre-vide" aria-hidden="true"></span>';
	$bouton = function_exists( 'er_carte_bouton' ) ? er_carte_bouton( $p, __( 'Ajouter au panier', 'editeurs-reunis' ) ) : '';
	return '<div class="er-ja-fiche-livre"><a class="er-ja-fiche-couv" href="' . esc_url( $lien ) . '" tabindex="-1" aria-hidden="true">' . $couv . '</a><div class="er-ja-fiche-livre-texte">'
		. '<a class="er-ja-fiche-livre-titre" href="' . esc_url( $lien ) . '"' . $lang . '>' . esc_html( wptexturize( $titre ) ) . '</a>'
		. ( '' !== $auteurs ? '<span class="er-ja-fiche-livre-auteur">' . esc_html( $auteurs ) . '</span>' : '' )
		. ( '' !== $ligne ? '<span class="er-ja-fiche-livre-ligne">' . esc_html( $ligne ) . '</span>' : '' )
		. $bouton . '</div></div>';
}

/**
 * Les sujets de l'article, en pastilles dans la fiche (A3, l'ancien « Pour aller plus loin ») : les personnes dont il
 * parle (pas celui qui signe, déjà en tête) et ses sujets.
 *
 * @param int $id L'article.
 */
function er_ja_sujets( $id ) {
	$liens     = array();
	$signature = trim( (string) get_post_meta( $id, 'er_signature', true ) );
	foreach ( array( 'auteur', 'er_sujet' ) as $taxonomie ) {
		$termes = taxonomy_exists( $taxonomie ) ? wp_get_post_terms( $id, $taxonomie ) : array();
		foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
			if ( 'auteur' === $taxonomie && $t->name === $signature ) {
				continue;
			}
			$lien = get_term_link( $t );
			if ( ! is_wp_error( $lien ) ) {
				$liens[] = '<li><a href="' . esc_url( $lien ) . '">' . esc_html( $t->name ) . '</a></li>';
			}
		}
	}
	return $liens ? '<div class="er-ja-sujets"><p class="er-ja-sujets-titre">' . esc_html__( 'Sujets', 'editeurs-reunis' ) . '</p><ul>' . implode( '', $liens ) . '</ul></div>' : '';
}

/**
 * La colonne de la fiche (A3) : la fiche, le livre, les sujets ; accrochée à gauche, elle suit la lecture.
 *
 * @param int $id L'article.
 */
function er_ja_colonne( $id ) {
	return '<aside class="er-ja-colonne" aria-label="' . esc_attr__( 'La fiche de l’article', 'editeurs-reunis' ) . '">' . er_ja_fiche( $id ) . er_ja_fiche_livre( $id ) . er_ja_sujets( $id ) . '</aside>';
}

/**
 * Un livre dans la marge : la couverture en petit, l'auteur en capitales, le titre en italique, le « + » du panier.
 * Sans prix (« enlève le prix des livres », André, 1er déc. 2026).
 *
 * @param int $pid Le livre.
 */
function er_ja_livre_marge( $pid ) {
	$p = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
	if ( ! $p || 'publish' !== $p->get_status() ) {
		return '';
	}
	$titre   = html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' );
	$auteurs = wp_get_post_terms( $pid, 'auteur', array( 'fields' => 'names' ) );
	$auteurs = is_wp_error( $auteurs ) ? '' : implode( ', ', $auteurs );
	$lang    = preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '';
	$couv    = $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '40px' ) ) : '<span class="er-ja-livre-vide" aria-hidden="true"></span>';
	$plus    = '';
	if ( $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() ) {
		// Le lien de la grille (er_carte_bouton) : sans script, il ajoute en rechargeant la page ; avec, assets/js/rayonnage.js.
		$ajax = class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '';
		$plus = '<a class="er-carte__ajouter er-ja-livre-plus" href="' . esc_url( $p->add_to_cart_url() ) . '" data-product_id="' . (int) $pid . '" data-ajax="' . esc_url( $ajax ) . '" data-ajoute="✓" rel="nofollow" aria-label="'
			/* translators: %s: le titre du livre. */
			. esc_attr( sprintf( __( 'Ajouter au panier : %s', 'editeurs-reunis' ), $titre ) ) . '">+</a>';
	}
	return '<div class="er-ja-livre"><a class="er-ja-livre-lien" href="' . esc_url( get_permalink( $pid ) ) . '"><span class="er-ja-livre-couv">' . $couv . '</span><span class="er-ja-livre-texte">'
		. ( '' !== $auteurs ? '<span class="er-ja-livre-auteur">' . esc_html( $auteurs ) . '</span>' : '' )
		. '<span class="er-ja-livre-titre"' . $lang . '>' . esc_html( wptexturize( $titre ) ) . '</span></span></a>' . $plus . '</div>';
}

/**
 * La signature, au bout du texte : « YVES HAMANT · 27 JANVIER 2026 ».
 *
 * @param int $id L'article.
 */
function er_ja_signature( $id ) {
	$signature = trim( (string) get_post_meta( $id, 'er_signature', true ) );
	$date      = get_the_date( __( 'j F Y', 'editeurs-reunis' ), $id );
	return '<p class="er-ja-signature">' . ( '' !== $signature ? esc_html( $signature ) . '<span class="er-ja-point" aria-hidden="true"> · </span>' : '' ) . '<span class="er-ja-signature-date">' . esc_html( $date ) . '</span></p>';
}

/**
 * « Pour aller plus loin » : les auteurs et les sujets de l'article, en grands mots (le dessin des pages types).
 *
 * @param int $id L'article.
 */
function er_ja_plus_loin( $id ) {
	$liens     = array();
	$signature = trim( (string) get_post_meta( $id, 'er_signature', true ) );
	foreach ( array( 'auteur', 'er_sujet' ) as $taxonomie ) {
		$termes = wp_get_post_terms( $id, $taxonomie );
		foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
			if ( 'auteur' === $taxonomie && $t->name === $signature ) {
				continue; // Celui qui signe est déjà dans la fiche.
			}
			$lien = get_term_link( $t );
			if ( ! is_wp_error( $lien ) ) {
				$liens[] = '<a href="' . esc_url( $lien ) . '">' . str_replace( ' ', '&nbsp;', esc_html( $t->name ) ) . '</a>';
			}
		}
	}
	if ( ! $liens ) {
		return '';
	}
	return '<section class="er-ja-plus-loin"><p class="er-ja-plus-loin-titre">' . esc_html__( 'Pour aller plus loin', 'editeurs-reunis' ) . '</p><p class="er-ja-plus-loin-liens">'
		. implode( '<span class="er-ja-point" aria-hidden="true"> · </span>', $liens ) . '</p></section>';
}

/**
 * L'article d'avant et celui d'après : le genre et la date, le titre en Garamond.
 *
 * @param int $id L'article.
 */
function er_ja_voisins( $id ) {
	$post = get_post( $id );
	if ( ! $post ) {
		return '';
	}
	$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- get_adjacent_post() lit l'article courant.
	$cotes           = array(
		'avant' => array( get_previous_post(), __( '← L’article d’avant', 'editeurs-reunis' ) ),
		'apres' => array( get_next_post(), __( 'L’article d’après →', 'editeurs-reunis' ) ),
	);
	$html            = '';
	foreach ( $cotes as $cle => list( $voisin, $sens ) ) {
		if ( ! $voisin instanceof WP_Post ) {
			$html .= '<span class="er-ja-voisin er-ja-voisin-' . $cle . '"></span>';
			continue;
		}
		$genre = function_exists( 'er_journal_genre' ) ? er_journal_genre( $voisin->ID ) : null;
		$sur   = esc_html( $sens ) . ( $genre ? '<span class="er-ja-point" aria-hidden="true"> · </span>' . esc_html( $genre->name ) : '' ) . '<span class="er-ja-point" aria-hidden="true"> · </span>' . esc_html( get_the_date( __( 'j F Y', 'editeurs-reunis' ), $voisin ) );
		$html .= '<a class="er-ja-voisin er-ja-voisin-' . $cle . '" href="' . esc_url( get_permalink( $voisin ) ) . '"><span class="er-ja-voisin-sur">' . $sur . '</span><span class="er-ja-voisin-titre">' . er_titre_oeuvres( esc_html( wptexturize( get_the_title( $voisin ) ) ) ) . '</span></a>';
	}
	return '<nav class="er-ja-voisins" aria-label="' . esc_attr__( 'Les articles voisins', 'editeurs-reunis' ) . '">' . $html . '</nav>';
}

// Les blocs du gabarit.
add_action(
	'init',
	function () {
		$blocs = array(
			'article-ouverture' => array( __( 'L’ouverture d’un article (la fiche, le chapô)', 'editeurs-reunis' ), fn( $id ) => er_ja_colonne( $id ) . er_ja_chapo( $id ) ),
			'article-une'       => array( __( 'L’image d’un article', 'editeurs-reunis' ), 'er_ja_une' ),
			'article-signature' => array( __( 'La signature d’un article', 'editeurs-reunis' ), 'er_ja_signature' ),
			'article-plus-loin' => array( __( 'Pour aller plus loin (un article)', 'editeurs-reunis' ), 'er_ja_plus_loin' ),
			'article-voisins'   => array( __( 'L’article d’avant, l’article d’après', 'editeurs-reunis' ), 'er_ja_voisins' ),
		);
		foreach ( $blocs as $nom => list( $titre, $rendu ) ) {
			register_block_type(
				'editeurs-reunis/' . $nom,
				array(
					'api_version'     => 3,
					'title'           => $titre,
					'uses_context'    => array( 'postId' ),
					'render_callback' => function ( $attributs, $contenu, $bloc ) use ( $rendu ) {
						$id = isset( $bloc->context['postId'] ) ? (int) $bloc->context['postId'] : (int) get_the_ID();
						return $id ? call_user_func( $rendu, $id ) : '';
					},
				)
			);
		}
	}
);

/*
 * Le texte de l'article (le bloc Contenu qui porte la classe er-ja-texte) : on le sait pendant qu'il se rend, pour en
 * travailler les paragraphes et les images, et pas ceux du reste de la page.
 */
add_filter(
	'pre_render_block',
	function ( $pre, $bloc ) {
		if ( 'core/post-content' === ( $bloc['blockName'] ?? '' ) && false !== strpos( (string) ( $bloc['attrs']['className'] ?? '' ), 'er-ja-texte' ) ) {
			$GLOBALS['er_ja_dans_texte'] = true;
		}
		return $pre;
	},
	10,
	2
);
add_filter(
	'render_block_core/post-content',
	function ( $html ) {
		$GLOBALS['er_ja_dans_texte'] = false;
		return $html;
	},
	1
);

/**
 * Le texte de l'article est-il en train de se rendre ?
 */
function er_ja_dans_texte() {
	return ! empty( $GLOBALS['er_ja_dans_texte'] );
}

/*
 * Les paragraphes : la lettrine au premier qui soit un vrai paragraphe (assez long pour porter une lettre de trois
 * lignes) ; les livres liés, dans la marge, à la hauteur du paragraphe (deux au plus). Le livre et son paragraphe vont
 * ensemble : au téléphone, le livre passe sous le paragraphe.
 */
add_filter(
	'render_block_core/paragraph',
	function ( $html ) {
		if ( ! er_ja_dans_texte() ) {
			return $html;
		}
		static $lettrine = false;
		if ( ! $lettrine && mb_strlen( trim( wp_strip_all_tags( $html ) ) ) >= 160 ) {
			$lettrine = true;
			$balise   = new WP_HTML_Tag_Processor( $html );
			if ( $balise->next_tag( 'p' ) ) {
				$balise->add_class( 'er-ja-premier' );
				$html = $balise->get_updated_html();
			}
		}
		if ( ! preg_match_all( '#<a class="er-lien-livre"[^>]*\bdata-livre="(\d+)"#', $html, $m ) ) {
			return $html;
		}
		$notes = implode( '', array_map( 'er_ja_livre_marge', array_slice( array_unique( array_map( 'intval', $m[1] ) ), 0, 2 ) ) );
		// La marge d'abord, flottante : elle se pose à la hauteur du paragraphe, et deux livres proches s'empilent.
		return '' !== $notes ? '<div class="er-ja-avec-marge"><aside class="er-ja-marge">' . $notes . '</aside>' . $html . '</div>' : $html;
	},
	30
);

/*
 * Les images du texte : leur forme (er-ja-verticale, er-ja-horizontale), qui décide de leur place quand on ne l'a pas
 * choisie : une verticale dans l'espace du milieu, une horizontale sur les colonnes 2 et 3. Jamais recadrées.
 */
add_filter(
	'render_block_core/image',
	function ( $html ) {
		if ( ! er_ja_dans_texte() || ! function_exists( 'er_pt_horizontale' ) ) {
			return $html;
		}
		$balise = new WP_HTML_Tag_Processor( $html );
		if ( ! $balise->next_tag( 'figure' ) ) {
			return $html;
		}
		$balise->add_class( er_pt_horizontale( $html ) ? 'er-ja-horizontale' : 'er-ja-verticale' );
		return $balise->get_updated_html();
	},
	30
);

// « Les livres de l'article » plutôt que « À la librairie », et le lien vers toute la librairie.
add_filter(
	'render_block_er/livres-lies',
	function ( $html ) {
		if ( '' === trim( $html ) || ! is_singular( 'post' ) ) {
			return $html;
		}
		$boutique = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
		return preg_replace(
			'#<h2 class="er-evt-section">.*?</h2>#s',
			'<div class="er-ja-module-haut"><h2 class="er-ja-module-titre">' . esc_html__( 'Les livres de l’article', 'editeurs-reunis' ) . '</h2><a class="er-ja-fleche" href="' . esc_url( $boutique ) . '">' . esc_html__( 'Toute la librairie', 'editeurs-reunis' ) . ' <span aria-hidden="true">→</span></a></div>',
			$html,
			1
		);
	}
);

// « À lire, à revoir », en lignes, et le lien vers tout le journal.
add_filter(
	'render_block_er/proches',
	function ( $html ) {
		if ( '' === trim( $html ) || ! is_singular( 'post' ) ) {
			return $html;
		}
		$journal = get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/journal/' );
		return preg_replace(
			'#<h2 class="er-evt-section">(.*?)</h2>#s',
			'<div class="er-ja-module-haut"><h2 class="er-ja-module-titre">$1</h2><a class="er-ja-fleche" href="' . esc_url( $journal ) . '">' . esc_html__( 'Tout le journal', 'editeurs-reunis' ) . ' <span aria-hidden="true">→</span></a></div>',
			$html,
			1
		);
	}
);

// Le titre d'un article : le tiret reste au bout de sa ligne (« Anne-Marie Pelletier – / Résister avec… »).
add_filter(
	'render_block_core/post-title',
	function ( $html ) {
		return is_singular( 'post' ) ? preg_replace( '/ (–|&#8211;|&ndash;) /u', '&nbsp;$1 ', $html ) : $html;
	},
	20
);
