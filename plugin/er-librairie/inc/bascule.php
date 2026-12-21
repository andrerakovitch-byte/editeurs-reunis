<?php
/**
 * La bascule depuis Wix : les anciennes adresses mènent aux nouvelles, pour les liens qui circulent et pour les
 * moteurs de recherche. Les rencontres (/events-1/…) et le journal (/post/…) ont leurs redirections dans leurs
 * fichiers ; ici, les livres et les pages.
 *
 * - Un livre de Wix (/product-page/<nom>) : Wix nommait la page d'après « Titre - Auteur ». Le livre qui porte ce nom
 *   dans `er_wix_slug` (posé par `wp er bascule livres appliquer`, d'après le plan du site de Wix) ; sinon celui dont
 *   le titre ouvre le nom, par la clé de recherche (les trois écritures, sans accents) ; sinon la recherche de la
 *   librairie sur ces mots.
 * - Une page de Wix : sa nouvelle page, d'après la table ci-dessous, si elle existe.
 *
 * Avant la bascule : `wp er bascule livres` montre ce que chaque adresse de livre trouve, `… appliquer` le retient ;
 * `wp er bascule pages`, où mène chaque page.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les pages de Wix et leur nouvelle adresse (chemin de la page).
 */
function er_bascule_pages() {
	return array(
		'librairie'                => 'librairie',
		'evenements'               => 'centre-culturel/evenements',
		'conferences'              => 'centre-culturel/evenements',
		'expo'                     => 'centre-culturel/expositions',
		'podcast'                  => 'centre-culturel/podcasts',
		'audiotheque'              => 'centre-culturel/podcasts',
		'videos'                   => 'centre-culturel/videos',
		'notre-histoire'           => 'ymca-press/histoire',
		'les-editions-ymca-press'  => 'ymca-press',
		'nous-soutenir'            => 'ymca-press/amis-ymca-press',
		'store-policy'             => 'conditions-generales-de-vente',
		'politique-confidentialite' => 'politique-de-confidentialite',
		// Relevées dans les visites de l'ancien site (export de Wix, 21 déc. 2026) : des pages encore visitées,
		// d'anciens noms. '' : l'accueil.
		'nos-evenements'           => 'centre-culturel/evenements',
		'galerie'                  => 'centre-culturel/expositions',
		'accueil'                  => '',
		'editeursreunis'           => '',
		'la-librairie'             => 'librairie',
		'magasin'                  => 'librairie',
		'editeursreunis/magasin'   => 'librairie',
		'editeursreunis/bookstore' => 'librairie',
		'fidelite'                 => 'librairie',
		'cotiser'                  => 'ymca-press/amis-ymca-press',
		'donner'                   => 'ymca-press/amis-ymca-press',
		'amis-ymca'                => 'ymca-press/amis-ymca-press',
		'plans-pricing'            => 'ymca-press/amis-ymca-press',
		'cart'                     => 'panier',
		'checkout'                 => 'panier',
		'thank-you-page'           => 'librairie',
		'account'                  => 'mon-compte',
		'my-account'               => 'mon-compte',
	);
}

/**
 * Les familles d'anciennes adresses (relevées dans les visites de Wix, 21 déc. 2026) : un motif, et la page où elles
 * mènent ('' : l'accueil).
 *
 * @return string[] Motif → chemin de la page.
 */
function er_bascule_familles() {
	return array(
		'#^amis-ymca/payment/#'                          => 'ymca-press/amis-ymca-press', // Le paiement d'une cotisation, commencé chez Wix.
		'#^schedule/#'                                   => 'centre-culturel/evenements', // Les séances d'un cycle, dans l'agenda de Wix.
		'#^account/#'                                    => 'mon-compte',
		'#^journal/(?:page/\d+|archive/[\d/]+|search(?:/.*)?)$#' => 'journal',      // Les pages, archives et recherches du blog de Wix.
	);
}

