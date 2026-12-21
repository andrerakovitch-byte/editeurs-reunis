<?php
/**
 * L'assistant du back-office : ses outils. Les lectures se font tout de suite, avec les droits de la personne
 * connectée ; les écritures se proposent (une carte, avec ce qui va changer) et ne se font qu'après son « oui ».
 * L'assistant ne publie rien, ne supprime rien, ne change le prix d'aucun livre et n'écrit à personne : il n'en a pas
 * l'outil. Il peut créer un livre (en brouillon, avec le prix de l'éditeur, s'il a sa source) et changer un stock
 * (20 déc. 2026 : André lui demandait d'ajouter le dernier Markowicz en quatre exemplaires, et il ne pouvait pas).
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les outils : genre (lecture ou ecriture), droit (celui qu'il faut pour s'en servir), description et schéma pour
 * l'assistant.
 *
 * @return array[]
 */
function er_ia_outils() {
	$objet = fn( $proprietes, $requis = array() ) => array(
		'type'       => 'object',
		'properties' => $proprietes ? $proprietes : new stdClass(),
		'required'   => $requis,
	);
	$texte = fn( $description ) => array(
		'type'        => 'string',
		'description' => $description,
	);
	$entier = fn( $description ) => array(
		'type'        => 'integer',
		'description' => $description,
	);
	return array(
		'chercher'                  => array(
			'genre'       => 'lecture',
			'droit'       => 'read',
			'description' => 'Cherche dans le back-office, comme la barre de recherche : les livres (par titre, ISBN ou auteur), les auteurs, les commandes (par numéro, nom ou adresse e-mail), les articles, événements et pages. Renvoie, par groupe, les identifiants et les adresses du back-office.',
			'schema'      => $objet( array( 'q' => $texte( 'Ce qu’on cherche : un titre, un nom, un ISBN, un numéro de commande.' ) ), array( 'q' ) ),
		),
		'lire_livre'                => array(
			'genre'       => 'lecture',
			'droit'       => 'edit_products',
			'description' => 'Lit la fiche d’un livre : titre, auteurs, éditeur, collection, année, pages, ISBN, prix, stock, état, rayons, texte de présentation, qualité de la couverture, adresses.',
			'schema'      => $objet( array( 'id' => $entier( 'L’identifiant du livre.' ) ), array( 'id' ) ),
		),
		'lister_fiches_incompletes' => array(
			'genre'       => 'lecture',
			'droit'       => 'edit_products',
			'description' => 'Liste les fiches de livres en ligne auxquelles il manque quelque chose (l’ISBN, l’année, l’éditeur), quarante par page, avec ce qu’elles ont déjà (titre, auteurs, ISBN, éditeur, année) et le nombre total.',
			'schema'      => $objet(
				array(
					'manque' => array(
						'type' => 'string',
						'enum' => array( 'isbn', 'annee', 'editeur' ),
					),
					'page'   => $entier( 'La page, à partir de 1.' ),
				),
				array( 'manque' )
			),
		),
		'lire_commandes'            => array(
			'genre'       => 'lecture',
			'droit'       => 'edit_shop_orders',
			'description' => 'Liste les commandes : à préparer (payées, « En cours »), en attente de paiement, ou les dernières terminées. Pour chacune : numéro, date, client, total, mode (envoi, retrait à la librairie, billet), livres.',
			'schema'      => $objet(
				array(
					'quelles' => array(
						'type' => 'string',
						'enum' => array( 'a_preparer', 'en_attente', 'terminees' ),
					),
				),
				array( 'quelles' )
			),
		),
		'lire_commande'             => array(
			'genre'       => 'lecture',
			'droit'       => 'edit_shop_orders',
			'description' => 'Lit une commande : état, dates, client (nom, ville, pays), mode, paiement, livres, total, note du client, notes de la commande.',
			'schema'      => $objet( array( 'id' => $entier( 'Le numéro de la commande.' ) ), array( 'id' ) ),
		),
		'ventes'                    => array(
			'genre'       => 'lecture',
			'droit'       => 'edit_shop_orders',
			'description' => 'Les ventes de la librairie : aujourd’hui, cette semaine, ce mois-ci (et le mois d’avant à la même date), et les livres les plus vendus ce mois-ci. Hors billets des rencontres.',
			'schema'      => $objet( array() ),
		),
		'recherches_sans_resultat'  => array(
			'genre'       => 'lecture',
			'droit'       => 'edit_products',
			'description' => 'Ce que les lecteurs ont cherché sur le site sans rien trouver, du plus fréquent au plus rare, avec le nombre de fois et la dernière date.',
			'schema'      => $objet( array() ),
		),
		'lire_evenements'           => array(
			'genre'       => 'lecture',
			'droit'       => 'edit_posts',
			'description' => 'Les prochaines rencontres du centre (brouillons compris) : titre, date et heure, état, places, places réservées, adresses.',
			'schema'      => $objet( array() ),
		),
		'lister_articles'           => array(
			'genre'       => 'lecture',
			'droit'       => 'edit_posts',
			'description' => 'Les derniers articles du journal : titre, état (brouillon, publié, programmé), date, adresses.',
			'schema'      => $objet(
				array(
					'etat' => array(
						'type' => 'string',
						'enum' => array( 'tous', 'brouillons', 'publies' ),
					),
				)
			),
		),
		'lire_contenu'              => array(
			'genre'       => 'lecture',
			'droit'       => 'edit_posts',
			'description' => 'Lit un article, une page, un événement, une exposition ou une vidéo : type, état, titre, date, texte, adresses.',
			'schema'      => $objet( array( 'id' => $entier( 'L’identifiant du contenu.' ) ), array( 'id' ) ),
		),
		'montrer'                   => array(
			'genre'       => 'lecture',
			'droit'       => 'read',
			'description' => 'Montre à la personne, dans la conversation, des livres, des commandes ou des contenus précis, en cartes cliquables (huit au plus). À préférer à une longue liste écrite.',
			'schema'      => $objet(
				array(
					'quoi' => array(
						'type' => 'string',
						'enum' => array( 'livres', 'commandes', 'contenus' ),
					),
					'ids'  => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				),
				array( 'quoi', 'ids' )
			),
		),
		'enregistrer_brouillon'     => array(
			'genre'       => 'ecriture',
			'droit'       => 'edit_posts',
			'description' => 'Propose d’enregistrer un brouillon d’article du journal (ou de page) ; avec un id, propose de mettre à jour un brouillon existant. La personne voit le texte et confirme. Rien n’est publié.',
			'schema'      => $objet(
				array(
					'type'  => array(
						'type' => 'string',
						'enum' => array( 'article', 'page' ),
					),
					'titre' => $texte( 'Le titre.' ),
					'texte' => $texte( 'Le texte, en Markdown simple (paragraphes, listes, gras, liens, titres de livres en *italique*).' ),
					'id'    => $entier( 'Facultatif : le brouillon à mettre à jour.' ),
				),
				array( 'type', 'titre', 'texte' )
			),
		),
		'terminer_commande'         => array(
			'genre'       => 'ecriture',
			'droit'       => 'edit_shop_orders',
			'description' => 'Propose de passer une commande « En cours » en « Terminée » (expédiée ou retirée). WooCommerce envoie alors au client le courriel « Commande terminée ». La personne confirme.',
			'schema'      => $objet( array( 'id' => $entier( 'Le numéro de la commande.' ) ), array( 'id' ) ),
		),
		'renseigner_livres'         => array(
			'genre'       => 'ecriture',
			'droit'       => 'edit_products',
			'description' => 'Propose de compléter des fiches de livres (cinquante changements au plus) : année, ISBN, éditeur, collection, pages, traducteur, format. Chaque changement donne sa source (l’adresse où la valeur a été trouvée). La personne voit le tableau des changements et confirme. Ne remplace une valeur existante que si on te l’a demandé.',
			'schema'      => $objet(
				array(
					'changements' => array(
						'type'  => 'array',
						'items' => $objet(
							array(
								'id'     => $entier( 'Le livre.' ),
								'champ'  => array(
									'type' => 'string',
									'enum' => array_keys( er_ia_champs_livre() ),
								),
								'valeur' => $texte( 'La nouvelle valeur.' ),
								'source' => $texte( 'L’adresse de la source.' ),
							),
							array( 'id', 'champ', 'valeur', 'source' )
						),
					),
				),
				array( 'changements' )
			),
		),
		'creer_livre'               => array(
			'genre'       => 'ecriture',
			'droit'       => 'edit_products',
			'description' => 'Propose la fiche entière d’un livre qui n’est pas encore à la librairie. Vérifie d’abord avec chercher (titre, ISBN) qu’il n’y est pas déjà ; s’il y est, propose ajouter_exemplaires. Remplis tout ce que tu as vérifié : titre, auteurs, traduction, éditeur, collection, année, ISBN, pages, format, langue, rayon, le prix public de l’éditeur pour un livre neuf (jamais pour un livre d’occasion), le nombre d’exemplaires, une présentation dans tes mots et l’adresse de l’image de couverture chez l’éditeur. Chaque valeur trouvée sur le web a sa source dans sources ; un prix sans source est écarté. Ce dont tu n’es pas sûr va dans doutes. La personne relit la fiche en grand, corrige, choisit de la mettre en vente ou de la garder en brouillon, et valide.',
			'schema'      => $objet(
				array(
					'titre'       => $texte( 'Le titre, tel qu’il est sur le livre.' ),
					'auteurs'     => $texte( 'Les auteurs, séparés par des virgules (« Prénom Nom »).' ),
					'traducteur'  => $texte( 'Facultatif : les traducteurs, séparés par des virgules.' ),
					'editeur'     => $texte( 'L’éditeur (« Mesures », « Gallimard »).' ),
					'collection'  => $texte( 'Facultatif : la collection.' ),
					'annee'       => $texte( 'L’année de parution (« 2026 »).' ),
					'isbn'        => $texte( 'L’ISBN, vérifié (catalogue de la BnF, site de l’éditeur).' ),
					'pages'       => $texte( 'Le nombre de pages.' ),
					'format'      => $texte( 'Facultatif : le format (« 14 × 20,5 cm »).' ),
					'langue'      => $texte( 'Facultatif : la langue du livre (« français », « russe »).' ),
					'rayon'       => $texte( 'Facultatif : un rayon de la librairie, par son nom exact.' ),
					'prix'        => $texte( 'Le prix public de l’éditeur, en euros (« 27,00 »), pour un livre neuf.' ),
					'exemplaires' => $entier( 'Le nombre d’exemplaires à la librairie.' ),
					'presentation' => $texte( 'Deux à quatre phrases qui présentent le livre, écrites par toi d’après ce que tu as lu (jamais recopiées).' ),
					'couverture'  => $texte( 'L’adresse de l’image de la couverture (https://…), sur le site de l’éditeur ; sa page va dans sources.couverture.' ),
					'doutes'      => array(
						'type'                 => 'object',
						'description'          => 'Pour chaque champ dont tu n’es pas sûr, en une phrase : { "isbn": "Une seule source, qui ne le rattache pas clairement à ce titre." }.',
						'additionalProperties' => array( 'type' => 'string' ),
					),
					'sources'     => array(
						'type'                 => 'object',
						'description'          => 'Pour chaque champ trouvé sur le web, l’adresse de la source : { "isbn": "https://…", "prix": "https://…" }.',
						'additionalProperties' => array( 'type' => 'string' ),
					),
				),
				array( 'titre' )
			),
		),
		'ajouter_exemplaires'       => array(
			'genre'       => 'ecriture',
			'droit'       => 'edit_products',
			'description' => 'Propose de changer le stock d’un livre déjà à la librairie : ajouter des exemplaires reçus (par défaut), ou fixer le nombre après un inventaire (mode « fixer »). La personne voit l’avant et l’après, et confirme.',
			'schema'      => $objet(
				array(
					'id'     => $entier( 'Le livre.' ),
					'nombre' => $entier( 'Les exemplaires à ajouter, ou le nombre à fixer.' ),
					'mode'   => array(
						'type' => 'string',
						'enum' => array( 'ajouter', 'fixer' ),
					),
				),
				array( 'id', 'nombre' )
			),
		),
	);
}

