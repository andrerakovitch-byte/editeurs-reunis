<?php
/**
 * L'assistant du back-office (19 déc. 2026) : le moteur, sans WordPress ni réseau, pour qu'on puisse l'éprouver.
 *
 * Une conversation est un tableau :
 *   messages : l'échange tel que l'API de Claude le veut (rôles user et assistant, blocs de contenu), renvoyé tel quel ;
 *   vue      : ce qu'on montre (moi, lui, étapes, objets, actions, erreurs), qu'on ajoute au fil de l'eau ;
 *   attente  : les écritures proposées, en attente d'un « oui » ou d'un « non » ;
 *   etat     : pret (à la personne de parler), en_cours (un pas de plus à faire), attend (une confirmation), erreur.
 *
 * Un « pas » est un appel à l'API : on y lit la réponse, on fait les lectures demandées (chercher un livre, lire les
 * commandes) et on prépare, sans les faire, les écritures (un brouillon, une commande terminée, des fiches
 * complétées) : elles attendent la confirmation de la personne. Le navigateur enchaîne les pas tant qu'il en reste ;
 * chaque requête reste courte, et la conversation reprend où elle en était si l'on quitte la page.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_IA_TOURS_MAX = 40;

/**
 * Une conversation vide.
 *
 * @return array
 */
function er_ia_nouvelle() {
	return array(
		'messages' => array(),
		'vue'      => array(),
		'attente'  => array(),
		'etat'     => 'pret',
		'tours'    => 0,
		'cout'     => 0.0,
		'espace'   => '',
		'dernier'  => '',
	);
}

/**
 * Les tarifs, en dollars par million de jetons (docs.claude.com, 19 déc. 2026) : entrée, sortie, cache lu, cache écrit.
 *
 * @param string $modele Le modèle.
 * @return float[]
 */
function er_ia_tarif( $modele ) {
	$tarifs = array(
		'claude-opus-5-5'   => array( 4.0, 20.0, 0.20, 5.0 ),
		'claude-sonnet-5-5' => array( 2.0, 10.0, 0.10, 2.5 ),
		'claude-haiku-5-5'  => array( 0.10, 0.50, 0.01, 0.125 ),
	);
	// L'API répond parfois avec un nom daté (« claude-opus-5-5-20261101 ») : on prend le tarif de la famille.
	foreach ( $tarifs as $nom => $tarif ) {
		if ( 0 === strpos( (string) $modele, $nom ) ) {
			return $tarif;
		}
	}
	return $tarifs['claude-opus-5-5'];
}

/**
 * Ce qu'un appel a coûté, en dollars : les jetons, plus 10 $ les mille recherches sur le web (la lecture d'une page
 * ne coûte que ses jetons).
 *
 * @param array  $usage  Le relevé de l'API (usage).
 * @param string $modele Le modèle.
 * @return float
 */
function er_ia_cout( $usage, $modele ) {
	list( $entree, $sortie, $lu, $ecrit ) = er_ia_tarif( $modele );
	$jetons = (int) ( $usage['input_tokens'] ?? 0 ) * $entree
		+ (int) ( $usage['output_tokens'] ?? 0 ) * $sortie
		+ (int) ( $usage['cache_read_input_tokens'] ?? 0 ) * $lu
		+ (int) ( $usage['cache_creation_input_tokens'] ?? 0 ) * $ecrit;
	$recherches = (int) ( $usage['server_tool_use']['web_search_requests'] ?? 0 );
	return $jetons / 1000000 + $recherches * 0.01;
}

/* La vue ----------------------------------------------------------------------------------------------------------- */

/**
 * Ajoute une étape (« A lu les commandes à préparer ») au groupe d'étapes en cours, ou en ouvre un.
 *
 * @param array  $conv  La conversation.
 * @param string $texte L'étape.
 * @return array
 */
function er_ia_etape( $conv, $texte ) {
	$texte = trim( (string) $texte );
	if ( '' === $texte ) {
		return $conv;
	}
	$dernier = count( $conv['vue'] ) - 1;
	if ( $dernier >= 0 && 'etapes' === $conv['vue'][ $dernier ]['type'] ) {
		$conv['vue'][ $dernier ]['liste'][] = $texte;
	} else {
		$conv['vue'][] = array(
			'type'  => 'etapes',
			'liste' => array( $texte ),
		);
	}
	return $conv;
}

