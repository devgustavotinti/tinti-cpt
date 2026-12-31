<?php
defined( 'ABSPATH' ) || exit;
$tinti_inicio = 'home' === tinti_modelo() ? '' : home_url( '/' );
?>
<footer>
	<div><img src="<?php echo esc_url( TINTI_CLIENTE_URL . tinti_cfg( 'logo_rodape' ) ); ?>" alt="<?php echo esc_attr( tinti_cfg( 'nome' ) ); ?>" width="360" height="136" loading="lazy"><p><?php echo esc_html( tinti_cfg( 'rodape' ) ); ?></p></div>
	<nav aria-label="Rodapé">
		<?php foreach ( tinti_cfg( 'menu' ) as $ancora => $rotulo ) : ?>
			<a href="<?php echo esc_url( $tinti_inicio . '#' . $ancora ); ?>"><?php echo esc_html( $rotulo ); ?></a>
		<?php endforeach; ?>
	</nav>
	<p class="legal"><span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( tinti_cfg( 'nome' ) ); ?>.</span><a href="https://tintimarketing.com.br/">Desenvolvido por Tinti Marketing</a></p>
</footer>
<a class="float" href="<?php echo esc_url( tinti_whats() ); ?>" target="_blank" rel="noopener" data-position="flutuante" aria-label="Conversar pelo WhatsApp">WhatsApp</a>
<dialog id="lightbox" aria-label="Imagem ampliada"><figure><img alt=""><figcaption></figcaption></figure><button type="button" aria-label="Fechar imagem">×</button></dialog>
<?php wp_footer(); ?>
</body>
</html>
