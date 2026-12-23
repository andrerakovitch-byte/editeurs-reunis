<?php
/**
 * Les données structurées (schema.org, en JSON-LD) : ce que les moteurs de recherche lisent pour montrer un livre
 * avec son prix et sa disponibilité, une rencontre avec sa date et son lieu, une personne avec ses dates.
 *
 * - Un livre : Book et Product à la fois (un calendrier, un objet : Product seul), avec l'offre (le prix que la règle du livre laisse payer, la disponibilité,
 *   neuf ou d'occasion), l'ISBN, les auteurs et les traducteurs, l'éditeur, la langue, l'année, les pages, le format,
 *   abrégé ou non, son œuvre (et l'œuvre qu'il traduit). Les personnes et les éditeurs portent un @id, le même sur
 *   toutes les pages, et leurs référentiels (Wikidata, BnF, VIAF, IdRef). Celles de WooCommerce sont éteintes : une
 *   seule description du livre ; son fil d'Ariane vient du bloc du fil du thème.
 * - Une rencontre : Event ; une exposition : ExhibitionEvent. La date à l'heure de Paris, le lieu, l'état (annulée),
 *   les intervenants, l'entrée (libre ou le billet).
 * - Une personne (la page d'un auteur) : Person, avec son nom russe, ses dates et lieux de naissance et de mort, son
 *   portrait, ses pages sur Wikipédia ou à la BnF.
 * - L'accueil : la librairie (BookStore) et le site.
 * - Le fil d'Ariane des autres pages vient de leur tête (le thème, inc/tete.php).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* Les morceaux ----------------------------------------------------------------------------------------------- */

/**
 * Le JSON-LD, prêt pour la page. JSON_HEX_TAG : un « </script> » dans un texte ne ferme rien.
 *
 * @param array $donnees Les données.
 */
function er_ld_script( $donnees ) {
	return '<script type="application/ld+json">' . wp_json_encode( $donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>' . "\n";
}

/**
 * L'adresse de la maison.
 */
function er_ld_adresse() {
	return array(
		'@type'           => 'PostalAddress',
		'streetAddress'   => '11, rue de la Montagne-Sainte-Geneviève',
		'postalCode'      => '75005',
		'addressLocality' => 'Paris',
		'addressCountry'  => 'FR',
	);
}

/**
 * La librairie.
 */
function er_ld_librairie() {
	return array(
		'@type'                     => 'BookStore',
		'name'                      => 'Les Éditeurs réunis',
		'url'                       => home_url( '/' ),
		'address'                   => er_ld_adresse(),
		'openingHoursSpecification' => array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array( 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ),
			'opens'     => '10:30',
			'closes'    => '18:30',
		),
	);
}

/**
 * Le centre culturel, qui organise les rencontres.
 */
function er_ld_centre() {
	return array(
		'@type'   => 'Organization',
		'name'    => 'Centre culturel Alexandre Soljenitsyne',
		'url'     => home_url( '/centre-culturel/' ),
		'address' => er_ld_adresse(),
	);
}

/**
 * Une personne, par son terme (auteur ou intervenant) : son nom et sa page.
 *
 * @param WP_Term $terme Le terme.
 */
function er_ld_nom( $terme ) {
	$lien = get_term_link( $terme );
	$lien = is_wp_error( $lien ) ? '' : $lien;
	// Le même @id que sur sa page (er_ld_personne) : la même personne partout, avec ses référentiels (22 déc. 2026).
	$memes = 'auteur' === $terme->taxonomy && function_exists( 'er_donnees_ids_personne' ) ? er_donnees_liens_ids( er_donnees_ids_personne( $terme->term_id ) ) : array();
	return array_filter(
		array(
			'@type'  => 'Person',
			// L'identifiant pérenne (identifiants-perennes.php), le même partout et pour toujours.
			'@id'    => 'auteur' === $terme->taxonomy && function_exists( 'er_id_uri' ) ? er_id_uri( 'personne', $terme->term_id ) : '',
			'name'   => html_entity_decode( $terme->name, ENT_QUOTES, 'UTF-8' ),
			'url'    => $lien,
			'sameAs' => $memes,
		)
	);
}

/**
 * L'éditeur d'un livre : sa fiche quand il en a une (avec un @id, le même d'un livre à l'autre), sinon son nom.
 *
 * @param int $id Le livre.
 * @return array|string
 */
