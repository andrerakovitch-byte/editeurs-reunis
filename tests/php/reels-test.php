<?php
/**
 * La page d'un Reel : le texte minuté (plugin/er-librairie/inc/medias.php, donnees/reels/) et son rendu
 * (theme/editeurs-reunis/inc/reels.php).
 *
 * @package editeurs-reunis
 */

function test_reels_texte_minute_depuis_le_fichier_de_l_extension() {
	er_test_article( 9101, array( 'metas' => array( 'er_ident' => 'reel-soljenitsyne' ) ) );
	$t = er_media_texte_minute( 9101 );
	egal( 40, count( $t['cues'] ) );
	egal( 0, $t['paragraphes'][0] );
	egal( 'Alexandre Soljenitsyne. Prix Nobel. Exilé.', $t['cues'][0]['fr'] );
	egal( 'Александр Солженицын. Нобелевский лауреат. Изгнанник.', $t['cues'][0]['ru'] );
	egal( 'personne', $t['notes'][0]['type'] );
	egal( null, er_media_texte_minute( 9102 ), 'sans identifiant, pas de texte' );
}

function test_reels_la_meta_passe_avant_le_fichier() {
	er_test_article(
		9103,
		array(
			'metas' => array(
				'er_ident'        => 'reel-soljenitsyne',
				'er_texte_minute' => '{"cues":[{"a":0,"fr":"Bonjour."}],"notes":[]}',
			),
		)
	);
	$t = er_media_texte_minute( 9103 );
	egal( 1, count( $t['cues'] ) );
	egal( array( 0 ), $t['paragraphes'] );
}

function test_reels_les_cinq_textes_se_tiennent() {
	foreach ( glob( ER_RACINE . '/plugin/er-librairie/donnees/reels/*.json' ) as $fichier ) {
		$t = json_decode( (string) file_get_contents( $fichier ), true );
		$n = count( $t['cues'] );
		vrai( $n > 10, basename( $fichier ) . ' : des sous-titres' );
		$avant = -1;
		foreach ( $t['cues'] as $c ) {
			vrai( '' !== $c['fr'] && '' !== $c['en'] && '' !== $c['ru'], basename( $fichier ) . ' : les trois langues' );
			vrai( $c['a'] >= $avant, basename( $fichier ) . ' : dans l’ordre du temps' );
			$avant = $c['a'];
		}
		foreach ( $t['notes'] as $note ) {
			vrai( $note['cue'] >= 0 && $note['cue'] < $n, basename( $fichier ) . ' : une note accrochée à un sous-titre' );
		}
		egal( $t['paragraphes'], array_values( array_unique( $t['paragraphes'] ) ), basename( $fichier ) . ' : des débuts uniques' );
	}
}

function test_reels_morceau_italique_et_traits_d_union() {
	egal( "a-\u{2060}t-\u{2060}elle commencé ? <em>Août quatorze</em>", er_reels_morceau( 'a-t-elle commencé ? *Août quatorze*' ) );
	egal( '&lt;b&gt;', er_reels_morceau( '<b>' ), 'échappé' );
}

function test_reels_chapo_en_deux_tons() {
	egal( 'Que fait une caisse ? <span class="er-reels-chapo-suite">Le tout début.</span>', er_reels_chapo( 'Que fait une caisse ? Le tout début.' ) );
	egal( 'Une seule phrase.', er_reels_chapo( 'Une seule phrase.' ) );
}

function test_reels_valeur_dans_la_langue_du_site() {
	egal( 'Cancer Ward', er_reels_en( array( 'fr' => 'Le Pavillon des cancéreux', 'en' => 'Cancer Ward' ), 'en' ) );
	egal( 'Le Pavillon des cancéreux', er_reels_en( array( 'fr' => 'Le Pavillon des cancéreux' ), 'ru' ) );
}

function test_reels_la_fiche_partager() {
	$f = er_reels_feuille( 'Le registre des employés', 'Le registre des employés', 'https://exemple.test/videos/registre/', '' );
	vrai( false !== strpos( $f, 'role="dialog"' ) && false !== strpos( $f, ' hidden>' ), 'la fiche, fermée au départ' );
	foreach ( array( 'whatsapp', 'instagram', 'facebook', 'courriel' ) as $r ) {
		vrai( false !== strpos( $f, 'er-reels-reseau-' . $r ), $r );
	}
	vrai( false === strpos( $f, 'twitter' ) && false === strpos( $f, 'x.com' ) && false === strpos( $f, 't.me' ) && false === strpos( $f, 'vk.com' ), 'ni X, ni Telegram, ni VK' );
	vrai( false === strpos( $f, '>WhatsApp<' ) && false === strpos( $f, '>Facebook<' ), 'les logos sans leur nom' );
	vrai( false !== strpos( $f, rawurlencode( 'https://exemple.test/videos/registre/' ) ), 'le lien, dans les adresses de partage' );
	vrai( false !== strpos( $f, 'Copier le lien' ) && false !== strpos( $f, 'Partager en story' ), 'le lien et la story' );
}
