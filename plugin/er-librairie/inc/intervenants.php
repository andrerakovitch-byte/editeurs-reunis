<?php
/**
 * Les intervenants des rencontres sont des personnes (23 déc. 2026).
 *
 * Il y avait deux registres : les personnes (les auteurs, les traducteurs…) et, à part, les intervenants des
 * rencontres ; 89 intervenants n'avaient pas de fiche de personne, et leurs rencontres ne menaient nulle part.
 * Désormais, intervenir dans une rencontre est un rôle de la personne, comme traduire un livre : le terme
 * er_intervenant est le miroir de la personne (le même identifiant), qui garde seulement le nom affiché sur la
 * rencontre quand il diffère (« Wladimir Yagello » pour Vladimir Iagello). Il n'a plus d'écran à lui : on renomme la
 * personne, et son intervenant la suit (personnes.php).
 *
 * D'où que vienne un intervenant (le formulaire « Annoncer une rencontre », l'éditeur complet, un import), il est
 * rattaché à sa personne, retrouvée sous toutes ses graphies (er_personne_trouver), sinon créée. Un nom qui désigne
 * plusieurs personnes n'est rattaché à aucune : le formulaire demande de choisir.
 *
 * - wp er intervenants fondre [appliquer] : rattache les intervenants d'avant, crée les fiches qui manquent ; sans
 *   « appliquer », dit seulement ce qui serait fait.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les noms d'intervenants mal écrits, relevés à la main : le nom, puis la personne. Ils ne deviennent pas des
 * graphies de la personne (la recherche ne doit pas apprendre la faute).
 *
 * @return array<string,string>
 */
function er_intervenants_corrections() {
	return array(
		'Anne Cauldefy-Faucard' => 'Anne Coldefy-Faucard',
	);
}

/**
 * Ce qu'il faut faire d'un intervenant.
 *
 * @param array $cas Ce qu'on sait : personne_meme_slug (bool), corrige (bool), trouvee (bool), ambigu (bool),
 *                   miroir (bool : la personne trouvée a déjà son intervenant, un autre terme que celui-ci).
 * @return string « deja » (rien à faire), « relier » (l'intervenant prend l'identifiant de sa personne), « reunir »
 *                (ses rencontres passent à l'intervenant de sa personne), « creer » (sa fiche de personne est créée),
 *                « ambigu » (plusieurs personnes : rien).
 */
function er_intervenant_decision( $cas ) {
	if ( ! empty( $cas['personne_meme_slug'] ) && empty( $cas['corrige'] ) ) {
		return 'deja';
	}
	if ( ! empty( $cas['ambigu'] ) ) {
		return 'ambigu';
	}
	if ( empty( $cas['trouvee'] ) ) {
		return 'creer';
	}
	return empty( $cas['miroir'] ) ? 'relier' : 'reunir';
}

/**
 * Remplace un nom dans une liste de noms séparés par des virgules (le champ « Animation » d'une rencontre).
 *
 * @param string $texte   La liste.
 * @param string $ancien  Le nom remplacé.
 * @param string $nouveau Le nom qui le remplace.
 */
function er_intervenants_renommer_dans( $texte, $ancien, $nouveau ) {
	$noms = array_map( 'trim', explode( ',', (string) $texte ) );
	foreach ( $noms as $i => $nom ) {
		if ( er_cle_recherche( $nom ) === er_cle_recherche( $ancien ) ) {
			$noms[ $i ] = $nouveau;
		}
	}
	return implode( ', ', array_filter( $noms, 'strlen' ) );
}

/**
 * La personne d'un nom : retrouvée sous toutes ses graphies (er_personne_trouver), après correction d'une faute
 * relevée ; ou plusieurs personnes possibles ; ou aucune.
 *
 * @param string $nom Le nom.
 * @return array [ WP_Term|null, « trouvee » | « ambigu » | « aucune » ]
 */
