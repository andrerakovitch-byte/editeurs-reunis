<?php
/**
 * Les données du catalogue, telles que d'autres systèmes les lisent (22 déc. 2026, « fais les 3 », André) : une seule
 * description par livre, par œuvre et par personne, d'où sortent l'API du site (le champ « donnees » de wp-json), les
 * exports (exports.php : CSV, JSON, UNIMARC, ONIX, Wikidata) et l'en-tête des pages (description, aperçu de partage).
 *
 * Seulement ce que le site montre déjà au public : jamais le stock chiffré, le prix d'achat, le fournisseur, ni les
 * codes de l'ancien site (les références « WIX-… » ne sortent pas).
 *
 * Les identifiants d'une personne (Wikidata, BnF, VIAF, IdRef, ISNI) : ses champs à elle (auteurs.php), sinon ceux
 * qu'on lit dans ses liens « Pour aller plus loin ».
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* Les morceaux ----------------------------------------------------------------------------------------------- */

/**
 * Un texte en clair, tiré de HTML : les blocs séparés (« Soljénitsyne. Fayard », jamais « SoljénitsyneFayard »), les
 * entités décodées, les blancs ramenés à un seul.
 *
 * @param string $html Le HTML.
 */
function er_donnees_texte( $html ) {
	$html = preg_replace( '#<!--.*?-->#s', '', (string) $html );
	$html = preg_replace( '#<br\s*/?>#i', ' ', (string) $html );
	// La fin d'un bloc sépare deux phrases : un point s'il n'y en a pas (« Soljénitsyne. Fayard »).
	$html     = preg_replace( '#</(p|div|li|h[1-6]|blockquote|figcaption|td|th|tr|dd|dt)>#i', "\x1F", (string) $html );
	$text     = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
	$morceaux = array_values( array_filter( array_map( fn( $m ) => trim( (string) preg_replace( '/\s+/u', ' ', $m ) ), explode( "\x1F", $text ) ), 'strlen' ) );
	foreach ( $morceaux as $i => $m ) {
		if ( $i < count( $morceaux ) - 1 && ! preg_match( '/[.!?…:;»"”)]$/u', $m ) ) {
			$morceaux[ $i ] = $m . '.';
		}
	}
	return implode( ' ', $morceaux );
}

/**
 * Un texte court : coupé au dernier mot avant la limite, avec « … ».
 *
 * @param string $texte  Le texte.
 * @param int    $limite Le nombre de caractères.
 */
function er_donnees_court( $texte, $limite = 300 ) {
	$texte = (string) $texte;
	if ( mb_strlen( $texte, 'UTF-8' ) <= $limite ) {
		return $texte;
	}
	$coupe = mb_substr( $texte, 0, $limite, 'UTF-8' );
	$coupe = preg_replace( '/\s+\S*$/u', '', $coupe );
	return rtrim( (string) $coupe, ' ,;:' ) . '…';
}

/**
 * Les identifiants d'une personne : ses champs, sinon ses liens.
 *
 * @param int $terme La personne (taxonomie auteur).
 * @return array{wikidata:string,bnf:string,viaf:string,idref:string,isni:string}
 */
