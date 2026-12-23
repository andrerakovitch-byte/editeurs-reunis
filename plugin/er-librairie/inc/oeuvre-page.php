<?php
/**
 * La page publique d'une œuvre (22 déc. 2026, maquette « L'œuvre — page publique » ; « oui, maintenant », « dans la
 * librairie », André) : /oeuvre/<slug>/, le fil « Librairie / l'auteur ».
 *
 * - Une œuvre qui n'a qu'une édition en ligne n'a pas de page à elle : son adresse renvoie au livre (redirection
 *   temporaire, l'œuvre pouvant gagner une édition), et le livre dit les deux choses (donnees-structurees.php).
 * - Dès deux éditions, la page s'ouvre, sur le dessin de la page d'un livre (fiche C) : la bande avec les couvertures
 *   de toutes ses éditions, le titre de l'œuvre et son titre original, la présentation et les repères, puis « Les
 *   éditions » (une par module, comme « Le texte russe »), et les autres œuvres de l'auteur.
 * - Chaque édition y renvoie (« Toutes les éditions de l'œuvre », editions.php) ; le plan du site ne la donne qu'à
 *   partir de deux éditions ; les moteurs lisent l'œuvre et la liste de ses éditions (workExample).
 *
 * Le dessin : assets/css/59-oeuvre.css du thème ; le gabarit : templates/taxonomy-er_oeuvre.html (le fil, puis ce
 * bloc, écrits dans le gabarit même : un nouveau motif du thème ne se voit qu'après un changement de version).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les éditions d'une œuvre que le public voit : publiées, visibles dans la boutique, dans l'ordre (le français d'abord,
 * celles en stock, les plus récentes).
 *
 * @param int $oeuvre L'œuvre.
 * @return int[]
 */
function er_oeuvre_page_editions( $oeuvre ) {
	static $deja = array();
	$oeuvre      = (int) $oeuvre;
	if ( isset( $deja[ $oeuvre ] ) ) {
		return $deja[ $oeuvre ];
	}
	$rangs = array();
	foreach ( er_oeuvre_editions( $oeuvre ) as $e ) {
		$p = wc_get_product( $e );
		if ( ! $p || ! $p->is_visible() ) {
			continue;
		}
		// Un livre et ses traductions (Polylang) sont un seul livre : celui de la langue du site, sinon le premier.
		$groupe = function_exists( 'pll_get_post_translations' ) ? array_map( 'intval', (array) pll_get_post_translations( $e ) ) : array();
		if ( count( $groupe ) > 1 ) {
			$ici = function_exists( 'pll_current_language' ) ? (string) pll_current_language() : '';
			if ( ( $groupe[ $ici ] ?? min( $groupe ) ) !== (int) $e ) {
				continue;
			}
		}
		$langue      = wp_get_post_terms( $e, 'langue', array( 'fields' => 'slugs' ) );
		$langue      = $langue && ! is_wp_error( $langue ) ? (string) $langue[0] : '';
		$ordre       = array( 'francais' => 0, 'bilingue-russe-francais' => 1, 'russe' => 2, 'anglais' => 3 );
		$annee       = function_exists( 'er_nouveaute_annee' ) ? er_nouveaute_annee( $e ) : 0;
		$rangs[ $e ] = array( $ordre[ $langue ] ?? 4, $p->is_in_stock() ? 0 : 1, -$annee, $e );
	}
	uasort( $rangs, fn( $a, $b ) => $a <=> $b );
	$deja[ $oeuvre ] = array_keys( $rangs );
	return $deja[ $oeuvre ];
}

/**
 * L'œuvre a-t-elle sa page : deux éditions en ligne au moins.
 *
 * @param int $oeuvre L'œuvre.
 */
function er_oeuvre_a_sa_page( $oeuvre ) {
	return count( er_oeuvre_page_editions( $oeuvre ) ) >= 2;
}

/**
 * Le lien de la page d'une œuvre, ou '' quand elle n'en a pas.
 *
 * @param WP_Term|null $oeuvre L'œuvre.
 */
function er_oeuvre_page_lien( $oeuvre ) {
	if ( ! $oeuvre instanceof WP_Term || ! er_oeuvre_a_sa_page( $oeuvre->term_id ) ) {
		return '';
	}
	$lien = get_term_link( $oeuvre );
	return is_wp_error( $lien ) ? '' : $lien;
}

