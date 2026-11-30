<?php
/**
 * La grille des livres (canevas « Librairie — la grille des livres », 24 novembre 2026) : une seule grille, trois
 * façons de la voir.
 *
 * - La table (la grille A, retenue le 30 novembre 2026) : chaque livre est une carte (le bloc er/carte-livre, que le
 *   thème place dans ses grilles), au dessin AE2 du système : la couverture entière au centre d'un cadre beige, la
 *   mention en surtitre (« Nouveauté » en pervenche foncée, « Rare » en gris), le titre, la ligne grise (l'auteur, quand
 *   on ne le sait pas déjà, et le prix, ou « épuisé pour l'instant »), puis la phrase du libraire (er_phrase,
 *   phrases.php). La carte garde aussi la traduction du titre, la langue, l'année, la maison et qui en parle, pour la
 *   liste et les autres grilles ; la feuille de style choisit (35-grille-livres.css, dans le thème).
 * - Le fil du libraire : sur la page d'un rayon, sans filtre ni tri, des cases en bleu pâle s'intercalent entre les
 *   livres, à la hauteur de leur rangée : une époque, le livre du moment (choisi dans la fiche du rayon), le même livre
 *   en deux langues, les livres d'YMCA-Press, un auteur. Tous viennent de ce que le site sait déjà des livres du rayon
 *   (er_facettes_etat()).
 * - Par époque : deux tris de plus, « L'époque dont parle le livre » et « L'époque d'écriture » ; la grille se range
 *   alors en chapitres, de l'Antiquité à aujourd'hui.
 * - La liste (A3) : une ligne par livre, la petite couverture, le titre et l'auteur, la phrase, le prix. Les boutons
 *   « Couvertures » et « Liste » à côté du tri ; par défaut la liste sur la page d'une maison et sur « Rare ». Le choix
 *   se garde dans le navigateur, et dans l'adresse (?vue=liste).
 *
 * Et en bas de la grille, « Voir 24 livres de plus » remplace les numéros de page (assets/js/rayonnage.js ; sans
 * JavaScript, la pagination reste).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* La carte d'un livre ----------------------------------------------------------------------------------------- */

/**
 * Une chaîne en cyrillique ?
 *
 * @param string $s La chaîne.
 */
function er_carte_cyrillique( $s ) {
	return (bool) preg_match( '/\p{Cyrillic}/u', (string) $s );
}

/**
 * Le titre d'un livre, tel que le site l'affiche (les tirets et les guillemets typographiques), en texte, sans
 * balises ni entités.
 *
 * @param WC_Product $produit Le livre.
 */
function er_carte_titre( $produit ) {
	return html_entity_decode( wp_strip_all_tags( get_the_title( $produit->get_id() ) ), ENT_QUOTES, 'UTF-8' );
}

/**
 * L'année d'une parution écrite à la main (« 1980 », « Paris, 1972 », « 2024-2025 ») : la première année plausible.
 *
 * @param string $texte La parution.
 */
function er_carte_annee( $texte ) {
	return preg_match( '/\b(1[4-9]\d\d|20[0-4]\d)\b/', (string) $texte, $m ) ? $m[1] : '';
}

/**
 * La langue d'un livre, dite courte pour la ligne de faits.
 *
 * @param string $slug Le slug du terme de langue.
 * @param string $nom  Son nom.
 */
function er_carte_langue( $slug, $nom ) {
	$courtes = array(
		'francais'                => __( 'En français', 'er-librairie' ),
		'russe'                   => __( 'En russe', 'er-librairie' ),
		'bilingue-russe-francais' => __( 'Bilingue', 'er-librairie' ),
		'anglais'                 => __( 'En anglais', 'er-librairie' ),
		'slavon'                  => __( 'En slavon', 'er-librairie' ),
		'ukrainien'               => __( 'En ukrainien', 'er-librairie' ),
		'italien'                 => __( 'En italien', 'er-librairie' ),
		'allemand'                => __( 'En allemand', 'er-librairie' ),
	);
	return $courtes[ $slug ] ?? $nom;
}

/**
 * L'autre écriture d'une personne : sous un nom en cyrillique, sa transcription ; sous un nom latin, son nom russe.
 * Prise dans ses « Autres graphies ».
 *
 * @param WP_Term $terme L'auteur.
 */
function er_carte_autre_ecriture( $terme ) {
	if ( ! function_exists( 'er_autres_graphies' ) ) {
		return '';
	}
	$cyr = er_carte_cyrillique( $terme->name );
	foreach ( er_autres_graphies( $terme->term_id ) as $g ) {
		if ( er_carte_cyrillique( $g ) !== $cyr ) {
			return $g;
		}
	}
	return '';
}

/**
 * Le nom de la maison d'un livre, et si c'est YMCA-Press.
 *
 * @param int $id Le livre.
 * @return array [ nom, ymca ]
 */
function er_carte_maison( $id ) {
	$ed  = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $id ) : array( 'termes' => array(), 'texte' => (string) get_post_meta( $id, 'er_editeur', true ) );
	$nom = $ed['termes'] ? html_entity_decode( $ed['termes'][0]->name, ENT_QUOTES, 'UTF-8' ) : trim( wp_strip_all_tags( html_entity_decode( (string) $ed['texte'], ENT_QUOTES, 'UTF-8' ) ) );
	if ( '' !== $nom && function_exists( 'er_notice_editeur' ) ) {
		$nom = er_notice_editeur( $nom );
	}
	$ymca = '' !== $nom && function_exists( 'er_editeur_cle' ) && er_editeur_cle( $nom ) === er_editeur_cle( 'YMCA-Press' );
	return array( $nom, $ymca );
}

/**
 * Qui en parle : la première revue de presse, sinon le premier prix (la méta er_presse).
 *
 * @param int $id Le livre.
 * @return array [ 'presse' => [nom, lien] ou null, 'prix' => [nom, date] ou null ]
 */
function er_carte_presse( $id ) {
	$presse = get_post_meta( $id, 'er_presse', true );
	$out    = array(
		'presse' => null,
		'prix'   => null,
	);
	foreach ( is_array( $presse ) ? $presse : array() as $p ) {
		$genre = $p['genre'] ?? 'presse';
		if ( 'prix' === $genre && ! $out['prix'] ) {
			$out['prix'] = array( (string) ( $p['nom'] ?? '' ), (string) ( $p['date'] ?? '' ) );
		} elseif ( 'prix' !== $genre && ! $out['presse'] ) {
			$out['presse'] = array( (string) ( $p['nom'] ?? '' ), (string) ( $p['lien'] ?? '' ) );
		}
	}
	return $out;
}

