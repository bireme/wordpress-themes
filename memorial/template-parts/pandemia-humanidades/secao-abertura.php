<?php
/**
 * Seção "Abertura" (layout "abertura" de ph_secoes): título (h1), subtítulo,
 * números calculados a partir do CPT "pesquisas" e botões.
 * Coluna da direita: mosaico com as capas das coleções (CPT "colecoes").
 */
$titulo      = get_sub_field('titulo') ?: get_the_title();
$subtitulo   = get_sub_field('subtitulo') ?: get_the_excerpt();
$ancora      = memorial_ph_anchor(get_sub_field('ancora'), 'abertura');
$numeros     = (bool) get_sub_field('numeros');
$stats       = $numeros && function_exists('memorial_pesquisas_stats') ? memorial_pesquisas_stats() : null;
$itens       = [];
if ($stats) {
	$itens[] = [number_format_i18n($stats['total']), get_sub_field('rotulo_pesquisas')];
	$itens[] = [number_format_i18n($stats['tipos']), get_sub_field('rotulo_tipos')];
	if (get_sub_field('extra_valor') !== '') {
		$itens[] = [get_sub_field('extra_valor'), get_sub_field('extra_rotulo')];
	}
}
$primario   = get_sub_field('botao_primario');
$secundario = get_sub_field('botao_secundario');
$mosaico    = memorial_ph_mosaico_items(get_sub_field('mosaico_colecoes'));
$legenda    = get_sub_field('mosaico_legenda') ?: memorial_ph_t('Capas das coleções do Memorial. As pesquisas desta página dialogam com esses acervos.');
?>
<section class="ph-abertura" id="<?php echo esc_attr($ancora); ?>">
	<div class="container ph-abertura__grid">
		<div class="ph-abertura__texto">
			<h1 class="ph-titulo-pagina"><?php echo esc_html($titulo); ?></h1>
			<?php if ($subtitulo) : ?>
				<p class="ph-abertura__subtitulo"><?php echo esc_html(wp_strip_all_tags($subtitulo)); ?></p>
			<?php endif; ?>

			<?php if ($itens) : ?>
				<div class="ph-abertura__numeros">
					<?php foreach ($itens as $item) : ?>
						<div><strong><?php echo esc_html($item[0]); ?></strong><span><?php echo esc_html($item[1]); ?></span></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="ph-abertura__acoes">
				<?php memorial_ph_button($primario, 'ph-botao ph-botao--primario', 'bi-journal-text'); ?>
				<?php memorial_ph_button($secundario, 'ph-botao ph-botao--contorno', 'bi-plus-circle'); ?>
			</div>
		</div>
		<?php if ($mosaico) : ?>
			<figure class="ph-mosaico" aria-labelledby="<?php echo esc_attr($ancora); ?>-mosaico-legenda">
				<ul class="ph-mosaico__grade ph-mosaico__grade--<?php echo (int) count($mosaico); ?>">
					<?php foreach ($mosaico as $i => $col) :
						$grande = $i === 0;
						$img    = wp_get_attachment_image($col['thumb_id'], $grande ? 'medium_large' : 'medium', false, [
							'alt'      => sprintf(memorial_ph_t('Coleção: %s'), $col['title']),
							'loading'  => $i < 6 ? 'eager' : 'lazy',
							'decoding' => 'async',
							'sizes'    => $grande ? '(max-width: 1024px) 50vw, 300px' : '(max-width: 1024px) 34vw, 150px',
						]);
						?>
						<li class="ph-mosaico__item ph-mosaico__item--<?php echo (int) $i; ?>">
							<a href="<?php echo esc_url($col['link']); ?>" title="<?php echo esc_attr($col['title']); ?>"><?php echo $img; // wp_get_attachment_image já escapa os atributos ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
				<figcaption id="<?php echo esc_attr($ancora); ?>-mosaico-legenda"><?php echo esc_html($legenda); ?></figcaption>
			</figure>
		<?php endif; ?>
	</div>
</section>
