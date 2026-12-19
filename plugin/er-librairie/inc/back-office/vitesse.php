<?php
/**
 * La vitesse du back-office (André, 19 déc. 2026 : « oui », mesurer le temps de chaque page pour savoir lesquelles
 * sont lentes, et pourquoi).
 *
 * Pendant la mesure (quatorze jours, prolongeables depuis la page), chaque page du back-office ouverte par quelqu'un
 * note : son temps côté serveur, découpé en étapes (WordPress, les extensions, la préparation, le contenu, la fin) ;
 * le nombre de requêtes à la base ; la mémoire ; puis le navigateur renvoie le temps qu'il a mis jusqu'à la page
 * complète. Rien sur la personne. Les 400 dernières pages sont gardées dans une option qui ne se charge pas d'office
 * (er_vitesse). La page « La vitesse », dans les statistiques, les classe de la plus lente à la plus rapide, et donne
 * un rapport à copier.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_VITESSE_MAX   = 400;
const ER_VITESSE_JOURS = 14;

/**
 * Les étapes, dans l'ordre : la marque qui la termine, son nom.
 *
 * @return array
 */
function er_vitesse_noms() {
	return array(
		'extensions' => __( 'WordPress se charge', 'er-librairie' ),
		'init'       => __( 'Les extensions démarrent', 'er-librairie' ),
		'admin_init' => __( 'Le back-office se prépare', 'er-librairie' ),
		'en_tete'    => __( 'Le menu, les feuilles, l’en-tête', 'er-librairie' ),
		'contenu'    => __( 'Le contenu de la page', 'er-librairie' ),
		'fin'        => __( 'Le pied et la fin', 'er-librairie' ),
	);
}

/**
 * La mesure est-elle en cours ?
 *
 * @return bool
 */
function er_vitesse_active() {
	return (int) get_option( 'er_vitesse_jusqua', 0 ) > time();
}

/**
 * Les étapes d'une page, en millisecondes, d'après ses marques (les instants où chaque étape s'achève) et l'instant
 * où la demande est arrivée. Une marque manquante fond son étape dans la suivante.
 *
 * @param array $marques Clé de l'étape → instant (microtime).
 * @param float $debut   L'arrivée de la demande.
 * @return array Clé → durée en ms.
 */
function er_vitesse_etapes( $marques, $debut ) {
	$etapes = array();
	$avant  = (float) $debut;
	foreach ( array_keys( er_vitesse_noms() ) as $cle ) {
		if ( ! isset( $marques[ $cle ] ) ) {
			continue;
		}
		$t              = (float) $marques[ $cle ];
		$etapes[ $cle ] = (int) round( max( 0, $t - $avant ) * 1000 );
		$avant          = max( $avant, $t );
	}
	return $etapes;
}

/**
 * La médiane d'une liste de nombres (0 pour une liste vide).
 *
 * @param array $nombres Les nombres.
 * @return int
 */
function er_vitesse_mediane( $nombres ) {
	$nombres = array_values( array_filter( array_map( 'floatval', (array) $nombres ), fn( $n ) => $n >= 0 ) );
	$n       = count( $nombres );
	if ( 0 === $n ) {
		return 0;
	}
	sort( $nombres );
	$milieu = intdiv( $n, 2 );
	return (int) round( $n % 2 ? $nombres[ $milieu ] : ( $nombres[ $milieu - 1 ] + $nombres[ $milieu ] ) / 2 );
}

/**
 * Les mesures, rangées page par page : combien de fois, les médianes (serveur, à l'écran, requêtes, mémoire, chaque
 * étape), le pire ; de la plus lente à la plus rapide (à l'écran, ou côté serveur quand le navigateur n'a rien dit).
 *
 * @param array $mesures Les mesures enregistrées.
 * @return array
 */