/**
 * La couverture d'un livre, entière : la photo, ou la couverture typographique du thème quand la photo manque ou est
 * trop petite.
 *
 * @param WC_Product $produit Le livre.
 * @param string     $tailles L'attribut sizes de l'image.
 */
function er_carte_couverture( $produit, $tailles = '(max-width: 600px) 46vw, 240px' ) {
	$titre = er_carte_titre( $produit );
	if ( function_exists( 'er_couverture_a_remplacer' ) && er_couverture_a_remplacer( $produit ) && function_exists( 'er_couverture_typo' ) ) {
		return er_couverture_typo( $produit );
	}
	$image = $produit->get_image_id();
	if ( ! $image ) {
		return function_exists( 'er_couverture_typo' ) ? er_couverture_typo( $produit ) : '';
	}
	return wp_get_attachment_image(
		$image,
		'woocommerce_single',
		false,
		array(
			'class'   => 'er-carte__image',
			'loading' => 'lazy',
			'sizes'   => $tailles,
			/* translators: %s: le titre du livre. */
			'alt'     => sprintf( __( 'Couverture : %s', 'er-librairie' ), $titre ),
		)
	);
}

/**
 * Le bouton d'achat : « Ajouter » (au panier, sans quitter la page), « Me prévenir » pour un livre épuisé.
 *
 * @param WC_Product $produit Le livre.
 * @param string     $texte   Le texte du bouton.
 */
function er_carte_bouton( $produit, $texte = '' ) {
	$titre = er_carte_titre( $produit );
	if ( $produit->is_type( 'simple' ) && $produit->is_purchasable() && $produit->is_in_stock() ) {
		// Sans script, le lien ajoute au panier en rechargeant la page ; avec, assets/js/rayonnage.js l'ajoute sur place
		// (wc-ajax=add_to_cart) et prévient le panier de l'en-tête.
		$ajax = class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '';
		return '<a href="' . esc_url( $produit->add_to_cart_url() ) . '" data-product_id="' . esc_attr( $produit->get_id() ) . '" data-ajax="' . esc_url( $ajax ) . '" data-ajoute="' . esc_attr__( 'Ajouté', 'er-librairie' ) . '" class="er-carte__ajouter" rel="nofollow" aria-label="'
			/* translators: %s: le titre du livre. */
			. esc_attr( sprintf( __( 'Ajouter au panier : %s', 'er-librairie' ), $titre ) ) . '">' . esc_html( $texte ? $texte : __( 'Ajouter', 'er-librairie' ) ) . '</a>';
	}
	// « Me prévenir » promettait une alerte que le site n'envoie pas (audit du 27 nov. 2026) : la fiche, simplement.
	return '<a class="er-carte__prevenir" href="' . esc_url( $produit->get_permalink() ) . '">' . esc_html__( 'Voir le livre', 'er-librairie' ) . '</a>';
}

/**
 * Les mentions d'un livre (Nouveauté, Rare, Occasion…), en surtitre au-dessus du titre (3 bis, retenu le 29 novembre
 * 2026). « Épuisé pour l'instant » n'en est pas une : il prend la place du prix, dans la ligne grise.
 *
 * @param WC_Product $produit Le livre.
 */
function er_carte_mentions( $produit ) {
	$html = '';
	foreach ( er_termes( $produit->get_id(), 'product_tag' ) as $t ) {
		$html .= '<span class="er-carte__mention er-carte__mention--' . esc_attr( $t->slug ) . '">' . esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) . '</span>';
	}
	return $html;
}

/**
 * « Rare » plutôt que « Très rare » (André, 29 novembre 2026) : le nom de la mention, partout où le site la montre
 * (la carte, les filtres, la tête de sa page, la recherche). L'adresse reste /tres-rare/, et le nom en base aussi,
 * jusqu'à ce qu'on le change dans l'administration, où ce filtre ne joue pas.
 *
 * @param WP_Term $terme La mention.
 */
function er_mention_nom( $terme ) {
	if ( ! is_admin() && $terme instanceof WP_Term && 'tres-rare' === $terme->slug ) {
		$terme->name = __( 'Rare', 'er-librairie' );
	}
	return $terme;
}
add_filter( 'get_product_tag', 'er_mention_nom' );

/**
 * Les termes d'un livre dans une taxonomie, lus dans le cache que la requête de la grille a déjà rempli
 * (get_the_terms) : wp_get_post_terms interroge la base à chaque appel, quatre fois par carte (audit du 27 nov. 2026).
 * Le même ordre (par nom).
 *
 * @param int    $id        Le livre.
 * @param string $taxonomie La taxonomie.
 * @return WP_Term[]
 */
function er_termes( $id, $taxonomie ) {
	$t = get_the_terms( $id, $taxonomie );
	return is_array( $t ) ? $t : array();
}

/**
 * La carte d'un livre, telle que les grilles la montrent (en couvertures comme en liste : la feuille de style choisit).
 *
 * @param WC_Product $produit Le livre.
 */
