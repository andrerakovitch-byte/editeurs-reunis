<?php
/**
 * Le dossier d'un livre : sous la présentation, à la place de la scène et de « Autour de… », des questions de lecteur
 * et, pour chacune, une suite de diapos (Figma, « La page d'un livre — le dossier en questions (28 décembre) », acceptée
 * le 29 déc. 2026, sauf la présentation du livre, qui reste celle de tous les livres ; les diapos, demandées le même
 * jour). Réservé à quelques titres : un livre a un dossier quand donnees/dossiers/<son adresse>.php existe.
 *
 * Une diapo : un panneau (une phrase du livre en grand, un chiffre, une photo, un document, le plan, des noms, une
 * vidéo) et, à côté, son texte, de quoi écouter le passage, ses liens. Les diapos d'une question se suivent sur une
 * piste qui défile de côté, avec le trait et les deux flèches de « D'un livre à l'autre » ; au-dessus, les onglets
 * mènent au début de chaque groupe. Sous la piste, les autres contenus de la question, en lignes, comme dans l'index.
 *
 * Tout le reste se lit dans les fiches : le lien et le titre d'un contenu, le son d'un podcast, la couverture d'un livre.
 * Un contenu relié au livre après coup, et que le dossier ne montre pas, paraît dessous dans « Autour de… »
 * (er_autour_bloc). Les textes sont en français : sur une page en russe ou en anglais, la scène et l'index reviennent.
 *
 * Le bloc : er/fiche-dossier (patterns/fiche-livre.php du thème) ; le dessin : assets/css/61-fiche-dossier.css ; le jeu :
 * assets/js/fiche-dossier.js, du thème. En ligne de commande : wp er fiche dossier <livre>.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* Les données ---------------------------------------------------------------------------------------------------- */

/**
 * Le dossier d'un livre, ou null : son fichier, d'après l'adresse du livre, sur une page en français.
 *
 * @param int $id Le livre.
 * @return array|null epigraphe, parties.
 */
function er_dossier( $id ) {
	static $faits = array();
	$id = (int) $id;
	if ( ! array_key_exists( $id, $faits ) ) {
		$faits[ $id ] = 'fr' === er_fiche_langue() ? er_dossier_lire( (string) get_post_field( 'post_name', $id ) ) : null;
	}
	return $faits[ $id ];
}

/**
 * Le dossier rangé sous une adresse de livre, ou null.
 *
 * @param string $adresse L'adresse du livre (« larchipel-du-goulag »).
 * @return array|null
 */
function er_dossier_lire( $adresse ) {
	if ( ! preg_match( '/^[a-z0-9-]+$/', (string) $adresse ) ) {
		return null;
	}
	$fichier = dirname( __DIR__ ) . '/donnees/dossiers/' . $adresse . '.php';
	$dossier = is_readable( $fichier ) ? require $fichier : null;
	return is_array( $dossier ) && ! empty( $dossier['parties'] ) ? $dossier : null;
}

/**
 * Un contenu désigné par son genre et son adresse (« media:episode-4-linstruction »), ou null s'il n'est pas en ligne.
 *
 * @param string $ref Le renvoi : article, media, rencontre, expo, livre, page ou serie, deux-points, l'adresse.
 * @return array|null id (0 pour une série), lien.
 */
function er_dossier_contenu( $ref ) {
	static $vus = array();
	$ref = (string) $ref;
	if ( array_key_exists( $ref, $vus ) ) {
		return $vus[ $ref ];
	}
	$vus[ $ref ]              = null;
	list( $genre, $adresse ) = array_pad( explode( ':', $ref, 2 ), 2, '' );
	if ( 'serie' === $genre ) {
		$lien = er_autour_lien_serie( get_term_by( 'slug', $adresse, 'er_serie' ) );
		if ( '' !== $lien ) {
			$vus[ $ref ] = array(
				'id'   => 0,
				'lien' => $lien,
			);
		}
		return $vus[ $ref ];
	}
	$types = array(
		'article'   => 'post',
		'media'     => 'er_media',
		'rencontre' => 'er_evenement',
		'expo'      => 'er_exposition',
		'livre'     => 'product',
		'page'      => 'page',
	);
	$p     = '' !== $adresse && isset( $types[ $genre ] ) && post_type_exists( $types[ $genre ] ) ? get_page_by_path( $adresse, OBJECT, $types[ $genre ] ) : null;
	if ( $p && 'publish' === $p->post_status ) {
		$vus[ $ref ] = array(
			'id'   => (int) $p->ID,
			'lien' => (string) get_permalink( $p ),
		);
	}
	return $vus[ $ref ];
}

