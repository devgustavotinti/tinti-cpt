<?php
/** Home: o conteudo vem da pagina, editavel no editor do WordPress. */
defined( 'ABSPATH' ) || exit;
require __DIR__ . '/header.php';
?>
<main id="conteudo">
<?php
while ( have_posts() ) :
	the_post();
	the_content();
endwhile;
?>
</main>
<?php
require __DIR__ . '/footer.php';
