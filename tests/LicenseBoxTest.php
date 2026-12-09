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

if (! function_exists('esc_attr__')) {
    function esc_attr__($text, $domain = 'default')
    {
        return esc_attr($text);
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
require dirname(__DIR__) . '/src/LicenseKey.php';
require dirname(__DIR__) . '/src/LicenseStore.php';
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
use PublishPress\WordPressLicenseScreen\LicenseKey;
use PublishPress\WordPressLicenseScreen\LicenseBox;
use PublishPress\WordPressLicenseScreen\LicenseStore;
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
    'plugin_slug' => 'publishpress-future-pro',
    'hub_active' => false,
]);
check(strpos($withKey, 'name="license_key"') !== false, 'stored key renders the input');
check(strpos($withKey, 'secret-key') === false, 'raw key is not rendered');
check(strpos($withKey, 'Install the Hub') !== false, 'stored key still shows Install the Hub');
check(strpos($withKey, '<button type="button"') !== false, 'Install the Hub is a button');
check(strpos($withKey, 'data-slug="publishpress-hub"') !== false, 'the button installs publishpress-hub');
check(strpos($withKey, 'This license key keeps working in this plugin.') !== false, 'a stored key suggests the Hub');
check(strpos($withKey, 'Install PublishPress Hub to activate a new license.') === false, 'a stored key does not require the Hub');
check(
    strpos($withKey, 'This license key keeps working in this plugin.') < strpos($withKey, 'Install the Hub'),
    'the Hub description is above the install button'
);
check(strpos($withKey, '<form') === false, 'the button is not a nested form');
check(strpos($withKey, 'name="publishpress_license_screen_action" value="reset"') !== false, 'a stored key can reset the license');
check(strpos($withKey, 'value="publishpress-future-pro"') !== false, 'reset sends the plugin slug');
check(strpos($withKey, 'name="publishpress_license_screen_action" value="activate"') !== false, 'an activated license can replace the key');
check(strpos($withKey, '>Replace and activate the license<') !== false, 'an activated license says Replace and activate the license');
check(strpos($withKey, '>Activate the license<') === false, 'an activated license does not say Activate the license');

$inactive = $box->render([
    'stored_key' => 'secret-key',
    'display_value' => '******key',
    'status' => 'expired',
    'plugin_slug' => 'publishpress-future-pro',
    'hub_active' => false,
]);
check(strpos($inactive, 'Your license key is expired') !== false, 'an expired license shows the library status');
check(strpos($inactive, 'name="publishpress_license_screen_action" value="activate"') !== false, 'an inactive license can be activated');
check(strpos($inactive, '>Activate the license<') !== false, 'the license button says Activate the license');
check(strpos($inactive, 'name="publishpress_license_screen_action" value="reset"') !== false, 'an inactive license can still be reset');

$installed = HubInstaller::controlHtml('publishpress-hub/publishpress-hub.php');
$installedWithKey = HubInstaller::controlHtml('publishpress-hub/publishpress-hub.php', true);
check(strpos($installed, '>Activate the Hub<') !== false, 'an installed Hub shows Activate the Hub');
check(strpos($installedWithKey, 'Activate PublishPress Hub to manage licenses') !== false, 'an installed Hub asks to activate it');
check(strpos($installedWithKey, 'Install PublishPress Hub to manage') === false, 'an installed Hub does not ask to install it');
check(strpos($installed, 'install-now') === false, 'an installed Hub does not show Install');
check(strpos($installed, 'action=activate') !== false, 'Activate uses the WordPress activation URL');

$licensePage = HubInstaller::licensePageLinkHtml(
    'https://example.test/wp-admin/admin.php?page=publishpress-hub-plugins-dashboard'
);
check(strpos($licensePage, 'Manage licenses in the Hub') !== false, 'the Hub license link has a label');
check(strpos($licensePage, 'page=publishpress-hub-plugins-dashboard') !== false, 'the link opens the Hub plugins dashboard');
check(strpos($withKey, 'Manage licenses in the Hub') === false, 'a deactivated Hub hides the license link');
check(strpos($withKey, '1.2.0') === false, 'the button does not pin a Hub version');
check(strpos($withKey, 'Activated') !== false, 'status label is rendered');
check(strpos($withKey, 'publishpress-license-screen--valid') !== false, 'an activated license uses the valid tone');
check(strpos($withKey, 'publishpress-license-screen__key') !== false, 'the key and the status share a row');
check(strpos($withKey, 'aria-label="License key"') !== false, 'the key field has an accessible name');
check(strpos($inactive, 'publishpress-license-screen--invalid') !== false, 'an expired license uses the invalid tone');

