<?php
/**
 * Les noms liés : dans chaque texte du site, le nom d'une personne qui a sa page devient un lien vers cette page, à sa
 * première mention. Le pendant des titres liés (liens-livres.php), dans les mêmes textes et aux mêmes conditions (André,
 * 10 déc. 2026 : « Ta des livres qui ne renvoient à rien etc alors que ça devrait être automatique »).
 *
 * - Le nom entier, sous toutes les graphies de la fiche : « Ivan Bounine », « Иван Бунин », « Pierre Struve » ; sans
 *   « Père », « Mère », « Saint », « Monseigneur »… devant : « le père Serge Boulgakov ».
 * - Le nom de famille seul (« Bounine », « Merejkovski »), quand une seule personne le porte, qu'il a quatre lettres
 *   au moins et qu'il n'est ni précédé ni suivi d'un autre mot à majuscule : « Nikita Struve » n'est pas Pierre.
 *   « Struve », que portent plusieurs personnes, ne se lie jamais seul ; ni un nom très répandu (« Ivanov ») ; et
 *   seulement pour une personne qu'on connaît bien sur le site (deux livres au moins, ou une biographie) : le
 *   traducteur d'un seul livre ne prend pas la place de l'écrivain qui porte le même nom.
 * - Chaque mot du nom porte sa majuscule dans le texte. Un nom pris dans celui d'une institution, d'un prix, d'une rue
 *   (« Centre culturel Alexandre Soljenitsyne », « prix Bounine ») ne se lie pas.
 * - Une personne n'est liée qu'une fois par page ; jamais sur sa propre page, ni dans un lien, un titre, un bouton, une
 *   légende de vignette (le parcours des titres liés, er_liens_parcourir()).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les titres qui précèdent un nom sans en faire partie : « Père Serge Boulgakov » se dit aussi « Serge Boulgakov ».
 */
function er_noms_titres() {
	return array( 'père', 'mère', 'p.', 'saint', 'sainte', 'monseigneur', 'mgr', 'métropolite', 'archimandrite', 'archevêque', 'évêque', 'abbé', 'prot.', 'прот.', 'протоиерей', 'мать', 'отец', 'о.', 'митрополит', 'архимандрит', 'святой' );
}

/**
 * Les mots d'un texte, avec leur place (en octets) : [mot, début, fin]. Les entités HTML (« &nbsp; ») ne sont pas des mots.
 *
 * @param string $texte Le texte.
 * @return array<int,array{0:string,1:int,2:int}>
 */
function er_noms_mots( $texte ) {
	$mots = array();
	if ( preg_match_all( '/(?<![&#\p{L}\p{N}])[\p{L}\p{N}]+(?:[’\'\-][\p{L}\p{N}]+)*(?!;)/u', $texte, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as list( $mot, $debut ) ) {
			// L'élision n'est pas du nom : « d’Anton Tchekhov », « l’abbé ».
			if ( preg_match( '/^(?:qu|[dljnscmt])[’\']\K(?=\p{L})/iu', $mot, $e, PREG_OFFSET_CAPTURE ) ) {
				$debut += $e[0][1];
				$mot    = substr( $mot, $e[0][1] );
			}
			$mots[] = array( $mot, $debut, $debut + strlen( $mot ) );
		}
	}
	return $mots;
}

/**
 * Les clés d'une personne, d'après son nom et ses autres graphies : ses noms entiers (deux mots au moins) et son nom
 * de famille (le dernier mot, quatre lettres au moins ; ou le nom entier d'un seul mot, comme « Teffi »).
 *
 * @param string   $nom      Le nom.
 * @param string[] $graphies Les autres graphies.
 * @return array{entiers: string[], familles: string[]}
 */