function er_ld_editeur( $id ) {
	$ed = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $id ) : array( 'termes' => array(), 'texte' => '' );
	if ( $ed['termes'] ) {
		$t    = $ed['termes'][0];
		$lien = get_term_link( $t );
		// YMCA-Press, la maison : son élément de Wikidata (Q4195152, exports.php).
		$ymca = false !== stripos( remove_accents( $t->name ), 'ymca' ) && defined( 'ER_WIKIDATA_YMCA_PRESS' );
		return array_filter(
			array(
				'@type'  => 'Organization',
				'@id'    => function_exists( 'er_id_uri' ) ? er_id_uri( 'editeur', $t->term_id ) : '',
				'name'   => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
				'url'    => is_wp_error( $lien ) ? '' : $lien,
				'sameAs' => $ymca ? array( 'https://www.wikidata.org/wiki/' . ER_WIKIDATA_YMCA_PRESS ) : array(),
			)
		);
	}
	$nom = html_entity_decode( trim( (string) $ed['texte'] ), ENT_QUOTES, 'UTF-8' );
	return '' !== $nom ? array(
		'@type' => 'Organization',
		'name'  => $nom,
	) : '';
}

/**
 * Le code d'une langue des livres (le slug du terme « langue » : russe, francais…).
 *
 * @param string $slug Le slug.
 * @return string|string[]
 */
function er_ld_langue( $slug ) {
	$codes = array(
		'russe'    => 'ru',
		'francais' => 'fr',
		'anglais'  => 'en',
		'allemand' => 'de',
		'italien'  => 'it',
		'ukrainien' => 'uk',
		'slavon'   => 'cu',
		'bilingue' => array( 'ru', 'fr' ),
	);
	foreach ( $codes as $debut => $code ) {
		if ( 0 === strpos( $slug, $debut ) ) {
			return $code;
		}
	}
	return '';
}

/**
 * Une date et un lieu écrits en français (« Kislovodsk, 11 décembre 1918 », « 1918 », « Moscou, août 2008 ») : la date
 * au format ISO (aussi précise que le texte) et le lieu.
 *
 * @param string $texte Le texte.
 * @return array{date: string, lieu: string}
 */
