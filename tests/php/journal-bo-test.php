<?php
/**
 * Le journal au back-office (er-librairie/inc/back-office/journal-liste.php) : les états, les dates à la française, les
 * semaines du chemin de fer, ce qu'il faut voir avant de publier.
 *
 * @package er-librairie
 */

function test_journal_bo_l_etat_d_un_article() {
	egal( 'idee', er_jnl_etat( 'draft', true ) );
	egal( 'cours', er_jnl_etat( 'draft', false ) );
	egal( 'relire', er_jnl_etat( 'pending', true ), 'une idée envoyée à relire est à relire' );
	egal( 'prog', er_jnl_etat( 'future' ) );
	egal( 'publie', er_jnl_etat( 'publish' ) );
	egal( '', er_jnl_etat( 'auto-draft' ) );
	egal( '', er_jnl_etat( 'trash' ) );
}

function test_journal_bo_les_dates_a_la_francaise() {
	$paris = new DateTimeZone( 'Europe/Paris' );
	egal( "9\u{00A0}h", er_jnl_heure( new DateTimeImmutable( '2026-12-22 09:00', $paris ) ) );
	egal( "18\u{00A0}h\u{00A0}30", er_jnl_heure( new DateTimeImmutable( '2026-12-22 18:30', $paris ) ) );
	egal( 'mar. 22', er_jnl_jour_court( new DateTimeImmutable( '2026-12-22', $paris ) ) );
	egal( 'ven. 1er', er_jnl_jour_court( new DateTimeImmutable( '2027-01-01', $paris ) ) );
	$maintenant = new DateTimeImmutable( '2026-12-20 11:00', $paris );
	egal( "mardi 22 décembre, 9\u{00A0}h", er_jnl_date_longue( new DateTimeImmutable( '2026-12-22 09:00', $paris ), $maintenant ) );
	egal( "vendredi 1er janvier 2027, 9\u{00A0}h", er_jnl_date_longue( new DateTimeImmutable( '2027-01-01 09:00', $paris ), $maintenant ), 'l’année, quand ce n’est pas celle-ci' );
}

function test_journal_bo_le_titre_d_une_semaine() {
	$paris = new DateTimeZone( 'Europe/Paris' );
	egal( 'du 21 au 27 décembre', er_jnl_titre_semaine( new DateTimeImmutable( '2026-12-21', $paris ) ) );
	egal( 'du 28 déc. au 3 janv.', er_jnl_titre_semaine( new DateTimeImmutable( '2026-12-28', $paris ) ) );
	egal( 'du 1er au 7 février', er_jnl_titre_semaine( new DateTimeImmutable( '2027-02-01', $paris ) ) );
}

function test_journal_bo_quand_une_chose_s_est_faite() {
	$paris = new DateTimeZone( 'Europe/Paris' );
	$n     = ( new DateTimeImmutable( '2026-12-20 11:00', $paris ) )->getTimestamp();
	$t     = fn( $quand ) => ( new DateTimeImmutable( $quand, $paris ) )->getTimestamp();
	egal( 'à l’instant', er_jnl_moment( $n - 20, $n, $paris ) );
	egal( 'il y a 12 min', er_jnl_moment( $n - 12 * 60, $n, $paris ) );
	egal( 'il y a 2 h', er_jnl_moment( $t( '2026-12-20 08:40' ), $n, $paris ) );
	egal( "hier, 18\u{00A0}h", er_jnl_moment( $t( '2026-12-19 18:00' ), $n, $paris ) );
	egal( 'jeudi', er_jnl_moment( $t( '2026-12-17 10:00' ), $n, $paris ) );
	egal( 'le 12 décembre', er_jnl_moment( $t( '2026-12-12 10:00' ), $n, $paris ) );
	egal( 'le 3 mars 2025', er_jnl_moment( $t( '2025-03-03 10:00' ), $n, $paris ) );
	$a = array(
		'auteur'  => 'Hélène',
		'modifie' => $t( '2026-12-19 18:00' ),
		'cree'    => $t( '2026-12-12 10:00' ),
		'date'    => $t( '2026-12-22 09:00' ),
	);
	egal( "proposé par Hélène · hier, 18\u{00A0}h", er_jnl_quand( 'relire', $a, $n, $paris ) );
	egal( 'notée le 12 décembre', er_jnl_quand( 'idee', $a, $n, $paris ) );
	egal( "mardi 22 décembre, 9\u{00A0}h", er_jnl_quand( 'prog', $a, $n, $paris ) );
}

