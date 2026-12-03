<?php
/**
 * Plugin Name: Surface Shield blog heading
 * Description: The Blog page had no main heading (H1). Prints one above the post list on page 1.
 */
add_action( 'astra_primary_content_top', function () {
	if ( is_home() && ! is_paged() ) {
		echo '<h1 class="entry-title ss-blog-h1" style="margin:0 0 24px;">Surface Protection Tips and Guides</h1>';
	}
} );
