<?php
/**
 * Tipos de conteúdo: o que existe, como é registrado e o que cada um mostra.
 * Base "post" = publicação comum numa categoria. Base "cpt" = tipo próprio, com menu próprio.
 */

defined( 'ABSPATH' ) || exit;

/** Todos os tipos cadastrados, indexados pelo slug. */
function tinti_tipos() {
	return (array) get_option( 'tinti_tipos', array() );
}

function tinti_tipo( $slug ) {
	$tipos = tinti_tipos();
	return isset( $tipos[ $slug ] ) ? $tipos[ $slug ] : null;
}

/** Preenche os textos que ficaram em branco a partir do nome. */
function tinti_completar_tipo( $tipo ) {
	$singular = $tipo['singular'];
	$plural   = $tipo['plural'];
	$padrao   = array(
		'base'     => 'cpt',
		'icone'    => 'dashicons-portfolio',
		'galeria'  => true,
		'campos'   => array(),
		'etiqueta' => $plural,
		'titulo'   => $plural,
		'texto'    => '',
		'botao'    => 'Quero um orçamento',
	);
	foreach ( $padrao as $chave => $valor ) {
		if ( ! isset( $tipo[ $chave ] ) || '' === $tipo[ $chave ] ) {
			$tipo[ $chave ] = $valor;
		}
	}
	return $tipo;
}

/** O tipo ao qual uma publicação pertence, ou null. */
function tinti_tipo_do_post( $post_id ) {
	$post_type = get_post_type( $post_id );
	foreach ( tinti_tipos() as $slug => $tipo ) {
		if ( 'cpt' === $tipo['base'] && $post_type === $slug ) {
			return $tipo + array( 'slug' => $slug );
		}
		if ( 'post' === $tipo['base'] && 'post' === $post_type && has_category( $slug, $post_id ) ) {
			return $tipo + array( 'slug' => $slug );
		}
	}
	return null;
}

function tinti_registrar_tipos() {
	foreach ( tinti_tipos() as $slug => $tipo ) {
		if ( 'post' === $tipo['base'] ) {
			if ( ! term_exists( $slug, 'category' ) ) {
				wp_insert_term( $tipo['plural'], 'category', array( 'slug' => $slug ) );
			}
			continue;
		}
		register_post_type(
			$slug,
			array(
				'labels'       => array(
					'name'          => $tipo['plural'],
					'singular_name' => $tipo['singular'],
					'add_new'       => 'Adicionar',
					'add_new_item'  => 'Adicionar: ' . $tipo['singular'],
					'edit_item'     => 'Editar: ' . $tipo['singular'],
					'view_item'     => 'Ver: ' . $tipo['singular'],
					'all_items'     => 'Todos: ' . $tipo['plural'],
					'search_items'  => 'Pesquisar: ' . $tipo['plural'],
					'not_found'     => 'Nada cadastrado ainda',
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => true,
				'menu_icon'    => $tipo['icone'],
				'menu_position' => 5,
				'rewrite'      => array( 'slug' => $slug, 'with_front' => false ),
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'author' ),
			)
		);
	}
	if ( get_option( 'tinti_atualizar_links' ) ) {
		flush_rewrite_rules();
		delete_option( 'tinti_atualizar_links' );
	}
}
add_action( 'init', 'tinti_registrar_tipos' );

/** Endereço da listagem completa de um tipo. */
function tinti_link_lista( $slug ) {
	$tipo = tinti_tipo( $slug );
	if ( 'post' === $tipo['base'] ) {
		$termo = get_term_by( 'slug', $slug, 'category' );
		return $termo ? get_category_link( $termo->term_id ) : home_url( '/' );
	}
	return get_post_type_archive_link( $slug );
}

function tinti_recentes( $slug, $quantos, $exceto = 0 ) {
	$tipo = tinti_tipo( $slug );
	if ( ! $tipo ) {
		return array();
	}
	$busca = array(
		'numberposts'      => $quantos,
		'post_status'      => 'publish',
		'exclude'          => $exceto ? array( $exceto ) : array(),
		'fields'           => 'ids',
		'suppress_filters' => false,
	);
	if ( 'post' === $tipo['base'] ) {
		$busca['category_name'] = $slug;
	} else {
		$busca['post_type'] = $slug;
	}
	return get_posts( $busca );
}

/** Ids da galeria. */
function tinti_galeria( $post_id ) {
	return array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post_id, 'tinti_galeria', true ) ) ) );
}