/**
 * Tous les renvois d'un dossier, chacun une fois : ses liens, ses sons, ses vidéos, ses couvertures, ses lignes.
 *
 * @param array $dossier Le dossier.
 * @return string[]
 */
function er_dossier_renvois( $dossier ) {
	$refs = array( $dossier['epigraphe']['lien'][0] ?? '' );
	foreach ( $dossier['parties'] as $partie ) {
		foreach ( $partie['diapos'] as $d ) {
			$refs[] = $d['son'][0] ?? '';
			$refs[] = $d['video'][0] ?? '';
			$refs[] = $d['image']['couverture'] ?? '';
			$refs   = array_merge( $refs, array_column( $d['liens'] ?? array(), 0 ) );
		}
		$refs = array_merge( $refs, array_column( $partie['lignes'] ?? array(), 0 ) );
	}
	return array_values( array_unique( array_filter( $refs, 'strlen' ) ) );
}

/**
 * Les contenus que montre déjà le dossier d'un livre : l'index « Autour de… » ne les redit pas. Une série de podcasts
 * compte pour tous ses épisodes.
 *
 * @param int $id Le livre.
 * @return int[]
 */
function er_dossier_montres( $id ) {
	$dossier = er_dossier( $id );
	if ( ! $dossier ) {
		return array();
	}
	$ids = array();
	foreach ( er_dossier_renvois( $dossier ) as $ref ) {
		if ( 0 === strpos( $ref, 'serie:' ) ) {
			$terme = get_term_by( 'slug', substr( $ref, 6 ), 'er_serie' );
			$ids   = array_merge( $ids, $terme ? get_objects_in_term( (int) $terme->term_id, 'er_serie' ) : array() );
			continue;
		}
		$c     = er_dossier_contenu( $ref );
		$ids[] = $c ? $c['id'] : 0;
	}
	return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
}

/* Les mots ------------------------------------------------------------------------------------------------------- */

/**
 * Un texte du dossier en HTML : échappé, *des mots* en italique, les espaces insécables de nos textes.
 *
 * @param string $texte Le texte.
 */
function er_dossier_texte( $texte ) {
	$html = (string) preg_replace( '/\*([^*]+)\*/u', '<em>$1</em>', esc_html( (string) $texte ) );
	$html = (string) preg_replace( array( '/ ([;:!?»])/u', '/« /u', '/ – /u', '/(\d) (?=\d{3}\b)/u' ), array( "\u{00A0}$1", "«\u{00A0}", "\u{00A0}– ", "$1\u{00A0}" ), $html );
	// « 11 avril », « 17 h 45 », « l'a-t-on » ne se coupent pas au bout d'une ligne.
	$html = (string) preg_replace( array( '/\b(\d{1,2}|1er) (?=(?:h|janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre)\b)/u', '/(\d\x{00A0}h) (?=\d)/u' ), "$1\u{00A0}", $html );
	return (string) preg_replace( '/[\p{L}’]+-t-\p{L}+/u', '<span class="er-soude">$0</span>', $html );
}

/**
 * La taille d'une phrase en grand, d'après sa longueur : court, moyen, long ou tres-long.
 *
 * @param string $mots La phrase.
 */
function er_dossier_taille( $mots ) {
	$n = mb_strlen( trim( str_replace( '*', '', (string) $mots ) ), 'UTF-8' );
	if ( $n <= 28 ) {
		return 'court';
	}
	if ( $n <= 60 ) {
		return 'moyen';
	}
	return $n <= 90 ? 'long' : 'tres-long';
}

/* Les images ----------------------------------------------------------------------------------------------------- */

/**
 * Une image de la médiathèque, d'après son fichier (« 2026/11/photo.jpg ») ; 0 si elle n'y est pas. Toutes celles d'un
 * dossier se cherchent d'un coup.
 *
 * @param string   $fichier Le fichier, sous uploads/.
 * @param string[] $avec    Les autres fichiers à chercher en même temps.
 */
