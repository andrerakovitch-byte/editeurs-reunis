<?php
/**
 * La page d'une personne, notice A3 à la manière de l'encyclopédie B2, tête T1 (retenue par André le 1er déc. 2026,
 * avec un peu plus d'air, sa retouche sur la planche) : tout au centre, comme un livre de la maison. La qualité en
 * surtitre, le nom en très grand, le nom russe en gris, la présentation en chapô (deux tons), la signature de la biographie ; le sommaire entre deux
 * filets ; les repères, seul endroit où sont les lieux et dates de naissance et de mort (ils étaient trois fois dans la
 * tête : André, 9 déc. 2026, « simplifier parce que ya trois fois sa date de naissance et de mort ») ; la biographie partie par partie
 * (chaque intertitre de la fiche ouvre une partie numérotée), le texte resserré sur la colonne du milieu, en Garamond
 * 26 justifié ; entre deux parties, les rangées de livres que la biographie appelle ([er_rangee]). Puis, comme avant,
 * ses livres et leurs filtres, ses rôles, ce qui l'entoure ; « Pour aller plus loin » à la fin.
 *
 * Seulement pour une personne qui a une biographie ; les autres gardent la tête de page de toujours. Les styles sont
 * ceux de l'encyclopédie (assets/css/43-encyclopedie.css), et ce qui est propre à la personne (44-personne-b2.css).
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

// Où la bande de la page se glisse, dans l'ouverture d'une personne (remplacée par patterns/librairie.php).
const ER_PB2_BANDE = '<!--er-bande-->';

/**
 * Le nom sur deux lignes, comme sur la planche T1 : le prénom, puis le nom (le dernier mot).
 *
 * @param string $nom Le nom.
 */
function er_pb2_nom( $nom ) {
	$nom = trim( (string) $nom );
	$i   = strrpos( $nom, ' ' );
	if ( false === $i ) {
		return esc_html( $nom );
	}
	return '<span class="er-pb2-nom-ligne">' . esc_html( substr( $nom, 0, $i ) ) . '</span> <span class="er-pb2-nom-ligne">' . esc_html( substr( $nom, $i + 1 ) ) . '</span>';
}

/**
 * La biographie en parties : chaque <h3> ouvre une partie (son titre, son ancre, son texte).
 *
 * @param string $html La biographie, codes courts déjà dépliés.
 * @return array[] array( titre, ancre, html ).
 */