/**
 * Ajoute du texte de l'assistant, avec ses sources (les citations de la recherche sur le web) ; deux blocs de texte
 * qui se suivent forment un seul paragraphe de vue.
 *
 * @param array  $conv      La conversation.
 * @param string $texte     Le texte (Markdown simple).
 * @param array  $citations Les citations du bloc.
 * @return array
 */
function er_ia_lui( $conv, $texte, $citations = array() ) {
	$sources = array();
	foreach ( (array) $citations as $c ) {
		$adresse = (string) ( $c['url'] ?? '' );
		if ( '' !== $adresse && preg_match( '#^https?://#i', $adresse ) ) {
			$sources[ $adresse ] = (string) ( $c['title'] ?? '' );
		}
	}
	$dernier = count( $conv['vue'] ) - 1;
	if ( $dernier >= 0 && 'lui' === $conv['vue'][ $dernier ]['type'] ) {
		$conv['vue'][ $dernier ]['texte']  .= $texte;
		$conv['vue'][ $dernier ]['sources'] = array_merge( $conv['vue'][ $dernier ]['sources'], $sources );
	} elseif ( '' !== trim( (string) $texte ) ) {
		$conv['vue'][] = array(
			'type'    => 'lui',
			'texte'   => (string) $texte,
			'sources' => $sources,
		);
	}
	return $conv;
}

/**
 * Une erreur dans la vue : elle remplace celle d'avant, s'il y en avait une au bout.
 *
 * @param array  $conv  La conversation.
 * @param string $texte Le message.
 * @param bool   $reprendre Peut-on réessayer ?
 * @return array
 */
function er_ia_erreur( $conv, $texte, $reprendre = true ) {
	$dernier = count( $conv['vue'] ) - 1;
	if ( $dernier >= 0 && 'erreur' === $conv['vue'][ $dernier ]['type'] ) {
		array_pop( $conv['vue'] );
	}
	$conv['vue'][] = array(
		'type'      => 'erreur',
		'texte'     => (string) $texte,
		'reprendre' => (bool) $reprendre,
	);
	return $conv;
}

/**
 * Retrouve une action de la vue par son identifiant (celui de l'appel d'outil).
 *
 * @param array  $conv La conversation.
 * @param string $id   L'identifiant.
 * @return int|null Sa place dans la vue.
 */
function er_ia_action_place( $conv, $id ) {
	foreach ( $conv['vue'] as $i => $item ) {
		if ( 'action' === $item['type'] && $item['id'] === $id ) {
			return $i;
		}
	}
	return null;
}

/* Les messages ----------------------------------------------------------------------------------------------------- */

/**
 * Un résultat d'outil, au format de l'API.
 *
 * @param string       $id      L'appel.
 * @param string|array $contenu Le résultat (un tableau devient du JSON).
 * @param bool         $erreur  Est-ce une erreur ?
 * @return array
 */
