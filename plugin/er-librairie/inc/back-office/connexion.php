<?php
/**
 * La page de connexion (17 déc. 2026, planche « Connexion 2 · le logo à pleine largeur ») : sur l'encre, le logo tel
 * qu'il est défini (le dessin calé sur le C, puis « Centre Soljenitsyne » en EB Garamond, sur une ligne, comme dans
 * l'en-tête du site et sur les publications), à toute la largeur ; en bas, sur une ligne, les deux champs et
 * « Se connecter → ». Sur l'encre, le trait du dessin est le papier : l'image sert de masque.
 *
 * L'image n'est pas dans le dépôt : c'est centre-soljenitsyne-dessin, dans la médiathèque (le thème la trouve, voir
 * er_logo_image() dans inc/logo.php du thème). Sans elle, le nom reste seul.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * L'adresse du dessin du logo, ou une chaîne vide.
 */
function er_connexion_dessin() {
	if ( ! function_exists( 'er_logo_image' ) ) {
		return '';
	}
	list( $id ) = er_logo_image( array( 'centre-soljenitsyne-dessin' => false ), 'er_logo_dessin' );
	return $id ? (string) wp_get_attachment_image_url( $id, 'medium' ) : '';
}

add_action(
	'login_enqueue_scripts',
	function () {
		wp_enqueue_style( 'er-connexion', plugins_url( 'assets/css/connexion.css', dirname( __DIR__ ) ), array( 'login' ), er_bo_version( 'assets/css/connexion.css' ) );
		if ( function_exists( 'er_bo_caracteres' ) ) {
			wp_add_inline_style( 'er-connexion', er_bo_caracteres() );
		}
	}
);

/**
 * Les couvertures du fond de la page (« 3 · Les colonnes », 18 déc. 2026) : toutes celles des livres d'YMCA-Press
 * (André), publiés ; l'éditeur sous ses trois noms (YMCA-Press, ИМКА-Пресс, IMKA-Press). La liste est gardée une
 * demi-journée ; le tirage, lui, change à chaque chargement de la page (er_connexion_fond).
 *
 * @return array array( 'couvertures' => adresses, 'photos' => array() ).
 */
function er_connexion_images() {
	$cache = get_transient( 'er_connexion_images_ymca2' );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$images = array(
		'couvertures' => array(),
		'photos'      => array(),
	);
	$maisons = array( 'ymcapress', 'имкапресс', 'imkapress' );
	$termes  = get_terms(
		array(
			'taxonomy'   => 'er_editeur',
			'hide_empty' => true,
			'lang'       => '',
		)
	);
	$ids_maison = array();
	foreach ( is_array( $termes ) ? $termes : array() as $terme ) {
		$cle = function_exists( 'er_editeur_cle' ) ? er_editeur_cle( $terme->name ) : strtolower( preg_replace( '/[^\p{L}\p{N}]+/u', '', $terme->name ) );
		if ( in_array( $cle, $maisons, true ) ) {
			$ids_maison[] = (int) $terme->term_id;
		}
	}
	if ( $ids_maison ) {
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 400,
				'orderby'        => 'date',
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'lang'           => '',
				'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'er_editeur',
						'terms'    => $ids_maison,
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			$adresse = get_the_post_thumbnail_url( $id, 'medium' );
			if ( $adresse ) {
				$images['couvertures'][] = $adresse;
			}
		}
	}
	set_transient( 'er_connexion_images_ymca2', $images, 12 * HOUR_IN_SECONDS );
	return $images;
}

/**
 * Le fond : six colonnes de couvertures, chacune écrite deux fois pour défiler sans fin (une photo toutes les trois
 * images, s'il y en avait). Rien s'il y a trop peu de couvertures.
 *
 * @param array $images Les images (er_connexion_images()).
 */
function er_connexion_fond( $images ) {
	$couvertures = array_values( (array) ( $images['couvertures'] ?? array() ) );
	$photos      = array_values( (array) ( $images['photos'] ?? array() ) );
	if ( count( $couvertures ) < 6 ) {
		return '';
	}
	// À chaque chargement, d'autres couvertures, dans un autre ordre (André, 18 déc.).
	shuffle( $couvertures );
	shuffle( $photos );
	$couvertures = array_slice( $couvertures, 0, 36 );
	$colonnes = '';
	for ( $k = 0; $k < 6; $k++ ) {
		$suite = '';
		for ( $r = 0; $r < 6; $r++ ) {
			if ( $photos && 0 === ( $k + $r ) % 3 ) {
				$suite .= '<img class="est-photo" src="' . esc_url( $photos[ ( $k * 2 + $r ) % count( $photos ) ] ) . '" alt="" decoding="async">';
			} else {
				$suite .= '<img class="est-couverture" src="' . esc_url( $couvertures[ ( $k * 5 + $r ) % count( $couvertures ) ] ) . '" alt="" decoding="async">';
			}
		}
		$colonnes .= '<div class="er-connexion-colonne">' . $suite . $suite . '</div>';
	}
	return '<div class="er-connexion-fond" aria-hidden="true">' . $colonnes . '</div>';
}

