<?php
/**
 * Une fiche d'auteur remplie pour l'essai (1er déc. 2026) : celle d'Alexandre Soljenitsyne, pour établir le dessin de
 * la page d'une personne sur la bêta (« rédige-la pour la version test, pour qu'on puisse établir le design », André).
 *
 * La présentation (le champ « Description »), les dates et la biographie, avec des faits établis ; pas de portrait
 * ni de photos, dont les droits restent à voir. Le code n'écrit que dans un champ vide, ou resté tel qu'il l'a laissé
 * (son empreinte) : ce que l'équipe saisit dans la fiche n'est jamais remplacé. Version 2 : la qualité (« Écrivain »)
 * et les rangées de livres de la biographie ([er_rangee], theme/inc/personne-b2.php). Version 3 : « Deux romans du
 * camp » (André, 1er déc. 2026). Une nouvelle version du texte
 * (ER_FICHES_ESSAI_VERSION) se pose au prochain passage, aux mêmes conditions.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_FICHES_ESSAI_VERSION = 3;

/**
 * Les fiches d'essai : le slug de l'auteur → ses champs (description, et les clés de er_auteur_champs()).
 *
 * @return array[]
 */
function er_fiches_essai() {
	$histoire = home_url( '/ymca-press/histoire/' );
	$centre   = home_url( '/centre-culturel/' );
	$bio      = array(
		'<h3>Les années de formation</h3>',
		'<p>Alexandre Issaïevitch Soljenitsyne naît le 11 décembre 1918 à Kislovodsk, dans le Caucase du Nord, quelques mois après la mort de son père. Élevé par sa mère à Rostov-sur-le-Don, il y étudie les mathématiques et la physique, et suit en même temps, par correspondance, des cours de lettres à Moscou.</p>',
		'<h3>La guerre et le camp</h3>',
		'<p>Mobilisé en 1941, il devient officier d’artillerie et fait la guerre jusqu’en Prusse-Orientale. En février 1945, il est arrêté sur le front : dans des lettres à un ami, il avait critiqué Staline. Condamné à huit ans de camp, il passe plusieurs années dans une <em>charachka</em>, une prison près de Moscou où des savants détenus travaillent pour l’État : ce sera <em>Le Premier Cercle</em>. Puis il est envoyé au camp d’Ekibastouz, au Kazakhstan : ce sera <em>Une journée d’Ivan Denissovitch</em>.</p>',
		'<p>Sa peine finie, en 1953, il est relégué « à perpétuité » au Kazakhstan, où il enseigne les mathématiques. Il y survit à un cancer, soigné à Tachkent : ce sera <em>Le Pavillon des cancéreux</em>. Libéré de la relégation en 1956, réhabilité l’année suivante, il s’installe à Riazan, enseigne, et écrit en secret.</p>',
		'[er_rangee titre="Deux romans du camp" livres="В круге первом|Le premier cercle|Один день Ивана Денисовича"]',
		'<h3>Une journée d’Ivan Denissovitch</h3>',
		'<p>En novembre 1962, avec l’accord de Khrouchtchev, la revue <em lang="ru">Новый мир</em>, que dirige Alexandre Tvardovski, publie <em>Une journée d’Ivan Denissovitch</em>. Pour la première fois, l’URSS lit le récit d’un camp, du lever au coucher d’un détenu.</p>',
		'<p>Le dégel ne dure pas. En 1965, le KGB saisit une partie de ses manuscrits ; ses romans ne paraissent plus qu’hors d’URSS, <em>Le Premier Cercle</em> et <em>Le Pavillon des cancéreux</em> en 1968. Exclu de l’Union des écrivains en 1969, il reçoit le prix Nobel de littérature en 1970 ; il ne va pas le chercher à Stockholm, de peur de ne pas pouvoir rentrer.</p>',
		'<h3>L’Archipel, chez YMCA-Press</h3>',
		'<p>En 1971, il confie à YMCA-Press, à Paris, <em>Août 14</em>, le premier « nœud » de <em>La Roue rouge</em>. À l’été 1973, le KGB met la main sur un exemplaire de <em>L’Archipel du Goulag</em> : il décide alors de faire paraître le livre. Le premier tome sort à Paris, en russe, chez YMCA-Press, le 28 décembre 1973 ; il a été composé en secret à l’imprimerie Béresniak.</p>',
		'<p>Six semaines plus tard, le 12 février 1974, il est arrêté à Moscou, déchu de sa nationalité, et expulsé le lendemain vers l’Allemagne de l’Ouest.</p>',
		'[er_rangee titre="L’Archipel" livres="Архипелаг ГУЛаг|L’Archipel du Goulag, cinquante ans après|Из под глыб"]',
		'<h3>L’exil</h3>',
		'<p>Après Zurich, il s’installe en 1976 à Cavendish, dans le Vermont, avec sa femme, Natalia, et leurs fils. Il y travaille à <em>La Roue rouge</em>, la révolution racontée jour par jour, « nœud » après « nœud ». En 1978, son discours de Harvard, <em>Le Déclin du courage</em>, déroute ceux qui voyaient en lui un dissident à l’occidentale.</p>',
		'<p>YMCA-Press publie ses œuvres complètes en russe, de 1978 à 1991, et il y dirige deux collections : l’une de recherches sur l’histoire russe récente, l’autre de mémoires.</p>',
		'[er_rangee titre="La Roue rouge" livres="Красное Колесо – Март Семнадцатого том 1|Journal de La Roue Rouge|La Roue rouge, chapitres choisis"]',
		'<h3>Le retour</h3>',
		'<p>Rétabli dans sa nationalité en 1990, il rentre en Russie en 1994, par Vladivostok, et traverse le pays en train jusqu’à Moscou. Il meurt à Moscou le 3 août 2008 ; il est enterré au monastère Donskoï. À Paris, le centre culturel ouvert en 2016 à côté de la librairie porte son nom.</p>',
	);
	return array(
		'alexandre-soljenitsyne' => array(
			'description'   => "Officier, prisonnier des camps, professeur de province, puis l’écrivain qui a fait connaître au monde le Goulag.\n\nYMCA-Press a publié en russe <em>L’Archipel du Goulag</em>, puis ses œuvres complètes ; le centre culturel porte son nom.",
			'er_qualite'    => 'Écrivain',
			'er_naissance'  => 'Kislovodsk, 11 décembre 1918',
			'er_deces'      => 'Moscou, 3 août 2008',
			'er_biographie' => implode( "\n\n", $bio ),
			'er_liens'      => implode(
				"\n",
				array(
					'Notre histoire : YMCA-Press et L’Archipel du Goulag | ' . $histoire,
					'Le centre culturel Alexandre Soljenitsyne | ' . $centre,
					'Le prix Nobel de littérature 1970 | https://www.nobelprize.org/prizes/literature/1970/solzhenitsyn/facts/',
				)
			),
		),
	);
}

