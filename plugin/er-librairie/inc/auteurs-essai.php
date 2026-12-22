<?php
/**
 * Les fiches des personnes, en données (André, 10 déc. 2026 : « traiter les pages biographiques et toutes les pages et
 * les mettre en données ») : une personne par fichier, dans donnees/personnes/, son identifiant pour nom
 * (ivan-bounine.txt). Le code ne fait que les lire et les poser dans WordPress ; le texte n'est plus dans le code.
 *
 * Un fichier : ses champs en tête (« qualité : Écrivain », « naissance : … », « mort : … », « nom russe : … »,
 * « biographie rédigée par : … », « pour aller plus loin : » puis une ligne par lien, « Titre | adresse », une adresse
 * en /… étant une page du site) ; puis « == présentation == » (le chapô, puis la suite en gris, séparés par une ligne
 * vide) et « == biographie == ». Dans le texte : « ### » ouvre une partie ; un paragraphe par bloc ; *l'italique* ;
 * une citation en lignes « > », sa source en dernière ligne « > — … » ; les rangées de livres en [er_rangee …]. Les
 * espaces insécables de la typographie française se mettent d'eux-mêmes ; les titres des livres et les noms des
 * personnes deviennent des liens d'eux-mêmes, sur la page (liens-livres.php, liens-personnes.php).
 *
 * Le code n'écrit que dans un champ vide, ou resté tel qu'il l'a laissé (son empreinte) : ce que l'équipe saisit dans
 * la fiche n'est jamais remplacé. Un fichier qui change se pose au passage suivant, aux mêmes conditions (l'empreinte
 * des fichiers, er_fiches_version()).
 *
 * L'histoire : Alexandre Soljenitsyne, pour établir le dessin de la page d'une personne (1er déc. 2026) ; Ivan Bounine,
 * d'après la biographie de Tatiana Victoroff et Mélanie Struve, et Pierre Struve, d'après celle de Mélanie Struve pour
 * l'exposition « Pierre Struve et Ivan Bounine » (9 déc.) ; Andreï Platonov, d'après sa page d'exemple (10 déc.).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le format des fichiers : il change, les fiches se reposent.
 */
const ER_FICHES_FORMAT = 1;

/**
 * Le dossier des fiches.
 */
function er_fiches_dossier() {
	return dirname( __DIR__ ) . '/donnees/personnes';
}

/**
 * Les fiches : l'identifiant de la personne → ses champs (description, et les clés de er_auteur_champs()).
 *
 * @return array[]
 */
