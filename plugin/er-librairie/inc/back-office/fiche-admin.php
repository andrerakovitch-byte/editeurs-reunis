<?php
/**
 * La fiche d'un livre dans le back-office : C, « comme sur le site » (17 déc. 2026, planche « Fiche d'un livre C »).
 * L'écran reprend la page du livre : la couverture sur la bande beige, le titre en grand (en Inter, comme tout le
 * back-office depuis le 19 déc.), l'auteur,
 * le prix ; puis le mot du libraire dans sa case pervenche, la présentation, et le tableau des détails (rayon, langue,
 * traduction, éditeur, parution, pages, format, ISBN…). On clique sur un texte pour le changer ; ce que la page ne
 * montre pas (prix réduit, disponibilité, sujets, époques, mentions) est dans le même tableau.
 *
 * Sous ses trois colonnes, l'œuvre (22 déc. 2026, fiche-oeuvre.php) : ce qui vaut pour toutes les éditions, rayons,
 * sujets, « Autour de » et époques compris ; le tableau des détails ne garde que ce qui est propre à cette édition.
 *
 * Il remplace le formulaire de WooCommerce pour ouvrir et créer un livre ; ce formulaire reste, pour l'administrateur,
 * derrière « Formulaire complet » (et pour ajouter une traduction avec Polylang).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * L'adresse de la fiche d'un livre (0 : un nouveau livre).
 *
 * @param int    $id      Le livre.
 * @param string $contexte « display » pour une adresse écrite dans une page (&amp;).
 */
function er_fiche_adresse( $id, $contexte = 'url' ) {
	$adresse = admin_url( 'admin.php?page=er-fiche&livre=' . (int) $id );
	return 'display' === $contexte ? str_replace( '&', '&amp;', $adresse ) : $adresse;
}

/**
 * Un prix tapé à la française (« 7,90 », « 7,90 € ») en prix de WooCommerce (« 7.90 »), ou une chaîne vide.
 *
 * @param string $texte Ce qui a été tapé.
 */
function er_fiche_prix( $texte ) {
	$texte = str_replace( array( ' ', "\u{00A0}", "\u{202F}", '€' ), '', trim( (string) $texte ) );
	$texte = str_replace( ',', '.', $texte );
	return is_numeric( $texte ) ? wc_format_decimal( $texte, 2 ) : '';
}

/**
 * Ce qu'une édition donne du texte : intégral, abrégé, extraits.
 *
 * @return array<string,string>
 */
function er_fiche_textes() {
	return array(
		'integral' => __( 'Intégral', 'er-librairie' ),
		'abrege'   => __( 'Abrégé', 'er-librairie' ),
		'extraits' => __( 'Extraits, choix de textes', 'er-librairie' ),
	);
}

/**
 * Une liste de noms tapés à la suite (« A, B et C ») en noms.
 *
 * @param string $texte Ce qui a été tapé.
 * @return string[]
 */
function er_fiche_noms( $texte ) {
	$noms = preg_split( '/\s*(?:,|;|\s+et\s+|\s*&\s*)\s*/u', trim( (string) $texte ) );
	return array_values( array_filter( array_map( 'trim', (array) $noms ), 'strlen' ) );
}