/**
 * Les champs d'un livre que l'assistant peut compléter : clé => libellé.
 *
 * @return string[]
 */
function er_ia_champs_livre() {
	return array(
		'annee'      => __( 'Année', 'er-librairie' ),
		'isbn'       => __( 'ISBN', 'er-librairie' ),
		'editeur'    => __( 'Éditeur', 'er-librairie' ),
		'collection' => __( 'Collection', 'er-librairie' ),
		'pages'      => __( 'Pages', 'er-librairie' ),
		'traducteur' => __( 'Traducteur', 'er-librairie' ),
		'format'     => __( 'Format', 'er-librairie' ),
	);
}

/**
 * Les outils que cette personne peut utiliser, au format de l'API, plus la recherche et la lecture sur le web.
 *
 * @param bool $web La recherche sur le web est-elle permise ?
 * @return array
 */
function er_ia_outils_api( $web = true ) {
	$sortie = array();
	foreach ( er_ia_outils() as $nom => $outil ) {
		if ( current_user_can( $outil['droit'] ) ) {
			$sortie[] = array(
				'name'         => $nom,
				'description'  => $outil['description'],
				'input_schema' => $outil['schema'],
			);
		}
	}
	if ( $web ) {
		$sortie[] = array(
			'type'     => 'web_search_20250305',
			'name'     => 'web_search',
			'max_uses' => 5,
		);
		$sortie[] = array(
			'type'               => 'web_fetch_20250910',
			'name'               => 'web_fetch',
			'max_uses'           => 6,
			'max_content_tokens' => 15000,
		);
	}
	return $sortie;
}

/**
 * Un texte de WordPress (titre, nom) en clair.
 *
 * @param string $t Le texte.
 * @return string
 */
