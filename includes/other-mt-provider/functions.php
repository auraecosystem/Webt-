<?php

add_filter( 'etm_machine_translation_engines', 'etm_othermt_add_engine', 6 );
function etm_othermt_add_engine( $engines ){
    $engines[] = array( 'value' => 'othermt', 'label' => __( 'Other MT Provider', 'etranslation-multilingual' ) );

    return $engines;
}

add_action( 'etm_machine_translation_extra_settings_middle', 'etm_othermt_add_settings' );
function etm_othermt_add_settings( $mt_settings ){
    $text_input_classes = array(
        'etm-text-input',
    );
    ?>
    <tr>
        <th scope="row"><?php esc_html_e( 'API URL', 'etranslation-multilingual' ); ?> </th>
        <td class="other-mt-fields">
            <input type="text" class="<?php echo esc_html( implode( ' ', $text_input_classes ) ); ?>" name="etm_machine_translation_settings[other-mt-url]" value="<?php if( !empty( $mt_settings['other-mt-url'] ) ) echo esc_attr( $mt_settings['other-mt-url']);?>"/>
        </td>
    </tr>
    <tr>
        <th scope="row"><?php esc_html_e( 'API KEY', 'etranslation-multilingual' ); ?> </th>
        <td class="other-mt-fields">
            <input type="text" class="<?php echo esc_html( implode( ' ', $text_input_classes ) ); ?>" name="etm_machine_translation_settings[other-mt-key]" value="<?php if( !empty( $mt_settings['other-mt-key'] ) ) echo esc_attr( $mt_settings['other-mt-key']);?>"/>
            <p class="description">
                Ask your MT provider for its API URL & Key
            </p>
        </td>
    </tr>

    <?php
}