/**
 * Les auteurs d'une œuvre : ses fiches d'auteur (er_auteurs), sinon ceux de sa première édition.
 *
 * @param int $oeuvre L'œuvre.
 * @return WP_Term[]
 */
function er_oeuvre_auteurs( $oeuvre ) {
	$ids = array_filter( array_map( 'intval', (array) get_term_meta( $oeuvre, 'er_auteurs', true ) ) );
	if ( ! $ids ) {
		$editions = er_oeuvre_editions( $oeuvre );
		$ids      = $editions ? array_map( 'intval', (array) wp_get_post_terms( $editions[0], 'auteur', array( 'fields' => 'ids' ) ) ) : array();
	}
	$auteurs = array();
	foreach ( $ids as $a ) {
		$t = get_term( $a, 'auteur' );
		if ( $t instanceof WP_Term ) {
			$auteurs[] = $t;
		}
	}
	return $auteurs;
}

/**
 * Une liste à la française : « A, B et C ».
 *
 * @param string[] $mots Les mots.
 */
function er_oeuvre_liste( $mots ) {
	$mots = array_values( array_filter( $mots, 'strlen' ) );
	if ( count( $mots ) < 2 ) {
		return (string) ( $mots[0] ?? '' );
	}
	$dernier = array_pop( $mots );
	return implode( ', ', $mots ) . ' ' . __( 'et', 'er-librairie' ) . ' ' . $dernier;
}

/**
 * Un texte avec son attribut de langue quand il est en cyrillique.
 *
 * @param string $texte Le texte (échappé).
 */
function er_oeuvre_lang( $texte ) {
	return preg_match( '/\p{Cyrillic}/u', $texte ) ? '<span lang="ru">' . $texte . '</span>' : $texte;
}

/**
 * La présentation d'une édition, sans ce qui n'appartient qu'à elle : les paragraphes courts qui disent la traduction,
 * la préface, la collection, le nombre de pages (« Traduit du russe, préface inédite de… », « Fayard, collection
 * Points, 910 p. »). Le reste, tel quel.
 *
 * @param string $html La description de l'édition.
 */
function er_oeuvre_sans_edition( $html ) {
	$paragraphes = preg_split( '/\n\s*\n|<\/p>\s*/u', trim( (string) $html ) );
	$garde       = array();
	foreach ( $paragraphes as $p ) {
		$nu = trim( wp_strip_all_tags( (string) $p ) );
		if ( '' === $nu ) {
			continue;
		}
		$propre = mb_strlen( $nu, 'UTF-8' ) < 160 && preg_match( '/\b(traduit|traduction|traduits|préface|préfacé|postface|collection|édition|éditions|ISBN|\d+\s*(p\.|pages))/iu', $nu );
		if ( ! $propre ) {
			$garde[] = trim( preg_replace( '/^<p[^>]*>/u', '', trim( (string) $p ) ) );
		}
	}
	return implode( "\n\n", $garde );
}

/**
 * « de » ou « d’ » devant un nom : « de Soljenitsyne », « d’Ivan Bounine ».
 *
 * @param string $nom Le nom.
 */
function er_oeuvre_de( $nom ) {
	$nom = html_entity_decode( (string) $nom, ENT_QUOTES, 'UTF-8' );
	return ( function_exists( 'er_continuer_voyelle' ) ? er_continuer_voyelle( $nom ) : (bool) preg_match( '/^[aeiouyàâéèêëîïôöùûüœhAEIOUYÀÂÉÈÊËÎÏÔÖÙÛÜŒ]/u', $nom ) ) ? 'd’' : 'de ';
}

/**
 * La première lettre en capitale.
 *
 * @param string $texte Le texte.
 */
