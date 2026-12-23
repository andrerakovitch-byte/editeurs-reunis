<?php
/**
 * D'où vient chaque donnée (23 déc. 2026) : pour une fiche (personne, œuvre, livre, article), champ par champ, la
 * source de sa valeur (Wikidata, le catalogue de la BnF, le Sudoc, Open Library, le journal, la saisie de l'équipe…),
 * la référence (la notice, l'entité, l'article), la certitude, qui l'a posée et quand.
 *
 * Elle se garde dans la méta er_provenance de la fiche (JSON : champ → ses dernières valeurs, la plus récente
 * d'abord). Elle s'écrit d'elle-même : chaque fois qu'un champ suivi change, on note le contexte du moment. Les
 * traitements qui posent des données (la validation des identifiants, les notices des catalogues, le journal)
 * ouvrent le leur (er_prov_ouvrir) ; ailleurs, un membre de l'équipe connecté, c'est une saisie. Sans contexte (un
 * script sans source déclarée), rien ne se note : mieux vaut pas de source qu'une source inventée.
 *
 * Ce qui en sort au public : les sources publiques (jamais le nom d'un membre de l'équipe), dans les données
 * (/id/…, « isBasedOn » ; les exports, « sources »). Au back-office : tout, sous les champs des fiches.
 *
 * Reprendre l'histoire connue (les notices déjà posées, er_notice) : wp er provenance reprendre [appliquer].
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_PROV_META = 'er_provenance';

/**
 * Les sources : clé → nom, publique ou non, et l'adresse d'une référence (%s), s'il y en a une.
 */
function er_prov_sources() {
	return array(
		'wikidata'    => array( __( 'Wikidata', 'er-librairie' ), true, 'https://www.wikidata.org/wiki/%s' ),
		'bnf'         => array( __( 'le catalogue de la BnF', 'er-librairie' ), true, '' ),
		'sudoc'       => array( __( 'le Sudoc', 'er-librairie' ), true, '' ),
		'openlibrary' => array( __( 'Open Library', 'er-librairie' ), true, '' ),
		'google'      => array( __( 'Google Livres', 'er-librairie' ), true, '' ),
		'journal'     => array( __( 'le journal du centre', 'er-librairie' ), true, '' ),
		'wix'         => array( __( 'l’ancien site', 'er-librairie' ), true, '' ),
		'saisie'      => array( __( 'la saisie de l’équipe', 'er-librairie' ), true, '' ),
		'fusion'      => array( __( 'une fiche réunie à celle-ci', 'er-librairie' ), false, '' ),
	);
}

/**
 * Les certitudes : clé → libellé.
 */
function er_prov_certitudes() {
	return array(
		'verifiee' => __( 'vérifiée par l’équipe', 'er-librairie' ),
		'sure'     => __( 'sûre', 'er-librairie' ),
		'probable' => __( 'probable', 'er-librairie' ),
	);
}

/**
 * Les champs suivis d'une sorte de fiche : clé de méta → libellé.
 *
 * @param string $sorte La taxonomie (auteur, er_oeuvre) ou le type de contenu (product, post).
 */
function er_prov_suivis( $sorte ) {
	$ids = array(
		'er_wikidata' => __( 'Wikidata', 'er-librairie' ),
		'er_bnf'      => __( 'BnF', 'er-librairie' ),
	);
	switch ( $sorte ) {
		case 'auteur':
			return $ids + array(
				'er_viaf'      => __( 'VIAF', 'er-librairie' ),
				'er_idref'     => __( 'IdRef', 'er-librairie' ),
				'er_isni'      => __( 'ISNI', 'er-librairie' ),
				'er_naissance' => __( 'Naissance', 'er-librairie' ),
				'er_deces'     => __( 'Mort', 'er-librairie' ),
				'er_nom_russe' => __( 'Nom en russe', 'er-librairie' ),
				'er_qualite'   => __( 'Qualité', 'er-librairie' ),
				'description'  => __( 'Présentation', 'er-librairie' ),
			);
		case 'er_oeuvre':
			return $ids + array(
				'er_premiere_parution' => __( 'Première parution', 'er-librairie' ),
				'er_langue_originale'  => __( 'Langue originale', 'er-librairie' ),
				'er_titre_ru'          => __( 'Titre en russe', 'er-librairie' ),
				'er_titre_original'    => __( 'Titre original', 'er-librairie' ),
				'description'          => __( 'Présentation', 'er-librairie' ),
			);
		case 'product':
			return array(
				'_global_unique_id'    => __( 'ISBN', 'er-librairie' ),
				'er_isbn'              => __( 'ISBN', 'er-librairie' ),
				'er_annee'             => __( 'Parution', 'er-librairie' ),
				'er_pages'             => __( 'Pages', 'er-librairie' ),
				'er_editeur'           => __( 'Éditeur', 'er-librairie' ),
				'er_format'            => __( 'Format', 'er-librairie' ),
				'er_texte'             => __( 'Texte', 'er-librairie' ),
				'er_premiere_parution' => __( 'Première parution', 'er-librairie' ),
				'er_titre_uniforme'    => __( 'Titre uniforme', 'er-librairie' ),
				'er_rameau'            => __( 'Sujets Rameau', 'er-librairie' ),
			);
		case 'post':
			return array( 'er_bio' => __( 'L’auteur', 'er-librairie' ) );
	}
	return array();
}

