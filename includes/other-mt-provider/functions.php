<?php

add_filter( 'etm_machine_translation_engines', 'etm_othermt_add_engine', 6 );
function etm_othermt_add_engine( $engines ){
    $engines[] = array( 'value' => 'othermt', 'label' => __( 'Custom provider', 'etranslation-multilingual' ) );

    return $engines;
}

add_action( 'etm_machine_translation_extra_settings_middle', 'etm_othermt_add_settings' );
function etm_othermt_add_settings( $mt_settings ){
    $etm                = ETM_eTranslation_Multilingual::get_etm_instance();
    $machine_translator = $etm->get_component( 'machine_translator' );

    $translation_engine = isset( $mt_settings['translation-engine'] ) ? $mt_settings['translation-engine'] : '';
    $othermt_engine = 'othermt';

    // Check for errors.
    $error_message = '';
    $show_errors   = false;
    
    if ( isset( $mt_settings['other-mt-url'] ) && ! filter_var( $mt_settings['other-mt-url'], FILTER_VALIDATE_URL ) ) {
        $error_message = wp_kses( __( 'Please enter a valid URL' ), array() );
        $show_errors    = true;
    } else {
        // Check for API errors only if $translation_engine is 'othermt'.
        if ( $othermt_engine === $translation_engine ) {
            $api_check = $machine_translator->check_api_key_validity();
        }

        if ( isset( $api_check ) && true === $api_check['error'] ) {
            $error_message = $api_check['message'];
            $show_errors    = true;
        }
    }

    $text_input_classes = array(
        'etm-text-input',
    );

    if ( $show_errors && $othermt_engine === $translation_engine ) {
        $text_input_classes[] = 'etm-text-input-error';
    }

    ?>
    <tr>
        <th scope="row"><?php esc_html_e( 'Base URL', 'etranslation-multilingual' ); ?> </th>
        <td class="other-mt-fields">
        <?php
            // Display an error message above the input.
            if ( $show_errors && $othermt_engine === $translation_engine ) {
                ?>
                <p class="etm-error-inline">
                    <?php echo wp_kses_post( $error_message ); ?>
                </p>
                <?php
            }
            ?>
            <input type="text" class="<?php echo esc_html( implode( ' ', $text_input_classes ) ); ?>" name="etm_machine_translation_settings[other-mt-url]" value="<?php if( !empty( $mt_settings['other-mt-url'] ) ) echo esc_attr( $mt_settings['other-mt-url']);?>"/>
        </td>
    </tr>
    <tr>
        <th scope="row"><?php esc_html_e( 'API key', 'etranslation-multilingual' ); ?> </th>
        <td class="other-mt-fields">
            <input type="text" class="<?php echo esc_html( implode( ' ', $text_input_classes ) ); ?>" name="etm_machine_translation_settings[other-mt-key]" value="<?php if( !empty( $mt_settings['other-mt-key'] ) ) echo esc_attr( $mt_settings['other-mt-key']);?>"/>
            <?php
            // Only show errors if eTranslation is active.
            if ( $machine_translator->is_available() && $othermt_engine === $translation_engine && function_exists( 'etm_output_svg' ) ) {
                $machine_translator->automatic_translation_svg_output( $show_errors );
            }
            ?>
            <p class="description">
                <?php echo wp_kses( __( 'Ask your MT provider for its Base URL & API key' ), array() ); ?>
            </p>
        </td>
    </tr>

    <?php
}

function etm_othermt_response_codes( $code ) {
    $is_error       = false;
    $code           = intval( $code );
    $return_message = '';

    if ( preg_match( '/4\d\d/', $code ) || preg_match( '/5\d\d/', $code ) ) {
        $is_error = true;
        $return_message = esc_html__( 'There was an error with your Custom provider configuration. Click on "Test API credentials" button for more details. ', 'etranslation-multilingual' );
    }

    return array(
        'message' => $return_message,
        'error'   => $is_error,
    );
}