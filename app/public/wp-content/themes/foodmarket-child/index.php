<?php
defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main">
	<?php
	if ( have_posts() ) {
		while ( have_posts() ) {
			the_post();
			the_title( '<h1 class="entry-title">', '</h1>' );
			the_content();
		}
	} else {
		echo '<p>' . esc_html__( 'Nothing here yet.', 'foodmarket-child' ) . '</p>';
	}
	?>
</main>
<?php
get_footer();
