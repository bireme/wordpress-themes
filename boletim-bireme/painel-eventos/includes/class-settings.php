<?php
/**
 * Configuração visual e de tempos, por instalação.
 *
 * @package PainelEventos
 */

namespace PainelEventos;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Página de opções do plugin.
 */
class Settings {

	/**
	 * Ganchos.
	 */
	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_flush' ) );
	}

	/**
	 * Submenu no tipo de conteúdo.
	 */
	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . Post_Type::SLUG,
			__( 'Configurações do painel', 'painel-eventos' ),
			__( 'Configurações', 'painel-eventos' ),
			'manage_painel_eventos',
			'painel-eventos-settings',
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Grava a opção. O options.php do núcleo só aceita administradores;
	 * editores de evento também configuram o painel.
	 */
	public static function handle_save() {
		if ( empty( $_POST['pe_settings_nonce'] ) || ! current_user_can( 'manage_painel_eventos' ) ) {
			return;
		}
		check_admin_referer( 'pe_save_settings', 'pe_settings_nonce' );
		$raw = isset( $_POST[ Options::KEY ] ) ? wp_unslash( $_POST[ Options::KEY ] ) : array();
		update_option( Options::KEY, self::sanitize( $raw ) );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . Post_Type::SLUG . '&page=painel-eventos-settings&updated=1' ) );
		exit;
	}

	/**
	 * Limpa e valida o formulário inteiro.
	 *
	 * @param mixed $input Dados enviados.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$clean   = Options::defaults();
		$input   = is_array( $input ) ? $input : array();
		$current = get_option( Options::KEY, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}

		$clean['color_bg']        = Options::hex( isset( $input['color_bg'] ) ? $input['color_bg'] : '', $clean['color_bg'] );
		$clean['color_accent']    = Options::hex( isset( $input['color_accent'] ) ? $input['color_accent'] : '', $clean['color_accent'] );
		$clean['color_text']      = Options::hex( isset( $input['color_text'] ) ? $input['color_text'] : '', $clean['color_text'] );
		$clean['color_highlight'] = Options::hex( isset( $input['color_highlight'] ) ? $input['color_highlight'] : '', $clean['color_highlight'] );

		$clean['carousel_interval'] = self::bounded_int( isset( $input['carousel_interval'] ) ? $input['carousel_interval'] : 10, 3, 600 );
		$idle                       = absint( isset( $input['idle_timeout'] ) ? $input['idle_timeout'] : 90 );
		$clean['idle_timeout']      = ( 0 === $idle ) ? 0 : min( 3600, max( 10, $idle ) );
		$clean['reload_interval']   = min( 86400, absint( isset( $input['reload_interval'] ) ? $input['reload_interval'] : 0 ) );
		$clean['rotate_interval']   = self::bounded_int( isset( $input['rotate_interval'] ) ? $input['rotate_interval'] : 600, 30, 86400 );
		$clean['show_clock']        = empty( $input['show_clock'] ) ? 0 : 1;

		if ( function_exists( 'pll_languages_list' ) ) {
			$clean['rotate_languages'] = empty( $input['rotate_languages'] ) ? 0 : 1;
		} else {
			$clean['rotate_languages'] = empty( $current['rotate_languages'] ) ? 0 : 1;
		}

		$timezone = isset( $input['timezone'] ) ? sanitize_text_field( $input['timezone'] ) : $clean['timezone'];
		$clean['timezone'] = in_array( $timezone, timezone_identifiers_list(), true ) ? $timezone : $clean['timezone'];

		$clean['header_ids'] = array();
		if ( isset( $input['header_ids'] ) && is_array( $input['header_ids'] ) ) {
			foreach ( $input['header_ids'] as $lang => $id ) {
				$lang = sanitize_key( $lang );
				$id   = absint( $id );
				if ( $lang && $id && Meta::is_image_attachment( $id ) ) {
					$clean['header_ids'][ $lang ] = $id;
				}
			}
		}

		$clean['upcoming'] = array();
		if ( isset( $input['upcoming'] ) && is_array( $input['upcoming'] ) ) {
			foreach ( $input['upcoming'] as $lang => $label ) {
				$lang  = sanitize_key( $lang );
				$label = sanitize_text_field( $label );
				if ( $lang && '' !== $label ) {
					$clean['upcoming'][ $lang ] = function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 80 ) : substr( $label, 0, 80 );
				}
			}
		}

		return $clean;
	}

	/**
	 * Inteiro limitado a uma faixa.
	 *
	 * @param mixed $value Valor.
	 * @param int   $min   Mínimo.
	 * @param int   $max   Máximo.
	 * @return int
	 */
	private static function bounded_int( $value, $min, $max ) {
		$number = absint( $value );
		return min( $max, max( $min, $number ) );
	}

	/**
	 * Atualiza os links permanentes sob demanda.
	 */
	public static function handle_flush() {
		if ( empty( $_GET['pe_flush'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'pe_flush_rewrites' );
		flush_rewrite_rules( false );
		update_option( 'painel_eventos_rewrite_version', Plugin::rewrite_signature(), false );
		wp_safe_redirect( remove_query_arg( array( 'pe_flush', '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Página.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_painel_eventos' ) ) {
			return;
		}
		$options = Options::get();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Configurações do painel', 'painel-eventos' ); ?></h1>
			<?php if ( ! empty( $_GET['updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Configurações salvas.', 'painel-eventos' ); ?></p></div>
			<?php endif; ?>
			<?php self::render_urls(); ?>
			<form method="post">
				<?php wp_nonce_field( 'pe_save_settings', 'pe_settings_nonce' ); ?>
				<h2><?php esc_html_e( 'Cores', 'painel-eventos' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					self::color_row( 'pe-color-bg', __( 'Fundo', 'painel-eventos' ), Options::KEY . '[color_bg]', $options['color_bg'] );
					self::color_row( 'pe-color-accent', __( 'Destaque (relógio e botão Início)', 'painel-eventos' ), Options::KEY . '[color_accent]', $options['color_accent'] );
					self::color_row( 'pe-color-text', __( 'Texto', 'painel-eventos' ), Options::KEY . '[color_text]', $options['color_text'] );
					self::color_row( 'pe-color-highlight', __( 'Item ativo na TV', 'painel-eventos' ), Options::KEY . '[color_highlight]', $options['color_highlight'] );
					?>
				</table>

				<h2><?php esc_html_e( 'Cabeçalho e rótulo da lista', 'painel-eventos' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Cada idioma pode ter o seu cabeçalho. O fallback cobre um idioma que ainda não tenha imagem.', 'painel-eventos' ); ?></p>
				<table class="form-table" role="presentation">
					<?php foreach ( Languages::form_choices() as $language ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $language['name'] ); ?></th>
							<td>
								<?php
								$slug = $language['slug'];
								$id   = isset( $options['header_ids'][ $slug ] ) ? (int) $options['header_ids'][ $slug ] : 0;
								Meta::media_control(
									Options::KEY . '[header_ids][' . $slug . ']',
									$id,
									__( 'Selecionar cabeçalho', 'painel-eventos' )
								);
								$label = isset( $options['upcoming'][ $slug ] ) ? (string) $options['upcoming'][ $slug ] : '';
								?>
								<p>
									<label>
										<?php esc_html_e( 'Rótulo da coluna da TV', 'painel-eventos' ); ?><br>
										<input type="text" class="regular-text" maxlength="80" name="<?php echo esc_attr( Options::KEY . '[upcoming][' . $slug . ']' ); ?>" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php echo esc_attr( Languages::phrase( 'upcoming' ) ); ?>">
									</label>
								</p>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>

				<h2><?php esc_html_e( 'Tempos', 'painel-eventos' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					self::number_row( 'pe-carousel', __( 'Troca de slide da TV (segundos)', 'painel-eventos' ), 'carousel_interval', $options['carousel_interval'], __( 'Entre 3 e 600.', 'painel-eventos' ) );
					self::number_row( 'pe-idle', __( 'Inatividade do totem (segundos)', 'painel-eventos' ), 'idle_timeout', $options['idle_timeout'], __( 'Volta à tela inicial depois desse tempo sem toque. Use 0 para desligar. Mínimo 10 quando ligado.', 'painel-eventos' ) );
					self::number_row( 'pe-reload', __( 'Atualizar conteúdos (segundos)', 'painel-eventos' ), 'reload_interval', $options['reload_interval'], __( 'A TV recarrega nesse intervalo. O totem só recarrega quando está na tela inicial. Use 0 para desligar.', 'painel-eventos' ) );
					?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Idiomas na TV', 'painel-eventos' ); ?></th>
						<td>
							<?php if ( function_exists( 'pll_languages_list' ) ) : ?>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( Options::KEY ); ?>[rotate_languages]" value="1" <?php checked( ! empty( $options['rotate_languages'] ) ); ?>>
									<?php esc_html_e( 'Alternar os idiomas sozinho, na ordem do Polylang', 'painel-eventos' ); ?>
								</label>
								<p>
									<label for="pe-rotate"><?php esc_html_e( 'Permanecer em cada idioma (segundos)', 'painel-eventos' ); ?></label><br>
									<input type="number" min="30" max="86400" id="pe-rotate" name="<?php echo esc_attr( Options::KEY ); ?>[rotate_interval]" value="<?php echo esc_attr( (string) (int) $options['rotate_interval'] ); ?>">
								</p>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'Com o Polylang ativo, cada conteúdo pode ser traduzido e a TV pode alternar os idiomas.', 'painel-eventos' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pe-timezone"><?php esc_html_e( 'Fuso do relógio', 'painel-eventos' ); ?></label></th>
						<td>
							<select id="pe-timezone" name="<?php echo esc_attr( Options::KEY ); ?>[timezone]">
								<?php
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- opções geradas pelo núcleo.
								echo wp_timezone_choice( $options['timezone'], get_user_locale() );
								?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Relógio', 'painel-eventos' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Options::KEY ); ?>[show_clock]" value="1" <?php checked( ! empty( $options['show_clock'] ) ); ?>>
								<?php esc_html_e( 'Mostrar o relógio na TV e no totem', 'painel-eventos' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Salvar configurações', 'painel-eventos' ) ); ?>
			</form>
			<p class="description"><?php echo esc_html( sprintf( __( 'Painel de Eventos %s', 'painel-eventos' ), PE_VERSION ) ); ?></p>
		</div>
		<?php
	}

	/**
	 * Endereços das duas telas.
	 */
	private static function render_urls() {
		$languages = Languages::configured();
		if ( ! $languages ) {
			$languages = array(
				array(
					'slug' => '',
					'name' => __( 'Este site', 'painel-eventos' ),
				),
			);
		}
		?>
		<div class="pe-settings-urls">
			<p><?php esc_html_e( 'Abra estes endereços no aparelho. A TV é automática. O totem espera o toque.', 'painel-eventos' ); ?></p>
			<ul>
				<?php foreach ( $languages as $language ) : ?>
					<?php
					$lang = '' === $language['slug'] ? null : $language['slug'];
					$tv   = Frontend::screen_url( 'tv', $lang );
					$totem = Frontend::screen_url( 'totem', $lang );
					?>
					<li>
						<strong><?php echo esc_html( $language['name'] ); ?></strong><br>
						<?php esc_html_e( 'TV', 'painel-eventos' ); ?>:
						<a href="<?php echo esc_url( $tv ); ?>" target="_blank" rel="noopener noreferrer"><code><?php echo esc_html( $tv ); ?></code></a><br>
						<?php esc_html_e( 'Totem', 'painel-eventos' ); ?>:
						<a href="<?php echo esc_url( $totem ); ?>" target="_blank" rel="noopener noreferrer"><code><?php echo esc_html( $totem ); ?></code></a>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
				<p class="description"><?php esc_html_e( 'Os permalinks deste site estão no modo simples, então o endereço usa ?pe_screen=. Em Ajustes → Links permanentes, qualquer estrutura diferente de “Simples” libera /display/tv/ e /display/totem/.', 'painel-eventos' ); ?></p>
			<?php elseif ( current_user_can( 'manage_options' ) ) : ?>
				<p>
					<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'pe_flush', '1' ), 'pe_flush_rewrites' ) ); ?>">
						<?php esc_html_e( 'Atualizar links permanentes', 'painel-eventos' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Linha de cor.
	 *
	 * @param string $id    ID do input.
	 * @param string $label Rótulo.
	 * @param string $name  Nome.
	 * @param string $value Valor.
	 */
	private static function color_row( $id, $label, $name, $value ) {
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td><input type="color" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( Options::hex( $value, '#000000' ) ); ?>"></td>
		</tr>
		<?php
	}

	/**
	 * Linha numérica.
	 *
	 * @param string $id          ID.
	 * @param string $label       Rótulo.
	 * @param string $key         Chave da opção.
	 * @param int    $value       Valor.
	 * @param string $description Ajuda.
	 */
	private static function number_row( $id, $label, $key, $value, $description ) {
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="number" min="0" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( Options::KEY . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) (int) $value ); ?>">
				<p class="description"><?php echo esc_html( $description ); ?></p>
			</td>
		</tr>
		<?php
	}
}
