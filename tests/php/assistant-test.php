<?php
/**
 * L'assistant du back-office (er-librairie/inc/assistant) : le moteur, sans réseau. Un faux Claude répond ce qu'on
 * veut ; on vérifie ce que la conversation garde (l'échange pour l'API) et ce qu'elle montre (la vue).
 *
 * @package er-librairie
 */

/**
 * Un faux Claude : il rend, l'une après l'autre, les réponses qu'on lui donne, et garde les requêtes reçues.
 *
 * @param array $reponses Les réponses (corps de l'API), ou array( 'ok' => false, 'erreur' => … ).
 * @return callable
 */
function er_test_ia_claude( $reponses ) {
	$GLOBALS['er_test_ia_requetes'] = array();
	return function ( $requete ) use ( &$reponses ) {
		$GLOBALS['er_test_ia_requetes'][] = $requete;
		$r                                = array_shift( $reponses );
		return isset( $r['ok'] ) ? $r : array(
			'ok'    => true,
			'corps' => $r + array(
				'model' => 'claude-opus-5-5',
				'usage' => array(
					'input_tokens'  => 1000,
					'output_tokens' => 100,
				),
			),
		);
	};
}

/**
 * De faux outils : lire_commandes lit ; terminer_commande propose.
 *
 * @param string $nom    L'outil.
 * @param array  $entree Ses paramètres.
 * @return array
 */
function er_test_ia_outil( $nom, $entree ) {
	if ( 'lire_commandes' === $nom ) {
		return array(
			'genre'   => 'lecture',
			'contenu' => '[{"numero":"75"}]',
			'etape'   => 'A lu les commandes à préparer',
			'espace'  => 'boutique',
		);
	}
	if ( 'terminer_commande' === $nom ) {
		return array(
			'genre' => 'action',
			'carte' => array(
				'espace'    => 'boutique',
				'etiquette' => 'À confirmer',
				'titre'     => 'Passer la commande n° ' . $entree['id'] . ' en « Terminée »',
				'oui'       => 'Confirmer',
				'non'       => 'Annuler',
			),
		);
	}
	return array(
		'genre' => 'erreur',
		'texte' => 'Outil inconnu.',
	);
}

function er_test_ia_requete( $conv ) {
	return er_ia_requete( $conv, 'claude-opus-5-5', 'Consignes.', array() );
}

function test_assistant_une_reponse_simple() {
	$conv = er_ia_ecrire( er_ia_nouvelle(), 'Bonjour ?', 'Page : l’accueil.' );
	egal( 'en_cours', $conv['etat'], 'la demande part' );
	egal( 'text', $conv['messages'][0]['content'][0]['type'], 'le contexte d’abord' );
	egal( '<contexte>Page : l’accueil.</contexte>', $conv['messages'][0]['content'][0]['text'], 'le contexte, balisé' );
	egal( 'Bonjour ?', $conv['messages'][0]['content'][1]['text'], 'puis la demande' );

	$claude = er_test_ia_claude(
		array(
			array(
				'content'     => array(
					array(
						'type' => 'text',
						'text' => 'Bonjour.',
					),
				),
				'stop_reason' => 'end_turn',
			),
		)
	);
	$conv   = er_ia_pas( $conv, er_test_ia_requete( $conv ), $claude, 'er_test_ia_outil' );
	egal( 'pret', $conv['etat'], 'fini' );
	egal( array( 'moi', 'lui' ), array_column( $conv['vue'], 'type' ), 'la vue' );
	egal( 'assistant', $conv['messages'][1]['role'], 'la réponse gardée' );
	vrai( abs( $conv['cout'] - 0.006 ) < 1e-9, 'le coût : 1 000 jetons à 4 $, 100 à 20 $ le million' );
	$envoye = $GLOBALS['er_test_ia_requetes'][0];
	egal( array( 'type' => 'ephemeral' ), $envoye['messages'][0]['content'][1]['cache_control'], 'le cache sur le dernier bloc de la personne' );
	egal( array( 'type' => 'adaptive' ), $envoye['thinking'], 'la réflexion adaptative' );
}