function er_carte_html( $produit ) {
	$id     = $produit->get_id();
	$lien   = esc_url( $produit->get_permalink() );
	$titre  = er_carte_titre( $produit );
	$glose  = trim( (string) $produit->get_meta( 'er_titre_fr' ) );
	$langue = '';
	$sa     = er_termes( $id, 'langue' );
	if ( $sa ) {
		$langue = er_carte_langue( $sa[0]->slug, html_entity_decode( $sa[0]->name, ENT_QUOTES, 'UTF-8' ) );
	}
	$auteurs = array();
	foreach ( array_slice( er_termes( $id, 'auteur' ), 0, 2 ) as $t ) {
		if ( ! $t instanceof WP_Term ) {
			continue;
		}
		$autre     = er_carte_cyrillique( $t->name ) ? er_carte_autre_ecriture( $t ) : '';
		$auteurs[] = '<a href="' . esc_url( get_term_link( $t ) ) . '"' . ( er_carte_cyrillique( $t->name ) ? ' lang="ru"' : '' ) . '>' . esc_html( $t->name ) . '</a>'
			. ( '' !== $autre ? '<span class="er-carte__translit"> · ' . esc_html( $autre ) . '</span>' : '' );
	}
	// Une revue ou un ouvrage collectif sans auteur : sa nature et qui l'a faite (oeuvres-collectives.php).
	if ( ! $auteurs && function_exists( 'er_collectif_en_tete' ) ) {
		$auteurs[] = er_collectif_en_tete( $id, false );
	}
	list( $maison, $ymca ) = er_carte_maison( $id );
	$annee                 = er_carte_annee( $produit->get_meta( 'er_annee' ) );
	$pages                 = (int) $produit->get_meta( 'er_pages' );
	$parle                 = er_carte_presse( $id );
	$presse                = '';
	if ( $parle['presse'] && '' !== $parle['presse'][0] ) {
		$nom    = esc_html( $parle['presse'][0] );
		$presse = '<p class="er-carte__presse">' . esc_html__( 'Ils en parlent :', 'er-librairie' ) . ' ' . ( '' !== $parle['presse'][1] ? '<a href="' . esc_url( $parle['presse'][1] ) . '" rel="noopener">' . $nom . '</a>' : $nom ) . '</p>';
	} elseif ( $parle['prix'] && '' !== $parle['prix'][0] ) {
		$presse = '<p class="er-carte__presse">' . esc_html( $parle['prix'][0] ) . '</p>';
	}
	// La ligne grise du dessin AE2 : l'auteur, sauf sur sa propre page, puis le prix, ou « épuisé pour l'instant ».
	$noms = array();
	foreach ( array_slice( er_termes( $id, 'auteur' ), 0, 2 ) as $t ) {
		if ( $t instanceof WP_Term && ! ( is_tax( 'auteur' ) && get_queried_object_id() === $t->term_id ) ) {
			$noms[] = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
		}
	}
	if ( ! er_termes( $id, 'auteur' ) && function_exists( 'er_collectif_en_tete' ) ) {
		$noms[] = trim( wp_strip_all_tags( er_collectif_en_tete( $id, false ) ) );
	}
	$noms   = array_filter( $noms );
	$valeur = $produit->is_in_stock()
		? trim( html_entity_decode( wp_strip_all_tags( wc_price( wc_get_price_to_display( $produit ) ) ), ENT_QUOTES, 'UTF-8' ) )
		: __( 'épuisé pour l’instant', 'er-librairie' );
	// Le point entre l'auteur et le prix vient de la feuille de style : la liste range l'un et l'autre dans leur colonne.
	$ligne  = '<p class="er-carte__ligne">' . ( $noms ? '<span class="er-carte__qui">' . esc_html( implode( ', ', $noms ) ) . '</span>' : '' ) . '<span class="er-carte__combien">' . esc_html( $valeur ) . '</span></p>';
	$phrase = function_exists( 'er_reco_phrase' ) ? er_reco_phrase( $id ) : '';

	$faits  = '<span class="er-carte__langue">' . esc_html( $langue ) . '</span>';
	$faits .= '<span class="er-carte__annee">' . esc_html( $annee ) . '</span>';
	$faits .= '<span class="er-carte__maison' . ( $ymca ? ' er-carte__maison--ymca' : '' ) . '">' . esc_html( $maison ) . '</span>';
	/* translators: %s: le nombre de pages. */
	$faits .= '<span class="er-carte__pages">' . ( $pages ? esc_html( sprintf( __( '%s p.', 'er-librairie' ), number_format_i18n( $pages ) ) ) : '' ) . '</span>';

	return '<article class="er-carte">'
		. '<a class="er-carte__couv" href="' . $lien . '" tabindex="-1" aria-hidden="true">' . er_carte_couverture( $produit ) . '</a>'
		. '<div class="er-carte__corps">'
		. '<div class="er-carte__tete">'
		. '<div class="er-carte__mentions">' . er_carte_mentions( $produit ) . '</div>'
		. '<h3 class="er-carte__titre"><a href="' . $lien . '"' . ( er_carte_cyrillique( $titre ) ? ' lang="ru"' : '' ) . '>' . esc_html( $titre ) . '</a></h3>'
		. ( '' !== $glose ? '<p class="er-carte__glose">« ' . esc_html( trim( $glose, ' «»"' ) ) . ' »</p>' : '' )
		. '</div>'
		. '<p class="er-carte__auteur">' . implode( ', ', $auteurs ) . '</p>'
		. $ligne
		. '<p class="er-carte__faits">' . $faits . '</p>'
		. $presse
		. ( '' !== $phrase ? '<p class="er-carte__phrase">' . esc_html( $phrase ) . '</p>' : '' )
		. '</div>'
		. '<div class="er-carte__achat"><span class="er-carte__prix">' . $produit->get_price_html() . '</span>' . er_carte_bouton( $produit ) . '</div>'
		. '<a class="er-carte__fleche" href="' . $lien . '" tabindex="-1" aria-hidden="true">→</a>'
		. '</article>';
}

add_action(
	'init',
	function () {
		register_block_type(
			'er/carte-livre',
			array(
				'api_version'     => 3,
				'title'           => __( 'La carte d’un livre', 'er-librairie' ),
				'category'        => 'woocommerce',
				'uses_context'    => array( 'postId', 'postType', 'queryId' ),
				'render_callback' => function ( $attrs, $contenu, $bloc ) {
					$id      = isset( $bloc->context['postId'] ) ? (int) $bloc->context['postId'] : get_the_ID();
					$produit = $id && function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
					return $produit ? er_carte_html( $produit ) : '';
				},
			)
		);
	}
);

/* Couvertures ou liste ---------------------------------------------------------------------------------------- */

/**
 * La vue de la grille : celle de l'adresse (?vue=), sinon la liste sur la page d'une maison et sur « Rare », les
 * couvertures ailleurs. Le choix gardé dans le navigateur s'applique ensuite, par le script.
 */
function er_rayonnage_vue() {
	$vue = isset( $_GET['vue'] ) ? sanitize_key( wp_unslash( $_GET['vue'] ) ) : ''; // phpcs:ignore WordPress.Security
	if ( in_array( $vue, array( 'liste', 'couvertures' ), true ) ) {
		return $vue;
	}
	return ( is_tax( 'er_editeur' ) || is_tax( 'product_tag', 'tres-rare' ) ) ? 'liste' : 'couvertures';
}

/**
 * Les boutons « Couvertures » et « Liste ».
 */
function er_rayonnage_bascule() {
	$vue  = er_rayonnage_vue();
	$html = '<div class="er-vue" role="group" aria-label="' . esc_attr__( 'Affichage des livres', 'er-librairie' ) . '">';
	foreach ( array(
		'couvertures' => __( 'Couvertures', 'er-librairie' ),
		'liste'       => __( 'Liste', 'er-librairie' ),
	) as $cle => $libelle ) {
		$html .= '<a class="er-vue__choix" data-vue="' . esc_attr( $cle ) . '" href="' . esc_url( remove_query_arg( 'paged', add_query_arg( 'vue', $cle ) ) ) . '" aria-pressed="' . ( $cle === $vue ? 'true' : 'false' ) . '">' . esc_html( $libelle ) . '</a>';
	}
	return $html . '</div>';
}

/**
 * La ligne des intitulés de la liste, en tête de la grille (cachée en couvertures).
 */
