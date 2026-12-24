<?php
/**
 * Les mots de la page d'un livre en piste A (l'index, retenue le 24 déc. 2026) : de petits outils de texte, sans rien
 * demander à la base, pour la tête (fiche-tete.php), la scène et « Autour de… » (fiche-autour.php) et la rangée
 * « D'un livre à l'autre » (fiche-rangee.php). À part pour être testés (tests/php/fiche-a-test.php).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Un titre ramené à sa forme de comparaison : en bas de casse, sans accents ni ponctuation ni guillemets, le « ё » lu
 * « е », l'apostrophe droite. « L’Archipel du Goulag » et « *L'Archipel du goulag* » se valent.
 *
 * @param string $titre Le titre.
 */
function er_fiche_norme( $titre ) {
	$t = html_entity_decode( (string) $titre, ENT_QUOTES, 'UTF-8' );
	$t = str_replace( array( '’', 'ʼ', '‘', '`' ), "'", $t );
	$t = str_replace( array( 'ё', 'Ё' ), array( 'е', 'Е' ), $t );
	$t = mb_strtolower( remove_accents( $t ), 'UTF-8' );
	$t = ' ' . preg_replace( "/[^\p{L}\p{N}']+/u", ' ', $t ) . ' ';
	// Une apostrophe en bord de mot (un guillemet droit) s'en va ; celle d'une élision reste : « l'archipel ».
	$t = (string) preg_replace( array( "/\s'+/u", "/'+\s/u" ), ' ', $t );
	return trim( (string) preg_replace( '/\s+/u', ' ', $t ) );
}

/**
 * Un moment d'une vidéo, comme on le dit : « 0 min 53 », « 12 min 05 », « 1 h 02 ».
 *
 * @param float $secondes Le moment, en secondes.
 */
function er_fiche_temps( $secondes ) {
	$s = max( 0, (int) floor( (float) $secondes ) );
	if ( $s >= 3600 ) {
		/* translators: 1: les heures, 2: les minutes (« 1 h 02 »). */
		return sprintf( __( '%1$d h %2$02d', 'er-librairie' ), intdiv( $s, 3600 ), intdiv( $s % 3600, 60 ) );
	}
	/* translators: 1: les minutes, 2: les secondes (« 0 min 53 »). */
	return sprintf( __( '%1$d min %2$02d', 'er-librairie' ), intdiv( $s, 60 ), $s % 60 );
}

/**
 * Un paragraphe de la présentation ne fait-il que redire les renseignements de la fiche (« Traduit du russe, préface
 * de…, Fayard, collection Points, 2011, 910 p. ») ? Il est court ; il contient au moins un renseignement ou un nombre ;
 * une fois ôtés les renseignements, les nombres et les mots de la bibliographie, il ne reste presque rien.
 *
 * @param string   $texte Le paragraphe, en texte.
 * @param string[] $infos Les renseignements de la fiche : l'éditeur, la collection, les personnes, le titre…
 */
