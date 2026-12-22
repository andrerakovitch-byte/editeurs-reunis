<?php
/**
 * L'œuvre dans la fiche du livre (22 déc. 2026, maquette « La fiche du livre — l'œuvre et l'édition », « parfait,
 * code ») : sous la fiche, sur le beige de la bande, la zone de l'œuvre, commune à toutes ses éditions.
 *
 * - « propre à ce livre » quand le livre est sa seule édition, « commune à n éditions » sinon : ce qu'on y écrit vaut
 *   pour toutes. Ses titres, sa langue, sa première parution, sa présentation, Wikidata, la BnF ; et les classements
 *   que les éditions partagent (rayons, sujets, « Autour de », époques), changés sur une édition, recopiés sur les
 *   autres.
 * - Les éditions de l'œuvre, et ce qu'elles ne disent pas toutes (« les réunir »).
 * - BerdIAev, au-dessus : les autres éditions probables (oeuvres.php, er_oeuvres_candidats()), et pourquoi. « C'est la
 *   même œuvre » réunit les deux œuvres ; « Non, une autre » garde le refus.
 * - Changer d'œuvre, détacher cette édition.
 *
 * La fiche C (comme sur le site, 17 déc.) reste : la zone vient sous ses trois colonnes, dans le même formulaire, avec
 * ses champs sans cadre.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Un texte d'œuvre, lisible : entités décodées.
 *
 * @param string $t Le texte.
 */
function er_fiche_oeuvre_texte( $t ) {
	return html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' );
}

/**
 * Ce qui décrit une édition dans la zone : « Ginkgo éditeur, 2024 · En français · 27,00 € », et « occasion »,
 * « brouillon ».
 *
 * @param int $e L'édition.
 */
function er_fiche_oeuvre_edition_ligne( $e ) {
	$p      = wc_get_product( $e );
	$bouts  = array();
	$ed     = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $e ) : array( 'termes' => array(), 'texte' => '' );
	$nom    = $ed['termes'] ? $ed['termes'][0]->name : $ed['texte'];
	$annee  = (string) get_post_meta( $e, 'er_annee', true );
	$bouts[] = trim( er_fiche_oeuvre_texte( $nom ) . ( '' !== $annee ? ( '' !== $nom ? ', ' : '' ) . $annee : '' ) );
	$langue = taxonomy_exists( 'langue' ) ? wp_get_post_terms( $e, 'langue', array( 'fields' => 'names' ) ) : array();
	if ( $langue && ! is_wp_error( $langue ) ) {
		$bouts[] = $langue[0];
	}
	if ( has_term( 'occasion', 'product_tag', $e ) ) {
		$bouts[] = __( 'occasion', 'er-librairie' );
	}
	if ( $p && '' !== (string) $p->get_price() ) {
		$bouts[] = str_replace( '.', ',', wc_format_decimal( $p->get_price(), 2 ) ) . ' €';
	}
	$statut = get_post_status( $e );
	if ( 'publish' !== $statut ) {
		$bouts[] = 'draft' === $statut ? __( 'brouillon', 'er-librairie' ) : __( 'caché', 'er-librairie' );
	}
	return implode( ' · ', array_filter( $bouts, 'strlen' ) );
}

/**
 * Les noms de termes, à la suite.
 *
 * @param string $taxonomie La taxonomie.
 * @param int[]  $ids       Les termes.
 */
function er_fiche_oeuvre_noms( $taxonomie, $ids ) {
	$noms = array();
	foreach ( (array) $ids as $t ) {
		$terme = get_term( (int) $t, $taxonomie );
		if ( $terme instanceof WP_Term ) {
			$noms[] = er_fiche_oeuvre_texte( $terme->name );
		}
	}
	return implode( ', ', $noms );
}

/**
 * La liste des œuvres pour « Changer d'œuvre » : « Titre — Auteur (n° 123) ».
 */