function er_noms_formes( $nom, $graphies = array() ) {
	$entiers  = array();
	$familles = array();
	foreach ( array_merge( array( $nom ), (array) $graphies ) as $forme ) {
		$forme = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( (string) $forme, ENT_QUOTES, 'UTF-8' ) ) ) );
		if ( '' === $forme || ( function_exists( 'er_roles_pas_une_personne' ) && er_roles_pas_une_personne( $forme ) ) ) {
			continue;
		}
		$mots = explode( ' ', $forme );
		// Sans le titre de devant : « Père Serge Boulgakov » → « Serge Boulgakov ».
		while ( count( $mots ) > 2 && in_array( mb_strtolower( $mots[0], 'UTF-8' ), er_noms_titres(), true ) ) {
			array_shift( $mots );
		}
		// Les initiales (« А. Солженицын », « П.Б. Струве ») ne font pas un nom à reconnaître dans un texte.
		$initiales = (bool) preg_grep( '/^\p{L}{0,2}\./u', $mots );
		$cle       = er_cle_recherche( implode( ' ', $mots ) );
		if ( count( $mots ) >= 2 && ! $initiales && '' !== $cle ) {
			$entiers[] = $cle;
			$entiers[] = er_cle_recherche( $forme );
		}
		$dernier = end( $mots );
		if ( preg_match( '/^\p{Lu}/u', $dernier ) && mb_strlen( $dernier, 'UTF-8' ) >= ( count( $mots ) >= 2 ? 4 : 5 ) && ! preg_match( '/\./u', $dernier ) ) {
			$familles[] = er_cle_recherche( $dernier );
		}
	}
	return array(
		'entiers'  => array_values( array_unique( array_filter( $entiers ) ) ),
		'familles' => array_values( array_unique( array_filter( $familles ) ) ),
	);
}

/**
 * Le sommier des noms : clé → personne (0 quand plusieurs la portent), pour les noms entiers et les noms de famille.
 * Gardé un jour, refait quand une personne change (er_personnes_cles_perimer).
 *
 * @return array{noms: array<string,int>, familles: array<string,int>, max: int}
 */
function er_noms_sommier() {
	static $sommier = null;
	if ( null !== $sommier && empty( $GLOBALS['er_noms_perimes'] ) ) {
		return $sommier;
	}
	$GLOBALS['er_noms_perimes'] = false;
	$garde                      = get_transient( 'er_noms_sommier' );
	if ( is_array( $garde ) && isset( $garde['noms'] ) ) {
		$sommier = $garde;
		return $sommier;
	}
	$termes = get_terms(
		array(
			'taxonomy'   => 'auteur',
			'hide_empty' => false,
			'number'     => 6000,
		)
	);
	$sommier = er_noms_sommier_de(
		is_wp_error( $termes ) ? array() : $termes,
		'er_autres_graphies',
		function ( $t ) {
			return (int) $t->count >= 2 || '' !== trim( (string) get_term_meta( $t->term_id, 'er_biographie', true ) );
		}
	);
	set_transient( 'er_noms_sommier', $sommier, DAY_IN_SECONDS );
	return $sommier;
}

/**
 * Le sommier des noms d'une liste de personnes.
 *
 * @param WP_Term[]     $termes   Les personnes.
 * @param callable      $graphies Leurs autres graphies, d'après l'identifiant.
 * @param callable|null $connue   Une personne qu'on connaît assez pour la lier par son seul nom de famille.
 * @return array{noms: array<string,int>, familles: array<string,int>, max: int}
 */
function er_noms_sommier_de( $termes, $graphies, $connue = null ) {
	$communs = array_flip( array_map( 'er_cle_recherche', array( 'Ivanov', 'Petrov', 'Smirnov', 'Popov', 'Kouznetsov', 'Sokolov', 'Volkov', 'Lebedev', 'Kozlov', 'Novikov', 'Morozov', 'Pavlov', 'Semionov', 'Egorov', 'Orlov', 'Vassiliev', 'Mikhaïlov', 'Fiodorov', 'Nikolaïev', 'Alexandrov', 'Tolstoï', 'Benois', 'Martin', 'Bernard', 'Thomas', 'Robert', 'Richard', 'Petit', 'Durand', 'Leroy', 'Moreau', 'Simon', 'Laurent', 'Michel', 'Garcia', 'David', 'Roux', 'Morel', 'Fournier', 'Girard', 'André', 'Mercier', 'Blanc', 'Guerin', 'Boyer', 'Garnier', 'Chevalier', 'François', 'Legrand', 'Gauthier', 'Perrin', 'Robin', 'Clément', 'Henry', 'Nicolas', 'Smith', 'Jones', 'Brown', 'Иванов', 'Петров', 'Смирнов', 'Попов', 'Толстой' ) ) );
	$noms     = array();
	$familles = array();
	$max      = 1;
	foreach ( $termes as $t ) {
		$formes = er_noms_formes( $t->name, is_callable( $graphies ) ? call_user_func( $graphies, $t->term_id ) : array() );
		foreach ( $formes['entiers'] as $cle ) {
			$noms[ $cle ][ (int) $t->term_id ] = true;
			$max                               = max( $max, substr_count( $cle, ' ' ) + 1 );
		}
		foreach ( $formes['familles'] as $cle ) {
			if ( isset( $communs[ $cle ] ) ) {
				continue;
			}
			// Portée par une personne peu connue ici : le nom compte, pour dire qu'il est à plusieurs, sans être lié.
			$familles[ $cle ][ (int) $t->term_id ] = null === $connue || (bool) call_user_func( $connue, $t );
		}
	}
	$un = function ( $ids ) {
		return 1 === count( $ids ) ? (int) array_key_first( $ids ) : 0;
	};
	$connu = function ( $ids ) {
		return 1 === count( $ids ) && reset( $ids ) ? (int) array_key_first( $ids ) : 0;
	};
	return array(
		'noms'     => array_map( $un, $noms ),
		'familles' => array_map( $connu, $familles ),
		'max'      => min( 6, $max ),
	);
}

