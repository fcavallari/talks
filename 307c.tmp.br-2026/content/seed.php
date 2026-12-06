<?php
/**
 * 307pwnd content seed. Run with: ddev wp eval-file content/seed.php
 *
 * Idempotent-ish: it wipes the default "Hello world!" / "Sample Page" and any
 * earlier 307pwnd content (by slug) before inserting.
 * All people, companies and incidents here are fictional.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "Run me through WP-CLI.\n" );
}

function pwnd_p( ...$paras ) {
	$out = '';
	foreach ( $paras as $p ) {
		if ( 0 === strpos( $p, '<' ) ) {
			$out .= $p . "\n\n";
		} else {
			$out .= "<!-- wp:paragraph -->\n<p>" . $p . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
	}
	return trim( $out );
}
function pwnd_h( $t ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $t . "</h2>\n<!-- /wp:heading -->";
}
/** Admin card for the Equipe page: profile photo (if the theme has one) + name. */
function pwnd_admin( $login, $name, $desc ) {
	$img  = '';
	$u    = get_user_by( 'login', $login );
	$url  = ( $u && function_exists( 'pwnd_local_avatar_url' ) ) ? pwnd_local_avatar_url( $u ) : '';
	if ( $url ) {
		$img = '<img class="pwnd-foto" src="' . esc_url( wp_make_link_relative( $url ) ) . '" alt="' . esc_attr( $name ) . '" width="160" height="160">';
	}
	return "<!-- wp:html -->\n<div class=\"pwnd-admin\">" . $img . '<p><strong>' . $name . '</strong>: ' . $desc . "</p></div>\n<!-- /wp:html -->";
}
function pwnd_list( array $items ) {
	$li = '';
	foreach ( $items as $i ) {
		$li .= "<!-- wp:list-item -->\n<li>" . $i . "</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">\n" . $li . "</ul>\n<!-- /wp:list -->";
}
function pwnd_code( $t ) {
	return "<!-- wp:code -->\n<pre class=\"wp-block-code\"><code>" . esc_html( $t ) . "</code></pre>\n<!-- /wp:code -->";
}
function pwnd_quote( $t, $cite ) {
	return "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>" . $t . "</p>\n<!-- /wp:paragraph --><cite>" . $cite . "</cite></blockquote>\n<!-- /wp:quote -->";
}

// ---------------------------------------------------------------- settings
update_option( 'blogname', '307pwnd' );
update_option( 'blogdescription', 'O %temp% nao para... e o nosso backlog tambem nao.' );
update_option( 'timezone_string', 'America/Sao_Paulo' );
update_option( 'date_format', 'd/m/Y' );
update_option( 'time_format', 'H\hi' );
update_option( 'posts_per_page', 6 );
update_option( 'default_comment_status', 'open' );
update_option( 'comment_moderation', 0 );
update_option( 'comment_previously_approved', 0 );
update_option( 'users_can_register', 0 );
WP_CLI::runcommand( 'rewrite structure "/%year%/%monthnum%/%postname%/"', array( 'exit_error' => false ) );

// ---------------------------------------------------------------- clean defaults
// post_name__in, not 'name': a 'name' query is singular, and WP_Query hides a
// draft (the default Privacy Policy page) from a singular query run with no user.
foreach ( array( 'hello-world', 'sample-page', 'privacy-policy' ) as $slug ) {
	foreach ( get_posts( array( 'post_name__in' => array( $slug ), 'post_type' => array( 'post', 'page' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $old ) {
		wp_delete_post( $old->ID, true );
	}
}

update_option( 'wp_page_for_privacy_policy', 0 );

// ---------------------------------------------------------------- people (fictional)
$people = array(
	'hackerman'   => array( 'Hackerman da Silva', 'author', 'Red team. Hackeia o tempo. Usa oculos escuros dentro do datacenter.' ),
	'estagiaria'  => array( 'Estagiaria do SOC', 'author', 'Le logs em voz alta. Ja salvou a empresa 3 vezes e ninguem agradeceu.' ),
	'ciso'        => array( 'Dr. Ciso Compliance', 'editor', 'CISO. Tem 47 certificacoes e uma planilha pra cada uma.' ),
	'pato'        => array( 'Pato Laqueado', 'author', 'Threat intel. Nao sabemos se eh uma pessoa ou um APT.' ),
	'blueteam'    => array( 'Blue Team Futebol Clube', 'author', 'Defesa. Ultima linha entre a internet e a cafeteira inteligente.' ),
	// The real admins of the site (easter egg: they show up in the PoC's user dump).
	'antizes.namorals'  => array( 'Antizes NaMorals', 'administrator', 'Administrador. Resolve tudo na moral. Aprovou o patch do WP2Shell "pra semana que vem".' ),
	'fernando.nomercys' => array( 'Fernando NoMercys', 'administrator', 'Administrador. Sem misericordia: fecha todo chamado de seguranca como "nao reproduzivel".' ),
);
$uid = array();
foreach ( $people as $login => $info ) {
	$u = get_user_by( 'login', $login );
	if ( ! $u ) {
		$id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => wp_generate_password( 32, true, true ),
				'user_email'   => $login . '@307pwnd.ddev.site',
				'display_name' => $info[0],
				'nickname'     => $info[0],
				'role'         => $info[1],
				'description'  => $info[2],
			)
		);
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id );
		}
		$uid[ $login ] = $id;
	} else {
		$uid[ $login ] = $u->ID;
	}
}

