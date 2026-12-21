<?php
/**
 * L'historique des ventes de la boutique Wix, versé dans WooCommerce (décisions du 21 déc. 2026, André).
 *
 * Le fichier vient de l'export des commandes de Wix, converti hors du dépôt par outils/ventes/commandes_wix.py (les
 * statuts, les remboursements, le port, la TVA telle que Wix l'a facturée, les clients anciens anonymisés, les titres
 * reliés aux fiches). Il se dépose à la main par SFTP dans private/ventes-wix.json, hors du site public, et ne passe
 * jamais par GitHub. `wp er ventes importer` le lit, puis l'efface ; `wp er ventes importer a-blanc` compte sans rien
 * écrire. Le déploiement lance l'une ou l'autre (champ « Une commande de l'extension »), après une sauvegarde de la base.
 *
 * Une routine unique : chaque fichier ne passe qu'une fois (son empreinte est gardée). Le dernier export, juste avant
 * la bascule, repasse sur tout : une commande Wix déjà là et inchangée est laissée, une commande changée (un statut, un
 * remboursement tardif) est refaite, une nouvelle est ajoutée. Un import interrompu se relance avec le même fichier,
 * qui n'est effacé (et marqué comme passé) qu'à la fin : il reprend sans doublon.
 *
 * Ce que l'import ne fait jamais :
 * - envoyer un courriel : tout envoi est coupé (pre_wp_mail et l'envoi de WooCommerce), et compté ;
 * - toucher au stock : chaque commande est marquée « stock déjà déduit » et ses ventes « déjà comptées », les
 *   remboursements se font sans remise en stock ; le stock est relevé avant et après, et doit être le même ;
 * - appeler Stripe : le moyen de paiement est « wix », jamais celui d'une passerelle, et les remboursements ne passent
 *   par aucune ;
 * - écrire un titre, un nom ou un montant dans sa sortie : des comptes seulement, car le journal du déploiement et la
 *   branche wix-pages sont publics.
 *
 * Les numéros affichés (ceux de Wix, puis la suite) et le rattachement des lignes libres sont dans l'extension de la
 * librairie (er-librairie/inc/ventes.php), qui restera après la bascule.
 *
 * @package er-bascule
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le fichier à importer, hors du site public (à côté des sauvegardes du déploiement).
 */
function er_ventes_wix_fichier() {
	return dirname( untrailingslashit( ABSPATH ) ) . '/private/ventes-wix.json';
}

/**
 * Le taux de TVA du livre (5,5 % pour la France, posé par `wp er tva appliquer`), ou 0 s'il n'existe pas.
 */
function er_ventes_wix_taux() {
	foreach ( WC_Tax::get_rates_for_tax_class( '' ) as $t ) {
		if ( 'FR' === $t->tax_rate_country && 5.5 === (float) $t->tax_rate ) {
			return (int) $t->tax_rate_id;
		}
	}
	return 0;
}

/**
 * L'empreinte du stock : chaque livre géré en stock et sa quantité, pour vérifier que l'import n'y a pas touché.
 */
function er_ventes_wix_stock() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$lignes = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_stock' ORDER BY post_id", ARRAY_N );
	return md5( wp_json_encode( $lignes ) );
}

/**
 * Les commandes déjà importées de Wix : identifiant Wix → [ identifiant de la commande, empreinte ].
 *
 * @return array<string, array{0: int, 1: string}>
 */
function er_ventes_wix_deja() {
	$deja = array();
	foreach ( er_ventes_commandes_par_meta( '_er_wix' ) as $id ) {
		$o = wc_get_order( $id );
		if ( $o ) {
			$deja[ (string) $o->get_meta( '_er_wix' ) ] = array( (int) $id, (string) $o->get_meta( '_er_wix_empreinte' ) );
		}
	}
	return $deja;
}

/**
 * Pose les coordonnées du client sur la commande : celles de Wix, ou, pour un client sans achat depuis trois ans, le
 * pays et le département seulement (comme l'anonymisation de WooCommerce, mais en gardant le pays).
 *
 * @param WC_Order $o La commande.
 * @param array    $c Le client (outils/ventes/commandes_wix.py).
 */
