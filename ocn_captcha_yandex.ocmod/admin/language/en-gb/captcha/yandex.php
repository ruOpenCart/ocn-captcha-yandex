<?php
// Heading
$_['heading_title']          = 'OCN: Yandex SmartCaptcha';

// Text
$_['text_extension']         = 'Extensions';
$_['text_success']           = 'Success: You have modified Yandex SmartCaptcha!';
$_['text_edit']              = 'Edit Yandex SmartCaptcha';
$_['text_select']            = 'The forms of the store ask another captcha or none. Enable SmartCaptcha here and save, then choose "Yandex SmartCaptcha" in the Captcha field and tick its pages: <a href="%s">System > Settings</a>, the store, the Option tab, Captcha.';
$_['text_pages']             = 'SmartCaptcha is the captcha of the store. The pages that ask it (register, reviews, comments, contact, returns) are chosen in <a href="%s">System > Settings</a>, the store, the Option tab, Captcha.';
$_['text_unchecked']         = 'The server key is not checked, SmartCaptcha did not answer: %s.';
$_['text_bottom_right']      = 'Bottom right';
$_['text_center_right']      = 'Center right';
$_['text_top_right']         = 'Top right';
$_['text_bottom_left']       = 'Bottom left';
$_['text_center_left']       = 'Center left';
$_['text_top_left']          = 'Top left';
$_['text_info']              = 'The keys come from Yandex Cloud: the console, SmartCaptcha, Create captcha. Add the domain of the store to the sites of the captcha, or the widget does not show on it. A form sends a token, the server of the store checks it at SmartCaptcha (https://smartcaptcha.cloud.yandex.ru/validate) with the certificate checked and the IP of the visitor. A token lives 5 minutes and is checked once: the widget is reset after each send of a form.';

// Entry
$_['entry_status']           = 'Status';
$_['entry_client_key']       = 'Client key';
$_['entry_server_key']       = 'Server key';
$_['entry_invisible']        = 'Invisible captcha';
$_['entry_shield_position']  = 'Data processing notice';
$_['entry_fail_open']        = 'Let forms through if SmartCaptcha does not answer';

// Help
$_['help_keys']              = 'Both keys are on the page of the captcha in the Yandex Cloud console, the Overview tab. The client key is seen by visitors in the page, the server key is a secret. The server key is checked on save.';
$_['help_invisible']         = 'No "I am not a robot" button: the check starts when the form is sent, a task is shown only to visitors SmartCaptcha finds suspicious.';
$_['help_shield_position']   = 'The invisible captcha shows a notice with a link to the data processing terms of SmartCaptcha in a corner of the page. It cannot be hidden: visitors have to be told about it.';
$_['help_fail_open']         = 'If the server of the store gets no answer from SmartCaptcha (no connection, a failure of the service), the form goes through unchecked, as Yandex advises, so that customers are not stuck. Turn it off if keeping spam out matters more. Each such case goes to the error log.';

// Error
$_['error_permission']       = 'Warning: You do not have permission to modify Yandex SmartCaptcha!';
$_['error_client_key']       = 'Client key required!';
$_['error_server_key']       = 'Server key required!';
$_['error_same_key']         = 'The server key is the client key: they are different keys!';
$_['error_server_key_wrong'] = 'SmartCaptcha does not accept this server key!';
$_['tab_version'] = 'Version';
$_['tab_general'] = 'General';
$_['error_restore_keys'] = 'Save the connection keys in settings before enabling this extension.';
$_['text_history_keys'] = 'History and backups exclude connection keys. Restoring a backup keeps the current keys.';