function er_dossier_attachement( $fichier, $avec = array() ) {
	static $vus = array();
	$a_voir     = array_values( array_diff( array_unique( array_merge( $avec, array( $fichier ) ) ), array_keys( $vus ) ) );
	if ( $a_voir ) {
		$vus    += array_fill_keys( $a_voir, 0 );
		$images = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => -1,
				'lang'        => '',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => '_wp_attached_file',
						'value'   => $a_voir,
						'compare' => 'IN',
					),
				),
			)
		);
		foreach ( $images as $image ) {
			$vus[ (string) get_post_meta( $image->ID, '_wp_attached_file', true ) ] = (int) $image->ID;
		}
	}
	return $vus[ $fichier ];
}

/**
 * Les images de la médiathèque dont un dossier se sert, par leur fichier.
 *
 * @param array $dossier Le dossier.
 * @return string[]
 */
function er_dossier_fichiers( $dossier ) {
	$fichiers = array();
	foreach ( $dossier['parties'] as $partie ) {
		$photo      = $partie['photo'] ?? array();
		$fichiers[] = $photo['media'] ?? $photo['fichier'] ?? '';
		foreach ( $partie['diapos'] as $d ) {
			$fichiers[] = $d['image']['fichier'] ?? '';
		}
	}
	return array_values( array_unique( array_filter( $fichiers, fn( $f ) => false !== strpos( $f, '/' ) ) ) );
}

/**
 * La balise d'une image du dossier : la couverture d'un livre, une image du thème, une image rangée avec le dossier
 * (sans dossier d'année), sinon une image de la médiathèque. Un « cadre » (gauche, haut, largeur, hauteur, puis la
 * largeur et la hauteur de l'image entière) n'en montre qu'une partie. '' si l'image manque.
 *
 * @param array $image L'image : couverture, theme ou fichier ; alt, cadre, place, l, h.
 */
function er_dossier_img( $image ) {
	$alt   = (string) ( $image['alt'] ?? '' );
	$place = isset( $image['place'] ) ? 'object-position:' . $image['place'] : '';
	$aid   = 0;
	$url   = '';
	$l     = (int) ( $image['l'] ?? 0 );
	$h     = (int) ( $image['h'] ?? 0 );
	if ( isset( $image['couverture'] ) ) {
		$livre = er_dossier_contenu( $image['couverture'] );
		$aid   = $livre ? (int) get_post_thumbnail_id( $livre['id'] ) : 0;
	} elseif ( isset( $image['theme'] ) ) {
		$url = function_exists( 'er_image' ) ? er_image( $image['theme'] ) : '';
	} elseif ( false === strpos( (string) ( $image['fichier'] ?? '' ), '/' ) ) {
		$url = plugins_url( 'donnees/dossiers/images/' . $image['fichier'], __DIR__ );
	} else {
		$aid = er_dossier_attachement( $image['fichier'] );
	}
	if ( ! $aid && '' === $url ) {
		return '';
	}
	if ( isset( $image['cadre'] ) ) {
		list( $x, $y, $cl, $ch, $il, $ih ) = $image['cadre'];
		$url = $aid ? (string) wp_get_attachment_image_url( $aid, 'full' ) : $url;
		return '<span class="er-recadre" style="--er-x:' . round( $x / $cl, 5 ) . ';--er-y:' . round( $y / $ch, 5 ) . ';--er-l:' . round( $il / $cl, 5 ) . ';aspect-ratio:' . (int) $cl . '/' . (int) $ch . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" width="' . (int) $il . '" height="' . (int) $ih . '" loading="lazy" decoding="async"></span>';
	}
	if ( $aid ) {
		$attributs = array(
			'alt'     => $alt,
			'loading' => 'lazy',
			'sizes'   => $image['sizes'] ?? '(max-width: 781px) 86vw, 520px',
		);
		return (string) wp_get_attachment_image( $aid, 'large', false, '' !== $place ? $attributs + array( 'style' => $place ) : $attributs );
	}
	return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . ( $l && $h ? ' width="' . $l . '" height="' . $h . '"' : '' ) . ( '' !== $place ? ' style="' . esc_attr( $place ) . '"' : '' ) . ' loading="lazy" decoding="async">';
}