function er_rayonnage_tete_liste() {
	$cols = array(
		'titre'  => __( 'Titre', 'er-librairie' ),
		'auteur' => __( 'Auteur', 'er-librairie' ),
		'maison' => __( 'Maison', 'er-librairie' ),
		'annee'  => __( 'Année', 'er-librairie' ),
		'pages'  => __( 'Pages', 'er-librairie' ),
		'langue' => __( 'Langue', 'er-librairie' ),
		'prix'   => __( 'Prix', 'er-librairie' ),
	);
	$html = '<li class="er-liste-tete" aria-hidden="true"><span class="er-liste-tete__couv"></span>';
	foreach ( $cols as $cle => $libelle ) {
		$html .= '<span class="er-liste-tete__' . esc_attr( $cle ) . '">' . esc_html( $libelle ) . '</span>';
	}
	return $html . '<span class="er-liste-tete__achat"></span></li>';
}

/* Les tris par époque ------------------------------------------------------------------------------------------ */

/**
 * Le tri demandé, s'il range par époque : 'epoque' (dont parle le livre) ou 'ecrit' (d'écriture), sinon ''.
 */
function er_rayonnage_tri_epoque() {
	$tri = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security
	return 'epoque' === $tri ? 'epoque' : ( 'ecriture' === $tri ? 'ecrit' : '' );
}

/**
 * Le rang de chaque époque, dans l'ordre du temps : slug → rang.
 */
function er_rayonnage_rangs() {
	$rangs = array();
	foreach ( array_values( er_epoques() ) as $i => $e ) {
		$rangs[ $e[0] ] = $i;
	}
	return $rangs;
}

/**
 * L'époque qui range un livre : la plus ancienne des siennes (pour la facette 'epoque' ou 'ecrit'), sinon ''.
 *
 * @param array  $livre Les facettes du livre (er_facettes_etat()['livres'][ id ]).
 * @param string $cle   'epoque' ou 'ecrit'.
 * @param array  $rangs er_rayonnage_rangs().
 */
function er_rayonnage_epoque_du_livre( $livre, $cle, $rangs ) {
	$meilleure = '';
	foreach ( (array) ( $livre[ $cle ] ?? array() ) as $slug ) {
		if ( isset( $rangs[ $slug ] ) && ( '' === $meilleure || $rangs[ $slug ] < $rangs[ $meilleure ] ) ) {
			$meilleure = $slug;
		}
	}
	return $meilleure;
}

/**
 * Range des livres dans l'ordre du temps, par la plus ancienne de leurs époques ; à époque égale, l'ordre donné ; les
 * livres sans époque à la fin.
 *
 * @param int[]  $ids    Les livres, dans leur ordre.
 * @param array  $livres id → facettes.
 * @param string $cle    'epoque' ou 'ecrit'.
 * @return int[]
 */
function er_rayonnage_ordonner( $ids, $livres, $cle ) {
	$rangs = er_rayonnage_rangs();
	$cles  = array();
	foreach ( array_values( $ids ) as $i => $id ) {
		$e           = er_rayonnage_epoque_du_livre( $livres[ $id ] ?? array(), $cle, $rangs );
		$cles[ $id ] = array( '' === $e ? 999 : $rangs[ $e ], $i );
	}
	$ids = array_values( $ids );
	usort( $ids, fn( $a, $b ) => $cles[ $a ] <=> $cles[ $b ] );
	return $ids;
}

add_filter(
	'woocommerce_catalog_orderby',
	function ( $tris ) {
		if ( function_exists( 'er_facettes_page' ) && er_facettes_page() && taxonomy_exists( 'er_periode' ) ) {
			$tris['epoque']   = __( 'L’époque dont parle le livre', 'er-librairie' );
			$tris['ecriture'] = __( 'L’époque d’écriture', 'er-librairie' );
		}
		return $tris;
	}
);

add_filter(
	'woocommerce_get_catalog_ordering_args',
	function ( $args, $tri = '' ) {
		if ( in_array( $tri, array( 'epoque', 'ecriture' ), true ) ) {
			return array(
				'orderby'  => 'post__in',
				'order'    => 'ASC',
				'meta_key' => '', // phpcs:ignore WordPress.DB.SlowDBQuery
			);
		}
		return $args;
	},
	10,
	2
);

// Après le filtre (30) : la liste des livres retenus, rangée dans l'ordre du temps.
add_action(
	'pre_get_posts',
	function ( $q ) {
		$cle = er_rayonnage_tri_epoque();
		if ( '' === $cle || ! $q->is_main_query() || $q->get( 'er_facettes_base' ) || ! function_exists( 'er_facettes_page' ) || ! er_facettes_page( $q ) ) {
			return;
		}
		$etat = er_facettes_etat( $q );
		if ( ! $etat ) {
			return;
		}
		$deja = array_values( array_filter( array_map( 'intval', (array) $q->get( 'post__in' ) ) ) );
		$ids  = $deja ? array_values( array_intersect( $deja, $etat['resultats'] ) ) : $etat['resultats'];
		$ids  = er_rayonnage_ordonner( $ids, $etat['livres'], $cle );
		$q->set( 'post__in', $ids ? $ids : array( 0 ) );
		$q->set( 'orderby', 'post__in' );
		$q->set( 'order', 'ASC' );
	},
	31
);

/* Insérer dans la grille ---------------------------------------------------------------------------------------- */

/**
 * Coupe la liste rendue d'une grille en morceaux : l'ouverture, puis un morceau par <li>.
 *
 * @param string $html La grille.
 * @return string[]
 */
function er_rayonnage_morceaux( $html ) {
	return preg_split( '/(?=<li\b)/', $html );
}

/**
 * Insère des modules dans une grille, après un nombre donné de livres.
 *
 * @param string $html    La grille (un <ul> de <li>).
 * @param array  $modules nombre de livres avant → HTML d'un <li>.
 */
function er_rayonnage_inserer( $html, $modules ) {
	$morceaux = er_rayonnage_morceaux( $html );
	if ( count( $morceaux ) < 2 ) {
		return $html;
	}
	$n   = count( $morceaux ) - 1;
	$out = $morceaux[0] . ( $modules[0] ?? '' );
	for ( $i = 1; $i <= $n; $i++ ) {
		$out .= $morceaux[ $i ];
		if ( $i < $n && isset( $modules[ $i ] ) ) {
			$out .= $modules[ $i ];
		}
	}
	return $out;
}

/**
 * Insère avant chaque livre ce que demande le rappel (le titre d'un chapitre), d'après l'identifiant du livre.
 *
 * @param string   $html  La grille.
 * @param callable $avant id → HTML à insérer avant, ou ''.
 */
