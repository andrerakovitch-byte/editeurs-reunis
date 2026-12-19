<?php
/**
 * Le tableau de bord de chaque espace : la piste A, « liste et détail » (19 déc. 2026 ; Figma, page « Accueils des
 * espaces — pistes A à E, sans bandeau »). C'est la première entrée du menu de l'espace, celle où mène le rail (André :
 * « le tableau de bord devient qu'une entrée parmi d'autres du menu, celle sur laquelle on tombe en premier »).
 *
 * Pas de titre : la barre dit où l'on est, et la recherche y reste. En haut, une seule ligne : les onglets (Tout, puis
 * les rubriques de l'espace, chacune avec ce qui y attend) et, à droite, les boutons ; « Ajouter » toujours au même
 * endroit, tout à droite (« important »). Dessous, ce qui attend, en liste ; à côté, le détail de ce qu'on a choisi et
 * ses gestes. « Suivant » passe au suivant (J et K au clavier). Tout vient des vraies données : les commandes à
 * préparer, les rétractations, les livres épuisés, les fiches incomplètes, les brouillons, les commentaires, les mises
 * à jour… ; chacun ne voit que ce qu'il a le droit de faire.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/* Les rubriques et les mots --------------------------------------------------------------------------------------- */

/**
 * Les rubriques d'un espace, dans l'ordre des onglets.
 *
 * @param string $cle L'espace.
 * @return string[] Clé de la rubrique → son nom.
 */
function er_espace_sections( $cle ) {
	$sections = array(
		'boutique'   => array(
			'commandes' => __( 'Commandes', 'er-librairie' ),
			'livres'    => __( 'Livres', 'er-librairie' ),
			'paiements' => __( 'Paiements', 'er-librairie' ),
		),
		'editions'   => array(
			'notices' => __( 'Notices', 'er-librairie' ),
			'fiches'  => __( 'Fiches', 'er-librairie' ),
		),
		'journal'    => array(
			'brouillons' => __( 'Brouillons', 'er-librairie' ),
			'programmes' => __( 'Programmés', 'er-librairie' ),
			'articles'   => __( 'Articles', 'er-librairie' ),
		),
		'evenements' => array(
			'rencontres'  => __( 'Rencontres', 'er-librairie' ),
			'expositions' => __( 'Expositions', 'er-librairie' ),
		),
		'videos'     => array(
			'videos' => __( 'Vidéos', 'er-librairie' ),
		),
		'site'       => array(
			'commentaires' => __( 'Commentaires', 'er-librairie' ),
			'pages'        => __( 'Pages', 'er-librairie' ),
			'medias'       => __( 'Médias', 'er-librairie' ),
			'recherches'   => __( 'Recherches', 'er-librairie' ),
		),
		'reglages'   => array(
			'mises'   => __( 'Mises à jour', 'er-librairie' ),
			'vitesse' => __( 'La vitesse', 'er-librairie' ),
		),
	);
	return $sections[ $cle ] ?? array();
}

/**
 * Depuis quand une chose attend, en jours de calendrier : « aujourd’hui », « depuis hier », « depuis 26 jours ».
 *
 * @param int          $moment     L'horodatage.
 * @param int          $maintenant Le moment présent.
 * @param DateTimeZone $fuseau     Le fuseau du site.
 * @return string
 */
function er_espace_depuis( $moment, $maintenant, $fuseau ) {
	$jour  = ( new DateTimeImmutable( '@' . $maintenant ) )->setTimezone( $fuseau )->setTime( 0, 0 );
	$quand = ( new DateTimeImmutable( '@' . $moment ) )->setTimezone( $fuseau )->setTime( 0, 0 );
	$jours = (int) $quand->diff( $jour )->format( '%r%a' );
	if ( $jours <= 0 ) {
		return __( 'aujourd’hui', 'er-librairie' );
	}
	if ( 1 === $jours ) {
		return __( 'depuis hier', 'er-librairie' );
	}
	/* translators: %d: le nombre de jours */
	return sprintf( __( 'depuis %d jours', 'er-librairie' ), $jours );
}

/**
 * Une date en entier : « 23 février 2027 », « 1er mars 2027 ».
 *
 * @param int $moment L'horodatage.
 * @return string
 */
function er_espace_date( $moment ) {
	$jour = wp_date( 'j', $moment );
	return $jour . ( '1' === $jour ? 'er' : '' ) . ' ' . wp_date( 'F Y', $moment );
}

/**
 * Une chose qui attend, complétée de ce qui lui manque.
 *
 * - id, section, picto (ou « ia »), titre, meta : la ligne de la liste ; quand, vif (en couleur) : à droite ;
 * - sur, details ([ nom, valeur en HTML échappé ]), corps (HTML échappé) : le détail ;
 * - gestes : [ 'lien', mot, adresse, genre ] (genre : plein, ia ou rien), [ 'demander', mot, question ] (BerdIAev),
 *   [ 'html', HTML échappé ] (un formulaire).
 *
 * @param array $t La chose.
 * @return array
 */
function er_espace_tache( $t ) {
	return array_merge(
		array(
			'id'      => '',
			'section' => '',
			'picto'   => 'point',
			'titre'   => '',
			'meta'    => '',
			'quand'   => '',
			'vif'     => false,
			'sur'     => '',
			'details' => array(),
			'corps'   => '',
			'gestes'  => array(),
		),
		$t
	);
}

/**
 * Les onglets : Tout, puis chaque rubrique, avec ce qui y attend.
 *
 * @param array[]  $taches   Les choses qui attendent.
 * @param string[] $sections er_espace_sections().
 * @return array[] [ cle, libelle, n ].
 */
function er_espace_onglets( $taches, $sections ) {
	$comptes  = array_count_values( array_column( $taches, 'section' ) );
	$onglets  = array(
		array(
			'cle'     => 'tout',
			'libelle' => __( 'Tout', 'er-librairie' ),
			'n'       => count( $taches ),
		),
	);
	foreach ( $sections as $cle => $libelle ) {
		$onglets[] = array(
			'cle'     => $cle,
			'libelle' => $libelle,
			'n'       => (int) ( $comptes[ $cle ] ?? 0 ),
		);
	}
	return $onglets;
}

/**
 * Une liste de titres, en lignes (le détail d'une chose qui en regroupe plusieurs) : chacun mène à sa fiche.
 *
 * @param WP_Post[] $posts  Les contenus.
 * @param int       $reste  Combien d'autres, pas montrés.
 * @return string Du HTML échappé.
 */
function er_espace_titres( $posts, $reste = 0 ) {
	$h = '<ul class="er-espace__titres">';
	foreach ( $posts as $p ) {
		$titre = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
		$h    .= '<li><a href="' . esc_url( (string) get_edit_post_link( $p->ID ) ) . '"' . ( preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '' ) . '>'
			. esc_html( '' !== $titre ? $titre : __( '(sans titre)', 'er-librairie' ) ) . '</a></li>';
	}
	if ( $reste > 0 ) {
		/* translators: %d: combien d'autres */
		$h .= '<li class="er-espace__reste">' . esc_html( sprintf( _n( 'et %d autre', 'et %d autres', $reste, 'er-librairie' ), $reste ) ) . '</li>';
	}
	return $h . '</ul>';
}

/**
 * BerdIAev est-il là pour la personne connectée ?
 *
 * @return bool
 */
