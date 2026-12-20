<?php
/**
 * Le back-office au téléphone (er-librairie/inc/back-office/telephone.php) : le menu par maison, la feuille
 * « Ajouter », la barre du bas.
 *
 * @package er-librairie
 */

/**
 * Les espaces de l'administrateur, rangés comme sur la page des livres (er_test_nav_menu(), espaces-test.php).
 */
function er_test_tel_espaces() {
	return er_nav_tableaux( er_nav_ranger( er_test_nav_menu(), er_test_nav_sous_menus(), 'edit.php?post_type=product', 'er-couvertures', 'https://exemple.test/wp-admin/edit.php?post_type=product&er_editeur=ymca-press' ), 'edit.php?post_type=product' );
}

function test_telephone_le_menu_range_les_espaces_par_maison_sans_l_accueil() {
	$maisons = er_tel_ranger( er_test_tel_espaces() );
	egal( array( 'La librairie', 'YMCA-Press', 'Le centre', 'En commun' ), array_column( $maisons, 'nom' ) );
	egal( array( 'boutique' ), array_keys( $maisons[0]['espaces'] ) );
	egal( array( 'evenements', 'journal', 'videos' ), array_keys( $maisons[2]['espaces'] ), 'le centre, les événements d’abord' );
	egal( array( 'site', 'stats', 'reglages' ), array_keys( $maisons[3]['espaces'] ) );

	// La rédaction n'a ni boutique ni éditions : ces maisons s'effacent.
	$redaction = array_intersect_key( er_test_tel_espaces(), array_flip( array( 'accueil', 'journal', 'evenements' ) ) );
	egal( array( 'Le centre' ), array_column( er_tel_ranger( $redaction ), 'nom' ) );

	// Un espace qu'un module ajouterait va « en commun », à la fin.
	$avec = er_test_tel_espaces() + array( 'archives' => array( array( 'slug' => 'er-archives', 'libelle' => 'Archives', 'adresse' => 'x', 'compte' => 0, 'ici' => false, 'sous' => array() ) ) );
	egal( array( 'site', 'stats', 'reglages', 'archives' ), array_keys( er_tel_ranger( $avec )[3]['espaces'] ) );
}

function test_telephone_un_espace_compte_ce_qui_attend_dans_ses_pages() {
	egal( 4, er_tel_compte( array( array( 'compte' => 3 ), array( 'compte' => 0 ), array( 'compte' => 1 ) ) ) );
	egal( 0, er_tel_compte( array() ) );
}

function test_telephone_la_feuille_met_ce_qu_on_cree_le_plus_d_abord() {
	$permis = array_fill_keys( array( 'livre', 'article', 'rencontre', 'page', 'compte' ), array( 'espace' => 'site', 'mot' => 'x', 'bouton' => 'x', 'adresse' => 'x' ) );
	egal( array( 'rencontre', 'livre', 'article', 'page', 'compte' ), array_keys( er_tel_ajouts( $permis ) ) );
	egal( '', er_tel_feuille_html( array() ), 'rien à ajouter : pas de feuille' );
	$h = er_tel_feuille_html( er_tel_ajouts( $permis ) );
	vrai( false !== strpos( $h, 'id="er-ajouter"' ) && 5 === substr_count( $h, 'class="er-feuille__case"' ), 'une case par ajout' );
}

function test_telephone_le_menu_s_ouvre_sur_l_espace_ou_l_on_est() {
	$espaces = er_test_tel_espaces();
	$h       = er_tel_tiroir_html(
		er_tel_ranger( $espaces ),
		er_nav_espace_ici( $espaces ),
		array(
			'prenom'         => 'André',
			'profil'         => 'Administration',
			'site'           => 'https://exemple.test/',
			'profil_adresse' => 'https://exemple.test/wp-admin/profile.php',
			'sortie'         => 'https://exemple.test/wp-login.php?action=logout',
		)
	);
	vrai( false !== strpos( $h, '<strong>André</strong><span aria-hidden="true"> · </span>Administration' ), 'le prénom et le profil en tête' );
	vrai( false !== strpos( $h, 'er-tiroir__espace est-ouvert' ) && 1 === substr_count( $h, 'est-ouvert' ), 'un seul espace déplié' );
	vrai( false !== strpos( $h, '<ul class="er-tiroir__pages" id="er-tiroir-boutique">' ), 'la boutique, dépliée' );
	vrai( false !== strpos( $h, '<ul class="er-tiroir__pages" id="er-tiroir-journal" hidden>' ), 'le journal, replié' );
	vrai( false === strpos( $h, 'id="er-tiroir-accueil"' ), 'pas d’accueil : il a son entrée en bas' );
}

function test_telephone_la_barre_du_bas_s_adapte_aux_droits() {
	$tout = er_tel_bas_html(
		array(
			'accueil' => array( 'https://exemple.test/wp-admin/admin.php?page=er-accueil', true ),
			'agenda'  => array( 'https://exemple.test/wp-admin/edit.php?post_type=er_evenement&page=er-evenements', false ),
			'ajouter' => true,
			'ia'      => array( false, 2, '<span class="ia-av"></span>' ),
		)
	);
	egal( 4, substr_count( $tout, 'class="er-bas__entree' ), 'accueil, agenda, ajouter, BerdIAev' );
	vrai( false !== strpos( $tout, 'er-bas__objectif' ) && false !== strpos( $tout, 'capture="environment"' ), 'l’objectif, qui ouvre la caméra' );
	vrai( false !== strpos( $tout, 'data-ia-badge>2</span>' ), 'ce qui attend BerdIAev' );
	vrai( false !== strpos( $tout, 'er-bas__entree est-ici" href="https://exemple.test/wp-admin/admin.php?page=er-accueil" aria-current="page"' ), 'l’accueil, où l’on est' );

	$sans = er_tel_bas_html(
		array(
			'accueil' => array( 'https://exemple.test/wp-admin/admin.php?page=er-accueil', false ),
			'agenda'  => null,
			'ajouter' => false,
			'ia'      => null,
		)
	);
	egal( 1, substr_count( $sans, 'class="er-bas__entree' ), 'sans l’assistant ni droits : l’accueil seul' );
	vrai( false === strpos( $sans, 'er-bas__objectif' ), 'pas d’objectif sans BerdIAev' );
}