function er_ia_resultat( $id, $contenu, $erreur = false ) {
	$bloc = array(
		'type'        => 'tool_result',
		'tool_use_id' => (string) $id,
		'content'     => is_string( $contenu ) ? $contenu : (string) wp_json_encode( $contenu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
	);
	if ( $erreur ) {
		$bloc['is_error'] = true;
	}
	return $bloc;
}

/**
 * Ajoute des blocs à la fin de l'échange, côté personne : au dernier message s'il est déjà le sien (après une erreur,
 * par exemple), dans un nouveau sinon.
 *
 * @param array $conv  La conversation.
 * @param array $blocs Les blocs.
 * @return array
 */
function er_ia_cote_personne( $conv, $blocs ) {
	if ( ! $blocs ) {
		return $conv;
	}
	$dernier = count( $conv['messages'] ) - 1;
	if ( $dernier >= 0 && 'user' === $conv['messages'][ $dernier ]['role'] ) {
		$conv['messages'][ $dernier ]['content'] = array_merge( (array) $conv['messages'][ $dernier ]['content'], $blocs );
	} else {
		$conv['messages'][] = array(
			'role'    => 'user',
			'content' => $blocs,
		);
	}
	return $conv;
}

/**
 * Les résultats d'un tour d'outils, dans l'ordre des appels, une fois tout décidé.
 *
 * @param array $attente L'attente : ordre, resultats (id => bloc).
 * @return array
 */
function er_ia_resultats_du_tour( $attente ) {
	$blocs = array();
	foreach ( (array) ( $attente['ordre'] ?? array() ) as $id ) {
		if ( isset( $attente['resultats'][ $id ] ) ) {
			$blocs[] = $attente['resultats'][ $id ];
		}
	}
	return $blocs;
}

/**
 * La personne écrit : son texte, la page où elle est (pour l'assistant seulement), ses pièces jointes. Si des
 * écritures attendaient sa confirmation, elle ne les a pas confirmées : elles tombent.
 *
 * @param array  $conv     La conversation.
 * @param string $texte    Ce qu'elle écrit.
 * @param string $contexte La page, l'heure (une ligne, pour l'assistant).
 * @param array  $pieces   Les pièces : nom, type (image/jpeg… ou application/pdf), donnees (base64).
 * @return array
 */
function er_ia_ecrire( $conv, $texte, $contexte = '', $pieces = array() ) {
	$blocs = array();
	if ( 'attend' === $conv['etat'] && $conv['attente'] ) {
		foreach ( array_keys( (array) $conv['attente']['actions'] ) as $id ) {
			$conv['attente']['resultats'][ $id ] = er_ia_resultat( $id, 'La personne n’a pas confirmé cette action : elle a écrit autre chose à la place (son message suit). Rien n’a été fait.' );
			$place                               = er_ia_action_place( $conv, $id );
			if ( null !== $place ) {
				$conv['vue'][ $place ]['etat'] = 'annulee';
			}
		}
		$blocs           = er_ia_resultats_du_tour( $conv['attente'] );
		$conv['attente'] = array();
	}
	if ( '' !== trim( (string) $contexte ) ) {
		$blocs[] = array(
			'type' => 'text',
			'text' => '<contexte>' . trim( (string) $contexte ) . '</contexte>',
		);
	}
	$noms = array();
	foreach ( (array) $pieces as $piece ) {
		$type = (string) ( $piece['type'] ?? '' );
		if ( 'application/pdf' === $type ) {
			$blocs[] = array(
				'type'   => 'document',
				'source' => array(
					'type'       => 'base64',
					'media_type' => 'application/pdf',
					'data'       => (string) $piece['donnees'],
				),
			);
		} elseif ( in_array( $type, array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ), true ) ) {
			$blocs[] = array(
				'type'   => 'image',
				'source' => array(
					'type'       => 'base64',
					'media_type' => $type,
					'data'       => (string) $piece['donnees'],
				),
			);
		} else {
			continue;
		}
		$noms[] = (string) ( $piece['nom'] ?? '' );
	}
	$blocs[] = array(
		'type' => 'text',
		'text' => (string) $texte,
	);
	$conv          = er_ia_cote_personne( $conv, $blocs );
	$conv['vue'][] = array(
		'type'   => 'moi',
		'texte'  => (string) $texte,
		'pieces' => $noms,
	);
	$conv['etat']  = 'en_cours';
	$conv['tours'] = 0;
	return $conv;
}

/**
 * Les messages tels qu'on les envoie : un objet vide reste un objet (PHP en ferait un tableau, que l'API refuse), et
 * le dernier bloc de la personne porte la marque du cache (l'échange déjà lu ne se paie presque plus).
 *
 * @param array $messages Les messages.
 * @return array
 */
function er_ia_messages_a_envoyer( $messages ) {
	foreach ( $messages as $i => $message ) {
		if ( ! is_array( $message['content'] ) ) {
			continue;
		}
		foreach ( $message['content'] as $j => $bloc ) {
			if ( in_array( $bloc['type'] ?? '', array( 'tool_use', 'server_tool_use' ), true ) && empty( $bloc['input'] ) ) {
				$messages[ $i ]['content'][ $j ]['input'] = new stdClass();
			}
		}
	}
	$dernier = count( $messages ) - 1;
	if ( $dernier >= 0 && 'user' === $messages[ $dernier ]['role'] && is_array( $messages[ $dernier ]['content'] ) && $messages[ $dernier ]['content'] ) {
		$k = count( $messages[ $dernier ]['content'] ) - 1;
		$messages[ $dernier ]['content'][ $k ]['cache_control'] = array( 'type' => 'ephemeral' );
	}
	return $messages;
}

