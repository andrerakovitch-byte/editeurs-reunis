<?php
/**
 * Le dossier de « L'Archipel du Goulag » : les questions, les diapos de chacune, les lignes qui les suivent.
 *
 * Demandé par André les 28 et 29 déc. 2026 : « Il faut aussi parler de l'archipel du goulag et son contenu. Garde le
 * texte issu de l'exposition pour la partie ymca press, quitte à en faire plusieurs diapo. » ; puis, pour ce contenu, les
 * articles du journal, « notamment de Georges Nivat » et de Nikita Struve.
 *
 * Aucun texte n'est écrit pour la page : chaque réponse est prise mot pour mot dans ce que la maison a déjà publié
 * (la provenance est notée au-dessus de chaque diapo) ; « […] » marque une coupe. Seules la graphie de Soljenitsyne et
 * la majuscule de Goulag sont unifiées. Les questions, les noms des onglets et les titres repris ailleurs sont courts.
 *
 * Le balisage : *des mots* en italique. Les contenus sont désignés par leur genre et leur adresse (« media:… »,
 * « article:… », « rencontre:… », « expo:… », « livre:… », « page:… », « serie:… ») ; le lien et l'image se lisent dans
 * leur fiche. Ce qui manque ne se montre pas (wp er fiche dossier <livre> le dit). Le rendu : inc/fiche-dossier.php.
 *
 * @package er-librairie
 */

defined( 'ABSPATH' ) || exit;

$er_catalogue = '2026/11/larchipel-du-goulag-un-seisme-litteraire-catalogue-dexposition-extrait-';
$er_secrets   = 'Le podcast *Les Secrets de l’Archipel du Goulag*';
$er_expo      = 'Le texte de l’exposition du centre';
$er_lecture   = '*L’Archipel du Goulag*, lu par Grégoire Lopoukhine.';
$er_struve    = 'Nikita Struve, l’éditeur du livre, 1973';
$er_lire      = array( 'article:archipel-du-goulag-50-ans-soljenitsyne', 'Lire le texte' );
$er_nivat     = '*L’Archipel du Goulag, cinquante ans après*, sous la direction de Georges Nivat';

