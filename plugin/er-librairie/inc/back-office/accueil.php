<?php
/**
 * L'accueil du back-office, piste E3 « Des mots » (19 déc. 2026) : une page à part, très épurée. « Bonjour » et le
 * jour, une grande recherche, les gestes courants en simples mots ; rien d'autre. Le tableau de bord garde sa page,
 * juste en dessous dans le menu. C'est ici qu'on arrive en se connectant. Avec BerdIAev, la scène (plus bas).
 *
 * La recherche est celle de la barre du haut (back-office-barre.js se branche sur tout formulaire « er-chercher ») :
 * sur cette page, la petite de la barre s'efface, la grande la remplace.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ce que dit le champ vide : ce que la recherche trouve vraiment pour cette personne.
 *
 * @param bool $livres     Elle modifie les livres.
 * @param bool $commandes  Elle modifie les commandes.
 * @param bool $redaction  Elle écrit (journal, événements, pages).
 * @param bool $rencontres Les événements existent.
 * @return string
 */
function er_accueil_invite( $livres, $commandes, $redaction, $rencontres ) {
	$quoi = array();
	if ( $livres ) {
		$quoi[] = __( 'un livre', 'er-librairie' );
	}
	if ( $commandes ) {
		$quoi[] = __( 'une commande', 'er-librairie' );
		$quoi[] = __( 'un client', 'er-librairie' );
	}
	if ( $redaction ) {
		$quoi[] = $rencontres ? __( 'une rencontre', 'er-librairie' ) : __( 'un article', 'er-librairie' );
	}
	if ( ! $quoi ) {
		return '';
	}
	/* translators: %s : ce qu'on peut chercher, « un livre, une commande ». */
	return sprintf( __( 'Chercher %s', 'er-librairie' ), implode( ', ', $quoi ) );
}

/**
 * Les pictos des gestes : un trait de 1,5 px dans un carré de 24, à la couleur du texte.
 *
 * @param string $nom Le geste.
 * @return string Le SVG.
 */
function er_accueil_picto( $nom ) {
	$traits = array(
		'loupe'      => '<circle cx="10.5" cy="10.5" r="6.25"/><path d="M15.2 15.2 20 20"/>',
		'livre'      => '<path d="M6 3.75h11.25v16.5H7.5A1.5 1.5 0 0 1 6 18.75z"/><path d="M6 17.25h11.25"/><path d="M9.75 7.5h4.5"/>',
		'commandes'  => '<path d="M3.75 7.5 12 3.75l8.25 3.75v9L12 20.25 3.75 16.5z"/><path d="M3.75 7.5 12 11.25l8.25-3.75M12 11.25v9"/>',
		'rencontre'  => '<path d="M3.75 5.25h16.5v15H3.75z"/><path d="M3.75 9.75h16.5M8.25 3v4.5M15.75 3v4.5"/>',
		'exposition' => '<path d="M4.5 4.5h15v15h-15z"/><path d="M4.5 15.75l4.5-4.5 3.75 3.75 2.25-2.25 4.5 4.5"/>',
		'journal'    => '<path d="M4.5 19.5l1-4.25L15.75 5l3.25 3.25L8.75 18.5z"/><path d="M13.5 7.25l3.25 3.25"/>',
		'video'      => '<path d="M3.75 5.25h16.5v13.5H3.75z"/><path d="M10.25 9.25v5.5l4.75-2.75z" fill="currentColor"/>',
	);
	return '<svg class="er-accueil__picto" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" '
		. 'stroke-linejoin="round" stroke-linecap="round" aria-hidden="true" focusable="false">' . ( $traits[ $nom ] ?? '' ) . '</svg>';
}

/**
 * Les gestes de cette personne : [ picto, texte, adresse, nombre, espace ]. L'espace (celui du menu, espaces.php)
 * colore le picto (André, 19 déc. : des touches de couleur, comme au tableau de bord).
 *
 * @return array[]
 */
