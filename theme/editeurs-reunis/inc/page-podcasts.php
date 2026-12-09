<?php
/**
 * La page « Nos podcasts » (/centre-culturel/podcasts/) : la planche « PC2 · Dans l'aplat, la suite dessous » du
 * canevas, page « Les podcasts sur le site », retenue le 3 décembre 2026 (« ok code PC2 », André).
 *
 * Sous l'en-tête et le sous-menu du centre, l'aplat noir : le fil, le titre, puis le pré-choix, les pochettes en grand
 * de ce qu'on peut écouter (chaque série de podcasts, puis les conférences, c'est-à-dire les rencontres enregistrées).
 * Celle qu'on a choisie reste pleine, soulignée d'un trait blanc ; les autres pâlissent. Dessous, sur le fond doux, ce
 * qu'on a choisi, sans changer de page :
 * - une série : son titre, la phrase de sa pochette et son générique (la description de la série), « Écouter depuis
 *   le début », le livre dont elle parle ; à droite, ses épisodes en table des matières (le numéro en grand chiffre
 *   Garamond, la date et la durée au-dessus du titre, le rond « Écouter ») ;
 * - les conférences : la date en grand (le jour, puis le mois et l'année), le titre, qui parlait ; les neuf dernières,
 *   puis « Les conférences plus anciennes ». Elles mènent à leur rencontre, à « Revoir, réécouter ».
 * Sans JavaScript, tout est affiché, l'un sous l'autre, et les pochettes mènent à leur partie de la page.
 *
 * Ce que l'équipe règle dans Vidéos et podcasts › Séries : la pochette de chaque série (carrée), la description (la
 * première ligne : la phrase ; les suivantes : le générique, « Réalisation : César Forget »), les livres liés (leurs
 * références) et l'ordre sur la page. Sans pochette, une pochette typographique, dans le dessin des pochettes du centre.
 *
 * Écrite sur la page par patterns/redige-podcasts.php (le code court [er_page_podcasts]), avec le gabarit
 * templates/page-ecoute.html ; les styles : assets/css/50-page-podcasts.css ; le choix sans recharger la page et « Les
 * conférences plus anciennes » : assets/js/page-podcasts.js.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * Combien de conférences avant « Les conférences plus anciennes ».
 */
const ER_PC_D_ABORD = 9;

/* Les réglages d'une série ----------------------------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		if ( ! taxonomy_exists( 'er_serie' ) ) {
			return;
		}
		foreach ( array( 'er_pochette', 'er_ordre', 'er_livres' ) as $cle ) {
			register_term_meta(
				'er_serie',
				$cle,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => function () {
						return current_user_can( 'manage_categories' );
					},
				)
			);
		}
	},
	20
);

/**
 * Les champs d'une série, dans son écran de modification.
 *
 * @param WP_Term $terme La série.
 */
