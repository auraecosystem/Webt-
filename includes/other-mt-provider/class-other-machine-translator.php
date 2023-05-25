<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ETM_Other_Machine_Translator extends ETM_Machine_Translator {

	public function __construct( $settings ) {
		parent::__construct( $settings );
	}

	/**
	 * Send request to Generic MT API
	 *
	 * @param string $source_language       Translate from language
	 * @param string $language_code         Translate to language
	 * @param array  $strings_array          Array of string to translate
	 *
	 * @return array|WP_Error               Response
	 */
	public function send_translation_request( $source_language, $target_language, $strings_array, $domain = null ) {
		$data          = (object) array();
		$data->srcLang = $source_language;
		$data->trgLang = $target_language;
		$data->text    = array_values( $strings_array );

		if ( $domain ) {
			$data->domain = $domain;
		}

		$response = wp_remote_post(
			$this->get_api_url() . '/text',
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
					'accept'       => 'text/plain',
					'X-API-KEY'    => $this->get_api_key(),
					'timeout'      => 45,
				),
				'body'    => json_encode( $data, JSON_UNESCAPED_SLASHES ),
			)
		);

		return $response;
	}

	/**
	 * Returns an array with the API provided translations of the $new_strings array.
	 *
	 * @param array  $new_strings                    array with the strings that need translation. The keys are the node number in the DOM so we need to preserve them
	 * @param string $target_language_code          language code of the language that we will be translating to. Not equal to the google language code
	 * @param string $source_language_code          language code of the language that we will be translating from. Not equal to the google language code
	 * @return array                                array with the translation strings and the preserved keys or an empty array if something went wrong
	 */
	public function translate_array( $new_strings, $target_language_code, $source_language_code = null ) {
		if ( $source_language_code === null ) {
			$source_language_code = $this->settings['default-language'];
		}
		if ( empty( $new_strings ) || ! $this->verify_request_parameters( $target_language_code, $source_language_code ) ) {
			return array();
		}

		$source_language = $this->machine_translation_codes[ $source_language_code ];
		$target_language = $this->machine_translation_codes[ $target_language_code ];
		$domain          = $this->settings['translation-languages-domain-parameter'][ $target_language_code ];

		$translated_strings = array();

		/* split our strings that need translation in chunks of maximum 40 strings  */
		$new_strings_chunks = array_chunk( $new_strings, 40, true );
		/* if there are more than 40 strings we make multiple requests */
		foreach ( $new_strings_chunks as $new_strings_chunk ) {
			$i        = 0;
			$response = $this->send_translation_request( $source_language, $target_language, $new_strings_chunk, $domain );

			// this is run only if "Log machine translation queries." is set to Yes.
			$this->machine_translator_logger->log(
				array(
					'strings'     => serialize( $new_strings_chunk ),
					'response'    => serialize( $response ),
					'lang_source' => $source_language,
					'lang_target' => $target_language,
				)
			);

			/* analyze the response */
			if ( is_array( $response ) && ! is_wp_error( $response ) && isset( $response['response'] ) &&
				isset( $response['response']['code'] ) && $response['response']['code'] === 200 ) {

				$this->machine_translator_logger->count_towards_quota( $new_strings_chunk );

				$translation_response = json_decode( $response['body'] );
				$translations         = array_map(
					function( $item ) {
						return stripslashes( $item->translation );
					},
					$translation_response->translations
				);

				foreach ( $new_strings_chunk as $key => $old_string ) {
					if ( isset( $translations[ $i ] ) ) {
						$translated_strings[ $key ] = $translations[ $i ];
					} else {
						$translated_strings[ $key ] = $old_string;
					}
					$i++;
				}

				if ( $this->machine_translator_logger->quota_exceeded() ) {
					break;
				}
			} else {
				error_log( 'Error on translation: ' . print_r( $response, true ) );
			}
		}
		// will have the same indexes as $new_string or it will be an empty array if something went wrong.
		return $translated_strings;
	}

	private function send_lang_direction_request() {
		$response = wp_remote_get(
			$this->get_api_url() . '/language-directions',
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
					'accept'       => 'text/plain',
					'X-API-KEY'    => $this->get_api_key(),
					'timeout'      => 45,
				),
			)
		);
		return $response;
	}

	/**
	 * Send a test request to verify if the functionality is working
	 */
	public function test_request() {
		return $this->send_lang_direction_request();
	}

	public function credentials_set() {
		return ! empty( $this->get_api_url() ) && ! empty( $this->get_api_key() );
	}

	public function get_api_url() {
		return isset( $this->settings['etm_machine_translation_settings'], $this->settings['etm_machine_translation_settings']['other-mt-url'] ) ? $this->settings['etm_machine_translation_settings']['other-mt-url'] : '';
	}

	public function get_api_key() {
		return isset( $this->settings['etm_machine_translation_settings'], $this->settings['etm_machine_translation_settings']['other-mt-key'] ) ? $this->settings['etm_machine_translation_settings']['other-mt-key'] : '';
	}

	public function get_supported_languages() {
		$response             = $this->send_lang_direction_request();
		$source_language_code = $this->settings['default-language'];
		$source_language      = $this->machine_translation_codes[ $source_language_code ];
		$supported_languages  = array();

		if ( is_array( $response ) && ! is_wp_error( $response ) && isset( $response['response'] ) &&
		isset( $response['response']['code'] ) && $response['response']['code'] === 200 ) {
			$decoded_response = json_decode( $response['body'] );
			foreach ( $decoded_response->languageDirections as $direction ) {
				if ( $direction->srcLang === $source_language ) {
					$supported_languages[] = $direction->srcLang;
					$supported_languages[] = $direction->trgLang;
				}
			}
		}
		return array_values( array_unique( $supported_languages ) );
	}

	public function get_domain_list() {
		$response    = $this->send_lang_direction_request();
		$http_status = wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );

		if ( $http_status != 200 ) {
			error_log( "Error retrieving language directions from MT provider: $body [status: $http_status]" );
		}

		return array(
			'response' => $http_status,
			'body'     => json_decode( $body ),
		);
	}

	public function get_engine_specific_language_codes( $languages ) {
		return $this->etm_languages->get_iso_codes( $languages );
	}

	public function check_api_key_validity() {
		$is_error       = false;
		$return_message = '';

		if ( isset( $this->correct_api_key ) && $this->correct_api_key != null ) {
			return $this->correct_api_key;
		}

		if ( ! $this->credentials_set() ) {
			$is_error       = true;
			$return_message = __( 'Please enter your Custom provider Base URL & API key.', 'etranslation-multilingual' );
		} else {
			$response = $this->test_request();
			$code     = wp_remote_retrieve_response_code( $response );
			if ( 200 !== $code ) {
				$is_error           = true;
				$translate_response = etm_othermt_response_codes( $code );
				$return_message     = $translate_response['message'] ? $translate_response['message'] : __( 'Error on Custom provider HTTP request', 'etranslation-multilingual' );

				error_log( 'Error on Custom provider request: ' . print_r( $response, true ) );
			}
		}
		$this->correct_api_key = array(
			'message' => $return_message,
			'error'   => $is_error,
		);
		return $this->correct_api_key;
	}
}
