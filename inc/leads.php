<?php
defined( 'ABSPATH' ) || exit;

add_action( 'init', function() {
    $caps = array();
    foreach ( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts' ) as $cap ) $caps[$cap] = 'manage_options';
    $caps['create_posts'] = 'do_not_allow';
    register_post_type( 'buro_lead', array(
        'labels' => array( 'name' => 'Заявки', 'singular_name' => 'Заявка', 'menu_name' => 'Заявки' ),
        'public' => false, 'publicly_queryable' => false, 'show_ui' => true, 'show_in_menu' => true,
        'show_in_rest' => false, 'exclude_from_search' => true, 'rewrite' => false, 'query_var' => false,
        'supports' => array( 'title', 'editor' ), 'menu_icon' => 'dashicons-email-alt',
        'capabilities' => $caps, 'map_meta_cap' => false,
    ) );
} );

function buro_field( $key, $long = false ) {
    if ( ! isset( $_POST[$key] ) || ! is_string( $_POST[$key] ) ) return '';
    $raw = wp_unslash( $_POST[$key] );
    $v = $long ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
    return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $long ? 4000 : 200 ) : substr( $v, 0, $long ? 8000 : 400 );
}
function buro_lead_response( $success, $message, $code = 200 ) {
    if ( wp_doing_ajax() ) {
        if ( $success ) wp_send_json_success( array( 'message' => $message ), $code );
        wp_send_json_error( array( 'message' => $message ), $code );
    }
    $url = wp_get_referer() ?: home_url( '/' );
    wp_safe_redirect( add_query_arg( 'buro_result', $success ? 'success' : 'error', remove_query_arg( 'buro_result', $url ) ) );
    exit;
}
function buro_lead_rate_key() {
    // Use the connection address rather than trusting proxy headers.
    $ip = (string) ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' );
    return 'buro_rate_' . substr( wp_hash( $ip ), 0, 30 );
}

function buro_lead_body( $name, $contact, $message, $service, $source, $website, $attachment_name ) {
    $layouts = buro_layouts();
    $service_label = isset( $layouts[$service] ) && ! in_array( $service, array( 'home', 'portfolio' ), true ) ? $layouts[$service]['title'] : 'Не выбрана';
    $source_label = isset( $layouts[$source] ) ? $layouts[$source]['title'] : 'Pop-up';
    $body = "Имя: $name\nКонтакт: $contact\nУслуга: $service_label\nСтраница: $source_label\nСайт: " . ( $website ?: '—' ) . "\n\nЗадача:\n$message\n\nСогласие на обработку данных: Да\n";
    if ( $attachment_name ) $body .= "Вложение: $attachment_name (в отправленном письме, файл не хранится на сайте)\n";

    return $body;
}

function buro_insert_lead( $name, $body ) {
    // Leads remain accessible to administrators even if the host's mail transport fails.
    return wp_insert_post( array(
        'post_type' => 'buro_lead', 'post_status' => 'private',
        'post_title' => 'Заявка — ' . $name,
        'post_content' => wp_slash( $body ),
    ), true );
}

