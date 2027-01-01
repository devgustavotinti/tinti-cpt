<?php
/** Ativação: cria os tipos de conteúdo do cliente e a home em rascunho, já com SEO. Nada muda no site até publicar. */

defined( 'ABSPATH' ) || exit;

register_activation_hook( TINTI_DIR . 'tinti-cpt.php', 'tinti_instalar' );

function tinti_instalar() {
	// Tipos que o cliente ja precisa. O que foi editado no painel nao e sobrescrito.
	$tipos = tinti_tipos();
	foreach ( (array) tinti_cfg( 'tipos' ) as $slug => $tipo ) {
		if ( ! isset( $tipos[ $slug ] ) ) {
			$tipos[ $slug ] = tinti_completar_tipo( $tipo );
		}
	}
	update_option( 'tinti_tipos', $tipos );
	tinti_registrar_tipos();
	flush_rewrite_rules();

	if ( ! tinti_tem_cliente() || ! is_readable( TINTI_DIR . 'cliente/home.html' ) ) {
		return;
	}

	// Uma home só: reativar o plugin não apaga o que já foi editado.
	$existe = get_posts(
		array(
			'post_type'   => 'page',
			'post_status' => 'any',
			'meta_key'    => '_wp_page_template',
			'meta_value'  => 'tinti-home',
			'fields'      => 'ids',
		)
	);
	// Site que já tem uma página inicial própria (Elementor, por exemplo) não ganha outra.
	if ( $existe || 'page' === get_option( 'show_on_front' ) ) {
		return;
	}
	$conteudo = str_replace( '{{assets}}', TINTI_CLIENTE_URL, file_get_contents( TINTI_DIR . 'cliente/home.html' ) );
	$id       = wp_insert_post(
		wp_slash(
			array(
				'post_type'      => 'page',
				'post_status'    => 'draft',
				'post_title'     => tinti_cfg( 'home', 'titulo' ),
				'post_name'      => tinti_cfg( 'home', 'slug' ),
				'post_content'   => $conteudo,
				'comment_status' => 'closed',
				'meta_input'     => array(
					'_wp_page_template'       => 'tinti-home',
					'rank_math_focus_keyword' => tinti_cfg( 'home', 'palavra' ),
					'rank_math_title'         => tinti_cfg( 'home', 'seo_titulo' ),
					'rank_math_description'   => tinti_cfg( 'home', 'seo_descricao' ),
				),
			)
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		tinti_imagem_destacada( $id );
	}
}

function tinti_imagem_destacada( $pagina ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$arquivo = tinti_cfg( 'capa' );
	$upload  = wp_upload_bits( $arquivo, null, file_get_contents( TINTI_DIR . 'cliente/assets/' . $arquivo ) );
	if ( $upload['error'] ) {
		return;
	}
	$tipo  = wp_check_filetype( $upload['file'] );
	$anexo = wp_insert_attachment(
		array(
			'post_mime_type' => $tipo['type'],
			'post_title'     => tinti_cfg( 'home', 'titulo' ),
			'post_status'    => 'inherit',
		),
		$upload['file'],
		$pagina
	);
	if ( ! $anexo || is_wp_error( $anexo ) ) {
		return;
	}
	wp_update_attachment_metadata( $anexo, wp_generate_attachment_metadata( $anexo, $upload['file'] ) );
	update_post_meta( $anexo, '_wp_attachment_image_alt', tinti_cfg( 'home', 'titulo' ) . ' - ' . tinti_cfg( 'nome' ) );
	set_post_thumbnail( $pagina, $anexo );
}