function er_pb2_parties( $html ) {
	$morceaux = preg_split( '#<h3[^>]*>(.*?)</h3>#isu', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$parties  = array();
	$debut    = trim( (string) array_shift( $morceaux ) );
	if ( '' !== wp_strip_all_tags( $debut ) ) {
		$parties[] = array( '', '', $debut );
	}
	for ( $i = 0; $i < count( $morceaux ); $i += 2 ) {
		$titre     = trim( wp_strip_all_tags( $morceaux[ $i ] ) );
		$parties[] = array( $titre, sanitize_title( remove_accents( $titre ) ), isset( $morceaux[ $i + 1 ] ) ? trim( $morceaux[ $i + 1 ] ) : '' );
	}
	return $parties;
}

/**
 * L'ouverture d'une personne (tête, sommaire, repères, biographie), ou '' si elle n'a pas de biographie. Entre la
 * tête et le reste, la marque ER_PB2_BANDE, où la page glisse sa bande.
 *
 * @param WP_Term $t La personne.
 */
function er_pb2_ouverture( $t ) {
	if ( ! $t instanceof WP_Term ) {
		return '';
	}
	$meta = fn( $cle ) => trim( (string) get_term_meta( $t->term_id, $cle, true ) );
	$bio  = $meta( 'er_biographie' );
	if ( '' === $bio ) {
		return '';
	}
	$naissance = $meta( 'er_naissance' );
	$deces     = $meta( 'er_deces' );
	$tete      = er_pb2_tete( $t, true );

	// La biographie, partie par partie.
	// Les codes courts après les paragraphes : une rangée reste entière, hors des <p>.
	// Les titres des livres de la librairie et les noms des personnes qui ont leur page y deviennent des liens, d'eux-mêmes
	// (liens-livres.php, liens-personnes.php ; André, 10 déc. 2026 : « des livres qui ne renvoient à rien »).
	$parties = er_pb2_parties( apply_filters( 'er_lier_titres', do_shortcode( shortcode_unautop( wpautop( $bio ) ) ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	$corps   = '';
	$n       = 0;
	foreach ( $parties as list( $titre, $ancre, $html ) ) {
		// Les rangées de livres sortent de la colonne : elles viennent après la partie, de marge à marge.
		$rangees = '';
		$html    = preg_replace_callback(
			'#<!--er-rangee-->(.*?)<!--/er-rangee-->#su',
			function ( $m ) use ( &$rangees ) {
				$rangees .= preg_replace( array( '#^\s*</p>\s*#', '#\s*<p>\s*$#' ), '', $m[1] );
				return '';
			},
			$html
		);
		$html   = preg_replace( '#<p>\s*</p>#', '', $html );
		$corps .= '<section class="er-en-partie er-pb2-partie">'
			. ( '' !== $titre ? '<p class="er-en-num">' . ( ++$n ) . '</p><h2 class="er-en-intertitre" id="' . esc_attr( $ancre ) . '">' . esc_html( $titre ) . '</h2>' : '' )
			. $html . '</section>' . $rangees;
	}

	// Le sommaire : les parties de la biographie. Ses livres, ses rôles et ce qui l'entoure sont dans la bande de la
	// page, accrochée sous la tête, la même que chez une personne sans fiche (André, 10 déc. 2026).
	$entrees = array();
	foreach ( $parties as list( $titre, $ancre ) ) {
		if ( '' !== $titre ) {
			$entrees[] = '<li><a href="#' . esc_attr( $ancre ) . '">' . esc_html( $titre ) . '</a></li>';
		}
	}
	$sommaire = count( $entrees ) > 1 ? '<ul class="er-en-sommaire er-pb2-sommaire">' . implode( '', $entrees ) . '</ul>' : '';

	// Les repères : la naissance, la mort, ses livres à la librairie.
	$livres  = function_exists( 'er_personne_livres' ) ? er_personne_livres( $t ) : array();
	$nombre  = isset( $livres['auteur'] ) ? count( $livres['auteur'] ) : 0;
	$reperes = array_filter(
		array(
			__( 'Naissance', 'editeurs-reunis' )      => $naissance,
			__( 'Mort', 'editeurs-reunis' )           => $deces,
			__( 'À la librairie', 'editeurs-reunis' ) => $nombre ? sprintf( /* translators: %s : un nombre de livres. */ _n( '%s livre', '%s livres', $nombre, 'editeurs-reunis' ), number_format_i18n( $nombre ) ) : '',
		)
	);
	$dl      = '';
	foreach ( $reperes as $a => $b ) {
		$dl .= '<div><dt>' . esc_html( $a ) . '</dt><dd>' . esc_html( $b ) . '</dd></div>';
	}
	$reperes = $dl ? '<aside class="er-pb2-reperes"><p class="er-pb2-reperes-titre">' . esc_html__( 'Repères', 'editeurs-reunis' ) . '</p><dl>' . $dl . '</dl></aside>' : '';

	// La bande de la page (patterns/librairie.php) se glisse entre la tête et la biographie, hors des deux : accrochée en
	// haut de l'écran, elle reste là jusqu'au bas de la page, pas seulement le long de la biographie.
	return '<div class="er-en er-pb2 alignfull">' . $tete . '</div>' . ER_PB2_BANDE
		. '<div class="er-en er-pb2 er-pb2-suite alignfull" id="biographie">' . $sommaire . $reperes . $corps . '</div>';
}

/**
 * La tête de la page d'une personne, au centre, à la manière d'un article de l'encyclopédie : sa qualité, son nom,
 * son nom dans l'autre écriture. Avec sa biographie : le chapô (sa présentation) et qui l'a rédigée, le nom sur deux
 * lignes ; sans biographie (la tête P3, retenue par André le 10 déc. 2026) : le nom tel qu'il tient, puis ses années.
 * Une personne qui reçoit sa fiche garde ainsi sa tête : la biographie vient dessous.
 *
 * @param WP_Term $t       La personne.
 * @param bool    $complet Avec sa biographie.
 */
function er_pb2_tete( $t, $complet ) {
	$meta  = fn( $cle ) => trim( (string) get_term_meta( $t->term_id, $cle, true ) );
	$sur   = $meta( 'er_qualite' );
	$russe = function_exists( 'er_nom_russe' ) && function_exists( 'er_autres_graphies' ) ? er_nom_russe( er_autres_graphies( $t->term_id ), $t->name, $meta( 'er_nom_russe' ) ) : '';
	$chapo = '';
	$par   = '';
	$apres = '';
	if ( $complet ) {
		$par          = $meta( 'er_biographie_par' );
		$presentation = preg_split( '/\R\s*\R/u', trim( (string) $t->description ), 2 );
		if ( '' !== trim( (string) $presentation[0] ) ) {
			$chapo = '<p class="er-en-chapo">' . wp_kses_post( $presentation[0] )
				. ( isset( $presentation[1] ) && '' !== trim( $presentation[1] ) ? ' <span class="er-en-chapo-suite">' . wp_kses_post( trim( $presentation[1] ) ) . '</span>' : '' ) . '</p>';
			// Les titres des livres et les noms des personnes s'y lient d'eux-mêmes, comme dans tous les textes du site.
			$chapo = apply_filters( 'er_lier_titres', $chapo ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		}
	} else {
		$annees = function_exists( 'er_annees_auteur' ) ? er_annees_auteur( $t->term_id ) : '';
		$apres  = '' !== $annees ? '<p class="er-pb2-annees">' . esc_html( $annees ) . '</p>' : '';
	}
	return '<header class="er-en-tete er-pb2-tete">'
		. ( '' !== $sur ? '<p class="er-en-sur">' . esc_html( $sur ) . '</p>' : '' )
		. '<h1 class="er-en-titre er-pb2-nom"' . ( preg_match( '/\p{Cyrillic}/u', $t->name ) ? ' lang="ru"' : '' ) . '>' . ( $complet ? er_pb2_nom( $t->name ) : esc_html( $t->name ) ) . '</h1>'
		. ( '' !== $russe ? '<p class="er-en-ru"' . ( preg_match( '/\p{Cyrillic}/u', $russe ) ? ' lang="ru"' : '' ) . '>' . esc_html( $russe ) . '</p>' : '' )
		. $apres
		. $chapo
		// Qui a écrit la biographie, comme la signature d'un article de l'encyclopédie (André, 9 déc. 2026).
		. ( '' !== $par ? '<p class="er-en-sig">' . esc_html( sprintf( /* translators: %s : qui a rédigé la biographie. */ __( 'Par %s', 'editeurs-reunis' ), $par ) ) . '</p>' : '' )
		. '</header>';
}

/**
 * La tête d'une personne sans biographie (P3, 10 déc. 2026) : la même que celle d'une personne qui a sa fiche, sans le
 * chapô ; la bande et ses livres viennent dessous (patterns/librairie.php).
 *
 * @param WP_Term $t La personne.
 */
function er_pb2_tete_seule( $t ) {
	return $t instanceof WP_Term ? '<div class="er-en er-pb2 er-pb2-sans-fiche alignfull">' . er_pb2_tete( $t, false ) . '</div>' : '';
}

/**
 * La fin de la page d'une personne : ses photos, s'il y en a ; « Pour aller plus loin » (l'article de l'encyclopédie,
 * les liens de la fiche), en grands mots au centre. '' s'il n'y a ni l'un ni l'autre.
 *
 * @param WP_Term $t La personne.
 */
function er_pb2_fin( $t ) {
	if ( ! $t instanceof WP_Term ) {
		return '';
	}
	$meta   = fn( $cle ) => (string) get_term_meta( $t->term_id, $cle, true );
	$html   = '';
	$photos = array_filter( array_map( 'absint', explode( ',', $meta( 'er_photos' ) ) ) );
	if ( $photos ) {
		$html .= '<section class="er-pb2-photos" id="photos"><p class="er-pb2-fin-sur">' . esc_html__( 'Photos', 'editeurs-reunis' ) . '</p><ul>';
		foreach ( $photos as $p ) {
			$legende = wp_get_attachment_caption( $p );
			$html   .= '<li><figure><a href="' . esc_url( (string) wp_get_attachment_image_url( $p, 'full' ) ) . '">' . wp_get_attachment_image( $p, 'medium_large', false, array( 'loading' => 'lazy' ) ) . '</a>'
				. ( $legende ? '<figcaption>' . esc_html( $legende ) . '</figcaption>' : '' ) . '</figure></li>';
		}
		$html .= '</ul></section>';
	}
	$liens = array();
	$page  = (int) $meta( 'er_page' );
	if ( $page && 'publish' === get_post_status( $page ) ) {
		$liens[] = '<a href="' . esc_url( get_permalink( function_exists( 'pll_get_post' ) ? ( pll_get_post( $page ) ?: $page ) : $page ) ) . '">' . esc_html__( 'L’article de l’encyclopédie', 'editeurs-reunis' ) . '</a>';
	}
	foreach ( preg_split( '/\R/', $meta( 'er_liens' ) ) as $ligne ) {
		list( $titre, $url ) = array_map( 'trim', array_pad( explode( '|', $ligne, 2 ), 2, '' ) );
		if ( '' === $url ) {
			$url = $titre;
		}
		if ( preg_match( '#^https?://#', $url ) ) {
			$liens[] = '<a href="' . esc_url( $url ) . '"' . ( 0 === strpos( $url, home_url() ) ? '' : ' rel="noopener"' ) . '>' . esc_html( $titre ) . '</a>';
		}
	}
	if ( $liens ) {
		$html .= '<section class="er-pb2-loin"><p class="er-pb2-fin-sur">' . esc_html__( 'Pour aller plus loin', 'editeurs-reunis' ) . '</p><p class="er-pb2-loin-liens">'
			. implode( '<span class="er-pb2-loin-point" aria-hidden="true"> · </span>', $liens ) . '</p></section>';
	}
	return '' === $html ? '' : '<div class="er-en er-pb2-fin alignfull">' . $html . '</div>';
}

/**
 * Une rangée de livres, dans une biographie, entre deux parties : trois livres sur le triptyque, de marge à marge.
 * [er_rangee titre="Deux romans du camp" livres="В круге первом|Le premier cercle"] : les livres par leur titre, tels
 * qu'ils sont dans la librairie (les majuscules, les accents et la ponctuation comptent peu). Le titre seul, sans
 * « À la librairie » devant (André, 1er déc. 2026) Sans prix : le livre, son titre et son auteur, au fil du texte (André,
 * 9 déc. 2026 : « enlève les prix stp dans le corps du texte »).
 *
 * @param array $att titre, livres.
 */
function er_rangee( $att = array() ) {
	$att = shortcode_atts(
		array(
			'titre'  => '',
			'livres' => '',
		),
		$att,
		'er_rangee'
	);
	if ( ! function_exists( 'wc_get_products' ) || ! function_exists( 'er_recherche_vue' ) ) {
		return '';
	}
	$net    = function ( $s ) {
		$s = remove_accents( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) );
		$s = str_replace( array( '’', '‘', '«', '»', '–', '—' ), array( "'", "'", '', '', '-', '-' ), $s );
		return trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', mb_strtolower( $s ) ) );
	};
	$cartes = '';
	foreach ( array_filter( array_map( 'trim', explode( '|', $att['livres'] ) ) ) as $titre ) {
		$trouves = wc_get_products(
			array(
				'status' => 'publish',
				's'      => $titre,
				// Assez large pour un titre d'un mot : « Nouvelles » d'Ivan Bounine venait après huit livres qui ont le
				// mot dans leur titre (9 déc. 2026).
				'limit'  => 60,
			)
		);
		foreach ( $trouves as $l ) {
			if ( $net( $l->get_name() ) === $net( $titre ) ) {
				$cartes .= '<div class="er-pb2-livre">' . er_recherche_vue( $l, false ) . '</div>';
				break;
			}
		}
	}
	if ( '' === $cartes ) {
		return '';
	}
	return '<!--er-rangee--><section class="er-pb2-rangee">' . ( '' !== $att['titre'] ? '<p class="er-pb2-rangee-titre">' . esc_html( $att['titre'] ) . '</p>' : '' )
		. '<div class="er-pb2-rangee-livres">' . $cartes . '</div></section><!--/er-rangee-->';
}
add_shortcode( 'er_rangee', 'er_rangee' );
