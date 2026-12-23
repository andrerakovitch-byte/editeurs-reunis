<?php
/**
 * Les exports du catalogue (22 déc. 2026, « fais les 3 », André) : ce que d'autres systèmes téléchargent, à des
 * adresses stables, /donnees/<nom>.<format>.
 *
 * - livres, oeuvres, personnes, traductions : en CSV (RFC 4180, UTF-8, virgules) et en JSON, tirés de donnees.php
 *   (et de traductions.php) ;
 * - unimarc.xml : les livres en UNIMARC (MARCXML), pour les catalogues des bibliothèques (Koha, PMB, MarcEdit) ;
 * - onix.xml : les titres d'YMCA-Press qui ont un ISBN, en ONIX 3.0, pour le commerce du livre (Dilicom, Electre) ;
 * - wikidata.txt : les éditions d'YMCA-Press à créer dans Wikidata, en QuickStatements, pour celles dont l'œuvre a
 *   son identifiant (validé dans Livres › Identifiants) ; les autres sont dites en commentaire ;
 * - index.json : la liste de ces fichiers.
 *
 * Chaque fichier est écrit dans uploads/er-donnees/ à la première demande, et refait dès qu'un livre, une œuvre, une
 * personne ou un éditeur change (er_donnees_version). Seulement ce que le site montre déjà au public (donnees.php).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_WIKIDATA_YMCA_PRESS = 'Q4195152';

/**
 * Les exports : nom.format → description.
 *
 * @return array<string,string>
 */
function er_exports_liste() {
	return array(
		'livres.csv'     => __( 'Les livres (éditions) : titre, auteurs, traducteurs, éditeur, année, ISBN, langue, œuvre, prix, disponibilité.', 'er-librairie' ),
		'livres.json'    => __( 'Les livres, en JSON, avec leur présentation.', 'er-librairie' ),
		'oeuvres.csv'    => __( 'Les œuvres : titres, auteurs, première parution, Wikidata, BnF, éditions.', 'er-librairie' ),
		'oeuvres.json'   => __( 'Les œuvres, en JSON.', 'er-librairie' ),
		'personnes.csv'  => __( 'Les personnes : noms, dates, livres et rencontres, Wikidata, BnF, VIAF, IdRef, ISNI.', 'er-librairie' ),
		'personnes.json' => __( 'Les personnes, en JSON.', 'er-librairie' ),
		'traductions.csv'  => __( 'Les traductions : le texte d’une œuvre dans une langue, ses traducteurs, ses éditions (le modèle IFLA LRM).', 'er-librairie' ),
		'traductions.json' => __( 'Les traductions, en JSON.', 'er-librairie' ),
		'unimarc.xml'    => __( 'Les livres en UNIMARC (MARCXML), pour les catalogues des bibliothèques.', 'er-librairie' ),
		'onix.xml'       => __( 'Les titres d’YMCA-Press en ONIX 3.0, pour le commerce du livre.', 'er-librairie' ),
		'wikidata.txt'   => __( 'Les éditions d’YMCA-Press à créer dans Wikidata (QuickStatements).', 'er-librairie' ),
	);
}

/* Les adresses ---------------------------------------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		add_rewrite_rule( '^donnees/([a-z-]+)\.(csv|json|xml|txt)$', 'index.php?er_export=$matches[1].$matches[2]', 'top' );
		add_rewrite_rule( '^donnees/?$', 'index.php?er_export=index.json', 'top' );
	}
);
add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'er_export';
		return $vars;
	}
);

// Ce qui change un export le rend périmé.
foreach ( array( 'save_post_product', 'deleted_post', 'edited_term', 'created_term', 'delete_term' ) as $crochet ) {
	add_action(
		$crochet,
		function () {
			update_option( 'er_donnees_version', time(), false );
		}
	);
}

add_action(
	'template_redirect',
	function () {
		$nom = (string) get_query_var( 'er_export' );
		if ( '' === $nom ) {
			return;
		}
		if ( 'index.json' !== $nom && ! isset( er_exports_liste()[ $nom ] ) ) {
			return;
		}
		$types = array(
			'csv'  => 'text/csv; charset=utf-8',
			'json' => 'application/json; charset=utf-8',
			'xml'  => 'application/xml; charset=utf-8',
			'txt'  => 'text/plain; charset=utf-8',
		);
		$ext   = pathinfo( $nom, PATHINFO_EXTENSION );
		if ( 'index.json' === $nom ) {
			$corps = er_exports_index();
		} else {
			$fichier = er_exports_fichier( $nom );
			$corps   = '' !== $fichier ? (string) file_get_contents( $fichier ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		status_header( 200 );
		header( 'Content-Type: ' . $types[ $ext ] );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Cache-Control: public, max-age=3600' );
		if ( 'json' !== $ext ) {
			header( 'Content-Disposition: inline; filename="' . $nom . '"' );
		}
		echo $corps; // phpcs:ignore WordPress.Security.EscapeOutput -- un fichier de données, construit et échappé plus bas.
		exit;
	},
	0
);

/**
 * La liste des exports, en JSON : pour chacun son adresse et ce qu'il contient.
 */
