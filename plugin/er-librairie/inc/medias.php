<?php
/**
 * Les vidéos et les podcasts du centre : un contenu à part (er_media), à l'adresse
 * /centre-culturel/videos-et-podcasts/<slug>/, étiqueté comme le reste (auteurs, sujets) et rangé en séries.
 *
 * Ce qu'il garde : le lien (YouTube, SoundCloud, un fichier audio…), le genre (vidéo ou podcast), la durée. Une vidéo
 * verticale (les Reels du centre, la série « Histoires de YMCA-Press », 2 déc. 2026) a aussi le format « vertical » et
 * ses versions sous-titrées, une par langue (« er_versions ») : on voit celle de la langue du site, sans que la page dise
 * ni la langue ni la durée. Une vidéo couchée peut avoir les siennes aussi (les entretiens, comme celui de Sergueï
 * Gouriev, 3 déc. 2026) : la page la montre en grand, dans la langue du site, et son texte suit la même langue (le
 * texte minuté, plus bas). On les choisit dans la médiathèque, un bouton par langue (la saisie, plus bas) ; pour
 * plusieurs d'un coup, « wp er videos importer <dossier> » les pose depuis un paquet (une publication du dépôt d'étiquette
 * videos-…, .github/workflows/videos.yml). L'accueil les fait défiler (le thème, inc/videos-defile.php).
 * L'enregistrement d'une rencontre reste sur la page de la rencontre (« Revoir, réécouter ») : ici, les vidéos et les
 * épisodes qui ne sont pas une rencontre (les podcasts, les séries des bénévoles, les entretiens). Mais la liste les
 * montre aussi, par leur rencontre, dans « Les rencontres, à revoir » (24 nov. 2026, l'audit : 44 enregistrements
 * qu'on ne trouvait que sur la page de leur rencontre) : la carte mène à la rencontre, rien n'est recopié.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'er_media',
			array(
				'labels'        => array(
					'name'          => __( 'Vidéos et podcasts', 'er-librairie' ),
					'singular_name' => __( 'Vidéo ou podcast', 'er-librairie' ),
					'add_new'       => __( 'Ajouter', 'er-librairie' ),
					'add_new_item'  => __( 'Ajouter une vidéo ou un podcast', 'er-librairie' ),
					'edit_item'     => __( 'Modifier', 'er-librairie' ),
					'all_items'     => __( 'Toutes les vidéos et les podcasts', 'er-librairie' ),
					'search_items'  => __( 'Chercher', 'er-librairie' ),
					'not_found'     => __( 'Rien pour l’instant', 'er-librairie' ),
					'menu_name'     => __( 'Vidéos et podcasts', 'er-librairie' ),
				),
				'public'        => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-format-video',
				'menu_position' => 27,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
				'has_archive'   => false,
				'rewrite'       => array(
					'slug'       => 'centre-culturel/videos-et-podcasts',
					'with_front' => false,
				),
			)
		);
		register_taxonomy(
			'er_serie',
			'er_media',
			array(
				'labels'             => array(
					'name'          => __( 'Séries', 'er-librairie' ),
					'singular_name' => __( 'Série', 'er-librairie' ),
					'all_items'     => __( 'Toutes les séries', 'er-librairie' ),
					'edit_item'     => __( 'Modifier la série', 'er-librairie' ),
					'add_new_item'  => __( 'Ajouter une série', 'er-librairie' ),
					'menu_name'     => __( 'Séries', 'er-librairie' ),
				),
				'public'             => true,
				'publicly_queryable' => false,
				'rewrite'            => false,
				'show_in_rest'       => true,
				'show_admin_column'  => true,
				'hierarchical'       => false,
			)
		);
		foreach ( array( 'er_lien', 'er_genre', 'er_duree', 'er_ident', 'er_format', 'er_versions' ) as $cle ) {
			register_post_meta(
				'er_media',
				$cle,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	},
	6
);

/**
 * Les liens d'une vidéo ou d'un podcast : [ titre, lien ] (le premier est le principal).
 *
 * @param int $id Le contenu.
 */
function er_media_liens( $id ) {
	$liens = array();
	foreach ( preg_split( '/\R/', (string) get_post_meta( $id, 'er_lien', true ) ) as $ligne ) {
		$ligne = trim( $ligne );
		$titre = '';
		if ( false !== strpos( $ligne, '|' ) ) {
			list( $titre, $ligne ) = array_map( 'trim', explode( '|', $ligne, 2 ) );
		}
		if ( preg_match( '#^https?://#', $ligne ) ) {
			$liens[] = array( $titre, esc_url_raw( $ligne ) );
		}
	}
	return $liens;
}

/**
 * Les versions sous-titrées d'une vidéo, par langue : la méta « er_versions », une ligne « fr | lien » par langue.
 *
 * @param int $id Le contenu.
 * @return array [ langue => lien ].
 */
function er_media_versions( $id ) {
	$versions = array();
	foreach ( preg_split( '/\R/', (string) get_post_meta( $id, 'er_versions', true ) ) as $ligne ) {
		if ( preg_match( '#^\s*([a-z]{2})\s*\|\s*(https?://\S+)\s*$#i', $ligne, $m ) ) {
			$versions[ strtolower( $m[1] ) ] = esc_url_raw( $m[2] );
		}
	}
	return $versions;
}

/**
 * La vidéo à montrer : la version dans la langue du site, sinon la française, sinon la première ; sans versions, le
 * lien principal.
 *
 * @param int $id Le contenu.
 */
function er_media_video( $id ) {
	$versions = er_media_versions( $id );
	$langue   = function_exists( 'er_langue' ) ? er_langue() : substr( determine_locale(), 0, 2 );
	if ( isset( $versions[ $langue ] ) ) {
		return $versions[ $langue ];
	}
	if ( isset( $versions['fr'] ) ) {
		return $versions['fr'];
	}
	if ( $versions ) {
		return reset( $versions );
	}
	$liens = er_media_liens( $id );
	return $liens ? $liens[0][1] : '';
}

/**
 * Une vidéo verticale (un Reel) ?
 *
 * @param int $id Le contenu.
 */
function er_media_vertical( $id ) {
	return 'vertical' === get_post_meta( $id, 'er_format', true );
}

/**
 * Le texte minuté d'une vidéo (2 déc. 2026, la page d'un Reel) : ses sous-titres (le début en secondes, le texte en
 * fr, en, ru, *en italique* entre astérisques ; « q » pour une question, dans un entretien), les débuts de paragraphe,
 * et les notes, les personnes et les livres nommés, chacune accrochée au sous-titre qui la nomme. Depuis la méta
 * er_texte_minute (le même JSON), sinon le fichier de l'extension pour l'identifiant de la vidéo
 * (donnees/reels/<ident>.json, tiré des sous-titres des Reels et des entretiens). Une vidéo longue a aussi ses
 * chapitres (la réplique qui ouvre chacun, son titre en fr, en, ru) et ses cartons (le titre au début, le
 * remerciement à la fin : de, à, la forme, les mots dans chaque langue), que sa page écrit sur la vidéo, et le titre
 * et le chapô dans les autres langues que le français (la vidéo n'a pas de traduction dans Polylang).
 *
 * @param int $id Le contenu.
 * @return array{cues:array,paragraphes:array,notes:array,chapitres:array,cartons:array,titre:array,chapo:array}|null
 */
