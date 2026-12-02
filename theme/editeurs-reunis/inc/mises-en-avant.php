<?php
/**
 * Les livres et les articles du journal selon leur place dans la page (retenus le 29 nov. 2026) : dans le corps du
 * texte, un encart discret ([er_pt_encart], une ligne ou un encadré ; patterns pt-encart-*) ; à la fin, une mise en
 * valeur : un livre à la une ([er_pt_livre_une]), un article à la une ([er_pt_article_une]), ou « Pour continuer », un
 * livre, un article et la prochaine rencontre sur les trois colonnes du triptyque ([er_pt_pour_continuer]). Le dessin
 * est dans assets/css/34-mises-en-avant.css.
 *
 * @package editeurs-reunis
 */

/**
 * Un livre : par son identifiant ou son slug ; à défaut, le dernier arrivé en stock.
 *
 * @param string $qui L'identifiant ou le slug.
 * @return WC_Product|null
 */
function er_mav_livre( $qui = '' ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	if ( is_numeric( $qui ) && (int) $qui > 0 ) {
		$livre = wc_get_product( (int) $qui );
	} elseif ( '' !== (string) $qui ) {
		$page  = get_page_by_path( sanitize_title( $qui ), OBJECT, 'product' );
		$livre = $page ? wc_get_product( $page->ID ) : null;
	} else {
		$liste = wc_get_products(
			array(
				'status'       => 'publish',
				'limit'        => 1,
				'visibility'   => 'catalog',
				'stock_status' => 'instock',
				'orderby'      => 'date',
				'order'        => 'DESC',
			)
		);
		$livre = $liste ? $liste[0] : null;
	}
	return $livre instanceof WC_Product ? $livre : null;
}

/**
 * Un article du journal : par son identifiant ; à défaut, le plus récent après « decalage » articles.
 *
 * @param int $id       L'identifiant.
 * @param int $decalage Combien d'articles récents sauter.
 * @return WP_Post|null
 */
function er_mav_article( $id = 0, $decalage = 0 ) {
	if ( $id ) {
		$p = get_post( (int) $id );
		return $p && 'post' === $p->post_type && 'publish' === $p->post_status ? $p : null;
	}
	$liste = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'numberposts'      => 1,
			'offset'           => max( 0, (int) $decalage ),
			'suppress_filters' => false,
		)
	);
	return $liste ? $liste[0] : null;
}

/**
 * Ce qu'on montre d'un livre ou d'un article : le lien, l'image, le titre, l'auteur ou le genre et la date, le début
 * du résumé ou du chapeau.
 *
 * @param WC_Product|WP_Post $objet   Le livre ou l'article.
 * @param int                $mots    La longueur de l'extrait, en mots.
 * @param string             $taille  La taille de l'image.
 * @return array{lien: string, image: string, titre: string, sous: string, extrait: string, lang: string}
 */
function er_mav_fiche( $objet, $mots = 30, $taille = 'medium_large' ) {
	if ( $objet instanceof WC_Product ) {
		$id      = $objet->get_id();
		$titre   = html_entity_decode( $objet->get_name(), ENT_QUOTES, 'UTF-8' );
		$sous    = function_exists( 'er_em_auteurs' ) ? er_em_auteurs( $id ) : '';
		$image   = $objet->get_image_id() ? (string) wp_get_attachment_image_url( $objet->get_image_id(), 'medium' === $taille ? 'medium' : 'large' ) : '';
		$texte   = $objet->get_short_description() ? $objet->get_short_description() : $objet->get_description();
	} else {
		$id      = $objet->ID;
		$titre   = html_entity_decode( get_the_title( $objet ), ENT_QUOTES, 'UTF-8' );
		$genre   = function_exists( 'er_journal_genre' ) ? er_journal_genre( $id ) : null;
		$sous    = trim( ( $genre instanceof WP_Term ? $genre->name . ' · ' : '' ) . ( function_exists( 'er_pt_date_courte' ) ? er_pt_date_courte( $id ) : '' ) );
		$image   = (string) get_the_post_thumbnail_url( $objet, $taille );
		$texte   = get_the_excerpt( $objet );
	}
	$extrait = wp_trim_words( html_entity_decode( wp_strip_all_tags( (string) $texte ), ENT_QUOTES, 'UTF-8' ), $mots, '…' );
	return array(
		'lien'    => (string) get_permalink( $id ),
		'image'   => $image,
		'titre'   => $titre,
		'sous'    => $sous,
		'extrait' => $extrait,
		'lang'    => preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '',
	);
}