function er_accueil_gestes() {
	$redaction = current_user_can( 'edit_posts' );
	$a_faire   = current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_orders_count' ) ? (int) wc_orders_count( 'processing' ) : 0;
	$gestes    = array(
		array( 'livre', __( 'Ajouter un produit', 'er-librairie' ), 'post-new.php?post_type=product', current_user_can( 'edit_products' ), 'boutique' ),
		array( 'commandes', __( 'Préparer les commandes', 'er-librairie' ), 'admin.php?page=wc-orders&status=wc-processing', current_user_can( 'edit_shop_orders' ), 'boutique' ),
		array( 'rencontre', __( 'Annoncer une rencontre', 'er-librairie' ), 'admin.php?page=er-annoncer', $redaction && post_type_exists( 'er_evenement' ), 'evenements' ),
		array( 'exposition', __( 'Ajouter une exposition', 'er-librairie' ), 'post-new.php?post_type=er_exposition', $redaction && post_type_exists( 'er_exposition' ), 'evenements' ),
		array( 'journal', __( 'Écrire dans le journal', 'er-librairie' ), 'post-new.php', $redaction, 'journal' ),
		array( 'video', __( 'Ajouter une vidéo', 'er-librairie' ), 'post-new.php?post_type=er_media', $redaction && post_type_exists( 'er_media' ), 'videos' ),
	);
	$retenus   = array();
	foreach ( $gestes as list( $picto, $texte, $adresse, $droit, $espace ) ) {
		if ( $droit ) {
			$retenus[] = array( $picto, $texte, admin_url( $adresse ), 'commandes' === $picto ? $a_faire : 0, $espace );
		}
	}
	return $retenus;
}

/**
 * La page.
 */
function er_accueil_page() {
	$livres    = current_user_can( 'edit_products' );
	$commandes = current_user_can( 'edit_shop_orders' );
	$invite    = er_accueil_invite( $livres, $commandes, current_user_can( 'edit_posts' ), post_type_exists( 'er_evenement' ) );

	// Avec BerdIAev : la scène (piste 2, retenue le 19 déc.).
	if ( function_exists( 'er_ia_peut' ) && er_ia_peut() ) {
		echo er_accueil_scene( $invite, $livres ); // phpcs:ignore WordPress.Security.EscapeOutput -- du HTML échappé morceau par morceau.
		return;
	}

	echo '<div class="wrap er-accueil"><div class="er-accueil__centre">';
	/* translators: %s: le prénom */
	echo '<h1 class="er-accueil__bonjour">' . esc_html( sprintf( __( 'Bonjour, %s', 'er-librairie' ), er_tdb_prenom( wp_get_current_user() ) ) ) . '</h1>';
	echo '<p class="er-accueil__phrase">' . esc_html( er_tdb_phrase() ) . '</p>';

	if ( '' !== $invite ) {
		// Sans clé, l'administrateur voit où brancher l'assistant.
		$brancher = '';
		if ( current_user_can( 'manage_options' ) && function_exists( 'er_ia_cle' ) && '' === er_ia_cle() ) {
			$brancher = '<p class="er-accueil__brancher"><a href="' . esc_url( admin_url( 'options-general.php?page=er-assistant-reglages' ) ) . '">'
				. esc_html__( 'Brancher l’assistant : il manque sa clé →', 'er-librairie' ) . '</a></p>';
		}
		echo '<form class="er-chercher er-chercher--accueil" role="search" method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '">'
			. ( $livres ? '<input type="hidden" name="post_type" value="product">' : '' )
			. er_accueil_picto( 'loupe' ) // phpcs:ignore WordPress.Security.EscapeOutput -- un SVG fixe.
			. '<input id="er-accueil-champ" class="er-chercher-champ" type="search" name="s" autocomplete="off" spellcheck="false" enterkeyhint="search"'
			. ' placeholder="' . esc_attr( $invite ) . '" aria-label="' . esc_attr( $invite ) . '" role="combobox"'
			. ' aria-autocomplete="list" aria-expanded="false" aria-controls="er-accueil-resultats">'
			. '<kbd class="er-chercher-touche" aria-hidden="true">/</kbd>'
			. '<div id="er-accueil-resultats" class="er-chercher-resultats" role="listbox" hidden></div>'
			. '</form>' . $brancher; // phpcs:ignore WordPress.Security.EscapeOutput -- un lien échappé.
	}

	$gestes = er_accueil_gestes();
	if ( $gestes ) {
		echo '<ul class="er-accueil__gestes">';
		foreach ( $gestes as list( $picto, $texte, $adresse, $nombre, $espace ) ) {
			$couleurs = function_exists( 'er_nav_style' ) ? er_nav_style( $espace ) : '';
			echo '<li><a href="' . esc_url( $adresse ) . '"' . $couleurs . '>' . er_accueil_picto( $picto ) . esc_html( $texte ) // phpcs:ignore WordPress.Security.EscapeOutput -- un SVG fixe, des couleurs échappées.
				. ( $nombre ? '<span class="er-accueil__nombre">' . esc_html( number_format_i18n( $nombre ) ) . '</span>' : '' ) . '</a></li>';
		}
		echo '</ul>';
	}
	echo '</div>';
	echo '<p class="er-accueil__tableau"><a href="' . esc_url( admin_url( 'admin.php?page=er-tableau' ) ) . '">' . esc_html__( 'Les statistiques →', 'er-librairie' ) . '</a></p>';
	echo '</div>';
}

