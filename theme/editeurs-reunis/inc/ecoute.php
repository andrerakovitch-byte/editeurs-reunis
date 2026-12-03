<?php
/**
 * L'écoute sur tout le site : la planche « PB5 · La pochette qui déborde, repliable en pastille » du canevas, page
 * « Les podcasts sur le site », retenue le 3 décembre 2026 (« PB3 et PB4 si on veut replier PB3 », « sur tel : PB4
 * uniquement », « code stp », André).
 *
 * Un épisode lancé depuis la page « Nos podcasts » se joue dans une barre en bas de l'écran : à l'ordinateur, la
 * pochette qui déborde, le titre, l'épisode précédent, la lecture, l'épisode suivant, les ondes et le temps, +30 s, le
 * chevron qui la replie en pastille dans le coin, la croix ; au téléphone, la pastille seule. Elle suit d'une page à
 * l'autre : pendant l'écoute, les liens du site se chargent sans recharger la page entière (le son continue) ; sinon,
 * ou si la page se recharge quand même, l'écoute reprend à la seconde près (un toucher la relance si le navigateur
 * refuse de la lancer seul).
 *
 * Ne se jouent ici que les épisodes dont le fichier son est un fichier (mp3, m4a…) : les autres (SoundCloud) gardent
 * leur page. Les ondes de la barre sont dessinées, en attendant celles des fichiers.
 *
 * Le script : assets/js/ecoute.js, et sa veille (assets/js/ecoute-veille.js) ; les styles : assets/css/51-ecoute.css ;
 * les données des épisodes sont posées par la page des podcasts (inc/page-podcasts.php, er_ec_donnees()).
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le fichier son d'un épisode, s'il en a un qu'on peut jouer soi-même ; '' sinon.
 *
 * @param int $id L'épisode.
 */
function er_ec_source( $id ) {
	if ( ! function_exists( 'er_media_liens' ) ) {
		return '';
	}
	foreach ( er_media_liens( $id ) as list( , $url ) ) {
		if ( preg_match( '/\.(mp3|m4a|aac|ogg|oga|opus|wav)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			return $url;
		}
	}
	return '';
}

/**
 * Les données de l'écoute pour une liste de séries (celles de er_pc_series()) : pour chaque série, son nom, sa
 * pochette et ses épisodes (numéro, titre, page, fichier, durée).
 *
 * @param array $series [ [ terme, épisodes ] ].
 * @return array
 */
function er_ec_donnees( $series ) {
	$donnees = array();
	foreach ( $series as $s ) {
		$t        = $s['terme'];
		$pochette = (int) get_term_meta( $t->term_id, 'er_pochette', true );
		$eps      = array();
		foreach ( $s['episodes'] as $i => $p ) {
			list( $n, $titre ) = function_exists( 'er_pc_titre_coupe' ) ? er_pc_titre_coupe( $p ) : array( 0, get_the_title( $p ) );
			$eps[]             = array(
				'id'    => (int) $p->ID,
				'n'     => $n ? $n : $i + 1,
				'titre' => wp_strip_all_tags( $titre ),
				'lien'  => get_permalink( $p ),
				'src'   => er_ec_source( $p->ID ),
				'duree' => (int) get_post_meta( $p->ID, 'er_duree', true ),
			);
		}
		$donnees[ $t->slug ] = array(
			'nom'      => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'pochette' => $pochette ? (string) wp_get_attachment_image_url( $pochette, 'medium_large' ) : '',
			'episodes' => $eps,
		);
	}
	return $donnees;
}

/**
 * Le script de l'écoute, sur toutes les pages : il ne montre la barre que si une écoute est en cours.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$fichier = get_theme_file_path( 'assets/js/ecoute.js' );
		if ( ! is_readable( $fichier ) ) {
			return;
		}
		wp_enqueue_script(
			'editeurs-reunis-ecoute',
			get_theme_file_uri( 'assets/js/ecoute.js' ),
			array(),
			wp_get_theme()->get( 'Version' ) . '.' . filemtime( $fichier ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		// Les pages qu'on charge toujours en entier (le panier, la commande, le compte, l'administration).
		$a_part = array( admin_url(), wp_login_url() );
		if ( function_exists( 'wc_get_cart_url' ) ) {
			$a_part[] = wc_get_cart_url();
			$a_part[] = wc_get_checkout_url();
			$a_part[] = wc_get_page_permalink( 'myaccount' );
		}
		wp_add_inline_script(
			'editeurs-reunis-ecoute',
			'window.erEcoute = ' . wp_json_encode(
				array(
					'aPart'  => array_values( array_filter( array_map( fn( $u ) => (string) wp_parse_url( $u, PHP_URL_PATH ), $a_part ) ) ),
					'textes' => array(
						'region'    => __( 'Écoute en cours', 'editeurs-reunis' ),
						/* translators: %d: un numéro d'épisode. */
						'episode'   => __( 'Épisode %d', 'editeurs-reunis' ),
						'lire'      => __( 'Écouter', 'editeurs-reunis' ),
						'pause'     => __( 'Mettre en pause', 'editeurs-reunis' ),
						'avant'     => __( 'Épisode précédent', 'editeurs-reunis' ),
						'apres'     => __( 'Épisode suivant', 'editeurs-reunis' ),
						'recul'     => __( 'Reculer de 15 secondes', 'editeurs-reunis' ),
						'avance'    => __( 'Avancer de 30 secondes', 'editeurs-reunis' ),
						'replier'   => __( 'Replier en pastille', 'editeurs-reunis' ),
						'deplier'   => __( 'Rouvrir la barre', 'editeurs-reunis' ),
						'fermer'    => __( 'Arrêter l’écoute', 'editeurs-reunis' ),
						'position'  => __( 'Position dans l’épisode', 'editeurs-reunis' ),
						/* translators: 1: le temps écoulé, 2: la durée. */
						'sur'       => __( '%1$s sur %2$s', 'editeurs-reunis' ),
						/* translators: %s: un temps (« 4:12 »). */
						'reprendre' => __( 'Reprendre à %s', 'editeurs-reunis' ),
						'enCours'   => __( 'En cours', 'editeurs-reunis' ),
						'erreur'    => __( 'Ce fichier ne se lit pas pour l’instant.', 'editeurs-reunis' ),
					),
				)
			) . ';',
			'before'
		);
	}
);