/**
 * L'encart dans le corps du texte : un livre (« À lire ») ou un article (« Lire aussi »), en une ligne entre deux
 * filets, ou en encadré sur le fond doux, avec l'image et le début du résumé.
 *
 * @param array $att type (livre ou article), id (un identifiant, ou le slug d'un livre), decalage (pour un article),
 *                   dessin (ligne ou encadre).
 */
function er_pt_encart( $att = array() ) {
	$att   = shortcode_atts(
		array(
			'type'     => 'livre',
			'id'       => '',
			'decalage' => 0,
			'dessin'   => 'ligne',
		),
		$att,
		'er_pt_encart'
	);
	$livre = 'livre' === $att['type'];
	$objet = $livre ? er_mav_livre( $att['id'] ) : er_mav_article( (int) $att['id'], (int) $att['decalage'] );
	if ( ! $objet ) {
		return '';
	}
	$f   = er_mav_fiche( $objet, 22, $livre ? 'medium' : 'medium_large' );
	$sur = ( $livre ? __( 'À lire', 'editeurs-reunis' ) : __( 'Lire aussi', 'editeurs-reunis' ) ) . ( '' !== $f['sous'] ? ' · ' . $f['sous'] : '' );
	return '<aside class="er-pt-encart er-pt-encart-' . ( $livre ? 'livre' : 'article' ) . ( 'encadre' === $att['dessin'] ? ' er-pt-encart-encadre' : '' ) . '"><a class="er-pt-encart-lien" href="' . esc_url( $f['lien'] ) . '">'
		. ( $f['image'] ? '<span class="er-pt-encart-image"><img src="' . esc_url( $f['image'] ) . '" alt="" loading="lazy"></span>' : '' )
		. '<span class="er-pt-encart-texte"><span class="er-pt-encart-sur">' . esc_html( $sur ) . '</span>'
		. '<span class="er-pt-encart-titre"' . $f['lang'] . '>' . er_titre_oeuvres( esc_html( $f['titre'] ) ) . '</span>'
		. ( '' !== $f['extrait'] ? '<span class="er-pt-encart-extrait">' . esc_html( $f['extrait'] ) . '</span>' : '' ) . '</span>'
		. '<span class="er-pt-encart-fleche" aria-hidden="true">→</span></a></aside>';
}
add_shortcode( 'er_pt_encart', 'er_pt_encart' );

/**
 * Une mise en valeur à la une : la grande image, le surtitre, le titre en grand, l'extrait, le lien.
 *
 * @param array  $f      La fiche (er_mav_fiche).
 * @param string $classe La classe du dessin (er-pt-une-livre, er-pt-une-article).
 * @param string $sur    Le surtitre.
 * @param string $action Le lien d'action.
 */
function er_mav_une( $f, $classe, $sur, $action ) {
	return '<div class="er-pt-une ' . esc_attr( $classe ) . '">'
		. '<a class="er-pt-une-image" href="' . esc_url( $f['lien'] ) . '" tabindex="-1" aria-hidden="true">' . ( $f['image'] ? '<img src="' . esc_url( $f['image'] ) . '" alt="" loading="lazy">' : '' ) . '</a>'
		. '<div class="er-pt-une-texte"><p class="er-pt-une-sur">' . esc_html( $sur ) . '</p>'
		. '<h3 class="er-pt-une-titre"' . $f['lang'] . '><a class="er-pt-une-lien" href="' . esc_url( $f['lien'] ) . '">' . er_titre_oeuvres( esc_html( $f['titre'] ) ) . '</a></h3>'
		. ( '' !== $f['extrait'] ? '<p class="er-pt-une-extrait">' . esc_html( $f['extrait'] ) . '</p>' : '' )
		. '<p class="er-pt-une-action"><a class="er-pt-une-lien" href="' . esc_url( $f['lien'] ) . '">' . esc_html( $action ) . '&nbsp;→</a></p></div></div>';
}

/**
 * Un livre à la une, à la fin d'une page : la couverture en grand sur la première colonne du triptyque, le titre, l'auteur
 * et le résumé sur les deux autres.
 *
 * @param array $att livre (un identifiant ou un slug).
 */