/* Les diapos ----------------------------------------------------------------------------------------------------- */

/**
 * Le panneau d'une diapo : ce qu'on voit d'abord. Son genre donne sa classe.
 *
 * @param array $d La diapo.
 * @return array{genre:string,html:string}
 */
function er_dossier_panneau( $d ) {
	if ( isset( $d['video'] ) ) {
		$c       = er_dossier_contenu( $d['video'][0] );
		$lecture = $c ? er_autour_lecture( $c['id'], null ) : null;
		if ( $lecture ) {
			$lecture['debut'] = (float) $d['video'][1];
			$lecture['fin']   = (float) $d['video'][2];
			return array(
				'genre' => 'video',
				'html'  => '<div class="er-lecteur er-planche__lecteur"' . er_autour_attributs( $lecture ) . '>' . er_autour_cadre( $lecture, (int) get_post_thumbnail_id( $c['id'] ), html_entity_decode( get_the_title( $c['id'] ), ENT_QUOTES, 'UTF-8' ) ) . '</div>',
			);
		}
	}
	if ( isset( $d['mots'] ) ) {
		return array(
			'genre' => 'mots',
			'html'  => '<blockquote class="er-planche__mots est-' . er_dossier_taille( $d['mots'] ) . '"><p>«' . "\u{00A0}" . '<em>' . er_dossier_texte( $d['mots'] ) . '</em>' . "\u{00A0}" . '»</p></blockquote>',
		);
	}
	if ( isset( $d['chiffre'] ) ) {
		return array(
			'genre' => 'chiffre',
			'html'  => '<p class="er-planche__chiffre"><strong>' . er_dossier_texte( $d['chiffre'][0] ) . '</strong> <span>' . er_dossier_texte( $d['chiffre'][1] ) . '</span></p>',
		);
	}
	if ( isset( $d['plan'] ) ) {
		$lignes = '';
		foreach ( $d['plan'] as $partie ) {
			$lignes .= '<li>' . er_dossier_texte( $partie ) . '</li>';
		}
		return array(
			'genre' => 'plan',
			'html'  => '<ol class="er-planche__plan">' . $lignes . '</ol>',
		);
	}
	if ( isset( $d['noms'] ) ) {
		$lignes = '';
		foreach ( $d['noms'] as list( $code, $nom, $role ) ) {
			$lignes .= '<div><dt class="er-planche__code">' . er_dossier_texte( $code ) . '</dt><dd><strong>' . er_dossier_texte( $nom ) . '</strong> ' . er_dossier_texte( $role ) . '</dd></div>';
		}
		return array(
			'genre' => 'noms',
			'html'  => '<dl class="er-planche__noms">' . $lignes . '</dl>',
		);
	}
	$img = isset( $d['image'] ) ? er_dossier_img( $d['image'] ) : '';
	return array(
		'genre' => '' === $img ? 'vide' : ( empty( $d['image']['objet'] ) ? 'image' : 'objet' ),
		'html'  => $img,
	);
}

/**
 * De quoi écouter un passage : le bouton, ses mots, le trait qui avance. '' si le podcast n'a pas de fichier à lire.
 *
 * @param array $son Le renvoi, le début (en secondes), les mots du bouton.
 */
function er_dossier_son( $son ) {
	$c      = er_dossier_contenu( $son[0] );
	$source = $c ? er_autour_son( $c['id'] ) : '';
	if ( '' === $source ) {
		return '';
	}
	return '<div class="er-son" data-debut="' . esc_attr( (string) (float) $son[1] ) . '">'
		. '<audio preload="none" data-src="' . esc_url( $source ) . '"></audio>'
		. '<button type="button" class="er-son__bouton est-arrete" data-lire="' . esc_attr( $son[2] ) . '" data-pause="' . esc_attr__( 'Mettre en pause', 'er-librairie' ) . '">'
		. '<span class="er-son__rond">' . er_autour_picto( 'pause', 18 ) . er_autour_picto( 'lire', 18 ) . '</span>'
		. '<span class="er-son__mots">' . esc_html( $son[2] ) . '</span></button>'
		. '<span class="er-son__trait" aria-hidden="true"><span></span></span></div>';
}