function er_pc_champs_serie( $terme ) {
	$pochette = (int) get_term_meta( $terme->term_id, 'er_pochette', true );
	$apercu   = $pochette ? wp_get_attachment_image( $pochette, 'thumbnail', false, array( 'style' => 'display:block;width:120px;height:120px;object-fit:cover' ) ) : '';
	wp_nonce_field( 'er_pc_serie', 'er_pc_jeton' );
	echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Pochette', 'editeurs-reunis' ) . '</th><td class="er-pc-champ-pochette">'
		. '<input type="hidden" name="er_pochette" value="' . esc_attr( $pochette ? (string) $pochette : '' ) . '">'
		. '<div class="er-pc-apercu">' . $apercu . '</div>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image.
		. '<p><button type="button" class="button er-pc-choisir">' . esc_html__( 'Choisir une image', 'editeurs-reunis' ) . '</button> '
		. '<button type="button" class="button-link er-pc-oter">' . esc_html__( 'Retirer', 'editeurs-reunis' ) . '</button></p>'
		. '<p class="description">' . esc_html__( 'Carrée, 1 400 px de côté au moins. Elle s’affiche en grand sur la page « Nos podcasts ».', 'editeurs-reunis' ) . '</p></td></tr>';
	echo '<tr class="form-field"><th scope="row"><label for="er_livres">' . esc_html__( 'Livres liés', 'editeurs-reunis' ) . '</label></th><td>'
		. '<input type="text" id="er_livres" name="er_livres" value="' . esc_attr( (string) get_term_meta( $terme->term_id, 'er_livres', true ) ) . '">'
		. '<p class="description">' . esc_html__( 'Leurs références (ou identifiants), séparées par des virgules : le livre dont parle la série.', 'editeurs-reunis' ) . '</p></td></tr>';
	echo '<tr class="form-field"><th scope="row"><label for="er_ordre">' . esc_html__( 'Ordre sur la page des podcasts', 'editeurs-reunis' ) . '</label></th><td>'
		. '<input type="number" min="0" step="1" id="er_ordre" name="er_ordre" value="' . esc_attr( (string) get_term_meta( $terme->term_id, 'er_ordre', true ) ) . '" style="width:6em">'
		. '<p class="description">' . esc_html__( '1 pour la première pochette. La description de la série : sa première ligne est la phrase de la pochette ; les suivantes, le générique (« Réalisation : … »).', 'editeurs-reunis' ) . '</p></td></tr>';
}
add_action( 'er_serie_edit_form_fields', 'er_pc_champs_serie' );

