<?php
/**
 * Les identifiants proposés, validés dans Berdiaev (22 déc. 2026, « fais les 3 », André) : Livres › Identifiants.
 *
 * Les fiches sortent du site (wp er identifiants exporter), Wikidata est interrogé ailleurs, dans le workflow
 * (outils/catalogue/identifiants.py), et ses propositions reviennent (wp er identifiants importer) : rangées en sûres,
 * probables et à voir, elles attendent ici qu'un humain les valide. Les ISBN à revoir des notices (BnF, Sudoc :
 * notices.php) arrivent dans la même file.
 *
 * - « Valider » remplit les champs vides (Wikidata, BnF, VIAF, IdRef, ISNI, les années de naissance et de mort ; pour
 *   une œuvre, aussi sa première
 *   parution, sa langue et son titre originaux) ; une valeur déjà saisie n'est remplacée que si l'on coche sa case.
 * - « Non » est retenu (er_ident_refus) : le même candidat ne sera plus proposé pour cette fiche. La mémoire des
 *   décisions, un axe de Berdiaev.
 * - Un identifiant que porte déjà une autre œuvre n'est pas posé : c'est le signe de deux fiches pour la même œuvre,
 *   à réunir.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_IDENT_META  = 'er_ident_proposition';
const ER_IDENT_REFUS = 'er_ident_refus';

/**
 * Les champs qu'une proposition peut remplir, par genre de fiche : clé → libellé.
 *
 * @param string $genre personne, oeuvre ou isbn.
 * @return array<string,string>
 */
function er_ident_champs( $genre ) {
	$communs = array(
		'er_wikidata' => __( 'Wikidata', 'er-librairie' ),
		'er_bnf'      => __( 'BnF', 'er-librairie' ),
	);
	if ( 'personne' === $genre ) {
		return $communs + array(
			'er_viaf'      => __( 'VIAF', 'er-librairie' ),
			'er_idref'     => __( 'IdRef', 'er-librairie' ),
			'er_isni'      => __( 'ISNI', 'er-librairie' ),
			// Les années seulement (23 déc. 2026) : le jour et le lieu restent à saisir, Wikidata n'en dit pas assez sûr.
			'er_naissance' => __( 'Naissance', 'er-librairie' ),
			'er_deces'     => __( 'Mort', 'er-librairie' ),
		);
	}
	if ( 'oeuvre' === $genre ) {
		return $communs + array(
			'er_premiere_parution' => __( 'Première parution', 'er-librairie' ),
			'er_langue_originale'  => __( 'Langue originale', 'er-librairie' ),
			'er_titre_ru'          => __( 'Titre en russe', 'er-librairie' ),
			'er_titre_original'    => __( 'Titre original', 'er-librairie' ),
		);
	}
	return array(
		'isbn'    => __( 'ISBN', 'er-librairie' ),
		'annee'   => __( 'Année', 'er-librairie' ),
		'pages'   => __( 'Pages', 'er-librairie' ),
		'editeur' => __( 'Éditeur', 'er-librairie' ),
	);
}

/**
 * Les candidats refusés pour une fiche.
 *
 * @param string $genre personne, oeuvre ou isbn.
 * @param int    $id    La fiche.
 * @return string[]
 */
function er_ident_refus( $genre, $id ) {
	$brut = 'isbn' === $genre ? get_post_meta( $id, ER_IDENT_REFUS, true ) : get_term_meta( $id, ER_IDENT_REFUS, true );
	return array_values( array_filter( explode( ',', (string) $brut ) ) );
}

/**
 * La proposition qui attend sur une fiche, ou null.
 *
 * @param string $genre personne, oeuvre ou isbn.
 * @param int    $id    La fiche.
 * @return array|null
 */
function er_ident_proposition( $genre, $id ) {
	$p = 'isbn' === $genre ? get_post_meta( $id, ER_IDENT_META, true ) : get_term_meta( $id, ER_IDENT_META, true );
	return is_array( $p ) && ! empty( $p['type'] ) ? $p : null;
}

/**
 * Pose une proposition sur sa fiche (l'importation) : rien si la fiche a déjà son identifiant ou si le candidat a été
 * refusé.
 *
 * @param array $p La proposition (outils/catalogue/identifiants.py, ou notices.php pour un ISBN).
 * @return bool Posée.
 */
function er_ident_poser( $p ) {
	$genre = (string) ( $p['type'] ?? '' );
	$id    = (int) ( $p['id'] ?? 0 );
	if ( ! $id || ! in_array( $genre, array( 'personne', 'oeuvre', 'isbn' ), true ) ) {
		return false;
	}
	if ( 'isbn' === $genre ) {
		$produit = wc_get_product( $id );
		if ( ! $produit || ( function_exists( 'er_isbn' ) && '' !== er_isbn( $produit ) ) || '' !== (string) $produit->get_meta( 'er_sans_isbn' ) ) {
			return false;
		}
		$refus          = er_ident_refus( 'isbn', $id );
		$p['candidats'] = array_values( array_filter( (array) ( $p['candidats'] ?? array() ), fn( $c ) => ! empty( $c['isbn'] ) && ! in_array( (string) $c['isbn'], $refus, true ) ) );
		if ( ! $p['candidats'] ) {
			return false;
		}
		update_post_meta( $id, ER_IDENT_META, $p );
		return true;
	}
	$taxonomie = 'personne' === $genre ? 'auteur' : 'er_oeuvre';
	$terme     = get_term( $id, $taxonomie );
	if ( ! $terme instanceof WP_Term ) {
		return false;
	}
	$deja = 'personne' === $genre ? er_donnees_ids_personne( $id )['wikidata'] : er_donnees_qid( get_term_meta( $id, 'er_wikidata', true ) );
	if ( '' !== $deja || in_array( (string) ( $p['candidat']['qid'] ?? '' ), er_ident_refus( $genre, $id ), true ) ) {
		return false;
	}
	update_term_meta( $id, ER_IDENT_META, $p );
	return true;
}

