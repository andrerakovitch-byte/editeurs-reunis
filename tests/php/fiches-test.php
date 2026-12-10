<?php
/**
 * Les fiches des personnes, en données (plugin/er-librairie/inc/auteurs-essai.php, donnees/personnes/).
 *
 * @package er-librairie
 */

function test_fiche_lire_les_champs_et_les_textes() {
	$f = er_fiche_lire(
		"# Une note\n\nqualité : Écrivain\nmort : Paris, 8 novembre 1953\npour aller plus loin :\n  Pierre Struve | /auteur/pierre-struve/\n  Le Nobel | https://exemple.org/\n\n"
		. "== présentation ==\n\nLe poète, exilé : *Le Village*.\n\nLa suite en gris.\n\n"
		. "== biographie ==\n\n### Les débuts\n\nIl écrit *Угас поэт*\net la suite.\n\n> Je n’oublierai jamais.\n> — Ivan Bounine, « Fin », *Paris*\n\n[er_rangee titre=\"Avant l’exil\" livres=\"Le Village\"]\n"
	);
	egal( 'Écrivain', $f['er_qualite'] );
	egal( 'Paris, 8 novembre 1953', $f['er_deces'] );
	egal( "Le poète, exilé\u{00A0}: <em>Le Village</em>.\n\nLa suite en gris.", $f['description'] );
	egal( 'Pierre Struve | ' . home_url( '/auteur/pierre-struve/' ) . "\nLe Nobel | https://exemple.org/", $f['er_liens'] );
	egal(
		"<h3>Les débuts</h3>\n\n<p>Il écrit <em lang=\"ru\">Угас поэт</em> et la suite.</p>\n\n"
		. "<blockquote class=\"er-pb2-citation\"><p>«\u{00A0}<em>Je n’oublierai jamais.</em>\u{00A0}»</p><p class=\"er-pb2-citation-source\">Ivan Bounine, «\u{00A0}Fin\u{00A0}», <em>Paris</em></p></blockquote>\n\n"
		. '[er_rangee titre="Avant l’exil" livres="Le Village"]',
		$f['er_biographie']
	);
}

function test_les_fichiers_des_fiches_se_lisent() {
	$fiches = er_fiches_essai();
	foreach ( array( 'alexandre-soljenitsyne', 'ivan-bounine', 'pierre-struve', 'andrei-platonov' ) as $slug ) {
		vrai( isset( $fiches[ $slug ]['er_biographie'], $fiches[ $slug ]['description'], $fiches[ $slug ]['er_qualite'] ), $slug . ' : la biographie, la présentation, la qualité' );
		vrai( false === strpos( $fiches[ $slug ]['er_biographie'], '*' ), $slug . ' : plus d’astérisque dans le HTML' );
	}
	egal( 'Tatiana Victoroff et Mélanie Struve', $fiches['ivan-bounine']['er_biographie_par'] );
}