function er_espace_ia() {
	return function_exists( 'er_ia_peut' ) && er_ia_peut();
}

/**
 * Les contenus d'un type dans un état, du plus ancien au plus récent (toutes langues).
 *
 * @param string|string[] $type   Le type.
 * @param string[]        $etats  Les états (draft, pending, future…).
 * @param int             $n      Combien au plus.
 * @param string          $ordre  ASC ou DESC.
 * @return WP_Post[]
 */
function er_espace_contenus( $type, $etats, $n, $ordre = 'DESC' ) {
	$types = array_values( array_filter( (array) $type, 'post_type_exists' ) );
	if ( ! $types ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'   => $types,
			'post_status' => $etats,
			'numberposts' => $n,
			'orderby'     => 'date',
			'order'       => $ordre,
			'lang'        => '',
		)
	);
}

/**
 * Un brouillon (ou un contenu programmé) comme chose à traiter : ouvrir, voir, et ce que BerdIAev peut proposer.
 *
 * @param WP_Post $p       Le contenu.
 * @param string  $section La rubrique.
 * @param string  $picto   Le picto.
 * @return array
 */
function er_espace_brouillon( $p, $section, $picto ) {
	$titre   = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
	$titre   = '' !== $titre ? $titre : __( '(sans titre)', 'er-librairie' );
	$auteur  = er_tdb_prenom( (int) $p->post_author );
	$futur   = 'future' === $p->post_status;
	$details = array();
	if ( 'post' === $p->post_type ) {
		$cats      = wp_get_post_categories( $p->ID, array( 'fields' => 'names' ) );
		$details[] = array( __( 'Catégorie', 'er-librairie' ), esc_html( $cats ? implode( ', ', $cats ) : __( 'aucune', 'er-librairie' ) ) );
	}
	$details[] = array( __( 'Image', 'er-librairie' ), esc_html( has_post_thumbnail( $p ) ? __( 'oui', 'er-librairie' ) : __( 'aucune', 'er-librairie' ) ) );
	if ( function_exists( 'pll_get_post_translations' ) ) {
		$traductions = pll_get_post_translations( $p->ID );
		$details[]   = array( __( 'En russe', 'er-librairie' ), esc_html( isset( $traductions['ru'] ) ? __( 'traduit', 'er-librairie' ) : __( 'à traduire', 'er-librairie' ) ) );
	}
	$gestes = array( array( 'lien', $futur ? __( 'Ouvrir', 'er-librairie' ) : __( 'Relire et publier', 'er-librairie' ), (string) get_edit_post_link( $p->ID, 'raw' ), 'plein' ) );
	$apercu = get_preview_post_link( $p );
	if ( $apercu ) {
		$gestes[] = array( 'lien', __( 'Aperçu', 'er-librairie' ), $apercu, '' );
	}
	if ( er_espace_ia() && ! $futur ) {
		/* translators: %s: le titre */
		$gestes[] = array( 'demander', __( 'Un chapô avec BerdIAev', 'er-librairie' ), sprintf( __( 'Propose un chapô pour « %s ».', 'er-librairie' ), $titre ) );
	}
	return er_espace_tache(
		array(
			'id'      => $section . '-' . $p->ID,
			'section' => $section,
			'picto'   => $picto,
			/* translators: %s: le titre */
			'titre'   => $futur ? $titre : sprintf( __( 'À relire : %s', 'er-librairie' ), $titre ),
			'meta'    => $futur
				/* translators: %s: la date */
				? sprintf( __( 'programmé pour le %s', 'er-librairie' ), er_espace_date( (int) get_post_time( 'U', true, $p ) ) )
				: trim( $auteur . ' · ' . er_espace_depuis( (int) get_post_modified_time( 'U', true, $p ), time(), wp_timezone() ), ' ·' ),
			'sur'     => $futur ? __( 'Programmé', 'er-librairie' ) : ( 'pending' === $p->post_status ? __( 'En attente de relecture', 'er-librairie' ) : __( 'Brouillon', 'er-librairie' ) ),
			'details' => $details,
			'gestes'  => $gestes,
		)
	);
}

/**
 * Une chose qui en regroupe plusieurs (« 12 livres épuisés ») : la liste des premiers, et où les voir tous.
 *
 * @param array $t La chose (id, section, picto, titre, meta, posts, reste, gestes).
 * @return array
 */
function er_espace_groupe( $t ) {
	$t['corps'] = er_espace_titres( $t['posts'] ?? array(), (int) ( $t['reste'] ?? 0 ) );
	unset( $t['posts'], $t['reste'] );
	return er_espace_tache( $t );
}

/* Ce qui attend, espace par espace -------------------------------------------------------------------------------- */

/**
 * La boutique : les commandes à préparer, les rétractations, les paiements en attente ; les livres épuisés et les fiches
 * à compléter.
 *
 * @return array[]
 */
