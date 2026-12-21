<?php
/**
 * La bascule : le livre que désigne une ancienne adresse de Wix (plugin/er-librairie/inc/bascule.php). Les noms viennent
 * du plan du site de Wix (store-products-sitemap.xml, 847 adresses).
 *
 * @package editeurs-reunis
 */

/**
 * Des livres, par leurs clés, comme l'index de recherche les garde.
 *
 * @param array $livres Identifiant → array( titre, auteurs ).
 */
function er_test_livres_index( $livres ) {
	$cles = array();
	foreach ( $livres as $id => list( $titre, $auteurs ) ) {
		$cles[ $id ] = array(
			'titre'      => er_cle_recherche( $titre ),
			'tout'       => er_cle_recherche( $titre . ' ' . $auteurs ),
			'cyrillique' => (bool) preg_match( '/\p{Cyrillic}/u', $titre ),
		);
	}
	return $cles;
}

function test_bascule_le_titre_ouvre_le_nom_de_la_page() {
	$livres = er_test_livres_index(
		array(
			1 => array( 'Dieu et l’État', 'Michel Bakounine' ),
			2 => array( 'Dieu et l’homme, la foi et le doute', 'Antoine Bloom' ),
			3 => array( 'Dieu', 'Anonyme' ),
			4 => array( 'Смерть Андрея Белого (1880-1934)', '' ),
			5 => array( 'Святые Древней Руси', 'Георгий Федотов' ),
		)
	);
	egal( 1, er_bascule_livre( 'dieu-et-l-etat-bakounine', $livres ) );
	egal( 2, er_bascule_livre( 'dieu-et-l-homme-la-foi-et-le-doute-monseigneur-antoine-bloom', $livres ), 'le titre le plus long' );
	egal( 4, er_bascule_livre( 'смерть-андрея-белого-1880-1934', $livres ), 'en cyrillique' );
	egal( 5, er_bascule_livre( 'святые-древней-руси-георгий-фeдотов', $livres ), 'un « e » latin dans le nom russe' );
	egal( 0, er_bascule_livre( 'brisbane-evgueni-vodolazkine', $livres ) );
}

function test_bascule_deux_editions_et_les_doublons_de_wix() {
	$livres = er_test_livres_index(
		array(
			10 => array( 'Ce n’était que la peste', 'Ludmila Oulitskaïa' ),
			11 => array( 'L’Histoire de ma sœur', 'Michel Ossorguine' ),
			12 => array( 'Correspondance', 'Marina Tsvetaeva' ),
			13 => array( 'Correspondance', 'Anton Tchekhov' ),
		)
	);
	egal( 10, er_bascule_livre( 'ce-n-était-que-la-peste-ludmila-oulitskaïa-1', $livres ), '« -1 » : un doublon de Wix' );
	egal( 11, er_bascule_livre( 'l-histoire-de-ma-sœur-michel-ossorguine', $livres ) );
	egal( 13, er_bascule_livre( 'correspondance-anton-tchekhov', $livres ), 'à titre égal, l’auteur qui suit' );
}

function test_bascule_auteur_en_tete_fautes_de_frappe_et_langues() {
	$livres = er_test_livres_index(
		array(
			20 => array( 'L’expérience de la foi', 'Antoine Bloom' ),
			21 => array( 'La Sonate à Kreutzer', 'Léon Tolstoï' ),
			22 => array( 'Patriote', 'Alexeï Navalny' ),
			23 => array( 'Патриот', 'Алексей Навальный' ),
			24 => array( 'Les Russes blancs, contexte d’un exil forcé', 'Nicolas Zname' ),
			25 => array( 'Dostoïevski', 'Julia Kristeva' ),
		)
	);
	egal( 0, er_bascule_livre( 'село-степанчикого-и-др-рассказы-достоевский', $livres ), 'un nom d’auteur pris pour un titre, dans une autre écriture' );
	egal( 20, er_bascule_livre( 'monseigneur-antoine-bloom-l-expérience-de-la-foi', $livres ), 'l’auteur avant le titre' );
	egal( 21, er_bascule_livre( 'la-sonate-à-kreutzner-léon-tolstoï', $livres ), 'une faute de frappe' );
	egal( 22, er_bascule_livre( 'patriote-alexeï-navalny', $livres ), 'le livre en français pour un nom en lettres latines' );
	egal( 23, er_bascule_livre( 'патриот-алексей-навальный', $livres ), 'le livre en russe pour un nom en cyrillique' );
	egal( 24, er_bascule_livre( 'copie-de-les-russes-blancs-contexte-d-un-exil-forcé-volume-1-nicolas-zname', $livres ), '« copie de » : une copie de fiche dans Wix' );
}

