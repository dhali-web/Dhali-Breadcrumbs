<?php

/**
 * PHP file to use when rendering the block type on the server to show on the front end.
 *
 * The following variables are exposed to the file:
 * $attributes (array): The block attributes.
 * $content (string): The block default content.
 * $block (WP_Block): The block instance.
 *
 * @see https://github.com/WordPress/gutenberg/blob/trunk/docs/reference-guides/block-api/block-metadata.md#render
 */

$crumbsSeparator  = ! empty( $attributes['crumbsSeparator'] ) ? $attributes['crumbsSeparator'] : '>';
$separatorSpacing = isset( $attributes['separatorSpacing'] ) ? (int) $attributes['separatorSpacing'] : 6;
$separator_style  = sprintf( 'margin: 0 %dpx;', $separatorSpacing );
$separator_html   = '<span class="dhali-crumb-separator" style="' . $separator_style . '">' . esc_html( $crumbsSeparator ) . '</span>';

?>

<p <?php echo get_block_wrapper_attributes(); ?>>
	<?php
	// 1. Render Static Home Link
	$home_url = home_url( '/' );
	echo '<span class="dhali-ancestor-crumb"><a href="' . esc_url( $home_url ) . '">' . esc_html__( 'Home', 'dhali-breadcrumbs' ) . '</a></span> ';
	echo $separator_html . ' ';

	// FSE FIX: Get the actual queried page/post ID
	$current_object_id = get_queried_object_id();

	// Ensure we are actually on a post/page and not a generic archive
	if ( is_singular() && $current_object_id ) {

		// --- NEW CPT LOGIC: Inject Post Type Archive ---
		$post_type = get_post_type( $current_object_id );

		// If it's a Custom Post Type (not a standard page or blog post)
		if ( $post_type !== 'page' && $post_type !== 'post' ) {
			$post_type_obj = get_post_type_object( $post_type );

			// If the CPT has an archive enabled, inject it before the ancestors
			if ( $post_type_obj && $post_type_obj->has_archive ) {
				$archive_link  = get_post_type_archive_link( $post_type );
				$archive_title = $post_type_obj->labels->name; // Uses the Plural Label, e.g., "Programs"

				echo '<span class="dhali-ancestor-crumb"><a href="' . esc_url( $archive_link ) . '">' . esc_html( $archive_title ) . '</a></span> ';
				echo $separator_html . ' ';
			}
		}
		// ----------------------------------------------

		// --- NEW: TAXONOMY LOGIC ---
		// REPLACE 'program_colonie_type' with your actual taxonomy slug from CPT UI
		$taxonomy_slug = 'program_colonie_type';

		// Fetch the terms attached to this specific post
		$terms = get_the_terms( $current_object_id, $taxonomy_slug );

		// Check if terms exist and there wasn't an error
		if ( $terms && ! is_wp_error( $terms ) ) {
			// Grab the first term attached to the post
			$primary_term = $terms[0];
			$term_link    = get_term_link( $primary_term );
			$term_name    = $primary_term->name;

			// Output the term as a breadcrumb link
			echo '<span class="dhali-ancestor-crumb"><a href="' . esc_url( $term_link ) . '">' . esc_html( $term_name ) . '</a></span> ';
			echo $separator_html . ' ';
		}
		// ---------------------------

		// 2. Get Ancestors (For hierarchical sub-pages/sub-programs)
		$ancestors = get_post_ancestors( $current_object_id );

		if ( ! empty( $ancestors ) ) {
			$ancestors = array_reverse( $ancestors );

			foreach ( $ancestors as $ancestor_id ) {
				$ancestor_title = get_the_title( $ancestor_id );
				$ancestor_link  = get_permalink( $ancestor_id );

				echo '<span class="dhali-ancestor-crumb"><a href="' . esc_url( $ancestor_link ) . '">' . esc_html( $ancestor_title ) . '</a></span> ';
				echo $separator_html . ' ';
			}
		}

		// 3. Current Page Title (Plain text)
		$current_title = get_the_title( $current_object_id );

		echo '<span class="dhali-current-crumb">';
		echo esc_html( $current_title );
		echo '</span>';
	} else {
		// Fallback
		echo '<span class="dhali-current-crumb">';
		echo esc_html__( 'Current Page', 'dhali-breadcrumbs' );
		echo '</span>';
	}
	?>
</p>
