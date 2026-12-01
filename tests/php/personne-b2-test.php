<?php
/**
 * La page d'une personne, notice à la manière de l'encyclopédie (theme/editeurs-reunis/inc/personne-b2.php).
 *
 * @package editeurs-reunis
 */

function test_pb2_l_annee_d_un_lieu_et_d_une_date() {
	egal( '1918', er_pb2_annee( 'Kislovodsk, 11 décembre 1918' ) );
	egal( '2008', er_pb2_annee( 'Moscou, 3 août 2008 ' ) );
	egal( '', er_pb2_annee( 'Moscou' ), 'sans année, rien' );
}

function test_pb2_chaque_intertitre_ouvre_une_partie() {
	$parties = er_pb2_parties( '<p>Avant tout.</p><h3>Les années de formation</h3><p>Un.</p><p>Deux.</p><h3>L’exil</h3><p>Trois.</p>' );
	egal( 3, count( $parties ), 'le début sans titre, puis deux parties' );
	egal( '', $parties[0][0], 'le début n’a pas de titre' );
	egal( 'Les années de formation', $parties[1][0] );
	egal( '<p>Un.</p><p>Deux.</p>', $parties[1][2], 'le texte de la partie, jusqu’à l’intertitre suivant' );
	vrai( '' !== $parties[2][1], 'chaque partie a son ancre, pour le sommaire' );
}

function test_pb2_sans_debut_pas_de_partie_vide() {
	$parties = er_pb2_parties( '<h3>Une</h3><p>Un.</p>' );
	egal( 1, count( $parties ) );
	egal( 'Une', $parties[0][0] );
}

function test_pb2_le_nom_sur_deux_lignes() {
	egal( '<span class="er-pb2-nom-ligne">Alexandre</span> <span class="er-pb2-nom-ligne">Soljenitsyne</span>', er_pb2_nom( 'Alexandre Soljenitsyne' ) );
	egal( 'Homère', er_pb2_nom( 'Homère' ), 'un seul mot, une seule ligne' );
}
