<?php
/**
 * La page type d'une page de texte qui informe (28 nov. 2026, d'après « La Fondation » de la Fondation Cartier et les
 * pages thématiques de la National Academies) : la tête du gabarit « Page de texte » (le titre de la page en grand,
 * calé en bas d'un blanc de la taille d'un menu ouvert), le triptyque, un chapô en grand, puis des
 * modules qui racontent dans l'ordre où on les lit,
 * chacun réarrangeable dans l'éditeur (patterns/pt-*.php, catégorie « Les modules d'une page ») : le texte en colonne,
 * une section sur deux colonnes, les photos (triptyque, photos sur le triptyque, photo en marge,
 * frise), le rendez-vous en aplat (la seule rupture de couleur), les livres, le journal, « Pour aller plus loin ».
 *
 * Les photos d'ambiance sont celles de la Comédie-Française, dans la médiathèque de la bêta (jamais dans le dépôt) :
 * elles donnent un climat, pas une illustration. Le texte de remplissage est du faux texte, en attendant le vrai.
 *
 * Ici : les photos (er_pt_photo), les trois modules qui lisent le site ([er_pt_rendez_vous], [er_pt_livres],
 * [er_pt_journal]) et la page « Page type » elle-même, créée et tenue à jour tant qu'on la travaille
 * (ER_PAGE_TYPE_VERSION). Le dessin : assets/css/32-page-type.css.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * La version du contenu de la page « Page type » : on l'augmente pour la récrire d'après les patterns, tant que la page
 * est un essai. Le jour où l'on y travaille dans l'éditeur, on cesse de l'augmenter.
 */
const ER_PAGE_TYPE_VERSION = 17;

/**
 * La version du contenu de la page d'essai « YMCA-Press » (/essai-ymca-press/), sur le même principe.
 */
const ER_ESSAI_YMCA_VERSION = 7;

/**
 * Une photo en bloc image : une photo de la Comédie-Française (dans la médiathèque : er-cf-<nom>.jpg), ou une image du
 * thème (« triptyques/peintre.jpg », dans assets/images ; les photos sur le triptyque lisent sa forme dans le fichier).
 *
 * @param string $nom     bleu-nuit, ciel-pale, creme, fenetre, or-brun, orange ou visage ; le chemin d'une image du
 *                        thème ; ou livre:<identifiant>, la couverture d'un livre de la librairie.
 * @param string $legende La légende, s'il y en a une.
 * @param string $colonne Les colonnes du triptyque : 1, 2 ou 3 pour une verticale, 12, 23 ou 123 pour une horizontale
 *                        (vide : aucune).
 * @param string $alt     Le texte de remplacement, s'il en faut un.
 */
function er_pt_photo( $nom, $legende = '', $colonne = '', $alt = '' ) {
	if ( preg_match( '#^[a-z0-9/_-]+\.(?:jpe?g|png|webp)$#i', $nom ) ) {
		$url = get_theme_file_uri( 'assets/images/' . $nom );
		$id  = 0;
	} elseif ( preg_match( '/^livre:(\d+)$/', $nom, $livre ) ) {
		// La couverture d'un livre de la librairie (livre:<identifiant>), dans la médiathèque.
		$id  = (int) get_post_thumbnail_id( (int) $livre[1] );
		$url = $id ? (string) wp_get_attachment_image_url( $id, 'large' ) : '';
		if ( '' === $url ) {
			return '';
		}
	} else {
		// Le protocole du site : la page type peut s'écrire lors d'une requête en http (une vérification de
		// l'hébergeur), et ses images restaient alors en http:// sur une page en https.
		$url = set_url_scheme( content_url( 'uploads/2026/11/er-cf-' . sanitize_key( $nom ) . '.jpg' ), (string) wp_parse_url( home_url(), PHP_URL_SCHEME ) );
		$id  = function_exists( 'attachment_url_to_postid' ) ? (int) attachment_url_to_postid( $url ) : 0;
	}
	$att = array(
		'sizeSlug'        => 'full',
		'linkDestination' => 'none',
	);
	if ( $id ) {
		$att = array( 'id' => $id ) + $att;
	}
	// Les colonnes du triptyque (inc/photos-triptyque.php) : le style « Colonne 2 du triptyque »… du bloc Image.
	$colonne = preg_replace( '/[^123]/', '', (string) $colonne );
	$style   = '' !== $colonne ? ' is-style-triptyque-' . $colonne : '';
	// Une couverture (livre:<identifiant>, ou une image du thème couv-…) ne se rogne pas (32-page-type.css).
	if ( 0 === strpos( $nom, 'livre:' ) || 0 === strpos( basename( $nom ), 'couv-' ) ) {
		$style .= ' er-pt-couverture';
	}
	if ( $style ) {
		$att['className'] = trim( $style );
	}
	return '<!-- wp:image ' . wp_json_encode( $att ) . " -->\n"
		. '<figure class="wp-block-image size-full' . $style . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . ( $id ? ' class="wp-image-' . $id . '"' : '' ) . '/>'
		. ( '' !== $legende ? '<figcaption class="wp-element-caption">' . esc_html( $legende ) . '</figcaption>' : '' )
		. "</figure>\n<!-- /wp:image -->\n";
}

