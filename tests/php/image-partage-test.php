<?php
/**
 * L'image de partage d'une vidéo (theme/editeurs-reunis/inc/image-partage.php).
 *
 * @package editeurs-reunis
 */

function test_partage_un_titre_d_oeuvre_reste_dans_son_mot() {
	$mots = er_partage_mots( 'Comment le manuscrit d’*Août quatorze* a quitté Moscou' );
	egal( 8, count( $mots ) );
	egal( array( array( 'd’', false ), array( 'Août', true ) ), $mots[3], 'd’ et Août, un seul mot' );
	egal( array( array( 'quatorze', true ) ), $mots[4] );
	egal( array( array( 'a', false ) ), $mots[5] );
}

function test_partage_les_insecables_ne_coupent_pas() {
	$mots = er_partage_mots( "à 17\u{202F}h\u{202F}45" );
	egal( 2, count( $mots ), 'les espaces fines insécables restent dans le mot' );
	vrai( er_partage_largeur( "17\u{202F}h", 'garamond', 80 ) > er_partage_largeur( '17h', 'garamond', 80 ), 'l’espace fine prend sa place' );
}

function test_partage_les_lignes_sont_equilibrees() {
	$mots   = er_partage_mots( 'Soljenitsyne, auteur de la maison YMCA-Press' );
	$serre  = er_partage_lignes( $mots, 80, -0.96, 718, false );
	$egales = er_partage_lignes( $mots, 80, -0.96, 718, true );
	egal( count( $serre ), count( $egales ), 'autant de lignes' );
	$l = array_map(
		function ( $ligne ) {
			return array_sum( array_map( 'count', $ligne ) );
		},
		$egales
	);
	vrai( abs( count( $egales[0] ) - count( $egales[ count( $egales ) - 1 ] ) ) <= 2, 'des lignes de longueur voisine' );
	vrai( array_sum( $l ) >= 6, 'tous les mots' );
}

function test_partage_l_image_fait_1200_sur_630() {
	if ( ! function_exists( 'imagettftext' ) ) {
		vrai( true, 'GD sans FreeType : pas d’image' );
		return;
	}
	$sortie = sys_get_temp_dir() . '/er-partage-essai.jpg';
	$ok     = er_partage_dessiner(
		array(
			'affiche' => '',
			'serie'   => 'Histoires de YMCA-Press',
			'titre'   => 'Comment le manuscrit d’*Août quatorze* a quitté Moscou en secret',
			'site'    => 'Centre Soljenitsyne',
			'sortie'  => $sortie,
		)
	);
	vrai( $ok, 'dessinée' );
	$taille = getimagesize( $sortie );
	egal( array( 1200, 630 ), array( $taille[0], $taille[1] ) );
	unlink( $sortie );
}