function er_fiche_redite( $texte, $infos ) {
	$texte = trim( html_entity_decode( (string) $texte, ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $texte || count( preg_split( '/\s+/u', $texte ) ) > 40 ) {
		return false;
	}
	$reste  = ' ' . er_fiche_norme( $texte ) . ' ';
	$trouve = false;
	$infos  = array_filter( array_map( 'er_fiche_norme', (array) $infos ), fn( $i ) => mb_strlen( $i, 'UTF-8' ) >= 3 );
	// Les plus longs d'abord : « Points poche » avant « Points ».
	usort( $infos, fn( $a, $b ) => mb_strlen( $b, 'UTF-8' ) <=> mb_strlen( $a, 'UTF-8' ) );
	foreach ( $infos as $info ) {
		if ( false !== strpos( $reste, ' ' . $info . ' ' ) ) {
			$reste  = str_replace( ' ' . $info . ' ', '  ', $reste );
			$trouve = true;
		}
	}
	if ( preg_match( '/\d/', $reste ) ) {
		$reste  = (string) preg_replace( '/\d+/', ' ', $reste );
		$trouve = true;
	}
	if ( ! $trouve ) {
		return false;
	}
	$vides = array( 'traduit', 'traduite', 'traduits', 'traduites', 'traduction', 'trad', 'du', 'de', 'des', 'd', 'le', 'la', 'les', 'l', 'un', 'une', 'et', 'en', 'par', 'avec', 'sous', 'au', 'aux', 'a', 'russe', 'francais', 'francaise', 'anglais', 'allemand', 'ukrainien', 'italien', 'preface', 'prefacee', 'postface', 'inedite', 'inedit', 'edition', 'editions', 'editeur', 'editrice', 'collection', 'coll', 'n', 'no', 'p', 'pp', 'page', 'pages', 'vol', 'volume', 'volumes', 'tome', 'tomes', 't', 'isbn', 'ean', 'format', 'poche', 'broche', 'relie', 'illustre', 'illustree', 'illustrations', 'ill', 'note', 'notes', 'introduction', 'presentation', 'avant', 'propos', 'direction', 'dir', 'etabli', 'etablie', 'etablis', 'reuni', 'reunis', 'reunie', 'texte', 'textes', 'integral', 'integrale', 'abrege', 'abregee', 'version', 'bilingue', 'paris', 'parution', 'paru', 'parue', 'publie', 'publiee', 'reedition', 'nouvelle', 'cm', 'x', 'g', 'edite', 'editee' );
	$mots  = 0;
	foreach ( preg_split( "/[^\p{L}']+/u", $reste, -1, PREG_SPLIT_NO_EMPTY ) as $mot ) {
		$mot = trim( $mot, "'" );
		if ( mb_strlen( $mot, 'UTF-8' ) >= 2 && ! in_array( $mot, $vides, true ) ) {
			++$mots;
		}
	}
	return $mots <= 1;
}

/**
 * Le contenu des citations en italique, les guillemets en romain (André, toujours) : « <em>…</em> ». Un HTML déjà
 * échappé ; ce qui est déjà en italique n'est pas touché.
 *
 * @param string $html Le HTML.
 */
function er_fiche_citations( $html ) {
	return (string) preg_replace_callback(
		'/«([\s\x{00A0}\x{202F}]*)([^«»<>]+?)([\s\x{00A0}\x{202F}]*)»/u',
		fn( $m ) => '«' . $m[1] . '<em>' . $m[2] . '</em>' . $m[3] . '»',
		(string) $html
	);
}

/**
 * La première lettre en bas de casse quand le texte commence par un article ou un mot qui n'est pas un nom propre
 * (« L’Ukraine » → « l’Ukraine », « Dès 9 ans » → « dès 9 ans ») ; un nom propre reste tel quel (« Louis Martinez »).
 *
 * @param string $texte Le texte (avec ses marques {{ }}, s'il en a).
 */
function er_fiche_bas_de_casse( $texte ) {
	$texte = (string) $texte;
	if ( preg_match( '/^(?:[LD][’\']|(?:Le|La|Les|Un|Une|Des|Du|De|Dès|Au|Aux|Sur|Son|Sa|Ses|Leur|Leurs|Ce|Cette|Ces)(?=\s))/u', $texte ) ) {
		return mb_strtolower( mb_substr( $texte, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $texte, 1, null, 'UTF-8' );
	}
	return $texte;
}

/**
 * Le titre d'une raison de la rangée « D'un livre à l'autre », d'après un module de continuer-modules.php : « Du même
 * auteur », « Sur Alexandre Soljenitsyne », « Les mêmes années : l’après-guerre et le Dégel, 1945-1964 », « De la
 * même main : Louis Martinez ». Avec les marques {{ }} du moteur (er_continuer_html les met en italique).
 *
 * @param array $m Le module : type, sur, titre.
 * @param int   $n Combien de livres il garde.
 */
function er_fiche_raison_titre( $m, $n = 1 ) {
	$type  = (string) ( $m['type'] ?? '' );
	$sur   = trim( (string) ( $m['sur'] ?? '' ) );
	$titre = trim( (string) ( $m['titre'] ?? '' ) );
	if ( 'auteur' === $type ) {
		return __( 'Du même auteur', 'er-librairie' );
	}
	if ( 'cite' === $type ) {
		return 1 === (int) $n ? __( 'Cité dans la présentation', 'er-librairie' ) : __( 'Cités dans la présentation', 'er-librairie' );
	}
	if ( in_array( $type, array( 'numeros', 'volumes' ), true ) ) {
		return '' !== $titre ? $titre : $sur;
	}
	if ( in_array( $type, array( 'epoque', 'sujet', 'rayon' ), true ) && '' !== $titre ) {
		return $sur . ' : ' . er_fiche_bas_de_casse( $titre );
	}
	if ( in_array( $type, array( 'sur-auteur', 'autour', 'oeuvre' ), true ) || '' === $titre ) {
		return $sur;
	}
	return '' !== $sur ? $sur . ' : ' . $titre : $titre;
}

/**
 * Une raison en quelques mots, pour la phrase sous « D'un livre à l'autre » : « du même auteur », « les mêmes années »,
 * « le même thème », « sur Alexandre Soljenitsyne ».
 *
 * @param array $m Le module : type, sur, titre.
 * @param int   $n Combien de livres il garde.
 */
function er_fiche_raison_mots( $m, $n = 1 ) {
	$type = (string) ( $m['type'] ?? '' );
	$sur  = trim( (string) ( $m['sur'] ?? '' ) );
	$fixe = array(
		'auteur'  => __( 'du même auteur', 'er-librairie' ),
		'rayon'   => __( 'le même rayon', 'er-librairie' ),
		'numeros' => __( 'la même revue', 'er-librairie' ),
		'volumes' => __( 'le même ouvrage', 'er-librairie' ),
	);
	if ( isset( $fixe[ $type ] ) ) {
		return $fixe[ $type ];
	}
	if ( 'cite' === $type ) {
		return 1 === (int) $n ? __( 'le livre que cite la présentation', 'er-librairie' ) : __( 'les livres que cite la présentation', 'er-librairie' );
	}
	if ( 'sujet' === $type ) {
		return 'Les mêmes lieux' === $sur ? __( 'les mêmes lieux', 'er-librairie' ) : __( 'le même thème', 'er-librairie' );
	}
	if ( 'epoque' === $type && 0 === strpos( $sur, 'Écrits' ) ) {
		return __( 'la même époque', 'er-librairie' );
	}
	if ( '' === $sur ) {
		return '';
	}
	return mb_strtolower( mb_substr( $sur, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $sur, 1, null, 'UTF-8' );
}

/**
 * La phrase sous « D'un livre à l'autre », d'après ses raisons : « Du même auteur, les mêmes années, le même thème. »
 * Chaque raison une fois.
 *
 * @param string[] $raisons Les raisons, en quelques mots.
 */
function er_fiche_phrase_raisons( $raisons ) {
	$raisons = array_values( array_unique( array_filter( array_map( 'trim', (array) $raisons ), 'strlen' ) ) );
	if ( ! $raisons ) {
		return '';
	}
	$phrase = implode( ', ', $raisons );
	return mb_strtoupper( mb_substr( $phrase, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $phrase, 1, null, 'UTF-8' ) . '.';
}

/**
 * Le moment où commence un passage : deux sous-titres avant celui qui nomme le livre, pour l'entendre arriver.
 *
 * @param array $cues Les sous-titres (a : leur début, en secondes).
 * @param int   $i    Le sous-titre qui nomme le livre.
 * @return array{de:int,a:int,debut:float,fin:float} Les sous-titres gardés (de, a) ; le début et la fin (0 : au bout).
 */
function er_fiche_passage( $cues, $i ) {
	$cues = array_values( (array) $cues );
	$n    = count( $cues );
	if ( ! $n ) {
		return array(
			'de'    => 0,
			'a'     => -1,
			'debut' => 0.0,
			'fin'   => 0.0,
		);
	}
	$i  = max( 0, min( $n - 1, (int) $i ) );
	$de = max( 0, $i - 2 );
	$a  = min( $n - 1, $i + 12 );
	return array(
		'de'    => $de,
		'a'     => $a,
		'debut' => (float) ( $cues[ $de ]['a'] ?? 0 ),
		'fin'   => isset( $cues[ $a + 1 ]['a'] ) ? (float) $cues[ $a + 1 ]['a'] : 0.0,
	);
}

/**
 * Les livres déjà montrés plus haut dans la page (les cartes de la scène d'un livre de la maison) : la rangée « D'un
 * livre à l'autre » ne les redit pas.
 *
 * @param int[] $ajout Les livres qu'on vient de montrer.
 * @return int[] Tous ceux montrés jusqu'ici.
 */
function er_fiche_montres( $ajout = array() ) {
	static $ids = array();
	$ids = array_values( array_unique( array_merge( $ids, array_map( 'intval', (array) $ajout ) ) ) );
	return $ids;
}

/**
 * « de » devant le titre d'un livre, avec l'article qu'appelle un titre fait d'un nom commun (« de l'Anthologie de la
 * poésie russe », « du Journal de La Roue Rouge », « des Contes populaires slaves ») ; sinon comme le moteur de « Pour
 * aller plus loin » (« du Premier Cercle », « de Sartre et l'URSS »). L'article reste hors du titre, en romain : le
 * titre est entre les marques {{ }}.
 *
 * @param string $titre Le titre.
 */
function er_fiche_de_titre( $titre ) {
	$titre   = trim( (string) $titre );
	$noms    = array(
		'Anthologie'     => 'de l’',
		'Histoire'       => 'de l’',
		'Encyclopédie'   => 'de l’',
		'Album'          => 'de l’',
		'Atlas'          => 'de l’',
		'Dictionnaire'   => 'du ',
		'Journal'        => 'du ',
		'Manuel'         => 'du ',
		'Catalogue'      => 'du ',
		'Recueil'        => 'du ',
		'Livre'          => 'du ',
		'Roman'          => 'du ',
		'Récit'          => 'du ',
		'Correspondance' => 'de la ',
		'Grammaire'      => 'de la ',
		'Chronique'      => 'de la ',
		'Lettres'        => 'des ',
		'Mémoires'       => 'des ',
		'Œuvres'         => 'des ',
		'Poésies'        => 'des ',
		'Poèmes'         => 'des ',
		'Récits'         => 'des ',
		'Contes'         => 'des ',
		'Nouvelles'      => 'des ',
		'Carnets'        => 'des ',
		'Cahiers'        => 'des ',
		'Chroniques'     => 'des ',
		'Essais'         => 'des ',
		'Souvenirs'      => 'des ',
		'Écrits'         => 'des ',
		'Entretiens'     => 'des ',
		'Notes'          => 'des ',
		'Pensées'        => 'des ',
	);
	$premier = (string) ( preg_split( '/[\s,:;.]+/u', $titre, 2 )[0] ?? '' );
	if ( isset( $noms[ $premier ] ) ) {
		return $noms[ $premier ] . '{{' . $titre . '}}';
	}
	return function_exists( 'er_continuer_de' ) ? er_continuer_de( '{{' . $titre . '}}' ) : 'de {{' . $titre . '}}';
}

/**
 * Le début commun d'un titre et de ceux de ses voisins (une série : « Anthologie de la poésie russe », pour les volumes
 * du XVIIIe au XXIe siècle) : le plus long, de trois mots au moins, que partage au moins un autre titre ; '' sinon.
 *
 * @param string   $titre   Le titre.
 * @param string[] $autres  Les titres voisins.
 * @return array{tete:string,titres:int[]} Le début, dans la graphie du titre ; les clés des titres qui le partagent.
 */
function er_fiche_serie( $titre, $autres ) {
	$mots  = preg_split( '/[\s\-–—:,;.()]+/u', trim( (string) $titre ), -1, PREG_SPLIT_NO_EMPTY );
	$formes = array();
	foreach ( (array) $autres as $k => $t ) {
		$formes[ $k ] = ' ' . er_fiche_norme( $t ) . ' ';
	}
	for ( $n = count( $mots ) - 1; $n >= 3; $n-- ) {
		$tete   = implode( ' ', array_slice( $mots, 0, $n ) );
		$cle    = ' ' . er_fiche_norme( $tete ) . ' ';
		$titres = array_keys( array_filter( $formes, fn( $f ) => 0 === strpos( $f, $cle ) ) );
		if ( $titres ) {
			return array(
				'tete'   => $tete,
				'titres' => $titres,
			);
		}
	}
	return array(
		'tete'   => '',
		'titres' => array(),
	);
}
