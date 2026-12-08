<?php

namespace PublishPress\WordPressLicenseScreen;

/**
 * Renders the license box used under Settings > License.
 */
class LicenseBox
{
    /**
     * Product page for the Hub. The install button does not use this URL.
     */
    public const HUB_URL = 'https://publishpress.com/hub';

    /**
     * @var LicenseBoxPolicy
     */
    private $policy;

    public function __construct(?LicenseBoxPolicy $policy = null)
    {
        $this->policy = $policy ?? new LicenseBoxPolicy();
    }

    public function hubIsActive(): bool
    {
        return defined('PUBLISHPRESS_HUB_VERSION');
    }

    /**
     * A posted key is stored only when the site already has one.
     */
    public function acceptsSubmittedKey(string $storedKey): bool
    {
        return $this->policy->acceptsSubmittedKey($storedKey);
    }

    /**
     * The key field is visible only while Hub is inactive and a key is stored.
     */
    public function showsKeyField(string $storedKey): bool
    {
        return $this->policy->showsKeyField($storedKey, $this->hubIsActive());
    }

    /**
     * @param array $args {
     *     @type string $stored_key    Raw stored key. Empty hides the input.
     *     @type string $display_value Masked key shown in the input.
     *     @type string $input_name
     *     @type string $input_id      Wrapper id. The input id is this value plus "_field".
     *     @type string $text_domain
     *     @type string $status        "valid" styles the status as active.
     *     @type string $status_label  Shown only when the key field is shown.
     *     @type string $plugin_slug   Plugin slug sent with reset and activate.
     *     @type bool   $hub_active    Null detects PUBLISHPRESS_HUB_VERSION.
     * }
     */
    public function render(array $args): string
    {
        $storedKey = isset($args['stored_key']) ? (string) $args['stored_key'] : '';
        $displayValue = isset($args['display_value']) ? (string) $args['display_value'] : '';
        $inputName = isset($args['input_name']) ? (string) $args['input_name'] : 'license_key';
        $inputId = isset($args['input_id']) ? (string) $args['input_id'] : 'license_key';
        $textDomain = isset($args['text_domain']) ? (string) $args['text_domain'] : 'publishpress-license-screen';
        $status = isset($args['status']) ? (string) $args['status'] : '';
        $statusLabel = isset($args['status_label']) ? (string) $args['status_label'] : '';
        $pluginSlug = isset($args['plugin_slug']) ? (string) $args['plugin_slug'] : '';
        $hubActive = array_key_exists('hub_active', $args)
            ? (bool) $args['hub_active']
            : $this->hubIsActive();

        $showKey = $this->policy->showsKeyField($storedKey, $hubActive);
        $showHub = $this->policy->showsHubInstallMessage($hubActive);
        $statusClass = $status === 'valid' ? 'valid' : 'invalid';

        self::ensureStyle();

        $html = '<div class="publishpress-license-screen" id="' . esc_attr($inputId) . '">';

        if ($showKey) {
            $html .= '<input type="text" class="regular-text" name="' . esc_attr($inputName) . '" id="'
                . esc_attr($inputId . '_field') . '" value="' . esc_attr($displayValue) . '" />';

            if ($statusLabel !== '') {
                $html .= '<div class="publishpress-license-screen__status publishpress-license-screen__status--'
                    . esc_attr($statusClass) . '">'
                    . esc_html__('Status: ', $textDomain)
                    . '<span>' . esc_html($statusLabel) . '</span></div>';
            }

            $html .= '<p class="description">' . esc_html__(
                'Enter the license key to enable plugin updates. Entering a new key replaces the existing one.',
                $textDomain
            ) . '</p>';

            $html .= self::actionControls($pluginSlug, $textDomain, $status);
        }

        if ($showHub) {
            $html .= HubInstaller::renderButton($textDomain, $showKey);
        } elseif (! $showKey) {
            $html .= '<p class="description">' . esc_html__(
                'PublishPress Hub manages the license for this plugin.',
                $textDomain
            ) . '</p>';
        }

        if ($hubActive) {
            $url = function_exists('admin_url')
                ? admin_url('admin.php?page=' . HubInstaller::LICENSE_PAGE)
                : '';
            $html .= HubInstaller::licensePageLinkHtml($textDomain, $url);
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Reset clears a stored key. Activate saves a key that is not valid yet.
     *
     * @param string $pluginSlug
     * @param string $textDomain
     * @param string $status
     */
    private static function actionControls($pluginSlug, $textDomain, $status)
    {
        if ($pluginSlug === '') {
            return '';
        }

        $html = '<div class="publishpress-license-screen__actions">';
        $html .= '<input type="hidden" name="publishpress_license_screen_plugin" value="'
            . esc_attr($pluginSlug) . '" />';

        if (function_exists('wp_create_nonce')) {
            $html .= '<input type="hidden" name="publishpress_license_screen_nonce" value="'
                . esc_attr(wp_create_nonce('publishpress_license_screen')) . '" />';
        }

        if ($status !== 'valid') {
            $html .= '<button type="submit" class="button button-primary" name="publishpress_license_screen_action" value="activate">'
                . esc_html__('Activate the license', $textDomain)
                . '</button>';
        }

        $html .= '<button type="submit" class="button" name="publishpress_license_screen_action" value="reset">'
            . esc_html__('Reset license', $textDomain)
            . '</button>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Print the license screen stylesheet.
     *
     * The box renders in the admin page body, after the normal style hook.
     * Print the stylesheet there when that hook has already run.
     */
    private static function ensureStyle()
    {
        static $done = false;

        if ($done || ! function_exists('wp_enqueue_style') || ! function_exists('plugins_url')) {
            return;
        }

        $done = true;
        $handle = 'publishpress-license-screen';
        $path = __DIR__ . '/license-screen.css';

        wp_register_style($handle, plugins_url('license-screen.css', __FILE__), [], (string) filemtime($path));
        wp_enqueue_style($handle);

        if (
            function_exists('wp_print_styles')
            && function_exists('did_action')
            && (did_action('admin_print_styles') || did_action('wp_print_styles'))
        ) {
            wp_print_styles($handle);
        }
    }
}
