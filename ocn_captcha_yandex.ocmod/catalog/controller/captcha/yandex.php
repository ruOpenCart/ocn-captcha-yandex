<?php
namespace Opencart\Catalog\Controller\Extension\OcnCaptchaYandex\Captcha;

use Opencart\System\Library\Extension\OcnCaptchaYandex\SmartCaptcha;

/**
 * Class Yandex
 *
 * Yandex SmartCaptcha in the forms of the store. The widget puts its token into the hidden
 * field smart-token of the form, the form sends it with the rest; validate() checks it at
 * the service.
 *
 * @package Opencart\Catalog\Controller\Extension\OcnCaptchaYandex\Captcha
 */
class Yandex extends \Opencart\System\Engine\Controller {
	/**
	 * The widget of a form.
	 *
	 * @return string
	 */
	public function index(): string {
		// Without the client key the widget cannot start, and validate() lets the form pass.
		if ((string)$this->config->get('captcha_yandex_client_key') === '') {
			return '';
		}

		$this->load->language('extension/ocn_captcha_yandex/captcha/yandex');

		$position = (string)$this->config->get('captcha_yandex_shield_position');

		$data['id'] = 'captcha-yandex-' . oc_token(8);
		$data['client_key'] = (string)$this->config->get('captcha_yandex_client_key');
		$data['language'] = SmartCaptcha::language((string)$this->config->get('config_language'));
		$data['invisible'] = (int)$this->config->get('captcha_yandex_invisible');
		$data['shield_position'] = in_array($position, SmartCaptcha::SHIELD_POSITIONS) ? $position : SmartCaptcha::SHIELD_POSITIONS[0];
		$data['script'] = SmartCaptcha::SCRIPT;

		return $this->load->view('extension/ocn_captcha_yandex/captcha/yandex', $data);
	}

	/**
	 * Checks the token of the form.
	 *
	 * @return string the error, empty if the visitor passed
	 */
	public function validate(): string {
		// The extension has no keys yet: there is no widget on the form, so there is no token to wait for.
		if ((string)$this->config->get('captcha_yandex_client_key') === '') {
			return '';
		}

		$this->load->language('extension/ocn_captcha_yandex/captcha/yandex');

		$token = trim((string)($this->request->post['smart-token'] ?? ''));

		if ($token === '') {
			return $this->language->get('error_captcha');
		}

		$result = SmartCaptcha::validate((string)$this->config->get('captcha_yandex_server_key'), $token, (string)($this->request->server['REMOTE_ADDR'] ?? ''));

		if ($result['code'] == 200 && $result['status'] == 'ok') {
			return '';
		}

		if ($result['code'] == 200 && $result['status'] == 'failed') {
			// An empty message is a robot, "Invalid or expired Token" an old or used token.
			if ($result['message'] !== '') {
				return $this->language->get('error_expired');
			}

			return $this->language->get('error_captcha');
		}

		// No answer: no connection, a wrong key (403), a failure of the service.
		$this->log->write('Yandex SmartCaptcha: ' . ($result['error'] !== '' ? $result['error'] : 'HTTP ' . $result['code'] . ($result['message'] !== '' ? ' ' . $result['message'] : '')));

		return $this->config->get('captcha_yandex_fail_open') ? '' : $this->language->get('error_service');
	}
}
