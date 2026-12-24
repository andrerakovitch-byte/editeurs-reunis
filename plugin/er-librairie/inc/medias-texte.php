<?php
/**
 * Le texte d'un podcast (3 déc. 2026, planches « PE5 » et « PE7 » du canevas « Les podcasts sur le site ») : la
 * transcription de l'épisode, au format des Reels (er_media_texte_minute()), pour le gros plan de la page d'un épisode
 * (le thème : inc/gros-plan.php).
 *
 * Dans la fiche de l'épisode, on colle le fichier de sous-titres que donne un outil de transcription automatique (SRT
 * ou WebVTT), ou le JSON des Reels. À l'enregistrement, les sous-titres sont recousus en phrases (un sous-titre coupe
 * souvent une phrase en deux), les paragraphes posés aux silences, et les personnes et les livres nommés repérés : les
 * auteurs du site, nommés en entier, et les livres liés à la série de l'épisode. Le texte ne s'affiche qu'une fois la
 * case « relu » cochée (er_texte_relu).
 *
 * Un paquet peut aussi apporter ce texte (medias.php, er_media_completer_episode()), déjà coupé en répliques et calé sur
 * la voix : un WebVTT dont la première ligne est « WEBVTT - répliques » (24 déc. 2026, « Les podcasts à livre ouvert »).
 * Dans la fiche, on y corrige un mot sans déplacer le reste.
 *
 * @package er-librairie
 */

/**
 * Un temps de sous-titre (« 00:01:02,500 », « 01:02.5 ») en secondes.
 *
 * @param string $t Le temps.
 */
function er_media_texte_seconde( $t ) {
	$morceaux = array_map( 'floatval', explode( ':', str_replace( ',', '.', trim( $t ) ) ) );
	$s        = 0.0;
	foreach ( $morceaux as $m ) {
		$s = $s * 60 + $m;
	}
	return round( $s, 2 );
}

/**
 * Lit une transcription : un fichier SRT ou WebVTT, ou le JSON des Reels.
 *
 * Les sous-titres se recousent en phrases : une phrase finit sur « . ? ! … » (même suivi de « » » ou d'une
 * parenthèse), ou au bout de 60 mots. Un paragraphe commence après un silence d'au moins 1,5 seconde entre deux
 * phrases, ou après six phrases.
 *
 * Un WebVTT « répliques » garde sa coupe : un sous-titre, une réplique ; « NOTE paragraphe » ouvre un paragraphe.
 *
 * @param string $source Ce qu'on a collé.
 * @return array{cues:array,paragraphes:array,notes:array}|null Les phrases ({ a, fin, fr }), les débuts de
 *                                                                paragraphe, les notes (vides) ; null si rien.
 */