function er_intervenant_chercher( $nom ) {
	$nom = trim( html_entity_decode( (string) $nom, ENT_QUOTES, 'UTF-8' ) );
	$nom = er_intervenants_corrections()[ $nom ] ?? $nom;
	$p   = er_personne_trouver( $nom );
	if ( $p ) {
		return array( $p, 'trouvee' );
	}
	$cles = function_exists( 'er_personnes_cles' ) ? er_personnes_cles() : array();
	$cle  = er_cle_recherche( $nom );
	return array( null, isset( $cles[ $cle ] ) && count( $cles[ $cle ] ) > 1 ? 'ambigu' : 'aucune' );
}

/**
 * Donne la langue par défaut à un terme nouveau d'un classement que Polylang traduit (sans langue, il disparaîtrait des
 * listes filtrées par langue).
 *
 * @param int    $id        Le terme.
 * @param string $taxonomie Son classement.
 */
function er_intervenants_langue( $id, $taxonomie ) {
	if ( function_exists( 'pll_set_term_language' ) && function_exists( 'pll_default_language' ) && function_exists( 'pll_is_translated_taxonomy' )
		&& function_exists( 'pll_get_term_language' ) && pll_is_translated_taxonomy( $taxonomie ) && ! pll_get_term_language( $id ) ) {
		pll_set_term_language( $id, pll_default_language() );
	}
}

/**
 * Crée la fiche de personne d'un intervenant.
 *
 * @param string $nom  Son nom.
 * @param string $slug L'identifiant à lui donner (celui de l'intervenant, pour que ses adresses ne changent pas).
 * @return WP_Term|null
 */
function er_intervenant_creer_personne( $nom, $slug = '' ) {
	$args = '' !== $slug && ! get_term_by( 'slug', $slug, 'auteur' ) ? array( 'slug' => $slug ) : array();
	$cree = wp_insert_term( $nom, 'auteur', $args );
	if ( is_wp_error( $cree ) ) {
		$existe = $cree->get_error_data( 'term_exists' );
		$t      = $existe ? get_term( (int) $existe, 'auteur' ) : null;
		return $t instanceof WP_Term ? $t : null;
	}
	er_intervenants_langue( (int) $cree['term_id'], 'auteur' );
	if ( function_exists( 'er_personnes_cles_perimer' ) ) {
		er_personnes_cles_perimer();
	}
	$t = get_term( (int) $cree['term_id'], 'auteur' );
	return $t instanceof WP_Term ? $t : null;
}

/**
 * L'intervenant d'une personne (son miroir : le même identifiant), toutes langues confondues, ou null.
 *
 * @param WP_Term $personne La personne.
 * @return WP_Term|null
 */
function er_intervenant_de( $personne ) {
	$termes = get_terms(
		array(
			'taxonomy'   => 'er_intervenant',
			'slug'       => $personne->slug,
			'hide_empty' => false,
			'number'     => 1,
			'lang'       => '',
		)
	);
	foreach ( is_wp_error( $termes ) ? array() : (array) $termes as $t ) {
		if ( $t instanceof WP_Term && $t->slug === $personne->slug ) {
			return $t;
		}
	}
	return null;
}

/**
 * L'intervenant d'une personne, créé sous son nom s'il n'existe pas.
 *
 * @param WP_Term $personne La personne.
 * @return WP_Term|null
 */
function er_intervenant_pour( $personne ) {
	$m = er_intervenant_de( $personne );
	if ( $m ) {
		return $m;
	}
	$m = er_personnes_miroir( $personne, 'er_intervenant' );
	if ( $m ) {
		er_intervenants_langue( (int) $m->term_id, 'er_intervenant' );
	}
	return $m;
}

/**
 * Rattache un intervenant à sa personne (er_intervenant_decision).
 *
 * @param WP_Term $t         L'intervenant.
 * @param bool    $appliquer Le faire, ou seulement le dire.
 * @return array fait (la décision), terme (l'intervenant qui reste), personne (WP_Term|null).
 */
