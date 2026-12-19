<?php
/**
 * La vitesse du back-office (er-librairie/inc/back-office/vitesse.php) : les étapes, les médianes, le classement.
 *
 * @package er-librairie
 */

function test_vitesse_les_etapes_se_suivent() {
	$marques = array(
		'extensions' => 10.100,
		'init'       => 10.300,
		'admin_init' => 10.350,
		'en_tete'    => 10.500,
		'contenu'    => 11.400,
		'fin'        => 11.420,
	);
	egal(
		array( 'extensions' => 100, 'init' => 200, 'admin_init' => 50, 'en_tete' => 150, 'contenu' => 900, 'fin' => 20 ),
		er_vitesse_etapes( $marques, 10.0 ),
		'chaque étape, de la marque précédente à la sienne'
	);
}

function test_vitesse_une_marque_manquante_se_fond_dans_la_suivante() {
	egal( array( 'extensions' => 100, 'en_tete' => 400 ), er_vitesse_etapes( array( 'extensions' => 1.1, 'en_tete' => 1.5 ), 1.0 ), 'sans init ni admin_init' );
}

function test_vitesse_la_mediane() {
	egal( 0, er_vitesse_mediane( array() ), 'rien' );
	egal( 300, er_vitesse_mediane( array( 900, 100, 300 ) ), 'impair' );
	egal( 250, er_vitesse_mediane( array( 100, 200, 300, 900 ) ), 'pair' );
}

function test_vitesse_les_pages_de_la_plus_lente_a_la_plus_rapide() {
	$m      = fn( $ecran, $serveur, $total ) => array(
		'ecran'    => $ecran,
		'page'     => ucfirst( $ecran ),
		'serveur'  => $serveur,
		'etapes'   => array( 'contenu' => $serveur ),
		'requetes' => 50,
		'memoire'  => 40,
		'nav'      => $total ? array( 'total' => $total ) : null,
	);
	$lignes = er_vitesse_par_page( array( $m( 'livres', 400, 1200 ), $m( 'commandes', 900, 2600 ), $m( 'livres', 600, 1400 ), $m( 'accueil', 1500, 0 ) ) );
	egal( array( 'commandes', 'accueil', 'livres' ), array_column( $lignes, 'ecran' ), 'à l’écran, ou côté serveur faute de mieux' );
	egal( 2, $lignes[2]['fois'], 'deux ouvertures des livres' );
	egal( 500, $lignes[2]['serveur'], 'la médiane du serveur' );
	egal( 1300, $lignes[2]['total'], 'la médiane à l’écran' );
}

function test_vitesse_les_durees_lisibles() {
	egal( '—', er_vitesse_duree( 0 ), 'rien' );
	egal( '840 ms', er_vitesse_duree( 840 ), 'moins d’une seconde' );
	egal( '1,4 s', er_vitesse_duree( 1420 ), 'plus d’une seconde' );
}