function er_ia_clair( $t ) {
	return trim( html_entity_decode( wp_strip_all_tags( (string) $t ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Une date de WordPress, à l'heure de Paris : « lundi 18 janvier 2027, 18 h 30 ».
 *
 * @param int $quand L'horodatage.
 * @return string
 */
function er_ia_date( $quand ) {
	$heure = wp_date( 'G', $quand ) . ' h' . ( '00' !== wp_date( 'i', $quand ) ? ' ' . wp_date( 'i', $quand ) : '' );
	return wp_date( 'l j F Y', $quand ) . ', ' . $heure;
}

/**
 * Un montant en euros, à la française.
 *
 * @param float $montant Le montant.
 * @return string
 */
function er_ia_euros( $montant ) {
	return number_format( (float) $montant, 2, ',', ' ' ) . ' €';
}

/**
 * Lance un outil : une lecture renvoie son contenu ; une écriture renvoie la carte à confirmer.
 *
 * @param string $nom    L'outil.
 * @param array  $entree Ses paramètres.
 * @return array genre (lecture, action ou erreur), contenu, etape, objets, espace, carte, texte.
 */
function er_ia_outil( $nom, $entree ) {
	$outils = er_ia_outils();
	if ( ! isset( $outils[ $nom ] ) ) {
		return array(
			'genre' => 'erreur',
			'texte' => 'Outil inconnu.',
		);
	}
	if ( ! current_user_can( $outils[ $nom ]['droit'] ) ) {
		return array(
			'genre' => 'erreur',
			'texte' => 'La personne connectée n’a pas le droit de faire cela.',
		);
	}
	$fonction = 'er_ia_' . ( 'ecriture' === $outils[ $nom ]['genre'] ? 'proposer_' : 'lire_' ) . $nom;
	if ( ! function_exists( $fonction ) ) {
		return array(
			'genre' => 'erreur',
			'texte' => 'Outil indisponible.',
		);
	}
	try {
		$r = call_user_func( $fonction, $entree );
	} catch ( Throwable $e ) {
		return array(
			'genre' => 'erreur',
			'texte' => 'L’outil a échoué : ' . $e->getMessage(),
		);
	}
	if ( isset( $r['erreur'] ) ) {
		return array(
			'genre' => 'erreur',
			'texte' => (string) $r['erreur'],
		);
	}
	return $r;
}

/**
 * Une lecture : le contenu pour l'assistant, l'étape pour la personne.
 *
 * @param mixed  $contenu Le contenu.
 * @param string $etape   L'étape.
 * @param string $espace  L'espace (sa couleur).
 * @param array  $objets  Des cartes à montrer.
 * @return array
 */
function er_ia_lu( $contenu, $etape, $espace = '', $objets = array() ) {
	$json = is_string( $contenu ) ? $contenu : (string) wp_json_encode( $contenu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	if ( strlen( $json ) > 40000 ) {
		$json = substr( $json, 0, 40000 ) . ' […] (coupé)';
	}
	return array(
		'genre'   => 'lecture',
		'contenu' => $json,
		'etape'   => $etape,
		'espace'  => $espace,
		'objets'  => $objets,
	);
}

/* Les lectures ----------------------------------------------------------------------------------------------------- */

/**
 * Chercher.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_chercher( $e ) {
	$q       = trim( sanitize_text_field( (string) ( $e['q'] ?? '' ) ) );
	$groupes = function_exists( 'er_barre_groupes' ) && mb_strlen( $q ) >= 2 ? er_barre_groupes( $q ) : array();
	$sortie  = array();
	foreach ( $groupes as $groupe ) {
		$sortie[ $groupe['titre'] ] = array_map(
			fn( $item ) => array_filter(
				array(
					'id'      => $item['id'] ?? null,
					'titre'   => $item['titre'],
					'detail'  => $item['sous'] ?? '',
					'adresse' => $item['adresse'],
				)
			),
			$groupe['items']
		);
	}
	/* translators: %s : ce qui a été cherché. */
	return er_ia_lu( $sortie ? $sortie : 'Rien trouvé.', sprintf( __( 'A cherché « %s »', 'er-librairie' ), $q ) );
}

/**
 * Le livre d'un identifiant, s'il en est un et qu'on peut le modifier.
 *
 * @param int $id L'identifiant.
 * @return WC_Product|null
 */
function er_ia_livre( $id ) {
	$id = absint( $id );
	if ( ! $id || 'product' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	$produit = wc_get_product( $id );
	return $produit ? $produit : null;
}

/**
 * Lire un livre.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_lire_livre( $e ) {
	$produit = er_ia_livre( $e['id'] ?? 0 );
	if ( ! $produit ) {
		return array( 'erreur' => 'Pas de livre à cet identifiant.' );
	}
	$id    = $produit->get_id();
	$fiche = function_exists( 'er_librairie_fiche' ) ? er_librairie_fiche( $id ) : array( 'titre' => er_ia_clair( $produit->get_name() ) );
	if ( isset( $fiche['texte'] ) && mb_strlen( $fiche['texte'] ) > 3000 ) {
		$fiche['texte'] = mb_substr( $fiche['texte'], 0, 3000 ) . '…';
	}
	$fiche += array(
		'prix'           => '' !== (string) $produit->get_price() ? er_ia_euros( $produit->get_price() ) : '',
		'stock'          => $produit->managing_stock() ? (int) $produit->get_stock_quantity() : null,
		'couverture'     => function_exists( 'er_couverture_qualite' ) ? er_couverture_qualite( $produit ) : '',
		'adresse'        => (string) get_edit_post_link( $id, 'raw' ),
		'adresse_en_ligne' => 'publish' === $produit->get_status() ? (string) get_permalink( $id ) : '',
	);
	/* translators: %s : le titre du livre. */
	return er_ia_lu( $fiche, sprintf( __( 'A lu la fiche de « %s »', 'er-librairie' ), $fiche['titre'] ), 'boutique' );
}

/**
 * Lister les fiches incomplètes.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_lister_fiches_incompletes( $e ) {
	$manque = sanitize_key( (string) ( $e['manque'] ?? '' ) );
	$cles   = array(
		'isbn'    => array( '_global_unique_id', 'er_isbn' ),
		'annee'   => array( 'er_annee' ),
		'editeur' => array( 'er_editeur' ),
	);
	if ( ! isset( $cles[ $manque ] ) ) {
		return array( 'erreur' => 'Manque inconnu : isbn, annee ou editeur.' );
	}
	$conditions = array(
		'relation' => 'AND',
		array(
			'relation' => 'OR',
			array(
				'key'     => 'er_evenement',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'   => 'er_evenement',
				'value' => '',
			),
		),
	);
	foreach ( $cles[ $manque ] as $cle ) {
		$conditions[] = array(
			'relation' => 'OR',
			array(
				'key'     => $cle,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'   => $cle,
				'value' => '',
			),
		);
	}
	$page    = max( 1, (int) ( $e['page'] ?? 1 ) );
	$args    = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 40,
		'paged'          => $page,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'lang'           => '',
		'meta_query'     => $conditions, // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	if ( 'editeur' === $manque ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'er_editeur',
				'operator' => 'NOT EXISTS',
			),
		);
	}
	$requete = new WP_Query( $args );
	$livres  = array();
	foreach ( $requete->posts as $post ) {
		$produit = wc_get_product( $post->ID );
		if ( ! $produit ) {
			continue;
		}
		$auteurs  = wp_get_post_terms( $post->ID, 'auteur', array( 'fields' => 'names' ) );
		$editeur  = function_exists( 'er_editeur_du_livre' ) ? er_editeur_du_livre( $post->ID ) : array( 'termes' => array(), 'texte' => '' );
		$livres[] = array_filter(
			array(
				'id'      => $post->ID,
				'titre'   => er_ia_clair( $post->post_title ),
				'auteurs' => is_array( $auteurs ) ? implode( ', ', array_map( 'er_ia_clair', $auteurs ) ) : '',
				'isbn'    => function_exists( 'er_isbn' ) ? (string) er_isbn( $produit ) : '',
				'editeur' => $editeur['termes'] ? er_ia_clair( $editeur['termes'][0]->name ) : er_ia_clair( $editeur['texte'] ),
				'annee'   => trim( (string) $produit->get_meta( 'er_annee' ) ),
			)
		);
	}
	$total   = (int) $requete->found_posts;
	$libelle = array(
		'isbn'    => __( 'sans ISBN', 'er-librairie' ),
		'annee'   => __( 'sans année', 'er-librairie' ),
		'editeur' => __( 'sans éditeur', 'er-librairie' ),
	);
	return er_ia_lu(
		array(
			'total'  => $total,
			'page'   => $page,
			'pages'  => (int) $requete->max_num_pages,
			'livres' => $livres,
		),
		/* translators: 1 : sans année, sans ISBN… ; 2 : le nombre. */
		sprintf( __( 'A compté les fiches %1$s : %2$s', 'er-librairie' ), $libelle[ $manque ], number_format_i18n( $total ) ),
		'boutique'
	);
}

/**
 * Une commande, en court : pour une liste ou une carte.
 *
 * @param WC_Order $commande La commande.
 * @return array
 */
function er_ia_commande_courte( $commande ) {
	$livres = array();
	foreach ( $commande->get_items() as $ligne ) {
		$livres[] = $ligne->get_quantity() . ' × ' . er_ia_clair( $ligne->get_name() );
	}
	$nom  = trim( $commande->get_formatted_billing_full_name() );
	$cree = $commande->get_date_created();
	return array(
		'id'      => $commande->get_id(),
		'numero'  => (string) $commande->get_order_number(),
		'etat'    => wc_get_order_status_name( $commande->get_status() ),
		'date'    => $cree ? er_ia_date( $cree->getTimestamp() ) : '',
		'client'  => '' !== $nom ? $nom : (string) $commande->get_billing_email(),
		'total'   => er_ia_euros( $commande->get_total() ),
		'mode'    => function_exists( 'er_tableau_mode' ) ? er_tableau_mode( $commande ) : '',
		'livres'  => $livres,
		'adresse' => $commande->get_edit_order_url(),
	);
}

/**
 * Lire les commandes.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_lire_commandes( $e ) {
	$quelles = (string) ( $e['quelles'] ?? 'a_preparer' );
	$etats   = array(
		'a_preparer' => array( array( 'processing' ), 'ASC', __( 'A lu les commandes à préparer', 'er-librairie' ) ),
		'en_attente' => array( array( 'pending', 'on-hold' ), 'DESC', __( 'A lu les commandes en attente de paiement', 'er-librairie' ) ),
		'terminees'  => array( array( 'completed' ), 'DESC', __( 'A lu les dernières commandes terminées', 'er-librairie' ) ),
	);
	list( $statuts, $ordre, $etape ) = $etats[ $quelles ] ?? $etats['a_preparer'];
	$commandes                       = wc_get_orders(
		array(
			'status'  => $statuts,
			'type'    => 'shop_order',
			'limit'   => 25,
			'orderby' => 'date',
			'order'   => $ordre,
		)
	);
	return er_ia_lu( $commandes ? array_map( 'er_ia_commande_courte', $commandes ) : 'Aucune.', $etape, 'boutique' );
}

/**
 * Lire une commande.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_lire_commande( $e ) {
	$commande = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $e['id'] ?? 0 ) ) : null;
	if ( ! $commande || 'shop_order' !== $commande->get_type() ) {
		return array( 'erreur' => 'Pas de commande à ce numéro.' );
	}
	$notes = array();
	foreach ( array_slice( (array) wc_get_order_notes( array( 'order_id' => $commande->get_id() ) ), 0, 10 ) as $note ) {
		$notes[] = er_ia_clair( $note->content );
	}
	$payee  = $commande->get_date_paid();
	$sortie = er_ia_commande_courte( $commande ) + array(
		'payee_le'    => $payee ? er_ia_date( $payee->getTimestamp() ) : '',
		'paiement'    => (string) $commande->get_payment_method_title(),
		'ville'       => (string) ( $commande->get_shipping_city() ? $commande->get_shipping_city() : $commande->get_billing_city() ),
		'pays'        => (string) ( $commande->get_shipping_country() ? $commande->get_shipping_country() : $commande->get_billing_country() ),
		'note_client' => er_ia_clair( $commande->get_customer_note() ),
		'notes'       => $notes,
	);
	/* translators: %s : le numéro. */
	return er_ia_lu( $sortie, sprintf( __( 'A lu la commande n° %s', 'er-librairie' ), $commande->get_order_number() ), 'boutique' );
}

/**
 * Les ventes.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_ventes( $e ) {
	unset( $e );
	if ( ! function_exists( 'er_tdb_ventes' ) ) {
		return array( 'erreur' => 'Les ventes ne sont pas disponibles.' );
	}
	$v       = er_tdb_ventes();
	$periode = fn( $p ) => array(
		'montant'   => er_ia_euros( $v[ $p ]['montant'] ),
		'commandes' => (int) $v[ $p ]['commandes'],
		'livres'    => (int) $v[ $p ]['livres'],
	);
	$meilleurs = array();
	foreach ( array_slice( (array) $v['livres'], 0, 10, true ) as $id => $n ) {
		$meilleurs[] = array(
			'id'     => (int) $id,
			'titre'  => er_ia_clair( get_the_title( $id ) ),
			'vendus' => (int) $n,
		);
	}
	return er_ia_lu(
		array(
			'aujourdhui'                   => $periode( 'jour' ),
			'cette_semaine'                => $periode( 'semaine' ),
			'ce_mois'                      => $periode( 'mois' ),
			'mois_dernier_a_la_meme_date'  => er_ia_euros( $v['mois_avant'] ),
			'les_plus_vendus_ce_mois'      => $meilleurs,
			'compte_a'                     => $v['heure'],
		),
		__( 'A regardé les ventes', 'er-librairie' ),
		'boutique'
	);
}

/**
 * Les recherches sans résultat.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_recherches_sans_resultat( $e ) {
	unset( $e );
	$liste  = function_exists( 'er_recherches_vides_regrouper' ) ? er_recherches_vides_regrouper( get_option( 'er_recherches_vides', array() ) ) : array();
	$sortie = array();
	foreach ( array_slice( $liste, 0, 30 ) as $r ) {
		$sortie[] = array(
			'texte'   => (string) $r['texte'],
			'fois'    => (int) $r['fois'],
			'derniere' => ! empty( $r['derniere'] ) ? wp_date( 'j F Y', (int) $r['derniere'] ) : '',
		);
	}
	return er_ia_lu( $sortie ? $sortie : 'Aucune.', __( 'A lu les recherches restées sans résultat', 'er-librairie' ), 'site' );
}

/**
 * Les prochaines rencontres.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_lire_evenements( $e ) {
	unset( $e );
	$sortie = array();
	foreach ( function_exists( 'er_tdb_rencontres' ) ? er_tdb_rencontres( 10 ) : array() as $r ) {
		$debut    = function_exists( 'er_evt_date' ) ? er_evt_date( $r->ID ) : null;
		$billet   = function_exists( 'er_evt_billet' ) ? er_evt_billet( $r->ID ) : null;
		$sortie[] = array_filter(
			array(
				'id'        => $r->ID,
				'titre'     => er_ia_clair( $r->post_title ),
				'quand'     => $debut ? er_ia_date( $debut->getTimestamp() ) : 'date à venir',
				'etat'      => get_post_status_object( $r->post_status ) ? get_post_status_object( $r->post_status )->label : $r->post_status,
				'places'    => (int) get_post_meta( $r->ID, 'er_places', true ),
				'reservees' => $billet ? (int) $billet->get_total_sales() : null,
				'adresse'   => (string) get_edit_post_link( $r->ID, 'raw' ),
				'en_ligne'  => 'publish' === $r->post_status ? (string) get_permalink( $r->ID ) : '',
			),
			fn( $v ) => null !== $v && '' !== $v
		);
	}
	return er_ia_lu( $sortie ? $sortie : 'Rien d’annoncé.', __( 'A lu les rencontres à venir', 'er-librairie' ), 'evenements' );
}

/**
 * Les articles du journal.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_lister_articles( $e ) {
	$etats  = array(
		'tous'       => array( 'publish', 'draft', 'pending', 'future' ),
		'brouillons' => array( 'draft', 'pending' ),
		'publies'    => array( 'publish', 'future' ),
	);
	$ids    = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => $etats[ (string) ( $e['etat'] ?? 'tous' ) ] ?? $etats['tous'],
			'numberposts' => 15,
			'fields'      => 'ids',
			'lang'        => '',
		)
	);
	$sortie = array();
	foreach ( $ids as $id ) {
		$sortie[] = array(
			'id'      => $id,
			'titre'   => er_ia_clair( get_the_title( $id ) ),
			'etat'    => get_post_status_object( get_post_status( $id ) )->label,
			'date'    => get_the_date( 'j F Y', $id ),
			'adresse' => (string) get_edit_post_link( $id, 'raw' ),
		);
	}
	return er_ia_lu( $sortie ? $sortie : 'Aucun.', __( 'A lu les articles du journal', 'er-librairie' ), 'journal' );
}

/**
 * Lire un contenu.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_lire_contenu( $e ) {
	$id   = absint( $e['id'] ?? 0 );
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'product' === $post->post_type || 'er_conversation' === $post->post_type || ! current_user_can( 'edit_post', $id ) ) {
		return array( 'erreur' => 'Pas de contenu lisible à cet identifiant.' );
	}
	$type  = get_post_type_object( $post->post_type );
	$texte = er_ia_clair( preg_replace( '/<!--.*?-->/s', '', (string) $post->post_content ) );
	$texte = preg_replace( '/\s+/u', ' ', $texte );
	$sortie = array(
		'id'       => $id,
		'type'     => $type ? $type->labels->singular_name : $post->post_type,
		'etat'     => get_post_status_object( $post->post_status ) ? get_post_status_object( $post->post_status )->label : $post->post_status,
		'titre'    => er_ia_clair( $post->post_title ),
		'date'     => get_the_date( 'j F Y', $id ),
		'extrait'  => er_ia_clair( $post->post_excerpt ),
		'texte'    => mb_strlen( $texte ) > 8000 ? mb_substr( $texte, 0, 8000 ) . '…' : $texte,
		'adresse'  => (string) get_edit_post_link( $id, 'raw' ),
		'en_ligne' => 'publish' === $post->post_status ? (string) get_permalink( $id ) : '',
	);
	if ( 'er_evenement' === $post->post_type && function_exists( 'er_evt_date' ) ) {
		$debut           = er_evt_date( $id );
		$sortie['quand'] = $debut ? er_ia_date( $debut->getTimestamp() ) : '';
	}
	$espaces = array(
		'post'          => 'journal',
		'page'          => 'site',
		'er_evenement'  => 'evenements',
		'er_exposition' => 'evenements',
		'er_media'      => 'videos',
	);
	/* translators: %s : le titre. */
	return er_ia_lu( $sortie, sprintf( __( 'A lu « %s »', 'er-librairie' ), $sortie['titre'] ), $espaces[ $post->post_type ] ?? '' );
}