function er_ventes_wix_client( $o, $c ) {
	if ( ! empty( $c['anonyme'] ) ) {
		$o->set_billing_country( (string) $c['pays'] );
		$o->set_billing_email( wp_privacy_anonymize_data( 'email' ) );
		$o->set_shipping_country( (string) $c['pays'] );
		if ( '' !== (string) $c['departement'] ) {
			$o->update_meta_data( '_er_departement', (string) $c['departement'] );
		}
		$o->update_meta_data( '_anonymized', 'yes' );
		return;
	}
	foreach ( (array) $c['facturation'] as $champ => $valeur ) {
		$o->{'set_billing_' . $champ}( (string) $valeur );
	}
	foreach ( (array) ( $c['livraison'] ?? array() ) as $champ => $valeur ) {
		$o->{'set_shipping_' . $champ}( (string) $valeur );
	}
	if ( '' !== (string) ( $c['note'] ?? '' ) ) {
		$o->set_customer_note( (string) $c['note'] );
	}
}

/**
 * Crée une commande Wix dans WooCommerce, et son remboursement.
 *
 * @param array $c       La commande (outils/ventes/commandes_wix.py).
 * @param int   $taux    Le taux de TVA (er_ventes_wix_taux()).
 * @param array $fiches  Les fiches déjà trouvées, référence → identifiant (complété ici).
 * @return array{0: int, 1: int, 2: int} [ identifiant de la commande, lignes reliées, lignes libres ].
 * @throws Exception Si WooCommerce refuse le remboursement.
 */
