<?php
/**
 * Les notes des articles du journal (demandé par André le 29 déc. 2026).
 *
 * Seize articles repris de Wix gardent les notes de l'éditeur de Wix : des appels « [1] » dans le texte et, à la fin,
 * les notes, reliés entre eux par des adresses de son tableau de bord (« https://www.wix.com/dashboard/…#_ftn1 ») où
 * un lecteur ne peut pas entrer. À l'affichage : l'appel mène à sa note, la note ramène à son appel, chaque note a sa
 * ligne. On suit le numéro écrit, pas celui du lien de Wix (tous « _ftn1 » dans un article sur Brodsky). Un appel qui
 * répète un numéro alors que la note suivante n'en a aucun prend le numéro de cette note (« Cromwell, Lénine », « Les
 * grands poètes puritains ») ; un appel sans note reste un simple repère. Un guillemet ouvrant laissé après un appel,
 * à la place d'un fermant, est remis à l'endroit.
 *
 * Le texte enregistré ne change pas : une nouvelle reprise de l'export de Wix, à la bascule, le remplacerait. Un article
 * sans lien vers le tableau de bord de Wix passe tel quel. Le dessin : assets/css/62-journal-notes.css du thème.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/** Le repère d'une note, entre crochets : un nombre, ou un chiffre romain. */
const ER_NOTE_REPERE = '\[(\d{1,3}|[ivx]{1,5})\]';

/** Une espace, insécable ou non. */
const ER_NOTE_BLANC = '(?:\s|\x{00A0}|\x{202F}|&nbsp;)';

/** Ce qui peut précéder le repère au début d'une note : des espaces, une mise en forme. */
const ER_NOTE_AVANT = '(?:' . ER_NOTE_BLANC . '|<(?:em|strong|b|i|span|sup)\b[^>]*>)*';

/**
 * Un article aux notes reliées par le tableau de bord de Wix ?
 *
 * @param string $html Le texte de l'article.
 */
function er_notes_a_reparer( $html ) {
	return 1 === preg_match( '~<a\b[^>]*\bhref="[^"]*\bwix\.com/dashboard/[^"]*\#_(?:ftn|edn)~i', (string) $html );
}

/**
 * Le numéro de chaque appel : celui qui est écrit, sauf s'il répète un appel déjà vu alors que la note qui vient n'est
 * appelée nulle part.
 *
 * @param string[] $appels Les numéros écrits, dans l'ordre du texte.
 * @param string[] $notes  Les numéros des notes, dans leur ordre.
 * @return string[] Les numéros à suivre, '' pour un appel sans note.
 */
function er_notes_numeros( $appels, $notes ) {
	$justes = array();
	$place  = -1;
	foreach ( $appels as $n ) {
		$suivante = $notes[ $place + 1 ] ?? '';
		if ( in_array( $n, $justes, true ) && '' !== $suivante && ! in_array( $suivante, $appels, true ) ) {
			$n = $suivante;
		}
		$ici      = array_search( $n, $notes, true );
		$place    = false === $ici ? $place : max( $place, $ici );
		$justes[] = false === $ici ? '' : $n;
	}
	return $justes;
}

/**
 * Le texte d'un article, ses notes réparées.
 *
 * @param string $html Le texte de l'article, mis en page.
 * @return string
 */
