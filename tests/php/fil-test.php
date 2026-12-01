<?php
/**
 * Le fil d'Ariane (theme/editeurs-reunis/inc/fil.php).
 *
 * @package editeurs-reunis
 */

function test_fil_sans_etapes_pas_de_fil() {
	egal( '', er_fil_html( 'librairie', array() ) );
}

function test_fil_les_etapes_et_les_barres_obliques() {
	$html = er_fil_html(
		'centre',
		array(
			array( 'texte' => 'Journal', 'lien' => 'https://exemple.fr/journal/' ),
			array( 'texte' => 'Il y a cent ans', 'lien' => 'https://exemple.fr/genre/il-y-a-cent-ans/' ),
		)
	);
	vrai( false !== strpos( $html, 'class="er-fil er-fil-centre"' ), 'la maison du fil' );
	egal( 0, substr_count( $html, 'er-fil-point' ), 'pas de point' );
	egal( 1, substr_count( $html, 'aria-hidden="true">/</span>' ), 'une barre oblique entre deux étapes' );
	vrai( false !== strpos( $html, '<a href="https://exemple.fr/journal/">Journal</a>' ), 'les étapes sont des liens' );
}

function test_fil_sans_maison() {
	$html = er_fil_html( 'aucune', array( array( 'texte' => 'Sujet' ) ) );
	vrai( false !== strpos( $html, 'class="er-fil er-fil-aucune"' ), 'sans maison' );
	vrai( false !== strpos( $html, '<span>Sujet</span>' ), 'une étape sans adresse reste du texte' );
}

function test_fil_ne_redit_pas_la_page_ou_l_on_est() {
	$etapes = array(
		array( 'texte' => 'Littérature', 'lien' => 'https://exemple.fr/rayon/litterature/' ),
		array( 'texte' => 'Romans', 'lien' => 'https://exemple.fr/rayon/litterature/romans/' ),
	);
	$_SERVER['REQUEST_URI'] = '/rayon/litterature/?vue=liste';
	$fil                    = er_fil_chemin( '', $etapes );
	egal( array(), $fil['etapes'], 'le fil s’arrête avant la page où l’on est' );
	egal( 'aucune', $fil['maison'] );
	$_SERVER['REQUEST_URI'] = '/livre/un-livre/';
	egal( 2, count( er_fil_chemin( '', $etapes )['etapes'] ), 'ailleurs, tout le chemin' );
	unset( $_SERVER['REQUEST_URI'] );
}

function test_fil_seulement_quand_il_y_a_une_arborescence() {
	$_SERVER['REQUEST_URI'] = '/faq/';
	egal( array(), er_fil_chemin( '', array( array( 'texte' => 'Librairie', 'lien' => 'https://exemple.fr/librairie/' ) ) )['etapes'], 'un seul niveau : pas de fil' );
	$deux = array(
		array( 'texte' => 'Journal', 'lien' => 'https://exemple.fr/journal/' ),
		array( 'texte' => 'Critique', 'lien' => 'https://exemple.fr/genre/critique/' ),
	);
	$_SERVER['REQUEST_URI'] = '/un-article/';
	egal( 2, count( er_fil_chemin( '', $deux )['etapes'] ), 'deux niveaux : le fil' );
	$_SERVER['REQUEST_URI'] = '/genre/critique/';
	egal( array(), er_fil_chemin( '', $deux )['etapes'], 'sur la page du genre, il ne reste que la maison : pas de fil' );
	unset( $_SERVER['REQUEST_URI'] );
}

function test_fil_toujours_meme_d_un_seul_mot() {
	$_SERVER['REQUEST_URI'] = '/rayon/litterature/';
	$un = array( array( 'texte' => 'Librairie', 'lien' => 'https://exemple.fr/librairie/' ) );
	egal( 1, count( er_fil_chemin( '', $un, true )['etapes'] ), 'un rayon de premier niveau garde « Librairie »' );
	egal( array(), er_fil_chemin( '', $un )['etapes'], 'ailleurs, un seul mot : pas de fil' );
	unset( $_SERVER['REQUEST_URI'] );
}