// Une personne change (son nom, ses graphies) : le sommier est à refaire.
foreach ( array( 'created_auteur', 'edited_auteur', 'delete_auteur' ) as $er_crochet ) {
	add_action(
		$er_crochet,
		function () {
			delete_transient( 'er_noms_sommier' );
			$GLOBALS['er_noms_perimes'] = true;
		}
	);
}
add_action(
	'updated_term_meta',
	function ( $meta_id, $terme, $cle ) {
		if ( 'er_graphies' === $cle ) {
			delete_transient( 'er_noms_sommier' );
			$GLOBALS['er_noms_perimes'] = true;
		}
	},
	10,
	3
);

/**
 * Les personnes déjà liées dans la page, et celle de la page (qu'on ne lie pas chez elle).
 *
 * @param int|null $ajout    Une personne à marquer comme liée.
 * @param bool     $remettre Repartir de zéro.
 * @return array<int,bool>
 */
function er_noms_deja( $ajout = null, $remettre = false ) {
	static $deja = null;
	if ( null === $deja || $remettre ) {
		$deja = array();
		if ( function_exists( 'is_tax' ) && is_tax( 'auteur' ) ) {
			$deja[ (int) get_queried_object_id() ] = true;
		}
	}
	if ( null !== $ajout ) {
		$deja[ (int) $ajout ] = true;
	}
	return $deja;
}

/**
 * Les mots qui, juste avant un nom, en font celui d'une institution, d'un prix, d'un lieu.
 */
function er_noms_institutions() {
	static $cles = null;
	if ( null === $cles ) {
		$cles = array_flip( array_map( 'er_cle_recherche', array( 'centre', 'culturel', 'fondation', 'prix', 'musée', 'bibliothèque', 'rue', 'avenue', 'boulevard', 'quai', 'institut', 'maison', 'fonds', 'lycée', 'école', 'université', 'place', 'salle', 'église', 'paroisse', 'центр', 'фонд', 'премия', 'улица', 'дом', 'музей' ) ) );
	}
	return $cles;
}

/**
 * Les petits mots qui ouvrent une phrase avec leur majuscule sans être un prénom : « Puis Bounine refuse ».
 */
function er_noms_mots_outils() {
	static $mots = null;
	if ( null === $mots ) {
		$mots = array_flip( array( 'puis', 'alors', 'mais', 'et', 'ou', 'quand', 'lorsque', 'selon', 'pour', 'avec', 'chez', 'dans', 'après', 'avant', 'comme', 'si', 'ensuite', 'enfin', 'en', 'le', 'la', 'les', 'l', 'un', 'une', 'des', 'du', 'de', 'd', 'à', 'au', 'aux', 'pendant', 'depuis', 'sous', 'sur', 'par', 'ce', 'cette', 'ces', 'son', 'sa', 'ses', 'leur', 'leurs', 'il', 'elle', 'ils', 'elles', 'on', 'tandis', 'ainsi', 'donc', 'car', 'or', 'ni', 'où', 'quant', 'contre', 'entre', 'vers', 'malgré', 'pourtant', 'cependant', 'toutefois', 'déjà', 'aussi', 'même', 'tout', 'tous', 'chaque', 'c’est', 'c\'est', 'voici', 'voilà', 'ni', 'sans', 'outre', 'auprès', 'face', 'ami', 'chère', 'cher', 'и', 'а', 'но', 'в', 'с', 'у', 'о', 'об', 'по', 'для', 'когда', 'потом' ) );
	}
	return $mots;
}

