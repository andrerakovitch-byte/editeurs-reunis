<?php
/**
 * Le tableau de bord d'un espace (er-librairie/inc/back-office/espace.php) : depuis quand, les onglets, les choses.
 *
 * @package er-librairie
 */

function test_espace_depuis_quand() {
	$paris = new DateTimeZone( 'Europe/Paris' );
	$samedi = ( new DateTimeImmutable( '2026-12-19 19:30', $paris ) )->getTimestamp();
	egal( 'aujourd’hui', er_espace_depuis( ( new DateTimeImmutable( '2026-12-19 08:00', $paris ) )->getTimestamp(), $samedi, $paris ), 'le matin même' );
	egal( 'depuis hier', er_espace_depuis( ( new DateTimeImmutable( '2026-12-18 23:50', $paris ) )->getTimestamp(), $samedi, $paris ), 'la veille au soir' );
	egal( 'depuis 26 jours', er_espace_depuis( ( new DateTimeImmutable( '2026-11-23 10:00', $paris ) )->getTimestamp(), $samedi, $paris ), 'la commande n° 75' );
	egal( 'aujourd’hui', er_espace_depuis( $samedi + 3600, $samedi, $paris ), 'un moment à venir ne recule pas' );
}

function test_espace_les_onglets() {
	$taches  = array(
		er_espace_tache( array( 'id' => 'a', 'section' => 'commandes' ) ),
		er_espace_tache( array( 'id' => 'b', 'section' => 'livres' ) ),
		er_espace_tache( array( 'id' => 'c', 'section' => 'commandes' ) ),
	);
	$onglets = er_espace_onglets( $taches, er_espace_sections( 'boutique' ) );
	egal( array( 'tout', 'commandes', 'livres', 'paiements' ), array_column( $onglets, 'cle' ), 'Tout, puis les rubriques de la boutique' );
	egal( array( 3, 2, 1, 0 ), array_column( $onglets, 'n' ), 'ce qui attend dans chacune' );
	egal( array( 'Tout', 'Commandes', 'Livres', 'Paiements' ), array_column( $onglets, 'libelle' ), 'leurs noms' );
	egal( array(), er_espace_sections( 'accueil' ), 'l’accueil n’a pas de rubriques' );
	foreach ( er_nav_tableaux_espaces() as $cle ) {
		vrai( (bool) er_espace_sections( $cle ), 'des rubriques pour ' . $cle );
	}
}

function test_espace_une_chose_complete() {
	$t = er_espace_tache( array( 'id' => 'x', 'titre' => 'Commande n° 75 à préparer' ) );
	egal( 'point', $t['picto'], 'un picto par défaut' );
	egal( array(), $t['gestes'], 'pas de geste' );
	egal( false, $t['vif'], 'pas en couleur' );
	egal( '', $t['corps'], 'pas de corps' );
}

function test_espace_les_gestes() {
	$lien = er_espace_geste( array( 'lien', 'Ouvrir la commande', 'https://exemple.test/wp-admin/post.php?post=75', 'plein' ) );
	vrai( false !== strpos( $lien, 'class="er-espace__bouton est-plein"' ), 'le geste principal, plein' );
	$courriel = er_espace_geste( array( 'lien', 'Écrire au client', 'mailto:client@exemple.test?subject=Votre%20commande', '' ) );
	vrai( false !== strpos( $courriel, 'href="mailto:client@exemple.test' ), 'un courriel garde son adresse' );
	$demande = er_espace_geste( array( 'demander', 'Rédiger avec BerdIAev', 'Rédige un mot pour « Hélène ».' ) );
	vrai( false !== strpos( $demande, 'data-er-demander="Rédige un mot pour « Hélène »."' ), 'la question posée à BerdIAev' );
	vrai( false !== strpos( $demande, 'ia-nom' ), 'son nom, avec sa graphie' );
}

function test_espace_la_page_ecrite() {
	$taches = array(
		er_espace_tache(
			array(
				'id'      => 'commande-75',
				'section' => 'commandes',
				'picto'   => 'commandes',
				'titre'   => 'Commande n° 75 à préparer',
				'meta'    => 'André Rakovitch · 25,00 €',
				'quand'   => 'depuis 26 jours',
				'vif'     => true,
				'sur'     => 'Commande · payée, à préparer',
				'details' => array( array( 'Livraison', 'Retrait à la librairie' ) ),
				'gestes'  => array( array( 'lien', 'Ouvrir la commande', 'https://exemple.test/c/75', 'plein' ) ),
			)
		),
		er_espace_tache(
			array(
				'id'      => 'epuises',
				'section' => 'livres',
				'picto'   => 'livres',
				'titre'   => '3 livres épuisés',
			)
		),
	);
	$h = er_espace_rendu( 'boutique', $taches, array( array( 'Créer une commande', 'https://exemple.test/n' ), array( 'Ajouter un livre', 'https://exemple.test/a' ) ) );
	vrai( false === strpos( $h, '<h1' ), 'pas de titre' );
	vrai( strpos( $h, 'Créer une commande' ) < strpos( $h, 'er-espace__ajouter' ), 'l’ajout vient en dernier, tout à droite' );
	vrai( false !== strpos( $h, 'data-onglet="paiements" aria-selected="false" disabled' ), 'une rubrique vide ne s’ouvre pas' );
	egal( 2, substr_count( $h, 'class="er-espace__detail"' ), 'un détail par chose' );
	vrai( false !== strpos( $h, 'id="er-tache-epuises" hidden' ), 'seul le premier détail se voit' );
	vrai( false !== strpos( $h, '1 sur 2' ), 'le rang' );
	vrai( false !== strpos( $h, 'er-espace__quand est-vif' ), 'une commande qui attend depuis longtemps, en couleur' );
	vrai( false !== strpos( er_espace_rendu( 'videos', array(), array( null, null ) ), 'Rien n’attend ici' ), 'rien à faire : une phrase' );
}
