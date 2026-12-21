<?php
/**
 * Les chiffres du tableau de bord E, « les cartes » (18 déc. 2026) : les ventes du jour, de la semaine et du mois,
 * les meilleures ventes, les pays où partent les livres et leurs langues ; l'éphéméride d'YMCA-Press ; et l'ordre des
 * cartes de chacun.
 *
 * Les ventes se lisent dans les commandes payées (en cours ou terminées) depuis le début du mois dernier, et se
 * gardent dix minutes ; une commande qui change d'état ou qu'on rembourse les fait recompter. Le montant d'une
 * commande, c'est ce que le client a payé pour les livres et les billets, sans le port ni ce qui a été remboursé. Les
 * « livres » ne comptent pas les billets des rencontres.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le nom d'un mois, en minuscules.
 *
 * @param int $n De 1 à 12.
 */
function er_tdb_mois( $n ) {
	$mois = array( 1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	return $mois[ (int) $n ] ?? '';
}

/**
 * Un montant arrondi à l'euro : « 3 790 € ».
 *
 * @param float $montant Le montant.
 */
function er_tdb_euros( $montant ) {
	return number_format( round( (float) $montant ), 0, ',', "\u{202F}" ) . "\u{00A0}€";
}

/**
 * Ce qu'on a vendu, en mots : « 6 livres, 5 commandes », « 1 livre, 1 commande ».
 *
 * @param int $livres    Les livres.
 * @param int $commandes Les commandes.
 */
function er_tdb_livres_commandes( $livres, $commandes ) {
	if ( $commandes <= 0 ) {
		return 'aucune vente pour l’instant';
	}
	return $livres . ( $livres > 1 ? ' livres' : ' livre' ) . ', ' . $commandes . ( $commandes > 1 ? ' commandes' : ' commande' );
}

/**
 * L'écart avec le mois d'avant : « + 32 % », « − 5 % », « autant » ; rien quand le mois d'avant n'a rien vendu.
 *
 * @param float $avant      Le mois d'avant, à la même date.
 * @param float $maintenant Ce mois-ci.
 */
function er_tdb_variation( $avant, $maintenant ) {
	if ( $avant <= 0 ) {
		return '';
	}
	$p = (int) round( ( $maintenant - $avant ) / $avant * 100 );
	if ( 0 === $p ) {
		return 'autant';
	}
	return ( $p > 0 ? '+ ' : '− ' ) . abs( $p ) . ' %';
}

/**
 * Des parts en pour cent qui font 100 tout rond : les plus grandes une à une, le reste ensemble, à la fin.
 *
 * @param array<string, float> $comptes Libellé → nombre.
 * @param int                  $garder  Combien de parts à part.
 * @param string               $reste   Le libellé du reste.
 * @return array<int, array{0: string, 1: int}> [ libellé, pour cent ].
 */
function er_tdb_parts( $comptes, $garder = 6, $reste = 'Ailleurs' ) {
	$comptes = array_filter( array_map( 'floatval', (array) $comptes ), fn( $n ) => $n > 0 );
	$total   = array_sum( $comptes );
	if ( $total <= 0 ) {
		return array();
	}
	arsort( $comptes );
	$tete  = array_slice( $comptes, 0, $garder, true );
	$autre = $total - array_sum( $tete );
	$cles  = array_map( 'strval', array_keys( $tete ) );
	$vals  = array_values( $tete );
	if ( $autre > 0 ) {
		$cles[] = $reste;
		$vals[] = $autre;
	}
	// Au plus fort reste : chacun son entier, puis un point de plus aux plus grands restes jusqu'à 100.
	$parts  = array();
	$restes = array();
	foreach ( $vals as $i => $n ) {
		$exact        = $n * 100 / $total;
		$parts[ $i ]  = (int) floor( $exact );
		$restes[ $i ] = $exact - floor( $exact );
	}
	arsort( $restes );
	$manque = 100 - array_sum( $parts );
	foreach ( array_keys( $restes ) as $i ) {
		if ( $manque <= 0 ) {
			break;
		}
		++$parts[ $i ];
		--$manque;
	}
	$sortie = array();
	foreach ( $cles as $i => $cle ) {
		$sortie[] = array( $cle, $parts[ $i ] );
	}
	return $sortie;
}

/**
 * L'ordre des cartes de quelqu'un. Les siennes dans l'ordre où il les a rangées ; une carte qu'il n'a jamais vue
 * (nouvelle, ou un droit de plus) se met après celle qui la précède d'origine ; une carte qu'il ne peut plus voir
 * s'en va. Les cartes fermées sont à part.
 *
 * @param string[] $permises Les cartes qu'il peut voir, dans l'ordre d'origine.
 * @param array    $reglage  Ce qu'il a rangé : [ 'ordre' => [...], 'cachees' => [...] ].
 * @return array{visibles: string[], cachees: string[], ordre: string[]}
 */
function er_tdb_ranger( $permises, $reglage ) {
	$permises = array_values( array_map( 'strval', (array) $permises ) );
	$reglage  = is_array( $reglage ) ? $reglage : array();
	$ordre    = array_values( array_unique( array_intersect( array_map( 'strval', (array) ( $reglage['ordre'] ?? array() ) ), $permises ) ) );
	$cachees  = array_values( array_intersect( $permises, array_map( 'strval', (array) ( $reglage['cachees'] ?? array() ) ) ) );
	foreach ( $permises as $i => $carte ) {
		if ( in_array( $carte, $ordre, true ) ) {
			continue;
		}
		$apres = -1;
		for ( $j = $i - 1; $j >= 0; $j-- ) {
			$k = array_search( $permises[ $j ], $ordre, true );
			if ( false !== $k ) {
				$apres = $k;
				break;
			}
		}
		array_splice( $ordre, $apres + 1, 0, array( $carte ) );
	}
	return array(
		'visibles' => array_values( array_diff( $ordre, $cachees ) ),
		'cachees'  => $cachees,
		'ordre'    => $ordre,
	);
}

/* L'éphéméride ---------------------------------------------------------------------------------------------------- */

/**
 * Les dates d'YMCA-Press, au jour près, relevées dans les pages du site : [ 'MM-JJ', année, ce qui s'est passé (HTML :
 * les titres en <i>), d'où on le tient ]. On en ajoute avec le filtre er_tdb_ephemeride.
 */
function er_tdb_ephemeride_dates() {
	return apply_filters(
		'er_tdb_ephemeride',
		array(
			array( '12-28', 1973, 'paraît <i>L’Archipel du Goulag</i>', 'D’après la page « Le catalogue » d’YMCA-Press' ),
		)
	);
}

/**
 * La date à fêter : celle d'aujourd'hui, sinon la prochaine dans le mois qui vient.
 *
 * @param array             $dates       Les dates (er_tdb_ephemeride_dates).
 * @param DateTimeImmutable $aujourdhui  Le jour.
 * @param int               $horizon     Combien de jours à l'avance.
 * @return array|null [ 'dans' => jours, 'jour' => 28, 'mois' => 12, 'annee' => 1973, 'texte' => …, 'source' => … ].
 */
function er_tdb_ephemeride_choisir( $dates, $aujourdhui, $horizon = 30 ) {
	$jour    = $aujourdhui->setTime( 0, 0 );
	$choisie = null;
	foreach ( (array) $dates as $d ) {
		if ( ! preg_match( '/^(\d{2})-(\d{2})$/', (string) $d[0], $m ) ) {
			continue;
		}
		$cette_annee = $jour->setDate( (int) $jour->format( 'Y' ), (int) $m[1], (int) $m[2] );
		$quand       = $cette_annee < $jour ? $cette_annee->modify( '+1 year' ) : $cette_annee;
		$dans        = (int) $jour->diff( $quand )->format( '%a' );
		if ( $dans <= $horizon && ( ! $choisie || $dans < $choisie['dans'] ) ) {
			$choisie = array(
				'dans'   => $dans,
				'jour'   => (int) $m[2],
				'mois'   => (int) $m[1],
				'annee'  => (int) $d[1],
				'texte'  => (string) $d[2],
				'source' => (string) ( $d[3] ?? '' ),
			);
		}
	}
	return $choisie;
}

/**
 * Quand, en mots : « Aujourd'hui », « Demain », « Dans dix jours ».
 *
 * @param int $dans Dans combien de jours.
 */
function er_tdb_dans( $dans ) {
	if ( 0 === $dans ) {
		return 'Aujourd’hui';
	}
	if ( 1 === $dans ) {
		return 'Demain';
	}
	return 'Dans ' . er_tableau_en_lettres( $dans ) . ' jours';
}

/* Les ventes ------------------------------------------------------------------------------------------------------ */

/**
 * La langue d'un livre, pour la carte « En russe, en français » : le bilingue d'abord, puis le russe, puis le
 * français, puis la première autre ; « autres » sans langue connue.
 *
 * @param string[] $slugs Les langues du livre (le classement « langue »).
 */
function er_tdb_langue( $slugs ) {
	foreach ( array( 'bilingue-russe-francais', 'russe', 'francais' ) as $l ) {
		if ( in_array( $l, (array) $slugs, true ) ) {
			return $l;
		}
	}
	return $slugs ? (string) reset( $slugs ) : 'autres';
}

/**
 * Le libellé d'une langue sur la carte : « en russe », « bilingues ».
 *
 * @param string $slug La langue.
 */
function er_tdb_langue_libelle( $slug ) {
	$libelles = array(
		'russe'                   => 'en russe',
		'francais'                => 'en français',
		'bilingue-russe-francais' => 'bilingues',
		'anglais'                 => 'en anglais',
		'slavon'                  => 'en slavon',
		'ukrainien'               => 'en ukrainien',
		'italien'                 => 'en italien',
		'allemand'                => 'en allemand',
	);
	return $libelles[ $slug ] ?? 'autres';
}

/**
 * Les ventes, recomptées au plus toutes les dix minutes.
 *
 * @return array{
 *   jour: array, semaine: array, mois: array, mois_avant: float, livres: array<int, int>, pays: array<string, int>,
 *   langues: array<string, int>, heure: string
 * }
 */
function er_tdb_ventes() {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}
	$fuseau     = wp_timezone();
	$maintenant = new DateTimeImmutable( 'now', $fuseau );
	$cle        = 'er_tdb_ventes_' . $maintenant->format( 'Ymd' );
	$gardees    = get_transient( $cle );
	if ( is_array( $gardees ) ) {
		$memo = $gardees;
		return $memo;
	}
	$jour      = $maintenant->setTime( 0, 0 );
	$lundi     = $jour->modify( '-' . ( (int) $jour->format( 'N' ) - 1 ) . ' days' );
	$mois      = $jour->modify( 'first day of this month' );
	$mois_prec = $mois->modify( '-1 month' );
	// Le mois d'avant « à la même date » : jusqu'au même jour, à la même heure (sans déborder sur ce mois-ci).
	$limite_prec = $mois_prec->modify( '+' . ( (int) $jour->format( 'j' ) - 1 ) . ' days' )->setTime( (int) $maintenant->format( 'G' ), (int) $maintenant->format( 'i' ) );
	$limite_prec = $limite_prec > $mois ? $mois : $limite_prec;

	$vide = fn( $n, $depuis = 0 ) => array(
		'montant'   => 0.0,
		'livres'    => 0,
		'commandes' => 0,
		'parts'     => array_fill( $depuis, $n, 0.0 ),
	);
	$v    = array(
		'jour'       => $vide( 24 ),
		'semaine'    => $vide( 7 ),
		'mois'       => $vide( (int) $jour->format( 'j' ), 1 ),
		'mois_avant' => 0.0,
		'livres'     => array(),
		'pays'       => array(),
		'langues'    => array(),
		'heure'      => $maintenant->format( 'H:i' ),
	);
	if ( ! function_exists( 'wc_get_orders' ) ) {
		$memo = $v;
		return $memo;
	}

	$ids = wc_get_orders(
		array(
			'status'       => array( 'processing', 'completed' ),
			'type'         => 'shop_order',
			'limit'        => -1,
			'return'       => 'ids',
			'date_created' => '>=' . $mois_prec->getTimestamp(),
		)
	);
	$billets = array();
	foreach ( $ids as $id ) {
		$commande = wc_get_order( $id );
		if ( ! $commande || ! $commande->get_date_created() ) {
			continue;
		}
		$t       = ( new DateTimeImmutable( '@' . $commande->get_date_created()->getTimestamp() ) )->setTimezone( $fuseau );
		$montant = (float) $commande->get_total() - (float) $commande->get_shipping_total() - (float) $commande->get_shipping_tax() - (float) $commande->get_total_refunded();
		if ( $t < $mois ) {
			if ( $t < $limite_prec ) {
				$v['mois_avant'] += $montant;
			}
			if ( $t < $lundi ) {
				continue;
			}
		}
		$livres   = 0;
		$produits = array();
		foreach ( $commande->get_items() as $ligne ) {
			$produit = $ligne->get_product();
			if ( ! $produit ) {
				// Une ligne libre (un livre vendu sur Wix sans fiche ici) : un livre, sans classement par titre.
				$livres += max( 0, (int) $ligne->get_quantity() - abs( (int) $commande->get_qty_refunded_for_item( $ligne->get_id() ) ) );
				continue;
			}
			$livre = $produit->get_parent_id() ? $produit->get_parent_id() : $produit->get_id();
			if ( ! isset( $billets[ $livre ] ) ) {
				$billets[ $livre ] = '' !== (string) get_post_meta( $livre, 'er_evenement', true );
			}
			$n = (int) $ligne->get_quantity() - abs( (int) $commande->get_qty_refunded_for_item( $ligne->get_id() ) );
			if ( $billets[ $livre ] || $n <= 0 ) {
				continue;
			}
			$livres             += $n;
			$produits[ $livre ] = ( $produits[ $livre ] ?? 0 ) + $n;
		}
		$ajouter = function ( $periode, $part ) use ( &$v, $montant, $livres ) {
			$v[ $periode ]['montant']        += $montant;
			$v[ $periode ]['livres']         += $livres;
			$v[ $periode ]['commandes']      += 1;
			$v[ $periode ]['parts'][ $part ] += $montant;
		};
		if ( $t >= $lundi ) {
			$ajouter( 'semaine', (int) $t->format( 'N' ) - 1 );
		}
		if ( $t >= $jour ) {
			$ajouter( 'jour', (int) $t->format( 'G' ) );
		}
		if ( $t < $mois ) {
			continue;
		}
		$ajouter( 'mois', (int) $t->format( 'j' ) );
		foreach ( $produits as $livre => $n ) {
			$v['livres'][ $livre ] = ( $v['livres'][ $livre ] ?? 0 ) + $n;
		}
		$pays = $commande->get_shipping_country();
		if ( $pays && 'envoi' === er_tableau_mode( $commande ) ) {
			$v['pays'][ $pays ] = ( $v['pays'][ $pays ] ?? 0 ) + 1;
		}
	}
	arsort( $v['livres'] );
	foreach ( $v['livres'] as $livre => $n ) {
		$langues = wp_get_post_terms( $livre, 'langue', array( 'fields' => 'slugs' ) );
		$langue  = er_tdb_langue( is_wp_error( $langues ) ? array() : $langues );

		$v['langues'][ $langue ] = ( $v['langues'][ $langue ] ?? 0 ) + $n;
	}
	set_transient( $cle, $v, 10 * MINUTE_IN_SECONDS );
	$memo = $v;
	return $memo;
}

// Une commande payée, terminée, annulée ou remboursée : les ventes se recomptent.
foreach ( array( 'woocommerce_order_status_changed', 'woocommerce_order_refunded' ) as $er_tdb_crochet ) {
	add_action( $er_tdb_crochet, fn() => delete_transient( 'er_tdb_ventes_' . wp_date( 'Ymd' ) ) );
}
unset( $er_tdb_crochet );