function er_fiche_oeuvre_liste() {
	$oeuvres = get_terms( array( 'taxonomy' => 'er_oeuvre', 'hide_empty' => false, 'orderby' => 'name', 'number' => 5000 ) );
	if ( is_wp_error( $oeuvres ) ) {
		return '';
	}
	$premiers = array();
	foreach ( $oeuvres as $o ) {
		$a = (array) get_term_meta( $o->term_id, 'er_auteurs', true );
		if ( $a ) {
			$premiers[ $o->term_id ] = (int) reset( $a );
		}
	}
	$noms = array();
	if ( $premiers ) {
		foreach ( get_terms( array( 'taxonomy' => 'auteur', 'hide_empty' => false, 'include' => array_values( array_unique( $premiers ) ) ) ) as $a ) {
			$noms[ $a->term_id ] = er_fiche_oeuvre_texte( $a->name );
		}
	}
	$html = '<datalist id="er-fiche-oeuvres">';
	foreach ( $oeuvres as $o ) {
		$auteur = $noms[ $premiers[ $o->term_id ] ?? 0 ] ?? '';
		$html  .= '<option value="' . esc_attr( er_fiche_oeuvre_texte( $o->name ) . ( '' !== $auteur ? ' — ' . $auteur : '' ) . ' (n° ' . (int) $o->term_id . ')' ) . '">';
	}
	return $html . '</datalist>';
}

/**
 * Une proposition de BerdIAev : l'autre édition probable, pourquoi, ce qu'il faudrait réunir, et les deux réponses.
 *
 * @param int   $id Le livre.
 * @param array $c  La proposition (er_oeuvres_candidats()).
 */
function er_fiche_oeuvre_carte( $id, $c ) {
	$autre   = (int) $c['id'];
	$auteurs = implode( ', ', array_map( 'er_fiche_oeuvre_texte', (array) wp_get_post_terms( $autre, 'auteur', array( 'fields' => 'names' ) ) ) );
	$raisons = array( esc_html( sprintf( /* translators: %s: les auteurs. */ __( 'mêmes auteurs : %s', 'er-librairie' ), $auteurs ) ) );
	foreach ( $c['raisons'] as $r ) {
		if ( 'uniforme' === $r ) {
			$raisons[] = esc_html( sprintf( /* translators: %s: le titre uniforme. */ __( 'même titre original pour la BnF : « %s »', 'er-librairie' ), (string) get_post_meta( $id, 'er_titre_uniforme', true ) ) );
		} elseif ( 'original' === $r ) {
			$o         = er_oeuvre_du_livre( $id );
			$raisons[] = esc_html( sprintf( /* translators: %s: le titre original. */ __( 'même titre original : « %s »', 'er-librairie' ), $o ? (string) get_term_meta( $o->term_id, 'er_titre_original', true ) : '' ) );
		} elseif ( 'titre' === $r ) {
			$raisons[] = esc_html__( 'même titre', 'er-librairie' );
		} elseif ( 'autour' === $r ) {
			$raisons[] = esc_html( sprintf( /* translators: %s: les personnes. */ __( 'mêmes personnes « Autour de » : %s', 'er-librairie' ), function_exists( 'er_autour_de' ) ? implode( ', ', array_map( 'er_fiche_oeuvre_texte', wp_list_pluck( er_autour_de( $autre ), 'name' ) ) ) : '' ) );
		}
	}
	// Ce que l'autre édition dit et pas celle-ci : à réunir sur l'œuvre, si on relie.
	$moi    = er_oeuvre_facettes_de( $id );
	$sienne = er_oeuvre_facettes_de( $autre );
	$plus   = array();
	foreach ( $sienne as $tax => $t ) {
		$diff = array_diff( $t, $moi[ $tax ] ?? array() );
		if ( $diff ) {
			$plus[] = 'er_autour' === $tax && function_exists( 'er_autour_de' ) ? implode( ', ', array_map( 'er_fiche_oeuvre_texte', wp_list_pluck( er_autour_de( $autre ), 'name' ) ) ) : er_fiche_oeuvre_noms( $tax, $diff );
		}
	}
	$couv  = get_the_post_thumbnail( $autre, 'thumbnail', array( 'alt' => '' ) );
	$html  = '<div class="er-fiche-oeuvre__carte">';
	$html .= '<div class="er-fiche-oeuvre__qui">' . ( function_exists( 'er_ia_nom_html' ) ? er_ia_nom_html() : 'BerdIAev' ) . '</div>';
	$html .= '<h3>' . esc_html__( 'Une autre édition de cette œuvre ?', 'er-librairie' ) . '</h3>';
	$html .= '<div class="er-fiche-oeuvre__candidat">' . ( $couv ? $couv : '<span class="er-fiche-oeuvre__sans"></span>' )
		. '<div><a href="' . esc_url( er_fiche_adresse( $autre ) ) . '">' . esc_html( er_fiche_oeuvre_texte( get_the_title( $autre ) ) ) . '</a>'
		. '<span>' . esc_html( trim( $auteurs . ' · ' . er_fiche_oeuvre_edition_ligne( $autre ), ' ·' ) ) . '</span></div></div>';
	$html .= '<div class="er-fiche-oeuvre__pourquoi"><span>' . esc_html__( 'pourquoi', 'er-librairie' ) . '</span><ul><li>' . implode( '</li><li>', $raisons ) . '</li></ul></div>';
	if ( $plus ) {
		$html .= '<label class="er-fiche-oeuvre__reunir"><input type="checkbox" name="oeuvre_reunir[' . $autre . ']" value="1" checked> '
			. esc_html( sprintf( /* translators: %s: les rayons, sujets, personnes. */ __( '%s n’est que sur l’autre édition : l’ajouter à l’œuvre.', 'er-librairie' ), implode( ' ; ', $plus ) ) ) . '</label>';
	}
	$html .= '<div class="er-fiche-oeuvre__reponses"><button type="submit" name="oeuvre_relier" value="' . $autre . '" class="er-fiche-oeuvre__oui">' . esc_html__( 'C’est la même œuvre', 'er-librairie' ) . '</button>'
		. '<button type="submit" name="oeuvre_refuser" value="' . $autre . '" class="er-fiche-oeuvre__non">' . esc_html__( 'Non, une autre', 'er-librairie' ) . '</button></div>';
	$html .= '<p class="er-fiche-oeuvre__note">' . esc_html__( 'Répondre enregistre aussi la fiche. Sans réponse, la proposition revient à la prochaine ouverture.', 'er-librairie' ) . '</p>';
	return $html . '</div>';
}

