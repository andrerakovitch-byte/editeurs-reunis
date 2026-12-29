<?php
/**
 * L'essai de Kalice pour les titres (29 déc. 2026, demande d'André) : dans la barre du haut, sur le site, un
 * interrupteur « Titres · Garamond · Kalice » qui remplace l'EB Garamond par Kalice (Claude Type) partout où le site
 * l'emploie (titres, cartes des livres, lignes de l'index, transcriptions), le temps de juger le caractère avant d'en
 * acheter la licence. Le texte courant reste en Inter.
 *
 * - Pour l'équipe seulement (les comptes qui rédigent), et seulement sur un ordinateur où Kalice est installée : le
 *   site ne sert aucun fichier de Kalice, il demande au navigateur la police installée (local()). Le contrat des fontes
 *   d'essai de Claude Type interdit de les mettre en ligne, de les convertir en fontes web et de les montrer hors de la
 *   maison : rien de tout cela ici. Pour les visiteurs, rien ne change.
 * - Le choix tient d'une page à l'autre (localStorage), jusqu'à ce qu'on revienne à Garamond ; il vaut aussi quand la
 *   fenêtre est étroite (le mode téléphone de Chrome), où la barre ne montre plus l'interrupteur.
 * - Le cyrillique vient de Kalice Cyrillic ; si seule la Kalice latine est installée, le russe reste en EB Garamond, et
 *   l'interrupteur le dit.
 * - Dans Chrome : Safari ne laisse pas les sites employer les polices installées par l'utilisateur.
 * - Le nom exact de Kalice : Chrome donne la liste des polices de l'ordinateur (queryLocalFonts, après une permission
 *   demandée une fois), et le module y prend les noms des faces de Kalice (les noms seulement, jamais les fichiers).
 *   Sans elle, il essaie les noms probables, des fontes d'essai (« Kalice Cyrillic Trial ») et de la licence (« Kalice
 *   Cyrillic »), si on l'achète pour l'ordinateur. L'interrupteur dit ce qui manque : la police, la permission, Chrome.
 *
 * Le script : assets/js/titres-kalice.js. À retirer la décision prise (ou, la licence achetée, à remplacer par les
 * fichiers de Kalice servis par le site, dans assets/css/36-titres-garamond.css).
 *
 * @package editeurs-reunis
 */

/**
 * L'interrupteur est-il pour cette page ? Sur le site, la barre du haut affichée, pour un compte qui rédige.
 */
function er_titres_kalice_ici() {
	return ! is_admin() && is_admin_bar_showing() && current_user_can( 'edit_posts' );
}

/**
 * Les noms sous lesquels chercher un style de Kalice sur l'ordinateur : le nom PostScript et le nom complet, des fontes
 * d'essai puis de la licence, la version cyrillique (qui a aussi le latin) d'abord.
 *
 * @param string $style Regular, Italic, Medium, MediumItalic.
 * @param bool   $latin Aussi la Kalice latine (sans cyrillique).
 * @return string[]
 */
function er_titres_kalice_noms( $style, $latin = true ) {
	$familles = array(
		'KaliceCyrillicTrial' => 'Kalice Cyrillic Trial',
		'KaliceCyrillic'      => 'Kalice Cyrillic',
	);
	if ( $latin ) {
		$familles['KaliceTrial'] = 'Kalice Trial';
		$familles['Kalice']      = 'Kalice';
	}
	$lisible = trim( preg_replace( '/(?<=[a-z])(?=[A-Z])/', ' ', $style ) );
	$noms    = array();
	foreach ( $familles as $postscript => $complet ) {
		$noms[] = $postscript . '-' . $style;
		$noms[] = $complet . ' ' . $lisible;
		if ( 'Regular' === $style ) {
			$noms[] = $complet;
		}
	}
	return $noms;
}

// L'interrupteur, après « Back-office · Modifier ce livre » (er-librairie, inc/back-office/barre.php, rang 1002).
add_action(
	'admin_bar_menu',
	function ( $barre ) {
		if ( ! er_titres_kalice_ici() ) {
			return;
		}
		$barre->add_node(
			array(
				'id'    => 'er-titres',
				'title' => '<span class="er-titres" role="group" aria-label="' . esc_attr__( 'Police des titres', 'editeurs-reunis' ) . '">'
					. '<span class="er-titres-nom">' . esc_html__( 'Titres', 'editeurs-reunis' ) . '</span>'
					. '<button type="button" class="er-titres-choix" data-police="garamond" aria-pressed="true">Garamond</button>'
					. '<button type="button" class="er-titres-choix" data-police="kalice" aria-pressed="false">Kalice</button>'
					. '<span class="er-titres-avis" role="status"></span>'
					. '</span>',
				'meta'  => array( 'tabindex' => -1 ),
			)
		);
	},
	1003
);

