<?php

namespace PublishPress\WordPressLicenseScreen;

/**
 * Sends the Hub install through the WordPress plugin installer.
 *
 * update.php?action=install-plugin asks plugins_api for a download_link.
 * The filter below answers with the newest GitHub release zip.
 */
class HubInstaller
{
    public const PLUGIN_SLUG = 'publishpress-hub';

    /**
     * @var bool
     */
    private static $registered = false;

    public static function register()
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        add_filter('plugins_api', [self::class, 'filterPluginsApi'], 10, 3);
    }

    /**
     * @param mixed  $result
     * @param string $action
     * @param mixed  $args
     * @return mixed
     */
    public static function filterPluginsApi($result, $action, $args)
    {
        if ($action !== 'plugin_information') {
            return $result;
        }

        $slug = is_object($args) && isset($args->slug) ? (string) $args->slug : '';

        if ($slug !== self::PLUGIN_SLUG) {
            return $result;
        }

        if (function_exists('current_user_can') && ! current_user_can('install_plugins')) {
            return $result;
        }

        $release = (new HubRelease())->latest();

        if ($release === null) {
            if (class_exists('WP_Error')) {
                return new \WP_Error(
                    'publishpress_hub_release',
                    __('The latest PublishPress Hub release could not be found.', 'publishpress-license-screen')
                );
            }

            return $result;
        }

        return (object) [
            'name' => 'PublishPress Hub',
            'slug' => self::PLUGIN_SLUG,
            'version' => $release['version'],
            'download_link' => $release['zip_url'],
            'homepage' => 'https://publishpress.com/hub',
        ];
    }

    /**
     * Install form for users who can install plugins.
     */
    public static function renderButton($textDomain)
    {
        if (function_exists('current_user_can') && ! current_user_can('install_plugins')) {
            return '';
        }

        if (! function_exists('self_admin_url') || ! function_exists('wp_create_nonce')) {
            return '';
        }

        $action = self_admin_url('update.php');
        $nonce = wp_create_nonce('install-plugin_' . self::PLUGIN_SLUG);

        return '<form method="get" class="publishpress-license-screen__hub" action="' . esc_url($action) . '">'
            . '<input type="hidden" name="action" value="install-plugin" />'
            . '<input type="hidden" name="plugin" value="' . esc_attr(self::PLUGIN_SLUG) . '" />'
            . '<input type="hidden" name="_wpnonce" value="' . esc_attr($nonce) . '" />'
            . '<button type="submit" class="button button-primary">'
            . esc_html__('Install the Hub', $textDomain)
            . '</button></form>';
    }
}
