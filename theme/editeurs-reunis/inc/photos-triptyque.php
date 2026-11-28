<?php
/**
 * Les photos sur le triptyque (28 nov. 2026) : une, deux ou trois photos, chacune sur la colonne du triptyque qu'on
 * veut ; les légendes dans une colonne libre, en bas, à 40 px des photos, comme les liens de la marge du texte. Avec
 * trois photos, plus de colonne libre : chaque légende sous sa photo.
 *
 * Dans l'éditeur : le groupe porte la classe er-pt-sur-triptyque (le pattern « Une, deux ou trois photos sur le
 * triptyque », patterns/pt-sur-triptyque.php) ; chaque photo prend sa colonne dans le panneau Styles du bloc Image
 * (« Colonne 1 du triptyque », 2 ou 3). Une photo sans colonne prend la première libre. Le dessin est dans
 * assets/css/32-page-type.css.
 *
 * @package editeurs-reunis
 */

/**
 * La disposition des photos : leur colonne, la colonne des légendes, leur rang de gauche à droite.
 *
 * La légende va dans la colonne libre juste à droite des photos ; sans colonne libre à droite, dans la plus proche à
 * gauche (« cote » vaut alors « gauche » : la légende se cale contre les photos). Pas de colonne libre, ou plus de
 * trois photos : les légendes sous les photos (« legende » vaut 0). Avec deux photos et une colonne de légendes,
 * chaque légende dit de quelle photo elle parle (« ou » : « gauche » ou « droite »).
 *
 * @param int[] $demandes La colonne demandée par chaque photo, dans l'ordre de la page (0 : aucune).
 * @return array{cols: int[], legende: int, cote: string, rangs: int[], ou: string[]}
 */
function er_pt_disposition( array $demandes ) {
	$demandes = array_values( $demandes );
	$cols     = array_fill( 0, count( $demandes ), 0 );
	$prises   = array();
	foreach ( $demandes as $i => $c ) {
		$c = (int) $c;
		if ( $c >= 1 && $c <= 3 && ! in_array( $c, $prises, true ) ) {
			$cols[ $i ] = $c;
			$prises[]   = $c;
		}
	}
	foreach ( $cols as $i => $c ) {
		$libres = array_values( array_diff( array( 1, 2, 3 ), $prises ) );
		if ( ! $c && $libres ) {
			$cols[ $i ] = $libres[0];
			$prises[]   = $libres[0];
		}
	}

	$libres  = array_values( array_diff( array( 1, 2, 3 ), $prises ) );
	$legende = 0;
	$cote    = 'droite';
	if ( $prises && $libres && count( $demandes ) <= 3 ) {
		$a_droite = array_filter( $libres, fn( $l ) => $l > max( $prises ) );
		$legende  = $a_droite ? min( $a_droite ) : max( $libres );
		$cote     = $legende < min( $prises ) ? 'gauche' : 'droite';
	}

	$ordre = array_filter( $cols );
	asort( $ordre );
	$rangs = array();
	$ou    = array();
	$rang  = 0;
	foreach ( array_keys( $ordre ) as $i ) {
		$rangs[ $i ] = ++$rang;
		$ou[ $i ]    = $legende && 2 === count( $ordre ) ? ( 1 === $rang ? 'gauche' : 'droite' ) : '';
	}
	ksort( $rangs );
	ksort( $ou );

	return compact( 'cols', 'legende', 'cote', 'rangs', 'ou' );
}

/**
 * Le groupe des photos sur le triptyque, disposé : la colonne et le rang de chaque photo (er-pt-col-2,
 * er-pt-rang-1), la colonne des légendes sur le groupe (er-pt-leg-3, er-pt-leg-dessous, er-pt-leg-gauche) et, avec
 * deux photos, « À gauche · » ou « À droite · » en tête de chaque légende.
 *
 * @param string $html Le groupe rendu.
 * @return string
 */
function er_pt_sur_triptyque( $html ) {
	if ( ! preg_match_all( '#<figure\b[^>]*\bwp-block-image\b[^>]*>.*?</figure>#s', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		return $html;
	}
	$figures  = $m[0];
	$demandes = array_map( fn( $f ) => preg_match( '#\bis-style-triptyque-([123])\b#', $f[0], $c ) ? (int) $c[1] : 0, $figures );
	$d        = er_pt_disposition( $demandes );
	$mots     = array(
		'gauche' => __( 'À gauche', 'editeurs-reunis' ),
		'droite' => __( 'À droite', 'editeurs-reunis' ),
	);

	for ( $i = count( $figures ) - 1; $i >= 0; $i-- ) {
		list( $figure, $position ) = $figures[ $i ];
		$classes = 'er-pt-col-' . $d['cols'][ $i ] . ( isset( $d['rangs'][ $i ] ) ? ' er-pt-rang-' . $d['rangs'][ $i ] : '' );
		$nouvelle = preg_replace( '#^<figure\b([^>]*?)\bclass="#', '<figure$1class="' . $classes . ' ', $figure, 1 );
		if ( ! empty( $d['ou'][ $i ] ) ) {
			$nouvelle = preg_replace( '#(<figcaption\b[^>]*>)#', '$1<span class="er-pt-ou">' . esc_html( $mots[ $d['ou'][ $i ] ] ) . ' · </span>', $nouvelle, 1 );
		}
		$html = substr_replace( $html, $nouvelle, $position, strlen( $figure ) );
	}

	$groupe = $d['legende'] ? 'er-pt-leg-' . $d['legende'] . ( 'gauche' === $d['cote'] ? ' er-pt-leg-gauche' : '' ) : 'er-pt-leg-dessous';
	return preg_replace( '#^(\s*<div\b[^>]*?\bclass=")#', '$1' . $groupe . ' ', $html, 1 );
}

add_filter(
	'render_block_core/group',
	function ( $html, $block ) {
		return preg_match( '/(^|\s)er-pt-sur-triptyque(\s|$)/', (string) ( $block['attrs']['className'] ?? '' ) ) ? er_pt_sur_triptyque( $html ) : $html;
	},
	10,
	2
);

// La colonne de chaque photo, dans le panneau Styles du bloc Image ; sans effet hors du groupe des photos.
add_action(
	'init',
	function () {
		foreach ( array( 1, 2, 3 ) as $n ) {
			register_block_style(
				'core/image',
				array(
					'name'  => 'triptyque-' . $n,
					/* translators: %d : le numéro de la colonne, de 1 à 3. */
					'label' => sprintf( __( 'Colonne %d du triptyque', 'editeurs-reunis' ), $n ),
				)
			);
		}
	}
);