/**
 * Montrer des cartes.
 *
 * @param array $e Les paramètres.
 */
function er_ia_lire_montrer( $e ) {
	$quoi   = (string) ( $e['quoi'] ?? '' );
	$objets = array();
	foreach ( array_slice( array_map( 'absint', (array) ( $e['ids'] ?? array() ) ), 0, 8 ) as $id ) {
		$objet = null;
		if ( 'livres' === $quoi ) {
			$produit = er_ia_livre( $id );
			if ( $produit ) {
				$noms  = wp_get_post_terms( $id, 'auteur', array( 'fields' => 'names' ) );
				$objet = array(
					'titre'  => er_ia_clair( $produit->get_name() ),
					'livre'  => true,
					'sous'   => implode(
						' · ',
						array_filter(
							array(
								is_array( $noms ) ? implode( ', ', array_map( 'er_ia_clair', $noms ) ) : '',
								'' !== (string) $produit->get_price() ? er_ia_euros( $produit->get_price() ) : '',
								$produit->is_in_stock() ? __( 'En stock', 'er-librairie' ) : __( 'Épuisé pour l’instant', 'er-librairie' ),
							)
						)
					),
					'image'  => (string) get_the_post_thumbnail_url( $id, 'thumbnail' ),
					'url'    => (string) get_edit_post_link( $id, 'raw' ),
					'espace' => 'boutique',
				);
			}
		} elseif ( 'commandes' === $quoi && current_user_can( 'edit_shop_orders' ) ) {
			$commande = wc_get_order( $id );
			if ( $commande && 'shop_order' === $commande->get_type() ) {
				$c     = er_ia_commande_courte( $commande );
				$modes = array(
					'envoi'   => __( 'Envoi', 'er-librairie' ),
					'retrait' => __( 'Retrait', 'er-librairie' ),
					'billet'  => __( 'Billet', 'er-librairie' ),
				);
				$objet = array(
					/* translators: 1 : le numéro ; 2 : le total. */
					'titre'  => sprintf( __( 'Commande n° %1$s · %2$s', 'er-librairie' ), $c['numero'], $c['total'] ),
					'sous'   => implode( ' · ', array_filter( array( $c['client'], $modes[ $c['mode'] ] ?? '', $c['etat'], $c['date'] ) ) ),
					'sous2'  => implode( ', ', $c['livres'] ),
					'url'    => $c['adresse'],
					'espace' => 'boutique',
				);
			}
		} elseif ( 'contenus' === $quoi ) {
			$post = get_post( $id );
			if ( $post && 'product' !== $post->post_type && 'er_conversation' !== $post->post_type && current_user_can( 'edit_post', $id ) ) {
				$type  = get_post_type_object( $post->post_type );
				$objet = array(
					'titre'  => er_ia_clair( $post->post_title ),
					'sous'   => implode( ' · ', array_filter( array( $type ? $type->labels->singular_name : '', get_post_status_object( $post->post_status ) ? get_post_status_object( $post->post_status )->label : '' ) ) ),
					'url'    => (string) get_edit_post_link( $id, 'raw' ),
					'espace' => array(
						'post'          => 'journal',
						'er_evenement'  => 'evenements',
						'er_exposition' => 'evenements',
						'er_media'      => 'videos',
					)[ $post->post_type ] ?? 'site',
				);
			}
		}
		if ( $objet ) {
			$objets[] = $objet;
		}
	}
	return er_ia_lu( $objets ? 'Montré.' : 'Rien à montrer : ces identifiants ne donnent rien.', '', '', $objets );
}

/* Les écritures : la carte d'abord, le geste après le « oui » --------------------------------------------------------- */

/**
 * Le Markdown de l'assistant en blocs de l'éditeur (paragraphes, listes, intertitres).
 *
 * @param string $texte Le texte.
 * @return string
 */
function er_ia_blocs( $texte ) {
	$html   = er_ia_html( $texte );
	$sortie = '';
	if ( preg_match_all( '#<(p|ul|ol|blockquote|table)(\s[^>]*)?>.*?</\1>#s', $html, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $bloc ) {
			$morceau = str_replace( '<span class="ia-livre">', '<em>', $bloc[0] );
			$morceau = str_replace( '</span>', '</em>', $morceau );
			if ( 'p' === $bloc[1] && false !== strpos( $bloc[0], 'ia-intertitre' ) ) {
				$sortie .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . preg_replace( '#^<p[^>]*>|</p>$#', '', $morceau ) . "</h2>\n<!-- /wp:heading -->\n\n";
			} elseif ( 'p' === $bloc[1] ) {
				$sortie .= "<!-- wp:paragraph -->\n" . $morceau . "\n<!-- /wp:paragraph -->\n\n";
			} elseif ( 'ul' === $bloc[1] || 'ol' === $bloc[1] ) {
				$ordre   = 'ol' === $bloc[1] ? ' {"ordered":true}' : '';
				$morceau = preg_replace( '#^<(ul|ol)>#', '<$1 class="wp-block-list">', $morceau );
				$sortie .= "<!-- wp:list$ordre -->\n" . $morceau . "\n<!-- /wp:list -->\n\n";
			} elseif ( 'blockquote' === $bloc[1] ) {
				$sortie .= "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>" . preg_replace( '#^<blockquote>|</blockquote>$#', '', $morceau ) . "</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->\n\n";
			} else {
				$sortie .= "<!-- wp:html -->\n" . $morceau . "\n<!-- /wp:html -->\n\n";
			}
		}
	}
	return trim( $sortie );
}

/**
 * Proposer un brouillon.
 *
 * @param array $e Les paramètres.
 */
function er_ia_proposer_enregistrer_brouillon( $e ) {
	$type  = 'page' === ( $e['type'] ?? '' ) ? 'page' : 'post';
	$titre = trim( sanitize_text_field( (string) ( $e['titre'] ?? '' ) ) );
	$texte = trim( (string) ( $e['texte'] ?? '' ) );
	if ( '' === $titre || '' === $texte ) {
		return array( 'erreur' => 'Il faut un titre et un texte.' );
	}
	if ( ! current_user_can( 'page' === $type ? 'edit_pages' : 'edit_posts' ) ) {
		return array( 'erreur' => 'La personne connectée ne peut pas écrire de ' . ( 'page' === $type ? 'page' : 'article' ) . '.' );
	}
	$id = absint( $e['id'] ?? 0 );
	if ( $id ) {
		$post = get_post( $id );
		if ( ! $post || $type !== $post->post_type || ! in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) || ! current_user_can( 'edit_post', $id ) ) {
			return array( 'erreur' => 'Ce contenu n’est pas un brouillon que la personne peut modifier : propose plutôt un nouveau brouillon.' );
		}
	}
	return array(
		'genre' => 'action',
		'carte' => array(
			'espace'  => 'page' === $type ? 'site' : 'journal',
			'etiquette' => 'page' === $type ? __( 'Page · brouillon', 'er-librairie' ) : __( 'Article du journal · brouillon', 'er-librairie' ),
			'titre'   => $titre,
			'texte'   => $texte,
			'oui'     => $id ? __( 'Mettre à jour le brouillon', 'er-librairie' ) : __( 'Enregistrer le brouillon', 'er-librairie' ),
			'non'     => __( 'Annuler', 'er-librairie' ),
		),
	);
}

/**
 * Enregistrer le brouillon.
 *
 * @param array $e Les paramètres.
 */
