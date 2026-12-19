<?php
/**
 * L'assistant du back-office : ses outils. Les lectures se font tout de suite, avec les droits de la personne
 * connectée ; les écritures se proposent (une carte, avec ce qui va changer) et ne se font qu'après son « oui ».
 * L'assistant ne publie rien, ne supprime rien, ne change aucun prix et n'écrit à personne : il n'en a pas l'outil.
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
