<?php
/**
 * Les photos sur le triptyque (28 nov. 2026) : une, deux ou trois photos, chacune sur les colonnes du triptyque qu'on
 * veut, une colonne pour une verticale, deux ou trois pour une horizontale, toutes à la hauteur d'une photo du
 * triptyque ; les légendes dans une colonne libre, en bas, à 40 px des photos, comme les liens de la marge du texte.
 * Sans colonne libre, chaque légende sous sa photo.
 *
 * Dans l'éditeur : le groupe porte la classe er-pt-sur-triptyque (le pattern « Une, deux ou trois photos sur le
 * triptyque », patterns/pt-sur-triptyque.php) ; chaque photo prend ses colonnes dans le panneau Styles du bloc Image
 * (« Colonne 1 du triptyque »… « Colonnes 2 et 3 du triptyque (horizontale) », « Toute la largeur du triptyque »).
 * Une photo sans style prend la première place libre, sur deux colonnes si elle est horizontale. Le dessin est dans
 * assets/css/32-page-type.css.
 *
 * @package editeurs-reunis
 */

/**
 * La disposition des photos : leurs colonnes, la colonne des légendes, leur rang de gauche à droite.
 *
 * Une photo verticale prend une colonne, une horizontale deux (1 et 2, ou 2 et 3) ou les trois. Une photo qui ne
 * demande rien prend la première place libre à sa largeur (deux colonnes si elle est horizontale) ; une photo qui ne
 * tient plus à sa largeur se resserre sur une colonne.
 *
 * La légende va dans la colonne libre juste à droite des photos ; sans colonne libre à droite, dans la plus proche à
 * gauche (« cote » vaut alors « gauche » : la légende se cale contre les photos). Pas de colonne libre, ou plus de
 * trois photos : les légendes sous les photos (« legende » vaut 0). Avec deux photos et une colonne de légendes,
 * chaque légende dit de quelle photo elle parle (« ou » : « gauche » ou « droite »).
 *
 * @param array[] $demandes Pour chaque photo, dans l'ordre de la page : array( debut, largeur ) ; debut 0 : aucune
 *                          colonne demandée ; largeur 1, 2 ou 3.
 * @return array{cols: int[], largeurs: int[], legende: int, cote: string, rangs: int[], ou: string[]}
 */
function er_pt_disposition( array $demandes ) {
	$demandes = array_values( $demandes );
	$n        = count( $demandes );
	$cols     = array_fill( 0, $n, 0 );
	$largeurs = array_fill( 0, $n, 1 );
	$prises   = array();
	$place    = function ( $debut, $largeur ) use ( &$prises ) {
		$voulues = range( $debut, $debut + $largeur - 1 );
		return $debut >= 1 && $debut + $largeur - 1 <= 3 && ! array_intersect( $voulues, $prises ) ? $voulues : null;
	};
	foreach ( $demandes as $i => $d ) {
		list( $debut, $largeur ) = array_map( 'intval', array_values( (array) $d ) + array( 0, 1 ) );
		$largeurs[ $i ]          = max( 1, min( 3, $largeur ) );
		$voulues                 = $debut ? $place( $debut, $largeurs[ $i ] ) : null;
		if ( $voulues ) {
			$cols[ $i ] = $debut;
			$prises     = array_merge( $prises, $voulues );
		}
	}
	foreach ( $cols as $i => $c ) {
		if ( $c ) {
			continue;
		}
		foreach ( array_unique( array( $largeurs[ $i ], 1 ) ) as $largeur ) {
			foreach ( array( 1, 2, 3 ) as $debut ) {
				$voulues = $place( $debut, $largeur );
				if ( $voulues ) {
					$cols[ $i ]     = $debut;
					$largeurs[ $i ] = $largeur;
					$prises         = array_merge( $prises, $voulues );
					continue 3;
				}
			}
		}
		$largeurs[ $i ] = 1;
	}

	$libres  = array_values( array_diff( array( 1, 2, 3 ), $prises ) );
	$legende = 0;
	$cote    = 'droite';
	if ( $prises && $libres && $n <= 3 && ! in_array( 0, $cols, true ) ) {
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

	return compact( 'cols', 'largeurs', 'legende', 'cote', 'rangs', 'ou' );
}

/**
 * Une photo est-elle horizontale ? D'après sa taille dans la médiathèque (la classe wp-image-<id>), à défaut d'après
 * les attributs width et height de l'image.
 *
 * @param string $figure La figure rendue.
 */
function er_pt_horizontale( $figure ) {
	if ( preg_match( '#\bwp-image-(\d+)\b#', $figure, $m ) && function_exists( 'wp_get_attachment_metadata' ) ) {
		$meta = wp_get_attachment_metadata( (int) $m[1] );
		if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			return $meta['width'] > $meta['height'];
		}
	}
	if ( preg_match( '#<img\b[^>]*\bwidth="(\d+)"[^>]*\bheight="(\d+)"#', $figure, $t ) ) {
		return (int) $t[1] > (int) $t[2];
	}
	// Une image du thème (er_pt_photo( 'triptyques/peintre.jpg' )) : sa forme, lue dans le fichier.
	if ( function_exists( 'get_theme_file_path' ) && preg_match( '#<img\b[^>]*\bsrc="[^"]*/assets/images/([a-z0-9/_-]+\.(?:jpe?g|png|webp))"#i', $figure, $s ) ) {
		$fichier = get_theme_file_path( 'assets/images/' . $s[1] );
		$dims    = is_readable( $fichier ) ? getimagesize( $fichier ) : false;
		if ( $dims ) {
			return $dims[0] > $dims[1];
		}
	}
	return false;
}

