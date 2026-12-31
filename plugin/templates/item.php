<?php
/** Página de um item de qualquer tipo. */
defined( 'ABSPATH' ) || exit;
require __DIR__ . '/header.php';

while ( have_posts() ) :
	the_post();
	$tinti_id      = get_the_ID();
	$tinti_tipo    = tinti_tipo_do_post( $tinti_id );
	$tinti_galeria = tinti_galeria( $tinti_id );
	$tinti_orcar   = tinti_whats( 'Olá! Vi "' . wp_strip_all_tags( get_the_title() ) . '" no site e gostaria de um orçamento.' );
	?>
	<main id="conteudo">
		<section class="item-topo">
			<p class="eyebrow"><?php echo esc_html( $tinti_tipo['singular'] ); ?></p>
			<h1><?php the_title(); ?></h1>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="item-capa"><?php the_post_thumbnail( 'full', array( 'sizes' => '(max-width: 1240px) 100vw, 1240px', 'loading' => 'eager' ) ); ?></div>
			<?php endif; ?>
		</section>

		<section class="item-corpo">
			<div class="item-texto"><?php the_content(); ?></div>
			<aside class="card">
				<dl class="rows">
					<?php
					foreach ( $tinti_tipo['campos'] as $tinti_chave => $tinti_campo ) :
						$tinti_valor = (string) get_post_meta( $tinti_id, 'tinti_' . $tinti_chave, true );
						if ( '' === $tinti_valor ) {
							continue;
						}
						?>
						<div><dt><?php echo esc_html( $tinti_campo['rotulo'] ); ?></dt><dd>
							<?php
							if ( 'url' === $tinti_campo['tipo'] ) {
								echo '<a href="' . esc_url( $tinti_valor ) . '" target="_blank" rel="noopener">Abrir link</a>';
							} elseif ( 'date' === $tinti_campo['tipo'] ) {
								echo esc_html( mysql2date( 'd/m/Y', $tinti_valor ) );
							} else {
								echo nl2br( esc_html( $tinti_valor ) );
							}
							?>
						</dd></div>
					<?php endforeach; ?>
				</dl>
				<a class="btn btn-dark" href="<?php echo esc_url( $tinti_orcar ); ?>" target="_blank" rel="noopener" data-position="item"><?php echo esc_html( $tinti_tipo['botao'] ); ?></a>
			</aside>
		</section>

		<?php if ( $tinti_galeria ) : ?>
			<section class="sand">
				<div class="head center"><p class="eyebrow">Galeria de fotos</p><h2>Veja os detalhes.</h2></div>
				<div class="grid two">
					<?php
					foreach ( $tinti_galeria as $tinti_n => $tinti_foto ) :
						$tinti_grande = wp_get_attachment_image_url( $tinti_foto, 'full' );
						if ( ! $tinti_grande ) {
							continue;
						}
						$tinti_legenda = wp_get_attachment_caption( $tinti_foto );
						$tinti_legenda = $tinti_legenda ? $tinti_legenda : get_the_title();
						?>
						<button type="button" class="shot reveal" data-full="<?php echo esc_url( $tinti_grande ); ?>" data-caption="<?php echo esc_attr( $tinti_legenda ); ?>" aria-label="<?php echo esc_attr( 'Ampliar foto ' . ( $tinti_n + 1 ) ); ?>"><?php echo wp_get_attachment_image( $tinti_foto, 'large' ); ?></button>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		$tinti_outros = tinti_recentes( $tinti_tipo['slug'], 3, $tinti_id );
		if ( $tinti_outros ) :
			?>
			<section>
				<div class="head center"><p class="eyebrow">Veja também</p><h2><?php echo esc_html( $tinti_tipo['titulo'] ); ?></h2></div>
				<div class="grid three"><?php array_map( 'tinti_card', $tinti_outros ); ?></div>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;

require __DIR__ . '/footer.php';