/**
 * Le rendez-vous en aplat : la prochaine rencontre, à défaut l'exposition du moment. Rien s'il n'y a ni l'une ni
 * l'autre (le module disparaît, 32-page-type.css).
 */
function er_pt_rendez_vous() {
	$maintenant = ( new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Paris' ) ) )->modify( '-2 hours' )->format( 'Y-m-d H:i' );
	$q          = new WP_Query(
		array(
			'post_type'      => 'er_evenement',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'meta_key'       => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $maintenant, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_compare'   => '>=',
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
		)
	);
	$id     = $q->posts ? (int) $q->posts[0]->ID : 0;
	if ( ! $id && function_exists( 'er_beta_vitrine' ) ) {
		$id = er_beta_vitrine( 'rencontre' ); // La vitrine de la bêta (inc/beta.php) ; 0 en ligne.
	}
	$bouton = $id && function_exists( 'er_evt_billet' ) && er_evt_billet( $id ) ? __( 'Réserver ma place', 'editeurs-reunis' ) : __( 'Voir la rencontre', 'editeurs-reunis' );
	if ( ! $id && function_exists( 'er_expo_du_moment' ) ) {
		$id     = er_expo_du_moment();
		$bouton = __( 'Voir l’exposition', 'editeurs-reunis' );
	}
	if ( ! $id ) {
		return '';
	}
	$quand = function_exists( 'er_evt_quand' ) ? er_evt_quand( $id ) : '';
	$titre = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	return '<div class="er-pt-rdv-corps"><div class="er-pt-rdv-texte">'
		. ( $quand ? '<p class="er-pt-rdv-quand">' . esc_html( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $quand, 0, 1 ) ) . mb_substr( $quand, 1 ) : $quand ) . '</p>' : '' )
		. '<h3 class="er-pt-rdv-titre"><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $titre ) . '</a></h3>'
		. '<p class="er-pt-rdv-action"><a class="er-pt-pilule" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $bouton ) . '</a></p></div>'
		// La photo d'ambiance (la Comédie-Française), à la place de l'affiche de la rencontre (32-page-type.css).
		. '<figure class="er-pt-rdv-ambiance" aria-hidden="true"><img src="' . esc_url( content_url( 'uploads/2026/11/er-cf-bleu-nuit.jpg' ) ) . '" alt="" loading="lazy"></figure>'
		. '</div>';
}
add_shortcode( 'er_pt_rendez_vous', 'er_pt_rendez_vous' );

/**
 * Les livres, dans le dessin de la recherche (principe 13) : six cadres, deux par colonne du triptyque ; ou, selon le
 * module qui les porte, quatre sur les deux dernières colonnes (pt-livres-gauche) ou en liste (pt-livres-liste).
 *
 * @param array $att ids (des identifiants), auteur, rayon, editeur (une maison d'édition) ou mention (« nouveaute ») :
 *                   un identifiant ou un slug de terme ; nombre (6).
 */