function er_notes_reparer( $html ) {
	if ( ! er_notes_a_reparer( $html ) ) {
		return $html;
	}
	// Les repères sans leur lien ; « #viewer-… » est l'ancre d'un autre éditeur de Wix.
	$sans = preg_replace( '~<a\b[^>]*\bhref="(?:[^"]*\bwix\.com/dashboard/[^"]*|\#viewer-[^"]*)"[^>]*>(.*?)</a>~isu', '$1', (string) $html );
	// « …ses décisions[7]« . » : le guillemet qui ferme, écrit à l'envers (dans un <em> à lui seul).
	$ouvrant = '«' . ER_NOTE_BLANC . '*';
	$sans    = preg_replace( '~(' . ER_NOTE_REPERE . ')' . ER_NOTE_BLANC . '*(?:<em\b[^>]*>' . $ouvrant . '</em>|' . $ouvrant . ')(?=' . ER_NOTE_BLANC . '*(?:[.,;:)!?…]|</p>))~u', "$1\u{00A0}»", (string) $sans );
	$notes = array();
	// Les notes : un paragraphe qui commence par un repère, une note par ligne.
	$corps = preg_replace_callback(
		'~<p\b([^>]*)>(.*?)</p>~su',
		function ( $m ) use ( &$notes ) {
			if ( ! preg_match( '~^' . ER_NOTE_AVANT . ER_NOTE_REPERE . '~u', $m[2] ) ) {
				return $m[0];
			}
			$classe = preg_match( '~\bclass="([^"]*)"~', $m[1], $c ) ? $c[1] . ' ' : '';
			$lignes = '';
			foreach ( preg_split( '~(?:\R|<br\s*/?>)+(?=' . ER_NOTE_AVANT . '\[(?:\d{1,3}|[ivx]{1,5})\])~u', $m[2] ) as $ligne ) {
				if ( ! preg_match( '~^(' . ER_NOTE_AVANT . ')' . ER_NOTE_REPERE . '(.*)$~su', $ligne, $n ) || isset( $notes[ $n[2] ] ) ) {
					$lignes .= '' === trim( str_replace( array( "\u{00A0}", '&nbsp;' ), '', wp_strip_all_tags( $ligne ) ) ) ? '' : '<p class="' . trim( $classe ) . '">' . force_balance_tags( trim( $ligne ) ) . '</p>';
					continue;
				}
				$notes[ $n[2] ] = true;
				$lignes        .= '<p class="' . $classe . 'er-note" id="note-' . $n[2] . '"><!--appel-' . $n[2] . '-->' . force_balance_tags( trim( trim( $n[1] ) . trim( $n[3] ) ) ) . '</p>' . "\n";
			}
			return $lignes;
		},
		(string) $sans
	);
	if ( ! $notes || null === $corps ) {
		return (string) $sans;
	}
	// Les appels, dans le texte seulement : ni dans les notes, ni dans une balise, ni dans un autre lien.
	$morceaux = preg_split( '~(<p class="[^"]*\ber-note"[^>]*>.*?</p>|<a\b[^>]*>.*?</a>|<[^>]+>)~su', $corps, -1, PREG_SPLIT_DELIM_CAPTURE );
	$ecrits   = array();
	foreach ( $morceaux as $morceau ) {
		if ( '' !== $morceau && '<' !== $morceau[0] && preg_match_all( '~' . ER_NOTE_REPERE . '~u', $morceau, $trouves ) ) {
			$ecrits = array_merge( $ecrits, $trouves[1] );
		}
	}
	$justes = er_notes_numeros( $ecrits, array_map( 'strval', array_keys( $notes ) ) );
	$rang   = 0;
	$vus    = array();
	foreach ( $morceaux as $k => $morceau ) {
		if ( '' === $morceau || '<' === $morceau[0] ) {
			continue;
		}
		$morceaux[ $k ] = preg_replace_callback(
			'~' . ER_NOTE_REPERE . '~u',
			function ( $m ) use ( $justes, &$rang, &$vus ) {
				$n = $justes[ $rang++ ] ?? '';
				if ( '' === $n ) {
					return $m[0];
				}
				$id        = isset( $vus[ $n ] ) ? '' : ' id="appel-' . $n . '"';
				$vus[ $n ] = true;
				/* translators: %s : le numéro d'une note. */
				return '<a class="er-appel"' . $id . ' href="#note-' . $n . '" role="doc-noteref" aria-label="' . esc_attr( sprintf( __( 'Note %s', 'er-librairie' ), $n ) ) . '">[' . $n . ']</a>';
			},
			$morceau
		);
	}
	// Le repère de chaque note : il ramène à son appel ; sans appel, il reste un repère.
	return preg_replace_callback(
		'~<!--appel-(\w+)-->~',
		function ( $m ) use ( $vus ) {
			$n = $m[1];
			/* translators: %s : le numéro d'une note. */
			return isset( $vus[ $n ] ) ? '<a class="er-note__repere" href="#appel-' . $n . '" role="doc-backlink" aria-label="' . esc_attr( sprintf( __( 'Note %s, revenir au texte', 'er-librairie' ), $n ) ) . '">[' . $n . ']</a> ' : '<span class="er-note__repere">[' . $n . ']</span> ';
		},
		implode( '', $morceaux )
	);
}

// Après la mise en page des blocs et les liens des livres et des personnes.
add_filter( 'the_content', 'er_notes_reparer', 40 );
