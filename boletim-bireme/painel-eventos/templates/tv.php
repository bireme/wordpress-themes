<?php
/**
 * TV horizontal: slide em destaque e lista do que vem a seguir.
 *
 * @package PainelEventos
 *
 * @var array<int, array<string, mixed>> $items
 * @var string                            $header_url
 * @var string                            $upcoming
 * @var string                            $empty
 * @var bool                              $show_clock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php \PainelEventos\Frontend::header_markup( $header_url ); ?>
<div class="pe-body">
	<?php if ( ! $items ) : ?>
		<div class="pe-empty"><p><?php echo esc_html( $empty ); ?></p></div>
	<?php else : ?>
		<div class="pe-main">
			<section class="pe-visual" aria-label="TV">
				<?php foreach ( $items as $index => $item ) : ?>
					<article class="pe-slide<?php echo 0 === $index ? ' is-active' : ''; ?>" data-slide data-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php if ( $item['image'] ) : ?>
							<img src="<?php echo esc_url( $item['image'] ); ?>" alt="" <?php echo 0 === $index ? 'fetchpriority="high"' : ''; ?>>
						<?php else : ?>
							<div class="pe-slide-fallback"></div>
						<?php endif; ?>
						<div class="pe-caption">
							<h2><?php echo esc_html( $item['title'] ); ?></h2>
							<?php if ( '' !== $item['subtitle'] ) : ?>
								<p><?php echo esc_html( $item['subtitle'] ); ?></p>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</section>
			<aside class="pe-side">
				<h2><?php echo esc_html( $upcoming ); ?></h2>
				<div class="pe-list" data-list>
					<?php foreach ( $items as $index => $item ) : ?>
						<article class="pe-item<?php echo 0 === $index ? ' is-active' : ''; ?>" data-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
							<?php echo esc_html( $item['title'] ); ?>
						</article>
					<?php endforeach; ?>
				</div>
				<?php if ( $show_clock ) : ?>
					<?php \PainelEventos\Frontend::clock_markup(); ?>
				<?php endif; ?>
			</aside>
		</div>
	<?php endif; ?>
</div>
