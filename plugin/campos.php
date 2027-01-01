<?php
/** Campos, regras de validação e apresentação compartilhadas. */
defined( 'ABSPATH' ) || exit;

function tinti_opcoes_campo( $campo ) {
	$opcoes = isset( $campo['opcoes'] ) && is_array( $campo['opcoes'] ) ? $campo['opcoes'] : array();
	return array_values( array_unique( array_filter( array_map( 'sanitize_text_field', array_filter( $opcoes, 'is_string' ) ), function ( $v ) { return '' !== $v; } ) ) );
}

/** Valores inválidos retornam null e não substituem os dados já cadastrados. */
function tinti_validar_campo( $valor, $campo ) {
	if ( ! is_string( $valor ) ) {
		return null;
	}
	$valor = trim( $valor );
	$tipo = $campo['tipo'];
	if ( '' === $valor ) {
		return '';
	}
	switch ( $tipo ) {
		case 'select':
			return in_array( $valor, tinti_opcoes_campo( $campo ), true ) ? $valor : null;
		case 'boolean':
			return in_array( $valor, array( '0', '1' ), true ) ? $valor : null;
		case 'number':
		case 'money':
			$valor = str_replace( ',', '.', $valor );
			if ( ! preg_match( '/^-?\d{1,12}(?:\.\d{1,6})?$/D', $valor ) || ( 'money' === $tipo && (float) $valor < 0 ) ) {
				return null;
			}
			if ( 'money' === $tipo && ! preg_match( '/^\d{1,12}(?:\.\d{1,2})?$/D', $valor ) ) {
				return null;
			}
			return $valor;
		case 'date':
			if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $valor, $p ) || ! checkdate( (int) $p[2], (int) $p[3], (int) $p[1] ) ) {
				return null;
			}
			return $valor;
		case 'url':
			$url = esc_url_raw( $valor, array( 'http', 'https' ) );
			return $url && preg_match( '#^https?://#i', $url ) ? $url : null;
		case 'textarea':
			return sanitize_textarea_field( $valor );
		default:
			return sanitize_text_field( $valor );
	}
}

function tinti_campo_publico( $campo ) {
	// Campos antigos eram todos públicos. Não mudar a apresentação dos sites existentes.
	return ! isset( $campo['publico'] ) || ! empty( $campo['publico'] );
}

function tinti_valor_formatado( $valor, $campo ) {
	if ( ! is_scalar( $valor ) || '' === (string) $valor ) {
		return '';
	}
	if ( 'money' === $campo['tipo'] && is_numeric( $valor ) ) {
		return 'R$ ' . number_format( (float) $valor, 2, ',', '.' );
	}
	if ( 'boolean' === $campo['tipo'] ) {
		return '1' === (string) $valor ? 'Sim' : ( '0' === (string) $valor ? 'Não' : '' );
	}
	if ( 'date' === $campo['tipo'] && preg_match( '/^\d{4}-\d{2}-\d{2}$/D', (string) $valor ) ) {
		return mysql2date( 'd/m/Y', $valor );
	}
	return (string) $valor;
}

function tinti_detalhes( $post_id, $tipo ) {
	if ( ! $tipo || post_password_required( $post_id ) ) {
		return;
	}
	echo '<dl class="rows tinti-detalhes">';
	foreach ( $tipo['campos'] as $chave => $campo ) {
		if ( ! tinti_campo_publico( $campo ) ) {
			continue;
		}
		$valor = tinti_valor_formatado( get_post_meta( $post_id, 'tinti_' . $chave, true ), $campo );
		if ( '' === $valor ) {
			continue;
		}
		echo '<div><dt>' . esc_html( $campo['rotulo'] ) . '</dt><dd>';
		if ( 'url' === $campo['tipo'] ) {
			echo '<a href="' . esc_url( $valor, array( 'http', 'https' ) ) . '" target="_blank" rel="noopener noreferrer">Abrir link</a>';
		} else {
			echo nl2br( esc_html( $valor ) );
		}
		echo '</dd></div>';
	}
	echo '</dl>';
}

/** Modelo inicial editável. Não é instalado automaticamente em nenhum site. */
function tinti_modelo_imobiliaria() {
	$campo = function ( $rotulo, $tipo = 'text', $card = false, $filtro = false, $opcoes = array(), $publico = true ) {
		return compact( 'rotulo', 'tipo', 'card', 'filtro', 'opcoes', 'publico' );
	};
	return tinti_completar_tipo( array(
		'singular' => 'Imóvel',
		'plural' => 'Imóveis',
		'icone' => 'dashicons-admin-home',
		'galeria' => true,
		'titulo' => 'Encontre seu imóvel',
		'botao' => 'Tenho interesse neste imóvel',
		'campos' => array(
			'referencia' => $campo( 'Código do imóvel' ),
			'finalidade' => $campo( 'Finalidade', 'select', true, true, array( 'Venda', 'Locação', 'Temporada' ) ),
			'tipo_imovel' => $campo( 'Tipo de imóvel', 'select', true, true, array( 'Casa', 'Apartamento', 'Terreno', 'Comercial', 'Chácara', 'Outro' ) ),
			'cidade' => $campo( 'Cidade', 'text', true, true ),
			'bairro' => $campo( 'Bairro', 'text', true, true ),
			'valor' => $campo( 'Valor (R$)', 'money', true, true ),
			'area_total' => $campo( 'Área total (m²)', 'number', true, true ),
			'area_construida' => $campo( 'Área construída (m²)', 'number' ),
			'quartos' => $campo( 'Quartos', 'number', true, true ),
			'banheiros' => $campo( 'Banheiros', 'number' ),
			'vagas' => $campo( 'Vagas de garagem', 'number' ),
			'condominio' => $campo( 'Condomínio (R$)', 'money' ),
			'piscina' => $campo( 'Piscina', 'boolean', false, true ),
			'disponibilidade' => $campo( 'Disponibilidade', 'select', true, true, array( 'Disponível', 'Reservado', 'Vendido', 'Alugado' ) ),
			'video' => $campo( 'Link do vídeo', 'url' ),
			'observacoes_internas' => $campo( 'Observações internas', 'textarea', false, false, array(), false ),
		),
	) );
}