function buro_submit_lead() {
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! wp_verify_nonce( buro_field( 'buro_nonce' ), 'buro_submit' ) ) {
        buro_lead_response( false, 'Обновите страницу и попробуйте ещё раз.', 403 );
    }
    if ( buro_field( 'company_website' ) ) buro_lead_response( false, 'Не удалось отправить заявку.', 400 );
    $name = buro_field( 'name' ); $contact = buro_field( 'contact' ); $message = buro_field( 'message', true );
    $service = sanitize_key( buro_field( 'service' ) ?: buro_field( 'source' ) );
    $source = sanitize_key( buro_field( 'source' ) );
    $website = buro_field( 'website' );
    if ( ! $name || ! $contact || ! $message || '1' !== buro_field( 'consent' ) ) buro_lead_response( false, 'Заполните обязательные поля и подтвердите согласие.', 400 );
    if ( $website && ! preg_match( '~^https?://~i', $website ) ) $website = 'https://' . $website;
    if ( $website ) {
        $website = esc_url_raw( $website, array( 'http', 'https' ) );
        if ( ! $website || ! wp_parse_url( $website, PHP_URL_HOST ) ) buro_lead_response( false, 'Проверьте адрес сайта.', 400 );
    }
    $key = buro_lead_rate_key();
    if ( (int) get_transient( $key ) >= 5 ) buro_lead_response( false, 'Слишком много заявок. Попробуйте через несколько минут.', 429 );

    $attachment_path = ''; $attachment_name = ''; $attachment_dir = '';
    if ( isset( $_FILES['attachment'] ) && is_array( $_FILES['attachment'] ) && isset( $_FILES['attachment']['error'] ) && UPLOAD_ERR_NO_FILE !== $_FILES['attachment']['error'] ) {
        $f = $_FILES['attachment'];
        if ( ! is_string( $f['name'] ?? null ) || ! is_string( $f['tmp_name'] ?? null ) || UPLOAD_ERR_OK !== $f['error'] ||
             ! is_uploaded_file( $f['tmp_name'] ) || ! filesize( $f['tmp_name'] ) || filesize( $f['tmp_name'] ) > 8 * MB_IN_BYTES ) {
            buro_lead_response( false, 'Файл не загружен или превышает 8 МБ.', 400 );
        }
        $mimes = array( 'pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
        $attachment_name = sanitize_file_name( $f['name'] );
        $checked = wp_check_filetype_and_ext( $f['tmp_name'], $attachment_name, $mimes );
        if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) buro_lead_response( false, 'Допустимы PDF, DOC/DOCX, JPG, PNG и WebP.', 400 );
        $attachment_dir = trailingslashit( sys_get_temp_dir() ) . 'buro-' . wp_generate_password( 24, false, false );
        if ( ! mkdir( $attachment_dir, 0700 ) ) buro_lead_response( false, 'Не удалось обработать файл. Попробуйте без вложения.', 500 );
        $attachment_path = $attachment_dir . '/' . $attachment_name;
        if ( ! move_uploaded_file( $f['tmp_name'], $attachment_path ) ) {
            @rmdir( $attachment_dir );
            buro_lead_response( false, 'Не удалось обработать файл.', 500 );
        }
        @chmod( $attachment_path, 0600 );
    }

    $body = buro_lead_body( $name, $contact, $message, $service, $source, $website, $attachment_name );
    $lead = buro_insert_lead( $name, $body );
    if ( is_wp_error( $lead ) || ! $lead ) {
        if ( $attachment_path ) { @unlink( $attachment_path ); @rmdir( $attachment_dir ); }
        buro_lead_response( false, 'Не удалось сохранить заявку. Попробуйте ещё раз.', 500 );
    }
    set_transient( $key, (int) get_transient( $key ) + 1, 10 * MINUTE_IN_SECONDS );
    $recipient = sanitize_email( buro_setting( 'recipient' ) );
    if ( ! is_email( $recipient ) ) $recipient = get_option( 'admin_email' );
    $sent = false;
    try {
        $headers = array( 'Content-Type: text/plain; charset=UTF-8' );
        if ( is_email( $contact ) ) $headers[] = 'Reply-To: ' . sanitize_email( $contact );
        $sent = wp_mail( $recipient, 'Новая заявка — ' . buro_setting( 'brand' ), $body, $headers, $attachment_path ? array( $attachment_path ) : array() );
    } catch ( Throwable $e ) {
        $sent = false;
    } finally {
        if ( $attachment_path ) { @unlink( $attachment_path ); @rmdir( $attachment_dir ); }
    }
    update_post_meta( $lead, '_buro_mail_status', $sent ? 'sent' : 'failed' );
    buro_lead_response( true, 'Спасибо! Ваша заявка принята. Мы свяжемся с вами удобным способом.' );
}
foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_', 'admin_post_', 'admin_post_nopriv_' ) as $prefix ) add_action( $prefix . 'buro_submit', 'buro_submit_lead' );
add_filter( 'manage_buro_lead_posts_columns', function( $columns ) { $columns['buro_mail'] = 'Уведомление'; return $columns; } );
add_action( 'manage_buro_lead_posts_custom_column', function( $column, $id ) {
    if ( 'buro_mail' === $column ) echo 'sent' === get_post_meta( $id, '_buro_mail_status', true ) ? 'Передано почтовому сервису' : 'Не отправлено / проверить SMTP';
}, 10, 2 );
