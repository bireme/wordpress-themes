<?php
/**
 * Abre o documento da tela, sem o CSS do tema.
 *
 * @package PainelEventos
 *
 * @var string $screen
 * @var string $title
 * @var string $bg
 * @var string $style
 * @var int    $interval
 * @var int    $idle
 * @var int    $rotate
 * @var int    $reload
 * @var string $next
 * @var string $tz
 * @var string $locale
 * @var string $icon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
	<meta name="robots" content="noindex, nofollow">
	<meta name="theme-color" content="<?php echo esc_attr( $bg ); ?>">
	<title><?php echo esc_html( $title ); ?></title>
	<?php if ( $icon ) : ?>
		<link rel="icon" href="<?php echo esc_url( $icon ); ?>">
	<?php endif; ?>
	<link rel="stylesheet" href="<?php echo esc_url( PE_URL . 'assets/css/screen.css?ver=' . rawurlencode( PE_VERSION ) ); ?>">
</head>
<body
	class="pe-screen pe-screen-<?php echo esc_attr( $screen ); ?>"
	style="<?php echo esc_attr( $style ); ?>"
	data-interval="<?php echo esc_attr( (string) $interval ); ?>"
	data-idle="<?php echo esc_attr( (string) $idle ); ?>"
	data-rotate="<?php echo esc_attr( (string) $rotate ); ?>"
	data-reload="<?php echo esc_attr( (string) $reload ); ?>"
	data-next="<?php echo esc_url( $next ); ?>"
	data-tz="<?php echo esc_attr( $tz ); ?>"
	data-locale="<?php echo esc_attr( $locale ); ?>"
>