/**
 * Un mot à majuscule juste avant ou après un nom de famille en fait-il un autre nom (« Vera Bounine ») ? Pas s'il
 * n'est qu'un petit mot en tête de phrase (« Puis Bounine »).
 *
 * @param string $mot Le mot.
 */
function er_noms_prenom_possible( $mot ) {
	return ! isset( er_noms_mots_outils()[ mb_strtolower( $mot, 'UTF-8' ) ] );
}

/**
 * Lie les noms dans un morceau de texte (sans balises).
 *
 * @param string   $texte   Le texte.
 * @param array    $sommier er_noms_sommier().
 * @param callable $lien    L'adresse de la page d'une personne, d'après son identifiant ('' : pas de lien).
 */
function er_noms_morceau( $texte, $sommier, $lien ) {
	$mots = er_noms_mots( $texte );
	$n    = count( $mots );
	if ( ! $n ) {
		return $texte;
	}
	$cles     = array_map( fn( $m ) => er_cle_recherche( $m[0] ), $mots );
	$majuscule = array_map( fn( $m ) => (bool) preg_match( '/^\p{Lu}/u', $m[0] ), $mots );
	$colle     = function ( $a, $b ) use ( $mots, $texte ) {
		// Deux mots qui se suivent sans ponctuation entre eux : des espaces seulement.
		$entre = substr( $texte, $mots[ $a ][2], $mots[ $b ][1] - $mots[ $a ][2] );
		return (bool) preg_match( '/^(?:\s|\x{00A0}|\x{202F}|&nbsp;|&#160;)+$/u', $entre );
	};
	$particules  = array( 'von', 'van', 'de', 'der', 'du', 'des', 'di', 'da', 'del', 'la', 'le' );
	$institution = er_noms_institutions();
	$poses       = array();
	for ( $i = 0; $i < $n; $i++ ) {
		if ( ! $majuscule[ $i ] ) {
			continue;
		}
		$trouve = 0;
		$long   = 0;
		for ( $k = min( (int) $sommier['max'], $n - $i ); $k >= 1; $k-- ) {
			$j = $i + $k - 1;
			if ( ! $majuscule[ $j ] ) {
				continue;
			}
			$suite = true;
			for ( $x = $i + 1; $x <= $j; $x++ ) {
				if ( ! $colle( $x - 1, $x ) || ( ! $majuscule[ $x ] && ! in_array( mb_strtolower( $mots[ $x ][0], 'UTF-8' ), $particules, true ) ) ) {
					$suite = false;
					break;
				}
			}
			if ( ! $suite ) {
				continue;
			}
			$cle = implode( ' ', array_slice( $cles, $i, $k ) );
			if ( $k >= 2 && isset( $sommier['noms'][ $cle ] ) ) {
				$trouve = (int) $sommier['noms'][ $cle ];
				$long   = $k;
				break;
			}
			if ( 1 === $k && isset( $sommier['familles'][ $cle ] ) ) {
				// Seul, et entouré de mots sans majuscule : pas le morceau d'un autre nom.
				$avant = $i > 0 && $majuscule[ $i - 1 ] && $colle( $i - 1, $i ) && er_noms_prenom_possible( $mots[ $i - 1 ][0] );
				$apres = $i + 1 < $n && $majuscule[ $i + 1 ] && $colle( $i, $i + 1 ) && er_noms_prenom_possible( $mots[ $i + 1 ][0] );
				if ( ! $avant && ! $apres ) {
					$trouve = (int) $sommier['familles'][ $cle ];
					$long   = 1;
				}
				break;
			}
		}
		if ( ! $long ) {
			continue;
		}
		$fin = $i + $long - 1;
		// Le nom d'une institution, d'un prix, d'une rue : « Centre culturel Alexandre Soljenitsyne ».
		$devant = $i > 0 ? $cles[ $i - 1 ] : '';
		if ( $trouve && ( '' === $devant || ! isset( $institution[ $devant ] ) ) && ! isset( er_noms_deja()[ $trouve ] ) ) {
			$url = (string) call_user_func( $lien, $trouve );
			if ( '' !== $url ) {
				$poses[] = array( $mots[ $i ][1], $mots[ $fin ][2], $url );
				er_noms_deja( $trouve );
			}
		}
		$i = $fin;
	}
	foreach ( array_reverse( $poses ) as list( $debut, $fin, $url ) ) {
		$texte = substr( $texte, 0, $debut ) . '<a class="er-lien-nom" href="' . esc_url( $url ) . '">' . substr( $texte, $debut, $fin - $debut ) . '</a>' . substr( $texte, $fin );
	}
	return $texte;
}