/**
 * Les redirections que la maison avait réglées dans Wix (Marketing › SEO › Gestionnaire de redirection d'URL, relevées
 * le 21 déc. 2026, les mêmes pour les trois langues) : l'ancienne adresse et celle où Wix l'envoyait. La bascule suit
 * ensuite celle-ci comme une autre adresse de Wix.
 *
 * @return string[] Chemin (décodé, sans les barres du bout) → chemin chez Wix ('' : l'accueil).
 */
function er_bascule_redirections_wix() {
	return array(
		'2020/03/26/nouvelle-parution-ymca-press-anthologie-de-la-poesie-russe-du-debut-du-xxie-siecle-bilingue' => 'post/nouveauté-anthologie-de-la-poésie-russe-du-début-du-xxie-siècle',
		'50-e-anniversaire-de-la-parution-de-l-archipel-du-goulag-en-exclusivité-le-témoignage-de-boris-ako' => 'boris-akounine-archipel-goulag-soljenitsyne',
		'a-propos'                                => '',
		'amis-ymca-press'                         => 'nous-soutenir',
		'association-des-amis-dymca-press'        => 'amis-ymca-press',
		'les-editeurs-reunis'                     => '',
		'podcasts'                                => 'podcast',
		'post/les-secrets-de-la-maison-igoumnov-episode-1-la-femme-emmurée' => 'post/secrets-maison-igoumnov-1-femme-emmurée',
		'post/nikita-struve-à-propos-de-l-archipel-du-goulag' => 'post/archipel-du-goulag-50-ans-soljenitsyne',
		'product-page/anthologie-de-la-poésie-russe-du-xixe-siècle' => 'product-page/anthologie-poesie-russe-xixe',
		'product-page/anthologie-de-la-poésie-russe-la-renaissance-du-xxe-siècle' => 'product-page/anthologie-poesie-russe-xxe',
		'product-page/anthologie-de-la-poésie-russe-la-renaissance-du-xxe-siècle-1' => 'product-page/anthologie-poesie-russe-xxe',
		'product-page/anthologie-de-la-poésie-russe-xixe-siècle' => 'product-page/anthologie-poesie-russe-xixe',
		'product-page/l-archipel-du-goulag-cinquante-ans-après-alexandre-soljénitsyne' => 'product-page/l-archipel-du-goulag--alexandre-soljénitsyne',
		'search-results'                          => 'recherche',
		'shop'                                    => 'librairie',
		'videotheque'                             => 'videos',
	);
}

/**
 * Où mène une redirection de Wix : l'article de son nouveau nom (« post/… »), sinon où mène ce nom comme une autre
 * ancienne adresse, sinon une page du même chemin, sinon la recherche du site sur ses mots.
 *
 * @param string $cible      Le chemin chez Wix ('' : l'accueil).
 * @param int    $profondeur Combien de redirections de Wix on a déjà suivies.
 * @return array{0: string, 1: int}
 */
function er_bascule_suivre_wix( $cible, $profondeur ) {
	if ( '' === $cible ) {
		return array( home_url( '/' ), 301 );
	}
	if ( preg_match( '#^post/(.+)$#', $cible, $m ) ) {
		$articles = get_posts(
			array(
				'post_type'   => 'post',
				'meta_key'    => 'er_wix_slug', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $m[1], // phpcs:ignore WordPress.DB.SlowDBQuery
				'numberposts' => 1,
				'fields'      => 'ids',
				'lang'        => '',
			)
		);
		if ( $articles ) {
			return array( get_permalink( $articles[0] ), 301 );
		}
	}
	$suite = er_bascule_destination( $cible, $profondeur + 1 );
	if ( $suite && 410 !== $suite[1] ) {
		return $suite;
	}
	$page = get_page_by_path( $cible );
	if ( $page ) {
		return array( get_permalink( $page ), 301 );
	}
	$mots = trim( str_replace( array( '-', '/' ), ' ', (string) preg_replace( '#^(?:post|product-page)/#', '', $cible ) ) );
	return array( add_query_arg( 's', rawurlencode( $mots ), home_url( '/' ) ), 302 );
}