function er_exports_index() {
	$liste = array();
	foreach ( er_exports_liste() as $nom => $description ) {
		$liste[] = array(
			'nom'         => $nom,
			'url'         => home_url( '/donnees/' . $nom ),
			'description' => $description,
		);
	}
	return wp_json_encode(
		array(
			'site'    => home_url( '/' ),
			'editeur' => 'Les Éditeurs réunis',
			'fichiers' => $liste,
		),
		JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
	);
}

/**
 * Le chemin d'un export, à jour : écrit s'il manque ou si le catalogue a changé depuis.
 *
 * @param string $nom    Le nom (livres.csv…).
 * @param bool   $forcer Le refaire.
 * @return string Le chemin, '' en cas d'échec.
 */
function er_exports_fichier( $nom, $forcer = false ) {
	$envoi = wp_upload_dir();
	if ( ! empty( $envoi['error'] ) ) {
		return '';
	}
	$dossier = trailingslashit( $envoi['basedir'] ) . 'er-donnees';
	$fichier = $dossier . '/' . $nom;
	// Le catalogue a changé, ou le code qui écrit les fichiers (un déploiement) : à refaire.
	$version = max( (int) get_option( 'er_donnees_version', 0 ), (int) filemtime( __FILE__ ), (int) filemtime( __DIR__ . '/donnees.php' ) );
	if ( ! $forcer && is_readable( $fichier ) && filemtime( $fichier ) >= $version ) {
		return $fichier;
	}
	// Un seul à la fois : les autres reçoivent la version d'avant, s'il y en a une.
	if ( get_transient( 'er_export_verrou_' . $nom ) && is_readable( $fichier ) ) {
		return $fichier;
	}
	set_transient( 'er_export_verrou_' . $nom, 1, 300 );
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	wp_mkdir_p( $dossier );
	$corps = er_exports_construire( $nom );
	$ok    = '' !== $corps && false !== file_put_contents( $fichier . '.tmp', $corps ) && rename( $fichier . '.tmp', $fichier ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	delete_transient( 'er_export_verrou_' . $nom );
	return $ok || is_readable( $fichier ) ? $fichier : '';
}

/**
 * Le contenu d'un export.
 *
 * @param string $nom Le nom.
 */
function er_exports_construire( $nom ) {
	list( $quoi, $format ) = explode( '.', $nom ) + array( '', '' );
	switch ( $quoi ) {
		case 'livres':
			$lignes = array_map( 'er_donnees_livre', er_exports_livres() );
			return 'csv' === $format ? er_exports_csv( array_map( 'er_exports_ligne_livre', $lignes ) ) : er_exports_json( $lignes );
		case 'oeuvres':
			$lignes = array_map( 'er_donnees_oeuvre', er_exports_oeuvres() );
			return 'csv' === $format ? er_exports_csv( array_map( 'er_exports_ligne_oeuvre', $lignes ) ) : er_exports_json( $lignes );
		case 'personnes':
			$lignes = array_map( 'er_donnees_personne', er_exports_personnes() );
			return 'csv' === $format ? er_exports_csv( array_map( 'er_exports_ligne_personne', $lignes ) ) : er_exports_json( $lignes );
		case 'traductions':
			$lignes = function_exists( 'er_trad_toutes' ) ? array_map( 'er_trad_donnees', er_trad_toutes() ) : array();
			return 'csv' === $format ? er_exports_csv( array_map( 'er_exports_ligne_traduction', $lignes ) ) : er_exports_json( $lignes );
		case 'unimarc':
			return er_exports_unimarc( array_map( 'er_donnees_livre', er_exports_livres() ) );
		case 'onix':
			return er_exports_onix( array_filter( array_map( 'er_donnees_livre', er_exports_livres() ), 'er_exports_est_ymca' ) );
		case 'wikidata':
			return er_exports_quickstatements( array_filter( array_map( 'er_donnees_livre', er_exports_livres() ), 'er_exports_est_ymca' ) );
	}
	return '';
}

/* Ce qu'on exporte ----------------------------------------------------------------------------------------------- */

/**
 * Les livres publiés et visibles, hors calendriers et objets, dans l'ordre de leur identifiant.
 *
 * @return int[]
 */
function er_exports_livres() {
	$ids = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'lang'        => '',
		)
	);
	return array_values(
		array_filter(
			array_map( 'intval', $ids ),
			function ( $id ) {
				$p = wc_get_product( $id );
				if ( ! $p || ! $p->is_visible() || $p->get_meta( 'er_evenement' ) ) {
					return false;
				}
				return ! ( function_exists( 'er_nature_du_livre' ) && er_nature_hors_livre( er_nature_du_livre( $id ) ) );
			}
		)
	);
}