/**
 * La fiche dit-elle déjà ce que propose Wikidata ? Le même identifiant sous une autre forme (un lien, « cb » ou non),
 * ou, pour une naissance ou une mort, la même année dans le texte saisi (« Kislovodsk, 11 décembre 1918 » pour 1918).
 *
 * @param string $cle    Le champ.
 * @param string $avant  Ce que la fiche porte.
 * @param string $valeur Ce que propose Wikidata.
 */
function er_ident_deja( $cle, $avant, $valeur ) {
	$avant  = trim( (string) $avant );
	$valeur = trim( (string) $valeur );
	if ( '' === $avant ) {
		return false;
	}
	if ( $avant === $valeur ) {
		return true;
	}
	if ( 'er_wikidata' === $cle ) {
		return er_donnees_qid( $avant ) === $valeur;
	}
	if ( 'er_bnf' === $cle ) {
		return er_donnees_bnf( $avant ) === er_donnees_bnf( $valeur );
	}
	if ( in_array( $cle, array( 'er_naissance', 'er_deces' ), true ) && preg_match( '/^\d{4}$/', $valeur ) ) {
		return (bool) preg_match( '/(?<!\d)' . $valeur . '(?!\d)/', $avant );
	}
	return false;
}

/**
 * L'année d'une liste de dates de Wikidata (« 1918-12-11T00:00:00Z ») quand elles n'en donnent qu'une ; vide si elles
 * se contredisent (deux années : à un humain de trancher), ou avant l'an 1000.
 *
 * @param string[] $dates Les dates.
 */
function er_ident_annee_unique( $dates ) {
	$annees = array();
	foreach ( (array) $dates as $d ) {
		if ( preg_match( '/^\s*(-?)(\d{4})-\d\d-\d\d/', (string) $d, $m ) && '' === $m[1] && (int) $m[2] >= 1000 ) {
			$annees[ $m[2] ] = true;
		}
	}
	return 1 === count( $annees ) ? (string) array_key_first( $annees ) : '';
}

/**
 * Ajoute à une proposition les années de ses candidats (naissance, mort), sans écraser ce qu'elle porte déjà.
 *
 * @param array $p      La proposition (genre personne).
 * @param array $annees QID → [ er_naissance => année, er_deces => année ].
 * @return array
 */
function er_ident_avec_annees( $p, $annees ) {
	$qid = (string) ( $p['candidat']['qid'] ?? '' );
	if ( isset( $annees[ $qid ] ) ) {
		$p['champs'] = (array) ( $p['champs'] ?? array() ) + array_filter( $annees[ $qid ], 'strlen' );
	}
	foreach ( (array) ( $p['autres'] ?? array() ) as $i => $a ) {
		$q = (string) ( $a['qid'] ?? '' );
		if ( isset( $annees[ $q ] ) ) {
			$p['autres'][ $i ]['champs'] = (array) ( $a['champs'] ?? array() ) + array_filter( $annees[ $q ], 'strlen' );
		}
	}
	return $p;
}

/**
 * Les années de naissance et de mort de personnes, demandées à Wikidata (SPARQL), cent par cent.
 *
 * @param string[] $qids Les identifiants.
 * @return array QID → [ er_naissance => année, er_deces => année ] ; null si Wikidata ne répond pas.
 */
function er_ident_annees_wikidata( $qids ) {
	$annees = array();
	foreach ( array_chunk( array_values( array_unique( array_filter( $qids ) ) ), 100 ) as $paquet ) {
		$requete = 'SELECT ?item ?n ?m WHERE { VALUES ?item { ' . implode( ' ', array_map( fn( $q ) => 'wd:' . preg_replace( '/[^Q0-9]/', '', $q ), $paquet ) ) . ' } '
			. 'OPTIONAL { ?item wdt:P569 ?n } OPTIONAL { ?item wdt:P570 ?m } }';
		$reponse = wp_remote_post(
			'https://query.wikidata.org/sparql',
			array(
				'timeout' => 60,
				'headers' => array(
					'Accept'     => 'application/sparql-results+json',
					'User-Agent' => 'EditeursReunis/1.0 (' . home_url( '/' ) . ')',
				),
				'body'    => array( 'query' => $requete ),
			)
		);
		if ( is_wp_error( $reponse ) || 200 !== (int) wp_remote_retrieve_response_code( $reponse ) ) {
			return null;
		}
		$dates = array();
		foreach ( (array) ( json_decode( wp_remote_retrieve_body( $reponse ), true )['results']['bindings'] ?? array() ) as $l ) {
			$q = basename( (string) ( $l['item']['value'] ?? '' ) );
			foreach ( array( 'n' => 'er_naissance', 'm' => 'er_deces' ) as $var => $cle ) {
				if ( isset( $l[ $var ]['value'] ) ) {
					$dates[ $q ][ $cle ][] = $l[ $var ]['value'];
				}
			}
		}
		foreach ( $paquet as $q ) {
			$annees[ $q ] = array(
				'er_naissance' => er_ident_annee_unique( $dates[ $q ]['er_naissance'] ?? array() ),
				'er_deces'     => er_ident_annee_unique( $dates[ $q ]['er_deces'] ?? array() ),
			);
		}
		sleep( 1 );
	}
	return $annees;
}

