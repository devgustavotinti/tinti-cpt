<?php
defined( 'ABSPATH' ) || exit;
$tinti_inicio = 'home' === tinti_modelo() ? '' : home_url( '/' );
$tinti_menu   = tinti_cfg( 'menu' );
// Item de menu de um tipo só aparece quando há publicação.
foreach ( array_keys( tinti_tipos() ) as $tinti_slug ) {
	if ( ! tinti_recentes( $tinti_slug, 1 ) ) {
		unset( $tinti_menu[ $tinti_slug ] );
	}
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'tinti' ); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#conteudo">Ir ao conteúdo</a>
<p class="notice"><?php echo esc_html( tinti_cfg( 'aviso' ) ); ?></p>
<header class="top">
	<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( tinti_cfg( 'nome' ) ); ?>, início"><img src="<?php echo esc_url( TINTI_CLIENTE_URL . tinti_cfg( 'logo' ) ); ?>" alt="<?php echo esc_attr( tinti_cfg( 'nome' ) ); ?>" width="360" height="136"></a>
	<nav id="menu" aria-label="Principal">
		<?php foreach ( $tinti_menu as $ancora => $rotulo ) : ?>
			<a href="<?php echo esc_url( $tinti_inicio . '#' . $ancora ); ?>"><?php echo esc_html( $rotulo ); ?></a>
		<?php endforeach; ?>
	</nav>
	<a class="btn btn-dark" href="<?php echo esc_url( tinti_whats() ); ?>" target="_blank" rel="noopener" data-position="header">Solicitar orçamento</a>
	<button class="menu" type="button" aria-controls="menu" aria-expanded="false" aria-label="Abrir menu"><i></i><i></i></button>
</header>
