<?php
defined( 'ABSPATH' ) || exit;

/**
 * Use the same layout for the native form and the Contact Form 7 form.
 * Only the controls are replaced so CF7 can validate and submit them.
 */
function buro_cf7_application_markup( $html ) {
    $controls = array(
        'name' => '[text* applicant-name id:input-397-220 class:form-input autocomplete:name maxlength:200 placeholder "Как к вам обращаться?"]',
        'contact' => '[text* contact id:input-397-224 class:form-input maxlength:200 placeholder "Укажите удобный способ связи"]',
        'service' => '[select service id:input-397-229 class:form-input first_as_label "Выберите услугу" "Разработка лендингов|landing" "Разработка интернет-магазинов|shop" "Корпоративные сайты|corporate" "Индивидуальные проекты|custom" "Доработка сайтов|maintenance"]',
        'website' => '[text website id:input-397-234 class:form-input maxlength:200 placeholder "https://example.ru"]',
        'message' => '[textarea* message id:input-397-238 class:form-input 40x3 maxlength:4000 placeholder "Что нужно разработать, изменить или улучшить?"]',
        'attachment' => '[file project-file class:file-input filetypes:pdf|doc|docx|png|jpg|jpeg|webp limit:8mb]',
        'consent' => '[acceptance consent][/acceptance]',
    );

    return buro_cf7_form_markup( $html, $controls, 'application' );
}

function buro_cf7_inline_markup( $html, $key ) {
    $controls = array( 'consent' => '[acceptance consent][/acceptance]' );
    $tags = new WP_HTML_Tag_Processor( $html );
    while ( $tags->next_tag() ) {
        $name = $tags->get_attribute( 'name' );
        if ( ! in_array( $name, array( 'name', 'contact', 'website', 'message' ), true ) ) {
            continue;
        }
        $type = 'message' === $name ? 'textarea*' : ( 'website' === $name ? 'text' : 'text*' );
        $field = 'name' === $name ? 'applicant-name' : $name;
        $autocomplete = 'name' === $name ? ' autocomplete:name' : '';
        $size = 'message' === $name ? ' 40x3 maxlength:4000' : ' maxlength:200';
        $placeholder = esc_attr( $tags->get_attribute( 'placeholder' ) );
        $controls[$name] = sprintf(
            '[%s %s id:%s class:form-input%s%s placeholder "%s"]',
            $type, $field, $tags->get_attribute( 'id' ), $autocomplete, $size, $placeholder
        );
    }

    return buro_cf7_form_markup( $html, $controls, $key );
}

function buro_cf7_form_markup( $html, $controls, $key ) {
    $body = preg_replace( '~^<form\b[^>]*>|<input type="hidden" name="action".*$~s', '', $html );
    $body = strtr( $body, array( '[' => '&#91;', ']' => '&#93;' ) );
    return preg_replace_callback(
        '~<input\b[^>]*\bname="([a-z]+)"[^>]*>|<(select|textarea)\b[^>]*\bname="([a-z]+)"[^>]*>.*?</\2>~s',
        static function ( $match ) use ( $controls ) { return $controls[$match[3] ?? $match[1]] ?? $match[0]; },
        $body
    ) . '[hidden source "' . $key . '"]<div class="hp" aria-hidden="true">[text buro-company tabindex:-1 autocomplete:off]</div>';
}

/**
 * Keep the saved form and mail tags in sync when upgrading an existing form.
 */
function buro_cf7_upgrade_application_file_field( $id ) {
    $form = get_post_meta( $id, '_form', true );
    $replacements = array();
    if ( is_string( $form ) && preg_match( '~\[file\s+attachment(?=\s|\])~', $form ) ) {
        $replacements['form'] = preg_replace( '~(\[file\s+)attachment(?=\s|\])~', '${1}project-file', $form );
    }

    foreach ( array( 'mail', 'mail_2' ) as $property ) {
        $mail = get_post_meta( $id, '_' . $property, true );
        foreach ( array( 'attachments', 'body' ) as $key ) {
            if ( isset( $mail[$key] ) && strpos( $mail[$key], '[attachment]' ) !== false ) {
                $mail[$key] = str_replace( '[attachment]', '[project-file]', $mail[$key] );
                $replacements[$property] = $mail;
            }
        }
    }

    if ( $replacements ) {
        $form = wpcf7_contact_form( $id );
        if ( $form ) {
            $form->set_properties( $replacements );
            $form->save();
            if ( wpcf7_validate_configuration() ) {
                $validator = new WPCF7_ConfigValidator( $form );
                $validator->validate();
                $validator->save();
            }
        }
    }
}

