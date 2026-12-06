<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="caixotao">
	<nav class="menuzinho" aria-label="Menu principal">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'topo',
				'container'      => false,
				'fallback_cb'    => 'pwnd_fallback_menu',
				'depth'          => 2,
			)
		);
		?>
		<span class="relogio" id="relogio" aria-hidden="true">--:--:--</span>
	</nav>

	<main class="janela" id="conteudo">
		<div class="faixa-arquivo" aria-hidden="true">
			<span>[<span class="verd">&#9642;</span>]</span>
			<span class="titulo-arquivo"><?php echo esc_html( pwnd_window_title() ); ?></span>
			<span>1=[<span class="verd">&#8597;</span>]</span>
		</div>
		<div class="miolo">