function test_assistant_lit_puis_repond() {
	$conv   = er_ia_ecrire( er_ia_nouvelle(), 'Qu’est-ce qui reste à expédier ?' );
	$claude = er_test_ia_claude(
		array(
			array(
				'content'     => array(
					array(
						'type' => 'text',
						'text' => 'Je regarde.',
					),
					array(
						'type'  => 'tool_use',
						'id'    => 'outil_1',
						'name'  => 'lire_commandes',
						'input' => array( 'quelles' => 'a_preparer' ),
					),
				),
				'stop_reason' => 'tool_use',
			),
			array(
				'content'     => array(
					array(
						'type' => 'text',
						'text' => 'Une seule : la *n° 75*.',
					),
				),
				'stop_reason' => 'end_turn',
			),
		)
	);
	$conv   = er_ia_pas( $conv, er_test_ia_requete( $conv ), $claude, 'er_test_ia_outil' );
	egal( 'en_cours', $conv['etat'], 'une lecture : on continue' );
	egal( 'boutique', $conv['espace'], 'la couleur vient de la première lecture' );
	$dernier = end( $conv['messages'] );
	egal( 'tool_result', $dernier['content'][0]['type'], 'le résultat de la lecture repart' );
	egal( 'outil_1', $dernier['content'][0]['tool_use_id'], 'pour le bon appel' );
	egal( array( 'moi', 'lui', 'etapes' ), array_column( $conv['vue'], 'type' ), 'l’étape s’affiche' );

	$conv = er_ia_pas( $conv, er_test_ia_requete( $conv ), $claude, 'er_test_ia_outil' );
	egal( 'pret', $conv['etat'], 'puis il répond' );
	$vue = er_ia_vue_a_montrer( $conv['vue'] );
	egal( '<p>Une seule : la <span class="ia-livre">n° 75</span>.</p>', end( $vue )['html'], 'l’italique en demi-gras droit' );
}

function test_assistant_une_ecriture_attend_le_oui() {
	$conv   = er_ia_ecrire( er_ia_nouvelle(), 'Elle est partie, marque-la comme expédiée.' );
	$claude = er_test_ia_claude(
		array(
			array(
				'content'     => array(
					array(
						'type'  => 'tool_use',
						'id'    => 'a',
						'name'  => 'lire_commandes',
						'input' => array(),
					),
					array(
						'type'  => 'tool_use',
						'id'    => 'b',
						'name'  => 'terminer_commande',
						'input' => array( 'id' => 75 ),
					),
				),
				'stop_reason' => 'tool_use',
			),
		)
	);
	$conv   = er_ia_pas( $conv, er_test_ia_requete( $conv ), $claude, 'er_test_ia_outil' );
	egal( 'attend', $conv['etat'], 'on attend la personne' );
	egal( 'assistant', end( $conv['messages'] )['role'], 'rien ne repart avant sa réponse' );
	$carte = end( $conv['vue'] );
	egal( array( 'action', 'b', 'attente' ), array( $carte['type'], $carte['id'], $carte['etat'] ), 'la carte à confirmer' );

	$faits = array();
	$conv  = er_ia_decider(
		$conv,
		'b',
		true,
		function ( $nom, $entree ) use ( &$faits ) {
			$faits[] = array( $nom, $entree );
			return array(
				'ok'       => true,
				'texte'    => 'Commande terminée.',
				'resultat' => array( 'texte' => 'Commande n° 75 terminée.' ),
				'dernier'  => 'commande terminée',
			);
		}
	);
	egal( array( array( 'terminer_commande', array( 'id' => 75 ) ) ), $faits, 'fait après le oui, avec ses paramètres' );
	egal( 'en_cours', $conv['etat'], 'puis il reprend' );
	egal( 'commande terminée', $conv['dernier'], 'la liste dira ce qui a été fait' );
	$resultats = end( $conv['messages'] )['content'];
	egal( array( 'a', 'b' ), array_column( $resultats, 'tool_use_id' ), 'les deux résultats, dans l’ordre des appels' );
	egal( 'faite', end( $conv['vue'] )['etat'], 'la carte dit que c’est fait' );
}

