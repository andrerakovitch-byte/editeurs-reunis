<?php
/**
 * La page d'une personne, notice à la manière de l'encyclopédie (theme/editeurs-reunis/inc/personne-b2.php).
 *
 * @package editeurs-reunis
 */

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

function test_pb2_tete_sans_fiche_le_nom_sur_une_ligne_le_russe_et_les_annees() {
	$GLOBALS['er_test_metas_termes'][9101] = array(
		'er_graphies'  => "Léon Tolstoï\nЛев Толстой\nЛ. Толстой",
		'er_naissance' => 'Iasnaïa Poliana, 1828',
		'er_deces'     => 'Astapovo, 1910',
	);
	$html = er_pb2_tete_seule( new WP_Term( array( 'term_id' => 9101, 'name' => 'Léon Tolstoï', 'description' => 'Une présentation.' ) ) );
	vrai( false !== strpos( $html, '<h1 class="er-en-titre er-pb2-nom">Léon Tolstoï</h1>' ), 'le nom tel qu’il tient, sans être coupé en deux lignes' );
	vrai( false !== strpos( $html, '<p class="er-en-ru" lang="ru">Лев Толстой</p>' ), 'le nom russe entier, pas la forme à initiales ni le nom redit' );
	vrai( false !== strpos( $html, 'er-pb2-annees">1828' ), 'les années sous le nom russe' );
	vrai( false === strpos( $html, 'er-en-chapo' ), 'pas de chapô sans biographie' );
	vrai( false !== strpos( $html, 'er-pb2-sans-fiche' ), 'la tête est marquée « sans fiche »' );
}
