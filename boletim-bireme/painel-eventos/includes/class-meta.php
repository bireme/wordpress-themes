<?php
/**
 * Metas nativas de cada conteúdo.
 *
 * @package PainelEventos
 */

namespace PainelEventos;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campos próprios do item, sem ACF.
 */
class Meta {

	const SUBTITLE   = '_pe_subtitle';
	const TARGET     = '_pe_target';
	const IMAGE_TV   = '_pe_image_tv';
	const IMAGE_TOTEM = '_pe_image_totem';
	const START      = '_pe_start';
	const END        = '_pe_end';

	/**
	 * Ganchos de edição.
	 */
	public static function hooks() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_box' ) );
		add_action( 'save_post_' . Post_Type::SLUG, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'wp_insert_post', array( __CLASS__, 'default_target' ), 10, 3 );
		add_action( 'edit_form_after_title', array( __CLASS__, 'editor_hint' ) );
	}

	/**
	 * Registra as metas para a REST API do editor.
	 */
	public static function register() {
		$auth = array( __CLASS__, 'can_edit' );

		register_post_meta(
			Post_Type::SLUG,
			self::SUBTITLE,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'auth_callback'     => $auth,
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		register_post_meta(
			Post_Type::SLUG,
			self::TARGET,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'auth_callback'     => $auth,
				'sanitize_callback' => array( __CLASS__, 'sanitize_target' ),
			)
		);
		foreach ( array( self::IMAGE_TV, self::IMAGE_TOTEM ) as $key ) {
			register_post_meta(
				Post_Type::SLUG,
				$key,
				array(
					'type'              => 'integer',
					'single'            => true,
					'show_in_rest'      => true,
					'auth_callback'     => $auth,
					'sanitize_callback' => 'absint',
				)
			);
		}
		foreach ( array( self::START, self::END ) as $key ) {
			register_post_meta(
				Post_Type::SLUG,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'auth_callback'     => $auth,
					'sanitize_callback' => array( __CLASS__, 'sanitize_datetime' ),
				)
			);
		}
	}

	/**
	 * Quem pode gravar a meta.
	 *
	 * @param bool   $allowed  Valor sugerido.
	 * @param string $meta_key Chave.
	 * @param int    $post_id  Post.
	 * @return bool
	 */
	public static function can_edit( $allowed, $meta_key, $post_id ) {
		unset( $allowed, $meta_key );
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Destino de exibição.
	 *
	 * @param mixed $value Valor recebido.
	 * @return string
	 */
	public static function sanitize_target( $value ) {
		$value = sanitize_key( (string) $value );
		if ( ! in_array( $value, array( 'tv', 'totem', 'both' ), true ) ) {
			return 'both';
		}
		return $value;
	}

	/**
	 * Data local no formato MySQL, ou string vazia.
	 *
	 * @param mixed $value Valor do campo datetime-local.
	 * @return string
	 */
	public static function sanitize_datetime( $value ) {
		$value = trim( sanitize_text_field( (string) $value ) );
		if ( '' === $value ) {
			return '';
		}
		$value = str_replace( 'T', ' ', $value );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value ) ) {
			$value .= ':00';
		}
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $value );
		if ( ! $date ) {
			return '';
		}
		$errors = \DateTimeImmutable::getLastErrors();
		if ( is_array( $errors ) && ( $errors['warning_count'] > 0 || $errors['error_count'] > 0 ) ) {
			return '';
		}
		return $date->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Caixa de campos.
	 */
	public static function add_box() {
		add_meta_box(
			'painel-eventos-item',
			__( 'Exibição no evento', 'painel-eventos' ),
			array( __CLASS__, 'render_box' ),
			Post_Type::SLUG,
			'normal',
			'high'
		);
	}

	/**
	 * Explica o editor: o texto longo é só do totem.
	 *
	 * @param \WP_Post $post Post em edição.
	 */
	public static function editor_hint( $post ) {
		if ( ! $post instanceof \WP_Post || Post_Type::SLUG !== $post->post_type ) {
			return;
		}
		echo '<p class="description" style="margin:8px 2px 0">' . esc_html__( 'O texto do editor aparece quando alguém abre o item no totem. A TV mostra o título, o subtítulo e a imagem horizontal.', 'painel-eventos' ) . '</p>';
	}

	/**
	 * HTML da caixa.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function render_box( $post ) {
		wp_nonce_field( 'pe_save_meta', 'pe_meta_nonce' );

		$subtitle = (string) get_post_meta( $post->ID, self::SUBTITLE, true );
		$target   = (string) get_post_meta( $post->ID, self::TARGET, true );
		if ( ! in_array( $target, array( 'tv', 'totem', 'both' ), true ) ) {
			$target = 'both';
		}
		$start = self::input_datetime( (string) get_post_meta( $post->ID, self::START, true ) );
		$end   = self::input_datetime( (string) get_post_meta( $post->ID, self::END, true ) );
		?>
		<div class="pe-fields">
			<p class="pe-field">
				<label for="pe-subtitle"><strong><?php esc_html_e( 'Subtítulo', 'painel-eventos' ); ?></strong></label><br>
				<input type="text" class="widefat" id="pe-subtitle" name="pe_subtitle" maxlength="180" value="<?php echo esc_attr( $subtitle ); ?>">
			</p>
			<p class="pe-field">
				<label for="pe-target"><strong><?php esc_html_e( 'Onde exibir', 'painel-eventos' ); ?></strong></label><br>
				<select id="pe-target" name="pe_target">
					<option value="both" <?php selected( $target, 'both' ); ?>><?php esc_html_e( 'TV e totem', 'painel-eventos' ); ?></option>
					<option value="tv" <?php selected( $target, 'tv' ); ?>><?php esc_html_e( 'Apenas na TV', 'painel-eventos' ); ?></option>
					<option value="totem" <?php selected( $target, 'totem' ); ?>><?php esc_html_e( 'Apenas no totem', 'painel-eventos' ); ?></option>
				</select>
			</p>
			<div class="pe-field">
				<strong><?php esc_html_e( 'Imagem da TV (horizontal)', 'painel-eventos' ); ?></strong>
				<?php self::media_control( 'pe_image_tv', (int) get_post_meta( $post->ID, self::IMAGE_TV, true ), __( 'Selecionar imagem', 'painel-eventos' ) ); ?>
			</div>
			<div class="pe-field">
				<strong><?php esc_html_e( 'Imagem do totem (vertical)', 'painel-eventos' ); ?></strong>
				<?php self::media_control( 'pe_image_totem', (int) get_post_meta( $post->ID, self::IMAGE_TOTEM, true ), __( 'Selecionar imagem', 'painel-eventos' ) ); ?>
				<p class="description"><?php esc_html_e( 'Se só uma das imagens for enviada, ela é usada nas duas telas.', 'painel-eventos' ); ?></p>
			</div>
			<p class="pe-field">
				<label for="pe-order"><strong><?php esc_html_e( 'Ordem', 'painel-eventos' ); ?></strong></label><br>
				<input type="number" id="pe-order" name="pe_order" value="<?php echo esc_attr( (string) (int) $post->menu_order ); ?>" step="1">
				<span class="description"><?php esc_html_e( 'Números menores aparecem primeiro.', 'painel-eventos' ); ?></span>
			</p>
			<p class="pe-field">
				<label for="pe-start"><strong><?php esc_html_e( 'Início da vigência', 'painel-eventos' ); ?></strong></label><br>
				<input type="datetime-local" id="pe-start" name="pe_start" value="<?php echo esc_attr( $start ); ?>">
			</p>
			<p class="pe-field">
				<label for="pe-end"><strong><?php esc_html_e( 'Fim da vigência', 'painel-eventos' ); ?></strong></label><br>
				<input type="datetime-local" id="pe-end" name="pe_end" value="<?php echo esc_attr( $end ); ?>">
				<span class="description"><?php esc_html_e( 'Deixe as datas em branco para exibir sem limite. O fuso é o do WordPress.', 'painel-eventos' ); ?></span>
			</p>
		</div>
		<?php
	}

	/**
	 * Controle de mídia reutilizado na caixa e nas configurações.
	 *
	 * @param string $name           Nome do input.
	 * @param int    $attachment_id  ID do anexo.
	 * @param string $button_label   Texto do botão.
	 */
	public static function media_control( $name, $attachment_id, $button_label ) {
		$attachment_id = (int) $attachment_id;
		$url           = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'medium' ) : '';
		?>
		<div class="pe-media">
			<input type="hidden" class="pe-media-id" name="<?php echo esc_attr( $name ); ?>" value="<?php echo $attachment_id ? esc_attr( (string) $attachment_id ) : ''; ?>">
			<div class="pe-media-preview">
				<?php if ( $url ) : ?>
					<img src="<?php echo esc_url( $url ); ?>" alt="">
				<?php endif; ?>
			</div>
			<button type="button" class="button pe-media-select"><?php echo esc_html( $button_label ); ?></button>
			<button type="button" class="button-link pe-media-remove" <?php echo $url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remover', 'painel-eventos' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Converte Y-m-d H:i:s para o valor de datetime-local.
	 *
	 * @param string $stored Data armazenada.
	 * @return string
	 */
	public static function input_datetime( $stored ) {
		$stored = self::sanitize_datetime( $stored );
		if ( '' === $stored ) {
			return '';
		}
		return str_replace( ' ', 'T', substr( $stored, 0, 16 ) );
	}

	/**
	 * Rótulo curto da vigência, para a listagem.
	 *
	 * @param int $post_id ID.
	 * @return string
	 */
	public static function schedule_label( $post_id ) {
		$start = self::clock_label( (string) get_post_meta( $post_id, self::START, true ) );
		$end   = self::clock_label( (string) get_post_meta( $post_id, self::END, true ) );
		if ( '' === $start && '' === $end ) {
			return __( 'Sempre', 'painel-eventos' );
		}
		if ( '' === $start ) {
			$start = '…';
		}
		if ( '' === $end ) {
			$end = '…';
		}
		return $start . ' — ' . $end;
	}

	/**
	 * Formata uma data de parede, sem converter fuso.
	 *
	 * @param string $stored Data armazenada.
	 * @return string
	 */
	private static function clock_label( $stored ) {
		$stored = self::sanitize_datetime( $stored );
		if ( '' === $stored ) {
			return '';
		}
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $stored );
		if ( ! $date ) {
			return '';
		}
		return $date->format( 'd/m/Y H:i' );
	}

	/**
	 * Itens criados fora do formulário entram nas duas telas.
	 *
	 * @param int      $post_id ID.
	 * @param \WP_Post $post    Post.
	 * @param bool     $update  Se é atualização.
	 */
	public static function default_target( $post_id, $post, $update ) {
		if ( $update || ! $post instanceof \WP_Post || Post_Type::SLUG !== $post->post_type ) {
			return;
		}
		if ( '' === (string) get_post_meta( $post_id, self::TARGET, true ) ) {
			update_post_meta( $post_id, self::TARGET, 'both' );
		}
	}

	/**
	 * Grava o formulário clássico. Um save sem o nonce (REST, edição rápida) não apaga nada.
	 *
	 * @param int      $post_id ID.
	 * @param \WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['pe_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pe_meta_nonce'] ) ), 'pe_save_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! $post instanceof \WP_Post || Post_Type::SLUG !== $post->post_type ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$subtitle = isset( $_POST['pe_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['pe_subtitle'] ) ) : '';
		update_post_meta( $post_id, self::SUBTITLE, $subtitle );
		update_post_meta( $post_id, self::TARGET, self::sanitize_target( isset( $_POST['pe_target'] ) ? wp_unslash( $_POST['pe_target'] ) : 'both' ) );

		foreach ( array( 'pe_image_tv' => self::IMAGE_TV, 'pe_image_totem' => self::IMAGE_TOTEM ) as $field => $key ) {
			$id = isset( $_POST[ $field ] ) ? absint( $_POST[ $field ] ) : 0;
			if ( $id && self::is_image_attachment( $id ) ) {
				update_post_meta( $post_id, $key, $id );
			} else {
				delete_post_meta( $post_id, $key );
			}
		}

		foreach ( array( 'pe_start' => self::START, 'pe_end' => self::END ) as $field => $key ) {
			$raw = isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
			$stored = self::sanitize_datetime( $raw );
			if ( '' === $stored ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $stored );
			}
		}

		if ( isset( $_POST['pe_order'] ) ) {
			$order = max( -100000, min( 100000, (int) $_POST['pe_order'] ) );
			if ( (int) $post->menu_order !== $order ) {
				global $wpdb;
				$wpdb->update(
					$wpdb->posts,
					array( 'menu_order' => $order ),
					array( 'ID' => $post_id ),
					array( '%d' ),
					array( '%d' )
				);
				clean_post_cache( $post_id );
			}
		}
	}

	/**
	 * Aceita jpeg, png, webp, gif e svg.
	 *
	 * @param int $attachment_id ID do anexo.
	 * @return bool
	 */
	public static function is_image_attachment( $attachment_id ) {
		$mime = get_post_mime_type( (int) $attachment_id );
		return is_string( $mime ) && strpos( $mime, 'image/' ) === 0;
	}
}
