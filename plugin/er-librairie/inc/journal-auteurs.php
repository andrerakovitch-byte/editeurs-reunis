<?php
/**
 * L'auteur d'un article du journal, en données (23 déc. 2026, André : « les articles du journal ont un auteur et sa bio
 * à la fin de l'article généralement : transforme ce paragraphe en données »).
 *
 * Qui signe un article est une personne : sa fiche (créée s'il n'en a pas), rattachée à l'article, et l'auteur de
 * l'article dans les données structurées (Article : author, avec son @id et ses référentiels). Sa présentation, que
 * les articles venus de Wix portent dans leur dernier paragraphe (« Georges Nivat, slavisant, essayiste… »), passe
 * dans le champ « L'auteur » de l'article (er_bio, le même que remplit la page d'écriture) et quitte le texte ; la
 * page la montre toujours dans sa section « L'auteur ». Si la fiche de la personne n'a pas de présentation, elle
 * reçoit la plus récente.
 *
 * - wp er journal auteurs [appliquer] : sans « appliquer », dit seulement ce qui serait fait. Le texte d'avant reste
 *   dans les révisions de l'article.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Un paragraphe qui n'est pas une présentation : une note (« [1] », « (2) »), une source, un crédit, une traduction.
 */
const ER_JNL_PAS_UNE_BIO = '/^\s*(\[\d+\]|\(\d+\)|\d+[.)]\s|\*|notes?\b|sources?\b|traduction\b|traduit\b|photos?\b|les photos\b|publié\b|crédit)/iu';

/**
 * Les mots qui disent qui est quelqu'un : un paragraphe qui nomme la signature sans aucun d'eux n'est pas sa
 * présentation (une date, une référence, une légende).
 */
/**
 * Une légende de photo, pas une présentation.
 */
const ER_JNL_LEGENDE = '/photograph|\bici au\b|tenant un|sur la photo|de gauche à droite/iu';

const ER_JNL_MOTS_BIO = '/\b(est|fut|était|a été|né|née|professeure?|maître de conférences?|agrégée?|docteure?|historienne?|traductrice|traducteur|slavisante?|écrivaine?|poète|poétesse|philosophe|journaliste|universitaire|essayiste|prêtre|autrice|auteure?|chercheuse|chercheur|critique|membre|spécialiste|directrice|directeur|enseigne|ancienne? élève)\b/iu';

/**
 * Les blocs de premier niveau d'un texte, avec leur texte nu : nom, texte, et le bloc tel quel.
 *
 * @param string $contenu Le texte de l'article (des blocs).
 * @return array[]
 */
function er_jnl_blocs( $contenu ) {
	$blocs = array();
	foreach ( parse_blocks( (string) $contenu ) as $b ) {
		if ( null === $b['blockName'] && '' === trim( (string) $b['innerHTML'] ) ) {
			continue;
		}
		// Le bloc entier (une citation garde ses paragraphes dans ses blocs intérieurs).
		$html    = null === $b['blockName'] ? (string) $b['innerHTML'] : serialize_block( $b );
		$blocs[] = array(
			'nom'   => (string) $b['blockName'],
			'texte' => trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) ),
			'html'  => $html,
			'bloc'  => $b,
		);
	}
	return $blocs;
}

/**
 * Les blocs qui présentent qui signe, à la fin du texte : le dernier paragraphe (ou la citation) des douze derniers blocs qui nomme la
 * signature au début (dans ses deux cents premiers signes) et dit qui elle est, puis les paragraphes courts qui le
 * suivent (trois cents signes au plus : un site, une dernière parution), jusqu'au premier qui n'en est pas un. Pas un paragraphe qui suit une image
 * (sa légende), ni une note.
 *
 * @param array  $blocs     Les blocs (er_jnl_blocs : nom, texte).
 * @param string $signature Qui signe.
 * @return int[] Leurs rangs ; rien si le texte ne présente pas qui signe.
 */
