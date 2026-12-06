<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
		</div><!-- .miolo -->
		<div class="faixa-rodape" aria-hidden="true">
			<span>1:1</span><span></span><span>INS</span>
		</div>
	</main>

	<footer class="barra-status">
		<span><span class="tecla">F1</span> Ajuda</span>
		<span><span class="tecla">F2</span> Salvar</span>
		<span><span class="tecla">F3</span> Abrir</span>
		<span><span class="tecla">F9</span> Pwnar</span>
		<span><span class="tecla">Alt-X</span> Sair</span>
		<span>Nivel de ameaca: <?php echo esc_html( pwnd_threat_level() ); ?></span>
		<span class="direita">WordPress <?php echo esc_html( get_bloginfo( 'version' ) ); ?> &middot; Nitro Pascal v0.8</span>
	</footer>
</div>

<dialog id="aviso" aria-labelledby="aviso-titulo">
	<div class="canvas">
		<span class="fechar">[<span class="verd">&#9642;</span>]</span>
		<span class="titulo-dialogo" id="aviso-titulo">Nitro Pascal v0.8</span>
		<p><strong>AVISO DE SEGURANCA</strong></p>
		<p>Este site eh <span class="rosa">100% seguro</span>.</p>
		<p>Rodamos WordPress <?php echo esc_html( get_bloginfo( 'version' ) ); ?>, sem plugins,<br>e desligamos as atualizacoes pra nada quebrar.</p>
		<p class="cmt">(o que poderia dar errado?)</p>
		<form method="dialog"><button value="ok" autofocus>OK</button></form>
	</div>
</dialog>
<?php wp_footer(); ?>
</body>
</html>