function test_assistant_un_non_ou_un_autre_message() {
	$appel = array(
		'content'     => array(
			array(
				'type'  => 'tool_use',
				'id'    => 'b',
				'name'  => 'terminer_commande',
				'input' => array( 'id' => 75 ),
			),
		),
		'stop_reason' => 'tool_use',
	);
	$conv  = er_ia_ecrire( er_ia_nouvelle(), 'Termine la 75.' );
	$conv  = er_ia_pas( $conv, er_test_ia_requete( $conv ), er_test_ia_claude( array( $appel ) ), 'er_test_ia_outil' );
	$non   = er_ia_decider(
		$conv,
		'b',
		false,
		function () {
			throw new Exception( 'Rien ne doit être fait.' );
		}
	);
	egal( 'refusee', end( $non['vue'] )['etat'], 'non : la carte le dit' );
	vrai( false !== strpos( end( $non['messages'] )['content'][0]['content'], 'refusé' ), 'et l’assistant le sait' );

	$autre = er_ia_ecrire( $conv, 'Attends, plutôt la 76.' );
	egal( 'annulee', $autre['vue'][1]['etat'], 'écrire autre chose laisse la carte de côté' );
	$contenu = end( $autre['messages'] )['content'];
	egal( array( 'tool_result', 'text' ), array_column( $contenu, 'type' ), 'le résultat d’abord, puis le message' );
	egal( 'en_cours', $autre['etat'], 'et il repart' );
}

function test_assistant_erreur_puis_reprise() {
	$conv = er_ia_ecrire( er_ia_nouvelle(), 'Bonjour ?' );
	$conv = er_ia_pas(
		$conv,
		er_test_ia_requete( $conv ),
		er_test_ia_claude(
			array(
				array(
					'ok'     => false,
					'erreur' => 'Surchargé.',
				),
			)
		),
		'er_test_ia_outil'
	);
	egal( array( 'erreur', 'erreur' ), array( $conv['etat'], end( $conv['vue'] )['type'] ), 'l’erreur se montre' );
	egal( 1, count( $conv['messages'] ), 'rien n’est ajouté à l’échange' );
	$conv['etat'] = 'en_cours';
	$conv         = er_ia_pas(
		$conv,
		er_test_ia_requete( $conv ),
		er_test_ia_claude(
			array(
				array(
					'content'     => array(
						array(
							'type' => 'text',
							'text' => 'Bonjour.',
						),
					),
					'stop_reason' => 'end_turn',
				),
			)
		),
		'er_test_ia_outil'
	);
	egal( array( 'moi', 'lui' ), array_column( $conv['vue'], 'type' ), 'l’erreur s’efface quand ça repart' );
}

function test_assistant_pause_et_web() {
	$conv = er_ia_ecrire( er_ia_nouvelle(), 'Quand est paru ce livre ?' );
	$conv = er_ia_pas(
		$conv,
		er_test_ia_requete( $conv ),
		er_test_ia_claude(
			array(
				array(
					'content'     => array(
						array(
							'type'  => 'server_tool_use',
							'id'    => 'srv',
							'name'  => 'web_search',
							'input' => array( 'query' => 'Archipel du Goulag 1973' ),
						),
					),
					'stop_reason' => 'pause_turn',
				),
			)
		),
		'er_test_ia_outil'
	);
	egal( 'en_cours', $conv['etat'], 'une pause : un pas de plus' );
	egal( array( 'A cherché sur le web : « Archipel du Goulag 1973 »' ), end( $conv['vue'] )['liste'], 'la recherche en étape' );
}

function test_assistant_les_messages_envoyes() {
	$messages = er_ia_messages_a_envoyer(
		array(
			array(
				'role'    => 'assistant',
				'content' => array(
					array(
						'type'  => 'tool_use',
						'id'    => 'x',
						'name'  => 'ventes',
						'input' => array(),
					),
				),
			),
		)
	);
	vrai( $messages[0]['content'][0]['input'] instanceof stdClass, 'un objet vide reste un objet ({} et non [])' );
	vrai( ! isset( $messages[0]['content'][0]['cache_control'] ), 'pas de marque du cache sur un message de l’assistant' );
}