/**
 * Le style de l'interrupteur, sur la barre pervenche du site : comme « Back-office », en papier ; le choix en cours
 * souligné ; un filet avant.
 */
function er_titres_kalice_css() {
	$ici = '#wpadminbar #wp-admin-bar-er-titres';
	return $ici . ' { position: relative; margin-left: 22px; background: transparent; }'
		. $ici . '::before { content: ""; position: absolute; left: 0; top: 14px; width: 1px; height: 18px; background: rgba(254, 252, 248, 0.35); }'
		. $ici . ' > .ab-item, ' . $ici . ':hover > .ab-item { display: flex; align-items: center; height: 46px; padding: 0 0 0 22px; background: transparent; }'
		. $ici . ' .er-titres { display: flex; align-items: baseline; gap: 12px; white-space: nowrap; }'
		. $ici . ' .er-titres > * { display: inline; height: auto; margin: 0; padding: 0; border: 0; border-radius: 0; background: transparent;'
		. ' font-family: var(--er-inter, Inter, sans-serif); font-size: 13px; font-weight: 400; line-height: 46px; color: rgba(254, 252, 248, 0.7); }'
		. $ici . ' .er-titres-choix { cursor: pointer; }'
		. $ici . ' .er-titres-choix:hover, ' . $ici . ' .er-titres-choix[aria-pressed="true"] { color: #FEFCF8; }'
		. $ici . ' .er-titres-choix[aria-pressed="true"] { font-weight: 500; text-decoration: underline; text-decoration-thickness: 1px; text-underline-offset: 5px; }'
		. $ici . ' .er-titres-choix:focus-visible { outline: 1px solid #FEFCF8; outline-offset: 3px; }'
		. $ici . ' .er-titres-avis:empty { display: none; }'
		. '@media screen and (max-width: 782px) { #wpadminbar li#wp-admin-bar-er-titres { display: none; } }';
}

// Le script dans l'en-tête, pour que le choix gardé s'applique avant que la page s'affiche ; le style avec celui de la
// barre (er-librairie), après lui.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! er_titres_kalice_ici() ) {
			return;
		}
		$script = 'assets/js/titres-kalice.js';
		wp_enqueue_script( 'editeurs-reunis-titres-kalice', get_theme_file_uri( $script ), array(), wp_get_theme()->get( 'Version' ) . '.' . filemtime( get_theme_file_path( $script ) ), false );
		wp_localize_script(
			'editeurs-reunis-titres-kalice',
			'erTitres',
			array(
				'polices'      => array(
					'regulier'       => er_titres_kalice_noms( 'Regular' ),
					'italique'       => er_titres_kalice_noms( 'Italic' ),
					'medium'         => er_titres_kalice_noms( 'Medium' ),
					'mediumItalique' => er_titres_kalice_noms( 'MediumItalic' ),
				),
				'cyrillique'   => er_titres_kalice_noms( 'Regular', false ),
				'famille'      => 'kalice',
				'absente'      => __( 'Kalice introuvable : installe les fontes d’essai, puis relance Chrome', 'editeurs-reunis' ),
				/* translators: %d : le nombre de polices que Chrome a lues sur l'ordinateur. */
				'absenteParmi' => __( 'Kalice n’est pas parmi les %d polices que Chrome voit : installe-la, puis quitte Chrome (⌘Q) et rouvre-le', 'editeurs-reunis' ),
				'sansListe'    => __( 'Ce navigateur ne donne pas la liste des polices : ouvre la page dans Chrome', 'editeurs-reunis' ),
				'refus'        => __( 'Chrome n’a pas accès aux polices : autorise-le (le cadenas, à gauche de l’adresse)', 'editeurs-reunis' ),
				'safari'       => __( 'Safari ne lit pas les polices installées : ouvre la page dans Chrome', 'editeurs-reunis' ),
				'russe'        => __( 'Kalice Cyrillic manque : le russe reste en Garamond', 'editeurs-reunis' ),
			)
		);
		wp_add_inline_style( wp_style_is( 'er-barre', 'enqueued' ) ? 'er-barre' : 'admin-bar', er_titres_kalice_css() );
	},
	20
);