/* Lire, écrire ---------------------------------------------------------------------------------------------------- */

/**
 * La provenance d'une fiche : champ → ses dernières valeurs, la plus récente d'abord.
 *
 * @param string $type term ou post.
 * @param int    $id   La fiche.
 * @return array<string, array<int, array>>
 */
function er_prov_lire( $type, $id ) {
	$brut = 'term' === $type ? get_term_meta( (int) $id, ER_PROV_META, true ) : get_post_meta( (int) $id, ER_PROV_META, true );
	$tout = is_string( $brut ) ? json_decode( $brut, true ) : null;
	return is_array( $tout ) ? $tout : array();
}

/**
 * Garde la provenance d'une fiche.
 *
 * @param string $type term ou post.
 * @param int    $id   La fiche.
 * @param array  $tout La provenance.
 */
function er_prov_ecrire( $type, $id, $tout ) {
	$json = wp_slash( (string) wp_json_encode( $tout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	if ( 'term' === $type ) {
		update_term_meta( (int) $id, ER_PROV_META, $json );
	} else {
		update_post_meta( (int) $id, ER_PROV_META, $json );
	}
}

/**
 * Une valeur de plus pour un champ : en tête, sans doubler la même valeur de la même source ; cinq au plus.
 *
 * @param array  $tout   La provenance.
 * @param string $champ  Le champ.
 * @param array  $entree v (valeur), s (source), r (référence), c (certitude), p (qui), d (date).
 */
function er_prov_ajouter( $tout, $champ, $entree ) {
	$avant = array_values(
		array_filter(
			(array) ( $tout[ $champ ] ?? array() ),
			fn( $e ) => ! ( ( $e['v'] ?? '' ) === $entree['v'] && ( $e['s'] ?? '' ) === $entree['s'] )
		)
	);
	array_unshift( $avant, $entree );
	$tout[ $champ ] = array_slice( $avant, 0, 5 );
	return $tout;
}

/* Le contexte : qui pose les données, d'après quoi ---------------------------------------------------------------- */

/**
 * La pile des contextes ouverts.
 *
 * @param array|null $pousser Un contexte à ouvrir ; false pour fermer le dernier ; null pour lire.
 */
function er_prov_pile( $pousser = null ) {
	static $pile = array();
	if ( is_array( $pousser ) ) {
		$pile[] = $pousser;
	} elseif ( false === $pousser ) {
		array_pop( $pile );
	}
	return $pile;
}

/**
 * Ouvre un contexte : les champs suivis qui changent d'ici à er_prov_fermer() viennent de là.
 *
 * @param string $source    Une clé de er_prov_sources().
 * @param string $ref       La référence (l'entité, la notice, l'article).
 * @param string $certitude verifiee, sure ou probable.
 */
function er_prov_ouvrir( $source, $ref = '', $certitude = 'sure' ) {
	er_prov_pile(
		array(
			's' => (string) $source,
			'r' => (string) $ref,
			'c' => (string) $certitude,
			'p' => function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0,
		)
	);
}

/**
 * Ferme le dernier contexte ouvert.
 */
function er_prov_fermer() {
	er_prov_pile( false );
}

/**
 * Le contexte du moment : le dernier ouvert ; sinon, un membre de l'équipe connecté hors des scripts, une saisie ;
 * sinon rien.
 */
function er_prov_contexte() {
	$pile = er_prov_pile();
	if ( $pile ) {
		return end( $pile );
	}
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ) {
		return null;
	}
	$qui = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
	return $qui ? array(
		's' => 'saisie',
		'r' => '',
		'c' => 'verifiee',
		'p' => $qui,
	) : null;
}

/**
 * Note la valeur d'un champ d'une fiche, avec le contexte du moment (ou celui qu'on donne).
 *
 * @param string     $type   term ou post.
 * @param int        $id     La fiche.
 * @param string     $champ  Le champ (sa clé de méta, ou « description »).
 * @param mixed      $valeur Sa nouvelle valeur.
 * @param array|null $ctx    Le contexte ; null : celui du moment.
 */
function er_prov_noter( $type, $id, $champ, $valeur, $ctx = null ) {
	$ctx = $ctx ?? er_prov_contexte();
	if ( ! $ctx ) {
		return;
	}
	$v = is_scalar( $valeur ) ? (string) $valeur : (string) wp_json_encode( $valeur );
	$v = trim( wp_strip_all_tags( $v ) );
	if ( mb_strlen( $v ) > 300 ) {
		$v = mb_substr( $v, 0, 299 ) . '…';
	}
	$tout = er_prov_lire( $type, $id );
	// La même valeur réenregistrée (une fiche qu'on enregistre sans toucher ce champ) ne change pas sa source.
	if ( isset( $tout[ $champ ][0] ) && (string) $tout[ $champ ][0]['v'] === $v ) {
		return;
	}
	$entree = array(
		'v' => $v,
		's' => (string) $ctx['s'],
		'r' => (string) ( $ctx['r'] ?? '' ),
		'c' => (string) ( $ctx['c'] ?? '' ),
		'p' => (int) ( $ctx['p'] ?? 0 ),
		'd' => function_exists( 'wp_date' ) ? wp_date( 'Y-m-d' ) : gmdate( 'Y-m-d' ),
	);
	er_prov_ecrire( $type, $id, er_prov_ajouter( $tout, $champ, $entree ) );
}

/**
 * Une fiche réunie à une autre : ce que la gardée a repris de la fondue garde sa source d'origine (au lieu de
 * « une fiche réunie à celle-ci »).
 *
 * @param string     $type    term ou post.
 * @param int        $de      La fiche fondue.
 * @param int        $vers    La fiche gardée.
 * @param array|null $origine La provenance de la fondue, lue avant qu'elle ne soit supprimée.
 */
function er_prov_fusionner( $type, $de, $vers, $origine = null ) {
	$origine = $origine ?? er_prov_lire( $type, $de );
	$gardee  = er_prov_lire( $type, $vers );
	if ( ! $origine ) {
		return;
	}
	foreach ( $origine as $champ => $entrees ) {
		$tete = $gardee[ $champ ][0] ?? null;
		if ( $tete && 'fusion' === ( $tete['s'] ?? '' ) && (string) $de === (string) ( $tete['r'] ?? '' ) ) {
			$gardee[ $champ ] = array_slice( array_merge( $entrees, array_slice( $gardee[ $champ ], 1 ) ), 0, 5 );
		}
	}
	er_prov_ecrire( $type, $vers, $gardee );
}

/* Ce qui se note de soi-même -------------------------------------------------------------------------------------- */

/**
 * Un champ suivi a changé : on le note.
 *
 * @param string $type   term ou post.
 * @param int    $id     La fiche.
 * @param string $cle    La clé de méta.
 * @param mixed  $valeur La valeur.
 */
function er_prov_meta_changee( $type, $id, $cle, $valeur ) {
	if ( ER_PROV_META === $cle || ( 0 !== strpos( $cle, 'er_' ) && '_global_unique_id' !== $cle ) ) {
		return;
	}
	// La valeur d'avant (update_…_meta) : réenregistrée telle quelle, sous une autre forme (« 320 » et 320), rien ne
	// change.
	$marque = $type . ':' . $id . ':' . $cle;
	if ( isset( $GLOBALS['er_prov_avant'][ $marque ] ) ) {
		$avant = $GLOBALS['er_prov_avant'][ $marque ];
		unset( $GLOBALS['er_prov_avant'][ $marque ] );
		if ( is_scalar( $valeur ) && trim( (string) $avant ) === trim( (string) $valeur ) ) {
			return;
		}
	}
	if ( 'term' === $type ) {
		$t     = get_term( (int) $id );
		$sorte = $t instanceof WP_Term ? $t->taxonomy : '';
	} else {
		$sorte = (string) get_post_type( (int) $id );
	}
	if ( isset( er_prov_suivis( $sorte )[ $cle ] ) ) {
		er_prov_noter( $type, $id, $cle, $valeur );
	}
}

foreach ( array( 'term', 'post' ) as $er_prov_type ) {
	foreach ( array( 'added', 'updated' ) as $er_prov_geste ) {
		add_action(
			"{$er_prov_geste}_{$er_prov_type}_meta",
			function ( $mid, $id, $cle, $valeur ) use ( $er_prov_type ) {
				er_prov_meta_changee( $er_prov_type, $id, $cle, $valeur );
			},
			10,
			4
		);
	}
	add_action(
		"update_{$er_prov_type}_meta",
		function ( $mid, $id, $cle ) use ( $er_prov_type ) {
			if ( ER_PROV_META !== $cle && ( 0 === strpos( $cle, 'er_' ) || '_global_unique_id' === $cle ) ) {
				$avant = 'term' === $er_prov_type ? get_term_meta( (int) $id, $cle, true ) : get_post_meta( (int) $id, $cle, true );
				$GLOBALS['er_prov_avant'][ $er_prov_type . ':' . $id . ':' . $cle ] = is_scalar( $avant ) ? (string) $avant : '';
			}
		},
		10,
		3
	);
	// Pas les métas supprimées : une fiche qu'on supprime les supprime toutes, et sa provenance avec.
}
unset( $er_prov_type, $er_prov_geste );

// La présentation d'une personne ou d'une œuvre (la « Description » du terme) : on compare avant et après.
add_action(
	'edit_terms',
	function ( $id, $taxonomie ) {
		if ( isset( er_prov_suivis( $taxonomie )['description'] ) ) {
			$t                                      = get_term( (int) $id, $taxonomie );
			$GLOBALS['er_prov_description'][ $id ] = $t instanceof WP_Term ? (string) $t->description : '';
		}
	},
	10,
	2
);
add_action(
	'edited_term',
	function ( $id, $tt_id, $taxonomie ) {
		if ( ! isset( $GLOBALS['er_prov_description'][ $id ] ) ) {
			return;
		}
		$avant = $GLOBALS['er_prov_description'][ $id ];
		unset( $GLOBALS['er_prov_description'][ $id ] );
		$t = get_term( (int) $id, $taxonomie );
		if ( $t instanceof WP_Term && trim( $avant ) !== trim( (string) $t->description ) ) {
			er_prov_noter( 'term', $id, 'description', $t->description );
		}
	},
	10,
	3
);

/* Ce qui en sort -------------------------------------------------------------------------------------------------- */

/**
 * L'adresse de la référence d'une valeur : la notice, l'entité, l'article.
 *
 * @param array $e Une valeur notée.
 */
function er_prov_lien( $e ) {
	$r = (string) ( $e['r'] ?? '' );
	if ( '' === $r ) {
		return '';
	}
	if ( preg_match( '#^https?://#', $r ) ) {
		return $r;
	}
	if ( 'journal' === ( $e['s'] ?? '' ) && ctype_digit( $r ) ) {
		return 'publish' === get_post_status( (int) $r ) ? (string) get_permalink( (int) $r ) : '';
	}
	$modele = er_prov_sources()[ $e['s'] ?? '' ][2] ?? '';
	return '' !== $modele && preg_match( '/^[A-Za-z0-9:._-]+$/', $r ) ? sprintf( $modele, $r ) : '';
}

/**
 * Les sources publiques d'une fiche : pour chaque champ rempli, la plus récente.
 *
 * @param WP_Term|WP_Post $objet La fiche.
 * @return array<int, array{champ: string, libelle: string, source: string, nom: string, lien: string, date: string}>
 */
function er_prov_publiques( $objet ) {
	if ( $objet instanceof WP_Term ) {
		$type  = 'term';
		$id    = $objet->term_id;
		$sorte = $objet->taxonomy;
	} elseif ( $objet instanceof WP_Post ) {
		$type  = 'post';
		$id    = $objet->ID;
		$sorte = $objet->post_type;
	} else {
		return array();
	}
	$suivis  = er_prov_suivis( $sorte );
	$sources = er_prov_sources();
	$sortie  = array();
	foreach ( er_prov_lire( $type, $id ) as $champ => $entrees ) {
		$e = $entrees[0] ?? null;
		if ( ! $e || '' === (string) $e['v'] || empty( $sources[ $e['s'] ][1] ) ) {
			continue;
		}
		$sortie[] = array(
			'champ'   => $champ,
			'libelle' => $suivis[ $champ ] ?? $champ,
			'source'  => $e['s'],
			'nom'     => $sources[ $e['s'] ][0],
			'lien'    => er_prov_lien( $e ),
			'date'    => (string) $e['d'],
		);
	}
	return $sortie;
}

/**
 * « de » devant le nom d'une source : du catalogue, de la saisie, de l'ancien site, d'Open Library, de Wikidata.
 *
 * @param string $nom Le nom de la source (er_prov_sources()).
 */
function er_prov_de( $nom ) {
	if ( 0 === strpos( $nom, 'le ' ) ) {
		return 'du ' . substr( $nom, 3 );
	}
	if ( 0 === strpos( $nom, 'les ' ) ) {
		return 'des ' . substr( $nom, 4 );
	}
	return ( preg_match( '/^[aeiouyhéèêâàîôûAEIOUYHÉ]/u', $nom ) && ! preg_match( '/^(la |l’|l\')/u', $nom ) ? 'd’' : 'de ' ) . $nom;
}

/**
 * Le nom d'une source comme un titre, sans son article : « Catalogue de la BnF », « Sudoc », « Ancien site ».
 *
 * @param string $nom Le nom de la source (er_prov_sources()).
 */
function er_prov_titre( $nom ) {
	$t = preg_replace( '/^(le |la |les |l’|l\')/u', '', $nom );
	return mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 );
}