function er_pt_livre_une( $att = array() ) {
	$att   = shortcode_atts( array( 'livre' => '' ), $att, 'er_pt_livre_une' );
	$livre = er_mav_livre( $att['livre'] );
	if ( ! $livre ) {
		return '';
	}
	$f = er_mav_fiche( $livre, 60, 'large' );
	return er_mav_une( $f, 'er-pt-une-livre', __( 'À lire', 'editeurs-reunis' ) . ( '' !== $f['sous'] ? ' · ' . $f['sous'] : '' ), __( 'Voir le livre', 'editeurs-reunis' ) );
}
add_shortcode( 'er_pt_livre_une', 'er_pt_livre_une' );

/**
 * Un article à la une, à la fin d'une page : l'image sur les deux premières colonnes du triptyque, le genre, la date,
 * le titre en grand et le chapeau sur la troisième.
 *
 * @param array $att id, decalage.
 */
function er_pt_article_une( $att = array() ) {
	$att = shortcode_atts(
		array(
			'id'       => 0,
			'decalage' => 0,
		),
		$att,
		'er_pt_article_une'
	);
	$p   = er_mav_article( (int) $att['id'], (int) $att['decalage'] );
	if ( ! $p ) {
		return '';
	}
	$f = er_mav_fiche( $p, 45, 'large' );
	return er_mav_une( $f, 'er-pt-une-article', __( 'Dans le journal', 'editeurs-reunis' ) . ( '' !== $f['sous'] ? ' · ' . $f['sous'] : '' ), __( 'Lire l’article', 'editeurs-reunis' ) );
}
add_shortcode( 'er_pt_article_une', 'er_pt_article_une' );

/**
 * Pour continuer, à la fin d'une page : un livre, un article et la prochaine rencontre, chacun sur une colonne du
 * triptyque, l'image à la hauteur d'une photo du triptyque, le surtitre, le titre, la ligne d'après.
 *
 * @param array $att livre, article.
 */
function er_pt_pour_continuer( $att = array() ) {
	$att    = shortcode_atts(
		array(
			'livre'   => '',
			'article' => 0,
		),
		$att,
		'er_pt_pour_continuer'
	);
	$cases  = array();
	$livre  = er_mav_livre( $att['livre'] );
	if ( $livre ) {
		$cases[] = array( 'livre', __( 'À lire', 'editeurs-reunis' ), er_mav_fiche( $livre, 0, 'large' ) );
	}
	$p = er_mav_article( (int) $att['article'] );
	if ( $p ) {
		$cases[] = array( 'article', __( 'Dans le journal', 'editeurs-reunis' ), er_mav_fiche( $p, 0, 'large' ) );
	}
	$maintenant = ( new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Paris' ) ) )->modify( '-2 hours' )->format( 'Y-m-d H:i' );
	$evt        = get_posts(
		array(
			'post_type'   => 'er_evenement',
			'post_status' => 'publish',
			'numberposts' => 1,
			'meta_key'    => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $maintenant, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_compare' => '>=',
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
		)
	);
	if ( $evt ) {
		$titre   = html_entity_decode( get_the_title( $evt[0] ), ENT_QUOTES, 'UTF-8' );
		$cases[] = array(
			'rencontre',
			__( 'Au centre', 'editeurs-reunis' ),
			array(
				'lien'    => (string) get_permalink( $evt[0] ),
				'image'   => content_url( 'uploads/2026/11/er-cf-bleu-nuit.jpg' ), // La photo d'ambiance du rendez-vous.
				'titre'   => $titre,
				'sous'    => function_exists( 'er_evt_quand' ) ? er_evt_quand( $evt[0]->ID ) : '',
				'extrait' => '',
				'lang'    => '',
			),
		);
	}
	if ( ! $cases ) {
		return '';
	}
	$html = '';
	foreach ( $cases as list( $type, $sur, $f ) ) {
		$html .= '<a class="er-pt-suite er-pt-suite-' . $type . '" href="' . esc_url( $f['lien'] ) . '">'
			. '<span class="er-pt-suite-image">' . ( $f['image'] ? '<img src="' . esc_url( $f['image'] ) . '" alt="" loading="lazy">' : '' ) . '</span>'
			. '<span class="er-pt-suite-sur">' . esc_html( $sur ) . '</span>'
			. '<span class="er-pt-suite-titre"' . $f['lang'] . '>' . er_titre_oeuvres( esc_html( $f['titre'] ) ) . '</span>'
			. ( '' !== $f['sous'] ? '<span class="er-pt-suite-sous">' . esc_html( $f['sous'] ) . '</span>' : '' ) . '</a>';
	}
	return '<div class="er-pt-suites">' . $html . '</div>';
}
add_shortcode( 'er_pt_pour_continuer', 'er_pt_pour_continuer' );