function er_pt_livres( $att = array() ) {
	if ( ! function_exists( 'wc_get_products' ) || ! function_exists( 'er_recherche_vue' ) ) {
		return '';
	}
	$att  = shortcode_atts(
		array(
			'ids'    => '',
			'auteur' => '',
			'rayon'   => '',
			'editeur' => '',
			'mention' => '',
			'nombre'  => 6,
		),
		$att,
		'er_pt_livres'
	);
	$args = array(
		'status'     => 'publish',
		'limit'      => max( 1, min( 12, (int) $att['nombre'] ) ),
		'visibility' => 'catalog',
		'orderby'    => 'date',
		'order'      => 'DESC',
	);
	if ( '' !== $att['ids'] ) {
		$args['include'] = array_map( 'absint', explode( ',', $att['ids'] ) );
		$args['orderby'] = 'post__in';
	} elseif ( '' !== $att['auteur'] || '' !== $att['rayon'] || '' !== $att['editeur'] || '' !== $att['mention'] ) {
		// Le premier choix posé : l'auteur, le rayon, la maison d'édition (les pages d'YMCA-Press), la mention.
		$choix = array(
			'auteur'  => 'auteur',
			'rayon'   => 'product_cat',
			'editeur' => 'er_editeur',
			'mention' => 'product_tag',
		);
		foreach ( $choix as $cle => $taxonomie ) {
			if ( '' !== $att[ $cle ] ) {
				$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => $taxonomie,
						'field'    => is_numeric( $att[ $cle ] ) ? 'term_id' : 'slug',
						'terms'    => $att[ $cle ],
					),
				);
				break;
			}
		}
	} else {
		$args['stock_status'] = 'instock';
	}
	$html   = '';
	$livres = wc_get_products( $args );
	foreach ( $livres as $livre ) {
		$html .= '<div class="er-pt-livre">' . er_recherche_vue( $livre, false ) . '</div>'; // Hors de la librairie, sans prix ; er_recherche_vue() échappe.
	}
	// --er-rangs : la moitié des livres, pour le module en liste (deux colonnes de lignes).
	return $html ? '<div class="er-pt-livres-grille" style="--er-rangs:' . (int) ceil( count( $livres ) / 2 ) . '">' . $html . '</div>' : '';
}
add_shortcode( 'er_pt_livres', 'er_pt_livres' );

/**
 * Les derniers articles du journal, en lignes : la date, le genre, le titre (la liste des pages de la National
 * Academies) ; ou, dans le module en trois colonnes (pt-journal-colonnes), avec l'image et le début du chapeau.
 *
 * @param array $att ids (des articles choisis, dans l'ordre), ou nombre (3), categorie (un identifiant ou un slug),
 *                   decalage (combien d'articles récents sauter, 0).
 */
