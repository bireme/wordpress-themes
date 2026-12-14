<?php
/**
 * Opções da instalação: cores, cabeçalho e tempos.
 *
 * @package PainelEventos
 */

namespace PainelEventos;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lê e normaliza a opção única do plugin.
 */
class Options {

	const KEY = 'painel_eventos_settings';

	/**
	 * Valores usados quando a instalação ainda não salvou nada.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		$timezone = function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'America/Sao_Paulo';
		if ( ! in_array( $timezone, timezone_identifiers_list(), true ) ) {
			$timezone = 'America/Sao_Paulo';
		}

		return array(
			'color_bg'          => '#075bba',
			'color_accent'      => '#19bfff',
			'color_text'        => '#ffffff',
			'color_highlight'   => '#ffff00',
			'header_ids'        => array(),
			'upcoming'          => array(),
			'carousel_interval' => 10,
			'idle_timeout'      => 90,
			'reload_interval'   => 3600,
			'rotate_languages'  => 0,
			'rotate_interval'   => 600,
			'timezone'          => $timezone,
			'show_clock'        => 1,
		);
	}

	/**
	 * Opções salvas, completadas com o padrão.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$stored = get_option( self::KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$options = self::defaults();
		foreach ( $options as $key => $default ) {
			if ( array_key_exists( $key, $stored ) ) {
				$options[ $key ] = $stored[ $key ];
			}
		}

		if ( ! is_array( $options['header_ids'] ) ) {
			$options['header_ids'] = array();
		}
		if ( ! is_array( $options['upcoming'] ) ) {
			$options['upcoming'] = array();
		}

		return $options;
	}

	/**
	 * Garante uma cor #rrggbb.
	 *
	 * @param mixed  $value    Cor recebida.
	 * @param string $fallback Cor de reserva.
	 * @return string
	 */
	public static function hex( $value, $fallback ) {
		$hex = sanitize_hex_color( is_string( $value ) ? $value : '' );
		if ( ! $hex ) {
			$hex = $fallback;
		}
		$hex = ltrim( $hex, '#' );
		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return '#' . strtolower( $hex );
	}

	/**
	 * Canais R,G,B para usar com rgba() no CSS.
	 *
	 * @param string $hex Cor #rrggbb.
	 * @return string
	 */
	public static function rgb_channels( $hex ) {
		$hex = ltrim( self::hex( $hex, '#000000' ), '#' );
		return hexdec( substr( $hex, 0, 2 ) ) . ',' . hexdec( substr( $hex, 2, 2 ) ) . ',' . hexdec( substr( $hex, 4, 2 ) );
	}

	/**
	 * Texto claro ou escuro sobre uma cor de fundo.
	 *
	 * @param string $hex Cor de fundo.
	 * @return string
	 */
	public static function on_color( $hex ) {
		$hex = ltrim( self::hex( $hex, '#000000' ), '#' );
		$r   = hexdec( substr( $hex, 0, 2 ) );
		$g   = hexdec( substr( $hex, 2, 2 ) );
		$b   = hexdec( substr( $hex, 4, 2 ) );
		$yiq = ( ( $r * 299 ) + ( $g * 587 ) + ( $b * 114 ) ) / 1000;
		return $yiq >= 160 ? '#041018' : '#ffffff';
	}
}