function er_jnl_bio_rangs( $blocs, $signature ) {
	$cle = er_cle_recherche( $signature );
	if ( '' === $cle ) {
		return array();
	}
	$n     = count( $blocs );
	$debut = null;
	for ( $i = $n - 1; $i >= max( 0, $n - 12 ); $i-- ) {
		$b = $blocs[ $i ];
		if ( ! in_array( $b['nom'], array( 'core/paragraph', 'core/quote' ), true ) || mb_strlen( $b['texte'] ) < 60 || mb_strlen( $b['texte'] ) > 1500 || preg_match( ER_JNL_PAS_UNE_BIO, $b['texte'] ) || preg_match( ER_JNL_LEGENDE, $b['texte'] ) ) {
			continue;
		}
		if ( $i > 0 && in_array( $blocs[ $i - 1 ]['nom'], array( 'core/image', 'core/gallery' ), true ) ) {
			continue; // La légende d'une photo.
		}
		$tete = ' ' . er_cle_recherche( mb_substr( $b['texte'], 0, 200 ) ) . ' ';
		if ( false !== strpos( $tete, ' ' . $cle . ' ' ) && preg_match( ER_JNL_MOTS_BIO, $b['texte'] ) ) {
			$debut = $i;
			break;
		}
	}
	if ( null === $debut ) {
		return array();
	}
	$rangs = array( $debut );
	for ( $i = $debut + 1; $i < $n; $i++ ) {
		$b = $blocs[ $i ];
		if ( 'core/paragraph' !== $b['nom'] || '' === $b['texte'] || mb_strlen( $b['texte'] ) > 300 || preg_match( ER_JNL_PAS_UNE_BIO, $b['texte'] ) ) {
			break;
		}
		$rangs[] = $i;
	}
	// Seulement à la fin : après elle, des filets, des images, des notes ; un paragraphe du texte la garde dans
	// l'article (une présentation au milieu de l'article en fait partie).
	for ( $i = end( $rangs ) + 1; $i < $n; $i++ ) {
		$b = $blocs[ $i ];
		if ( '' !== $b['texte'] && ! in_array( $b['nom'], array( 'core/separator', 'core/image', 'core/gallery', 'core/spacer' ), true ) && ! preg_match( ER_JNL_PAS_UNE_BIO, $b['texte'] ) ) {
			return array();
		}
	}
	return $rangs;
}

/**
 * Des paragraphes en texte pour er_bio : l'italique entre astérisques (*un titre*), un retour à la ligne gardé, un
 * paragraphe par paragraphe, séparés d'une ligne vide (er_jnl_bio_html les remet en paragraphes). Une présentation
 * toute en italique (l'usage de Wix) repasse en romain, et ce qui y était en romain (un titre) passe en italique.
 *
 * @param string[] $html Les blocs, en HTML.
 */
function er_jnl_bio_texte( $html ) {
	$paragraphes = array();
	foreach ( $html as $h ) {
		foreach ( preg_split( '#</p>#i', (string) $h ) as $p ) {
			$t = er_jnl_bio_paragraphe( $p );
			if ( '' !== $t ) {
				$paragraphes[] = $t;
			}
		}
	}
	return implode( "\n\n", $paragraphes );
}

/**
 * Un paragraphe en texte (er_jnl_bio_texte).
 *
 * @param string $h Le paragraphe, en HTML.
 */
