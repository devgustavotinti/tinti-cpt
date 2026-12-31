<?php
/**
 * Atualização pelo GitHub, no mesmo espírito do Tinti Adminify: o WordPress avisa e a instalação é manual.
 * Lê update.json e dist/tinti-cpt.zip pela API. Se o repositório for privado, usa a chave salva no painel;
 * nenhuma chave fica no código.
 */

defined( 'ABSPATH' ) || exit;

define( 'TINTI_REPO', 'devgustavotinti/tinti-cpt' );
define( 'TINTI_API', 'https://api.github.com/repos/' . TINTI_REPO . '/contents/' );

function tinti_arquivo_plugin() {
	return plugin_basename( TINTI_DIR . 'tinti-cpt.php' );
}

// Só os pedidos ao repositório do plugin recebem o formato de arquivo e a chave.
add_filter(
	'http_request_args',
	function ( $args, $url ) {
		if ( 0 !== strpos( $url, TINTI_API ) ) {
			return $args;
		}
		$args['headers']['Accept']     = 'application/vnd.github.raw+json';
		$args['headers']['User-Agent'] = 'Tinti-CPT-Updater';
		$chave                         = get_option( 'tinti_github_chave' );
		if ( $chave ) {
			$args['headers']['Authorization'] = 'Bearer ' . $chave;
		}
		return $args;
	},
	10,
	2
);

/** update.json do repositório, com cache. Devolve array vazio se não der para ler. */
function tinti_manifesto() {
	$guardado = get_site_transient( 'tinti_cpt_manifesto' );
	if ( is_array( $guardado ) ) {
		return $guardado;
	}
	$resposta = wp_remote_get( TINTI_API . 'update.json?ref=main', array( 'timeout' => 10 ) );
	$codigo   = wp_remote_retrieve_response_code( $resposta );
	$dados    = 200 === $codigo ? json_decode( wp_remote_retrieve_body( $resposta ), true ) : null;
	$dados    = is_array( $dados ) && ! empty( $dados['version'] ) ? $dados : array();
	update_option( 'tinti_github_erro', $dados ? '' : ( $codigo ? 'O GitHub respondeu ' . $codigo . '.' : 'Sem conexão com o GitHub.' ), false );
	set_site_transient( 'tinti_cpt_manifesto', $dados, $dados ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	return $dados;
}

add_filter(
	'pre_set_site_transient_update_plugins',
	function ( $transient ) {
		$dados = is_object( $transient ) ? tinti_manifesto() : array();
		if ( ! $dados || ! version_compare( $dados['version'], TINTI_VERSAO, '>' ) ) {
			return $transient;
		}
		$arquivo                         = tinti_arquivo_plugin();
		$transient->response[ $arquivo ] = (object) array(
			'slug'        => 'tinti-cpt',
			'plugin'      => $arquivo,
			'new_version' => sanitize_text_field( $dados['version'] ),
			'url'         => 'https://github.com/' . TINTI_REPO,
			'package'     => TINTI_API . 'dist/tinti-cpt.zip?ref=main',
		);
		return $transient;
	}
);

add_filter(
	'plugins_api',
	function ( $resultado, $acao, $args ) {
		if ( 'plugin_information' !== $acao || empty( $args->slug ) || 'tinti-cpt' !== $args->slug ) {
			return $resultado;
		}
		$dados = tinti_manifesto();
		return (object) array(
			'name'     => 'Tinti CPT',
			'slug'     => 'tinti-cpt',
			'version'  => $dados ? $dados['version'] : TINTI_VERSAO,
			'homepage' => 'https://github.com/' . TINTI_REPO,
			'sections' => array( 'changelog' => nl2br( esc_html( isset( $dados['changelog'] ) ? $dados['changelog'] : '' ) ) ),
		);
	},
	10,
	3
);

/*
 * O pacote do GitHub traz só o código. O WordPress apaga a pasta antiga ao atualizar,
 * então os dados do cliente precisam ir para o pacote novo antes da troca.
 */
add_filter(
	'upgrader_source_selection',
	function ( $origem, $remota, $upgrader, $extra = array() ) {
		global $wp_filesystem;
		if ( is_wp_error( $origem ) || 'tinti-cpt' !== basename( $origem ) || $wp_filesystem->exists( trailingslashit( $origem ) . 'cliente/config.php' ) ) {
			return $origem;
		}
		$atual = trailingslashit( $wp_filesystem->wp_plugins_dir() ) . 'tinti-cpt/cliente';
		if ( ! $wp_filesystem->exists( $atual . '/config.php' ) ) {
			return $origem;
		}
		$destino = trailingslashit( $origem ) . 'cliente';
		$wp_filesystem->mkdir( $destino );
		$copia = copy_dir( $atual, $destino );
		return is_wp_error( $copia ) ? $copia : $origem;
	},
	10,
	4
);

add_filter(
	'plugin_action_links',
	function ( $links, $arquivo ) {
		if ( tinti_arquivo_plugin() === $arquivo && current_user_can( 'update_plugins' ) ) {
			$url     = wp_nonce_url( admin_url( 'admin-post.php?action=tinti_verificar' ), 'tinti_verificar' );
			$links[] = '<a href="' . esc_url( $url ) . '">Verificar atualizações</a>';
		}
		return $links;
	},
	10,
	2
);

add_action(
	'admin_post_tinti_verificar',
	function () {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( 'Sem permissão.' );
		}
		check_admin_referer( 'tinti_verificar' );
		delete_site_transient( 'tinti_cpt_manifesto' );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		wp_safe_redirect( admin_url( 'plugins.php?tinti_verificado=1' ) );
		exit;
	}
);

add_action(
	'admin_notices',
	function () {
		if ( empty( $_GET['tinti_verificado'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		$erro = get_option( 'tinti_github_erro' );
		if ( $erro ) {
			echo '<div class="notice notice-error is-dismissible"><p>Tinti CPT: não foi possível verificar. ' . esc_html( $erro ) . ' Se o repositório for privado, confira a chave em Tinti CPT.</p></div>';
		} else {
			echo '<div class="notice notice-info is-dismissible"><p>Tinti CPT: verificação concluída. Havendo versão nova, ela aparece na lista para atualizar.</p></div>';
		}
	}
);