function er_donnees_ids_personne( $terme ) {
	$ids   = array(
		'wikidata' => er_donnees_qid( get_term_meta( (int) $terme, 'er_wikidata', true ) ),
		'bnf'      => er_donnees_bnf( get_term_meta( (int) $terme, 'er_bnf', true ) ),
		'viaf'     => er_donnees_viaf( get_term_meta( (int) $terme, 'er_viaf', true ) ),
		'idref'    => er_donnees_idref( get_term_meta( (int) $terme, 'er_idref', true ) ),
		'isni'     => er_donnees_isni( get_term_meta( (int) $terme, 'er_isni', true ) ),
	);
	foreach ( preg_split( '/\R/', (string) get_term_meta( (int) $terme, 'er_liens', true ) ) as $ligne ) {
		$lien = trim( (string) preg_replace( '/^.*\|/', '', $ligne ) );
		if ( '' === $ids['wikidata'] && preg_match( '#wikidata\.org/(wiki|entity)/#i', $lien ) ) {
			$ids['wikidata'] = er_donnees_qid( $lien );
		} elseif ( '' === $ids['bnf'] && preg_match( '#bnf\.fr/#i', $lien ) ) {
			$ids['bnf'] = er_donnees_bnf( $lien );
		} elseif ( '' === $ids['viaf'] && preg_match( '#viaf\.org/#i', $lien ) ) {
			$ids['viaf'] = er_donnees_viaf( $lien );
		} elseif ( '' === $ids['idref'] && preg_match( '#idref\.fr/#i', $lien ) ) {
			$ids['idref'] = er_donnees_idref( $lien );
		} elseif ( '' === $ids['isni'] && preg_match( '#isni\.org/#i', $lien ) ) {
			$ids['isni'] = er_donnees_isni( $lien );
		}
	}
	return $ids;
}

/**
 * Un identifiant Wikidata (« Q181883 »), tiré d'une saisie ou d'un lien.
 *
 * @param string $texte La saisie.
 */
function er_donnees_qid( $texte ) {
	return preg_match( '/\b(Q[1-9]\d*)\b/i', (string) $texte, $m ) ? strtoupper( $m[1] ) : '';
}

/**
 * Un identifiant de la BnF (« cb11924607h ») : le lien ARK, « cb… », ou les 8 chiffres et la clé de Wikidata
 * (« 11924607h »).
 *
 * @param string $texte La saisie.
 */
function er_donnees_bnf( $texte ) {
	// La clé de contrôle des ARK de la BnF : un chiffre ou une lettre de l'alphabet NOID (sans voyelles ni l).
	$texte = strtolower( trim( (string) $texte ) );
	if ( preg_match( '/\b(cb\d{8}[0-9bcdfghjkmnpqrstvwxz])\b/', $texte, $m ) ) {
		return $m[1];
	}
	return preg_match( '/^(\d{8}[0-9bcdfghjkmnpqrstvwxz])$/', $texte, $m ) ? 'cb' . $m[1] : '';
}

/**
 * Un identifiant VIAF (des chiffres).
 *
 * @param string $texte La saisie.
 */
function er_donnees_viaf( $texte ) {
	return preg_match( '#(?:viaf\.org/viaf/|^)(\d{2,22})\b#', trim( (string) $texte ), $m ) ? $m[1] : '';
}

/**
 * Un identifiant IdRef (8 chiffres et une clé).
 *
 * @param string $texte La saisie.
 */
function er_donnees_idref( $texte ) {
	return preg_match( '#(?:idref\.fr/|^)(\d{8}[\dXx])\b#', trim( (string) $texte ), $m ) ? strtoupper( $m[1] ) : '';
}

/**
 * Un ISNI (16 chiffres, le dernier peut être X), sans espaces.
 *
 * @param string $texte La saisie.
 */
function er_donnees_isni( $texte ) {
	$nu = strtoupper( (string) preg_replace( '/[\s-]/', '', (string) $texte ) );
	return preg_match( '/(\d{15}[\dX])/', $nu, $m ) ? $m[1] : '';
}

/**
 * Les liens d'une personne ou d'une œuvre vers les référentiels (sameAs).
 *
 * @param array $ids Les identifiants : wikidata, bnf, viaf, idref, isni.
 * @return string[]
 */
function er_donnees_liens_ids( $ids ) {
	$liens = array();
	if ( ! empty( $ids['wikidata'] ) ) {
		$liens[] = 'https://www.wikidata.org/wiki/' . $ids['wikidata'];
	}
	if ( ! empty( $ids['bnf'] ) ) {
		$liens[] = 'https://catalogue.bnf.fr/ark:/12148/' . $ids['bnf'];
	}
	if ( ! empty( $ids['viaf'] ) ) {
		$liens[] = 'https://viaf.org/viaf/' . $ids['viaf'];
	}
	if ( ! empty( $ids['idref'] ) ) {
		$liens[] = 'https://www.idref.fr/' . $ids['idref'];
	}
	if ( ! empty( $ids['isni'] ) ) {
		$liens[] = 'https://isni.org/isni/' . $ids['isni'];
	}
	return $liens;
}

