<?php
defined( 'ABSPATH' ) || exit;
get_header();
$parts = buro_generic_parts();
?>
<div class="layout-shell wp-content-shell">
<?php echo $parts[0]; ?>
<main class="wp-content" id="main">
<?php while ( have_posts() ) : the_post(); ?>
<article <?php post_class(); ?>>
<h1><?php the_title(); ?></h1>
<?php the_content(); wp_link_pages(); ?>
</article>
<?php endwhile; ?>
</main>
<?php echo $parts[1]; ?>
</div>
<?php get_footer(); ?>