$withoutKey = $box->render([
    'stored_key' => '',
    'display_value' => '',
    'input_name' => 'license_key',
    'input_id' => 'future_pro_license_key',
    'hub_active' => false,
]);
check(strpos($withoutKey, 'name="license_key"') === false, 'new user has no key input');
check(strpos($withoutKey, 'Install the Hub') !== false, 'new user sees Install the Hub');
check(strpos($withoutKey, 'Install PublishPress Hub to activate a new license.') !== false, 'a new license requires the Hub');
check(strpos($withoutKey, 'This license key keeps working in this plugin.') === false, 'a new user does not see the stored-key suggestion');
check(strpos($withoutKey, 'publishpress_license_screen_action') === false, 'a new user has no license action');
check(strpos($withoutKey, 'publishpress-license-screen--hub') !== false, 'a screen with no key uses the hub tone');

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

$GLOBALS['license_screen_options'] = (object) [
    'license_key' => 'abcd1234',
    'license_status' => 'valid',
    'display_branding' => 'on',
];
$GLOBALS['license_screen_updated_options'] = null;

if (! function_exists('get_option')) {
    function get_option($name, $default = false)
    {
        if ($name === 'multiple_authors_multiple_authors_options') {
            return $GLOBALS['license_screen_options'];
        }

        return $default;
    }
}

if (! function_exists('update_option')) {
    function update_option($name, $value)
    {
        if ($name === 'multiple_authors_multiple_authors_options') {
            $GLOBALS['license_screen_updated_options'] = $value;
        }

        return true;
    }
}

$licenseManager = new class {
    public $deactivated = false;

    public function deactivate_license_key($key, $itemId)
    {
        $this->deactivated = $key === 'abcd1234' && $itemId === '7203';

        return 'valid';
    }
};

LicenseStore::register([
    'plugin_slug' => 'publishpress-authors-pro',
    'option_name' => 'multiple_authors_multiple_authors_options',
    'key_field' => 'license_key',
    'status_field' => 'license_status',
    'license_manager' => $licenseManager,
    'item_id' => '7203',
]);
LicenseActions::dispatch([
    'publishpress_license_screen_action' => 'reset',
    'publishpress_license_screen_plugin' => 'publishpress-authors-pro',
]);
check($licenseManager->deactivated === true, 'reset deactivates the stored key');
check($GLOBALS['license_screen_updated_options']->license_key === '', 'reset clears the key field');
check($GLOBALS['license_screen_updated_options']->license_status === '', 'reset clears the status field');
check($GLOBALS['license_screen_updated_options']->display_branding === 'on', 'reset keeps the other option fields');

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
check(strpos($escaped, '"><script>') === false, 'display value is escaped');
check(strpos($escaped, 'value="&quot;&gt;&lt;script&gt;"') !== false, 'the display value stays in the attribute');

$licenseKey = new LicenseKey();
$storedLicense = 'abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789';
$postedMask = $licenseKey->maskedLicenseKey($storedLicense);
check($licenseKey->isMaskedSubmission($storedLicense, $postedMask) === true, 'the full mask is the stored key');
check($licenseKey->shouldReplaceStoredKey($storedLicense, $postedMask) === false, 'a posted mask does not replace the stored key');
check($licenseKey->isMaskedSubmission($storedLicense, substr($storedLicense, -4)) === true, 'the visible suffix of a mask is the stored key');
check($licenseKey->shouldReplaceStoredKey($storedLicense, 'ffff1111ffff2222ffff3333ffff4444ffff5555ffff6666ffff7777ffff8888') === true, 'a different full key replaces the stored key');

check(HubRelease::DOWNLOAD_URL === 'https://pkg.publishpress.com/v1/packages/download/publishpress-hub/latest', 'the Hub package URL is the production latest download');
check(strpos(HubRelease::DOWNLOAD_URL, 'github.com') === false, 'the download does not use GitHub');
check(substr(HubRelease::DOWNLOAD_URL, -7) === '/latest', 'the download URL does not pin a version');

if ($failed > 0) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}

echo "all passed\n";