/** Les redirections réglées dans Wix : aucune ne tourne en rond, et celles des pages aboutissent à une page connue. */
function test_bascule_redirections_de_wix() {
	$wix   = er_bascule_redirections_wix();
	$pages = er_bascule_pages();
	foreach ( $wix as $depart => $cible ) {
		vrai( '/' !== $depart[0] && '/' !== substr( $depart, -1 ), 'sans barre au bout : ' . $depart );
		$vus = array( $depart );
		while ( isset( $wix[ $cible ] ) ) {
			vrai( ! in_array( $cible, $vus, true ), 'pas de boucle : ' . $depart );
			$vus[] = $cible;
			$cible = $wix[ $cible ];
		}
	}
	egal( 'nous-soutenir', $wix[ $wix['association-des-amis-dymca-press'] ], 'les amis d’YMCA-Press, en deux sauts' );
	vrai( isset( $pages['nous-soutenir'], $pages['podcast'], $pages['librairie'], $pages['videos'] ), 'les pages où mènent les redirections de Wix' );
}

/** Les anciennes pages encore visitées (export des visites de Wix) et les familles d'adresses mènent quelque part. */
function test_bascule_pages_encore_visitees() {
	$pages = er_bascule_pages();
	egal( array( 'https://exemple.test/', 301 ), er_bascule_destination( 'accueil' ), '« accueil » : l’accueil' );
	egal( array( 'https://exemple.test/', 301 ), er_bascule_destination( 'ru/editeursreunis' ), 'un ancien nom du site, en russe' );
	foreach ( array( 'nos-evenements', 'galerie', 'magasin', 'cotiser', 'cart', 'account' ) as $ancien ) {
		vrai( isset( $pages[ $ancien ] ), 'une page encore visitée : ' . $ancien );
	}
	$familles = er_bascule_familles();
	foreach (
		array(
			'amis-ymca/payment/eyjwbgfuswqioiizm2i1mdk4ny1jngmxltqzntetogi0zi05nzi5nwvhyme0zwyilcjpbnrlz3jhdglvbkrhdgeiont9fq' => 'ymca-press/amis-ymca-press',
			'schedule/les-mercredis-des-editeurs-cycles-de-conferences-sur-les-mondes-russes-2021-10-20-19-00-1' => 'centre-culturel/evenements',
			'journal/page/2'          => 'journal',
			'journal/archive/2020/06' => 'journal',
			'journal/search/iv'       => 'journal',
		) as $chemin => $attendu
	) {
		$trouve = null;
		foreach ( $familles as $motif => $page ) {
			if ( preg_match( $motif, $chemin ) ) {
				$trouve = $page;
				break;
			}
		}
		egal( $attendu, $trouve, 'la famille de ' . $chemin );
	}
	$avant_wix = er_bascule_destination( '2019/10/27/programme-de-conferences-autour-de-lexposition-polenov-et-sa-famille' );
	egal( 302, $avant_wix[1], 'un article d’avant Wix : une recherche' );
	vrai( false !== strpos( $avant_wix[0], 'polenov' ), 'la recherche porte sur ses mots' );
	$messager = er_bascule_destination( 'le-messager-orthodoxe' );
	egal( 302, $messager[1], 'le Messager orthodoxe : ses numéros à la librairie' );
	egal( 'https://exemple.test/', er_bascule_destination( 'journal/tags/poésie' )[0], 'une étiquette inconnue : le journal, sinon l’accueil' );
}

/** Les anciens noms de domaine (sous-domaines de langue de Wix, editeursreunis.com) mènent au même chemin, dans la langue. */
function test_bascule_anciens_domaines() {
	$site = 'editeurs-reunis.fr';
	egal( 'https://editeurs-reunis.fr/ru/product-page/zoo', er_bascule_ancien_domaine( 'ru.editeurs-reunis.fr', '/product-page/zoo', $site ), 'le sous-domaine russe' );
	egal( 'https://editeurs-reunis.fr/en/', er_bascule_ancien_domaine( 'en.editeursreunis.com', '/', $site ), 'l’accueil anglais du second domaine' );
	egal( 'https://editeurs-reunis.fr/ru/librairie', er_bascule_ancien_domaine( 'ru.editeurs-reunis.fr', '/ru/librairie', $site ), 'pas deux fois la langue' );
	egal( 'https://editeurs-reunis.fr/librairie?q=1', er_bascule_ancien_domaine( 'EditeursReunis.com', '/librairie?q=1', $site ), 'le second domaine, la requête gardée' );
	egal( 'https://editeurs-reunis.fr/', er_bascule_ancien_domaine( 'www.editeurs-reunis.fr', '/', $site ), 'www' );
	egal( '', er_bascule_ancien_domaine( 'editeurs-reunis.fr', '/librairie', $site ), 'le domaine du site lui-même' );
	egal( '', er_bascule_ancien_domaine( 'editeursreunis.kinsta.cloud', '/', $site ), 'un autre domaine' );
	egal( '', er_bascule_ancien_domaine( 'de.editeurs-reunis.fr', '/', $site ), 'une langue que le site n’a pas' );
}
