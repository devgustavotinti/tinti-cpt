<?php
define( 'ABSPATH', __DIR__ );
function add_shortcode( $tag, $callback ) {}
function add_filter( $tag, $callback, ...$args ) {}
function add_action( $tag, $callback, ...$args ) {}
function sanitize_text_field( $v ) { return is_scalar( $v ) ? trim( strip_tags( (string) $v ) ) : ''; }
function sanitize_textarea_field( $v ) { return sanitize_text_field( $v ); }
function esc_url_raw( $v, $protocolos = array() ) { return preg_match( '#^https?://#i', $v ) ? $v : ''; }
function mysql2date( $format, $date ) { return date( $format, strtotime( $date ) ); }
require __DIR__ . '/../plugin/campos.php';
require __DIR__ . '/../plugin/tipos.php';
require __DIR__ . '/../plugin/catalogo.php';
function conferir( $esperado, $real, $nome ) {
	if ( $esperado !== $real ) {
		fwrite( STDERR, "Falhou: $nome\n" . var_export( $esperado, true ) . ' != ' . var_export( $real, true ) . "\n" );
		exit( 1 );
	}
	echo "OK: $nome\n";
}
$modelo = tinti_modelo_imobiliaria();
$campos = $modelo['campos'];
conferir( 'Imóveis', $modelo['plural'], 'Modelo imobiliária' );
conferir( '500000.50', tinti_validar_campo( '500000,50', $campos['valor'] ), 'Moeda com vírgula' );
conferir( null, tinti_validar_campo( '-10', $campos['valor'] ), 'Valor negativo inválido' );
conferir( null, tinti_validar_campo( '10.123', $campos['valor'] ), 'Moeda com 3 decimais inválida' );
conferir( null, tinti_validar_campo( '1e3', $campos['valor'] ), 'Notação exponencial inválida' );
conferir( null, tinti_validar_campo( array( '1' ), $campos['valor'] ), 'Array inválido' );
conferir( '0', tinti_validar_campo( '0', $campos['quartos'] ), 'Zero preservado' );
conferir( '0', tinti_validar_campo( '0', $campos['piscina'] ), 'Booleano não' );
conferir( 'Não', tinti_valor_formatado( '0', $campos['piscina'] ), 'Apresentação de não' );
conferir( 'R$ 500.000,50', tinti_valor_formatado( '500000.50', $campos['valor'] ), 'Formatação moeda' );
conferir( 'Venda', tinti_validar_campo( 'Venda', $campos['finalidade'] ), 'Opção permitida' );
conferir( null, tinti_validar_campo( 'Exclusivo', $campos['finalidade'] ), 'Opção não permitida' );
conferir( '', tinti_validar_campo( '', $campos['finalidade'] ), 'Campo vazio' );
conferir( null, tinti_validar_campo( '2026-02-30', array( 'tipo' => 'date' ) ), 'Data impossível' );
conferir( '2024-02-29', tinti_validar_campo( '2024-02-29', array( 'tipo' => 'date' ) ), 'Data bissexta' );
conferir( null, tinti_validar_campo( 'javascript:alert(1)', $campos['video'] ), 'Protocolo proibido' );
conferir( true, tinti_campo_publico( array( 'tipo' => 'text' ) ), 'Campos legados públicos' );
conferir( false, tinti_campo_publico( $campos['observacoes_internas'] ), 'Campo interno oculto' );
$modelo['campos']['observacoes_internas']['filtro'] = true;
conferir( false, isset( tinti_filtros_tipo( $modelo )['observacoes_internas'] ), 'Campo interno não filtrável' );
list( $meta, $valores ) = tinti_ler_filtros( $modelo, 'test_', array(
	'test_f_valor_min' => '100000',
	'test_f_valor_max' => '500000',
	'test_f_piscina_eq' => '0',
	'test_f_finalidade_eq' => 'Venda',
	'test_f_observacoes_internas_eq' => 'segredo',
	'test_f_tipo_imovel_eq' => array( 'Casa' ),
	'test_f_injetado_eq' => 'teste',
) );
conferir( array(
	'test_f_finalidade_eq' => 'Venda',
	'test_f_valor_min' => '100000',
	'test_f_valor_max' => '500000',
	'test_f_piscina_eq' => '0',
), $valores, 'Filtros permitidos e valores válidos' );
conferir( 'AND', $meta['relation'], 'Filtros cumulativos' );
conferir( 'DECIMAL(20,6)', $meta[2]['type'], 'Comparação numérica decimal' );
conferir( array( array(), array() ), tinti_ler_filtros( $modelo, 'test_', array( 'test_f_valor_min' => 'inválido' ) ), 'Filtro inválido ignorado' );
echo "Todos os testes passaram.\n";