function er_intervenant_rattacher( $t, $appliquer = true ) {
	$nom     = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
	$corrige = er_intervenants_corrections()[ $nom ] ?? '';
	$meme    = get_term_by( 'slug', $t->slug, 'auteur' );
	if ( $meme && '' === $corrige ) {
		return array( 'fait' => 'deja', 'terme' => $t, 'personne' => $meme );
	}
	list( $p, $etat ) = er_intervenant_chercher( $nom );
	$miroir           = $p ? er_intervenant_de( $p ) : null;
	$fait             = er_intervenant_decision(
		array(
			'personne_meme_slug' => (bool) $meme,
			'corrige'            => '' !== $corrige,
			'trouvee'            => 'trouvee' === $etat,
			'ambigu'             => 'ambigu' === $etat,
			'miroir'             => $miroir && (int) $miroir->term_id !== (int) $t->term_id,
		)
	);
	if ( ! $appliquer || 'ambigu' === $fait ) {
		return array( 'fait' => $fait, 'terme' => $t, 'personne' => $p );
	}
	$objets = get_objects_in_term( $t->term_id, 'er_intervenant' );
	$objets = is_wp_error( $objets ) ? array() : array_map( 'intval', $objets );
	if ( 'creer' === $fait ) {
		$p = er_intervenant_creer_personne( '' !== $corrige ? $corrige : $nom, $t->slug );
		if ( $p && $p->slug !== $t->slug ) {
			wp_update_term( $t->term_id, 'er_intervenant', array( 'slug' => $p->slug ) );
		}
	} elseif ( 'reunir' === $fait ) {
		er_personnes_remplacer( $t->term_id, array( $miroir->term_id ), 'er_intervenant' );
		wp_delete_term( $t->term_id, 'er_intervenant' );
		$t = $miroir;
	} elseif ( 'relier' === $fait ) {
		$champs = array( 'slug' => $p->slug );
		if ( '' !== $corrige ) {
			$champs['name'] = $p->name;
		}
		wp_update_term( $t->term_id, 'er_intervenant', $champs );
	}
	// Une faute corrigée l'est aussi dans le champ « Animation » de ses rencontres, qui nomme qui anime.
	if ( '' !== $corrige && $p ) {
		foreach ( $objets as $objet ) {
			$animation = (string) get_post_meta( $objet, 'er_animation', true );
			if ( '' !== $animation ) {
				update_post_meta( $objet, 'er_animation', er_intervenants_renommer_dans( $animation, $nom, $p->name ) );
			}
		}
	}
	$terme = get_term( $t->term_id, 'er_intervenant' );
	return array( 'fait' => $fait, 'terme' => $terme instanceof WP_Term ? $terme : $t, 'personne' => $p );
}

/**
 * Des noms tapés dans le formulaire d'une rencontre, en intervenants : chacun retrouvé parmi les personnes, sinon une
 * fiche nouvelle ; un nom qui désigne plusieurs personnes est écarté.
 *
 * @param string[] $noms Les noms.
 * @return array ids (les intervenants), nouvelles (les personnes créées), ambigus (les noms écartés).
 */
function er_intervenants_depuis_noms( $noms ) {
	$ids       = array();
	$nouvelles = array();
	$ambigus   = array();
	foreach ( $noms as $nom ) {
		list( $p, $etat ) = er_intervenant_chercher( $nom );
		if ( 'ambigu' === $etat ) {
			$ambigus[] = $nom;
			continue;
		}
		if ( ! $p ) {
			$p = er_intervenant_creer_personne( $nom );
			if ( $p ) {
				$nouvelles[] = $p;
			}
		}
		$m = $p ? er_intervenant_pour( $p ) : null;
		if ( $m ) {
			$ids[] = (int) $m->term_id;
		}
	}
	return array(
		'ids'       => array_values( array_unique( $ids ) ),
		'nouvelles' => $nouvelles,
		'ambigus'   => $ambigus,
	);
}

