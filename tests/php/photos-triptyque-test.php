<?php
/**
 * Les photos sur le triptyque (theme/editeurs-reunis/inc/photos-triptyque.php).
 *
 * @package editeurs-reunis
 */

function test_photos_legende_a_droite_des_photos() {
	egal( 2, er_pt_disposition( array( 1 ) )['legende'], 'une photo en 1 : la légende en 2' );
	egal( 3, er_pt_disposition( array( 2 ) )['legende'], 'une photo en 2 : la légende en 3' );
	egal( 3, er_pt_disposition( array( 1, 2 ) )['legende'], 'deux photos en 1 et 2 : la légende en 3' );
	egal( 2, er_pt_disposition( array( 1, 3 ) )['legende'], 'deux photos en 1 et 3 : la légende entre les deux' );
	egal( 'droite', er_pt_disposition( array( 1, 3 ) )['cote'] );
}

function test_photos_legende_a_gauche_sans_place_a_droite() {
	$d = er_pt_disposition( array( 3 ) );
	egal( 2, $d['legende'] );
	egal( 'gauche', $d['cote'] );
	$d = er_pt_disposition( array( 2, 3 ) );
	egal( 1, $d['legende'] );
	egal( 'gauche', $d['cote'] );
}

function test_photos_trois_legendes_dessous() {
	egal( 0, er_pt_disposition( array( 1, 2, 3 ) )['legende'] );
	egal( array( '', '', '' ), array_values( er_pt_disposition( array( 1, 2, 3 ) )['ou'] ) );
	egal( 0, er_pt_disposition( array( 0, 0, 0, 0 ) )['legende'], 'plus de trois photos' );
}

function test_photos_sans_colonne_prennent_la_premiere_libre() {
	egal( array( 1, 2 ), er_pt_disposition( array( 0, 0 ) )['cols'] );
	egal( array( 1, 3 ), er_pt_disposition( array( 0, 3 ) )['cols'] );
	egal( array( 2, 1 ), er_pt_disposition( array( 2, 0 ) )['cols'] );
	egal( array( 2, 1 ), er_pt_disposition( array( 2, 2 ) )['cols'], 'deux photos sur la même colonne' );
}

function test_photos_rangs_et_mots_de_gauche_a_droite() {
	$d = er_pt_disposition( array( 3, 1 ) );
	egal( array( 0 => 2, 1 => 1 ), $d['rangs'] );
	egal( 'droite', $d['ou'][0] );
	egal( 'gauche', $d['ou'][1] );
	egal( '', er_pt_disposition( array( 2 ) )['ou'][0], 'une seule photo : pas de mot' );
}

function test_photos_groupe_dispose() {
	$photo = fn( $style, $legende ) => '<figure class="wp-block-image size-full' . ( $style ? ' is-style-triptyque-' . $style : '' ) . '"><img src="a.jpg" alt=""/><figcaption class="wp-element-caption">' . $legende . '</figcaption></figure>';
	$html  = er_pt_sur_triptyque( '<div class="wp-block-group alignfull er-pt er-pt-sur-triptyque">' . $photo( 3, 'Deux' ) . $photo( 2, 'Un' ) . '</div>' );
	vrai( false !== strpos( $html, '<div class="er-pt-leg-1 er-pt-leg-gauche wp-block-group' ), 'la légende à gauche : ' . $html );
	vrai( false !== strpos( $html, '<figure class="er-pt-col-3 er-pt-rang-2 wp-block-image' ), $html );
	vrai( false !== strpos( $html, '<figure class="er-pt-col-2 er-pt-rang-1 wp-block-image' ), $html );
	vrai( false !== strpos( $html, '<span class="er-pt-ou">À droite · </span>Deux' ), $html );
	vrai( false !== strpos( $html, '<span class="er-pt-ou">À gauche · </span>Un' ), $html );
	$html = er_pt_sur_triptyque( '<div class="wp-block-group er-pt-sur-triptyque">' . $photo( 0, 'A' ) . $photo( 0, 'B' ) . $photo( 0, 'C' ) . '</div>' );
	vrai( false !== strpos( $html, '<div class="er-pt-leg-dessous wp-block-group' ), $html );
	vrai( false === strpos( $html, 'er-pt-ou' ), 'trois photos : pas de mot' );
}