/**
 * Valide une proposition : remplit les champs vides de la fiche, et ceux qu'on a cochés.
 *
 * @param string   $genre     personne, oeuvre ou isbn.
 * @param int      $id        La fiche.
 * @param string   $choix     Le candidat retenu (un QID, ou l'ISBN).
 * @param string[] $remplacer Les champs à remplacer même s'ils sont remplis.
 * @return array{poses:string[],refuses:string[]} Ce qui a été posé, et ce qui ne l'a pas été (et pourquoi).
 */
function er_ident_valider( $genre, $id, $choix, $remplacer = array() ) {
	$p      = er_ident_proposition( $genre, $id );
	$retour = array(
		'poses'   => array(),
		'refuses' => array(),
	);
	if ( ! $p ) {
		return $retour;
	}
	if ( 'isbn' === $genre ) {
		foreach ( (array) $p['candidats'] as $c ) {
			if ( (string) $c['isbn'] === (string) $choix && function_exists( 'er_notice_poser' ) ) {
				$retour['poses'] = er_notice_poser(
					array(
						'id'        => $id,
						'sur'       => $c,
						'certitude' => 'verifiee',
					),
					true
				);
			}
		}
		delete_post_meta( $id, ER_IDENT_META );
		return $retour;
	}
	$candidats = array_merge( array( array_merge( (array) $p['candidat'], array( 'champs' => (array) $p['champs'] ) ) ), (array) ( $p['autres'] ?? array() ) );
	$retenu    = null;
	foreach ( $candidats as $c ) {
		if ( (string) ( $c['qid'] ?? '' ) === (string) $choix ) {
			$retenu = $c;
		}
	}
	if ( ! $retenu ) {
		return $retour;
	}
	$champs = er_ident_champs( $genre );
	// Ce qui se pose vient de l'entité Wikidata choisie, vérifiée par qui valide (provenance.php).
	if ( function_exists( 'er_prov_ouvrir' ) ) {
		er_prov_ouvrir( 'wikidata', (string) $retenu['qid'], 'verifiee' );
	}
	foreach ( (array) $retenu['champs'] as $cle => $valeur ) {
		$valeur = trim( (string) $valeur );
		if ( ! isset( $champs[ $cle ] ) || '' === $valeur ) {
			continue;
		}
		$avant = trim( (string) get_term_meta( $id, $cle, true ) );
		if ( er_ident_deja( $cle, $avant, $valeur ) || ( '' !== $avant && ! in_array( $cle, (array) $remplacer, true ) ) ) {
			continue;
		}
		// Un identifiant d'œuvre ne se porte qu'une fois : sinon, deux fiches pour la même œuvre.
		if ( 'oeuvre' === $genre && in_array( $cle, array( 'er_wikidata', 'er_bnf' ), true ) && function_exists( 'er_oeuvre_identifiant_pris' ) ) {
			$autre = er_oeuvre_identifiant_pris( $cle, $valeur, $id );
			if ( $autre ) {
				$t                   = get_term( $autre, 'er_oeuvre' );
				$retour['refuses'][] = sprintf(
					/* translators: 1: l'identifiant, 2: l'autre œuvre. */
					__( '%1$s est déjà celui de « %2$s » : deux fiches pour la même œuvre, à réunir', 'er-librairie' ),
					$valeur,
					$t instanceof WP_Term ? html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) : '#' . $autre
				);
				continue;
			}
		}
		update_term_meta( $id, $cle, $valeur );
		$retour['poses'][] = $cle;
	}
	if ( function_exists( 'er_prov_fermer' ) ) {
		er_prov_fermer();
	}
	delete_term_meta( $id, ER_IDENT_META );
	return $retour;
}

/**
 * Refuse une proposition : ses candidats (ou celui qu'on nomme) ne reviendront plus pour cette fiche.
 *
 * @param string $genre personne, oeuvre ou isbn.
 * @param int    $id    La fiche.
 */