function er_ia_faire_enregistrer_brouillon( $e ) {
	$verifie = er_ia_proposer_enregistrer_brouillon( $e );
	if ( isset( $verifie['erreur'] ) ) {
		return array(
			'ok'    => false,
			'texte' => $verifie['erreur'],
		);
	}
	$type   = 'page' === ( $e['type'] ?? '' ) ? 'page' : 'post';
	$champs = array(
		'post_type'    => $type,
		'post_status'  => 'draft',
		'post_title'   => trim( sanitize_text_field( (string) $e['titre'] ) ),
		'post_content' => er_ia_blocs( (string) $e['texte'] ),
	);
	$id     = absint( $e['id'] ?? 0 );
	if ( $id ) {
		$champs['ID'] = $id;
		$id           = wp_update_post( wp_slash( $champs ), true );
	} else {
		$champs['post_author'] = get_current_user_id();
		$id                    = wp_insert_post( wp_slash( $champs ), true );
		if ( ! is_wp_error( $id ) && function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
			pll_set_post_language( $id, pll_default_language() );
		}
	}
	if ( is_wp_error( $id ) || ! $id ) {
		return array(
			'ok'    => false,
			'texte' => 'Le brouillon n’a pas pu être enregistré.',
		);
	}
	$adresse = (string) get_edit_post_link( $id, 'raw' );
	return array(
		'ok'       => true,
		'texte'    => 'Brouillon enregistré (id ' . $id . ', non publié) : ' . $adresse,
		'resultat' => array(
			'texte'      => __( 'Brouillon enregistré.', 'er-librairie' ),
			'lien'       => $adresse,
			'lien_texte' => __( 'Ouvrir le brouillon →', 'er-librairie' ),
		),
		'dernier'  => __( 'brouillon enregistré', 'er-librairie' ),
		'journal'  => 'Brouillon « ' . $champs['post_title'] . ' » (id ' . $id . ')',
	);
}

/**
 * Proposer de terminer une commande.
 *
 * @param array $e Les paramètres.
 */
function er_ia_proposer_terminer_commande( $e ) {
	$commande = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $e['id'] ?? 0 ) ) : null;
	if ( ! $commande || 'shop_order' !== $commande->get_type() ) {
		return array( 'erreur' => 'Pas de commande à ce numéro.' );
	}
	if ( 'processing' !== $commande->get_status() ) {
		return array( 'erreur' => 'La commande n’est pas « En cours » (elle est « ' . wc_get_order_status_name( $commande->get_status() ) . ' ») : il n’y a rien à terminer.' );
	}
	$c = er_ia_commande_courte( $commande );
	return array(
		'genre' => 'action',
		'carte' => array(
			'espace'    => 'boutique',
			'etiquette' => __( 'À confirmer', 'er-librairie' ),
			/* translators: %s : le numéro. */
			'titre'     => sprintf( __( 'Passer la commande n° %s en « Terminée »', 'er-librairie' ), $c['numero'] ),
			/* translators: 1 : le client ; 2 : les livres. */
			'texte'     => sprintf( __( '%1$s · %2$s. WooCommerce lui enverra le courriel « Commande terminée ».', 'er-librairie' ), $c['client'], implode( ', ', $c['livres'] ) ),
			'oui'       => __( 'Confirmer', 'er-librairie' ),
			'non'       => __( 'Annuler', 'er-librairie' ),
		),
	);
}

/**
 * Terminer la commande.
 *
 * @param array $e Les paramètres.
 */
function er_ia_faire_terminer_commande( $e ) {
	$verifie = er_ia_proposer_terminer_commande( $e );
	if ( isset( $verifie['erreur'] ) ) {
		return array(
			'ok'    => false,
			'texte' => $verifie['erreur'],
		);
	}
	$commande = wc_get_order( absint( $e['id'] ) );
	$moi      = wp_get_current_user();
	/* translators: %s : le nom de la personne. */
	$commande->update_status( 'completed', sprintf( __( 'Passée en « Terminée » par l’assistant, à la demande de %s.', 'er-librairie' ), $moi ? $moi->display_name : '' ) );
	return array(
		'ok'       => true,
		'texte'    => 'Commande n° ' . $commande->get_order_number() . ' passée en « Terminée » ; le client a reçu le courriel.',
		'resultat' => array(
			/* translators: %s : le numéro. */
			'texte'      => sprintf( __( 'Commande n° %s terminée.', 'er-librairie' ), $commande->get_order_number() ),
			'lien'       => $commande->get_edit_order_url(),
			'lien_texte' => __( 'Voir la commande →', 'er-librairie' ),
		),
		'dernier'  => __( 'commande terminée', 'er-librairie' ),
		'journal'  => 'Commande n° ' . $commande->get_order_number() . ' terminée',
	);
}

/**
 * Une valeur de champ, vérifiée ; null si elle ne tient pas.
 *
 * @param string $champ  Le champ.
 * @param string $valeur La valeur.
 * @return string|null
 */
function er_ia_valeur_livre( $champ, $valeur ) {
	$valeur = trim( sanitize_text_field( (string) $valeur ) );
	if ( '' === $valeur ) {
		return null;
	}
	if ( 'annee' === $champ ) {
		return preg_match( '/^(1[4-9]\d\d|20\d\d)$/', $valeur ) && (int) $valeur <= (int) wp_date( 'Y' ) + 1 ? $valeur : null;
	}
	if ( 'pages' === $champ ) {
		return preg_match( '/^\d{1,5}$/', $valeur ) && (int) $valeur > 0 ? $valeur : null;
	}
	if ( 'isbn' === $champ ) {
		$isbn = strtoupper( preg_replace( '/[^0-9Xx]/', '', $valeur ) );
		return er_ia_isbn_valide( $isbn ) ? $isbn : null;
	}
	return mb_strlen( $valeur ) <= 200 ? $valeur : null;
}

/**
 * Un ISBN-10 ou -13 dont la clé tombe juste.
 *
 * @param string $isbn Les chiffres.
 * @return bool
 */
function er_ia_isbn_valide( $isbn ) {
	if ( preg_match( '/^\d{13}$/', $isbn ) ) {
		$somme = 0;
		for ( $i = 0; $i < 12; $i++ ) {
			$somme += (int) $isbn[ $i ] * ( $i % 2 ? 3 : 1 );
		}
		return ( 10 - $somme % 10 ) % 10 === (int) $isbn[12];
	}
	if ( preg_match( '/^\d{9}[\dX]$/', $isbn ) ) {
		$somme = 0;
		for ( $i = 0; $i < 10; $i++ ) {
			$somme += ( 'X' === $isbn[ $i ] ? 10 : (int) $isbn[ $i ] ) * ( 10 - $i );
		}
		return 0 === $somme % 11;
	}
	return false;
}

/**
 * La valeur actuelle d'un champ d'un livre.
 *
 * @param WC_Product $produit Le livre.
 * @param string     $champ   Le champ.
 * @return string
 */
function er_ia_champ_actuel( $produit, $champ ) {
	if ( 'isbn' === $champ ) {
		return function_exists( 'er_isbn' ) ? (string) er_isbn( $produit ) : '';
	}
	if ( 'editeur' === $champ && function_exists( 'er_editeur_du_livre' ) ) {
		$editeur = er_editeur_du_livre( $produit->get_id() );
		return $editeur['termes'] ? er_ia_clair( $editeur['termes'][0]->name ) : er_ia_clair( $editeur['texte'] );
	}
	return trim( (string) $produit->get_meta( 'er_' . $champ ) );
}

/**
 * Les changements qui tiennent, et ceux qu'on écarte (avec la raison).
 *
 * @param array $e Les paramètres.
 * @return array array( retenus, ecartes ).
 */
function er_ia_changements( $e ) {
	$retenus = array();
	$ecartes = array();
	$champs  = er_ia_champs_livre();
	foreach ( array_slice( (array) ( $e['changements'] ?? array() ), 0, 50 ) as $c ) {
		$c       = (array) $c;
		$produit = er_ia_livre( $c['id'] ?? 0 );
		$champ   = (string) ( $c['champ'] ?? '' );
		if ( ! $produit ) {
			$ecartes[] = 'livre ' . (int) ( $c['id'] ?? 0 ) . ' introuvable';
			continue;
		}
		if ( ! isset( $champs[ $champ ] ) ) {
			$ecartes[] = er_ia_clair( $produit->get_name() ) . ' : champ inconnu';
			continue;
		}
		$valeur = er_ia_valeur_livre( $champ, $c['valeur'] ?? '' );
		if ( null === $valeur ) {
			$ecartes[] = er_ia_clair( $produit->get_name() ) . ' : ' . mb_strtolower( $champs[ $champ ] ) . ' « ' . sanitize_text_field( (string) ( $c['valeur'] ?? '' ) ) . ' » invalide';
			continue;
		}
		$source    = esc_url_raw( (string) ( $c['source'] ?? '' ) );
		$retenus[] = array(
			'id'     => $produit->get_id(),
			'titre'  => er_ia_clair( $produit->get_name() ),
			'champ'  => $champ,
			'avant'  => er_ia_champ_actuel( $produit, $champ ),
			'valeur' => $valeur,
			'source' => preg_match( '#^https?://#', $source ) ? $source : '',
		);
	}
	return array( $retenus, $ecartes );
}

/**
 * Proposer de compléter des fiches.
 *
 * @param array $e Les paramètres.
 */
function er_ia_proposer_renseigner_livres( $e ) {
	list( $retenus, $ecartes ) = er_ia_changements( $e );
	if ( ! $retenus ) {
		return array( 'erreur' => 'Aucun changement valable' . ( $ecartes ? ' : ' . implode( ' ; ', $ecartes ) : '.' ) );
	}
	$champs = er_ia_champs_livre();
	$lignes = array();
	foreach ( $retenus as $r ) {
		$lignes[] = array(
			'titre'  => $r['titre'],
			'champ'  => $champs[ $r['champ'] ],
			'avant'  => $r['avant'],
			'apres'  => $r['valeur'],
			'source' => $r['source'],
			'hote'   => $r['source'] ? preg_replace( '/^www\./', '', (string) wp_parse_url( $r['source'], PHP_URL_HOST ) ) : '',
		);
	}
	$n      = count( $retenus );
	$seuls  = array_unique( array_column( $retenus, 'champ' ) );
	$titre  = 1 === count( $seuls )
		/* translators: 1 : le champ (l'année) ; 2 : le nombre de fiches. */
		? sprintf( _n( 'Renseigner : %1$s de %2$s fiche', 'Renseigner : %1$s de %2$s fiches', $n, 'er-librairie' ), mb_strtolower( $champs[ $seuls[0] ] ), number_format_i18n( $n ) )
		/* translators: %s : le nombre de changements. */
		: sprintf( _n( 'Compléter les fiches : %s changement', 'Compléter les fiches : %s changements', $n, 'er-librairie' ), number_format_i18n( $n ) );
	return array(
		'genre' => 'action',
		'carte' => array(
			'espace'    => 'boutique',
			'etiquette' => __( 'Fiches des livres · à confirmer', 'er-librairie' ),
			'titre'     => $titre,
			'lignes'    => $lignes,
			/* translators: %s : les changements écartés. */
			'note'      => $ecartes ? sprintf( __( 'Écartés : %s.', 'er-librairie' ), implode( ' ; ', $ecartes ) ) : '',
			/* translators: %s : le nombre de changements. */
			'oui'       => sprintf( _n( 'Enregistrer le changement', 'Enregistrer les %s changements', $n, 'er-librairie' ), number_format_i18n( $n ) ),
			'non'       => __( 'Annuler', 'er-librairie' ),
		),
	);
}