function er_ld_date_lieu( $texte ) {
	$texte = trim( wp_strip_all_tags( (string) $texte ) );
	$mois  = array( 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	$date  = '';
	$lieu  = $texte;
	if ( preg_match( '/(?:(\d{1,2})(?:er)?\s+)?(?:(' . implode( '|', $mois ) . ')\s+)?(\d{4})\s*$/iu', $texte, $m ) ) {
		$date = $m[3];
		if ( ! empty( $m[2] ) ) {
			$date .= '-' . sprintf( '%02d', array_search( mb_strtolower( $m[2], 'UTF-8' ), $mois, true ) + 1 );
			if ( ! empty( $m[1] ) ) {
				$date .= '-' . sprintf( '%02d', (int) $m[1] );
			}
		}
		$lieu = trim( (string) substr( $texte, 0, -strlen( $m[0] ) ), " ,\t" );
	}
	return array(
		'date' => $date,
		'lieu' => $lieu,
	);
}

/* Un livre --------------------------------------------------------------------------------------------------- */

/**
 * Les données d'un livre.
 *
 * @param WC_Product $produit Le livre.
 */
function er_ld_livre( $produit ) {
	$id       = $produit->get_id();
	$auteurs  = wp_get_post_terms( $id, 'auteur' );
	// Toutes ses langues (un livre bilingue en a deux), en codes BCP 47.
	$langues  = function_exists( 'er_donnees_langues_livre' ) ? er_donnees_langues_livre( $id ) : array();
	$langue   = 1 === count( $langues ) ? $langues[0] : $langues;
	$annee    = preg_match( '/\b(1[4-9]\d\d|20\d\d)\b/', (string) $produit->get_meta( 'er_annee' ), $m ) ? $m[1] : '';
	$editeur  = er_ld_editeur( $id );
	$occasion = has_term( 'occasion', 'product_tag', $id );
	$sorte    = (string) $produit->get_meta( 'er_texte' );
	$format   = function_exists( 'er_donnees_format' ) ? er_donnees_format( (string) $produit->get_meta( 'er_format' ) ) : '';
	$sku      = (string) $produit->get_sku();
	$image    = wp_get_attachment_image_url( $produit->get_image_id(), 'large' );
	$isbn     = er_isbn( $produit );
	$texte    = $produit->get_short_description() ? $produit->get_short_description() : $produit->get_description();
	$roles    = array(
		'translator'  => 'er_traduction',
		'editor'      => 'er_direction',
		'illustrator' => 'er_illustration',
		'contributor' => 'er_contribution',
	);
	$livre    = array(
		'@type'         => array( 'Book', 'Product' ),
		'@id'           => function_exists( 'er_id_uri' ) ? er_id_uri( 'livre', $id ) : get_permalink( $id ) . '#livre',
		'name'          => html_entity_decode( $produit->get_name(), ENT_QUOTES, 'UTF-8' ),
		'url'           => get_permalink( $id ),
		'image'         => $image ? $image : '',
		// Les blocs séparés : « Soljénitsyne. Fayard », jamais « SoljénitsyneFayard » (22 déc. 2026).
		'description'   => function_exists( 'er_donnees_texte' ) ? er_donnees_court( er_donnees_texte( $texte ), 300 ) : wp_html_excerpt( html_entity_decode( wp_strip_all_tags( $texte ), ENT_QUOTES, 'UTF-8' ), 300, '…' ),
		// Les références de l'ancien site (« WIX-… ») ne veulent rien dire ailleurs : elles ne sortent pas.
		'sku'           => 0 === stripos( $sku, 'WIX-' ) ? '' : $sku,
		'isbn'          => $isbn,
		'gtin13'        => preg_match( '/^\d{13}$/', $isbn ) ? $isbn : '',
		'author'        => is_wp_error( $auteurs ) ? array() : array_map( 'er_ld_nom', $auteurs ),
		'publisher'     => $editeur,
		'inLanguage'    => $langue,
		'datePublished' => $annee,
		'numberOfPages' => (int) $produit->get_meta( 'er_pages' ),
		'bookFormat'    => '' !== $format ? 'https://schema.org/' . $format : '',
		'abridged'      => 'abrege' === $sorte ? true : ( 'integral' === $sorte ? false : '' ),
		'offers'        => array(
			'@type'         => 'Offer',
			'url'           => get_permalink( $id ),
			'price'         => wc_format_decimal( $produit->get_price(), 2 ),
			'priceCurrency' => get_woocommerce_currency(),
			// « Disponible sur commande » sur la page : BackOrder, pas InStock (la disponibilité balisée suit la page).
			'availability'  => 'onbackorder' === $produit->get_stock_status() ? 'https://schema.org/BackOrder' : ( $produit->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' ),
			'itemCondition' => $occasion ? 'https://schema.org/UsedCondition' : 'https://schema.org/NewCondition',
			'seller'        => array(
				'@type' => 'BookStore',
				'name'  => 'Les Éditeurs réunis',
			),
		),
	);
	foreach ( $roles as $propriete => $taxonomie ) {
		if ( function_exists( 'er_personnes_du_livre' ) ) {
			$livre[ $propriete ] = array_map( 'er_ld_nom', er_personnes_du_livre( $id, $taxonomie ) );
		}
	}
	// L'œuvre dont ce livre est une édition (oeuvres.php) : ses titres, sa première parution, Wikidata, la BnF.
	if ( function_exists( 'er_oeuvre_ld' ) ) {
		$livre['exampleOfWork'] = er_oeuvre_ld( $id );
		// Une traduction (le livre a un traducteur) : la traduction de cette œuvre.
		if ( $livre['exampleOfWork'] && ! empty( $livre['translator'] ) ) {
			$livre['translationOfWork'] = isset( $livre['exampleOfWork']['@id'] ) ? array( '@id' => $livre['exampleOfWork']['@id'] ) : $livre['exampleOfWork'];
		}
	}
	// Un calendrier, un objet (oeuvres-collectives.php) : un produit, sans ce qui ne se dit que d'un livre.
	if ( function_exists( 'er_nature_du_livre' ) && er_nature_hors_livre( er_nature_du_livre( $id ) ) ) {
		$livre['@type'] = 'Product';
		$livre          = array_diff_key( $livre, array_flip( array( 'isbn', 'author', 'publisher', 'inLanguage', 'datePublished', 'numberOfPages', 'translator', 'editor', 'illustrator', 'contributor', 'exampleOfWork', 'translationOfWork', 'bookFormat', 'abridged' ) ) );
	}
	// Sans prix (« prix à confirmer »), pas d'offre : une offre à « 0.00 » ou sans prix, Google la refuse ou l'affiche
	// telle quelle ; un livre seul reste valable (audit du 27 nov. 2026).
	if ( '' === (string) $produit->get_price() ) {
		unset( $livre['offers'] );
		if ( array( 'Book', 'Product' ) === $livre['@type'] ) {
			$livre['@type'] = 'Book';
		}
	}
	return array_filter( $livre, fn( $v ) => '' !== $v && array() !== $v && 0 !== $v && null !== $v );
}

/**
 * Le fil d'Ariane d'un livre : la librairie, son rayon, le livre.
 *
 * @param WC_Product $produit Le livre.
 */
function er_ld_fil_livre( $produit ) {
	$fil  = array( array( __( 'La librairie', 'er-librairie' ), function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/librairie/' ) ) );
	$cats = wp_get_post_terms( $produit->get_id(), 'product_cat' );
	if ( $cats && ! is_wp_error( $cats ) ) {
		$rayon = $cats[0];
		if ( $rayon->parent ) {
			$parent = get_term( $rayon->parent, 'product_cat' );
			if ( $parent instanceof WP_Term ) {
				$fil[] = array( $parent->name, get_term_link( $parent ) );
			}
		}
		$fil[] = array( $rayon->name, get_term_link( $rayon ) );
	}
	$fil[] = array( $produit->get_name(), get_permalink( $produit->get_id() ) );
	return er_ld_fil( $fil );
}

/**
 * Un fil d'Ariane (BreadcrumbList) : des paires nom, adresse.
 *
 * @param array $fil Les étapes : array( nom, adresse ).
 */
function er_ld_fil( $fil ) {
	$elements = array();
	foreach ( array_values( $fil ) as $i => list( $nom, $lien ) ) {
		$elements[] = array_filter(
			array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => html_entity_decode( wp_strip_all_tags( (string) $nom ), ENT_QUOTES, 'UTF-8' ),
				'item'     => is_string( $lien ) ? $lien : '',
			)
		);
	}
	return array(
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $elements,
	);
}

/* Une rencontre, une exposition ------------------------------------------------------------------------------ */

/**
 * Une date des champs d'une rencontre, au format ISO : la date seule si l'heure n'est pas dite.
 *
 * @param int    $id  La rencontre.
 * @param string $cle er_debut ou er_fin.
 */
function er_ld_date( $id, $cle ) {
	$d = function_exists( 'er_evt_date' ) ? er_evt_date( $id, $cle ) : null;
	if ( ! $d ) {
		return '';
	}
	return '00:00' === $d->format( 'H:i' ) ? $d->format( 'Y-m-d' ) : $d->format( 'c' );
}

/**
 * Les données d'une rencontre ou d'une exposition.
 *
 * @param WP_Post $post La rencontre ou l'exposition.
 */
function er_ld_rencontre( $post ) {
	$id     = $post->ID;
	$expo   = 'er_exposition' === $post->post_type;
	$lieu   = trim( (string) get_post_meta( $id, 'er_lieu', true ) );
	$au_centre = '' === $lieu || false !== stripos( remove_accents( $lieu ), 'montagne' );
	$en_ligne  = ! $au_centre && preg_match( '/en ligne|zoom|youtube|visio/iu', $lieu );
	$langues   = array(
		'francais' => 'fr',
		'russe'    => 'ru',
		'anglais'  => 'en',
		'bilingue' => array( 'fr', 'ru' ),
	);
	$langue      = (string) get_post_meta( $id, 'er_langue', true );
	$inscription = (string) get_post_meta( $id, 'er_inscription', true );
	$etat        = (string) get_post_meta( $id, 'er_etat', true );
	$image       = get_the_post_thumbnail_url( $id, 'large' );
	$intervenants = array();
	$termes       = wp_get_post_terms( $id, 'er_intervenant' );
	foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
		// Lié à sa page d'auteur quand il en a une.
		$auteur         = function_exists( 'er_evt_personne' ) ? er_evt_personne( $t ) : null;
		$intervenants[] = array_merge(
			$auteur ? er_ld_nom( $auteur ) : array( '@type' => 'Person' ),
			array( 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) )
		);
	}
	// Une exposition (23 déc. 2026) : ses artistes, ses œuvres, ses techniques et ses sujets, l'entrée libre.
	if ( $expo ) {
		$intervenants = er_ld_expo_artistes( $id );
	}
	$description = has_excerpt( $id ) ? html_entity_decode( wp_strip_all_tags( get_the_excerpt( $id ) ), ENT_QUOTES, 'UTF-8' ) : '';
	if ( '' === $description && function_exists( 'er_donnees_texte' ) ) {
		$description = er_donnees_court( er_donnees_texte( (string) get_post_field( 'post_content', $id ) ), 300 );
	}
	$donnees     = array(
		'@type'               => $expo ? 'ExhibitionEvent' : 'Event',
		'@id'                 => function_exists( 'er_id_uri' ) ? er_id_uri( $expo ? 'exposition' : 'rencontre', $id ) : get_permalink( $id ),
		'name'                => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'url'                 => get_permalink( $id ),
		'description'         => $description,
		'image'               => $image ? $image : '',
		'startDate'           => er_ld_date( $id, 'er_debut' ),
		'endDate'             => er_ld_date( $id, 'er_fin' ),
		'eventStatus'         => 'annule' === $etat ? 'https://schema.org/EventCancelled' : 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => $en_ligne ? 'https://schema.org/OnlineEventAttendanceMode' : 'https://schema.org/OfflineEventAttendanceMode',
		'location'            => $en_ligne
			? array(
				'@type' => 'VirtualLocation',
				'url'   => get_permalink( $id ),
			)
			: array(
				'@type'   => 'Place',
				'name'    => $au_centre ? 'Centre culturel Alexandre Soljenitsyne' : $lieu,
				'address' => $au_centre ? er_ld_adresse() : $lieu,
			),
		'inLanguage'          => $langues[ $langue ] ?? '',
		'organizer'           => er_ld_centre(),
		'performer'           => $intervenants,
		'isAccessibleForFree' => in_array( $inscription, array( 'gratuite', 'libre' ), true ) ? true : '',
	);
	if ( $expo ) {
		$entree = (string) get_post_meta( $id, 'er_entree', true );
		if ( preg_match( '/libre|gratuit/iu', $entree ) ) {
			$donnees['isAccessibleForFree'] = true;
			$donnees['offers']              = array(
				'@type'         => 'Offer',
				'url'           => get_permalink( $id ),
				'price'         => '0',
				'priceCurrency' => 'EUR',
				'availability'  => 'https://schema.org/InStock',
			);
		}
		$donnees['workFeatured'] = er_ld_expo_oeuvres( $id, $intervenants );
		$donnees['about']        = er_ld_expo_artistes( $id, true );
		$donnees['keywords']     = er_ld_mots( $id, array( 'er_technique', 'er_sujet' ) );
	}
	$billet = function_exists( 'er_evt_billet' ) ? er_evt_billet( $id ) : null;
	if ( $billet && '' !== (string) $billet->get_price() ) {
		$donnees['offers'] = array(
			'@type'         => 'Offer',
			'url'           => get_permalink( $id ),
			'price'         => wc_format_decimal( $billet->get_price(), 2 ),
			'priceCurrency' => get_woocommerce_currency(),
			'availability'  => 'complet' === $etat || ! $billet->is_in_stock() ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
		);
	}
	return array_filter( $donnees, fn( $v ) => '' !== $v && array() !== $v );
}

/**
 * Les données d'un article du journal (23 déc. 2026) : qui le signe (sa fiche, sa présentation), de qui et de quoi il
 * parle, sa rubrique, ses dates, sa langue, le journal du centre qui le publie, les livres qu'il cite.
 *
 * @param WP_Post $post L'article.
 */
function er_ld_article( $post ) {
	$id      = $post->ID;
	$adresse = get_permalink( $id );
	$auteur  = function_exists( 'er_jnl_auteur' ) ? er_jnl_auteur( $id ) : array( 'nom' => '', 'personne' => null, 'bio' => '' );
	$qui     = array();
	if ( $auteur['personne'] ) {
		$qui = er_ld_nom( $auteur['personne'] );
	} elseif ( '' !== $auteur['nom'] ) {
		$qui = array( '@type' => 'Person', 'name' => $auteur['nom'] );
	}
	if ( $qui && '' !== $auteur['bio'] ) {
		$qui['description'] = er_donnees_court( str_replace( array( '*', "\n\n", "\n" ), array( '', ' ', ' ' ), $auteur['bio'] ), 400 );
	}
	// De qui et de quoi il parle : les personnes rattachées, sauf qui signe ; ses sujets.
	$sujets = array();
	$termes = wp_get_post_terms( $id, 'auteur' );
	foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
		if ( ! $auteur['personne'] || (int) $t->term_id !== (int) $auteur['personne']->term_id ) {
			$sujets[] = er_ld_nom( $t );
		}
	}
	$noms = taxonomy_exists( 'er_sujet' ) ? wp_get_post_terms( $id, 'er_sujet', array( 'fields' => 'names' ) ) : array();
	foreach ( is_wp_error( $noms ) ? array() : $noms as $nom ) {
		$sujets[] = array( '@type' => 'Thing', 'name' => html_entity_decode( $nom, ENT_QUOTES, 'UTF-8' ) );
	}
	// Les livres qu'il nomme (er_livres).
	$livres = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $id, 'er_livres', true ) ) ) ) as $ref ) {
		$pid = ctype_digit( $ref ) ? (int) $ref : ( function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( $ref ) : 0 );
		if ( $pid && 'publish' === get_post_status( $pid ) ) {
			$livres[] = array(
				'@type' => 'Book',
				'@id'   => function_exists( 'er_id_uri' ) ? er_id_uri( 'livre', $pid ) : get_permalink( $pid ),
				'name'  => html_entity_decode( get_the_title( $pid ), ENT_QUOTES, 'UTF-8' ),
				'url'   => get_permalink( $pid ),
			);
		}
	}
	$texte   = er_donnees_texte( (string) $post->post_content );
	$langues = array_values( array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $id, 'er_langues', true ) ) ) ) );
	$genres  = taxonomy_exists( 'er_genre' ) ? wp_get_post_terms( $id, 'er_genre', array( 'fields' => 'names' ) ) : array();
	$image   = get_the_post_thumbnail_url( $id, 'large' );
	$mots    = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $id, 'er_mots', true ) ) ) );
	return array_filter(
		array(
			'@type'            => 'Article',
			'@id'              => function_exists( 'er_id_uri' ) ? er_id_uri( 'article', $id ) : $adresse,
			'headline'         => er_donnees_court( html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ), 110 ),
			'description'      => has_excerpt( $id ) ? html_entity_decode( wp_strip_all_tags( $post->post_excerpt ), ENT_QUOTES, 'UTF-8' ) : er_donnees_court( $texte, 300 ),
			'url'              => $adresse,
			'mainEntityOfPage' => $adresse,
			'image'            => $image ? $image : '',
			'datePublished'    => get_the_date( 'c', $id ),
			'dateModified'     => get_the_modified_date( 'c', $id ),
			'author'           => $qui,
			'publisher'        => er_ld_centre(),
			'isPartOf'         => array(
				'@type' => 'Periodical',
				'name'  => __( 'Le journal du centre', 'er-librairie' ),
				'url'   => home_url( '/journal/' ),
			),
			'inLanguage'       => 1 === count( $langues ) ? $langues[0] : $langues,
			'articleSection'   => is_wp_error( $genres ) ? '' : implode( ', ', array_map( fn( $g ) => html_entity_decode( $g, ENT_QUOTES, 'UTF-8' ), $genres ) ),
			'keywords'         => implode( ', ', $mots ),
			'about'            => $sujets,
			'mentions'         => $livres,
			'wordCount'        => '' !== $texte ? count( preg_split( '/\s+/u', $texte ) ) : '',
		),
		fn( $v ) => '' !== $v && array() !== $v && null !== $v
	);
}