/**
 * La veille (assets/js/ecoute-veille.js), en ligne tout en haut de la page, avant tout autre script : elle note ce que
 * les scripts de la maison posent sur la fenêtre et le document, pour que la barre puisse les relancer sur une page
 * neuve sans qu'ils s'empilent.
 */
add_action(
	'wp_head',
	function () {
		$fichier = get_theme_file_path( 'assets/js/ecoute-veille.js' );
		if ( is_admin() || ! is_readable( $fichier ) ) {
			return;
		}
		$code = (string) file_get_contents( $fichier ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- un fichier du thème.
		$code = trim( (string) preg_replace( '#^/\*\*.*?\*/\s*#s', '', $code ) );
		if ( '' !== $code ) {
			wp_print_inline_script_tag( $code, array( 'id' => 'er-ecoute-veille' ) );
		}
	},
	1
);

/**
 * Sur la page d'un épisode que la barre sait jouer, le lecteur de WordPress laisse la place au rond de la page des
 * podcasts : il lance l'épisode dans la barre, qui le garde d'une page à l'autre (deux lecteurs pour le même son se
 * marcheraient dessus, et celui de WordPress forcerait le rechargement de la page entière).
 */
add_filter(
	'er_media_lecteur',
	function ( $lecteur, $url, $id ) {
		if ( '' !== $lecteur || ! function_exists( 'er_pc_series' ) || ! function_exists( 'er_pc_rond' ) || er_ec_source( $id ) !== $url ) {
			return $lecteur;
		}
		foreach ( er_pc_series() as $serie ) {
			foreach ( $serie['episodes'] as $ep ) {
				if ( (int) $ep->ID !== (int) $id ) {
					continue;
				}
				return '<div class="er-ec-ecouter" data-ec-ligne="' . (int) $id . '">'
					. er_pc_rond( $url, get_the_title( $id ), $serie['terme']->slug . '|' . (int) $id )
					. '<div class="er-pc-ligne-texte"><p class="er-ec-ecouter-mot">' . esc_html__( 'Écouter l’épisode', 'editeurs-reunis' ) . '</p></div></div>'
					. '<script type="application/json" id="er-ec-donnees">' . wp_json_encode( er_ec_donnees( array( $serie ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
			}
		}
		return $lecteur;
	},
	10,
	3
);