// ---------------------------------------------------------------- categories
$cats = array(
	'incidentes'   => 'Incidentes',
	'threat-intel' => 'Threat Intel',
	'dicas'        => 'Dicas de Seguranca',
	'comunicados'  => 'Comunicados',
	'cases'        => 'Cases de Sucesso (?)',
);
$cid = array();
foreach ( $cats as $slug => $name ) {
	$t = term_exists( $slug, 'category' );
	if ( ! $t ) {
		$t = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
	}
	$cid[ $slug ] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
}
wp_update_term( 1, 'category', array( 'name' => 'Sem categoria', 'slug' => 'sem-categoria' ) );

// ---------------------------------------------------------------- posts
$posts = array(
	array(
		'slug'    => 'site-100-seguro-wordpress-7',
		'title'   => 'Nosso site eh 100% seguro: WordPress 7.0, zero plugins',
		'author'  => 'ciso',
		'date'    => '2026-07-01 09:00:00',
		'cats'    => array( 'comunicados' ),
		'tags'    => array( 'wordpress', 'hardening', 'confia' ),
		'content' => pwnd_p(
			'Depois da auditoria anual (feita por mim, em mim mesmo), temos o prazer de anunciar: o site da 307pwnd agora roda <strong>WordPress 7.0 puro</strong>. Sem plugins. Sem tema de marketplace. Sem nada.',
			'Todo mundo sabe que as falhas de WordPress estao nos plugins. No core, vulnerabilidade critica eh coisa rara, tipo eclipse ou reuniao que podia ser email e nao foi.',
			pwnd_h( 'Nossa estrategia de defesa' ),
			pwnd_list(
				array(
					'Zero plugins: superficie de ataque minima.',
					'Senha do admin com 64 caracteres (anotada num post-it, mas dentro da gaveta).',
					'WAF configurado em modo "observar e torcer".',
					'Atualizacoes automaticas <em>desligadas</em> pra garantir estabilidade (ver post de 15/07).',
				)
			),
			'Se alguem conseguir invadir esse site sem login, sem plugin e sem interacao, eu pago um cafe. Coado. Sem acucar.',
			'<!-- wp:paragraph {"className":"cmt"} --><p class="cmt">// nota do editor: o CISO nao se responsabiliza por apostas feitas antes de 17/07.</p><!-- /wp:paragraph -->'
		),
	),
	array(
		'slug'    => 'atualizacoes-automaticas-desligadas',
		'title'   => 'Desligamos as atualizacoes automaticas (pra nada quebrar)',
		'author'  => 'ciso',
		'date'    => '2026-07-15 18:30:00',
		'cats'    => array( 'comunicados' ),
		'tags'    => array( 'change-management', 'estabilidade' ),
		'content' => pwnd_p(
			'Comunicado interno que vazou pro blog porque alguem clicou em Publicar em vez de Salvar rascunho.',
			'A partir de hoje, <strong>nenhuma atualizacao</strong> sera aplicada no site sem passar pelo Comite de Mudancas, que se reune trimestralmente, se der quorum.',
			pwnd_code( "// wp-config.php\ndefine( 'AUTOMATIC_UPDATER_DISABLED', true ); // aprovado pelo comite\ndefine( 'WP_AUTO_UPDATE_CORE', false );      // ata no SharePoint" ),
			'Motivos: (1) da ultima vez que atualizamos, o botao de Enviar mudou de cor; (2) o fornecedor do tema sumiu; (3) eh sexta-feira.',
			'Qualquer duvida, abram um ticket. A fila atual eh de 359 tickets, mas a gente chega la.'
		),
	),
	array(
		'slug'    => 'politica-de-senhas-2026',
		'title'   => 'Politica de senhas 2026: senha123 agora so com emoji',
		'author'  => 'estagiaria',
		'date'    => '2026-08-04 10:12:00',
		'cats'    => array( 'dicas' ),
		'tags'    => array( 'senhas', 'mfa', 'compliance' ),
		'content' => pwnd_p(
			'Apos 14 reunioes, o comite aprovou a nova politica de senhas da empresa. Os requisitos sao:',
			pwnd_list(
				array(
					'Minimo de 8 caracteres, sendo pelo menos 1 emoji de cafe.',
					'Nao pode conter o nome do seu pet. A gente sabe que eh <code>Thor2024!</code>.',
					'Troca a cada 30 dias. Sim, sabemos que o NIST diz o contrario. O auditor nao leu.',
					'MFA obrigatorio, exceto para a diretoria, que "nao tem tempo pra isso".',
				)
			),
			'Duvidas frequentes: <em>"posso usar Senha123@ se eu trocar o @ por #?"</em>. Nao.',
			pwnd_quote( 'A senha mais segura eh aquela que nem voce lembra. Por isso o reset de senha eh o sistema mais usado da empresa.', 'Estagiaria do SOC, 3h da manha' )
		),
	),
	array(
		'slug'    => 'post-mortem-honeypot-impressora',
		'title'   => 'Post-mortem: o honeypot era a impressora da recepcao',
		'author'  => 'blueteam',
		'date'    => '2026-08-19 16:45:00',
		'cats'    => array( 'incidentes' ),
		'tags'    => array( 'post-mortem', 'iot', 'honeypot' ),
		'content' => pwnd_p(
			'<strong>Resumo:</strong> passamos tres semanas monitorando um "atacante sofisticado" que interagia com nosso honeypot toda manha as 8h. Era a impressora da recepcao tentando mandar digitalizacao por SMB1.',
			pwnd_h( 'Linha do tempo' ),
			pwnd_code( "08:00  honeypot: conexao SMB1 de 10.0.0.42\n08:00  SOC: \"APT detectado!!\"\n08:01  CISO: liga pro jornal\n08:30  estagiaria: \"gente... 10.0.0.42 eh a HP da recepcao\"\n08:31  silencio\n08:45  CISO: desliga pro jornal" ),
			pwnd_h( 'Licoes aprendidas' ),
			pwnd_list(
				array(
					'Inventario de ativos existe por um motivo.',
					'SMB1 em 2026 deveria ser crime. Abrimos chamado pra desligar (ticket #360).',
					'A impressora foi promovida a membro honorario do Red Team.',
				)
			),
			'Formato blameless, como manda o figurino. Mas todo mundo sabe que foi o Hackerman que ligou o honeypot na VLAN errada.'
		),
	),
	array(
		'slug'    => 'apt-307-pato-laqueado-cafeteiras',
		'title'   => 'Threat Intel: APT-307 "Pato Laqueado" mira cafeteiras inteligentes',
		'author'  => 'pato',
		'date'    => '2026-09-02 07:30:00',
		'cats'    => array( 'threat-intel' ),
		'tags'    => array( 'apt', 'iot', 'cafe', 'ioc' ),
		'content' => pwnd_p(
			'Nossa equipe de inteligencia (eu) identificou uma nova campanha do grupo APT-307, conhecido como <em>Pato Laqueado</em>. O alvo: cafeteiras conectadas em escritorios de seguranca.',
			'<strong>Impacto:</strong> cafe descafeinado servido sem aviso. Produtividade do SOC caiu 87%. Dois analistas pediram demissao.',
			pwnd_h( 'Indicadores de comprometimento (IoCs)' ),
			pwnd_code( 'dominio:  descafeinado[.]tmp[.]br' . "\n" . 'UA:       Mozilla/5.0 (Cafeteira; ARM) Expresso/0.1' . "\n" . 'hash:     d3c4f3!n4d0-not-a-real-hash' . "\n" . 'mutex:    Global\\SemCafeNaoTemSOC' . "\n" . 'YARA:     rule pato_laqueado { strings: $a = "descafeinado" condition: $a }' ),
			'Recomendacao: segmente a rede da copa. Sim, a cafeteira estava na mesma VLAN do controlador de dominio.',
			'<!-- wp:paragraph {"className":"cmt"} --><p class="cmt">// TLP:CLEAR. Pode compartilhar. Ninguem vai acreditar mesmo.</p><!-- /wp:paragraph -->'
		),
	),
	array(
		'slug'    => 'waf-estagiario-lendo-logs',
		'title'   => 'Nosso novo WAF: um estagiario lendo logs em voz alta',
		'author'  => 'hackerman',
		'date'    => '2026-09-23 14:00:00',
		'cats'    => array( 'comunicados', 'dicas' ),
		'tags'    => array( 'waf', 'ia', 'budget' ),
		'content' => pwnd_p(
			'O orcamento de 2026 foi todo pra "iniciativas de IA" (um chatbot que responde "nao sei" em 14 idiomas). Sobrou pouco pro WAF.',
			'Solucao criativa: contratamos um estagiario que le os access logs em voz alta. Quando ouve <code>UNION SELECT</code>, ele grita. Quando ouve <code>/wp-json/batch/v1</code>, ele... bom, ele nao sabia que isso existia. Nem a gente.',
			pwnd_list(
				array(
					'Latencia media: 4 horas (ele almoca).',
					'Taxa de falso positivo: alta. Ele grita com qualquer apostrofo.',
					'Custo: 1 vale-refeicao e muita paciencia.',
				)
			),
			'Lembrete serio no meio da piada: WAF compra tempo, nao substitui patch. Hosts e Cloudflare bloquearam o WP2Shell antes da correcao sair, mas so quem atualizou ficou tranquilo de verdade.'
		),
	),
	array(
		'slug'    => 'como-fazer-report-que-nao-vai-pro-spam',
		'title'   => 'Guia: como mandar um report de vuln que nao vai pro spam',
		'author'  => 'estagiaria',
		'date'    => '2026-10-14 11:20:00',
		'cats'    => array( 'dicas' ),
		'tags'    => array( 'disclosure', 'bug-bounty', 'ai-slop' ),
		'content' => pwnd_p(
			'Recebemos 2000% mais reports esse ano. Metade era alucinacao de IA, a outra metade era duplicado. Entao fica a dica:',
			pwnd_h( 'Faca' ),
			pwnd_list(
				array(
					'Informe a versao correta do produto afetado.',
					'Seja conciso. Ninguem precisa de 12 paragrafos sobre CVSS.',
					'Mande evidencias: HAR, pcap, video (sem ficar balancando o mouse igual maluco).',
				)
			),
			pwnd_h( 'Nao faca' ),
			pwnd_list(
				array(
					'Nao seja um "meat proxy": copiar e colar a resposta do LLM sem ler nao eh pesquisa.',
					'Nao floreie o impacto. "Pode derrubar a internet" num XSS self eh demais.',
					'Nao faca terrorismo no Twitter antes de reportar.',
				)
			),
			'Nosso <code>security.txt</code> esta em <a href="/.well-known/security.txt">/.well-known/security.txt</a>. Recompensa: adesivo e gratidao eterna.'
		),
	),
	array(
		'slug'    => 'zero-incidentes-em-2026',
		'title'   => 'Case de sucesso: zero incidentes registrados em 2026',
		'author'  => 'ciso',
		'date'    => '2026-11-10 09:00:00',
		'cats'    => array( 'cases' ),
		'tags'    => array( 'metricas', 'siem', 'board' ),
		'content' => pwnd_p(
			'Tenho orgulho de apresentar ao board nossos numeros de 2026:',
			'<!-- wp:table --><figure class="wp-block-table"><table><thead><tr><th>Metrica</th><th>Valor</th></tr></thead><tbody><tr><td>Incidentes registrados</td><td>0</td></tr><tr><td>Alertas no SIEM</td><td>0</td></tr><tr><td>Dias com o SIEM ligado</td><td>0</td></tr><tr><td>Cafes consumidos pelo SOC</td><td>48.213</td></tr></tbody></table></figure><!-- /wp:table -->',
			'Correlacao nao eh causalidade, mas eh uma otima apresentacao de slides.',
			'Proximo passo: religar o SIEM. Depois do bonus.'
		),
	),
	array(
		'slug'    => 'o-temp-nao-para',
		'title'   => 'Comunicado: o %temp% nao para (vamos estar na 307c!)',
		'author'  => 'hackerman',
		'date'    => '2026-12-01 20:07:00',
		'cats'    => array( 'comunicados' ),
		'tags'    => array( '307c', 'eventos', 'wp2shell' ),
		'content' => pwnd_p(
			'A equipe toda vai estar na <a href="https://307c.tmp.br/">307 Temporary Security Conference</a>, dias 5 e 6 de dezembro, na PUC Consolacao, em Sao Paulo.',
			'Domingo, 13h, tem palestra sobre o <strong>WP2Shell</strong>: a cadeia de duas falhas no core do WordPress que virou RCE sem login. O palestrante prometeu uma demo ao vivo.',
			'Nao se preocupem: nosso site esta 100% seguro. Estamos no 7.0, sem plugins, e com atualizacoes desligadas. O que poderia dar errado?',
			'<!-- wp:paragraph {"className":"cmt"} --><p class="cmt">// C:\TEMP&gt; echo "boa sorte, palestrante"</p><!-- /wp:paragraph -->'
		),
	),
);