/**
 * Les classements que les éditions d'une œuvre partagent : rayons, sujets, « Autour de », époques (le HTML des lignes).
 *
 * @param int $id Le livre (0 : un nouveau livre).
 */
function er_fiche_oeuvre_classements( $id ) {
	$termes = fn( $tax ) => ( $id && taxonomy_exists( $tax ) ) ? array_map( 'intval', (array) wp_get_post_terms( $id, $tax, array( 'fields' => 'ids' ) ) ) : array();
	$ligne  = fn( $libelle, $champ ) => '<div class="er-fiche__champ"><span class="er-fiche__libelle">' . esc_html( $libelle ) . '</span><span class="er-fiche__valeur">' . $champ . '</span></div>';
	$sujets = ( $id && taxonomy_exists( 'er_sujet' ) ) ? implode( ', ', (array) wp_get_post_terms( $id, 'er_sujet', array( 'fields' => 'names' ) ) ) : '';
	$autour = ( $id && function_exists( 'er_autour_de' ) ) ? implode( ', ', wp_list_pluck( er_autour_de( $id ), 'name' ) ) : '';
	return $ligne( __( 'Rayon', 'er-librairie' ), er_fiche_cases( 'product_cat', 'rayons', $termes( 'product_cat' ) ) )
		. $ligne( __( 'Sujets', 'er-librairie' ), '<input name="sujets" value="' . esc_attr( $sujets ) . '" list="er-fiche-sujets">' )
		. $ligne( __( 'Autour de', 'er-librairie' ), '<input name="autour" value="' . esc_attr( $autour ) . '" list="er-fiche-auteurs">' )
		. $ligne( __( 'Époque d’écriture', 'er-librairie' ), er_fiche_cases( 'er_ecriture', 'ecriture', $termes( 'er_ecriture' ) ) )
		. $ligne( __( 'Époque traitée', 'er-librairie' ), er_fiche_cases( 'er_periode', 'periode', $termes( 'er_periode' ) ) );
}

/**
 * La zone de l'œuvre, sous la fiche.
 *
 * @param int $id Le livre (0 : un nouveau livre).
 */
