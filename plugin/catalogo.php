<?php
/** Catálogo filtrável em qualquer página, sem Elementor Pro ou JetEngine. */
defined( 'ABSPATH' ) || exit;

/** Somente os campos públicos marcados pelo administrador podem ser pesquisados. */
function tinti_filtros_tipo( $tipo ) {
	return array_filter( $tipo['campos'], function ( $campo ) {
		return tinti_campo_publico( $campo ) && ! empty( $campo['filtro'] ) && in_array( $campo['tipo'], array( 'text', 'select', 'boolean', 'number', 'money' ), true );
	} );
}

function tinti_parametro_catalogo( $nome ) {
	return isset( $_GET[ $nome ] ) && is_string( $_GET[ $nome ] ) ? wp_unslash( $_GET[ $nome ] ) : '';
}

/** Retorna consulta e valores aceitos, nunca usa chaves de metadados fornecidas pelo visitante. */
function tinti_ler_filtros( $tipo, $prefixo, $entrada ) {
	$meta = array( 'relation' => 'AND' );
	$valores = array();
	foreach ( tinti_filtros_tipo( $tipo ) as $chave => $campo ) {
		$numerico = in_array( $campo['tipo'], array( 'number', 'money' ), true );
		$regras = $numerico ? array( '_min' => '>=', '_max' => '<=' ) : array( '_eq' => '=' );
		foreach ( $regras as $sufixo => $comparacao ) {
			$nome = $prefixo . 'f_' . $chave . $sufixo;
			$valor = tinti_validar_campo( $entrada[ $nome ] ?? '', $campo );
			if ( null === $valor || '' === $valor ) {
				continue;
			}
			$valores[ $nome ] = $valor;
			$clausula = array( 'key' => 'tinti_' . $chave, 'value' => $valor, 'compare' => $comparacao );
			if ( $numerico ) {
				$clausula['type'] = 'DECIMAL(20,6)';
				// Metadados vazios não representam zero.
				$meta[] = array( 'key' => 'tinti_' . $chave, 'value' => '', 'compare' => '!=' );
			}
			$meta[] = $clausula;
		}
	}
	return array( count( $meta ) > 1 ? $meta : array(), $valores );
}

function tinti_catalogo( $atributos ) {
	$atributos = shortcode_atts( array( 'tipo' => '', 'quantidade' => 12 ), $atributos, 'tinti_catalogo' );
	$slug = sanitize_key( $atributos['tipo'] );
	$tipo = tinti_tipo( $slug );
	if ( ! $tipo ) {
		return '';
	}
	$prefixo = 'tc_' . $slug . '_';
	$nome_pagina = $prefixo . 'pagina';
	$pagina = max( 1, min( 10000, absint( tinti_parametro_catalogo( $nome_pagina ) ) ) );
	$entrada = wp_unslash( $_GET );
	list( $meta, $valores ) = tinti_ler_filtros( $tipo, $prefixo, $entrada );
	$args = array(
		'post_type' => 'post' === $tipo['base'] ? 'post' : $slug,
		'post_status' => 'publish',
		'has_password' => false,
		'posts_per_page' => max( 1, min( 48, absint( $atributos['quantidade'] ) ) ),
		'paged' => $pagina,
		'ignore_sticky_posts' => true,
		'fields' => 'ids',
		'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ),
	);
	if ( 'post' === $tipo['base'] ) {
		$args['category_name'] = $slug;
	}
	if ( $meta ) {
		$args['meta_query'] = $meta;
	}
	$busca = new WP_Query( $args );
	$url = is_singular() ? get_permalink( get_queried_object_id() ) : tinti_link_lista( $slug );
	$url = $url ?: home_url( '/' );
	$partes = wp_parse_url( $url );
	$fixos = array();
	if ( ! empty( $partes['query'] ) ) {
		parse_str( $partes['query'], $fixos );
	}
	$filtros = tinti_filtros_tipo( $tipo );
	ob_start();
	?>
	<div class="tinti-lista tinti-catalogo">
		<?php if ( $filtros ) : ?>
		<form method="get" action="<?php echo esc_url( strtok( $url, '?' ) ); ?>" class="tinti-filtros">
			<?php foreach ( $fixos as $nome => $valor ) : if ( is_scalar( $valor ) ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $nome ); ?>" value="<?php echo esc_attr( $valor ); ?>">
			<?php endif; endforeach; ?>
			<?php foreach ( $filtros as $chave => $campo ) :
				$nome = $prefixo . 'f_' . $chave;
				$valor = $valores[ $nome . '_eq' ] ?? '';
				if ( in_array( $campo['tipo'], array( 'number', 'money' ), true ) ) :
					foreach ( array( '_min' => 'mínimo', '_max' => 'máximo' ) as $sufixo => $limite ) : ?>
						<label><?php echo esc_html( $campo['rotulo'] . ' · ' . $limite ); ?><input name="<?php echo esc_attr( $nome . $sufixo ); ?>" type="number" step="<?php echo 'money' === $campo['tipo'] ? '0.01' : 'any'; ?>" <?php if ( 'money' === $campo['tipo'] ) { echo 'min="0"'; } ?> value="<?php echo esc_attr( $valores[ $nome . $sufixo ] ?? '' ); ?>"></label>
					<?php endforeach;
				elseif ( in_array( $campo['tipo'], array( 'select', 'boolean' ), true ) ) :
					$opcoes = 'boolean' === $campo['tipo'] ? array( '0' => 'Não', '1' => 'Sim' ) : array_combine( tinti_opcoes_campo( $campo ), tinti_opcoes_campo( $campo ) ); ?>
					<label><?php echo esc_html( $campo['rotulo'] ); ?><select name="<?php echo esc_attr( $nome . '_eq' ); ?>"><option value="">Todos</option>
					<?php foreach ( $opcoes as $opcao => $rotulo ) : ?><option value="<?php echo esc_attr( $opcao ); ?>" <?php selected( $valor, (string) $opcao ); ?>><?php echo esc_html( $rotulo ); ?></option><?php endforeach; ?>
					</select></label>
				<?php else : ?>
					<label><?php echo esc_html( $campo['rotulo'] ); ?><input type="text" name="<?php echo esc_attr( $nome . '_eq' ); ?>" value="<?php echo esc_attr( $valor ); ?>" maxlength="160"></label>
				<?php endif;
			endforeach; ?>
			<div class="tinti-acoes"><button type="submit" class="btn">Buscar</button><a href="<?php echo esc_url( $url ); ?>">Limpar filtros</a></div>
		</form>
		<?php endif; ?>
		<p class="tinti-total"><?php echo esc_html( number_format_i18n( $busca->found_posts ) . ' resultado(s)' ); ?></p>
		<?php if ( $busca->posts ) : ?>
			<div class="grid three"><?php array_map( 'tinti_card', $busca->posts ); ?></div>
		<?php else : ?>
			<p class="vazio">Nenhum resultado encontrado.</p>
		<?php endif; ?>
		<?php if ( $pagina > 1 || $pagina < $busca->max_num_pages ) : ?>
			<nav class="tinti-paginacao" aria-label="Paginação do catálogo">
				<?php if ( $pagina > 1 ) : ?><a class="btn" href="<?php echo esc_url( add_query_arg( array_merge( $valores, array( $nome_pagina => $pagina - 1 ) ), $url ) ); ?>">Anterior</a><?php endif; ?>
				<?php if ( $pagina <= $busca->max_num_pages ) : ?><span>Página <?php echo esc_html( $pagina ); ?> de <?php echo esc_html( $busca->max_num_pages ); ?></span><?php endif; ?>
				<?php if ( $pagina < $busca->max_num_pages ) : ?><a class="btn" href="<?php echo esc_url( add_query_arg( array_merge( $valores, array( $nome_pagina => $pagina + 1 ) ), $url ) ); ?>">Próxima</a><?php endif; ?>
			</nav>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'tinti_catalogo', 'tinti_catalogo' );

