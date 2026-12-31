<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function() {
    add_theme_page( 'Бюро сайтов', 'Бюро сайтов', 'manage_options', 'buro-settings', 'buro_admin_page' );
} );
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( 'appearance_page_buro-settings' !== $hook ) return;
    wp_enqueue_media();
    wp_enqueue_script( 'buro-admin', get_theme_file_uri( '/assets/admin.js' ), array( 'jquery' ), '1.0.0', true );
    wp_enqueue_style( 'buro-admin', get_theme_file_uri( '/assets/admin.css' ), array(), '1.0.0' );
} );
function buro_admin_tab_url( $tab, $layout = '' ) {
    $args = array( 'page' => 'buro-settings', 'tab' => $tab );
    if ( $layout ) $args['layout'] = $layout;
    return add_query_arg( $args, admin_url( 'themes.php' ) );
}
function buro_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'settings';
    $all = buro_json( 'content' );
    $layout = isset( $_GET['layout'] ) && is_string( $_GET['layout'] ) ? sanitize_key( $_GET['layout'] ) : 'home';
    if ( ! isset( $all[$layout] ) ) $layout = 'home';
    $tabs = array( 'settings' => 'Контакты и бренд', 'content' => 'Тексты страниц', 'media' => 'Изображения', 'links' => 'Ссылки проектов' );
    ?>
    <div class="wrap buro-admin">
      <h1>Бюро сайтов — настройки темы</h1>
      <p>Редактирование содержимого без изменения исходной вёрстки Figma.</p>
      <?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Настройки сохранены.</p></div><?php endif; ?>
      <?php if ( ! get_privacy_policy_url() && ! buro_setting( 'privacy_url' ) ) : ?><div class="notice notice-warning"><p>Перед публикацией добавьте действующую политику конфиденциальности в «Настройки → Конфиденциальность» или укажите её URL.</p></div><?php endif; ?>
      <nav class="nav-tab-wrapper"><?php foreach ( $tabs as $k => $name ) : ?><a class="nav-tab <?php echo $k === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( buro_admin_tab_url( $k ) ); ?>"><?php echo esc_html( $name ); ?></a><?php endforeach; ?></nav>
      <?php if ( 'content' === $tab ) : ?>
        <div class="buro-subnav"><?php foreach ( $all as $key => $meta ) : ?><a class="button <?php echo $key === $layout ? 'button-primary' : ''; ?>" href="<?php echo esc_url( buro_admin_tab_url( 'content', $key ) ); ?>"><?php echo esc_html( $meta['title'] ); ?></a><?php endforeach; ?></div>
      <?php endif; ?>
      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="buro_save">
        <input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
        <input type="hidden" name="layout" value="<?php echo esc_attr( $layout ); ?>">
        <?php wp_nonce_field( 'buro_save' ); ?>
        <?php if ( 'settings' === $tab ) : ?>
          <?php $settings = buro_settings(); $labels = array( 'brand' => 'Название студии', 'logo_url' => 'Логотип в шапке (чёрный)', 'footer_logo_url' => 'Логотип в подвале (белый)', 'phone' => 'Телефон', 'email' => 'Публичная почта', 'telegram' => 'Telegram URL', 'whatsapp' => 'WhatsApp URL', 'recipient' => 'E-mail для заявок', 'privacy_url' => 'URL политики конфиденциальности (необязательно)' ); ?>
          <table class="form-table"><tbody>
          <?php foreach ( $labels as $key => $label ) : ?>
            <tr><th><label for="setting-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input id="setting-<?php echo esc_attr( $key ); ?>" class="regular-text <?php echo in_array( $key, array( 'logo_url', 'footer_logo_url' ), true ) ? 'buro-media-url' : ''; ?>" name="settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[$key] ); ?>" type="<?php echo in_array( $key, array( 'email', 'recipient' ), true ) ? 'email' : 'text'; ?>">
            <?php if ( in_array( $key, array( 'logo_url', 'footer_logo_url' ), true ) ) : ?><button type="button" class="button buro-media-select">Выбрать</button><?php endif; ?></td></tr>
          <?php endforeach; ?>
          </tbody></table>
          <p>Письма отправляются через wp_mail. Для гарантированной доставки настройте SMTP на хостинге. Все заявки сохраняются в разделе «Заявки».</p>
        <?php elseif ( 'content' === $tab ) : ?>
          <p>Можно менять тексты, цены, заголовки и ответы FAQ. Пустое поле оставляет пустой текст. Кнопка сброса возвращает оригиналы Figma выбранной страницы.</p>
          <?php $overrides = (array) get_option( 'buro_texts_' . $layout, array() ); $section = ''; ?>
          <?php foreach ( $all[$layout]['texts'] as $id => $entry ) : ?>
            <?php if ( $section !== $entry['section'] ) : if ( $section !== '' ) echo '</div></details>'; $section = $entry['section']; ?><details class="buro-group" open><summary><?php echo esc_html( $section ); ?></summary><div class="buro-fields"><?php endif; ?>
            <label class="buro-field"><span><?php echo esc_html( $id . ' · ' . wp_trim_words( $entry['value'], 9, '…' ) ); ?></span><textarea rows="<?php echo strlen( $entry['value'] ) > 160 ? 3 : 1; ?>" name="texts[<?php echo esc_attr( $id ); ?>]"><?php echo esc_textarea( array_key_exists( $id, $overrides ) ? $overrides[$id] : $entry['value'] ); ?></textarea></label>
          <?php endforeach; if ( $section !== '' ) echo '</div></details>'; ?>
          <p><label><input type="checkbox" name="reset" value="1"> Сбросить изменения для этой страницы</label></p>
        <?php elseif ( 'media' === $tab ) : ?>
          <p>Выберите замену оригинальным изображениям проектов. Пустое поле использует исходный файл Figma, встроенный в тему.</p>
          <?php $overrides = (array) get_option( 'buro_images', array() ); ?>
          <div class="buro-media-grid"><?php foreach ( glob( get_theme_file_path( '/assets/images/*' ) ) as $path ) : $name = basename( $path ); if ( ! preg_match( '/\.(png|jpe?g|webp)$/i', $name ) ) continue; ?>
            <div class="buro-media-card"><img src="<?php echo esc_url( $overrides[$name] ?? get_theme_file_uri( '/assets/images/' . $name ) ); ?>" alt=""><code><?php echo esc_html( $name ); ?></code><input class="buro-media-url" type="url" name="images[<?php echo esc_attr( $name ); ?>]" value="<?php echo esc_attr( $overrides[$name] ?? '' ); ?>" placeholder="Оригинал"><button type="button" class="button buro-media-select">Выбрать изображение</button></div>
          <?php endforeach; ?></div>
        <?php elseif ( 'links' === $tab ) : ?>
          <?php
          $links = wp_parse_args( (array) get_option( 'buro_project_links', array() ), buro_json( 'projects' ) );
          $previews = (array) get_option( 'buro_project_previews', array() );
          ?>
          <p>Замените ссылки на действующие сайты или публичные проекты. Доступ к закрытым Figma-концепциям зависит от разрешений файла.</p>
          <p>Для прокрутки внутри карточки добавьте длинный скриншот сайта или экспорт целой страницы из Figma.</p>
          <table class="form-table"><tbody>
          <?php foreach ( $links as $k => $value ) : ?>
            <tr>
              <th><label for="project-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $k ); ?></label></th>
              <td>
                <input type="url" class="large-text" id="project-<?php echo esc_attr( $k ); ?>" name="links[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $value ); ?>">
                <p>
                  <label for="preview-<?php echo esc_attr( $k ); ?>">Скриншот для прокрутки</label>
                  <input type="url" class="buro-media-url regular-text" id="preview-<?php echo esc_attr( $k ); ?>" name="previews[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $previews[$k] ?? '' ); ?>">
                  <button type="button" class="button buro-media-select">Выбрать изображение</button>
                </p>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody></table>
        <?php endif; ?>
        <?php submit_button( 'Сохранить изменения' ); ?>
      </form>
      <hr><p><strong>Страницы темы:</strong> при активации создаются отсутствующие страницы. Если страница с тем же ярлыком уже существовала, назначьте нужный шаблон «Бюро — …» вручную.</p>
      <p>Для нового сайта проверьте настройки постоянных ссылок, адрес заявки, SMTP и опубликованную политику конфиденциальности.</p>
    </div>
    <?php
}
add_action( 'admin_post_buro_save', function() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Недостаточно прав.' );
    check_admin_referer( 'buro_save' );
    $tab = isset( $_POST['tab'] ) && is_string( $_POST['tab'] ) ? sanitize_key( $_POST['tab'] ) : 'settings';
    $layout = isset( $_POST['layout'] ) && is_string( $_POST['layout'] ) ? sanitize_key( $_POST['layout'] ) : 'home';
    if ( 'settings' === $tab && isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ) {
        $s = buro_settings();
        foreach ( buro_default_settings() as $key => $default ) {
            if ( ! isset( $_POST['settings'][$key] ) || ! is_string( $_POST['settings'][$key] ) ) continue;
            $value = wp_unslash( $_POST['settings'][$key] );
            $s[$key] = in_array( $key, array( 'email', 'recipient' ), true ) ? sanitize_email( $value ) : ( in_array( $key, array( 'telegram', 'whatsapp', 'privacy_url', 'logo_url', 'footer_logo_url' ), true ) ? esc_url_raw( $value ) : sanitize_text_field( $value ) );
        }
        update_option( 'buro_settings', $s );
    } elseif ( 'content' === $tab ) {
        $all = buro_json( 'content' );
        if ( isset( $all[$layout] ) ) {
            if ( ! empty( $_POST['reset'] ) ) delete_option( 'buro_texts_' . $layout );
            elseif ( isset( $_POST['texts'] ) && is_array( $_POST['texts'] ) ) {
                $values = array();
                foreach ( $all[$layout]['texts'] as $id => $entry ) {
                    if ( isset( $_POST['texts'][$id] ) && is_string( $_POST['texts'][$id] ) ) {
                        $v = sanitize_textarea_field( wp_unslash( $_POST['texts'][$id] ) );
                        if ( $v !== $entry['value'] ) $values[$id] = $v;
                    }
                }
                update_option( 'buro_texts_' . $layout, $values, false );
            }
        }
    } elseif ( 'media' === $tab && isset( $_POST['images'] ) && is_array( $_POST['images'] ) ) {
        $images = array();
        foreach ( glob( get_theme_file_path( '/assets/images/*' ) ) as $path ) {
            $name = basename( $path );
            if ( isset( $_POST['images'][$name] ) && is_string( $_POST['images'][$name] ) && preg_match( '/\.(png|jpe?g|webp)$/i', $name ) ) {
                $v = esc_url_raw( wp_unslash( $_POST['images'][$name] ), array( 'http', 'https' ) );
                if ( $v ) $images[$name] = $v;
            }
        }
        update_option( 'buro_images', $images, false );
    } elseif ( 'links' === $tab && isset( $_POST['links'] ) && is_array( $_POST['links'] ) ) {
        $links = array();
        foreach ( buro_json( 'projects' ) as $key => $value ) {
            if ( isset( $_POST['links'][$key] ) && is_string( $_POST['links'][$key] ) ) $links[$key] = esc_url_raw( wp_unslash( $_POST['links'][$key] ), array( 'http', 'https' ) );
        }
        update_option( 'buro_project_links', $links, false );
        if ( isset( $_POST['previews'] ) && is_array( $_POST['previews'] ) ) {
            $previews = array();
            foreach ( buro_json( 'projects' ) as $key => $value ) {
                if ( ! isset( $_POST['previews'][$key] ) || ! is_string( $_POST['previews'][$key] ) ) continue;
                $url = esc_url_raw( wp_unslash( $_POST['previews'][$key] ), array( 'http', 'https' ) );
                if ( $url ) $previews[$key] = $url;
            }
            update_option( 'buro_project_previews', $previews, false );
        }
    }
    wp_safe_redirect( add_query_arg( 'saved', '1', buro_admin_tab_url( $tab, $layout ) ) );
    exit;
} );
