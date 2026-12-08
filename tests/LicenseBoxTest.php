<?php

if (! function_exists('esc_attr')) {
    function esc_attr($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_html')) {
    function esc_html($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_html__')) {
    function esc_html__($text, $domain = 'default')
    {
        return esc_html($text);
    }
}

if (! function_exists('esc_url')) {
    function esc_url($url)
    {
        return htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('admin_url')) {
    function admin_url($path = '')
    {
        return 'https://example.test/wp-admin/' . ltrim((string) $path, '/');
    }
}

if (! function_exists('self_admin_url')) {
    function self_admin_url($path = '')
    {
        return 'https://example.test/wp-admin/' . ltrim((string) $path, '/');
    }
}

if (! function_exists('wp_nonce_url')) {
    function wp_nonce_url($actionUrl, $action = -1)
    {
        return $actionUrl . '&_wpnonce=nonce-' . $action;
    }
}

if (! function_exists('wp_create_nonce')) {
    function wp_create_nonce($action)
    {
        return 'nonce-' . $action;
    }
}

if (! function_exists('current_user_can')) {
    function current_user_can($capability)
    {
        return true;
    }
}

require dirname(__DIR__) . '/src/LicenseBoxPolicy.php';
require dirname(__DIR__) . '/src/HubRelease.php';
require dirname(__DIR__) . '/src/HubInstaller.php';
require dirname(__DIR__) . '/src/LicenseBox.php';
require dirname(__DIR__) . '/src/LicenseActions.php';

if (! function_exists('do_action')) {
    function do_action($hook, ...$args)
    {
        $GLOBALS['license_screen_actions'][] = [$hook, $args];
    }
}

use PublishPress\WordPressLicenseScreen\HubInstaller;
use PublishPress\WordPressLicenseScreen\HubRelease;
use PublishPress\WordPressLicenseScreen\LicenseActions;
use PublishPress\WordPressLicenseScreen\LicenseBox;
use PublishPress\WordPressLicenseScreen\LicenseBoxPolicy;

$failed = 0;

function check($condition, $message)
{
    global $failed;

    if ($condition) {
        echo "ok  $message\n";
        return;
    }

    $failed++;
    echo "FAIL $message\n";
}

$policy = new LicenseBoxPolicy();
check($policy->showsKeyField('abc') === true, 'stored key shows the field');
check($policy->showsKeyField('abc', true) === false, 'an active Hub hides the key field');
check($policy->showsKeyField('') === false, 'empty key hides the field');
check($policy->showsKeyField('   ') === false, 'blank key hides the field');
check($policy->acceptsSubmittedKey('abc') === true, 'stored key accepts a replacement');
check($policy->acceptsSubmittedKey('') === false, 'empty key rejects a new key');
check($policy->showsHubInstallMessage(false) === true, 'missing Hub shows the install message');
check($policy->showsHubInstallMessage(true) === false, 'active Hub hides the install message');

$box = new LicenseBox($policy);
$withKey = $box->render([
    'stored_key' => 'secret-key',
    'display_value' => '******key',
    'input_name' => 'license_key',
    'input_id' => 'future_pro_license_key',
    'status' => 'valid',
    'status_label' => 'Activated',
    'plugin_slug' => 'publishpress-future-pro',
    'hub_active' => false,
    'text_domain' => 'publishpress-future-pro',
]);
check(strpos($withKey, 'name="license_key"') !== false, 'stored key renders the input');
check(strpos($withKey, 'secret-key') === false, 'raw key is not rendered');
check(strpos($withKey, 'Install the Hub') !== false, 'stored key still shows Install the Hub');
check(strpos($withKey, '<button type="button"') !== false, 'Install the Hub is a button');
check(strpos($withKey, 'data-slug="publishpress-hub"') !== false, 'the button installs publishpress-hub');
check(strpos($withKey, 'This license key keeps working in this plugin.') !== false, 'a stored key suggests the Hub');
check(strpos($withKey, 'PublishPress Hub is required to activate a new license.') === false, 'a stored key does not require the Hub');
check(
    strpos($withKey, 'This license key keeps working in this plugin.') < strpos($withKey, 'Install the Hub'),
    'the Hub description is above the install button'
);
check(strpos($withKey, '<form') === false, 'the button is not a nested form');
check(strpos($withKey, 'name="publishpress_license_screen_action" value="reset"') !== false, 'a stored key can reset the license');
check(strpos($withKey, 'value="publishpress-future-pro"') !== false, 'reset sends the plugin slug');
check(strpos($withKey, 'name="publishpress_license_screen_action" value="activate"') === false, 'an activated license has no Activate button');

$inactive = $box->render([
    'stored_key' => 'secret-key',
    'display_value' => '******key',
    'status' => 'invalid',
    'status_label' => 'Inactive',
    'plugin_slug' => 'publishpress-future-pro',
    'hub_active' => false,
]);
check(strpos($inactive, 'name="publishpress_license_screen_action" value="activate"') !== false, 'an inactive license can be activated');
check(strpos($inactive, '>Activate the license<') !== false, 'the license button says Activate the license');
check(strpos($inactive, 'name="publishpress_license_screen_action" value="reset"') !== false, 'an inactive license can still be reset');

$installed = HubInstaller::controlHtml('publishpress-future-pro', 'publishpress-hub/publishpress-hub.php');
check(strpos($installed, '>Activate the Hub<') !== false, 'an installed Hub shows Activate the Hub');
check(strpos($installed, 'install-now') === false, 'an installed Hub does not show Install');
check(strpos($installed, 'action=activate') !== false, 'Activate uses the WordPress activation URL');

$licensePage = HubInstaller::licensePageLinkHtml(
    'publishpress-future-pro',
    'https://example.test/wp-admin/admin.php?page=publishpress-hub-plugins-dashboard'
);
check(strpos($licensePage, 'Manage licenses in the Hub') !== false, 'the Hub license link has a label');
check(strpos($licensePage, 'page=publishpress-hub-plugins-dashboard') !== false, 'the link opens the Hub plugins dashboard');
check(strpos($withKey, 'Manage licenses in the Hub') === false, 'a deactivated Hub hides the license link');
check(strpos($withKey, '1.2.0') === false, 'the button does not pin a Hub version');
check(strpos($withKey, 'Activated') !== false, 'status label is rendered');

$withoutKey = $box->render([
    'stored_key' => '',
    'display_value' => '',
    'input_name' => 'license_key',
    'input_id' => 'future_pro_license_key',
    'hub_active' => false,
]);
check(strpos($withoutKey, 'name="license_key"') === false, 'new user has no key input');
check(strpos($withoutKey, 'Install the Hub') !== false, 'new user sees Install the Hub');
check(strpos($withoutKey, 'PublishPress Hub is required to activate a new license.') !== false, 'a new license requires the Hub');
check(strpos($withoutKey, 'This license key keeps working in this plugin.') === false, 'a new user does not see the stored-key suggestion');
check(strpos($withoutKey, 'publishpress_license_screen_action') === false, 'a new user has no license action');

$GLOBALS['license_screen_actions'] = [];
LicenseActions::dispatch([
    'publishpress_license_screen_action' => 'reset',
    'publishpress_license_screen_plugin' => 'PublishPress-Future-Pro',
]);
LicenseActions::dispatch([
    'publishpress_license_screen_action' => 'activate',
    'publishpress_license_screen_plugin' => 'publishpress-pro',
]);
LicenseActions::dispatch([
    'publishpress_license_screen_action' => 'reset',
    'publishpress_license_screen_plugin' => '',
]);
check($GLOBALS['license_screen_actions'][0] === [LicenseActions::RESET, ['publishpress-future-pro']], 'reset fires the reset action with the slug');
check($GLOBALS['license_screen_actions'][1] === [LicenseActions::ACTIVATE, ['publishpress-pro']], 'activate fires the activate action with the slug');
check(count($GLOBALS['license_screen_actions']) === 2, 'an empty slug fires no action');

$hubActive = $box->render([
    'stored_key' => 'secret-key',
    'display_value' => '******key',
    'input_name' => 'license_key',
    'status' => 'valid',
    'hub_active' => true,
]);
check(strpos($hubActive, 'name="license_key"') === false, 'an active Hub hides a licensed key field');
check(strpos($hubActive, 'Install the Hub') === false, 'active Hub does not ask to install the Hub');
check(strpos($hubActive, 'PublishPress Hub manages the license') !== false, 'active Hub explains who manages the license');
check(strpos($hubActive, 'Manage licenses in the Hub') !== false, 'an active Hub shows the license link');

$escaped = $box->render([
    'stored_key' => 'key',
    'display_value' => '"><script>',
    'input_name' => 'license_key',
    'hub_active' => false,
]);
check(strpos($escaped, '<script>') === false, 'display value is escaped');

check(HubRelease::DOWNLOAD_URL === 'https://pkg.publishpress.com/v1/packages/download/publishpress-hub/latest', 'the Hub package URL is the production latest download');
check(strpos(HubRelease::DOWNLOAD_URL, 'github.com') === false, 'the download does not use GitHub');
check(substr(HubRelease::DOWNLOAD_URL, -7) === '/latest', 'the download URL does not pin a version');

if ($failed > 0) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}

echo "all passed\n";