/** Card: usado na home, na listagem e em "veja também". */
function tinti_card( $post_id ) {
	$tipo = tinti_tipo_do_post( $post_id );
	$capa = get_post_thumbnail_id( $post_id );
	if ( ! $capa ) {
		$galeria = tinti_galeria( $post_id );
		$capa    = $galeria ? reset( $galeria ) : 0;
	}
	$resumo = array();
	foreach ( $tipo ? $tipo['campos'] : array() as $chave => $campo ) {
		$valor = get_post_meta( $post_id, 'tinti_' . $chave, true );
		if ( ! empty( $campo['card'] ) && '' !== (string) $valor ) {
			$resumo[] = $valor;
		}
	}
	?>
	<article class="card product item-card reveal">
		<div class="media">
			<?php
			if ( $capa ) {
				echo wp_get_attachment_image( $capa, 'large', false, array( 'sizes' => '(max-width: 700px) 100vw, (max-width: 1100px) 50vw, 400px' ) );
			}
			?>
		</div>
		<p class="meta"><span><?php echo esc_html( $tipo ? $tipo['singular'] : '' ); ?></span></p>
		<h3><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
		<?php if ( $resumo ) : ?>
			<p><?php echo esc_html( implode( ' · ', $resumo ) ); ?></p>
		<?php endif; ?>
		<a class="link" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">Ver detalhes<span class="sr">: <?php echo esc_html( get_the_title( $post_id ) ); ?></span></a>
	</article>
	<?php
}

/**
 * [tinti_lista tipo="obras" quantidade="6" titulo="nao"]
 * Com título próprio, some enquanto não houver publicação. Com titulo="nao" (o título já está na página), avisa que vem novidade.
 */
add_shortcode(
	'tinti_lista',
	function ( $atributos ) {
		$atributos = shortcode_atts( array( 'tipo' => '', 'quantidade' => 6, 'titulo' => 'sim' ), $atributos );
		$slug      = sanitize_key( $atributos['tipo'] );
		$tipo      = tinti_tipo( $slug );
		$titulo    = 'nao' !== $atributos['titulo'];
		$itens     = $tipo ? tinti_recentes( $slug, absint( $atributos['quantidade'] ) ) : array();
		if ( ! $itens ) {
			return ! $tipo || $titulo ? '' : '<div class="tinti-lista"><p class="vazio">Em breve, novidades por aqui.</p></div>';
		}
		ob_start();
		?>
		<div class="tinti-lista">
		<?php if ( $titulo ) : ?>
			<section id="<?php echo esc_attr( $slug ); ?>">
			<div class="head center reveal"><p class="eyebrow"><?php echo esc_html( $tipo['etiqueta'] ); ?></p><h2><?php echo esc_html( $tipo['titulo'] ); ?></h2><?php if ( $tipo['texto'] ) : ?><p><?php echo esc_html( $tipo['texto'] ); ?></p><?php endif; ?></div>
		<?php endif; ?>
			<div class="grid three"><?php array_map( 'tinti_card', $itens ); ?></div>
			<p class="center"><a class="btn btn-outline" href="<?php echo esc_url( tinti_link_lista( $slug ) ); ?>">Ver tudo</a></p>
		<?php echo $titulo ? '</section>' : ''; ?>
		</div>
		<?php
		return ob_get_clean();
	}
);

/** [tinti_dados] - dados e galeria do item atual, para qualquer tema/Elementor. */
add_shortcode(
	'tinti_dados',
	function () {
		$id = get_the_ID();
		$tipo = tinti_tipo_do_post( $id );
		if ( ! $tipo || post_password_required( $id ) || ( 'publish' !== get_post_status( $id ) && ! current_user_can( 'read_post', $id ) ) ) {
			return '';
		}
		ob_start();
		echo '<div class="tinti-dados"><dl>';
		foreach ( $tipo['campos'] as $chave => $campo ) {
			$valor = get_post_meta( $id, 'tinti_' . $chave, true );
			if ( ! is_scalar( $valor ) || '' === (string) $valor ) {
				continue;
			}
			echo '<dt><strong>' . esc_html( $campo['rotulo'] ) . '</strong></dt><dd>';
			if ( 'url' === $campo['tipo'] ) {
				echo '<a href="' . esc_url( $valor ) . '">Abrir link</a>';
			} elseif ( 'date' === $campo['tipo'] ) {
				echo esc_html( mysql2date( 'd/m/Y', $valor ) );
			} else {
				echo nl2br( esc_html( $valor ) );
			}
			echo '</dd>';
		}
		echo '</dl>';
		if ( ! empty( $tipo['galeria'] ) ) {
			echo '<div class="tinti-dados-galeria">';
			foreach ( tinti_galeria( $id ) as $foto ) {
				echo wp_get_attachment_image( $foto, 'medium_large', false, array( 'loading' => 'lazy' ) );
			}
			echo '</div>';
		}
		echo '</div>';
		return ob_get_clean();
	}
);