/**
 * Les artistes d'une exposition : les personnes de la ligne des artistes (« Paul Kichilov ») parmi ses auteurs (la
 * boîte « Auteurs », qui compte aussi ceux dont elle parle : Pasternak pour les gravures du Docteur Jivago), chacun
 * avec sa page et ses référentiels ; ou bien, sans ligne, tous ses auteurs. Les autres sont ce dont elle parle.
 *
 * @param int  $id    L'exposition.
 * @param bool $autres Les autres personnes, plutôt que les artistes.
 */
function er_ld_expo_artistes( $id, $autres = false ) {
	$termes = wp_get_post_terms( $id, 'auteur' );
	$termes = is_wp_error( $termes ) ? array() : $termes;
	$ligne  = trim( (string) get_post_meta( $id, 'er_artistes', true ) );
	$noms   = '' !== $ligne ? array_filter( array_map( 'trim', preg_split( '/,|\s+et\s+/u', $ligne ) ) ) : array();
	$ids    = array();
	foreach ( $noms as $nom ) {
		$p = function_exists( 'er_personne_trouver' ) ? er_personne_trouver( $nom ) : null;
		if ( $p ) {
			$ids[] = (int) $p->term_id;
		}
	}
	$garder = array_filter( $termes, fn( $t ) => ( '' === $ligne || in_array( (int) $t->term_id, $ids, true ) ) !== $autres );
	return array_values( array_map( 'er_ld_nom', $garder ) );
}

