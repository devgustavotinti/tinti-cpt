<?php
/** Painel "Tinti CPT": lista, cria, edita e remove tipos de conteúdo. */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Tinti CPT', 'Tinti CPT', 'manage_options', 'tinti-cpt', 'tinti_painel', 'dashicons-screenoptions', 58 );
	}
);

function tinti_tipos_de_campo() {
	return array(
		'text'     => 'Texto curto',
		'textarea' => 'Texto longo',
		'number'   => 'Número',
		'date'     => 'Data',
		'url'      => 'Link',
		'money'    => 'Valor em reais (R$)',
		'select'   => 'Lista de opções',
		'boolean'  => 'Sim / Não',
	);
}

function tinti_painel() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$acao = isset( $_GET['acao'] ) ? sanitize_key( $_GET['acao'] ) : '';
	echo '<div class="wrap">';
	if ( 'editar' === $acao ) {
		tinti_painel_formulario( isset( $_GET['tipo'] ) ? sanitize_key( $_GET['tipo'] ) : '' );
	} else {
		tinti_painel_lista();
	}
	echo '</div>';
}

function tinti_painel_lista() {
	$novo = admin_url( 'admin.php?page=tinti-cpt&acao=editar' );
	echo '<h1 class="wp-heading-inline">Tinti CPT: tipos de conteúdo</h1> <a href="' . esc_url( $novo ) . '" class="page-title-action">Adicionar novo</a><hr class="wp-header-end">';
	echo '<p><a class="button" href="' . esc_url( add_query_arg( 'modelo', 'imobiliaria', $novo ) ) . '">Usar modelo imobiliária</a></p>';
	echo '<p>Aqui você cria os conteúdos que o cliente vai cadastrar (obras, projetos, imóveis, veículos...) e os campos de cada um. Funciona como o cadastro de CPT do JetEngine.</p>';
	if ( isset( $_GET['salvo'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>Salvo.</p></div>';
	}
	tinti_painel_home();
	echo '<table class="widefat striped"><thead><tr><th>Nome</th><th>Como é salvo</th><th>Campos</th><th>Onde aparece</th><th>Para listar em outra página</th><th>Ações</th></tr></thead><tbody>';
	foreach ( tinti_tipos() as $slug => $tipo ) {
		$editar  = admin_url( 'admin.php?page=tinti-cpt&acao=editar&tipo=' . $slug );
		echo '<tr><td><strong><a href="' . esc_url( $editar ) . '">' . esc_html( $tipo['plural'] ) . '</a></strong></td>';
		echo '<td>' . ( 'post' === $tipo['base'] ? 'Post comum, categoria ' : 'CPT ' ) . '<code>' . esc_html( $slug ) . '</code></td>';
		echo '<td>' . esc_html( implode( ', ', wp_list_pluck( $tipo['campos'], 'rotulo' ) ) ) . '</td>';
		echo '<td>Seção "' . esc_html( $tipo['titulo'] ) . '" na home (com publicação) e <a href="' . esc_url( tinti_link_lista( $slug ) ) . '" target="_blank">página de listagem</a></td>';
		echo '<td><code>[tinti_lista tipo="' . esc_html( $slug ) . '"]</code><br><code>[tinti_catalogo tipo="' . esc_html( $slug ) . '"]</code></td>';
		echo '<td><a href="' . esc_url( $editar ) . '">Editar</a> | <form style="display:inline" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tinti_excluir"><input type="hidden" name="tipo" value="' . esc_attr( $slug ) . '">';
		wp_nonce_field( 'tinti_excluir_' . $slug );
		echo '<button type="submit" class="button-link-delete" onclick="return confirm(\'Remover este tipo? As publicações continuam no banco.\')">Excluir</button></form></td></tr>';
	}
	if ( ! tinti_tipos() ) {
		echo '<tr><td colspan="6">Nenhum tipo cadastrado.</td></tr>';
	}
	echo '</tbody></table>';
	tinti_painel_chave();
}

function tinti_linha_de_campo( $i, $chave, $campo ) {
	echo '<tr>';
	echo '<td><input type="hidden" name="campos[' . esc_attr( $i ) . '][chave]" value="' . esc_attr( $chave ) . '">';
	if ( $chave ) {
		echo '<p><code>' . esc_html( $chave ) . '</code></p>';
	}
	echo '<input type="text" class="widefat" name="campos[' . esc_attr( $i ) . '][rotulo]" value="' . esc_attr( $campo['rotulo'] ) . '" placeholder="Ex.: Cidade"></td>';
	echo '<td><select name="campos[' . esc_attr( $i ) . '][tipo]">';
	foreach ( tinti_tipos_de_campo() as $valor => $nome ) {
		echo '<option value="' . esc_attr( $valor ) . '"' . selected( $campo['tipo'], $valor, false ) . '>' . esc_html( $nome ) . '</option>';
	}
	echo '</select></td>';
	echo '<td><textarea rows="3" class="widefat" name="campos[' . esc_attr( $i ) . '][opcoes]" placeholder="Uma opção por linha (apenas Lista)">' . esc_textarea( implode( "\n", tinti_opcoes_campo( $campo ) ) ) . '</textarea></td>';
	echo '<td><label><input type="checkbox" name="campos[' . esc_attr( $i ) . '][card]" value="1"' . checked( ! empty( $campo['card'] ), true, false ) . '> Mostrar no card</label><br><label><input type="checkbox" name="campos[' . esc_attr( $i ) . '][publico]" value="1"' . checked( tinti_campo_publico( $campo ), true, false ) . '> Exibir no site</label><br><label><input type="checkbox" name="campos[' . esc_attr( $i ) . '][filtro]" value="1"' . checked( ! empty( $campo['filtro'] ), true, false ) . '> Permitir filtro</label></td>';
	echo '<td><button type="button" class="button-link-delete tinti-remover">Remover</button></td></tr>';
}

function tinti_painel_formulario( $slug ) {
	$tipo  = $slug ? tinti_tipo( $slug ) : null;
	$dados = $tipo ? $tipo : array( 'singular' => '', 'plural' => '', 'base' => 'cpt', 'icone' => 'dashicons-portfolio', 'galeria' => true, 'campos' => array(), 'etiqueta' => '', 'titulo' => '', 'texto' => '', 'botao' => '' );
	if ( ! $tipo && isset( $_GET['modelo'] ) && 'imobiliaria' === $_GET['modelo'] ) {
		$dados = tinti_modelo_imobiliaria();
	}
	echo '<h1>' . ( $tipo ? 'Editar: ' . esc_html( $tipo['plural'] ) : 'Novo tipo de conteúdo' ) . '</h1>';
	if ( isset( $_GET['erro'] ) ) {
		echo '<div class="notice notice-error"><p>Confira os nomes, o identificador e as opções dos campos de lista.</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tinti_salvar">';
	echo '<input type="hidden" name="editando" value="' . esc_attr( $tipo ? $slug : '' ) . '">';
	wp_nonce_field( 'tinti_salvar' );
	echo '<input type="hidden" name="tinti_schema" value="2">';

	echo '<h2>1. Geral</h2><table class="form-table">';
	foreach ( array( 'singular' => array( 'Nome no singular', 'Ex.: Obra' ), 'plural' => array( 'Nome no plural', 'Ex.: Obras' ) ) as $chave => $texto ) {
		echo '<tr><th><label for="' . esc_attr( $chave ) . '">' . esc_html( $texto[0] ) . '</label></th><td><input type="text" class="regular-text" required id="' . esc_attr( $chave ) . '" name="' . esc_attr( $chave ) . '" value="' . esc_attr( $dados[ $chave ] ) . '" placeholder="' . esc_attr( $texto[1] ) . '"></td></tr>';
	}
	if ( $tipo ) {
		// Identificador e forma de salvar ficam travados: mudar deixaria as publicações órfãs.
		echo '<tr><th>Identificador</th><td><code>' . esc_html( $slug ) . '</code> (' . ( 'post' === $dados['base'] ? 'post comum' : 'CPT' ) . ')</td></tr>';
	} else {
		echo '<tr><th><label for="slug">Identificador (endereço)</label></th><td><input type="text" class="regular-text" id="slug" name="slug" maxlength="20" value="' . esc_attr( isset( $_GET['modelo'] ) && 'imobiliaria' === $_GET['modelo'] ? 'imoveis' : '' ) . '" placeholder="Ex.: obras"><p class="description">Minúsculas, sem espaço. Em branco, sai do nome no plural.</p></td></tr>';
		echo '<tr><th>Como salvar</th><td><label><input type="radio" name="base" value="cpt" checked> CPT, com menu próprio no painel</label><br><label><input type="radio" name="base" value="post"> Post comum, numa categoria</label></td></tr>';
	}
	echo '<tr><th><label for="icone">Ícone do menu</label></th><td><input type="text" class="regular-text" id="icone" name="icone" value="' . esc_attr( $dados['icone'] ) . '"><p class="description">Nome de um <a href="https://developer.wordpress.org/resource/dashicons/" target="_blank" rel="noopener">Dashicon</a>.</p></td></tr>';
	echo '<tr><th>Galeria de fotos</th><td><label><input type="checkbox" name="galeria" value="1"' . checked( ! empty( $dados['galeria'] ), true, false ) . '> Permitir várias fotos</label></td></tr></table>';

	echo '<h2>2. Campos personalizados</h2><p>Desmarque Exibir no site para ocultar o campo nas interfaces públicas do Tinti CPT. Não armazene senhas ou documentos privados. Os valores de campos removidos permanecem no banco.</p><table class="widefat striped" style="max-width:1200px"><thead><tr><th>Nome do campo</th><th>Tipo</th><th>Opções</th><th>Exibição e filtro</th><th></th></tr></thead><tbody id="tinti-campos">';
	$i = 0;
	foreach ( $dados['campos'] as $chave => $campo ) {
		tinti_linha_de_campo( $i++, $chave, $campo );
	}
	echo '</tbody></table><template id="tinti-modelo-campo">';
	tinti_linha_de_campo( '__i__', '', array( 'rotulo' => '', 'tipo' => 'text' ) );
	echo '</template><p><button type="button" class="button" id="tinti-adicionar-campo">Adicionar campo</button></p>';

	echo '<h2>3. Textos da listagem no site</h2><table class="form-table">';
	foreach ( array( 'etiqueta' => 'Linha pequena acima do título', 'titulo' => 'Título da seção', 'texto' => 'Frase de apoio', 'botao' => 'Botão de contato na página de cada item' ) as $chave => $rotulo ) {
		echo '<tr><th><label for="' . esc_attr( $chave ) . '">' . esc_html( $rotulo ) . '</label></th><td><input type="text" class="large-text" id="' . esc_attr( $chave ) . '" name="' . esc_attr( $chave ) . '" value="' . esc_attr( $dados[ $chave ] ) . '"></td></tr>';
	}
	echo '<tr><th><label for="whatsapp">WhatsApp de atendimento (opcional)</label></th><td><input type="tel" class="regular-text" name="whatsapp" id="whatsapp" value="' . esc_attr( $dados['whatsapp'] ?? '' ) . '" placeholder="5519999999999"><p class="description">DDI + DDD + número. Usado no detalhe automático do item, sem modificar a configuração dos sites antigos.</p></td></tr>';
	echo '</table>';
	submit_button( 'Salvar' );
	echo '</form>';
	?>
	<script>
	(function () {
		var corpo = document.getElementById('tinti-campos');
		var proximo = corpo.rows.length;
		document.getElementById('tinti-adicionar-campo').addEventListener('click', function () {
			corpo.insertAdjacentHTML('beforeend', document.getElementById('tinti-modelo-campo').innerHTML.replace(/__i__/g, proximo++));
		});
		corpo.addEventListener('click', function (e) {
			if (e.target.classList.contains('tinti-remover')) { e.target.closest('tr').remove(); }
		});
	})();
	</script>
	<?php
}

/** Monta a definição a partir do formulário. Devolve array( slug, tipo ) ou null se inválido. */
function tinti_ler_formulario( $post ) {
	$editando = sanitize_key( isset( $post['editando'] ) ? $post['editando'] : '' );
	$singular = sanitize_text_field( isset( $post['singular'] ) ? $post['singular'] : '' );
	$plural   = sanitize_text_field( isset( $post['plural'] ) ? $post['plural'] : '' );
	$antigo   = $editando ? tinti_tipo( $editando ) : null;
	if ( '' === $singular || '' === $plural || ( $editando && ! $antigo ) ) {
		return null;
	}
	if ( $antigo ) {
		$slug = $editando;
		$base = $antigo['base'];
	} else {
		$pedido = ! empty( $post['slug'] ) && is_string( $post['slug'] ) ? $post['slug'] : $plural;
		$slug   = substr( sanitize_key( str_replace( '-', '_', sanitize_title( $pedido ) ) ), 0, 20 );
		$base   = isset( $post['base'] ) && 'post' === $post['base'] ? 'post' : 'cpt';
		$usados = array( 'post', 'page', 'attachment', 'revision', 'action', 'author', 'order', 'theme', 'type', 'category', 'tag' );
		if ( '' === $slug || 0 === strpos( $slug, 'wp_' ) || tinti_tipo( $slug ) || in_array( $slug, $usados, true ) || ( 'cpt' === $base && post_type_exists( $slug ) ) ) {
			return null;
		}
	}
	$campos = array();
	foreach ( isset( $post['campos'] ) ? (array) $post['campos'] : array() as $campo ) {
		if ( ! is_array( $campo ) ) {
			continue;
		}
		$rotulo = sanitize_text_field( isset( $campo['rotulo'] ) ? $campo['rotulo'] : '' );
		if ( '' === $rotulo ) {
			continue;
		}
		// A chave de um campo existente não muda, para o conteúdo já preenchido não se perder.
		$chave = sanitize_key( ! empty( $campo['chave'] ) ? $campo['chave'] : str_replace( '-', '_', sanitize_title( $rotulo ) ) );
		$base_chave = $chave ?: 'campo';
		$chave = $base_chave;
		$sufixo = 1;
		while ( 'galeria' === $chave || isset( $campos[ $chave ] ) ) {
			$chave = $base_chave . '_' . $sufixo++;
		}
		$tipo_campo       = isset( $campo['tipo'] ) && is_string( $campo['tipo'] ) && array_key_exists( $campo['tipo'], tinti_tipos_de_campo() ) ? $campo['tipo'] : 'text';
		$publico = ! empty( $campo['publico'] ) || ( ! isset( $post['tinti_schema'] ) && tinti_campo_publico( $antigo['campos'][ $chave ] ?? array() ) );
		$opcoes = isset( $campo['opcoes'] ) && is_string( $campo['opcoes'] ) ? preg_split( '/\R/', $campo['opcoes'] ) : array();
		$opcoes = tinti_opcoes_campo( array( 'opcoes' => array_slice( $opcoes, 0, 100 ) ) );
		if ( 'select' === $tipo_campo && ! $opcoes ) {
			return null;
		}
		$campos[ $chave ] = array( 'rotulo' => $rotulo, 'tipo' => $tipo_campo, 'card' => $publico && ! empty( $campo['card'] ), 'publico' => $publico, 'filtro' => $publico && ! empty( $campo['filtro'] ) && in_array( $tipo_campo, array( 'text', 'select', 'boolean', 'number', 'money' ), true ), 'opcoes' => $opcoes );
	}
	$dados = array(
		'singular' => $singular,
		'plural'   => $plural,
		'base'     => $base,
		'icone'    => sanitize_html_class( isset( $post['icone'] ) ? $post['icone'] : '' ),
		'campos'   => $campos,
	);
	foreach ( array( 'etiqueta', 'titulo', 'texto', 'botao' ) as $chave ) {
		$dados[ $chave ] = sanitize_text_field( isset( $post[ $chave ] ) ? $post[ $chave ] : '' );
	}
	$dados            = tinti_completar_tipo( $dados );
	$dados['galeria'] = ! empty( $post['galeria'] );
	$telefone = isset( $post['whatsapp'] ) && is_string( $post['whatsapp'] ) ? preg_replace( '/\D/', '', $post['whatsapp'] ) : '';
	if ( $telefone && ! preg_match( '/^\d{10,15}$/D', $telefone ) ) {
		return null;
	}
	$dados['whatsapp'] = $telefone;
	return array( $slug, $dados );
}

add_action(
	'admin_post_tinti_salvar',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sem permissão.' );
		}
		check_admin_referer( 'tinti_salvar' );
		$resultado = tinti_ler_formulario( wp_unslash( $_POST ) );
		if ( ! $resultado ) {
			$editando = sanitize_key( isset( $_POST['editando'] ) ? $_POST['editando'] : '' );
			wp_safe_redirect( admin_url( 'admin.php?page=tinti-cpt&acao=editar&erro=1&tipo=' . $editando ) );
			exit;
		}
		$tipos                  = tinti_tipos();
		$tipos[ $resultado[0] ] = $resultado[1];
		update_option( 'tinti_tipos', $tipos );
		update_option( 'tinti_atualizar_links', 1 );
		wp_safe_redirect( admin_url( 'admin.php?page=tinti-cpt&salvo=1' ) );
		exit;
	}
);

add_action(
	'admin_post_tinti_excluir',
	function () {
		$slug = sanitize_key( isset( $_POST['tipo'] ) && is_string( $_POST['tipo'] ) ? wp_unslash( $_POST['tipo'] ) : '' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sem permissão.' );
		}
		check_admin_referer( 'tinti_excluir_' . $slug );
		$tipos = tinti_tipos();
		unset( $tipos[ $slug ] );
		update_option( 'tinti_tipos', $tipos );
		update_option( 'tinti_atualizar_links', 1 );
		wp_safe_redirect( admin_url( 'admin.php?page=tinti-cpt&salvo=1' ) );
		exit;
	}
);

/** A home criada na ativação, ou null. */
function tinti_pagina_home() {
	$paginas = get_posts(
		array(
			'post_type'   => 'page',
			'post_status' => 'any',
			'meta_key'    => '_wp_page_template',
			'meta_value'  => 'tinti-home',
			'numberposts' => 1,
		)
	);
	return $paginas ? $paginas[0] : null;
}

function tinti_painel_home() {
	$home = tinti_pagina_home();
	if ( ! $home || ! tinti_tem_cliente() ) {
		return;
	}
	echo '<div class="card" style="max-width:none"><h2>Página inicial</h2>';
	if ( 'publish' === $home->post_status && 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $home->ID ) {
		echo '<p>"' . esc_html( $home->post_title ) . '" está publicada e é a página inicial. <a href="' . esc_url( home_url( '/' ) ) . '" target="_blank">Ver o site</a> | <a href="' . esc_url( get_edit_post_link( $home->ID ) ) . '">Editar textos</a></p>';
	} else {
		echo '<p>"' . esc_html( $home->post_title ) . '" ainda não é a página inicial do site.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tinti_publicar_home">';
		wp_nonce_field( 'tinti_publicar_home' );
		submit_button( 'Publicar e usar como página inicial', 'primary', 'submit', false );
		echo '</form>';
	}
	echo '</div>';
}

add_action(
	'admin_post_tinti_publicar_home',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( 'Sem permissão.' );
		}
		check_admin_referer( 'tinti_publicar_home' );
		$home = tinti_pagina_home();
		if ( $home && tinti_tem_cliente() && current_user_can( 'edit_post', $home->ID ) ) {
			wp_publish_post( $home->ID );
			// Rascunho nunca publicado não tem endereço; garante o definido no SEO.
			wp_update_post( array( 'ID' => $home->ID, 'post_name' => tinti_cfg( 'home', 'slug' ), 'post_status' => 'publish' ) );
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home->ID );
			do_action( 'litespeed_purge_all' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=tinti-cpt&salvo=1' ) );
		exit;
	}
);