/**
 * Les liens d'une diapo ; ceux qui ne mènent nulle part ne se montrent pas.
 *
 * @param array $liens Chacun : le renvoi, les mots.
 */
function er_dossier_liens( $liens ) {
	$html = '';
	foreach ( $liens as list( $ref, $mots ) ) {
		$c     = er_dossier_contenu( $ref );
		$html .= $c ? '<li><a href="' . esc_url( $c['lien'] ) . '">' . er_dossier_texte( $mots ) . "\u{00A0}→</a></li>" : '';
	}
	return '' !== $html ? '<ul class="er-planche__liens">' . $html . '</ul>' : '';
}

/**
 * Une diapo. En « tiers » (trois côte à côte), le visage est dans le panneau et la phrase dessous, avant le nom.
 *
 * @param array  $d     La diapo.
 * @param string $forme '' ou « tiers ».
 */
function er_dossier_diapo( $d, $forme = '' ) {
	$voix = '';
	if ( 'tiers' === $forme && isset( $d['mots'] ) ) {
		$voix = '<blockquote class="er-planche__voix"><p>«' . "\u{00A0}" . '<em>' . er_dossier_texte( $d['mots'] ) . '</em>' . "\u{00A0}" . '»</p></blockquote>';
		unset( $d['mots'] );
	}
	$panneau = er_dossier_panneau( $d );
	$legende = (string) ( $d['legende'] ?? ( 'mots' === $panneau['genre'] || 'chiffre' === $panneau['genre'] ? '' : ( $d['image']['legende'] ?? '' ) ) );
	$id      = 'dossier-' . $d['cle'];
	$classe  = 'er-planche est-' . $panneau['genre'] . ( empty( $d['image']['gris'] ) ? '' : ' est-gris' ) . ( empty( $d['image']['terne'] ) ? '' : ' est-terne' );
	$textes  = '';
	foreach ( (array) ( $d['texte'] ?? array() ) as $t ) {
		$textes .= '<p>' . er_dossier_texte( $t ) . '</p>';
	}
	$bas = ( isset( $d['son'] ) ? er_dossier_son( $d['son'] ) : '' ) . er_dossier_liens( $d['liens'] ?? array() );
	return '<article class="' . esc_attr( $classe ) . '" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id ) . '-titre">'
		. '<figure class="er-planche__visuel"><div class="er-planche__panneau">' . $panneau['html'] . '</div>'
		. ( '' !== $legende ? '<figcaption>' . er_dossier_texte( $legende ) . '</figcaption>' : '' ) . '</figure>'
		. '<div class="er-planche__cote">' . $voix
		. ( isset( $d['sur'] ) ? '<p class="er-planche__sur">' . er_dossier_texte( $d['sur'] ) . '</p>' : '' )
		. '<h4 class="er-planche__titre" id="' . esc_attr( $id ) . '-titre">' . er_dossier_texte( $d['titre'] ) . '</h4>'
		. ( '' !== $textes ? '<div class="er-planche__texte">' . $textes . '</div>' : '' )
		. ( isset( $d['signe'] ) ? '<p class="er-planche__signe">' . er_dossier_texte( $d['signe'] ) . '</p>' : '' )
		. ( '' !== $bas ? '<div class="er-planche__bas">' . $bas . '</div>' : '' )
		. '</div></article>';
}

/**
 * Les autres contenus d'une question, en lignes, comme dans l'index.
 *
 * @param array $lignes Chacune : le renvoi, le genre ou le nom, le titre, le geste (« Lire », « Écouter »).
 */
function er_dossier_lignes( $lignes ) {
	$html = '';
	foreach ( $lignes as list( $ref, $sur, $titre, $geste ) ) {
		$c = er_dossier_contenu( $ref );
		if ( $c ) {
			$html .= '<li class="er-autourde__ligne"><a class="er-autourde__lien" href="' . esc_url( $c['lien'] ) . '">'
				. '<span class="er-autourde__mots"><span class="er-autourde__ligne-sur">' . er_dossier_texte( $sur ) . '</span>'
				. '<span class="er-autourde__ligne-titre">' . er_dossier_texte( $titre ) . '</span></span>'
				. '<span class="er-autourde__droite">' . er_dossier_texte( $geste ) . '</span></a></li>';
		}
	}
	return '' !== $html ? '<ul class="er-dossier__lignes er-autourde__lignes">' . $html . '</ul>' : '';
}