function er_pt_journal( $att = array() ) {
	$att      = shortcode_atts(
		array(
			'ids'       => '',
			'nombre'    => 3,
			'categorie' => '',
			'decalage'  => 0,
		),
		$att,
		'er_pt_journal'
	);
	$requete  = array(
		'post_type'        => 'post',
		'post_status'      => 'publish',
		'numberposts'      => max( 1, min( 10, (int) $att['nombre'] ) ),
		'offset'           => max( 0, (int) $att['decalage'] ),
		'category_name'    => is_numeric( $att['categorie'] ) ? '' : sanitize_title( $att['categorie'] ),
		'cat'              => is_numeric( $att['categorie'] ) ? (int) $att['categorie'] : 0,
		'suppress_filters' => false,
	);
	if ( '' !== $att['ids'] ) { // Des articles choisis, dans l'ordre donné.
		$requete = array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'post__in'         => array_map( 'absint', explode( ',', $att['ids'] ) ),
			'orderby'          => 'post__in',
			'numberposts'      => 10,
			'suppress_filters' => false,
		);
	}
	$articles = get_posts( $requete );
	$html     = '';
	foreach ( $articles as $p ) {
		$genre  = function_exists( 'er_journal_genre' ) ? er_journal_genre( $p->ID ) : null;
		$genre  = $genre instanceof WP_Term ? $genre->name : '';
		$titre  = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
		$lang   = preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '';
		$image  = get_the_post_thumbnail_url( $p, 'medium_large' );
		$extrait = wp_trim_words( html_entity_decode( get_the_excerpt( $p ), ENT_QUOTES, 'UTF-8' ), 26, '…' );
		// L'image et le chapeau servent aux dessins qui les montrent (32-page-type.css) ; cachés, l'image ne se charge pas.
		$html  .= '<li><a class="er-pt-ligne" href="' . esc_url( get_permalink( $p ) ) . '">'
			. ( $image ? '<span class="er-pt-ligne-image"><img src="' . esc_url( $image ) . '" alt="" loading="lazy"></span>' : '' )
			. '<span class="er-pt-ligne-date">' . esc_html( er_pt_date_courte( $p->ID ) ) . '</span>'
			. '<span class="er-pt-ligne-genre">' . esc_html( $genre ) . '</span>'
			. '<span class="er-pt-ligne-titre"' . $lang . '>' . esc_html( $titre ) . '</span>'
			. ( '' !== $extrait ? '<span class="er-pt-ligne-extrait"' . ( preg_match( '/\p{Cyrillic}/u', $extrait ) ? ' lang="ru"' : '' ) . '>' . esc_html( $extrait ) . '</span>' : '' )
			. '<span class="er-pt-ligne-fleche" aria-hidden="true">→</span></a></li>';
	}
	return $html ? '<ul class="er-pt-lignes">' . $html . '</ul>' : '';
}
add_shortcode( 'er_pt_journal', 'er_pt_journal' );

/**
 * La date courte d'un article, comme sur l'accueil : « 21 oct. 2026 ».
 *
 * @param int $id L'article.
 */
function er_pt_date_courte( $id ) {
	$ts     = (int) get_post_timestamp( $id );
	$fuseau = new DateTimeZone( 'Europe/Paris' );
	return ( function_exists( 'er_index_jour' ) ? er_index_jour( $ts ) : wp_date( 'j M', $ts, $fuseau ) ) . "\u{00A0}" . wp_date( 'Y', $ts, $fuseau );
}

/**
 * Un lien de la marge (28 nov. 2026) : une ligne entre deux filets, ce que c'est et quand en petit, le titre, la flèche ;
 * un livre, dans son cadre beige (principe 13).
 *
 * [er_pt_lien type="evenement"] : la rencontre (id), à défaut la prochaine ;
 * [er_pt_lien type="exposition"] : l'exposition (id), à défaut celle du moment ;
 * [er_pt_lien type="article"] : l'article du journal (id), à défaut le dernier ;
 * [er_pt_lien type="livre" id="123"] : le livre, à défaut le dernier arrivé en stock ;
 * [er_pt_lien type="page" lien="/nous-trouver/" titre="Nous trouver" sur="Le centre"] : une page.
 *
 * @param array $att type, id, lien, titre, sur.
 */