function er_vitesse_par_page( $mesures ) {
	$groupes = array();
	foreach ( (array) $mesures as $m ) {
		$cle = (string) ( $m['ecran'] ?? '' );
		if ( '' === $cle ) {
			continue;
		}
		$groupes[ $cle ][] = $m;
	}
	$lignes = array();
	foreach ( $groupes as $cle => $liste ) {
		$totaux  = array_values( array_filter( array_map( fn( $m ) => $m['nav']['total'] ?? null, $liste ), fn( $t ) => null !== $t && $t > 0 ) );
		$serveur = array_map( fn( $m ) => (int) ( $m['serveur'] ?? 0 ), $liste );
		$etapes  = array();
		foreach ( array_keys( er_vitesse_noms() ) as $e ) {
			$etapes[ $e ] = er_vitesse_mediane( array_map( fn( $m ) => $m['etapes'][ $e ] ?? 0, $liste ) );
		}
		$lignes[] = array(
			'ecran'    => $cle,
			'page'     => (string) ( $liste[0]['page'] ?? $cle ),
			'fois'     => count( $liste ),
			'serveur'  => er_vitesse_mediane( $serveur ),
			'total'    => er_vitesse_mediane( $totaux ),
			'pire'     => max( $totaux ? max( $totaux ) : 0, max( $serveur ) ),
			'requetes' => er_vitesse_mediane( array_map( fn( $m ) => (int) ( $m['requetes'] ?? 0 ), $liste ) ),
			'memoire'  => er_vitesse_mediane( array_map( fn( $m ) => (int) ( $m['memoire'] ?? 0 ), $liste ) ),
			'etapes'   => $etapes,
		);
	}
	usort( $lignes, fn( $a, $b ) => ( $b['total'] ?: $b['serveur'] ) <=> ( $a['total'] ?: $a['serveur'] ) );
	return $lignes;
}

/**
 * Une durée lisible : « 840 ms », « 1,4 s ».
 *
 * @param int $ms La durée.
 * @return string
 */
function er_vitesse_duree( $ms ) {
	$ms = (int) $ms;
	if ( $ms <= 0 ) {
		return '—';
	}
	return $ms < 1000 ? $ms . ' ms' : str_replace( '.', ',', (string) round( $ms / 1000, 1 ) ) . ' s';
}

/**
 * Le rapport à copier (pour Claude, ou pour l'hébergeur) : une ligne par page, puis les étapes de la plus lente.
 *
 * @param array $lignes  Les pages (er_vitesse_par_page).
 * @param int   $mesures Le nombre de pages mesurées.
 * @return string
 */
function er_vitesse_rapport( $lignes, $mesures ) {
	$noms = er_vitesse_noms();
	$r    = sprintf(
		/* translators: %d : le nombre de pages mesurées. */
		__( 'La vitesse du back-office : %d pages mesurées.', 'er-librairie' ),
		(int) $mesures
	) . "\n" . __( 'Page · ouvertures · à l’écran · serveur · requêtes · mémoire', 'er-librairie' ) . "\n";

	foreach ( $lignes as $l ) {
		$r .= sprintf( '%s · %d · %s · %s · %d · %d Mo', $l['page'], $l['fois'], er_vitesse_duree( $l['total'] ), er_vitesse_duree( $l['serveur'] ), $l['requetes'], $l['memoire'] ) . "\n";
		$r .= '   ' . implode( ' · ', array_map( fn( $e ) => $noms[ $e ] . ' ' . er_vitesse_duree( $l['etapes'][ $e ] ), array_keys( array_filter( $l['etapes'] ) ) ) ) . "\n";
	}
	return $r;
}

/**
 * Une date en toutes lettres, « 1er janvier », « 19 décembre ».
 *
 * @param int $quand L'instant.
 * @return string
 */
function er_vitesse_date( $quand ) {
	$jour = wp_date( 'j', $quand );
	return $jour . ( '1' === $jour ? 'er' : '' ) . ' ' . wp_date( 'F', $quand );
}

/* La mesure ------------------------------------------------------------------------------------------------------ */

/**
 * Une page du back-office qu'on mesure : une page qu'on ouvre (ni Ajax, ni l'API, ni un envoi de formulaire).
 *
 * @return bool
 */
