<?php
/**
 * Title: Un article à la une
 * Slug: editeurs-reunis/pt-article-une
 * Categories: er-modules
 * Description: À la fin d'une page : l'image d'un article du journal sur deux colonnes du triptyque, le genre, la date, le titre et le chapeau sur la troisième ; [er_pt_article_une id="…"].
 *
 * Une mise en valeur à la fin d'une page (inc/mises-en-avant.php, assets/css/34-mises-en-avant.css). Sans id, le
 * dernier article.
 *
 * @package editeurs-reunis
 */

?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-une-module er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-une-module er-pt-filet">
<!-- wp:shortcode -->
[er_pt_article_une]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