function er_pt_lien( $att = array() ) {
	$att = shortcode_atts(
		array(
			'type'  => 'page',
			'id'    => 0,
			'lien'  => '',
			'titre' => '',
			'sur'   => '',
		),
		$att,
		'er_pt_lien'
	);
	$id  = absint( $att['id'] );
	$maj = fn( $t ) => function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 ) : ucfirst( $t );
	$sur = '';
	switch ( $att['type'] ) {
		case 'livre':
			if ( ! function_exists( 'wc_get_product' ) || ! function_exists( 'er_recherche_vue' ) ) {
				return '';
			}
			$livre = $id ? wc_get_product( $id ) : null;
			if ( ! $livre && function_exists( 'wc_get_products' ) ) {
				$livres = wc_get_products(
					array(
						'status'       => 'publish',
						'limit'        => 1,
						'visibility'   => 'catalog',
						'stock_status' => 'instock',
						'orderby'      => 'date',
						'order'        => 'DESC',
					)
				);
				$livre  = $livres ? $livres[0] : null;
			}
			return $livre ? '<div class="er-pt-lien er-pt-lien-livre">' . er_recherche_vue( $livre, false ) . '</div>' : ''; // Sans prix ; er_recherche_vue() échappe.
		case 'evenement':
			if ( ! $id ) {
				$maintenant = ( new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Paris' ) ) )->modify( '-2 hours' )->format( 'Y-m-d H:i' );
				$prochains  = get_posts(
					array(
						'post_type'      => 'er_evenement',
						'post_status'    => 'publish',
						'posts_per_page' => 1,
						'meta_key'       => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
						'meta_value'     => $maintenant, // phpcs:ignore WordPress.DB.SlowDBQuery
						'meta_compare'   => '>=',
						'orderby'        => 'meta_value',
						'order'          => 'ASC',
						'fields'         => 'ids',
					)
				);
				$id         = $prochains ? (int) $prochains[0] : 0;
			}
			$sur = __( 'Rencontre', 'editeurs-reunis' ) . ( $id && function_exists( 'er_evt_quand' ) ? ' · ' . er_evt_quand( $id ) : '' );
			break;
		case 'exposition':
			if ( ! $id && function_exists( 'er_expo_du_moment' ) ) {
				$id = (int) er_expo_du_moment();
			}
			$fin = $id && function_exists( 'er_info_iso' ) ? er_info_iso( $id, 'er_fin' ) : '';
			/* translators: %s: le dernier jour d'une exposition (« 30 novembre »). */
			$sur = __( 'Exposition', 'editeurs-reunis' ) . ( $fin && function_exists( 'er_jour_fin_expo' ) ? ' · ' . sprintf( __( 'jusqu’au %s', 'editeurs-reunis' ), er_jour_fin_expo( $fin ) ) : '' );
			break;
		case 'article':
			if ( ! $id ) {
				$derniers = get_posts(
					array(
						'post_type'        => 'post',
						'post_status'      => 'publish',
						'numberposts'      => 1,
						'fields'           => 'ids',
						'suppress_filters' => false,
					)
				);
				$id       = $derniers ? (int) $derniers[0] : 0;
			}
			$genre = $id && function_exists( 'er_journal_genre' ) ? er_journal_genre( $id ) : null;
			$genre = $genre instanceof WP_Term ? $genre->name : '';
			$sur   = ( '' !== $genre ? $genre : __( 'Le journal', 'editeurs-reunis' ) ) . ( $id ? ' · ' . er_pt_date_courte( $id ) : '' );
			break;
		default:
			if ( '' === $att['lien'] || '' === $att['titre'] ) {
				return '';
			}
			return '<a class="er-pt-lien er-pt-lien-page" href="' . esc_url( 0 === strpos( $att['lien'], '/' ) ? home_url( $att['lien'] ) : $att['lien'] ) . '"><span class="er-pt-lien-texte">'
				. ( '' !== $att['sur'] ? '<span class="er-pt-lien-sur">' . esc_html( $att['sur'] ) . '</span>' : '' )
				. '<span class="er-pt-lien-titre">' . esc_html( $att['titre'] ) . '</span></span><span class="er-pt-lien-fleche" aria-hidden="true">→</span></a>';
	}
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	$titre = '' !== $att['titre'] ? $att['titre'] : html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	return '<a class="er-pt-lien er-pt-lien-' . esc_attr( $att['type'] ) . '" href="' . esc_url( get_permalink( $id ) ) . '"><span class="er-pt-lien-texte">'
		. '<span class="er-pt-lien-sur">' . esc_html( $maj( $sur ) ) . '</span>'
		. '<span class="er-pt-lien-titre"' . ( preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '' ) . '>' . esc_html( $titre ) . '</span></span>'
		. '<span class="er-pt-lien-fleche" aria-hidden="true">→</span></a>';
}
add_shortcode( 'er_pt_lien', 'er_pt_lien' );