function er_espace_taches_boutique() {
	$taches     = array();
	$fuseau     = wp_timezone();
	$maintenant = time();
	$retour     = admin_url( 'admin.php?page=er-espace-boutique' );
	if ( current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_get_orders' ) ) {
		foreach ( er_tdb_a_preparer() as $commande ) {
			$mode   = er_tableau_mode( $commande );
			$client = trim( $commande->get_formatted_billing_full_name() );
			$cree   = $commande->get_date_created() ? $commande->get_date_created()->getTimestamp() : $maintenant;
			$jours  = (int) floor( ( $maintenant - $cree ) / DAY_IN_SECONDS );
			$envoi  = 'retrait' === $mode ? __( 'Retrait à la librairie', 'er-librairie' ) : ( 'billet' === $mode ? __( 'Billet, rien à envoyer', 'er-librairie' ) : ( $commande->get_shipping_method() ? $commande->get_shipping_method() : __( 'Envoi', 'er-librairie' ) ) );
			$adresse = 'envoi' === $mode ? $commande->get_formatted_shipping_address() : '';
			$details = array(
				array( __( 'Livraison', 'er-librairie' ), esc_html( $envoi ) . ( $adresse ? '<br>' . wp_kses( $adresse, array( 'br' => array() ) ) : '' ) ),
				array( __( 'Paiement', 'er-librairie' ), esc_html( trim( ( $commande->get_payment_method_title() ? $commande->get_payment_method_title() . ' · ' : '' ) . ( $commande->get_date_paid() ? er_espace_date( $commande->get_date_paid()->getTimestamp() ) : '' ), ' ·' ) ) ),
			);
			if ( $commande->get_billing_email() ) {
				$details[] = array( __( 'Courriel', 'er-librairie' ), esc_html( $commande->get_billing_email() ) );
			}
			if ( $commande->get_customer_note() ) {
				$details[] = array( __( 'Note du client', 'er-librairie' ), '« <i>' . esc_html( $commande->get_customer_note() ) . '</i> »' );
			}
			$lignes = '';
			foreach ( $commande->get_items() as $ligne ) {
				$lignes .= er_tableau_ligne( $ligne, $commande );
			}
			$bouton = 'retrait' === $mode ? __( 'Marquer comme retirée', 'er-librairie' ) : ( 'billet' === $mode ? __( 'Terminer', 'er-librairie' ) : __( 'Marquer comme expédiée', 'er-librairie' ) );
			$form   = '<form class="er-espace__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
				. '<input type="hidden" name="action" value="er_tableau_terminer"><input type="hidden" name="commande" value="' . (int) $commande->get_id() . '">'
				. '<input type="hidden" name="retour" value="' . esc_url( $retour ) . '">'
				. wp_nonce_field( 'er_tableau_terminer_' . $commande->get_id(), '_wpnonce', true, false )
				. '<button type="submit" class="er-espace__bouton est-plein">' . esc_html( $bouton ) . '</button></form>';
			$gestes = array(
				array( 'html', $form ),
				array( 'lien', __( 'Ouvrir la commande', 'er-librairie' ), $commande->get_edit_order_url(), '' ),
			);
			if ( $commande->get_billing_email() ) {
				/* translators: %s: le numéro de la commande */
				$gestes[] = array( 'lien', __( 'Écrire au client', 'er-librairie' ), 'mailto:' . $commande->get_billing_email() . '?subject=' . rawurlencode( sprintf( __( 'Votre commande n° %s', 'er-librairie' ), $commande->get_order_number() ) ), '' );
			}
			if ( er_espace_ia() ) {
				/* translators: 1: le numéro de la commande, 2: le client */
				$gestes[] = array( 'demander', __( 'Rédiger avec BerdIAev', 'er-librairie' ), sprintf( __( 'Rédige un mot à joindre au colis de la commande n° %1$s, pour %2$s.', 'er-librairie' ), $commande->get_order_number(), '' !== $client ? $client : __( 'le client', 'er-librairie' ) ) );
			}
			$taches[] = er_espace_tache(
				array(
					'id'      => 'commande-' . $commande->get_id(),
					'section' => 'commandes',
					'picto'   => 'commandes',
					/* translators: %s: le numéro de la commande */
					'titre'   => sprintf( __( 'Commande n° %s à préparer', 'er-librairie' ), $commande->get_order_number() ),
					'meta'    => trim( ( '' !== $client ? $client . ' · ' : '' ) . html_entity_decode( wp_strip_all_tags( $commande->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' ) ),
					'quand'   => er_espace_depuis( $cree, $maintenant, $fuseau ),
					'vif'     => $jours >= 2,
					'sur'     => __( 'Commande · payée, à préparer', 'er-librairie' ),
					'details' => $details,
					'corps'   => '<div class="er-espace__lignes">' . $lignes . '</div>',
					'gestes'  => $gestes,
				)
			);
		}
		// Les rétractations déclarées ces quinze derniers jours (le délai pour rembourser : quatorze jours).
		if ( post_type_exists( 'er_retractation' ) ) {
			$declarations = get_posts(
				array(
					'post_type'   => 'er_retractation',
					'post_status' => 'publish',
					'numberposts' => 10,
					'date_query'  => array( array( 'after' => '15 days ago' ) ),
				)
			);
			foreach ( $declarations as $d ) {
				$commande = (int) get_post_meta( $d->ID, 'er_commande', true );
				$courriel = (string) get_post_meta( $d->ID, 'er_courriel', true );
				$gestes   = array( array( 'lien', __( 'Lire la déclaration', 'er-librairie' ), (string) get_edit_post_link( $d->ID, 'raw' ), 'plein' ) );
				$objet    = $commande && function_exists( 'wc_get_order' ) ? wc_get_order( $commande ) : null;
				if ( $objet ) {
					$gestes[] = array( 'lien', __( 'Ouvrir la commande', 'er-librairie' ), $objet->get_edit_order_url(), '' );
				}
				if ( '' !== $courriel ) {
					$gestes[] = array( 'lien', __( 'Écrire', 'er-librairie' ), 'mailto:' . $courriel, '' );
				}
				$taches[] = er_espace_tache(
					array(
						'id'      => 'retractation-' . $d->ID,
						'section' => 'commandes',
						'picto'   => 'commandes',
						/* translators: %s: la commande et le nom */
						'titre'   => sprintf( __( 'Rétractation : %s', 'er-librairie' ), html_entity_decode( get_the_title( $d ), ENT_QUOTES, 'UTF-8' ) ),
						/* translators: %s: depuis quand */
						'meta'    => sprintf( __( 'déclarée %s', 'er-librairie' ), er_espace_depuis( (int) get_post_time( 'U', true, $d ), $maintenant, $fuseau ) ),
						'sur'     => __( 'Rétractation · à rembourser sous quatorze jours', 'er-librairie' ),
						'details' => '' !== $courriel ? array( array( __( 'Courriel', 'er-librairie' ), esc_html( $courriel ) ) ) : array(),
						'corps'   => '<div class="er-espace__texte">' . wpautop( esc_html( $d->post_content ) ) . '</div>',
						'gestes'  => $gestes,
					)
				);
			}
		}
		// Les commandes qui attendent leur paiement (un virement annoncé, un paiement interrompu).
		$attente = wc_get_orders(
			array(
				'status'  => array( 'on-hold', 'pending' ),
				'limit'   => 20,
				'orderby' => 'date',
				'order'   => 'ASC',
				'type'    => 'shop_order',
			)
		);
		if ( $attente ) {
			$lignes = '<ul class="er-espace__titres">';
			foreach ( $attente as $c ) {
				$nom     = trim( $c->get_formatted_billing_full_name() );
				$lignes .= '<li><a href="' . esc_url( $c->get_edit_order_url() ) . '">'
					/* translators: %s: le numéro de la commande */
					. esc_html( sprintf( __( 'n° %s', 'er-librairie' ), $c->get_order_number() ) . ( '' !== $nom ? ' · ' . $nom : '' ) ) . '</a>'
					. '<span>' . wp_kses_post( $c->get_formatted_order_total() ) . '</span></li>';
			}
			$lignes  .= '</ul>';
			$taches[] = er_espace_tache(
				array(
					'id'      => 'attente',
					'section' => 'paiements',
					'picto'   => 'paiements',
					/* translators: %d: le nombre de commandes */
					'titre'   => sprintf( _n( '%d commande attend son paiement', '%d commandes attendent leur paiement', count( $attente ), 'er-librairie' ), count( $attente ) ),
					'meta'    => __( 'un virement annoncé, un paiement interrompu', 'er-librairie' ),
					'sur'     => __( 'Paiements', 'er-librairie' ),
					'corps'   => $lignes,
					'gestes'  => array( array( 'lien', __( 'Voir les commandes en attente', 'er-librairie' ), admin_url( 'admin.php?page=wc-orders&status=wc-on-hold' ), 'plein' ) ),
				)
			);
		}
	}
	if ( current_user_can( 'edit_products' ) ) {
		$epuises = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 8,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'lang'           => '',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_stock_status', 'value' => 'outofstock' ),
					array( 'key' => 'er_evenement', 'compare' => 'NOT EXISTS' ),
				),
			)
		);
		if ( $epuises->found_posts ) {
			$n      = (int) $epuises->found_posts;
			$gestes = array( array( 'lien', __( 'Voir les livres épuisés', 'er-librairie' ), admin_url( 'edit.php?post_type=product&stock_status=outofstock' ), 'plein' ) );
			if ( er_espace_ia() ) {
				$gestes[] = array( 'demander', __( 'Préparer la commande au distributeur', 'er-librairie' ), __( 'Prépare la commande au distributeur pour les livres épuisés de la boutique.', 'er-librairie' ) );
			}
			$taches[] = er_espace_groupe(
				array(
					'id'      => 'epuises',
					'section' => 'livres',
					'picto'   => 'livres',
					/* translators: %d: le nombre de livres */
					'titre'   => sprintf( _n( '%d livre épuisé', '%d livres épuisés', $n, 'er-librairie' ), $n ),
					'meta'    => __( 'à recommander, ou à retirer de la vente', 'er-librairie' ),
					'sur'     => __( 'Livres · en rupture', 'er-librairie' ),
					'posts'   => $epuises->posts,
					'reste'   => $n - count( $epuises->posts ),
					'gestes'  => $gestes,
				)
			);
		}
		$manques = er_tableau_manques();
		$fiches  = array(
			'annee'      => array( _n( '%d fiche sans année', '%d fiches sans année', $manques['annee'], 'er-librairie' ), 'edit.php?post_type=product&er_manque=annee', __( 'Complète l’année de parution des fiches de livres qui n’en ont pas, avec tes sources.', 'er-librairie' ) ),
			'isbn'       => array( _n( '%d fiche sans ISBN', '%d fiches sans ISBN', $manques['isbn'], 'er-librairie' ), 'edit.php?post_type=product&er_manque=isbn', '' ),
			'editeur'    => array( _n( '%d fiche sans éditeur', '%d fiches sans éditeur', $manques['editeur'], 'er-librairie' ), 'edit.php?post_type=product&er_manque=editeur', '' ),
			'couverture' => array( _n( '%d couverture trop petite ou absente', '%d couvertures trop petites ou absentes', $manques['couverture'], 'er-librairie' ), 'edit.php?post_type=product&page=er-couvertures', '' ),
		);
		foreach ( $fiches as $manque => list( $libelle, $adresse, $question ) ) {
			$n = (int) $manques[ $manque ];
			if ( ! $n ) {
				continue;
			}
			$gestes = array( array( 'lien', __( 'Voir les fiches', 'er-librairie' ), admin_url( $adresse ), 'plein' ) );
			if ( '' !== $question && er_espace_ia() ) {
				$gestes[] = array( 'demander', __( 'Compléter avec BerdIAev', 'er-librairie' ), $question );
			}
			$taches[] = er_espace_tache(
				array(
					'id'      => 'manque-' . $manque,
					'section' => 'livres',
					'picto'   => '' !== $question && er_espace_ia() ? 'ia' : 'livres',
					'titre'   => sprintf( $libelle, $n ),
					'meta'    => __( 'des fiches à compléter', 'er-librairie' ),
					'sur'     => __( 'Livres · fiches incomplètes', 'er-librairie' ),
					'gestes'  => $gestes,
				)
			);
		}
	}
	return $taches;
}

