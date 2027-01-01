<?php
/** Executar com wp eval-file tests/wordpress-test.php em um WordPress descartável. */
function tinti_teste( $condicao, $mensagem ) {
	if ( ! $condicao ) {
		WP_CLI::error( $mensagem );
	}
	WP_CLI::log( 'OK: ' . $mensagem );
}
$administrador = get_user_by( 'login', 'admin' );
wp_set_current_user( $administrador->ID );
tinti_teste( ! tinti_tem_cliente(), 'Instalação independente, sem arquivo de cliente' );
tinti_teste( array() === tinti_tipos(), 'Nenhum CPT incluído automaticamente' );
tinti_teste( ! tinti_pagina_home(), 'Não cria home em instalação independente' );
$modelo = tinti_modelo_imobiliaria();
$form = $modelo;
$form['slug'] = 'imoveis';
$form['tinti_schema'] = '2';
$form['whatsapp'] = '5519999999999';
$form['campos'] = array();
foreach ( $modelo['campos'] as $chave => $campo ) {
	$campo['chave'] = $chave;
	$campo['opcoes'] = implode( "\n", $campo['opcoes'] );
	$form['campos'][] = $campo;
}
$resultado = tinti_ler_formulario( $form );
tinti_teste( $resultado && 'imoveis' === $resultado[0], 'Modelo imobiliário aceito pelo formulário' );
tinti_teste( 'money' === $resultado[1]['campos']['valor']['tipo'], 'Campo de moeda configurado' );
tinti_teste( ! $resultado[1]['campos']['observacoes_internas']['publico'], 'Campo interno configurado' );
update_option( 'tinti_tipos', array( $resultado[0] => $resultado[1] ) );
tinti_registrar_tipos();
tinti_teste( post_type_exists( 'imoveis' ), 'CPT registrado no WordPress' );

$ids = array();
foreach ( array( 'Casa no Centro', 'Apartamento', 'Casa com senha', 'Imóvel em rascunho' ) as $i => $titulo ) {
	$id = wp_insert_post( array(
		'post_type' => 'imoveis',
		'post_title' => $titulo,
		'post_status' => 3 === $i ? 'draft' : 'publish',
		'post_password' => 2 === $i ? 'teste123' : '',
	), true );
	tinti_teste( ! is_wp_error( $id ) && $id > 0, 'Cadastro de ' . $titulo );
	$ids[] = $id;
	$_POST = array(
		'tinti_nonce' => wp_create_nonce( 'tinti_item' ),
		'tinti_valor' => 1 === $i ? '600000' : '350000',
		'tinti_finalidade' => 'Venda',
		'tinti_tipo_imovel' => 1 === $i ? 'Apartamento' : 'Casa',
		'tinti_piscina' => '0',
		'tinti_observacoes_internas' => 'informacao-interna',
	);
	wp_update_post( array( 'ID' => $id, 'post_excerpt' => 'Teste' ) );
	$_POST = array();
}
tinti_teste( '350000' === get_post_meta( $ids[0], 'tinti_valor', true ), 'Campo gravado com nonce e usuário autorizado' );
tinti_teste( '0' === get_post_meta( $ids[0], 'tinti_piscina', true ), 'Valor zero/Não gravado' );
$_POST = array( 'tinti_nonce' => wp_create_nonce( 'tinti_item' ), 'tinti_valor' => '123abc' );
wp_update_post( array( 'ID' => $ids[0], 'post_excerpt' => 'Invalid' ) );
tinti_teste( '350000' === get_post_meta( $ids[0], 'tinti_valor', true ), 'Dado inválido não sobrescreve preço' );
$_POST = array( 'tinti_nonce' => 'invalid', 'tinti_valor' => '1000' );
wp_update_post( array( 'ID' => $ids[0], 'post_excerpt' => 'Invalid nonce' ) );
tinti_teste( '350000' === get_post_meta( $ids[0], 'tinti_valor', true ), 'Nonce inválido impede alteração' );
$sub = wp_create_user( 'visitante_teste', wp_generate_password(), 'teste@example.invalid' );
wp_set_current_user( $sub );
$_POST = array( 'tinti_nonce' => wp_create_nonce( 'tinti_item' ), 'tinti_valor' => '1000' );
wp_update_post( array( 'ID' => $ids[0], 'post_excerpt' => 'Unauthorized' ) );
tinti_teste( '350000' === get_post_meta( $ids[0], 'tinti_valor', true ), 'Usuário sem edit_post não altera metadados' );
$_POST = array();
wp_set_current_user( 0 );
$_GET = array( 'tc_imoveis_f_valor_max' => '400000', 'tc_imoveis_f_piscina_eq' => '0' );
$catalogo = tinti_catalogo( array( 'tipo' => 'imoveis', 'quantidade' => 12 ) );
tinti_teste( false !== strpos( $catalogo, 'Casa no Centro' ), 'Catálogo encontra imóvel dentro do valor' );
tinti_teste( false === strpos( $catalogo, 'Casa com senha' ), 'Imóvel protegido excluído' );
tinti_teste( false === strpos( $catalogo, 'Imóvel em rascunho' ), 'Imóvel em rascunho excluído' );
tinti_teste( false === strpos( $catalogo, '>Apartamento</h3>' ), 'Imóvel acima do preço máximo excluído' );
tinti_teste( false === strpos( $catalogo, 'informacao-interna' ), 'Catálogo não expõe campo interno' );
$detalhes = tinti_detalhes_do_item( $ids[0] );
tinti_teste( false !== strpos( $detalhes, 'R$ 350.000,00' ), 'Detalhes exibem moeda formatada' );
tinti_teste( false !== strpos( $detalhes, 'wa.me/5519999999999' ), 'WhatsApp opcional funciona' );
tinti_teste( false === strpos( $detalhes, 'informacao-interna' ), 'Detalhe não expõe campo interno' );
tinti_teste( '' === tinti_detalhes_do_item( $ids[2] ), 'Detalhes protegidos por senha' );
tinti_teste( '' === tinti_detalhes_do_item( $ids[3] ), 'Detalhes de rascunho ocultos' );
$GLOBALS['post'] = get_post( $ids[0] );
tinti_teste( 'R$ 350.000,00' === do_shortcode( '[tinti_campo chave="valor"]' ), 'Shortcode de campo' );
tinti_teste( '' === do_shortcode( '[tinti_campo chave="observacoes_internas"]' ), 'Shortcode não expõe campo interno' );
WP_CLI::success( 'Testes integrados aprovados.' );
