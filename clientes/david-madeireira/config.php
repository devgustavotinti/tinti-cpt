<?php
/** Tudo o que e especifico deste cliente. Para um novo cliente, copie a pasta e troque os dados. */
defined( 'ABSPATH' ) || exit;

return array(
	'nome'     => 'David Madeireira',
	'whatsapp' => '5519996488410',
	'mensagem' => 'Olá! Vim pelo site da David Madeireira e gostaria de solicitar um orçamento.',
	'aviso'    => 'Pague somente na entrega · Levamos até você',
	'rodape'   => 'Madeiras para telhados, cobertura e acabamento.',
	'logo'     => 'logo-david-360.webp',
	'logo_rodape' => 'logo-david-branca-360.webp',
	'favicon'  => 'favicon-64.png',
	'capa'     => 'hero-fachada-david-madeireira-1280.webp',
	'cores'    => array( 'blue' => '#073b9b', 'navy' => '#052b73', 'sky' => '#75b2ff' ),
	'menu'     => array(
		'produtos' => 'Produtos',
		'sobre'    => 'Sobre nós',
		'obras'    => 'Obras',
		'projetos' => 'Aplicações',
		'regiao'   => 'Região atendida',
		'contato'  => 'Contato',
	),
	// Tipos de conteudo criados na ativacao. Depois se editam em "Tinti CPT".
	'tipos'    => array(
		'obras' => array(
			'singular' => 'Obra',
			'plural'   => 'Obras',
			'base'     => 'post',
			'icone'    => 'dashicons-hammer',
			'galeria'  => true,
			'etiqueta' => 'Obras entregues',
			'titulo'   => 'Feitas com a nossa madeira.',
			'texto'    => 'Projetos realizados por nossos parceiros.',
			'botao'    => 'Quero uma obra assim',
			'campos'   => array(
				'parceiro' => array( 'rotulo' => 'Parceiro que fez a obra', 'tipo' => 'text', 'card' => true ),
				'cidade'   => array( 'rotulo' => 'Cidade', 'tipo' => 'text', 'card' => true ),
				'detalhe'  => array( 'rotulo' => 'Madeira ou serviço', 'tipo' => 'text', 'card' => false ),
			),
		),
	),
	'home'     => array(
		'titulo'       => 'Madeireira em Pedreira/SP',
		'slug'         => 'madeireira-em-pedreira',
		'palavra'      => 'madeireira em pedreira',
		'seo_titulo'   => 'Madeireira em Pedreira/SP | David Madeireira',
		'seo_descricao' => 'Madeireira em Pedreira/SP com madeiras para telhados, forro de cedrinho, decks e batentes. Entrega na região. Peça seu orçamento.',
	),
	'schema'   => array(
		'@type'     => 'LocalBusiness',
		'telephone' => '+55-19-99648-8410',
		'address'   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => 'Av. Antônio Serafim Petean, 3225, Cascalho',
			'addressLocality' => 'Pedreira',
			'addressRegion'   => 'SP',
			'addressCountry'  => 'BR',
		),
	),
);
