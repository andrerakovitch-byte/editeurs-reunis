<?php
/**
 * La relecture des fautes, dans l'éditeur (20 déc. 2026) : l'orthographe, la grammaire, la typographie et le style.
 * Le français est relu par Grammalecte, dans le navigateur (assets/grammalecte, un worker : le texte ne sort pas de
 * l'ordinateur) ; le russe et l'anglais, ou le français si Grammalecte ne se charge pas, par LanguageTool. Un
 * panneau « Relecture » dans l'éditeur de blocs liste
 * les fautes, les souligne dans le texte, propose de les corriger ; on peut les ignorer, ou ajouter un mot au
 * dictionnaire de la maison (les noms propres, les translittérations), partagé par tous.
 *
 * Le texte part chez LanguageTool par ce serveur (la clé, s'il y en a une, n'est jamais dans le navigateur). Sans
 * clé, l'API gratuite : 20 000 caractères par demande, 75 000 par minute. Avec ER_LANGUAGETOOL_UTILISATEUR et
 * ER_LANGUAGETOOL_CLE (wp-config.php, ou l'environnement), l'API Premium.
 *
 * La suite prévue : BerdIAev pour le style, à la demande.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_REL_MAX = 20000;

/**
 * Les types d'article relus : ceux qu'on écrit dans l'éditeur de blocs (filtre er_relecture_types).
 *
 * @return string[]
 */
function er_rel_types() {
	return (array) apply_filters( 'er_relecture_types', array( 'post', 'page', 'er_evenement', 'er_exposition', 'er_media' ) );
}

/**
 * La langue d'un article pour LanguageTool, d'après Polylang (« fr », « ru », « en ») ; « auto » sinon.
 *
 * @param string $code Le code de Polylang.
 * @return string
 */
function er_rel_langue_lt( $code ) {
	$codes = array(
		'fr' => 'fr',
		'ru' => 'ru-RU',
		'en' => 'en-GB',
	);
	return $codes[ strtolower( substr( (string) $code, 0, 2 ) ) ] ?? 'auto';
}

/**
 * Le genre d'une faute, d'après la règle de LanguageTool : orthographe, grammaire, typographie ou style.
 *
 * @param array $regle La règle (rule) : issueType, category.id.
 * @return string
 */
function er_rel_genre( $regle ) {
	$type      = strtolower( (string) ( $regle['issueType'] ?? '' ) );
	$categorie = strtoupper( (string) ( $regle['category']['id'] ?? '' ) );
	if ( 'misspelling' === $type || 'TYPOS' === $categorie ) {
		return 'orthographe';
	}
	if ( in_array( $type, array( 'typographical', 'whitespace' ), true ) || in_array( $categorie, array( 'TYPOGRAPHY', 'PUNCTUATION', 'CASING' ), true ) ) {
		return 'typographie';
	}
	if ( in_array( $type, array( 'style', 'register', 'locale-violation' ), true ) || in_array( $categorie, array( 'STYLE', 'REDUNDANCY', 'REPETITIONS_STYLE', 'PLAIN_ENGLISH' ), true ) ) {
		return 'style';
	}
	return 'grammaire';
}

/**
 * Les fautes, réduites à ce que le panneau montre : où (début et longueur, comptés comme en JavaScript), le message,
 * cinq propositions au plus, le genre, la règle.
 *
 * @param array $reponse La réponse de LanguageTool, décodée.
 * @return array[]
 */
function er_rel_fautes( $reponse ) {
	$fautes = array();
	foreach ( (array) ( $reponse['matches'] ?? array() ) as $m ) {
		if ( ! isset( $m['offset'], $m['length'] ) || (int) $m['length'] < 1 ) {
			continue;
		}
		$propositions = array();
		foreach ( (array) ( $m['replacements'] ?? array() ) as $r ) {
			if ( isset( $r['value'] ) && '' !== (string) $r['value'] && count( $propositions ) < 5 ) {
				$propositions[] = (string) $r['value'];
			}
		}
		$fautes[] = array(
			'debut'        => (int) $m['offset'],
			'longueur'     => (int) $m['length'],
			'message'      => wp_strip_all_tags( (string) ( $m['message'] ?? '' ) ),
			'court'        => wp_strip_all_tags( (string) ( $m['shortMessage'] ?? '' ) ),
			'propositions' => $propositions,
			'genre'        => er_rel_genre( (array) ( $m['rule'] ?? array() ) ),
			'regle'        => sanitize_text_field( (string) ( $m['rule']['id'] ?? '' ) ),
		);
	}
	return $fautes;
}

/**
 * Un mot pour le dictionnaire de la maison : sans balise ni espace en trop, 80 caractères au plus ; '' s'il n'en
 * reste rien.
 *
 * @param string $mot Le mot.
 * @return string
 */