function test_journal_bo_les_jours_du_chemin_de_fer() {
	$lundi = new DateTimeImmutable( '2026-12-21', new DateTimeZone( 'Europe/Paris' ) );
	egal( array( '2026-12-22', '2026-12-25' ), er_jnl_jours_semaine( $lundi, array( 2, 5 ), array() ), 'le mardi et le vendredi' );
	egal( array( '2026-12-22', '2026-12-23', '2026-12-25' ), er_jnl_jours_semaine( $lundi, array( 2, 5 ), array( '2026-12-23', '2027-01-06' ) ), 'et le mercredi où quelque chose est prévu' );
	egal( array( 2, 5 ), er_jnl_parution( '' ), 'sans réglage, le mardi et le vendredi' );
	egal( array( 1, 4 ), er_jnl_parution( '4, 1, 9' ) );
	egal( '2026-12-29', er_jnl_jour_de( array( 'etat' => 'cours', 'prevu' => '2026-12-29', 'jour' => '' ) ) );
	egal( '', er_jnl_jour_de( array( 'etat' => 'idee', 'prevu' => '', 'jour' => '' ) ) );
	egal( '2026-12-22', er_jnl_jour_de( array( 'etat' => 'prog', 'prevu' => '2026-12-29', 'jour' => '2026-12-22' ) ), 'programmé : sa date, pas la date prévue' );
}

function test_journal_bo_avant_de_publier() {
	$f = array(
		'titre'    => 'Le Maître et Marguerite',
		'chapo'    => 'Une lecture.',
		'genre'    => 'Critique',
		'image'    => true,
		'credit'   => false,
		'livres'   => 2,
		'langue'   => 'fr',
		'langues'  => array( 'fr' ),
		'bilingue' => true,
	);
	egal(
		array(
			array( 'ok', 'Titre et chapô', 'titre' ),
			array( 'ok', 'Genre : critique', 'genre' ),
			array( 'manque', 'Image de une sans crédit', 'credit' ),
			array( 'ok', '2 livres liés', 'livres' ),
			array( 'manque', 'Pas encore de version russe', 'langue' ),
		),
		er_jnl_controles( $f )
	);
	$c = er_jnl_controles( array_merge( $f, array( 'chapo' => '', 'genre' => '', 'credit' => null, 'livres' => 0, 'langues' => array( 'fr', 'ru' ) ) ) );
	egal( array( 'manque', 'Chapô à écrire', 'titre' ), $c[0] );
	egal( array( 'manque', 'Genre à choisir', 'genre' ), $c[1] );
	egal( array( 'ok', 'Image de une', 'image' ), $c[2], 'une couverture de livre ne demande pas de crédit' );
	egal( array( 'neutre', 'Aucun livre lié', 'livres' ), $c[3] );
	egal( array( 'ok', 'Version russe', 'langue' ), $c[4] );
	egal( 4, count( er_jnl_controles( array_merge( $f, array( 'bilingue' => false ) ) ) ), 'sans le russe sur le site, rien sur les langues' );
	egal( array( 'manque', 'Pas encore de version française', 'langue' ), er_jnl_controles( array_merge( $f, array( 'langue' => 'ru', 'langues' => array( 'ru' ) ) ) )[4] );
}

function test_journal_bo_les_livres_de_la_fiche() {
	er_test_article( 9101, array( 'post_type' => 'product', 'post_title' => 'L’Archipel du Goulag', 'metas' => array( '_sku' => '9782020021180' ) ) );
	$GLOBALS['er_test_termes_de'][9101]['auteur'] = array( 'Alexandre Soljenitsyne' );
	$livres = er_jnl_livres_de( '9101, 9101, 404' );
	egal( 2, count( $livres ), 'une référence en double ne compte qu’une fois' );
	unset( $livres[0]['image'] );
	egal( array( 'ref' => '9101', 'id' => 9101, 'titre' => 'L’Archipel du Goulag', 'auteurs' => 'Alexandre Soljenitsyne' ), $livres[0], 'la référence sous laquelle l’article le cite' );
	egal( array( 'ref' => '404', 'id' => 0, 'titre' => '404', 'auteurs' => '', 'image' => '' ), $livres[1], 'une référence qui ne mène à rien reste' );
	egal( '9782020021180', er_jnl_livre( 9101 )['ref'], 'un livre ajouté se cite par sa référence' );
	unset( $GLOBALS['er_test_articles'][9101], $GLOBALS['er_test_termes_de'][9101] );
}

