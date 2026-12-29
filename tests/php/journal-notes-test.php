<?php
/**
 * Les notes des articles repris de Wix (er-librairie/inc/journal-notes.php).
 *
 * @package editeurs-reunis
 */

/** Un lien de note tel que Wix l'a laissé. */
function er_test_note_wix( $n, $retour = false, $texte = null ) {
	return '<a href="https://www.wix.com/dashboard/25c9/blog/5fcf/edit?tab=general-settings#_ftn' . ( $retour ? 'ref' : '' ) . $n . '">[' . ( $texte ?? $n ) . ']</a>';
}

function test_notes_un_article_sans_lien_de_wix_ne_change_pas() {
	$html = '<p>Un texte [1].</p><hr/><p>[1] Une note. <a href="https://www.wix.com/">Wix</a></p>';
	egal( $html, er_notes_reparer( $html ) );
}

function test_notes_l_appel_mene_a_sa_note_et_retour() {
	$html = '<p>Le procès' . er_test_note_wix( 1 ) . ', puis l’exil[2].</p><hr/><p class="wp-block-paragraph">' . er_test_note_wix( 1, true ) . ' <em>Le Monde</em>, p. 3.' . "\n" . '[2] <em>Esprit</em>, p. 7.</p>';
	$r    = er_notes_reparer( $html );
	egal( 0, substr_count( $r, 'wix.com' ) );
	vrai( false !== strpos( $r, 'procès<a class="er-appel" id="appel-1" href="#note-1"' ), 'l’appel mène à la note' );
	vrai( false !== strpos( $r, 'l’exil<a class="er-appel" id="appel-2" href="#note-2"' ), 'un appel sans lien en reçoit un' );
	vrai( false !== strpos( $r, '<p class="wp-block-paragraph er-note" id="note-1"><a class="er-note__repere" href="#appel-1"' ), 'la note ramène à l’appel' );
	vrai( false !== strpos( $r, '<p class="wp-block-paragraph er-note" id="note-2">' ), 'chaque note a sa ligne' );
	egal( 'Le procès[1], puis l’exil[2].[1] Le Monde, p. 3. [2] Esprit, p. 7.', trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $r ) ) ), 'pas un mot de changé' );
}

function test_notes_les_chiffres_romains() {
	$html = '<p>Le kvas<a href="https://www.wix.com/dashboard/25/edit#_edn1">[i]</a>.</p><p><a href="https://www.wix.com/dashboard/25/edit#_ednref1">[i]</a> Une boisson.</p>';
	$r    = er_notes_reparer( $html );
	vrai( false !== strpos( $r, 'href="#note-i"' ) && false !== strpos( $r, 'id="note-i"' ), 'l’appel [i]' );
}

function test_notes_le_numero_repete_prend_celui_de_la_note_qui_attend() {
	egal( array( '1', '2', '3' ), er_notes_numeros( array( '1', '2', '1' ), array( '1', '2', '3' ) ) );
	egal( array( '1', '2' ), er_notes_numeros( array( '1', '1' ), array( '1', '2' ) ) );
	egal( array( '1', '2', '1' ), er_notes_numeros( array( '1', '2', '1' ), array( '1', '2' ) ), 'un vrai renvoi à une note déjà vue' );
	egal( array( '1', '' ), er_notes_numeros( array( '1', '2' ), array( '1' ) ), 'un appel sans note' );
}

function test_notes_un_appel_sans_note_reste_un_repere() {
	$r = er_notes_reparer( '<p>Kristeva' . er_test_note_wix( 1 ) . ' et Tourgueniev' . er_test_note_wix( 2 ) . '.</p><p>[1] <em>Dostoïevski</em>.</p>' );
	vrai( false !== strpos( $r, 'Tourgueniev[2].' ), 'ni lien ni perte' );
}

function test_notes_le_guillemet_remis_a_l_endroit() {
	$r = er_notes_reparer( '<p><em>« ses décisions</em>' . er_test_note_wix( 7 ) . "<em>«\u{00A0}</em>. Puis « rien [7] ».</p><p>[7] Note.</p>" );
	egal( "« ses décisions[7]\u{00A0}». Puis « rien [7] ».[7] Note.", trim( wp_strip_all_tags( $r ) ) );
}

function test_notes_un_repere_dans_une_balise_ou_un_lien_reste() {
	$r = er_notes_reparer( '<p>Mot' . er_test_note_wix( 1 ) . '. <img alt="Page [1]"> <a href="/x">Voir [1]</a></p><p>[1] Note.</p>' );
	vrai( false !== strpos( $r, 'alt="Page [1]"' ) && false !== strpos( $r, '<a href="/x">Voir [1]</a>' ), 'ni dans une balise, ni dans un lien' );
}
