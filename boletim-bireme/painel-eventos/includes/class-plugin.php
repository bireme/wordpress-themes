<?php
/**
 * Inicialização do plugin.
 *
 * @package PainelEventos
 */

namespace PainelEventos;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Liga os módulos e a ativação.
 */
class Plugin {

	/**
	 * Arranque, depois dos outros plugins (o Polylang inclusive).
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ), 0 );
		add_action( 'init', array( Post_Type::class, 'register' ) );
		add_action( 'init', array( Meta::class, 'register' ) );
		add_action( 'init', array( Frontend::class, 'register' ) );
		add_filter( 'pll_get_post_types', array( Post_Type::class, 'polylang_types' ), 10, 2 );

		add_filter( 'manage_' . Post_Type::SLUG . '_posts_columns', array( Post_Type::class, 'columns' ) );
		add_action( 'manage_' . Post_Type::SLUG . '_posts_custom_column', array( Post_Type::class, 'column_content' ), 10, 2 );
		add_filter( 'get_sample_permalink_html', array( Post_Type::class, 'hide_permalink' ), 10, 5 );
		add_filter( 'enter_title_here', array( Post_Type::class, 'title_placeholder' ), 10, 2 );

		Meta::hooks();
		Settings::hooks();
		Frontend::hooks();

		add_action( 'admin_init', array( __CLASS__, 'maybe_prepare_install' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'list_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PE_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Traduções, se houver um arquivo .mo.
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'painel-eventos', false, dirname( plugin_basename( PE_FILE ) ) . '/languages' );
	}

	/**
	 * Ativação: tipo, rotas e capacidade de quem configura o evento.
	 */
	public static function activate() {
		Post_Type::register();
		Frontend::register();
		self::add_caps();
		flush_rewrite_rules();
		update_option( 'painel_eventos_rewrite_version', self::rewrite_signature(), false );
		update_option( 'painel_eventos_caps', PE_VERSION, false );
	}

	/**
	 * Desativação não apaga conteúdos.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
		delete_option( 'painel_eventos_rewrite_version' );
	}

	/**
	 * Garante links e capacidades uma vez por versão.
	 */
	public static function maybe_prepare_install() {
		if ( get_option( 'painel_eventos_caps' ) !== PE_VERSION ) {
			self::add_caps();
			update_option( 'painel_eventos_caps', PE_VERSION, false );
		}

		if ( ! current_user_can( 'manage_options' ) || ! get_option( 'permalink_structure' ) ) {
			return;
		}
		$signature = self::rewrite_signature();
		if ( get_option( 'painel_eventos_rewrite_version' ) === $signature && Frontend::rewrites_ready() ) {
			return;
		}
		flush_rewrite_rules( false );
		update_option( 'painel_eventos_rewrite_version', $signature, false );
	}

	/**
	 * Versão mais a lista de idiomas, para regravar as rotas quando um idioma entra.
	 *
	 * @return string
	 */
	public static function rewrite_signature() {
		$langs = '';
		if ( function_exists( 'pll_languages_list' ) ) {
			$list = pll_languages_list(
				array(
					'fields'     => 'slug',
					'hide_empty' => 0,
				)
			);
			if ( is_array( $list ) ) {
				$langs = implode( ',', $list );
			}
		}
		return PE_VERSION . '|' . $langs;
	}

	public static function add_caps() {
		foreach ( array( 'administrator', 'editor' ) as $name ) {
			$role = get_role( $name );
			if ( $role && ! $role->has_cap( 'manage_painel_eventos' ) ) {
				$role->add_cap( 'manage_painel_eventos' );
			}
		}
	}

	/**
	 * CSS e seletor de mídia nas telas do plugin.
	 *
	 * @param string $hook Sufixo da tela.
	 */
	public static function admin_assets( $hook ) {
		unset( $hook );
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_plugin_screen = $screen && ( Post_Type::SLUG === $screen->post_type || 'painel_item_page_painel-eventos-settings' === $screen->id );
		if ( ! $is_plugin_screen ) {
			return;
		}

		wp_enqueue_style(
			'painel-eventos-admin',
			PE_URL . 'assets/css/admin.css',
			array(),
			PE_VERSION
		);

		$is_editor   = ( 'post' === $screen->base );
		$is_settings = ( 'painel_item_page_painel-eventos-settings' === $screen->id );
		if ( ! $is_editor && ! $is_settings ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script(
			'painel-eventos-admin',
			PE_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			PE_VERSION,
			true
		);
	}

	/**
	 * Atalho das telas na listagem de conteúdos.
	 */
	public static function list_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-' . Post_Type::SLUG !== $screen->id ) {
			return;
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$lang  = Languages::default_slug();
		$tv    = Frontend::screen_url( 'tv', $lang );
		$totem = Frontend::screen_url( 'totem', $lang );
		$settings = admin_url( 'edit.php?post_type=' . Post_Type::SLUG . '&page=painel-eventos-settings' );
		echo '<div class="notice notice-info"><p>';
		echo esc_html__( 'Telas do evento:', 'painel-eventos' ) . ' ';
		echo '<a href="' . esc_url( $tv ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'TV', 'painel-eventos' ) . '</a>';
		echo ' · ';
		echo '<a href="' . esc_url( $totem ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Totem', 'painel-eventos' ) . '</a>';
		if ( current_user_can( 'manage_painel_eventos' ) ) {
			echo ' · ';
			echo '<a href="' . esc_url( $settings ) . '">' . esc_html__( 'Configurações', 'painel-eventos' ) . '</a>';
		}
		echo '</p></div>';
	}

	/**
	 * Atalho na lista de plugins.
	 *
	 * @param array<int, string> $links Links atuais.
	 * @return array<int, string>
	 */
	public static function action_links( $links ) {
		if ( current_user_can( 'manage_painel_eventos' ) ) {
			$url = admin_url( 'edit.php?post_type=' . Post_Type::SLUG . '&page=painel-eventos-settings' );
			array_unshift(
				$links,
				'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Configurações', 'painel-eventos' ) . '</a>'
			);
		}
		return $links;
	}
}