function er_vitesse_mesurable() {
	return is_admin() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! ( defined( 'DOING_CRON' ) && DOING_CRON )
		&& 'GET' === strtoupper( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' );
}

/**
 * Note l'instant où une étape s'achève.
 *
 * @param string $cle L'étape.
 */
function er_vitesse_marquer( $cle ) {
	if ( ! isset( $GLOBALS['er_vitesse_marques'][ $cle ] ) ) {
		$GLOBALS['er_vitesse_marques'][ $cle ] = microtime( true );
	}
}

if ( is_admin() ) {
	$GLOBALS['er_vitesse_marques'] = array();
	add_action( 'plugins_loaded', fn() => er_vitesse_marquer( 'extensions' ), PHP_INT_MAX );
	add_action( 'init', fn() => er_vitesse_marquer( 'init' ), PHP_INT_MAX );
	add_action( 'admin_init', fn() => er_vitesse_marquer( 'admin_init' ), PHP_INT_MAX );
	add_action( 'in_admin_header', fn() => er_vitesse_marquer( 'en_tete' ), PHP_INT_MIN );
	add_action( 'admin_footer', fn() => er_vitesse_marquer( 'contenu' ), PHP_INT_MIN );
}

// La première fois, la mesure se met en route pour quatorze jours (une seule fois : ensuite, c'est la page qui la
// prolonge ou l'arrête).
add_action(
	'admin_init',
	function () {
		if ( false === get_option( 'er_vitesse_jusqua', false ) ) {
			add_option( 'er_vitesse_jusqua', time() + ER_VITESSE_JOURS * DAY_IN_SECONDS, '', false );
		}
	}
);

// Le numéro de la page, et, à la fin de la page, le petit script qui renverra le temps du navigateur.
add_action(
	'admin_footer',
	function () {
		if ( ! er_vitesse_active() || ! er_vitesse_mesurable() || ! is_user_logged_in() ) {
			return;
		}
		$GLOBALS['er_vitesse_id'] = substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 12 );
		$reglages                 = array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'jeton' => wp_create_nonce( 'er_vitesse' ),
			'id'    => $GLOBALS['er_vitesse_id'],
		);
		echo '<script>(function(r){if(!window.performance||!navigator.sendBeacon){return;}window.addEventListener("load",function(){setTimeout(function(){'
			. 'var n=performance.getEntriesByType("navigation")[0];if(!n||!n.loadEventEnd){return;}var d=new FormData();d.append("action","er_vitesse");'
			. 'd.append("jeton",r.jeton);d.append("id",r.id);d.append("ttfb",Math.round(n.responseStart));d.append("dom",Math.round(n.domContentLoadedEventEnd));'
			. 'd.append("total",Math.round(n.loadEventEnd));navigator.sendBeacon(r.ajax,d);},0);});})(' . wp_json_encode( $reglages ) . ');</script>';
	},
	PHP_INT_MAX
);

// À la toute fin : la mesure s'enregistre (seulement pour une page qui s'est affichée, avec son en-tête).
add_action(
	'shutdown',
	function () {
		if ( empty( $GLOBALS['er_vitesse_id'] ) || empty( $GLOBALS['er_vitesse_marques']['en_tete'] ) ) {
			return;
		}
		er_vitesse_marquer( 'fin' );
		$debut  = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : ( $GLOBALS['timestart'] ?? microtime( true ) );
		$etapes = er_vitesse_etapes( $GLOBALS['er_vitesse_marques'], $debut );
		$ecran  = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$chemin = function_exists( 'er_barre_chemin' ) ? implode( ' › ', wp_list_pluck( er_barre_chemin(), 'libelle' ) ) : '';
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$mesure = array(
			'id'       => $GLOBALS['er_vitesse_id'],
			't'        => time(),
			'ecran'    => $ecran ? (string) $ecran->id : (string) wp_parse_url( $uri, PHP_URL_PATH ),
			'page'     => '' !== $chemin ? $chemin : wp_strip_all_tags( (string) get_admin_page_title() ),
			'adresse'  => remove_query_arg( array( '_wpnonce', '_wp_http_referer', 'message', 'updated', 'settings-updated' ), $uri ),
			'serveur'  => array_sum( $etapes ),
			'etapes'   => $etapes,
			'requetes' => (int) get_num_queries(),
			'memoire'  => (int) round( memory_get_peak_usage() / 1048576 ),
			'nav'      => null,
		);

		$liste = (array) get_option( 'er_vitesse', array() );
		array_unshift( $liste, $mesure );
		update_option( 'er_vitesse', array_slice( $liste, 0, ER_VITESSE_MAX ), false );
	},
	0
);

// Le temps du navigateur, renvoyé par la page une fois complète.
add_action(
	'wp_ajax_er_vitesse',
	function () {
		if ( ! check_ajax_referer( 'er_vitesse', 'jeton', false ) ) {
			wp_send_json_error( null, 403 );
		}
		$id    = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$liste = (array) get_option( 'er_vitesse', array() );
		foreach ( $liste as $i => $m ) {
			if ( ( $m['id'] ?? '' ) === $id && '' !== $id ) {
				$liste[ $i ]['nav'] = array(
					'ttfb'  => isset( $_POST['ttfb'] ) ? absint( $_POST['ttfb'] ) : 0,
					'dom'   => isset( $_POST['dom'] ) ? absint( $_POST['dom'] ) : 0,
					'total' => isset( $_POST['total'] ) ? absint( $_POST['total'] ) : 0,
				);
				update_option( 'er_vitesse', $liste, false );
				wp_send_json_success();
			}
		}
		wp_send_json_error( null, 404 );
	}
);