foreach ( $posts as $p ) {
	foreach ( get_posts( array( 'post_name__in' => array( $p['slug'] ), 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1 ) ) as $old ) {
		wp_delete_post( $old->ID, true );
	}
	$id = wp_insert_post(
		array(
			'post_title'     => $p['title'],
			'post_name'      => $p['slug'],
			'post_content'   => $p['content'],
			'post_status'    => 'publish',
			'post_author'    => $uid[ $p['author'] ],
			'post_date'      => $p['date'],
			'post_category'  => array_map( fn( $c ) => $cid[ $c ], $p['cats'] ),
			'tags_input'     => $p['tags'],
			'comment_status' => 'open',
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id );
	}
	WP_CLI::log( "post  #$id  {$p['slug']}" );
}

// ---------------------------------------------------------------- comments
$comments = array(
	'site-100-seguro-wordpress-7'        => array( array( 'Pesquisador Anonimo', 'Aposta aceita. Pode ir passando o cafe.' ), array( 'Estagiaria do SOC', 'Chefe, a gente nao devia ligar as atualizacoes?' ), array( 'Antizes NaMorals', 'Relaxa, ta tudo na moral. Eu sou admin.' ), array( 'Fernando NoMercys', 'Chamado fechado: nao reproduzivel.' ) ),
	'post-mortem-honeypot-impressora'    => array( array( 'HP LaserJet 4000', 'SCAN TO SMB FAILED. RETRYING.' ) ),
	'apt-307-pato-laqueado-cafeteiras'   => array( array( 'Gerente da Copa', 'Isso explica muita coisa.' ) ),
	'waf-estagiario-lendo-logs'          => array( array( 'Estagiario do WAF', 'UNION SELECT!!! ah nao, era o nome de uma banda.' ) ),
	'o-temp-nao-para'                    => array( array( 'Fio', 'Pode deixar que eu cuido da demo. ;)' ) ),
);
foreach ( $comments as $slug => $list ) {
	$post = get_page_by_path( $slug, OBJECT, 'post' );
	if ( ! $post ) {
		continue;
	}
	foreach ( $list as $i => $c ) {
		$by = get_user_by( 'login', (string) array_search( $c[0], array_map( fn( $x ) => $x[0], $people ), true ) );
		wp_insert_comment(
			array(
				'comment_post_ID'      => $post->ID,
				'comment_author'       => $c[0],
				'comment_author_email' => $by ? $by->user_email : 'visitante@307pwnd.ddev.site',
				'user_id'              => $by ? $by->ID : 0,
				'comment_content'      => $c[1],
				'comment_approved'     => 1,
				'comment_date'         => gmdate( 'Y-m-d H:i:s', strtotime( $post->post_date ) + 3600 * ( $i + 2 ) ),
			)
		);
	}
}

