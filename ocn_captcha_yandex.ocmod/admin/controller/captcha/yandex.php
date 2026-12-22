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
	private const ROUTE = 'extension/ocn_captcha_yandex/captcha/yandex';
	private const HISTORY_KIND = 'captcha_yandex';
	private const HISTORY_SOURCE = [
		'type' => 'setting',
		'group' => 'captcha_yandex',
		'stores' => false,
		'ignore' => ['captcha_yandex_client_key', 'captcha_yandex_server_key']
	];

	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language(self::ROUTE);
		$this->load->language('extension/ocn_captcha_yandex/kit/settings_history');

		if ($this->user->hasPermission('modify', self::ROUTE)) {
			$this->load->model('extension/ocn_captcha_yandex/kit/setup');
			$this->model_extension_ocn_captcha_yandex_kit_setup->ensure();
		}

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

		$this->load->model('extension/ocn_captcha_yandex/kit/version');
		$data['version_panel'] = $this->model_extension_ocn_captcha_yandex_kit_version->panel(self::ROUTE);
		$data['settings_history_url'] = $this->url->link(self::ROUTE . '.settingsHistory', $token);
		$view = DIR_EXTENSION . 'ocn_captcha_yandex/admin/view/';
		$data['settings_history_revision'] = filemtime($view . 'javascript/kit/settings-history.js');
		$this->document->addStyle('../extension/ocn_captcha_yandex/admin/view/stylesheet/kit/settings-history.css?v=' . filemtime($view . 'stylesheet/kit/settings-history.css'));

		$data['ocn_notice'] = (require DIR_EXTENSION . 'ocn_captcha_yandex/system/library/kit/notice.php')((string)$this->config->get('config_language_admin'));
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

			$this->load->model('extension/ocn_captcha_yandex/kit/settings_history');
			$before = $this->model_extension_ocn_captcha_yandex_kit_settings_history->read(self::HISTORY_KIND, 0, self::HISTORY_SOURCE);
			$this->model_setting_setting->editSetting('captcha_yandex', [
				'captcha_yandex_status'          => $status ? '1' : '0',
				'captcha_yandex_client_key'      => $client_key,
				'captcha_yandex_server_key'      => $server_key,
				'captcha_yandex_invisible'       => !empty($this->request->post['captcha_yandex_invisible']) ? '1' : '0',
				'captcha_yandex_shield_position' => in_array($position, SmartCaptcha::SHIELD_POSITIONS) ? $position : SmartCaptcha::SHIELD_POSITIONS[0],
				'captcha_yandex_fail_open'       => !empty($this->request->post['captcha_yandex_fail_open']) ? '1' : '0'
			]);

			$this->model_extension_ocn_captcha_yandex_kit_settings_history->record(self::HISTORY_KIND, 0, $before, self::HISTORY_SOURCE);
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
			$this->load->model('extension/ocn_captcha_yandex/kit/setup');
			$this->model_extension_ocn_captcha_yandex_kit_setup->install();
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

	public function uninstall(): void {
		if ($this->user->hasPermission('modify', 'extension/captcha')) {
			$this->load->model('extension/ocn_captcha_yandex/kit/setup');
			$this->model_extension_ocn_captcha_yandex_kit_setup->uninstall();
		}
	}

	public function settingsHistory(): void {
		$this->load->model('extension/ocn_captcha_yandex/kit/settings_history');
		// Backups never supply credentials. Retain the keys currently saved on this store.
		$this->load->model('setting/setting');
		$current = $this->model_setting_setting->getSetting(self::HISTORY_SOURCE['group'], 0);
		$keys = array_intersect_key($current, array_flip(self::HISTORY_SOURCE['ignore']));

		$this->model_extension_ocn_captcha_yandex_kit_settings_history->handle(self::HISTORY_KIND, self::HISTORY_SOURCE + [
			'validate' => function (array $data, int $id) use ($keys): array {
				if (!empty($data['captcha_yandex_status'])) {
					if (empty($keys['captcha_yandex_client_key']) || empty($keys['captcha_yandex_server_key']) || $keys['captcha_yandex_client_key'] === $keys['captcha_yandex_server_key']) {
						return [$this->language->get('error_restore_keys')];
					}
				}

				return [];
			},
			'write' => function (array $data, int $id) use ($keys): void {
				$this->model_setting_setting->editSetting(self::HISTORY_SOURCE['group'], $keys + $data, $id);
			}
		]);
	}

	public function release(): void {
		$this->load->model('extension/ocn_captcha_yandex/kit/version');
		$this->model_extension_ocn_captcha_yandex_kit_version->endpoint(self::ROUTE);
	}
}