function er_ventes_wix_creer( $c, $taux, &$fiches ) {
	$quand = strtotime( (string) $c['date'] );
	$o     = new WC_Order();
	$o->set_created_via( 'wix' );
	$o->set_currency( 'EUR' );
	$o->set_prices_include_tax( true );
	$o->set_customer_id( 0 );
	$o->set_date_created( $quand );
	$o->set_date_paid( $quand );
	$o->set_date_completed( $quand );
	$o->set_payment_method( 'wix' );
	$o->set_payment_method_title( (string) $c['paiement'] );
	er_ventes_wix_client( $o, (array) $c['client'] );
	// Ni stock, ni ventes du livre, ni usage des codes de réduction : tout cela s'est passé chez Wix.
	$o->set_order_stock_reduced( true );
	$o->set_recorded_sales( true );
	$o->set_recorded_coupon_usage_counts( true );

	$reliees  = 0;
	$libres   = 0;
	$elements = array();
	$taxe     = 0.0;
	foreach ( (array) $c['lignes'] as $i => $l ) {
		$ref = (string) $l['ref'];
		if ( '' !== $ref && ! isset( $fiches[ $ref ] ) ) {
			$fiches[ $ref ] = (int) wc_get_product_id_by_sku( $ref );
		}
		$fiche = '' !== $ref ? $fiches[ $ref ] : 0;
		$item  = new WC_Order_Item_Product();
		$item->set_name( (string) $l['nom'] );
		$item->set_quantity( (int) $l['qte'] );
		$item->set_product_id( $fiche );
		$item->set_variation_id( 0 );
		$item->set_subtotal( (string) $l['sous_total'] );
		$item->set_total( (string) $l['total'] );
		$item->set_taxes(
			array(
				'subtotal' => array( $taux => (string) $l['taxe_sous_total'] ),
				'total'    => array( $taux => (string) $l['taxe'] ),
			)
		);
		$item->add_meta_data( '_er_wix_element', (string) $l['nom'], true );
		if ( $fiche ) {
			++$reliees;
		} else {
			// La clé du titre, pour qu'une fiche créée plus tard reprenne la ligne (er_ventes_relier_fiche()).
			$item->add_meta_data( '_er_wix_cle', er_cle_recherche( (string) $l['nom'] ), true );
			++$libres;
		}
		if ( ! empty( $l['variante'] ) ) {
			$item->add_meta_data( 'Variante', (string) $l['variante'], true );
		}
		$o->add_item( $item );
		$elements[ $i ] = $item;
		$taxe          += (float) $l['taxe'];
	}

	$port = null;
	if ( ! empty( $c['port'] ) ) {
		$port = new WC_Order_Item_Shipping();
		$port->set_method_title( (string) $c['port']['titre'] );
		$port->set_method_id( (string) $c['port']['methode'] );
		$port->set_total( (string) $c['port']['total'] );
		$port->set_taxes( array( 'total' => array( $taux => (string) $c['port']['taxe'] ) ) );
		$port->add_meta_data( '_er_wix_livraison', (string) $c['port']['wix'], true );
		$o->add_item( $port );
	}

	$remise = 0.0;
	foreach ( (array) $c['coupons'] as $k ) {
		$coupon = new WC_Order_Item_Coupon();
		$coupon->set_code( (string) $k['code'] );
		$coupon->set_discount( (string) $k['montant'] );
		$coupon->set_discount_tax( 0 );
		$o->add_item( $coupon );
		$remise += (float) $k['montant'];
	}

	$taxe_port = $port ? (float) $c['port']['taxe'] : 0.0;
	if ( $taxe + $taxe_port > 0 ) {
		$ligne_taxe = new WC_Order_Item_Tax();
		if ( $taux ) {
			$ligne_taxe->set_rate( $taux );
		} else {
			$ligne_taxe->set_label( 'TVA' );
			$ligne_taxe->set_rate_code( 'TVA' );
		}
		$ligne_taxe->set_tax_total( round( $taxe, 2 ) );
		$ligne_taxe->set_shipping_tax_total( round( $taxe_port, 2 ) );
		$o->add_item( $ligne_taxe );
	}

	$o->set_shipping_total( $port ? (string) $c['port']['total'] : '0' );
	$o->set_shipping_tax( (string) $taxe_port );
	$o->set_discount_total( (string) $remise );
	$o->set_discount_tax( '0' );
	$o->set_cart_tax( (string) round( $taxe, 2 ) );
	$o->set_total( (string) $c['total'] );
	$o->update_meta_data( '_er_wix', (string) $c['wix'] );
	$o->update_meta_data( '_er_numero', (string) (int) $c['numero'] );
	$o->set_status( 'completed' );
	$o->save();

	$r = $c['remboursement'] ?? null;
	if ( $r ) {
		$rendu = array();
		foreach ( (array) $r['lignes'] as $x ) {
			$rendu[ $elements[ (int) $x['ligne'] ]->get_id() ] = array(
				'qty'          => (int) $x['qte'],
				'refund_total' => (string) $x['total'],
				'refund_tax'   => array( $taux => (string) $x['taxe'] ),
			);
		}
		if ( $port && ! empty( $r['port'] ) ) {
			$rendu[ $port->get_id() ] = array(
				'qty'          => 0,
				'refund_total' => (string) $r['port']['total'],
				'refund_tax'   => array( $taux => (string) $r['port']['taxe'] ),
			);
		}
		$remboursement = wc_create_refund(
			array(
				'amount'         => (string) $r['montant'],
				'reason'         => 'Remboursé sur Wix',
				'order_id'       => $o->get_id(),
				'line_items'     => $rendu,
				'refund_payment' => false,
				'restock_items'  => false,
			)
		);
		if ( is_wp_error( $remboursement ) ) {
			throw new Exception( 'commande ' . (int) $c['numero'] . ' : ' . esc_html( $remboursement->get_error_message() ) );
		}
		// Wix ne donne pas la date du remboursement : celle de la commande, pour que chaque mois garde son net.
		$remboursement->set_date_created( $quand );
		$remboursement->save();
		if ( 'refunded' === $c['statut'] && 'refunded' !== wc_get_order( $o->get_id() )->get_status() ) {
			wc_get_order( $o->get_id() )->update_status( 'refunded' );
		}
	}
	// L'empreinte en dernier : une commande interrompue avant son remboursement sera refaite si l'on relance.
	$fin = wc_get_order( $o->get_id() );
	$fin->update_meta_data( '_er_wix_empreinte', md5( wp_json_encode( $c ) ) );
	$fin->save_meta_data();
	return array( $o->get_id(), $reliees, $libres );
}

/**
 * Efface une commande importée et ses remboursements (pour la refaire quand Wix l'a changée).
 *
 * @param int $id La commande.
 */