function er_media_texte_lire( $source ) {
	$source = trim( str_replace( array( "\r\n", "\r", "\xEF\xBB\xBF" ), array( "\n", "\n", '' ), (string) $source ) );
	if ( '' === $source ) {
		return null;
	}
	if ( '{' === $source[0] ) {
		$json = json_decode( $source, true );
		if ( ! is_array( $json ) || empty( $json['cues'] ) || ! is_array( $json['cues'] ) ) {
			return null;
		}
		return array(
			'cues'        => array_values( $json['cues'] ),
			'paragraphes' => isset( $json['paragraphes'] ) && is_array( $json['paragraphes'] ) ? array_map( 'intval', $json['paragraphes'] ) : array( 0 ),
			'notes'       => isset( $json['notes'] ) && is_array( $json['notes'] ) ? $json['notes'] : array(),
		);
	}

	// Les sous-titres : un temps « début --> fin », puis le texte jusqu'à la ligne vide.
	$coupe = (bool) preg_match( '/^WEBVTT[^\n]*r[ée]pliques/iu', $source );
	$ouvre = false;
	$sous  = array();
	foreach ( preg_split( '/\n{2,}/', $source ) as $bloc ) {
		if ( $coupe && preg_match( '/^\s*NOTE\s+paragraphe\s*$/iu', $bloc ) ) {
			$ouvre = true;
			continue;
		}
		$lignes = explode( "\n", trim( $bloc ) );
		$texte  = array();
		$debut  = null;
		$fin    = null;
		foreach ( $lignes as $ligne ) {
			if ( null === $debut && preg_match( '/^\s*((?:\d+:)?\d{1,2}:\d{2}(?:[.,]\d+)?)\s*-->\s*((?:\d+:)?\d{1,2}:\d{2}(?:[.,]\d+)?)/', $ligne, $m ) ) {
				$debut = er_media_texte_seconde( $m[1] );
				$fin   = er_media_texte_seconde( $m[2] );
			} elseif ( null !== $debut && '' !== trim( $ligne ) ) {
				$texte[] = trim( wp_strip_all_tags( $ligne ) );
			}
		}
		// Les espaces insécables du fichier restent : un « ? » ou un « » » ne commence pas une ligne.
		$texte = trim( preg_replace( '/[ \t]+/', ' ', implode( ' ', $texte ) ) );
		if ( null !== $debut && '' !== $texte ) {
			$sous[] = array( $debut, $fin, $texte, $ouvre );
			$ouvre  = false;
		}
	}
	if ( ! $sous ) {
		return null;
	}

	// Déjà coupé et calé sur la voix : tel quel.
	if ( $coupe ) {
		$phrases     = array();
		$paragraphes = array( 0 );
		foreach ( $sous as $i => list( $debut, $fin, $texte, $nouveau ) ) {
			$phrases[] = array(
				'a'   => $debut,
				'fin' => $fin,
				'fr'  => $texte,
			);
			if ( $nouveau && $i > 0 ) {
				$paragraphes[] = $i;
			}
		}
		return array(
			'cues'        => $phrases,
			'paragraphes' => $paragraphes,
			'notes'       => array(),
		);
	}

	// Recoudre en phrases.
	$phrases = array();
	$cours   = null;
	foreach ( $sous as list( $debut, $fin, $texte ) ) {
		if ( null === $cours ) {
			$cours = array(
				'a'   => $debut,
				'fin' => $fin,
				'fr'  => $texte,
			);
		} else {
			$cours['fin'] = $fin;
			$cours['fr'] .= ' ' . $texte;
		}
		$finie = preg_match( '/[.?!…][»”"’)\]]*$/u', $cours['fr'] ) || count( preg_split( '/\s+/u', $cours['fr'] ) ) >= 60;
		if ( $finie ) {
			$phrases[] = $cours;
			$cours     = null;
		}
	}
	if ( null !== $cours ) {
		$phrases[] = $cours;
	}

	// Les paragraphes : aux silences, ou toutes les six phrases.
	$paragraphes = array( 0 );
	$depuis      = 0;
	foreach ( $phrases as $i => $p ) {
		if ( 0 === $i ) {
			continue;
		}
		$silence = $p['a'] - $phrases[ $i - 1 ]['fin'];
		if ( $silence >= 1.5 || $i - $depuis >= 6 ) {
			$paragraphes[] = $i;
			$depuis        = $i;
		}
	}
	return array(
		'cues'        => $phrases,
		'paragraphes' => $paragraphes,
		'notes'       => array(),
	);
}

/**
 * Les personnes et les livres nommés dans le texte : la première fois que chacun est nommé, une note accrochée à la
 * phrase (le format des Reels). Une personne seulement nommée en entier (« Alexandre Soljenitsyne », pas
 * « Soljenitsyne » seul, qui pourrait en désigner une autre) ; un livre par son titre, sans les majuscules.
 *
 * @param array $cues      Les phrases ({ fr }).
 * @param array $personnes Les noms à chercher (les auteurs du site).
 * @param array $livres    Les livres : [ [ titre, auteur ] ].
 * @return array Les notes.
 */
