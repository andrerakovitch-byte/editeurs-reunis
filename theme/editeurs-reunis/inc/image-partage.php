<?php
/**
 * L'image de partage d'une vidéo, et les balises Open Graph qui la donnent à WhatsApp, Instagram, Facebook et aux
 * autres (canevas « Les vidéos sur le site — propositions », page « Partager », planche « A1, version papier », retenue
 * le 3 déc. 2026).
 *
 * 1 200 × 630 px, sur le papier : l'affiche de la vidéo à gauche (354 px, toute la hauteur) ; à droite, la série en
 * bas de casse (Inter demi-gras léger, 26 px ; en capitales Montserrat jusqu'au 9 déc. 2026), le titre en Garamond (les titres d'œuvres en italique), et « Centre Soljenitsyne » en grand,
 * en bas : 98 px, la taille qu'André a donnée au logo (« mets le logo de cette taille partout », la même que dans
 * l'image de story, assets/js/reels.js).
 *
 * GD la dessine une fois par vidéo et par langue, dans uploads/er-partage/ ; elle est refaite quand le titre, la
 * série ou l'affiche changent (leur empreinte est dans le nom du fichier). Les lettres sont posées une à une, avec
 * les chasses des polices (assets/fonts/partage/, tirées des woff2 du site par outils/polices_partage.py) et
 * l'interlettrage du site. Sans GD, l'affiche seule.
 *
 * @package editeurs-reunis
 */

const ER_PARTAGE_VERSION = 2; // 2 : la série en Inter, en bas de casse (9 déc. 2026).

/**
 * Les polices de l'image : leurs fichiers, leurs métriques et la chasse de chaque caractère.
 *
 * @return array<string,array>
 */