function er_ventes_wix_effacer( $id ) {
	$o = wc_get_order( $id );
	if ( ! $o ) {
		return;
	}
	foreach ( $o->get_refunds() as $r ) {
		$r->delete( true );
	}
	$o->delete( true );
}

/**
 * L'import (ou son passage à blanc). Rend des comptes, jamais un titre, un nom ni un montant.
 *
 * @param string $fichier Le fichier converti.
 * @param bool   $a_blanc Compter sans rien écrire.
 * @return array<string, int|string> Les comptes.
 * @throws Exception Si le fichier manque, est illisible, déjà importé, ou si le stock a bougé.
 */
function er_ventes_wix_importer( $fichier, $a_blanc ) {
	if ( ! is_readable( $fichier ) ) {
		throw new Exception( 'pas de fichier à importer (private/ventes-wix.json, à déposer par SFTP)' );
	}
	$donnees = json_decode( (string) file_get_contents( $fichier ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! is_array( $donnees ) || empty( $donnees['commandes'] ) || empty( $donnees['source']['empreinte'] ) ) {
		throw new Exception( 'fichier illisible : ce doit être la sortie de outils/ventes/commandes_wix.py' );
	}
	$passes = (array) get_option( 'er_ventes_wix', array() );
	if ( ! $a_blanc && in_array( $donnees['source']['empreinte'], array_column( $passes, 'empreinte' ), true ) ) {
		throw new Exception( 'ce fichier a déjà été importé (routine unique) : un nouvel export de Wix pour repasser' );
	}

	$deja   = er_ventes_wix_deja();
	$taux   = er_ventes_wix_taux();
	$fiches = array();
	$n      = array(
		'commandes dans le fichier' => count( $donnees['commandes'] ),
		'ajoutées'                  => 0,
		'refaites (changées chez Wix)' => 0,
		'inchangées'                => 0,
		'remboursements'            => 0,
		'lignes reliées à une fiche' => 0,
		'lignes libres'             => 0,
		'clients anonymisés (commandes)' => 0,
		'courriels bloqués'         => 0,
	);

	if ( $a_blanc ) {
		$refs = array();
		foreach ( $donnees['commandes'] as $c ) {
			$etat = isset( $deja[ $c['wix'] ] ) ? ( md5( wp_json_encode( $c ) ) === $deja[ $c['wix'] ][1] ? 'inchangées' : 'refaites (changées chez Wix)' ) : 'ajoutées';
			++$n[ $etat ];
			$n['remboursements'] += empty( $c['remboursement'] ) ? 0 : 1;
			$n['clients anonymisés (commandes)'] += empty( $c['client']['anonyme'] ) ? 0 : 1;
			foreach ( $c['lignes'] as $l ) {
				if ( '' !== (string) $l['ref'] && ! isset( $refs[ $l['ref'] ] ) ) {
					$refs[ $l['ref'] ] = (int) wc_get_product_id_by_sku( $l['ref'] );
				}
				++$n[ '' !== (string) $l['ref'] && $refs[ $l['ref'] ] ? 'lignes reliées à une fiche' : 'lignes libres' ];
			}
		}
		$n['références introuvables sur le site'] = count( array_filter( $refs, fn( $id ) => ! $id ) );
		$n['commandes déjà sur le site, hors Wix'] = count( er_ventes_commandes_par_meta( '_er_wix', null, false ) );
		$n['taux de TVA du livre'] = $taux ? 'trouvé' : 'absent (wp er tva appliquer)';
		$n['écrit']                = 'rien (à blanc)';
		return $n;
	}

	// Aucun courriel : ni ceux de WooCommerce (clients et librairie), ni aucun autre. Comptés, pour le vérifier.
	$bloques = 0;
	add_filter( 'woocommerce_defer_transactional_emails', '__return_false', PHP_INT_MAX );
	add_filter(
		'woocommerce_mail_callback',
		function () use ( &$bloques ) {
			return function () use ( &$bloques ) {
				++$bloques;
				return true;
			};
		},
		PHP_INT_MAX
	);
	add_filter(
		'pre_wp_mail',
		function () use ( &$bloques ) {
			++$bloques;
			return false;
		},
		PHP_INT_MAX
	);
	$GLOBALS['er_ventes_import'] = true;
	$stock_avant                 = er_ventes_wix_stock();
	wp_defer_term_counting( true );

	$plus_grand = 0;
	foreach ( $donnees['commandes'] as $c ) {
		$plus_grand = max( $plus_grand, (int) $c['numero'] );
		$empreinte  = md5( wp_json_encode( $c ) );
		if ( isset( $deja[ $c['wix'] ] ) ) {
			if ( $empreinte === $deja[ $c['wix'] ][1] ) {
				++$n['inchangées'];
				continue;
			}
			er_ventes_wix_effacer( $deja[ $c['wix'] ][0] );
			++$n['refaites (changées chez Wix)'];
		} else {
			++$n['ajoutées'];
		}
		list( , $reliees, $libres )               = er_ventes_wix_creer( $c, $taux, $fiches );
		$n['lignes reliées à une fiche']        += $reliees;
		$n['lignes libres']                     += $libres;
		$n['remboursements']                    += empty( $c['remboursement'] ) ? 0 : 1;
		$n['clients anonymisés (commandes)']    += empty( $c['client']['anonyme'] ) ? 0 : 1;
	}
	wp_defer_term_counting( false );
	unset( $GLOBALS['er_ventes_import'] );
	$n['courriels bloqués'] = $bloques;

	if ( er_ventes_wix_stock() !== $stock_avant ) {
		throw new Exception( 'le stock a bougé pendant l’import : restaurer la sauvegarde de la base' );
	}
	$n['stock'] = 'inchangé';

	// La suite des numéros : la première commande du site après la dernière de Wix.
	if ( function_exists( 'er_ventes_numero_reprendre' ) ) {
		er_ventes_numero_reprendre( $plus_grand + 1 );
	}
	// Les meilleures ventes des douze derniers mois, recomptées avec l'historique.
	if ( function_exists( 'er_ventes_douze_mois' ) ) {
		$n['livres comptés dans les meilleures ventes'] = er_ventes_douze_mois();
	}

	$passes[] = array(
		'empreinte' => $donnees['source']['empreinte'],
		'le'        => wp_date( 'Y-m-d H:i' ),
		'comptes'   => $n,
	);
	update_option( 'er_ventes_wix', $passes, false );
	wp_delete_file( $fichier );
	$n['fichier'] = 'effacé du serveur';
	return $n;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'er ventes importer',
		/**
		 * Importe l'historique des ventes Wix (private/ventes-wix.json) ; « a-blanc » compte sans rien écrire.
		 *
		 * @param array $args [ « a-blanc » ] ou [ chemin du fichier ] (sur un poste).
		 */
		function ( $args ) {
			$a_blanc = in_array( 'a-blanc', $args, true );
			$autres  = array_values( array_diff( $args, array( 'a-blanc' ) ) );
			$fichier = $autres ? $autres[0] : er_ventes_wix_fichier();
			if ( ! function_exists( 'wc_create_refund' ) ) {
				WP_CLI::error( 'WooCommerce n’est pas actif.' );
			}
			try {
				$n = er_ventes_wix_importer( $fichier, $a_blanc );
			} catch ( Exception $e ) {
				WP_CLI::error( $e->getMessage() );
			}
			foreach ( $n as $quoi => $combien ) {
				WP_CLI::log( '  ' . $quoi . ' : ' . $combien );
			}
			if ( ! $a_blanc && class_exists( 'ActionScheduler' ) ) {
				// Les statistiques de WooCommerce : chaque commande créée a mis sa relecture en file ; on la vide tout de suite.
				WP_CLI::runcommand(
					'action-scheduler run --hooks=wc-admin_import_orders --batch-size=200 --batches=100 --quiet',
					array(
						'return'     => true,
						'exit_error' => false,
					)
				);
				WP_CLI::log( '  statistiques de WooCommerce : relues' );
			}
			WP_CLI::success( $a_blanc ? 'Passage à blanc : rien n’a été écrit.' : 'Ventes Wix importées.' );
		}
	);
}
