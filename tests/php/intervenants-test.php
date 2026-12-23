<?php
/**
 * Les intervenants des rencontres sont des personnes (plugin/er-librairie/inc/intervenants.php).
 *
 * @package editeurs-reunis
 */

function test_ce_qu_on_fait_d_un_intervenant() {
	egal( 'deja', er_intervenant_decision( array( 'personne_meme_slug' => true ) ), 'déjà relié à sa fiche' );
	egal( 'relier', er_intervenant_decision( array( 'personne_meme_slug' => true, 'corrige' => true, 'trouvee' => true ) ), 'une faute relevée : relié à la bonne fiche' );
	egal( 'relier', er_intervenant_decision( array( 'trouvee' => true ) ), 'retrouvé sous une autre graphie' );
	egal( 'reunir', er_intervenant_decision( array( 'trouvee' => true, 'miroir' => true ) ), 'la personne a déjà son intervenant' );
	egal( 'creer', er_intervenant_decision( array() ), 'personne : sa fiche est créée' );
	egal( 'ambigu', er_intervenant_decision( array( 'ambigu' => true ) ), 'plusieurs personnes : rien' );
}

function test_une_faute_corrigee_dans_le_champ_animation() {
	egal( 'Anne Coldefy-Faucard, Georges Nivat', er_intervenants_renommer_dans( 'Anne Cauldefy-Faucard, Georges Nivat', 'Anne Cauldefy-Faucard', 'Anne Coldefy-Faucard' ) );
	egal( 'Georges Nivat', er_intervenants_renommer_dans( 'Georges Nivat', 'Anne Cauldefy-Faucard', 'Anne Coldefy-Faucard' ), 'rien à remplacer' );
	vrai( isset( er_intervenants_corrections()['Anne Cauldefy-Faucard'] ), 'la faute est relevée' );
}

function test_les_noms_proposes_dans_le_formulaire() {
	$noms = er_intervenants_proposes(
		array(
			'georges-nivat'    => array( 'Georges Nivat', 10 ),
			'vladimir-iagello' => array( 'Wladimir Yagello', 1 ),
			'gregoire-aslanoff' => array( 'Grégoire Aslanoff', 10 ),
		),
		array(
			'georges-nivat'    => 'Georges Nivat',
			'vladimir-iagello' => 'Vladimir Iagello',
			'emile-zola'       => 'Émile Zola',
			'anna-akhmatova'   => 'Anna Akhmatova',
		)
	);
	egal( array( 'Georges Nivat', 'Grégoire Aslanoff', 'Wladimir Yagello', 'Anna Akhmatova', 'Émile Zola' ), $noms, 'les intervenus d’abord, puis les autres par ordre alphabétique, chacun une fois' );
}

function test_un_intervenant_relie_a_sa_fiche_ne_bouge_pas() {
	er_test_terme( 701, 'auteur', 'georges-nivat', 'Georges Nivat' );
	$t = er_test_terme( 702, 'er_intervenant', 'georges-nivat', 'Georges Nivat' );
	$r = er_intervenant_rattacher( $t, false );
	egal( array( 'deja', 701 ), array( $r['fait'], $r['personne']->term_id ) );
}

function test_l_avis_apres_l_enregistrement() {
	er_test_terme( 703, 'auteur', 'gregoire-aslanoff', 'Grégoire Aslanoff' );
	$h = er_ann_avis_personnes( array( 703 ), array( 'Struve' ) );
	vrai( false !== strpos( $h, 'Nouvelle fiche de personne' ) && false !== strpos( $h, 'Grégoire Aslanoff' ), 'la fiche créée, avec son lien' );
	vrai( false !== strpos( $h, '« Struve » désigne plusieurs personnes' ), 'le nom écarté' );
	egal( '', er_ann_avis_personnes( array(), array() ), 'rien à dire' );
}