/**
 * Le code de langue (BCP 47) d'un livre, d'après le terme « langue » ; un livre bilingue en a deux.
 *
 * @param int $id Le livre.
 * @return string[]
 */
function er_donnees_langues_livre( $id ) {
	$slugs = wp_get_post_terms( $id, 'langue', array( 'fields' => 'slugs' ) );
	$codes = array();
	foreach ( is_wp_error( $slugs ) ? array() : $slugs as $slug ) {
		$codes = array_merge( $codes, (array) ( function_exists( 'er_ld_langue' ) ? er_ld_langue( $slug ) : '' ) );
	}
	return array_values( array_unique( array_filter( $codes ) ) );
}

/**
 * Une personne, en bref : pour la nommer et la relier.
 *
 * @param WP_Term $t La personne.
 * @return array
 */
function er_donnees_personne_courte( $t ) {
	$lien = get_term_link( $t );
	$ids  = er_donnees_ids_personne( $t->term_id );
	return array(
		'id'       => (int) $t->term_id,
		'uri'      => function_exists( 'er_id_uri' ) ? er_id_uri( 'personne', $t->term_id ) : '',
		'nom'      => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
		'url'      => is_wp_error( $lien ) ? '' : $lien,
		'wikidata' => $ids['wikidata'],
	);
}

/**
 * Le format d'un livre dans le vocabulaire commun : broché (Paperback), relié (Hardcover), numérique (EBook) ; '' si
 * on ne sait pas.
 *
 * @param string $format Le format saisi (« Poche », « Broché », « Relié »…).
 */
function er_donnees_format( $format ) {
	$f = remove_accents( mb_strtolower( (string) $format, 'UTF-8' ) );
	if ( preg_match( '/reli|cartonn|toile/', $f ) ) {
		return 'Hardcover';
	}
	if ( preg_match( '/broch|poche|souple/', $f ) ) {
		return 'Paperback';
	}
	if ( preg_match( '/numeri|epub|ebook|pdf/', $f ) ) {
		return 'EBook';
	}
	return '';
}

/* Un livre, une œuvre, une personne ------------------------------------------------------------------------- */

/**
 * Un livre (une édition), tel qu'il sort du site.
 *
 * @param int $id Le livre.
 * @return array
 */
