<?php
/** Listagem completa de um tipo. */
defined( 'ABSPATH' ) || exit;
require __DIR__ . '/header.php';

$tinti_tipo = null;
foreach ( tinti_tipos() as $tinti_slug => $tinti_t ) {
	if ( 'post' === $tinti_t['base'] ? is_category( $tinti_slug ) : is_post_type_archive( $tinti_slug ) ) {
		$tinti_tipo = $tinti_t;
		$tinti_chave_tipo = $tinti_slug;
		break;
	}
}
?>
<main id="conteudo">
	<section>
		<div class="head center"><p class="eyebrow"><?php echo esc_html( $tinti_tipo['etiqueta'] ); ?></p><h1><?php echo esc_html( $tinti_tipo['titulo'] ); ?></h1></div>
		<div class="grid three">
			<?php
			while ( have_posts() ) :
				the_post();
				tinti_card( get_the_ID() );
			endwhile;
			?>
		</div>
		<?php if ( ! tinti_recentes( $tinti_chave_tipo, 1 ) ) : ?>
			<p class="center">Em breve, novidades por aqui.</p>
		<?php endif; ?>
		<?php the_posts_pagination(); ?>
	</section>
</main>
<?php
require __DIR__ . '/footer.php';
