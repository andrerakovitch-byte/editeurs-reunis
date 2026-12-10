<?php
/**
 * Les noms liés (plugin/er-librairie/inc/liens-personnes.php).
 *
 * @package er-librairie
 */

/**
 * Un petit sommier : Bounine (et son nom russe), deux Struve, deux Boulgakov, Soljenitsyne.
 */
function er_test_noms_sommier() {
	$personne = function ( $id, $nom ) {
		$t          = new stdClass();
		$t->term_id = $id;
		$t->name    = $nom;
		return $t;
	};
	$graphies = array(
		1 => array( 'Иван Бунин' ),
		2 => array( 'П.Б. Струве' ),
	);
	return er_noms_sommier_de(
		array( $personne( 1, 'Ivan Bounine' ), $personne( 2, 'Pierre Struve' ), $personne( 3, 'Nikita Struve' ), $personne( 4, 'Père Serge Boulgakov' ), $personne( 5, 'Mikhaïl Boulgakov' ), $personne( 6, 'Alexandre Soljenitsyne' ) ),
		fn( $id ) => $graphies[ $id ] ?? array()
	);
}

/**
 * L'adresse de test d'une personne.
 *
 * @param int $id La personne.
 */
function er_test_noms_lien( $id ) {
	return 'https://exemple.test/p/' . $id . '/';
}

/**
 * Le texte lié, sans rien de déjà lié.
 *
 * @param string $texte Le texte.
 */
function er_test_noms( $texte ) {
	er_noms_deja( null, true );
	return er_noms_morceau( $texte, er_test_noms_sommier(), 'er_test_noms_lien' );
}

function test_noms_le_nom_entier_une_seule_fois() {
	egal(
		'En 1920, <a class="er-lien-nom" href="https://exemple.test/p/1/">Ivan Bounine</a> part ; Bounine refuse, Ivan Bounine reste.',
		er_test_noms( 'En 1920, Ivan Bounine part ; Bounine refuse, Ivan Bounine reste.' )
	);
}

function test_noms_le_nom_de_famille_seul_s_il_est_a_un_seul() {
	egal( 'Puis <a class="er-lien-nom" href="https://exemple.test/p/1/">Bounine</a> refuse.', er_test_noms( 'Puis Bounine refuse.' ) );
	egal( 'Puis Struve invite Boulgakov.', er_test_noms( 'Puis Struve invite Boulgakov.' ), 'deux Struve, deux Boulgakov : ni l’un ni l’autre seul' );
	egal( 'et d’<a class="er-lien-nom" href="https://exemple.test/p/1/">Ivan Bounine</a>', er_test_noms( 'et d’Ivan Bounine' ), 'l’élision n’est pas du nom' );
}

function test_noms_pas_le_morceau_d_un_autre_nom() {
	egal( 'Vera Bounine note, et Gleb Struve écrit.', er_test_noms( 'Vera Bounine note, et Gleb Struve écrit.' ), 'Vera Bounine n’est pas Ivan' );
	egal( 'avec <a class="er-lien-nom" href="https://exemple.test/p/3/">Nikita Struve</a>', er_test_noms( 'avec Nikita Struve' ) );
}

function test_noms_sans_le_titre_de_devant_et_en_russe() {
	egal( 'le père <a class="er-lien-nom" href="https://exemple.test/p/4/">Serge Boulgakov</a>', er_test_noms( 'le père Serge Boulgakov' ) );
	egal( 'писал <a class="er-lien-nom" href="https://exemple.test/p/1/">Иван Бунин</a>', er_test_noms( 'писал Иван Бунин' ) );
	egal( '<a class="er-lien-nom" href="https://exemple.test/p/1/">Ivan&nbsp;Bounine</a>', er_test_noms( 'Ivan&nbsp;Bounine' ), 'une espace insécable écrite en entité' );
}

function test_noms_pas_dans_une_institution_ni_sans_majuscule() {
	egal( 'au Centre culturel Alexandre Soljenitsyne, puis le prix Soljenitsyne', er_test_noms( 'au Centre culturel Alexandre Soljenitsyne, puis le prix Soljenitsyne' ) );
	egal( 'ivan bounine', er_test_noms( 'ivan bounine' ) );
}

function test_noms_le_nom_seul_pour_une_personne_connue_seulement() {
	$personne = function ( $id, $nom, $livres ) {
		$t          = new stdClass();
		$t->term_id = $id;
		$t->name    = $nom;
		$t->count   = $livres;
		return $t;
	};
	$sommier = er_noms_sommier_de( array( $personne( 1, 'Alexandre Blok', 5 ), $personne( 2, 'Jean Traducteur', 1 ), $personne( 3, 'Vsevolod Ivanov', 4 ) ), fn( $id ) => array(), fn( $t ) => $t->count >= 2 );
	er_noms_deja( null, true );
	egal( 'Puis <a class="er-lien-nom" href="https://exemple.test/p/1/">Blok</a>, Traducteur et Ivanov.', er_noms_morceau( 'Puis Blok, Traducteur et Ivanov.', $sommier, 'er_test_noms_lien' ), 'Blok connu ; Traducteur, un seul livre ; Ivanov, trop répandu' );
	egal( 'avec <a class="er-lien-nom" href="https://exemple.test/p/2/">Jean Traducteur</a>', er_noms_morceau( 'avec Jean Traducteur', $sommier, 'er_test_noms_lien' ), 'le nom entier, toujours' );
}

function test_noms_hors_des_liens_et_des_titres() {
	er_noms_deja( null, true );
	$html = er_liens_parcourir(
		'<h2>Ivan Bounine</h2><p><a href="/x">Ivan Bounine</a> et Ivan Bounine.</p>',
		fn( $t ) => er_noms_morceau( $t, er_test_noms_sommier(), 'er_test_noms_lien' )
	);
	egal( '<h2>Ivan Bounine</h2><p><a href="/x">Ivan Bounine</a> et <a class="er-lien-nom" href="https://exemple.test/p/1/">Ivan Bounine</a>.</p>', $html );
}