function er_donnees_livre( $id ) {
	$p = wc_get_product( $id );
	if ( ! $p ) {
		return array();
	}
	$roles = array(
		'auteurs'     => 'auteur',
		'traducteurs' => 'er_traduction',
		'direction'   => 'er_direction',
		'illustrateurs' => 'er_illustration',
		'contributeurs' => 'er_contribution',
	);
	$personnes = array();
	foreach ( $roles as $cle => $taxonomie ) {
		if ( 'auteur' === $taxonomie ) {
			$termes = wp_get_post_terms( $id, 'auteur' );
			$termes = is_wp_error( $termes ) ? array() : $termes;
		} else {
			$termes = function_exists( 'er_personnes_du_livre' ) ? er_personnes_du_livre( $id, $taxonomie ) : array();
		}
		$personnes[ $cle ] = array_map( 'er_donnees_personne_courte', $termes );
	}
	$ed      = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $id ) : array( 'termes' => array(), 'texte' => '' );
	$co      = function_exists( 'er_collection_du_livre' ) ? er_collection_du_livre( $id ) : array( 'termes' => array(), 'texte' => '' );
	$editeur = $ed['termes'] ? $ed['termes'][0] : null;
	$lien_ed = $editeur ? get_term_link( $editeur ) : '';
	$langues = wp_get_post_terms( $id, 'langue', array( 'fields' => 'names' ) );
	$rayons  = wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'names' ) );
	$sujets  = taxonomy_exists( 'er_sujet' ) ? wp_get_post_terms( $id, 'er_sujet', array( 'fields' => 'names' ) ) : array();
	$oeuvre  = function_exists( 'er_oeuvre_du_livre' ) ? er_oeuvre_du_livre( $id ) : null;
	$annee   = function_exists( 'er_nouveaute_annee' ) ? (int) er_nouveaute_annee( $id ) : 0;
	$texte   = (string) $p->get_meta( 'er_texte' );
	$isbn    = function_exists( 'er_isbn' ) ? er_isbn( $p ) : '';
	$image   = wp_get_attachment_image_url( $p->get_image_id(), 'large' );
	$resume  = er_donnees_texte( $p->get_short_description() ? $p->get_short_description() : $p->get_description() );
	$dispo   = 'onbackorder' === $p->get_stock_status() ? 'sur_commande' : ( $p->is_in_stock() ? 'en_stock' : 'epuise' );
	$nature  = function_exists( 'er_nature_du_livre' ) ? (string) er_nature_du_livre( $id ) : '';
	$noms    = fn( $l ) => is_wp_error( $l ) ? array() : array_values( array_map( fn( $n ) => html_entity_decode( $n, ENT_QUOTES, 'UTF-8' ), $l ) );
	return array_merge(
		array(
			'id'     => (int) $id,
			'uri'    => function_exists( 'er_id_uri' ) ? er_id_uri( 'livre', $id ) : '',
			'url'    => get_permalink( $id ),
			'titre'  => html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ),
			'titre_fr' => trim( (string) $p->get_meta( 'er_titre_fr' ), ' «»"' ),
			'nature' => $nature,
		),
		$personnes,
		array(
			'editeur'      => $editeur ? array(
				'id'  => (int) $editeur->term_id,
				'nom' => html_entity_decode( $editeur->name, ENT_QUOTES, 'UTF-8' ),
				'url' => is_wp_error( $lien_ed ) ? '' : $lien_ed,
			) : ( '' !== trim( (string) $ed['texte'] ) ? array(
				'id'  => 0,
				'nom' => trim( (string) $ed['texte'] ),
				'url' => '',
			) : null ),
			'collection'   => $co['termes'] ? html_entity_decode( $co['termes'][0]->name, ENT_QUOTES, 'UTF-8' ) : trim( (string) $co['texte'] ),
			'annee'        => $annee ? $annee : null,
			'isbn'         => $isbn,
			// Un livre qui ne porte pas d'ISBN, de l'aveu de qui l'a eu en main (Livres › ISBN à relever).
			'sans_isbn'    => '' === $isbn && '' !== (string) $p->get_meta( 'er_sans_isbn' ),
			'pages'        => (int) $p->get_meta( 'er_pages' ) ? (int) $p->get_meta( 'er_pages' ) : null,
			'format'       => trim( (string) $p->get_meta( 'er_format' ) ),
			'langues'      => er_donnees_langues_livre( $id ),
			'langue_nom'   => $noms( $langues ) ? $noms( $langues )[0] : '',
			'texte'        => in_array( $texte, array( 'integral', 'abrege', 'extraits' ), true ) ? $texte : '',
			'oeuvre'       => $oeuvre ? array(
				'id'       => (int) $oeuvre->term_id,
				'titre'    => html_entity_decode( $oeuvre->name, ENT_QUOTES, 'UTF-8' ),
				'url'      => function_exists( 'er_oeuvre_page_lien' ) ? er_oeuvre_page_lien( $oeuvre ) : '',
				'wikidata' => er_donnees_qid( get_term_meta( $oeuvre->term_id, 'er_wikidata', true ) ),
			) : null,
			'rayons'       => $noms( $rayons ),
			'sujets'       => $noms( $sujets ),
			'prix'         => '' !== (string) $p->get_price() ? (float) wc_format_decimal( $p->get_price(), 2 ) : null,
			'devise'       => get_woocommerce_currency(),
			'disponibilite' => $dispo,
			'etat'         => has_term( 'occasion', 'product_tag', $id ) ? 'occasion' : 'neuf',
			'image'        => $image ? $image : '',
			'resume'       => $resume,
			'modifie'      => get_post_modified_time( 'c', true, $id ),
			'sources'      => er_donnees_sources( get_post( $id ) ),
			// Le texte qu'il imprime : l'original, ou telle traduction (traductions.php).
			'traduction'   => er_donnees_traduction( $id ),
		)
	);
}