/**
 * Le livre que désigne le nom d'une page de livre de Wix, parmi des livres donnés par leurs clés. Dans l'ordre :
 * le titre qui ouvre le nom (« titre-auteur », le cas courant) ; le titre ailleurs dans le nom (« auteur-titre ») ;
 * un titre à une ou deux lettres près (les fautes de frappe de Wix : « la-sonate-à-kreutzner »). Le titre le plus
 * long l'emporte ; à titre égal (deux éditions, deux langues), celui dont les auteurs suivent, puis celui de la même
 * écriture que le nom.
 *
 * @param string $nom    Le nom de la page (« dieu-et-l-etat-bakounine »), décodé.
 * @param array  $livres Identifiant → array( 'titre' => clé du titre, 'tout' => clé du titre, des auteurs…,
 *                       'cyrillique' => le titre est-il en cyrillique ).
 * @return int Le livre, ou 0.
 */
function er_bascule_livre( $nom, $livres ) {
	$nom      = (string) preg_replace( '/^copie-de-/u', '', $nom );
	$cle      = ' ' . er_cle_recherche( str_replace( '-', ' ', $nom ) ) . ' ';
	$sans_num = (string) preg_replace( '/ \d+ $/', ' ', $cle ); // « …-1 » : un doublon de Wix.
	$cyr      = (bool) preg_match( '/\p{Cyrillic}/u', $nom );
	$retenu   = 0;
	$meilleur = 0;
	foreach ( $livres as $id => $l ) {
		$titre = ' ' . trim( $l['titre'] ) . ' ';
		$long  = strlen( $titre );
		if ( $long < 3 ) {
			continue;
		}
		$niveau = 0;
		// Hors du cas courant, le titre doit être de la même écriture que le nom : « Dostoïevski » (Julia Kristeva)
		// n'est pas dans « село-степанчиково-и-др-рассказы-достоевский ».
		$meme = ( $l['cyrillique'] ?? $cyr ) === $cyr;
		if ( 0 === strpos( $cle, $titre ) || 0 === strpos( $sans_num, $titre ) ) {
			$niveau = 3;
		} elseif ( $meme && $long >= 10 && false !== strpos( trim( $titre ), ' ' ) && false !== strpos( $cle, $titre ) ) {
			$niveau = 2;
		} elseif ( $meme && $long >= 12 && er_bascule_presque( trim( $cle ), trim( $titre ) ) ) {
			$niveau = 1;
		}
		if ( ! $niveau ) {
			continue;
		}
		$reste   = array_filter( explode( ' ', trim( str_replace( $titre, ' ', $cle ) ) ) );
		$communs = count( array_intersect( $reste, explode( ' ', trim( $l['tout'] ?? '' ) ) ) );
		$score   = $niveau * 1000000 + $long * 1000 + $communs * 10 + ( ( $l['cyrillique'] ?? $cyr ) === $cyr ? 2 : 0 ) + ( 0 === strpos( $cle, $titre ) ? 1 : 0 );
		if ( $score > $meilleur ) {
			$meilleur = $score;
			$retenu   = (int) $id;
		}
	}
	return $retenu;
}

/**
 * Le début d'un nom diffère-t-il d'un titre d'une lettre ou deux au plus (deux à partir de 24 lettres) ? Une lettre en
 * trop, en moins ou changée.
 *
 * @param string $cle   La clé du nom.
 * @param string $titre La clé du titre.
 */