add_action( 'wpcf7_init', function() {
    $id = (int) get_option( 'buro_application_cf7_id' );
    if ( $id && 'wpcf7_contact_form' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
        buro_cf7_upgrade_application_file_field( $id );
        return;
    }
    $published = get_posts( array(
        'post_type' => 'wpcf7_contact_form',
        'post_status' => 'publish',
        'meta_key' => '_additional_settings',
        'meta_value' => 'buro_application: on',
        'meta_compare' => 'LIKE',
        'posts_per_page' => 1,
        'fields' => 'ids',
    ) );
    if ( $published ) {
        update_option( 'buro_application_cf7_id', $published[0], false );
        buro_cf7_upgrade_application_file_field( $published[0] );
        return;
    }
    $id = buro_cf7_create_lead_form( 'Оставьте заявку', buro_cf7_application_markup( buro_template_html( 'application' ) ), 'application' );
    if ( $id ) {
        update_option( 'buro_application_cf7_id', $id, false );
    }
} );

function buro_cf7_create_lead_form( $title, $markup, $key ) {
    $application = 'application' === $key;
    $body = "Имя: [applicant-name]\nКонтакт: [contact]";
    if ( $application ) {
        $body .= "\nУслуга: [_raw_service]";
    }
    $body .= "\nСтраница: [source]";
    if ( $application || 'maintenance' === $key ) {
        $body .= "\nСайт: [website]";
    }
    $body .= "\n\nЗадача:\n[message]\n\nСогласие на обработку данных: Да";
    $recipient = sanitize_email( buro_setting( 'recipient' ) );
    $form = wpcf7_save_contact_form( array(
        'title' => $title,
        'locale' => 'ru_RU',
        'form' => $markup,
        'mail' => array(
            'recipient' => $recipient ?: get_option( 'admin_email' ),
            'sender' => 'WordPress <wordpress@' . wp_parse_url( home_url(), PHP_URL_HOST ) . '>',
            'subject' => 'Новая заявка — ' . buro_setting( 'brand' ),
            'body' => $body,
            'attachments' => $application ? '[project-file]' : '',
        ),
        'messages' => array(
            'mail_sent_ok' => 'Спасибо! Ваша заявка принята. Мы свяжемся с вами удобным способом.',
            'mail_sent_ng' => 'Заявка сохранена, но уведомление не отправлено.',
            'validation_error' => 'Проверьте выделенные поля и согласие на обработку данных.',
            'accept_terms' => 'Подтвердите согласие на обработку данных.',
            'spam' => 'Не удалось отправить заявку. Попробуйте позже.',
        ),
        'additional_settings' => "acceptance_as_validation: on\nburo_" . $key . ": on",
    ) );
    return $form ? (int) $form->id() : 0;
}

add_action( 'wpcf7_init', function() {
    $ids = (array) get_option( 'buro_inline_cf7_ids', array() );
    if ( count( $ids ) === count( buro_layouts() ) ) {
        return;
    }
    foreach ( buro_layouts() as $key => $layout ) {
        if ( ! empty( $ids[$key] ) ) {
            continue;
        }
        $native = buro_inline_form_html( buro_template_html( $key ) );
        if ( $native ) {
            $id = buro_cf7_create_lead_form( 'Заявка — ' . $layout['title'], buro_cf7_inline_markup( $native, $key ), $key );
            if ( $id ) {
                $ids[$key] = $id;
                update_option( 'buro_inline_cf7_ids', $ids, false );
            }
        }
    }
} );

function buro_inline_form_html( $html ) {
    return preg_match( '~<form\b[^>]*\bburo-form\b.*?</form>~s', $html, $matches ) ? $matches[0] : '';
}

function buro_inline_cf7_key( $form ) {
    return $form ? array_search( (int) $form->id(), (array) get_option( 'buro_inline_cf7_ids', array() ), true ) : false;
}

function buro_is_application_cf7( $form ) {
    return $form && (int) $form->id() === (int) get_option( 'buro_application_cf7_id' );
}

add_filter( 'wpcf7_contact_form_property_form', function( $markup, $form ) {
    if ( buro_is_application_cf7( $form ) ) {
        return buro_cf7_application_markup( buro_template_html( 'application' ) );
    }
    $key = buro_inline_cf7_key( $form );
    return $key ? buro_cf7_inline_markup( buro_inline_form_html( buro_template_html( $key ) ), $key ) : $markup;
}, 10, 2 );

function buro_render_application_cf7() {
    return buro_render_cf7_lead_form( (int) get_option( 'buro_application_cf7_id' ), buro_template_html( 'application' ), 'Оставьте заявку', true );
}

function buro_render_inline_cf7( $html, $key ) {
    $ids = (array) get_option( 'buro_inline_cf7_ids', array() );
    $native = buro_inline_form_html( $html );
    if ( empty( $ids[$key] ) || ! $native ) {
        return $html;
    }

    $form = buro_render_cf7_lead_form( $ids[$key], $native, 'Заявка — ' . buro_layouts()[$key]['title'], false );
    return $form ? str_replace( $native, $form, $html ) : $html;
}

