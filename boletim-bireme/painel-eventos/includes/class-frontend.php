<?php
/**
 * Consulta dos itens e telas de TV e totem.
 *
 * @package PainelEventos
 */

namespace PainelEventos;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rotas /display/tv/ e /display/totem/, isoladas do tema.
 */
class Frontend {

	/**
	 * Ganchos de front.
	 */
	public static function hooks() {
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_filter( 'redirect_canonical', array( __CLASS__, 'keep_screen_url' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 0 );
	}

	/**
	 * Regras e query var. Também é chamada na ativação.
	 */
	public static function register() {
		add_rewrite_rule( '^display/tv/?$', 'index.php?pe_screen=tv', 'top' );
		add_rewrite_rule( '^display/totem/?$', 'index.php?pe_screen=totem', 'top' );

		if ( ! function_exists( 'pll_languages_list' ) ) {
			return;
		}
		$langs = pll_languages_list(
			array(
				'fields'     => 'slug',
				'hide_empty' => 0,
			)
		);
		if ( ! is_array( $langs ) ) {
			return;
		}
		$safe = array();
		foreach ( $langs as $lang ) {
			$lang = sanitize_key( (string) $lang );
			if ( '' !== $lang ) {
				$safe[] = $lang;
			}
		}
		if ( ! $safe ) {
			return;
		}
		$group = implode( '|', $safe );
		add_rewrite_rule( '^(' . $group . ')/display/tv/?$', 'index.php?lang=$matches[1]&pe_screen=tv', 'top' );
		add_rewrite_rule( '^(' . $group . ')/display/totem/?$', 'index.php?lang=$matches[1]&pe_screen=totem', 'top' );
	}

	/**
	 * @param array<int, string> $vars Variáveis públicas.
	 * @return array<int, string>
	 */
	public static function query_vars( $vars ) {
		$vars[] = 'pe_screen';
		return $vars;
	}

	/**
	 * O WordPress não deve redirecionar a tela para a home.
	 *
	 * @param string|false $redirect URL sugerida.
	 * @param string       $requested URL pedida.
	 * @return string|false
	 */
	public static function keep_screen_url( $redirect, $requested ) {
		unset( $requested );
		if ( self::current_screen() ) {
			return false;
		}
		return $redirect;
	}

	/**
	 * Há regra gravada para a TV.
	 *
	 * @return bool
	 */
	public static function rewrites_ready() {
		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) ) {
			return false;
		}
		foreach ( $rules as $target ) {
			if ( is_string( $target ) && false !== strpos( $target, 'pe_screen=tv' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Tela pedida nesta requisição.
	 *
	 * @return string
	 */
	public static function current_screen() {
		$path = self::request_path();
		if ( preg_match( '#^display/(tv|totem)/?$#', $path, $matches ) ) {
			return $matches[1];
		}
		if ( preg_match( '#^([^/]+)/display/(tv|totem)/?$#', $path, $matches ) && self::known_language( $matches[1] ) ) {
			return $matches[2];
		}

		if ( get_option( 'permalink_structure' ) || ! isset( $_GET['pe_screen'] ) || ! is_array( $_GET ) ) {
			return '';
		}
		$raw = wp_unslash( $_GET['pe_screen'] );
		if ( ! is_string( $raw ) ) {
			return '';
		}
		$screen = sanitize_key( $raw );
		$extra  = array_diff( array_keys( wp_unslash( $_GET ) ), array( 'pe_screen', 'lang' ) );
		if ( $extra || ! in_array( $screen, array( 'tv', 'totem' ), true ) ) {
			return '';
		}
		return $screen;
	}

	/**
	 * Idioma explícito na URL (/pt/display/tv/). Vazio quando a URL não traz o prefixo.
	 *
	 * @return string
	 */
	public static function language_slug() {
		$path = self::request_path();
		if ( preg_match( '#^([^/]+)/display/(?:tv|totem)/?$#', $path, $matches ) && self::known_language( $matches[1] ) ) {
			return $matches[1];
		}
		return '';
	}

	/**
	 * Caminho do pedido, sem o diretório do WordPress.
	 *
	 * @return string
	 */
	private static function request_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( is_string( $uri ) ? $uri : '', PHP_URL_PATH );
		$path = trim( $path, '/' );
		$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( '' !== $home && ( $path === $home || strpos( $path, $home . '/' ) === 0 ) ) {
			$path = trim( substr( $path, strlen( $home ) ), '/' );
		}
		return $path;
	}

	/**
	 * O primeiro segmento da URL é um idioma do Polylang, ou um código curto.
	 *
	 * @param string $slug Trecho da URL.
	 * @return bool
	 */
	private static function known_language( $slug ) {
		$slug = sanitize_key( $slug );
		if ( '' === $slug ) {
			return false;
		}
		if ( function_exists( 'pll_languages_list' ) ) {
			$langs = pll_languages_list(
				array(
					'fields'     => 'slug',
					'hide_empty' => 0,
				)
			);
			return is_array( $langs ) && in_array( $slug, $langs, true );
		}
		return (bool) preg_match( '/^[a-z]{2}(?:-[a-z0-9]+)?$/', $slug );
	}

	/**
	 * Entrega o documento e encerra a requisição.
	 */
	public static function maybe_render() {
		$screen = self::current_screen();
		if ( '' === $screen ) {
			return;
		}

		global $wp_query;
		if ( $wp_query instanceof \WP_Query ) {
			$wp_query->is_404 = false;
		}

		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
		header( 'X-Robots-Tag: noindex, nofollow' );

		$options = Options::get();
		$view    = array(
			'items'       => self::items( $screen ),
			'header_url'  => self::header_url( $options ),
			'upcoming'    => self::upcoming_label( $options ),
			'empty'       => Languages::phrase( 'empty' ),
			'show_clock'  => ! empty( $options['show_clock'] ),
			'home_label'  => Languages::phrase( 'home' ),
			'touch_label' => Languages::phrase( 'touch' ),
		);

		self::view( 'shell-open', self::shell_vars( $screen, $options ) );
		self::view( 'tv' === $screen ? 'tv' : 'totem', $view );
		self::view( 'shell-close', array() );
		exit;
	}

	/**
	 * URL pública de uma tela, no idioma pedido.
	 *
	 * @param string      $screen tv|totem.
	 * @param string|null $lang   Slug do Polylang, ou null para o endereço cru.
	 * @return string
	 */
	public static function screen_url( $screen, $lang = null ) {
		$screen = ( 'totem' === $screen ) ? 'totem' : 'tv';

		if ( get_option( 'permalink_structure' ) ) {
			$path = 'display/' . $screen . '/';
			if ( $lang && function_exists( 'pll_home_url' ) ) {
				$url = trailingslashit( pll_home_url( $lang ) ) . $path;
			} else {
				$url = home_url( '/' . $path );
			}
		} else {
			$base = ( $lang && function_exists( 'pll_home_url' ) ) ? pll_home_url( $lang ) : home_url( '/' );
			$url  = add_query_arg( 'pe_screen', $screen, $base );
		}

		return (string) apply_filters( 'painel_eventos_screen_url', $url, $screen, $lang );
	}

	/**
	 * Próximo idioma da TV, na ordem do Polylang.
	 *
	 * @return string
	 */
	public static function next_tv_url() {
		if ( ! function_exists( 'pll_languages_list' ) || ! function_exists( 'pll_current_language' ) ) {
			return '';
		}
		$langs = pll_languages_list(
			array(
				'fields'     => 'slug',
				'hide_empty' => 0,
			)
		);
		if ( ! is_array( $langs ) || count( $langs ) < 2 ) {
			return '';
		}
		$current = Languages::current();
		$index   = array_search( $current, $langs, true );
		$index   = ( false === $index ) ? 0 : (int) $index;
		$next    = $langs[ ( $index + 1 ) % count( $langs ) ];
		return self::screen_url( 'tv', $next );
	}

	/**
	 * Itens publicados, no idioma corrente, dentro da vigência e do destino.
	 *
	 * @param string $screen tv|totem.
	 * @return array<int, array<string, mixed>>
	 */
	public static function items( $screen ) {
		$limit = (int) apply_filters( 'painel_eventos_query_limit', 200, $screen );
		if ( $limit < 1 ) {
			$limit = 200;
		}

		$args = array(
			'post_type'           => Post_Type::SLUG,
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'orderby'             => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'has_password'        => false,
			'meta_query'          => array(
				array(
					'relation' => 'OR',
					array(
						'key'   => Meta::TARGET,
						'value' => $screen,
					),
					array(
						'key'   => Meta::TARGET,
						'value' => 'both',
					),
				),
			),
		);

		if ( function_exists( 'pll_current_language' ) ) {
			$lang = Languages::current();
			if ( is_string( $lang ) && '' !== $lang ) {
				$args['lang'] = $lang;
			}
		}

		$args  = apply_filters( 'painel_eventos_query_args', $args, $screen );
		$query = new \WP_Query( $args );
		$now   = current_datetime();
		$items = array();

		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$start = self::wall_time( (string) get_post_meta( $post->ID, Meta::START, true ) );
			$end   = self::wall_time( (string) get_post_meta( $post->ID, Meta::END, true ) );
			if ( $start instanceof \DateTimeImmutable && $now < $start ) {
				continue;
			}
			if ( $end instanceof \DateTimeImmutable && $now > $end ) {
				continue;
			}
			$items[] = self::prepare_item( $post, $screen );
		}

		return apply_filters( 'painel_eventos_items', $items, $screen );
	}

	/**
	 * Barra de cabeçalho da tela.
	 *
	 * @param string $header_url URL da imagem, ou vazio para o nome do site.
	 */
	public static function header_markup( $header_url ) {
		?>
		<header class="pe-header">
			<?php if ( $header_url ) : ?>
				<img src="<?php echo esc_url( $header_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php else : ?>
				<p class="pe-brand"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
			<?php endif; ?>
		</header>
		<?php
	}

	/**
	 * Relógio preenchido pelo script da tela.
	 */
	public static function clock_markup() {
		echo '<div class="pe-clock" data-clock>--:--:--</div>';
	}

	/**
	 * @param array<string, mixed> $options Opções.
	 * @return string
	 */
	private static function header_url( array $options ) {
		$ids  = isset( $options['header_ids'] ) && is_array( $options['header_ids'] ) ? $options['header_ids'] : array();
		$lang = Languages::current();
		$id   = 0;
		if ( ! empty( $ids[ $lang ] ) ) {
			$id = (int) $ids[ $lang ];
		} elseif ( ! empty( $ids['default'] ) ) {
			$id = (int) $ids['default'];
		}
		if ( ! $id ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $id, 'full' );
		return $url ? $url : '';
	}

	/**
	 * @param array<string, mixed> $options Opções.
	 * @return string
	 */
	private static function upcoming_label( array $options ) {
		$labels = isset( $options['upcoming'] ) && is_array( $options['upcoming'] ) ? $options['upcoming'] : array();
		$lang   = Languages::current();
		if ( ! empty( $labels[ $lang ] ) ) {
			return (string) $labels[ $lang ];
		}
		if ( ! empty( $labels['default'] ) ) {
			return (string) $labels['default'];
		}
		return Languages::phrase( 'upcoming' );
	}

	/**
	 * @param string               $screen  Tela.
	 * @param array<string, mixed> $options Opções.
	 * @return array<string, mixed>
	 */
	private static function shell_vars( $screen, array $options ) {
		$bg        = Options::hex( $options['color_bg'], '#075bba' );
		$accent    = Options::hex( $options['color_accent'], '#19bfff' );
		$text      = Options::hex( $options['color_text'], '#ffffff' );
		$highlight = Options::hex( $options['color_highlight'], '#ffff00' );
		$style     = sprintf(
			'--pe-bg:%1$s;--pe-accent:%2$s;--pe-text:%3$s;--pe-highlight:%4$s;--pe-on-accent:%5$s;--pe-bg-rgb:%6$s;--pe-text-rgb:%7$s;',
			$bg,
			$accent,
			$text,
			$highlight,
			Options::on_color( $accent ),
			Options::rgb_channels( $bg ),
			Options::rgb_channels( $text )
		);

		$next   = '';
		$rotate = 0;
		if ( 'tv' === $screen && ! empty( $options['rotate_languages'] ) ) {
			$next = self::next_tv_url();
			if ( '' !== $next ) {
				$rotate = (int) $options['rotate_interval'] * 1000;
			}
		}

		$icon = get_site_icon_url( 64 );

		return array(
			'screen'   => $screen,
			'title'    => get_bloginfo( 'name' ) . ' — ' . ( 'tv' === $screen ? 'TV' : 'Totem' ),
			'bg'       => $bg,
			'style'    => $style,
			'interval' => (int) $options['carousel_interval'] * 1000,
			'idle'     => ( 'totem' === $screen ) ? (int) $options['idle_timeout'] * 1000 : 0,
			'rotate'   => $rotate,
			'reload'   => (int) $options['reload_interval'] * 1000,
			'next'     => $next,
			'tz'       => (string) $options['timezone'],
			'locale'   => str_replace( '_', '-', get_locale() ),
			'icon'     => $icon ? $icon : '',
		);
	}

	/**
	 * @param \WP_Post $post   Item.
	 * @param string   $screen Tela.
	 * @return array<string, mixed>
	 */
	private static function prepare_item( \WP_Post $post, $screen ) {
		$image = self::image_url( $post->ID, $screen );
		return array(
			'id'       => (int) $post->ID,
			'title'    => get_the_title( $post ),
			'subtitle' => (string) get_post_meta( $post->ID, Meta::SUBTITLE, true ),
			'image'    => $image ? esc_url_raw( $image ) : '',
			'content'  => ( 'totem' === $screen ) ? self::content_html( $post ) : '',
		);
	}

	/**
	 * Imagem do formato, com a outra como reserva.
	 *
	 * @param int    $post_id ID.
	 * @param string $screen  Tela.
	 * @return string
	 */
	private static function image_url( $post_id, $screen ) {
		$primary  = ( 'totem' === $screen ) ? Meta::IMAGE_TOTEM : Meta::IMAGE_TV;
		$fallback = ( 'totem' === $screen ) ? Meta::IMAGE_TV : Meta::IMAGE_TOTEM;
		$id       = (int) get_post_meta( $post_id, $primary, true );
		if ( ! $id ) {
			$id = (int) get_post_meta( $post_id, $fallback, true );
		}
		if ( ! $id ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $id, 'full' );
		return $url ? $url : '';
	}

	/**
	 * HTML do corpo, sem shortcodes de outros plugins.
	 *
	 * @param \WP_Post $post Item.
	 * @return string
	 */
	private static function content_html( \WP_Post $post ) {
		$raw = strip_shortcodes( $post->post_content );
		if ( function_exists( 'has_blocks' ) && has_blocks( $raw ) ) {
			$html = do_blocks( $raw );
		} else {
			$html = wpautop( $raw );
		}
		return wp_kses_post( $html );
	}

	/**
	 * Data de parede no fuso do site.
	 *
	 * @param string $value Data armazenada.
	 * @return \DateTimeImmutable|null
	 */
	private static function wall_time( $value ) {
		$value = Meta::sanitize_datetime( $value );
		if ( '' === $value ) {
			return null;
		}
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $value, wp_timezone() );
		if ( ! $date ) {
			return null;
		}
		$errors = \DateTimeImmutable::getLastErrors();
		if ( is_array( $errors ) && ( $errors['warning_count'] > 0 || $errors['error_count'] > 0 ) ) {
			return null;
		}
		return $date;
	}

	/**
	 * Inclui um template com variáveis locais.
	 *
	 * @param string               $name Arquivo em templates/, sem .php.
	 * @param array<string, mixed> $data Variáveis.
	 */
	private static function view( $name, array $data ) {
		$path = PE_DIR . 'templates/' . $name . '.php';
		if ( ! is_readable( $path ) ) {
			return;
		}
		extract( $data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		include $path;
	}
}
