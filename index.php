<?php
defined( 'ABSPATH' ) || exit;
get_header();
$parts = buro_generic_parts();
?>
<div class="layout-shell wp-content-shell">
<?php echo $parts[0]; ?>
<main class="wp-content" id="main">
<?php if ( is_home() ) : ?><h1><?php echo esc_html( get_the_title( get_option( 'page_for_posts' ) ) ?: 'Блог' ); ?></h1><?php endif; ?>
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
<article <?php post_class(); ?>>
<?php if ( is_singular() ) : ?><h1><?php the_title(); ?></h1><?php the_content(); wp_link_pages(); ?>
<?php else : ?><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?><?php endif; ?>
</article>
<?php endwhile; the_posts_pagination(); else : ?><h1>Страница не найдена</h1><p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Вернуться на главную</a></p><?php endif; ?>
</main>
<?php echo $parts[1]; ?>
</div>
<?php get_footer(); ?>
