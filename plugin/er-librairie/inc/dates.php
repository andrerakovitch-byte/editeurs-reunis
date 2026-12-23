<?php
/**
 * Lire une date comme on l'écrit (23 déc. 2026) : « Kislovodsk, 11 décembre 1918 », « vers 1874 », « 1874 ? »,
 * « années 1870 », « XIXᵉ siècle », et les dates russes d'avant 1918 au calendrier julien : « 6 (18) mars 1874 »,
 * « 22 février (6 mars) 1874 », « 6 mars 1874 (a. s.) ».
 *
 * Ce qui en sort : la date grégorienne (ISO, pour les données structurées : l'année seule quand elle est
 * approximative), la même en EDTF (la norme des bibliothèques pour les dates incertaines : « 1874~ », « 1874? »,
 * « 187X », « 18XX »), la date julienne quand on la donne, l'année, et ce qui reste (le lieu).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les mois, en français (et leurs abréviations courantes).
 */
function er_date_mois() {
	return array(
		'janvier'   => 1,
		'janv'      => 1,
		'février'   => 2,
		'fevrier'   => 2,
		'févr'      => 2,
		'mars'      => 3,
		'avril'     => 4,
		'avr'       => 4,
		'mai'       => 5,
		'juin'      => 6,
		'juillet'   => 7,
		'juil'      => 7,
		'août'      => 8,
		'aout'      => 8,
		'septembre' => 9,
		'sept'      => 9,
		'octobre'   => 10,
		'oct'       => 10,
		'novembre'  => 11,
		'nov'       => 11,
		'décembre'  => 12,
		'decembre'  => 12,
		'déc'       => 12,
	);
}

/**
 * Le numéro du jour julien d'une date du calendrier julien, et l'inverse vers le grégorien (sans l'extension
 * calendar de PHP, qu'on n'a pas partout).
 *
 * @param int $a L'année.
 * @param int $m Le mois.
 * @param int $j Le jour.
 */
function er_date_julien_vers_gregorien( $a, $m, $j ) {
	$x   = intdiv( 14 - $m, 12 );
	$y   = $a + 4800 - $x;
	$mm  = $m + 12 * $x - 3;
	$jdn = $j + intdiv( 153 * $mm + 2, 5 ) + 365 * $y + intdiv( $y, 4 ) - 32083;
	// Du numéro au grégorien (Richards).
	$f   = $jdn + 1401 + intdiv( intdiv( 4 * $jdn + 274277, 146097 ) * 3, 4 ) - 38;
	$e   = 4 * $f + 3;
	$g   = intdiv( $e % 1461, 4 );
	$h   = 5 * $g + 2;
	$jour = intdiv( $h % 153, 5 ) + 1;
	$mois = ( intdiv( $h, 153 ) + 2 ) % 12 + 1;
	$an   = intdiv( $e, 1461 ) - 4716 + intdiv( 12 + 2 - $mois, 12 );
	return array( $an, $mois, $jour );
}

/**
 * Lit une date.
 *
 * @param string $texte « Kislovodsk, 11 décembre 1918 », « vers 1874 », « 6 (18) mars 1874 »…
 * @return array{iso: string, edtf: string, julien: string, annee: int, reste: string}
 */