function er_jnl_bio_paragraphe( $h ) {
	// strip_tags et non wp_strip_all_tags, qui rogne les espaces : entre deux morceaux, elles comptent.
	$nu   = fn( $x ) => html_entity_decode( strip_tags( preg_replace( '#<br\s*/?>#i', "\n", (string) $x ) ), ENT_QUOTES, 'UTF-8' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
	$tout = trim( preg_replace( '/\s+/u', ' ', $nu( $h ) ) );
	if ( '' === $tout ) {
		return '';
	}
	$morceaux = preg_split( '#(<(?:em|i)\b[^>]*>.*?</(?:em|i)>)#su', (string) $h, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
	$italique = 0;
	$premier  = null;
	foreach ( $morceaux as $m ) {
		$penche = (bool) preg_match( '#^<(em|i)\b#i', $m );
		if ( null === $premier && preg_match( '/\p{L}/u', $nu( $m ) ) ) {
			$premier = $penche;
		}
		if ( $penche ) {
			$italique += mb_strlen( trim( $nu( $m ) ) );
		}
	}
	// Toute en italique : elle commence en italique, et l'italique en fait plus de la moitié.
	$inverser = $premier && $italique > 0.5 * mb_strlen( $tout );
	$t        = '';
	foreach ( $morceaux as $m ) {
		$texte  = $nu( $m );
		$penche = (bool) preg_match( '#^<(em|i)\b#i', $m );
		if ( $penche !== $inverser && preg_match( '/\p{L}{2,}/u', $texte ) ) {
			// En italique : ce qu'il faut distinguer, ses espaces gardées autour.
			preg_match( '/^(\s*)(.*?)(\s*)$/su', $texte, $e );
			$t .= $e[1] . '*' . $e[2] . '*' . $e[3];
		} else {
			$t .= $texte;
		}
	}
	return trim( preg_replace( array( '/[ \t]+/u', '/ *\n */u', '/\*\s*\*/u', '/\s+([,.;:])/u' ), array( ' ', "\n", '', '$1' ), $t ) );
}

/**
 * Le texte sans les blocs de la présentation, ni le filet qui la précédait s'il ne sépare plus rien.
 *
 * @param array $blocs Les blocs (er_jnl_blocs).
 * @param int[] $rangs Ceux de la présentation.
 * @return array Les blocs bruts qui restent (pour serialize_blocks).
 */
function er_jnl_sans_bio( $blocs, $rangs ) {
	$restent = array();
	foreach ( $blocs as $i => $b ) {
		if ( ! in_array( $i, $rangs, true ) ) {
			$restent[ $i ] = $b;
		}
	}
	// Le filet juste avant, quand plus rien ne le suit.
	$avant = min( $rangs ) - 1;
	if ( isset( $restent[ $avant ] ) && 'core/separator' === $restent[ $avant ]['nom'] && max( array_keys( $restent ) ) === $avant ) {
		unset( $restent[ $avant ] );
	}
	return array_values( wp_list_pluck( $restent, 'bloc' ) );
}

/**
 * L'auteur d'un article : son nom (la signature), sa fiche de personne, sa présentation (er_bio).
 *
 * @param int $id L'article.
 * @return array nom, personne (WP_Term|null), bio.
 */
function er_jnl_auteur( $id ) {
	$nom = trim( (string) get_post_meta( $id, 'er_signature', true ) );
	return array(
		'nom'      => $nom,
		'personne' => '' !== $nom && function_exists( 'er_personne_trouver' ) ? er_personne_trouver( $nom ) : null,
		'bio'      => trim( (string) get_post_meta( $id, 'er_bio', true ) ),
	);
}

/**
 * Un texte surtout en cyrillique ?
 *
 * @param string $t Le texte.
 */
function er_jnl_cyrillique( $t ) {
	$lettres = preg_match_all( '/\p{L}/u', (string) $t );
	return $lettres > 0 && preg_match_all( '/\p{Cyrillic}/u', (string) $t ) > $lettres / 2;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * L'auteur de chaque article en données : wp er journal auteurs [appliquer].
	 *
	 * @param array $args « appliquer », ou rien pour seulement montrer.
	 */
	WP_CLI::add_command(
		'er journal auteurs',
		function ( $args ) {
			$appliquer = isset( $args[0] ) && 'appliquer' === $args[0];
			$articles  = get_posts(
				array(
					'post_type'   => 'post',
					'post_status' => array( 'publish', 'future', 'draft', 'pending' ),
					'numberposts' => -1,
					'orderby'     => 'date',
					'order'       => 'DESC',
					'lang'        => '',
				)
			);
			$comptes   = array(
				'sans signature' => 0,
				'fiche créée'    => 0,
				'rattachée'      => 0,
				'présentation'   => 0,
				'fiche complétée' => 0,
			);
			$presentees = array();
			if ( $appliquer ) {
				kses_remove_filters(); // Le texte garde ses blocs tels quels (pas de filtre : la ligne de commande n'a pas d'utilisateur).
			}
			foreach ( $articles as $p ) {
				$titre = html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' );
				$nom   = trim( (string) get_post_meta( $p->ID, 'er_signature', true ) );
				if ( '' === $nom ) {
					++$comptes['sans signature'];
					WP_CLI::log( '  — ' . $titre . ' : pas de signature' );
					continue;
				}
				$lignes = array();
				list( $personne, $etat ) = function_exists( 'er_intervenant_chercher' ) ? er_intervenant_chercher( $nom ) : array( er_personne_trouver( $nom ), 'trouvee' );
				if ( 'ambigu' === $etat ) {
					$lignes[] = 'plusieurs personnes s’appellent ainsi : à voir';
				} elseif ( ! $personne ) {
					$lignes[] = 'fiche de personne créée';
					++$comptes['fiche créée'];
					$personne = $appliquer && function_exists( 'er_intervenant_creer_personne' ) ? er_intervenant_creer_personne( $nom ) : null;
				}
				if ( $personne || ( ! $appliquer && 'aucune' === $etat ) ) {
					$deja = $personne ? has_term( (int) $personne->term_id, 'auteur', $p->ID ) : false;
					if ( ! $deja ) {
						$lignes[] = 'rattachée à l’article';
						++$comptes['rattachée'];
						if ( $appliquer && $personne ) {
							wp_set_object_terms( $p->ID, array( (int) $personne->term_id ), 'auteur', true );
						}
					}
				}
				// La présentation, du texte au champ « L'auteur ».
				$bio = trim( (string) get_post_meta( $p->ID, 'er_bio', true ) );
				if ( '' === $bio ) {
					$blocs = er_jnl_blocs( $p->post_content );
					$rangs = er_jnl_bio_rangs( $blocs, $nom );
					if ( $rangs ) {
						$bio = er_jnl_bio_texte( array_map( fn( $i ) => (string) $blocs[ $i ]['html'], $rangs ) );
						$lignes[] = 'présentation : « ' . mb_substr( str_replace( "\n", ' ', $bio ), 0, 110 ) . '… »';
						++$comptes['présentation'];
						if ( $appliquer ) {
							er_prov_ouvrir( 'journal', (string) $p->ID, 'sure' );
							update_post_meta( $p->ID, 'er_bio', wp_slash( $bio ) );
							er_prov_fermer();
							wp_update_post(
								array(
									'ID'           => $p->ID,
									'post_content' => wp_slash( serialize_blocks( er_jnl_sans_bio( $blocs, $rangs ) ) ),
								)
							);
						}
					}
				}
				// La fiche de la personne : sa présentation, si elle n'en a pas (la plus récente ; pas une en russe).
				if ( '' !== $bio && $personne && ! isset( $presentees[ $personne->term_id ] ) && '' === trim( (string) $personne->description ) && ! er_jnl_cyrillique( $bio ) ) {
					$presentees[ $personne->term_id ] = true;
					$lignes[]                         = 'sa fiche reçoit cette présentation';
					++$comptes['fiche complétée'];
					if ( $appliquer ) {
						er_prov_ouvrir( 'journal', (string) $p->ID, 'sure' );
						wp_update_term( $personne->term_id, 'auteur', array( 'description' => str_replace( '*', '', $bio ) ) );
						er_prov_fermer();
					}
				}
				if ( $lignes ) {
					WP_CLI::log( '  ' . $titre . ' (' . $nom . ') : ' . implode( ' ; ', $lignes ) );
				}
			}
			if ( $appliquer ) {
				kses_init_filters();
			}
			WP_CLI::log( '' );
			foreach ( $comptes as $quoi => $n ) {
				WP_CLI::log( sprintf( '%3d  %s', $n, $quoi ) );
			}
			WP_CLI::success( $appliquer ? 'Les auteurs des articles sont des données.' : 'Rien n’a changé ; avec « appliquer », c’est fait.' );
		}
	);
}