/**
 * Compléter les fiches.
 *
 * @param array $e Les paramètres.
 */
function er_ia_faire_renseigner_livres( $e ) {
	list( $retenus, $ecartes ) = er_ia_changements( $e );
	$faits                     = 0;
	$rates                     = array();
	foreach ( $retenus as $r ) {
		$produit = er_ia_livre( $r['id'] );
		try {
			if ( 'isbn' === $r['champ'] && method_exists( $produit, 'set_global_unique_id' ) ) {
				$produit->set_global_unique_id( $r['valeur'] );
			} else {
				$produit->update_meta_data( 'er_' . $r['champ'], $r['valeur'] );
			}
			$produit->save();
			++$faits;
		} catch ( Throwable $ex ) {
			$rates[] = $r['titre'] . ' (' . $ex->getMessage() . ')';
		}
	}
	delete_transient( 'er_tableau_manques' );
	/* translators: %s : le nombre de fiches. */
	$texte = sprintf( _n( '%s fiche complétée.', '%s fiches complétées.', $faits, 'er-librairie' ), number_format_i18n( $faits ) );
	return array(
		'ok'       => $faits > 0,
		'texte'    => $faits . ' changement(s) enregistré(s).' . ( $rates ? ' Échecs : ' . implode( ' ; ', $rates ) . '.' : '' ) . ( $ecartes ? ' Écartés : ' . implode( ' ; ', $ecartes ) . '.' : '' ),
		'resultat' => array( 'texte' => $texte . ( $rates ? ' ' . __( 'Certaines n’ont pas pu l’être.', 'er-librairie' ) : '' ) ),
		/* translators: %s : le nombre de fiches. */
		'dernier'  => sprintf( _n( '%s fiche complétée', '%s fiches complétées', $faits, 'er-librairie' ), number_format_i18n( $faits ) ),
		'journal'  => $faits . ' fiche(s) complétée(s) : ' . implode( ', ', array_map( fn( $r ) => $r['titre'] . ' (' . $r['champ'] . ' = ' . $r['valeur'] . ')', array_slice( $retenus, 0, 20 ) ) ),
	);
}

/**
 * Les champs d'un livre à créer, dans l'ordre de la carte : clé => libellé.
 *
 * @return string[]
 */
function er_ia_champs_creation() {
	return array(
		'titre'       => __( 'Titre', 'er-librairie' ),
		'auteurs'     => __( 'Auteurs', 'er-librairie' ),
		'traducteur'  => __( 'Traduction', 'er-librairie' ),
		'editeur'     => __( 'Éditeur', 'er-librairie' ),
		'collection'  => __( 'Collection', 'er-librairie' ),
		'annee'       => __( 'Année', 'er-librairie' ),
		'isbn'        => __( 'ISBN', 'er-librairie' ),
		'pages'       => __( 'Pages', 'er-librairie' ),
		'format'      => __( 'Format', 'er-librairie' ),
		'langue'      => __( 'Langue', 'er-librairie' ),
		'rayon'       => __( 'Rayon', 'er-librairie' ),
		'prix'        => __( 'Prix', 'er-librairie' ),
		'exemplaires' => __( 'Exemplaires', 'er-librairie' ),
		'presentation' => __( 'Présentation', 'er-librairie' ),
		'couverture'  => __( 'Couverture', 'er-librairie' ),
	);
}

/**
 * Les valeurs d'un livre à créer, vérifiées une à une, sans la base : ce qui tient, ses sources, ce qu'on écarte.
 * Un prix n'est retenu qu'avec sa source (le prix de l'éditeur, pas une estimation).
 *
 * Ce que la personne a corrigé dans la fiche (_saisis) n'a plus de source, et son prix vaut sans source.
 *
 * @param array $e Les paramètres de l'outil.
 * @return array array( valeurs, sources, ecartes, doutes ) ; valeurs : champ => texte (prix en « 27.00 », exemplaires
 *               en entier) ; doutes : champ => phrase.
 */
function er_ia_creation_valeurs( $e ) {
	$valeurs = array();
	$sources = array();
	$ecartes = array();
	$saisis  = array_map( 'strval', (array) ( $e['_saisis'] ?? array() ) );
	foreach ( (array) ( $e['sources'] ?? array() ) as $champ => $adresse ) {
		$adresse = trim( (string) $adresse );
		if ( preg_match( '#^https?://[^\s]+$#i', $adresse ) ) {
			$sources[ (string) $champ ] = function_exists( 'esc_url_raw' ) ? esc_url_raw( $adresse ) : $adresse;
		}
	}
	foreach ( $saisis as $champ ) {
		unset( $sources[ $champ ] );
	}
	$doutes = array();
	foreach ( (array) ( $e['doutes'] ?? array() ) as $champ => $phrase ) {
		$phrase = trim( sanitize_text_field( (string) $phrase ) );
		if ( '' !== $phrase && ! in_array( (string) $champ, $saisis, true ) ) {
			$doutes[ (string) $champ ] = mb_substr( $phrase, 0, 300 );
		}
	}
	$titre = trim( sanitize_text_field( (string) ( $e['titre'] ?? '' ) ) );
	if ( '' === $titre || mb_strlen( $titre ) > 300 ) {
		return array( array(), $sources, array( 'il faut un titre' ), $doutes );
	}
	$valeurs['titre'] = $titre;
	foreach ( array( 'auteurs', 'traducteur' ) as $champ ) {
		$noms = function_exists( 'er_fiche_noms' ) ? er_fiche_noms( sanitize_text_field( (string) ( $e[ $champ ] ?? '' ) ) ) : array_filter( array_map( 'trim', explode( ',', sanitize_text_field( (string) ( $e[ $champ ] ?? '' ) ) ) ) );
		$noms = array_values( array_filter( $noms, fn( $n ) => mb_strlen( $n ) <= 120 ) );
		if ( $noms ) {
			$valeurs[ $champ ] = implode( ', ', $noms );
		}
	}
	foreach ( array( 'editeur', 'collection', 'format', 'langue', 'rayon' ) as $champ ) {
		$v = trim( sanitize_text_field( (string) ( $e[ $champ ] ?? '' ) ) );
		if ( '' !== $v && mb_strlen( $v ) <= 200 ) {
			$valeurs[ $champ ] = $v;
		}
	}
	foreach ( array( 'annee', 'isbn', 'pages' ) as $champ ) {
		$brut = trim( sanitize_text_field( (string) ( $e[ $champ ] ?? '' ) ) );
		if ( '' === $brut ) {
			continue;
		}
		$v = er_ia_valeur_livre( $champ, $brut );
		if ( null === $v ) {
			$ecartes[] = ( 'isbn' === $champ ? 'ISBN' : ( 'annee' === $champ ? 'année' : 'pages' ) ) . ' « ' . $brut . ' » invalide';
		} else {
			$valeurs[ $champ ] = $v;
		}
	}
	$prix = trim( sanitize_text_field( (string) ( $e['prix'] ?? '' ) ) );
	if ( '' !== $prix ) {
		$nombre = str_replace( array( ' ', "\u{00A0}", "\u{202F}", '€' ), '', $prix );
		$nombre = str_replace( ',', '.', $nombre );
		if ( ! is_numeric( $nombre ) || (float) $nombre <= 0 || (float) $nombre > 10000 ) {
			$ecartes[] = 'prix « ' . $prix . ' » invalide';
		} elseif ( empty( $sources['prix'] ) && ! in_array( 'prix', $saisis, true ) ) {
			$ecartes[] = 'prix sans source';
		} else {
			$valeurs['prix'] = number_format( round( (float) $nombre, 2 ), 2, '.', '' );
		}
	}
	if ( isset( $e['exemplaires'] ) && '' !== (string) $e['exemplaires'] ) {
		$n = (int) $e['exemplaires'];
		if ( (string) $n !== trim( (string) $e['exemplaires'] ) || $n < 0 || $n > 999 ) {
			$ecartes[] = 'exemplaires « ' . sanitize_text_field( (string) $e['exemplaires'] ) . ' » invalide';
		} else {
			$valeurs['exemplaires'] = $n;
		}
	}
	$presentation = trim( function_exists( 'sanitize_textarea_field' ) ? sanitize_textarea_field( (string) ( $e['presentation'] ?? '' ) ) : strip_tags( (string) ( $e['presentation'] ?? '' ) ) );
	if ( '' !== $presentation ) {
		$valeurs['presentation'] = mb_substr( $presentation, 0, 2000 );
	}
	$couverture = trim( (string) ( $e['couverture'] ?? '' ) );
	if ( '' !== $couverture ) {
		if ( preg_match( '#^https://[^\s"<>]+$#i', $couverture ) ) {
			$valeurs['couverture'] = function_exists( 'esc_url_raw' ) ? esc_url_raw( $couverture ) : $couverture;
		} else {
			$ecartes[] = 'couverture : adresse invalide';
		}
	}
	return array( $valeurs, array_intersect_key( $sources, $valeurs ), $ecartes, array_intersect_key( $doutes, $valeurs + array_flip( array_keys( er_ia_champs_creation() ) ) ) );
}

/**
 * Les corrections de la fiche, à la place de ce que l'assistant proposait : un champ changé par la personne (une
 * valeur vide l'efface), qu'on note comme saisi par elle ; et son choix de mettre le livre en vente.
 *
 * @param array $entree  Les paramètres proposés.
 * @param mixed $modifs  champ => valeur, depuis la fiche.
 * @param bool  $publier Mettre en vente ?
 * @return array
 */
