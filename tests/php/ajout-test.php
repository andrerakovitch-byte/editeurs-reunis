<?php
/**
 * « Ajouter un produit » (er-librairie/inc/back-office/ajout.php) : l'ISBN tapé ou lu au code-barres.
 *
 * @package er-librairie
 */

/** Un ISBN à 13 chiffres, avec ou sans tirets ; un ISBN à 10 chiffres devient un 978 ; la clé doit tomber juste. */
function test_ajout_isbn() {
	egal( '9782490982332', er_ajout_isbn( '9782490982332' ), 'un ISBN à 13 chiffres' );
	egal( '9782490982332', er_ajout_isbn( '978-2-490982-33-2' ), 'avec des tirets' );
	egal( '9782490982332', er_ajout_isbn( ' 978 2 490982 33 2 ' ), 'avec des espaces' );
	egal( '9782072990816', er_ajout_isbn( '978‑2‑07‑299081‑6' ), 'avec des tirets insécables' );
	egal( '', er_ajout_isbn( '9782490982333' ), 'une clé fausse' );
	egal( '9782070360024', er_ajout_isbn( '2-07-036002-4' ), 'un ISBN à 10 chiffres' );
	egal( '9780306406157', er_ajout_isbn( '0306406152' ), 'un autre ISBN à 10 chiffres' );
	egal( '9780804429573', er_ajout_isbn( '0-8044-2957-x' ), 'un ISBN à 10 chiffres terminé par X' );
	egal( '', er_ajout_isbn( '2070360025' ), 'un ISBN à 10 chiffres faux' );
	egal( '', er_ajout_isbn( '3017620425035' ), 'un EAN qui n’est pas un livre' );
	egal( '', er_ajout_isbn( 'Markowicz' ), 'un nom' );
}

/** L'ISBN à 10 chiffres d'un 978, pour retrouver les fiches anciennes. */
function test_ajout_isbn10() {
	egal( '2070360024', er_ajout_isbn10( '9782070360024' ), 'un 978' );
	egal( '080442957X', er_ajout_isbn10( '9780804429573' ), 'la clé X' );
	egal( '', er_ajout_isbn10( '9791090063018' ), 'un 979 n’a pas d’ISBN à 10 chiffres' );
}

/** Ce qui a l'air d'un ISBN, juste ou faux ; un titre n'en a pas l'air. */
function test_ajout_air_isbn() {
	vrai( er_ajout_air_isbn( '978-2-490982-33-3' ), 'un ISBN faux a l’air d’un ISBN' );
	vrai( er_ajout_air_isbn( '080442957x' ), 'un ISBN à 10 chiffres' );
	vrai( ! er_ajout_air_isbn( 'L’An II' ), 'un titre' );
	vrai( ! er_ajout_air_isbn( '1984' ), 'un titre en chiffres' );
}
