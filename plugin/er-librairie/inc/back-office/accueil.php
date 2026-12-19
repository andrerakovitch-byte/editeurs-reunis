<?php
/**
 * L'accueil du back-office, piste E3 « Des mots » (19 déc. 2026) : une page à part, très épurée. « Bonjour » et le
 * jour, une grande recherche, les gestes courants en simples mots ; rien d'autre. Le tableau de bord garde sa page,
 * juste en dessous dans le menu. C'est ici qu'on arrive en se connectant.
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
		array( 'livre', __( 'Ajouter un livre', 'er-librairie' ), 'post-new.php?post_type=product', current_user_can( 'edit_products' ), 'boutique' ),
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

	// Avec l'assistant (A1 retravaillé, puis BerdIAev, 19 déc.) : une seule boîte pour chercher ou demander, posée avec
	// le bonjour et ce qu'il peut prendre en charge sur une « scène » (à la pervenche, au téléphone).
	$assistant = function_exists( 'er_ia_peut' ) && er_ia_peut();
	echo '<div class="wrap er-accueil"><div class="er-accueil__centre">' . ( $assistant ? '<div class="ia-scene">' : '' );
	/* translators: %s: le prénom */
	echo '<h1 class="er-accueil__bonjour">' . esc_html( sprintf( __( 'Bonjour, %s', 'er-librairie' ), er_tdb_prenom( wp_get_current_user() ) ) ) . '</h1>';
	echo '<p class="er-accueil__phrase">' . esc_html( er_tdb_phrase() ) . '</p>';

	if ( $assistant ) {
		echo er_ia_accueil_boite( $invite, $livres ); // phpcs:ignore WordPress.Security.EscapeOutput -- du HTML échappé.
	} elseif ( '' !== $invite ) {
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

	if ( $assistant ) {
		echo er_ia_accueil_idees() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- du HTML échappé.
	}
	$gestes = er_accueil_gestes();
	if ( $gestes ) {
		echo ( $assistant ? '<p class="ia-aller-vite">' . esc_html__( 'Aller vite', 'er-librairie' ) . '</p>' : '' ) . '<ul class="er-accueil__gestes">';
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

/**
 * Sommes-nous sur l'accueil ?
 *
 * @return bool
 */
function er_accueil_ici() {
	$ecran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $ecran && 'toplevel_page_er-accueil' === $ecran->id;
}
