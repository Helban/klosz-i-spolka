<?php
/**
 * Title: Pierwsze lampy z katalogu
 * Slug: klosz/wybrane-lampy
 * Categories: klosz
 *
 * @package Klosz
 */

?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"80rem"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:group {"className":"section-head","layout":{"type":"default"}} -->
<div class="wp-block-group section-head"><!-- wp:heading -->
<h2 class="wp-block-heading">Lampy z naszej pracowni</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><a href="/lampy/">Wszystkie lampy</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:query {"queryId":11,"query":{"perPage":4,"postType":"klosz_lamp","order":"asc","orderBy":"menu_order","inherit":false}} -->
<div class="wp-block-query"><!-- wp:post-template {"className":"lamps is-one-row"} -->
<!-- wp:post-featured-image {"aspectRatio":"4/5","sizeSlug":"klosz-lamp"} /-->

<!-- wp:post-title {"isLink":true,"level":3} /-->

<!-- wp:klosz/lamp-details {"display":"summary"} /-->

<!-- wp:klosz/lamp-details {"display":"price"} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