function er_ident_refuser( $genre, $id ) {
	$p = er_ident_proposition( $genre, $id );
	if ( ! $p ) {
		return;
	}
	if ( 'isbn' === $genre ) {
		$non = array_map( fn( $c ) => (string) $c['isbn'], (array) $p['candidats'] );
		update_post_meta( $id, ER_IDENT_REFUS, implode( ',', array_unique( array_merge( er_ident_refus( 'isbn', $id ), $non ) ) ) );
		delete_post_meta( $id, ER_IDENT_META );
		return;
	}
	$non = array_merge( array( (string) $p['candidat']['qid'] ), array_map( fn( $c ) => (string) $c['qid'], (array) ( $p['autres'] ?? array() ) ) );
	update_term_meta( $id, ER_IDENT_REFUS, implode( ',', array_unique( array_merge( er_ident_refus( $genre, $id ), $non ) ) ) );
	delete_term_meta( $id, ER_IDENT_META );
}

/**
 * Les propositions qui attendent, par genre : array( genre => array( id => proposition ) ).
 *
 * @return array<string,array<int,array>>
 */
function er_ident_file() {
	$file = array(
		'oeuvre'   => array(),
		'personne' => array(),
		'isbn'     => array(),
	);
	foreach ( array( 'oeuvre' => 'er_oeuvre', 'personne' => 'auteur' ) as $genre => $taxonomie ) {
		$termes = get_terms(
			array(
				'taxonomy'   => $taxonomie,
				'hide_empty' => false,
				'meta_query' => array( array( 'key' => ER_IDENT_META, 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
			$p = er_ident_proposition( $genre, $t->term_id );
			if ( $p ) {
				$file[ $genre ][ $t->term_id ] = $p;
			}
		}
	}
	$livres = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => array( 'publish', 'draft', 'private' ),
			'numberposts' => -1,
			'fields'      => 'ids',
			'lang'        => '',
			'meta_key'    => ER_IDENT_META, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $livres as $id ) {
		$p = er_ident_proposition( 'isbn', $id );
		if ( $p ) {
			$file['isbn'][ (int) $id ] = $p;
		}
	}
	$rang = array(
		'sur'      => 0,
		'probable' => 1,
		'a_voir'   => 2,
	);
	foreach ( array( 'oeuvre', 'personne' ) as $genre ) {
		uasort( $file[ $genre ], fn( $a, $b ) => ( $rang[ $a['niveau'] ] ?? 3 ) <=> ( $rang[ $b['niveau'] ] ?? 3 ) );
	}
	return $file;
}

/* L'export pour l'outil, et l'import de ses propositions --------------------------------------------------------- */

/**
 * Les fiches à identifier : les personnes et les œuvres, avec de quoi les reconnaître.
 *
 * @return array{personnes:array,oeuvres:array}
 */
function er_ident_exporter() {
	$annee     = function ( $texte ) {
		preg_match_all( '/(?<!\d)(1\d\d\d|20\d\d)(?!\d)/', (string) $texte, $m );
		return $m[1] ? (int) end( $m[1] ) : 0;
	};
	$personnes = array();
	$termes    = get_terms(
		array(
			'taxonomy'   => 'auteur',
			'hide_empty' => false,
		)
	);
	foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
		$graphies = function_exists( 'er_autres_graphies' ) ? er_autres_graphies( $t->term_id ) : array();
		$russe    = trim( (string) get_term_meta( $t->term_id, 'er_nom_russe', true ) );
		if ( '' !== $russe ) {
			array_unshift( $graphies, $russe );
		}
		$personnes[] = array(
			'id'        => (int) $t->term_id,
			'nom'       => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'graphies'  => array_values( array_unique( $graphies ) ),
			'naissance' => $annee( get_term_meta( $t->term_id, 'er_naissance', true ) ),
			'mort'      => $annee( get_term_meta( $t->term_id, 'er_deces', true ) ),
			'wikidata'  => er_donnees_ids_personne( $t->term_id )['wikidata'],
			'refus'     => er_ident_refus( 'personne', $t->term_id ),
		);
	}
	$oeuvres = array();
	$termes  = get_terms(
		array(
			'taxonomy'   => 'er_oeuvre',
			'hide_empty' => true,
		)
	);
	foreach ( is_wp_error( $termes ) ? array() : $termes as $o ) {
		$auteurs   = function_exists( 'er_oeuvre_auteurs' ) ? er_oeuvre_auteurs( $o->term_id ) : array();
		$uniformes = array();
		foreach ( er_oeuvre_editions( $o->term_id ) as $e ) {
			$u = (string) get_post_meta( $e, 'er_titre_uniforme_id', true );
			if ( '' !== $u ) {
				$uniformes[] = $u;
			}
		}
		$oeuvres[] = array(
			'id'             => (int) $o->term_id,
			'titre'          => html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' ),
			'titre_ru'       => (string) get_term_meta( $o->term_id, 'er_titre_ru', true ),
			'titre_en'       => (string) get_term_meta( $o->term_id, 'er_titre_en', true ),
			'titre_original' => (string) get_term_meta( $o->term_id, 'er_titre_original', true ),
			'wikidata'       => er_donnees_qid( get_term_meta( $o->term_id, 'er_wikidata', true ) ),
			'auteurs'        => array_map( fn( $a ) => (int) $a->term_id, $auteurs ),
			'auteurs_noms'   => array_map( fn( $a ) => html_entity_decode( $a->name, ENT_QUOTES, 'UTF-8' ), $auteurs ),
			'uniformes'      => array_values( array_unique( $uniformes ) ),
			'refus'          => er_ident_refus( 'oeuvre', $o->term_id ),
		);
	}
	return array(
		'personnes' => $personnes,
		'oeuvres'   => $oeuvres,
	);
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Les fiches à identifier, en JSON : wp er identifiants exporter.
	 */
	WP_CLI::add_command(
		'er identifiants exporter',
		function () {
			echo wp_json_encode( er_ident_exporter(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	);

	/**
	 * Les propositions de Wikidata : wp er identifiants importer [<fichier>]. Elles remplacent celles qui attendaient
	 * (pas les refus) ; sans fichier, celui que le workflow a déposé hors du site (private/identifiants.json).
	 *
	 * @param array $args Le fichier.
	 */
	WP_CLI::add_command(
		'er identifiants importer',
		function ( $args ) {
			$fichier = $args[0] ?? dirname( untrailingslashit( ABSPATH ) ) . '/private/identifiants.json';
			$liste   = json_decode( (string) file_get_contents( $fichier ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! is_array( $liste ) ) {
				WP_CLI::error( 'Fichier illisible : ' . $fichier );
			}
			delete_metadata( 'term', 0, ER_IDENT_META, '', true );
			$comptes = array();
			foreach ( $liste as $p ) {
				if ( er_ident_poser( $p ) ) {
					$cle             = ( $p['type'] ?? '?' ) . ' ' . ( $p['niveau'] ?? '?' );
					$comptes[ $cle ] = ( $comptes[ $cle ] ?? 0 ) + 1;
				}
			}
			ksort( $comptes );
			WP_CLI::log( sprintf( '%d propositions lues ; en attente de validation dans Berdiaev (Livres › Identifiants) :', count( $liste ) ) );
			foreach ( $comptes as $cle => $n ) {
				WP_CLI::log( sprintf( '  %-20s %d', $cle, $n ) );
			}
		}
	);

	/**
	 * Les années de naissance et de mort des candidats qui attendent, demandées à Wikidata et ajoutées à leurs
	 * propositions (celles du premier passage n'en portaient pas) : wp er identifiants annees.
	 */
	WP_CLI::add_command(
		'er identifiants annees',
		function () {
			$file = er_ident_file()['personne'];
			$qids = array();
			foreach ( $file as $p ) {
				$qids[] = (string) ( $p['candidat']['qid'] ?? '' );
				foreach ( (array) ( $p['autres'] ?? array() ) as $a ) {
					$qids[] = (string) ( $a['qid'] ?? '' );
				}
			}
			$annees = er_ident_annees_wikidata( $qids );
			if ( null === $annees ) {
				WP_CLI::error( 'Wikidata ne répond pas : rien n’a changé.' );
			}
			$n = 0;
			foreach ( $file as $id => $p ) {
				$avec = er_ident_avec_annees( $p, $annees );
				if ( $avec !== $p ) {
					update_term_meta( $id, ER_IDENT_META, $avec );
					++$n;
				}
			}
			$datees = count( array_filter( $annees, fn( $a ) => '' !== $a['er_naissance'] || '' !== $a['er_deces'] ) );
			WP_CLI::success( sprintf( '%d candidats demandés à Wikidata, %d avec au moins une année ; %d propositions complétées.', count( $annees ), $datees, $n ) );
		}
	);

	/**
	 * Ce qui attend : wp er identifiants etat.
	 */
	WP_CLI::add_command(
		'er identifiants etat',
		function () {
			foreach ( er_ident_file() as $genre => $liste ) {
				$niveaux = array_count_values( array_map( fn( $p ) => (string) ( $p['niveau'] ?? 'a_voir' ), $liste ) );
				WP_CLI::log( sprintf( '%-9s %4d  %s', $genre, count( $liste ), wp_json_encode( $niveaux ) ) );
			}
		}
	);
}

/* L'écran : Livres › Identifiants --------------------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=product', __( 'Les identifiants', 'er-librairie' ), __( 'Identifiants', 'er-librairie' ), 'edit_products', 'er-identifiants', 'er_ident_page' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( 'product_page_er-identifiants' === $ecran ) {
			wp_enqueue_style( 'er-identifiants', plugins_url( 'assets/css/identifiants.css', __DIR__ ), wp_style_is( 'er-back-office', 'registered' ) ? array( 'er-back-office' ) : array(), function_exists( 'er_bo_version' ) ? er_bo_version( 'assets/css/identifiants.css' ) : '1' );
		}
	}
);

/**
 * Les gestes de l'écran : valider (une fiche, ou toutes les sûres d'un genre), refuser.
 */
add_action(
	'admin_post_er_identifiants',
	function () {
		check_admin_referer( 'er_identifiants' );
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas faire cela.', 'er-librairie' ) );
		}
		$genre = isset( $_POST['genre'] ) ? sanitize_key( wp_unslash( $_POST['genre'] ) ) : 'oeuvre';
		$genre = in_array( $genre, array( 'oeuvre', 'personne', 'isbn' ), true ) ? $genre : 'oeuvre';
		$poses = 0;
		$notes = array();
		if ( isset( $_POST['toutes_sures'] ) ) {
			foreach ( er_ident_file()[ $genre ] as $id => $p ) {
				if ( 'sur' === ( $p['niveau'] ?? '' ) ) {
					$r     = er_ident_valider( $genre, $id, (string) $p['candidat']['qid'] );
					$poses += $r['poses'] ? 1 : 0;
					$notes  = array_merge( $notes, $r['refuses'] );
				}
			}
		} elseif ( isset( $_POST['valider_lot'] ) ) {
			// Les lignes cochées : chacune avec le candidat choisi et les cases « remplacer » de sa ligne.
			foreach ( array_map( 'absint', (array) wp_unslash( $_POST['lot'] ?? array() ) ) as $id ) {
				$choix     = isset( $_POST['choix'][ $id ] ) ? sanitize_text_field( wp_unslash( $_POST['choix'][ $id ] ) ) : '';
				$remplacer = isset( $_POST['remplacer'][ $id ] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['remplacer'][ $id ] ) ) : array();
				$r         = er_ident_valider( $genre, $id, $choix, $remplacer );
				$poses    += $r['poses'] ? 1 : 0;
				$notes     = array_merge( $notes, $r['refuses'] );
			}
		} elseif ( isset( $_POST['valider'] ) ) {
			$id        = absint( wp_unslash( $_POST['valider'] ) );
			$choix     = isset( $_POST['choix'][ $id ] ) ? sanitize_text_field( wp_unslash( $_POST['choix'][ $id ] ) ) : '';
			$remplacer = isset( $_POST['remplacer'][ $id ] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['remplacer'][ $id ] ) ) : array();
			$r         = er_ident_valider( $genre, $id, $choix, $remplacer );
			$poses    += $r['poses'] ? 1 : 0;
			$notes     = $r['refuses'];
		} elseif ( isset( $_POST['refuser'] ) ) {
			er_ident_refuser( $genre, absint( wp_unslash( $_POST['refuser'] ) ) );
		}
		set_transient( 'er_ident_notes_' . get_current_user_id(), $notes, 120 );
		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type' => 'product',
					'page'      => 'er-identifiants',
					'genre'     => $genre,
					'poses'     => $poses,
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}
);

/**
 * La fiche, à gauche : ce que le site sait d'elle.
 *
 * @param string $genre personne, oeuvre ou isbn.
 * @param int    $id    La fiche.
 */
function er_ident_fiche( $genre, $id ) {
	if ( 'isbn' === $genre ) {
		$p = wc_get_product( $id );
		if ( ! $p ) {
			return '';
		}
		$d = function_exists( 'er_donnees_livre' ) ? er_donnees_livre( $id ) : array();
		return '<a class="er-ident__nom" href="' . esc_url( add_query_arg( array( 'page' => 'er-fiche', 'livre' => $id ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ) ) . '</a>'
			. '<span class="er-ident__plus">' . esc_html( implode( ' · ', array_filter( array( implode( ', ', wp_list_pluck( $d['auteurs'] ?? array(), 'nom' ) ), $d['editeur']['nom'] ?? '', $d['annee'] ?? '' ) ) ) ) . '</span>';
	}
	$taxonomie = 'personne' === $genre ? 'auteur' : 'er_oeuvre';
	$t         = get_term( $id, $taxonomie );
	if ( ! $t instanceof WP_Term ) {
		return '';
	}
	$plus = array();
	if ( 'personne' === $genre ) {
		$plus[] = trim( (string) get_term_meta( $id, 'er_naissance', true ) . ( '' !== (string) get_term_meta( $id, 'er_deces', true ) ? ' — ' . get_term_meta( $id, 'er_deces', true ) : '' ), ' —' );
		/* translators: %d: un nombre de livres. */
		$plus[] = $t->count ? sprintf( _n( '%d livre', '%d livres', (int) $t->count, 'er-librairie' ), (int) $t->count ) : '';
	} else {
		$auteurs = function_exists( 'er_oeuvre_auteurs' ) ? er_oeuvre_auteurs( $id ) : array();
		$plus[]  = implode( ', ', array_map( fn( $a ) => html_entity_decode( $a->name, ENT_QUOTES, 'UTF-8' ), $auteurs ) );
		/* translators: %d: un nombre d'éditions. */
		$plus[] = sprintf( _n( '%d édition', '%d éditions', max( 1, (int) $t->count ), 'er-librairie' ), max( 1, (int) $t->count ) );
	}
	return '<a class="er-ident__nom" href="' . esc_url( get_edit_term_link( $t, $taxonomie ) ) . '">' . esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) . '</a>'
		. '<span class="er-ident__plus">' . esc_html( implode( ' · ', array_filter( $plus ) ) ) . '</span>';
}

/**
 * Ce qui sera rempli : les champs du candidat, avec la valeur d'aujourd'hui quand elle diffère (et sa case).
 *
 * @param string $genre  personne ou oeuvre.
 * @param int    $id     La fiche.
 * @param array  $champs Les champs du candidat.
 */
function er_ident_rempli( $genre, $id, $champs ) {
	$libelles = er_ident_champs( $genre );
	$lignes   = '';
	foreach ( (array) $champs as $cle => $valeur ) {
		if ( ! isset( $libelles[ $cle ] ) || '' === (string) $valeur ) {
			continue;
		}
		$avant = trim( (string) get_term_meta( $id, $cle, true ) );
		if ( er_ident_deja( $cle, $avant, (string) $valeur ) ) {
			continue;
		}
		$lignes .= '<li><span class="er-ident__cle">' . esc_html( $libelles[ $cle ] ) . '</span> ' . esc_html( (string) $valeur )
			. ( '' !== $avant ? ' <label class="er-ident__remplacer"><input type="checkbox" name="remplacer[' . (int) $id . '][]" value="' . esc_attr( $cle ) . '"> ' . esc_html( sprintf( /* translators: %s: la valeur d'aujourd'hui. */ __( 'remplacer « %s »', 'er-librairie' ), $avant ) ) . '</label>' : '' )
			. '</li>';
	}
	return '' !== $lignes ? '<ul class="er-ident__champs">' . $lignes . '</ul>' : '<p class="er-ident__plus">' . esc_html__( 'Rien de plus que ce que la fiche a déjà.', 'er-librairie' ) . '</p>';
}

/**
 * Un candidat de Wikidata : son nom (lien), sa description, ses dates.
 *
 * @param array $c Le candidat.
 */
function er_ident_candidat( $c ) {
	return '<a class="er-ident__nom" href="' . esc_url( 'https://www.wikidata.org/wiki/' . $c['qid'] ) . '" target="_blank" rel="noopener">' . esc_html( (string) $c['libelle'] ) . '</a> <span class="er-ident__qid">' . esc_html( (string) $c['qid'] ) . '</span>'
		. '<span class="er-ident__plus">' . esc_html( implode( ' · ', array_filter( array( (string) ( $c['description'] ?? '' ), (string) ( $c['dates'] ?? '' ), implode( ', ', (array) ( $c['auteurs'] ?? array() ) ) ) ) ) ) . '</span>';
}

/**
 * L'écran.
 */
function er_ident_page() {
	$file   = er_ident_file();
	$genres = array(
		'oeuvre'   => __( 'Œuvres', 'er-librairie' ),
		'personne' => __( 'Personnes', 'er-librairie' ),
		'isbn'     => __( 'ISBN', 'er-librairie' ),
	);
	$genre  = isset( $_GET['genre'] ) ? sanitize_key( wp_unslash( $_GET['genre'] ) ) : 'oeuvre'; // phpcs:ignore WordPress.Security.NonceVerification
	$genre  = isset( $genres[ $genre ] ) ? $genre : 'oeuvre';
	$niveaux = array(
		'sur'      => __( 'Sûres', 'er-librairie' ),
		'probable' => __( 'Probables', 'er-librairie' ),
		'a_voir'   => __( 'À voir', 'er-librairie' ),
	);
	echo '<div class="wrap er-ident"><h1>' . esc_html__( 'Les identifiants', 'er-librairie' ) . '</h1>';
	echo '<p class="er-ident__intro">' . esc_html__( 'Ce que Wikidata sait des œuvres et des personnes du site, et les ISBN que la BnF et le Sudoc proposent pour les livres qui n’en ont pas. Rien n’est posé sans vous : « Valider » remplit les champs vides ; une valeur déjà saisie n’est remplacée que si vous cochez sa case. « Non » est retenu : la même proposition ne reviendra pas.', 'er-librairie' ) . '</p>';
	$poses = isset( $_GET['poses'] ) ? absint( wp_unslash( $_GET['poses'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$notes = get_transient( 'er_ident_notes_' . get_current_user_id() );
	delete_transient( 'er_ident_notes_' . get_current_user_id() );
	if ( $poses ) {
		/* translators: %d: un nombre de fiches. */
		echo '<div class="notice notice-success"><p>' . esc_html( sprintf( _n( '%d fiche complétée.', '%d fiches complétées.', $poses, 'er-librairie' ), $poses ) ) . '</p></div>';
	}
	foreach ( (array) $notes as $note ) {
		echo '<div class="notice notice-warning"><p>' . esc_html( (string) $note ) . '</p></div>';
	}
	echo '<nav class="er-ident__onglets">';
	foreach ( $genres as $cle => $nom ) {
		$url = add_query_arg( array( 'post_type' => 'product', 'page' => 'er-identifiants', 'genre' => $cle ), admin_url( 'edit.php' ) );
		echo '<a href="' . esc_url( $url ) . '"' . ( $cle === $genre ? ' class="est-ici" aria-current="page"' : '' ) . '>' . esc_html( $nom ) . ' <span>' . count( $file[ $cle ] ) . '</span></a>';
	}
	echo '</nav>';
	if ( ! $file[ $genre ] ) {
		echo '<p class="er-ident__vide">' . esc_html__( 'Rien à valider ici.', 'er-librairie' ) . '</p></div>';
		return;
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'er_identifiants' );
	echo '<input type="hidden" name="action" value="er_identifiants"><input type="hidden" name="genre" value="' . esc_attr( $genre ) . '">';
	$par_niveau = array();
	foreach ( $file[ $genre ] as $id => $p ) {
		$par_niveau[ 'isbn' === $genre ? 'a_voir' : (string) ( $p['niveau'] ?? 'a_voir' ) ][ $id ] = $p;
	}
	foreach ( $niveaux as $niveau => $titre ) {
		if ( empty( $par_niveau[ $niveau ] ) ) {
			continue;
		}
		echo '<section class="er-ident__groupe"><h2>' . esc_html( $titre ) . ' <span>' . count( $par_niveau[ $niveau ] ) . '</span></h2>';
		if ( 'sur' === $niveau ) {
			/* translators: %d: un nombre de propositions. */
			echo '<p class="er-ident__plus">' . esc_html__( 'Le nom et une date concordent, ou la notice d’œuvre de la BnF : un seul candidat possible.', 'er-librairie' ) . ' <button class="button button-primary" name="toutes_sures" value="1">' . esc_html( sprintf( __( 'Valider les %d', 'er-librairie' ), count( $par_niveau[ $niveau ] ) ) ) . '</button></p>';
		}
		// Cocher des lignes, puis « Valider les lignes cochées » : pour parcourir une longue liste et signer d'un coup
		// celles qu'on a lues.
		echo '<p class="er-ident__lot"><button class="button" name="valider_lot" value="' . esc_attr( $niveau ) . '">' . esc_html__( 'Valider les lignes cochées', 'er-librairie' ) . '</button></p>';
		echo '<table class="er-ident__table"><thead><tr><th class="er-ident__case"><input type="checkbox" class="er-ident__tout" aria-label="' . esc_attr__( 'Tout cocher', 'er-librairie' ) . '"></th><th>' . esc_html__( 'La fiche', 'er-librairie' ) . '</th><th>' . esc_html( 'isbn' === $genre ? __( 'Les éditions trouvées', 'er-librairie' ) : __( 'Wikidata propose', 'er-librairie' ) ) . '</th><th>' . esc_html__( 'Ce qui sera rempli', 'er-librairie' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $par_niveau[ $niveau ] as $id => $p ) {
			echo '<tr><td class="er-ident__case"><input type="checkbox" name="lot[]" value="' . (int) $id . '" aria-label="' . esc_attr__( 'Cocher', 'er-librairie' ) . '"></td><td>' . er_ident_fiche( $genre, $id ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
			if ( 'isbn' === $genre ) {
				echo '<td colspan="2"><ul class="er-ident__choix">';
				foreach ( (array) $p['candidats'] as $i => $c ) {
					$quoi = implode( ' · ', array_filter( array( (string) ( $c['editeur'] ?? '' ), (string) ( $c['annee'] ?? '' ), ! empty( $c['pages'] ) ? $c['pages'] . ' p.' : '' ) ) );
					echo '<li><label><input type="radio" name="choix[' . (int) $id . ']" value="' . esc_attr( (string) $c['isbn'] ) . '"' . checked( 0, $i, false ) . '> <strong>' . esc_html( (string) $c['isbn'] ) . '</strong> ' . esc_html( $quoi ) . '</label>'
						. ( ! empty( $c['lien'] ) ? ' <a href="' . esc_url( (string) $c['lien'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'la notice', 'er-librairie' ) . '</a>' : '' ) . '</li>';
				}
				echo '</ul></td>';
			} else {
				$candidats = array_merge( array( array_merge( (array) $p['candidat'], array( 'champs' => (array) $p['champs'] ) ) ), (array) ( $p['autres'] ?? array() ) );
				echo '<td>';
				if ( count( $candidats ) > 1 ) {
					echo '<ul class="er-ident__choix">';
					foreach ( $candidats as $i => $c ) {
						echo '<li><label><input type="radio" name="choix[' . (int) $id . ']" value="' . esc_attr( (string) $c['qid'] ) . '"' . checked( 0, $i, false ) . '> ' . er_ident_candidat( $c ) . '</label></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
					}
					echo '</ul>';
				} else {
					echo '<input type="hidden" name="choix[' . (int) $id . ']" value="' . esc_attr( (string) $p['candidat']['qid'] ) . '">' . er_ident_candidat( $candidats[0] ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				/* translators: %s: ce qui concorde. */
				echo '<span class="er-ident__raisons">' . esc_html( sprintf( __( 'Concorde : %s', 'er-librairie' ), implode( ', ', (array) $p['raisons'] ) ) ) . '</span></td>';
				echo '<td>' . er_ident_rempli( $genre, $id, (array) $p['champs'] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '<td class="er-ident__gestes"><button class="button button-primary" name="valider" value="' . (int) $id . '">' . esc_html__( 'Valider', 'er-librairie' ) . '</button> <button class="button" name="refuser" value="' . (int) $id . '">' . esc_html__( 'Non', 'er-librairie' ) . '</button></td></tr>';
		}
		echo '</tbody></table></section>';
	}
	echo '</form></div>';
	// « Tout cocher » : les cases de son tableau seulement.
	echo '<script>document.querySelectorAll(".er-ident__tout").forEach(function(t){t.addEventListener("change",function(){t.closest("table").querySelectorAll("tbody input[name=\'lot[]\']").forEach(function(c){c.checked=t.checked;});});});</script>';
}
