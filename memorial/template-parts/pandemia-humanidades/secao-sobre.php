<?php
/**
 * Seção "Sobre esta página" (layout "sobre" de ph_secoes).
 * Chamada dentro do loop have_rows('ph_secoes'): usa get_sub_field().
 */
$titulo           = get_sub_field('titulo');
$ancora           = memorial_ph_anchor(get_sub_field('ancora'), 'sobre');
$destaque         = get_sub_field('destaque');
$texto            = get_sub_field('texto');
$criterios_titulo = get_sub_field('criterios_titulo');
$criterios        = get_sub_field('criterios') ?: [];
$temas_titulo     = get_sub_field('temas_titulo');
$temas            = memorial_ph_lines(get_sub_field('temas'));
$botao            = get_sub_field('botao');
$titulo_id        = $ancora . '-titulo';
$tem_cartao       = $criterios_titulo || $criterios || $temas || !empty($botao['url']);
?>
<section class="ph-sobre" id="<?php echo esc_attr($ancora); ?>" aria-labelledby="<?php echo esc_attr($titulo_id); ?>">
	<div class="container ph-sobre__grid<?php echo $tem_cartao ? '' : ' ph-sobre__grid--simples'; ?>">
		<div class="ph-sobre__texto">
			<h2 id="<?php echo esc_attr($titulo_id); ?>" class="ph-titulo-secao"><?php echo esc_html($titulo); ?></h2>
			<?php if ($destaque) : ?>
				<p class="ph-sobre__destaque"><?php echo esc_html($destaque); ?></p>
			<?php endif; ?>
			<?php echo wp_kses_post($texto); ?>
		</div>

		<?php if ($tem_cartao) : ?>
			<aside class="ph-criterios"<?php if ($criterios_titulo) : ?> aria-labelledby="<?php echo esc_attr($ancora); ?>-criterios"<?php endif; ?>>
				<?php if ($criterios_titulo) : ?>
					<h3 id="<?php echo esc_attr($ancora); ?>-criterios"><i class="bi bi-patch-check" aria-hidden="true"></i> <?php echo esc_html($criterios_titulo); ?></h3>
				<?php endif; ?>

				<?php if ($criterios) : ?>
					<ul class="ph-criterios__lista">
						<?php foreach ($criterios as $criterio) : ?>
							<?php if (!empty($criterio['texto'])) : ?>
								<li><?php echo memorial_ph_kses_inline($criterio['texto']); ?></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if ($temas) : ?>
					<?php if ($temas_titulo) : ?>
						<h3 class="ph-criterios__sub"><?php echo esc_html($temas_titulo); ?></h3>
					<?php endif; ?>
					<ul class="ph-temas"<?php if ($temas_titulo) : ?> aria-label="<?php echo esc_attr($temas_titulo); ?>"<?php endif; ?>>
						<?php foreach ($temas as $tema) : ?>
							<li><?php echo esc_html($tema); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php memorial_ph_button($botao, 'ph-botao ph-botao--primario ph-botao--bloco'); ?>
			</aside>
		<?php endif; ?>
	</div>
</section>