function buro_render_cf7_lead_form( $id, $layout, $title, $application ) {
    $form = $id && function_exists( 'wpcf7_contact_form' ) ? wpcf7_contact_form( $id ) : null;
    if ( ! $form ) {
        return '';
    }
    if ( ! preg_match( '~^<form\b[^>]*\bclass="([^"]+)"~', $layout, $matches ) ) {
        return '';
    }

    $classes = str_replace( 'buro-form', 'buro-cf7-application', $matches[1] );
    add_filter( 'wpcf7_autop_or_not', '__return_false', PHP_INT_MAX );
    $html = $form->form_html( array( 'html_class' => $classes, 'html_title' => $title ) );
    remove_filter( 'wpcf7_autop_or_not', '__return_false', PHP_INT_MAX );

    $original = new WP_HTML_Tag_Processor( $layout );
    while ( $original->next_tag( 'INPUT' ) && 'consent' !== $original->get_attribute( 'name' ) ) {
        // Find the original consent control.
    }
    $tags = new WP_HTML_Tag_Processor( $html );
    $service_keys = array_flip( array_map( static function ( $layout ) { return $layout['title']; }, buro_layouts() ) );
    while ( $tags->next_tag() ) {
        $name = $tags->get_attribute( 'name' );
        if ( 'project-file' === $name ) {
            $tags->set_attribute( 'aria-label', 'Прикрепить файл' );
        } elseif ( 'website' === $name ) {
            $tags->set_attribute( 'inputmode', 'url' );
        } elseif ( 'consent' === $name ) {
            foreach ( array( 'aria-label', 'data-figma', 'class' ) as $attribute ) {
                $value = $original->get_attribute( $attribute );
                if ( is_string( $value ) ) {
                    $tags->set_attribute( $attribute, $value );
                }
            }
        } elseif ( 'OPTION' === $tags->get_tag() ) {
            $value = $tags->get_attribute( 'value' );
            if ( isset( $service_keys[$value] ) ) {
                $tags->set_attribute( 'data-service', $service_keys[$value] );
            }
        }
    }
    if ( $application && $form->is_posted() ) {
        return '<div class="buro-cf7-posted">' . $tags->get_updated_html() . '</div>';
    }
    return $tags->get_updated_html();
}

add_filter( 'wpcf7_validate_text', function( $result, $tag ) {
    if ( 'website' !== $tag->name ) {
        return $result;
    }
    $submission = WPCF7_Submission::get_instance();
    if ( ! $submission || 'maintenance' !== buro_inline_cf7_key( $submission->get_contact_form() ) ) {
        return $result;
    }
    $website = $submission->get_posted_string( 'website' );
    if ( $website && ! buro_cf7_website_url( $website ) ) {
        $result->invalidate( $tag, 'Проверьте адрес сайта.' );
    }
    return $result;
}, 20, 2 );

function buro_cf7_website_url( $website ) {
    if ( ! preg_match( '~^https?://~i', $website ) ) {
        $website = 'https://' . $website;
    }
    $url = esc_url_raw( $website, array( 'http', 'https' ) );
    return $url && wp_parse_url( $url, PHP_URL_HOST ) ? $url : '';
}

add_filter( 'wpcf7_spam', function( $spam, $submission ) {
    $form = $submission->get_contact_form();
    if ( ! buro_is_application_cf7( $form ) && ! buro_inline_cf7_key( $form ) ) {
        return $spam;
    }
    return $spam || $submission->get_posted_data( 'buro-company' ) || (int) get_transient( buro_lead_rate_key() ) >= 5;
}, 10, 2 );

add_action( 'wpcf7_before_send_mail', function( $form, &$abort, $submission ) {
    $inline = buro_inline_cf7_key( $form );
    if ( $abort || ( ! $inline && ! buro_is_application_cf7( $form ) ) ) {
        return;
    }
    $name = sanitize_text_field( $submission->get_posted_string( 'applicant-name' ) );
    $contact = sanitize_text_field( $submission->get_posted_string( 'contact' ) );
    $message = sanitize_textarea_field( $submission->get_posted_string( 'message' ) );
    $source = $inline ?: sanitize_key( $submission->get_posted_string( 'source' ) );
    $service = sanitize_key( $submission->get_posted_string( 'service' ) ?: $source );
    $website = sanitize_text_field( $submission->get_posted_string( 'website' ) );
    if ( $inline && $website ) {
        $website = buro_cf7_website_url( $website );
    }
    $files = (array) ( $submission->uploaded_files()['project-file'] ?? array() );
    $attachment_name = $files ? wp_basename( reset( $files ) ) : '';
    $body = buro_lead_body( $name, $contact, $message, $service, $source, $website, $attachment_name );
    $lead = buro_insert_lead( $name, $body );
    if ( is_wp_error( $lead ) || ! $lead ) {
        $abort = true;
        $submission->set_response( 'Не удалось сохранить заявку. Попробуйте ещё раз.' );
        return;
    }

    $key = buro_lead_rate_key();
    set_transient( $key, (int) get_transient( $key ) + 1, 10 * MINUTE_IN_SECONDS );
    add_action( 'wpcf7_submit', static function( $submitted_form, $result ) use ( $form, $lead ) {
        if ( $submitted_form === $form ) {
            update_post_meta( $lead, '_buro_mail_status', 'mail_sent' === $result['status'] ? 'sent' : 'failed' );
        }
    }, 10, 2 );
}, 10, 3 );