/* La scène (piste 2, 19 déc. 2026) --------------------------------------------------------------------------------
 *
 * L'accueil est la maison de BerdIAev : en haut, à la pervenche, le bonjour et la boîte, le personnage debout
 * derrière ; dessous, sur le papier, trois colonnes : les gestes (« Aller vite »), ce qui attend, et ce que BerdIAev
 * peut prendre en charge avec ce qui vient. Au téléphone, une seule colonne : la scène, ce que BerdIAev peut prendre
 * en charge (toujours sur la pervenche), ce qui attend, les gestes, ce qui vient.
 *
 * Sur ordinateur, « BerdIAev parle » (C, 20 déc. ; Figma, « Accueil sur ordi — le bonjour ») : il se tient à gauche,
 * le doigt levé vers son bonjour, posé juste au-dessus de la boîte. À l'arrivée, une fois par session, il sort de
 * derrière la boîte et son bonjour vient mot après mot, puis sa phrase (la page « L'accueil, C : l'entrée de
 * BerdIAev », au ralenti : André, 20 déc., « je préfère le ralenti »). La boîte, elle, ne bouge jamais.
 */

/**
 * Un texte mot à mot, pour l'entrée : chaque mot dans son <span>, avec son rang (--i), qui règle son retard.
 *
 * @param string $texte Le texte (« Bonjour, André »).
 * @return string Du HTML échappé.
 */
function er_accueil_mots( $texte ) {
	$mots = preg_split( '/\s+/u', trim( (string) $texte ), -1, PREG_SPLIT_NO_EMPTY );
	$h    = array();
	foreach ( $mots as $i => $mot ) {
		$h[] = '<span class="er-mot" style="--i:' . (int) $i . '">' . esc_html( $mot ) . '</span>';
	}
	return implode( ' ', $h );
}

/**
 * La page avec BerdIAev.
 *
 * @param string $invite Ce que la recherche trouve.
 * @param bool   $livres La personne modifie les livres.
 * @return string Le HTML, échappé.
 */