/** Shortcodes para o construtor de páginas: só campos públicos do item publicado atual. */
add_shortcode( 'tinti_campo', function ( $atributos ) {
	$atributos = shortcode_atts( array( 'chave' => '' ), $atributos, 'tinti_campo' );
	$id = get_the_ID();
	if ( ! $id || 'publish' !== get_post_status( $id ) || post_password_required( $id ) ) {
		return '';
	}
	$tipo = tinti_tipo_do_post( $id );
	$chave = sanitize_key( $atributos['chave'] );
	$campo = $tipo['campos'][ $chave ] ?? null;
	return $campo && tinti_campo_publico( $campo ) ? esc_html( tinti_valor_formatado( get_post_meta( $id, 'tinti_' . $chave, true ), $campo ) ) : '';
} );

function tinti_detalhes_do_item( $id ) {
	$tipo = tinti_tipo_do_post( $id );
	if ( ! $tipo || 'publish' !== get_post_status( $id ) || post_password_required( $id ) ) {
		return '';
	}
	ob_start();
	echo '<div class="tinti-lista tinti-item-detalhes">';
	tinti_detalhes( $id, $tipo );
	if ( ! empty( $tipo['whatsapp'] ) && preg_match( '/^\d{10,15}$/D', $tipo['whatsapp'] ) ) {
		$url = 'https://wa.me/' . $tipo['whatsapp'] . '?text=' . rawurlencode( 'Olá! Tenho interesse em ' . wp_strip_all_tags( get_the_title( $id ) ) . ': ' . get_permalink( $id ) );
		echo '<p><a class="btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $tipo['botao'] ) . '</a></p>';
	}
	$galeria = ! empty( $tipo['galeria'] ) ? tinti_galeria( $id ) : array();
	if ( $galeria ) {
		echo '<div class="tinti-galeria-publica" aria-label="Galeria de fotos">';
		foreach ( $galeria as $foto ) {
			$url = wp_get_attachment_image_url( $foto, 'full' );
			if ( $url ) {
				echo '<a href="' . esc_url( $url ) . '">' . wp_get_attachment_image( $foto, 'large' ) . '</a>';
			}
		}
		echo '</div>';
	}
	echo '</div>';
	return ob_get_clean();
}
add_shortcode( 'tinti_detalhes', function () { return tinti_detalhes_do_item( get_the_ID() ); } );

// Na instalação sem cliente, use a aparência e o template singular do tema ativo.
add_filter( 'the_content', function ( $conteudo ) {
	if ( ! tinti_tem_cliente() && is_singular() && in_the_loop() && is_main_query() && get_the_ID() === get_queried_object_id() && ! has_shortcode( get_post_field( 'post_content', get_the_ID() ), 'tinti_detalhes' ) && apply_filters( 'tinti_detalhes_automaticos', true, get_the_ID() ) ) {
		$conteudo .= tinti_detalhes_do_item( get_the_ID() );
	}
	return $conteudo;
}, 20 );
