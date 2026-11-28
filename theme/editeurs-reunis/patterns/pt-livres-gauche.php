<?php
/**
 * Title: Les livres : le titre à gauche
 * Slug: editeurs-reunis/pt-livres-gauche
 * Categories: er-modules
 * Description: Le titre et son lien sur la première colonne du triptyque, quatre livres sur les deux autres ; [er_pt_livres nombre="4" auteur="…"] pour choisir.
 *
 * Un module de la page type d'une page de texte qui informe (inc/page-type.php, assets/css/32-page-type.css) : la
 * construction des sections sur deux colonnes, avec des livres.
 *
 * @package editeurs-reunis
 */

$er_pt_classe       = ' er-pt-livres-gauche';
$er_pt_livres_choix = $er_pt_livres_choix ?? 'nombre="4"';
include __DIR__ . '/pt-livres.php';