/**
 * Les grandes photos du site, le fond de la page « à la Comédie-Française » (retenu par André le 18 déc. 2026). Les
 * images à la une des événements sont surtout des affiches, en hauteur : on prend les photos en largeur (au moins
 * 1 200 px, un tiers plus larges que hautes) de la médiathèque, celles d'un événement, d'une exposition, d'un article ou
 * d'une page publiés, ou rattachées à rien ; la légende dit d'où elles viennent. Gardées une demi-journée ; le tirage
 * change à chaque chargement.
 *
 * @return array[] Des array( 'adresse' => …, 'legende' => …, 'lien' => l'article ou la page d'où vient la photo ).
 */
function er_connexion_photos() {
	$cache = get_transient( 'er_connexion_photos_4' );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$types  = array( 'er_evenement', 'er_exposition', 'post', 'page' );
	$images = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_mime_type' => array( 'image/jpeg', 'image/webp' ),
			'post_status'    => 'inherit',
			'posts_per_page' => 600,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'lang'           => '',
		)
	);
	update_meta_cache( 'post', $images );
	$photos = er_connexion_photos_maisons();
	foreach ( $images as $image ) {
		$mesure = wp_get_attachment_metadata( $image );
		if ( empty( $mesure['width'] ) || empty( $mesure['height'] ) || $mesure['width'] < 1200 || $mesure['width'] < 1.33 * $mesure['height'] ) {
			continue;
		}
		$parent  = (int) wp_get_post_parent_id( $image );
		$legende = '';
		$lien    = '';
		if ( $parent ) {
			$type = get_post_type( $parent );
			if ( 'publish' !== get_post_status( $parent ) || ! in_array( $type, $types, true ) ) {
				continue;
			}
			$objet   = get_post_type_object( $type );
			$genre   = 'post' === $type ? __( 'Journal', 'er-librairie' ) : ( 'page' === $type ? '' : ( $objet ? $objet->labels->singular_name : '' ) );
			$legende = ( '' !== $genre ? $genre . ' · ' : '' ) . html_entity_decode( get_the_title( $parent ), ENT_QUOTES, 'UTF-8' );
			$lien    = (string) get_permalink( $parent );
		}
		$adresse = wp_get_attachment_image_url( $image, '1536x1536' );
		$adresse = $adresse ? $adresse : wp_get_attachment_image_url( $image, 'full' );
		if ( $adresse && ! in_array( $adresse, wp_list_pluck( $photos, 'adresse' ), true ) ) {
			$photos[] = array(
				'adresse' => $adresse,
				'legende' => $legende,
				'lien'    => $lien,
			);
		}
		if ( count( $photos ) >= 70 ) {
			break;
		}
	}
	set_transient( 'er_connexion_photos_4', $photos, 12 * HOUR_IN_SECONDS );
	return $photos;
}

/**
 * Les photos des pages d'YMCA-Press et de son histoire (« Un siècle d'histoire », l'ancienne « Notre histoire ») :
 * celles du thème que ces pages montrent (leurs triptyques ; pas les filés de la Comédie-Française, qui ne sont que des
 * références), et les photos en largeur de leur texte et de leurs sous-pages, prises dans la médiathèque. La légende
 * mène à la page (André, 18 déc.).
 *
 * @return array[] Des array( 'adresse', 'legende', 'lien', 'maison' => true ).
 */