function test_journal_bo_relire_ce_que_dit_berdiaev() {
	$texte   = "Le roman parut en 1974 à Paris. Il est clair que l'auteur fait sens de son exil.";
	$reponse = "Voici mes remarques [deux].\n```json\n[" .
		'{"genre":"fait","extrait":"parut en 1974 à Paris","message":"La BnF donne 1973.","sources":["https://catalogue.bnf.fr/x","javascript:alert(1)"]},' .
		'{"genre":"langue","extrait":"fait sens de son exil","message":"Calque de l’anglais.","proposition":"donne un sens à son exil"},' .
		'{"genre":"langue","extrait":"un passage absent","message":"x","proposition":"y"},' .
		'{"genre":"style","extrait":"Il est clair","message":"x"},' .
		'{"genre":"langue","extrait":"Il est clair","message":"x","proposition":""}' .
		"]\n```";
	$notes = er_jnl_ia_lire( $reponse, $texte );
	egal( 2, count( $notes ), 'un passage absent, un genre inconnu, une tournure sans proposition : écartés' );
	egal( 'fait', $notes[0]['genre'] );
	egal( array( 'https://catalogue.bnf.fr/x' ), $notes[0]['sources'], 'seules les adresses web' );
	egal( 'donne un sens à son exil', $notes[1]['proposition'] );
	egal( array(), er_jnl_ia_lire( 'Je n’ai rien trouvé.', $texte ) );
	egal( array(), er_jnl_ia_lire( '[pas du json', $texte ) );
}

function test_journal_bo_un_article_renvoye() {
	$paris = new DateTimeZone( 'Europe/Paris' );
	$n     = ( new DateTimeImmutable( '2026-12-20 11:00', $paris ) )->getTimestamp();
	$a     = array(
		'modifie' => $n - 3600,
		'renvoi'  => array(
			'par'   => 'André',
			'quand' => $n - 120,
			'mot'   => '',
		),
	);
	egal( 'renvoyé par André · il y a 2 min', er_jnl_quand( 'cours', $a, $n, $paris ) );
}

/* La marge de la page d'écriture (journal-marge.php) ------------------------------------------------------------ */

function test_journal_bo_les_creneaux_de_parution() {
	$paris    = new DateTimeZone( 'Europe/Paris' );
	$lundi    = new DateTimeImmutable( '2026-12-21', $paris );
	$par_jour = array(
		'2026-12-25' => array( array( 'id' => 7, 'titre' => 'Noël russe' ) ),
		'2026-12-30' => array( array( 'id' => 8, 'titre' => 'Un mercredi' ) ),
	);
	$c        = er_jnl_creneaux_de( $lundi, 2, array( 2, 5 ), $par_jour, '2026-12-23' );
	egal( 2, count( $c ), 'deux semaines' );
	egal( 'du 21 au 27 décembre', $c[0]['titre'] );
	egal( 'du 28 déc. au 3 janv.', $c[1]['titre'] );
	egal( array( '2026-12-22', '2026-12-25' ), array_column( $c[0]['jours'], 'jour' ), 'le mardi et le vendredi' );
	egal( 'mar. 22 déc.', $c[0]['jours'][0]['court'] );
	egal( true, $c[0]['jours'][0]['passe'], 'le mardi est passé' );
	egal( false, $c[0]['jours'][1]['passe'] );
	egal( 'Noël russe', $c[0]['jours'][1]['articles'][0]['titre'], 'ce qui est déjà prévu' );
	egal( array( '2026-12-29', '2026-12-30', '2027-01-01' ), array_column( $c[1]['jours'], 'jour' ), 'et le mercredi où un article est prévu' );
	egal( 'ven. 1er janv.', $c[1]['jours'][2]['court'] );
	egal( array(), $c[1]['jours'][2]['articles'], 'un créneau libre' );
}

