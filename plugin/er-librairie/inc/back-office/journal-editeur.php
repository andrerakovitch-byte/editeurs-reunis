<?php
/**
 * Le journal, dans l'éditeur d'un article (20 déc. 2026 ; Figma, pages « Le journal — la rédaction » et « La page
 * d'écriture — propositions ») :
 *
 * - la page qu'on écrit comme sur le site (proposition E) : le titre et le texte en Garamond, le texte justifié et
 *   coupé ;
 * - « Fiche » : l'article (le genre, les sujets, la signature, le jour prévu), la une (l'image et son crédit), les
 *   livres et les personnes dont il parle, les langues (assets/js/journal-editeur.js) ;
 * - « Marge », à droite du texte (journal-marge.php) : Relecture, Notes, Langues, Diffusion, Publication. On publie
 *   depuis la marge « Publication » ; « Programmer… » dans la liste l'ouvre tout de suite (?er-publier=1).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Un livre comme la fiche le montre : sa référence (celle qu'on garde dans er_livres), son titre, ses auteurs.
 *
 * @param int    $id  Le livre.
 * @param string $ref La référence sous laquelle l'article le cite (sinon sa référence, ou son numéro).
 * @return array|null
 */
function er_jnl_livre( $id, $ref = '' ) {
	$p = get_post( $id );
	if ( ! $p || 'product' !== $p->post_type ) {
		return null;
	}
	$sku     = (string) get_post_meta( $id, '_sku', true );
	$auteurs = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
	return array(
		'ref'     => '' !== $ref ? $ref : ( '' !== $sku ? $sku : (string) $id ),
		'id'      => (int) $id,
		'titre'   => html_entity_decode( (string) $p->post_title, ENT_QUOTES, 'UTF-8' ),
		'auteurs' => is_wp_error( $auteurs ) ? '' : implode( ', ', $auteurs ),
		'image'   => (string) get_the_post_thumbnail_url( $id, 'thumbnail' ),
	);
}

/**
 * Les livres d'une liste de références (er_livres), dans l'ordre ; une référence qui ne mène à rien reste, sans titre.
 *
 * @param string $refs Les références, séparées par des virgules.
 * @return array[]
 */
function er_jnl_livres_de( $refs ) {
	$livres = array();
	foreach ( array_unique( array_filter( array_map( 'trim', explode( ',', (string) $refs ) ) ) ) as $ref ) {
		$id       = ctype_digit( $ref ) ? (int) $ref : ( function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( $ref ) : 0 );
		$livre    = $id ? er_jnl_livre( $id, $ref ) : null;
		$livres[] = $livre ? $livre : array(
			'ref'     => $ref,
			'id'      => 0,
			'titre'   => $ref,
			'auteurs' => '',
			'image'   => '',
		);
	}
	return $livres;
}

/**
 * Les langues d'un article pour la fiche : celle-ci, les versions qui existent, celles à commencer.
 *
 * @param int $id L'article.
 * @return array[] code, nom, etat (ici, traduit, a_traduire), lien.
 */
function er_jnl_langues_fiche( $id ) {
	if ( ! function_exists( 'pll_languages_list' ) || ! function_exists( 'pll_get_post_translations' ) ) {
		return array();
	}
	$codes  = (array) pll_languages_list();
	$noms   = (array) pll_languages_list( array( 'fields' => 'name' ) );
	$groupe = pll_get_post_translations( $id );
	$ici    = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $id ) : '';
	$ici    = '' !== $ici ? $ici : ( isset( $_GET['new_lang'] ) ? sanitize_key( wp_unslash( $_GET['new_lang'] ) ) : (string) pll_default_language() ); // phpcs:ignore WordPress.Security.NonceVerification -- la langue d'un nouvel article, en lecture.
	$langues = array();
	foreach ( $codes as $i => $code ) {
		$v = null;
		if ( $code === $ici ) {
			$etat = 'ici';
			$lien = '';
		} elseif ( isset( $groupe[ $code ] ) ) {
			$etat = 'traduit';
			$lien = (string) get_edit_post_link( $groupe[ $code ], 'raw' );
			$v    = get_post( $groupe[ $code ] );
		} else {
			$etat = 'a_traduire';
			$lien = er_jnl_lien_traduction( $id, $code );
		}
		$langues[] = array(
			'code'   => $code,
			'nom'    => (string) ( $noms[ $i ] ?? strtoupper( $code ) ),
			'etat'   => $etat,
			'lien'   => $lien,
			// Une version qui existe : son numéro et où elle en est (la marge « Publication » la fait paraître avec).
			'id'     => $v ? (int) $v->ID : 0,
			'statut' => $v ? (string) $v->post_status : '',
		);
	}
	return $langues;
}