function er_connexion_photos_maisons() {
	$theme  = array(
		'ymca-press'          => array( 'triptyques/vermont.jpg', 'une-imprimerie.jpg' ),
		'ymca-press/histoire' => array( 'triptyques/groupe.jpg' ),
	);
	$photos = array();
	$vues   = array();
	foreach ( array( 'ymca-press', 'ymca-press/histoire', 'ymca-press/catalogue' ) as $chemin ) {
		$page = get_page_by_path( $chemin );
		if ( ! $page || 'publish' !== $page->post_status ) {
			continue;
		}
		$titre   = html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' );
		$legende = false === stripos( $titre, 'YMCA' ) ? 'YMCA-Press · ' . $titre : $titre;
		$lien    = (string) get_permalink( $page );
		foreach ( $theme[ $chemin ] ?? array() as $nom ) {
			$fichier = get_theme_file_path( 'assets/images/' . $nom );
			$taille  = is_readable( $fichier ) ? wp_getimagesize( $fichier ) : false;
			if ( $taille && $taille[0] >= 1000 && ! isset( $vues[ $nom ] ) ) {
				$vues[ $nom ] = true;
				$photos[]     = array(
					'adresse' => get_theme_file_uri( 'assets/images/' . $nom ),
					'legende' => $legende,
					'lien'    => $lien,
					'maison'  => true,
				);
			}
		}
		// Les photos du texte de la page et de ses sous-pages.
		$textes = array( $page );
		foreach ( get_pages( array( 'child_of' => $page->ID, 'post_status' => 'publish' ) ) as $sous ) {
			$textes[] = $sous;
		}
		foreach ( $textes as $texte ) {
			if ( ! preg_match_all( '/wp-image-(\d+)/', (string) $texte->post_content, $m ) ) {
				continue;
			}
			$sous_legende = $texte->ID === $page->ID ? $legende : 'YMCA-Press · ' . html_entity_decode( get_the_title( $texte ), ENT_QUOTES, 'UTF-8' );
			foreach ( array_unique( array_map( 'intval', $m[1] ) ) as $image ) {
				$mesure = wp_get_attachment_metadata( $image );
				if ( isset( $vues[ 'media-' . $image ] ) || empty( $mesure['width'] ) || empty( $mesure['height'] ) || $mesure['width'] < 1000 || $mesure['width'] < 1.2 * $mesure['height'] ) {
					continue;
				}
				$adresse = wp_get_attachment_image_url( $image, '1536x1536' );
				$adresse = $adresse ? $adresse : wp_get_attachment_image_url( $image, 'full' );
				if ( $adresse ) {
					$vues[ 'media-' . $image ] = true;
					$photos[]                  = array(
						'adresse' => $adresse,
						'legende' => $sous_legende,
						'lien'    => (string) get_permalink( $texte ),
						'maison'  => true,
					);
				}
			}
		}
	}
	return $photos;
}

/**
 * Le fond « à la Comédie-Française » : une grande photo à la fois, en plein écran, qui fond dans la suivante en
 * s'approchant lentement ; sa légende en bas à droite, un lien vers l'article ou la page. Six photos tirées au hasard, à
 * chaque chargement.
 *
 * @param array[] $photos Les photos (er_connexion_photos()).
 */
function er_connexion_fond_photos( $photos ) {
	if ( count( $photos ) < 2 ) {
		return '';
	}
	// Jusqu'à trois photos d'YMCA-Press et de son histoire, le reste d'ailleurs ; puis on mêle.
	$maisons = array_values( array_filter( $photos, fn( $p ) => ! empty( $p['maison'] ) ) );
	$autres  = array_values( array_filter( $photos, fn( $p ) => empty( $p['maison'] ) ) );
	shuffle( $maisons );
	shuffle( $autres );
	$tirage = array_slice( $maisons, 0, 3 );
	$tirage = array_merge( $tirage, array_slice( $autres, 0, 6 - count( $tirage ) ) );
	if ( count( $tirage ) < 6 ) {
		$tirage = array_merge( $tirage, array_slice( $maisons, 3, 6 - count( $tirage ) ) );
	}
	shuffle( $tirage );
	$html = '';
	foreach ( $tirage as $i => $photo ) {
		$legende = '';
		if ( '' !== $photo['legende'] ) {
			// La légende mène à l'article ou à la page d'où vient la photo (André, 18 déc.).
			$lien    = (string) ( $photo['lien'] ?? '' );
			$legende = '<figcaption>' . ( '' !== $lien ? '<a href="' . esc_url( $lien ) . '">' . esc_html( $photo['legende'] ) . '</a>' : esc_html( $photo['legende'] ) ) . '</figcaption>';
		}
		$html .= '<figure class="er-connexion-photo" style="--i: ' . (int) $i . '"><img src="' . esc_url( $photo['adresse'] ) . '" alt="" decoding="async"'
			. ( $i > 1 ? ' loading="lazy"' : '' ) . '>' . $legende . '</figure>';
	}
	return '<div class="er-connexion-fond er-connexion-fond--photos">' . $html . '</div>';
}