/**
 * La requête d'un pas.
 *
 * @param array  $conv    La conversation.
 * @param string $modele  Le modèle.
 * @param string $systeme Les consignes.
 * @param array  $outils  Les outils (au format de l'API).
 * @param string $effort  low, medium ou high.
 * @return array
 */
function er_ia_requete( $conv, $modele, $systeme, $outils, $effort = 'medium' ) {
	return array(
		'model'         => $modele,
		'max_tokens'    => 8000,
		'system'        => array(
			array(
				'type'          => 'text',
				'text'          => $systeme,
				'cache_control' => array( 'type' => 'ephemeral' ),
			),
		),
		'tools'         => array_values( $outils ),
		'messages'      => er_ia_messages_a_envoyer( $conv['messages'] ),
		'thinking'      => array( 'type' => 'adaptive' ),
		'output_config' => array( 'effort' => $effort ),
	);
}

/**
 * Ce qu'une recherche ou une lecture sur le web dit d'elle-même, en étape.
 *
 * @param array $bloc Le bloc server_tool_use.
 * @return string
 */
function er_ia_etape_web( $bloc ) {
	$entree = (array) ( $bloc['input'] ?? array() );
	if ( 'web_search' === ( $bloc['name'] ?? '' ) ) {
		/* translators: %s : ce qui a été cherché. */
		return sprintf( __( 'A cherché sur le web : « %s »', 'er-librairie' ), trim( (string) ( $entree['query'] ?? '' ) ) );
	}
	if ( 'web_fetch' === ( $bloc['name'] ?? '' ) ) {
		$hote = (string) wp_parse_url( (string) ( $entree['url'] ?? '' ), PHP_URL_HOST );
		/* translators: %s : le site. */
		return sprintf( __( 'A lu une page de %s', 'er-librairie' ), preg_replace( '/^www\./', '', $hote ) );
	}
	return '';
}

/**
 * Un pas : un appel à l'API, puis les lectures demandées ; les écritures attendent.
 *
 * @param array    $conv    La conversation (etat en_cours).
 * @param array    $requete La requête (er_ia_requete()).
 * @param callable $appeler fn( array $requete ) : array( ok, corps, erreur ).
 * @param callable $outil   fn( string $nom, array $entree ) : array( genre, ... ) — lecture : contenu, etape, objets ;
 *                          action : carte ; erreur : texte.
 * @return array
 */