function test_journal_bo_l_heure_prevue() {
	egal( '09:00', er_jnl_heure_prevue( '09:00' ) );
	egal( '18:30', er_jnl_heure_prevue( '18:30' ) );
	egal( '', er_jnl_heure_prevue( '9:00' ), 'deux chiffres' );
	egal( '', er_jnl_heure_prevue( '09:15' ), 'l’heure juste ou la demie' );
	egal( '', er_jnl_heure_prevue( '04:00' ), 'pas avant 6 h' );
	egal( '', er_jnl_heure_prevue( '' ) );
}

function test_journal_bo_les_boutons_de_wordpress_s_appellent_enregistrer() {
	$js = er_jnl_marge_script_tete();
	vrai( false !== strpos( $js, 'i18n.gettext_default' ), 'le filtre des traductions de WordPress' );
	vrai( false !== strpos( $js, '"Save draft"' ) && false !== strpos( $js, '"Update"' ), 'les boutons du brouillon et de l’article paru' );
	vrai( false !== strpos( $js, 'Enregistrer' ), 'leur nouveau nom' );
}

function test_journal_bo_autour_ce_que_le_texte_cite() {
	$html = '<p>Lire <em><a class="er-lien-livre" href="https://x.test/l/" data-livre="12">L’Archipel</a></em> de '
		. '<a class="er-lien-nom" href="https://er.invalid/personne/7">Soljenitsyne</a>, puis '
		. '<a class="er-lien-livre" href="https://x.test/m/" data-livre="30">Tchevengour</a> et encore '
		. '<a class="er-lien-nom" href="https://er.invalid/personne/7">Soljenitsyne</a>.</p>';
	egal( array( 'livres' => array( 12, 30 ), 'personnes' => array( 7 ) ), er_jnl_autour_lus( $html ), 'dans l’ordre, chacun une fois' );
	egal( array( 'livres' => array(), 'personnes' => array() ), er_jnl_autour_lus( '<p>Rien.</p>' ) );
}

function test_journal_bo_autour_le_stock_d_un_livre() {
	egal( 'épuisé', er_jnl_stock_texte( 'outofstock', null )['texte'] );
	vrai( er_jnl_stock_texte( 'outofstock', null )['alerte'], 'un livre épuisé alerte' );
	egal( 'en stock', er_jnl_stock_texte( 'instock', null )['texte'], 'la boutique ne compte pas ses livres' );
	egal( '1 exemplaire', er_jnl_stock_texte( 'instock', 1 )['texte'] );
	vrai( er_jnl_stock_texte( 'instock', 1 )['alerte'], 'un seul exemplaire alerte' );
	egal( '4 exemplaires', er_jnl_stock_texte( 'instock', 4 )['texte'] );
	vrai( ! er_jnl_stock_texte( 'instock', 4 )['alerte'], 'quatre, non' );
	egal( 'en commande', er_jnl_stock_texte( 'onbackorder', null )['texte'] );
}

function test_journal_bo_la_presentation_de_l_auteur() {
	egal( '<p>Yves Gauthier traduit de russe.</p>', er_jnl_bio_html( 'Yves Gauthier traduit de russe.' ) );
	egal( '<p>Il a traduit <em>Dersou Ouzala</em>.</p>', er_jnl_bio_html( 'Il a traduit *Dersou Ouzala*.' ), 'un titre entre astérisques' );
	egal( '<p>Premier.</p><p>Second.</p>', er_jnl_bio_html( "Premier.\n\nSecond." ), 'un paragraphe par bloc' );
	egal( '<p>Un<br>deux</p>', er_jnl_bio_html( "Un\ndeux" ), 'un retour à la ligne gardé' );
	egal( '<p>&lt;b&gt; reste du texte</p>', er_jnl_bio_html( '<b> reste du texte' ), 'pas de HTML' );
	egal( '', er_jnl_bio_html( "  \n " ) );
	egal( "<p>l'auteur</p>", er_jnl_bio_html( "l'auteur" ), 'l’apostrophe droite reste, pour wptexturize()' );
}
