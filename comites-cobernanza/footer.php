	<?php $language = pll_current_language(); ?>
	<footer id="footer">
		<div class="container text-center">
			<img src="<?php echo esc_url(get_template_directory_uri() . '/img/logoFooter-' . sanitize_key($language) . '.png'); ?>" class="img-fluid" alt="">
		</div>
	</footer>
	<div id="assFooter" class="text-center padding1 d-print-none">
		<div class="container">
			<div class="row" id="footerTermos">
				<div class="col-md-6 text-start">
					<?php bloginfo('site_name'); ?>
				</div>
				<div class="col-md-6 text-end">
					<?php $lang_politicas = $language ? sanitize_key($language) : 'es'; ?>
					<a href="<?php echo esc_url('http://politicas.bireme.org/terminos/' . $lang_politicas . '/'); ?>" target="_blank" rel="noopener">
						<?php pll_e('Terms and conditions of use'); ?></a> |
					<a href="<?php echo esc_url('http://politicas.bireme.org/privacidad/' . $lang_politicas . '/'); ?>" target="_blank" rel="noopener">
						<?php pll_e('Privacy policy'); ?></a>
				</div>
			</div>
		</div>
	</div>
	<?php wp_footer(); ?>
</body>
</html>