function test_assistant_le_texte() {
	egal( '<p>Un <strong>mot</strong> et &lt;script&gt;.</p>', er_ia_html( 'Un **mot** et <script>.' ), 'échappé' );
	egal( '<ul><li>un</li><li>deux</li></ul>', er_ia_html( "- un\n- deux" ), 'une liste' );
	egal( '<ol><li>un</li><li>deux</li></ol>', er_ia_html( "1. un\n2. deux" ), 'une liste numérotée' );
	egal( '<p>ligne une<br>ligne deux</p><p>autre</p>', er_ia_html( "ligne une\nligne deux\n\nautre" ), 'les paragraphes' );
	egal( '<p><a href="https://bnf.fr/x?a=1&amp;b=2" target="_blank" rel="noopener">la BnF</a></p>', er_ia_html( '[la BnF](https://bnf.fr/x?a=1&b=2)' ), 'un lien dehors' );
	egal( '<p><a href="/wp-admin/post.php?post=3">la fiche</a></p>', er_ia_html( '[la fiche](/wp-admin/post.php?post=3)' ), 'un lien du back-office' );
	egal( '<p>piège</p>', er_ia_html( '[piège](javascript:alert)' ), 'pas de javascript:' );
	egal( '<p><strong>Attention</strong> : deux lignes<br>qui se suivent</p>', er_ia_html( "**Attention** : deux lignes\nqui se suivent" ), 'du gras en tête de ligne n’est pas une liste' );
	egal( '<table class="ia-tableau"><tr><th>Livre</th><th>Année</th></tr><tr><td>Août 14</td><td>1971</td></tr></table>', er_ia_html( "| Livre | Année |\n|---|---|\n| Août 14 | 1971 |" ), 'un tableau' );
	egal( '<p>la clé er_annee reste</p>', er_ia_html( 'la clé er_annee reste' ), 'un mot_composé n’est pas de l’italique' );
}

function test_assistant_les_fiches() {
	vrai( er_ia_isbn_valide( '9782213025995' ), 'un ISBN-13 juste' );
	vrai( ! er_ia_isbn_valide( '9782213025996' ), 'un ISBN-13 faux' );
	vrai( er_ia_isbn_valide( '080442957X' ), 'un ISBN-10 en X' );
	egal( '1973', er_ia_valeur_livre( 'annee', '1973' ), 'une année' );
	egal( null, er_ia_valeur_livre( 'annee', 'vers 1973' ), 'pas une année' );
	egal( '9782213025995', er_ia_valeur_livre( 'isbn', '978-2-213-02599-5' ), 'les tirets s’en vont' );
	egal( null, er_ia_valeur_livre( 'pages', '0' ), 'pas zéro page' );
}

function test_assistant_le_brouillon_en_blocs() {
	egal(
		"<!-- wp:paragraph -->\n<p>Lundi, <em>La Roue rouge</em>.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:list -->\n<ul class=\"wp-block-list\"><li>un</li></ul>\n<!-- /wp:list -->",
		er_ia_blocs( "Lundi, *La Roue rouge*.\n\n- un" ),
		'des paragraphes et des listes de l’éditeur'
	);
	egal( 'Les fiches sans année', er_ia_titre_provisoire( 'Les fiches sans année' ), 'un titre court reste' );
	egal( 48, mb_strlen( er_ia_titre_provisoire( str_repeat( 'Complète les fiches ', 5 ) ) ) + 1, 'un long se coupe' );
	vrai( abs( er_ia_cout( array( 'server_tool_use' => array( 'web_search_requests' => 3 ) ), 'claude-sonnet-5-5-20261101' ) - 0.03 ) < 1e-9, 'trois recherches : 3 centimes ; un nom daté garde son tarif' );
}

/** Les images de BerdIAev : la première, ou une version versée après elle (WordPress ajoute « -2 », « -3 »…). */
function test_assistant_image_du_nom() {
	vrai( er_ia_image_du_nom( 'berdiaev-en-pied', 'berdiaev-en-pied' ), 'la première image' );
	vrai( er_ia_image_du_nom( 'berdiaev-en-pied-2', 'berdiaev-en-pied' ), 'une version versée après' );
	vrai( ! er_ia_image_du_nom( 'berdiaev-en-pied-petit', 'berdiaev-en-pied' ), 'pas une autre image' );
	vrai( ! er_ia_image_du_nom( 'berdiaev-portrait', 'berdiaev-en-pied' ), 'pas le portrait' );
}

