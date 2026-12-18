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
 * Les grandes photos du site, pour l'aperçu « à la Comédie-Française » (wp-login.php?fond=photos, 18 déc. 2026) :
 * celles des événements, des expositions et des articles du journal, publiés, en largeur seulement (elles remplissent
 * l'écran). Gardées une demi-journée ; le tirage change à chaque chargement.
 *
 * @return array[] Des array( 'adresse' => …, 'legende' => … ).
 */
function er_connexion_photos() {
	$cache = get_transient( 'er_connexion_photos' );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$types  = array_values( array_filter( array( 'er_evenement', 'er_exposition', 'post' ), 'post_type_exists' ) );
	$ids    = get_posts(
		array(
			'post_type'      => $types,
			'post_status'    => 'publish',
			'posts_per_page' => 120,
			'orderby'        => 'date',
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'lang'           => '',
			'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$photos = array();
	foreach ( $ids as $id ) {
		$image  = (int) get_post_thumbnail_id( $id );
		$mesure = $image ? wp_get_attachment_metadata( $image ) : array();
		if ( empty( $mesure['width'] ) || empty( $mesure['height'] ) || $mesure['width'] < 1.2 * $mesure['height'] || $mesure['width'] < 1000 ) {
			continue;
		}
		$adresse = wp_get_attachment_image_url( $image, '1536x1536' );
		$adresse = $adresse ? $adresse : wp_get_attachment_image_url( $image, 'full' );
		if ( ! $adresse ) {
			continue;
		}
		$type     = get_post_type_object( get_post_type( $id ) );
		$photos[] = array(
			'adresse' => $adresse,
			'legende' => ( 'post' === get_post_type( $id ) ? __( 'Journal', 'er-librairie' ) : ( $type ? $type->labels->singular_name : '' ) )
				. ' · ' . html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		);
	}
	set_transient( 'er_connexion_photos', $photos, 12 * HOUR_IN_SECONDS );
	return $photos;
}

/**
 * Le fond « à la Comédie-Française » : une grande photo à la fois, en plein écran, qui fond dans la suivante en
 * s'approchant lentement ; sa légende en bas à droite. Six photos tirées au hasard, à chaque chargement.
 *
 * @param array[] $photos Les photos (er_connexion_photos()).
 */
function er_connexion_fond_photos( $photos ) {
	if ( count( $photos ) < 2 ) {
		return '';
	}
	shuffle( $photos );
	$html = '';
	foreach ( array_slice( $photos, 0, 6 ) as $i => $photo ) {
		$html .= '<figure class="er-connexion-photo" style="--i: ' . (int) $i . '"><img src="' . esc_url( $photo['adresse'] ) . '" alt="" decoding="async"'
			. ( $i > 1 ? ' loading="lazy"' : '' ) . '><figcaption>' . esc_html( $photo['legende'] ) . '</figcaption></figure>';
	}
	return '<div class="er-connexion-fond er-connexion-fond--photos" aria-hidden="true">' . $html . '</div>';
}

// Le fond d'images, puis le logo, avant le formulaire ; le titre de WordPress (son logo) devient le nom du site, pour
// les lecteurs d'écran.
add_action(
	'login_header',
	function () {
		if ( ! isset( $_GET['interim-login'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- la fenêtre de reconnexion garde la page de WordPress.
			// L'aperçu « wp-login.php?fond=photos » : les grandes photos du site plutôt que les couvertures d'YMCA-Press.
			$photos = isset( $_GET['fond'] ) && 'photos' === sanitize_key( wp_unslash( $_GET['fond'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			echo $photos ? er_connexion_fond_photos( er_connexion_photos() ) : er_connexion_fond( er_connexion_images() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé dans ces fonctions.
			if ( $photos ) {
				// Provisoire (18 déc.) : ce que trouve l'aperçu, pour comprendre une page sans photo.
				$essai = get_posts( array( 'post_type' => array( 'er_evenement', 'er_exposition', 'post' ), 'post_status' => 'publish', 'posts_per_page' => 5, 'fields' => 'ids', 'lang' => '', 'meta_key' => '_thumbnail_id' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
				$vu    = array();
				foreach ( $essai as $e ) {
					$m    = wp_get_attachment_metadata( (int) get_post_thumbnail_id( $e ) );
					$vu[] = get_post_type( $e ) . ':' . (int) ( $m['width'] ?? 0 ) . 'x' . (int) ( $m['height'] ?? 0 );
				}
				echo '<!-- er-photos ' . esc_html( count( er_connexion_photos() ) . ' ; ' . implode( ', ', $vu ) ) . ' -->';
			}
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