function er_rayonnage_inserer_avant( $html, $avant ) {
	$morceaux = er_rayonnage_morceaux( $html );
	$out      = array_shift( $morceaux );
	foreach ( $morceaux as $m ) {
		if ( preg_match( '/^<li\b[^>]*\bpost-(\d+)\b/', $m, $p ) ) {
			$out .= $avant( (int) $p[1] );
		}
		$out .= $m;
	}
	return $out;
}

/* Le fil du libraire ------------------------------------------------------------------------------------------- */

/**
 * Le fil passe-t-il sur cette page ? Sur la page d'un rayon, à sa première page, sans filtre, sans tri ni recherche,
 * en couvertures.
 */
function er_rayonnage_fil_actif() {
	if ( ! is_tax( 'product_cat' ) || is_paged() || is_search() || ! function_exists( 'er_facettes_selection' ) ) {
		return false;
	}
	if ( er_facettes_actives( er_facettes_selection( $_GET ) ) ) { // phpcs:ignore WordPress.Security
		return false;
	}
	$tri = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security
	return '' === $tri && 'couvertures' === er_rayonnage_vue();
}

/**
 * La clé d'une œuvre d'après un titre, pour reconnaître le même livre dans deux langues : la traduction d'un titre
 * russe (« La Roue rouge. Avril 1917 ») et le titre d'une édition française (« La Roue rouge, chapitres choisis »)
 * donnent la même clé, « laroue rouge » sans espaces ni accents.
 *
 * @param string $titre Le titre.
 */
function er_rayonnage_cle_oeuvre( $titre ) {
	$t = html_entity_decode( (string) $titre, ENT_QUOTES, 'UTF-8' );
	$t = trim( preg_replace( '/[«»"“”]/u', '', $t ) );
	$t = preg_split( '/\s*[.,:;(\/—–]\s*|\s-\s/u', $t )[0];
	$t = mb_strtolower( remove_accents( $t ), 'UTF-8' );
	$t = preg_replace( '/[^\p{L}\p{N}]+/u', '', $t );
	return mb_strlen( $t ) >= 4 ? $t : '';
}

/**
 * Le même livre dans deux langues, parmi des livres : une édition russe, dont la traduction du titre (er_titre_fr)
 * a la clé du titre d'une édition française, d'un même auteur.
 *
 * @param array    $livres id → facettes (au moins 'langue' et 'auteur').
 * @param callable $titre  id → titre.
 * @param callable $glose  id → traduction du titre.
 * @return array [ id français, id russe ] ou array()
 */
function er_rayonnage_paire( $livres, $titre, $glose ) {
	$russes = array();
	foreach ( $livres as $id => $l ) {
		if ( in_array( 'russe', (array) ( $l['langue'] ?? array() ), true ) ) {
			$cle = er_rayonnage_cle_oeuvre( $glose( $id ) );
			if ( '' !== $cle ) {
				$russes[ $cle ][] = $id;
			}
		}
	}
	if ( ! $russes ) {
		return array();
	}
	foreach ( $livres as $id => $l ) {
		if ( ! in_array( 'francais', (array) ( $l['langue'] ?? array() ), true ) ) {
			continue;
		}
		$cle = er_rayonnage_cle_oeuvre( $titre( $id ) );
		foreach ( $russes[ $cle ] ?? array() as $ru ) {
			if ( array_intersect( (array) ( $l['auteur'] ?? array() ), (array) ( $livres[ $ru ]['auteur'] ?? array() ) ) ) {
				return array( $id, $ru );
			}
		}
	}
	return array();
}

/**
 * L'édition d'un livre dans l'autre langue (russe pour un livre français, et l'inverse), parmi tous les livres du site.
 *
 * @param int $id Le livre.
 */