/** Un livre à créer : ce qui tient, ce qu'on écarte. Un prix sans source ne passe pas. */
function test_assistant_creer_livre_valeurs() {
	list( $v, $s, $ecartes ) = er_ia_creation_valeurs(
		array(
			'titre'       => 'L’An II du nouveau monde',
			'auteurs'     => 'André Markowicz',
			'editeur'     => 'Mesures',
			'annee'       => '2026',
			'isbn'        => '978-2-213-02599-5',
			'prix'        => '27,00 €',
			'exemplaires' => 4,
			'sources'     => array(
				'prix' => 'https://exemple.fr/livre',
				'isbn' => 'pas une adresse',
			),
		)
	);
	egal( 'L’An II du nouveau monde', $v['titre'], 'le titre' );
	egal( 'André Markowicz', $v['auteurs'], 'l’auteur' );
	egal( '9782213025995', $v['isbn'], 'l’ISBN, en chiffres' );
	egal( '27.00', $v['prix'], 'le prix, avec sa source' );
	egal( 4, $v['exemplaires'], 'les exemplaires' );
	egal( array( 'prix' => 'https://exemple.fr/livre' ), $s, 'seules les vraies adresses restent' );
	egal( array(), $ecartes, 'rien d’écarté' );

	list( $v, , $ecartes ) = er_ia_creation_valeurs(
		array(
			'titre'       => 'Un livre',
			'isbn'        => '9782213025996',
			'prix'        => '12',
			'exemplaires' => -2,
		)
	);
	vrai( ! isset( $v['isbn'] ) && ! isset( $v['prix'] ) && ! isset( $v['exemplaires'] ), 'l’ISBN faux, le prix sans source, le stock négatif : écartés' );
	egal( 3, count( $ecartes ), 'et dits' );

	list( $v, , $ecartes ) = er_ia_creation_valeurs( array( 'titre' => '  ' ) );
	egal( array(), $v, 'sans titre, rien' );
	egal( array( 'il faut un titre' ), $ecartes, 'et on le dit' );
}

/** Les outils d'écriture : créer un livre et changer un stock en sont. */
function test_assistant_outils_livres() {
	$outils = er_ia_outils();
	egal( 'ecriture', $outils['creer_livre']['genre'], 'créer un livre est une écriture' );
	egal( 'ecriture', $outils['ajouter_exemplaires']['genre'], 'changer un stock aussi' );
	egal( array( 'titre' ), $outils['creer_livre']['schema']['required'], 'le titre seul est requis' );
}

/** La fiche d'un nouveau livre revient corrigée : les champs changés remplacent la proposition et sont « saisis ». */
function test_assistant_creer_livre_corrections() {
	$entree = er_ia_entree_corrigee(
		array(
			'titre'   => 'Un livre',
			'prix'    => '12',
			'sources' => array( 'prix' => 'https://exemple.fr/' ),
			'doutes'  => array( 'isbn' => 'Une seule source.' ),
		),
		array(
			'prix'        => '14,50',
			'pages'       => '312',
			'exemplaires' => '4',
			'inconnu'     => 'x',
			'auteurs'     => array( 'pas une valeur' ),
		),
		true
	);
	egal( '14,50', $entree['prix'], 'le prix corrigé' );
	egal( 4, $entree['exemplaires'], 'les exemplaires, en nombre' );
	vrai( ! isset( $entree['inconnu'] ) && ! isset( $entree['auteurs'] ), 'ni champ inconnu, ni valeur qui n’en est pas une' );
	egal( array( 'prix', 'pages', 'exemplaires' ), $entree['_saisis'], 'ce que la personne a saisi' );
	vrai( $entree['_publier'], 'mettre en vente' );

	list( $v, $s, $ecartes ) = er_ia_creation_valeurs( array_merge( $entree, array( 'prix' => '9' ) ) );
	egal( '9.00', $v['prix'], 'un prix saisi par la personne vaut sans source' );
	egal( array(), $s, 'et n’a plus la source de l’assistant' );
	egal( array(), $ecartes, 'rien d’écarté' );

	list( , , , $doutes ) = er_ia_creation_valeurs(
		array(
			'titre'      => 'Un livre',
			'doutes'     => array( 'isbn' => 'Une seule source.' ),
			'couverture' => 'http://exemple.fr/image.jpg',
		)
	);
	egal( array( 'isbn' => 'Une seule source.' ), $doutes, 'le doute reste tant qu’on n’a pas corrigé' );
	list( $v, , $ecartes ) = er_ia_creation_valeurs( array( 'titre' => 'Un livre', 'couverture' => 'http://exemple.fr/image.jpg' ) );
	vrai( ! isset( $v['couverture'] ) && 1 === count( $ecartes ), 'une couverture sans https est écartée' );
}