/**
 * Les œuvres qui ont au moins une édition publiée.
 *
 * @return WP_Term[]
 */
function er_exports_oeuvres() {
	$termes = get_terms(
		array(
			'taxonomy'   => 'er_oeuvre',
			'hide_empty' => true,
			'orderby'    => 'term_id',
		)
	);
	return is_wp_error( $termes ) ? array() : $termes;
}

/**
 * Les personnes qui ont une page (un livre, un rôle ou un contenu).
 *
 * @return WP_Term[]
 */
function er_exports_personnes() {
	$termes = get_terms(
		array(
			'taxonomy'   => 'auteur',
			'hide_empty' => false,
			'orderby'    => 'term_id',
		)
	);
	return is_wp_error( $termes ) ? array() : $termes;
}

/**
 * Un livre d'YMCA-Press.
 *
 * @param array $d Le livre (er_donnees_livre).
 */
function er_exports_est_ymca( $d ) {
	return ! empty( $d['editeur']['nom'] ) && false !== stripos( remove_accents( $d['editeur']['nom'] ), 'ymca' );
}

/* CSV et JSON ---------------------------------------------------------------------------------------------------- */

/**
 * Des lignes (tableaux associatifs) en CSV : l'en-tête, puis une ligne par élément.
 *
 * @param array[] $lignes Les lignes.
 */