/**
 * La personne d'un slug, dans la langue par défaut quand Polylang traduit les auteurs.
 *
 * @param string $slug Le slug.
 * @return WP_Term|null
 */
function er_fiche_essai_terme( $slug ) {
	$t = get_term_by( 'slug', $slug, 'auteur' );
	if ( $t && function_exists( 'pll_get_term' ) && function_exists( 'pll_default_language' ) ) {
		$fr = (int) pll_get_term( $t->term_id, pll_default_language() );
		if ( $fr && $fr !== (int) $t->term_id ) {
			$t = get_term( $fr, 'auteur' );
		}
	}
	return $t instanceof WP_Term ? $t : null;
}

/**
 * Pose une fiche d'essai : chaque champ vide, ou resté tel que ce code l'a laissé, prend son texte.
 *
 * @param string $slug   Le slug de l'auteur.
 * @param array  $champs Ses champs.
 * @return bool Vrai si la personne existe (la fiche est alors faite pour cette version).
 */
function er_fiche_essai_poser( $slug, $champs ) {
	$t = er_fiche_essai_terme( $slug );
	if ( ! $t ) {
		return false;
	}
	$empreintes = (array) get_term_meta( $t->term_id, 'er_essai_empreintes', true );
	foreach ( $champs as $cle => $valeur ) {
		$actuel = 'description' === $cle ? (string) $t->description : (string) get_term_meta( $t->term_id, $cle, true );
		$a_nous = isset( $empreintes[ $cle ] ) && md5( $actuel ) === $empreintes[ $cle ];
		if ( '' !== trim( $actuel ) && ! $a_nous ) {
			continue; // L'équipe l'a rempli : on n'y touche pas.
		}
		if ( 'description' === $cle ) {
			wp_update_term( $t->term_id, 'auteur', array( 'description' => $valeur ) );
			$t      = get_term( $t->term_id, 'auteur' );
			$ecrit  = (string) $t->description;
		} else {
			update_term_meta( $t->term_id, $cle, 'er_biographie' === $cle ? wp_kses_post( $valeur ) : $valeur );
			$ecrit = (string) get_term_meta( $t->term_id, $cle, true );
		}
		$empreintes[ $cle ] = md5( $ecrit );
	}
	update_term_meta( $t->term_id, 'er_essai_empreintes', $empreintes );
	return true;
}

add_action(
	'init',
	function () {
		if ( (int) get_option( 'er_fiches_essai_version' ) >= ER_FICHES_ESSAI_VERSION || get_transient( 'er_fiches_essai_verrou' ) ) {
			return;
		}
		set_transient( 'er_fiches_essai_verrou', 1, 60 );
		$faites = true;
		foreach ( er_fiches_essai() as $slug => $champs ) {
			$faites = er_fiche_essai_poser( $slug, $champs ) && $faites;
		}
		if ( $faites ) {
			update_option( 'er_fiches_essai_version', ER_FICHES_ESSAI_VERSION );
		}
		delete_transient( 'er_fiches_essai_verrou' );
	},
	60
);

// L'état des fiches d'essai, en lecture seule (?er_fiche=etat) : pour vérifier d'ici ce que le code a fait.
add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['er_fiche'] ) || 'etat' !== $_GET['er_fiche'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$etat = array();
		foreach ( array_keys( er_fiches_essai() ) as $slug ) {
			$brut = get_term_by( 'slug', $slug, 'auteur' );
			$t    = er_fiche_essai_terme( $slug );
			$etat[ $slug ] = array(
				'trouve'      => $brut ? (int) $brut->term_id : 0,
				'francais'    => $t ? (int) $t->term_id : 0,
				'description' => $t ? mb_strlen( (string) $t->description ) : null,
				'naissance'   => $t ? (string) get_term_meta( $t->term_id, 'er_naissance', true ) : null,
				'biographie'  => $t ? mb_strlen( (string) get_term_meta( $t->term_id, 'er_biographie', true ) ) : null,
				'empreintes'  => $t ? array_keys( (array) get_term_meta( $t->term_id, 'er_essai_empreintes', true ) ) : null,
			);
		}
		wp_send_json( array( 'version' => (int) get_option( 'er_fiches_essai_version' ), 'verrou' => (bool) get_transient( 'er_fiches_essai_verrou' ), 'fiches' => $etat ) );
	}
);
