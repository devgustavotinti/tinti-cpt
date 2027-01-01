<?php
/**
 * Plugin Name: Tinti CPT
 * Description: Cria tipos de conteúdo (CPT) e campos pelo painel, aplica o design do cliente e entrega a home. Os dados de cada cliente ficam na pasta "cliente".
 * Version: 1.3.0
 * Author: Tinti Marketing
 * Author URI: https://tintimarketing.com.br/
 * Requires at least: 6.4
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'TINTI_VERSAO', '1.3.0' );
define( 'TINTI_DIR', plugin_dir_path( __FILE__ ) );
define( 'TINTI_URL', plugin_dir_url( __FILE__ ) );
define( 'TINTI_CLIENTE_URL', TINTI_URL . 'cliente/assets/' );

function tinti_tem_cliente() {
	return is_readable( TINTI_DIR . 'cliente/config.php' );
}

/** Configuração do cliente: tinti_cfg( 'home', 'titulo' ). */
function tinti_cfg( $chave, $sub = null ) {
	static $cfg = null;
	if ( null === $cfg ) {
		$cfg = tinti_tem_cliente() ? (array) ( require TINTI_DIR . 'cliente/config.php' ) : array();
	}
	return null === $sub ? ( $cfg[ $chave ] ?? null ) : ( $cfg[ $chave ][ $sub ] ?? null );
}

/** Menu do cliente. Item de um tipo só aparece quando há publicação. */
function tinti_menu() {
	$menu = tinti_cfg( 'menu' );
	foreach ( array_keys( tinti_tipos() ) as $slug ) {
		if ( ! tinti_recentes( $slug, 1 ) ) {
			unset( $menu[ $slug ] );
		}
	}
	return $menu;
}

function tinti_whats( $mensagem = '' ) {
	return 'https://wa.me/' . tinti_cfg( 'whatsapp' ) . '?text=' . rawurlencode( $mensagem ? $mensagem : tinti_cfg( 'mensagem' ) );
}

require TINTI_DIR . 'campos.php';
require TINTI_DIR . 'tipos.php';
require TINTI_DIR . 'catalogo.php';
require TINTI_DIR . 'painel.php';
require TINTI_DIR . 'instalar.php';
require TINTI_DIR . 'admin.php';
require TINTI_DIR . 'atualizar.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'post-thumbnails' );
	},
	20
);

add_filter(
	'theme_page_templates',
	function ( $modelos ) {
		if ( tinti_tem_cliente() ) {
			$modelos['tinti-home'] = 'Tinti: Home';
		}
		return $modelos;
	}
);

/** Qual modelo do plugin vale para a tela atual, se algum. */
function tinti_modelo() {
	if ( ! tinti_tem_cliente() ) {
		return '';
	}
	if ( is_page() && 'tinti-home' === get_page_template_slug( get_queried_object_id() ) ) {
		return 'home';
	}
	foreach ( tinti_tipos() as $slug => $tipo ) {
		if ( 'post' === $tipo['base'] ? is_category( $slug ) : is_post_type_archive( $slug ) ) {
			return 'arquivo';
		}
	}
	if ( is_singular() && tinti_tipo_do_post( get_queried_object_id() ) ) {
		return 'item';
	}
	return '';
}

add_filter(
	'template_include',
	function ( $template ) {
		$modelo = tinti_modelo();
		return $modelo ? TINTI_DIR . "templates/$modelo.php" : $template;
	},
	99
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! tinti_modelo() ) {
			// Só o desenho da lista, para o shortcode funcionar em páginas do Elementor.
			wp_enqueue_style( 'tinti-lista', TINTI_URL . 'assets/lista.css', array(), TINTI_VERSAO );
			wp_enqueue_style( 'tinti-catalogo', TINTI_URL . 'assets/catalogo.css', array( 'tinti-lista' ), TINTI_VERSAO );
			return;
		}
		// Estilos do tema e do Elementor brigariam com o desenho das telas do plugin.
		foreach ( wp_styles()->queue as $handle ) {
			if ( preg_match( '/^(hello-elementor|elementor|astra)/', $handle ) ) {
				wp_dequeue_style( $handle );
			}
		}
		wp_enqueue_style( 'tinti-fontes', TINTI_CLIENTE_URL . 'fonts.css', array(), TINTI_VERSAO );
		wp_enqueue_style( 'tinti-base', TINTI_URL . 'assets/styles.css', array( 'tinti-fontes' ), TINTI_VERSAO );
		wp_enqueue_style( 'tinti-cpt', TINTI_URL . 'assets/cpt.css', array( 'tinti-base' ), TINTI_VERSAO );
		wp_enqueue_style( 'tinti-catalogo', TINTI_URL . 'assets/catalogo.css', array( 'tinti-cpt' ), TINTI_VERSAO );
		$cores = '';
		foreach ( tinti_cfg( 'cores' ) as $nome => $valor ) {
			$cores .= "--$nome:$valor;";
		}
		wp_add_inline_style( 'tinti-cpt', ":root{{$cores}}" );
		wp_enqueue_script( 'tinti-site', TINTI_URL . 'assets/script.js', array(), TINTI_VERSAO, true );
	},
	999
);

add_action(
	'wp_head',
	function () {
		$modelo = tinti_modelo();
		if ( ! $modelo ) {
			return;
		}
		if ( ! has_site_icon() ) {
			echo '<link rel="icon" type="image/png" href="' . esc_url( TINTI_CLIENTE_URL . tinti_cfg( 'favicon' ) ) . '">' . "\n";
		}
		if ( 'home' !== $modelo ) {
			return;
		}
		// Sem Rank Math, a descrição sai por aqui.
		if ( ! defined( 'RANK_MATH_VERSION' ) ) {
			echo '<meta name="description" content="' . esc_attr( tinti_cfg( 'home', 'seo_descricao' ) ) . '">' . "\n";
		}
		$negocio = array_merge(
			array(
				'@context' => 'https://schema.org',
				'name'     => tinti_cfg( 'nome' ),
				'url'      => home_url( '/' ),
			),
			tinti_cfg( 'schema' )
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $negocio, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . "</script>\n";
	}
);