function tinti_painel_chave() {
	$tem = (bool) get_option( 'tinti_github_chave' );
	echo '<h2>Atualizações pelo GitHub</h2><p>Versão instalada: <strong>' . esc_html( TINTI_VERSAO ) . '</strong>. Se o repositório for privado, cole aqui uma chave do GitHub só de leitura (Fine-grained token, acesso apenas a <code>' . esc_html( TINTI_REPO ) . '</code>, permissão Contents: Read-only).</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tinti_chave">';
	wp_nonce_field( 'tinti_chave' );
	echo '<input type="password" class="regular-text" name="chave" autocomplete="off" placeholder="' . ( $tem ? 'Chave salva. Cole outra para trocar.' : 'github_pat_...' ) . '"> ';
	submit_button( 'Salvar chave', 'secondary', 'submit', false );
	echo '</form>';
}

add_action(
	'admin_post_tinti_chave',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sem permissão.' );
		}
		check_admin_referer( 'tinti_chave' );
		$chave = sanitize_text_field( wp_unslash( isset( $_POST['chave'] ) ? $_POST['chave'] : '' ) );
		if ( $chave ) {
			update_option( 'tinti_github_chave', $chave, false );
			delete_site_transient( 'tinti_cpt_manifesto' );
			delete_site_transient( 'update_plugins' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=tinti-cpt&salvo=1' ) );
		exit;
	}
);