<?php defined( 'ABSPATH' ) || exit; ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?> data-service="<?php echo esc_attr( buro_current_layout() ); ?>">
<?php wp_body_open(); ?>
<?php if ( isset( $_GET['buro_result'] ) && is_string( $_GET['buro_result'] ) ) : ?>
<div class="native-form-result" role="status"><?php echo 'success' === sanitize_key( wp_unslash( $_GET['buro_result'] ) ) ? 'Спасибо! Ваша заявка принята.' : 'Не удалось отправить заявку. Проверьте поля и попробуйте ещё раз.'; ?></div>
<?php endif; ?>
