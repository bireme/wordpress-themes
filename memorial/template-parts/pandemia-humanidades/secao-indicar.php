<?php
/**
 * Seção "Indicar pesquisa" (layout "indicar" de ph_secoes).
 * O envio é feito no formulário externo (Google Forms): o site não recebe dados.
 */
$sobretitulo = get_sub_field('sobretitulo');
$ancora      = memorial_ph_anchor(get_sub_field('ancora'), 'indicar');
$titulo      = get_sub_field('titulo');
$texto       = get_sub_field('texto');
$passos      = get_sub_field('passos') ?: [];
$botao       = get_sub_field('botao');
$nota        = get_sub_field('nota');
$titulo_id   = $ancora . '-titulo';
$passos      = array_values(array_filter($passos, function ($p) {
	return !empty($p['texto']);
}));
?>
<section class="ph-indicar" id="<?php echo esc_attr($ancora); ?>" aria-labelledby="<?php echo esc_attr($titulo_id); ?>">
	<div class="container">
		<div class="ph-indicar__cartao">
			<div class="ph-indicar__texto">
				<?php if ($sobretitulo) : ?>
					<p class="ph-sobretitulo"><?php echo esc_html($sobretitulo); ?></p>
				<?php endif; ?>
				<h2 id="<?php echo esc_attr($titulo_id); ?>"><?php echo esc_html($titulo); ?></h2>
				<?php if ($texto) : ?>
					<p><?php echo esc_html($texto); ?></p>
				<?php endif; ?>
				<?php if ($passos) : ?>
					<ol class="ph-passos">
						<?php foreach ($passos as $i => $passo) : ?>
							<li><span aria-hidden="true"><?php echo (int) $i + 1; ?></span> <?php echo esc_html($passo['texto']); ?></li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
			</div>
			<?php if (!empty($botao['url']) || $nota) : ?>
				<div class="ph-indicar__acao">
					<?php memorial_ph_button($botao, 'ph-botao ph-botao--claro'); ?>
					<?php if ($nota) : ?>
						<p class="ph-indicar__nota"><?php echo esc_html($nota); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