function er_bascule_presque( $cle, $titre ) {
	$n     = strlen( $titre );
	$seuil = $n >= 24 ? 2 : 1;
	for ( $k = $n - $seuil; $k <= $n + $seuil; $k++ ) {
		if ( $k <= strlen( $cle ) && levenshtein( substr( $cle, 0, $k ), $titre ) <= $seuil && ( strlen( $cle ) === $k || ' ' === $cle[ $k ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Les livres de l'index de recherche, par leurs clés.
 */
function er_bascule_livres_de_l_index() {
	global $wpdb;
	$livres = array();
	$table  = er_index_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- le nom de la table vient de $wpdb->prefix.
	foreach ( (array) $wpdb->get_results( "SELECT objet, titre, cle_titre, cle FROM {$table} WHERE genre = 'livre'" ) as $l ) {
		$livres[ (int) $l->objet ] = array(
			'titre'      => trim( $l->cle_titre ),
			'tout'       => trim( $l->cle ),
			'cyrillique' => (bool) preg_match( '/\p{Cyrillic}/u', $l->titre ),
		);
	}
	return $livres;
}

/**
 * Le livre d'une ancienne adresse de Wix : celui qui la retient, sinon celui que son nom désigne.
 *
 * @param string $nom Le nom de la page, décodé.
 */
function er_bascule_livre_du_site( $nom ) {
	$ids = get_posts(
		array(
			'post_type'   => 'product',
			'meta_key'    => 'er_wix_slug', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $nom, // phpcs:ignore WordPress.DB.SlowDBQuery
			'numberposts' => 1,
			'fields'      => 'ids',
			'lang'        => '',
		)
	);
	return $ids ? (int) $ids[0] : er_bascule_livre( $nom, er_bascule_livres_de_l_index() );
}

/**
 * Où mène une ancienne adresse de Wix : l'adresse, et le code (301 pour la même chose, 302 pour une recherche), ou
 * rien.
 *
 * @param string $chemin     Le chemin demandé, sans les barres du bout.
 * @param int    $profondeur Combien de redirections de Wix on a déjà suivies (elles s'enchaînent : « association-des-
 *                           amis-dymca-press » → « amis-ymca-press » → « nous-soutenir »).
 * @return array{0: string, 1: int}|null
 */
function er_bascule_destination( $chemin, $profondeur = 0 ) {
	$chemin = preg_replace( '#^(?:ru|en)/#', '', $chemin );
	// Une redirection que la maison avait réglée dans Wix : on la suit.
	$wix = er_bascule_redirections_wix();
	$cle = urldecode( $chemin );
	if ( isset( $wix[ $cle ] ) && $profondeur < 4 ) {
		return er_bascule_suivre_wix( $wix[ $cle ], $profondeur );
	}
	// Les profils, le forum et les membres de Wix (98 profils, surtout des comptes de pourriel) : partis pour de bon.
	if ( preg_match( '#^(?:profile|forum|members)(?:/|$)#', $chemin ) ) {
		return array( '', 410 );
	}
	// Les catégories du journal de Wix (« journal/categories/nikita-struve ») : la catégorie du même nom, sinon le
	// journal (audit du 27 nov. 2026 : elles n'avaient pas de redirection).
	if ( preg_match( '#^journal/categories/([^/]+)#', $chemin, $m ) ) {
		$categorie = get_term_by( 'slug', sanitize_title( urldecode( $m[1] ) ), 'category' );
		$lien      = $categorie ? get_term_link( $categorie ) : '';
		if ( $lien && ! is_wp_error( $lien ) ) {
			return array( $lien, 301 );
		}
		$journal = get_page_by_path( 'journal' );
		return array( $journal ? get_permalink( $journal ) : home_url( '/' ), 301 );
	}
	if ( 'recherche' === $chemin || 'search' === $chemin ) {
		return array( add_query_arg( 's', '', home_url( '/' ) ), 301 );
	}
	// Les étiquettes du blog de Wix (« journal/tags/poésie ») : l'étiquette du même nom, sinon le journal.
	if ( preg_match( '#^journal/tags/([^/]+)#', $chemin, $m ) ) {
		$etiquette = get_term_by( 'slug', sanitize_title( urldecode( $m[1] ) ), 'post_tag' );
		$lien      = $etiquette ? get_term_link( $etiquette ) : '';
		if ( $lien && ! is_wp_error( $lien ) ) {
			return array( $lien, 301 );
		}
		$journal = get_page_by_path( 'journal' );
		return array( $journal ? get_permalink( $journal ) : home_url( '/' ), 301 );
	}
	// Les articles du site d'avant Wix (« 2019/10/27/programme-de-conferences-… ») : la recherche sur leurs mots.
	if ( preg_match( '#^(?:19|20)\d\d/\d\d/\d\d/([^/]+)#', $chemin, $m ) ) {
		return array( add_query_arg( 's', rawurlencode( str_replace( '-', ' ', urldecode( $m[1] ) ) ), home_url( '/' ) ), 302 );
	}
	// Le Messager orthodoxe (Вестник) : ses numéros, à la librairie.
	if ( preg_match( '#^(?:copie-de-)?(?:le-messager-orthodoxe|anciensnumeros|vestnik)$#', $chemin ) ) {
		return array( add_query_arg( array( 's' => rawurlencode( 'Вестник' ), 'post_type' => 'product' ), home_url( '/' ) ), 302 );
	}
	if ( preg_match( '#^product-page/([^/]+)#', $chemin, $m ) ) {
		$nom = urldecode( $m[1] );
		$id  = er_bascule_livre_du_site( $nom );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return array( get_permalink( $id ), 301 );
		}
		$mots = trim( (string) preg_replace( '/-\d+$/', '', str_replace( '-', ' ', $nom ) ) );
		return array( add_query_arg( array( 's' => rawurlencode( $mots ), 'post_type' => 'product' ), home_url( '/' ) ), 302 );
	}
	$pages = er_bascule_pages();
	$cible = $pages[ $chemin ] ?? null;
	if ( null === $cible ) {
		foreach ( er_bascule_familles() as $motif => $page ) {
			if ( preg_match( $motif, $chemin ) ) {
				$cible = $page;
				break;
			}
		}
	}
	if ( '' === $cible ) {
		return array( home_url( '/' ), 301 );
	}
	if ( null !== $cible ) {
		$page = get_page_by_path( $cible );
		if ( $page ) {
			return array( get_permalink( $page ), 301 );
		}
	}
	return null;
}

/**
 * L'adresse où mène une page demandée sur un ancien nom de domaine du site : les langues de Wix étaient des
 * sous-domaines (ru.editeurs-reunis.fr : 15 600 pages vues, en.… : 1 700), et editeursreunis.com un second domaine
 * (10 800 pages vues). Le même chemin sur le site, la langue devant ; '' si le domaine n'est pas un ancien nom.
 *
 * @param string $hote   Le domaine demandé.
 * @param string $chemin Le chemin et la requête demandés (« /product-page/zoo?lang=ru »).
 * @param string $site   Le domaine du site.
 * @return string
 */
function er_bascule_ancien_domaine( $hote, $chemin, $site ) {
	$hote = strtolower( (string) $hote );
	if ( '' === $hote || strtolower( (string) $site ) === $hote ) {
		return '';
	}
	if ( ! preg_match( '/^(?:(ru|en)\.|www\.)?(?:editeurs-reunis\.fr|editeursreunis\.com)$/', $hote, $m ) ) {
		return '';
	}
	$langue = $m[1] ?? '';
	$chemin = '/' . ltrim( (string) $chemin, '/' );
	if ( $langue && ! preg_match( '#^/' . $langue . '(?:/|$)#', $chemin ) ) {
		$chemin = '/' . $langue . ( '/' === $chemin ? '/' : $chemin );
	}
	return 'https://' . $site . $chemin;
}

// Un ancien domaine (une fois relié au site chez l'hébergeur) mène au même chemin sur le site, dans sa langue ; la
// bascule fait ensuite le reste.
add_action(
	'init',
	function () {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$aller = er_bascule_ancien_domaine(
			sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ),
			esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ),
			(string) wp_parse_url( home_url(), PHP_URL_HOST )
		);
		if ( '' !== $aller ) {
			wp_redirect( $aller, 301 ); // phpcs:ignore WordPress.Security.SafeRedirect -- vers le domaine du site lui-même.
			exit;
		}
	},
	1
);

// Avant la devinette de WordPress (redirect_canonical, priorité 10), qui envoyait en 301 vers n'importe quel contenu
// dont le slug commence par le dernier mot de l'adresse (« /expo » vers un livre « Exposition… ») ; et la devinette,
// quand elle joue encore, ne retient qu'un slug exact (audit du 27 nov. 2026).
add_filter( 'strict_redirect_guess_404_permalink', '__return_true' );
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}
		$chemin = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
		$aller  = er_bascule_destination( $chemin );
		if ( $aller && 410 === $aller[1] ) {
			status_header( 410 ); // Parti pour de bon : la page d'erreur, avec le bon code.
			nocache_headers();
			return;
		}
		if ( $aller ) {
			wp_safe_redirect( $aller[0], $aller[1] );
			exit;
		}
	},
	9
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * La bascule : wp er bascule livres [appliquer] | pages.
	 *
	 * « livres » lit le plan des livres du site de Wix et montre le livre que chaque adresse trouve ; avec
	 * « appliquer », le retient dans la fiche du livre (er_wix_slug). « pages » montre où mène chaque page de Wix.
	 *
	 * @param array $args livres [appliquer], ou pages.
	 */
	WP_CLI::add_command(
		'er bascule',
		function ( $args ) {
			$quoi = $args[0] ?? '';
			if ( 'pages' === $quoi ) {
				foreach ( er_bascule_pages() as $ancien => $nouveau ) {
					$page = get_page_by_path( $nouveau );
					WP_CLI::log( sprintf( '  /%s → %s', $ancien, $page ? wp_make_link_relative( get_permalink( $page ) ) : '(la page ' . $nouveau . ' manque)' ) );
				}
				return;
			}
			if ( 'livres' !== $quoi ) {
				WP_CLI::error( 'wp er bascule livres [appliquer] | pages' );
			}
			$appliquer = isset( $args[1] ) && 'appliquer' === $args[1];
			$reponse   = wp_remote_get( 'https://www.editeurs-reunis.fr/store-products-sitemap.xml', array( 'timeout' => 30 ) );
			if ( is_wp_error( $reponse ) || 200 !== wp_remote_retrieve_response_code( $reponse ) ) {
				WP_CLI::error( 'Le plan des livres de Wix ne se lit pas.' );
			}
			preg_match_all( '#/product-page/([^<\s]+)</loc>#', wp_remote_retrieve_body( $reponse ), $m );
			$livres  = er_bascule_livres_de_l_index();
			$trouves = 0;
			$manques = array();
			$par     = array();
			foreach ( array_unique( $m[1] ) as $code ) {
				$nom = urldecode( html_entity_decode( $code ) );
				$id  = er_bascule_livre( $nom, $livres );
				if ( ! $id ) {
					$manques[] = $nom;
					continue;
				}
				++$trouves;
				$par[ $id ][] = $nom;
				if ( $appliquer && ! get_post_meta( $id, 'er_wix_slug', true ) ) {
					update_post_meta( $id, 'er_wix_slug', $nom );
				}
			}
			WP_CLI::log( sprintf( '%d adresses de livres sur Wix : %d trouvent leur livre, %d mènent à la recherche.', count( array_unique( $m[1] ) ), $trouves, count( $manques ) ) );
			$doubles = array_filter( $par, fn( $noms ) => count( $noms ) > 1 );
			if ( $doubles ) {
				WP_CLI::log( sprintf( '%d livres reçoivent plusieurs adresses (des doublons de Wix) :', count( $doubles ) ) );
				foreach ( array_slice( $doubles, 0, 15, true ) as $id => $noms ) {
					WP_CLI::log( '  ' . html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) . ' ← ' . implode( ', ', $noms ) );
				}
			}
			if ( $manques ) {
				WP_CLI::log( 'Sans livre (elles mènent à la recherche de la librairie) :' );
				foreach ( $manques as $nom ) {
					WP_CLI::log( '  ' . $nom );
				}
			}
			if ( ! $appliquer ) {
				WP_CLI::log( '« wp er bascule livres appliquer » retient ces adresses dans les fiches.' );
			}
		}
	);
}