function er_rayonnage_autre_langue( $id ) {
	$auteurs = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'ids' ) );
	if ( ! $auteurs || is_wp_error( $auteurs ) ) {
		return 0;
	}
	// Les livres eux-mêmes (pas seulement leurs identifiants) : la requête remplit alors le cache de leurs termes et
	// de leurs métas, que la boucle lit sans autre requête.
	$autres = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 80,
			'lang'           => '',
			'post__not_in'   => array( $id ),
			'tax_query'      => array( array( 'taxonomy' => 'auteur', 'terms' => $auteurs ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$livres = array();
	foreach ( array_merge( array( $id ), wp_list_pluck( $autres, 'ID' ) ) as $i ) {
		$livres[ $i ] = array(
			'langue' => wp_list_pluck( er_termes( $i, 'langue' ), 'slug' ),
			'auteur' => wp_list_pluck( er_termes( $i, 'auteur' ), 'slug' ),
		);
	}
	$paire = er_rayonnage_paire(
		$livres,
		fn( $i ) => get_the_title( $i ),
		fn( $i ) => (string) get_post_meta( $i, 'er_titre_fr', true )
	);
	if ( $paire && in_array( $id, $paire, true ) ) {
		return $paire[0] === $id ? $paire[1] : $paire[0];
	}
	return 0;
}

/**
 * Le livre du moment d'un rayon, sur deux cases : à gauche le livre comme les autres (le cadre, le titre, la ligne
 * grise) ; à droite, en bleu pâle sur toute la hauteur de la rangée, le mot du libraire (la fiche du rayon), sinon la
 * phrase du livre.
 *
 * @param WP_Term $rayon Le rayon.
 */
function er_rayonnage_module_moment( $rayon ) {
	$id  = (int) get_term_meta( $rayon->term_id, 'er_livre_du_moment', true );
	$mot = (string) get_term_meta( $rayon->term_id, 'er_mot_du_libraire', true );
	if ( ! $id && $rayon->parent ) {
		$id  = (int) get_term_meta( $rayon->parent, 'er_livre_du_moment', true );
		$mot = (string) get_term_meta( $rayon->parent, 'er_mot_du_libraire', true );
	}
	$p = $id ? wc_get_product( $id ) : null;
	if ( ! $p || 'publish' !== $p->get_status() ) {
		return '';
	}
	$lien  = esc_url( $p->get_permalink() );
	$titre = er_carte_titre( $p );
	$texte = trim( $mot );
	if ( '' === $texte && function_exists( 'er_reco_phrase' ) ) {
		$texte = er_reco_phrase( $id );
	}
	$noms   = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
	$noms   = is_array( $noms ) ? array_slice( $noms, 0, 2 ) : array();
	$valeur = $p->is_in_stock()
		? trim( html_entity_decode( wp_strip_all_tags( wc_price( wc_get_price_to_display( $p ) ) ), ENT_QUOTES, 'UTF-8' ) )
		: __( 'épuisé pour l’instant', 'er-librairie' );
	// Une seule case bleu pâle sur deux colonnes : en haut ce que c'est, à gauche le livre posé sur le bleu, à droite
	// sa phrase (30 nov. 2026 : le livre dans son cadre beige, à côté de la case, se lisait comme un livre de plus).
	return '<li class="er-module er-module--large er-moment">'
		. '<p class="er-module__haut">' . esc_html__( 'Le livre du moment', 'er-librairie' ) . '</p>'
		. '<div class="er-moment__livre">'
		. '<a class="er-carte__couv" href="' . $lien . '" tabindex="-1" aria-hidden="true">' . er_carte_couverture( $p, '240px' ) . '</a>'
		. '<h3 class="er-carte__titre"><a href="' . $lien . '"' . ( er_carte_cyrillique( $titre ) ? ' lang="ru"' : '' ) . '>' . esc_html( $titre ) . '</a></h3>'
		. '<p class="er-carte__ligne">' . ( $noms ? '<span class="er-carte__qui">' . esc_html( implode( ', ', $noms ) ) . '</span>' : '' ) . '<span class="er-carte__combien">' . esc_html( $valeur ) . '</span></p>'
		. '</div>'
		. '<div class="er-moment__texte">'
		. ( '' !== $texte ? '<p class="er-module__grand">' . esc_html( $texte ) . '</p>' : '' )
		. '<a class="er-module__lien" href="' . $lien . '">' . esc_html__( 'Voir le livre', 'er-librairie' ) . '&nbsp;→</a>'
		. '</div>'
		. '</li>';
}

/**
 * Le choix de la semaine parmi des candidats : le même toute la semaine, un autre la suivante.
 *
 * @param array $candidats Les candidats.
 */
function er_rayonnage_de_la_semaine( $candidats ) {
	$candidats = array_values( $candidats );
	return $candidats ? $candidats[ ( (int) gmdate( 'W' ) + (int) gmdate( 'o' ) ) % count( $candidats ) ] : null;
}

/**
 * Une époque que le rayon raconte : ses années en haut, son nom, sa description (la fiche de l'époque), le lien vers
 * ses livres du rayon.
 *
 * @param array $etat er_facettes_etat().
 */
function er_rayonnage_module_epoque( $etat ) {
	$compte = array();
	foreach ( $etat['livres'] as $l ) {
		foreach ( (array) ( $l['epoque'] ?? array() ) as $slug ) {
			$compte[ $slug ] = ( $compte[ $slug ] ?? 0 ) + 1;
		}
	}
	$epoques = array_values( er_epoques() );
	$cand    = array_values( array_filter( $epoques, fn( $e ) => ( $compte[ $e[0] ] ?? 0 ) >= 8 ) );
	$e       = er_rayonnage_de_la_semaine( $cand );
	if ( ! $e ) {
		return '';
	}
	list( $slug, $nom, $annees ) = $e;
	$sel           = er_facettes_selection( array() );
	$sel['epoque'] = array( $slug );
	$terme         = get_term_by( 'slug', $slug, 'er_periode' );
	$desc          = $terme ? trim( wp_strip_all_tags( $terme->description ) ) : '';
	if ( mb_strlen( $desc ) < 24 || false !== strpos( $desc, $annees ) ) {
		$desc = ''; // Une description qui ne redit que les années.
	}
	return '<li class="er-module er-module--epoque">'
		. '<p class="er-module__haut">' . esc_html( $annees ) . '</p>'
		. '<h2 class="er-module__titre">' . esc_html( $nom ) . '</h2>'
		. ( '' !== $desc ? '<p class="er-module__texte">' . esc_html( wp_trim_words( $desc, 22 ) ) . '</p>' : '' )
		. '<a class="er-module__lien" href="' . esc_url( er_facettes_url( $sel ) ) . '">' . esc_html__( 'Les livres de l’époque', 'er-librairie' ) . '&nbsp;→</a>'
		. '</li>';
}

/**
 * Les livres d'YMCA-Press dans le rayon : quatre petites couvertures, sur deux cases.
 *
 * @param array $etat er_facettes_etat().
 */
function er_rayonnage_module_ymca( $etat ) {
	$terme = get_term_by( 'name', 'YMCA-Press', 'er_editeur' );
	if ( ! $terme ) {
		return '';
	}
	$en_stock = array();
	foreach ( $etat['livres'] as $id => $l ) {
		if ( in_array( $terme->slug, (array) ( $l['maison'] ?? array() ), true ) && in_array( 'stock', (array) ( $l['dispo'] ?? array() ), true ) ) {
			$en_stock[] = $id;
		}
	}
	if ( count( $en_stock ) < 4 ) {
		return '';
	}
	$items = '';
	foreach ( array_slice( $en_stock, 0, 4 ) as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p ) {
			continue;
		}
		$titre  = er_carte_titre( $p );
		$items .= '<a class="er-ymca__livre" href="' . esc_url( $p->get_permalink() ) . '">'
			. '<span class="er-ymca__couv">' . er_carte_couverture( $p, '120px' ) . '</span>'
			. '<span class="er-ymca__titre"' . ( er_carte_cyrillique( $titre ) ? ' lang="ru"' : '' ) . '>' . esc_html( $titre ) . '</span></a>';
	}
	$sel           = er_facettes_selection( array() );
	$sel['maison'] = array( $terme->slug );
	return '<li class="er-module er-module--large er-ymca">'
		. '<p class="er-module__haut">' . esc_html__( 'Aux éditions YMCA-Press', 'er-librairie' ) . '</p>'
		. '<div class="er-ymca__livres">' . $items . '</div>'
		. '<a class="er-module__lien" href="' . esc_url( er_facettes_url( $sel ) ) . '">' . esc_html__( 'Les livres de la maison', 'er-librairie' ) . '&nbsp;→</a>'
		. '</li>';
}

/**
 * Le même livre en deux langues, quand le rayon a les deux éditions : « Bilingue », les deux couvertures, le titre.
 *
 * @param array $etat er_facettes_etat().
 */
