<?php

/**
 * Service class for communicating with the eTranslation service API.
 */
class eTranslation_Service
{
	/**
	 * The eTranslation service username.
	 *
	 * @var string
	 */
	private $username;

	/**
	 * The eTranslation service password.
	 *
	 * @var string
	 */
	private $password;

	/**
	 * Whether to use CURL client instead of WordPress HTTP API.
	 *
	 * @var bool
	 */
	private $use_curl_client;

	/**
	 * The base URL for the eTranslation service API.
	 *
	 * @var string
	 */
	static $api_url = 'https://language-tools.ec.europa.eu/etranslation/api/';

	/**
	 * Constructor for the eTranslation_Service class.
	 *
	 * @param string $username The eTranslation service username.
	 * @param string $password The eTranslation service password.
	 * @param bool   $settings Plugin settings.
	 */
	public function __construct($username, $password, $settings)
	{
		$this->username = $username;
		$this->password = $password;
		$this->use_curl_client = 'no' !== $settings['etm_advanced_settings']['etranslation_use_curl_client'];
	}

	/**
	 * Sends a translation document request to the eTranslation service.
	 *
	 * @param string $sourceLanguage The source language code.
	 * @param string $targetLanguage The target language code.
	 * @param string $content The content to be translated.
	 * @param string $domain The translation domain (default is 'GEN').
	 * @param string $id The ID of the translation request (optional).
	 * @return array An array with the response status and body.
	 */
	public function send_translate_document_request($sourceLanguage, $targetLanguage, $content, $domain = 'GEN', $id = '')
	{
		$translationRequest = array(
			'documentToTranslate' => array(
				'document' => $this->string_to_base64_data($content)
			),
			'sourceLanguage' => strtoupper($sourceLanguage),
			'targetLanguages' => array(
				strtoupper($targetLanguage),
			),
			'notifications' => array(
				'failure' => array(
					'http' => get_rest_url() . 'etranslation/v1/error_callback/' . $id
				)
			),
			'callerInformation' => array(
				'username' => $this->username,
			),
			'deliveries' => array(
				'http' => get_rest_url() . 'etranslation/v1/document/destination/' . $id
			),
			'domain' => $domain,
		);

		$post = json_encode($translationRequest);
		$response = $this->send_etranslation_request(
			self::$api_url . 'askTranslate',
			'POST',
			$post,
			array(
				'Content-Type' => 'application/json',
				'Content-Length' => strlen($post),
			)
		);

		$http_status = $response['response'];
		$body = $response['body'];
		$data = json_decode($body, true);

		if ($http_status !== 200) {
			$message = $data['errorMessage'] ?? $body;
			error_log("Invalid response from eTranslation: [status: $http_status, message: $message]. Please recheck your credentials or try again later!");
		}

		return array(
			'response' => $http_status,
			'body' => $body,
		);
	}

	/**
	 * Sends a domain request to the eTranslation service.
	 *
	 * @return array An array with the response status and body.
	 */
	public function send_domain_request()
	{
		return $this->send_etranslation_request(self::$api_url . 'getDomains', 'GET');
	}

	/**
	 * Retrieves the available domain language pairs from the eTranslation service.
	 *
	 * @return array An array with the response status and body.
	 */
	public function get_available_domain_language_pairs()
	{
		$response = $this->send_domain_request();
		$http_status = $response['response'];
		$body = $response['body'];

		if ($http_status !== 200) {
			error_log("Error retrieving domains from eTranslation: $body [status: $http_status]. Please recheck your credentials or try again later!");
		}

		return array(
			'response' => $http_status,
			'body' => json_decode($body),
		);
	}

	/**
	 * Converts a string to base64 data format.
	 *
	 * @param string $string The input string.
	 * @return array An array containing base64 content, format, and filename.
	 */
	private function string_to_base64_data($string)
	{
		$base64_string = base64_encode($string);
		return array(
			'content' => $base64_string,
			'format' => 'xml',
			'filename' => 'translateMe',
		);
	}
	/**
	 * Sends an eTranslation request with Digest authentication.
	 *
	 * @param string      $url The URL of the request.
	 * @param string      $method The HTTP method (GET or POST).
	 * @param string|null $body The request body (optional).
	 * @param array       $headers The request headers (optional).
	 * @return mixed The WP_Error object on failure, or the response object on success.
	 */
	private function send_etranslation_request($url, $method, $body = null, $headers = array())
	{
		if ($this->use_curl_client) {
			return $this->send_etranslation_curl_request($url, $method, $body, $headers);
		}

		$auth_value = base64_encode("$this->username:$this->password");
		if ($auth_value) {
			$headers['Authorization'] = 'Basic ' . $auth_value;
			$args = array(
				'method' => $method,
				'sslverify' => false,
				'redirects' => 5,
				'headers' => $headers,
			);
			if ($body) {
				$args['body'] = $body;
			}
			$response = wp_remote_request($url, $args);
			return array(
				'body' => wp_remote_retrieve_body($response),
				'response' => wp_remote_retrieve_response_code($response),
				'error' => is_wp_error($response) ? $response->get_error_message() : null,
				'raw' => $response,
				'client' => 'WordPress HTTP API',
			);
		} else {
			$status = 401;
			return array(
				'body' => '',
				'response' => $status,
				'error' => new WP_Error($status, 'Failed to retrieve digest auth header'),
				'raw' => '',
				'client' => 'WordPress HTTP API',
			);
		}
	}

	/**
	 * Sends eTranslation request using cURL. Avoids cURL error:0A000126 that occurs using WordPress HTTP API, cURL < 7.88.1 & OpenSSL 3
	 *
	 * @param string $url URL.
	 * @param string $method Method.
	 * @param string $body Body.
	 * @param array  $headers Headers.
	 * @return array
	 */
	private function send_etranslation_curl_request($url, $method, $body = null, $headers = array())
	{
		$client = curl_init($url);

		curl_setopt($client, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($client, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
		curl_setopt($client, CURLOPT_USERPWD, $this->username . ':' . $this->password);
		curl_setopt($client, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($client, CURLOPT_FOLLOWLOCATION, true);

		$header_arr = array();
		foreach ($headers as $key => $value) {
			$header_arr[] = $key . ': ' . $value;
		}
		curl_setopt($client, CURLOPT_HTTPHEADER, $header_arr);

		if ('POST' === $method) {
			curl_setopt($client, CURLOPT_POST, 1);
			curl_setopt($client, CURLOPT_POSTFIELDS, $body);
		}

		$response = curl_exec($client);
		$http_status = curl_getinfo($client, CURLINFO_RESPONSE_CODE);
		$error = curl_error($client);
		curl_close($client);

		return array(
			'body' => $response,
			'response' => $http_status,
			'error' => $error,
			'raw' => $response,
			'client' => 'cURL',
		);
	}



}