/**
 * L'article à la une, s'il en est un autre que celui-ci : le dernier épinglé (journal-une.php).
 *
 * @param int $id L'article qu'on écrit.
 * @return string Son titre, ou ''.
 */
function er_jnl_une_actuelle( $id ) {
	$epingles = array_reverse( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ) );
	foreach ( $epingles as $e ) {
		if ( $e !== (int) $id && 'publish' === get_post_status( $e ) ) {
			return html_entity_decode( get_the_title( $e ), ENT_QUOTES, 'UTF-8' );
		}
	}
	return '';
}

/**
 * Est-ce l'éditeur d'un article du journal ?
 */
function er_jnl_dans_editeur() {
	$ecran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $ecran && 'post' === $ecran->base && 'post' === $ecran->post_type && method_exists( $ecran, 'is_block_editor' ) && $ecran->is_block_editor();
}

add_action(
	'enqueue_block_editor_assets',
	function () {
		if ( ! er_jnl_dans_editeur() ) {
			return;
		}
		global $post;
		$id   = $post ? (int) $post->ID : 0;
		$base = dirname( __DIR__, 2 ) . '/er-librairie.php';
		wp_enqueue_style( 'er-journal-editeur', plugins_url( 'assets/css/journal-editeur.css', $base ), array(), er_bo_version( 'assets/css/journal-editeur.css' ) );
		wp_enqueue_script(
			'er-journal-editeur',
			plugins_url( 'assets/js/journal-editeur.js', $base ),
			array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-api-fetch', 'wp-dom-ready', 'wp-rich-text', 'wp-annotations', 'wp-block-editor' ),
			er_bo_version( 'assets/js/journal-editeur.js' ),
			true
		);
		$livres = $id ? er_jnl_livres_de( (string) get_post_meta( $id, 'er_livres', true ) ) : array();
		wp_localize_script(
			'er-journal-editeur',
			'erFiche',
			array(
				'langues'  => $id ? er_jnl_langues_fiche( $id ) : array(),
				'livres'   => $livres,
				'une'      => er_jnl_une_actuelle( $id ),
				'ia'       => function_exists( 'er_espace_ia' ) && er_espace_ia(),
				'relire'   => $post ? er_jnl_relire_donnees( $post ) : null,
				'marge'    => function_exists( 'er_jnl_marge_donnees' ) ? er_jnl_marge_donnees( $post ) : null,
				'mots'     => array(
					'fiche'        => __( 'Fiche', 'er-librairie' ),
					'article'      => __( 'l’article', 'er-librairie' ),
					'genre'        => __( 'Genre', 'er-librairie' ),
					'aucunGenre'   => __( '—', 'er-librairie' ),
					'signature'    => __( 'Signature', 'er-librairie' ),
					'prevu'        => __( 'Parution prévue', 'er-librairie' ),
					'une'          => __( 'la une', 'er-librairie' ),
					'credit'       => __( 'Crédit de la photo', 'er-librairie' ),
					'sansCredit'   => __( 'Crédit de la photo à renseigner', 'er-librairie' ),
					'liens'        => __( 'livres et personnes', 'er-librairie' ),
					'chercherLivre' => __( 'Ajouter un livre du catalogue', 'er-librairie' ),
					'aucunLivre'   => __( 'Aucun livre trouvé.', 'er-librairie' ),
					'retirer'      => __( 'Retirer', 'er-librairie' ),
					'enAvant'      => __( 'Mettre en avant sur la page du livre', 'er-librairie' ),
					'langues'      => __( 'langues', 'er-librairie' ),
					'ici'          => __( 'cet article', 'er-librairie' ),
					'traduit'      => __( 'ouvrir', 'er-librairie' ),
					'aTraduire'    => __( 'à traduire', 'er-librairie' ),
					'commencer'    => __( 'La commencer', 'er-librairie' ),
					'traduireIA'   => __( 'Traduire avec BerdIAev', 'er-librairie' ),
					/* translators: 1: le titre, 2: le numéro de l'article, 3: la langue (« russe ») */
					'demandeIA'    => __( 'Traduis l’article « %1$s » (n° %2$d) en %3$s.', 'er-librairie' ),
					'manque'       => __( 'avant de publier', 'er-librairie' ),
					'chapo'        => __( 'Le chapô manque.', 'er-librairie' ),
					'titre'        => __( 'Le titre manque.', 'er-librairie' ),
					'sansGenre'    => __( 'Le genre n’est pas choisi.', 'er-librairie' ),
					'sansImage'    => __( 'L’image de une manque.', 'er-librairie' ),
					'creditManque' => __( 'Le crédit de la photo manque.', 'er-librairie' ),
					/* translators: %s: la langue (« russe ») */
					'sansVersion'  => __( 'Pas encore de version %s.', 'er-librairie' ),
					'renseigner'   => __( 'Le renseigner', 'er-librairie' ),
					'annoncer'     => __( 'où l’annoncer', 'er-librairie' ),
					'aLaUne'       => __( 'À la une du journal', 'er-librairie' ),
					/* translators: %s: le titre de l'article à la une */
					'aLaPlace'     => __( 'à la place de « %s »', 'er-librairie' ),
					'lettre'       => __( 'Dans la prochaine lettre', 'er-librairie' ),
					'reseaux'      => __( 'Sur les réseaux', 'er-librairie' ),
					'relire'       => __( 'Relire', 'er-librairie' ),
					/* translators: 1: un prénom, 2: quand */
					'proposePar'   => __( 'Proposé par %1$s, %2$s.', 'er-librairie' ),
					/* translators: 1: un prénom, 2: quand */
					'proposeMot'   => __( 'Proposé par %1$s, %2$s, avec un mot :', 'er-librairie' ),
					/* translators: 1: un prénom, 2: quand */
					'renvoyePar'   => __( 'Renvoyé par %1$s, %2$s.', 'er-librairie' ),
					/* translators: 1: un prénom, 2: quand */
					'renvoyeMot'   => __( 'Renvoyé par %1$s, %2$s, avec un mot :', 'er-librairie' ),
					'relireIA'     => __( 'Relire avec BerdIAev', 'er-librairie' ),
					'relireEncore' => __( 'Relire encore avec BerdIAev', 'er-librairie' ),
					'enRelecture'  => __( 'BerdIAev relit l’article, et vérifie ce qui doit l’être : une minute ou deux.', 'er-librairie' ),
					/* translators: 1: quand, 2: un prénom */
					'reluIA'       => __( 'Relu par BerdIAev %1$s, à la demande de %2$s.', 'er-librairie' ),
					'rienIA'       => __( 'BerdIAev n’a rien relevé.', 'er-librairie' ),
					/* translators: %d: un nombre de remarques */
					'reglees'      => __( '%d réglées', 'er-librairie' ),
					'sources'      => __( 'Voir les sources', 'er-librairie' ),
					'verifie'      => __( 'C’est vérifié', 'er-librairie' ),
					'remplacer'    => __( 'Remplacer', 'er-librairie' ),
					'garder'       => __( 'Garder', 'er-librairie' ),
					'introuvable'  => __( 'Le passage a changé depuis la relecture.', 'er-librairie' ),
					'fautesTitre'  => __( 'Fautes', 'er-librairie' ),
					'toutVoir'     => __( 'Tout voir', 'er-librairie' ),
					'relireFautes' => __( 'Relire les fautes', 'er-librairie' ),
					'aucuneFaute'  => __( 'aucune', 'er-librairie' ),
					'genres'       => array(
						'orthographe' => __( 'orthographe', 'er-librairie' ),
						'grammaire'   => __( 'grammaire', 'er-librairie' ),
						'typographie' => __( 'typographie', 'er-librairie' ),
						'style'       => __( 'style', 'er-librairie' ),
					),
					'renvoyer'     => __( 'Renvoyer avec mes notes', 'er-librairie' ),
					/* translators: %s: un prénom */
					'motPour'      => __( 'Un mot pour %s', 'er-librairie' ),
					'renvoye'      => __( 'L’article est revenu à son auteur.', 'er-librairie' ),
					'motRelecture' => __( 'un mot pour la relecture', 'er-librairie' ),
					'motAide'      => __( 'Ce qu’il faut regarder de près, ce dont tu doutes.', 'er-librairie' ),
					'adjectifs'    => array(
						'fr' => __( 'française', 'er-librairie' ),
						'ru' => __( 'russe', 'er-librairie' ),
						'en' => __( 'anglaise', 'er-librairie' ),
					),
					'enLangue'     => array(
						'fr' => __( 'français', 'er-librairie' ),
						'ru' => __( 'russe', 'er-librairie' ),
						'en' => __( 'anglais', 'er-librairie' ),
					),
				),
			)
		);
	}
);