function er_rel_mot( $mot ) {
	$mot = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $mot ) ) );
	return mb_strlen( $mot ) > 80 ? '' : $mot;
}

/**
 * Le dictionnaire de la maison : les mots que la relecture ne souligne plus, pour tout le monde.
 *
 * @return string[]
 */
function er_rel_dictionnaire() {
	return array_values( array_filter( array_map( 'strval', (array) get_option( 'er_dictionnaire', array() ) ) ) );
}

/**
 * La demande à LanguageTool : l'API Premium avec une clé, l'API gratuite sinon.
 *
 * @param string $texte  Le texte.
 * @param string $langue La langue (fr, ru-RU, en-GB, auto).
 * @return array|WP_Error Les fautes, ou l'erreur.
 */
function er_rel_demander( $texte, $langue ) {
	$utilisateur = defined( 'ER_LANGUAGETOOL_UTILISATEUR' ) ? (string) ER_LANGUAGETOOL_UTILISATEUR : (string) getenv( 'ER_LANGUAGETOOL_UTILISATEUR' );
	$cle         = defined( 'ER_LANGUAGETOOL_CLE' ) ? (string) ER_LANGUAGETOOL_CLE : (string) getenv( 'ER_LANGUAGETOOL_CLE' );
	$corps       = array(
		'text'     => $texte,
		'language' => $langue,
	);
	if ( 'auto' === $langue ) {
		$corps['preferredVariants'] = 'en-GB';
	}
	$adresse = 'https://api.languagetool.org/v2/check';
	if ( '' !== $utilisateur && '' !== $cle ) {
		$adresse           = 'https://api.languagetoolplus.com/v2/check';
		$corps['username'] = $utilisateur;
		$corps['apiKey']   = $cle;
	}
	$reponse = wp_remote_post(
		$adresse,
		array(
			'timeout' => 20,
			'body'    => $corps,
		)
	);
	if ( is_wp_error( $reponse ) ) {
		return new WP_Error( 'er_relecture', __( 'La relecture ne répond pas. Réessaie dans un instant.', 'er-librairie' ), array( 'status' => 502 ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $reponse );
	if ( 429 === $code ) {
		return new WP_Error( 'er_relecture', __( 'Trop de relectures en une minute : réessaie dans un instant.', 'er-librairie' ), array( 'status' => 429 ) );
	}
	$donnees = json_decode( (string) wp_remote_retrieve_body( $reponse ), true );
	if ( 200 !== $code || ! is_array( $donnees ) ) {
		return new WP_Error( 'er_relecture', __( 'La relecture n’a pas pu se faire.', 'er-librairie' ), array( 'status' => 502 ) );
	}
	return er_rel_fautes( $donnees );
}

add_action(
	'rest_api_init',
	function () {
		$peut = function () {
			return current_user_can( 'edit_posts' );
		};
		register_rest_route(
			'er/v1',
			'/relecture',
			array(
				'methods'             => 'POST',
				'permission_callback' => $peut,
				'args'                => array(
					'texte'  => array(
						'type'     => 'string',
						'required' => true,
					),
					'langue' => array(
						'type'    => 'string',
						'default' => 'auto',
						'enum'    => array( 'fr', 'ru-RU', 'en-GB', 'auto' ),
					),
				),
				'callback'            => function ( WP_REST_Request $demande ) {
					$texte = (string) $demande['texte'];
					if ( '' === trim( $texte ) ) {
						return array( 'fautes' => array() );
					}
					if ( mb_strlen( $texte ) > ER_REL_MAX ) {
						return new WP_Error( 'er_relecture', __( 'Ce morceau de texte est trop long pour une seule relecture.', 'er-librairie' ), array( 'status' => 413 ) );
					}
					$fautes = er_rel_demander( $texte, (string) $demande['langue'] );
					return is_wp_error( $fautes ) ? $fautes : array( 'fautes' => $fautes );
				},
			)
		);
		register_rest_route(
			'er/v1',
			'/relecture/dictionnaire',
			array(
				'methods'             => 'POST',
				'permission_callback' => $peut,
				'args'                => array(
					'mot' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
				'callback'            => function ( WP_REST_Request $demande ) {
					$mot = er_rel_mot( (string) $demande['mot'] );
					if ( '' === $mot ) {
						return new WP_Error( 'er_relecture', __( 'Ce mot ne peut pas aller au dictionnaire.', 'er-librairie' ), array( 'status' => 400 ) );
					}
					$mots = er_rel_dictionnaire();
					if ( ! in_array( $mot, $mots, true ) ) {
						$mots[] = $mot;
						update_option( 'er_dictionnaire', $mots, false );
					}
					return array( 'dictionnaire' => $mots );
				},
			)
		);
	}
);

// Dans l'éditeur : le panneau « Relecture ».
add_action(
	'enqueue_block_editor_assets',
	function () {
		$ecran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $ecran || ! in_array( (string) $ecran->post_type, er_rel_types(), true ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$base = dirname( __DIR__, 2 ) . '/er-librairie.php';
		wp_enqueue_style( 'er-relecture', plugins_url( 'assets/css/relecture.css', $base ), array(), er_bo_version( 'assets/css/relecture.css' ) );
		wp_enqueue_script(
			'er-relecture',
			plugins_url( 'assets/js/relecture.js', $base ),
			array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-block-editor', 'wp-rich-text', 'wp-annotations', 'wp-api-fetch' ),
			er_bo_version( 'assets/js/relecture.js' ),
			true
		);
		$article = get_post();
		$langue  = $article && function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $article->ID ) : '';
		// Un article qu'on crée en russe : Polylang le dit dans l'adresse (new_lang).
		if ( '' === $langue && isset( $_GET['new_lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- on lit la langue de l'adresse, sans rien changer.
			$langue = sanitize_key( wp_unslash( $_GET['new_lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		wp_localize_script(
			'er-relecture',
			'erRelecture',
			array(
				'langue'       => er_rel_langue_lt( $langue ),
				'max'          => 18000,
				// L'éditeur d'un article du journal : les fautes y sont dans la marge (journal-editeur.js).
				'journal'      => function_exists( 'er_jnl_dans_editeur' ) && er_jnl_dans_editeur(),
				// Grammalecte : ses fichiers, et le worker qui les charge (pour le français seulement).
				'grammalecte'  => plugins_url( 'assets/grammalecte/', $base ),
				'travail'      => add_query_arg( 'ver', er_bo_version( 'assets/js/grammalecte-travail.js' ), plugins_url( 'assets/js/grammalecte-travail.js', $base ) ),
				'dictionnaire' => er_rel_dictionnaire(),
				'mots'         => array(
					'titre'        => __( 'Relecture', 'er-librairie' ),
					'relire'       => __( 'Relire les fautes', 'er-librairie' ),
					'enCours'      => __( 'Relecture…', 'er-librairie' ),
					'aucune'       => __( 'Aucune faute trouvée.', 'er-librairie' ),
					/* translators: %s : l'heure. */
					'relu'         => __( 'Relu à %s', 'er-librairie' ),
					'ignorer'      => __( 'Ignorer', 'er-librairie' ),
					'dictionnaire' => __( 'Ajouter au dictionnaire', 'er-librairie' ),
					'voir'         => __( 'Voir dans le texte', 'er-librairie' ),
					'modifie'      => __( 'Le texte a changé : relu de nouveau dans un instant.', 'er-librairie' ),
					'source'       => __( 'Le texte est relu par LanguageTool, sur ses serveurs en Allemagne. Le dictionnaire de la maison est partagé par tous.', 'er-librairie' ),
					'sourceLocal'  => __( 'Le texte est relu par Grammalecte, dans ton navigateur : il ne sort pas de l’ordinateur. Le dictionnaire de la maison est partagé par tous.', 'er-librairie' ),
					'inconnu'      => __( 'Mot absent du dictionnaire.', 'er-librairie' ),
					'fautes'       => __( 'fautes', 'er-librairie' ),
					'orthographe'  => __( 'orthographe', 'er-librairie' ),
					'grammaire'    => __( 'grammaire', 'er-librairie' ),
					'typographie'  => __( 'typographie', 'er-librairie' ),
					'style'        => __( 'style', 'er-librairie' ),
				),
			)
		);
	}
);

// Les soulignés, dans le texte : l'éditeur est dans un cadre (iframe), où ces règles doivent entrer aussi.
add_action(
	'enqueue_block_assets',
	function () {
		if ( ! is_admin() ) {
			return;
		}
		wp_register_style( 'er-relecture-marques', false, array(), '1' );
		wp_enqueue_style( 'er-relecture-marques' );
		$couleurs = array(
			'orthographe' => '#C0392B',
			'grammaire'   => '#B07A1E',
			'typographie' => '#3F6E98',
			'style'       => '#6E5B9E',
		);
		$css = '';
		foreach ( $couleurs as $genre => $couleur ) {
			$css .= 'mark.annotation-text-er-relecture-' . $genre . '{background:none;color:inherit;text-decoration:underline wavy ' . $couleur . ';text-decoration-thickness:1.5px;text-underline-offset:3px;text-decoration-skip-ink:none}';
		}
		wp_add_inline_style( 'er-relecture-marques', $css );
	}
);