function er_fiches_essai() {
	static $fiches = null;
	if ( null === $fiches ) {
		$fiches = array();
		foreach ( glob( er_fiches_dossier() . '/*.txt' ) ?: array() as $fichier ) {
			$fiches[ basename( $fichier, '.txt' ) ] = er_fiche_lire( (string) file_get_contents( $fichier ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}
	}
	return $fiches;
}

/**
 * L'empreinte des fichiers des fiches.
 */
function er_fiches_version() {
	$h = (string) ER_FICHES_FORMAT;
	foreach ( glob( er_fiches_dossier() . '/*.txt' ) ?: array() as $fichier ) {
		$h .= basename( $fichier ) . md5_file( $fichier );
	}
	return md5( $h );
}

/**
 * Les champs d'une fiche, d'après son fichier.
 *
 * @param string $texte Le contenu du fichier.
 * @return array<string,string>
 */
function er_fiche_lire( $texte ) {
	$noms     = array(
		'qualité'                => 'er_qualite',
		'naissance'              => 'er_naissance',
		'mort'                   => 'er_deces',
		'nom russe'              => 'er_nom_russe',
		'biographie rédigée par' => 'er_biographie_par',
		'pour aller plus loin'   => 'er_liens',
		'wikidata'               => 'er_wikidata',
		'bnf'                    => 'er_bnf',
		'viaf'                   => 'er_viaf',
		'idref'                  => 'er_idref',
		'isni'                   => 'er_isni',
	);
	$champs   = array();
	$section  = '';
	$sections = array(
		'présentation' => array(),
		'biographie'   => array(),
	);
	$liens    = array();
	$cle      = '';
	foreach ( preg_split( '/\R/u', str_replace( "\u{FEFF}", '', $texte ) ) as $ligne ) {
		if ( preg_match( '/^==\s*(.+?)\s*==\s*$/u', $ligne, $m ) ) {
			$section = mb_strtolower( $m[1], 'UTF-8' );
			continue;
		}
		if ( '' !== $section ) {
			if ( isset( $sections[ $section ] ) ) {
				$sections[ $section ][] = $ligne;
			}
			continue;
		}
		if ( '' === trim( $ligne ) || 0 === strpos( ltrim( $ligne ), '#' ) ) {
			continue;
		}
		if ( 'er_liens' === $cle && preg_match( '/^\s+(\S.*)$/u', $ligne, $m ) ) {
			$liens[] = $m[1];
			continue;
		}
		if ( preg_match( '/^([^:]+?)\s*:\s*(.*)$/u', $ligne, $m ) && isset( $noms[ mb_strtolower( trim( $m[1] ), 'UTF-8' ) ] ) ) {
			$cle = $noms[ mb_strtolower( trim( $m[1] ), 'UTF-8' ) ];
			if ( 'er_liens' !== $cle ) {
				$champs[ $cle ] = trim( $m[2] );
			}
		}
	}
	$presentation = array_map( 'er_fiche_en_ligne', er_fiche_blocs( implode( "\n", $sections['présentation'] ) ) );
	if ( $presentation ) {
		$champs = array( 'description' => implode( "\n\n", $presentation ) ) + $champs;
	}
	$bio = array_map( 'er_fiche_bloc', er_fiche_blocs( implode( "\n", $sections['biographie'] ) ) );
	if ( $bio ) {
		$champs['er_biographie'] = implode( "\n\n", $bio );
	}
	if ( $liens ) {
		$champs['er_liens'] = implode(
			"\n",
			array_map(
				function ( $l ) {
					// Une adresse en /… : une page du site.
					return preg_replace_callback( '#\|\s*(/\S*)\s*$#u', fn( $m ) => '| ' . home_url( $m[1] ), $l );
				},
				$liens
			)
		);
	}
	return $champs;
}

/**
 * Les blocs d'un texte : séparés par une ligne vide, chacun sur une ou plusieurs lignes.
 *
 * @param string $texte Le texte.
 * @return string[]
 */
function er_fiche_blocs( $texte ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\n\s*\n/u', trim( $texte ) ) ), 'strlen' ) );
}

/**
 * Un bloc de la biographie en HTML : une partie (###), une citation (>), une rangée ([er_rangee …]), un paragraphe.
 *
 * @param string $bloc Le bloc.
 */
function er_fiche_bloc( $bloc ) {
	if ( 0 === strpos( $bloc, '[' ) ) {
		return $bloc;
	}
	if ( preg_match( '/^###\s+(.+)$/su', $bloc, $m ) ) {
		return '<h3>' . er_fiche_en_ligne( $m[1] ) . '</h3>';
	}
	$lignes = array_map( 'trim', explode( "\n", $bloc ) );
	if ( ! preg_grep( '/^(?!>)/u', $lignes ) ) {
		$lignes = array_map( fn( $l ) => trim( substr( $l, 1 ) ), $lignes );
		$source = preg_match( '/^[—–-]\s*(.+)$/u', end( $lignes ), $m ) ? $m[1] : '';
		if ( '' !== $source ) {
			array_pop( $lignes );
		}
		return '<blockquote class="er-pb2-citation"><p>' . er_fiche_en_ligne( '« <em>' . implode( ' ', $lignes ) . '</em> »' ) . '</p>'
			. ( '' !== $source ? '<p class="er-pb2-citation-source">' . er_fiche_en_ligne( $source ) . '</p>' : '' ) . '</blockquote>';
	}
	return '<p>' . er_fiche_en_ligne( implode( ' ', $lignes ) ) . '</p>';
}

/**
 * Le texte d'une ligne : *l'italique* (en russe, lang="ru"), les insécables avant ; : ! ? » et après «.
 *
 * @param string $t Le texte.
 */
function er_fiche_en_ligne( $t ) {
	$t = preg_replace_callback(
		'/\*([^*\n]+)\*/u',
		fn( $m ) => '<em' . ( preg_match( '/\p{Cyrillic}/u', $m[1] ) ? ' lang="ru"' : '' ) . '>' . $m[1] . '</em>',
		$t
	);
	$t = preg_replace( '/[ \x{00A0}]+([;:!?»])/u', "\u{00A0}$1", $t );
	return preg_replace( '/«[ \x{00A0}]+/u', "«\u{00A0}", $t );
}

/**
 * La personne d'un slug, dans la langue par défaut quand Polylang traduit les auteurs.
 *
 * @param string $slug Le slug.
 * @return WP_Term|null
 */
function er_fiche_essai_terme( $slug ) {
	$t = get_term_by( 'slug', $slug, 'auteur' );
	if ( $t && function_exists( 'pll_get_term' ) && function_exists( 'pll_default_language' ) ) {
		$fr = (int) pll_get_term( $t->term_id, pll_default_language() );
		if ( $fr && $fr !== (int) $t->term_id ) {
			$t = get_term( $fr, 'auteur' );
		}
	}
	return $t instanceof WP_Term ? $t : null;
}

/**
 * Pose une fiche d'essai : chaque champ vide, ou resté tel que ce code l'a laissé, prend son texte.
 *
 * @param string $slug   Le slug de l'auteur.
 * @param array  $champs Ses champs.
 * @return bool Vrai si la personne existe (la fiche est alors faite pour cette version).
 */
function er_fiche_essai_poser( $slug, $champs ) {
	$t = er_fiche_essai_terme( $slug );
	if ( ! $t ) {
		return false;
	}
	$empreintes = (array) get_term_meta( $t->term_id, 'er_essai_empreintes', true );
	foreach ( $champs as $cle => $valeur ) {
		$actuel = 'description' === $cle ? (string) $t->description : (string) get_term_meta( $t->term_id, $cle, true );
		$a_nous = isset( $empreintes[ $cle ] ) && md5( $actuel ) === $empreintes[ $cle ];
		if ( '' !== trim( $actuel ) && ! $a_nous ) {
			continue; // L'équipe l'a rempli : on n'y touche pas.
		}
		if ( 'description' === $cle ) {
			wp_update_term( $t->term_id, 'auteur', array( 'description' => $valeur ) );
			$t      = get_term( $t->term_id, 'auteur' );
			$ecrit  = (string) $t->description;
		} else {
			update_term_meta( $t->term_id, $cle, 'er_biographie' === $cle ? wp_kses_post( $valeur ) : $valeur );
			$ecrit = (string) get_term_meta( $t->term_id, $cle, true );
		}
		$empreintes[ $cle ] = md5( $ecrit );
	}
	update_term_meta( $t->term_id, 'er_essai_empreintes', $empreintes );
	return true;
}

add_action(
	'init',
	function () {
		if ( er_fiches_version() === get_option( 'er_fiches_essai_version' ) || get_transient( 'er_fiches_essai_verrou' ) ) {
			return;
		}
		set_transient( 'er_fiches_essai_verrou', 1, 60 );
		$faites = true;
		foreach ( er_fiches_essai() as $slug => $champs ) {
			$faites = er_fiche_essai_poser( $slug, $champs ) && $faites;
		}
		if ( $faites ) {
			update_option( 'er_fiches_essai_version', er_fiches_version() );
		}
		delete_transient( 'er_fiches_essai_verrou' );
	},
	60
);

// L'état des fiches d'essai, en lecture seule (?er_fiche=etat) : pour vérifier d'ici ce que le code a fait.
add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['er_fiche'] ) || 'etat' !== $_GET['er_fiche'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$etat = array();
		foreach ( array_keys( er_fiches_essai() ) as $slug ) {
			$brut = get_term_by( 'slug', $slug, 'auteur' );
			$t    = er_fiche_essai_terme( $slug );
			$etat[ $slug ] = array(
				'trouve'      => $brut ? (int) $brut->term_id : 0,
				'francais'    => $t ? (int) $t->term_id : 0,
				'description' => $t ? mb_strlen( (string) $t->description ) : null,
				'naissance'   => $t ? (string) get_term_meta( $t->term_id, 'er_naissance', true ) : null,
				'biographie'  => $t ? mb_strlen( (string) get_term_meta( $t->term_id, 'er_biographie', true ) ) : null,
				'empreintes'  => $t ? array_keys( (array) get_term_meta( $t->term_id, 'er_essai_empreintes', true ) ) : null,
			);
		}
		wp_send_json( array( 'version' => (string) get_option( 'er_fiches_essai_version' ), 'fichiers' => er_fiches_version(), 'verrou' => (bool) get_transient( 'er_fiches_essai_verrou' ), 'fiches' => $etat ) );
	}
);