/**
 * Le groupe des photos sur le triptyque, disposé : la colonne, la largeur et le rang de chaque photo (er-pt-col-2,
 * er-pt-larg-2, er-pt-rang-1), la colonne des légendes sur le groupe (er-pt-leg-3, er-pt-leg-dessous,
 * er-pt-leg-gauche) et, avec deux photos, « À gauche · » ou « À droite · » en tête de chaque légende.
 *
 * Le style du bloc Image dit les colonnes : triptyque-1, -2, -3 (une verticale), triptyque-12, -23 (une horizontale
 * sur deux colonnes), triptyque-123 (toute la largeur).
 *
 * @param string $html Le groupe rendu.
 * @return string
 */
function er_pt_sur_triptyque( $html ) {
	if ( ! preg_match_all( '#<figure\b[^>]*\bwp-block-image\b[^>]*>.*?</figure>#s', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		return $html;
	}
	$figures  = $m[0];
	$demandes = array_map(
		function ( $f ) {
			if ( preg_match( '#\bis-style-triptyque-(123|12|23|1|2|3)\b#', $f[0], $c ) ) {
				return array( (int) $c[1][0], strlen( $c[1] ) );
			}
			return array( 0, er_pt_horizontale( $f[0] ) ? 2 : 1 );
		},
		$figures
	);
	$d        = er_pt_disposition( $demandes );
	$mots     = array(
		'gauche' => __( 'À gauche', 'editeurs-reunis' ),
		'droite' => __( 'À droite', 'editeurs-reunis' ),
	);

	for ( $i = count( $figures ) - 1; $i >= 0; $i-- ) {
		list( $figure, $position ) = $figures[ $i ];
		$classes  = 'er-pt-col-' . $d['cols'][ $i ] . ( $d['largeurs'][ $i ] > 1 ? ' er-pt-larg-' . $d['largeurs'][ $i ] : '' ) . ( isset( $d['rangs'][ $i ] ) ? ' er-pt-rang-' . $d['rangs'][ $i ] : '' );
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

// Les colonnes de chaque photo, dans le panneau Styles du bloc Image ; sans effet hors du groupe des photos.
add_action(
	'init',
	function () {
		$styles = array(
			'1'   => __( 'Colonne 1 du triptyque', 'editeurs-reunis' ),
			'2'   => __( 'Colonne 2 du triptyque', 'editeurs-reunis' ),
			'3'   => __( 'Colonne 3 du triptyque', 'editeurs-reunis' ),
			'12'  => __( 'Colonnes 1 et 2 du triptyque (horizontale)', 'editeurs-reunis' ),
			'23'  => __( 'Colonnes 2 et 3 du triptyque (horizontale)', 'editeurs-reunis' ),
			'123' => __( 'Toute la largeur du triptyque', 'editeurs-reunis' ),
		);
		foreach ( $styles as $cols => $libelle ) {
			register_block_style(
				'core/image',
				array(
					'name'  => 'triptyque-' . $cols,
					'label' => $libelle,
				)
			);
		}
	}
);