/**
 * La traduction d'un livre (traductions.php), en bref ; null s'il n'en a pas.
 *
 * @param int $id Le livre.
 */
function er_donnees_traduction( $id ) {
	if ( ! function_exists( 'er_trad_courte' ) || ! taxonomy_exists( ER_TRAD ) ) {
		return null;
	}
	$t = wp_get_post_terms( $id, ER_TRAD );
	return $t && ! is_wp_error( $t ) ? er_trad_courte( $t[0] ) : null;
}

/**
 * D'où viennent les données d'une fiche (provenance.php) : champ par champ, la source publique, son adresse, la date.
 *
 * @param WP_Term|WP_Post|null $objet La fiche.
 * @return array
 */
function er_donnees_sources( $objet ) {
	if ( ! $objet || ! function_exists( 'er_prov_publiques' ) ) {
		return array();
	}
	return array_map(
		fn( $s ) => array(
			'champ'  => $s['libelle'],
			'source' => $s['source'],
			'nom'    => er_prov_titre( $s['nom'] ),
			'lien'   => $s['lien'],
			'date'   => $s['date'],
		),
		er_prov_publiques( $objet )
	);
}

/**
 * Une œuvre, telle qu'elle sort du site.
 *
 * @param WP_Term|int $o L'œuvre.
 * @return array
 */
function er_donnees_oeuvre( $o ) {
	$o = $o instanceof WP_Term ? $o : get_term( (int) $o, 'er_oeuvre' );
	if ( ! $o instanceof WP_Term ) {
		return array();
	}
	$meta = fn( $cle ) => trim( (string) get_term_meta( $o->term_id, $cle, true ) );
	$lang = $meta( 'er_langue_originale' );
	$code = '' !== $lang && function_exists( 'er_ld_langue' ) ? er_ld_langue( sanitize_title( $lang ) ) : '';
	return array(
		'id'                => (int) $o->term_id,
		'uri'               => function_exists( 'er_id_uri' ) ? er_id_uri( 'oeuvre', $o->term_id ) : '',
		'titre'             => html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' ),
		'url'               => function_exists( 'er_oeuvre_page_lien' ) ? er_oeuvre_page_lien( $o ) : '',
		'titre_ru'          => $meta( 'er_titre_ru' ),
		'titre_en'          => $meta( 'er_titre_en' ),
		'titre_original'    => $meta( 'er_titre_original' ),
		'langue_originale'  => is_string( $code ) ? $code : '',
		'premiere_parution' => preg_match( '/^\d{4}$/', $meta( 'er_premiere_parution' ) ) ? (int) $meta( 'er_premiere_parution' ) : null,
		'wikidata'          => er_donnees_qid( $meta( 'er_wikidata' ) ),
		'bnf'               => er_donnees_bnf( $meta( 'er_bnf' ) ),
		'auteurs'           => array_map( 'er_donnees_personne_courte', function_exists( 'er_oeuvre_auteurs' ) ? er_oeuvre_auteurs( $o->term_id ) : array() ),
		'editions'          => function_exists( 'er_oeuvre_editions' ) ? er_oeuvre_editions( $o->term_id ) : array(),
		'presentation'      => er_donnees_texte( $o->description ),
		'sources'           => er_donnees_sources( $o ),
	);
}

/**
 * Une personne, telle qu'elle sort du site.
 *
 * @param WP_Term|int $t La personne.
 * @return array
 */