/**
 * Les œuvres d'une exposition (VisualArtwork) : l'image et le cartel, la légende de la médiathèque (« le titre,
 * l'artiste, la date, la technique ») ; le titre est ce qui précède la première virgule. Une exposition d'un seul
 * artiste lui donne ses œuvres.
 *
 * @param int   $id       L'exposition.
 * @param array $artistes Ses artistes (er_ld_expo_artistes).
 */
function er_ld_expo_oeuvres( $id, $artistes ) {
	$oeuvres = array();
	foreach ( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $id, 'er_oeuvres', true ) ) ) ) as $o ) {
		$image = wp_get_attachment_image_url( $o, 'large' );
		if ( ! $image ) {
			continue;
		}
		$cartel    = trim( html_entity_decode( wp_strip_all_tags( (string) wp_get_attachment_caption( $o ) ), ENT_QUOTES, 'UTF-8' ) );
		$titre     = '' !== $cartel ? trim( explode( ',', $cartel )[0] ) : '';
		$oeuvres[] = array_filter(
			array(
				'@type'       => 'VisualArtwork',
				'name'        => $titre,
				'description' => $cartel !== $titre ? $cartel : '',
				'image'       => $image,
				'creator'     => 1 === count( $artistes ) && ! empty( $artistes[0]['@id'] ) ? array( '@id' => $artistes[0]['@id'] ) : '',
			)
		);
	}
	return $oeuvres;
}