/**
 * Une question et ses diapos ; au-dessus, s'il y en a une, sa photo de marge à marge.
 *
 * @param array $partie La question : cle, nom, question, chapo, photo, fond, forme, diapos, lignes.
 */
function er_dossier_partie( $partie ) {
	$onglets = '';
	$diapos  = '';
	foreach ( array_values( $partie['diapos'] ) as $k => $d ) {
		$diapos .= er_dossier_diapo( $d, (string) ( $partie['forme'] ?? '' ) );
		if ( isset( $d['onglet'] ) ) {
			$onglets .= '<button type="button" data-diapo="' . (int) $k . '"' . ( 0 === $k ? ' aria-current="true"' : '' ) . '>' . er_dossier_texte( $d['onglet'] ) . '</button>';
		}
	}
	$fleche = function ( $sens, $etiquette, $chemin ) {
		return '<button type="button" class="er-alautre__fleche" data-sens="' . esc_attr( $sens ) . '" aria-label="' . esc_attr( $etiquette ) . '" hidden><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $chemin ) . '"/></svg></button>';
	};
	$photo  = '';
	if ( isset( $partie['photo'] ) ) {
		$image = $partie['photo'] + array( 'sizes' => '100vw' );
		if ( isset( $image['media'] ) ) {
			$image['fichier'] = $image['media'];
		}
		$img   = er_dossier_img( $image );
		$photo = '' !== $img ? '<figure class="er-dossier__photo">' . $img . ( empty( $image['legende'] ) ? '' : '<figcaption>' . er_dossier_texte( $image['legende'] ) . '</figcaption>' ) . '</figure>' : '';
	}
	$titre = 'question-' . $partie['cle'];
	return $photo . '<section class="er-dossier__partie' . ( empty( $partie['fond'] ) ? '' : ' a-fond' ) . '" id="' . esc_attr( $partie['cle'] ) . '" aria-labelledby="' . esc_attr( $titre ) . '">'
		. '<div class="er-dossier__tete"><h3 class="er-dossier__question" id="' . esc_attr( $titre ) . '">' . er_dossier_texte( $partie['question'] ) . '</h3>'
		. ( isset( $partie['chapo'] ) ? '<p class="er-dossier__chapo">' . er_dossier_texte( $partie['chapo'] ) . '</p>' : '' ) . '</div>'
		. '<div class="er-planches' . ( isset( $partie['forme'] ) ? ' est-' . esc_attr( $partie['forme'] ) : '' ) . '">'
		. ( '' !== $onglets ? '<div class="er-planches__onglets" role="group" aria-label="' . esc_attr__( 'Aller à une diapo', 'er-librairie' ) . '" hidden>' . $onglets . '</div>' : '' )
		. '<div class="er-planches__piste" tabindex="0" role="region" aria-label="' . esc_attr__( 'Les diapos, à faire défiler', 'er-librairie' ) . '">' . $diapos . '</div>'
		. '<div class="er-planches__bas er-alautre__bas"><div class="er-alautre__barre" aria-hidden="true"><span></span></div>'
		. '<div class="er-alautre__fleches">' . $fleche( '-1', __( 'Diapo précédente', 'er-librairie' ), 'M15 5l-7 7 7 7' ) . $fleche( '1', __( 'Diapo suivante', 'er-librairie' ), 'M9 5l7 7-7 7' ) . '</div></div>'
		. '</div>' . er_dossier_lignes( $partie['lignes'] ?? array() ) . '</section>';
}

/**
 * Le dossier d'un livre ; '' quand il n'en a pas.
 *
 * @param int $id Le livre.
 */
