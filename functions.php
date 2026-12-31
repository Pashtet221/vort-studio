<?php
/**
 * Бюро сайтов — WordPress theme.
 */
defined( 'ABSPATH' ) || exit;

function buro_layouts() {
    return array(
        'home'        => array( 'slug' => 'glavnaya',                   'title' => 'Главная' ),
        'landing'     => array( 'slug' => 'razrabotka-lendinga',         'title' => 'Разработка лендингов' ),
        'shop'        => array( 'slug' => 'razrabotka-internet-magazina','title' => 'Разработка интернет-магазинов' ),
        'corporate'   => array( 'slug' => 'korporativnye-sajty',         'title' => 'Разработка корпоративных сайтов' ),
        'custom'      => array( 'slug' => 'individualnye-proekty',      'title' => 'Индивидуальные проекты' ),
        'portfolio'   => array( 'slug' => 'portfolio',                   'title' => 'Портфолио' ),
        'maintenance' => array( 'slug' => 'dorabotka-sajtov',           'title' => 'Доработка сайтов' ),
    );
}
function buro_application_services() {
    return array(
        'business-card' => 'Сайт-визитка',
        'landing' => 'Разработка лендингов',
        'shop' => 'Разработка интернет-магазинов',
        'corporate' => 'Корпоративные сайты',
        'custom' => 'Индивидуальные проекты',
        'maintenance' => 'Доработка сайтов',
    );
}
function buro_default_settings() {
    return array(
        'brand' => 'БЮРО САЙТОВ', 'phone' => '+7 (925) 040-41-89',
        'email' => 'info@wpdevstudio.ru', 'telegram' => 'https://t.me/wp_devstudio',
        'whatsapp' => 'https://wa.me/79250404189', 'recipient' => 'info@wpdevstudio.ru',
        'privacy_url' => '',
        'logo_url' => 'https://vort-studio.ru/wp-content/uploads/2026/12/file_0000000041e091f58bc2b7735f381c88.png',
        'footer_logo_url' => 'https://vort-studio.ru/wp-content/uploads/2026/12/file_00000000f6dc9210acc84081a01379e0.png',
    );
}
function buro_settings() { return wp_parse_args( (array) get_option( 'buro_settings', array() ), buro_default_settings() ); }
function buro_setting( $key ) {
    $s = buro_settings();
    if ( 'brand_dot' === $key ) return rtrim( $s['brand'], '.' ) . '.';
    return isset( $s[$key] ) ? $s[$key] : '';
}
function buro_json( $file ) {
    static $cache = array();
    if ( ! isset( $cache[$file] ) ) {
        $path = get_theme_file_path( '/templates/' . $file . '.json' );
        $cache[$file] = is_readable( $path ) ? json_decode( file_get_contents( $path ), true ) : array();
        if ( ! is_array( $cache[$file] ) ) $cache[$file] = array();
    }
    return $cache[$file];
}
function buro_current_layout() {
    if ( is_front_page() ) return 'home';
    if ( is_page() ) {
        $slug = get_page_template_slug( get_queried_object_id() );
        if ( preg_match( '/^template-([a-z]+)\.php$/', (string) $slug, $m ) && isset( buro_layouts()[$m[1]] ) ) return $m[1];
    }
    return '';
}
function buro_link( $target ) {
    $parts = explode( '#', $target, 2 );
    $key = $parts[0]; $hash = isset( $parts[1] ) ? '#' . sanitize_title( $parts[1] ) : '';
    if ( 'privacy' === $key ) {
        $override = buro_setting( 'privacy_url' );
        if ( $override ) return $override;
        $url = get_privacy_policy_url();
        return $url ? $url : home_url( '/politika-konfidencialnosti/' );
    }
    if ( 'home' === $key ) return home_url( '/' ) . $hash;
    $layouts = buro_layouts();
    if ( ! isset( $layouts[$key] ) ) return home_url( '/' );
    $page = get_page_by_path( $layouts[$key]['slug'] );
    return ( $page && 'publish' === $page->post_status ? get_permalink( $page ) : home_url( '/' . $layouts[$key]['slug'] . '/' ) ) . $hash;
}
function buro_template_html( $key ) {
    $all = buro_json( 'content' );
    if ( ! isset( $all[$key] ) ) return '';
    $file = get_theme_file_path( '/templates/' . $key . '.html' );
    if ( ! is_readable( $file ) ) return '';
    $html = file_get_contents( $file );
    $texts = $all[$key]['texts'];
    $overrides = (array) get_option( 'buro_texts_' . $key, array() );
    $images = (array) get_option( 'buro_images', array() );
    $links = wp_parse_args( (array) get_option( 'buro_project_links', array() ), buro_json( 'projects' ) );
    $previews = 'portfolio' === $key ? (array) get_option( 'buro_project_previews', array() ) : array();
    $html = preg_replace_callback( '/%%([A-Z_]+):([^%]+)%%/', function( $m ) use ( $key, $texts, $overrides, $images, $links, $previews ) {
        $type = $m[1]; $v = $m[2];
        switch ( $type ) {
            case 'TEXT':
                return esc_html( isset( $overrides[$v] ) ? $overrides[$v] : ( $texts[$v]['value'] ?? '' ) );
            case 'BREADCRUMBS':
                $destinations = 'portfolio' === $key ? array( 'home' ) : array( 'home', 'home#services' );
                $original = $texts[$v]['value'] ?? '';
                $labels = array_map( 'trim', explode( '/', $overrides[$v] ?? $original, count( $destinations ) + 1 ) );
                if ( count( array_filter( $labels, 'strlen' ) ) !== count( $destinations ) + 1 ) {
                    $labels = array_map( 'trim', explode( '/', $original, count( $destinations ) + 1 ) );
                }
                $items = '';
                foreach ( $destinations as $index => $destination ) {
                    $items .= '<li><a href="' . esc_url( buro_link( $destination ) ) . '">' . esc_html( $labels[$index] ?? '' ) . '</a><span aria-hidden="true">/</span></li>';
                }
                return '<ol class="breadcrumb-list">' . $items . '<li aria-current="page">' . esc_html( end( $labels ) ) . '</li></ol>';
            case 'CONSENT':
                $value = esc_html( isset( $overrides[$v] ) ? $overrides[$v] : ( $texts[$v]['value'] ?? '' ) );
                return str_replace( 'политикой конфиденциальности', '<a href="' . esc_url( buro_link( 'privacy' ) ) . '" target="_blank" rel="noopener">политикой конфиденциальности</a>', $value );
            case 'ASSET':
                return esc_url( ! empty( $images[$v] ) ? $images[$v] : get_theme_file_uri( '/assets/images/' . basename( $v ) ) );
            case 'SERVICE_OPTIONS':
                $options = '';
                foreach ( buro_application_services() as $key => $label ) {
                    $options .= '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
                }
                return $options;
            case 'LINK': return esc_url( buro_link( $v ) );
            case 'SCROLL_PREVIEW': return esc_url( $previews[$v] ?? '' );
            case 'PROJECT': return esc_url( $links[$v] ?? '' );
            case 'SETTING':
                if ( 'footer_logo' === $v ) {
                    $url = buro_setting( 'footer_logo_url' );
                    if ( $url ) {
                        return '<img class="custom-brand-logo" src="' . esc_url( $url ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
                    }
                    return esc_html( get_bloginfo( 'name' ) );
                }
                return esc_html( buro_setting( $v ) );
            case 'SETTING_URL':
                if ( 'phone' === $v ) return esc_attr( 'tel:' . preg_replace( '/[^+0-9]/', '', buro_setting( 'phone' ) ) );
                if ( 'email' === $v ) return esc_attr( 'mailto:' . sanitize_email( buro_setting( 'email' ) ) );
                return esc_url( buro_setting( $v ) );
            case 'NONCE': return esc_attr( wp_create_nonce( 'buro_submit' ) );
            case 'ACTION': return esc_url( admin_url( 'admin-post.php' ) );
        }
        return '';
    }, $html );
    // Optional custom logo replaces the editable wordmark, retaining the header's dimensions.
    if ( buro_setting( 'logo_url' ) && isset( buro_layouts()[$key] ) ) {
        $html = preg_replace_callback( '~(<a\b[^>]*\bsite-logo\b[^>]*>).*?(</a>)~s', function( $m ) {
            return $m[1] . '<img class="custom-brand-logo" src="' . esc_url( buro_setting( 'logo_url' ) ) . '" alt="' . esc_attr( buro_setting( 'brand' ) ) . '">' . $m[2];
        }, $html, 1 );
    }
    return $html;
}
function buro_modals() {
    foreach ( array( 'contacts' => 'Контакты', 'application' => 'Оставить заявку' ) as $key => $label ) {
        echo '<div class="dialog-shade" data-dialog="' . esc_attr( $key ) . '" role="dialog" aria-modal="true" aria-label="' . esc_attr( $label ) . '" tabindex="-1" hidden>';
        echo ( 'application' === $key ? buro_render_application_cf7() : '' ) ?: buro_template_html( $key ); // Trusted theme HTML; dynamic values escaped in the renderer.
        echo '</div>';
    }
}
function buro_render_page( $key ) {
    get_header();
    echo buro_render_inline_cf7( buro_template_html( $key ), $key );
    get_footer();
}
function buro_generic_parts() {
    $html = buro_template_html( 'home' ); $parts = array( '', '' );
    if ( preg_match( '~<header\b.*?</header>~s', $html, $m ) ) $parts[0] = $m[0];
    if ( preg_match( '~<footer\b.*?</footer>~s', $html, $m ) ) $parts[1] = $m[0];
    return $parts;
}
add_action( 'after_setup_theme', function() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'align-wide' );
    load_theme_textdomain( 'buro-saytov', get_template_directory() . '/languages' );
} );
add_action( 'wp_enqueue_scripts', function() {
    $theme = wp_get_theme(); $version = $theme->get( 'Version' );
    wp_enqueue_style( 'buro-theme', get_stylesheet_uri(), array(), $version );
    wp_enqueue_style( 'buro-design', get_theme_file_uri( '/assets/design.css' ), array( 'buro-theme' ), $version );
    wp_enqueue_style( 'buro-site', get_theme_file_uri( '/assets/site.css' ), array( 'buro-design' ), $version );
    wp_enqueue_script( 'buro-site', get_theme_file_uri( '/assets/site.js' ), array(), $version, true );
    wp_localize_script( 'buro-site', 'buroConfig', array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ) ) );
} );
function buro_install_pages() {
    $layouts = buro_layouts();
    foreach ( $layouts as $key => $layout ) {
        $existing = get_page_by_path( $layout['slug'] );
        if ( $existing ) { $id = $existing->ID; }
        else {
            $id = wp_insert_post( array(
                'post_title' => $layout['title'], 'post_name' => $layout['slug'],
                'post_status' => 'publish', 'post_type' => 'page',
                'post_content' => '', 'page_template' => 'template-' . $key . '.php',
            ), true );
        }
        if ( 'home' === $key && ! is_wp_error( $id ) && $id && ! get_option( 'page_on_front' ) && 'posts' === get_option( 'show_on_front' ) ) {
            update_option( 'page_on_front', $id );
            update_option( 'show_on_front', 'page' );
        }
    }
    // Never overwrite an existing privacy policy, pages, menu, or permalink structure.
    if ( ! get_option( 'wp_page_for_privacy_policy' ) && ! get_page_by_path( 'politika-konfidencialnosti' ) ) {
        $privacy = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft',
            'post_title' => 'Политика конфиденциальности', 'post_name' => 'politika-konfidencialnosti',
            'post_content' => 'Черновик. Добавьте и проверьте собственную политику конфиденциальности перед публикацией. Не публикуйте этот текст как действующую политику.' ), true );
        if ( ! is_wp_error( $privacy ) && $privacy ) update_option( 'wp_page_for_privacy_policy', $privacy );
    }
    update_option( 'buro_installed', '1.0.0' );
}
add_action( 'after_switch_theme', 'buro_install_pages' );

require_once get_theme_file_path( '/inc/leads.php' );
require_once get_theme_file_path( '/inc/admin.php' );
require_once get_theme_file_path( '/inc/contact-form.php' );