/* La page --------------------------------------------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'er-tableau', __( 'La vitesse du back-office', 'er-librairie' ), __( 'La vitesse', 'er-librairie' ), 'manage_options', 'er-vitesse', 'er_vitesse_page' );
	},
	20
);

add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( false === strpos( (string) $ecran, 'er-vitesse' ) ) {
			return;
		}
		wp_enqueue_style( 'er-vitesse', plugins_url( 'assets/css/vitesse.css', dirname( __DIR__ ) ), array( 'er-back-office' ), er_bo_version( 'assets/css/vitesse.css' ) );
	}
);

// Prolonger, arrêter, effacer.
add_action(
	'admin_post_er_vitesse',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Vous n’avez pas le droit de faire cela.', 'er-librairie' ), 403 );
		}
		check_admin_referer( 'er_vitesse_reglage' );
		$geste = isset( $_POST['geste'] ) ? sanitize_key( wp_unslash( $_POST['geste'] ) ) : '';
		if ( 'mesurer' === $geste ) {
			update_option( 'er_vitesse_jusqua', time() + ER_VITESSE_JOURS * DAY_IN_SECONDS, false );
		} elseif ( 'arreter' === $geste ) {
			update_option( 'er_vitesse_jusqua', 0, false );
		} elseif ( 'effacer' === $geste ) {
			update_option( 'er_vitesse', array(), false );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=er-vitesse' ) );
		exit;
	}
);

/**
 * Un bouton de réglage de la mesure.
 *
 * @param string $geste   mesurer, arreter, effacer.
 * @param string $libelle Le libellé.
 * @param bool   $plein   Le bouton principal ?
 * @return string
 */
function er_vitesse_bouton( $geste, $libelle, $plein = false ) {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'er_vitesse_reglage', '_wpnonce', true, false )
		. '<input type="hidden" name="action" value="er_vitesse"><input type="hidden" name="geste" value="' . esc_attr( $geste ) . '">'
		. '<button type="submit" class="button' . ( $plein ? ' button-primary' : '' ) . '">' . esc_html( $libelle ) . '</button></form>';
}

/**
 * La page « La vitesse ».
 */