function er_ia_pas( $conv, $requete, $appeler, $outil ) {
	if ( 'en_cours' !== $conv['etat'] ) {
		return $conv;
	}
	if ( $conv['tours'] >= ER_IA_TOURS_MAX ) {
		$conv         = er_ia_erreur( $conv, __( 'J’ai fait beaucoup d’étapes sans aboutir : je m’arrête là. Dis-moi comment continuer.', 'er-librairie' ), false );
		$conv['etat'] = 'pret';
		return $conv;
	}
	$reponse = call_user_func( $appeler, $requete );
	if ( empty( $reponse['ok'] ) ) {
		$conv         = er_ia_erreur( $conv, (string) ( $reponse['erreur'] ?? __( 'L’assistant ne répond pas.', 'er-librairie' ) ) );
		$conv['etat'] = 'erreur';
		return $conv;
	}
	$corps = (array) $reponse['corps'];
	++$conv['tours'];
	$conv['cout'] += er_ia_cout( (array) ( $corps['usage'] ?? array() ), (string) ( $corps['model'] ?? $requete['model'] ) );
	$contenu       = array_values( (array) ( $corps['content'] ?? array() ) );
	// Une erreur qui avait interrompu la conversation s'efface quand elle repart.
	$fin = count( $conv['vue'] ) - 1;
	if ( $fin >= 0 && 'erreur' === $conv['vue'][ $fin ]['type'] ) {
		array_pop( $conv['vue'] );
	}
	$conv['messages'][] = array(
		'role'    => 'assistant',
		'content' => $contenu,
	);

	$appels = array();
	foreach ( $contenu as $bloc ) {
		$type = $bloc['type'] ?? '';
		if ( 'text' === $type ) {
			$conv = er_ia_lui( $conv, (string) $bloc['text'], (array) ( $bloc['citations'] ?? array() ) );
		} elseif ( 'server_tool_use' === $type ) {
			$conv = er_ia_etape( $conv, er_ia_etape_web( $bloc ) );
		} elseif ( 'tool_use' === $type ) {
			$appels[] = $bloc;
		}
	}

	$arret = (string) ( $corps['stop_reason'] ?? 'end_turn' );
	if ( 'pause_turn' === $arret ) {
		return $conv;
	}
	if ( 'tool_use' !== $arret || ! $appels ) {
		if ( 'max_tokens' === $arret ) {
			$conv = er_ia_lui( $conv, "\n\n" . __( '[Réponse coupée : elle était trop longue. Demande-moi la suite.]', 'er-librairie' ) );
		} elseif ( 'refusal' === $arret ) {
			$conv = er_ia_erreur( $conv, __( 'L’assistant n’a pas voulu répondre à cette demande.', 'er-librairie' ), false );
		}
		$conv['etat'] = 'pret';
		return $conv;
	}

	$attente = array(
		'ordre'     => array(),
		'resultats' => array(),
		'actions'   => array(),
	);
	foreach ( $appels as $appel ) {
		$id                 = (string) $appel['id'];
		$nom                = (string) $appel['name'];
		$entree             = (array) ( $appel['input'] ?? array() );
		$attente['ordre'][] = $id;
		$r                  = (array) call_user_func( $outil, $nom, $entree );
		$genre              = $r['genre'] ?? 'erreur';
		if ( 'action' === $genre ) {
			$attente['actions'][ $id ] = array(
				'outil'  => $nom,
				'entree' => $entree,
			);
			$conv['vue'][]             = array_merge(
				(array) $r['carte'],
				array(
					'type' => 'action',
					'id'   => $id,
					'etat' => 'attente',
				)
			);
		} elseif ( 'lecture' === $genre ) {
			$attente['resultats'][ $id ] = er_ia_resultat( $id, $r['contenu'] ?? '' );
			$conv                        = er_ia_etape( $conv, (string) ( $r['etape'] ?? '' ) );
			if ( ! empty( $r['objets'] ) ) {
				$conv['vue'][] = array(
					'type'  => 'objets',
					'liste' => array_values( (array) $r['objets'] ),
				);
			}
			if ( '' === $conv['espace'] && ! empty( $r['espace'] ) ) {
				$conv['espace'] = (string) $r['espace'];
			}
		} else {
			$attente['resultats'][ $id ] = er_ia_resultat( $id, (string) ( $r['texte'] ?? __( 'Outil inconnu.', 'er-librairie' ) ), true );
		}
	}
	if ( $attente['actions'] ) {
		$conv['attente'] = $attente;
		$conv['etat']    = 'attend';
		return $conv;
	}
	$conv = er_ia_cote_personne( $conv, er_ia_resultats_du_tour( $attente ) );
	return $conv;
}

/**
 * La personne répond à une action proposée : oui (on la fait), non (on n'y touche pas). Quand tout est décidé,
 * l'assistant reprend.
 *
 * @param array    $conv    La conversation (etat attend).
 * @param string   $id      L'action.
 * @param bool     $oui     Confirmée ?
 * @param callable $faire   fn( string $nom, array $entree ) : array( ok, texte (pour l'assistant), resultat (pour la
 *                          vue : texte, lien, lien_texte), dernier ).
 * @return array
 */