/**
 * Lie les titres des livres, puis les noms des personnes : ce que font tous les textes du site (les blocs de texte, les
 * descriptions, le filtre « er_lier_titres »).
 *
 * @param string $html Le HTML.
 */
function er_lier_textes( $html ) {
	return er_lier_noms( er_lier_titres( $html ) );
}

/**
 * Lie les noms dans un morceau de HTML, hors des liens, des titres, des boutons et des endroits « er-sans-liens ».
 *
 * @param string $html Le HTML.
 */
function er_lier_noms( $html ) {
	if ( ! is_string( $html ) || '' === trim( $html ) || ! preg_match( '/\p{Lu}/u', $html ) ) {
		return $html;
	}
	$sommier = er_noms_sommier();
	if ( empty( $sommier['noms'] ) && empty( $sommier['familles'] ) ) {
		return $html;
	}
	$lien = function ( $id ) {
		$url = get_term_link( (int) $id, 'auteur' );
		return is_wp_error( $url ) ? '' : $url;
	};
	return er_liens_parcourir(
		$html,
		function ( $texte ) use ( $sommier, $lien ) {
			return er_noms_morceau( $texte, $sommier, $lien );
		}
	);
}

/**
 * Parcourt le texte d'un morceau de HTML, hors des endroits où l'on ne lie rien (les liens, les titres h1 à h6, les
 * boutons, le code, les légendes, ce qui porte « er-sans-liens ») : chaque morceau de texte passe par $faire.
 *
 * @param string   $html  Le HTML.
 * @param callable $faire Reçoit le texte, rend le texte (avec ses liens).
 */
function er_liens_parcourir( $html, $faire ) {
	$interdits = array( 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'button', 'label', 'script', 'style', 'code', 'pre', 'textarea', 'select', 'option', 'svg', 'math', 'figcaption', 'title', 'noscript', 'iframe' );
	$vides     = array( 'br', 'img', 'hr', 'input', 'meta', 'link', 'source', 'wbr', 'col', 'area', 'base', 'embed', 'track', 'param' );
	$morceaux  = preg_split( '/(<!--.*?-->|<[^>]*>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$pile      = array();
	$bloque    = 0;
	$sortie    = '';
	foreach ( $morceaux as $k => $m ) {
		if ( 1 === $k % 2 ) {
			$sortie .= $m;
			if ( preg_match( '#^<(/?)([a-zA-Z][a-zA-Z0-9-]*)([^>]*?)(/?)>$#s', $m, $b ) ) {
				$nom = strtolower( $b[2] );
				if ( '' === $b[1] ) {
					if ( '/' === $b[4] || in_array( $nom, $vides, true ) ) {
						continue;
					}
					$interdit = in_array( $nom, $interdits, true ) || false !== strpos( $b[3], 'er-sans-liens' );
					$pile[]   = array( $nom, $interdit );
					$bloque  += $interdit ? 1 : 0;
				} else {
					for ( $p = count( $pile ) - 1; $p >= 0; $p-- ) {
						if ( $pile[ $p ][0] === $nom ) {
							foreach ( array_splice( $pile, $p ) as $ferme ) {
								$bloque -= $ferme[1] ? 1 : 0;
							}
							break;
						}
					}
				}
			}
			continue;
		}
		$sortie .= ( $bloque > 0 || '' === trim( $m ) ) ? $m : call_user_func( $faire, $m );
	}
	return $sortie;
}