function er_dossier_bloc( $id ) {
	$dossier = er_dossier( $id );
	if ( ! $dossier ) {
		return '';
	}
	$fichiers = er_dossier_fichiers( $dossier );
	if ( $fichiers ) {
		er_dossier_attachement( $fichiers[0], $fichiers );
	}
	$e       = $dossier['epigraphe'];
	$menu    = '';
	$parties = '';
	foreach ( $dossier['parties'] as $partie ) {
		$menu    .= '<li><a href="#' . esc_attr( $partie['cle'] ) . '">' . er_dossier_texte( $partie['nom'] ) . '</a></li>';
		$parties .= er_dossier_partie( $partie );
	}
	$source = er_dossier_contenu( $e['lien'][0] );
	return '<section class="er-dossier alignfull" aria-labelledby="er-dossier-titre">'
		. '<h2 class="screen-reader-text" id="er-dossier-titre">' . esc_html__( 'Le dossier du livre', 'er-librairie' ) . '</h2>'
		. '<figure class="er-dossier__epigraphe"><blockquote><p>«' . "\u{00A0}" . '<em>' . er_dossier_texte( $e['mots'] ) . '</em>' . "\u{00A0}" . '»</p></blockquote>'
		. '<figcaption>' . er_dossier_texte( $e['qui'] ) . ( $source ? ' <a href="' . esc_url( $source['lien'] ) . '">' . er_dossier_texte( $e['lien'][1] ) . "\u{00A0}→</a>" : '' ) . '</figcaption></figure>'
		. '<nav class="er-dossier__menu" aria-label="' . esc_attr__( 'Les questions du dossier', 'er-librairie' ) . '"><ul>' . $menu . '</ul></nav>'
		. $parties . '</section>';
}

add_action(
	'init',
	function () {
		register_block_type(
			'er/fiche-dossier',
			array(
				'api_version'     => 3,
				'uses_context'    => array( 'postId' ),
				'render_callback' => function ( $attributs, $contenu, $bloc ) {
					unset( $attributs, $contenu );
					$id = isset( $bloc->context['postId'] ) ? (int) $bloc->context['postId'] : get_the_ID();
					return $id && 'product' === get_post_type( $id ) && function_exists( 'wc_get_product' ) ? er_dossier_bloc( (int) $id ) : '';
				},
			)
		);
	}
);

/* L'inspection, en ligne de commande ----------------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/*
	 * Le dossier d'un livre, en texte, et ce qui y manque : les renvois qui ne mènent nulle part, les images et les
	 * sons introuvables, les contenus reliés au livre que le dossier ne montre pas.
	 */
	WP_CLI::add_command(
		'er fiche dossier',
		/**
		 * Le dossier d'un livre et ce qui y manque : wp er fiche dossier <slug ou identifiant>
		 *
		 * @param array $args Le slug ou l'identifiant.
		 */
		function ( $args ) {
			$livre = ctype_digit( (string) $args[0] ) ? get_post( (int) $args[0] ) : get_page_by_path( sanitize_title( $args[0] ), OBJECT, 'product' );
			$d     = $livre ? er_dossier( $livre->ID ) : null;
			if ( ! $d ) {
				WP_CLI::error( 'Pas de dossier pour ' . $args[0] );
			}
			$manque = array();
			foreach ( er_dossier_renvois( $d ) as $ref ) {
				if ( ! er_dossier_contenu( $ref ) ) {
					$manque[] = 'renvoi ' . $ref;
				}
			}
			foreach ( $d['parties'] as $partie ) {
				WP_CLI::log( $partie['nom'] . ' : ' . count( $partie['diapos'] ) . ' diapos, ' . count( $partie['lignes'] ?? array() ) . ' lignes' );
				foreach ( $partie['diapos'] as $diapo ) {
					$panneau = er_dossier_panneau( $diapo );
					WP_CLI::log( '  · ' . $diapo['cle'] . ' (' . $panneau['genre'] . ')' );
					if ( '' === $panneau['html'] ) {
						$manque[] = 'image de ' . $diapo['cle'];
					}
					if ( isset( $diapo['son'] ) && '' === er_dossier_son( $diapo['son'] ) ) {
						$manque[] = 'son de ' . $diapo['cle'];
					}
				}
			}
			foreach ( er_autour( $livre->ID )['groupes'] as $g ) {
				foreach ( er_autour_hors_dossier( $livre->ID, $g['lignes'] ) as $l ) {
					$manque[] = 'relié au livre, hors du dossier : ' . $l['texte'];
				}
			}
			foreach ( $manque as $m ) {
				WP_CLI::warning( $m );
			}
			WP_CLI::success( $manque ? count( $manque ) . ' à voir.' : 'Rien ne manque.' );
		}
	);
}