function er_rayonnage_module_langues( $etat ) {
	// Les titres et les métas des livres du rayon en deux requêtes, pas une ou deux par livre (audit du 27 nov. 2026).
	if ( function_exists( '_prime_post_caches' ) && ! empty( $etat['livres'] ) ) {
		_prime_post_caches( array_map( 'intval', array_keys( $etat['livres'] ) ), false, true );
	}
	$paire = er_rayonnage_paire(
		$etat['livres'],
		fn( $i ) => get_the_title( $i ),
		fn( $i ) => (string) get_post_meta( $i, 'er_titre_fr', true )
	);
	if ( ! $paire ) {
		return '';
	}
	$fr = wc_get_product( $paire[0] );
	$ru = wc_get_product( $paire[1] );
	if ( ! $fr || ! $ru ) {
		return '';
	}
	$cotes = '';
	foreach ( array(
		array( $ru, __( 'en russe', 'er-librairie' ) ),
		array( $fr, __( 'en français', 'er-librairie' ) ),
	) as list( $p, $langue ) ) {
		$cotes .= '<a class="er-deux-langues__cote" href="' . esc_url( $p->get_permalink() ) . '">'
			. '<span class="er-deux-langues__couv">' . er_carte_couverture( $p, '80px' ) . '</span>'
			. '<span class="er-deux-langues__langue">' . esc_html( $langue ) . '</span></a>';
	}
	return '<li class="er-module er-deux-langues">'
		. '<p class="er-module__haut">' . esc_html__( 'Bilingue', 'er-librairie' ) . '</p>'
		. '<div class="er-deux-langues__paire">' . $cotes . '</div>'
		. '<p class="er-module__titre er-module__titre--livre"><a href="' . esc_url( $fr->get_permalink() ) . '">' . esc_html( er_carte_titre( $fr ) ) . '</a></p>'
		. '</li>';
}

/**
 * Un auteur du rayon, de ceux qui y ont le plus de livres : son portrait, son nom, ses dates, la première phrase de sa
 * présentation, le lien vers ses livres.
 *
 * @param array $etat er_facettes_etat().
 */
function er_rayonnage_module_auteur( $etat ) {
	$compte = array();
	foreach ( $etat['livres'] as $l ) {
		foreach ( (array) ( $l['auteur'] ?? array() ) as $slug ) {
			$compte[ $slug ] = ( $compte[ $slug ] ?? 0 ) + 1;
		}
	}
	arsort( $compte );
	$cand  = array_slice( array_keys( array_filter( $compte, fn( $n ) => $n >= 4 ) ), 0, 8 );
	$slug  = er_rayonnage_de_la_semaine( $cand );
	$terme = $slug ? get_term_by( 'slug', $slug, 'auteur' ) : null;
	if ( ! $terme ) {
		return '';
	}
	$lien     = get_term_link( $terme );
	$lien     = is_wp_error( $lien ) ? '' : $lien;
	$portrait = (int) get_term_meta( $terme->term_id, 'er_portrait', true );
	$dates    = array_filter( array( (string) get_term_meta( $terme->term_id, 'er_naissance', true ), (string) get_term_meta( $terme->term_id, 'er_deces', true ) ) );
	return '<li class="er-module er-module--auteur">'
		. '<p class="er-module__haut">' . esc_html__( 'Un auteur', 'er-librairie' ) . '</p>'
		. ( $portrait ? '<span class="er-module__portrait">' . wp_get_attachment_image( $portrait, 'thumbnail', false, array( 'alt' => '' ) ) . '</span>' : '' )
		. '<h2 class="er-module__titre"><a href="' . esc_url( $lien ) . '"' . ( er_carte_cyrillique( $terme->name ) ? ' lang="ru"' : '' ) . '>' . esc_html( $terme->name ) . '</a></h2>'
		. ( $dates ? '<p class="er-module__dates">' . esc_html( implode( ' – ', $dates ) ) . '</p>' : '' )
		. ( '' !== er_rayonnage_presentation( $terme ) ? '<p class="er-module__texte">' . esc_html( er_rayonnage_presentation( $terme ) ) . '</p>' : '' )
		. '<a class="er-module__lien" href="' . esc_url( $lien ) . '">' . esc_html__( 'Ses livres à la librairie', 'er-librairie' ) . '&nbsp;→</a>'
		. '</li>';
}

/**
 * La présentation d'une personne en une phrase : la première de sa description, sinon de sa biographie, coupée à
 * trente mots.
 *
 * @param WP_Term $terme La personne.
 */
function er_rayonnage_presentation( $terme ) {
	$texte = trim( (string) $terme->description );
	if ( '' === $texte ) {
		$texte = trim( (string) get_term_meta( $terme->term_id, 'er_biographie', true ) );
	}
	$texte = trim( wp_strip_all_tags( html_entity_decode( $texte, ENT_QUOTES, 'UTF-8' ) ) );
	if ( '' === $texte ) {
		return '';
	}
	$phrase = preg_split( '/(?<=[.!?…])\s+(?=\p{Lu})/u', $texte )[0];
	return wp_trim_words( $phrase, 30 );
}

/**
 * Les cases du fil, à leur place dans une grille de quatre livres par rangée : nombre de livres avant → cases. Une
 * rangée n'en reçoit qu'une (le livre du moment en prend deux) ; s'il en manque une, la grille resserre les livres
 * (grid-auto-flow: dense).
 */
function er_rayonnage_modules() {
	$etat  = er_facettes_etat();
	$rayon = get_queried_object();
	if ( ! $etat || ! $rayon instanceof WP_Term ) {
		return array();
	}
	$modules = array(
		3 => er_rayonnage_module_epoque( $etat ) . er_rayonnage_module_moment( $rayon ),
		6 => er_rayonnage_module_langues( $etat ),
		8 => er_rayonnage_module_ymca( $etat ),
		9 => er_rayonnage_module_auteur( $etat ),
	);
	return array_filter( $modules );
}

/**
 * Le titre d'un chapitre, quand la grille est rangée par époque.
 *
 * @param string $slug   L'époque.
 * @param int    $nombre Ses livres dans la liste.
 */
function er_rayonnage_chapitre( $slug, $nombre ) {
	$e = null;
	foreach ( er_epoques() as $x ) {
		if ( $x[0] === $slug ) {
			$e = $x;
		}
	}
	/* translators: %s: le nombre de livres. */
	$compte = esc_html( sprintf( _n( '%s livre', '%s livres', $nombre, 'er-librairie' ), number_format_i18n( $nombre ) ) );
	if ( ! $e ) {
		return '<li class="er-chapitre" data-epoque="sans"><h2 class="er-chapitre__nom">' . esc_html__( 'Sans époque', 'er-librairie' ) . '</h2><p class="er-chapitre__compte">' . $compte . '</p></li>';
	}
	return '<li class="er-chapitre" id="epoque-' . esc_attr( $slug ) . '" data-epoque="' . esc_attr( $slug ) . '">'
		. '<p class="er-chapitre__annees">' . esc_html( $e[2] ) . '</p>'
		. '<h2 class="er-chapitre__nom">' . esc_html( $e[1] ) . '</h2>'
		. '<p class="er-chapitre__compte">' . $compte . '</p></li>';
}

