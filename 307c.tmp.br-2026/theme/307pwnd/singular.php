<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

while ( have_posts() ) :
	the_post();
	?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<h1 class="titulo"><?php the_title(); ?><br><span class="am"><?php echo esc_html( pwnd_underline( get_the_title() ) ); ?></span></h1>
	<?php if ( is_single() ) : ?>
	<p class="meta">
		<?php echo esc_html( get_the_date( 'd/m/Y H\hi' ) ); ?>
		&middot; por <?php the_author_posts_link(); ?>
		<?php if ( has_category() ) : ?>&middot; <span class="cat-list"><?php the_category( ', ' ); ?></span><?php endif; ?>
	</p>
	<?php endif; ?>

	<div class="entry-content">
		<?php the_content(); ?>
	</div>

	<?php if ( is_single() && has_tag() ) : ?>
	<p class="meta tag-list">tags: <?php the_tags( '', ' ', '' ); ?></p>
	<?php endif; ?>
</article>

	<?php if ( is_single() ) : ?>
<nav class="paginacao" aria-label="Posts">
	<span><?php previous_post_link( '%link', '&lt;&lt; %title' ); ?></span>
	<span><?php next_post_link( '%link', '%title &gt;&gt;' ); ?></span>
</nav>
	<?php endif; ?>

	<?php
	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
endwhile;

get_footer();