function er_donnees_personne( $t ) {
	$t = $t instanceof WP_Term ? $t : get_term( (int) $t, 'auteur' );
	if ( ! $t instanceof WP_Term ) {
		return array();
	}
	$naissance = function_exists( 'er_ld_date_lieu' ) ? er_ld_date_lieu( get_term_meta( $t->term_id, 'er_naissance', true ) ) : array( 'date' => '', 'lieu' => '' );
	$deces     = function_exists( 'er_ld_date_lieu' ) ? er_ld_date_lieu( get_term_meta( $t->term_id, 'er_deces', true ) ) : array( 'date' => '', 'lieu' => '' );
	$graphies  = function_exists( 'er_autres_graphies' ) ? array_values( (array) er_autres_graphies( $t->term_id ) ) : array();
	$intervenu = function_exists( 'er_intervenant_de' ) ? er_intervenant_de( $t ) : null;
	return array_merge(
		er_donnees_personne_courte( $t ),
		array(
			'nom_russe'      => (string) get_term_meta( $t->term_id, 'er_nom_russe', true ),
			'graphies'       => $graphies,
			'qualite'        => (string) get_term_meta( $t->term_id, 'er_qualite', true ),
			'naissance'      => $naissance['date'],
			'lieu_naissance' => $naissance['lieu'],
			'mort'           => $deces['date'],
			'lieu_mort'      => $deces['lieu'],
			'livres'         => (int) $t->count,
			'rencontres'     => $intervenu ? (int) $intervenu->count : 0, // Où elle est intervenue (inc/intervenants.php).
		),
		array_diff_key( er_donnees_ids_personne( $t->term_id ), array( 'wikidata' => 1 ) ),
		array(
			'presentation' => er_donnees_texte( preg_split( '/\R\s*\R|<\/p>/u', trim( (string) $t->description ) )[0] ),
			'sources'      => er_donnees_sources( $t ),
		)
	);
}

/* L'API du site : le champ « donnees » ------------------------------------------------------------------------- */

add_action(
	'rest_api_init',
	function () {
		$champs = array(
			'product'   => fn( $objet ) => 'publish' === get_post_status( (int) $objet['id'] ) ? er_donnees_livre( (int) $objet['id'] ) : null,
			'er_oeuvre' => fn( $objet ) => er_donnees_oeuvre( (int) $objet['id'] ),
			'auteur'    => fn( $objet ) => er_donnees_personne( (int) $objet['id'] ),
		);
		foreach ( $champs as $type => $lire ) {
			register_rest_field(
				$type,
				'donnees',
				array(
					'get_callback' => $lire,
					'schema'       => array(
						'description' => __( 'Les données du catalogue, telles qu’elles sortent du site (inc/donnees.php).', 'er-librairie' ),
						'type'        => array( 'object', 'null' ),
						'context'     => array( 'view' ),
						'readonly'    => true,
					),
				)
			);
		}
	}
);

/* L'en-tête des pages : la description et l'aperçu de partage --------------------------------------------------- */

/**
 * Les balises d'une page de livre ou d'œuvre : la description, l'adresse de référence (pour une œuvre ; WordPress la
 * donne déjà pour un livre) et l'aperçu de partage (Open Graph).
 *
 * @return array{canonique:string,description:string,og:array<string,string|string[]>}
 */