/**
 * Une valeur notée, en une phrase pour le back-office : « De Wikidata (Q34474), vérifiée par l'équipe, par André,
 * le 23 décembre 2026 » ; « Saisie par André, le 23 décembre 2026 ».
 *
 * @param array $e Une valeur notée.
 */
function er_prov_phrase( $e ) {
	$sources = er_prov_sources();
	$qui     = ! empty( $e['p'] ) && function_exists( 'get_userdata' ) ? get_userdata( (int) $e['p'] ) : null;
	$date    = ! empty( $e['d'] ) ? sprintf(
		/* translators: une date. */
		__( 'le %s', 'er-librairie' ),
		wp_date( 'j F Y', strtotime( $e['d'] . ' 12:00' ) )
	) : '';
	if ( 'saisie' === $e['s'] ) {
		$morceaux = array(
			$qui ? sprintf(
				/* translators: le nom d'un membre de l'équipe. */
				__( 'Saisie par %s', 'er-librairie' ),
				$qui->display_name
			) : __( 'Saisie', 'er-librairie' ),
		);
	} else {
		$de       = er_prov_de( $sources[ $e['s'] ][0] ?? $e['s'] );
		$morceaux = array( mb_strtoupper( mb_substr( $de, 0, 1 ) ) . mb_substr( $de, 1 ) );
		$ref      = (string) ( $e['r'] ?? '' );
		if ( '' !== $ref && ! preg_match( '#^https?://#', $ref ) ) {
			$morceaux[0] .= ' (' . ( ctype_digit( $ref ) ? '#' : '' ) . $ref . ')';
		}
		$certitude = er_prov_certitudes()[ $e['c'] ?? '' ] ?? '';
		if ( 'verifiee' === ( $e['c'] ?? '' ) && $qui ) {
			/* translators: le nom d'un membre de l'équipe. */
			$morceaux[] = sprintf( __( 'vérifiée par %s', 'er-librairie' ), $qui->display_name );
		} else {
			if ( '' !== $certitude ) {
				$morceaux[] = $certitude;
			}
			if ( $qui ) {
				/* translators: le nom d'un membre de l'équipe. */
				$morceaux[] = sprintf( __( 'par %s', 'er-librairie' ), $qui->display_name );
			}
		}
	}
	if ( '' !== $date ) {
		$morceaux[] = $date;
	}
	return implode( ', ', $morceaux );
}

