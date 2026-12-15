<?php
/**
 * Idiomas da tela e textos fixos do player.
 *
 * @package PainelEventos
 */

namespace PainelEventos;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve o idioma corrente e os rótulos da exibição.
 */
class Languages {

	/**
	 * Slug do idioma em exibição (pt, en, es ou o slug do Polylang).
	 *
	 * @return string
	 */
	public static function current() {
		if ( ! is_admin() ) {
			$from_url = Frontend::language_slug();
			if ( '' !== $from_url ) {
				return $from_url;
			}
		}
		if ( function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language( 'slug' );
			if ( is_string( $lang ) && '' !== $lang ) {
				return $lang;
			}
			$default = self::default_slug();
			if ( $default ) {
				return $default;
			}
		}

		$locale = function_exists( 'get_locale' ) ? get_locale() : 'pt_BR';
		if ( strpos( $locale, 'en' ) === 0 ) {
			return 'en';
		}
		if ( strpos( $locale, 'es' ) === 0 ) {
			return 'es';
		}
		return 'pt';
	}

	/**
	 * Idioma padrão do site, quando o Polylang está ativo.
	 *
	 * @return string|null
	 */
	public static function default_slug() {
		if ( function_exists( 'pll_default_language' ) ) {
			$lang = pll_default_language( 'slug' );
			if ( is_string( $lang ) && $lang !== '' ) {
				return $lang;
			}
		}
		return null;
	}

	/**
	 * Idiomas configurados no Polylang.
	 *
	 * @return array<int, array{slug: string, name: string}>
	 */
	public static function configured() {
		if ( ! function_exists( 'PLL' ) ) {
			return array();
		}

		$model = PLL()->model;
		if ( ! is_object( $model ) || ! method_exists( $model, 'get_languages_list' ) ) {
			return array();
		}

		$languages = array();
		foreach ( $model->get_languages_list() as $language ) {
			if ( empty( $language->slug ) ) {
				continue;
			}
			$languages[] = array(
				'slug' => (string) $language->slug,
				'name' => isset( $language->name ) ? (string) $language->name : (string) $language->slug,
			);
		}
		return $languages;
	}

	/**
	 * Linhas do formulário de cabeçalho: um idioma, ou cada idioma mais um fallback.
	 *
	 * @return array<int, array{slug: string, name: string}>
	 */
	public static function form_choices() {
		$languages = self::configured();
		if ( ! $languages ) {
			return array(
				array(
					'slug' => 'default',
					'name' => __( 'Padrão', 'painel-eventos' ),
				),
			);
		}

		$languages[] = array(
			'slug' => 'default',
			'name' => __( 'Fallback (quando o idioma não tiver o seu)', 'painel-eventos' ),
		);
		return $languages;
	}

	/**
	 * Texto de interface da tela, no idioma do conteúdo.
	 *
	 * @param string $key upcoming|home|touch|empty.
	 * @return string
	 */
	public static function phrase( $key ) {
		$catalog = array(
			'upcoming' => array(
				'pt' => 'Próximas notícias',
				'en' => 'Upcoming news',
				'es' => 'Próximas noticias',
			),
			'home'     => array(
				'pt' => 'Início',
				'en' => 'Home',
				'es' => 'Inicio',
			),
			'touch'    => array(
				'pt' => 'Toque para ler',
				'en' => 'Tap to read',
				'es' => 'Toque para leer',
			),
			'empty'    => array(
				'pt' => 'Nenhum conteúdo programado para esta tela.',
				'en' => 'No content scheduled for this screen.',
				'es' => 'No hay contenido programado para esta pantalla.',
			),
		);

		if ( ! isset( $catalog[ $key ] ) ) {
			return '';
		}

		$lang  = self::current();
		$short = substr( $lang, 0, 2 );
		if ( isset( $catalog[ $key ][ $lang ] ) ) {
			return $catalog[ $key ][ $lang ];
		}
		if ( isset( $catalog[ $key ][ $short ] ) ) {
			return $catalog[ $key ][ $short ];
		}
		return $catalog[ $key ]['pt'];
	}
}
