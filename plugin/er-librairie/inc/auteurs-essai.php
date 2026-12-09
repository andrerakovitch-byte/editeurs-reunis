<?php
/**
 * Une fiche d'auteur remplie pour l'essai (1er déc. 2026) : celle d'Alexandre Soljenitsyne, pour établir le dessin de
 * la page d'une personne sur la bêta (« rédige-la pour la version test, pour qu'on puisse établir le design », André).
 *
 * La présentation (le champ « Description »), les dates et la biographie, avec des faits établis ; pas de portrait
 * ni de photos, dont les droits restent à voir. Le code n'écrit que dans un champ vide, ou resté tel qu'il l'a laissé
 * (son empreinte) : ce que l'équipe saisit dans la fiche n'est jamais remplacé. Version 2 : la qualité (« Écrivain »)
 * et les rangées de livres de la biographie ([er_rangee], theme/inc/personne-b2.php). Version 3 : « Deux romans du
 * camp » (André, 1er déc. 2026). Version 4 : la fiche d'Ivan Bounine, d'après la biographie rédigée par l'équipe
 * (André, 9 déc. 2026 : « voici une bio de Bounine rédigée par l'équipe. Est-ce que tu peux faire une page auteur stp ») :
 * le texte remis en parties, dans l'ordre des dates, ses citations en retrait (.er-pb2-citation), trois rangées de
 * livres. Version 5 : la biographie de Bounine signée, « Par Tatiana Victoroff et Mélanie Struve » (André, 9 déc.
 * 2026). Version 6 : la fiche de Pierre Struve, d'après la biographie que Mélanie Struve a écrite pour l'exposition
 * « Pierre Struve et Ivan Bounine » (André, 9 déc. 2026) ; les deux pages se répondent (liens dans le texte et en fin
 * de page). Une nouvelle version du texte (ER_FICHES_ESSAI_VERSION) se pose au prochain passage, aux mêmes conditions.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

const ER_FICHES_ESSAI_VERSION = 6;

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
	$bounine = array(
		'<h3>Les débuts</h3>',
		'<p>Ivan Alexeïevitch Bounine naît le 22 octobre 1870 à Voronej, dans une famille de la noblesse terrienne dont était aussi issu le poète Vassili Joukovski. Il compose des vers dès l’âge de treize ans. À dix-sept ans, la publication de son poème « Sur la tombe de Nadson » (« <em lang="ru">Угас поэт в расцвете сил…</em> ») marque le début de son chemin littéraire :</p>',
		'<blockquote class="er-pb2-citation"><p>« <em>Je n’oublierai jamais ce matin, lorsque je revenais de la poste d’Ozerki avec cette revue, en cueillant dans les bois des brins de muguet couverts de rosée et relisant sans cesse mon œuvre.</em> »</p><p class="er-pb2-citation-source">Ivan Bounine</p></blockquote>',
		'<p>Ses premiers récits trahissent son goût pour Flaubert et Maupassant. Dans les années 1890, à Saint-Pétersbourg et à Moscou, il fait la connaissance de Constantin Balmont, de Léon Tolstoï et d’Anton Tchekhov. En 1897 paraît <em>Au bout du monde</em>, son premier recueil de récits.</p>',
		'<p>En 1898, il épouse Anna Tsakni, fille de Nicolas Tsakni, rédacteur de la <em>Revue du Sud</em>, où Bounine a publié des poèmes, des récits et des notes critiques. Ils se séparent deux ans plus tard. Leur fils unique, Nikolaï, meurt de la scarlatine en 1905.</p>',
		'<h3>Le poète et le conteur</h3>',
		'<p><em>La Chute des feuilles</em>, un recueil de poèmes (1901), <em>Le Village</em> (1910), <em>Le Calice de la vie</em> (1913), « Le Monsieur de San Francisco » (1915), ses traductions du <em>Chant de Hiawatha</em> de Longfellow et des « mystères » de Byron lui valent l’estime de Tchekhov, de Gorki, de Rachmaninov, et de nombreux prix littéraires.</p>',
		'<p>Il voyage en Europe, à Constantinople, à Athènes, à Jérusalem, à Beyrouth… En 1906, il rencontre Vera Mouromtseva, qui sera sa muse et sa compagne, dévouée et discrète. À Capri, en 1912, il écrit deux chefs-d’œuvre : <em>Propos nocturnes</em>, qui montre les côtés sombres du paysan russe, et <em>Soukhodol</em>, où il explore les profondeurs obscures de sa propre famille.</p>',
		'[er_rangee titre="Avant l’exil" livres="Le Village|Un monsieur de San Francisco|Nouvelles"]',
		'<h3>La révolution, le départ</h3>',
		'<p>Bounine vit les révolutions de février et d’octobre 1917 comme « <em>le souffle de Caïn</em> », « <em>le règne de l’Antéchrist</em> » : ce sont, écrit-il dans son journal, « <em>les jours les plus effrayants de ma vie</em> ».</p>',
		'<p>Réfugiés à Odessa depuis plus d’un an, Ivan Bounine et Vera Mouromtseva montent le 24 janvier 1920 à bord d’un navire français, le <em>Sparta</em>.</p>',
		'<blockquote class="er-pb2-citation"><p>« <em>Soudain, je m’éveillai complètement, et je fus frappé par ce fait : je suis au milieu de la mer Noire, je suis sur un bateau étranger, je ne sais pourquoi je vogue vers Constantinople, c’est la fin de la Russie, et d’ailleurs c’est la fin de tout, ma vie passée est terminée, même si un miracle se produit et que nous ne mourions pas dans cet abîme maléfique et glacé !</em> »</p><p class="er-pb2-citation-source">Ivan Bounine, « Fin », Paris, 1921</p></blockquote>',
		'[er_rangee titre="Son journal de la révolution" livres="Jours maudits"]',
		'<h3>Paris, les années 1920</h3>',
		'<p>Les premières traductions françaises paraissent dans les années 1920 : <em>Le Monsieur de San Francisco</em> (1921), <em>Le Village</em> (1922), <em>Le Calice de la vie</em> (1923). Ses récits paraissent aussi bien dans <em>L’Humanité</em> que dans <em>Le Figaro</em>. À l’été 1922, André Gide, grand admirateur du <em>Village</em>, l’invite aux Décades de Pontigny, où se retrouvent les intellectuels européens. Bounine correspond aussi avec Romain Rolland : le récit « Le Fol Artiste » paraît dans le premier numéro de la revue <em>Europe</em>.</p>',
		'<p>En mars 1925, il rencontre Jerome K. Jerome à Londres ; en janvier 1926, Thomas Mann à Paris. Il polémique avec Romain Rolland à propos de son « Mot de bienvenue pour le dixième anniversaire de la révolution russe », dans <em>L’Avenir</em> du 12 janvier 1928.</p>',
		'<h3>Le prix Nobel</h3>',
		'<p>De 1931 à 1933, sa candidature au prix Nobel est proposée trois fois ; <a href="/auteur/pierre-struve/">Pierre Struve</a> l’appuie, en sa qualité d’académicien. Le 9 novembre 1933, le prix Nobel de littérature est attribué à Ivan Bounine, le premier écrivain russe à le recevoir. Il lui est remis à Stockholm le 10 décembre.</p>',
		'<p>En 1937, à la demande de Pierre Struve, il se rend à Belgrade. Ensemble, ils se recueillent sur la tombe du roi Alexandre I<sup>er</sup>, assassiné à Marseille en 1934 par un terroriste croate. La rencontre est l’occasion de longues conversations sur Tolstoï : YMCA-Press publie la même année <em>La Délivrance de Tolstoï</em>, de Bounine.</p>',
		'<p>En 1935 et en 1938 paraissent en français <em>À la source des jours</em> et <em>Elle</em>, traduits avec Ivan Bounine par Maurice Parijanine (pseudonyme de Maurice Donzel, écrivain français apparenté à la famille Zaïtsev). Ces deux livres donnent une nouvelle version française de <em>La Vie d’Arséniev</em>, son autobiographie spirituelle, que sa tentative ultime d’échapper au temps et à la finitude rapproche d’<em>À la recherche du temps perdu</em>.</p>',
		'<h3>Grasse, la guerre</h3>',
		'<p>Pendant toute la guerre, le couple vit à la villa Jeannette, en hauteur, à la sortie de Grasse. Il y accueille de nombreux amis qui cherchent un refuge, et y cache des Juifs d’origine russe : le pianiste Alexandre Libermann et sa femme, l’homme de lettres Alexandre Bakhrakh. La vie matérielle est très difficile.</p>',
		'<p>Bounine y achève <em>Les Allées sombres</em> (1937-1944), où se mêlent Éros et Thanatos. Pierre Struve l’avait dit, dans son discours pour le prix Nobel :</p>',
		'<blockquote class="er-pb2-citation"><p>« <em>Bounine est le chantre “du mystère de la mélancolie”. La lumière et les ténèbres, la vie et la mort lui sont tout autant accessibles.</em> »</p><p class="er-pb2-citation-source">Pierre Struve, discours en l’honneur d’Ivan Bounine, Belgrade, 20 novembre 1933</p></blockquote>',
		'<p>Bounine confie le recueil à son ami Andreï Sedykh, parti vivre aux États-Unis : <em>Les Allées sombres</em> y paraît en 1943. Le 15 février 1944, les Allemands réquisitionnent deux chambres de la villa Jeannette.</p>',
		'[er_rangee titre="Les Allées sombres" livres="Les allées sombres"]',
		'<h3>Les dernières années</h3>',
		'<p>En 1945, Ivan Bounine et sa femme rentrent à Paris, où ils vivent pauvrement. L’écrivain soviétique Constantin Simonov vient le voir, et on lui propose un passeport soviétique. Tenté de revoir son pays, Bounine refuse pourtant : il invoque son âge, et la disparition de tous ses amis. Il restera apatride jusqu’à la fin de sa vie.</p>',
		'<p>En 1950, Calmann-Lévy publie ses <em>Mémoires</em>. En octobre, peu de temps avant sa mort, André Gide lui rend hommage :</p>',
		'<blockquote class="er-pb2-citation"><p>« <em>Cher Ivan Bounine, la France peut être fière d’avoir recueilli votre exil. Puisse celui-ci, dans la brume qui nous enveloppe de toutes parts, ne pas avoir été sans quelques lueurs ; puisse-t-il vous avoir apporté, vous apporter encore, quelques raisons de sourire parfois à la vie et de ne pas désespérer de tout […]</em> »</p><p class="er-pb2-citation-source">André Gide, « Pour les quatre-vingts ans d’un réfractaire », <em>Le Figaro</em>, 23 octobre 1950</p></blockquote>',
		'<p>Ivan Bounine meurt à Paris d’une maladie de cœur le 8 novembre 1953. Il est enterré au cimetière russe de Sainte-Geneviève-des-Bois, où Vera Mouromtseva le rejoint en 1961. Dans son <em>Journal</em>, François Mauriac voyait en lui un « <em>métaphysicien travaillant sur le concret</em> ».</p>',
	);
	$struve  = array(
		'<h3>1870 – 1900</h3>',
		'<p>Pierre Struve naît le 7 février 1870 à Perm. Il est le petit-fils de l’astronome Wilhelm von Struve, fondateur de l’observatoire de Poulkovo, à Saint-Pétersbourg, l’un des plus importants de son temps, et le fils de Bernhard Struve, gouverneur d’Astrakhan puis de Perm, dont Alexandre Dumas parle dans son <em>Voyage en Russie</em>. Après une année de sciences, il se tourne vers le droit, à l’université de Saint-Pétersbourg, où il fonde en 1889 un cercle marxiste. Il dirige la première revue marxiste, <em>La Parole nouvelle</em>, publie le premier tome du <em>Capital</em> de Karl Marx en russe et rédige le « Manifeste du Parti ouvrier social-démocrate de Russie ». Ses <em>Notes critiques sur le développement économique de la Russie</em>, parues quand il a vingt-quatre ans, le placent parmi les économistes en vue du pays.</p>',
		'<p>En 1897, il épouse Antonina Heard (1867-1943), fille du pédagogue Alexandre Heard. Naissent Gleb (1898-1985), critique littéraire ; Alexis (1899-1976), bibliographe et antiquaire ; Constantin (1900-1948), le futur archimandrite Savva, qui fondera en 1927 la Fraternité Saint-Serge à Paris.</p>',
		'<h3>1900 – 1919</h3>',
		'<p>Arrêté pour avoir pris part, en 1901, à la manifestation étudiante de la place de Kazan, à Saint-Pétersbourg, il est exilé à Tver. Autorisé à partir pour l’Allemagne, il s’installe près de Stuttgart et y fonde la revue <em>Libération</em>. Deux fils naissent à l’étranger : Lev (1902-1929), puis Arkadi (1905-1951), le 17 octobre 1905, le jour où le tsar octroie une constitution.</p>',
		'<p>De retour en Russie en 1905, Struve devient l’un des principaux dirigeants du Parti constitutionnel-démocrate. Il le représente à la Douma de 1907, mais quitte son comité central en juin 1915. En 1906, il prend la direction de la revue <em>La Pensée russe</em>, à Saint-Pétersbourg, et la publie jusqu’à son interdiction par les bolcheviks, en 1918. Il est l’un des auteurs des <em>Jalons</em>, le recueil d’articles paru en 1909.</p>',
		'<p>En décembre 1917, après Octobre, il quitte Moscou pour rejoindre l’Armée des volontaires, l’une des principales armées blanches. Revenu clandestinement à Moscou en mars 1918, il prend part à une organisation antibolchevique, le Centre national, et publie plusieurs livres et articles, dont l’ouvrage collectif <em>De profundis</em>. Se sentant menacé, il passe la frontière finlandaise le 9 décembre 1918 et s’installe à Londres, chez ses amis Ariadna Tyrkova et Harold Williams. Il y entre au Comité de libération de la Russie, avec Vladimir Nabokov, le père de l’écrivain, et Pavel Milioukov. Au printemps 1919, il est à Paris pour la Conférence politique russe. En octobre, il regagne le sud de la Russie, où il dirige le journal <em>La Grande Russie</em>. Il est condamné à mort par Lénine.</p>',
		'<h3>1920 – 1925</h3>',
		'<p>En 1920, il devient ministre des Affaires étrangères du gouvernement Wrangel. Au printemps, Struve et <a href="/auteur/ivan-bounine/">Ivan Bounine</a> se rencontrent pour la première fois, à Paris. Struve invite Bounine à prendre la tête de la Ligue nationale qu’il est en train de fonder, et lui propose de s’installer à Prague, qu’il tient, grâce au soutien du président Tomáš Masaryk, pour le centre de l’émigration russe en Europe. Bounine refuse et reste en France.</p>',
		'<p>Après la défaite de Wrangel, Pierre Struve gagne la Bulgarie, où il tente de relancer <em>La Pensée russe</em>.</p>',
		'<h3>1925 – 1933</h3>',
		'<p>En 1925, Pierre Struve fonde à Paris le journal <em>Renaissance</em>, avec l’aide financière d’Abram Goukassov, un riche entrepreneur russe, et propose à Bounine d’en être le rédacteur littéraire. Dès ses premiers numéros, le 3 juin 1925, le journal publie <em>Jours maudits</em>, le journal de Bounine pendant la révolution et la guerre civile, puis ses poèmes, ses récits, ses critiques.</p>',
		'<p>En avril 1926, Struve organise le Congrès de l’émigration russe, qui réunit des représentants de vingt-six pays. C’est un échec : l’émigration reste divisée sur la façon de combattre la Russie bolchevique.</p>',
		'<p>À la mi-août 1927, il doit quitter le journal qu’il a fondé. En 1928, il part pour la Yougoslavie, où il enseigne la sociologie, à Belgrade puis à Subotica. Il dirige l’hebdomadaire <em>La Russie</em>, puis <em>La Russie et le Monde slave</em>, auquel il invite Bounine à collaborer.</p>',
		'<p>Le 9 novembre 1933, le prix Nobel de littérature est attribué à Ivan Bounine. Le 20 novembre, à Belgrade, Pierre Struve prononce un discours en son honneur :</p>',
		'<blockquote class="er-pb2-citation"><p>« <em>Un écrivain russe dit “émigré” est couronné du prix Nobel. Son œuvre permet de comprendre que “l’émigration” russe est, par la volonté de l’histoire, la représentante et le porte-parole non seulement de l’ancienne Russie, mais aussi de la Russie à venir, non seulement du passé de la Russie, mais aussi de son futur.</em> »</p><p class="er-pb2-citation-source">Pierre Struve, Belgrade, 20 novembre 1933</p></blockquote>',
		'[er_rangee titre="Journal d’un homme politique" livres="Дневник политика (1925-1935)"]',
		'<h3>1933 – 1944</h3>',
		'<p>Dans les années 1930, la vie matérielle de Pierre Struve et de sa femme se dégrade. À Belgrade, il se sent aussi isolé : l’émigration, surtout monarchiste, lui reproche son passé marxiste. Il travaille au <em>Système de la philosophie critique</em>, dont le manuscrit a disparu, et à l’<em>Histoire socio-économique de la Russie</em>, dont les sept premiers chapitres, sauvés par Eliachevitch, paraîtront en 1952.</p>',
		'<p>La Seconde Guerre mondiale le surprend à Belgrade, sous les bombes allemandes. Le 30 mars 1941, il écrit à Bounine, installé à la villa Jeannette, sur les hauteurs de Grasse :</p>',
		'<blockquote class="er-pb2-citation"><p>« <em>Nous nous dirigeons vers des événements apparemment aussi effrayants que ceux qu’a traversés et traverse encore le pays qui vous a accueilli. Je vous écris, peut-être, dans les derniers moments de fonctionnement normal des communications postales.</em> »</p><p class="er-pb2-citation-source">Pierre Struve à Ivan Bounine, Belgrade, 30 mars 1941</p></blockquote>',
		'<p>C’est en effet sa dernière lettre. Quelques jours plus tard, l’armée allemande envahit la Yougoslavie ; en avril, la Gestapo arrête Pierre Struve comme « <em>marxiste et ancien collaborateur de Lénine</em> » et le transfère à la prison de Graz, en Autriche. Au bout de trois mois, il est autorisé à quitter l’Allemagne, mais « <em>sans le droit de prendre ses manuscrits</em> ». Il s’installe à Paris, rue Fantin-Latour, avec sa femme et leur fils Arkadi. Malgré la gêne et une santé affaiblie par la prison, il va chaque jour à la bibliothèque et poursuit son histoire de la Russie.</p>',
		'<p>Il meurt à Paris le 26 février 1944, quelques mois après sa femme, morte le 27 mai 1943. Le père Serge Boulgakov, dont il était proche, dira à son enterrement : « <em>Ton œuvre est achevée ; tu fus le croisé de la liberté russe.</em> » Le 4 mars 1944, Vera Bounine note dans le journal de la famille :</p>',
		'<blockquote class="er-pb2-citation"><p>« <em>Nous avons appris le décès de Piotr Berngardovitch Struve. Je ne peux me calmer…</em> »</p><p class="er-pb2-citation-source">Vera Bounine, journal de la famille, 4 mars 1944</p></blockquote>',
		'<p>Pierre Struve et Antonina Heard sont enterrés au cimetière russe de Sainte-Geneviève-des-Bois.</p>',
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
		'ivan-bounine'           => array(
			'description'       => "Le poète et conteur de la Russie des campagnes, exilé en France en 1920, premier écrivain russe couronné par le prix Nobel de littérature.\n\nYMCA-Press a publié en 1937 <em>La Délivrance de Tolstoï</em> ; Pierre Struve avait soutenu sa candidature au Nobel.",
			'er_qualite'        => 'Écrivain',
			'er_naissance'      => 'Voronej, 22 octobre 1870',
			'er_deces'          => 'Paris, 8 novembre 1953',
			'er_nom_russe'      => 'Иван Бунин',
			'er_biographie'     => implode( "\n\n", $bounine ),
			'er_biographie_par' => 'Tatiana Victoroff et Mélanie Struve',
			'er_liens'          => implode(
				"\n",
				array(
					'Pierre Struve | ' . home_url( '/auteur/pierre-struve/' ),
					'Le prix Nobel de littérature 1933 | https://www.nobelprize.org/prizes/literature/1933/bunin/facts/',
				)
			),
		),
		'pierre-struve'          => array(
			'description'       => "D’abord marxiste, puis l’un des chefs du parti libéral, ministre de Wrangel, l’une des grandes voix de l’émigration russe et l’ami d’Ivan Bounine.\n\nYMCA-Press a publié en 2004 son <em>Journal d’un homme politique</em> ; le centre a consacré en 2022 une exposition à son amitié avec Bounine.",
			'er_qualite'        => 'Économiste et homme politique',
			'er_naissance'      => 'Perm, 7 février 1870',
			'er_deces'          => 'Paris, 26 février 1944',
			'er_nom_russe'      => 'Пётр Струве',
			'er_biographie'     => implode( "\n\n", $struve ),
			'er_biographie_par' => 'Mélanie Struve',
			'er_liens'          => 'Ivan Bounine | ' . home_url( '/auteur/ivan-bounine/' ),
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