function er_media_texte_minute( $id ) {
	$json = (string) get_post_meta( $id, 'er_texte_minute', true );
	if ( '' === $json ) {
		$ident   = sanitize_file_name( (string) get_post_meta( $id, 'er_ident', true ) );
		$fichier = dirname( __DIR__ ) . '/donnees/reels/' . $ident . '.json';
		if ( '' === $ident || ! is_readable( $fichier ) ) {
			return null;
		}
		$json = (string) file_get_contents( $fichier ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- un fichier de l'extension.
	}
	$texte = json_decode( $json, true );
	if ( ! is_array( $texte ) || empty( $texte['cues'] ) || ! is_array( $texte['cues'] ) ) {
		return null;
	}
	return array(
		'cues'        => array_values( $texte['cues'] ),
		'paragraphes' => isset( $texte['paragraphes'] ) && is_array( $texte['paragraphes'] ) ? array_map( 'intval', $texte['paragraphes'] ) : array( 0 ),
		'notes'       => isset( $texte['notes'] ) && is_array( $texte['notes'] ) ? $texte['notes'] : array(),
		'chapitres'   => isset( $texte['chapitres'] ) && is_array( $texte['chapitres'] ) ? array_values( $texte['chapitres'] ) : array(),
		'cartons'     => isset( $texte['cartons'] ) && is_array( $texte['cartons'] ) ? array_values( $texte['cartons'] ) : array(),
		'titre'       => isset( $texte['titre'] ) && is_array( $texte['titre'] ) ? $texte['titre'] : array(),
		'chapo'       => isset( $texte['chapo'] ) && is_array( $texte['chapo'] ) ? $texte['chapo'] : array(),
	);
}

/**
 * Le titre ou le chapô d'une vidéo dans une autre langue que le français, tel que le donne son texte minuté (*…* : un
 * titre d'œuvre). Rien en français, ni s'il n'y est pas.
 *
 * @param int    $id     Le contenu.
 * @param string $champ  « titre » ou « chapo ».
 * @param string $langue en ou ru.
 */
function er_media_en_langue( $id, $champ, $langue ) {
	if ( 'fr' === $langue ) {
		return '';
	}
	$texte = er_media_texte_minute( $id );
	return $texte && ! empty( $texte[ $champ ][ $langue ] ) ? (string) $texte[ $champ ][ $langue ] : '';
}

/**
 * Le texte d'une vidéo existe-t-il dans cette langue ? Sa page (un Reel, une vidéo à surtitres) le montre alors dans la
 * langue du site, bien que la vidéo n'ait pas de traduction dans Polylang.
 *
 * @param int    $id     Le contenu.
 * @param string $langue fr, en ou ru.
 */
function er_media_texte_en( $id, $langue ) {
	$texte = er_media_texte_minute( $id );
	return $texte && ! empty( $texte['cues'][0][ $langue ] );
}

/**
 * L'adresse d'une vidéo à partager : avec « ?langue=en » (ou ru) quand on la regarde dans une autre langue que le
 * français et que son texte y existe, pour que le lien l'ouvre dans la même langue (la vidéo n'a qu'une adresse).
 *
 * @param WP_Post|int $p Le contenu.
 */
function er_media_adresse( $p ) {
	$lien   = (string) get_permalink( $p );
	$langue = function_exists( 'er_langue_interface' ) ? er_langue_interface() : null;
	if ( $langue && er_media_texte_en( $p instanceof WP_Post ? $p->ID : (int) $p, $langue ) ) {
		$lien = add_query_arg( 'langue', $langue, $lien );
	}
	return $lien;
}

// Le titre de l'onglet, dans la langue du site quand le texte minuté le donne.
add_filter(
	'document_title_parts',
	function ( $parties ) {
		if ( is_singular( 'er_media' ) ) {
			$langue = function_exists( 'er_langue' ) ? er_langue() : substr( determine_locale(), 0, 2 );
			$titre  = er_media_en_langue( (int) get_queried_object_id(), 'titre', $langue );
			if ( '' !== $titre ) {
				$parties['title'] = str_replace( '*', '', $titre );
			}
		}
		return $parties;
	}
);

// Une vidéo dont le texte existe dans la langue demandée n'a pas la mention « Cette page n'est pas encore traduite »
// (inc/entete.php du thème).
add_filter(
	'er_texte_dans_la_langue',
	function ( $oui, $langue ) {
		return $oui || ( is_singular( 'er_media' ) && er_media_texte_en( (int) get_queried_object_id(), (string) $langue ) );
	},
	10,
	2
);

/**
 * La vidéo seule d'une vidéo couchée : son lien principal, un fichier vidéo du site sans sous-titres dans l'image (il
 * n'est pas l'une de ses versions sous-titrées). Sa page écrit alors elle-même le texte sous l'image, dans la langue du
 * site (les surtitres, le thème : inc/surtitres.php). Rien pour un Reel ou une vidéo sans fichier.
 *
 * @param int $id Le contenu.
 */
function er_media_video_seule( $id ) {
	if ( er_media_vertical( $id ) ) {
		return '';
	}
	$liens = er_media_liens( $id );
	$lien  = $liens ? $liens[0][1] : '';
	if ( ! preg_match( '/\.(mp4|webm|m4v|mov)(\?|$)/i', $lien ) || in_array( $lien, er_media_versions( $id ), true ) ) {
		return '';
	}
	return $lien;
}

/**
 * Le texte d'une vidéo couchée (un entretien), dans la langue voulue : un paragraphe par début de paragraphe, les
 * questions en gras, les titres d'œuvres en italique. C'est le texte de sa page, dans les trois langues (le filtre
 * plus bas) ; le texte enregistré, en français, sert à la recherche et aux étiquettes.
 *
 * @param array  $texte  Le texte minuté (er_media_texte_minute()).
 * @param string $langue fr, en ou ru ; à défaut, le français.
 */
function er_media_texte_html( $texte, $langue ) {
	$cues   = $texte['cues'];
	$debuts = array_values( array_unique( array_merge( array( 0 ), $texte['paragraphes'] ) ) );
	sort( $debuts );
	$html = '';
	foreach ( $debuts as $k => $debut ) {
		$fin    = isset( $debuts[ $k + 1 ] ) ? $debuts[ $k + 1 ] : count( $cues );
		$phrase = array();
		for ( $i = $debut; $i < $fin && isset( $cues[ $i ] ); $i++ ) {
			$cue      = $cues[ $i ];
			$phrase[] = (string) ( ! empty( $cue[ $langue ] ) ? $cue[ $langue ] : ( $cue['fr'] ?? '' ) );
		}
		if ( ! $phrase ) {
			continue;
		}
		$p     = preg_replace( '/\*([^*]+)\*/u', '<em>$1</em>', esc_html( implode( ' ', $phrase ) ) );
		$html .= ! empty( $cues[ $debut ]['q'] ) ? '<p class="er-media-question"><strong>' . $p . '</strong></p>' : '<p>' . $p . '</p>';
	}
	return $html;
}

// La page d'une vidéo couchée qui a son texte minuté : ce texte, dans la langue du site, à la place du texte enregistré.
add_filter(
	'the_content',
	function ( $contenu ) {
		$id = (int) get_the_ID();
		if ( ! $id || 'er_media' !== get_post_type( $id ) || er_media_vertical( $id ) || ! is_singular( 'er_media' ) ) {
			return $contenu;
		}
		// Un podcast garde son texte de page : sa transcription va dans son gros plan, une fois relue (medias-texte.php).
		if ( 'podcast' === get_post_meta( $id, 'er_genre', true ) ) {
			return $contenu;
		}
		$texte = er_media_texte_minute( $id );
		return $texte ? er_media_texte_html( $texte, function_exists( 'er_langue' ) ? er_langue() : substr( determine_locale(), 0, 2 ) ) : $contenu;
	},
	20
);

/**
 * Les langues d'une vidéo, dans l'ordre de la saisie : [ code => nom ].
 */
function er_media_langues() {
	return array(
		'fr' => 'Français',
		'en' => 'English',
		'ru' => 'Русский',
	);
}

// La saisie des fichiers vidéo, par la médiathèque de WordPress : un bouton par langue, qui ouvre la médiathèque (on
// peut y téléverser le fichier) ; une vidéo plus haute que large coche d'elle-même « Vidéo verticale ».
add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		global $post;
		if ( ! in_array( $ecran, array( 'post.php', 'post-new.php' ), true ) || ! $post || 'er_media' !== $post->post_type ) {
			return;
		}
		wp_enqueue_media();
		$titre  = esc_js( __( 'La vidéo, dans cette langue', 'er-librairie' ) );
		$bouton = esc_js( __( 'Prendre cette vidéo', 'er-librairie' ) );
		wp_add_inline_script(
			'media-editor',
			"jQuery( function ( $ ) {
				$( '.er-video-langue' ).each( function () {
					var ligne = $( this ), champ = ligne.find( 'input' );
					ligne.on( 'click', '.er-video-choisir', function () {
						var cadre = wp.media( { title: '{$titre}', multiple: false, library: { type: 'video' }, button: { text: '{$bouton}' } } );
						cadre.on( 'select', function () {
							var t = cadre.state().get( 'selection' ).first().toJSON();
							champ.val( t.url );
							if ( t.width && t.height && t.height > t.width ) {
								$( '#er_format' ).prop( 'checked', true );
							}
						} );
						cadre.open();
					} );
					ligne.on( 'click', '.er-video-oter', function () { champ.val( '' ); } );
				} );
			} );"
		);
	}
);