add_action(
	'edited_er_serie',
	function ( $id ) {
		if ( ! isset( $_POST['er_pc_jeton'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['er_pc_jeton'] ) ), 'er_pc_serie' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$pochette = isset( $_POST['er_pochette'] ) ? absint( $_POST['er_pochette'] ) : 0;
		$pochette ? update_term_meta( $id, 'er_pochette', (string) $pochette ) : delete_term_meta( $id, 'er_pochette' );
		$livres = isset( $_POST['er_livres'] ) ? sanitize_text_field( wp_unslash( $_POST['er_livres'] ) ) : '';
		'' !== $livres ? update_term_meta( $id, 'er_livres', $livres ) : delete_term_meta( $id, 'er_livres' );
		$ordre = isset( $_POST['er_ordre'] ) && '' !== $_POST['er_ordre'] ? (string) absint( $_POST['er_ordre'] ) : '';
		'' !== $ordre ? update_term_meta( $id, 'er_ordre', $ordre ) : delete_term_meta( $id, 'er_ordre' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( 'term.php' !== $ecran || ! isset( $_GET['taxonomy'] ) || 'er_serie' !== $_GET['taxonomy'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- l'écran seulement.
			return;
		}
		wp_enqueue_media();
		$titre  = esc_js( __( 'La pochette de la série', 'editeurs-reunis' ) );
		$bouton = esc_js( __( 'Prendre cette image', 'editeurs-reunis' ) );
		wp_add_inline_script(
			'media-editor',
			"jQuery( function ( $ ) {
				var td = $( '.er-pc-champ-pochette' ), champ = td.find( 'input' ), apercu = td.find( '.er-pc-apercu' );
				td.on( 'click', '.er-pc-choisir', function () {
					var cadre = wp.media( { title: '{$titre}', multiple: false, library: { type: 'image' }, button: { text: '{$bouton}' } } );
					cadre.on( 'select', function () {
						var t = cadre.state().get( 'selection' ).first().toJSON();
						var u = t.sizes && t.sizes.thumbnail ? t.sizes.thumbnail.url : t.url;
						champ.val( t.id );
						apercu.html( $( '<img>', { src: u, alt: '' } ).css( { display: 'block', width: '120px', height: '120px', objectFit: 'cover' } ) );
					} );
					cadre.open();
				} );
				td.on( 'click', '.er-pc-oter', function () { champ.val( '' ); apercu.empty(); } );
			} );"
		);
	}
);

/**
 * Ce que disent les deux pochettes du centre, posé une fois dans les séries (3 déc. 2026, les pochettes envoyées par
 * André) : la phrase, le générique, l'ordre, le livre. Rien de ce que l'équipe a déjà rempli n'est touché.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'er_pc_series_semees' ) || ! taxonomy_exists( 'er_serie' ) ) {
			return;
		}
		$voulues = array(
			'secrets de l archipel du goulag' => array(
				'description' => 'Une série pour comprendre les mystères d’un livre hors du commun.',
				'ordre'       => '1',
			),
			'a livre ouvert'                  => array(
				'description' => "Une traversée de l’Archipel.\nRéalisation : César Forget\nChoix des textes et lecture : Grégoire Lopoukhine\nMusique : Guillaume Revillon",
				'ordre'       => '2',
			),
		);
		$livre   = function_exists( 'wc_get_product_id_by_sku' ) ? wc_get_product_id_by_sku( 'WIX-8D957D9A' ) : 0; // L'Archipel du Goulag.
		$trouves = 0;
		foreach ( get_terms(
			array(
				'taxonomy'   => 'er_serie',
				'hide_empty' => false,
			)
		) as $terme ) {
			$cle = er_pc_cle( $terme->name );
			foreach ( $voulues as $morceau => $v ) {
				if ( false === strpos( $cle, $morceau ) ) {
					continue;
				}
				++$trouves;
				if ( '' === trim( (string) $terme->description ) ) {
					wp_update_term( $terme->term_id, 'er_serie', array( 'description' => $v['description'] ) );
				}
				if ( '' === (string) get_term_meta( $terme->term_id, 'er_ordre', true ) ) {
					update_term_meta( $terme->term_id, 'er_ordre', $v['ordre'] );
				}
				if ( $livre && '' === (string) get_term_meta( $terme->term_id, 'er_livres', true ) ) {
					update_term_meta( $terme->term_id, 'er_livres', 'WIX-8D957D9A' );
				}
			}
		}
		if ( $trouves >= 2 ) {
			update_option( 'er_pc_series_semees', 1, false );
		}
	},
	50
);

/**
 * Un nom comparable : sans accents ni ponctuation, en bas de casse (« Les Secrets de l’Archipel » → « les secrets de l
 * archipel »).
 *
 * @param string $nom Le nom.
 */
function er_pc_cle( $nom ) {
	$nom = strtolower( remove_accents( html_entity_decode( (string) $nom, ENT_QUOTES, 'UTF-8' ) ) );
	return trim( preg_replace( '/[^a-z0-9]+/', ' ', $nom ) );
}

/* Les données ----------------------------------------------------------------------------------------------------- */

/**
 * Les séries de podcasts, dans l'ordre de la page : [ [ terme, épisodes ] ].
 */
function er_pc_series() {
	$q      = new WP_Query(
		array(
			'post_type'      => 'er_media',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => 'er_genre', 'value' => 'podcast' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$series = array();
	foreach ( $q->posts as $p ) {
		$termes = wp_get_post_terms( $p->ID, 'er_serie' );
		if ( ! $termes || is_wp_error( $termes ) ) {
			continue; // Un épisode sans série n'a pas de pochette à lui : il reste sur sa page.
		}
		$t = $termes[0];
		if ( ! isset( $series[ $t->term_id ] ) ) {
			$series[ $t->term_id ] = array(
				'terme'    => $t,
				'episodes' => array(),
			);
		}
		$series[ $t->term_id ]['episodes'][] = $p;
	}
	foreach ( $series as &$s ) {
		usort(
			$s['episodes'],
			function ( $a, $b ) {
				$na = er_pc_numero( $a );
				$nb = er_pc_numero( $b );
				return $na !== $nb ? $na <=> $nb : strcmp( $a->post_date, $b->post_date );
			}
		);
	}
	unset( $s );
	uasort(
		$series,
		function ( $a, $b ) {
			$oa = (string) get_term_meta( $a['terme']->term_id, 'er_ordre', true );
			$ob = (string) get_term_meta( $b['terme']->term_id, 'er_ordre', true );
			$oa = '' === $oa ? PHP_INT_MAX : (int) $oa;
			$ob = '' === $ob ? PHP_INT_MAX : (int) $ob;
			return $oa !== $ob ? $oa <=> $ob : strnatcasecmp( $a['terme']->name, $b['terme']->name );
		}
	);
	return array_values( $series );
}

/**
 * Le titre d'un épisode, coupé en deux : son numéro (« Épisode 3 : », « Episode 1 – ») et le reste.
 *
 * @param WP_Post $p L'épisode.
 * @return array{0:int,1:string} [ numéro ou 0, titre sans le numéro ].
 */
function er_pc_titre_coupe( $p ) {
	$titre = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '/^\s*[ÉEé]pisode[\s\x{00A0}]+(\d+)[\s\x{00A0}\x{202F}]*[:–—-][\s\x{00A0}\x{202F}]*(.+)$/u', $titre, $m ) ) {
		return array( (int) $m[1], trim( $m[2] ) );
	}
	return array( 0, $titre );
}

/**
 * La première lettre en capitale : « Décembre 2026 » (les libellés ne sont plus en capitales depuis le passage à
 * l'Inter, 9 déc. 2026).
 *
 * @param string $t Le texte.
 */
function er_pc_majuscule( $t ) {
	return mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 );
}

