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

// Breadcrumbs are redundant on the front page.
if ( is_front_page() ) {
	return;
}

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

		// Resolve the optional parent independently of the permalink structure.
		$parent_mode  = $attributes['parentMode'] ?? 'auto';
		$parent_label = '';
		$parent_url   = '';

		if ( 'custom' === $parent_mode ) {
			$custom_label = trim( $attributes['parentLabel'] ?? '' );
			$custom_url   = trim( $attributes['parentUrl'] ?? '' );

			// Accept HTTP(S) URLs and root-relative paths, not protocol-relative URLs.
			$is_relative = 0 === strpos( $custom_url, '/' ) && 0 !== strpos( $custom_url, '//' );
			$is_absolute = preg_match( '~^https?://~i', $custom_url ) && wp_parse_url( $custom_url, PHP_URL_HOST );
			$is_clean    = false === strpos( $custom_url, '\\' ) && ! preg_match( '/[\x00-\x20\x7f]/', $custom_url );

			if ( '' !== $custom_label && ( $is_relative || $is_absolute ) && $is_clean && esc_url( $custom_url, array( 'http', 'https' ) ) ) {
				$parent_url   = $custom_url;
				$parent_label = $custom_label;
			}
		}

		// Incomplete or invalid custom settings fall back to automatic behavior.
		if ( 'none' !== $parent_mode && ! $parent_url ) {
			$post_type = get_post_type( $current_object_id );
			if ( $post_type && 'page' !== $post_type && 'post' !== $post_type ) {
				$post_type_obj = get_post_type_object( $post_type );
				if ( $post_type_obj && $post_type_obj->has_archive ) {
					$archive_link = get_post_type_archive_link( $post_type );
					if ( $archive_link ) {
						$parent_url   = $archive_link;
						$parent_label = $post_type_obj->labels->name;
					}
				}
			}
		}

		if ( esc_url( $parent_url ) && '' !== $parent_label ) {
			echo '<span class="dhali-ancestor-crumb"><a href="' . esc_url( $parent_url ) . '">' . esc_html( $parent_label ) . '</a></span> ';
			echo $separator_html . ' ';
		}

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

			// A term link can be a WP_Error. Skip it instead of breaking the page.
			if ( ! is_wp_error( $term_link ) && $term_link ) {
				echo '<span class="dhali-ancestor-crumb"><a href="' . esc_url( $term_link ) . '">' . esc_html( $term_name ) . '</a></span> ';
				echo $separator_html . ' ';
			}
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
		// Resolve the main query, not a post inside an archive's Query Loop.
		$current_title = __( 'Current Page', 'dhali-breadcrumbs' );

		if ( is_post_type_archive() ) {
			// The registered plural label, without an archive prefix.
			$current_title = post_type_archive_title( '', false ) ?: __( 'Archives', 'dhali-breadcrumbs' );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term          = get_queried_object();
			$current_title = $term instanceof WP_Term ? $term->name : __( 'Archives', 'dhali-breadcrumbs' );
		} elseif ( is_home() ) {
			$posts_page_id = (int) get_option( 'page_for_posts' );
			$current_title = ( $posts_page_id ? get_the_title( $posts_page_id ) : '' ) ?: __( 'Blog', 'dhali-breadcrumbs' );
		} elseif ( is_author() ) {
			$author        = get_queried_object();
			$current_title = $author instanceof WP_User ? $author->display_name : __( 'Archives', 'dhali-breadcrumbs' );
		} elseif ( is_date() ) {
			// Use the main query's date, independent of the global loop post.
			$compact_date = (string) get_query_var( 'm' );
			$year         = (int) get_query_var( 'year' );
			$month        = (int) get_query_var( 'monthnum' );
			$day          = (int) get_query_var( 'day' );

			if ( ! $year && strlen( $compact_date ) >= 4 ) {
				$year  = (int) substr( $compact_date, 0, 4 );
				$month = (int) substr( $compact_date, 4, 2 );
				$day   = (int) substr( $compact_date, 6, 2 );
			}

			$current_title = __( 'Archives', 'dhali-breadcrumbs' );
			if ( $year > 0 && $year <= 9999 && checkdate( $month ?: 1, $day ?: 1, $year ) ) {
				$format        = $day ? get_option( 'date_format' ) : ( $month ? _x( 'F Y', 'monthly archives date format', 'dhali-breadcrumbs' ) : _x( 'Y', 'yearly archives date format', 'dhali-breadcrumbs' ) );
				$current_title = wp_date( $format, gmmktime( 12, 0, 0, $month ?: 1, $day ?: 1, $year ), new DateTimeZone( 'UTC' ) );
			}
		} elseif ( is_search() ) {
			$current_title = __( 'Search Results', 'dhali-breadcrumbs' );
		} elseif ( is_404() ) {
			$current_title = __( 'Page Not Found', 'dhali-breadcrumbs' );
		} elseif ( is_archive() ) {
			$current_title = __( 'Archives', 'dhali-breadcrumbs' );
		}

		echo '<span class="dhali-current-crumb">';
		echo esc_html( $current_title );
		echo '</span>';
	}
	?>
</p>