/**
 * Les éditions : les livres d'YMCA-Press dont la notice est courte, ou qui n'ont pas d'année ; les brouillons du
 * catalogue.
 *
 * @return array[]
 */
function er_espace_taches_editions() {
	if ( ! current_user_can( 'edit_products' ) || ! taxonomy_exists( 'er_editeur' ) ) {
		return array();
	}
	$terme = get_term_by( 'name', 'YMCA-Press', 'er_editeur' );
	if ( ! $terme || is_wp_error( $terme ) ) {
		return array();
	}
	$taches  = array();
	$requete = array(
		'post_type'   => 'product',
		'numberposts' => 500,
		'lang'        => '',
		'tax_query'   => array( array( 'taxonomy' => 'er_editeur', 'terms' => (int) $terme->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	foreach ( get_posts( $requete + array( 'post_status' => array( 'draft', 'pending' ) ) ) as $p ) {
		$taches[] = er_espace_brouillon( $p, 'fiches', 'editions' );
	}
	$livres  = get_posts( $requete + array( 'post_status' => 'publish' ) );
	$courtes = array_values( array_filter( $livres, fn( $p ) => mb_strlen( trim( wp_strip_all_tags( (string) $p->post_content ) ) ) < 400 ) );
	$annees  = array_values( array_filter( $livres, fn( $p ) => '' === trim( (string) get_post_meta( $p->ID, 'er_annee', true ) ) ) );
	$catalogue = er_nav_catalogue();
	if ( $courtes ) {
		$gestes = array( array( 'lien', __( 'Ouvrir le catalogue', 'er-librairie' ), $catalogue, 'plein' ) );
		if ( er_espace_ia() ) {
			$gestes[] = array( 'demander', __( 'Rédiger avec BerdIAev', 'er-librairie' ), __( 'Propose une notice plus complète, avec ses sources, pour un livre d’YMCA-Press dont la notice est courte.', 'er-librairie' ) );
		}
		$taches[] = er_espace_groupe(
			array(
				'id'      => 'notices-courtes',
				'section' => 'notices',
				'picto'   => 'editions',
				/* translators: %d: le nombre de notices */
				'titre'   => sprintf( _n( '%d notice à étoffer', '%d notices à étoffer', count( $courtes ), 'er-librairie' ), count( $courtes ) ),
				'meta'    => __( 'moins de quelques lignes', 'er-librairie' ),
				'sur'     => __( 'Notices · YMCA-Press', 'er-librairie' ),
				'posts'   => array_slice( $courtes, 0, 8 ),
				'reste'   => count( $courtes ) - min( 8, count( $courtes ) ),
				'gestes'  => $gestes,
			)
		);
	}
	if ( $annees ) {
		$taches[] = er_espace_groupe(
			array(
				'id'      => 'annees',
				'section' => 'fiches',
				'picto'   => 'editions',
				/* translators: %d: le nombre de livres */
				'titre'   => sprintf( _n( '%d livre sans année', '%d livres sans année', count( $annees ), 'er-librairie' ), count( $annees ) ),
				'meta'    => __( 'l’année de parution chez YMCA-Press', 'er-librairie' ),
				'sur'     => __( 'Fiches · YMCA-Press', 'er-librairie' ),
				'posts'   => array_slice( $annees, 0, 8 ),
				'reste'   => count( $annees ) - min( 8, count( $annees ) ),
				'gestes'  => array( array( 'lien', __( 'Ouvrir le catalogue', 'er-librairie' ), $catalogue, 'plein' ) ),
			)
		);
	}
	return $taches;
}

/**
 * Les contenus publiés d'un type qui n'ont pas encore leur version russe (Polylang), parmi les derniers.
 *
 * @param string $type Le type.
 * @param int    $n    Combien en regarder.
 * @return WP_Post[]
 */
function er_espace_sans_russe( $type, $n = 60 ) {
	if ( ! function_exists( 'pll_get_post_translations' ) || ! function_exists( 'pll_languages_list' ) || ! in_array( 'ru', (array) pll_languages_list(), true ) ) {
		return array();
	}
	$defaut = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : 'fr';
	$posts  = get_posts(
		array(
			'post_type'   => $type,
			'post_status' => 'publish',
			'numberposts' => $n,
			'lang'        => $defaut,
		)
	);
	return array_values( array_filter( $posts, fn( $p ) => ! isset( pll_get_post_translations( $p->ID )['ru'] ) ) );
}

/**
 * Le journal : les brouillons à relire, les articles programmés, les articles sans image ou sans version russe.
 *
 * @return array[]
 */
function er_espace_taches_journal() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return array();
	}
	$taches = array();
	foreach ( er_espace_contenus( 'post', array( 'draft', 'pending' ), 15 ) as $p ) {
		$taches[] = er_espace_brouillon( $p, 'brouillons', 'journal' );
	}
	foreach ( er_espace_contenus( 'post', array( 'future' ), 10, 'ASC' ) as $p ) {
		$taches[] = er_espace_brouillon( $p, 'programmes', 'journal' );
	}
	$sans_image = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'numberposts' => 50,
			'lang'        => '',
			'meta_query'  => array( array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( $sans_image ) {
		$taches[] = er_espace_groupe(
			array(
				'id'      => 'sans-image',
				'section' => 'articles',
				'picto'   => 'journal',
				/* translators: %d: le nombre d'articles */
				'titre'   => sprintf( _n( '%d article sans image', '%d articles sans image', count( $sans_image ), 'er-librairie' ), count( $sans_image ) ),
				'meta'    => __( 'à l’accueil et dans les partages', 'er-librairie' ),
				'sur'     => __( 'Articles · parmi les cinquante derniers', 'er-librairie' ),
				'posts'   => array_slice( $sans_image, 0, 8 ),
				'reste'   => count( $sans_image ) - min( 8, count( $sans_image ) ),
				'gestes'  => array( array( 'lien', __( 'Tous les articles', 'er-librairie' ), admin_url( 'edit.php' ), 'plein' ) ),
			)
		);
	}
	$sans_russe = er_espace_sans_russe( 'post' );
	if ( $sans_russe ) {
		$gestes = array( array( 'lien', __( 'Tous les articles', 'er-librairie' ), admin_url( 'edit.php' ), 'plein' ) );
		if ( er_espace_ia() ) {
			$gestes[] = array( 'demander', __( 'Traduire avec BerdIAev', 'er-librairie' ), __( 'Traduis en russe le dernier article du journal qui n’a pas encore sa version russe.', 'er-librairie' ) );
		}
		$taches[] = er_espace_groupe(
			array(
				'id'      => 'sans-russe',
				'section' => 'articles',
				'picto'   => er_espace_ia() ? 'ia' : 'journal',
				/* translators: %d: le nombre d'articles */
				'titre'   => sprintf( _n( '%d article sans version russe', '%d articles sans version russe', count( $sans_russe ), 'er-librairie' ), count( $sans_russe ) ),
				'meta'    => __( 'parmi les derniers parus', 'er-librairie' ),
				'sur'     => __( 'Articles · langues', 'er-librairie' ),
				'posts'   => array_slice( $sans_russe, 0, 8 ),
				'reste'   => count( $sans_russe ) - min( 8, count( $sans_russe ) ),
				'gestes'  => $gestes,
			)
		);
	}
	return $taches;
}

/**
 * Les événements : les rencontres annulées à venir, les brouillons, et rien d'annoncé quand c'est le cas ; les
 * expositions en brouillon.
 *
 * @return array[]
 */
function er_espace_taches_evenements() {
	if ( ! current_user_can( 'edit_posts' ) || ! post_type_exists( 'er_evenement' ) ) {
		return array();
	}
	$taches   = array();
	$avenir   = get_posts(
		array(
			'post_type'   => 'er_evenement',
			'post_status' => array( 'publish', 'future' ),
			'numberposts' => 20,
			'lang'        => '',
			'meta_key'    => 'er_debut', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
			'meta_query'  => array( array( 'key' => 'er_debut', 'value' => wp_date( 'Y-m-d' ), 'compare' => '>=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$annoncees = 0;
	foreach ( $avenir as $r ) {
		if ( 'annule' !== get_post_meta( $r->ID, 'er_etat', true ) ) {
			++$annoncees;
			continue;
		}
		$titre  = html_entity_decode( get_the_title( $r ), ENT_QUOTES, 'UTF-8' );
		$debut  = strtotime( (string) get_post_meta( $r->ID, 'er_debut', true ) );
		$places = (int) get_post_meta( $r->ID, 'er_places', true );
		$gestes = array( array( 'lien', __( 'Ouvrir la rencontre', 'er-librairie' ), (string) get_edit_post_link( $r->ID, 'raw' ), 'plein' ) );
		if ( er_espace_ia() ) {
			/* translators: %s: le titre de la rencontre */
			$gestes[] = array( 'demander', __( 'Le message aux inscrits avec BerdIAev', 'er-librairie' ), sprintf( __( 'Rédige le message qui prévient les inscrits de l’annulation de « %s ».', 'er-librairie' ), $titre ) );
		}
		$taches[] = er_espace_tache(
			array(
				'id'      => 'annulee-' . $r->ID,
				'section' => 'rencontres',
				'picto'   => 'evenements',
				/* translators: %s: le titre de la rencontre */
				'titre'   => sprintf( __( 'Annulée : %s', 'er-librairie' ), $titre ),
				'meta'    => $debut ? er_espace_date( $debut ) : '',
				'sur'     => __( 'Rencontre annulée · prévenir les inscrits', 'er-librairie' ),
				'details' => $places ? array( array( __( 'Places', 'er-librairie' ), esc_html( (string) $places ) ) ) : array(),
				'gestes'  => $gestes,
			)
		);
	}
	foreach ( er_espace_contenus( 'er_evenement', array( 'draft', 'pending' ), 10 ) as $p ) {
		$taches[] = er_espace_brouillon( $p, 'rencontres', 'evenements' );
	}
	if ( ! $annoncees ) {
		$taches[] = er_espace_tache(
			array(
				'id'      => 'rien-annonce',
				'section' => 'rencontres',
				'picto'   => 'evenements',
				'titre'   => __( 'Annoncer la prochaine rencontre', 'er-librairie' ),
				'meta'    => __( 'rien d’annoncé pour l’instant', 'er-librairie' ),
				'sur'     => __( 'Rencontres', 'er-librairie' ),
				'gestes'  => array( array( 'lien', __( 'Annoncer une rencontre', 'er-librairie' ), admin_url( 'edit.php?post_type=er_evenement&page=er-annoncer' ), 'plein' ) ),
			)
		);
	}
	foreach ( er_espace_contenus( 'er_exposition', array( 'draft', 'pending' ), 10 ) as $p ) {
		$taches[] = er_espace_brouillon( $p, 'expositions', 'expositions' );
	}
	return $taches;
}

/**
 * Les vidéos : les brouillons, et celles qui n'ont pas d'image.
 *
 * @return array[]
 */
function er_espace_taches_videos() {
	if ( ! current_user_can( 'edit_posts' ) || ! post_type_exists( 'er_media' ) ) {
		return array();
	}
	$taches = array();
	foreach ( er_espace_contenus( 'er_media', array( 'draft', 'pending', 'future' ), 15 ) as $p ) {
		$taches[] = er_espace_brouillon( $p, 'videos', 'videos' );
	}
	$sans_image = get_posts(
		array(
			'post_type'   => 'er_media',
			'post_status' => 'publish',
			'numberposts' => 50,
			'lang'        => '',
			'meta_query'  => array( array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( $sans_image ) {
		$taches[] = er_espace_groupe(
			array(
				'id'      => 'videos-sans-image',
				'section' => 'videos',
				'picto'   => 'videos',
				/* translators: %d: le nombre de vidéos */
				'titre'   => sprintf( _n( '%d vidéo sans image', '%d vidéos sans image', count( $sans_image ), 'er-librairie' ), count( $sans_image ) ),
				'meta'    => __( 'la vignette dans les listes et les partages', 'er-librairie' ),
				'sur'     => __( 'Vidéos', 'er-librairie' ),
				'posts'   => array_slice( $sans_image, 0, 8 ),
				'reste'   => count( $sans_image ) - min( 8, count( $sans_image ) ),
				'gestes'  => array( array( 'lien', __( 'Toutes les vidéos', 'er-librairie' ), admin_url( 'edit.php?post_type=er_media' ), 'plein' ) ),
			)
		);
	}
	return $taches;
}

/**
 * Le site : les commentaires à modérer, les pages en brouillon ou sans version russe, les images sans texte de
 * remplacement, ce que les lecteurs ont cherché sans le trouver.
 *
 * @return array[]
 */
function er_espace_taches_site() {
	$taches     = array();
	$fuseau     = wp_timezone();
	$maintenant = time();
	if ( current_user_can( 'moderate_comments' ) ) {
		foreach ( get_comments( array( 'status' => 'hold', 'number' => 10, 'type' => 'comment' ) ) as $c ) {
			$id     = (int) $c->comment_ID;
			$sur    = html_entity_decode( get_the_title( (int) $c->comment_post_ID ), ENT_QUOTES, 'UTF-8' );
			$taches[] = er_espace_tache(
				array(
					'id'      => 'commentaire-' . $id,
					'section' => 'commentaires',
					'picto'   => 'commentaires',
					/* translators: 1: l'auteur, 2: la page */
					'titre'   => sprintf( __( 'Commentaire de %1$s sur « %2$s »', 'er-librairie' ), $c->comment_author ? $c->comment_author : __( 'quelqu’un', 'er-librairie' ), $sur ),
					'meta'    => er_espace_depuis( (int) strtotime( $c->comment_date_gmt . ' UTC' ), $maintenant, $fuseau ),
					'sur'     => __( 'Commentaire · à modérer', 'er-librairie' ),
					'details' => $c->comment_author_email ? array( array( __( 'Adresse', 'er-librairie' ), esc_html( $c->comment_author_email ) ) ) : array(),
					'corps'   => '<blockquote class="er-espace__citation">« <i>' . esc_html( wp_trim_words( $c->comment_content, 80 ) ) . '</i> »</blockquote>',
					'gestes'  => array(
						array( 'lien', __( 'Approuver', 'er-librairie' ), wp_nonce_url( admin_url( 'comment.php?action=approvecomment&c=' . $id ), 'approve-comment_' . $id ), 'plein' ),
						array( 'lien', __( 'Répondre', 'er-librairie' ), admin_url( 'comment.php?action=editcomment&c=' . $id ), '' ),
						array( 'lien', __( 'Indésirable', 'er-librairie' ), wp_nonce_url( admin_url( 'comment.php?action=spamcomment&c=' . $id ), 'delete-comment_' . $id ), '' ),
					),
				)
			);
		}
	}
	if ( current_user_can( 'edit_pages' ) ) {
		foreach ( er_espace_contenus( 'page', array( 'draft', 'pending', 'future' ), 10 ) as $p ) {
			$taches[] = er_espace_brouillon( $p, 'pages', 'page' );
		}
		$sans_russe = er_espace_sans_russe( 'page', 100 );
		if ( $sans_russe ) {
			$gestes = array( array( 'lien', __( 'Toutes les pages', 'er-librairie' ), admin_url( 'edit.php?post_type=page' ), 'plein' ) );
			if ( er_espace_ia() ) {
				$gestes[] = array( 'demander', __( 'Traduire avec BerdIAev', 'er-librairie' ), __( 'Traduis en russe une page du site qui n’a pas encore sa version russe.', 'er-librairie' ) );
			}
			$taches[] = er_espace_groupe(
				array(
					'id'      => 'pages-sans-russe',
					'section' => 'pages',
					'picto'   => er_espace_ia() ? 'ia' : 'page',
					/* translators: %d: le nombre de pages */
					'titre'   => sprintf( _n( '%d page sans version russe', '%d pages sans version russe', count( $sans_russe ), 'er-librairie' ), count( $sans_russe ) ),
					'meta'    => __( 'à traduire, puis à relire', 'er-librairie' ),
					'sur'     => __( 'Pages · langues', 'er-librairie' ),
					'posts'   => array_slice( $sans_russe, 0, 8 ),
					'reste'   => count( $sans_russe ) - min( 8, count( $sans_russe ) ),
					'gestes'  => $gestes,
				)
			);
		}
	}
	if ( current_user_can( 'upload_files' ) ) {
		$sans_texte = get_transient( 'er_espace_images_sans_texte' );
		if ( false === $sans_texte ) {
			global $wpdb;
			$sans_texte = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB
				"SELECT COUNT(*) FROM {$wpdb->posts} p WHERE p.post_type = 'attachment' AND p.post_mime_type LIKE 'image/%'
				AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = '_wp_attachment_image_alt' AND m.meta_value <> '' )"
			);
			set_transient( 'er_espace_images_sans_texte', $sans_texte, HOUR_IN_SECONDS );
		}
		if ( $sans_texte ) {
			$gestes = array( array( 'lien', __( 'Ouvrir la bibliothèque', 'er-librairie' ), admin_url( 'upload.php?mode=list' ), 'plein' ) );
			if ( er_espace_ia() ) {
				$gestes[] = array( 'demander', __( 'Décrire avec BerdIAev', 'er-librairie' ), __( 'Propose un texte de remplacement pour les images du site qui n’en ont pas.', 'er-librairie' ) );
			}
			$taches[] = er_espace_tache(
				array(
					'id'      => 'images-sans-texte',
					'section' => 'medias',
					'picto'   => er_espace_ia() ? 'ia' : 'medias',
					/* translators: %d: le nombre d'images */
					'titre'   => sprintf( _n( '%d image sans texte de remplacement', '%d images sans texte de remplacement', (int) $sans_texte, 'er-librairie' ), (int) $sans_texte ),
					'meta'    => __( 'pour les lecteurs d’écran et les moteurs', 'er-librairie' ),
					'sur'     => __( 'Médias', 'er-librairie' ),
					'gestes'  => $gestes,
				)
			);
		}
	}
	if ( current_user_can( 'manage_options' ) && function_exists( 'er_recherches_vides_regrouper' ) ) {
		$recherches = array_slice( er_recherches_vides_regrouper( get_option( 'er_recherches_vides', array() ) ), 0, 6, true );
		if ( $recherches ) {
			$corps = '<ul class="er-espace__titres">';
			foreach ( $recherches as $r ) {
				$texte  = (string) $r['texte'];
				$corps .= '<li><span' . ( preg_match( '/\p{Cyrillic}/u', $texte ) ? ' lang="ru"' : '' ) . '>« ' . esc_html( $texte ) . ' »</span>'
					/* translators: %d: combien de fois */
					. '<span>' . esc_html( sprintf( _n( '%d fois', '%d fois', (int) $r['fois'], 'er-librairie' ), (int) $r['fois'] ) ) . '</span></li>';
			}
			$premiere = (string) reset( $recherches )['texte'];
			$taches[] = er_espace_tache(
				array(
					'id'      => 'recherches',
					'section' => 'recherches',
					'picto'   => 'page',
					/* translators: %s: ce qui a été cherché */
					'titre'   => sprintf( __( '« %s » ne donne rien', 'er-librairie' ), $premiere ),
					'meta'    => __( 'ce que les lecteurs cherchent sans le trouver', 'er-librairie' ),
					'sur'     => __( 'Recherches sans résultat', 'er-librairie' ),
					'corps'   => $corps . '</ul>',
					'gestes'  => array( array( 'lien', __( 'Toutes les recherches', 'er-librairie' ), admin_url( 'admin.php?page=er-recherches-vides' ), 'plein' ) ),
				)
			);
		}
	}
	return $taches;
}

/**
 * Les réglages : les mises à jour (extensions, thèmes, WordPress) ; la mesure de la vitesse, tant qu'elle court.
 *
 * @return array[]
 */
function er_espace_taches_reglages() {
	$taches = array();
	if ( current_user_can( 'update_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/update.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$extensions = function_exists( 'get_plugin_updates' ) ? get_plugin_updates() : array();
		if ( $extensions ) {
			$details = array();
			foreach ( $extensions as $e ) {
				$details[] = array( (string) $e->Name, esc_html( (string) $e->Version . ' → ' . (string) ( $e->update->new_version ?? '' ) ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			}
			$taches[] = er_espace_tache(
				array(
					'id'      => 'extensions',
					'section' => 'mises',
					'picto'   => 'extensions',
					/* translators: %d: le nombre d'extensions */
					'titre'   => sprintf( _n( '%d extension à mettre à jour', '%d extensions à mettre à jour', count( $extensions ), 'er-librairie' ), count( $extensions ) ),
					'meta'    => implode( ', ', array_slice( array_column( $details, 0 ), 0, 3 ) ) . ( count( $details ) > 3 ? '…' : '' ),
					'sur'     => __( 'Mises à jour · extensions', 'er-librairie' ),
					'details' => $details,
					'gestes'  => array(
						array( 'lien', __( 'Mettre à jour', 'er-librairie' ), admin_url( 'plugins.php?plugin_status=upgrade' ), 'plein' ),
						array( 'lien', __( 'Toutes les mises à jour', 'er-librairie' ), admin_url( 'update-core.php' ), '' ),
					),
				)
			);
		}
	}
	if ( current_user_can( 'update_core' ) && function_exists( 'get_core_updates' ) ) {
		$coeur = get_core_updates();
		if ( $coeur && isset( $coeur[0]->response ) && 'upgrade' === $coeur[0]->response ) {
			$taches[] = er_espace_tache(
				array(
					'id'      => 'wordpress',
					'section' => 'mises',
					'picto'   => 'extensions',
					/* translators: %s: la version */
					'titre'   => sprintf( __( 'WordPress %s est sorti', 'er-librairie' ), (string) $coeur[0]->current ),
					'meta'    => __( 'à installer depuis les mises à jour', 'er-librairie' ),
					'sur'     => __( 'Mises à jour · WordPress', 'er-librairie' ),
					'gestes'  => array( array( 'lien', __( 'Voir la mise à jour', 'er-librairie' ), admin_url( 'update-core.php' ), 'plein' ) ),
				)
			);
		}
	}
	if ( current_user_can( 'manage_options' ) && function_exists( 'er_vitesse_active' ) && er_vitesse_active() ) {
		$jusqua   = (int) get_option( 'er_vitesse_jusqua', 0 );
		$taches[] = er_espace_tache(
			array(
				'id'      => 'vitesse',
				'section' => 'vitesse',
				'picto'   => 'cache',
				'titre'   => __( 'La vitesse du back-office est mesurée', 'er-librairie' ),
				/* translators: %s: la date */
				'meta'    => sprintf( __( 'jusqu’au %s ; le rapport se lit dans Stats', 'er-librairie' ), er_vitesse_date( $jusqua ) ),
				'sur'     => __( 'La vitesse', 'er-librairie' ),
				'gestes'  => array( array( 'lien', __( 'Voir la vitesse', 'er-librairie' ), admin_url( 'admin.php?page=er-vitesse' ), 'plein' ) ),
			)
		);
	}
	return $taches;
}

/**
 * Ce qui attend dans un espace.
 *
 * @param string $cle L'espace.
 * @return array[]
 */
function er_espace_taches( $cle ) {
	$fonction = 'er_espace_taches_' . $cle;
	return function_exists( $fonction ) ? array_values( (array) $fonction() ) : array();
}

/**
 * Les boutons de la ligne du haut : à droite, l'ajout de l'espace (toujours au même endroit, le dernier) ; juste avant,
 * un second geste quand l'espace en a un (créer une commande, ajouter une exposition, une image).
 *
 * @param string $cle L'espace.
 * @return array [ second ou null, ajout ou null ] : [ mot, adresse ].
 */
function er_espace_boutons( $cle ) {
	$permis = er_nav_ajouts_permis( 'current_user_can' );
	$ajout  = er_nav_ajout_de( $cle, $permis );
	$second = null;
	foreach ( $permis as $a ) {
		if ( $a['espace'] === $cle && ( ! $ajout || $a['adresse'] !== $ajout['adresse'] ) ) {
			$second = array( $a['bouton'], $a['adresse'] );
			break;
		}
	}
	if ( 'boutique' === $cle && current_user_can( 'edit_shop_orders' ) && function_exists( 'wc_get_orders' ) ) {
		$second = array( __( 'Créer une commande', 'er-librairie' ), admin_url( 'admin.php?page=wc-orders&action=new' ) );
	}
	return array( $second, $ajout ? array( $ajout['bouton'], $ajout['adresse'] ) : null );
}

/* La page --------------------------------------------------------------------------------------------------------- */

/**
 * Un geste du détail.
 *
 * @param array $g Le geste (er_espace_tache()).
 * @return string Du HTML échappé.
 */
function er_espace_geste( $g ) {
	if ( 'html' === $g[0] ) {
		return (string) $g[1];
	}
	if ( 'demander' === $g[0] ) {
		return '<button type="button" class="er-espace__bouton est-ia" data-er-demander="' . esc_attr( $g[2] ) . '"><span>'
			. er_espace_nom_ia( $g[1] ) . '</span></button>';
	}
	$genre = $g[3] ?? '';
	return '<a class="er-espace__bouton' . ( 'plein' === $genre ? ' est-plein' : '' ) . '" href="' . esc_url( $g[2], array( 'http', 'https', 'mailto' ) ) . '">' . esc_html( $g[1] ) . '</a>';
}

/**
 * Un libellé où « BerdIAev » prend sa graphie (le « IA » en pervenche).
 *
 * @param string $texte Le libellé.
 * @return string Du HTML échappé.
 */
function er_espace_nom_ia( $texte ) {
	$parts = explode( 'BerdIAev', (string) $texte );
	$nom   = function_exists( 'er_ia_nom_html' ) ? er_ia_nom_html() : esc_html( 'BerdIAev' );
	return implode( $nom, array_map( 'esc_html', $parts ) );
}

/**
 * Le tableau de bord d'un espace, écrit : la ligne du haut, la liste, les détails.
 *
 * @param string  $cle      L'espace.
 * @param array[] $taches   Ce qui attend (er_espace_taches()).
 * @param array   $boutons  er_espace_boutons().
 * @param int     $terminee La commande qu'on vient de terminer, ou 0.
 * @return string Du HTML échappé.
 */
function er_espace_rendu( $cle, $taches, $boutons, $terminee = 0 ) {
	$onglets                = er_espace_onglets( $taches, er_espace_sections( $cle ) );
	list( $second, $ajout ) = $boutons;

	$h = '<div class="wrap er-espace"' . er_nav_style( $cle ) . '>';
	$h .= '<div class="er-espace__ligne"><div class="er-espace__onglets" role="tablist" aria-label="' . esc_attr__( 'Ce qui attend', 'er-librairie' ) . '">';
	foreach ( $onglets as $i => $o ) {
		$h .= '<button type="button" role="tab" class="er-espace__onglet' . ( 0 === $i ? ' est-ici' : '' ) . '" data-onglet="' . esc_attr( $o['cle'] ) . '" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '"' . ( $o['n'] || 0 === $i ? '' : ' disabled' ) . '>'
			. esc_html( $o['libelle'] ) . '<span class="er-espace__compte">' . (int) $o['n'] . '</span></button>';
	}
	$h .= '</div><div class="er-espace__actions">';
	if ( $second ) {
		$h .= '<a class="er-espace__bouton" href="' . esc_url( $second[1] ) . '">' . esc_html( $second[0] ) . '</a>';
	}
	if ( $ajout ) {
		$h .= '<a class="er-espace__bouton est-plein er-espace__ajouter" href="' . esc_url( $ajout[1] ) . '">' . er_nav_picto( 'plus', 16, 'er-espace__plus' ) . esc_html( $ajout[0] ) . '</a>';
	}
	// Les avis de WordPress se rangent sous cette ligne, pas dans le détail.
	$h .= '</div></div><hr class="wp-header-end">';
	if ( $terminee ) {
		/* translators: %s: le numéro de la commande */
		$h .= '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'La commande n° %s est terminée : le client en a reçu l’avis.', 'er-librairie' ), $terminee ) ) . '</p></div>';
	}

	$h .= '<div class="er-espace__corps">';
	if ( ! $taches ) {
		return $h . '<div class="er-espace__rien"><p>' . esc_html__( 'Rien n’attend ici pour l’instant.', 'er-librairie' ) . '</p></div></div></div>';
	}
	$h .= '<ul class="er-espace__liste" role="listbox" aria-label="' . esc_attr__( 'Ce qui attend', 'er-librairie' ) . '">';
	foreach ( $taches as $i => $t ) {
		$h .= '<li><button type="button" role="option" class="er-espace__tache' . ( 0 === $i ? ' est-choisie' : '' ) . '" data-tache="' . esc_attr( $t['id'] ) . '" data-section="' . esc_attr( $t['section'] ) . '" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '">'
			. ( 'ia' === $t['picto'] ? '<span class="er-espace__carre est-ia">IA</span>' : '<span class="er-espace__carre">' . er_nav_picto( $t['picto'], 16, 'er-espace__picto' ) . '</span>' )
			. '<span class="er-espace__mots"><span class="er-espace__titre">' . esc_html( $t['titre'] ) . '</span>'
			. ( '' !== $t['meta'] ? '<span class="er-espace__meta">' . esc_html( $t['meta'] ) . '</span>' : '' ) . '</span>'
			. ( '' !== $t['quand'] ? '<span class="er-espace__quand' . ( $t['vif'] ? ' est-vif' : '' ) . '">' . esc_html( $t['quand'] ) . '</span>' : '' )
			. '</button></li>';
	}
	$h .= '</ul><div class="er-espace__details">';
	$n  = count( $taches );
	foreach ( $taches as $i => $t ) {
		$h .= '<section class="er-espace__detail" id="' . esc_attr( 'er-tache-' . $t['id'] ) . '"' . ( 0 === $i ? '' : ' hidden' ) . '><div class="er-espace__haut">'
			. ( '' !== $t['sur'] ? '<p class="er-espace__sur">' . esc_html( $t['sur'] ) . '</p>' : '' )
			. '<h2 class="er-espace__h2">' . esc_html( $t['titre'] ) . '</h2>'
			. ( '' !== $t['meta'] ? '<p class="er-espace__soustitre">' . esc_html( $t['meta'] . ( '' !== $t['quand'] ? ' · ' . $t['quand'] : '' ) ) . '</p>' : '' );
		if ( $t['details'] ) {
			$h .= '<dl class="er-espace__dl">';
			foreach ( $t['details'] as list( $nom, $valeur ) ) {
				$h .= '<div><dt>' . esc_html( $nom ) . '</dt><dd>' . wp_kses_post( $valeur ) . '</dd></div>';
			}
			$h .= '</dl>';
		}
		// Le corps est échappé par qui l'écrit (er_espace_tache()).
		$h .= $t['corps'] . '</div><div class="er-espace__gestes">';
		foreach ( $t['gestes'] as $g ) {
			$h .= er_espace_geste( $g );
		}
		/* translators: 1: le rang, 2: le nombre */
		$h .= '<span class="er-espace__suite"><span class="er-espace__rang">' . esc_html( sprintf( __( '%1$d sur %2$d', 'er-librairie' ), $i + 1, $n ) ) . '</span>'
			. '<button type="button" class="er-espace__bouton" data-er-suivant' . ( $n < 2 ? ' disabled' : '' ) . '>' . esc_html__( 'Suivant', 'er-librairie' ) . '</button></span></div></section>';
	}
	return $h . '</div></div></div>';
}

/**
 * La page du tableau de bord d'un espace.
 */
function er_espace_page() {
	global $plugin_page;
	$cle = substr( (string) $plugin_page, 10 );
	if ( ! in_array( $cle, er_nav_tableaux_espaces(), true ) ) {
		return;
	}
	$terminee = isset( $_GET['terminee'] ) ? absint( $_GET['terminee'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	echo er_espace_rendu( $cle, er_espace_taches( $cle ), er_espace_boutons( $cle ), $terminee ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé par er_espace_rendu().
}

// Les pages : hors du menu de WordPress (le menu par espaces les met lui-même en tête de chaque espace).
add_action(
	'admin_menu',
	function () {
		$espaces = er_nav_espaces_de_base();
		foreach ( er_nav_tableaux_espaces() as $cle ) {
			/* translators: %s: l'espace (« la boutique ») */
			$titre = sprintf( __( 'Tableau de bord : %s', 'er-librairie' ), $espaces[ $cle ]['court'] );
			add_submenu_page( '', $titre, __( 'Tableau de bord', 'er-librairie' ), 'read', 'er-espace-' . $cle, 'er_espace_page' );
		}
	},
	20
);

add_filter(
	'admin_body_class',
	function ( $classes ) {
		global $plugin_page;
		return 0 === strpos( (string) $plugin_page, 'er-espace-' ) ? $classes . ' er-espace-page' : $classes;
	}
);

add_action(
	'admin_enqueue_scripts',
	function () {
		global $plugin_page;
		if ( 0 !== strpos( (string) $plugin_page, 'er-espace-' ) ) {
			return;
		}
		wp_enqueue_style( 'er-tableau', plugins_url( 'assets/css/tableau.css', dirname( __DIR__ ) ), array( 'er-back-office' ), er_bo_version( 'assets/css/tableau.css' ) );
		wp_enqueue_style( 'er-espace', plugins_url( 'assets/css/espace.css', dirname( __DIR__ ) ), array( 'er-back-office', 'er-tableau' ), er_bo_version( 'assets/css/espace.css' ) );
		wp_enqueue_script( 'er-espace', plugins_url( 'assets/js/espace.js', dirname( __DIR__ ) ), array(), er_bo_version( 'assets/js/espace.js' ), true );
	}
);