/**
 * Les mots-clés d'un contenu : les noms de ses termes dans les classements donnés, séparés par des virgules.
 *
 * @param int      $id          Le contenu.
 * @param string[] $taxonomies Les classements.
 */
function er_ld_mots( $id, $taxonomies ) {
	$mots = array();
	foreach ( $taxonomies as $taxonomie ) {
		if ( ! taxonomy_exists( $taxonomie ) ) {
			continue;
		}
		$noms = wp_get_post_terms( $id, $taxonomie, array( 'fields' => 'names' ) );
		foreach ( is_wp_error( $noms ) ? array() : $noms as $nom ) {
			$mots[] = html_entity_decode( $nom, ENT_QUOTES, 'UTF-8' );
		}
	}
	return implode( ', ', array_unique( $mots ) );
}

/* Une personne ----------------------------------------------------------------------------------------------- */

/**
 * Les données d'une personne (la page d'un auteur).
 *
 * @param WP_Term $terme L'auteur.
 */
function er_ld_personne( $terme ) {
	$naissance = er_ld_date_lieu( get_term_meta( $terme->term_id, 'er_naissance', true ) );
	$deces     = er_ld_date_lieu( get_term_meta( $terme->term_id, 'er_deces', true ) );
	$portrait  = wp_get_attachment_image_url( (int) get_term_meta( $terme->term_id, 'er_portrait', true ), 'large' );
	$russe     = (string) get_term_meta( $terme->term_id, 'er_nom_russe', true );
	if ( '' === $russe && function_exists( 'er_autres_graphies' ) ) {
		foreach ( (array) er_autres_graphies( $terme->term_id ) as $g ) {
			if ( preg_match( '/\p{Cyrillic}/u', $g ) ) {
				$russe = $g;
				break;
			}
		}
	}
	$memes = array();
	foreach ( preg_split( '/\R/', (string) get_term_meta( $terme->term_id, 'er_liens', true ) ) as $ligne ) {
		$lien = trim( (string) preg_replace( '/^.*\|/', '', $ligne ) );
		if ( preg_match( '#^https?://([a-z]+\.)?(wikipedia\.org|wikidata\.org|bnf\.fr|viaf\.org|isni\.org|idref\.fr)/#i', $lien ) ) {
			$memes[] = $lien;
		}
	}
	if ( function_exists( 'er_donnees_ids_personne' ) ) {
		$memes = array_values( array_unique( array_merge( er_donnees_liens_ids( er_donnees_ids_personne( $terme->term_id ) ), $memes ) ) );
	}
	$lien    = get_term_link( $terme );
	$premier = preg_split( '/\R\s*\R|<\/p>/u', trim( (string) $terme->description ) )[0];
	return array_filter(
		array(
			'@type'         => 'Person',
			'@id'           => function_exists( 'er_id_uri' ) ? er_id_uri( 'personne', $terme->term_id ) : '',
			'name'          => html_entity_decode( $terme->name, ENT_QUOTES, 'UTF-8' ),
			'alternateName' => $russe,
			'url'           => is_wp_error( $lien ) ? '' : $lien,
			'description'   => html_entity_decode( wp_strip_all_tags( $premier ), ENT_QUOTES, 'UTF-8' ),
			'image'         => $portrait ? $portrait : '',
			'birthDate'     => $naissance['date'],
			'birthPlace'    => '' !== $naissance['lieu'] ? array( '@type' => 'Place', 'name' => $naissance['lieu'] ) : '',
			'deathDate'     => $deces['date'],
			'deathPlace'    => '' !== $deces['lieu'] ? array( '@type' => 'Place', 'name' => $deces['lieu'] ) : '',
			'sameAs'        => $memes,
		),
		fn( $v ) => '' !== $v && array() !== $v
	);
}

