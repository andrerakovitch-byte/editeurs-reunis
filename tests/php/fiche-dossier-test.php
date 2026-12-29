<?php
/**
 * Le dossier d'un livre, en diapos (er-librairie/inc/fiche-dossier.php) : les textes, et la bonne tenue des fichiers de
 * donnees/dossiers/.
 *
 * @package editeurs-reunis
 */

/** Les dossiers du dépôt, chacun sous l'adresse de son livre. */
function er_test_dossiers() {
	$dossiers = array();
	foreach ( glob( ER_RACINE . '/plugin/er-librairie/donnees/dossiers/*.php' ) as $f ) {
		$dossiers[ basename( $f, '.php' ) ] = er_dossier_lire( basename( $f, '.php' ) );
	}
	return $dossiers;
}

function test_dossier_un_texte_ses_italiques_et_ses_espaces() {
	$i = "\u{00A0}";
	egal( "<em>L’Archipel</em>, «{$i}<em>là</em>{$i}» &amp; 12{$i}000 vers", er_dossier_texte( '*L’Archipel*, « *là* » & 12 000 vers' ) );
	egal( "Quoi{$i}? Rien{$i}:{$i}– non –.", er_dossier_texte( 'Quoi ? Rien : – non –.' ) );
	egal( 'Comment <span class="er-soude">l’a-t-on</span> lu', er_dossier_texte( 'Comment l’a-t-on lu' ) );
	egal( "Le 11{$i}avril 1975, à 17{$i}h{$i}45, 12 hommes", er_dossier_texte( 'Le 11 avril 1975, à 17 h 45, 12 hommes' ) );
}

function test_dossier_la_taille_d_une_phrase() {
	egal( 'court', er_dossier_taille( 'Moi ? Mais pourquoi ?' ) );
	egal( 'moyen', er_dossier_taille( 'Que votre mémoire soit votre unique sac de voyage.' ) );
	egal( 'long', er_dossier_taille( 'Soljenitsyne ne dira pas “mon peuple” : le peuple et lui ne font qu’un.' ) );
	egal( 'tres-long', er_dossier_taille( str_repeat( 'mot ', 30 ) ) );
}

function test_dossier_seulement_pour_les_livres_qui_en_ont_un() {
	vrai( is_array( er_dossier_lire( 'larchipel-du-goulag' ) ), 'L’Archipel a son dossier' );
	egal( null, er_dossier_lire( 'un-livre-sans-dossier' ) );
	egal( null, er_dossier_lire( '../../er-librairie' ) );
	egal( null, er_dossier_lire( '' ) );
}

function test_dossier_chaque_fichier_se_tient() {
	foreach ( er_test_dossiers() as $adresse => $d ) {
		vrai( is_array( $d ), $adresse );
		$cles = array();
		foreach ( $d['parties'] as $p ) {
			foreach ( array( 'cle', 'nom', 'question', 'diapos' ) as $champ ) {
				vrai( ! empty( $p[ $champ ] ), $adresse . ' : ' . $champ );
			}
			$cles[] = $p['cle'];
			foreach ( $p['diapos'] as $x ) {
				$ici = $adresse . ', ' . ( $x['cle'] ?? '?' );
				vrai( ! empty( $x['cle'] ) && ! empty( $x['titre'] ), $ici );
				vrai( (bool) array_intersect( array( 'mots', 'chiffre', 'plan', 'noms', 'image', 'video' ), array_keys( $x ) ), $ici . ' : un panneau' );
				egal( 0, substr_count( implode( '', array_merge( (array) ( $x['texte'] ?? array() ), array( $x['mots'] ?? '', $x['titre'] ) ) ), '*' ) % 2, $ici . ' : les italiques' );
				$cles[] = 'dossier-' . $x['cle'];
			}
		}
		egal( array(), array_keys( array_filter( array_count_values( $cles ), fn( $n ) => $n > 1 ) ), $adresse . ' : deux fois la même adresse dans la page' );
	}
}

function test_dossier_les_renvois_et_les_images() {
	foreach ( er_test_dossiers() as $adresse => $d ) {
		$refs = er_dossier_renvois( $d );
		egal( count( $refs ), count( array_unique( $refs ) ) );
		foreach ( $refs as $ref ) {
			egal( 1, preg_match( '#^(article|media|rencontre|expo|livre|page|serie):[a-z0-9/-]+$#', $ref ), $adresse . ' : ' . $ref );
		}
		foreach ( $d['parties'] as $p ) {
			foreach ( array_merge( array( $p['photo'] ?? array() ), array_column( $p['diapos'], 'image' ) ) as $image ) {
				$fichier = $image['fichier'] ?? '';
				if ( '' !== $fichier && false === strpos( $fichier, '/' ) ) {
					vrai( is_readable( ER_RACINE . '/plugin/er-librairie/donnees/dossiers/images/' . $fichier ), $adresse . ' : ' . $fichier );
				}
				if ( isset( $image['theme'] ) ) {
					vrai( is_readable( ER_RACINE . '/theme/editeurs-reunis/assets/images/' . $image['theme'] ), $adresse . ' : ' . $image['theme'] );
				}
				if ( isset( $image['cadre'] ) ) {
					list( $x, $y, $l, $h, $il, $ih ) = $image['cadre'];
					vrai( $x >= 0 && $y >= 0 && $x + $l <= $il && $y + $h <= $ih, $adresse . ' : un cadre sort de son image' );
				}
			}
		}
	}
}

/** Une phrase du livre lui-même, lue dans « À livre ouvert », reste courte (le droit de citation) : moins de quinze mots. */
function test_dossier_les_phrases_du_livre_sont_courtes() {
	foreach ( er_test_dossiers() as $adresse => $d ) {
		foreach ( $d['parties'] as $p ) {
			foreach ( $p['diapos'] as $x ) {
				if ( ! isset( $x['mots'] ) || false === strpos( $x['legende'] ?? '', 'lu par' ) ) {
					continue;
				}
				$mots = preg_split( '/\s+/u', trim( preg_replace( '/[…?!:;.,]/u', ' ', $x['mots'] ) ), -1, PREG_SPLIT_NO_EMPTY );
				vrai( count( $mots ) < 15, $adresse . ', ' . $x['cle'] . ' : ' . count( $mots ) . ' mots' );
			}
		}
	}
}
