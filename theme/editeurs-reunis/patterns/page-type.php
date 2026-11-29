<?php
/**
 * Title: Page type : une page de texte qui informe
 * Slug: editeurs-reunis/page-type
 * Categories: editeurs-reunis
 * Block Types: core/post-content
 * Post Types: page
 * Description: Le triptyque, le chapô, le texte, ses sections, les photos, le rendez-vous, les livres, le journal, « Pour aller plus loin ».
 *
 * La page type d'une page de texte qui informe (inc/page-type.php) : ses modules, dans l'ordre où ils racontent. Chacun
 * est aussi un pattern à part (« Les modules d'une page ») : on les réarrange, on en retire, on en ajoute. La tête (le
 * titre de la page, calé en bas d'un blanc de la taille d'un menu ouvert) vient du gabarit « Page de texte »
 * (templates/page-texte.html) : la page ne la porte pas.
 *
 * @package editeurs-reunis
 */

include __DIR__ . '/pt-triptyque.php';
include __DIR__ . '/pt-chapo.php';
$er_pt_encarts = true;
include __DIR__ . '/pt-texte.php';
unset( $er_pt_encarts );
include __DIR__ . '/pt-deux-colonnes.php';
$er_pt_livres_titre = 'Pensée et religion';
$er_pt_livres_choix = 'nombre="4" rayon="pensee-et-religion"';
include __DIR__ . '/pt-livres-gauche.php';
unset( $er_pt_livres_titre, $er_pt_livres_choix );
include __DIR__ . '/pt-sur-triptyque.php';
include __DIR__ . '/pt-photo-marge.php';
$er_pt_journal_choix = 'decalage="3"'; // D'autres articles que ceux du module en lignes, plus bas.
include __DIR__ . '/pt-journal-colonnes.php';
unset( $er_pt_journal_choix );
include __DIR__ . '/pt-rendez-vous.php';
include __DIR__ . '/pt-livres.php';
$er_pt_intertitre = 'La mémoire de la dissidence';
include __DIR__ . '/pt-deux-colonnes.php';
unset( $er_pt_intertitre );
$er_pt_livres_titre = 'Pour lire plus loin';
$er_pt_livres_choix = 'rayon="histoire"';
include __DIR__ . '/pt-livres-liste.php';
unset( $er_pt_livres_titre, $er_pt_livres_choix );
$er_pt_photos = array( array( 'or-brun', '23' ) ); // Une horizontale sur les colonnes 2 et 3, sa légende à gauche.
include __DIR__ . '/pt-sur-triptyque.php';
unset( $er_pt_photos );
include __DIR__ . '/pt-journal.php';
$er_pt_livre_slug = 'cahiers-de-voronej';
include __DIR__ . '/pt-livre-une.php';
include __DIR__ . '/pt-article-une.php';
$er_pt_livre_slug = 'le-troisieme-livre';
include __DIR__ . '/pt-pour-continuer.php';
unset( $er_pt_livre_slug );
include __DIR__ . '/pt-frise.php';
include __DIR__ . '/pt-plus-loin-colonnes.php';
include __DIR__ . '/pt-plus-loin.php';