function er_ia_decider( $conv, $id, $oui, $faire ) {
	if ( 'attend' !== $conv['etat'] || ! isset( $conv['attente']['actions'][ $id ] ) ) {
		return $conv;
	}
	$action = $conv['attente']['actions'][ $id ];
	$place  = er_ia_action_place( $conv, $id );
	if ( $oui ) {
		$r = (array) call_user_func( $faire, $action['outil'], (array) $action['entree'] );
		$ok = ! empty( $r['ok'] );
		$conv['attente']['resultats'][ $id ] = er_ia_resultat( $id, (string) ( $r['texte'] ?? '' ), ! $ok );
		if ( null !== $place ) {
			$conv['vue'][ $place ]['etat']     = $ok ? 'faite' : 'echec';
			$conv['vue'][ $place ]['resultat'] = (array) ( $r['resultat'] ?? array() );
		}
		if ( $ok && ! empty( $r['dernier'] ) ) {
			$conv['dernier'] = (string) $r['dernier'];
		}
	} else {
		$conv['attente']['resultats'][ $id ] = er_ia_resultat( $id, 'La personne a refusé : rien n’a été fait. Ne recommence pas sans qu’elle te le demande.' );
		if ( null !== $place ) {
			$conv['vue'][ $place ]['etat'] = 'refusee';
		}
	}
	unset( $conv['attente']['actions'][ $id ] );
	if ( ! $conv['attente']['actions'] ) {
		$conv            = er_ia_cote_personne( $conv, er_ia_resultats_du_tour( $conv['attente'] ) );
		$conv['attente'] = array();
		$conv['etat']    = 'en_cours';
		$conv['tours']   = 0;
	}
	return $conv;
}

/* Le texte --------------------------------------------------------------------------------------------------------- */

/**
 * Le Markdown simple de l'assistant, en HTML sûr : paragraphes, listes, tableaux, gras, liens, code. L'italique
 * (les titres de livres) devient de l'Inter demi-gras, droite : l'Inter n'est jamais en italique dans le back-office.
 *
 * @param string $texte Le texte.
 * @return string
 */
function er_ia_html( $texte ) {
	$texte  = str_replace( array( "\r\n", "\r" ), "\n", trim( (string) $texte ) );
	$lignes = explode( "\n", $texte );
	$html   = '';
	$n      = count( $lignes );
	for ( $i = 0; $i < $n; ) {
		$ligne = $lignes[ $i ];
		if ( '' === trim( $ligne ) ) {
			++$i;
			continue;
		}
		if ( preg_match( '/^\s*[-*•]\s+/', $ligne ) || preg_match( '/^\s*\d+[.)]\s+/', $ligne ) ) {
			$ordonnee = (bool) preg_match( '/^\s*\d+[.)]\s+/', $ligne );
			$motif    = $ordonnee ? '/^\s*\d+[.)]\s+/' : '/^\s*[-*•]\s+/';
			$items    = array();
			while ( $i < $n && preg_match( $motif, $lignes[ $i ] ) ) {
				$items[] = '<li>' . er_ia_en_ligne( preg_replace( $motif, '', $lignes[ $i ] ) ) . '</li>';
				++$i;
			}
			$html .= $ordonnee ? '<ol>' . implode( '', $items ) . '</ol>' : '<ul>' . implode( '', $items ) . '</ul>';
			continue;
		}
		if ( 0 === strpos( ltrim( $ligne ), '|' ) ) {
			$rangs = array();
			while ( $i < $n && 0 === strpos( ltrim( $lignes[ $i ] ), '|' ) ) {
				$cases = array_map( 'trim', explode( '|', trim( trim( $lignes[ $i ] ), '|' ) ) );
				if ( ! preg_match( '/^[\s|:\-]+$/', $lignes[ $i ] ) ) {
					$rangs[] = $cases;
				}
				++$i;
			}
			$html .= '<table class="ia-tableau">';
			foreach ( $rangs as $k => $cases ) {
				$balise = 0 === $k ? 'th' : 'td';
				$html  .= '<tr>' . implode( '', array_map( fn( $c ) => "<$balise>" . er_ia_en_ligne( $c ) . "</$balise>", $cases ) ) . '</tr>';
			}
			$html .= '</table>';
			continue;
		}
		if ( preg_match( '/^\s*#{1,6}\s+(.*)$/', $ligne, $m ) ) {
			$html .= '<p class="ia-intertitre">' . er_ia_en_ligne( $m[1] ) . '</p>';
			++$i;
			continue;
		}
		if ( preg_match( '/^\s*>\s?(.*)$/', $ligne ) ) {
			$cites = array();
			while ( $i < $n && preg_match( '/^\s*>\s?(.*)$/', $lignes[ $i ], $m ) ) {
				$cites[] = er_ia_en_ligne( $m[1] );
				++$i;
			}
			$html .= '<blockquote>' . implode( '<br>', $cites ) . '</blockquote>';
			continue;
		}
		$para = array();
		while ( $i < $n && '' !== trim( $lignes[ $i ] ) && ! preg_match( '/^\s*([-*•]\s|\d+[.)]\s|#{1,6}\s|>|\|)/', $lignes[ $i ] ) ) {
			$para[] = er_ia_en_ligne( $lignes[ $i ] );
			++$i;
		}
		if ( ! $para ) {
			$para[] = er_ia_en_ligne( $lignes[ $i ] );
			++$i;
		}
		$html .= '<p>' . implode( '<br>', $para ) . '</p>';
	}
	return $html;
}

