<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

if ( is_home() && ! is_paged() ) :
	?>
<pre class="banner" aria-label="307pwnd"><?php echo esc_html( pwnd_banner() ); ?>

<span class="am">Seguranca Ofensivamente Defensiva Ltda.</span></pre>
<p><span class="am"><?php bloginfo( 'description' ); ?></span><span class="cursor"></span></p>
<p class="cmt">C:\307PWND&gt; dir /blog /o-d</p>
	<?php
endif;

if ( is_archive() || is_search() ) :
	$heading = is_search() ? sprintf( 'Resultados para "%s"', get_search_query() ) : wp_strip_all_tags( get_the_archive_title() );
	?>
<h1 class="titulo"><?php echo esc_html( $heading ); ?><br><span class="am"><?php echo esc_html( pwnd_underline( $heading ) ); ?></span></h1>
	<?php
	if ( is_search() ) {
		get_search_form();
	}
endif;

if ( is_404() ) :
	?>
<h1 class="titulo">Erro 404<br><span class="am">=========</span></h1>
<pre>
Runtime error 404 at 0307:BEEF
Arquivo nao encontrado. Talvez o atacante tenha apagado antes de voce.
</pre>
<?php get_search_form(); ?>
<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">&lt; Voltar pro C:\</a></p>
	<?php
elseif ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'post-item' ); ?>>
	<h2 class="titulo"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><br><span class="am"><?php echo esc_html( pwnd_underline( get_the_title() ) ); ?></span></h2>
	<p class="meta">
		<?php echo esc_html( get_the_date( 'd/m/Y H\hi' ) ); ?>
		&middot; por <?php the_author_posts_link(); ?>
		<?php if ( has_category() ) : ?>&middot; <span class="cat-list"><?php the_category( ', ' ); ?></span><?php endif; ?>
	</p>
	<?php the_excerpt(); ?>
	<p><a class="lerMais" href="<?php the_permalink(); ?>">&gt; ler o resto_</a></p>
</article>
		<?php
	endwhile;
	?>
<nav class="paginacao" aria-label="Paginas">
	<?php
	echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		array(
			'prev_text' => '&lt;&lt; PgUp',
			'next_text' => 'PgDn &gt;&gt;',
		)
	);
	?>
</nav>
	<?php
else :
	?>
<p>Nada encontrado. Ou o SIEM ta desligado de novo.</p>
	<?php
	get_search_form();
endif;

get_footer();
