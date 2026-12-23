<?php
/**
 * Les traductions d'une œuvre (traductions.php) et les exemplaires (exemplaires.php).
 *
 * @package editeurs-reunis
 */

function test_traductions_le_texte_original_et_une_traduction() {
	$archipel = er_test_terme( 3918, 'er_oeuvre', 'larchipel-du-goulag', 'L’Archipel du Goulag' );
	$russe    = er_trad_decrire(
		array(
			'oeuvre'  => $archipel,
			'langues' => array( 'ru' ),
		)
	);
	egal( 'L’Archipel du Goulag — texte russe', $russe['nom'] );
	vrai( $russe['original'], 'sans langue originale connue, le russe sans traducteur est le texte original' );
	$johannet = er_test_terme( 700, 'auteur', 'genevieve-johannet', 'Geneviève Johannet' );
	$fr       = er_trad_decrire(
		array(
			'oeuvre'      => $archipel,
			'langues'     => array( 'fr' ),
			'traducteurs' => array( $johannet ),
		)
	);
	egal( 'L’Archipel du Goulag — traduction française de Geneviève Johannet', $fr['nom'] );
	vrai( ! $fr['original'], 'une traduction' );
	egal( '3918|fr|p700|', $fr['cle'] );
}

function test_traductions_deux_editions_du_meme_texte_la_partagent() {
	$o = er_test_terme( 3919, 'er_oeuvre', 'x', 'Le Pavillon des cancéreux' );
	$a = er_test_terme( 701, 'auteur', 'a', 'Alfreda Aucouturier' );
	$b = er_test_terme( 702, 'auteur', 'b', 'Lucile Nivat' );
	$un   = er_trad_decrire( array( 'oeuvre' => $o, 'langues' => array( 'fr' ), 'traducteurs' => array( $a, $b ) ) );
	$deux = er_trad_decrire( array( 'oeuvre' => $o, 'langues' => array( 'fr' ), 'traducteurs' => array( $b, $a ), 'texte' => 'integral' ) );
	egal( $un['cle'], $deux['cle'], 'l’ordre des traducteurs ne compte pas, l’intégral non plus' );
	egal( 'Le Pavillon des cancéreux — traduction française de Alfreda Aucouturier et Lucile Nivat', $un['nom'] );
	$abrege = er_trad_decrire( array( 'oeuvre' => $o, 'langues' => array( 'fr' ), 'traducteurs' => array( $a, $b ), 'texte' => 'abrege' ) );
	vrai( $abrege['cle'] !== $un['cle'], 'une version abrégée est un autre texte' );
	egal( ', abrégée', mb_substr( $abrege['nom'], -9 ) );
}

function test_traductions_ce_qu_on_ne_peut_pas_dire() {
	$o = er_test_terme( 3920, 'er_oeuvre', 'y', 'Une œuvre' );
	egal( array( 'raison' => 'traducteur inconnu' ), er_trad_decrire( array( 'oeuvre' => $o, 'langues' => array( 'fr' ) ) ), 'deux traductions inconnues ne se confondent pas' );
	egal( array( 'raison' => 'traducteur inconnu' ), er_trad_decrire( array( 'oeuvre' => $o, 'langues' => array( 'ru' ), 'russe_traduit' => true ) ), 'une autre édition russe a un traducteur : le russe n’est pas l’original' );
	egal( 'Une œuvre — texte français', er_trad_decrire( array( 'oeuvre' => $o, 'langues' => array( 'fr' ), 'langue_originale' => 'fr' ) )['nom'], 'la langue originale connue' );
	egal( array( 'raison' => 'sans œuvre' ), er_trad_decrire( array( 'langues' => array( 'fr' ) ) ) );
	$libre = er_trad_decrire( array( 'oeuvre' => $o, 'langues' => array( 'ru', 'fr' ), 'traducteurs_texte' => 'Nikita Struve' ) );
	egal( 'Une œuvre — édition bilingue russe-française, traduction de Nikita Struve', $libre['nom'] );
}

function test_exemplaires_rien_au_public_sans_le_vouloir() {
	er_test_article( 9001, array( 'post_type' => 'product', 'post_status' => 'publish', 'post_title' => 'Архипелаг ГУЛаг' ) );
	er_test_article(
		9002,
		array(
			'post_type'   => 'er_exemplaire',
			'post_status' => 'publish',
			'post_title'  => 'Tome I, dédicacé',
			'metas'       => array(
				'er_livre'    => 9001,
				'er_etat'     => 'bon',
				'er_dedicace' => 'À N. S., A. S.',
				'er_origine'  => 'Bibliothèque de la famille X',
			),
		)
	);
	egal( array(), er_exemplaire_ld( get_post( 9002 ) ), 'pas coché : rien' );
	update_post_meta( 9002, 'er_public', '1' );
	$d = er_exemplaire_ld( get_post( 9002 ) );
	egal( 'IndividualProduct', $d['@type'] );
	egal( 'https://schema.org/UsedCondition', $d['itemCondition'] );
	vrai( false !== strpos( $d['description'], 'Dédicace : À N. S., A. S.' ), 'la dédicace, cochée' );
	vrai( false === strpos( wp_json_encode( $d ), 'famille X' ), 'jamais d’où il vient' );
}