/**
 * Faute d'image : une vignette typographique sur le bleu du centre.
 *
 * @param int $id Le contenu.
 */
function er_media_vignette( $id ) {
	$podcast = 'podcast' === get_post_meta( $id, 'er_genre', true );
	return '<span class="er-media-vignette" aria-hidden="true" lang="ru">' . ( $podcast ? 'Подкаст' : 'Видео' ) . '</span>';
}

/* La saisie ------------------------------------------------------------------------------------------------------- */

add_action(
	'add_meta_boxes_er_media',
	function () {
		add_meta_box(
			'er-media',
			__( 'La vidéo ou le podcast', 'er-librairie' ),
			function ( $post ) {
				wp_nonce_field( 'er_media', 'er_media_jeton' );
				$genre = (string) get_post_meta( $post->ID, 'er_genre', true );
				echo '<table class="form-table" role="presentation"><tbody>';
				echo '<tr><th scope="row"><label for="er_lien">' . esc_html__( 'Lien', 'er-librairie' ) . '</label></th><td><textarea class="large-text code" rows="3" id="er_lien" name="er_lien">' . esc_textarea( (string) get_post_meta( $post->ID, 'er_lien', true ) ) . '</textarea>'
					. '<p class="description">' . esc_html__( 'YouTube, Vimeo, SoundCloud, Spotify, un fichier audio ou vidéo ; un lien par ligne, le premier est le principal. Pour un titre : « Titre | lien ».', 'er-librairie' ) . '</p></td></tr>';
				echo '<tr><th scope="row"><label for="er_genre">' . esc_html__( 'Genre', 'er-librairie' ) . '</label></th><td><select id="er_genre" name="er_genre">'
					. '<option value="video"' . selected( $genre, 'video', false ) . '>' . esc_html__( 'Vidéo', 'er-librairie' ) . '</option>'
					. '<option value="podcast"' . selected( $genre, 'podcast', false ) . '>' . esc_html__( 'Podcast', 'er-librairie' ) . '</option></select></td></tr>';
				echo '<tr><th scope="row"><label for="er_duree">' . esc_html__( 'Durée (minutes)', 'er-librairie' ) . '</label></th><td><input type="number" min="0" class="small-text" id="er_duree" name="er_duree" value="' . esc_attr( (string) get_post_meta( $post->ID, 'er_duree', true ) ) . '"></td></tr>';
				echo '<tr><th scope="row">' . esc_html__( 'Format', 'er-librairie' ) . '</th><td><label><input type="checkbox" id="er_format" name="er_format" value="vertical"' . checked( er_media_vertical( $post->ID ), true, false ) . '> ' . esc_html__( 'Vidéo verticale (un Reel) : elle défile sur l’accueil', 'er-librairie' ) . '</label></td></tr>';
				// Une vidéo par langue, prise dans la médiathèque (ou téléversée sur place) : le plus simple pour un Reel.
				$versions = er_media_versions( $post->ID );
				echo '<tr><th scope="row">' . esc_html__( 'Les fichiers vidéo', 'er-librairie' ) . '</th><td>';
				foreach ( er_media_langues() as $langue => $nom ) {
					echo '<div class="er-video-langue" style="display:flex;align-items:center;gap:8px;margin:0 0 8px">'
						. '<label for="er_version_' . esc_attr( $langue ) . '" style="width:6em;font-weight:600">' . esc_html( $nom ) . '</label>'
						. '<input type="url" class="regular-text code" id="er_version_' . esc_attr( $langue ) . '" name="er_versions_langue[' . esc_attr( $langue ) . ']" value="' . esc_attr( $versions[ $langue ] ?? '' ) . '" placeholder="https://">'
						. '<button type="button" class="button er-video-choisir">' . esc_html__( 'Choisir ou téléverser', 'er-librairie' ) . '</button>'
						. '<button type="button" class="button-link er-video-oter">' . esc_html__( 'Ôter', 'er-librairie' ) . '</button>'
						. '</div>';
				}
				echo '<p class="description">' . esc_html__( 'Une vidéo par langue, ses sous-titres dans l’image : la page montre celle de la langue du site, sinon la française. L’affiche est l’image mise en avant ; le chapô, l’extrait.', 'er-librairie' ) . '</p></td></tr>';
				echo '</tbody></table>';
			},
			'er_media',
			'normal',
			'high'
		);
	}
);
add_action(
	'save_post_er_media',
	function ( $id ) {
		if ( ! isset( $_POST['er_media_jeton'] ) || ! wp_verify_nonce( sanitize_key( $_POST['er_media_jeton'] ), 'er_media' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		update_post_meta( $id, 'er_lien', sanitize_textarea_field( wp_unslash( $_POST['er_lien'] ?? '' ) ) );
		$genre = sanitize_key( wp_unslash( $_POST['er_genre'] ?? '' ) );
		$duree = trim( sanitize_text_field( wp_unslash( $_POST['er_duree'] ?? '' ) ) );
		update_post_meta( $id, 'er_genre', 'podcast' === $genre ? 'podcast' : 'video' );
		update_post_meta( $id, 'er_duree', '' === $duree ? '' : (string) absint( $duree ) );
		update_post_meta( $id, 'er_format', isset( $_POST['er_format'] ) ? 'vertical' : '' );
		$saisies = isset( $_POST['er_versions_langue'] ) && is_array( $_POST['er_versions_langue'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['er_versions_langue'] ) ) : array();
		$lignes  = array();
		foreach ( array_keys( er_media_langues() ) as $langue ) {
			$lien = isset( $saisies[ $langue ] ) ? esc_url_raw( trim( $saisies[ $langue ] ) ) : '';
			if ( '' !== $lien ) {
				$lignes[] = $langue . ' | ' . $lien;
			}
		}
		update_post_meta( $id, 'er_versions', implode( "\n", $lignes ) );
		// Sans lien principal, celui de la première version (les listes et les données structurées s'en servent).
		if ( $lignes && '' === trim( (string) get_post_meta( $id, 'er_lien', true ) ) ) {
			update_post_meta( $id, 'er_lien', trim( explode( '|', $lignes[0], 2 )[1] ) );
		}
	}
);

/* L'affichage ------------------------------------------------------------------------------------------------------
 *
 * er/media-lecteur (le lecteur, le genre, la série, la date et la durée, sur la page d'une vidéo ou d'un podcast) et
 * er/medias (la liste, à poser sur « Nos vidéos » ou « Nos podcasts » : l'attribut genre, video ou podcast).
 */

add_action(
	'init',
	function () {
		register_block_type(
			'er/media-lecteur',
			array(
				'api_version'     => 3,
				'uses_context'    => array( 'postId' ),
				'render_callback' => function ( $attributs, $contenu, $bloc ) {
					$id = isset( $bloc->context['postId'] ) ? (int) $bloc->context['postId'] : (int) get_the_ID();
					return er_media_bloc_lecteur( $id );
				},
			)
		);
		register_block_type(
			'er/medias',
			array(
				'api_version'     => 3,
				'attributes'      => array(
					'genre' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'render_callback' => function ( $attributs ) {
					return er_media_bloc_liste( isset( $attributs['genre'] ) ? $attributs['genre'] : '' );
				},
			)
		);
	}
);

/**
 * Le lecteur et la ligne de la vidéo ou du podcast.
 *
 * @param int $id Le contenu.
 */
function er_media_bloc_lecteur( $id ) {
	if ( 'er_media' !== get_post_type( $id ) ) {
		return '';
	}
	$liens   = er_media_liens( $id );
	$parties = array( 'podcast' === get_post_meta( $id, 'er_genre', true ) ? __( 'Podcast', 'er-librairie' ) : __( 'Vidéo', 'er-librairie' ) );
	foreach ( wp_get_post_terms( $id, 'er_serie' ) as $serie ) {
		$parties[] = $serie->name;
	}
	$parties[] = get_the_date( __( 'j F Y', 'er-librairie' ), $id );
	$duree     = (int) get_post_meta( $id, 'er_duree', true );
	if ( $duree ) {
		/* translators: %d: la durée en minutes */
		$parties[] = sprintf( __( '%d min', 'er-librairie' ), $duree );
	}
	$html = '<p class="er-evt-surtitre er-points-centre">' . esc_html( implode( ' · ', $parties ) ) . '</p>';
	$debout = er_media_vertical( $id );
	$video  = $debout || er_media_versions( $id ) ? er_media_video( $id ) : '';
	if ( preg_match( '/\.(mp4|webm|m4v|mov)(\?|$)/i', $video ) ) {
		// Un Reel debout, ou un entretien couché : dans la langue du site (ses sous-titres sont dans l'image), l'affiche
		// avant qu'on le lance.
		$affiche = get_the_post_thumbnail_url( $id, 'full' );
		return '<div class="er-media-tete">' . $html . '<figure class="er-evt-media er-media-principal ' . ( $debout ? 'er-media-vertical' : 'er-media-couchee' ) . '">'
			. '<video src="' . esc_url( $video ) . '" controls playsinline preload="metadata" ' . ( $debout ? 'width="720" height="1280"' : 'width="1280" height="720"' ) . ( $affiche ? ' poster="' . esc_url( $affiche ) . '"' : '' ) . '></video>'
			. '</figure></div>';
	}
	foreach ( $liens as $i => list( $titre, $url ) ) {
		/**
		 * Un autre lecteur pour ce lien (le thème : un bouton qui lance l'épisode dans sa barre d'écoute) ; '' garde
		 * celui de WordPress.
		 *
		 * @param string $lecteur Le lecteur (HTML), '' d'abord.
		 * @param string $url     Le lien.
		 * @param int    $id      Le contenu.
		 */
		$lecteur = (string) apply_filters( 'er_media_lecteur', '', $url, $id );
		$html   .= '<figure class="er-evt-media' . ( 0 === $i ? ' er-media-principal' : '' ) . '">' . ( '' !== $lecteur ? $lecteur : er_evt_lecteur( $url ) ) . ( $titre ? '<figcaption>' . esc_html( $titre ) . '</figcaption>' : '' ) . '</figure>';
	}
	return '<div class="er-media-tete">' . $html . '</div>';
}

/**
 * Le genre d'un lien : podcast pour un son (SoundCloud, Spotify, un fichier audio), vidéo sinon.
 *
 * @param string $url Le lien.
 */
function er_media_genre_du_lien( $url ) {
	return preg_match( '#soundcloud\.com|spotify\.com|anchor\.fm|podcasts?\.|\.(mp3|m4a|ogg|wav)(\?|$)#i', $url ) ? 'podcast' : 'video';
}

/**
 * Les rencontres passées qui ont un enregistrement du genre voulu, les plus récentes d'abord.
 *
 * @param string $genre video, podcast, ou les deux.
 * @return WP_Post[]
 */
function er_media_rencontres( $genre ) {
	if ( ! defined( 'ER_EVT' ) || ! function_exists( 'er_evt_videos' ) ) {
		return array();
	}
	$rencontres = get_posts(
		array(
			'post_type'      => ER_EVT,
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'meta_query'     => array( array( 'key' => 'er_videos', 'value' => 'http', 'compare' => 'LIKE' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_key'       => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'meta_value',
			'order'          => 'DESC',
		)
	);
	return array_values(
		array_filter(
			$rencontres,
			function ( $r ) use ( $genre ) {
				foreach ( er_evt_videos( $r->ID ) as list( , $url ) ) {
					if ( ! in_array( $genre, array( 'video', 'podcast' ), true ) || er_media_genre_du_lien( $url ) === $genre ) {
						return true;
					}
				}
				return false;
			}
		)
	);
}

/**
 * La liste des vidéos ou des podcasts, par série puis les autres, les plus récents d'abord.
 *
 * @param string $genre video, podcast, ou les deux.
 */
function er_media_bloc_liste( $genre ) {
	$args = array(
		'post_type'      => 'er_media',
		'post_status'    => 'publish',
		'posts_per_page' => 200,
	);
	if ( in_array( $genre, array( 'video', 'podcast' ), true ) ) {
		$args['meta_query'] = array( array( 'key' => 'er_genre', 'value' => $genre ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$medias     = get_posts( $args );
	$rencontres = er_media_rencontres( $genre );
	if ( ! $medias && ! $rencontres ) {
		return '<p class="er-evts-vide">' . esc_html__( 'Rien pour l’instant.', 'er-librairie' ) . '</p>';
	}
	update_post_thumbnail_cache( new WP_Query( $args ) );
	$groupes = array();
	foreach ( $medias as $m ) {
		$series = wp_get_post_terms( $m->ID, 'er_serie', array( 'fields' => 'names' ) );
		$nom    = $series && ! is_wp_error( $series ) ? $series[0] : __( 'Et aussi', 'er-librairie' );
		$groupes[ $nom ][] = $m;
	}
	$autres = __( 'Et aussi', 'er-librairie' );
	if ( $rencontres ) { // Les enregistrements des rencontres, après les séries, par leur rencontre.
		$groupes[ __( 'Les rencontres, à revoir', 'er-librairie' ) ] = $rencontres;
	}
	if ( isset( $groupes[ $autres ] ) ) { // Les vidéos sans série, à la fin.
		$fin = $groupes[ $autres ];
		unset( $groupes[ $autres ] );
		$groupes[ $autres ] = $fin;
	}
	$html    = '';
	$entrees = array();
	foreach ( $groupes as $nom => $liste ) {
		if ( $autres !== $nom && $liste !== $rencontres ) {
			usort( $liste, fn( $x, $y ) => strnatcasecmp( $x->post_title, $y->post_title ) ); // Épisode 1, 2… 10.
		}
		$ancre     = 'er-serie-' . sanitize_title( remove_accents( $nom ) );
		$entrees[] = array(
			'texte'   => $nom,
			'lien'    => '#' . $ancre,
			'courant' => ! $entrees,
		);
		$html .= '<section class="er-autour-section" id="' . esc_attr( $ancre ) . '"><h2 class="er-evts-titre">' . esc_html( $nom ) . '</h2><ul class="er-cartes">' . implode( '', array_map( 'er_carte_contenu', $liste ) ) . '</ul></section>';
	}
	// La bande de la page (la bande de page du thème) : les séries, en sommaire.
	$page  = get_post();
	$bande = function_exists( 'er_bande_page' ) && count( $entrees ) > 1
		? er_bande_page(
			array(
				'maison'   => 'centre',
				'nom'      => $page && 'page' === $page->post_type ? html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' ) : ( 'podcast' === $genre ? __( 'Nos podcasts', 'er-librairie' ) : __( 'Nos vidéos', 'er-librairie' ) ),
				'sommaire' => true,
				'entrees'  => $entrees,
			)
		)
		: '';
	return $bande . '<div class="er-autour alignwide">' . $html . '</div>';
}

/* Les vidéos sous-titrées : l'import ---------------------------------------------------------------------------------
 *
 * wp er videos importer <dossier> : le dossier du paquet (son manifeste.json, les fichiers vidéo et les affiches), que
 * le déploiement apporte depuis une publication du dépôt. Une vidéo se reconnaît à son identifiant (er_ident) :
 * relancé, l'import ne crée rien en double et ne touche pas à ce qu'on a modifié. Une vidéo est verticale (un Reel),
 * sauf si le manifeste dit « format » : « horizontal » (un entretien filmé couché). Elle arrive avec ses versions
 * sous-titrées, une par langue (« versions »), ou seule et sans sous-titres (« video ») : sa page écrit alors le
 * texte sous l'image (les surtitres).
 *
 * Le même paquet porte des épisodes de podcast (24 déc. 2026, « Les podcasts à livre ouvert ») : une entrée de genre
 * « podcast » et son fichier son (« son »). Un épisode déjà au site par SoundCloud garde sa fiche, qui reçoit le fichier.
 * Un paquet peut ensuite compléter la fiche : la transcription calée sur la voix (« transcription »), une ligne de
 * générique (« generique »), un son refait (« remplacer »).
 */

/**
 * Met un fichier du paquet dans la médiathèque, attaché à son contenu.
 *
 * @param string $source  Le fichier.
 * @param string $nom     Son nom dans la médiathèque, sans extension.
 * @param string $legende Son titre.
 * @param int    $id      Le contenu.
 * @return int|WP_Error La pièce jointe.
 */
function er_media_poser_fichier( $source, $nom, $legende, $id ) {
	if ( ! is_readable( $source ) ) {
		return new WP_Error( 'er_videos', 'Fichier introuvable : ' . $source );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	// media_handle_sideload déplace le fichier : on lui en donne une copie.
	$copie = wp_tempnam( $source );
	copy( $source, $copie );
	return media_handle_sideload(
		array(
			'name'     => $nom . '.' . strtolower( pathinfo( $source, PATHINFO_EXTENSION ) ),
			'tmp_name' => $copie,
		),
		$id,
		$legende
	);
}

/**
 * Un lien vers un fichier son (mp3, m4a…), que la barre d'écoute sait jouer ; pas une page (SoundCloud, Spotify).
 *
 * @param string $url Le lien.
 */
function er_media_est_un_son( $url ) {
	return (bool) preg_match( '/\.(mp3|m4a|aac|ogg|oga|opus|wav)$/i', (string) wp_parse_url( (string) $url, PHP_URL_PATH ) );
}

/**
 * Pose une vidéo sous-titrée (un Reel, ou une vidéo couchée), ses versions sous-titrées et son affiche.
 *
 * @param array  $v       { ident, titre, chapo, texte, serie, episode, format, affiche, video, versions : { fr : fichier, … } }.
 * @param string $dossier Le dossier des fichiers.
 * @param string $date    La date de publication (Y-m-d H:i:s), la même pour tout le paquet.
 * @return string|WP_Error Ce qui a été fait.
 */
function er_media_poser_verticale( $v, $dossier, $date ) {
	$ident = sanitize_key( (string) ( $v['ident'] ?? '' ) );
	$seule = isset( $v['video'] ) ? (string) $v['video'] : '';
	if ( '' === $ident || empty( $v['titre'] ) || ( '' === $seule && ( empty( $v['versions'] ) || ! is_array( $v['versions'] ) ) ) ) {
		return new WP_Error( 'er_videos', 'Entrée incomplète : ' . $ident );
	}
	$deja = get_posts(
		array(
			'post_type'   => 'er_media',
			'post_status' => 'any',
			'meta_key'    => 'er_ident', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $ident, // phpcs:ignore WordPress.DB.SlowDBQuery
			'numberposts' => 1,
			'fields'      => 'ids',
			'lang'        => '',
		)
	);
	if ( $deja ) {
		return 'déjà là (' . $deja[0] . '), laissée telle quelle';
	}

	$titre = (string) $v['titre'];
	$id    = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'er_media',
				'post_status'  => 'draft',
				'post_title'   => $titre,
				'post_excerpt' => wp_kses( (string) ( $v['chapo'] ?? '' ), array( 'em' => array() ) ),
				'post_content' => wp_kses_post( (string) ( $v['texte'] ?? '' ) ),
				'post_date'    => $date,
				'menu_order'   => (int) ( $v['episode'] ?? 0 ),
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$poses   = array();
	$annuler = function ( $erreur ) use ( $id, &$poses ) {
		foreach ( $poses as $piece ) {
			wp_delete_attachment( $piece, true );
		}
		wp_delete_post( $id, true );
		return $erreur;
	};
	$poser = function ( $fichier, $nom, $legende ) use ( $id, $dossier, &$poses ) {
		$piece = er_media_poser_fichier( trailingslashit( $dossier ) . basename( (string) $fichier ), $nom, $legende, $id );
		if ( ! is_wp_error( $piece ) ) {
			$poses[] = (int) $piece;
		}
		return $piece;
	};

	$liens = array();
	$lien  = '';
	if ( '' !== $seule ) {
		$piece = $poser( $seule, $ident, $titre );
		if ( is_wp_error( $piece ) ) {
			return $annuler( $piece );
		}
		$lien = (string) wp_get_attachment_url( $piece );
	}
	foreach ( (array) ( $v['versions'] ?? array() ) as $langue => $fichier ) {
		$langue = sanitize_key( $langue );
		$piece  = $poser( $fichier, $ident . '-' . $langue, $titre . ' (' . $langue . ')' );
		if ( is_wp_error( $piece ) ) {
			return $annuler( $piece );
		}
		$liens[ $langue ] = (string) wp_get_attachment_url( $piece );
	}
	if ( ! empty( $v['affiche'] ) ) {
		$piece = $poser( $v['affiche'], $ident, $titre );
		if ( is_wp_error( $piece ) ) {
			return $annuler( $piece );
		}
		set_post_thumbnail( $id, $piece );
	}

	update_post_meta( $id, 'er_ident', $ident );
	update_post_meta( $id, 'er_genre', 'video' );
	update_post_meta( $id, 'er_format', er_media_format_du_manifeste( $v ) );
	$lignes = array();
	foreach ( $liens as $langue => $lien ) {
		$lignes[] = $langue . ' | ' . $lien;
	}
	update_post_meta( $id, 'er_versions', implode( "\n", $lignes ) );
	update_post_meta( $id, 'er_lien', '' !== $lien ? $lien : ( $liens['fr'] ?? reset( $liens ) ) );
	if ( ! empty( $v['serie'] ) ) {
		wp_set_object_terms( $id, (string) $v['serie'], 'er_serie' );
	}
	if ( function_exists( 'pll_set_post_language' ) ) {
		pll_set_post_language( $id, 'fr' );
	}
	if ( function_exists( 'er_etiqueter' ) && function_exists( 'er_evt_auteurs_connus' ) ) {
		er_etiqueter( $id, $titre . ' ' . wp_strip_all_tags( (string) ( $v['chapo'] ?? '' ) . ' ' . (string) ( $v['texte'] ?? '' ) ), er_evt_auteurs_connus() );
	}
	wp_update_post(
		array(
			'ID'          => $id,
			'post_status' => 'publish',
		)
	);
	return 'créée (' . $id . '), ' . ( '' !== $lien ? 'une vidéo seule' : count( $liens ) . ' versions' );
}

/**
 * Les champs qu'une entrée du manifeste donne à la fiche d'un épisode : toujours le titre, et l'adresse qui en vient ;
 * la présentation seulement si la fiche n'en a pas (on ne reprend pas un texte écrit au back-office) ; la date de
 * parution seulement si on ne la connaissait pas (une piste de SoundCloud a reçu celle de son import).
 *
 * @param array  $v           L'entrée : { titre, texte, date (« 2020-11-18 17:28:10 », heure du site) }.
 * @param string $contenu     Le texte de la fiche, '' pour un épisode neuf.
 * @param bool   $date_connue La date de la fiche est-elle celle de la parution ?
 * @return array Pour wp_insert_post() ou wp_update_post().
 */
function er_media_champs_episode( $v, $contenu, $date_connue ) {
	$titre  = (string) $v['titre'];
	$champs = array(
		'post_title' => $titre,
		'post_name'  => sanitize_title( $titre ),
	);
	if ( '' === trim( wp_strip_all_tags( $contenu ) ) && ! empty( $v['texte'] ) ) {
		$blocs = '';
		foreach ( preg_split( '/\R{2,}/', trim( (string) $v['texte'] ) ) as $p ) {
			$blocs .= '<!-- wp:paragraph --><p>' . esc_html( trim( $p ) ) . '</p><!-- /wp:paragraph -->';
		}
		$champs['post_content'] = $blocs;
	}
	if ( ! $date_connue && ! empty( $v['date'] ) ) {
		$champs['post_date']     = (string) $v['date'];
		$champs['post_date_gmt'] = get_gmt_from_date( (string) $v['date'] );
	}
	return $champs;
}

/**
 * Pose un épisode de podcast : son fichier son dans la médiathèque, puis sa fiche. L'épisode se reconnaît à son
 * identifiant (er_ident) : s'il est déjà au site par SoundCloud (« soundcloud:… »), sa fiche reste la même, avec sa
 * série et ses étiquettes, et son ancienne adresse mène à la nouvelle ; elle reçoit le fichier à la place du lien, et se
 * joue alors dans la barre d'écoute, sur sa page en gros plan. Une fiche qui a déjà son fichier garde son titre, sa date
 * et sa présentation : le paquet ne peut que la compléter (er_media_completer_episode()).
 *
 * @param array  $v       { ident, titre, texte, serie, date, duree (secondes), son, nom (du fichier) }, et ce qui la complète.
 * @param string $dossier Le dossier des fichiers.
 * @param string $date    La date d'un épisode neuf dont le manifeste ne dit pas la parution.
 * @return string|WP_Error Ce qui a été fait.
 */
function er_media_poser_episode( $v, $dossier, $date ) {
	$ident = sanitize_text_field( (string) ( $v['ident'] ?? '' ) );
	$son   = basename( (string) ( $v['son'] ?? '' ) );
	if ( '' === $ident ) {
		return new WP_Error( 'er_videos', 'Entrée sans identifiant.' );
	}
	$deja = get_posts(
		array(
			'post_type'   => 'er_media',
			'post_status' => 'any',
			'meta_key'    => 'er_ident', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $ident, // phpcs:ignore WordPress.DB.SlowDBQuery
			'numberposts' => 1,
			'lang'        => '',
		)
	);
	$neuf = ! $deja;
	if ( $deja ) {
		$liens = er_media_liens( $deja[0]->ID );
		if ( $liens && er_media_est_un_son( $liens[0][1] ) ) {
			$faits = er_media_completer_episode( (int) $deja[0]->ID, $v, $dossier );
			if ( is_wp_error( $faits ) ) {
				return $faits;
			}
			return $faits ? 'complété (' . $deja[0]->ID . ') : ' . implode( ' ; ', $faits ) : 'a déjà son fichier (' . $deja[0]->ID . '), laissé tel quel';
		}
	}
	if ( empty( $v['titre'] ) || ! er_media_est_un_son( '/' . $son ) ) {
		return new WP_Error( 'er_videos', 'Entrée incomplète : ' . $ident );
	}
	if ( $neuf ) {
		$id = wp_insert_post(
			wp_slash(
				array_merge(
					array(
						'post_type'   => 'er_media',
						'post_status' => 'draft',
						'post_date'   => $date,
					),
					er_media_champs_episode( $v, '', false )
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
	} else {
		$id = (int) $deja[0]->ID;
	}

	$nom   = sanitize_title( (string) ( $v['nom'] ?? '' ) );
	$piece = er_media_poser_fichier( trailingslashit( $dossier ) . $son, '' !== $nom ? $nom : sanitize_title( (string) $v['titre'] ), (string) $v['titre'], $id );
	$lien  = is_wp_error( $piece ) ? '' : (string) wp_get_attachment_url( $piece );
	if ( '' === $lien ) {
		if ( $neuf ) {
			wp_delete_post( $id, true );
		}
		return is_wp_error( $piece ) ? $piece : new WP_Error( 'er_videos', 'Le fichier n’a pas d’adresse : ' . $son );
	}

	// Le fichier est en place : la fiche peut changer.
	$secondes = (float) ( $v['duree'] ?? 0 );
	if ( $secondes <= 0 ) {
		$infos    = wp_get_attachment_metadata( $piece );
		$secondes = (float) ( $infos['length'] ?? 0 );
	}
	update_post_meta( $id, 'er_lien', $lien );
	update_post_meta( $id, 'er_genre', 'podcast' );
	update_post_meta( $id, 'er_duree', $secondes > 0 ? (string) max( 1, (int) round( $secondes / 60 ) ) : '' );
	if ( $neuf ) {
		update_post_meta( $id, 'er_ident', $ident );
		if ( ! empty( $v['serie'] ) ) {
			wp_set_object_terms( $id, (string) $v['serie'], 'er_serie' );
		}
		if ( function_exists( 'pll_set_post_language' ) ) {
			pll_set_post_language( $id, 'fr' );
		}
		if ( function_exists( 'er_etiqueter' ) && function_exists( 'er_evt_auteurs_connus' ) ) {
			er_etiqueter( $id, $v['titre'] . ' ' . (string) ( $v['texte'] ?? '' ), er_evt_auteurs_connus() );
		}
		$champs = array( 'post_status' => 'publish' );
	} else {
		$champs = er_media_champs_episode( $v, (string) $deja[0]->post_content, '1' === (string) get_post_meta( $id, 'er_date_connue', true ) );
	}
	$fait = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $champs ) ), true );
	if ( is_wp_error( $fait ) ) {
		return $fait;
	}
	if ( ! empty( $v['date'] ) ) {
		update_post_meta( $id, 'er_date_connue', '1' );
	}
	$faits = er_media_completer_episode( $id, array_diff_key( $v, array( 'remplacer' => 1 ) ), $dossier );
	if ( is_wp_error( $faits ) ) {
		return $faits;
	}
	return implode( ' ; ', array_merge( array( ( $neuf ? 'créé' : 'sa fiche a reçu le fichier' ) . ' (' . $id . '), ' . get_post_field( 'post_name', $id ) ), $faits ) );
}

/**
 * Complète la fiche d'un épisode qui a son fichier son :
 * - « transcription » : le fichier du paquet qui porte son texte (medias-texte.php). Il remplace celui d'un paquet
 *   précédent, jamais un texte corrigé depuis dans la fiche ; « relu » le montre sur la page ;
 * - « generique » : une ligne ajoutée au bas de sa présentation, si elle n'y est pas déjà ;
 * - « remplacer » : le son du paquet prend la place de l'ancien, dans le même fichier de la médiathèque (un montage
 *   refait, à la même adresse).
 *
 * @param int    $id      L'épisode.
 * @param array  $v       L'entrée du manifeste.
 * @param string $dossier Le dossier des fichiers.
 * @return string[]|WP_Error Ce qui a été fait.
 */
function er_media_completer_episode( $id, $v, $dossier ) {
	$faits = array();
	if ( ! empty( $v['remplacer'] ) ) {
		$fait = er_media_remplacer_son( $id, trailingslashit( $dossier ) . basename( (string) ( $v['son'] ?? '' ) ) );
		if ( is_wp_error( $fait ) ) {
			return $fait;
		}
		$faits[] = $fait;
	}
	if ( ! empty( $v['transcription'] ) ) {
		$fichier = trailingslashit( $dossier ) . basename( (string) $v['transcription'] );
		if ( ! is_readable( $fichier ) ) {
			return new WP_Error( 'er_videos', 'Fichier introuvable : ' . $fichier );
		}
		$source = trim( str_replace( array( "\r\n", "\r" ), "\n", (string) file_get_contents( $fichier ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- un fichier local du workflow.
		$avant  = (string) get_post_meta( $id, 'er_texte_source', true );
		if ( '' !== $avant && md5( $avant ) !== (string) get_post_meta( $id, 'er_texte_paquet', true ) ) {
			$faits[] = 'son texte a été corrigé dans la fiche, laissé tel quel';
		} else {
			$texte = er_media_texte_enregistrer( $id, $source );
			if ( ! $texte ) {
				return new WP_Error( 'er_videos', 'Transcription illisible : ' . $fichier );
			}
			update_post_meta( $id, 'er_texte_paquet', md5( $source ) );
			if ( ! empty( $v['relu'] ) ) {
				update_post_meta( $id, 'er_texte_relu', '1' );
			}
			$faits[] = sprintf( 'son texte, %1$d répliques, %2$d paragraphes, %3$d personnes et livres nommés', count( $texte['cues'] ), count( $texte['paragraphes'] ), count( $texte['notes'] ) );
		}
	}
	if ( ! empty( $v['generique'] ) ) {
		$ligne   = trim( (string) $v['generique'] );
		$contenu = (string) get_post_field( 'post_content', $id );
		if ( false === strpos( html_entity_decode( wp_strip_all_tags( $contenu ), ENT_QUOTES, 'UTF-8' ), $ligne ) ) {
			$fait = wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_content' => rtrim( $contenu ) . '<!-- wp:paragraph --><p>' . esc_html( $ligne ) . '</p><!-- /wp:paragraph -->',
					)
				),
				true
			);
			if ( is_wp_error( $fait ) ) {
				return $fait;
			}
			$faits[] = 'son générique';
		}
	}
	return $faits;
}

/**
 * Remplace le son d'un épisode par un autre, dans le même fichier de la médiathèque : son adresse ne change pas.
 *
 * @param int    $id     L'épisode.
 * @param string $source Le nouveau fichier.
 * @return string|WP_Error Ce qui a été fait.
 */
function er_media_remplacer_son( $id, $source ) {
	$liens  = er_media_liens( $id );
	$piece  = $liens ? (int) attachment_url_to_postid( $liens[0][1] ) : 0;
	$chemin = $piece ? (string) get_attached_file( $piece ) : '';
	if ( ! er_media_est_un_son( '/' . basename( $source ) ) || ! is_readable( $source ) || '' === $chemin || ! file_exists( $chemin ) ) {
		return new WP_Error( 'er_videos', 'Son à remplacer introuvable : ' . basename( $source ) );
	}
	if ( md5_file( $source ) === md5_file( $chemin ) ) {
		return 'son fichier est déjà celui-là';
	}
	if ( ! copy( $source, $chemin ) ) {
		return new WP_Error( 'er_videos', 'Le son n’a pas pu être remplacé : ' . basename( $chemin ) );
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$infos = wp_generate_attachment_metadata( $piece, $chemin );
	wp_update_attachment_metadata( $piece, $infos );
	if ( ! empty( $infos['length'] ) ) {
		update_post_meta( $id, 'er_duree', (string) max( 1, (int) round( $infos['length'] / 60 ) ) );
	}
	return 'son fichier remplacé';
}

/**
 * Le format d'une vidéo du manifeste : « vertical » (un Reel, par défaut), ou rien pour une vidéo couchée.
 *
 * @param array $v L'entrée du manifeste.
 */
function er_media_format_du_manifeste( $v ) {
	return in_array( strtolower( (string) ( $v['format'] ?? '' ) ), array( 'horizontal', 'couchee', 'paysage' ), true ) ? '' : 'vertical';
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Pose les vidéos sous-titrées et les épisodes de podcast d'un dossier : wp er videos importer <dossier> (son
	 * manifeste.json, les vidéos, les affiches et les sons).
	 *
	 * @param array $args Le dossier.
	 */
	WP_CLI::add_command(
		'er videos importer',
		function ( $args ) {
			$dossier = untrailingslashit( isset( $args[0] ) ? (string) $args[0] : '' );
			$fichier = $dossier . '/manifeste.json';
			if ( ! is_readable( $fichier ) ) {
				WP_CLI::error( 'Manifeste introuvable : ' . $fichier );
			}
			$manifeste = json_decode( (string) file_get_contents( $fichier ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- un fichier local du workflow.
			if ( ! is_array( $manifeste ) ) {
				WP_CLI::error( 'Manifeste illisible : ' . $fichier );
			}
			$date = current_time( 'mysql' );
			$rate = 0;
			foreach ( $manifeste as $v ) {
				$v    = (array) $v;
				$fait = 'podcast' === ( $v['genre'] ?? '' ) ? er_media_poser_episode( $v, $dossier, $date ) : er_media_poser_verticale( $v, $dossier, $date );
				if ( is_wp_error( $fait ) ) {
					WP_CLI::warning( ( $v['ident'] ?? '?' ) . ' : ' . $fait->get_error_message() );
					++$rate;
					continue;
				}
				WP_CLI::log( ( $v['ident'] ?? '?' ) . ' : ' . $fait );
			}
			if ( $rate ) {
				WP_CLI::error( $rate . ' vidéo(s) ou épisode(s) non posé(s).' );
			}
			WP_CLI::success( 'Vidéos et épisodes posés.' );
		}
	);

	/**
	 * Met une vidéo à la corbeille, par son slug : wp er videos retirer <slug> (une vidéo en double, ou remplacée ; elle
	 * se rétablit depuis la corbeille de Vidéos et podcasts).
	 *
	 * @param array $args Le slug.
	 */
	WP_CLI::add_command(
		'er videos retirer',
		function ( $args ) {
			$slug   = sanitize_title( isset( $args[0] ) ? (string) $args[0] : '' );
			$videos = '' !== $slug ? get_posts(
				array(
					'post_type'   => 'er_media',
					'name'        => $slug,
					'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
					'numberposts' => 2,
				)
			) : array();
			if ( 1 !== count( $videos ) ) {
				WP_CLI::error( 'Aucune vidéo, ou plusieurs, à ce slug : ' . $slug );
			}
			$v = $videos[0];
			if ( ! wp_trash_post( $v->ID ) ) {
				WP_CLI::error( 'La vidéo ' . $v->ID . ' n’a pas pu aller à la corbeille.' );
			}
			WP_CLI::success( 'À la corbeille : « ' . get_the_title( $v ) . ' » (' . $v->ID . ').' );
		}
	);
}