/**
 * Le Markdown d'une ligne : code, liens, gras, italique (en demi-gras droit).
 *
 * @param string $texte La ligne.
 * @return string
 */
function er_ia_en_ligne( $texte ) {
	$codes = array();
	$texte = preg_replace_callback(
		'/`([^`]+)`/',
		function ( $m ) use ( &$codes ) {
			$codes[] = '<code>' . htmlspecialchars( $m[1], ENT_QUOTES, 'UTF-8' ) . '</code>';
			return "\x01" . ( count( $codes ) - 1 ) . "\x01";
		},
		(string) $texte
	);
	$liens = array();
	$texte = preg_replace_callback(
		'/\[([^\]]+)\]\(([^)\s]+)\)/',
		function ( $m ) use ( &$liens ) {
			$adresse = $m[2];
			$dehors  = (bool) preg_match( '#^https?://#i', $adresse );
			if ( ! $dehors && ! preg_match( '#^/[^/]#', $adresse ) ) {
				return $m[1];
			}
			$interne = 0 === strpos( $adresse, admin_url() ) || ! $dehors;
			$liens[] = '<a href="' . htmlspecialchars( $adresse, ENT_QUOTES, 'UTF-8' ) . '"' . ( $interne ? '' : ' target="_blank" rel="noopener"' ) . '>'
				. er_ia_emphase( htmlspecialchars( $m[1], ENT_QUOTES, 'UTF-8' ) ) . '</a>';
			return "\x02" . ( count( $liens ) - 1 ) . "\x02";
		},
		$texte
	);
	$texte = er_ia_emphase( htmlspecialchars( $texte, ENT_QUOTES, 'UTF-8' ) );
	$texte = preg_replace_callback( "/\x02(\d+)\x02/", fn( $m ) => $liens[ (int) $m[1] ], $texte );
	return preg_replace_callback( "/\x01(\d+)\x01/", fn( $m ) => $codes[ (int) $m[1] ], $texte );
}

/**
 * Le gras et l'italique d'un texte déjà échappé.
 *
 * @param string $texte Le texte échappé.
 * @return string
 */
function er_ia_emphase( $texte ) {
	$texte = preg_replace( '/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong>$1</strong>', $texte );
	$texte = preg_replace( '/(?<![\w*])\*(?=\S)([^*]+?)(?<=\S)\*(?![\w*])/u', '<span class="ia-livre">$1</span>', $texte );
	return preg_replace( '/(?<![\w_])_(?=\S)([^_]+?)(?<=\S)_(?![\w_])/u', '<span class="ia-livre">$1</span>', $texte );
}

/**
 * La vue prête à montrer : le texte de l'assistant en HTML, les sources en liens.
 *
 * @param array $vue La vue.
 * @return array
 */
function er_ia_vue_a_montrer( $vue ) {
	$sortie = array();
	foreach ( $vue as $item ) {
		if ( 'lui' === $item['type'] ) {
			$sources = array();
			foreach ( (array) $item['sources'] as $adresse => $titre ) {
				$hote      = preg_replace( '/^www\./', '', (string) wp_parse_url( (string) $adresse, PHP_URL_HOST ) );
				$sources[] = array(
					'adresse' => (string) $adresse,
					'hote'    => (string) $hote,
					'titre'   => (string) $titre,
				);
			}
			$sortie[] = array(
				'type'    => 'lui',
				'html'    => er_ia_html( $item['texte'] ),
				'sources' => $sources,
			);
		} elseif ( 'action' === $item['type'] && isset( $item['texte'] ) ) {
			$item['html'] = er_ia_html( (string) $item['texte'] );
			unset( $item['texte'] );
			$sortie[] = $item;
		} else {
			$sortie[] = $item;
		}
	}
	return $sortie;
}