/* Dans la page ----------------------------------------------------------------------------------------------- */

// Une seule description d'un livre, et un seul fil d'Ariane : les nôtres.
add_filter( 'woocommerce_structured_data_product', '__return_empty_array' );
add_filter( 'woocommerce_structured_data_breadcrumblist', '__return_empty_array' );

add_action(
	'wp_head',
	function () {
		$donnees = array();
		if ( function_exists( 'is_product' ) && is_product() ) {
			$produit = wc_get_product( get_queried_object_id() );
			if ( $produit && ! $produit->get_meta( 'er_evenement' ) ) {
				// Le fil d'Ariane vient du bloc du fil (inc/fil.php du thème), le même que celui qu'on voit : un seul par
				// page (22 déc. 2026).
				$donnees[] = er_ld_livre( $produit );
			}
		} elseif ( is_singular( array( 'er_evenement', 'er_exposition' ) ) ) {
			$donnees[] = er_ld_rencontre( get_queried_object() );
			// Ses enregistrements (videos-donnees.php).
			if ( function_exists( 'er_vid_rencontre' ) ) {
				$donnees = array_merge( $donnees, er_vid_rencontre( get_queried_object() ) );
			}
		} elseif ( is_singular( 'post' ) ) {
			$donnees[] = er_ld_article( get_queried_object() );
		} elseif ( is_singular( 'er_media' ) && function_exists( 'er_vid_media' ) ) {
			$video = er_vid_media( get_queried_object() );
			if ( $video ) {
				$donnees[] = $video;
			}
		} elseif ( is_tax( 'auteur' ) ) {
			$donnees[] = er_ld_personne( get_queried_object() );
		} elseif ( is_front_page() ) {
			$donnees[] = er_ld_librairie();
			$donnees[] = array(
				'@type'           => 'WebSite',
				'name'            => 'Les Éditeurs réunis',
				'url'             => home_url( '/' ),
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => home_url( '/?s={search_term_string}&post_type=product' ),
					'query-input' => 'required name=search_term_string',
				),
			);
		}
		if ( $donnees ) {
			echo er_ld_script( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encodé, balises échappées.
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $donnees,
				)
			);
		}
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Les données structurées de quelques pages telles que le site les sert : wp er ld. Pour chaque page, les types
	 * trouvés et, pour un livre, son prix et sa disponibilité ; un JSON illisible est signalé.
	 */
	WP_CLI::add_command(
		'er ld',
		function () {
			$pages   = array( home_url( '/' ) );
			$livre   = get_posts( array( 'post_type' => 'product', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'er_wix_slug' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$evt     = get_posts( array( 'post_type' => 'er_evenement', 'numberposts' => 1, 'fields' => 'ids' ) );
			$auteur  = get_terms( array( 'taxonomy' => 'auteur', 'number' => 1, 'orderby' => 'count', 'order' => 'DESC' ) );
			$pages[] = $livre ? get_permalink( $livre[0] ) : '';
			$pages[] = $evt ? get_permalink( $evt[0] ) : '';
			$pages[] = $auteur && ! is_wp_error( $auteur ) ? get_term_link( $auteur[0] ) : '';
			$pages[] = home_url( '/centre-culturel/evenements/' );
			foreach ( array_filter( $pages, 'is_string' ) as $url ) {
				$r = wp_remote_get( $url, array( 'timeout' => 30, 'sslverify' => false ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- en ligne de commande seulement.
				if ( is_wp_error( $r ) ) {
					WP_CLI::log( wp_make_link_relative( $url ) . ' : ' . $r->get_error_message() );
					continue;
				}
				preg_match_all( '#<script type="application/ld\+json">(.*?)</script>#s', wp_remote_retrieve_body( $r ), $m );
				$types = array();
				foreach ( $m[1] as $json ) {
					$d = json_decode( $json, true );
					if ( null === $d ) {
						$types[] = 'JSON ILLISIBLE';
						continue;
					}
					foreach ( isset( $d['@graph'] ) ? $d['@graph'] : array( $d ) as $e ) {
						$type    = implode( '+', (array) ( $e['@type'] ?? '?' ) );
						$detail  = isset( $e['offers']['price'] ) ? ' (' . $e['offers']['price'] . ' ' . ( $e['offers']['priceCurrency'] ?? '' ) . ', ' . basename( (string) ( $e['offers']['availability'] ?? '' ) ) . ')' : '';
						$detail .= isset( $e['startDate'] ) ? ' (' . $e['startDate'] . ')' : '';
						$detail .= isset( $e['itemListElement'] ) ? ' (' . count( $e['itemListElement'] ) . ' étapes)' : '';
						$types[] = $type . $detail;
					}
				}
				WP_CLI::log( wp_make_link_relative( $url ) . ' · ' . wp_remote_retrieve_response_code( $r ) . ' · ' . ( $types ? implode( ', ', $types ) : 'aucune' ) );
			}
			// Les anciennes adresses de Wix.
			foreach ( array( 'product-page/dieu-et-l-etat-bakounine', 'product-page/la-sonate-%C3%A0-kreutzner-l%C3%A9on-tolsto%C3%AF', 'product-page/un-livre-qui-n-existe-pas', 'expo', 'notre-histoire' ) as $ancien ) {
				$r = wp_remote_get( home_url( '/' . $ancien ), array( 'timeout' => 30, 'sslverify' => false, 'redirection' => 0 ) );
				WP_CLI::log( '/' . urldecode( $ancien ) . ' → ' . ( is_wp_error( $r ) ? $r->get_error_message() : wp_remote_retrieve_response_code( $r ) . ' ' . urldecode( wp_make_link_relative( (string) wp_remote_retrieve_header( $r, 'location' ) ) ) ) );
			}
		}
	);
}
