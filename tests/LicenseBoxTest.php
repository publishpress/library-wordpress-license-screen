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

require dirname(__DIR__) . '/src/LicenseBoxPolicy.php';
require dirname(__DIR__) . '/src/LicenseBox.php';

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
    'hub_active' => false,
    'text_domain' => 'publishpress-future-pro',
]);
check(strpos($withKey, 'name="license_key"') !== false, 'stored key renders the input');
check(strpos($withKey, 'secret-key') === false, 'raw key is not rendered');
check(strpos($withKey, 'Install the Hub') !== false, 'stored key still shows Install the Hub');
check(strpos($withKey, 'https://publishpress.com/hub') !== false, 'Hub link points at publishpress.com/hub');
check(strpos($withKey, 'Activated') !== false, 'status label is rendered');

$withoutKey = $box->render([
    'stored_key' => '',
    'display_value' => '',
    'input_name' => 'license_key',
    'input_id' => 'future_pro_license_key',
    'hub_active' => false,
]);
check(strpos($withoutKey, '<input') === false, 'new user has no key input');
check(strpos($withoutKey, 'Install the Hub') !== false, 'new user sees Install the Hub');

$hubActive = $box->render([
    'stored_key' => '',
    'hub_active' => true,
]);
check(strpos($hubActive, 'Install the Hub') === false, 'active Hub does not ask to install the Hub');
check(strpos($hubActive, 'PublishPress Hub manages the license') !== false, 'active Hub explains who manages the license');

$escaped = $box->render([
    'stored_key' => 'key',
    'display_value' => '"><script>',
    'input_name' => 'license_key',
    'hub_active' => true,
]);
check(strpos($escaped, '<script>') === false, 'display value is escaped');

if ($failed > 0) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}

echo "all passed\n";