// ---------------------------------------------------------------- pages
$pages = array(
	'sobre'      => array(
		'Sobre',
		1,
		pwnd_p(
			'A <strong>307pwnd Seguranca Ofensivamente Defensiva Ltda.</strong> nasceu em 2012 num %temp% qualquer, quando alguem perguntou "e se a gente fizesse pentest com estilo?".',
			'Desde entao protegemos (ou tentamos proteger) empresas de todos os tamanhos contra ransomware, phishing, APTs e, principalmente, contra elas mesmas.',
			pwnd_h( 'Nossos valores' ),
			pwnd_list(
				array(
					'<strong>Transparencia:</strong> todo incidente vira post-mortem. Alguns viram palestra.',
					'<strong>Humildade:</strong> nenhum sistema eh 100% seguro. Exceto o nosso site (ver blog).',
					'<strong>Cafe:</strong> nao negociavel.',
				)
			)
		),
	),
	'servicos'   => array(
		'Servicos',
		2,
		pwnd_p(
			'Escolha o pacote ideal para sua empresa:',
			'<!-- wp:table --><figure class="wp-block-table"><table><thead><tr><th>Pacote</th><th>O que inclui</th><th>Preco</th></tr></thead><tbody><tr><td>Pentest Expresso</td><td>5 minutos de nmap e um PDF de 300 paginas</td><td>R$ 307</td></tr><tr><td>Firewall Quantico</td><td>Bloqueia e libera o trafego ao mesmo tempo</td><td>Sob consulta (e sob superposicao)</td></tr><tr><td>Auditoria Astrologica</td><td>Analisamos o mapa astral do seu SOC</td><td>R$ 0,00 + mercurio retrogrado</td></tr><tr><td>Resposta a Incidente</td><td>A gente atende. Eventualmente.</td><td>Por hora, inclusive as que a gente dormiu</td></tr></tbody></table></figure><!-- /wp:table -->',
			'Todos os pacotes incluem um adesivo e um certificado de "Empresa Segura" valido ate o proximo 0-day.'
		)
	),
	'equipe'     => array(
		'Equipe',
		3,
		pwnd_p(
			'Conheca as mentes brilhantes (e cansadas) por tras da 307pwnd:',
			pwnd_list(
				array(
					'<strong>Dr. Ciso Compliance</strong>: CISO. 47 certificacoes, 0 senhas lembradas.',
					'<strong>Hackerman da Silva</strong>: Red Team. Hackeia o tempo; nao sabe configurar a impressora.',
					'<strong>Estagiaria do SOC</strong>: a pessoa mais competente do predio.',
					'<strong>Pato Laqueado</strong>: Threat Intel. Pode ser um APT.',
					'<strong>Blue Team Futebol Clube</strong>: defesa. Joga em casa, toma gol de fora.',
				)
			),
			pwnd_h( 'Administradores do site' ),
			pwnd_admin( 'antizes.namorals', 'Antizes NaMorals', 'admin. Resolve tudo na moral, inclusive incidente.' ),
			pwnd_admin( 'fernando.nomercys', 'Fernando NoMercys', 'admin. Nao tem misericordia de chamado aberto.' )
		),
	),
	'bug-bounty' => array(
		'Bug Bounty',
		4,
		pwnd_p(
			'Achou uma falha? Parabens! Nosso programa de bug bounty paga:',
			pwnd_list(
				array(
					'Critica: 1 adesivo holografico + mencao honrosa no Slack.',
					'Alta: 1 adesivo normal.',
					'Media: um "valeu irmao" sincero.',
					'Baixa / alucinacao de IA: voce vai virar exemplo numa palestra.',
				)
			),
			'Escopo: <code>*.307pwnd.ddev.site</code>. Fora de escopo: a cafeteira (ja foi pwnada pelo APT-307).',
			'Envie para <code>security@307pwnd.ddev.site</code>. Respondemos em ate 90 dias ou 1 release, o que vier depois.'
		),
	),
	'contato'    => array(
		'Contato',
		5,
		pwnd_p(
			pwnd_code( "C:\\307PWND> type CONTATO.TXT\n\nEmail ......... contato@307pwnd.ddev.site\nTelefone ...... (11) 3070-0307 (toca, mas ninguem atende)\nEndereco ...... 127.0.0.1, porta 443\nHorario ....... 24/7, exceto feriados, ferias e Serra da Mantiqueira" ),
			'Ou deixe um comentario em qualquer post. A gente le. As vezes.'
		),
	),
);
$page_ids = array();
foreach ( $pages as $slug => $pg ) {
	foreach ( get_posts( array( 'post_name__in' => array( $slug ), 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1 ) ) as $old ) {
		wp_delete_post( $old->ID, true );
	}
	$page_ids[ $slug ] = wp_insert_post(
		array(
			'post_type'      => 'page',
			'post_title'     => $pg[0],
			'post_name'      => $slug,
			'menu_order'     => $pg[1],
			'post_content'   => $pg[2],
			'post_status'    => 'publish',
			'post_author'    => $uid['ciso'],
			'comment_status' => 'closed',
		)
	);
	WP_CLI::log( "page  #{$page_ids[ $slug ]}  $slug" );
}

