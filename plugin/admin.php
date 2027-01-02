<?php
/** Editor: campos e galeria de cada tipo, e o atalho "adicionar" para tipos salvos como post. */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		foreach ( tinti_tipos() as $slug => $tipo ) {
			if ( 'post' === $tipo['base'] ) {
				add_menu_page( $tipo['plural'], 'Adicionar: ' . $tipo['singular'], 'edit_posts', 'post-new.php?tinti_item=' . $slug, '', $tipo['icone'], 5 );
			}
		}
	}
);

// Quem entra pelo atalho já recebe o post na categoria certa.
add_action(
	'wp_insert_post',
	function ( $post_id, $post ) {
		if ( ! is_admin() || ! isset( $_GET['tinti_item'] ) || 'post' !== $post->post_type || 'auto-draft' !== $post->post_status ) {
			return;
		}
		$termo = get_term_by( 'slug', sanitize_key( $_GET['tinti_item'] ), 'category' );
		if ( $termo ) {
			wp_set_post_categories( $post_id, array( (int) $termo->term_id ) );
		}
	},
	10,
	2
);

/** Tipos que valem para um post type do editor. */
function tinti_tipos_no_editor( $post_type ) {
	$lista = array();
	foreach ( tinti_tipos() as $slug => $tipo ) {
		if ( ( 'post' === $tipo['base'] && 'post' === $post_type ) || ( 'cpt' === $tipo['base'] && $slug === $post_type ) ) {
			$lista[ $slug ] = $tipo;
		}
	}
	return $lista;
}

add_action(
	'add_meta_boxes',
	function ( $post_type ) {
		foreach ( tinti_tipos_no_editor( $post_type ) as $slug => $tipo ) {
			add_meta_box( 'tinti-' . $slug, 'Dados: ' . $tipo['singular'], 'tinti_caixa', $post_type, 'normal', 'high', array( 'slug' => $slug, 'tipo' => $tipo ) );
		}
	}
);

function tinti_caixa( $post, $caixa ) {
	$tipo = $caixa['args']['tipo'];
	wp_nonce_field( 'tinti_item', 'tinti_nonce' );
	if ( 'post' === $tipo['base'] ) {
		echo '<p>Preencha quando o post for da categoria <strong>' . esc_html( $tipo['plural'] ) . '</strong>.</p>';
	}
	echo '<p>A foto de capa é a <strong>Imagem destacada</strong>.</p>';
	foreach ( $tipo['campos'] as $chave => $campo ) {
		$nome  = 'tinti_' . $chave;
		$valor = get_post_meta( $post->ID, $nome, true );
		echo '<p><label for="' . esc_attr( $nome ) . '"><strong>' . esc_html( $campo['rotulo'] ) . '</strong></label><br>';
		if ( 'textarea' === $campo['tipo'] ) {
			echo '<textarea class="widefat" rows="4" id="' . esc_attr( $nome ) . '" name="' . esc_attr( $nome ) . '">' . esc_textarea( $valor ) . '</textarea></p>';
		} else {
			echo '<input type="' . esc_attr( $campo['tipo'] ) . '"' . ( 'number' === $campo['tipo'] ? ' step="any"' : '' ) . ' class="widefat" id="' . esc_attr( $nome ) . '" name="' . esc_attr( $nome ) . '" value="' . esc_attr( $valor ) . '"></p>';
		}
	}
	if ( empty( $tipo['galeria'] ) ) {
		return;
	}
	$ids = tinti_galeria( $post->ID );
	echo '<div class="tinti-galeria"><p><strong>Galeria de fotos</strong></p><div class="tinti-miniaturas" style="display:flex;flex-wrap:wrap;gap:8px">';
	foreach ( $ids as $id ) {
		echo wp_get_attachment_image( $id, array( 80, 80 ) );
	}
	echo '</div><input type="hidden" class="tinti-ids" name="tinti_galeria" value="' . esc_attr( implode( ',', $ids ) ) . '">';
	echo '<p><button type="button" class="button button-primary tinti-escolher">Escolher fotos</button> <button type="button" class="button tinti-limpar">Remover fotos</button></p></div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ( 'post.php' !== $hook && 'post-new.php' !== $hook ) || ! tinti_tipos_no_editor( get_current_screen()->post_type ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'tinti-admin', TINTI_URL . 'assets/admin.js', array( 'jquery' ), TINTI_VERSAO, true );
	}
);

add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( ! isset( $_POST['tinti_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tinti_nonce'] ) ), 'tinti_item' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( tinti_tipos_no_editor( $post->post_type ) as $tipo ) {
			foreach ( $tipo['campos'] as $chave => $campo ) {
				$nome = 'tinti_' . $chave;
				if ( ! isset( $_POST[ $nome ] ) ) {
					continue;
				}
				$valor = wp_unslash( $_POST[ $nome ] );
				if ( 'url' === $campo['tipo'] ) {
					$valor = esc_url_raw( $valor );
				} elseif ( 'textarea' === $campo['tipo'] ) {
					$valor = sanitize_textarea_field( $valor );
				} else {
					$valor = sanitize_text_field( $valor );
				}
				update_post_meta( $post_id, $nome, $valor );
			}
		}
		if ( isset( $_POST['tinti_galeria'] ) ) {
			$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['tinti_galeria'] ) ) ) ) );
			update_post_meta( $post_id, 'tinti_galeria', implode( ',', $ids ) );
		}
	},
	10,
	2
);