/**
 * Le numéro d'un épisode (0 sans numéro).
 *
 * @param WP_Post $p L'épisode.
 */
function er_pc_numero( $p ) {
	return er_pc_titre_coupe( $p )[0];
}

/**
 * La description d'une série : la phrase (la première ligne) et le générique (les suivantes, « Rôle : nom »).
 *
 * @param WP_Term $terme La série.
 * @return array{phrase:string,generique:array}
 */
function er_pc_description( $terme ) {
	$lignes = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', wp_strip_all_tags( (string) $terme->description ) ) ) ) );
	$phrase = $lignes ? array_shift( $lignes ) : '';
	$gen    = array();
	foreach ( $lignes as $l ) {
		$morceaux = preg_split( '/\s*[:|]\s*/u', $l, 2 );
		$gen[]    = 2 === count( $morceaux ) ? $morceaux : array( '', $l );
	}
	return array(
		'phrase'    => $phrase,
		'generique' => $gen,
	);
}

/**
 * Les livres liés d'une série : leurs identifiants.
 *
 * @param WP_Term $terme La série.
 * @return int[]
 */
function er_pc_livres( $terme ) {
	$ids = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', (string) get_term_meta( $terme->term_id, 'er_livres', true ) ) ) ) as $ref ) {
		$id = ctype_digit( $ref ) ? (int) $ref : ( function_exists( 'wc_get_product_id_by_sku' ) ? wc_get_product_id_by_sku( $ref ) : 0 );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/* Le dessin ------------------------------------------------------------------------------------------------------- */

/**
 * Des ondes dessinées (toujours les mêmes pour une graine), pour les pochettes typographiques.
 *
 * @param int $graine La graine.
 * @param int $n      Le nombre de barres.
 */
function er_pc_ondes( $graine, $n = 64 ) {
	$barres = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$v       = 0.5 + 0.5 * abs( sin( $i * 0.7 + $graine ) * cos( $i * 0.23 + $graine * 1.7 ) );
		$v      *= 0.55 + 0.45 * abs( sin( $i * 2.1 + $graine * 0.3 ) );
		$h       = max( 4, round( $v * 100 ) );
		$barres .= '<rect x="' . ( $i * 10 + 2.5 ) . '" y="' . ( ( 100 - $h ) / 2 ) . '" width="5" height="' . $h . '"/>';
	}
	return '<svg class="er-pc-ondes" viewBox="0 0 ' . ( $n * 10 ) . ' 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $barres . '</svg>';
}

/**
 * Une pochette : l'image de la série, sinon une pochette typographique (le titre en capitales grasses, une ligne en
 * capitales espacées, le logo seul, en grand : pas de déclinaison « Podcasts », André, 3 déc. 2026).
 *
 * @param string $titre  Le titre.
 * @param string $ligne  La ligne sous le titre.
 * @param int    $image  L'image (identifiant), ou 0.
 * @param string $classe Une classe de plus (la couleur).
 * @param int    $graine Pour les ondes.
 */