function er_accueil_scene( $invite, $livres ) {
	/* translators: %s: le prénom */
	$bonjour = sprintf( __( 'Bonjour, %s', 'er-librairie' ), er_tdb_prenom( wp_get_current_user() ) );
	return '<div class="wrap er-accueil ia-accueil">'
		. '<div class="ia-scene"><div class="ia-scene__dans"><h1 class="er-accueil__bonjour" aria-label="' . esc_attr( $bonjour ) . '">' . er_accueil_mots( $bonjour ) . '</h1>'
		. '<p class="er-accueil__phrase">' . esc_html( er_tdb_phrase() ) . '</p>' . er_ia_accueil_boite( $invite, $livres ) . '</div></div>'
		. '<div class="ia-accueil__bas">'
		// La recherche restée vide et les commandes viennent dans « Ce qui attend » : pas deux fois.
		. '<section class="ia-bloc ia-bloc--idees">' . er_ia_accueil_idees( array( 'recherche', 'commandes' ) ) . '</section>'
		. '<section class="ia-bloc ia-bloc--attend">' . er_accueil_attend() . '</section>'
		. '<section class="ia-bloc ia-bloc--vite">' . er_accueil_vite() . '</section>'
		. '<section class="ia-bloc ia-bloc--avenir">' . er_accueil_avenir() . '</section>'
		. '</div>'
		. '<p class="er-accueil__tableau"><a href="' . esc_url( admin_url( 'admin.php?page=er-tableau' ) ) . '">' . esc_html__( 'Les statistiques →', 'er-librairie' ) . '</a></p>'
		. '</div>';
}

/**
 * Une ligne de « Ce qui attend » : en tête un carré (ou le visage de BerdIAev), le titre, une ou deux lignes de
 * détail, et ce qu'on peut faire.
 *
 * @param string $tete   Le carré ou le visage (HTML).
 * @param string $titre  Le titre.
 * @param string $detail Le détail, ou ''.
 * @param string $depuis Depuis quand, ou ''.
 * @param string $agir   Le lien ou le bouton (HTML).
 * @param string $espace L'espace (ses couleurs), ou ''.
 * @return string
 */
function er_accueil_attend_ligne( $tete, $titre, $detail, $depuis, $agir, $espace = '' ) {
	$style = '' !== $espace && function_exists( 'er_nav_style' ) ? er_nav_style( $espace ) : '';
	// Les guillemets ne se séparent pas de ce qu'ils citent, au bout d'une ligne.
	$insecable = fn( $t ) => str_replace( array( '« ', ' »' ), array( "«\u{00A0}", "\u{00A0}»" ), esc_html( $t ) );
	return '<li' . $style . '>' . $tete . '<span class="ia-attend__mots"><span class="ia-attend__titre">' . $insecable( $titre ) . '</span>'
		. ( '' !== $detail ? '<span class="ia-attend__detail">' . $insecable( $detail ) . '</span>' : '' )
		. ( '' !== $depuis ? '<span class="ia-attend__depuis">' . esc_html( $depuis ) . '</span>' : '' )
		. '</span>' . $agir . '</li>';
}

/**
 * Ce qui attend : les commandes à préparer, les conversations de BerdIAev qui attendent une réponse, la recherche
 * que les lecteurs ont faite sans rien trouver.
 *
 * @return string Le HTML, échappé.
 */
