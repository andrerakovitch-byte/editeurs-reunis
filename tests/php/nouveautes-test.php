<?php
/**
 * Les nouveautés : l'année de parution qui tient lieu de date d'arrivée (er-librairie/inc/nouveautes.php).
 *
 * @package er-librairie
 */

/**
 * Un livre du test avec son champ er_annee.
 *
 * @param int    $id    Le livre.
 * @param string $annee Le champ.
 */
function er_test_livre_annee( $id, $annee ) {
	$GLOBALS['er_test_articles'][ $id ]['metas']['er_annee'] = $annee;
}

function test_nouveaute_l_annee_la_plus_recente_du_champ() {
	er_test_livre_annee( 9101, '2025' );
	er_test_livre_annee( 9102, '1972, rééd. 2019' );
	er_test_livre_annee( 9103, '' );
	er_test_livre_annee( 9104, 'janvier 2026' );
	egal( 2025, er_nouveaute_annee( 9101 ) );
	egal( 2019, er_nouveaute_annee( 9102 ), 'la réédition compte' );
	egal( 0, er_nouveaute_annee( 9103 ), 'sans année' );
	egal( 2026, er_nouveaute_annee( 9104 ) );
}

function test_nouveaute_parue_cette_annee_ou_l_an_dernier() {
	$GLOBALS['er_test_aujourdhui'] = '2026';
	er_test_livre_annee( 9111, '2026' );
	er_test_livre_annee( 9112, '2025' );
	er_test_livre_annee( 9113, '2024' );
	er_test_livre_annee( 9114, '' );
	egal( true, er_nouveaute_parution_recente( 9111 ) );
	egal( true, er_nouveaute_parution_recente( 9112 ) );
	egal( false, er_nouveaute_parution_recente( 9113 ), 'trop ancien' );
	egal( false, er_nouveaute_parution_recente( 9114 ), 'sans année, pas de mention' );
	unset( $GLOBALS['er_test_aujourdhui'] );
}

function test_nouveaute_dure_six_mois() {
	egal( 6, er_nouveaute_mois() );
}