function er_exports_csv( $lignes ) {
	if ( ! $lignes ) {
		return "\n";
	}
	$flux = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fputcsv( $flux, array_keys( reset( $lignes ) ), ',', '"', '' );
	foreach ( $lignes as $ligne ) {
		fputcsv( $flux, array_map( fn( $v ) => is_bool( $v ) ? ( $v ? '1' : '0' ) : (string) $v, array_values( $ligne ) ), ',', '"', '' );
	}
	rewind( $flux );
	$csv = stream_get_contents( $flux );
	fclose( $flux ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return (string) $csv;
}

/**
 * Des éléments en JSON.
 *
 * @param array $elements Les éléments.
 */
function er_exports_json( $elements ) {
	return wp_json_encode( array_values( $elements ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "\n";
}

/**
 * Des personnes, en une case : « Nom ; Nom ».
 *
 * @param array  $personnes Les personnes (er_donnees_personne_courte).
 * @param string $cle       nom ou wikidata.
 */
function er_exports_noms( $personnes, $cle = 'nom' ) {
	return implode( ' ; ', array_filter( wp_list_pluck( (array) $personnes, $cle ) ) );
}

/**
 * Un livre en ligne de CSV.
 *
 * @param array $d Le livre.
 */
function er_exports_ligne_livre( $d ) {
	return array(
		'id'                => $d['id'],
		'uri'               => $d['uri'] ?? '',
		'url'               => $d['url'],
		'titre'             => $d['titre'],
		'titre_fr'          => $d['titre_fr'],
		'auteurs'           => er_exports_noms( $d['auteurs'] ),
		'auteurs_wikidata'  => er_exports_noms( $d['auteurs'], 'wikidata' ),
		'traducteurs'       => er_exports_noms( $d['traducteurs'] ),
		'direction'         => er_exports_noms( $d['direction'] ),
		'illustrateurs'     => er_exports_noms( $d['illustrateurs'] ),
		'editeur'           => $d['editeur']['nom'] ?? '',
		'collection'        => $d['collection'],
		'annee'             => $d['annee'] ?? '',
		'isbn'              => $d['isbn'],
		'sans_isbn'         => ! empty( $d['sans_isbn'] ),
		'pages'             => $d['pages'] ?? '',
		'format'            => $d['format'],
		'langues'           => implode( ' ; ', $d['langues'] ),
		'texte'             => $d['texte'],
		'oeuvre_id'         => $d['oeuvre']['id'] ?? '',
		'oeuvre_titre'      => $d['oeuvre']['titre'] ?? '',
		'oeuvre_url'        => $d['oeuvre']['url'] ?? '',
		'oeuvre_wikidata'   => $d['oeuvre']['wikidata'] ?? '',
		'traduction'        => $d['traduction']['nom'] ?? '',
		'traduction_uri'    => $d['traduction']['uri'] ?? '',
		'rayons'            => implode( ' ; ', $d['rayons'] ),
		'sujets'            => implode( ' ; ', $d['sujets'] ),
		'prix'              => null === $d['prix'] ? '' : number_format( (float) $d['prix'], 2, '.', '' ),
		'devise'            => $d['devise'],
		'disponibilite'     => $d['disponibilite'],
		'etat'              => $d['etat'],
		'image'             => $d['image'],
		'modifie'           => $d['modifie'],
	);
}

/**
 * Une œuvre en ligne de CSV.
 *
 * @param array $d L'œuvre.
 */
function er_exports_ligne_oeuvre( $d ) {
	return array(
		'id'                => $d['id'],
		'uri'               => $d['uri'] ?? '',
		'titre'             => $d['titre'],
		'url'               => $d['url'],
		'titre_ru'          => $d['titre_ru'],
		'titre_en'          => $d['titre_en'],
		'titre_original'    => $d['titre_original'],
		'langue_originale'  => $d['langue_originale'],
		'premiere_parution' => $d['premiere_parution'] ?? '',
		'auteurs'           => er_exports_noms( $d['auteurs'] ),
		'auteurs_wikidata'  => er_exports_noms( $d['auteurs'], 'wikidata' ),
		'wikidata'          => $d['wikidata'],
		'bnf'               => $d['bnf'],
		'editions'          => implode( ' ; ', $d['editions'] ),
	);
}

/**
 * Une traduction en ligne de CSV.
 *
 * @param array $d La traduction (er_trad_donnees).
 */
function er_exports_ligne_traduction( $d ) {
	return array(
		'id'                    => $d['id'],
		'uri'                   => $d['uri'],
		'nom'                   => $d['nom'],
		'oeuvre'                => $d['oeuvre']['titre'] ?? '',
		'oeuvre_uri'            => $d['oeuvre']['uri'] ?? '',
		'langues'               => implode( '+', $d['langues'] ),
		'texte_original'        => $d['original'],
		'texte'                 => $d['texte'],
		'traducteurs'           => er_exports_noms( $d['traducteurs'] ),
		'traducteurs_wikidata'  => er_exports_noms( $d['traducteurs'], 'wikidata' ),
		'editions'              => implode( '|', wp_list_pluck( $d['editions'], 'uri' ) ),
	);
}

/**
 * Une personne en ligne de CSV.
 *
 * @param array $d La personne.
 */
function er_exports_ligne_personne( $d ) {
	return array(
		'id'             => $d['id'],
		'uri'            => $d['uri'] ?? '',
		'nom'            => $d['nom'],
		'url'            => $d['url'],
		'nom_russe'      => $d['nom_russe'],
		'graphies'       => implode( ' ; ', $d['graphies'] ),
		'qualite'        => $d['qualite'],
		'naissance'      => $d['naissance'],
		'lieu_naissance' => $d['lieu_naissance'],
		'mort'           => $d['mort'],
		'lieu_mort'      => $d['lieu_mort'],
		'livres'         => $d['livres'],
		'rencontres'     => $d['rencontres'] ?? 0,
		'wikidata'       => $d['wikidata'],
		'bnf'            => $d['bnf'],
		'viaf'           => $d['viaf'],
		'idref'          => $d['idref'],
		'isni'           => $d['isni'],
	);
}

/* Les noms et les langues des catalogues ------------------------------------------------------------------------ */

/**
 * Un nom en deux parties pour un catalogue : la partie qui sert de vedette (le nom de famille, avec sa particule), et
 * ce qui la précède (« Alexandre Soljenitsyne » → Soljenitsyne, Alexandre ; « Maurice de Gandillac » → de Gandillac,
 * Maurice). Un nom de duo, de saint ou d'un seul mot reste entier.
 *
 * @param string $nom Le nom.
 * @return array{0:string,1:string} La vedette, puis le reste.
 */
function er_exports_nom_inverse( $nom ) {
	$nom = trim( (string) preg_replace( '/\s+/u', ' ', (string) $nom ) );
	if ( false !== strpos( $nom, ' et ' ) || preg_match( '/^(saint|sainte)\s/iu', $nom ) || false === strpos( $nom, ' ' ) ) {
		return array( $nom, '' );
	}
	if ( preg_match( '/^(.+?)\s+((?:de|d’|d\'|du|des|von|van|der|den|di|da|del|della|le|la)\s.+)$/u', $nom, $m ) ) {
		return array( $m[2], $m[1] );
	}
	$mots = explode( ' ', $nom );
	$cle  = array_pop( $mots );
	return array( $cle, implode( ' ', $mots ) );
}

/**
 * Le code ISO 639-2/B d'une langue (UNIMARC 101, ONIX) : fre, rus, eng…
 *
 * @param string $code Le code BCP 47 (fr, ru…).
 */
function er_exports_langue_639( $code ) {
	$codes = array(
		'fr' => 'fre',
		'ru' => 'rus',
		'en' => 'eng',
		'de' => 'ger',
		'it' => 'ita',
		'uk' => 'ukr',
		'cu' => 'chu',
	);
	return $codes[ $code ] ?? 'und';
}

/* UNIMARC ------------------------------------------------------------------------------------------------------ */

/**
 * Les livres en UNIMARC, dans l'enveloppe MARCXML (http://www.loc.gov/MARC21/slim) que lisent Koha, PMB et MarcEdit.
 *
 * @param array[] $livres Les livres (er_donnees_livre).
 */
function er_exports_unimarc( $livres ) {
	$x = new XMLWriter();
	$x->openMemory();
	$x->setIndent( true );
	$x->startDocument( '1.0', 'UTF-8' );
	$x->writeComment( ' UNIMARC (notices bibliographiques), Les Éditeurs réunis : ' . home_url( '/donnees/unimarc.xml' ) . ' ' );
	$x->startElement( 'collection' );
	$x->writeAttribute( 'xmlns', 'http://www.loc.gov/MARC21/slim' );
	foreach ( $livres as $d ) {
		er_exports_unimarc_notice( $x, $d );
	}
	$x->endElement();
	$x->endDocument();
	return $x->outputMemory();
}

/**
 * Une notice UNIMARC.
 *
 * @param XMLWriter $x L'écriture.
 * @param array     $d Le livre.
 */
function er_exports_unimarc_notice( $x, $d ) {
	$langue  = $d['langues'][0] ?? '';
	$cyr     = (bool) preg_match( '/\p{Cyrillic}/u', $d['titre'] );
	$champ   = function ( $tag, $ind, $sous ) use ( $x ) {
		$sous = array_filter( $sous, fn( $s ) => '' !== trim( (string) $s[1] ) );
		if ( ! $sous ) {
			return;
		}
		$x->startElement( 'datafield' );
		$x->writeAttribute( 'tag', $tag );
		$x->writeAttribute( 'ind1', $ind[0] );
		$x->writeAttribute( 'ind2', $ind[1] );
		foreach ( $sous as list( $code, $valeur ) ) {
			$x->startElement( 'subfield' );
			$x->writeAttribute( 'code', $code );
			$x->text( trim( (string) $valeur ) );
			$x->endElement();
		}
		$x->endElement();
	};
	$x->startElement( 'record' );
	// Le guide : nouvelle notice (n), texte imprimé (a), monographie (m) ; la fin, « 4500 », celle que l'enveloppe
	// MARCXML exige (le « 450 » d'UNIMARC, sa dernière position non définie à 0).
	$x->writeElement( 'leader', '     nam0 22        4500' );
	$x->startElement( 'controlfield' );
	$x->writeAttribute( 'tag', '001' );
	$x->text( 'ER' . $d['id'] );
	$x->endElement();
	$champ( '010', '  ', array( array( 'a', $d['isbn'] ), array( 'd', null !== $d['prix'] ? number_format( (float) $d['prix'], 2, '.', '' ) . ' ' . $d['devise'] : '' ) ) );
	// 100 : la date de la notice, la date de publication, la langue de catalogage (fre), l'Unicode (50), l'écriture
	// du titre (ba latin, ca cyrillique).
	$annee = $d['annee'] ? sprintf( '%04d', (int) $d['annee'] ) : '    ';
	$champ( '100', '  ', array( array( 'a', gmdate( 'Ymd' ) . 'd' . $annee . '    ' . 'u  ' . 'y0frey50      ' . ( $cyr ? 'ca' : 'ba' ) ) ) );
	$originale = $d['oeuvre'] && ! empty( $d['traducteurs'] ) ? er_exports_langue_originale( (int) $d['oeuvre']['id'] ) : '';
	$sous_101  = array_map( fn( $l ) => array( 'a', er_exports_langue_639( $l ) ), $d['langues'] );
	if ( '' !== $originale ) {
		$sous_101[] = array( 'c', er_exports_langue_639( $originale ) );
	}
	$champ( '101', array( '' !== $originale ? '1' : '0', ' ' ), $sous_101 );
	$champ( '102', '  ', array( array( 'a', er_exports_est_ymca( $d ) ? 'FR' : '' ) ) );
	$responsabilite = er_exports_noms( $d['auteurs'], 'nom' );
	$champ(
		'200',
		'1 ',
		array(
			array( 'a', $d['titre'] ),
			array( 'f', str_replace( ' ; ', ', ', $responsabilite ) ),
			/* translators: %s: les traducteurs. */
			array( 'g', $d['traducteurs'] ? sprintf( __( 'traduit par %s', 'er-librairie' ), str_replace( ' ; ', ', ', er_exports_noms( $d['traducteurs'] ) ) ) : '' ),
		)
	);
	$champ( '210', '  ', array( array( 'c', $d['editeur']['nom'] ?? '' ), array( 'd', $d['annee'] ? (string) $d['annee'] : '' ) ) );
	$champ( '215', '  ', array( array( 'a', $d['pages'] ? $d['pages'] . ' p.' : '' ) ) );
	$champ( '225', '2 ', array( array( 'a', $d['collection'] ) ) );
	$champ( '330', '  ', array( array( 'a', function_exists( 'er_donnees_court' ) ? er_donnees_court( $d['resume'], 1000 ) : $d['resume'] ) ) );
	if ( $d['oeuvre'] ) {
		$champ( '500', '10', array( array( 'a', $d['oeuvre']['titre'] ), array( 'm', '' !== $originale ? er_exports_langue_639( $d['langues'][0] ?? '' ) : '' ) ) );
	}
	foreach ( $d['sujets'] as $s ) {
		$champ( '610', '0 ', array( array( 'a', $s ) ) );
	}
	$roles = array(
		'auteurs'       => '070',
		'traducteurs'   => '730',
		'direction'     => '340',
		'illustrateurs' => '440',
	);
	$premier = true;
	foreach ( $roles as $cle => $code ) {
		foreach ( (array) $d[ $cle ] as $p ) {
			list( $vedette, $reste ) = er_exports_nom_inverse( $p['nom'] );
			$tag                     = 'auteurs' === $cle ? ( $premier ? '700' : '701' ) : '702';
			$premier                 = 'auteurs' === $cle ? false : $premier;
			$champ( $tag, ' 1', array( array( 'a', $vedette ), array( 'b', $reste ), array( '4', $code ) ) );
		}
	}
	$champ( '801', ' 0', array( array( 'a', 'FR' ), array( 'b', 'Les Éditeurs réunis' ), array( 'c', gmdate( 'Ymd' ) ) ) );
	$champ( '856', '4 ', array( array( 'u', $d['url'] ) ) );
	$x->endElement();
}

/**
 * La langue originale d'une œuvre, en code BCP 47 ('' si on ne la connaît pas).
 *
 * @param int $oeuvre L'œuvre.
 */
function er_exports_langue_originale( $oeuvre ) {
	$l = trim( (string) get_term_meta( $oeuvre, 'er_langue_originale', true ) );
	$c = '' !== $l && function_exists( 'er_ld_langue' ) ? er_ld_langue( sanitize_title( $l ) ) : '';
	return is_string( $c ) ? $c : '';
}

/* ONIX 3.0 ----------------------------------------------------------------------------------------------------- */

/**
 * Les titres d'YMCA-Press en ONIX 3.0 (référence, codes de la liste EDItEUR) : ceux qui ont un ISBN à 13 chiffres.
 *
 * @param array[] $livres Les livres d'YMCA-Press.
 */
function er_exports_onix( $livres ) {
	$x = new XMLWriter();
	$x->openMemory();
	$x->setIndent( true );
	$x->startDocument( '1.0', 'UTF-8' );
	$x->startElement( 'ONIXMessage' );
	$x->writeAttribute( 'release', '3.0' );
	$x->writeAttribute( 'xmlns', 'http://ns.editeur.org/onix/3.0/reference' );
	$x->startElement( 'Header' );
	$x->startElement( 'Sender' );
	$x->writeElement( 'SenderName', 'YMCA-Press' );
	$x->endElement();
	$x->writeElement( 'SentDateTime', gmdate( 'Ymd\THi' ) . 'Z' );
	$x->endElement();
	foreach ( $livres as $d ) {
		if ( ! preg_match( '/^97[89]\d{10}$/', (string) $d['isbn'] ) ) {
			continue;
		}
		$x->startElement( 'Product' );
		$x->writeElement( 'RecordReference', 'fr.editeursreunis.livre.' . $d['id'] );
		$x->writeElement( 'NotificationType', '03' );
		$x->startElement( 'ProductIdentifier' );
		$x->writeElement( 'ProductIDType', '15' );
		$x->writeElement( 'IDValue', $d['isbn'] );
		$x->endElement();

		$x->startElement( 'DescriptiveDetail' );
		$x->writeElement( 'ProductComposition', '00' );
		$formes = array(
			'Paperback' => 'BC',
			'Hardcover' => 'BB',
			'EBook'     => 'ED',
		);
		$forme  = function_exists( 'er_donnees_format' ) ? er_donnees_format( $d['format'] ) : '';
		$x->writeElement( 'ProductForm', $formes[ $forme ] ?? 'BA' );
		$x->startElement( 'TitleDetail' );
		$x->writeElement( 'TitleType', '01' );
		$x->startElement( 'TitleElement' );
		$x->writeElement( 'TitleElementLevel', '01' );
		$x->writeElement( 'TitleText', $d['titre'] );
		$x->endElement();
		$x->endElement();
		$n = 0;
		foreach ( array( 'auteurs' => 'A01', 'traducteurs' => 'B06', 'direction' => 'B01', 'illustrateurs' => 'A12' ) as $cle => $role ) {
			foreach ( (array) $d[ $cle ] as $p ) {
				list( $vedette, $reste ) = er_exports_nom_inverse( $p['nom'] );
				$x->startElement( 'Contributor' );
				$x->writeElement( 'SequenceNumber', (string) ++$n );
				$x->writeElement( 'ContributorRole', $role );
				$x->writeElement( 'PersonName', $p['nom'] );
				if ( '' !== $reste ) {
					$x->writeElement( 'NamesBeforeKey', $reste );
				}
				$x->writeElement( 'KeyNames', $vedette );
				$x->endElement();
			}
		}
		foreach ( $d['langues'] as $l ) {
			$x->startElement( 'Language' );
			$x->writeElement( 'LanguageRole', '01' );
			$x->writeElement( 'LanguageCode', er_exports_langue_639( $l ) );
			$x->endElement();
		}
		if ( $d['pages'] ) {
			$x->startElement( 'Extent' );
			$x->writeElement( 'ExtentType', '00' );
			$x->writeElement( 'ExtentValue', (string) $d['pages'] );
			$x->writeElement( 'ExtentUnit', '03' );
			$x->endElement();
		}
		$x->endElement();

		if ( '' !== $d['resume'] || '' !== $d['image'] ) {
			$x->startElement( 'CollateralDetail' );
			if ( '' !== $d['resume'] ) {
				$x->startElement( 'TextContent' );
				$x->writeElement( 'TextType', '03' );
				$x->writeElement( 'ContentAudience', '00' );
				$x->writeElement( 'Text', $d['resume'] );
				$x->endElement();
			}
			if ( '' !== $d['image'] ) {
				$x->startElement( 'SupportingResource' );
				$x->writeElement( 'ResourceContentType', '01' );
				$x->writeElement( 'ContentAudience', '00' );
				$x->writeElement( 'ResourceMode', '03' );
				$x->startElement( 'ResourceVersion' );
				$x->writeElement( 'ResourceForm', '02' );
				$x->writeElement( 'ResourceLink', $d['image'] );
				$x->endElement();
				$x->endElement();
			}
			$x->endElement();
		}

		$x->startElement( 'PublishingDetail' );
		$x->startElement( 'Publisher' );
		$x->writeElement( 'PublishingRole', '01' );
		$x->writeElement( 'PublisherName', $d['editeur']['nom'] ?? 'YMCA-Press' );
		$x->endElement();
		$x->writeElement( 'PublishingStatus', '04' );
		if ( $d['annee'] ) {
			$x->startElement( 'PublishingDate' );
			$x->writeElement( 'PublishingDateRole', '01' );
			$x->startElement( 'Date' );
			$x->writeAttribute( 'dateformat', '05' );
			$x->text( (string) $d['annee'] );
			$x->endElement();
			$x->endElement();
		}
		$x->endElement();

		$x->startElement( 'ProductSupply' );
		$x->startElement( 'SupplyDetail' );
		$x->startElement( 'Supplier' );
		$x->writeElement( 'SupplierRole', '09' );
		$x->writeElement( 'SupplierName', 'Les Éditeurs réunis' );
		$x->endElement();
		$dispo = array(
			'en_stock'     => '21',
			'sur_commande' => '22',
			'epuise'       => '31',
		);
		$x->writeElement( 'ProductAvailability', $dispo[ $d['disponibilite'] ] ?? '20' );
		if ( null !== $d['prix'] ) {
			$x->startElement( 'Price' );
			$x->writeElement( 'PriceType', '04' );
			$x->writeElement( 'PriceAmount', number_format( (float) $d['prix'], 2, '.', '' ) );
			$x->writeElement( 'CurrencyCode', $d['devise'] );
			$x->startElement( 'Territory' );
			$x->writeElement( 'CountriesIncluded', 'FR' );
			$x->endElement();
			$x->endElement();
		} else {
			// Sans prix (« prix à confirmer ») : « s'adresser au fournisseur » (liste 57, code 04), comme ONIX l'exige.
			$x->writeElement( 'UnpricedItemType', '04' );
		}
		$x->endElement();
		$x->endElement();
		$x->endElement();
	}
	$x->endElement();
	$x->endDocument();
	return $x->outputMemory();
}

/* Wikidata (QuickStatements) ----------------------------------------------------------------------------------- */

/**
 * Les éditions d'YMCA-Press à créer dans Wikidata, en commandes QuickStatements (v1, une instruction par ligne,
 * séparée par des tabulations) : seulement celles dont l'œuvre a son identifiant Wikidata, avec l'éditeur, la
 * langue, l'année, les pages, l'auteur et le traducteur quand ils ont le leur, et la page du site en référence. Les
 * autres sont listées en commentaire, avec ce qui leur manque.
 *
 * @param array[] $livres Les livres d'YMCA-Press.
 */
function er_exports_quickstatements( $livres ) {
	// Les éléments de Wikidata dont on a besoin : « version, édition ou traduction », YMCA-Press, les langues.
	$edition = 'Q3331189';
	// YMCA Press dans Wikidata : Q4195152 (« maison d'édition », France, editeurs-reunis.fr ; vérifié le 22 déc. 2026).
	$ymca    = (string) get_option( 'er_wikidata_ymca_press', ER_WIKIDATA_YMCA_PRESS );
	$langues = array(
		'fr' => 'Q150',
		'ru' => 'Q7737',
		'en' => 'Q1860',
		'de' => 'Q188',
		'it' => 'Q652',
		'uk' => 'Q8798',
		'cu' => 'Q35499',
	);
	$lignes   = array(
		'# Les éditions d’YMCA-Press pour Wikidata, à relire puis coller dans QuickStatements (https://quickstatements.toolforge.org/).',
		'# Tirées de ' . home_url( '/donnees/wikidata.txt' ) . ', le ' . gmdate( 'Y-m-d' ) . '.',
	);
	$manques = array();
	if ( '' === $ymca ) {
		$lignes[] = '# L’éditeur (P123) manque : l’identifiant Wikidata d’YMCA-Press n’est pas encore réglé (option er_wikidata_ymca_press).';
	}
	foreach ( $livres as $d ) {
		$oeuvre = $d['oeuvre']['wikidata'] ?? '';
		if ( '' === $oeuvre ) {
			$manques[] = '#   ' . $d['titre'] . ' (' . $d['url'] . ') : son œuvre n’a pas d’identifiant Wikidata';
			continue;
		}
		$ref      = "\tS854\t\"" . $d['url'] . '"';
		$titre    = str_replace( '"', '', $d['titre'] );
		$langue   = $d['langues'][0] ?? '';
		$etiq     = in_array( $langue, array( 'fr', 'ru', 'en' ), true ) ? $langue : 'fr';
		$lignes[] = '';
		$lignes[] = 'CREATE';
		$lignes[] = "LAST\tL" . $etiq . "\t\"" . $titre . '"';
		/* translators: %s: l'année. */
		$lignes[] = "LAST\tDfr\t\"" . ( $d['annee'] ? sprintf( __( 'édition de YMCA-Press (%s)', 'er-librairie' ), $d['annee'] ) : __( 'édition de YMCA-Press', 'er-librairie' ) ) . '"';
		$lignes[] = "LAST\tP31\t" . $edition . $ref;
		$lignes[] = "LAST\tP629\t" . $oeuvre . $ref;
		if ( '' !== $ymca ) {
			$lignes[] = "LAST\tP123\t" . $ymca . $ref;
		}
		if ( isset( $langues[ $langue ] ) ) {
			$lignes[] = "LAST\tP407\t" . $langues[ $langue ] . $ref;
			$lignes[] = "LAST\tP1476\t" . $langue . ':"' . $titre . '"' . $ref;
		}
		if ( $d['annee'] ) {
			$lignes[] = "LAST\tP577\t+" . sprintf( '%04d', (int) $d['annee'] ) . '-00-00T00:00:00Z/9' . $ref;
		}
		if ( $d['pages'] ) {
			$lignes[] = "LAST\tP1104\t" . (int) $d['pages'] . $ref;
		}
		foreach ( (array) $d['auteurs'] as $p ) {
			if ( '' !== $p['wikidata'] ) {
				$lignes[] = "LAST\tP50\t" . $p['wikidata'] . $ref;
			}
		}
		foreach ( (array) $d['traducteurs'] as $p ) {
			if ( '' !== $p['wikidata'] ) {
				$lignes[] = "LAST\tP655\t" . $p['wikidata'] . $ref;
			}
		}
		if ( '' !== $d['isbn'] ) {
			$lignes[] = '# ISBN ' . $d['isbn'] . ' : à ajouter avec ses tirets (P212), que Wikidata exige.';
		}
	}
	if ( $manques ) {
		$lignes[] = '';
		$lignes[] = '# En attente (' . count( $manques ) . ') :';
		$lignes   = array_merge( $lignes, $manques );
	}
	return implode( "\n", $lignes ) . "\n";
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Les exports, écrits tout de suite : wp er donnees ecrire [<nom>…]. Sans nom, tous.
	 *
	 * @param array $args Les noms.
	 */
	WP_CLI::add_command(
		'er donnees ecrire',
		function ( $args ) {
			foreach ( $args ? $args : array_keys( er_exports_liste() ) as $nom ) {
				if ( ! isset( er_exports_liste()[ $nom ] ) ) {
					WP_CLI::warning( 'Inconnu : ' . $nom );
					continue;
				}
				$debut   = microtime( true );
				$fichier = er_exports_fichier( $nom, true );
				WP_CLI::log( sprintf( '%-16s %s, %d octets, %.1f s', $nom, '' !== $fichier ? 'écrit' : 'ÉCHEC', '' !== $fichier ? filesize( $fichier ) : 0, microtime( true ) - $debut ) );
			}
		}
	);
}