// Le fond d'images, puis le logo, avant le formulaire ; le titre de WordPress (son logo) devient le nom du site, pour
// les lecteurs d'écran.
add_action(
	'login_header',
	function () {
		if ( ! isset( $_GET['interim-login'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- la fenêtre de reconnexion garde la page de WordPress.
			// Les grandes photos du site, retenues le 18 déc. (« ça rend bien ») ; les couvertures d'YMCA-Press restent à
			// « wp-login.php?fond=couvertures », et prennent le relais s'il n'y a pas assez de photos.
			$couvertures = isset( $_GET['fond'] ) && 'couvertures' === sanitize_key( wp_unslash( $_GET['fond'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			$fond        = $couvertures ? '' : er_connexion_fond_photos( er_connexion_photos() );
			echo '' !== $fond ? $fond : er_connexion_fond( er_connexion_images() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé dans ces fonctions.
		}
		$dessin = er_connexion_dessin();
		echo '<div class="er-connexion-logo" aria-hidden="true">'
			. ( $dessin ? '<span class="er-connexion-dessin" style="' . esc_attr( "--er-dessin: url('" . esc_url( $dessin ) . "')" ) . '"></span>' : '' )
			. esc_html_x( 'Centre Soljenitsyne', 'logo en Garamond', 'er-librairie' ) . '</div>';
	}
);
add_filter( 'login_headerurl', fn() => home_url( '/' ) );
add_filter( 'login_headertext', fn() => get_bloginfo( 'name' ) );

// Les mots de la planche, sur cette page seulement : « Rester connecté », « Adresse e-mail ou identifiant ».
add_filter(
	'gettext',
	function ( $traduction, $texte, $domaine ) {
		// On ne traduit qu'au besoin, et jamais depuis soi-même : une traduction chargée trop tôt fait écrire un
		// avertissement, traduit à son tour, qui repasserait ici sans fin (la page ne répondait plus).
		static $dedans = false;
		if ( $dedans || 'default' !== $domaine || ! in_array( $texte, array( 'Remember Me', 'Username or Email Address' ), true )
			|| ! isset( $GLOBALS['pagenow'] ) || 'wp-login.php' !== $GLOBALS['pagenow'] ) {
			return $traduction;
		}
		$dedans     = true;
		$traduction = 'Remember Me' === $texte ? __( 'Rester connecté', 'er-librairie' ) : __( 'Adresse e-mail ou identifiant', 'er-librairie' );
		$dedans     = false;
		return $traduction;
	},
	10,
	3
);

// Les langues : en mots, en bas à droite, à côté de « Mot de passe oublié ? » (la liste déroulante de WordPress est
// remplacée ; wp-login.php retient la langue choisie par ?wp_lang=).
add_filter( 'login_display_language_dropdown', '__return_false' );

/**
 * Les langues du back-office installées sur le site, dans leur propre langue.
 *
 * @return array<string, string> Code de la langue => son nom.
 */
function er_connexion_langues() {
	$noms    = array( 'fr_FR' => 'Français', 'ru_RU' => 'Русский', 'en_GB' => 'English', 'en_US' => 'English' );
	$langues = array();
	$installees = array_merge( array( 'fr_FR', 'en_US' ), get_available_languages() );
	foreach ( array_keys( $noms ) as $code ) { // L'ordre de la planche : français, russe, anglais.
		if ( in_array( $code, $installees, true ) && ! in_array( $noms[ $code ], $langues, true ) ) {
			$langues[ $code ] = $noms[ $code ];
		}
	}
	return $langues;
}

// « Mot de passe oublié ? » sous le champ du mot de passe, sur ordinateur (le pied garde le sien pour le téléphone).
add_action(
	'login_form',
	function () {
		global $interim_login;
		if ( $interim_login ) {
			return;
		}
		echo '<p class="er-connexion-oubli-champ"><a class="er-connexion-oubli" href="' . esc_url( wp_lostpassword_url() ) . '">' . esc_html__( 'Mot de passe oublié ?', 'er-librairie' ) . '</a></p>';
	}
);

add_action(
	'login_footer',
	function () {
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification
		$lien   = 'login' === $action
			? '<a class="er-connexion-oubli" href="' . esc_url( wp_lostpassword_url() ) . '">' . esc_html__( 'Mot de passe oublié ?', 'er-librairie' ) . '</a>'
			: '<a class="er-connexion-oubli" href="' . esc_url( wp_login_url() ) . '">' . esc_html__( 'Revenir à la connexion', 'er-librairie' ) . '</a>';
		$ici    = determine_locale();
		$mots   = array();
		foreach ( er_connexion_langues() as $code => $nom ) {
			$mots[] = $code === $ici
				? '<span aria-current="true">' . esc_html( $nom ) . '</span>'
				: '<a href="' . esc_url( add_query_arg( 'wp_lang', $code, wp_login_url() ) ) . '" lang="' . esc_attr( substr( $code, 0, 2 ) ) . '">' . esc_html( $nom ) . '</a>';
		}
		echo '<div class="er-connexion-pied">' . $lien . ( count( $mots ) > 1 ? '<span class="er-connexion-langues">' . implode( ' · ', $mots ) . '</span>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