function er_media_texte_notes( $cues, $personnes, $livres ) {
	$notes = array();
	$plat  = function ( $t ) {
		return ' ' . mb_strtolower( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', (string) $t ), 'UTF-8' ) . ' ';
	};
	$textes = array_map(
		function ( $c ) use ( $plat ) {
			return $plat( is_array( $c['fr'] ?? '' ) ? '' : ( $c['fr'] ?? '' ) );
		},
		$cues
	);
	foreach ( array_unique( array_filter( array_map( 'trim', $personnes ) ) ) as $nom ) {
		if ( count( preg_split( '/\s+/u', $nom ) ) < 2 ) {
			continue;
		}
		$cherche = $plat( $nom );
		foreach ( $textes as $i => $t ) {
			if ( false !== strpos( $t, $cherche ) ) {
				$notes[] = array(
					'cue'  => $i,
					'type' => 'personne',
					'nom'  => array( 'fr' => $nom ),
				);
				break;
			}
		}
	}
	foreach ( $livres as list( $titre, $auteur ) ) {
		$cherche = $plat( $titre );
		if ( strlen( trim( $cherche ) ) < 4 ) {
			continue;
		}
		foreach ( $textes as $i => $t ) {
			if ( false !== strpos( $t, $cherche ) ) {
				$notes[] = array(
					'cue'    => $i,
					'type'   => 'livre',
					'titre'  => array( 'fr' => $titre ),
					'auteur' => array( 'fr' => $auteur ),
				);
				break;
			}
		}
	}
	usort(
		$notes,
		function ( $a, $b ) {
			return $a['cue'] - $b['cue'];
		}
	);
	return $notes;
}

/**
 * Enregistre la transcription d'un épisode, collée dans la fiche ou apportée par un paquet : la source, et ce qu'on en
 * lit (les phrases, les paragraphes, les personnes et les livres nommés). Une source illisible n'enregistre rien.
 *
 * @param int    $id     L'épisode.
 * @param string $source La transcription.
 * @return array|null Le texte minuté, ou null si la source est illisible.
 */
function er_media_texte_enregistrer( $id, $source ) {
	$texte = er_media_texte_lire( $source );
	if ( ! $texte ) {
		return null;
	}
	if ( ! $texte['notes'] ) {
		$personnes = get_terms(
			array(
				'taxonomy'   => 'auteur',
				'hide_empty' => false,
				'fields'     => 'names',
			)
		);
		$livres    = array();
		foreach ( wp_get_post_terms( $id, 'er_serie', array( 'fields' => 'ids' ) ) as $serie ) {
			foreach ( array_filter( array_map( 'trim', explode( ',', (string) get_term_meta( $serie, 'er_livres', true ) ) ) ) as $ref ) {
				$livre = ctype_digit( $ref ) ? (int) $ref : ( function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( $ref ) : 0 );
				if ( $livre ) {
					$auteurs  = wp_get_post_terms( $livre, 'auteur', array( 'fields' => 'names' ) );
					$livres[] = array( html_entity_decode( get_the_title( $livre ), ENT_QUOTES, 'UTF-8' ), is_wp_error( $auteurs ) ? '' : implode( ', ', $auteurs ) );
				}
			}
		}
		$texte['notes'] = er_media_texte_notes( $texte['cues'], is_wp_error( $personnes ) ? array() : $personnes, $livres );
	}
	update_post_meta( $id, 'er_texte_source', wp_slash( $source ) );
	update_post_meta( $id, 'er_texte_minute', wp_slash( wp_json_encode( $texte, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
	return $texte;
}

/**
 * Le texte d'un épisode à montrer : seulement relu.
 *
 * @param int $id Le contenu.
 */
function er_media_texte_relu( $id ) {
	return (bool) get_post_meta( $id, 'er_texte_relu', true ) && function_exists( 'er_media_texte_minute' ) ? er_media_texte_minute( $id ) : null;
}

/* La saisie : la transcription et la case « relu », dans la fiche ------------------------------------------------ */

add_action(
	'add_meta_boxes_er_media',
	function () {
		add_meta_box(
			'er-media-texte',
			__( 'Le texte de l’épisode', 'er-librairie' ),
			function ( $post ) {
				wp_nonce_field( 'er_media_texte', 'er_media_texte_jeton' );
				$minute = er_media_texte_minute( $post->ID );
				echo '<p><label for="er_texte_source">' . esc_html__( 'Collez ici le fichier de sous-titres que donne la transcription automatique (SRT ou VTT). Les phrases, les paragraphes, les personnes et les livres nommés se posent tout seuls.', 'er-librairie' ) . '</label></p>';
				echo '<textarea class="large-text code" rows="10" id="er_texte_source" name="er_texte_source">' . esc_textarea( (string) get_post_meta( $post->ID, 'er_texte_source', true ) ) . '</textarea>';
				if ( $minute ) {
					/* translators: 1: un nombre de phrases, 2: un nombre de paragraphes, 3: un nombre de personnes et de livres. */
					echo '<p class="description">' . esc_html( sprintf( __( 'Lu : %1$d phrases, %2$d paragraphes, %3$d personnes et livres nommés.', 'er-librairie' ), count( $minute['cues'] ), count( $minute['paragraphes'] ), count( $minute['notes'] ) ) ) . '</p>';
				}
				echo '<p><label><input type="checkbox" name="er_texte_relu" value="1"' . checked( (bool) get_post_meta( $post->ID, 'er_texte_relu', true ), true, false ) . '> '
					. esc_html__( 'Relu : afficher le texte sur la page de l’épisode', 'er-librairie' ) . '</label></p>';
			},
			'er_media',
			'normal',
			'default'
		);
	}
);
add_action(
	'save_post_er_media',
	function ( $id ) {
		if ( ! isset( $_POST['er_media_texte_jeton'] ) || ! wp_verify_nonce( sanitize_key( $_POST['er_media_texte_jeton'] ), 'er_media_texte' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		update_post_meta( $id, 'er_texte_relu', isset( $_POST['er_texte_relu'] ) ? '1' : '' );
		// Le formulaire rend des fins de ligne « \r\n » : sans ça, un texte inchangé semblerait corrigé.
		$source = str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( wp_unslash( $_POST['er_texte_source'] ?? '' ) ) );
		if ( $source === (string) get_post_meta( $id, 'er_texte_source', true ) ) {
			return; // Le texte n'a pas changé : rien à relire.
		}
		if ( ! er_media_texte_enregistrer( $id, $source ) ) {
			delete_post_meta( $id, 'er_texte_source' );
			delete_post_meta( $id, 'er_texte_minute' );
		}
	}
);