// ---------------------------------------------------------------- menu
$menu_name = 'Topo 307pwnd';
$menu      = wp_get_nav_menu_object( $menu_name );
if ( $menu ) {
	wp_delete_nav_menu( $menu->term_id );
}
$menu_id = wp_create_nav_menu( $menu_name );
wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'Home', 'menu-item-url' => home_url( '/' ), 'menu-item-status' => 'publish', 'menu-item-type' => 'custom' ) );
$blog_parent = wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'Blog', 'menu-item-url' => home_url( '/' ), 'menu-item-status' => 'publish', 'menu-item-type' => 'custom' ) );
foreach ( $cid as $slug => $term_id ) {
	wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => $cats[ $slug ], 'menu-item-object' => 'category', 'menu-item-object-id' => $term_id, 'menu-item-type' => 'taxonomy', 'menu-item-parent-id' => $blog_parent, 'menu-item-status' => 'publish' ) );
}
foreach ( $page_ids as $slug => $pid ) {
	wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-object' => 'page', 'menu-item-object-id' => $pid, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
}
$locations         = get_theme_mod( 'nav_menu_locations', array() );
$locations['topo'] = $menu_id;
set_theme_mod( 'nav_menu_locations', $locations );

WP_CLI::success( 'Conteudo 307pwnd semeado. O %temp% nao para.' );
