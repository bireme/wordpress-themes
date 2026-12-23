<?php
/**
 * Seção "Pesquisas reunidas" (layout "pesquisas" de ph_secoes).
 *
 * A lista completa é gerada aqui no servidor (funciona sem JavaScript e é indexável).
 * js/pandemia-humanidades.js mostra os filtros (que começam ocultos) e cuida de
 * busca, ordenação e filtro por tipo, só escondendo/reordenando os itens já impressos.
 */
$titulo    = get_sub_field('titulo');
$ancora    = memorial_ph_anchor(get_sub_field('ancora'), 'pesquisas');
$intro     = get_sub_field('intro');
$vazios    = (bool) get_sub_field('mostrar_vazios');
$limite    = (int) get_sub_field('limite') ?: 5; // por bloco, com o filtro em "Todas"
$grupos    = function_exists('memorial_pesquisas_grupos') ? memorial_pesquisas_grupos() : [];
$total     = array_sum(array_map(function ($g) { return count($g['itens']); }, $grupos));
$titulo_id = $ancora . '-titulo';
$busca_id  = 'busca-' . $ancora;
$ordem_id  = 'ordem-' . $ancora;
$indicar   = in_array('indicar', memorial_ph_page_anchors(), true) ? '#indicar' : '';
$nova_aba  = memorial_ph_t('(abre em nova aba)');
?>
<section class="ph-pesquisas" id="<?php echo esc_attr($ancora); ?>" aria-labelledby="<?php echo esc_attr($titulo_id); ?>" data-ph-pesquisas data-limite="<?php echo (int) $limite; ?>">
	<div class="container">
		<div class="ph-pesquisas__cabeca">
			<div>
				<h2 id="<?php echo esc_attr($titulo_id); ?>" class="ph-titulo-secao"><?php echo esc_html($titulo); ?></h2>
				<?php if ($intro) : ?>
					<p class="ph-pesquisas__intro"><?php echo esc_html($intro); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<?php if ($total > 0) : ?>
			<div class="ph-filtros" role="search" hidden data-ph-filtros>
				<div class="ph-busca">
					<label for="<?php echo esc_attr($busca_id); ?>" class="visually-hidden"><?php echo esc_html(memorial_ph_tp('busca')); ?></label>
					<i class="bi bi-search" aria-hidden="true"></i>
					<input id="<?php echo esc_attr($busca_id); ?>" type="search" placeholder="<?php echo esc_attr(memorial_ph_tp('busca')); ?>" autocomplete="off" maxlength="100" data-ph-busca />
				</div>
				<div class="ph-ordem">
					<label for="<?php echo esc_attr($ordem_id); ?>"><?php echo esc_html(memorial_ph_tp('ordenar')); ?></label>
					<select id="<?php echo esc_attr($ordem_id); ?>" data-ph-ordem>
						<option value="autor"><?php echo esc_html(memorial_ph_tp('ordem-autor')); ?></option>
						<option value="recentes"><?php echo esc_html(memorial_ph_tp('ordem-recente')); ?></option>
					</select>
				</div>
			</div>

			<div class="ph-categorias" role="group" aria-label="<?php echo esc_attr(memorial_ph_tp('filtrar')); ?>" hidden data-ph-categorias>
				<button type="button" class="ph-chip ph-chip--ativo" data-cat="todas" aria-pressed="true">
					<?php echo esc_html(memorial_ph_tp('todas')); ?><span class="ph-chip__n"><?php echo (int) $total; ?></span>
				</button>
				<?php foreach ($grupos as $g) : ?>
					<?php if (!$vazios && !$g['itens']) { continue; } ?>
					<button type="button" class="ph-chip" data-cat="<?php echo esc_attr($g['slug']); ?>" aria-pressed="false">
						<?php echo esc_html($g['nome']); ?><span class="ph-chip__n"><?php echo (int) count($g['itens']); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<p class="ph-contagem" aria-live="polite" data-ph-contagem><?php echo esc_html(sprintf(memorial_ph_tp($total === 1 ? 'uma' : 'varias'), $total)); ?></p>

		<div class="ph-lista">
			<?php foreach ($grupos as $g) :
				$n = count($g['itens']);
				if (!$vazios && !$n) { continue; }
				$gid = $ancora . '-g-' . $g['slug'];
				?>
				<section class="ph-grupo" aria-labelledby="<?php echo esc_attr($gid); ?>" data-grupo="<?php echo esc_attr($g['slug']); ?>">
					<h3 id="<?php echo esc_attr($gid); ?>" class="ph-grupo__titulo"><?php echo esc_html($g['nome']); ?></h3>
					<?php if ($n) : ?>
						<ol class="ph-grupo__lista">
							<?php foreach ($g['itens'] as $r) :
								$pdf = $r['pdf'];
								?>
								<li class="ph-ref" data-ano="<?php echo (int) $r['ano']; ?>" data-ordem="<?php echo esc_attr($r['ordem']); ?>" data-busca="<?php echo esc_attr($r['busca']); ?>">
									<div class="ph-ref__meta">
										<span class="ph-selo"><?php echo esc_html($r['selo']); ?></span>
										<span class="ph-ref__ano"><?php echo $r['ano'] ? (int) $r['ano'] : esc_html(memorial_ph_tp('sd')); ?></span>
										<?php if ($r['tema'] !== '') : ?><span class="ph-ref__tema"><?php echo esc_html($r['tema']); ?></span><?php endif; ?>
									</div>
									<div class="ph-ref__texto">
										<h4 class="ph-ref__titulo"><?php echo esc_html($r['titulo']); ?></h4>
										<?php if ($r['autores'] !== '') : ?><p class="ph-ref__autores"><?php echo esc_html($r['autores']); ?></p><?php endif; ?>
									</div>
									<a class="ph-ref__link" href="<?php echo esc_url($r['url']); ?>" target="_blank" rel="noopener noreferrer">
										<i class="bi <?php echo $pdf ? 'bi-file-earmark-pdf' : 'bi-box-arrow-up-right'; ?>" aria-hidden="true"></i>
										<?php echo esc_html(memorial_ph_tp('acessar')); ?><?php echo $pdf ? ' (PDF)' : ''; ?>
										<span class="ph-ref__dominio"><?php echo esc_html($r['dominio']); ?></span>
										<span class="visually-hidden"><?php echo esc_html($nova_aba); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ol>
						<button type="button" class="ph-grupo__todas" data-ph-ver-todas="<?php echo esc_attr($g['slug']); ?>" hidden>
							<?php echo esc_html(memorial_ph_t('Ver todas')); ?><span class="visually-hidden">: <?php echo esc_html($g['nome']); ?></span>
							<i class="bi bi-arrow-right" aria-hidden="true"></i>
						</button>
					<?php else : ?>
						<div class="ph-vazio">
							<i class="bi bi-journal-plus" aria-hidden="true"></i>
							<div>
								<p><strong><?php echo esc_html(sprintf(memorial_ph_tp('vazio'), mb_strtolower($g['nome']))); ?></strong></p>
								<p>
									<?php echo esc_html(sprintf(memorial_ph_tp('conhece'), $g['singular'])); ?>
									<?php if ($indicar) : ?>
										<a href="<?php echo esc_url($indicar); ?>"><?php echo esc_html(memorial_ph_tp('indique')); ?></a>.
									<?php endif; ?>
								</p>
							</div>
						</div>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>

			<div class="ph-vazio ph-vazio--busca" hidden data-ph-sem-resultado>
				<i class="bi bi-search" aria-hidden="true"></i>
				<div>
					<p><strong data-ph-sem-resultado-texto></strong></p>
					<p><?php echo esc_html(memorial_ph_tp('tente')); ?> <button type="button" class="ph-link-botao" data-ph-limpar><?php echo esc_html(memorial_ph_tp('limpe')); ?></button>.</p>
				</div>
			</div>
		</div>
	</div>
</section>