// La page qu'on écrit, comme sur le site (proposition E) : le titre en Garamond, le texte en Garamond 22, justifié et
// coupé, sur une colonne de 662 pixels ; les intertitres en Garamond.
add_action(
	'enqueue_block_assets',
	function () {
		if ( ! is_admin() || ! er_jnl_dans_editeur() ) {
			return;
		}
		$gar = '"EB Garamond",Garamond,"Times New Roman",serif';
		$css = '.editor-styles-wrapper{font-family:Inter,system-ui,sans-serif;color:#1C1C1C;background:#FEFCF8}'
			. '.editor-styles-wrapper .is-root-container,.editor-styles-wrapper .editor-editor-canvas__post-title-wrapper{--wp--style--global--content-size:662px}'
			. '.editor-styles-wrapper .wp-block-post-title,.editor-styles-wrapper .editor-post-title{font-family:' . $gar . ';font-size:60px;font-weight:400;line-height:1;letter-spacing:-.015em;font-style:normal}'
			. '.editor-styles-wrapper .is-root-container :is(p,li){font-family:' . $gar . ';font-size:22px;font-weight:400;line-height:1.385;letter-spacing:-.01em;font-feature-settings:"liga","onum"}'
			. '.editor-styles-wrapper .is-root-container p{text-align:justify;-webkit-hyphens:auto;hyphens:auto;hyphenate-limit-chars:7 3 3}'
			. '.editor-styles-wrapper :is(h2,h3,h4){font-family:' . $gar . ';font-weight:400;font-style:normal;letter-spacing:-.012em;text-wrap:balance}'
			. '.editor-styles-wrapper h2{font-size:38px;line-height:1.08}.editor-styles-wrapper :is(h3,h4){font-size:30px;line-height:1.1}'
			. '.editor-styles-wrapper :is(em,i,cite){font-family:' . $gar . ';font-style:italic}'
			. '.editor-styles-wrapper blockquote{border-left:1px solid #DBD9D4;padding-left:20px}.editor-styles-wrapper blockquote p{font-style:italic;text-align:start}'
			. '.editor-styles-wrapper :is(strong,b){font-weight:600}'
			// La fiche, à gauche de la page quand elle a la place (journal-editeur.js, « Colonne ») : le texte se décale.
			. '@media (min-width:960px){.editor-styles-wrapper{padding-left:250px!important}}'
			// Le genre au-dessus du titre, le chapô et la photo de une dessous : sur la colonne du texte.
			. '.er-dans-page{box-sizing:border-box;max-width:calc(662px + var(--wp--style--root--padding-left,0px) + var(--wp--style--root--padding-right,0px));margin:0 auto;padding:0 var(--wp--style--root--padding-right,0px) 0 var(--wp--style--root--padding-left,0px);font-family:Inter,system-ui,sans-serif}'
			. '.er-dans-page.est-dessus{padding-top:8px}'
			. '.er-genre-page select{appearance:none;-webkit-appearance:none;margin:0;padding:0 18px 0 0;border:0;background:transparent url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2712%27 height=%2712%27 viewBox=%270 0 24 24%27 fill=%27none%27 stroke=%27%236B6B66%27 stroke-width=%272.4%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27%3E%3Cpath d=%27M7 10l5 5 5-5%27/%3E%3C/svg%3E") no-repeat right center;font:600 13px/1.4 Inter,system-ui,sans-serif;color:#6B6B66;cursor:pointer}'
			. '.er-genre-page select:focus-visible{outline:2px solid #4F6AD8;outline-offset:2px}'
			. '.er-chapo-page{display:block;box-sizing:border-box;width:100%;margin:18px 0 0;padding:0;border:0;background:transparent;resize:none;overflow:hidden;font-family:' . $gar . ';font-size:28px;line-height:1.18;letter-spacing:-.012em;color:#1C1C1C}'
			. '.er-chapo-page::placeholder{color:#A8A59E}.er-chapo-page:focus{outline:0}'
			. '.er-une-page{margin:24px 0 8px;padding:0}.er-une-page img{display:block;width:100%;height:auto}'
			. '.er-une-page.est-vide{display:flex;align-items:center;justify-content:center;gap:10px;box-sizing:border-box;width:100%;height:120px;border:1px dashed #B9B5AC;background:transparent;font:500 13.5px Inter,system-ui,sans-serif;color:#6B6B66;cursor:pointer}'
			. '.er-une-page.est-vide:hover{border-style:solid;border-color:#3F6E98;color:#3F6E98}'
			. '.er-une-page__bas{display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px;margin-top:9px}'
			. '.er-une-page__bas input{min-width:0;margin:0;padding:2px 0;border:0;border-bottom:1px dashed transparent;background:transparent;font:13px/1.4 Inter,system-ui,sans-serif;color:#4A4A48}'
			. '.er-une-page__bas input:hover,.er-une-page__bas input:focus{border-bottom-color:#A8A59E;outline:0}'
			. '.er-une-page__legende{flex:1 1 200px;font-family:' . $gar . '!important;font-size:16px!important;font-style:italic;color:#6B6B66!important}'
			. '.er-une-page__credit{flex:0 1 220px}.er-une-page__credit.est-manque{border-bottom-color:#B07A1E!important}'
			. '.er-une-page__gestes{display:flex;gap:12px;margin-left:auto}'
			. '.er-une-page__gestes button{padding:0;border:0;background:none;font:600 12.5px Inter,system-ui,sans-serif;color:#3F6E98;cursor:pointer}'
			// L'auteur, sous le texte : sa présentation, en Garamond, comme dans la section « L'auteur » du site.
			. '.er-dans-page.est-apres{padding-bottom:96px}'
			. '.er-bio-page{margin-top:56px;padding-top:18px;border-top:1px solid #DBD9D4}'
			. '.er-bio-page__etiquette{margin:0 0 8px;font:500 13px/1.6 Inter,system-ui,sans-serif;color:#6B6B66}'
			. '.er-bio-page__texte{display:block;box-sizing:border-box;width:100%;margin:0;padding:0;border:0;background:transparent;resize:none;overflow:hidden;font-family:' . $gar . ';font-size:21px;line-height:1.43;letter-spacing:-.012em;color:#4A4A48}'
			. '.er-bio-page__texte::placeholder{color:#A8A59E}.er-bio-page__texte:focus{outline:0}'
			. '.er-bio-page__gestes{display:flex;flex-wrap:wrap;gap:6px 18px;margin:12px 0 0}'
			. '.er-bio-page__gestes button{padding:0;border:0;background:none;font:600 13px Inter,system-ui,sans-serif;color:#3F6E98;cursor:pointer;text-align:left}'
			. '.er-bio-page__gestes button:hover{text-decoration:underline}'
			// Les remarques de BerdIAev (J4) : un fond ocre sur un fait à vérifier, un souligné bleu sur une tournure.
			. '.editor-styles-wrapper mark.annotation-text-er-ia-fait{background:#F6E7C8;color:inherit;box-shadow:inset 0 -1.5px 0 #B07A1E}'
			. '.editor-styles-wrapper mark.annotation-text-er-ia-langue{background:transparent;color:inherit;text-decoration:underline;text-decoration-color:#4F6AD8;text-decoration-thickness:1.5px;text-underline-offset:4px}';
		wp_register_style( 'er-journal-page', false, array(), '1' );
		wp_enqueue_style( 'er-journal-page' );
		wp_add_inline_style( 'er-journal-page', $css );
	}
);

add_action(
	'rest_api_init',
	function () {
		// Les livres de la fiche : ceux d'une liste de références, ou ceux qu'on cherche (titre, ISBN, auteur).
		register_rest_route(
			'er/v1',
			'/journal/livres',
			array(
				'methods'             => 'GET',
				'permission_callback' => fn() => current_user_can( 'edit_posts' ),
				'args'                => array(
					'refs' => array(
						'type'    => 'string',
						'default' => '',
					),
					'q'    => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'callback'            => function ( WP_REST_Request $r ) {
					$q = trim( (string) $r['q'] );
					if ( '' === $q ) {
						return er_jnl_livres_de( (string) $r['refs'] );
					}
					$ids = function_exists( 'er_livres_trouves' ) ? (array) er_livres_trouves( $q ) : array();
					if ( ! $ids ) {
						$ids = get_posts(
							array(
								'post_type'   => 'product',
								'post_status' => array( 'publish', 'draft', 'private' ),
								's'           => $q,
								'numberposts' => 8,
								'fields'      => 'ids',
								'lang'        => '',
							)
						);
					}
					return array_values( array_filter( array_map( 'er_jnl_livre', array_slice( array_map( 'intval', $ids ), 0, 8 ) ) ) );
				},
			)
		);
	}
);