function er_accueil_attend() {
	$lignes = '';
	$carre  = fn( $picto ) => '<span class="ia-attend__carre">' . er_accueil_picto( $picto ) . '</span>';

	if ( current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_orders_count' ) ) {
		$n = (int) wc_orders_count( 'processing' );
		if ( $n ) {
			$adresse  = admin_url( 'admin.php?page=wc-orders&status=wc-processing' );
			$detail   = '';
			$depuis   = '';
			$anciens  = function_exists( 'wc_get_orders' ) ? wc_get_orders(
				array(
					'status'  => 'processing',
					'limit'   => 1,
					'orderby' => 'date',
					'order'   => 'ASC',
				)
			) : array();
			$commande = $anciens ? reset( $anciens ) : null;
			if ( $commande ) {
				$date = $commande->get_date_created();
				/* translators: %s : la date (« 23 novembre »). */
				$depuis = $date ? sprintf( __( 'depuis le %s', 'er-librairie' ), wp_date( 'j F', $date->getTimestamp() ) ) : '';
				/* translators: %s : le numéro de la commande. */
				$numero = sprintf( __( 'n° %s', 'er-librairie' ), $commande->get_order_number() );
				if ( 1 === $n ) {
					$total   = html_entity_decode( wp_strip_all_tags( wc_price( $commande->get_total(), array( 'currency' => $commande->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
					$detail  = implode( ' · ', array_filter( array( $numero, trim( $commande->get_formatted_billing_full_name() ), $total ) ) );
					$adresse = $commande->get_edit_order_url();
				} else {
					/* translators: %s : « n° 75 ». */
					$detail = sprintf( __( 'la plus ancienne : %s', 'er-librairie' ), $numero );
				}
			}
			$lignes .= er_accueil_attend_ligne(
				$carre( 'commandes' ),
				/* translators: %s : le nombre de commandes. */
				sprintf( _n( '%s commande à préparer', '%s commandes à préparer', $n, 'er-librairie' ), number_format_i18n( $n ) ),
				$detail,
				$depuis,
				'<a class="ia-attend__agir" href="' . esc_url( $adresse ) . '">' . esc_html__( 'Préparer', 'er-librairie' ) . ' →</a>',
				'boutique'
			);
		}
	}

	if ( function_exists( 'er_ia_conversations' ) ) {
		$attendent = array_filter( er_ia_conversations( 40 ), fn( $c ) => 'attend' === $c['etat'] );
		foreach ( array_slice( $attendent, 0, 3 ) as $c ) {
			$lignes .= er_accueil_attend_ligne(
				er_ia_avatar_html( 36 ),
				$c['titre'],
				er_ia_a_confirmer( $c['id'] ),
				'',
				'<a class="ia-attend__agir ia-attend__agir--ia" href="' . esc_url( $c['adresse'] ) . '">' . esc_html__( 'Voir', 'er-librairie' ) . '</a>'
			);
		}
	}

	$recherche = function_exists( 'er_ia_recherche_vide' ) ? er_ia_recherche_vide() : null;
	if ( $recherche ) {
		$lignes .= er_accueil_attend_ligne(
			$carre( 'loupe' ),
			/* translators: %s : ce qui a été cherché. */
			sprintf( __( '« %s » ne donne rien', 'er-librairie' ), $recherche['mot'] ),
			/* translators: %d : combien de fois. */
			sprintf( _n( 'cherché %d fois sur le site', 'cherché %d fois sur le site', $recherche['fois'], 'er-librairie' ), $recherche['fois'] ),
			'',
			'<button type="button" class="ia-attend__agir" data-demande="' . esc_attr( $recherche['demande'] ) . '">' . esc_html__( 'Comprendre', 'er-librairie' ) . ' →</button>',
			'site'
		);
	}

	return '<p class="ia-bloc__titre">' . esc_html__( 'Ce qui attend', 'er-librairie' ) . '</p>'
		. ( '' !== $lignes ? '<ul class="ia-attend">' . $lignes . '</ul>' : '<p class="ia-bloc__vide">' . esc_html__( 'Rien n’attend.', 'er-librairie' ) . '</p>' );
}

/**
 * Les gestes, en liste : « Aller vite ».
 *
 * @return string Le HTML, échappé.
 */
function er_accueil_vite() {
	$gestes = er_accueil_gestes();
	if ( ! $gestes ) {
		return '';
	}
	$h = '<p class="ia-bloc__titre">' . esc_html__( 'Aller vite', 'er-librairie' ) . '</p><ul class="ia-vite">';
	foreach ( $gestes as list( $picto, $texte, $adresse, $nombre, $espace ) ) {
		$h .= '<li><a href="' . esc_url( $adresse ) . '"' . ( function_exists( 'er_nav_style' ) ? er_nav_style( $espace ) : '' ) . '>' . er_accueil_picto( $picto )
			. '<span class="ia-vite__mot">' . esc_html( $texte ) . '</span>'
			. ( $nombre ? '<span class="ia-vite__n">' . esc_html( number_format_i18n( $nombre ) ) . '</span>' : '' ) . '</a></li>';
	}
	return $h . '</ul>';
}

/**
 * Ce qui vient : les deux prochaines rencontres (les annulées en moins) ; sinon, de quoi en annoncer une.
 *
 * @return string Le HTML, échappé.
 */
function er_accueil_avenir() {
	if ( ! current_user_can( 'edit_posts' ) || ! post_type_exists( 'er_evenement' ) || ! function_exists( 'er_tdb_rencontres' ) ) {
		return '';
	}
	$lignes = '';
	$n      = 0;
	foreach ( er_tdb_rencontres( 6 ) as $r ) {
		$debut = function_exists( 'er_evt_date' ) ? er_evt_date( $r->ID ) : null;
		if ( ! $debut || 'annule' === get_post_meta( $r->ID, 'er_etat', true ) ) {
			continue;
		}
		$lignes .= '<li><a href="' . esc_url( (string) get_edit_post_link( $r->ID, 'url' ) ) . '"><span class="ia-avenir__quand">'
			. esc_html( ucfirst( wp_date( 'l j F', $debut->getTimestamp() ) ) ) . ( 'draft' === $r->post_status ? ' · ' . esc_html__( 'brouillon', 'er-librairie' ) : '' ) . '</span>'
			. '<span class="ia-avenir__titre">' . esc_html( wp_strip_all_tags( get_the_title( $r ) ) ) . '</span></a></li>';
		if ( ++$n >= 2 ) {
			break;
		}
	}
	$annoncer = '<a class="ia-bloc__lien"' . ( function_exists( 'er_nav_style' ) ? er_nav_style( 'evenements' ) : '' ) . ' href="' . esc_url( admin_url( 'admin.php?page=er-annoncer' ) ) . '">'
		. esc_html__( 'Annoncer une rencontre', 'er-librairie' ) . ' →</a>';
	return '<p class="ia-bloc__titre">' . esc_html__( 'À venir', 'er-librairie' ) . '</p>'
		. ( '' !== $lignes ? '<ul class="ia-avenir">' . $lignes . '</ul>' : '<p class="ia-bloc__vide">' . esc_html__( 'Aucune rencontre annoncée.', 'er-librairie' ) . '</p>' . $annoncer );
}

// L'entrée « Accueil », en tête du menu, avant le tableau de bord (rang 2).
add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Accueil', 'er-librairie' ), __( 'Accueil', 'er-librairie' ), 'read', 'er-accueil', 'er_accueil_page', 'dashicons-admin-home', 1 );
	},
	5
);

add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( 'toplevel_page_er-accueil' === $ecran ) {
			wp_enqueue_style( 'er-accueil', plugins_url( 'assets/css/accueil.css', dirname( __DIR__ ) ), array( 'er-back-office' ), er_bo_version( 'assets/css/accueil.css' ) );
		}
	}
);

// L'entrée de BerdIAev, une fois par session : la classe est posée avant que la page se dessine, pour qu'on ne voie
// pas d'abord la scène toute faite. Sans sessionStorage (navigation privée stricte), pas d'entrée.
add_action(
	'admin_head',
	function () {
		if ( ! er_accueil_ici() || ! function_exists( 'er_ia_peut' ) || ! er_ia_peut() ) {
			return;
		}
		wp_print_inline_script_tag( "try{if(!sessionStorage.getItem('er-entree')){document.documentElement.classList.add('er-entree');sessionStorage.setItem('er-entree','1');}}catch(e){}" );
	}
);

/**
 * Sommes-nous sur l'accueil ?
 *
 * @return bool
 */
function er_accueil_ici() {
	$ecran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $ecran && 'toplevel_page_er-accueil' === $ecran->id;
}
