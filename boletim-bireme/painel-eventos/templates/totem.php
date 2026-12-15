<?php
/**
 * Totem vertical: lista tocável e leitura do conteúdo.
 *
 * @package PainelEventos
 *
 * @var array<int, array<string, mixed>> $items
 * @var string                            $header_url
 * @var string                            $empty
 * @var bool                              $show_clock
 * @var string                            $home_label
 * @var string                            $touch_label
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pe-top">
	<?php \PainelEventos\Frontend::header_markup( $header_url ); ?>
	<?php if ( $show_clock ) : ?>
		<?php \PainelEventos\Frontend::clock_markup(); ?>
	<?php endif; ?>
</div>
<div class="pe-body">
	<?php if ( ! $items ) : ?>
		<div class="pe-empty"><p><?php echo esc_html( $empty ); ?></p></div>
	<?php else : ?>
		<div class="pe-cards" data-cards>
			<?php foreach ( $items as $item ) : ?>
				<button type="button" class="pe-card" data-open="<?php echo esc_attr( (string) $item['id'] ); ?>">
					<span class="pe-card-media">
						<?php if ( $item['image'] ) : ?>
							<img src="<?php echo esc_url( $item['image'] ); ?>" alt="">
						<?php endif; ?>
					</span>
					<span class="pe-card-text">
						<strong><?php echo esc_html( $item['title'] ); ?></strong>
						<?php if ( '' !== $item['subtitle'] ) : ?>
							<span><?php echo esc_html( $item['subtitle'] ); ?></span>
						<?php endif; ?>
						<small><?php echo esc_html( $touch_label ); ?></small>
					</span>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
<div class="pe-detail" data-detail hidden role="dialog" aria-modal="true" aria-labelledby="pe-detail-title">
	<div class="pe-detail-scroll" data-detail-scroll>
		<img class="pe-detail-image" data-detail-image alt="" hidden>
		<h2 id="pe-detail-title" data-detail-title></h2>
		<p class="pe-detail-subtitle" data-detail-subtitle hidden></p>
		<div class="pe-detail-body" data-detail-body></div>
	</div>
	<div class="pe-home-bar">
		<button type="button" class="pe-home" data-home><?php echo esc_html( $home_label ); ?></button>
	</div>
</div>
<?php if ( $items ) : ?>
	<script type="application/json" id="pe-items"><?php
		$json = wp_json_encode( $items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );
		echo is_string( $json ) ? $json : '[]';
	?></script>
<?php endif; ?>
<noscript><p class="pe-empty"><?php esc_html_e( 'Esta tela precisa de JavaScript.', 'painel-eventos' ); ?></p></noscript>