/**
 * Le tableau des sources d'une fiche, au back-office : un champ par ligne, sa valeur, d'où elle vient.
 *
 * @param string $type  term ou post.
 * @param int    $id    La fiche.
 * @param string $sorte La taxonomie ou le type de contenu.
 */
function er_prov_tableau( $type, $id, $sorte ) {
	$tout   = er_prov_lire( $type, $id );
	$suivis = er_prov_suivis( $sorte );
	if ( ! $tout ) {
		return '<p class="description">' . esc_html__( 'Rien de noté pour l’instant : la source de chaque champ se note dès qu’il change.', 'er-librairie' ) . '</p>';
	}
	$html = '<table class="widefat striped er-prov"><tbody>';
	foreach ( $tout as $champ => $entrees ) {
		$e     = $entrees[0];
		$lien  = er_prov_lien( $e );
		$html .= '<tr><th scope="row">' . esc_html( $suivis[ $champ ] ?? $champ ) . '</th><td>'
			. ( '' === (string) $e['v'] ? '<em>' . esc_html__( 'effacé', 'er-librairie' ) . '</em>' : esc_html( mb_substr( (string) $e['v'], 0, 120 ) ) )
			. '</td><td>' . esc_html( er_prov_phrase( $e ) )
			. ( '' !== $lien ? ' — <a href="' . esc_url( $lien ) . '" target="_blank" rel="noopener">' . esc_html__( 'voir', 'er-librairie' ) . '</a>' : '' )
			. '</td></tr>';
	}
	return $html . '</tbody></table>';
}