/**
 * Un pattern du thème, rendu (patterns/<nom>.php) : le contenu d'une page d'essai.
 *
 * @param string $nom page-type ou essai-ymca-press.
 */
function er_pt_pattern_rendu( $nom ) {
	ob_start();
	include get_template_directory() . '/patterns/' . sanitize_file_name( $nom ) . '.php';
	return (string) ob_get_clean();
}

/**
 * Une page d'essai, dans le gabarit « Page de texte » : créée au premier passage, récrite d'après son pattern quand sa
 * version augmente, sauf si quelqu'un l'a retouchée dans l'éditeur depuis (son contenu ne répond plus à l'empreinte de
 * la dernière écriture) : la page de l'équipe passe avant. Hors des moteurs, comme toute la bêta.
 *
 * @param string $option  Le préfixe de ses options (_version, _empreinte, _verrou).
 * @param int    $version La version de son contenu.
 * @param string $chemin  Son adresse (le slug).
 * @param string $titre   Son titre.
 * @param string $pattern Le pattern qui l'écrit.
 */
function er_pt_page_d_essai( $option, $version, $chemin, $titre, $pattern ) {
	if ( (int) get_option( $option . '_version' ) >= $version || wp_installing() ) {
		return;
	}
	if ( (int) get_option( $option . '_verrou' ) < time() - 60 ) {
		delete_option( $option . '_verrou' );
	}
	if ( ! add_option( $option . '_verrou', time(), '', false ) ) {
		return;
	}
	$page      = get_page_by_path( $chemin );
	$empreinte = (string) get_option( $option . '_empreinte' );
	if ( $page && '' !== $empreinte && md5( $page->post_content ) !== $empreinte ) {
		update_post_meta( $page->ID, '_wp_page_template', 'page-texte' );
		update_option( $option . '_version', $version, false );
		delete_option( $option . '_verrou' );
		return;
	}
	$donnees = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $chemin,
		'post_title'   => $titre,
		'post_content' => er_pt_pattern_rendu( $pattern ),
	);
	$id      = $page ? wp_update_post( array( 'ID' => $page->ID ) + $donnees, true ) : wp_insert_post( $donnees, true );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', 'page-texte' );
		if ( ! $page && function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
			pll_set_post_language( $id, pll_default_language() );
		}
		update_option( $option . '_version', $version, false );
		update_option( $option . '_empreinte', md5( (string) get_post_field( 'post_content', $id, 'raw' ) ), false );
	}
	delete_option( $option . '_verrou' );
}

// Les deux pages d'essai : la page type (/page-type/), et la page type essayée sur un vrai sujet, la présentation
// d'YMCA-Press (/essai-ymca-press/, d'après un script d'essai : le texte définitif sera écrit par la maison).
add_action(
	'init',
	function () {
		er_pt_page_d_essai( 'er_page_type', ER_PAGE_TYPE_VERSION, 'page-type', 'Page type', 'page-type' );
		er_pt_page_d_essai( 'er_essai_ymca', ER_ESSAI_YMCA_VERSION, 'essai-ymca-press', 'YMCA-Press', 'essai-ymca-press' );
		// La page d'YMCA-Press du menu (« La maison d'édition », /ymca-press/), restée vide, prend le même contenu
		// (André, 1er déc. 2026) ; elle suit les versions de l'essai tant que personne ne la retouche dans l'éditeur.
		er_pt_page_d_essai( 'er_ymca_accueil', ER_ESSAI_YMCA_VERSION, 'ymca-press', 'YMCA-Press', 'essai-ymca-press' );
	},
	40
);

/**
 * Un essai de dessins sur la page type (à l'essai) : « ?<clé>=b » pose un dessin (html[data-er-<clé>]) et ouvre un petit
 * sélecteur en bas à gauche ; le navigateur le retient, « × » referme l'essai. Les dessins sont dans
 * assets/css/32-page-type.css. Rien ne change pour les autres visiteurs.
 *
 * @param string $cle     La clé (texte, chapo…).
 * @param string $libelle Le nom du sélecteur, pour les lecteurs d'écran.
 * @param array  $dessins Les dessins : lettre => nom.
 */