return array(

	// Nikita Struve, 1973, « Le Messager » n° 108-110 ; le titre de l'article dans le journal.
	'epigraphe' => array(
		'mots' => 'Aux millions de tués pour rien, Soljenitsyne donne un contour, une vie, un visage',
		'qui'  => 'Nikita Struve, l’éditeur du livre, 1973. Traduit par Georges Nivat.',
		'lien' => array( 'article:archipel-du-goulag-50-ans-soljenitsyne', 'Lire le texte' ),
	),

	'parties'   => array(

		/* Le récit : ce que le livre raconte, dans l'ordre de ses parties ------------------------------------------- */
		array(
			'cle'      => 'le-recit',
			'nom'      => 'Le récit',
			'question' => 'Que raconte *L’Archipel du Goulag* ?',
			// La présentation des podcasts « À livre ouvert ».
			'chapo'    => '*L’Archipel du Goulag* a pour vocation de tout dire, de tout faire voir, de rendre compte de tout.',
			'diapos'   => array(
				// Le texte : Cécile Vaissié, première partie de l'article. Le plan : l'édition Fayard des Œuvres.
				array(
					'cle'     => 'plan',
					'onglet'  => 'Le plan',
					'titre'   => 'De 1918 à 1956',
					'texte'   => 'Alexandre Soljenitsyne dresse l’histoire des répressions soviétiques entre 1918 et 1956, et il accuse Lénine d’avoir initié la terreur et d’en avoir fait la base même du régime.',
					'signe'   => 'Cécile Vaissié, professeure à l’université Rennes 2',
					'plan'    => array(
						'L’industrie pénitentiaire',
						'Le mouvement perpétuel',
						'L’extermination par le travail',
						'L’âme et les barbelés',
						'Le bagne',
						'La relégation',
						'Staline n’est plus',
					),
					'legende' => 'Les sept parties du livre.',
				),
				// La présentation du livre de Georges Nivat dans la librairie ; puis le panneau de l'exposition « Un titre
				// poétique et ironique » (catalogue, p. 63), lu sur la photo d'Yves Hamant dans le journal.
				array(
					'cle'     => 'titre',
					'onglet'  => 'Le titre',
					'titre'   => 'Un titre poétique et ironique',
					'texte'   => array(
						'S’il est un livre qui a fait la gloire de son auteur, un livre que connaissent plus ou moins des millions d’humains, une formule qui a fait le tour de la terre, c’est bien *L’Archipel du Goulag* ! Il désigne un immense système esclavagiste, mais en recourant au mot « *Archipel* », l’auteur lui a conféré une aura mythologique.',
						'Le titre […] repose sur une duperie initiale : il n’y a pas d’archipel de ce nom à trouver dans un atlas.',
					),
					'signe'   => $er_nivat . ' ; le texte de l’exposition du centre',
					'image'   => array(
						'theme' => 'diapo-mer.jpg',
						'alt'   => 'Une étendue de neige et d’eau, à perte de vue',
						'gris'  => true,
					),
				),
				// À livre ouvert, 1 : la présentation de l'épisode ; la phrase, à 0 min 54.
				array(
					'cle'     => 'triton',
					'onglet'  => 'Les premières pages',
					'titre'   => 'Que vient faire un triton au Goulag ?',
					'texte'   => 'Les premières pages de *L’Archipel du Goulag*, ironiques et saisissantes, partent d’une anecdote scientifique et nous livrent cette métaphore insondable.',
					'mots'    => 'En l’an 1949, nous sommes tombés, quelques amis et moi, sur une note remarquable…',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-1-le-triton-de-larchipel', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-1-le-triton-de-larchipel', 'Lire la page' ) ),
				),
				// À livre ouvert, 2 ; la phrase, à 1 min 32.
				array(
					'cle'     => 'arrestation',
					'onglet'  => 'L’industrie pénitentiaire',
					'sur'     => 'Première partie',
					'titre'   => 'Le récit de l’arrestation',
					'texte'   => 'Tout débute un jour de 1945, lorsque, officier d’artillerie sur le front allemand, Soljenitsyne est arrêté pour une correspondance privée où il met en doute les capacités de militaire et de dirigeant de Staline.',
					'mots'    => 'Moi ? Mais pourquoi ?',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-2-le-recit-de-larrestation', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-2-le-recit-de-larrestation', 'Lire la page' ) ),
				),
				// À livre ouvert, 3 ; la phrase, à 6 min 24.
				array(
					'cle'     => 'silence',
					'sur'     => 'Première partie',
					'titre'   => 'Arrestation, suite et fin',
					'texte'   => 'Que faire au moment décisif de l’arrestation ? Crier ? S’enfuir ? Ou juste espérer une issue favorable ? Après tout, les choses vont être tirées au clair.',
					'mots'    => 'Pourquoi ai-je gardé le silence ?',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-3-arrestation-suite-et-fin', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-3-arrestation-suite-et-fin', 'Lire la page' ) ),
				),
				// À livre ouvert, 7 ; la phrase, à 6 min 24.
				array(
					'cle'     => 'applaudissements',
					'sur'     => 'Première partie',
					'titre'   => 'Voici comment les choses se passaient',
					'texte'   => 'À quoi pouvait ressembler une réunion du comité de district sous la terreur stalinienne, lorsque la simple évocation du nom de Staline donnait lieu à des tumultes d’applaudissements ?',
					'mots'    => 'Et ne soyez jamais le premier à arrêter d’applaudir.',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-7-voici-comment-les-choses-se-passaient', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-7-voici-comment-les-choses-se-passaient', 'Lire la page' ) ),
				),
				// À livre ouvert, 4 ; la phrase, à 8 min 12.
				array(
					'cle'     => 'instruction',
					'sur'     => 'Première partie',
					'titre'   => 'L’instruction',
					'texte'   => 'Comment tenir face au commissaire instructeur, quand rien ne vous y a préparé ? L’inculpé doit signer son acte d’accusation sans jamais voir le code qui le condamne.',
					'mots'    => 'Ne leur jetez pas la pierre.',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-4-linstruction', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-4-linstruction', 'Lire la page' ) ),
				),
				// À livre ouvert, 5 ; la phrase, à 4 min 12.
				array(
					'cle'     => 'cellule',
					'sur'     => 'Première partie',
					'titre'   => 'Première cellule, premier amour',
					'texte'   => 'Après des jours entiers d’instruction, livré à soi-même, il va être temps de retrouver, enfin, la compagnie des hommes et de découvrir la première cellule.',
					'mots'    => 'Et eux aussi me sourirent.',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-5-premiere-cellule-premier-amour', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-5-premiere-cellule-premier-amour', 'Lire la page' ) ),
				),
				// À livre ouvert, 6 ; la phrase, à 3 min 58.
				array(
					'cle'     => 'printemps',
					'sur'     => 'Première partie',
					'titre'   => 'En ce printemps-là',
					'texte'   => 'En attendant la peine de camp, ou peut-être, pourquoi pas, une amnistie, le prisonnier se prend à rêver de forêts et de plaines lointaines et verdoyantes, en espérant éviter les régions les plus au nord.',
					'mots'    => 'Et si c’était vrai ?',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-6-en-ce-printemps-la', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-6-en-ce-printemps-la', 'Lire la page' ) ),
				),
				// À livre ouvert, 8 ; la phrase, à 9 min 38.
				array(
					'cle'     => 'vaisseaux',
					'onglet'  => 'Le mouvement perpétuel',
					'sur'     => 'Deuxième partie',
					'titre'   => 'Les Vaisseaux de l’Archipel',
					'texte'   => 'La peine est tombée et on envoie le prisonnier dans une des îles de l’Archipel, quelque part dans le pays. Cependant, par manque de temps, on entasse pêle-mêle dans les wagons prisonniers politiques et criminels de droit commun.',
					'mots'    => 'Que votre mémoire soit votre unique sac de voyage.',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-8-les-vaisseaux-de-larchipel', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-8-les-vaisseaux-de-larchipel', 'Lire la page' ) ),
				),
				// À livre ouvert, 9 ; la phrase, à 7 min 47.
				array(
					'cle'     => 'taiga',
					'sur'     => 'Deuxième partie',
					'titre'   => 'La loi de la taïga',
					'texte'   => 'Dernière étape avant de pénétrer au cœur de l’Archipel, avant d’entrer dans les camps du Goulag, les ports de l’Archipel : les prisons de transit où se rencontrent, parfois, le prisonnier novice et le bagnard endurci, l’enfant du Goulag qui a presque déjà purgé sa peine.',
					'mots'    => 'À n’importe quel prix.',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-9-la-loi-de-la-taiga', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-9-la-loi-de-la-taiga', 'Lire la page' ) ),
				),
				// À livre ouvert, 10 ; la phrase, à 5 min 11.
				array(
					'cle'     => 'ile-en-ile',
					'sur'     => 'Deuxième partie',
					'titre'   => 'D’île en île',
					'texte'   => 'L’escorte spéciale conduit parfois le prisonnier à se déplacer, d’île en île, au milieu des autres voyageurs, dans le monde des vivants. Là, le véritable sens de toutes choses apparaît.',
					'mots'    => 'Frères, hommes, pourquoi la vie vous a-t-elle été donnée ?',
					'legende' => $er_lecture,
					'son'     => array( 'media:episode-10-dile-en-ile', 0, 'Écouter la page' ),
					'liens'   => array( array( 'media:episode-10-dile-en-ile', 'Lire la page' ) ),
				),
				// Les Secrets, 1, à 28 min 10 (la phrase est du chapitre « Élévation », au début de la quatrième partie).
				array(
					'cle'     => 'bien-et-mal',
					'onglet'  => 'L’âme et les barbelés',
					'sur'     => 'Quatrième partie',
					'titre'   => 'La ligne de partage entre le bien et le mal',
					'texte'   => 'Traverser en lecteur *L’Archipel du Goulag*, c’est assister à la conversion d’une âme matérialiste. C’est l’itinéraire d’une élévation spirituelle.',
					'signe'   => $er_secrets,
					'mots'    => '…elle traverse le cœur de chaque homme',
					'son'     => array( 'media:episode-1-un-projet-muri-dans-les-entrailles-du-goulag', 1690, 'Écouter le passage' ),
					'liens'   => array( array( 'media:episode-1-un-projet-muri-dans-les-entrailles-du-goulag', 'L’épisode en entier' ) ),
				),
				// Les Secrets, 1, à 24 min 48.
				array(
					'cle'     => 'matricule',
					'onglet'  => 'Le bagne',
					'sur'     => 'Cinquième partie',
					'titre'   => 'Un soir d’août 1950',
					'texte'   => 'Un soir d’août 1950, Soljenitsyne arrive au camp d’Ekibastouz, au Kazakhstan. Il en est à sa sixième année de détention. Sur le béret, sur la poitrine, sur le genou et sur le dos, il porte son matricule de prisonnier, le 232.',
					'signe'   => $er_secrets,
					'chiffre' => array( '232', 'son matricule de prisonnier' ),
					'son'     => array( 'media:episode-1-un-projet-muri-dans-les-entrailles-du-goulag', 1488, 'Écouter le passage' ),
					'liens'   => array( array( 'media:episode-1-un-projet-muri-dans-les-entrailles-du-goulag', 'L’épisode en entier' ) ),
				),
			),
			'lignes'   => array(
				array( 'serie:les-podcasts-a-livre-ouvert', 'Podcast', '« *À livre ouvert* », les pages lues par Grégoire Lopoukhine', 'Écouter' ),
				array( 'livre:larchipel-du-goulag-cinquante-ans-apres', 'Livre', '*L’Archipel du Goulag, cinquante ans après*, de larges extraits présentés par Georges Nivat', 'Le livre' ),
			),
		),

		/* L'œuvre : quelle sorte de livre, d'après ceux qui l'ont édité, présenté, traduit ----------------------------- */
		array(
			'cle'      => 'l-oeuvre',
			'nom'      => 'L’œuvre',
			'question' => 'Quelle sorte de livre est-ce ?',
			'diapos'   => array(
				// La présentation du livre de Georges Nivat dans la librairie ; la phrase : le sous-titre, cité par Yves
				// Hamant dans le journal (22 nov. 2018).
				array(
					'cle'     => 'enquete',
					'onglet'  => 'Une enquête',
					'titre'   => 'Une œuvre collective',
					'texte'   => '*L’Archipel du Goulag* est le fruit d’une vaste enquête menée clandestinement auprès des anciens compagnons de bagne et de très nombreux anciens prisonniers (les *zeks*). C’est à la fois un monument littéraire, une enquête reposant sur ce qu’on appelle aujourd’hui « *oral history* », et de ce fait également une œuvre collective.',
					'signe'   => $er_nivat,
					'mots'    => 'Essai d’investigation littéraire',
					'legende' => 'Le sous-titre de *L’Archipel du Goulag*.',
					'liens'   => array(
						array( 'livre:larchipel-du-goulag-cinquante-ans-apres', 'Le livre' ),
						array( 'rencontre:presentation-du-livre-larchipel-du-goulag-50-ans-apres', 'Revoir Georges Nivat le présenter' ),
					),
				),
				// Nikita Struve, 1973 (« Le Messager » n° 108-110), le même texte que l'épigraphe ; de même pour les diapos
				// signées de lui qui suivent.
				array(
					'cle'     => 'peuple',
					'onglet'  => 'Un livre du peuple',
					'titre'   => 'Un livre par et pour le peuple',
					'texte'   => array(
						'Soljenitsyne a reproché un jour à Anna Akhmatova que son *Requiem* n’était pas tout à fait ce qu’il fallait, qu’il était trop personnel, trop subjectif. On trouvait alors le reproche trop acerbe, injuste, mais *L’Archipel* explique et justifie ce reproche.',
						'Par sa voix crie « *un peuple de plusieurs millions* » – depuis les premières victimes, totalement oubliées de l’année 1918, jusqu’à ceux qui souffraient hier encore, qui souffrent toujours aujourd’hui.',
					),
					'signe'   => $er_struve,
					'mots'    => 'Soljenitsyne ne dira pas “mon peuple” : le peuple et lui ne font qu’un.',
					'liens'   => array( $er_lire ),
				),
				array(
					'cle'     => 'ampleur',
					'titre'   => 'Le vestibule des camps',
					'texte'   => 'Ces deux premières parties ne sont que le vestibule des camps, mais en elles déjà tous les processus, tous les torrents humains […], toutes les modalités de l’arrestation, les multiples procédés de torture, un nombre vertigineux de rencontres, de destins transmis au passage, parfois dans une note, mais toujours d’une façon extrêmement claire, extrêmement personnelle.',
					'signe'   => $er_struve,
					'mots'    => 'On est stupéfié par l’ampleur du livre.',
					'liens'   => array( $er_lire ),
				),
				// Françoise Lesourd, « Le Journal de la Roue rouge » (journal, 9 nov. 2020) ; la phrase : le journal de
				// Soljenitsyne, 17 févr. 1969, qu'elle cite.
				array(
					'cle'     => 'annales',
					'onglet'  => 'Des annales',
					'titre'   => 'Comme les annales de la Russie ancienne',
					'texte'   => '*L’Archipel du Goulag* ne faisait pas partie du projet initial […]. S’il a été écrit, c’est en réponse à l’afflux de témoignages […] qui suivit la publication d’*Une journée d’Ivan Denissovitch*. Ainsi s’explique la ressemblance structurelle de *L’Archipel* avec les annales de la Russie ancienne, qui, elles aussi, étaient la fusion de plusieurs récits antérieurs sur l’histoire de la Russie, les reprenaient à leur compte et les poursuivaient.',
					'signe'   => 'Françoise Lesourd, dans le journal du centre, 2020',
					'mots'    => '…tout se fond dans le creuset jusqu’à en devenir méconnaissable…',
					'legende' => 'Soljenitsyne, *Journal de La Roue rouge*, 17 février 1969.',
					'liens'   => array( array( 'article:le-journal-de-la-roue-rouge-par-francoise-lesourd', 'Lire l’article' ) ),
				),
				array(
					'cle'     => 'glacer-le-coeur',
					'onglet'  => 'Un récit à glacer le cœur',
					'titre'   => 'Un récit à glacer le cœur',
					'texte'   => array(
						'Pasternak ne savait pas, ne pouvait savoir […] que précisément, pendant ces mêmes années, un ancien détenu des camps, totalement inconnu et qui vivait en relégation, entamait dans un endroit perdu et en secret, la rédaction d’un récit stupéfiant sur la révolution russe […].',
						'Les lecteurs du XIXᵉ siècle avaient du mal à dormir après avoir lu *Crime et Châtiment* ; ceux du XXᵉ siècle ont certes les nerfs plus solides, mais après avoir lu *L’Archipel*, gageons qu’ils auront du mal à s’endormir.',
					),
					'signe'   => $er_struve,
					'mots'    => 'Il faudrait écrire de façon à glacer le cœur…',
					'legende' => 'Boris Pasternak, 1957, cité par Nikita Struve.',
					'liens'   => array( $er_lire ),
				),
				array(
					'cle'     => 'jugement',
					'onglet'  => 'Un jugement',
					'titre'   => 'Les tables du Jugement dernier',
					'texte'   => '*L’Archipel* est un ouvrage de rétribution, de jugement et de repentir. On y voit les morts se relever des constructions folles où ils ont péri comme du fond des souterrains et des canaux, et ils réclament, comme les spectres dans *Richard III*, leur rétribution. Les pages de *L’Archipel* sont des tables du Jugement dernier.',
					'signe'   => $er_struve,
					'mots'    => 'Toute la vérité est dite et plus personne ne saurait l’effacer.',
					'legende' => 'Cité par Nikita Struve.',
					'liens'   => array( $er_lire ),
				),
				array(
					'cle'     => 'repentir',
					'titre'   => 'Le jugement commence par lui',
					'texte'   => 'Soljenitsyne […] n’accuse pas de l’extérieur, mais s’accuse soi-même le premier, commence le jugement par lui, et donc par chacun de nous. Non ! il n’a pas crié quand on l’a arrêté, il n’a pas résisté, mais qui résistait, qui criait ? Il n’a pas tenté de mettre fin au supplice d’un soldat de Vlassov, mais l’aurions-nous fait ?',
					'signe'   => $er_struve,
					'mots'    => 'La poussière d’or de ses galons l’aveuglait…',
					'liens'   => array( $er_lire ),
				),
				array(
					'cle'     => 'systeme',
					'titre'   => 'Les hommes ou le système ?',
					'texte'   => 'À cette question tout autant politique que morale, adressée aux Russes, mais aussi à l’humanité entière, Soljenitsyne répond […] : le coupable, ce ne sont pas les hommes, mais le système qui les a corrompus – pas les hommes, mais une idéologie mortifère, qui se targue d’être la Théorie du Progrès.',
					'signe'   => $er_struve,
					'mots'    => 'À qui revient l’initiative, aux hommes ou au système ?',
					'legende' => 'Cité par Nikita Struve.',
					'liens'   => array( $er_lire ),
				),
				array(
					'cle'     => 'bonte',
					'onglet'  => 'Un livre de bonté',
					'titre'   => 'Un livre de bonté',
					'texte'   => '*L’Archipel du Goulag*, en dépit des descriptions d’atrocités inhumaines, de dépravations inhumaines, est un livre de bonté, un livre empli par la certitude d’une haute mission pour l’homme, et marqué par l’espoir que cette mission peut être accomplie.',
					'signe'   => $er_struve,
					'image'   => array(
						'fichier' => '2026/05/26fb71_56d23b5205584c2fbfe904254cbee193-scaled.jpg',
						'alt'     => 'Nikita Struve assis devant les rayons de la librairie',
						'legende' => 'Nikita Struve, à la librairie.',
						'place'   => '58% 50%',
					),
					'liens'   => array( $er_lire ),
				),
			),
			'lignes'   => array(
				array( 'article:archipel-du-goulag-50-ans-soljenitsyne', 'Nikita Struve, 1973', '« *Aux millions de tués pour rien* », le texte entier', 'Lire' ),
				array( 'rencontre:larchipel-du-goulag-sur-la-montagne-sainte-genevieve', 'Rencontre', '*L’Archipel* sur la Montagne-Sainte-Geneviève, avec Georges Nivat et Julia Kristeva', 'Revoir' ),
				array( 'rencontre:presentation-du-livre-larchipel-du-goulag-50-ans-apres', 'Rencontre', '*L’Archipel du Goulag*, 50 ans après, avec Georges Nivat et Pierre Morel', 'Revoir' ),
				array( 'livre:alexandre-soljenitsyne-un-ecrivain-en-lutte-avec-son-siecle', 'Livre', '*Alexandre Soljenitsyne, un écrivain en lutte avec son siècle*, sous la direction de Georges Nivat', 'Le livre' ),
			),
		),

		/* L'écriture ------------------------------------------------------------------------------------------------ */
		array(
			'cle'      => 'l-ecriture',
			'nom'      => 'L’écriture',
			// La question du deuxième épisode des Secrets.
			'question' => 'Comment écrire quand on ne peut pas écrire ?',
			'diapos'   => array(
				// Georges Nivat à la soirée du 8 juin 2021, racontée par Anne Hogenhuis dans le journal.
				array(
					'cle'     => 'sans-le-goulag',
					'onglet'  => 'Sans le Goulag',
					'titre'   => 'Sans le Goulag, que serait devenu Soljenitsyne ?',
					'texte'   => 'Il avait commencé par être un bon communiste, il avait lu les 30 volumes des œuvres complètes de Lénine, mais, arrêté et envoyé au Goulag, sa vision du monde s’est renversée. […] Il a cherché à comprendre comment le régime soviétique est arrivé à une telle aberration. Il s’est consacré à cette recherche et il a commencé à écrire « *comme s’il était conduit par la main de Dieu* ».',
					'signe'   => 'Georges Nivat, le 8 juin 2021, raconté par Anne Hogenhuis',
					'image'   => array(
						'fichier' => '2021/10/26fb71_79a1134d05be4b74a0cdce9c797e6abd.jpg',
						'alt'     => 'Georges Nivat, de face, en chandail',
						'legende' => 'Georges Nivat.',
					),
					'liens'   => array( array( 'article:souvenirs-presentation-colloque-soljenitsyne-france', 'Lire le récit de la soirée' ) ),
				),
				// Les Secrets, 2, à 0 min 02 ; le son : l'épisode 1, à 26 min 34 (le chapelet).
				array(
					'cle'     => 'memoire',
					'onglet'  => 'De tête',
					'titre'   => 'Douze mille vers de mémoire',
					'texte'   => 'Soljenitsyne, dans les camps, avait accompli un premier exploit. Il sort de détention en 1953 avec douze mille vers gravés dans sa mémoire et quelques fragments éparpillés sur des feuilles et des carnets.',
					'signe'   => $er_secrets,
					'chiffre' => array( '12 000', 'vers gravés dans sa mémoire' ),
					'son'     => array( 'media:episode-1-un-projet-muri-dans-les-entrailles-du-goulag', 1594, 'Écouter le passage' ),
					'liens'   => array( array( 'media:episode-1-un-projet-muri-dans-les-entrailles-du-goulag', 'L’épisode en entier' ) ),
				),
				// Les Secrets, 2 : la présentation de l'épisode ; le son, à 11 min 53. La photo : le catalogue, p. 11.
				array(
					'cle'     => 'centimetre-cube',
					'onglet'  => 'Le souterrain',
					'titre'   => 'L’importance du centimètre cube',
					'texte'   => 'Après sa libération en 1953, Soljenitsyne va se plonger pendant des années dans ce qu’il appelle « *le souterrain* » pour y écrire dans la clandestinité, avec toujours le souci de photographier, de brûler et de dissimuler ses écrits.',
					'signe'   => $er_secrets,
					'image'   => array(
						'fichier' => $er_catalogue . '1.jpg',
						'alt'     => 'Soljenitsyne écrit à une table de bois, sous des arbres en fleurs',
						'legende' => 'Soljenitsyne à sa table de travail à Riazan, mai 1959.',
						'cadre'   => array( 361, 377, 618, 618, 1101, 1401 ),
					),
					'son'     => array( 'media:episode-2-lecriture-du-souterrain-ou-limportance-du-centimetre-cube', 713, 'Écouter le passage' ),
					'liens'   => array( array( 'media:episode-2-lecriture-du-souterrain-ou-limportance-du-centimetre-cube', 'L’épisode en entier' ) ),
				),
				// Le catalogue de l'exposition, p. 12 (« CHCHT-854 » dans le texte, « Chtch-854 » dans la légende).
				array(
					'cle'     => 'chtch-854',
					'onglet'  => 'Un premier récit',
					'titre'   => '*Chtch-854*',
					'texte'   => 'Après des années d’écriture souterraine, Soljenitsyne, en 1961, se décide enfin à se confronter à une possible publication. Il prend un récit inspiré de sa vie au camp – *Chtch-854*, un numéro de matricule, et procède à son allègement.',
					'signe'   => $er_expo,
					'image'   => array(
						'fichier' => $er_catalogue . '2.jpg',
						'alt'     => 'Une page dactylographiée en russe, jaunie, sous le titre Щ-854',
						'legende' => 'Récit *Chtch-854* (*Une journée d’un zek*). Tapuscrit de l’auteur.',
						'cadre'   => array( 117, 298, 704, 1006, 1101, 1401 ),
						'objet'   => true,
					),
					'liens'   => array( array( 'livre:une-journee-divan-denissovitch', 'Une journée d’Ivan Denissovitch' ) ),
				),
				// Les Secrets, 2, à 23 min 34 ; la phrase : la dédicace du livre (épisode 1, à 4 min 08).
				array(
					'cle'     => 'lettres',
					'onglet'  => 'Les lettres',
					'titre'   => 'La voix des témoins',
					'texte'   => 'Après la publication, qui fera l’effet d’une bombe, partout en URSS, beaucoup de gens vont écrire à l’auteur d’*Une journée d’Ivan Denissovitch*, avec de longues lettres, des récits de ce qu’il s’est passé au camp, et que lui seul n’a pas pu voir. Et cette matière documentaire, qui lui vient tout droit de témoins directs, sera le ciment de l’œuvre qui se prépare.',
					'signe'   => $er_secrets,
					'mots'    => 'À ceux à qui la vie a manqué pour raconter ces choses.',
					'legende' => 'La dédicace de *L’Archipel du Goulag*.',
					'son'     => array( 'media:episode-2-lecriture-du-souterrain-ou-limportance-du-centimetre-cube', 1414, 'Écouter le passage' ),
					'liens'   => array( array( 'media:episode-2-lecriture-du-souterrain-ou-limportance-du-centimetre-cube', 'L’épisode en entier' ) ),
				),
				// Les Secrets, 3, à 6 min 39 ; le titre : un chapitre du catalogue de l'exposition, p. 42.
				array(
					'cle'     => 'estonie',
					'onglet'  => 'L’Estonie',
					'titre'   => 'À l’abri en Estonie',
					'texte'   => 'Soljenitsyne a écrit la majeure partie de son œuvre en deux hivers, isolé dans une petite ferme de la campagne estonienne, à l’abri des regards indiscrets et de la police secrète.',
					'signe'   => $er_secrets,
					'mots'    => 'Ce n’était pas moi qui écrivais. J’étais porté.',
					'son'     => array( 'media:episode-3-le-roman-de-la-publication', 399, 'Écouter le passage' ),
					'liens'   => array( array( 'media:episode-3-le-roman-de-la-publication', 'L’épisode en entier' ) ),
				),
				// Le même panneau que « Un titre poétique et ironique » : à relire sur le catalogue, p. 63.
				array(
					'cle'     => 'sourire',
					'onglet'  => 'L’art du portrait',
					'titre'   => 'Le sourire du créateur',
					'texte'   => 'Soljenitsyne allie aux descriptions exhaustives – et avec quelle profusion de détails documentés – du système concentrationnaire russe une énergie et un art de la mise en scène, de l’anecdote, du portrait vivant qui laissent apparaître derrière la mission divine du survivant, le sourire du créateur.',
					'signe'   => $er_expo,
					'image'   => array(
						'fichier' => '2021/09/26fb71_0d3b82e303e74be5ba239f10fc1cb413.jpg',
						'alt'     => 'Soljenitsyne sourit, entouré de lecteurs qui lui tendent des livres',
						'legende' => 'Soljenitsyne après l’émission *Apostrophes*, le 11 avril 1975.',
						'cadre'   => array( 520, 170, 540, 540, 1600, 1046 ),
					),
				),
			),
			'lignes'   => array(
				array( 'serie:les-secrets-de-larchipel-du-goulag', 'Podcast', '*Les Secrets de l’Archipel du Goulag*', 'Écouter' ),
				array( 'article:le-journal-de-la-roue-rouge-par-francoise-lesourd', 'Françoise Lesourd', 'Un livre écrit « *presque par hasard* »', 'Lire' ),
			),
		),

		/* YMCA-Press : le texte de l'exposition, en plusieurs diapos -------------------------------------------------- */
		array(
			'cle'      => 'ymca-press',
			'nom'      => 'YMCA-Press',
			'question' => 'Comment l’a-t-on publié en secret ?',
			'fond'     => true,
			'photo'    => array(
				'fichier' => 'archipel-imprimerie.jpg',
				'alt'     => 'Alexandre Soljenitsyne et trois hommes autour d’une presse, à l’imprimerie Béresniak',
				'legende' => 'Soljenitsyne, Nikita Struve, Léonide Lifar et Serge Béresniak, à l’imprimerie. Photo Hélène Lifar.',
				'l'       => 2000,
				'h'       => 1125,
			),
			'diapos'   => array(
				// La présentation du catalogue de l'exposition (sa fiche dans la librairie), premier paragraphe.
				array(
					'cle'    => 'seisme',
					'onglet' => 'L’exposition',
					'titre'  => 'Un séisme littéraire',
					'texte'  => 'L’histoire de *L’Archipel du Goulag* est d’abord celle de millions de victimes du régime soviétique dont ce livre veut porter la mémoire. Mais c’est aussi celle de sa transmission clandestine de Russie en Occident.',
					'signe'  => $er_expo,
					'image'  => array(
						'couverture' => 'livre:larchipel-du-goulag-un-seisme-litteraire-catalogue-dexposition',
						'alt'        => 'La couverture du catalogue de l’exposition',
						'legende'    => 'Le catalogue de l’exposition, YMCA-Press, 2018.',
						'objet'      => true,
					),
					'liens'  => array( array( 'livre:larchipel-du-goulag-un-seisme-litteraire-catalogue-dexposition', 'Feuilleter le catalogue' ) ),
				),
				// « Notre histoire », le texte de la maison sur le site d'origine ; le titre : le catalogue, p. 28.
				array(
					'cle'    => 'aout-14',
					'onglet' => 'Août 14',
					'titre'  => '*Août 14*, une première collaboration réussie',
					'texte'  => 'Le travail réalisé par la maison d’édition satisfait pleinement les exigences de l’auteur, qui décide alors de confier à la maison d’édition un travail encore plus important, son *Archipel du Goulag*.',
					'signe'  => 'L’histoire de la maison',
					'video'  => array( 'media:soljenitsyne-auteur-de-la-maison-ymca-press', 99.5, 0 ),
					'liens'  => array( array( 'media:soljenitsyne-auteur-de-la-maison-ymca-press', 'La page de la vidéo' ) ),
				),
				// La légende du catalogue, p. 29 ; la phrase de la lettre : la vidéo « Soljenitsyne, auteur de la maison ».
				array(
					'cle'    => 'lettre',
					'onglet' => 'La lettre',
					'titre'  => 'Une correspondance codée avec Nikita Struve',
					'texte'  => array(
						'L’écrivain ne le connaît que par son travail éditorial. Cette lettre insiste sur l’absolu secret du travail ainsi que sur sa qualité typographique.',
						'« *Cela me conviendra tout à fait que la BBC l’annonce en russe, surtout à 17 h 45, quand je l’écoute d’habitude.* »',
					),
					'signe'  => $er_expo,
					'image'  => array(
						'fichier' => $er_catalogue . '3.jpg',
						'alt'     => 'Une lettre manuscrite en russe, datée du 4 février 1971',
						'legende' => 'Deuxième lettre d’Alexandre Soljenitsyne à Nikita Struve, 4 février 1971.',
						'cadre'   => array( 64, 64, 846, 1176, 1101, 1401 ),
						'objet'   => true,
					),
				),
				// Les Secrets, 3 : à 11 min 05, puis 0 min 05 ; les noms, de 12 min 31 à 18 min 41 ; Isabelle Esmein :
				// l'hommage de la Ville de Paris (journal, 10 févr. 2025).
				array(
					'cle'    => 'invisibles',
					'onglet' => 'Les invisibles',
					'titre'  => 'Les invisibles',
					'texte'  => array(
						'Plus de cent quinze personnes ont aidé Soljenitsyne à taper, à cacher et à transmettre ses écrits en Occident.',
						'Une boîte de chocolats. Elle est passée par les douanes. Elle a passé le rideau de fer. […] Mais, dans cette boîte de chocolats, des microfilms, des photos, des pages de *L’Archipel du Goulag*.',
					),
					'signe'  => $er_secrets,
					'noms'   => array(
						array( 'Vassia', 'Assia Dourova', 'la dame à la boîte de chocolats, à l’ambassade de France' ),
						array( 'Eva', 'Natalia Stoliarova', 'dix-sept ans de Goulag et de relégation, puis un maillon du réseau' ),
						array( 'Kiou', 'Élisabeth Voronianskaïa', 'tape à la machine la version définitive, en 1968' ),
						array( 'Bêta', 'Elisabeth Markstein', 'transmet les lettres ; elle traduira le livre en allemand' ),
						array( 'La Voix du Nord', 'Stig Fredrikson', 'cache le discours du Nobel dans son transistor' ),
						array( 'Ioura', 'Fritz Heeb', '« *comme* iourist*, le juriste* » : l’avocat de Zurich' ),
						array( 'Kolia', 'Nikita Struve', 'l’éditeur, à Paris' ),
					),
					'son'    => array( 'media:episode-3-le-roman-de-la-publication', 5, 'Écouter l’épisode' ),
					'liens'  => array( array( 'media:episode-3-le-roman-de-la-publication', 'Lire l’épisode' ) ),
				),
				// Les Secrets, 3, à 20 min 11 et 21 min 20 ; Stig Fredrikson : la présentation de la rencontre.
				array(
					'cle'    => 'declenchement',
					'onglet' => 'Le déclenchement',
					'titre'  => 'Le déclenchement',
					'texte'  => array(
						'Par ces mots, Soljenitsyne ordonne la publication immédiate, le plus rapidement possible, de l’œuvre. Il a peur que le KGB la publie de son côté, en la déformant, en la tronquant.',
						'C’est Stig Fredrikson, correspondant de Suède à Moscou, « *qui a transmis le signal ordonnant à Nikita Struve de lancer la composition du premier tome* […] *en septembre 1973* ».',
					),
					'signe'  => $er_secrets . ' ; la présentation de la rencontre avec Stig Fredrikson',
					'mots'   => '…de le publier sans délai.',
					'son'    => array( 'media:episode-3-le-roman-de-la-publication', 1280, 'Écouter le passage' ),
					'liens'  => array( array( 'rencontre:rencontre-avec-stig-fredrikson-journaliste-suedois', 'Revoir la rencontre avec Stig Fredrikson' ) ),
				),
				// Le catalogue, p. 59 ; puis Nikita Struve, « 35 années plus tard » (1990). La légende : le catalogue.
				array(
					'cle'    => 'tour-de-force',
					'onglet' => 'Le tour de force',
					'titre'  => 'Le tour de force de la publication',
					'texte'  => array(
						'Le premier tome est composé en huit semaines par Léonid Lifar, aidé de son épouse, relu et corrigé par Nikita Struve et sa femme.',
						'« *Et bien que le travail ait été effectué dans une grande et bruyante imprimerie de Paris, le secret fut gardé.* »',
					),
					'signe'  => $er_expo . ' ; Nikita Struve, 1990',
					'image'  => array(
						'fichier' => $er_catalogue . '5.jpg',
						'alt'     => 'Un meuble d’imprimeur aux tiroirs entrouverts, pleins de caractères en plomb',
						'legende' => 'Meuble de typographie provenant de l’imprimerie Béresniak, contenant des caractères typographiques cyrilliques en plomb, rangés en fonction des polices. Ces caractères ont servi à la composition de *L’Archipel du Goulag*.',
						'cadre'   => array( 288, 566, 462, 770, 1101, 1401 ),
						'objet'   => true,
					),
					'liens'  => array( array( 'article:35-annees-plus-tard', 'Lire le texte de Nikita Struve' ) ),
				),
				// Le catalogue, p. 59, seconde colonne.
				array(
					'cle'    => 'parution',
					'onglet' => 'Le 28 décembre',
					'titre'  => 'Le 28 décembre 1973',
					'texte'  => 'Une queue importante se forme dans la rue de la Montagne-Sainte-Geneviève pour l’acheter. On raconte que des marins soviétiques, en escale à Brest, réussirent à s’en procurer des exemplaires. À Moscou, peu de jours après sa parution, le texte circule en samizdat.',
					'signe'  => $er_expo,
					'image'  => array(
						'fichier' => '2023/12/26fb71_5788d8d60bda48108124009a87f426a7-scaled.jpg',
						'alt'     => 'La couverture grise d’Архипелаг ГУЛаг, son titre en rouge',
						'legende' => 'L’édition originale, YMCA-Press, décembre 1973.',
						'objet'   => true,
					),
				),
				// La présentation du catalogue, deuxième paragraphe.
				array(
					'cle'    => 'expulsion',
					'onglet' => 'L’expulsion',
					'titre'  => 'L’expulsion',
					'texte'  => '« *Le cri d’un seul individu suffit, comme l’écho qui résonne dans la montagne et provoque des avalanches* », constate Alexandre Soljenitsyne, expulsé d’URSS un mois et demi plus tard.',
					'signe'  => $er_expo,
					'image'  => array(
						'fichier' => '2023/12/26fb71_aceb28ab83d94ed8b59fb84c90f37954-scaled.jpg',
						'alt'     => 'Soljenitsyne marche dans une rue de Zurich, entouré d’hommes en manteau',
						'legende' => 'À Zurich, après l’expulsion : Soljenitsyne et, à gauche, Nikita Struve.',
						'place'   => '45% 78%',
					),
				),
				// L'hommage de la Ville de Paris, première phrase ; le titre : les premiers mots de la plaque.
				array(
					'cle'    => 'plaque',
					'onglet' => 'La plaque',
					'titre'  => 'Ici, aux éditions YMCA-Press',
					'texte'  => 'Le jeudi 30 janvier 2025, la mairie de Paris et la mairie du 5ᵉ arrondissement inauguraient au 11, rue de la Montagne-Sainte-Geneviève une plaque commémorant la parution de *L’Archipel du Goulag*, d’Alexandre Soljenitsyne, le 28 décembre 1973, aux éditions YMCA-Press.',
					'signe'  => 'Le journal du centre',
					'image'  => array(
						'fichier' => '2025/02/26fb71_a1d1fd8b47ab4329b16cd00489e8adf9-scaled.jpg',
						'alt'     => 'La plaque posée sur la façade de la librairie',
						'place'   => '50% 52%',
					),
					'liens'  => array(
						array( 'article:ignat-soljenitsyne-discours-pour-l-inauguration-de-la-plaque-commemorant-la-publication-le-28-dec', 'Le discours d’Ignat Soljénitsyne' ),
						array( 'article:hommage-a-alexandre-soljenitsyne', 'L’hommage de la Ville de Paris' ),
					),
				),
			),
			'lignes'   => array(
				array( 'page:ymca-press/histoire', 'La maison', 'Un siècle d’histoire', 'Lire' ),
				array( 'article:pour-le-10e-anniversaire-du-deces-de-nikita-struve-editeur-slavisant-professeur', 'Hommage', 'Nikita Struve, éditeur et passeur', 'Lire' ),
				array( 'article:justes-de-camus', 'Yves Hamant', 'L’histoire d’Eva : « *Un épilogue des “Justes” de Camus ?* »', 'Lire' ),
				array( 'rencontre:soiree-consacree-a-la-vie-extraordinaire-de-natalia-stoliarova-1918-1984', 'Rencontre', 'La vie extraordinaire de Natalia Stoliarova', 'La soirée' ),
			),
		),

		/* La France : Cécile Vaissié, Yves Hamant --------------------------------------------------------------------- */
		array(
			'cle'      => 'en-france',
			'nom'      => 'En France',
			'question' => 'Comment la France l’a-t-elle reçu ?',
			'photo'    => array(
				'media'   => '2021/09/26fb71_0d3b82e303e74be5ba239f10fc1cb413.jpg',
				'alt'     => 'Soljenitsyne assis parmi des lecteurs et des journalistes, sur le plateau d’Apostrophes',
				'legende' => 'Après *Apostrophes*, le 11 avril 1975 : Soljenitsyne et Nikita Struve, tandis que Jean d’Ormesson et Jean Daniel continuent leur dispute hors antenne.',
			),
			'diapos'   => array(
				// Cécile Vaissié, première partie.
				array(
					'cle'     => 'six-cent-mille',
					'onglet'  => 'La parution',
					'titre'   => 'Un livre que presque personne n’a lu',
					'texte'   => 'La traduction française ne sera prête qu’en juin 1974. Pendant plusieurs mois, un débat passionné s’articule donc sur un livre que presque personne n’a lu, mais qui est aussitôt signalé comme essentiel. […] *L’Archipel du Goulag* rencontre un immense succès : en trois mois, 600 000 exemplaires sont vendus.',
					'signe'   => 'Cécile Vaissié, dans la revue *Communisme*, 2000',
					'chiffre' => array( '600 000', 'exemplaires vendus en trois mois' ),
					'liens'   => array( array( 'article:ambiguites-face-dissidence-sovietique-1', 'Lire l’article' ) ),
				),
				array(
					'cle'     => 'ambiguites-1',
					'onglet'  => 'La gauche',
					'sur'     => 'Cécile Vaissié, première partie',
					'titre'   => 'Les ambiguïtés françaises face à la dissidence soviétique',
					'texte'   => 'François Mitterrand monte au créneau et, tout en semblant défendre le PCF, souligne les liens de celui-ci avec l’URSS. Il condamne les atteintes à la liberté d’expression, mais marque ses distances avec l’auteur de *L’Archipel du Goulag*.',
					'mots'    => 'Je suis pour ma part persuadé que le plus important n’est pas ce que dit Soljenitsyne, mais qu’il puisse le dire.',
					'legende' => 'François Mitterrand, cité par Cécile Vaissié.',
					'liens'   => array( array( 'article:ambiguites-face-dissidence-sovietique-1', 'Lire la première partie' ) ),
				),
				array(
					'cle'     => 'ambiguites-2',
					'onglet'  => 'Les dissidents',
					'sur'     => 'Cécile Vaissié, seconde partie',
					'titre'   => 'Les ambiguïtés françaises face à la dissidence soviétique',
					'texte'   => 'En à peine plus de trois ans depuis la publication de *L’Archipel du Goulag*, les dissidents soviétiques ont réussi à mettre à nu les incohérences et les ambiguïtés de la vie politique et intellectuelle française, et ils ont forcé les uns et les autres à faire des choix.',
					'image'   => array(
						'fichier' => 'archipel-vaissie.jpg',
						'alt'     => 'Cécile Vaissié parle au micro devant les rayons de la librairie',
						'legende' => 'Cécile Vaissié à la librairie, le 25 mars 2024, pour son livre *Sartre et l’URSS*.',
						'l'       => 720,
						'h'       => 720,
					),
					'liens'   => array(
						array( 'article:ambiguites-fr-face-dissidence-2-2', 'Lire la seconde partie' ),
						array( 'rencontre:presentation-par-cecile-vaissie-du-livre-sartre-et-lurss', 'Revoir la rencontre' ),
					),
				),
				// Yves Hamant, dans le journal (« Le Monde », 22 nov. 2018).
				array(
					'cle'    => 'hamant',
					'onglet' => 'Les traducteurs',
					'sur'    => 'Yves Hamant, le premier traducteur',
					'titre'  => '« *Gardons-nous d’“idéologiser” Soljenitsyne* »',
					'texte'  => 'Il a d’abord été reçu comme un témoin. Le témoin d’une réalité que l’on a mis longtemps à admettre. […] Puis comme un combattant, un résistant. […] C’est, en fin de compte, par la puissance de l’écriture qu’il s’est imposé.',
					'signe'  => 'Dans *Le Monde*, 2018',
					'image'  => array(
						'fichier' => '2020/12/2122a0_46a4b24aac3440fab32fe7137975662b.jpg',
						'alt'     => 'Yves Hamant tient un exemplaire de L’Archipel du Goulag devant une vitrine de l’exposition',
						'legende' => 'Yves Hamant au Centre Soljenitsyne, un exemplaire de *L’Archipel du Goulag* à la main.',
						'cadre'   => array( 502, 0, 450, 450, 1200, 450 ),
					),
					'liens'  => array( array( 'article:ideologiser-soljenitsyne', 'Lire l’article' ) ),
				),
				// Georges Nivat, l'hommage à Geneviève Johannet dans le journal (9 sept. 2024) ; la photo : le même article.
				array(
					'cle'    => 'johannet',
					'sur'    => 'Georges Nivat',
					'titre'  => 'L’exploit de Geneviève Johannet',
					'texte'  => 'Avoir retraduit *L’Archipel du Goulag*, et *La Roue rouge* d’Alexandre Soljenitsyne ne peut être défini autrement que par le mot « *exploit* ». Peut-être même pourrait-on malicieusement ajouter « *stakhanoviste* »… Cet exploit, elle le mena aussi longtemps que cela lui fut donné avec son mari, José Johannet (1924-2013).',
					'image'  => array(
						'fichier' => '2024/09/26fb71_a72018212cbe490ba190ae374b2fdf1c-scaled.jpg',
						'alt'     => 'Deux femmes assises côte à côte à la librairie, sous une affiche des 70 ans d’YMCA-Press',
						'legende' => 'Geneviève Johannet à la librairie, pour les 70 ans d’YMCA-Press, en compagnie de Marie Eltchaninoff-Struve.',
						'cadre'   => array( 560, 50, 1660, 1660, 2560, 1752 ),
					),
					'liens'  => array( array( 'article:avec-genevieve-johannet-disparait-un-extraordinaire-observatoire-de-la-russie', 'Lire l’hommage' ) ),
				),
			),
			'lignes'   => array(
				array( 'article:souvenirs-presentation-colloque-soljenitsyne-france', 'Anne Hogenhuis', '« *Soljenitsyne et la France* », souvenirs d’une soirée', 'Lire' ),
				array( 'livre:soljenitsyne-et-la-france-sous-la-direction-de-georges-nivat', 'Livre', '*Soljenitsyne et la France*, sous la direction de Georges Nivat', 'Le livre' ),
			),
		),

		/* Les autres témoins ------------------------------------------------------------------------------------------ */
		array(
			'cle'      => 'd-autres-voix',
			'nom'      => 'D’autres voix',
			'question' => 'Qui d’autre a raconté le Goulag ?',
			'diapos'   => array(
				// Anne Hogenhuis, « Les dix ans de goulag de Ludmila » : le chapô et le texte.
				array(
					'cle'    => 'ludmila',
					'onglet' => 'Ludmila Seliverstova',
					'titre'  => 'Ludmila Seliverstova',
					'texte'  => array(
						'« *Comme si je m’éveillais d’un cauchemar, j’examine avec appréhension l’endroit où je vais passer dix ans.* »',
						'Anne Hogenhuis a traduit et publié des extraits du récit en 800 pages que sa tante Ludmila Seliverstova avait rédigé sur ses dix années passées dans un Goulag au Kazakhstan.',
					),
					'image'  => array(
						'fichier' => '2020/11/26fb71_940b42552bb442f7906e8320e1fada0b.jpg',
						'alt'     => 'Une femme en robe à fleurs et un homme en costume, dans une rue de Kiev',
						'legende' => 'Mila et son frère Vladimir à Kiev, dans les années 1960. Ils ne s’étaient pas revus depuis 1918.',
						'cadre'   => array( 40, 420, 1000, 1000, 1084, 1591 ),
						'terne'   => true,
					),
					'liens'  => array(
						array( 'article:dix-ans-goulag-ludmila-1', 'Lire la première partie' ),
						array( 'article:goulag-ludmila-2', 'La seconde partie' ),
					),
				),
				// Les Secrets, 1, à 28 min 10.
				array(
					'cle'    => 'chalamov',
					'onglet' => 'Varlam Chalamov',
					'titre'  => 'Varlam Chalamov',
					'texte'  => 'Chalamov, l’autre grand écrivain du Goulag, n’avait vu dans le camp qu’une école de la dégradation, une expérience que personne ne devrait connaître.',
					'signe'  => $er_secrets,
					'image'  => array(
						'couverture' => 'livre:recits-de-la-kolyma-2',
						'alt'        => 'La couverture des Récits de la Kolyma',
						'legende'    => '*Récits de la Kolyma*, Verdier.',
						'objet'      => true,
					),
					'liens'  => array(
						array( 'livre:recits-de-la-kolyma-2', 'Le livre' ),
						array( 'rencontre:soiree-consacree-a-varlam-chalamov', 'Revoir la soirée' ),
					),
				),
				// La présentation de la soirée du 27 septembre 2021.
				array(
					'cle'    => 'rossi',
					'onglet' => 'Jacques Rossi',
					'titre'  => 'Jacques Rossi',
					'texte'  => 'Ancien communiste naturalisé français, il a vécu presque vingt ans de déportation au Goulag. Il a témoigné de son expérience dans les livres *Le Manuel du Goulag*, *Qu’elle était belle cette utopie !* et *Jacques, le Français*.',
					'image'  => array(
						'couverture' => 'livre:le-manuel-du-goulag',
						'alt'        => 'La couverture du Manuel du Goulag',
						'legende'    => '*Le Manuel du Goulag*, Le Cherche Midi.',
						'objet'      => true,
					),
					'liens'  => array(
						array( 'livre:le-manuel-du-goulag', 'Le livre' ),
						array( 'rencontre:soiree-culturelle-en-memoire-de-jacques-rossi', 'La soirée' ),
					),
				),
				// La phrase et la légende : l'affiche de l'exposition.
				array(
					'cle'    => 'derniers-regards',
					'onglet' => 'Madeleine Melot',
					'titre'  => 'Derniers regards',
					'texte'  => '« *Les systèmes totalitaires ont voulu effacer les visages. Mais peut-on tuer un regard ?* »',
					'signe'  => 'L’exposition de Madeleine Melot au centre, 2021',
					'image'  => array(
						'fichier' => '2026/11/2122a0_5022206e4a804de4a45006733b31910cmv2-scaled.jpg',
						'alt'     => 'Le visage d’un homme, peint dans des tons sourds',
						'legende' => 'Un des portraits de condamnés à mort peints par Madeleine Melot.',
						'cadre'   => array( 250, 200, 1290, 1290, 1810, 2560 ),
					),
					'liens'  => array(
						array( 'expo:derniers-regards', 'L’exposition' ),
						array( 'article:hommage-aux-derniers-regards-de-madeleine-melot', 'Lire l’hommage' ),
					),
				),
				// La présentation du livre dans la librairie.
				array(
					'cle'    => 'voix-et-visages',
					'onglet' => 'Les derniers survivants',
					'titre'  => '*Voix et visages du Goulag*',
					'texte'  => 'Les témoignages exceptionnels des derniers survivants du Goulag rassemblés, entre 2012 et 2015, par Anna Artemeva et Elena Ratcheva nous plongent au plus profond du quotidien du camp qu’aucune archive administrative ne peut saisir.',
					'image'  => array(
						'couverture' => 'livre:voix-et-visages-du-goulag',
						'alt'        => 'La couverture de Voix et visages du Goulag',
						'legende'    => '*Voix et visages du Goulag*, Les Éditions des Quatre Vivants.',
						'objet'      => true,
					),
					'liens'  => array( array( 'livre:voix-et-visages-du-goulag', 'Le livre' ) ),
				),
			),
			'lignes'   => array(
				array( 'rencontre:soiree-consacree-a-la-poetesse-anna-barkova-1901-1976', 'Anna Barkova', 'Près de trente ans au Goulag ou en relégation', 'Revoir' ),
				array( 'rencontre:soiree-consacree-au-poete-critique-litteraire-et-dissident-ukrainien-vasyl-stus-1938-1985', 'Vasyl Stus', '*Palimpsestes*, poésies et lettres du Goulag', 'Revoir' ),
			),
		),

		/* Aujourd'hui : trois lecteurs ---------------------------------------------------------------------------------- */
		array(
			'cle'      => 'aujourd-hui',
			'nom'      => 'Aujourd’hui',
			// La question posée aux trois.
			'question' => 'Le temps de *L’Archipel* est-il révolu ?',
			'chapo'    => 'Pour les cinquante ans du livre, le centre l’a demandé à trois lecteurs.',
			'fond'     => true,
			'forme'    => 'tiers',
			'diapos'   => array(
				array(
					'cle'     => 'voix-hamant',
					'titre'   => 'Yves Hamant',
					'mots'    => 'Malheureusement non, malheureusement non. […] Donc l’archipel du Goulag continue jusqu’à aujourd’hui.',
					'texte'   => 'Slaviste, il l’a lu en secret dès avril 1973.',
					'image'   => array(
						'fichier' => '2026/12/entretien-hamant.jpg',
						'alt'     => 'Yves Hamant pendant l’entretien',
					),
					'liens'   => array( array( 'media:yves-hamant-larchipel-du-goulag-lu-en-secret', 'Voir l’entretien' ) ),
				),
				array(
					'cle'     => 'voix-gouriev',
					'titre'   => 'Sergueï Gouriev',
					'mots'    => 'En ce sens, ce livre est plus actuel que jamais.',
					'texte'   => 'Économiste, il l’a lu en revue, sous la perestroïka.',
					'image'   => array(
						'fichier' => '2026/12/entretien-gouriev.jpg',
						'alt'     => 'Sergueï Gouriev pendant l’entretien',
					),
					'liens'   => array( array( 'media:serguei-gouriev-lecteur-de-soljenitsyne', 'Voir l’entretien' ) ),
				),
				array(
					'cle'     => 'voix-akounine',
					'titre'   => 'Boris Akounine',
					'mots'    => 'L’époque de *L’Archipel du Goulag* ne finira qu’avec la mort de Staline. Et Staline vivra tant que la Russie restera un empire.',
					'texte'   => 'Romancier, il l’a lu adolescent, dans la cachette de sa mère.',
					'image'   => array(
						'fichier' => '2023/12/26fb71_728e872a5aaa42d38708d184e22be726-scaled.jpg',
						'alt'     => 'Boris Akounine',
						'place'   => '50% 38%',
					),
					'liens'   => array( array( 'article:boris-akounine-archipel-du-goulag-soljenitsyne', 'Lire l’entretien' ) ),
				),
			),
			'lignes'   => array(
				array( 'article:a-propos-de-la-dissolution-de-l-association-memorial-en-russie', 'Document', 'À propos de la dissolution de l’association Memorial', 'Lire' ),
				array( 'rencontre:chronique-dune-dissolution-la-dissolution-de-memorial-vue-de-linterieur', 'Rencontre', 'La dissolution de Memorial, vue de l’intérieur', 'La rencontre' ),
			),
		),
	),
);
