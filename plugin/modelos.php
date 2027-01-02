<?php
/** Modelos iniciais editáveis: só são salvos após confirmar o formulário. */
defined( 'ABSPATH' ) || exit;

/** Cada campo possui uma chave estável para uso pelos módulos complementares. */
function tinti_modelos() {
	$definicoes = array(
		'veiculos' => array(
			'Veículo', 'Veículos', 'dashicons-car', 'Consultar veículo',
			array(
				'marca' => array( 'Marca', 'text', true ),
				'modelo' => array( 'Modelo', 'text', true ),
				'ano' => array( 'Ano', 'number', true ),
				'quilometragem' => array( 'Quilometragem (km)', 'number', true ),
				'preco' => array( 'Preço (R$)', 'number', true ),
				'combustivel' => array( 'Combustível', 'text', false ),
				'cambio' => array( 'Câmbio', 'text', false ),
				'cor' => array( 'Cor', 'text', false ),
				'estado' => array( 'Estado (novo/usado)', 'text', false ),
			),
		),
		'imoveis' => array(
			'Imóvel', 'Imóveis', 'dashicons-admin-home', 'Tenho interesse',
			array(
				'tipo' => array( 'Tipo de imóvel', 'text', true ),
				'finalidade' => array( 'Finalidade (venda/locação)', 'text', true ),
				'preco' => array( 'Preço (R$)', 'number', true ),
				'area' => array( 'Área (m²)', 'number', true ),
				'quartos' => array( 'Quartos', 'number', true ),
				'banheiros' => array( 'Banheiros', 'number', false ),
				'vagas' => array( 'Vagas', 'number', false ),
				'cidade' => array( 'Cidade', 'text', true ),
				'bairro' => array( 'Bairro', 'text', false ),
				'endereco' => array( 'Endereço público', 'text', false ),
			),
		),
		'quartos' => array(
			'Quarto', 'Quartos', 'dashicons-building', 'Consultar disponibilidade',
			array(
				'tipo' => array( 'Tipo de quarto', 'text', true ),
				'capacidade' => array( 'Capacidade de hóspedes', 'number', true ),
				'diaria' => array( 'Valor da diária (R$)', 'number', true ),
				'camas' => array( 'Camas', 'text', false ),
				'comodidades' => array( 'Comodidades', 'textarea', false ),
				'area' => array( 'Área (m²)', 'number', false ),
			),
		),
		'obras' => array(
			'Obra', 'Obras', 'dashicons-hammer', 'Solicitar orçamento',
			array(
				'tipo' => array( 'Tipo de obra', 'text', true ),
				'localizacao' => array( 'Localização', 'text', true ),
				'status' => array( 'Status', 'text', true ),
				'area' => array( 'Área (m²)', 'number', false ),
				'data_inicio' => array( 'Data de início', 'date', false ),
				'data_conclusao' => array( 'Data de conclusão', 'date', false ),
				'escopo' => array( 'Escopo do projeto', 'textarea', false ),
			),
		),
		'maquinas' => array(
			'Máquina', 'Máquinas', 'dashicons-admin-tools', 'Consultar máquina',
			array(
				'marca' => array( 'Marca', 'text', true ),
				'modelo' => array( 'Modelo', 'text', true ),
				'categoria' => array( 'Categoria', 'text', true ),
				'ano' => array( 'Ano', 'number', false ),
				'horimetro' => array( 'Horímetro (h)', 'number', false ),
				'preco' => array( 'Preço (R$)', 'number', true ),
				'estado' => array( 'Estado (novo/usado)', 'text', false ),
				'especificacoes' => array( 'Especificações técnicas', 'textarea', false ),
			),
		),
	);
	$modelos = array();
	foreach ( $definicoes as $slug => $def ) {
		$campos = array();
		foreach ( $def[4] as $chave => $campo ) {
			$campos[ $chave ] = array( 'rotulo' => $campo[0], 'tipo' => $campo[1], 'card' => $campo[2] );
		}
		$modelos[ $slug ] = tinti_completar_tipo( array(
			'singular' => $def[0], 'plural' => $def[1], 'base' => 'cpt',
			'icone' => $def[2], 'botao' => $def[3], 'galeria' => true, 'campos' => $campos,
		) );
	}
	return $modelos;
}

function tinti_painel_modelos( $selecionado = '' ) {
	$novo = admin_url( 'admin.php?page=tinti-cpt&acao=editar' );
	echo '<style>.tinti-modelos{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;max-width:1050px;margin:16px 0 24px}.tinti-modelo{display:flex;flex-direction:column;gap:8px;padding:16px;border:1px solid #c3c4c7;border-radius:8px;background:#fff;text-decoration:none;color:#1d2327;min-height:80px}.tinti-modelo:hover,.tinti-modelo:focus,.tinti-modelo[aria-current="true"]{border-color:#9400d3;box-shadow:0 0 0 1px #9400d3;color:#641396}.tinti-modelo .dashicons{color:#9400d3;font-size:24px;width:24px;height:24px}.tinti-modelo small{color:#50575e}</style>';
	echo '<h2>Comece com um modelo</h2><p>Escolha uma estrutura pronta e personalize os campos antes de salvar. Nenhum cadastro existente será alterado.</p><div class="tinti-modelos">';
	foreach ( tinti_modelos() as $slug => $tipo ) {
		$url = add_query_arg( 'modelo', $slug, $novo );
		echo '<a class="tinti-modelo" href="' . esc_url( $url ) . '" aria-current="' . ( $selecionado === $slug ? 'true' : 'false' ) . '"><span class="dashicons ' . esc_attr( $tipo['icone'] ) . '" aria-hidden="true"></span><strong>' . esc_html( $tipo['plural'] ) . '</strong><small>' . esc_html( count( $tipo['campos'] ) . ' campos + fotos' ) . '</small></a>';
	}
	echo '<a class="tinti-modelo" href="' . esc_url( $novo ) . '" aria-current="' . ( '' === $selecionado ? 'true' : 'false' ) . '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><strong>Personalizado</strong><small>Começar do zero</small></a></div>';
}
