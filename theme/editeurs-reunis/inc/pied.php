<?php
/**
 * Le pied de page : G4 du canevas « Le pied : le nom en très grand », retenu le 2 décembre 2026 (« G4 stp code »,
 * André, d'après sa F2 retouchée), puis le pied en blanc sous la bande de papier de la lettre (« en blanc comme le
 * fond du site pour contraster avec le bloc newsletter », 14 h 21) :
 * 1. l'inscription : une phrase en Garamond, le champ dedans (la lettre C, retenue le 1er déc. 2026 ; le titre ne
 *    reste que pour les lecteurs d'écran) ;
 * 2. le nom, « Centre Soljenitsyne », en EB Garamond, de marge à marge ;
 * 3. l'arborescence en quatre colonnes, tout en Garamond : nous rendre visite, la librairie (ses rayons, tirés des
 *    catégories de WooCommerce, comme le menu, et l'encyclopédie), la maison d'édition et le centre culturel
 *    (er_pages_des_maisons(), comme l'en-tête) ;
 * 4. une ligne de mentions : le ©, les liens d'information (dont « Renoncer au contrat ici », la vente à distance),
 *    les langues à droite.
 * Plus de points de couleur, plus de phrase des bénévoles ni des partenaires (la page des Amis d'YMCA-Press les dit).
 * L'inscription est reçue par l'extension de la librairie (inc/lettre.php).
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les rayons de la librairie, dans l'ordre du menu.
 */
function er_pied_rayons() {
	$termes = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $termes ) ) {
		return array();
	}
	$termes = array_filter(
		$termes,
		function ( $t ) {
			return ! in_array( $t->slug, array( 'uncategorized', 'sans-rayon' ), true );
		}
	);
	usort(
		$termes,
		function ( $a, $b ) {
			return (int) get_term_meta( $a->term_id, 'order', true ) <=> (int) get_term_meta( $b->term_id, 'order', true );
		}
	);
	$liens = array();
	foreach ( $termes as $t ) {
		$traduit = function_exists( 'er_traduction_terme' ) ? er_traduction_terme( $t ) : $t;
		$liens[] = array( er_rayon( $t->slug ), $traduit->name );
	}
	return $liens;
}

/**
 * Une colonne de l'arborescence : son titre en Garamond, ses liens dessous.
 *
 * @param string $titre Son titre.
 * @param array  $liens [ url, texte ].
 */
function er_pied_colonne( $titre, $liens ) {
	$lis = '';
	foreach ( $liens as $l ) {
		$lis .= '<li><a href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a></li>';
	}
	return '<div class="er-pd-colonne"><h2 class="er-pd-tete">' . esc_html( $titre ) . '</h2>'
		. '<ul class="er-pd-liste">' . $lis . '</ul></div>';
}

/**
 * Le pied.
 */