function er_pt_essai( $cle, $libelle, $dessins ) {
	?>
<script>
(function () {
	var D = <?php echo wp_json_encode( $dessins ); ?>, P = <?php echo wp_json_encode( $cle ); ?>, K = 'er-essai-' + P, A = 'data-er-' + P, r = document.documentElement;
	function poser(c) { if (c && D[c]) { r.setAttribute(A, c); } else { r.removeAttribute(A); } }
	try {
		var q = new URLSearchParams(location.search).get(P);
		if (null !== q) { q = q.toLowerCase(); if (D[q]) { localStorage.setItem(K, q); } else { localStorage.removeItem(K); } }
		var c = localStorage.getItem(K);
		if (!c || !D[c]) { return; }
		poser(c);
		document.addEventListener('DOMContentLoaded', function () {
			var s = document.createElement('div'), h = '';
			s.setAttribute('role', 'group');
			s.setAttribute('data-er-essai', P);
			s.setAttribute('aria-label', <?php echo wp_json_encode( $libelle ); ?>);
			s.style.cssText = 'position:fixed;left:16px;bottom:16px;z-index:99999;display:flex;align-items:center;gap:2px;padding:6px;border-radius:999px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.08),0 6px 18px rgba(0,0,0,.14);font:500 12px/1 Montserrat,system-ui,sans-serif;color:#1C1C1C';
			Object.keys(D).forEach(function (k) {
				h += '<button type="button" data-dessin="' + k + '" style="height:30px;padding:0 12px;border:0;border-radius:999px;background:transparent;font:inherit;color:inherit;cursor:pointer">' + k.toUpperCase() + ' · ' + D[k] + '</button>';
			});
			h += '<button type="button" data-fermer aria-label="Refermer l’essai" style="width:30px;height:30px;border:0;border-radius:50%;background:transparent;font:inherit;font-size:16px;color:#6B6B66;cursor:pointer">×</button>';
			s.innerHTML = h;
			function marquer(k) {
				s.querySelectorAll('[data-dessin]').forEach(function (b) {
					var oui = b.getAttribute('data-dessin') === k;
					b.style.background = oui ? '#EEECE6' : 'transparent';
					b.style.fontWeight = oui ? '700' : '500';
					b.setAttribute('aria-pressed', oui ? 'true' : 'false');
				});
			}
			s.addEventListener('click', function (e) {
				var b = e.target.closest('button');
				if (!b) { return; }
				if (b.hasAttribute('data-fermer')) { localStorage.removeItem(K); poser(null); s.remove(); return; }
				var k = b.getAttribute('data-dessin');
				localStorage.setItem(K, k);
				poser(k);
				marquer(k);
			});
			marquer(c);
			// Plusieurs essais à la fois : les sélecteurs s'empilent.
			s.style.bottom = (16 + 48 * document.querySelectorAll('[data-er-essai]').length) + 'px';
			document.body.appendChild(s);
		});
	} catch (e) {}
})();
</script>
	<?php
}

// Le triptyque d'ouverture, en haut de la page : ses photos décodées avec le premier dessin et demandées en priorité
// (le clignotement à l'ouverture, 29 nov. 2026 ; inc/triptyques.php). Posé ici, avant que WordPress n'ajoute
// decoding="async" (wp_filter_content_tags, après le rendu des blocs), qui ne remplace pas un attribut déjà là.
add_filter(
	'render_block_core/group',
	function ( $html, $block ) {
		if ( ! preg_match( '/(^|\s)er-pt-triptyque(\s|$)/', (string) ( $block['attrs']['className'] ?? '' ) ) ) {
			return $html;
		}
		return preg_replace_callback(
			'/<img\b[^>]*>/',
			function ( $m ) {
				$img = preg_replace( '/\s(?:decoding|loading|fetchpriority)="[^"]*"/', '', $m[0] );
				return preg_replace( '/^<img\b/', '<img decoding="sync" fetchpriority="high"', $img );
			},
			$html
		);
	},
	10,
	2
);