function er_ia_entree_corrigee( $entree, $modifs, $publier ) {
	$champs = er_ia_champs_creation();
	$saisis = array_map( 'strval', (array) ( $entree['_saisis'] ?? array() ) );
	foreach ( is_array( $modifs ) ? $modifs : array() as $champ => $valeur ) {
		$champ = (string) $champ;
		if ( ! isset( $champs[ $champ ] ) || ! is_scalar( $valeur ) ) {
			continue;
		}
		$entree[ $champ ] = 'exemplaires' === $champ && '' !== trim( (string) $valeur ) ? (int) $valeur : (string) $valeur;
		$saisis[]         = $champ;
	}
	$entree['_saisis']  = array_values( array_unique( $saisis ) );
	$entree['_publier'] = (bool) $publier;
	return $entree;
}

/**
 * Un terme d'une taxonomie par son nom (sans tenir compte des majuscules) : la langue, le rayon.
 *
 * @param string $nom       Le nom.
 * @param string $taxonomie La taxonomie.
 * @return WP_Term|null
 */
function er_ia_terme_par_nom( $nom, $taxonomie ) {
	if ( ! taxonomy_exists( $taxonomie ) ) {
		return null;
	}
	$cherche = mb_strtolower( er_ia_clair( $nom ) );
	$termes  = get_terms(
		array(
			'taxonomy'   => $taxonomie,
			'hide_empty' => false,
			'lang'       => '',
		)
	);
	foreach ( is_array( $termes ) ? $termes : array() as $t ) {
		if ( mb_strtolower( er_ia_clair( $t->name ) ) === $cherche || $t->slug === sanitize_title( $nom ) ) {
			return $t;
		}
	}
	return null;
}

/**
 * Les livres (de tout état, sauf à la corbeille) qui portent cet ISBN, ou ce titre exact.
 *
 * @param string $champ  isbn ou titre.
 * @param string $valeur La valeur.
 * @return int[]
 */
function er_ia_livres_existants( $champ, $valeur ) {
	$args = array(
		'post_type'      => 'product',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page' => 3,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'lang'           => '',
	);
	if ( 'isbn' === $champ ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			'relation' => 'OR',
			array(
				'key'   => '_global_unique_id',
				'value' => $valeur,
			),
			array(
				'key'   => 'er_isbn',
				'value' => $valeur,
			),
		);
	} else {
		$args['title'] = $valeur;
	}
	return array_map( 'intval', get_posts( $args ) );
}

/**
 * Le livre à créer, prêt : valeurs, sources, termes trouvés (langue, rayon), écartés, et ce qui existe déjà.
 *
 * @param array $e Les paramètres.
 * @return array
 */
function er_ia_livre_a_creer( $e ) {
	list( $valeurs, $sources, $ecartes, $doutes ) = er_ia_creation_valeurs( $e );
	if ( empty( $valeurs['titre'] ) ) {
		return array( 'erreur' => 'Il faut au moins un titre.' );
	}
	$termes = array();
	foreach ( array( 'langue' => 'langue', 'rayon' => 'product_cat' ) as $champ => $taxonomie ) {
		if ( isset( $valeurs[ $champ ] ) ) {
			$t = er_ia_terme_par_nom( $valeurs[ $champ ], $taxonomie );
			if ( $t ) {
				$termes[ $champ ]  = (int) $t->term_id;
				$valeurs[ $champ ] = er_ia_clair( $t->name );
			} else {
				$ecartes[] = ( 'rayon' === $champ ? 'rayon' : 'langue' ) . ' « ' . $valeurs[ $champ ] . ' » inconnu' . ( 'langue' === $champ ? 'e' : '' );
				unset( $valeurs[ $champ ], $sources[ $champ ] );
			}
		}
	}
	if ( isset( $valeurs['isbn'] ) ) {
		$deja = er_ia_livres_existants( 'isbn', $valeurs['isbn'] );
		if ( $deja ) {
			return array( 'erreur' => 'Ce livre est déjà à la librairie (ISBN ' . $valeurs['isbn'] . ' : livre ' . $deja[0] . ', « ' . er_ia_clair( get_the_title( $deja[0] ) ) . ' »). Pour des exemplaires en plus, propose ajouter_exemplaires.' );
		}
	}
	$meme_titre = er_ia_livres_existants( 'titre', $valeurs['titre'] );
	$manquants  = array_values( array_diff( array( 'auteurs', 'editeur', 'annee', 'isbn', 'pages', 'format', 'langue', 'rayon', 'prix', 'presentation', 'couverture' ), array_keys( $valeurs ) ) );
	return array(
		'valeurs'    => $valeurs,
		'sources'    => $sources,
		'termes'     => $termes,
		'ecartes'    => $ecartes,
		'doutes'     => $doutes,
		'manquants'  => $manquants,
		'meme_titre' => $meme_titre,
	);
}

/**
 * Les noms d'une taxonomie (les rayons, les langues), pour qu'on les choisisse dans la fiche.
 *
 * @param string $taxonomie La taxonomie.
 * @return string[]
 */
function er_ia_noms_termes( $taxonomie ) {
	if ( ! taxonomy_exists( $taxonomie ) ) {
		return array();
	}
	$termes = get_terms(
		array(
			'taxonomy'   => $taxonomie,
			'hide_empty' => false,
			'lang'       => '',
			'number'     => 300,
		)
	);
	return is_array( $termes ) ? array_values( array_unique( array_map( fn( $t ) => er_ia_clair( $t->name ), $termes ) ) ) : array();
}

/**
 * Proposer de créer un livre.
 *
 * @param array $e Les paramètres.
 */
function er_ia_proposer_creer_livre( $e ) {
	$l = er_ia_livre_a_creer( $e );
	if ( isset( $l['erreur'] ) ) {
		return $l;
	}
	$v       = $l['valeurs'];
	$sources = array();
	foreach ( $l['sources'] as $champ => $adresse ) {
		$sources[ $champ ] = array(
			'adresse' => $adresse,
			'hote'    => preg_replace( '/^www\./', '', (string) wp_parse_url( $adresse, PHP_URL_HOST ) ),
		);
	}
	$valeurs = $v;
	if ( isset( $valeurs['prix'] ) ) {
		$valeurs['prix'] = str_replace( '.', ',', $valeurs['prix'] );
	}
	$notes = array();
	if ( $l['meme_titre'] ) {
		/* translators: %s : les identifiants des livres. */
		$notes[] = sprintf( __( 'Un livre de ce titre est déjà à la librairie (%s) : vérifie que ce n’est pas le même.', 'er-librairie' ), implode( ', ', array_map( fn( $id ) => 'n° ' . $id, $l['meme_titre'] ) ) );
	}
	if ( $l['ecartes'] ) {
		/* translators: %s : ce qui est écarté. */
		$notes[] = sprintf( __( 'Écarté : %s.', 'er-librairie' ), implode( ' ; ', $l['ecartes'] ) );
	}
	$resume = array_filter( array( $v['auteurs'] ?? '', $v['editeur'] ?? '', isset( $v['prix'] ) ? er_ia_euros( $v['prix'] ) : '', isset( $v['exemplaires'] ) ? $v['exemplaires'] . ' ex.' : '' ) );
	return array(
		'genre' => 'action',
		'carte' => array(
			'espace'    => 'boutique',
			'etiquette' => __( 'nouveau livre', 'er-librairie' ),
			'titre'     => $v['titre'],
			'note'      => implode( ' ', $notes ),
			'oui'       => __( 'Créer le livre', 'er-librairie' ),
			'non'       => __( 'Annuler', 'er-librairie' ),
			'livre'     => array(
				'resume'      => implode( ' · ', $resume ),
				'champs'      => er_ia_champs_creation(),
				'valeurs'     => $valeurs,
				'sources'     => $sources,
				'doutes'      => $l['doutes'],
				'manquants'   => $l['manquants'],
				'rayons'      => er_ia_noms_termes( 'product_cat' ),
				'langues'     => er_ia_noms_termes( 'langue' ),
				'peutPublier' => current_user_can( 'publish_products' ),
			),
		),
	);
}

/**
 * Créer le livre, comme la fiche le ferait (fiche-admin.php), en brouillon.
 *
 * @param array $e Les paramètres.
 */