// La page, cachée du menu : on y arrive par les liens des livres. Une page sans parent (comme celle de BerdIAev) :
// rangée sous « Livres » puis retirée du sous-menu, admin.php?page=er-fiche ne la retrouvait plus (« La page
// demandée n'existe pas », 21 déc. 2026). Le menu la rattache aux livres par parent_file et submenu_file.
add_action(
	'admin_menu',
	function () {
		add_submenu_page( '', __( 'La fiche du livre', 'er-librairie' ), __( 'La fiche du livre', 'er-librairie' ), 'edit_products', 'er-fiche', 'er_fiche_page' );
	},
	50
);
// Sans parent, WordPress ne sait pas où est la page : on pose dès le chargement l'entrée du menu, la page du
// sous-menu et le titre de l'onglet.
add_action(
	'load-admin_page_er-fiche',
	function () {
		global $parent_file, $submenu_file, $title;
		$id           = isset( $_GET['livre'] ) ? absint( $_GET['livre'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$parent_file  = 'edit.php?post_type=product'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$submenu_file = $id ? 'edit.php?post_type=product' : 'post-new.php?post_type=product'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$title        = $id && get_the_title( $id ) ? wp_strip_all_tags( get_the_title( $id ) ) : __( 'Un nouveau livre', 'er-librairie' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		// WordPress remet pourtant $parent_file à vide pour une page sans parent : le menu par espaces et le chemin de
		// la barre la demandent à er_bo_parent_ici() (barre.php).
		add_filter( 'er_parent_ici', fn() => 'edit.php?post_type=product' );
	}
);
add_filter(
	'parent_file',
	function ( $parent ) {
		return ( isset( $_GET['page'] ) && 'er-fiche' === $_GET['page'] ) ? 'edit.php?post_type=product' : $parent; // phpcs:ignore WordPress.Security.NonceVerification
	}
);
add_filter(
	'submenu_file',
	function ( $fichier ) {
		if ( ! isset( $_GET['page'] ) || 'er-fiche' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return $fichier;
		}
		return empty( $_GET['livre'] ) ? 'post-new.php?post_type=product' : 'edit.php?post_type=product'; // phpcs:ignore WordPress.Security.NonceVerification
	}
);

// Les liens vers un livre ouvrent sa fiche ; le formulaire de WooCommerce reste derrière ?complet=1.
add_filter(
	'get_edit_post_link',
	function ( $lien, $id, $contexte ) {
		if ( ! empty( $_REQUEST['complet'] ) || 'product' !== get_post_type( $id ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return $lien;
		}
		return er_fiche_adresse( $id, $contexte );
	},
	10,
	3
);
add_action(
	'load-post.php',
	function () {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $id && 'product' === get_post_type( $id ) && empty( $_GET['complet'] ) && 'edit' === $action ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( er_fiche_adresse( $id ) );
			exit;
		}
	}
);
add_action(
	'load-post-new.php',
	function () {
		// Une traduction (Polylang : from_post, new_lang) passe par le formulaire de WooCommerce, qui sait les relier.
		$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'product' === $type && empty( $_GET['complet'] ) && empty( $_GET['new_lang'] ) && empty( $_GET['from_post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( er_fiche_adresse( 0 ) );
			exit;
		}
	}
);
// Après un enregistrement dans le formulaire complet, on y reste.
add_filter(
	'redirect_post_location',
	function ( $adresse, $id ) {
		if ( 'product' === get_post_type( $id ) && false !== strpos( (string) wp_get_referer(), 'complet=1' ) ) {
			parse_str( (string) wp_parse_url( $adresse, PHP_URL_QUERY ), $args );
			return add_query_arg(
				array_filter(
					array(
						'post'    => (int) $id,
						'action'  => 'edit',
						'complet' => 1,
						'message' => $args['message'] ?? '',
					)
				),
				admin_url( 'post.php' )
			);
		}
		return $adresse;
	},
	10,
	2
);
// Dans la liste des livres, une action vers le formulaire complet, pour qui règle la boutique.
add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( 'product' === $post->post_type && current_user_can( 'manage_woocommerce' ) ) {
			$actions['er-complet'] = '<a href="' . esc_url( admin_url( 'post.php?post=' . $post->ID . '&action=edit&complet=1' ) ) . '">' . esc_html__( 'Formulaire complet', 'er-librairie' ) . '</a>';
		}
		return $actions;
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	function ( $ecran ) {
		if ( 'product_page_er-fiche' !== $ecran && 'admin_page_er-fiche' !== $ecran ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'er-fiche-admin', plugins_url( 'assets/css/fiche-admin.css', dirname( __DIR__ ) ), array( 'er-back-office' ), er_bo_version( 'assets/css/fiche-admin.css' ) );
		wp_enqueue_script( 'er-fiche-admin', plugins_url( 'assets/js/fiche-admin.js', dirname( __DIR__ ) ), array( 'jquery', 'media-editor' ), er_bo_version( 'assets/js/fiche-admin.js' ), true );
	}
);

/**
 * Les termes d'une taxonomie, en cases à cocher, dans un menu qui se déplie (« Littérature, Romans ▾ »).
 *
 * @param string $taxonomie La taxonomie.
 * @param string $champ     Le nom du champ.
 * @param int[]  $coches    Les termes du livre.
 */
function er_fiche_cases( $taxonomie, $champ, $coches ) {
	if ( ! taxonomy_exists( $taxonomie ) ) {
		return '';
	}
	$termes = get_terms( array( 'taxonomy' => $taxonomie, 'hide_empty' => false, 'orderby' => 'name' ) );
	if ( is_wp_error( $termes ) ) {
		return '';
	}
	$enfants = array();
	foreach ( $termes as $t ) {
		$enfants[ (int) $t->parent ][] = $t;
	}
	$noms   = array();
	$lignes = '';
	$tracer = function ( $parent, $niveau ) use ( &$tracer, $enfants, $champ, $coches, &$noms, &$lignes ) {
		foreach ( $enfants[ $parent ] ?? array() as $t ) {
			$coche = in_array( (int) $t->term_id, $coches, true );
			if ( $coche ) {
				$noms[] = $t->name;
			}
			$lignes .= '<label class="er-fiche__case" style="--niveau:' . (int) $niveau . '"><input type="checkbox" name="' . esc_attr( $champ ) . '[]" value="' . (int) $t->term_id . '"' . checked( $coche, true, false ) . '> ' . esc_html( $t->name ) . '</label>';
			$tracer( (int) $t->term_id, $niveau + 1 );
		}
	};
	$tracer( 0, 0 );
	return '<details class="er-fiche__choix"><summary>' . esc_html( $noms ? implode( ', ', $noms ) : __( 'Choisir…', 'er-librairie' ) ) . '</summary><div class="er-fiche__cases">' . $lignes . '</div></details>';
}

/**
 * Une liste de suggestions (datalist) : les noms d'une taxonomie.
 *
 * @param string $id        L'identifiant de la liste.
 * @param string $taxonomie La taxonomie.
 * @param int    $nombre    Combien au plus.
 */
function er_fiche_suggestions( $id, $taxonomie, $nombre = 3000 ) {
	if ( ! taxonomy_exists( $taxonomie ) ) {
		return '';
	}
	$noms = get_terms( array( 'taxonomy' => $taxonomie, 'hide_empty' => false, 'fields' => 'names', 'number' => $nombre ) );
	$html = '<datalist id="' . esc_attr( $id ) . '">';
	foreach ( is_wp_error( $noms ) ? array() : $noms as $nom ) {
		$html .= '<option value="' . esc_attr( $nom ) . '">';
	}
	return $html . '</datalist>';
}

/**
 * La page de la fiche.
 */
function er_fiche_page() {
	$id      = isset( $_GET['livre'] ) ? absint( $_GET['livre'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$produit = $id ? wc_get_product( $id ) : null;
	if ( $id && ( ! $produit || ! current_user_can( 'edit_product', $id ) ) ) {
		wp_die( esc_html__( 'Ce livre n’existe pas, ou vous ne pouvez pas le modifier.', 'er-librairie' ) );
	}
	if ( ! $id && ! current_user_can( 'publish_products' ) && ! current_user_can( 'edit_products' ) ) {
		wp_die( esc_html__( 'Vous ne pouvez pas ajouter de livre.', 'er-librairie' ) );
	}
	$meta    = fn( $cle ) => $produit ? (string) $produit->get_meta( $cle ) : '';
	$termes  = fn( $tax ) => ( $id && taxonomy_exists( $tax ) ) ? array_map( 'intval', (array) wp_get_post_terms( $id, $tax, array( 'fields' => 'ids' ) ) ) : array();
	$noms    = fn( $tax ) => ( $id && taxonomy_exists( $tax ) ) ? implode( ', ', (array) wp_get_post_terms( $id, $tax, array( 'fields' => 'names' ) ) ) : '';
	// Un nouveau livre venu de « Ajouter un produit » (ajout.php) : le titre ou l'ISBN tapé, et les exemplaires.
	$pre     = fn( $cle ) => ( $id || ! isset( $_GET[ 'pre_' . $cle ] ) ) ? '' : trim( sanitize_text_field( wp_unslash( $_GET[ 'pre_' . $cle ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$titre   = $produit ? html_entity_decode( $produit->get_name(), ENT_QUOTES, 'UTF-8' ) : $pre( 'titre' );
	$russe   = preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '';
	$image   = $produit ? (int) $produit->get_image_id() : 0;
	$gere    = $produit && $produit->get_manage_stock();
	$editeur = ( $id && function_exists( 'er_editeur_du_livre' ) ) ? er_editeur_du_livre( $id ) : array( 'termes' => array(), 'texte' => '' );
	$collec  = ( $id && function_exists( 'er_collection_du_livre' ) ) ? er_collection_du_livre( $id ) : array( 'termes' => array(), 'texte' => '' );
	$retour  = admin_url( 'edit.php?post_type=product' );

	echo '<div class="wrap er-fiche-ecran">';
	if ( ! empty( $_GET['enregistree'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'La fiche est enregistrée.', 'er-librairie' ) . ( $id && 'publish' === get_post_status( $id ) ? ' <a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'Voir la page', 'er-librairie' ) . '</a>' : '' ) . '</p></div>';
	}
	if ( function_exists( 'er_fiche_oeuvre_avis' ) ) {
		er_fiche_oeuvre_avis();
	}
	if ( ! empty( $_GET['isbn'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-error"><p>' . esc_html__( 'L’ISBN n’a pas été enregistré : un autre livre l’a déjà, ou il n’est pas valable.', 'er-librairie' ) . '</p></div>';
	}
	echo '<form class="er-fiche" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="er_fiche_enregistrer"><input type="hidden" name="livre" value="' . (int) $id . '">';
	wp_nonce_field( 'er_fiche_' . $id );

	// La barre : ce qu'on fait, et les deux boutons.
	echo '<div class="er-fiche__barre"><span>' . esc_html( $id ? __( 'Vous modifiez la fiche · cliquez sur un texte pour le changer', 'er-librairie' ) : __( 'Un nouveau livre · remplissez la fiche comme on lit la page', 'er-librairie' ) ) . '</span><span class="er-fiche__boutons">';
	if ( $id && 'publish' === get_post_status( $id ) ) {
		echo '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'Voir la page', 'er-librairie' ) . '</a>';
	}
	if ( $id && current_user_can( 'manage_woocommerce' ) ) {
		echo '<a href="' . esc_url( admin_url( 'post.php?post=' . $id . '&action=edit&complet=1' ) ) . '">' . esc_html__( 'Formulaire complet', 'er-librairie' ) . '</a>';
	}
	echo '<a class="er-fiche__annuler" href="' . esc_url( $retour ) . '">' . esc_html__( 'Annuler', 'er-librairie' ) . '</a>';
	echo '<button type="submit" class="er-fiche__enregistrer">' . esc_html__( 'Enregistrer', 'er-librairie' ) . '</button></span></div>';

	// La bande de la couverture.
	echo '<div class="er-fiche__bande"><div class="er-fiche__couverture" data-vide="' . esc_attr__( 'Pas encore de couverture', 'er-librairie' ) . '">'
		. ( $image ? wp_get_attachment_image( $image, 'large', false, array( 'alt' => '' ) ) : '<span class="er-fiche__sans">' . esc_html__( 'Pas encore de couverture', 'er-librairie' ) . '</span>' )
		. '</div><input type="hidden" name="couverture" value="' . (int) $image . '">'
		. '<button type="button" class="er-fiche__changer">' . esc_html( $image ? __( 'Changer la couverture', 'er-librairie' ) : __( 'Ajouter une couverture', 'er-librairie' ) ) . '</button></div>';

	// La tête : le titre, l'auteur, le prix et le stock.
	echo '<div class="er-fiche__tete">';
	echo '<input class="er-fiche__titre"' . $russe . ' name="titre" value="' . esc_attr( $titre ) . '" placeholder="' . esc_attr__( 'Le titre du livre', 'er-librairie' ) . '" aria-label="' . esc_attr__( 'Titre', 'er-librairie' ) . '" required>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<input class="er-fiche__auteurs" name="auteurs" value="' . esc_attr( $noms( 'auteur' ) ) . '" list="er-fiche-auteurs" placeholder="' . esc_attr__( 'L’auteur (plusieurs : séparés par des virgules)', 'er-librairie' ) . '" aria-label="' . esc_attr__( 'Auteurs', 'er-librairie' ) . '">';
	echo '<div class="er-fiche__vente"><label class="er-fiche__prix"><input name="prix" inputmode="decimal" value="' . esc_attr( $produit ? str_replace( '.', ',', (string) $produit->get_regular_price() ) : '' ) . '" placeholder="0,00" aria-label="' . esc_attr__( 'Prix', 'er-librairie' ) . '"> €</label>'
		. '<span class="er-fiche__point">·</span><label class="er-fiche__stock"><input name="stock" type="number" min="0" step="1" value="' . esc_attr( $gere ? (string) (int) $produit->get_stock_quantity() : ( ctype_digit( $pre( 'stock' ) ) ? (string) min( 999, (int) $pre( 'stock' ) ) : '' ) ) . '" placeholder="—" aria-label="' . esc_attr__( 'En stock', 'er-librairie' ) . '"> ' . esc_html__( 'en stock', 'er-librairie' ) . '</label>'
		. '<span class="er-fiche__point">·</span><select name="statut" class="er-fiche__statut" aria-label="' . esc_attr__( 'Statut', 'er-librairie' ) . '">';
	$statut = $produit ? $produit->get_status() : 'publish';
	foreach ( array( 'publish' => __( 'En ligne', 'er-librairie' ), 'draft' => __( 'Brouillon', 'er-librairie' ), 'private' => __( 'Caché', 'er-librairie' ) ) as $valeur => $libelle ) {
		echo '<option value="' . esc_attr( $valeur ) . '"' . selected( $statut, $valeur, false ) . '>' . esc_html( $libelle ) . '</option>';
	}
	echo '</select></div></div>';

	// Le corps : le mot du libraire, la présentation, les détails.
	echo '<div class="er-fiche__corps"><div class="er-fiche__libraire"><label for="er-fiche-phrase">' . esc_html__( 'Le mot du libraire', 'er-librairie' ) . '</label>'
		. '<textarea id="er-fiche-phrase" name="phrase" rows="4" placeholder="' . esc_attr__( 'Une phrase, sous sa couverture quand une autre page le propose.', 'er-librairie' ) . '">' . esc_textarea( $meta( 'er_phrase' ) ) . '</textarea></div>';
	echo '<div class="er-fiche__texte">';
	// Les réglages de TinyMCE s'écrivent entre guillemets doubles : la feuille n'en garde que des simples.
	$garamond = function_exists( 'er_bo_caracteres' ) ? str_replace( array( '"', "\n", "\r" ), array( "'", ' ', ' ' ), er_bo_caracteres() ) : '';
	wp_editor(
		$produit ? $produit->get_description() : '',
		'er_fiche_texte',
		array(
			'textarea_name' => 'texte',
			'media_buttons' => false,
			'teeny'         => true,
			'quicktags'     => false,
			'textarea_rows' => 14,
			'tinymce'       => array(
				'content_style' => $garamond . 'body{font-family:Inter,system-ui,sans-serif;font-size:16px;line-height:1.6;color:#1C1C1C;background:#FEFCF8;margin:12px 4px}',
			),
		)
	);
	echo '</div><div class="er-fiche__champs">';

	// D'où vient la valeur d'un champ (provenance.php) : au survol de son libellé, « De le catalogue de la BnF, sûre,
	// le 22 décembre 2026 ».
	$provenance = $id && function_exists( 'er_prov_lire' ) ? er_prov_lire( 'post', $id ) : array();
	$ligne      = function ( $libelle, $champ, $cles = array() ) use ( $provenance ) {
		$source = '';
		foreach ( (array) $cles as $cle ) {
			if ( isset( $provenance[ $cle ][0] ) && '' !== (string) $provenance[ $cle ][0]['v'] ) {
				$source = ' title="' . esc_attr( er_prov_phrase( $provenance[ $cle ][0] ) ) . '"';
				break;
			}
		}
		echo '<div class="er-fiche__champ"><span class="er-fiche__libelle"' . $source . '>' . esc_html( $libelle ) . '</span><span class="er-fiche__valeur">' . $champ . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	};
	$texte = fn( $nom, $valeur, $extra = '' ) => '<input name="' . esc_attr( $nom ) . '" value="' . esc_attr( $valeur ) . '" ' . $extra . '>';
	$langues = taxonomy_exists( 'langue' ) ? get_terms( array( 'taxonomy' => 'langue', 'hide_empty' => false ) ) : array();
	$la      = $termes( 'langue' );
	$choix   = '<select name="langue"><option value="">—</option>';
	foreach ( is_wp_error( $langues ) ? array() : $langues as $t ) {
		$choix .= '<option value="' . (int) $t->term_id . '"' . selected( in_array( (int) $t->term_id, $la, true ), true, false ) . '>' . esc_html( $t->name ) . '</option>';
	}
	$ligne( __( 'Langue', 'er-librairie' ), $choix . '</select>' );
	$ligne( __( 'Titre en français', 'er-librairie' ), $texte( 'titre_fr', $meta( 'er_titre_fr' ), 'placeholder="' . esc_attr__( 'Sous un titre russe', 'er-librairie' ) . '"' ) );
	foreach ( function_exists( 'er_roles_personnes' ) ? er_roles_personnes() : array() as $taxonomie => $role ) {
		$personnes = ( $id && function_exists( 'er_personnes_du_livre' ) ) ? implode( ', ', wp_list_pluck( er_personnes_du_livre( $id, $taxonomie ), 'name' ) ) : '';
		$ligne( $role['fiche'], $texte( 'role_' . $taxonomie, $personnes, 'list="er-fiche-auteurs"' ) );
	}
	$ligne( __( 'Éditeur', 'er-librairie' ), $texte( 'editeur', $editeur['termes'] ? $editeur['termes'][0]->name : $editeur['texte'], 'list="er-fiche-editeurs"' ), 'er_editeur' );
	$ligne( __( 'Collection', 'er-librairie' ), $texte( 'collection', $collec['termes'] ? $collec['termes'][0]->name : $collec['texte'], 'list="er-fiche-collections"' ) );
	$ligne( __( 'Parution', 'er-librairie' ), $texte( 'annee', $meta( 'er_annee' ), 'inputmode="numeric"' ), 'er_annee' );
	$ligne( __( 'Pages', 'er-librairie' ), $texte( 'pages', $meta( 'er_pages' ), 'inputmode="numeric"' ), 'er_pages' );
	$ligne( __( 'Format', 'er-librairie' ), $texte( 'format', $meta( 'er_format' ), 'placeholder="' . esc_attr__( 'Poche, broché, relié…', 'er-librairie' ) . '"' ) );
	// Le texte de cette édition (22 déc. 2026, la page de l'œuvre : ce qui aide le plus à choisir une édition).
	$sorte = '<select name="nature_texte"><option value="">—</option>';
	foreach ( er_fiche_textes() as $valeur => $libelle ) {
		$sorte .= '<option value="' . esc_attr( $valeur ) . '"' . selected( $meta( 'er_texte' ), $valeur, false ) . '>' . esc_html( $libelle ) . '</option>';
	}
	$ligne( __( 'Texte', 'er-librairie' ), $sorte . '</select>', 'er_texte' );
	$ligne( __( 'ISBN', 'er-librairie' ), $texte( 'isbn', $produit && function_exists( 'er_isbn' ) ? er_isbn( $produit ) : preg_replace( '/[^0-9Xx]/', '', $pre( 'isbn' ) ), 'inputmode="numeric"' ), array( '_global_unique_id', 'er_isbn' ) );
	$ligne( __( 'Mentions', 'er-librairie' ), er_fiche_cases( 'product_tag', 'mentions', $termes( 'product_tag' ) ) );
	$ligne( __( 'Prix réduit', 'er-librairie' ), $texte( 'prix_reduit', $produit ? str_replace( '.', ',', (string) $produit->get_sale_price() ) : '', 'inputmode="decimal" placeholder="' . esc_attr__( 'Loi Lang : 5 % au plus sur un livre neuf', 'er-librairie' ) . '"' ) );
	$dispo = $produit ? $produit->get_stock_status() : 'instock';
	$ligne(
		__( 'Disponibilité', 'er-librairie' ),
		'<select name="disponibilite"' . ( $gere ? ' disabled' : '' ) . '><option value="instock"' . selected( $dispo, 'instock', false ) . '>' . esc_html__( 'En stock', 'er-librairie' ) . '</option><option value="outofstock"' . selected( $dispo, 'outofstock', false ) . '>' . esc_html__( 'Épuisé pour l’instant', 'er-librairie' ) . '</option></select>'
		. '<small>' . esc_html__( 'Quand le stock est compté, il décide.', 'er-librairie' ) . '</small>'
	);
	echo '</div></div>';
	// L'œuvre, commune à toutes ses éditions (fiche-oeuvre.php).
	if ( function_exists( 'er_fiche_oeuvre_zone' ) ) {
		er_fiche_oeuvre_zone( $id );
	}
	echo er_fiche_suggestions( 'er-fiche-auteurs', 'auteur' ) . er_fiche_suggestions( 'er-fiche-editeurs', 'er_editeur', 800 ) . er_fiche_suggestions( 'er-fiche-collections', 'er_collection', 800 ) . er_fiche_suggestions( 'er-fiche-sujets', 'er_sujet', 800 ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</form></div>';
}

/**
 * Un éditeur ou une collection : le terme (créé s'il manque) et le texte de la fiche.
 *
 * @param int    $id        Le livre.
 * @param string $taxonomie er_editeur ou er_collection.
 * @param string $nom       Le nom tapé.
 */
function er_fiche_poser_nom( $id, $taxonomie, $nom ) {
	if ( '' === $nom ) {
		if ( taxonomy_exists( $taxonomie ) ) {
			wp_set_object_terms( $id, array(), $taxonomie );
		}
		delete_post_meta( $id, $taxonomie );
		return;
	}
	if ( taxonomy_exists( $taxonomie ) ) {
		$terme = get_term_by( 'name', $nom, $taxonomie );
		if ( ! $terme ) {
			$cree  = wp_insert_term( $nom, $taxonomie );
			$terme = is_wp_error( $cree ) ? null : get_term( $cree['term_id'], $taxonomie );
		}
		if ( $terme && ! is_wp_error( $terme ) ) {
			wp_set_object_terms( $id, array( (int) $terme->term_id ), $taxonomie );
		}
	}
	update_post_meta( $id, $taxonomie, $nom );
}

add_action(
	'admin_post_er_fiche_enregistrer',
	function () {
		$id = isset( $_POST['livre'] ) ? absint( $_POST['livre'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'er_fiche_' . $id );
		if ( $id ? ! current_user_can( 'edit_product', $id ) : ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas modifier ce livre.', 'er-librairie' ) );
		}
		$produit = $id ? wc_get_product( $id ) : new WC_Product_Simple();
		if ( ! $produit ) {
			wp_die( esc_html__( 'Ce livre n’existe pas.', 'er-librairie' ) );
		}
		$v      = fn( $cle ) => isset( $_POST[ $cle ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $cle ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$ids    = fn( $cle ) => array_map( 'intval', (array) ( $_POST[ $cle ] ?? array() ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$erreur = array();

		$produit->set_name( '' !== $v( 'titre' ) ? $v( 'titre' ) : __( 'Sans titre', 'er-librairie' ) );
		$produit->set_regular_price( er_fiche_prix( $v( 'prix' ) ) );
		$produit->set_sale_price( er_fiche_prix( $v( 'prix_reduit' ) ) );
		if ( '' !== $v( 'stock' ) && is_numeric( $v( 'stock' ) ) ) {
			$produit->set_manage_stock( true );
			$produit->set_stock_quantity( max( 0, (int) $v( 'stock' ) ) );
		} else {
			$produit->set_manage_stock( false );
			$produit->set_stock_status( 'outofstock' === $v( 'disponibilite' ) ? 'outofstock' : 'instock' );
		}
		$produit->set_image_id( absint( $_POST['couverture'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$produit->set_description( wp_kses_post( wp_unslash( $_POST['texte'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$produit->update_meta_data( 'er_phrase', sanitize_textarea_field( wp_unslash( $_POST['phrase'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		foreach ( array( 'titre_fr' => 'er_titre_fr', 'annee' => 'er_annee', 'pages' => 'er_pages', 'format' => 'er_format' ) as $champ => $cle ) {
			$produit->update_meta_data( $cle, $v( $champ ) );
		}
		$produit->update_meta_data( 'er_texte', isset( er_fiche_textes()[ $v( 'nature_texte' ) ] ) ? $v( 'nature_texte' ) : '' );
		$isbn = strtoupper( preg_replace( '/[^0-9Xx]/', '', $v( 'isbn' ) ) );
		if ( method_exists( $produit, 'set_global_unique_id' ) ) {
			try {
				$produit->set_global_unique_id( $isbn );
			} catch ( Exception $e ) {
				$erreur['isbn'] = 1;
			}
		} else {
			$produit->update_meta_data( 'er_isbn', $isbn );
		}
		$statut = in_array( $v( 'statut' ), array( 'publish', 'draft', 'private' ), true ) ? $v( 'statut' ) : 'publish';
		if ( 'publish' === $statut && ! current_user_can( 'publish_products' ) ) {
			$statut = 'pending';
		}
		$produit->set_status( $statut );
		$id = $produit->save();
		// Les classements communs à l'œuvre, avant : changés ici, ils passeront aux autres éditions (fiche-oeuvre.php).
		$avant = function_exists( 'er_oeuvre_facettes_de' ) ? er_oeuvre_facettes_de( $id ) : array();

		wp_set_object_terms( $id, $ids( 'rayons' ), 'product_cat' );
		wp_set_object_terms( $id, $ids( 'mentions' ), 'product_tag' );
		foreach ( array( 'ecriture' => 'er_ecriture', 'periode' => 'er_periode' ) as $champ => $taxonomie ) {
			if ( taxonomy_exists( $taxonomie ) ) {
				wp_set_object_terms( $id, $ids( $champ ), $taxonomie );
			}
		}
		if ( taxonomy_exists( 'langue' ) ) {
			wp_set_object_terms( $id, $v( 'langue' ) ? array( (int) $v( 'langue' ) ) : array(), 'langue' );
		}
		if ( function_exists( 'er_personne_par_nom' ) ) {
			$auteurs = array();
			foreach ( er_fiche_noms( $v( 'auteurs' ) ) as $nom ) {
				$t = er_personne_par_nom( $nom, true );
				if ( $t ) {
					$auteurs[] = (int) $t->term_id;
				}
			}
			wp_set_object_terms( $id, $auteurs, 'auteur' );
		}
		foreach ( function_exists( 'er_roles_personnes' ) ? array_keys( er_roles_personnes() ) : array() as $taxonomie ) {
			if ( isset( $_POST[ 'role_' . $taxonomie ] ) && function_exists( 'er_poser_personnes' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				er_poser_personnes( $id, $taxonomie, er_fiche_noms( $v( 'role_' . $taxonomie ) ) );
			}
		}
		if ( function_exists( 'er_poser_autour_de' ) ) {
			er_poser_autour_de( $id, er_fiche_noms( $v( 'autour' ) ) );
		}
		if ( taxonomy_exists( 'er_sujet' ) ) {
			wp_set_object_terms( $id, array_values( array_filter( array_map( 'trim', explode( ',', $v( 'sujets' ) ) ), 'strlen' ) ), 'er_sujet' );
		}
		er_fiche_poser_nom( $id, 'er_editeur', $v( 'editeur' ) );
		er_fiche_poser_nom( $id, 'er_collection', $v( 'collection' ) );
		clean_post_cache( $id );
		if ( function_exists( 'er_fiche_oeuvre_enregistrer' ) ) {
			$erreur = array_merge( $erreur, er_fiche_oeuvre_enregistrer( $id, $avant ) );
		}
		do_action( 'er_fiche_enregistree', $id );

		wp_safe_redirect( add_query_arg( array_merge( array( 'enregistree' => 1 ), $erreur ), er_fiche_adresse( $id ) ) );
		exit;
	}
);