function er_vitesse_page() {
	$mesures = (array) get_option( 'er_vitesse', array() );
	$lignes  = er_vitesse_par_page( $mesures );
	$noms    = er_vitesse_noms();
	$jusqua  = (int) get_option( 'er_vitesse_jusqua', 0 );
	$actif   = $jusqua > time();

	echo '<div class="wrap er-vitesse"><h1 class="er-vitesse__titre">' . esc_html__( 'La vitesse', 'er-librairie' ) . '</h1>';
	echo '<div class="er-vitesse__etat"><p>';
	if ( $actif ) {
		/* translators: %s : la date de fin de la mesure. */
		echo esc_html( sprintf( __( 'La mesure tourne jusqu’au %s.', 'er-librairie' ), er_vitesse_date( $jusqua ) ) ) . ' ';
	} else {
		echo esc_html__( 'La mesure est arrêtée.', 'er-librairie' ) . ' ';
	}
	if ( $mesures ) {
		$premiere = (int) ( end( $mesures )['t'] ?? time() );
		/* translators: 1 : le nombre de pages ; 2 : la date de la première. */
		echo esc_html( sprintf( _n( '%1$d page mesurée depuis le %2$s.', '%1$d pages mesurées depuis le %2$s.', count( $mesures ), 'er-librairie' ), count( $mesures ), er_vitesse_date( $premiere ) ) );
	} else {
		echo esc_html__( 'Aucune page mesurée pour l’instant : ouvrez quelques pages du back-office, puis revenez.', 'er-librairie' );
	}
	echo '</p><div class="er-vitesse__gestes">'
		. er_vitesse_bouton( 'mesurer', $actif ? __( 'Prolonger de 14 jours', 'er-librairie' ) : __( 'Mesurer pendant 14 jours', 'er-librairie' ), ! $actif )
		. ( $actif ? er_vitesse_bouton( 'arreter', __( 'Arrêter', 'er-librairie' ) ) : '' )
		. ( $mesures ? er_vitesse_bouton( 'effacer', __( 'Effacer les mesures', 'er-librairie' ) ) : '' )
		. '</div></div>';

	if ( ! $lignes ) {
		echo '</div>';
		return;
	}

	$totaux  = array_filter( array_map( fn( $m ) => $m['nav']['total'] ?? 0, $mesures ) );
	$serveur = array_map( fn( $m ) => (int) ( $m['serveur'] ?? 0 ), $mesures );
	echo '<div class="er-vitesse__chiffres">'
		. '<div><p>' . esc_html__( 'À l’écran, en général', 'er-librairie' ) . '</p><b>' . esc_html( er_vitesse_duree( er_vitesse_mediane( $totaux ) ) ) . '</b></div>'
		. '<div><p>' . esc_html__( 'Côté serveur, en général', 'er-librairie' ) . '</p><b>' . esc_html( er_vitesse_duree( er_vitesse_mediane( $serveur ) ) ) . '</b></div>'
		. '<div><p>' . esc_html__( 'La page la plus lente', 'er-librairie' ) . '</p><b>' . esc_html( $lignes[0]['page'] ) . '</b><span>' . esc_html( er_vitesse_duree( $lignes[0]['total'] ?: $lignes[0]['serveur'] ) ) . '</span></div>'
		. '</div>';

	echo '<ul class="er-vitesse__legende">';
	foreach ( $noms as $cle => $nom ) {
		echo '<li><i class="er-vitesse__e er-vitesse__e--' . esc_attr( $cle ) . '"></i>' . esc_html( $nom ) . '</li>';
	}
	echo '<li><i class="er-vitesse__e er-vitesse__e--navigateur"></i>' . esc_html__( 'Le navigateur (feuilles, images, scripts)', 'er-librairie' ) . '</li></ul>';

	echo '<table class="er-vitesse__table"><thead><tr><th>' . esc_html__( 'Page', 'er-librairie' ) . '</th><th>' . esc_html__( 'Ouvertures', 'er-librairie' ) . '</th>'
		. '<th>' . esc_html__( 'À l’écran', 'er-librairie' ) . '</th><th>' . esc_html__( 'Serveur', 'er-librairie' ) . '</th><th>' . esc_html__( 'Requêtes', 'er-librairie' ) . '</th>'
		. '<th>' . esc_html__( 'Mémoire', 'er-librairie' ) . '</th><th class="er-vitesse__ou">' . esc_html__( 'Où part le temps', 'er-librairie' ) . '</th></tr></thead><tbody>';
	$echelle = max( 1, max( array_map( fn( $l ) => max( $l['total'], $l['serveur'] ), $lignes ) ) );
	foreach ( $lignes as $l ) {
		$barre = '';
		foreach ( $l['etapes'] as $cle => $ms ) {
			if ( $ms > 0 ) {
				$barre .= '<i class="er-vitesse__e er-vitesse__e--' . esc_attr( $cle ) . '" style="width:' . esc_attr( round( 100 * $ms / $echelle, 2 ) ) . '%" title="' . esc_attr( $noms[ $cle ] . ' · ' . er_vitesse_duree( $ms ) ) . '"></i>';
			}
		}
		$reste = $l['total'] - $l['serveur'];
		if ( $l['total'] > 0 && $reste > 0 ) {
			$barre .= '<i class="er-vitesse__e er-vitesse__e--navigateur" style="width:' . esc_attr( round( 100 * $reste / $echelle, 2 ) ) . '%" title="' . esc_attr__( 'Le navigateur', 'er-librairie' ) . ' · ' . esc_attr( er_vitesse_duree( $reste ) ) . '"></i>';
		}
		echo '<tr><td class="er-vitesse__page">' . esc_html( $l['page'] ) . '<span>' . esc_html( $l['ecran'] ) . '</span></td><td>' . (int) $l['fois'] . '</td>'
			. '<td class="er-vitesse__fort">' . esc_html( er_vitesse_duree( $l['total'] ) ) . '</td><td>' . esc_html( er_vitesse_duree( $l['serveur'] ) ) . '</td>'
			. '<td>' . (int) $l['requetes'] . '</td><td>' . (int) $l['memoire'] . ' Mo</td><td class="er-vitesse__ou"><span class="er-vitesse__barre">' . $barre . '</span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- la barre est échappée plus haut.
	}
	echo '</tbody></table>';

	echo '<h2 class="er-vitesse__sous">' . esc_html__( 'Le rapport à copier', 'er-librairie' ) . '</h2>'
		. '<p class="er-vitesse__note">' . esc_html__( 'À coller dans une conversation avec Claude, ou à envoyer à l’hébergeur.', 'er-librairie' ) . '</p>'
		. '<textarea class="er-vitesse__rapport" readonly rows="12" onclick="this.select()">' . esc_textarea( er_vitesse_rapport( $lignes, count( $mesures ) ) ) . '</textarea></div>';
}