function er_pied_html() {
	// L'inscription : le formulaire, ou ce qu'il en est après l'envoi (?lettre=merci ou ?lettre=erreur).
	$etat = isset( $_GET['lettre'] ) ? sanitize_key( wp_unslash( $_GET['lettre'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- un simple retour d'état, rien n'est enregistré.
	// La lettre C, fond papier (André, 1er déc. 2026) : une phrase en Garamond, « Recevoir la lettre du centre culturel
	// à [votre adresse] → », le champ dans la phrase ; ce qu'on fait de l'adresse n'apparaît qu'au clic dans le champ
	// (et reste tant qu'il y a une adresse, ou une erreur). Au téléphone, « S'inscrire » sous la phrase.
	if ( 'merci' === $etat ) {
		$formulaire = '<p class="er-pd-reponse" role="status">' . esc_html__( 'Merci, c’est noté : vous recevrez la prochaine lettre.', 'editeurs-reunis' ) . '</p>';
	} else {
		$erreur     = 'erreur' === $etat;
		$formulaire = '<form class="er-pd-form' . ( $erreur ? ' est-erreur' : '' ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
			. '<input type="hidden" name="action" value="er_lettre">'
			. '<input type="hidden" name="langue" value="' . esc_attr( function_exists( 'er_langue' ) ? er_langue() : substr( determine_locale(), 0, 2 ) ) . '">'
			. wp_referer_field( false )
			// Un champ que seuls les robots remplissent.
			. '<p class="er-pd-piege" aria-hidden="true"><label>' . esc_html__( 'Ne pas remplir', 'editeurs-reunis' ) . ' <input type="text" name="site" tabindex="-1" autocomplete="off"></label></p>'
			. '<p class="er-pd-phrase"><label for="er-pd-courriel">' . esc_html__( 'Recevoir la lettre', 'editeurs-reunis' ) . '<br class="er-pd-br"> ' . esc_html__( 'du centre culturel à', 'editeurs-reunis' ) . '</label> '
			. '<span class="er-pd-saisie"><input id="er-pd-courriel" class="er-pd-champ" type="email" name="courriel" required placeholder="' . esc_attr__( 'votre adresse', 'editeurs-reunis' ) . '" autocomplete="email" aria-describedby="er-pd-mention' . ( $erreur ? ' er-pd-erreur' : '' ) . '"' . ( $erreur ? ' aria-invalid="true"' : '' ) . '>'
			. '<button class="er-pd-bouton" type="submit"><span class="er-pd-bouton-texte">' . esc_html__( 'S’inscrire', 'editeurs-reunis' ) . '</span>'
			. '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button></span></p>'
			// Ce qu'on fait de l'adresse, au moment où on la donne (RGPD, art. 13).
			. '<p class="er-pd-mention" id="er-pd-mention">' . esc_html__( 'En vous inscrivant à notre newsletter, vous acceptez', 'editeurs-reunis' )
			. ' <a href="' . esc_url( er_lien( 'politique-de-confidentialite/' ) ) . '">' . esc_html__( 'notre politique de confidentialité', 'editeurs-reunis' ) . '</a>.</p>'
			. '</form>'
			. ( $erreur ? '<p id="er-pd-erreur" class="er-pd-reponse est-erreur" role="alert">' . esc_html__( 'Cette adresse ne semble pas valide : pouvez-vous la vérifier ?', 'editeurs-reunis' ) . '</p>' : '' );
	}

	// L'arborescence : les rayons de la librairie et l'encyclopédie (G4 : sans les nouveautés, les meilleures ventes
	// ni les promos, que le menu donne).
	$librairie   = er_pied_rayons();
	$librairie[] = array( er_lien( 'librairie/encyclopedie/' ), __( 'L’encyclopédie', 'editeurs-reunis' ) );

	$maisons = er_pages_des_maisons();
	$pages   = function ( $maison ) use ( $maisons ) {
		$liens = array();
		foreach ( $maisons[ $maison ] as $chemin => $nom ) {
			$liens[] = array( er_lien( $chemin ), $nom );
		}
		return $liens;
	};

	$compte = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : er_lien( 'mon-compte/' );
	$infos  = array(
		array( $compte, __( 'Mon compte', 'editeurs-reunis' ) ),
		array( er_lien( 'conditions-generales-de-vente/' ), __( 'Conditions générales de vente', 'editeurs-reunis' ) ),
		array( er_lien( 'livraison-et-retours/' ), __( 'Livraison et retours', 'editeurs-reunis' ) ),
		// La rétractation en ligne, visible sur chaque page (extension, inc/vente-a-distance.php).
		array( function_exists( 'er_retractation_url' ) ? er_retractation_url() : er_lien( 'retractation/' ), function_exists( 'er_retractation_libelle' ) ? er_retractation_libelle() : __( 'Renoncer au contrat ici', 'editeurs-reunis' ) ),
		array( er_lien( 'faq/' ), __( 'Questions fréquentes', 'editeurs-reunis' ) ),
		array( er_lien( 'politique-de-confidentialite/' ), __( 'Politique de confidentialité', 'editeurs-reunis' ) ),
		array( er_lien( 'mentions-legales/' ), __( 'Mentions légales', 'editeurs-reunis' ) ),
	);

	$visite = '<div class="er-pd-colonne"><h2 class="er-pd-tete">' . esc_html__( 'Nous rendre visite', 'editeurs-reunis' ) . '</h2>'
		// L'adresse ouvre Google Maps (André, 2 déc. 2026), dans un nouvel onglet ; au téléphone, l'application.
		. '<p class="er-pd-texte"><a class="er-pd-adresse" href="' . esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( '11 rue de la Montagne-Sainte-Geneviève, 75005 Paris' ) ) . '" target="_blank" rel="noopener">11, rue de la Montagne-Sainte-Geneviève<br>75005 Paris<span class="screen-reader-text"> ' . esc_html__( '(Google Maps, nouvel onglet)', 'editeurs-reunis' ) . '</span></a></p>'
		. '<p class="er-pd-texte">' . esc_html__( 'Du mardi au samedi', 'editeurs-reunis' ) . '<br>' . wp_kses_post( __( 'de 10&nbsp;h&nbsp;30 à 18&nbsp;h&nbsp;30', 'editeurs-reunis' ) ) . '</p>'
		// Des traits d'union insécables : l'adresse ne se coupe qu'avant l'arobase.
		. '<p class="er-pd-texte"><a href="mailto:les-editeurs-reunis@orange.fr">' . "les\u{2011}editeurs\u{2011}reunis<wbr>@orange.fr" . '</a><br>'
		. '<a class="er-pd-fort" href="' . er_lien( 'nous-trouver/' ) . '">' . esc_html_x( 'Nous trouver', 'menu du centre culturel', 'editeurs-reunis' ) . '&nbsp;→</a></p>'
		. '</div>';

	$colonnes = $visite
		. er_pied_colonne( __( 'La librairie', 'editeurs-reunis' ), $librairie )
		. er_pied_colonne( _x( 'La maison d’édition', 'menu d’YMCA-Press', 'editeurs-reunis' ), $pages( 'ymca' ) )
		. er_pied_colonne( __( 'Le centre culturel', 'editeurs-reunis' ), $pages( 'centre' ) );

	// La ligne des mentions : le ©, puis les liens d'information.
	$mentions = array();
	foreach ( $infos as $l ) {
		$mentions[] = '<a href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a>';
	}

	// Les langues : « Français · Русский · English », la langue de la page en noir.
	$langues = array();
	foreach ( function_exists( 'er_liens_langues' ) ? er_liens_langues() : array() as $l ) {
		$langues[] = '<a href="' . esc_url( $l['url'] ) . '" hreflang="' . esc_attr( $l['code'] ) . '" lang="' . esc_attr( $l['code'] ) . '"' . ( $l['actuelle'] ? ' class="est-actuelle" aria-current="true"' : '' ) . '>' . esc_html( $l['nom'] ) . '</a>';
	}

	return '<div class="er-pd">'
		. '<div class="er-pd-lettre" id="er-lettre">'
		. '<h2 class="er-pd-titre screen-reader-text">' . esc_html__( 'S’inscrire à la newsletter', 'editeurs-reunis' ) . '</h2>'
		. '<div class="er-pd-inscription">' . $formulaire . '</div>'
		. '</div>'
		// Le nom, de marge à marge (assets/css/26-pied.css) : un lien vers l'accueil, pas un titre.
		. '<p class="er-pd-nom"><a href="' . er_lien() . '" rel="home">' . esc_html_x( 'Centre Soljenitsyne', 'logo en Garamond', 'editeurs-reunis' ) . '</a></p>'
		. '<nav class="er-pd-plan" aria-label="' . esc_attr__( 'Plan du site', 'editeurs-reunis' ) . '">' . $colonnes . '</nav>'
		. '<div class="er-pd-bas">'
		. '<p class="er-pd-mentions">© ' . esc_html( gmdate( 'Y' ) ) . ' Les Éditeurs réunis<br>' . implode( ' · ', $mentions ) . '</p>'
		. ( $langues ? '<p class="er-pd-langues">' . implode( ' · ', $langues ) . '</p>' : '' )
		. '</div>'
		. '</div>';
}

// En code court : la partie « footer » du thème l'appelle dans un bloc HTML (déplié par le filtre de
// render_block_core/html, functions.php).
add_shortcode( 'er_pied', 'er_pied_html' );
