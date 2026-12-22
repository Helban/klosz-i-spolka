<?php
/**
 * Title: Ostatnia realizacja
 * Slug: klosz/ostatnia-realizacja
 * Categories: klosz
 *
 * @package Klosz
 */

?>
<!-- wp:group {"align": "full", "style": {"spacing": {"padding": {"top": "var:preset|spacing|60", "bottom": "var:preset|spacing|30"}}}, "layout": {"type": "constrained", "contentSize": "80rem"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--30)"><!-- wp:query {"queryId":12,"query":{"perPage":1,"postType":"klosz_project","order":"desc","orderBy":"date","inherit":false}} -->
<div class="wp-block-query"><!-- wp:post-template {"className":"projects"} -->
<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"3/2"} /-->

<!-- wp:group {"layout": {"type": "default"}} -->
<div class="wp-block-group"><!-- wp:klosz/project-place /-->

<!-- wp:post-title {"isLink":true} /-->

<!-- wp:post-excerpt /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