function er_donnees_tete() {
	$langue  = function_exists( 'er_langue' ) ? er_langue() : 'fr';
	$locales = array(
		'fr' => 'fr_FR',
		'en' => 'en_US',
		'ru' => 'ru_RU',
	);
	if ( function_exists( 'is_product' ) && is_product() ) {
		$d = er_donnees_livre( get_queried_object_id() );
		if ( ! $d || ( function_exists( 'er_nature_hors_livre' ) && er_nature_hors_livre( $d['nature'] ) ) ) {
			return array();
		}
		$qui     = implode( ', ', wp_list_pluck( $d['auteurs'], 'nom' ) );
		$parties = array_filter( array( $qui, $d['editeur']['nom'] ?? '', $d['annee'] ? (string) $d['annee'] : '' ) );
		// La présentation, sans les lignes propres à l'édition (traduction, collection, pages : oeuvre-page.php).
		$p       = wc_get_product( $d['id'] );
		$brut    = $p->get_short_description() ? $p->get_short_description() : $p->get_description();
		$texte   = function_exists( 'er_oeuvre_sans_edition' ) ? er_donnees_texte( er_oeuvre_sans_edition( $brut ) ) : '';
		$texte   = '' !== $texte ? $texte : $d['resume'];
		$desc    = '' !== $texte ? er_donnees_court( $texte, 200 ) : implode( ', ', $parties ) . '.';
		$og     = array(
			'og:type'         => 'book',
			'og:title'        => $d['titre'] . ( '' !== $qui ? ' — ' . $qui : '' ),
			'og:description'  => $desc,
			'og:url'          => $d['url'],
			'og:image'        => $d['image'],
			'og:image:alt'    => $d['titre'],
			'book:isbn'       => $d['isbn'],
			'book:author'     => array_values( array_filter( wp_list_pluck( $d['auteurs'], 'url' ) ) ),
			'book:release_date' => $d['annee'] ? (string) $d['annee'] : '',
		);
		return array(
			'canonique'   => '',
			'description' => $desc,
			'og'          => $og,
			'locale'      => $locales[ $langue ] ?? 'fr_FR',
		);
	}
	if ( is_tax( 'er_oeuvre' ) ) {
		$o = get_queried_object();
		$d = $o instanceof WP_Term ? er_donnees_oeuvre( $o ) : array();
		if ( ! $d || '' === $d['url'] ) {
			return array();
		}
		$qui   = implode( ', ', wp_list_pluck( $d['auteurs'], 'nom' ) );
		$texte = $d['presentation'];
		$ed    = function_exists( 'er_oeuvre_page_editions' ) ? er_oeuvre_page_editions( $o->term_id ) : array();
		if ( '' === $texte && $ed && function_exists( 'er_oeuvre_sans_edition' ) ) {
			$texte = er_donnees_texte( er_oeuvre_sans_edition( (string) get_post_field( 'post_content', $ed[0] ) ) );
		}
		$de    = '' !== $qui && function_exists( 'er_oeuvre_de' ) ? er_oeuvre_de( $qui ) . $qui : $qui;
		/* translators: 1: l'œuvre, 2: « de » et l'auteur, 3: le nombre d'éditions. */
		$desc  = '' !== $texte ? er_donnees_court( $texte, 200 ) : sprintf( __( '%1$s, %2$s : %3$d éditions à la librairie.', 'er-librairie' ), $d['titre'], $de, count( $ed ) );
		$image = $ed ? wp_get_attachment_image_url( (int) get_post_thumbnail_id( $ed[0] ), 'large' ) : '';
		return array(
			'canonique'   => $d['url'],
			'description' => $desc,
			'og'          => array(
				'og:type'        => 'book',
				'og:title'       => $d['titre'] . ( '' !== $qui ? ' — ' . $qui : '' ),
				'og:description' => $desc,
				'og:url'         => $d['url'],
				'og:image'       => $image ? $image : '',
				'og:image:alt'   => $d['titre'],
				'book:author'    => array_values( array_filter( wp_list_pluck( $d['auteurs'], 'url' ) ) ),
			),
			'locale'      => $locales[ $langue ] ?? 'fr_FR',
		);
	}
	// Une vidéo ou un podcast : sa description seulement (son aperçu de partage vient du thème, inc/image-partage.php).
	if ( is_singular( 'er_media' ) ) {
		$p = get_queried_object();
		if ( ! $p instanceof WP_Post ) {
			return array();
		}
		$texte = has_excerpt( $p ) ? html_entity_decode( wp_strip_all_tags( $p->post_excerpt ), ENT_QUOTES, 'UTF-8' ) : '';
		// Un épisode de podcast : sa présentation, avant sa transcription (elle commence par le générique de la série).
		if ( '' === $texte && 'podcast' === get_post_meta( $p->ID, 'er_genre', true ) ) {
			$texte = er_donnees_texte( (string) $p->post_content );
		}
		if ( '' === $texte && function_exists( 'er_media_texte_minute' ) && function_exists( 'er_vid_transcription' ) ) {
			$minute = er_media_texte_minute( $p->ID );
			$texte  = $minute ? str_replace( "\n\n", ' ', er_vid_transcription( $minute ) ) : '';
		}
		return array(
			'canonique'   => '',
			'description' => '' !== $texte ? er_donnees_court( str_replace( '*', '', $texte ), 200 ) : '',
			'og'          => array(),
			'locale'      => $locales[ $langue ] ?? 'fr_FR',
		);
	}
	// Un article du journal, une exposition (23 déc. 2026) : leur description et leur aperçu de partage. L'adresse de
	// référence d'une page seule, WordPress la donne déjà.
	if ( is_singular( array( 'post', 'er_exposition' ) ) ) {
		$p = get_queried_object();
		if ( ! $p instanceof WP_Post ) {
			return array();
		}
		$titre = html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' );
		$texte = has_excerpt( $p ) ? html_entity_decode( wp_strip_all_tags( $p->post_excerpt ), ENT_QUOTES, 'UTF-8' ) : er_donnees_texte( (string) $p->post_content );
		$desc  = er_donnees_court( $texte, 200 );
		$image = get_the_post_thumbnail_url( $p, 'large' );
		$og    = array(
			'og:type'        => 'article',
			'og:title'       => $titre,
			'og:description' => $desc,
			'og:url'         => get_permalink( $p ),
			'og:image'       => $image ? $image : '',
			'og:image:alt'   => $titre,
		);
		if ( 'post' === $p->post_type ) {
			$auteur  = function_exists( 'er_jnl_auteur' ) ? er_jnl_auteur( $p->ID ) : array( 'personne' => null );
			$lien    = $auteur['personne'] ? get_term_link( $auteur['personne'] ) : '';
			$genres  = taxonomy_exists( 'er_genre' ) ? wp_get_post_terms( $p->ID, 'er_genre', array( 'fields' => 'names' ) ) : array();
			$sujets  = taxonomy_exists( 'er_sujet' ) ? wp_get_post_terms( $p->ID, 'er_sujet', array( 'fields' => 'names' ) ) : array();
			$og     += array(
				'article:published_time' => get_the_date( 'c', $p ),
				'article:modified_time'  => get_the_modified_date( 'c', $p ),
				'article:author'         => $lien && ! is_wp_error( $lien ) ? $lien : '',
				'article:section'        => $genres && ! is_wp_error( $genres ) ? html_entity_decode( $genres[0], ENT_QUOTES, 'UTF-8' ) : '',
				'article:tag'            => is_wp_error( $sujets ) ? array() : array_map( fn( $n ) => html_entity_decode( $n, ENT_QUOTES, 'UTF-8' ), $sujets ),
			);
		}
		return array(
			'canonique'   => '',
			'description' => $desc,
			'og'          => $og,
			'locale'      => $locales[ $langue ] ?? 'fr_FR',
		);
	}
	return array();
}

add_action(
	'wp_head',
	function () {
		$t = er_donnees_tete();
		if ( ! $t ) {
			return;
		}
		if ( '' !== $t['canonique'] ) {
			echo '<link rel="canonical" href="' . esc_url( $t['canonique'] ) . '">' . "\n";
		}
		if ( '' !== $t['description'] ) {
			echo '<meta name="description" content="' . esc_attr( $t['description'] ) . '">' . "\n";
		}
		if ( ! $t['og'] ) {
			return; // L'aperçu de partage vient d'ailleurs (une vidéo : le thème).
		}
		$og = array_merge(
			array(
				'og:site_name' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
				'og:locale'    => $t['locale'],
			),
			$t['og']
		);
		$og['twitter:card'] = '' !== ( $t['og']['og:image'] ?? '' ) ? 'summary_large_image' : 'summary';
		foreach ( $og as $nom => $valeurs ) {
			foreach ( (array) $valeurs as $valeur ) {
				if ( '' === (string) $valeur ) {
					continue;
				}
				printf( '<meta %s="%s" content="%s">' . "\n", 0 === strpos( $nom, 'twitter:' ) ? 'name' : 'property', esc_attr( $nom ), esc_attr( (string) $valeur ) );
			}
		}
	},
	4
);