function er_date_lire( $texte ) {
	$texte = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $texte ) ) );
	$vide  = array(
		'iso'    => '',
		'edtf'   => '',
		'julien' => '',
		'annee'  => 0,
		'reste'  => $texte,
	);
	if ( '' === $texte ) {
		return $vide;
	}
	$deux = fn( $n ) => sprintf( '%02d', (int) $n );
	// Déjà en ISO (ou en EDTF simple) : « 1918-12-11 », « 1918-12 », « 1874~ ».
	if ( preg_match( '/^(\d{4})(?:-(\d{2}))?(?:-(\d{2}))?([~?%]?)$/', $texte, $m ) ) {
		$iso = $m[1] . ( ! empty( $m[2] ) ? '-' . $m[2] : '' ) . ( ! empty( $m[3] ) ? '-' . $m[3] : '' );
		return array(
			'iso'    => '' === $m[4] ? $iso : $m[1],
			'edtf'   => $iso . $m[4],
			'julien' => '',
			'annee'  => (int) $m[1],
			'reste'  => '',
		);
	}
	// Le siècle : « XIXe siècle », « XIXᵉ s. ».
	if ( preg_match( '/\b([IVX]+)(?:e|ᵉ|ème)\s+(?:siècle|s\.)\s*$/u', $texte, $m ) ) {
		$romains = array(
			'I' => 1,
			'V' => 5,
			'X' => 10,
		);
		$n       = 0;
		$chiffres = str_split( $m[1] );
		foreach ( $chiffres as $i => $c ) {
			$v  = $romains[ $c ];
			$n += ( isset( $chiffres[ $i + 1 ] ) && $romains[ $chiffres[ $i + 1 ] ] > $v ) ? -$v : $v;
		}
		return array(
			'iso'    => '',
			'edtf'   => sprintf( '%02dXX', $n - 1 ),
			'julien' => '',
			'annee'  => 0,
			'reste'  => trim( substr( $texte, 0, -strlen( $m[0] ) ), ' ,' ),
		);
	}
	// La décennie : « années 1870 ».
	if ( preg_match( '/\bannées\s+(\d{3})0\s*$/u', $texte, $m ) ) {
		return array(
			'iso'    => '',
			'edtf'   => $m[1] . 'X',
			'julien' => '',
			'annee'  => 0,
			'reste'  => trim( substr( $texte, 0, -strlen( $m[0] ) ), ' ,' ),
		);
	}
	$mois  = er_date_mois();
	$noms  = implode( '|', array_map( fn( $n ) => preg_quote( $n, '/' ), array_keys( $mois ) ) );
	$style = '(?:\s*\((?:a\.\s*s\.|ancien style|style julien|calendrier julien|n\.\s*s\.|nouveau style)\))?';
	$motif = '/(?P<approx>\b(?:vers|v\.|env\.|environ|c\.|circa)\s+)?'
		. '(?:(?P<j1>\d{1,2})(?:er)?(?:\s*(?:\(|\/)\s*(?P<j2>\d{1,2})(?:er)?\s*\)?)?\s+'
		. '(?:(?P<m1>' . $noms . ')\.?(?:\s*\(\s*(?P<j3>\d{1,2})(?:er)?\s+(?P<m2>' . $noms . ')\.?\s*\))?\s+)?'
		. '|(?P<m0>' . $noms . ')\.?\s+)?'
		. '(?P<a>\d{4})(?P<doute>\s*\?)?(?P<style>' . $style . ')\s*$/iu';
	if ( ! preg_match( $motif, $texte, $m ) ) {
		return $vide;
	}
	$annee = (int) $m['a'];
	$reste = trim( (string) substr( $texte, 0, -strlen( $m[0] ) ), " ,\t" );
	$m1    = mb_strtolower( (string) ( $m['m1'] ?? '' ), 'UTF-8' );
	$m0    = mb_strtolower( (string) ( $m['m0'] ?? '' ), 'UTF-8' );
	$suffixe = ! empty( $m['doute'] ) ? '?' : ( ! empty( $m['approx'] ) ? '~' : '' );
	$sortie  = array(
		'iso'    => (string) $annee,
		'edtf'   => $annee . $suffixe,
		'julien' => '',
		'annee'  => $annee,
		'reste'  => $reste,
	);
	if ( '' !== $suffixe ) {
		return $sortie;
	}
	if ( '' !== $m0 ) {
		$sortie['iso']  = $annee . '-' . $deux( $mois[ $m0 ] );
		$sortie['edtf'] = $sortie['iso'];
		return $sortie;
	}
	if ( '' === $m1 || empty( $m['j1'] ) ) {
		return $sortie;
	}
	$jour  = (int) $m['j1'];
	$no    = $mois[ $m1 ];
	$style = mb_strtolower( (string) ( $m['style'] ?? '' ), 'UTF-8' );
	if ( ! empty( $m['j3'] ) && ! empty( $m['m2'] ) ) {
		// « 22 février (6 mars) 1874 » : le julien, puis le grégorien entre parenthèses.
		$sortie['julien'] = $annee . '-' . $deux( $no ) . '-' . $deux( $jour );
		$sortie['iso']    = $annee . '-' . $deux( $mois[ mb_strtolower( $m['m2'], 'UTF-8' ) ] ) . '-' . $deux( $m['j3'] );
	} elseif ( ! empty( $m['j2'] ) ) {
		// « 6 (18) mars 1874 », « 6/18 mars 1874 » : les deux jours du même mois.
		$sortie['julien'] = $annee . '-' . $deux( $no ) . '-' . $deux( $jour );
		$sortie['iso']    = $annee . '-' . $deux( $no ) . '-' . $deux( $m['j2'] );
	} elseif ( preg_match( '/a\.\s*s\.|ancien|julien/u', $style ) ) {
		// « 6 mars 1874 (a. s.) » : on calcule le grégorien.
		$sortie['julien']       = $annee . '-' . $deux( $no ) . '-' . $deux( $jour );
		list( $ga, $gm, $gj )   = er_date_julien_vers_gregorien( $annee, $no, $jour );
		$sortie['iso']          = $ga . '-' . $deux( $gm ) . '-' . $deux( $gj );
	} else {
		$sortie['iso'] = $annee . '-' . $deux( $no ) . '-' . $deux( $jour );
	}
	$sortie['edtf'] = $sortie['iso'];
	return $sortie;
}