function er_oeuvre_maj( $texte ) {
	$texte = (string) $texte;
	return mb_strtoupper( mb_substr( $texte, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $texte, 1, null, 'UTF-8' );
}

/**
 * Une phrase : la capitale au début, le point à la fin.
 *
 * @param string $texte Le texte.
 */
function er_oeuvre_phrase( $texte ) {
	$texte = trim( (string) $texte );
	return '' === $texte ? '' : er_oeuvre_maj( $texte ) . ( preg_match( '/[.!?…]$/u', $texte ) ? '' : '.' );
}

/**
 * Le nom d'une langue au fil d'une phrase : « En russe » → « en russe », « Anglais » → « en anglais », « Bilingue
 * russe-français » → « bilingue russe-français » (la seule initiale passe en bas de casse : « slavon d’Église »).
 *
 * @param string $nom Le nom du terme.
 */
function er_oeuvre_en_langue( $nom ) {
	$nom = html_entity_decode( trim( (string) $nom ), ENT_QUOTES, 'UTF-8' );
	$bas = mb_strtolower( mb_substr( $nom, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $nom, 1, null, 'UTF-8' );
	return preg_match( '/^(en|bilingue)\b/u', $bas ) ? $bas : 'en ' . $bas;
}

// Une œuvre sans deuxième édition en ligne n'a pas de page : son adresse mène au livre, ou nulle part.
add_action(
	'template_redirect',
	function () {
		if ( ! is_tax( 'er_oeuvre' ) ) {
			return;
		}
		$o        = get_queried_object();
		$editions = $o instanceof WP_Term ? er_oeuvre_page_editions( $o->term_id ) : array();
		if ( 1 === count( $editions ) ) {
			wp_safe_redirect( get_permalink( $editions[0] ), 302 );
			exit;
		}
		if ( ! $editions ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	},
	5
);

// Le plan du site : les œuvres qui ont leur page, et elles seules.
add_filter(
	'wp_sitemaps_taxonomies_query_args',
	function ( $args, $taxonomie ) {
		if ( 'er_oeuvre' !== $taxonomie ) {
			return $args;
		}
		$termes          = get_terms( array( 'taxonomy' => 'er_oeuvre', 'hide_empty' => true ) );
		$ouvertes        = is_wp_error( $termes ) ? array() : array_values( array_filter( wp_list_pluck( array_filter( $termes, fn( $t ) => (int) $t->count >= 2 ), 'term_id' ), 'er_oeuvre_a_sa_page' ) );
		$args['include'] = $ouvertes ? $ouvertes : array( 0 );
		return $args;
	},
	10,
	2
);

/**
 * Ce qui décrit une édition sur la page de l'œuvre (editions.php) : sa parution (« Inculte, 2020 », '' quand on ne
 * la connaît pas) et ce qui la distingue, sans sa langue, que la page dit à part.
 *
 * @param int $e L'édition.
 * @return array{parution: string, details: string[]}
 */
function er_oeuvre_description( $e ) {
	if ( ! function_exists( 'er_editions_description' ) ) {
		return array(
			'parution' => '',
			'details'  => array(),
		);
	}
	$sienne = wp_get_post_terms( $e, 'langue', array( 'fields' => 'ids' ) );
	$d      = er_editions_description( $e, is_wp_error( $sienne ) ? array() : array_map( 'intval', $sienne ) );
	if ( __( 'Une autre édition', 'er-librairie' ) === $d['parution'] ) {
		$d['parution'] = '';
	}
	return $d;
}

/**
 * La bande : les couvertures de toutes ses éditions, côte à côte, avec leur langue et leur éditeur.
 *
 * @param int[] $editions Les éditions.
 */
function er_oeuvre_page_bande( $editions ) {
	$figures = '';
	foreach ( array_slice( $editions, 0, 4 ) as $e ) {
		$p      = wc_get_product( $e );
		$image  = function_exists( 'er_carte_couverture' ) ? er_carte_couverture( $p, '(max-width: 781px) 40vw, 280px' ) : get_the_post_thumbnail( $e, 'large' );
		$langue = wp_get_post_terms( $e, 'langue', array( 'fields' => 'names' ) );
		$langue = $langue && ! is_wp_error( $langue ) ? (string) $langue[0] : '';
		$d      = er_oeuvre_description( $e );
		$figures .= '<figure class="er-oeuvre-couv"><a href="' . esc_url( get_permalink( $e ) ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>'
			. '<figcaption>' . ( '' !== $langue ? '<span class="er-oeuvre-couv__langue">' . esc_html( $langue ) . '</span>' : '' )
			. ( '' !== $d['parution'] ? '<span class="er-oeuvre-couv__edition">' . er_oeuvre_lang( esc_html( $d['parution'] ) ) . '</span>' : '' ) . '</figcaption></figure>';
	}
	return '<section class="er-fiche-bande er-oeuvre-bande alignfull" aria-label="' . esc_attr__( 'Les éditions', 'er-librairie' ) . '"><div class="er-oeuvre-couvs">' . $figures . '</div></section>';
}

/**
 * La tête : « Une œuvre de … », le titre, le titre original, la première parution, les éditions, le bouton.
 *
 * @param WP_Term   $o        L'œuvre.
 * @param WP_Term[] $auteurs  Ses auteurs.
 * @param int[]     $editions Ses éditions.
 */
function er_oeuvre_page_tete( $o, $auteurs, $editions ) {
	$nom      = html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' );
	$liens    = array();
	foreach ( $auteurs as $a ) {
		$lien    = get_term_link( $a );
		$liens[] = '<a href="' . esc_url( is_wp_error( $lien ) ? '' : $lien ) . '">' . er_oeuvre_lang( esc_html( html_entity_decode( $a->name, ENT_QUOTES, 'UTF-8' ) ) ) . '</a>';
	}
	$original = '';
	foreach ( array( 'er_titre_ru', 'er_titre_original' ) as $cle ) {
		$t = trim( (string) get_term_meta( $o->term_id, $cle, true ) );
		if ( '' !== $t && $t !== $nom ) {
			$original = $t;
			break;
		}
	}
	$annee   = (string) get_term_meta( $o->term_id, 'er_premiere_parution', true );
	$langues = array();
	foreach ( $editions as $e ) {
		$l = wp_get_post_terms( $e, 'langue', array( 'fields' => 'names' ) );
		if ( $l && ! is_wp_error( $l ) ) {
			$langues[] = er_oeuvre_en_langue( $l[0] );
		}
	}
	$langues = array_values( array_unique( $langues ) );
	$lignes  = array();
	if ( preg_match( '/^\d{4}$/', $annee ) ) {
		/* translators: %s: l'année. */
		$lignes[] = sprintf( __( 'Paru pour la première fois en %s.', 'er-librairie' ), $annee );
	}
	$n        = count( $editions );
	$lignes[] = sprintf(
		/* translators: 1: le nombre d'éditions, 2: leurs langues. */
		_n( '%1$s édition à la librairie%2$s.', '%1$s éditions à la librairie%2$s.', $n, 'er-librairie' ),
		function_exists( 'er_continuer_nombre' ) ? er_continuer_maj( er_continuer_nombre( $n, true ) ) : (string) $n,
		$langues ? ', ' . er_oeuvre_liste( $langues ) : ''
	);
	return '<div class="er-fiche-tete er-oeuvre-tete alignfull">'
		. ( $liens ? '<p class="er-oeuvre-sur">' . esc_html__( 'Une œuvre', 'er-librairie' ) . ' ' . er_oeuvre_de( $auteurs[0]->name ) . er_oeuvre_liste( $liens ) . '</p>' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput -- les liens sont échappés plus haut.
		. '<h1 class="er-fiche-titre">' . er_oeuvre_lang( esc_html( wptexturize( $nom ) ) ) . '</h1>'
		. ( '' !== $original ? '<p class="er-oeuvre-original">' . er_oeuvre_lang( esc_html( $original ) ) . '</p>' : '' )
		. '<p class="er-oeuvre-ligne">' . esc_html( implode( ' ', $lignes ) ) . '</p>'
		. '<a class="er-oeuvre-choisir" href="#editions">' . esc_html__( 'Choisir une édition', 'er-librairie' ) . '</a>'
		. '</div>';
}

/**
 * Le triptyque : la présentation (celle de l'œuvre, sinon la quatrième d'une de ses éditions) et les repères.
 *
 * @param WP_Term   $o        L'œuvre.
 * @param WP_Term[] $auteurs  Ses auteurs.
 * @param int[]     $editions Ses éditions.
 */
function er_oeuvre_page_triptyque( $o, $auteurs, $editions ) {
	$texte = trim( (string) $o->description );
	if ( '' === $texte ) {
		foreach ( $editions as $e ) {
			$texte = er_oeuvre_sans_edition( (string) get_post_field( 'post_content', $e ) );
			if ( '' !== $texte ) {
				break;
			}
		}
	}
	$texte  = '' !== $texte ? wpautop( wp_kses_post( $texte ) ) : '';
	$champ  = fn( $libelle, $valeur ) => '' === $valeur ? '' : '<p class="er-fiche-champ"><span class="er-fiche-champ__libelle">' . esc_html( $libelle ) . '</span>' . $valeur . '</p>';
	$meta   = fn( $cle ) => trim( (string) get_term_meta( $o->term_id, $cle, true ) );
	$noms   = array();
	foreach ( $auteurs as $a ) {
		$lien   = get_term_link( $a );
		$noms[] = '<a href="' . esc_url( is_wp_error( $lien ) ? '' : $lien ) . '">' . er_oeuvre_lang( esc_html( html_entity_decode( $a->name, ENT_QUOTES, 'UTF-8' ) ) ) . '</a>';
	}
	$rayons = array();
	foreach ( $editions as $e ) {
		foreach ( (array) wp_get_post_terms( $e, 'product_cat' ) as $r ) {
			if ( $r instanceof WP_Term && ! isset( $rayons[ $r->term_id ] ) ) {
				$lien                   = get_term_link( $r );
				$rayons[ $r->term_id ] = '<a href="' . esc_url( is_wp_error( $lien ) ? '' : $lien ) . '">' . esc_html( html_entity_decode( $r->name, ENT_QUOTES, 'UTF-8' ) ) . '</a>';
			}
		}
	}
	$qid = $meta( 'er_wikidata' );
	$bnf = $meta( 'er_bnf' );
	$n   = count( $editions );
	$infos = $champ( _n( 'Auteur', 'Auteurs', max( 1, count( $noms ) ), 'er-librairie' ), implode( ', ', $noms ) )
		. $champ( __( 'Titre russe', 'er-librairie' ), $meta( 'er_titre_ru' ) !== html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' ) ? er_oeuvre_lang( esc_html( $meta( 'er_titre_ru' ) ) ) : '' )
		. $champ( __( 'Titre original', 'er-librairie' ), esc_html( $meta( 'er_titre_original' ) ) )
		. $champ( __( 'Titre anglais', 'er-librairie' ), esc_html( $meta( 'er_titre_en' ) ) )
		. $champ( __( 'Langue originale', 'er-librairie' ), esc_html( $meta( 'er_langue_originale' ) ) )
		. $champ( __( 'Première parution', 'er-librairie' ), preg_match( '/^\d{4}$/', $meta( 'er_premiere_parution' ) ) ? esc_html( $meta( 'er_premiere_parution' ) ) : '' )
		. $champ( __( 'Éditions', 'er-librairie' ), esc_html( sprintf( /* translators: %d: le nombre d'éditions. */ _n( '%d à la librairie', '%d à la librairie', $n, 'er-librairie' ), $n ) ) )
		. $champ( __( 'Rayon', 'er-librairie' ), implode( ', ', array_slice( $rayons, 0, 4 ) ) )
		. $champ( __( 'Wikidata', 'er-librairie' ), '' !== $qid ? '<a href="' . esc_url( 'https://www.wikidata.org/wiki/' . $qid ) . '">' . esc_html( $qid ) . '</a>' : '' )
		. $champ( __( 'BnF', 'er-librairie' ), '' !== $bnf ? '<a href="' . esc_url( 'https://catalogue.bnf.fr/ark:/12148/' . $bnf ) . '">' . esc_html( $bnf ) . '</a>' : '' );
	return '<div class="er-fiche-triptyque er-oeuvre-triptyque alignfull">'
		. '<div class="er-fiche-gauche"></div>'
		. '<div class="er-fiche-milieu">' . ( '' !== $texte ? '<div class="er-fiche-resume">' . $texte . '</div>' : '' ) . '</div>'
		. '<div class="er-fiche-droite"><div class="er-fiche-infos">' . $infos . '</div>'
		. '<p class="er-fiche-retrait">' . esc_html__( 'Chaque édition se demande aussi à la librairie, 11, rue de la Montagne-Sainte-Geneviève, du mardi au samedi.', 'er-librairie' ) . '</p></div>'
		. '</div>';
}

/**
 * « Les éditions » : un module par édition, comme « Le texte russe » sur la page d'un livre ; puis les autres œuvres
 * de l'auteur.
 *
 * @param WP_Term   $o        L'œuvre.
 * @param WP_Term[] $auteurs  Ses auteurs.
 * @param int[]     $editions Ses éditions.
 */
function er_oeuvre_page_editions_html( $o, $auteurs, $editions ) {
	$modules = '';
	$textes  = function_exists( 'er_fiche_textes' ) ? er_fiche_textes() : array();
	foreach ( $editions as $k => $e ) {
		$p       = wc_get_product( $e );
		$langue  = wp_get_post_terms( $e, 'langue', array( 'fields' => 'names' ) );
		$langue  = $langue && ! is_wp_error( $langue ) ? (string) $langue[0] : '';
		$d       = er_oeuvre_description( $e );
		$bouts   = array();
		$sorte   = (string) get_post_meta( $e, 'er_texte', true );
		if ( isset( $textes[ $sorte ] ) ) {
			$bouts[] = 'extraits' === $sorte ? __( 'des extraits', 'er-librairie' ) : sprintf( /* translators: %s: intégral, abrégé. */ __( 'texte %s', 'er-librairie' ), mb_strtolower( $textes[ $sorte ] ) );
		}
		if ( function_exists( 'er_personnes_du_livre' ) ) {
			$trad = wp_list_pluck( er_personnes_du_livre( $e, 'er_traduction' ), 'name' );
			if ( $trad ) {
				/* translators: %s: les traducteurs. */
				$bouts[] = sprintf( __( 'traduit par %s', 'er-librairie' ), er_oeuvre_liste( array_map( fn( $t ) => html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ), $trad ) ) );
			}
		}
		$pages = (int) get_post_meta( $e, 'er_pages', true );
		if ( $pages ) {
			/* translators: %d: le nombre de pages. */
			$bouts[] = sprintf( __( '%d pages', 'er-librairie' ), $pages );
		}
		// « Paru chez Fayard en 2014. » ; puis ce qui distingue l'édition : sa collection, son format, d'occasion, le
		// texte, la traduction, les pages.
		$ed      = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $e ) : array( 'termes' => array(), 'texte' => '' );
		$editeur = $ed['termes'] ? html_entity_decode( $ed['termes'][0]->name, ENT_QUOTES, 'UTF-8' ) : trim( (string) $ed['texte'] );
		$annee   = function_exists( 'er_nouveaute_annee' ) ? (int) er_nouveaute_annee( $e ) : 0;
		$paru    = '' === $editeur ? '' : ( $annee
			/* translators: 1: l'éditeur, 2: l'année. */
			? sprintf( __( 'Paru chez %1$s en %2$d.', 'er-librairie' ), $editeur, $annee )
			/* translators: %s: l'éditeur. */
			: sprintf( __( 'Paru chez %s.', 'er-librairie' ), $editeur ) );
		$details = array_values( array_filter( $d['details'] ?? array(), fn( $x ) => false === mb_stripos( er_oeuvre_en_langue( $langue ), mb_strtolower( (string) $x, 'UTF-8' ) ) ) );
		$reste   = array_merge( $details, $bouts );
		$ligne   = trim( $paru . ( $reste ? ' ' . er_oeuvre_phrase( implode( ', ', $reste ) ) : '' ) );
		$titre   = '' !== $langue ? er_oeuvre_maj( er_oeuvre_en_langue( $langue ) ) : ( '' !== $d['parution'] ? $d['parution'] : html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ) );
		$id_titre = 'er-oeuvre-edition-' . ( $k + 1 );
		$modules .= '<section class="er-pl-module er-pl-module--vedette er-oeuvre-edition' . ( 0 === $k ? ' er-pl-module--fond' : '' ) . '" aria-labelledby="' . esc_attr( $id_titre ) . '"><div class="er-pl-module__g">'
			. '<div class="er-pl-module__tete"><p class="er-pl-module__sur">' . esc_html__( 'Une édition', 'er-librairie' ) . '</p>'
			. '<h3 class="er-pl-module__titre" id="' . esc_attr( $id_titre ) . '">' . er_oeuvre_lang( esc_html( $titre ) ) . '</h3>'
			. ( '' !== $ligne ? '<p class="er-pl-module__ligne">' . er_oeuvre_lang( esc_html( $ligne ) ) . '</p>' : '' )
			. '</div><div class="er-pl-module__corps">' . ( function_exists( 'er_continuer_vedette' ) ? er_continuer_vedette( $e ) : '' ) . '</div></div></section>';
	}

	// Les autres œuvres de l'auteur : une de leurs éditions, la page de l'œuvre si elle en a une.
	$autres = '';
	if ( $auteurs && function_exists( 'er_continuer_vignette' ) ) {
		$vues = array();
		$ids  = get_posts(
			array(
				'post_type'   => 'product',
				'post_status' => 'publish',
				'numberposts' => 60,
				'fields'      => 'ids',
				'lang'        => '',
				'tax_query'   => array( array( 'taxonomy' => 'auteur', 'terms' => array( (int) $auteurs[0]->term_id ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$ordre = array( 'francais' => 0, 'bilingue-russe-francais' => 1, 'russe' => 2 );
		foreach ( $ids as $autre ) {
			$ao = er_oeuvre_du_livre( (int) $autre );
			$k  = $ao ? 'o' . $ao->term_id : 'l' . $autre;
			$p  = wc_get_product( (int) $autre );
			if ( ( $ao && (int) $ao->term_id === (int) $o->term_id ) || ! $p || ! $p->is_visible() ) {
				continue;
			}
			$l    = wp_get_post_terms( (int) $autre, 'langue', array( 'fields' => 'slugs' ) );
			$rang = array( $p->is_in_stock() ? 0 : 1, $ordre[ $l && ! is_wp_error( $l ) ? $l[0] : '' ] ?? 3, (int) $autre );
			if ( ! isset( $vues[ $k ] ) || $rang < $vues[ $k ] ) {
				$vues[ $k ] = $rang;
			}
		}
		uasort( $vues, fn( $a, $b ) => $a <=> $b );
		$items = implode( '', array_map( fn( $r ) => er_continuer_vignette( $r[2] ), array_slice( array_values( $vues ), 0, 4 ) ) );
		if ( '' !== $items ) {
			$lien    = get_term_link( $auteurs[0] );
			$autres  = '<section class="er-pl-module er-pl-module--vignettes er-oeuvre-autres" aria-labelledby="er-oeuvre-autres"><div class="er-pl-module__g">'
				. '<div class="er-pl-module__tete"><p class="er-pl-module__sur">' . esc_html__( 'Du même auteur', 'er-librairie' ) . '</p>'
				. '<h3 class="er-pl-module__titre" id="er-oeuvre-autres">' . esc_html( __( 'Les autres œuvres', 'er-librairie' ) . ' ' . er_oeuvre_de( $auteurs[0]->name ) . html_entity_decode( $auteurs[0]->name, ENT_QUOTES, 'UTF-8' ) ) . '</h3>'
				. ( is_wp_error( $lien ) ? '' : '<p class="er-lien-fleche er-pl-module__lien"><a href="' . esc_url( $lien ) . '">' . esc_html__( 'Sa page', 'er-librairie' ) . '</a></p>' )
				. '</div><div class="er-pl-module__corps"><ul class="er-pl-vignettes">' . $items . '</ul></div></div></section>';
		}
	}
	$n = count( $editions );
	return '<section class="er-plus-loin er-oeuvre-editions alignfull" id="editions" aria-labelledby="er-oeuvre-editions-titre">'
		. '<div class="er-plus-loin__ouverture"><p class="er-plus-loin__sur">' . esc_html__( 'Les éditions', 'er-librairie' ) . '</p>'
		. '<h2 class="er-plus-loin__titre" id="er-oeuvre-editions-titre">' . esc_html__( 'Choisir une édition', 'er-librairie' ) . '</h2>'
		. '<p class="er-plus-loin__resume">' . esc_html( sprintf( /* translators: %d: le nombre d'éditions. */ _n( '%d édition de cette œuvre à la librairie.', '%d éditions de cette œuvre à la librairie, de la plus proche de vous à la plus lointaine.', $n, 'er-librairie' ), $n ) ) . '</p></div>'
		. $modules . $autres . '</section>';
}

/**
 * Les données structurées de la page : l'œuvre (Book), ses éditions (workExample) et le fil.
 *
 * @param WP_Term   $o        L'œuvre.
 * @param WP_Term[] $auteurs  Ses auteurs.
 * @param int[]     $editions Ses éditions.
 */
function er_oeuvre_page_ld( $o, $auteurs, $editions ) {
	$lien = get_term_link( $o );
	$lien = is_wp_error( $lien ) ? '' : $lien;
	$base = function_exists( 'er_oeuvre_ld' ) && $editions ? er_oeuvre_ld( $editions[0] ) : array( '@type' => 'Book' );
	$ld   = array_merge(
		array( '@context' => 'https://schema.org' ),
		$base,
		array(
			'@id'         => function_exists( 'er_id_uri' ) ? er_id_uri( 'oeuvre', $o->term_id ) : $lien,
			'url'         => $lien,
			'name'        => html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' ),
			// Les mêmes @id que sur leurs pages : la personne, chaque édition (donnees-structurees.php).
			'author'      => array_map( 'er_ld_nom', $auteurs ),
			'workExample' => array_map(
				function ( $e ) {
					$p       = wc_get_product( $e );
					$langues = function_exists( 'er_donnees_langues_livre' ) ? er_donnees_langues_livre( $e ) : array();
					$annee   = function_exists( 'er_nouveaute_annee' ) ? (int) er_nouveaute_annee( $e ) : 0;
					return array_filter(
						array(
							'@type'         => 'Book',
							'@id'           => function_exists( 'er_id_uri' ) ? er_id_uri( 'livre', $e ) : get_permalink( $e ),
							'url'           => get_permalink( $e ),
							'name'          => html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ),
							'inLanguage'    => 1 === count( $langues ) ? $langues[0] : $langues,
							'isbn'          => function_exists( 'er_isbn' ) ? er_isbn( $p ) : '',
							'publisher'     => function_exists( 'er_ld_editeur' ) ? er_ld_editeur( $e ) : '',
							'datePublished' => $annee ? (string) $annee : '',
						)
					);
				},
				$editions
			),
		)
	);
	$fil = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => __( 'Librairie', 'er-librairie' ),
				'item'     => home_url( '/librairie/' ),
			),
		),
	);
	if ( $auteurs ) {
		$l                        = get_term_link( $auteurs[0] );
		$fil['itemListElement'][] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => html_entity_decode( $auteurs[0]->name, ENT_QUOTES, 'UTF-8' ),
			'item'     => is_wp_error( $l ) ? '' : $l,
		);
	}
	$fil['itemListElement'][] = array(
		'@type'    => 'ListItem',
		'position' => count( $fil['itemListElement'] ) + 1,
		'name'     => html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' ),
	);
	return '<script type="application/ld+json">' . wp_json_encode( array( $ld, $fil ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
}

/**
 * La page d'une œuvre : tout ce qui suit le fil.
 *
 * @param WP_Term $o L'œuvre.
 */
function er_oeuvre_page( $o ) {
	$editions = er_oeuvre_page_editions( $o->term_id );
	if ( count( $editions ) < 2 ) {
		return '';
	}
	$auteurs = er_oeuvre_auteurs( $o->term_id );
	return er_oeuvre_page_bande( $editions )
		. er_oeuvre_page_tete( $o, $auteurs, $editions )
		. er_oeuvre_page_triptyque( $o, $auteurs, $editions )
		. er_oeuvre_page_editions_html( $o, $auteurs, $editions )
		. er_oeuvre_page_ld( $o, $auteurs, $editions );
}

add_action(
	'init',
	function () {
		register_block_type(
			'er/oeuvre',
			array(
				'api_version'     => 3,
				'render_callback' => function () {
					$o = get_queried_object();
					return $o instanceof WP_Term && 'er_oeuvre' === $o->taxonomy ? er_oeuvre_page( $o ) : '';
				},
			)
		);
	}
);