foreach ( array( 'auteur', 'er_oeuvre' ) as $er_prov_taxonomie ) {
	add_action(
		"{$er_prov_taxonomie}_edit_form_fields",
		function ( $terme ) {
			echo '<tr class="form-field"><th scope="row">' . esc_html__( 'D’où viennent ces données', 'er-librairie' ) . '</th><td>'
				. er_prov_tableau( 'term', $terme->term_id, $terme->taxonomy ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé dans er_prov_tableau.
				. '</td></tr>';
		},
		90
	);
}
unset( $er_prov_taxonomie );

// Dans les données de /id/… (identifiants-perennes.php) : les sources, comme des adresses.
add_filter(
	'er_id_donnees',
	function ( $d, $genre, $f ) {
		if ( ! $d ) {
			return $d;
		}
		$liens = array_values( array_unique( array_filter( wp_list_pluck( er_prov_publiques( $f ), 'lien' ) ) ) );
		if ( $liens ) {
			$d['isBasedOn'] = $liens;
		}
		return $d;
	},
	20,
	3
);

/* Reprendre l'histoire connue ------------------------------------------------------------------------------------- */

/**
 * Ce qu'une notice a posé (er_notice : « pages », « année »…) → les clés de méta.
 */
function er_prov_notice_cles() {
	return array(
		'isbn'              => array( '_global_unique_id', 'er_isbn' ),
		'pages'             => array( 'er_pages' ),
		'année'             => array( 'er_annee' ),
		'éditeur'           => array( 'er_editeur' ),
		'première parution' => array( 'er_premiere_parution' ),
		'titre uniforme'    => array( 'er_titre_uniforme' ),
		'texte : extraits'  => array( 'er_texte' ),
		'rameau'            => array( 'er_rameau' ),
	);
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * La provenance des champs que les notices ont déjà posés : wp er provenance reprendre [appliquer].
	 *
	 * @param array $args « appliquer ».
	 */
	WP_CLI::add_command(
		'er provenance reprendre',
		function ( $args ) {
			$appliquer = in_array( 'appliquer', $args, true );
			$ids       = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_key'       => 'er_notice', // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			$livres    = 0;
			$champs    = 0;
			foreach ( $ids as $id ) {
				$n = json_decode( (string) get_post_meta( $id, 'er_notice', true ), true );
				if ( ! is_array( $n ) || empty( $n['source'] ) ) {
					continue;
				}
				$tout  = er_prov_lire( 'post', $id );
				$avant = $tout;
				foreach ( (array) ( $n['pose'] ?? array() ) as $pose ) {
					foreach ( er_prov_notice_cles()[ $pose ] ?? array() as $cle ) {
						$valeur = trim( (string) get_post_meta( $id, $cle, true ) );
						if ( '' === $valeur || isset( $tout[ $cle ] ) ) {
							continue;
						}
						$tout = er_prov_ajouter(
							$tout,
							$cle,
							array(
								'v' => $valeur,
								's' => sanitize_key( $n['source'] ),
								'r' => (string) ( $n['lien'] ?? '' ),
								'c' => 'sure',
								'p' => 0,
								'd' => (string) ( $n['date'] ?? '' ),
							)
						);
						++$champs;
					}
				}
				if ( $tout !== $avant ) {
					++$livres;
					if ( $appliquer ) {
						er_prov_ecrire( 'post', $id, $tout );
					}
				}
			}
			WP_CLI::success( sprintf( '%d livres, %d champs dont la source est connue%s.', $livres, $champs, $appliquer ? ' : notés' : ' (rien d’écrit : « appliquer » pour le faire)' ) );
		}
	);
}
