<?php
namespace Opencart\Admin\Controller\Extension\OcnCaptchaYandex\Captcha;

use Opencart\System\Library\Extension\OcnCaptchaYandex\SmartCaptcha;

/**
 * Class Yandex
 *
 * Yandex SmartCaptcha (Extensions > Captcha): keys of the captcha of Yandex Cloud, the widget
 * or the invisible check, what the forms do when the service does not answer.
 *
 * @package Opencart\Admin\Controller\Extension\OcnCaptchaYandex\Captcha
 */
class Yandex extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/ocn_captcha_yandex/captcha/yandex');

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', $token)
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', $token . '&type=captcha')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/ocn_captcha_yandex/captcha/yandex', $token)
		];

		$data['save'] = $this->url->link('extension/ocn_captcha_yandex/captcha/yandex.save', $token);
		$data['back'] = $this->url->link('marketplace/extension', $token . '&type=captcha');

		$data['captcha_yandex_status'] = $this->config->get('captcha_yandex_status');
		$data['captcha_yandex_client_key'] = (string)$this->config->get('captcha_yandex_client_key');
		$data['captcha_yandex_server_key'] = (string)$this->config->get('captcha_yandex_server_key');
		$data['captcha_yandex_invisible'] = (int)$this->config->get('captcha_yandex_invisible');
		$data['captcha_yandex_shield_position'] = (string)$this->config->get('captcha_yandex_shield_position') ?: SmartCaptcha::SHIELD_POSITIONS[0];
		$data['captcha_yandex_fail_open'] = $this->config->get('captcha_yandex_fail_open') === null ? 1 : (int)$this->config->get('captcha_yandex_fail_open');

		$data['shield_positions'] = [];

		foreach (SmartCaptcha::SHIELD_POSITIONS as $position) {
			$data['shield_positions'][] = [
				'value' => $position,
				'text'  => $this->language->get('text_' . str_replace('-', '_', $position))
			];
		}

		// The forms ask the captcha of the store settings, on the pages chosen there.
		$data['selected'] = $this->config->get('config_captcha') == 'yandex';
		$data['text_selected'] = sprintf($this->language->get($data['selected'] ? 'text_pages' : 'text_select'), $this->url->link('setting/setting', $token));

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/ocn_captcha_yandex/captcha/yandex', $data));
	}

	/**
	 * Save. The key of the server of an enabled captcha is checked by the service: a wrong key
	 * would let every form through.
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('extension/ocn_captcha_yandex/captcha/yandex');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/ocn_captcha_yandex/captcha/yandex')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$status = !empty($this->request->post['captcha_yandex_status']);
		$client_key = trim((string)($this->request->post['captcha_yandex_client_key'] ?? ''));
		$server_key = trim((string)($this->request->post['captcha_yandex_server_key'] ?? ''));

		if ($status && $client_key === '') {
			$json['error']['client_key'] = $this->language->get('error_client_key');
		}

		if ($status && $server_key === '') {
			$json['error']['server_key'] = $this->language->get('error_server_key');
		}

		if ($client_key !== '' && $client_key === $server_key) {
			$json['error']['server_key'] = $this->language->get('error_same_key');
		}

		$warning = '';

		if (!$json && $status) {
			// A token that is not one: a right key gets "Invalid or expired Token", a wrong one 403.
			$result = SmartCaptcha::validate($server_key, 'ocn-key-check', '', 5);

			if ($result['code'] == 403 || str_starts_with($result['message'], 'Authentication failed')) {
				$json['error']['server_key'] = $this->language->get('error_server_key_wrong');
			} elseif ($result['status'] === '') {
				$warning = ' ' . sprintf($this->language->get('text_unchecked'), htmlspecialchars($result['error'] ?: 'HTTP ' . $result['code'], ENT_QUOTES, 'UTF-8'));
			}
		}

		if (!$json) {
			$position = (string)($this->request->post['captcha_yandex_shield_position'] ?? '');

			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('captcha_yandex', [
				'captcha_yandex_status'          => $status ? '1' : '0',
				'captcha_yandex_client_key'      => $client_key,
				'captcha_yandex_server_key'      => $server_key,
				'captcha_yandex_invisible'       => !empty($this->request->post['captcha_yandex_invisible']) ? '1' : '0',
				'captcha_yandex_shield_position' => in_array($position, SmartCaptcha::SHIELD_POSITIONS) ? $position : SmartCaptcha::SHIELD_POSITIONS[0],
				'captcha_yandex_fail_open'       => !empty($this->request->post['captcha_yandex_fail_open']) ? '1' : '0'
			]);

			$json['success'] = $this->language->get('text_success') . $warning;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Install: the settings by default, the captcha is off until its keys are given.
	 *
	 * @return void
	 */
	public function install(): void {
		if ($this->user->hasPermission('modify', 'extension/captcha')) {
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('captcha_yandex', [
				'captcha_yandex_status'          => '0',
				'captcha_yandex_client_key'      => '',
				'captcha_yandex_server_key'      => '',
				'captcha_yandex_invisible'       => '0',
				'captcha_yandex_shield_position' => SmartCaptcha::SHIELD_POSITIONS[0],
				'captcha_yandex_fail_open'       => '1'
			]);
		}
	}
}
