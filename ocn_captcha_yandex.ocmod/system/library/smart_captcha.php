<?php
namespace Opencart\System\Library\Extension\OcnCaptchaYandex;
/**
 * Class SmartCaptcha
 *
 * Check of a token of Yandex SmartCaptcha by the server of the service.
 *
 * @package Opencart\System\Library\Extension\OcnCaptchaYandex
 */
class SmartCaptcha {
	/**
	 * Check of a token: POST secret, token, ip.
	 */
	public const URL = 'https://smartcaptcha.cloud.yandex.ru/validate';

	/**
	 * Script of the widget, rendered by the page.
	 */
	public const SCRIPT = 'https://smartcaptcha.cloud.yandex.ru/captcha.js';

	/**
	 * Languages of the widget.
	 */
	public const LANGUAGES = ['ru', 'en', 'be', 'kk', 'tt', 'uk', 'uz', 'tr'];

	/**
	 * Places of the notice about the data processing for the invisible captcha.
	 */
	public const SHIELD_POSITIONS = ['bottom-right', 'center-right', 'top-right', 'bottom-left', 'center-left', 'top-left'];

	/**
	 * Checks a token. A token is checked once and lives 5 minutes.
	 *
	 * The service answers 200 with status ok or failed: failed with an empty message is a robot,
	 * with a message a bad request (an old or used token). A wrong key gets 403 with
	 * "Authentication failed". Anything else (no connection, another code, not JSON) is no
	 * answer: status is empty.
	 *
	 * @param string $secret  key of the server
	 * @param string $token   value of smart-token of the form
	 * @param string $ip      address of the visitor
	 * @param int    $timeout seconds
	 *
	 * @return array{status: string, message: string, host: string, code: int, error: string}
	 */
	public static function validate(string $secret, string $token, string $ip = '', int $timeout = 3): array {
		$curl = curl_init(self::URL);

		curl_setopt_array($curl, [
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => http_build_query(['secret' => $secret, 'token' => $token, 'ip' => $ip]),
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_CONNECTTIMEOUT => min(2, $timeout),
			CURLOPT_TIMEOUT        => $timeout,
			CURLOPT_USERAGENT      => 'OpenCart/' . VERSION
		]);

		$response = curl_exec($curl);
		$error = $response === false ? curl_error($curl) : '';
		$code = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);

		unset($curl);

		$json = is_string($response) ? json_decode($response, true) : null;

		if (!is_array($json) || !isset($json['status'])) {
			return ['status' => '', 'message' => $response === false ? '' : mb_substr(trim(strip_tags((string)$response)), 0, 200), 'host' => '', 'code' => $code, 'error' => $error];
		}

		return [
			'status'  => in_array($json['status'], ['ok', 'failed'], true) ? $json['status'] : '',
			'message' => (string)($json['message'] ?? ''),
			'host'    => (string)($json['host'] ?? ''),
			'code'    => $code,
			'error'   => $error
		];
	}

	/**
	 * Language of the widget for a language of the store: ru-ru gives ru, a language the
	 * widget has not gives en.
	 *
	 * @param string $code
	 *
	 * @return string
	 */
	public static function language(string $code): string {
		$language = strtolower(substr($code, 0, 2));

		return in_array($language, self::LANGUAGES) ? $language : 'en';
	}
}