function er_ia_faire_creer_livre( $e ) {
	$l = er_ia_livre_a_creer( $e );
	if ( isset( $l['erreur'] ) ) {
		return array(
			'ok'    => false,
			'texte' => $l['erreur'],
		);
	}
	$v       = $l['valeurs'];
	$produit = new WC_Product_Simple();
	$produit->set_name( $v['titre'] );
	if ( isset( $v['prix'] ) ) {
		$produit->set_regular_price( $v['prix'] );
	}
	if ( isset( $v['exemplaires'] ) ) {
		$produit->set_manage_stock( true );
		$produit->set_stock_quantity( (int) $v['exemplaires'] );
	} else {
		$produit->set_manage_stock( false );
		$produit->set_stock_status( 'instock' );
	}
	foreach ( array( 'annee', 'pages', 'format' ) as $champ ) {
		if ( isset( $v[ $champ ] ) ) {
			$produit->update_meta_data( 'er_' . $champ, $v[ $champ ] );
		}
	}
	$note_isbn = '';
	if ( isset( $v['isbn'] ) ) {
		try {
			if ( method_exists( $produit, 'set_global_unique_id' ) ) {
				$produit->set_global_unique_id( $v['isbn'] );
			} else {
				$produit->update_meta_data( 'er_isbn', $v['isbn'] );
			}
		} catch ( Throwable $ex ) {
			$note_isbn = ' L’ISBN n’a pas été enregistré (' . $ex->getMessage() . ').';
		}
	}
	if ( isset( $v['presentation'] ) ) {
		$produit->set_description( wp_kses_post( wpautop( esc_html( $v['presentation'] ) ) ) );
	}
	$publier = ! empty( $e['_publier'] ) && current_user_can( 'publish_products' );
	$produit->set_status( $publier ? 'publish' : 'draft' );
	$id = $produit->save();
	if ( ! $id ) {
		return array(
			'ok'    => false,
			'texte' => 'Le livre n’a pas pu être créé.',
		);
	}
	if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
		pll_set_post_language( $id, pll_default_language() );
	}
	if ( isset( $v['auteurs'] ) && function_exists( 'er_personne_par_nom' ) ) {
		$auteurs = array();
		foreach ( er_fiche_noms( $v['auteurs'] ) as $nom ) {
			$t = er_personne_par_nom( $nom, true );
			if ( $t ) {
				$auteurs[] = (int) $t->term_id;
			}
		}
		wp_set_object_terms( $id, $auteurs, 'auteur' );
	}
	if ( isset( $v['traducteur'] ) && function_exists( 'er_poser_personnes' ) && taxonomy_exists( 'er_traduction' ) ) {
		er_poser_personnes( $id, 'er_traduction', er_fiche_noms( $v['traducteur'] ) );
	}
	foreach ( array( 'editeur' => 'er_editeur', 'collection' => 'er_collection' ) as $champ => $taxonomie ) {
		if ( isset( $v[ $champ ] ) && function_exists( 'er_fiche_poser_nom' ) ) {
			er_fiche_poser_nom( $id, $taxonomie, $v[ $champ ] );
		}
	}
	if ( isset( $l['termes']['langue'] ) ) {
		wp_set_object_terms( $id, array( $l['termes']['langue'] ), 'langue' );
	}
	if ( isset( $l['termes']['rayon'] ) ) {
		wp_set_object_terms( $id, array( $l['termes']['rayon'] ), 'product_cat' );
	}
	$note_couv = '';
	if ( isset( $v['couverture'] ) ) {
		$note_couv = er_ia_poser_couverture( $id, $v['couverture'], $v['titre'] );
	}
	clean_post_cache( $id );
	do_action( 'er_fiche_enregistree', $id );
	delete_transient( 'er_tableau_manques' );
	$adresse = function_exists( 'er_fiche_adresse' ) ? er_fiche_adresse( $id ) : (string) get_edit_post_link( $id, 'raw' );
	$stock   = isset( $v['exemplaires'] ) ? ', ' . $v['exemplaires'] . ' exemplaire(s)' : '';
	$etat    = $publier ? 'mis en vente' : 'en brouillon (non publié)';
	$saisis  = array_intersect( (array) ( $e['_saisis'] ?? array() ), array_keys( $v ) );
	$recap   = array();
	foreach ( $v as $champ => $valeur ) {
		if ( 'presentation' !== $champ ) {
			$recap[] = $champ . ' : ' . $valeur;
		}
	}
	return array(
		'ok'       => true,
		'texte'    => 'Livre créé ' . $etat . ' (id ' . $id . $stock . ') : ' . $adresse . '. Valeurs enregistrées : ' . implode( ' ; ', $recap ) . '.'
			. ( $saisis ? ' Corrigé par la personne : ' . implode( ', ', $saisis ) . '.' : '' )
			. ( $l['ecartes'] ? ' Écarté : ' . implode( ' ; ', $l['ecartes'] ) . '.' : '' ) . $note_isbn . $note_couv,
		'resultat' => array(
			'texte'      => ( $publier ? __( 'Livre créé et mis en vente.', 'er-librairie' ) : __( 'Livre créé en brouillon.', 'er-librairie' ) )
				. ( $note_isbn ? ' ' . __( 'L’ISBN n’a pas pu être enregistré.', 'er-librairie' ) : '' )
				. ( $note_couv ? ' ' . __( 'La couverture n’a pas pu être reprise.', 'er-librairie' ) : '' ),
			'lien'       => $adresse,
			'lien_texte' => __( 'Ouvrir la fiche →', 'er-librairie' ),
		),
		'dernier'  => $publier ? __( 'livre mis en vente', 'er-librairie' ) : __( 'livre créé en brouillon', 'er-librairie' ),
		'journal'  => 'Livre « ' . $v['titre'] . ' » créé ' . $etat . ' (id ' . $id . $stock . ')',
	);
}

/**
 * La couverture : l'image, reprise dans la médiathèque et mise à la une du livre. Rien ne se passe si l'image ne vient
 * pas (adresse privée, pas une image) : on le dit.
 *
 * @param int    $id      Le livre.
 * @param string $adresse L'adresse de l'image.
 * @param string $titre   Le titre, pour la légende.
 * @return string Une phrase pour l'assistant si cela n'a pas marché, sinon ''.
 */
function er_ia_poser_couverture( $id, $adresse, $titre ) {
	if ( ! function_exists( 'media_sideload_image' ) ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	$image = media_sideload_image( $adresse, $id, $titre, 'id' );
	if ( is_wp_error( $image ) ) {
		return ' La couverture n’a pas été reprise (' . $image->get_error_message() . ').';
	}
	set_post_thumbnail( $id, (int) $image );
	return '';
}

/**
 * Le stock à venir d'un livre : avant, après, et ce qu'on dit.
 *
 * @param array $e Les paramètres.
 * @return array
 */
function er_ia_stock_a_changer( $e ) {
	$produit = er_ia_livre( $e['id'] ?? 0 );
	if ( ! $produit || ! $produit->is_type( 'simple' ) ) {
		return array( 'erreur' => 'Pas de livre à cet identifiant.' );
	}
	$nombre = (int) ( $e['nombre'] ?? 0 );
	$fixer  = 'fixer' === ( $e['mode'] ?? 'ajouter' );
	if ( $fixer ? ( $nombre < 0 || $nombre > 9999 ) : ( $nombre < 1 || $nombre > 999 ) ) {
		return array( 'erreur' => 'Nombre d’exemplaires invalide.' );
	}
	$suivi = $produit->managing_stock();
	$avant = $suivi ? (int) $produit->get_stock_quantity() : null;
	$apres = $fixer || null === $avant ? $nombre : $avant + $nombre;
	return array(
		'produit' => $produit,
		'avant'   => $avant,
		'apres'   => $apres,
		'fixer'   => $fixer,
		'nombre'  => $nombre,
	);
}

/**
 * Proposer de changer le stock d'un livre.
 *
 * @param array $e Les paramètres.
 */
function er_ia_proposer_ajouter_exemplaires( $e ) {
	$s = er_ia_stock_a_changer( $e );
	if ( isset( $s['erreur'] ) ) {
		return $s;
	}
	$titre = er_ia_clair( $s['produit']->get_name() );
	$note  = null === $s['avant'] ? __( 'Le stock de ce livre n’était pas suivi : il le sera désormais.', 'er-librairie' ) : '';
	if ( 'publish' !== $s['produit']->get_status() ) {
		$note = trim( $note . ' ' . __( 'Le livre n’est pas en vente (brouillon) : le stock l’attendra.', 'er-librairie' ) );
	}
	return array(
		'genre' => 'action',
		'carte' => array(
			'espace'    => 'boutique',
			'etiquette' => __( 'Stock · à confirmer', 'er-librairie' ),
			'titre'     => $s['fixer']
				/* translators: %s : le titre du livre. */
				? sprintf( __( 'Fixer le stock de « %s »', 'er-librairie' ), $titre )
				/* translators: 1 : le nombre ; 2 : le titre du livre. */
				: sprintf( _n( 'Ajouter %1$s exemplaire de « %2$s »', 'Ajouter %1$s exemplaires de « %2$s »', $s['nombre'], 'er-librairie' ), number_format_i18n( $s['nombre'] ), $titre ),
			'lignes'    => array(
				array(
					'titre'  => '',
					'champ'  => __( 'Exemplaires', 'er-librairie' ),
					'avant'  => null === $s['avant'] ? __( 'non suivi', 'er-librairie' ) : (string) $s['avant'],
					'apres'  => (string) $s['apres'],
					'source' => '',
					'hote'   => '',
				),
			),
			'note'      => $note,
			'oui'       => __( 'Mettre à jour le stock', 'er-librairie' ),
			'non'       => __( 'Annuler', 'er-librairie' ),
		),
	);
}

/**
 * Changer le stock (relu au moment de le faire : une vente a pu passer entre-temps).
 *
 * @param array $e Les paramètres.
 */
function er_ia_faire_ajouter_exemplaires( $e ) {
	$s = er_ia_stock_a_changer( $e );
	if ( isset( $s['erreur'] ) ) {
		return array(
			'ok'    => false,
			'texte' => $s['erreur'],
		);
	}
	$produit = $s['produit'];
	if ( ! $s['fixer'] && null !== $s['avant'] && function_exists( 'wc_update_product_stock' ) ) {
		$apres = wc_update_product_stock( $produit, $s['nombre'], 'increase' );
	} else {
		$produit->set_manage_stock( true );
		$produit->set_stock_quantity( $s['apres'] );
		$produit->save();
		$apres = $s['apres'];
	}
	$titre = er_ia_clair( $produit->get_name() );
	/* translators: 1 : le titre ; 2 : le nombre d'exemplaires. */
	$texte = sprintf( __( '« %1$s » : %2$s en stock.', 'er-librairie' ), $titre, number_format_i18n( (int) $apres ) );
	return array(
		'ok'       => true,
		'texte'    => 'Stock de « ' . $titre . ' » : ' . ( null === $s['avant'] ? 'non suivi' : $s['avant'] ) . ' → ' . (int) $apres . '.',
		'resultat' => array(
			'texte'      => $texte,
			'lien'       => function_exists( 'er_fiche_adresse' ) ? er_fiche_adresse( $produit->get_id() ) : '',
			'lien_texte' => __( 'Ouvrir la fiche →', 'er-librairie' ),
		),
		'dernier'  => __( 'stock mis à jour', 'er-librairie' ),
		'journal'  => 'Stock de « ' . $titre . ' » (id ' . $produit->get_id() . ') : ' . ( null === $s['avant'] ? 'non suivi' : $s['avant'] ) . ' → ' . (int) $apres,
	);
}

/**
 * Faire une écriture confirmée, en revérifiant tout (droits, état) au moment de la faire.
 *
 * @param string $nom    L'outil.
 * @param array  $entree Ses paramètres.
 * @return array ok, texte, resultat, dernier, journal.
 */
function er_ia_faire( $nom, $entree ) {
	$outils = er_ia_outils();
	if ( ! isset( $outils[ $nom ] ) || 'ecriture' !== $outils[ $nom ]['genre'] || ! current_user_can( $outils[ $nom ]['droit'] ) || ! function_exists( 'er_ia_faire_' . $nom ) ) {
		return array(
			'ok'    => false,
			'texte' => 'Action impossible.',
		);
	}
	try {
		return call_user_func( 'er_ia_faire_' . $nom, $entree );
	} catch ( Throwable $e ) {
		return array(
			'ok'    => false,
			'texte' => 'L’action a échoué : ' . $e->getMessage(),
		);
	}
}
