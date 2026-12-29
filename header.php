<?php defined( 'ABSPATH' ) || exit; ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- Yandex.Metrika counter -->
<script>
(function (m, e, t, r, i) {
    m[i] = m[i] || function () { (m[i].a = m[i].a || []).push(arguments); };
    m[i].l = 1 * new Date();

    for (var j = 0; j < e.scripts.length; j++) {
        if (e.scripts[j].src === r) return;
    }

    var script = e.createElement(t);
    script.async = true;
    script.src = r;
    var first = e.getElementsByTagName(t)[0];
    first.parentNode.insertBefore(script, first);
})(window, document, 'script', 'https://mc.yandex.ru/metrika/tag.js?id=116328518', 'ym');

ym(116328518, 'init', {
    ssr: true,
    webvisor: true,
    clickmap: true,
    ecommerce: 'dataLayer',
    referrer: document.referrer,
    url: location.href,
    accurateTrackBounce: true,
    trackLinks: true
});
</script>
<!-- /Yandex.Metrika counter -->
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?> data-service="<?php echo esc_attr( buro_current_layout() ); ?>">
<?php wp_body_open(); ?>
<noscript><div><img src="https://mc.yandex.ru/watch/116328518" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
<?php if ( isset( $_GET['buro_result'] ) && is_string( $_GET['buro_result'] ) ) : ?>
<div class="native-form-result" role="status"><?php echo 'success' === sanitize_key( wp_unslash( $_GET['buro_result'] ) ) ? 'Спасибо! Ваша заявка принята.' : 'Не удалось отправить заявку. Проверьте поля и попробуйте ещё раз.'; ?></div>
<?php endif; ?>