function er_partage_polices() {
	static $table = null;
	if ( null === $table ) {
		$fichier = get_template_directory() . '/assets/fonts/partage/glyphes.json';
		$table   = is_readable( $fichier ) ? (array) json_decode( (string) file_get_contents( $fichier ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}
	return $table;
}

/**
 * Un caractère : le fichier de police qui le porte et sa chasse, en em. Les espaces sans glyphe (l'espace fine
 * insécable, le gluon) prennent leur place sans rien dessiner ; un caractère que l'italique n'a pas est pris au romain.
 *
 * @param string $famille garamond, garamond-italique, inter.
 * @param string $car     Le caractère.
 * @return array{fichier:string|null,chasse:float}
 */
function er_partage_glyphe( $famille, $car ) {
	$table = er_partage_polices();
	$cp    = mb_ord( $car, 'UTF-8' );
	if ( isset( $table[ $famille ]['glyphes'][ $cp ] ) ) {
		list( $i, $chasse ) = $table[ $famille ]['glyphes'][ $cp ];
		return array(
			'fichier' => get_template_directory() . '/assets/fonts/partage/' . $table[ $famille ]['fichiers'][ $i ],
			'chasse'  => (float) $chasse,
		);
	}
	$vides = array(
		0x2060 => 0.0,  // le gluon (les traits d'union insécables du site)
		0x200B => 0.0,
		0x202F => 0.18, // l'espace fine insécable
		0x2009 => 0.18,
	);
	if ( isset( $vides[ $cp ] ) ) {
		return array(
			'fichier' => null,
			'chasse'  => $vides[ $cp ],
		);
	}
	if ( 'garamond-italique' === $famille ) {
		return er_partage_glyphe( 'garamond', $car );
	}
	return array(
		'fichier' => null,
		'chasse'  => 0.25,
	);
}

/**
 * Les mots d'un texte, chacun fait de morceaux avec leur style (*…* : italique ; « d’*Août* » reste un seul mot). On
 * ne coupe qu'aux espaces ordinaires : les insécables tiennent.
 *
 * @param string $texte Le texte, les titres d'œuvres entre astérisques.
 * @return array<int,array<int,array{0:string,1:bool}>>
 */
function er_partage_mots( $texte ) {
	$mots = array();
	$mot  = null;
	foreach ( explode( '*', $texte ) as $k => $morceau ) {
		foreach ( preg_split( '/( +)/u', $morceau, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $bout ) {
			if ( '' === trim( $bout, ' ' ) ) {
				$mot = null;
				continue;
			}
			if ( null === $mot ) {
				$mots[] = array();
				$mot    = count( $mots ) - 1;
			}
			$mots[ $mot ][] = array( $bout, 1 === $k % 2 );
		}
	}
	return $mots;
}

/**
 * La largeur d'un morceau de texte, en px (l'interlettrage compté après chaque lettre, comme letter-spacing).
 *
 * @param string $texte   Le texte.
 * @param string $famille garamond, garamond-italique, inter.
 * @param float  $px      Le corps, en px.
 * @param float  $suivi   L'interlettrage, en px.
 */
function er_partage_largeur( $texte, $famille, $px, $suivi = 0.0 ) {
	$l = 0.0;
	foreach ( preg_split( '//u', $texte, -1, PREG_SPLIT_NO_EMPTY ) as $car ) {
		$l += er_partage_glyphe( $famille, $car )['chasse'] * $px + $suivi;
	}
	return $l;
}

/**
 * La largeur d'un mot en Garamond (ses morceaux romains et italiques).
 *
 * @param array $mot   Les morceaux du mot.
 * @param float $px    Le corps.
 * @param float $suivi L'interlettrage.
 */
function er_partage_largeur_mot( $mot, $px, $suivi ) {
	$l = 0.0;
	foreach ( $mot as $m ) {
		$l += er_partage_largeur( $m[0], $m[1] ? 'garamond-italique' : 'garamond', $px, $suivi );
	}
	return $l;
}

/**
 * Les lignes d'un texte en Garamond dans une largeur ; équilibrées (comme text-wrap: balance) : la plus petite
 * largeur qui garde le même nombre de lignes.
 *
 * @param array $mots       Les mots (er_partage_mots).
 * @param float $px         Le corps.
 * @param float $suivi      L'interlettrage.
 * @param float $large      La largeur.
 * @param bool  $equilibrer Équilibrer les lignes.
 * @return array<int,array> Les lignes, chacune une liste de mots.
 */
function er_partage_lignes( $mots, $px, $suivi, $large, $equilibrer = true ) {
	$espace  = er_partage_largeur( ' ', 'garamond', $px, $suivi );
	$largeurs = array_map(
		function ( $m ) use ( $px, $suivi ) {
			return er_partage_largeur_mot( $m, $px, $suivi );
		},
		$mots
	);
	$couper   = function ( $limite ) use ( $mots, $largeurs, $espace ) {
		$lignes = array();
		$ligne  = array();
		$l      = 0.0;
		foreach ( $mots as $i => $mot ) {
			if ( $ligne && $l + $espace + $largeurs[ $i ] > $limite ) {
				$lignes[] = $ligne;
				$ligne    = array();
				$l        = 0.0;
			}
			$l      += ( $ligne ? $espace : 0 ) + $largeurs[ $i ];
			$ligne[] = $mot;
		}
		if ( $ligne ) {
			$lignes[] = $ligne;
		}
		return $lignes;
	};
	$lignes = $couper( $large );
	if ( ! $equilibrer || count( $lignes ) < 2 ) {
		return $lignes;
	}
	$n  = count( $lignes );
	$bas = max( $largeurs );
	$haut = $large;
	while ( $haut - $bas > 1 ) {
		$milieu = ( $bas + $haut ) / 2;
		if ( count( $couper( $milieu ) ) > $n ) {
			$bas = $milieu;
		} else {
			$haut = $milieu;
		}
	}
	return $couper( $haut );
}

/**
 * Écrit un texte lettre à lettre, à partir d'une ligne de base.
 *
 * @param resource|\GdImage $im      L'image.
 * @param string            $texte   Le texte.
 * @param string            $famille La police.
 * @param float             $x       Le départ.
 * @param float             $y       La ligne de base.
 * @param float             $px      Le corps.
 * @param float             $suivi   L'interlettrage.
 * @param int               $couleur La couleur (imagecolorallocate).
 * @return float Le point d'arrivée.
 */
function er_partage_ecrire( $im, $texte, $famille, $x, $y, $px, $suivi, $couleur ) {
	foreach ( preg_split( '//u', $texte, -1, PREG_SPLIT_NO_EMPTY ) as $car ) {
		$g = er_partage_glyphe( $famille, $car );
		if ( $g['fichier'] && ' ' !== $car ) {
			imagettftext( $im, $px * 0.75, 0, (int) round( $x ), (int) round( $y ), $couleur, $g['fichier'], $car ); // GD compte en points, à 96 points par pouce.
		}
		$x += $g['chasse'] * $px + $suivi;
	}
	return $x;
}

/**
 * Dessine l'image de partage dans un fichier JPEG.
 *
 * @param array $a affiche (le fichier de l'affiche, ou ''), serie, titre (les titres d'œuvres entre astérisques),
 *                 site, sortie (le fichier à écrire).
 * @return bool
 */
function er_partage_dessiner( $a ) {
	$polices = er_partage_polices();
	if ( ! $polices || ! function_exists( 'imagettftext' ) ) {
		return false;
	}
	$w  = 1200;
	$h  = 630;
	$im = imagecreatetruecolor( $w, $h );
	imagefill( $im, 0, 0, imagecolorallocate( $im, 0xF7, 0xF5, 0xF1 ) ); // le papier
	$encre = imagecolorallocate( $im, 0x1C, 0x1C, 0x1C );
	$doux  = imagecolorallocate( $im, 0x6B, 0x6B, 0x66 );

	// L'affiche, à gauche, couvrant 354 × 630 (object-fit: cover).
	if ( '' !== $a['affiche'] && is_readable( $a['affiche'] ) ) {
		$src = @imagecreatefromstring( (string) file_get_contents( $a['affiche'] ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( $src ) {
			$sw = imagesx( $src );
			$sh = imagesy( $src );
			$k  = max( 354 / $sw, $h / $sh );
			$cw = 354 / $k;
			$ch = $h / $k;
			imagecopyresampled( $im, $src, 0, 0, (int) round( ( $sw - $cw ) / 2 ), (int) round( ( $sh - $ch ) / 2 ), 354, $h, (int) round( $cw ), (int) round( $ch ) );
			imagedestroy( $src );
		}
	}

	// La colonne du texte : 418 → 1136, de 60 à 574.
	$x     = 418;
	$large = 718;
	$haut  = 60;
	$bas   = 574;
	$gar   = $polices['garamond'];
	$sans  = $polices['inter'];

	// La série, en bas de casse, comme les surtitres du site.
	$debut = $haut;
	if ( '' !== $a['serie'] ) {
		er_partage_ecrire( $im, $a['serie'], 'inter', $x, $haut + $sans['ascent'] * 26, 26, 0, $doux );
		$debut = $haut + ( $sans['ascent'] + $sans['descent'] ) * 26 + 28;
	}

	// Le logo, en bas : « Centre Soljenitsyne » à 98 px (resserré s'il ne tenait pas dans la colonne).
	$px_logo = 98;
	while ( $px_logo > 40 && er_partage_largeur( $a['site'], 'garamond', $px_logo, -0.012 * $px_logo ) > $large ) {
		$px_logo -= 2;
	}
	er_partage_ecrire( $im, $a['site'], 'garamond', $x, $bas - $gar['descent'] * $px_logo, $px_logo, -0.012 * $px_logo, $encre );
	$haut_logo = $bas - ( $gar['ascent'] + $gar['descent'] ) * $px_logo;

	// Le titre : 80 px, interligne 1,02, lignes équilibrées ; plus petit s'il venait trop près du logo.
	$mots = er_partage_mots( $a['titre'] );
	for ( $px = 80; $px > 48; $px -= 2 ) {
		$lignes = er_partage_lignes( $mots, $px, -0.012 * $px, $large );
		if ( $debut + count( $lignes ) * 1.02 * $px <= $haut_logo - 24 ) {
			break;
		}
	}
	$lignes = er_partage_lignes( $mots, $px, -0.012 * $px, $large );
	$inter  = 1.02 * $px;
	$espace = er_partage_largeur( ' ', 'garamond', $px, -0.012 * $px );
	foreach ( $lignes as $n => $ligne ) {
		$y = $debut + $n * $inter + ( $inter - ( $gar['ascent'] + $gar['descent'] ) * $px ) / 2 + $gar['ascent'] * $px;
		$c = $x;
		foreach ( $ligne as $mot ) {
			foreach ( $mot as $m ) {
				$c = er_partage_ecrire( $im, $m[0], $m[1] ? 'garamond-italique' : 'garamond', $c, $y, $px, -0.012 * $px, $encre );
			}
			$c += $espace;
		}
	}

	$ok = imagejpeg( $im, $a['sortie'], 88 );
	imagedestroy( $im );
	return $ok;
}

/**
 * L'adresse de l'image de partage d'une vidéo (dessinée si elle ne l'est pas encore) ; sans GD, son affiche.
 *
 * @param WP_Post $p La vidéo.
 * @return string
 */
function er_partage_image( $p ) {
	$id_affiche = (int) get_post_thumbnail_id( $p );
	$affiche    = $id_affiche ? (string) get_attached_file( $id_affiche ) : '';
	$secours    = $id_affiche ? (string) wp_get_attachment_image_url( $id_affiche, 'large' ) : '';
	$envoi      = wp_upload_dir();
	$grande     = $id_affiche ? image_get_intermediate_size( $id_affiche, 'large' ) : false;
	if ( $grande && ! empty( $grande['path'] ) && is_readable( $envoi['basedir'] . '/' . $grande['path'] ) ) {
		$affiche = $envoi['basedir'] . '/' . $grande['path']; // la taille « large » suffit (l'original peut être très lourd à ouvrir)
	}
	if ( ! function_exists( 'imagettftext' ) || ! er_partage_polices() ) {
		return $secours;
	}
	$langue = function_exists( 'er_langue' ) ? er_langue() : 'fr';
	$titre  = function_exists( 'er_pv_titre' ) ? er_pv_titre( $p ) : esc_html( get_the_title( $p ) );
	$titre  = html_entity_decode( wp_strip_all_tags( str_replace( array( '<em>', '</em>' ), '*', $titre ) ), ENT_QUOTES, 'UTF-8' );
	// En anglais et en russe, le titre du texte minuté, s'il le donne (medias.php de l'extension).
	$local = function_exists( 'er_media_en_langue' ) ? er_media_en_langue( $p->ID, 'titre', $langue ) : '';
	$titre = '' !== $local ? $local : $titre;
	$termes = wp_get_post_terms( $p->ID, 'er_serie' );
	$serie  = ( ! is_wp_error( $termes ) && $termes ) ? html_entity_decode( $termes[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
	$site   = __( 'Centre Soljenitsyne', 'editeurs-reunis' );
	$cle    = md5( (string) wp_json_encode( array( ER_PARTAGE_VERSION, $titre, $serie, $site, $affiche, $affiche && is_readable( $affiche ) ? filemtime( $affiche ) : 0 ) ) );

	$dossier = $envoi['basedir'] . '/er-partage';
	$nom     = (int) $p->ID . '-' . sanitize_file_name( $langue ) . '-' . substr( $cle, 0, 10 ) . '.jpg';
	if ( ! file_exists( $dossier . '/' . $nom ) ) {
		if ( ! wp_mkdir_p( $dossier ) ) {
			return $secours;
		}
		// Les images d'avant de la même vidéo, dans la même langue, s'en vont.
		foreach ( (array) glob( $dossier . '/' . (int) $p->ID . '-' . sanitize_file_name( $langue ) . '-*.jpg' ) as $vieux ) {
			wp_delete_file( $vieux );
		}
		$ok = er_partage_dessiner(
			array(
				'affiche' => $affiche,
				'serie'   => $serie,
				'titre'   => $titre,
				'site'    => $site,
				'sortie'  => $dossier . '/' . $nom,
			)
		);
		if ( ! $ok ) {
			return $secours;
		}
	}
	return $envoi['baseurl'] . '/er-partage/' . $nom;
}

/**
 * Les balises Open Graph d'une vidéo : le titre, le chapô, l'adresse et l'image de partage.
 */
function er_partage_balises() {
	if ( ! is_singular( 'er_media' ) ) {
		return;
	}
	$p = get_queried_object();
	if ( ! $p instanceof WP_Post ) {
		return;
	}
	$langue  = function_exists( 'er_langue' ) ? er_langue() : 'fr';
	$locales = array(
		'fr' => 'fr_FR',
		'en' => 'en_US',
		'ru' => 'ru_RU',
	);
	$titre   = html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' );
	$chapo   = has_excerpt( $p ) ? html_entity_decode( wp_strip_all_tags( $p->post_excerpt ), ENT_QUOTES, 'UTF-8' ) : '';
	// En anglais et en russe, le titre et le chapô du texte minuté, s'il les donne, et l'adresse dans la même langue
	// (medias.php de l'extension) : Facebook relit la page à l'adresse og:url.
	$local_t = function_exists( 'er_media_en_langue' ) ? er_media_en_langue( $p->ID, 'titre', $langue ) : '';
	$local_c = function_exists( 'er_media_en_langue' ) ? er_media_en_langue( $p->ID, 'chapo', $langue ) : '';
	$titre   = '' !== $local_t ? str_replace( '*', '', $local_t ) : $titre;
	$chapo   = str_replace( '*', '', '' !== $local_c ? $local_c : $chapo ); // Les titres d'œuvres entre astérisques.
	$image   = er_partage_image( $p );
	$balises = array(
		'og:type'      => 'video.other',
		'og:site_name' => __( 'Centre Soljenitsyne', 'editeurs-reunis' ),
		'og:locale'    => $locales[ $langue ] ?? 'fr_FR',
		'og:title'     => $titre,
		'og:url'       => function_exists( 'er_media_adresse' ) ? er_media_adresse( $p ) : get_permalink( $p ),
	);
	if ( '' !== $chapo ) {
		$balises['og:description'] = $chapo;
	}
	if ( '' !== $image ) {
		$balises['og:image']     = $image;
		$balises['og:image:alt'] = $titre;
		if ( false !== strpos( $image, '/er-partage/' ) ) {
			$balises['og:image:width']  = '1200';
			$balises['og:image:height'] = '630';
		}
	}
	$balises['twitter:card'] = '' !== $image ? 'summary_large_image' : 'summary';
	foreach ( $balises as $nom => $valeur ) {
		printf( '<meta %s="%s" content="%s">' . "\n", 0 === strpos( $nom, 'twitter:' ) ? 'name' : 'property', esc_attr( $nom ), esc_attr( $valeur ) );
	}
}
add_action( 'wp_head', 'er_partage_balises', 4 );