/**
 * Les noms à proposer dans le champ « Intervenants » : ceux qui sont déjà intervenus, les plus présents d'abord, puis
 * toutes les autres personnes, par ordre alphabétique ; une personne n'y figure qu'une fois.
 *
 * @param array<string,array> $intervenants Identifiant → [nom affiché, nombre de rencontres].
 * @param array<string,string> $personnes   Identifiant → nom.
 * @return string[]
 */
function er_intervenants_proposes( $intervenants, $personnes ) {
	uasort( $intervenants, fn( $a, $b ) => $b[1] <=> $a[1] );
	$noms = array();
	foreach ( $intervenants as $slug => list( $nom ) ) {
		$noms[ $slug ] = $nom;
	}
	$autres = array_diff_key( $personnes, $noms );
	uasort( $autres, fn( $a, $b ) => strcmp( er_cle_recherche( $a ), er_cle_recherche( $b ) ) );
	return array_values( array_unique( array_merge( array_values( $noms ), array_values( $autres ) ) ) );
}

// Un intervenant posé d'ailleurs (l'éditeur complet, un import, une traduction) est rattaché aussitôt à sa personne.
add_action(
	'set_object_terms',
	function ( $objet, $termes, $tt_ids, $taxonomie ) {
		static $en_cours = false;
		if ( 'er_intervenant' !== $taxonomie || $en_cours || ! $tt_ids ) {
			return;
		}
		$en_cours = true;
		foreach ( $tt_ids as $tt ) {
			$t = get_term_by( 'term_taxonomy_id', (int) $tt, 'er_intervenant' );
			if ( $t instanceof WP_Term ) {
				er_intervenant_rattacher( $t );
			}
		}
		$en_cours = false;
	},
	20,
	4
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Rattache chaque intervenant à sa personne, crée les fiches qui manquent : wp er intervenants fondre [appliquer].
	 *
	 * @param array $args « appliquer », ou rien pour seulement montrer.
	 */
	WP_CLI::add_command(
		'er intervenants fondre',
		function ( $args ) {
			$appliquer = isset( $args[0] ) && 'appliquer' === $args[0];
			$termes    = get_terms(
				array(
					'taxonomy'   => 'er_intervenant',
					'hide_empty' => false,
					'lang'       => '',
				)
			);
			$compte    = array();
			$lignes    = array();
			$libelles  = array(
				'deja'   => 'déjà reliés à leur fiche',
				'relier' => 'reliés à leur fiche (un autre identifiant)',
				'reunir' => 'réunis à l’intervenant de leur fiche',
				'creer'  => $appliquer ? 'ont reçu leur fiche de personne' : 'recevront leur fiche de personne',
				'ambigu' => 'désignent plusieurs personnes : à voir à la main',
			);
			foreach ( is_wp_error( $termes ) ? array() : $termes as $t ) {
				$r = er_intervenant_rattacher( $t, $appliquer );
				$compte[ $r['fait'] ] = ( $compte[ $r['fait'] ] ?? 0 ) + 1;
				if ( 'deja' !== $r['fait'] ) {
					$lignes[ $r['fait'] ][] = sprintf(
						'    %s (%d %s)%s',
						html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
						(int) $t->count,
						1 < (int) $t->count ? 'rencontres' : 'rencontre',
						$r['personne'] && 'creer' !== $r['fait'] ? ' → ' . html_entity_decode( $r['personne']->name, ENT_QUOTES, 'UTF-8' ) : ''
					);
				}
			}
			foreach ( $libelles as $fait => $libelle ) {
				WP_CLI::log( sprintf( '%d %s', $compte[ $fait ] ?? 0, $libelle ) );
				foreach ( $lignes[ $fait ] ?? array() as $l ) {
					WP_CLI::log( $l );
				}
			}
			if ( $appliquer ) {
				er_personnes_cles_perimer();
				wp_cache_delete( 'er_personnes_livres', 'er' );
			}
			WP_CLI::success( $appliquer ? 'Les intervenants sont des personnes.' : 'Rien n’a changé ; avec « appliquer », c’est fait.' );
		}
	);
}