function er_fiche_oeuvre_zone( $id ) {
	if ( ! taxonomy_exists( 'er_oeuvre' ) ) {
		return;
	}
	$id = (int) $id;
	// Une revue, un calendrier, un objet, un billet n'ont pas d'œuvre : leurs classements seulement.
	if ( $id && ! er_oeuvre_eligible( $id ) ) {
		echo '<section class="er-fiche-oeuvre"><div class="er-fiche-oeuvre__seuls">' . er_fiche_oeuvre_classements( $id ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput
		return;
	}
	$oeuvre   = $id ? er_oeuvre_du_livre( $id ) : null;
	$editions = $oeuvre ? er_oeuvre_editions( $oeuvre->term_id, array( 'publish', 'draft', 'private' ) ) : array();
	$n        = max( 1, count( $editions ) );
	$commune  = $n > 1;
	$champs   = $oeuvre ? er_oeuvre_lire( $oeuvre->term_id ) : array_merge( array( 'description' => '' ), array_fill_keys( array_keys( er_oeuvre_champs() ), '' ) );
	$nom      = $oeuvre ? er_fiche_oeuvre_texte( $oeuvre->name ) : '';
	$ligne    = fn( $libelle, $champ ) => '<div class="er-fiche__champ"><span class="er-fiche__libelle">' . esc_html( $libelle ) . '</span><span class="er-fiche__valeur">' . $champ . '</span></div>';

	echo '<section class="er-fiche-oeuvre" aria-label="' . esc_attr__( 'L’œuvre', 'er-librairie' ) . '">';
	if ( $id ) {
		foreach ( er_oeuvres_candidats( $id, 2 ) as $c ) {
			echo er_fiche_oeuvre_carte( $id, $c ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la carte.
		}
	}
	echo '<div class="er-fiche-oeuvre__zone"><div class="er-fiche-oeuvre__tete"><span class="er-fiche-oeuvre__etiquette">' . esc_html__( 'l’œuvre', 'er-librairie' ) . '</span>'
		. ( $commune
			? '<span class="er-fiche-oeuvre__badge est-commune">' . esc_html( sprintf( /* translators: %d: le nombre d'éditions. */ _n( 'commune à %d édition', 'commune à %d éditions', $n, 'er-librairie' ), $n ) ) . '</span>'
			: '<span class="er-fiche-oeuvre__badge">' . esc_html__( 'propre à ce livre', 'er-librairie' ) . '</span>' )
		. '</div><div class="er-fiche-oeuvre__grille">';

	// Le titre de l'œuvre, ses autres titres de parution, sa présentation.
	// Les titres des éditions qui ne sont ni celui de l'œuvre ni l'un de ses titres en champ (russe, anglais, original).
	$connus = array_map( 'trim', array( $nom, $champs['er_titre_ru'] ?? '', $champs['er_titre_en'] ?? '', $champs['er_titre_original'] ?? '' ) );
	$aussi  = array();
	foreach ( $editions as $e ) {
		$t = trim( er_fiche_oeuvre_texte( get_the_title( $e ) ) );
		if ( '' !== $t && ! in_array( $t, $connus, true ) && ! in_array( $t, $aussi, true ) ) {
			$aussi[] = $t;
		}
	}
	echo '<div class="er-fiche-oeuvre__titres"><input class="er-fiche-oeuvre__nom" name="oeuvre[nom]" value="' . esc_attr( $nom ) . '" placeholder="' . esc_attr__( 'Le titre de l’œuvre : celui du livre, si vous le laissez vide', 'er-librairie' ) . '" aria-label="' . esc_attr__( 'Titre de l’œuvre', 'er-librairie' ) . '">';
	if ( $aussi ) {
		echo '<p class="er-fiche-oeuvre__aussi">' . esc_html( sprintf( /* translators: %s: d'autres titres. */ __( 'aussi paru sous : %s', 'er-librairie' ), implode( ' · ', $aussi ) ) ) . '</p>';
	}
	echo '<p class="er-fiche-oeuvre__aide">' . esc_html(
		$commune
			? sprintf( /* translators: %d: le nombre d'éditions. */ __( 'Modifier ici modifie les %d éditions.', 'er-librairie' ), $n )
			: ( $id ? __( 'Ce que vous remplissez ici vaut aussi pour les éditions à venir.', 'er-librairie' ) : __( 'À l’enregistrement, le livre rejoint l’œuvre d’une édition déjà en rayon (mêmes auteurs, même titre), sinon il reçoit la sienne.', 'er-librairie' ) )
	) . '</p>';
	echo '<div class="er-fiche-oeuvre__presentation"><label for="er-fiche-oeuvre-presentation">' . esc_html__( 'Présentation de l’œuvre', 'er-librairie' ) . '</label>'
		. '<textarea id="er-fiche-oeuvre-presentation" name="oeuvre[description]" rows="4" placeholder="' . esc_attr__( 'Écrite une fois pour toutes ses éditions ; la quatrième de couverture reste celle de chaque édition.', 'er-librairie' ) . '">' . esc_textarea( $champs['description'] ) . '</textarea></div></div>';

	// Ce qui l'identifie.
	echo '<div class="er-fiche-oeuvre__identite">';
	$libelles = array(
		'er_titre_ru'          => __( 'Titre en russe', 'er-librairie' ),
		'er_titre_en'          => __( 'Titre en anglais', 'er-librairie' ),
		'er_titre_original'    => __( 'Titre original', 'er-librairie' ),
		'er_langue_originale'  => __( 'Langue originale', 'er-librairie' ),
		'er_premiere_parution' => __( 'Première parution', 'er-librairie' ),
		'er_wikidata'          => __( 'Wikidata', 'er-librairie' ),
		'er_bnf'               => __( 'BnF', 'er-librairie' ),
	);
	$indices  = array(
		'er_titre_original'    => __( 'S’il n’est ni le français, ni le russe, ni l’anglais', 'er-librairie' ),
		'er_langue_originale'  => __( 'russe, français…', 'er-librairie' ),
		'er_premiere_parution' => __( 'L’année', 'er-librairie' ),
		'er_wikidata'          => __( 'Q… ou le lien', 'er-librairie' ),
		'er_bnf'               => __( 'cb… ou le lien de la notice d’œuvre', 'er-librairie' ),
	);
	foreach ( $libelles as $cle => $libelle ) {
		$russe = 'er_titre_ru' === $cle ? ' lang="ru"' : '';
		echo $ligne( $libelle, '<input name="oeuvre[' . esc_attr( $cle ) . ']" value="' . esc_attr( $champs[ $cle ] ?? '' ) . '" placeholder="' . esc_attr( $indices[ $cle ] ?? '' ) . '"' . $russe . '>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div>';

	// Les classements communs à ses éditions.
	echo '<div class="er-fiche-oeuvre__classements">' . er_fiche_oeuvre_classements( $id ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';

	// Les éditions, et ce qu'elles ne disent pas toutes.
	if ( $commune ) {
		echo '<div class="er-fiche-oeuvre__editions"><span class="er-fiche-oeuvre__etiquette">' . esc_html__( 'les éditions', 'er-librairie' ) . '</span>';
		$facettes = array();
		foreach ( $editions as $e ) {
			$facettes[ $e ] = er_oeuvre_facettes_de( $e );
			$couv           = get_the_post_thumbnail( $e, 'thumbnail', array( 'alt' => '' ) );
			$titre          = esc_html( er_fiche_oeuvre_texte( get_the_title( $e ) ) );
			echo '<div class="er-fiche-oeuvre__edition">' . ( $couv ? $couv : '<span class="er-fiche-oeuvre__sans"></span>' ) . '<div>' // phpcs:ignore WordPress.Security.EscapeOutput
				. ( $e === $id ? '<strong>' . $titre . '</strong> <em>' . esc_html__( 'cette édition', 'er-librairie' ) . '</em>' : '<a href="' . esc_url( er_fiche_adresse( $e ) ) . '">' . $titre . '</a>' ) // phpcs:ignore WordPress.Security.EscapeOutput
				. '<span>' . esc_html( er_fiche_oeuvre_edition_ligne( $e ) ) . '</span></div></div>';
		}
		echo '</div>';
		$ecarts = er_oeuvre_ecarts( $facettes );
		if ( $ecarts ) {
			$noms = array();
			foreach ( $ecarts as $tax => $ids ) {
				$noms[] = 'er_autour' === $tax ? __( 'des personnes « Autour de »', 'er-librairie' ) : er_fiche_oeuvre_noms( $tax, $ids );
			}
			echo '<label class="er-fiche-oeuvre__ecarts"><input type="checkbox" name="oeuvre_harmoniser" value="1"> '
				. esc_html( sprintf( /* translators: %s: les rayons, sujets, époques. */ __( 'Les éditions ne disent pas toutes la même chose (%s) : les réunir sur toutes à l’enregistrement.', 'er-librairie' ), implode( ' ; ', $noms ) ) ) . '</label>';
		}
	}

	// Sur le site, et les gestes.
	$page = $oeuvre && function_exists( 'er_oeuvre_page_lien' ) ? er_oeuvre_page_lien( $oeuvre ) : '';
	echo '<div class="er-fiche-oeuvre__pied"><p><strong>' . esc_html__( 'Sur le site :', 'er-librairie' ) . '</strong> '
		. ( '' !== $page
			? esc_html__( 'chaque édition montre les autres, et l’œuvre a sa page :', 'er-librairie' ) . ' <a href="' . esc_url( $page ) . '" target="_blank" rel="noopener">' . esc_html( rawurldecode( (string) wp_parse_url( $page, PHP_URL_PATH ) ) ) . '</a>'
			: esc_html__( 'une seule édition en ligne, la page du livre est aussi celle de l’œuvre ; la page de l’œuvre s’ouvre dès la deuxième.', 'er-librairie' ) )
		. '</p>';
	if ( $id ) {
		echo '<span class="er-fiche-oeuvre__changer"><input name="oeuvre_changer" list="er-fiche-oeuvres" placeholder="' . esc_attr__( 'Changer d’œuvre : tapez son titre', 'er-librairie' ) . '" aria-label="' . esc_attr__( 'Changer d’œuvre', 'er-librairie' ) . '"></span>';
		if ( $commune ) {
			echo '<button type="submit" name="oeuvre_detacher" value="1" class="er-fiche-oeuvre__lien" data-confirmer="' . esc_attr__( 'Détacher cette édition ? Elle aura sa propre œuvre, et ne sera plus proposée avec les autres.', 'er-librairie' ) . '">' . esc_html__( 'Détacher cette édition', 'er-librairie' ) . '</button>';
		}
		echo er_fiche_oeuvre_liste(); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div></div></section>';
}

/**
 * Enregistre la zone de l'œuvre, après la fiche : l'œuvre du livre, ses champs, les classements recopiés sur les
 * autres éditions, et le geste choisi (relier, refuser, détacher, changer d'œuvre).
 *
 * @param int   $id    Le livre, enregistré.
 * @param array $avant Ses classements communs avant l'enregistrement (er_oeuvre_facettes_de()).
 * @return array Ce qu'il faut dire en revenant sur la fiche.
 */
function er_fiche_oeuvre_enregistrer( $id, $avant ) {
	// Le jeton de la fiche est vérifié par l'enregistrement de la fiche (fiche-admin.php), qui nous appelle.
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$avait  = er_oeuvre_du_livre( $id );
	$oeuvre = er_oeuvre_propre( $id );
	if ( ! $oeuvre ) {
		return array();
	}
	$dire   = array();
	$saisie = isset( $_POST['oeuvre'] ) && is_array( $_POST['oeuvre'] ) ? wp_unslash( $_POST['oeuvre'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nettoyé champ par champ.
	if ( $saisie ) {
		$terme = get_term( $oeuvre, 'er_oeuvre' );
		$nom   = trim( sanitize_text_field( (string) ( $saisie['nom'] ?? '' ) ) );
		$maj   = array();
		if ( '' !== $nom && $terme instanceof WP_Term && er_fiche_oeuvre_texte( $terme->name ) !== $nom ) {
			$maj['name'] = $nom;
		}
		$texte = trim( sanitize_textarea_field( (string) ( $saisie['description'] ?? '' ) ) );
		if ( $terme instanceof WP_Term && $texte !== trim( $terme->description ) ) {
			$maj['description'] = $texte;
		}
		if ( $maj ) {
			wp_update_term( $oeuvre, 'er_oeuvre', $maj );
		}
		foreach ( array_keys( er_oeuvre_champs() ) as $cle ) {
			if ( ! isset( $saisie[ $cle ] ) ) {
				continue;
			}
			$valeur = trim( sanitize_text_field( (string) $saisie[ $cle ] ) );
			if ( 'er_wikidata' === $cle ) {
				$valeur = er_oeuvre_qid( $valeur );
			} elseif ( 'er_bnf' === $cle ) {
				$valeur = er_oeuvre_bnf( $valeur );
			}
			if ( in_array( $cle, array( 'er_wikidata', 'er_bnf' ), true ) && er_oeuvre_identifiant_pris( $cle, $valeur, $oeuvre ) ) {
				$dire['oeuvre_id'] = $cle;
				continue;
			}
			if ( '' === $valeur ) {
				delete_term_meta( $oeuvre, $cle );
			} else {
				update_term_meta( $oeuvre, $cle, $valeur );
			}
		}
	}
	// Les auteurs de l'œuvre suivent ceux du livre tant qu'il en est la seule édition.
	if ( count( er_oeuvre_editions( $oeuvre, array( 'publish', 'draft', 'private' ) ) ) < 2 ) {
		$auteurs = array_map( 'intval', (array) wp_get_post_terms( $id, 'auteur', array( 'fields' => 'ids' ) ) );
		sort( $auteurs );
		update_term_meta( $oeuvre, 'er_auteurs', $auteurs );
	}
	// Les classements changés sur cette édition passent aux autres (un livre qui vient de rejoindre son œuvre en a
	// déjà hérité, er_oeuvre_propre()).
	if ( $avait && er_oeuvre_facettes_de( $id ) !== $avant ) {
		er_oeuvre_propager( $id );
	}
	if ( ! empty( $_POST['oeuvre_harmoniser'] ) ) {
		er_oeuvre_harmoniser( $oeuvre );
	}

	$relier   = absint( $_POST['oeuvre_relier'] ?? 0 );
	$refuser  = absint( $_POST['oeuvre_refuser'] ?? 0 );
	$changer  = er_oeuvre_choix_id( sanitize_text_field( wp_unslash( $_POST['oeuvre_changer'] ?? '' ) ) );
	$reunir   = isset( $_POST['oeuvre_reunir'] ) && is_array( $_POST['oeuvre_reunir'] ) ? array_map( 'absint', array_keys( wp_unslash( $_POST['oeuvre_reunir'] ) ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( $relier && er_oeuvre_eligible( $relier ) ) {
		$commune = er_oeuvres_relier( $id, $relier );
		if ( $commune && in_array( $relier, $reunir, true ) ) {
			er_oeuvre_harmoniser( $commune );
		}
		$dire['oeuvre'] = $commune ? 'reliee' : 'rien';
	} elseif ( $refuser ) {
		er_oeuvres_refuser( $id, $refuser );
		$dire['oeuvre'] = 'refusee';
	} elseif ( ! empty( $_POST['oeuvre_detacher'] ) ) {
		er_oeuvre_detacher( $id );
		$dire['oeuvre'] = 'detachee';
	} elseif ( $changer && $changer !== $oeuvre && get_term( $changer, 'er_oeuvre' ) instanceof WP_Term ) {
		if ( count( er_oeuvre_editions( $oeuvre, array( 'publish', 'draft', 'private' ) ) ) < 2 ) {
			// L'œuvre du livre seul rejoint l'autre : ce qu'on y avait écrit complète la fiche de l'autre.
			er_oeuvres_fusionner( $changer, $oeuvre );
		} else {
			wp_set_object_terms( $id, array( $changer ), 'er_oeuvre', false );
		}
		delete_post_meta( $id, 'er_oeuvre_detache' );
		$dire['oeuvre'] = 'changee';
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing
	if ( isset( $dire['oeuvre'] ) && function_exists( 'er_continuer_perimer' ) ) {
		er_continuer_perimer();
	}
	return $dire;
}

/**
 * Ce qu'on dit en revenant sur la fiche, après un geste sur l'œuvre.
 */
function er_fiche_oeuvre_avis() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$messages = array(
		'reliee'   => __( 'Les deux éditions sont maintenant la même œuvre.', 'er-librairie' ),
		'refusee'  => __( 'Noté : ce n’est pas la même œuvre. BerdIAev ne le proposera plus.', 'er-librairie' ),
		'detachee' => __( 'Cette édition a maintenant sa propre œuvre.', 'er-librairie' ),
		'changee'  => __( 'Le livre a changé d’œuvre.', 'er-librairie' ),
		'rien'     => __( 'Les deux œuvres n’ont pas pu être réunies.', 'er-librairie' ),
	);
	$geste    = isset( $_GET['oeuvre'] ) ? sanitize_key( wp_unslash( $_GET['oeuvre'] ) ) : '';
	if ( isset( $messages[ $geste ] ) ) {
		echo '<div class="notice notice-' . ( 'rien' === $geste ? 'error' : 'success' ) . ' is-dismissible"><p>' . esc_html( $messages[ $geste ] ) . '</p></div>';
	}
	if ( ! empty( $_GET['oeuvre_id'] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Un identifiant de l’œuvre (Wikidata ou BnF) est déjà celui d’une autre œuvre : il n’a pas été enregistré. Deux fiches pour la même œuvre ? Changez d’œuvre pour les réunir.', 'er-librairie' ) . '</p></div>';
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
}