function er_pc_pochette( $titre, $ligne, $image, $classe, $graine ) {
	if ( $image ) {
		$img = wp_get_attachment_image(
			$image,
			'large',
			false,
			array(
				'alt'      => '',
				'sizes'    => '(max-width: 781px) 260px, 31vw',
				'decoding' => 'async',
			)
		);
		if ( $img ) {
			return '<span class="er-pc-pochette">' . $img . '</span>';
		}
	}
	return '<span class="er-pc-pochette er-pc-pochette-texte ' . esc_attr( $classe ) . '" aria-hidden="true">' . er_pc_ondes( $graine )
		. '<span class="er-pc-pt-bas"><span class="er-pc-pt-titre">' . esc_html( $titre ) . '</span>'
		. ( '' !== $ligne ? '<span class="er-pc-pt-ligne">' . esc_html( $ligne ) . '</span>' : '' )
		. '<span class="er-pc-pt-logo">' . esc_html_x( 'Centre Soljenitsyne', 'logo en Garamond', 'editeurs-reunis' ) . '</span></span></span>';
}

/**
 * Le rond « Écouter ».
 *
 * @param string $lien   Où il mène.
 * @param string $titre  Ce qu'on écoute (pour les lecteurs d'écran).
 * @param string $ecoute « série|épisode » quand l'épisode se joue sur place (inc/ecoute.php) ; '' sinon.
 */
function er_pc_rond( $lien, $titre, $ecoute = '' ) {
	return '<a class="er-pc-rond" href="' . esc_url( $lien ) . '"' . ( '' !== $ecoute ? ' data-ec="' . esc_attr( $ecoute ) . '"' : '' ) . ' aria-label="' . esc_attr( sprintf( /* translators: %s: un titre. */ __( 'Écouter : %s', 'editeurs-reunis' ), $titre ) ) . '">'
		. '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></svg></a>';
}

/**
 * Une entrée du pré-choix : la pochette en grand, le titre, la phrase, « Écouter ».
 *
 * @param string $ancre   L'identifiant de sa partie.
 * @param string $titre   Le titre.
 * @param string $phrase  La phrase.
 * @param string $pochette La pochette (HTML).
 * @param bool   $premier La première (choisie d'abord).
 */
function er_pc_choix( $ancre, $titre, $phrase, $pochette, $premier ) {
	return '<li class="er-pc-choix' . ( $premier ? ' est-choisi' : '' ) . '">'
		. '<a class="er-pc-choix-lien" href="#' . esc_attr( $ancre ) . '" id="er-pc-choix-' . esc_attr( $ancre ) . '" aria-controls="' . esc_attr( $ancre ) . '"' . ( $premier ? ' aria-current="true"' : '' ) . '>'
		. $pochette
		. '<span class="er-pc-choix-titre">' . er_titre_oeuvres( esc_html( $titre ) ) . '</span>'
		. ( '' !== $phrase ? '<span class="er-pc-choix-phrase">' . esc_html( $phrase ) . '</span>' : '' )
		. '<span class="er-pc-choix-ecouter">' . esc_html__( 'Écouter', 'editeurs-reunis' ) . '</span>'
		. '</a></li>';
}

/**
 * Le livre dont parle une série : sa couverture, le titre en italique, l'auteur ; sans prix (on n'est pas dans la
 * librairie, André, 2 déc. 2026).
 *
 * @param int $id Le livre.
 */