// La grille des pages de la librairie : la vue, la ligne des intitulés, les modules du fil, les chapitres.
add_filter(
	'render_block_woocommerce/product-template',
	function ( $html, $bloc, $instance = null ) {
		if ( ! function_exists( 'er_facettes_page' ) || ! er_facettes_page() || false === strpos( $html, 'er-livres' ) ) {
			return $html;
		}
		$query = $instance && isset( $instance->context['query'] ) ? $instance->context['query'] : array();
		if ( empty( $query['inherit'] ) ) {
			return $html;
		}
		$vue  = er_rayonnage_vue();
		$html = preg_replace( '/(<ul\b[^>]*class=")/', '$1er-livres--' . $vue . ' ', $html, 1 );
		$cle  = er_rayonnage_tri_epoque();
		if ( '' !== $cle ) {
			$etat  = er_facettes_etat();
			$rangs = er_rayonnage_rangs();
			$ids   = array_map( 'intval', (array) $GLOBALS['wp_query']->get( 'post__in' ) );
			$par   = array();
			foreach ( $ids as $id ) {
				$e         = $etat ? er_rayonnage_epoque_du_livre( $etat['livres'][ $id ] ?? array(), $cle, $rangs ) : '';
				$par[ $e ] = ( $par[ $e ] ?? 0 ) + 1;
			}
			$courante = null;
			$html     = er_rayonnage_inserer_avant(
				$html,
				function ( $id ) use ( $etat, $cle, $rangs, $par, &$courante ) {
					$e = $etat ? er_rayonnage_epoque_du_livre( $etat['livres'][ $id ] ?? array(), $cle, $rangs ) : '';
					if ( $e === $courante ) {
						return '';
					}
					$courante = $e;
					return er_rayonnage_chapitre( $e, $par[ $e ] ?? 0 );
				}
			);
		} elseif ( er_rayonnage_fil_actif() ) {
			$html = er_rayonnage_inserer( $html, er_rayonnage_modules() );
		}
		return er_rayonnage_inserer( $html, array( 0 => er_rayonnage_tete_liste() ) );
	},
	10,
	3
);

// À côté du tri : « Couvertures » et « Liste ».
add_filter(
	'render_block_woocommerce/catalog-sorting',
	function ( $html ) {
		return function_exists( 'er_facettes_page' ) && er_facettes_page() ? $html . er_rayonnage_bascule() : $html;
	}
);

// Sous la grille : « Voir 24 livres de plus » (le script la montre et cache les numéros de page).
add_filter(
	'render_block_core/query-pagination',
	function ( $html ) {
		if ( ! function_exists( 'er_facettes_page' ) || ! er_facettes_page() || false === strpos( $html, 'query-pagination-next' ) ) {
			return $html;
		}
		$q     = $GLOBALS['wp_query'];
		$total = (int) $q->found_posts;
		$par   = max( 1, (int) $q->get( 'posts_per_page' ) );
		$vus   = min( $total, max( 1, (int) $q->get( 'paged' ) ) * $par );
		$reste = min( $par, $total - $vus );
		if ( $reste <= 0 ) {
			return $html;
		}
		// Le dessin de la planche A1 : une rangée entre deux filets, le libellé à gauche, la flèche à droite.
		return $html . '<div class="er-suite">'
			/* translators: %s: le nombre de livres. */
			. '<button type="button" class="er-suite__plus"><span>' . esc_html( sprintf( _n( 'Voir %s livre de plus', 'Voir %s livres de plus', $reste, 'er-librairie' ), number_format_i18n( $reste ) ) ) . '</span><span class="er-suite__fleche" aria-hidden="true">↓</span></button>'
			. '</div>';
	}
);

/* La fiche d'un rayon : le livre du moment -------------------------------------------------------------------- */

add_action(
	'product_cat_edit_form_fields',
	function ( $terme ) {
		$id  = (int) get_term_meta( $terme->term_id, 'er_livre_du_moment', true );
		$mot = (string) get_term_meta( $terme->term_id, 'er_mot_du_libraire', true );
		echo '<tr class="form-field"><th scope="row"><label for="er_livre_du_moment">' . esc_html__( 'Le livre du moment', 'er-librairie' ) . '</label></th><td>'
			. '<input type="number" min="0" name="er_livre_du_moment" id="er_livre_du_moment" value="' . esc_attr( $id ? (string) $id : '' ) . '" style="width: 8em">'
			. ( $id ? ' <a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>' : '' )
			. '<p class="description">' . esc_html__( 'Le numéro du livre (dans l’adresse de sa fiche, post=…). Il ouvre la page du rayon, et de ses sous-rayons qui n’en ont pas.', 'er-librairie' ) . '</p></td></tr>'
			. '<tr class="form-field"><th scope="row"><label for="er_mot_du_libraire">' . esc_html__( 'Le mot du libraire', 'er-librairie' ) . '</label></th><td>'
			. '<textarea name="er_mot_du_libraire" id="er_mot_du_libraire" rows="3">' . esc_textarea( $mot ) . '</textarea>'
			. '<p class="description">' . esc_html__( 'Deux ou trois lignes sur ce livre, sous son titre.', 'er-librairie' ) . '</p></td></tr>';
	}
);

add_action(
	'edited_product_cat',
	function ( $terme_id ) {
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		// Le formulaire du terme est déjà vérifié par WordPress (update-tag_…) avant edited_product_cat.
		if ( isset( $_POST['er_livre_du_moment'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			update_term_meta( $terme_id, 'er_livre_du_moment', absint( $_POST['er_livre_du_moment'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( isset( $_POST['er_mot_du_libraire'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			update_term_meta( $terme_id, 'er_mot_du_libraire', sanitize_textarea_field( wp_unslash( $_POST['er_mot_du_libraire'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Le livre du moment d'un rayon : wp er moment <rayon> <livre>, le rayon par son slug, le livre par son numéro
	 * (0 pour n'en plus avoir).
	 *
	 * @param array $args Le rayon, le livre.
	 */
	WP_CLI::add_command(
		'er moment',
		function ( $args ) {
			if ( count( $args ) < 2 ) {
				WP_CLI::error( 'Usage : wp er moment <rayon> <livre>' );
			}
			$rayon = get_term_by( 'slug', sanitize_title( $args[0] ), 'product_cat' );
			if ( ! $rayon ) {
				WP_CLI::error( 'Rayon inconnu : ' . $args[0] );
			}
			$id = absint( $args[1] );
			if ( $id && 'product' !== get_post_type( $id ) ) {
				WP_CLI::error( 'Ce numéro n’est pas un livre : ' . $id );
			}
			update_term_meta( $rayon->term_id, 'er_livre_du_moment', $id );
			WP_CLI::success( $id ? 'Le livre du moment de « ' . $rayon->name . ' » : ' . html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) : 'Plus de livre du moment pour « ' . $rayon->name . ' ».' );
		}
	);
}
