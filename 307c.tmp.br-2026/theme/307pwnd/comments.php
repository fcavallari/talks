<?php
if ( ! defined( 'ABSPATH' ) || post_password_required() ) {
	return;
}
?>
<section class="comments-area" id="comments">
	<?php if ( have_comments() ) : ?>
	<h2 class="titulo">Comentarios (<?php echo (int) get_comments_number(); ?>)<br><span class="am">===============</span></h2>
	<ol class="comment-list">
		<?php
		wp_list_comments(
			array(
				'style'       => 'ol',
				'avatar_size' => 64,
				'short_ping'  => true,
			)
		);
		?>
	</ol>
	<?php endif; ?>
	<?php
	comment_form(
		array(
			'title_reply'  => 'Deixe seu comentario (sim, a gente le. as vezes.)',
			'label_submit' => 'Enviar',
		)
	);
	?>
</section>