function er_pc_livre( $id ) {
	$auteurs = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
	$image   = get_the_post_thumbnail(
		$id,
		'medium',
		array(
			'alt'      => '',
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	);
	$lien    = get_permalink( $id );
	return '<div class="er-pc-livre">'
		. ( $image ? '<a class="er-pc-livre-couv" href="' . esc_url( $lien ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>' : '' )
		. '<div><p class="er-pc-livre-sur">' . esc_html__( 'Le livre', 'editeurs-reunis' ) . '</p>'
		. '<p class="er-pc-livre-titre"><a href="' . esc_url( $lien ) . '">' . esc_html( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) ) . '</a></p>'
		. ( $auteurs && ! is_wp_error( $auteurs ) ? '<p class="er-pc-livre-auteur">' . esc_html( implode( ', ', $auteurs ) ) . '</p>' : '' )
		. '<p class="er-pc-livre-voir"><a href="' . esc_url( $lien ) . '">' . esc_html__( 'Voir le livre', 'editeurs-reunis' ) . '</a></p></div></div>';
}

/**
 * La partie d'une série : à gauche son titre, sa phrase, son générique, le début, le livre ; à droite ses épisodes.
 *
 * @param array  $s     [ terme, épisodes ].
 * @param string $ancre Son identifiant.
 */
function er_pc_volet_serie( $s, $ancre ) {
	$terme = $s['terme'];
	$desc  = er_pc_description( $terme );
	$eps   = $s['episodes'];
	// Une date commune à tous les épisodes est celle de leur import, pas de leur parution : on ne la dit pas.
	$dates = array_unique( array_map( fn( $p ) => get_the_date( 'Y-m-d', $p ), $eps ) );
	$dater = count( $eps ) < 2 || count( $dates ) > 1;

	$gen = '';
	foreach ( $desc['generique'] as list( $role, $nom ) ) {
		$gen .= '<li>' . ( '' !== $role ? '<span class="er-pc-role">' . esc_html( $role ) . '</span> ' : '' ) . '<span class="er-pc-nom">' . esc_html( $nom ) . '</span></li>';
	}
	$livres = '';
	foreach ( array_slice( er_pc_livres( $terme ), 0, 1 ) as $id ) {
		$livres .= er_pc_livre( $id );
	}
	$gauche = '<div class="er-pc-gauche">'
		. '<p class="er-pc-sur">' . esc_html__( 'La série', 'editeurs-reunis' ) . '</p>'
		. '<h2 class="er-pc-h2">' . er_titre_oeuvres( esc_html( $terme->name ) ) . '</h2>'
		. ( '' !== $desc['phrase'] ? '<p class="er-pc-phrase">' . esc_html( $desc['phrase'] ) . '</p>' : '' )
		. ( '' !== $gen ? '<ul class="er-pc-generique">' . $gen . '</ul>' : '' )
		. ( $eps ? '<p class="er-pc-liens"><a href="' . esc_url( get_permalink( $eps[0] ) ) . '"' . ( function_exists( 'er_ec_source' ) && er_ec_source( $eps[0]->ID ) ? ' data-ec="' . esc_attr( $terme->slug . '|' . $eps[0]->ID ) . '"' : '' ) . '>' . esc_html__( 'Écouter depuis le début', 'editeurs-reunis' ) . '</a></p>' : '' )
		. '</div>';

	$lignes = '';
	foreach ( $eps as $i => $p ) {
		list( $n, $titre ) = er_pc_titre_coupe( $p );
		$n       = $n ? $n : $i + 1;
		$sur     = array();
		if ( $dater ) {
			$sur[] = get_the_date( __( 'j F Y', 'editeurs-reunis' ), $p );
		}
		$duree = (int) get_post_meta( $p->ID, 'er_duree', true );
		if ( $duree ) {
			/* translators: %d: une durée en minutes. */
			$sur[] = sprintf( __( '%d min', 'editeurs-reunis' ), $duree );
		}
		$chapo   = has_excerpt( $p ) ? er_pv_fines( wp_kses( $p->post_excerpt, array( 'em' => array() ) ) ) : '';
		$html_t  = er_pv_fines( er_titre_oeuvres( esc_html( $titre ) ) );
		$lien    = get_permalink( $p );
		$ecoute  = function_exists( 'er_ec_source' ) && er_ec_source( $p->ID ) ? $terme->slug . '|' . $p->ID : '';
		$lignes .= '<li class="er-pc-ligne" data-ec-ligne="' . (int) $p->ID . '">'
			. '<span class="er-pc-num" aria-hidden="true">' . (int) $n . '</span>'
			. '<div class="er-pc-ligne-texte">'
			. ( $sur ? '<p class="er-pc-ligne-sur">' . esc_html( implode( ' · ', $sur ) ) . '</p>' : '' )
			/* translators: %d: un numéro d'épisode. */
			. '<h3 class="er-pc-ligne-titre"><a href="' . esc_url( $lien ) . '"><span class="screen-reader-text">' . esc_html( sprintf( __( 'Épisode %d : ', 'editeurs-reunis' ), $n ) ) . '</span>' . $html_t . '</a></h3>'
			. ( '' !== $chapo ? '<p class="er-pc-ligne-chapo">' . $chapo . '</p>' : '' )
			. '</div>'
			. er_pc_rond( $lien, wp_strip_all_tags( $titre ), $ecoute )
			. '</li>';
	}
	return '<section class="er-pc-volet" id="' . esc_attr( $ancre ) . '" aria-labelledby="er-pc-choix-' . esc_attr( $ancre ) . '"><div class="er-pc-grille">'
		. $gauche . '<ol class="er-pc-tdm">' . $lignes . '</ol>'
		// Le livre : sous la colonne de gauche à l'ordinateur, après les épisodes au téléphone.
		. ( '' !== $livres ? '<div class="er-pc-livres">' . $livres . '</div>' : '' )
		. '</div></section>';
}

/**
 * La partie des conférences : les rencontres enregistrées, la plus récente d'abord.
 *
 * @param WP_Post[] $rencontres Les rencontres.
 * @param string    $ancre      Son identifiant.
 */
function er_pc_volet_conferences( $rencontres, $ancre ) {
	$lignes = '';
	foreach ( $rencontres as $i => $r ) {
		$debut = function_exists( 'er_evt_date' ) ? er_evt_date( $r->ID ) : null;
		$noms  = wp_get_post_terms( $r->ID, 'er_intervenant', array( 'fields' => 'names' ) );
		$avec  = $noms && ! is_wp_error( $noms ) ? sprintf( /* translators: %s: des noms. */ __( 'Avec %s', 'editeurs-reunis' ), er_pv_noms( $noms ) ) : '';
		$lien  = get_permalink( $r ) . '#revoir';
		$titre = html_entity_decode( get_the_title( $r ), ENT_QUOTES, 'UTF-8' );
		$date  = '';
		if ( $debut ) {
			$fuseau = function_exists( 'er_evt_fuseau' ) ? er_evt_fuseau() : null;
			$date   = '<span class="er-pc-date"><span class="er-pc-jour">' . esc_html( wp_date( 'j', $debut->getTimestamp(), $fuseau ) ) . '</span>'
				. '<span class="er-pc-mois">' . esc_html( er_pc_majuscule( wp_date( 'F Y', $debut->getTimestamp(), $fuseau ) ) ) . '</span></span>';
		}
		$lignes .= '<li class="er-pc-ligne er-pc-ligne-conf' . ( $i >= ER_PC_D_ABORD ? ' est-en-reserve' : '' ) . '">'
			. ( '' !== $date ? $date : '<span class="er-pc-date"></span>' )
			. '<div class="er-pc-ligne-texte">'
			. ( '' !== $avec ? '<p class="er-pc-ligne-avec">' . esc_html( $avec ) . '</p>' : '' )
			. '<h3 class="er-pc-ligne-titre"><a href="' . esc_url( $lien ) . '">' . er_pv_fines( er_titre_oeuvres( esc_html( $titre ) ) ) . '</a></h3>'
			. '</div>'
			. er_pc_rond( $lien, $titre )
			. '</li>';
	}
	$n      = count( $rencontres );
	$gauche = '<div class="er-pc-gauche">'
		. '<p class="er-pc-sur">' . esc_html__( 'Les rencontres du centre', 'editeurs-reunis' ) . '</p>'
		. '<h2 class="er-pc-h2">' . esc_html__( 'Les conférences', 'editeurs-reunis' ) . '</h2>'
		. '<p class="er-pc-phrase">' . esc_html__( 'Les rencontres du centre, à réécouter.', 'editeurs-reunis' ) . '</p>'
		. '<p class="er-pc-liens"><a href="' . esc_url( er_lien( 'centre-culturel/evenements/' ) ) . '">' . esc_html__( 'Les prochaines rencontres', 'editeurs-reunis' ) . '</a></p>'
		. '</div>';
	return '<section class="er-pc-volet er-pc-volet-conf" id="' . esc_attr( $ancre ) . '" aria-labelledby="er-pc-choix-' . esc_attr( $ancre ) . '"><div class="er-pc-grille">'
		. $gauche . '<div class="er-pc-droite"><ol class="er-pc-tdm" id="er-pc-liste-conferences">' . $lignes . '</ol>'
		. ( $n > ER_PC_D_ABORD ? '<p class="er-pc-tout"><button type="button" class="er-pc-tout-bouton" aria-controls="er-pc-liste-conferences" aria-expanded="false" hidden>' . esc_html__( 'Les conférences plus anciennes', 'editeurs-reunis' ) . '</button></p>' : '' )
		. '</div></div></section>';
}

/**
 * La page.
 */
function er_page_podcasts() {
	$series     = er_pc_series();
	$rencontres = function_exists( 'er_media_rencontres' ) ? er_media_rencontres( '' ) : array();
	if ( ! $series && ! $rencontres ) {
		return '';
	}
	$choix  = '';
	$volets = '';
	foreach ( $series as $i => $s ) {
		$t       = $s['terme'];
		$ancre   = 'serie-' . $t->slug;
		$desc    = er_pc_description( $t );
		$choix  .= er_pc_choix( $ancre, $t->name, $desc['phrase'], er_pc_pochette( $t->name, $desc['phrase'], (int) get_term_meta( $t->term_id, 'er_pochette', true ), 'er-pc-pt-noir', $i + 3 ), 0 === $i );
		$volets .= er_pc_volet_serie( $s, $ancre );
	}
	if ( $rencontres ) {
		$phrase  = __( 'Les rencontres du centre, à réécouter.', 'editeurs-reunis' );
		$choix  .= er_pc_choix( 'conferences', __( 'Les conférences', 'editeurs-reunis' ), $phrase, er_pc_pochette( __( 'Les conférences', 'editeurs-reunis' ), __( 'Les rencontres, à réécouter', 'editeurs-reunis' ), 0, 'er-pc-pt-nuit', 2 ), ! $series );
		$volets .= er_pc_volet_conferences( $rencontres, 'conferences' );
	}

	// Le sous-menu du centre, comme sur la page d'un Reel.
	$entrees = array();
	foreach ( ( function_exists( 'er_pages_des_maisons' ) ? er_pages_des_maisons()['centre'] : array() ) as $chemin => $libelle ) {
		$entrees[] = array(
			'texte'   => $libelle,
			'lien'    => er_lien( $chemin ),
			'courant' => 'centre-culturel/podcasts/' === $chemin,
		);
	}
	$bande = function_exists( 'er_bande_page' ) ? er_bande_page(
		array(
			'maison'  => 'centre',
			'nom'     => __( 'Nos podcasts', 'editeurs-reunis' ),
			'entrees' => $entrees,
			'libelle' => __( 'Le centre culturel', 'editeurs-reunis' ),
		)
	) : '';

	return $bande . '<div class="er-pc alignfull">'
		. '<section class="er-pc-aplat">'
		. do_blocks( '<!-- wp:editeurs-reunis/fil {"bande":false} /-->' )
		. '<h1 class="er-pc-h1">' . esc_html( html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ) ) . '</h1>'
		. '<ul class="er-pc-choix-liste" aria-label="' . esc_attr__( 'Que voulez-vous écouter ?', 'editeurs-reunis' ) . '">' . $choix . '</ul>'
		. '</section>'
		. $volets
		// Les épisodes, pour la barre d'écoute (inc/ecoute.php, assets/js/ecoute.js).
		. ( function_exists( 'er_ec_donnees' ) && $series ? '<script type="application/json" id="er-ec-donnees">' . wp_json_encode( er_ec_donnees( $series ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' : '' )
		. '</div>';
}
add_shortcode( 'er_page_podcasts', 'er_page_podcasts' );
