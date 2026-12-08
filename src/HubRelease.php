<?php

namespace PublishPress\WordPressLicenseScreen;

/**
 * Finds the newest published Hub release.
 *
 * The package server requires a download token. The Hub GitHub repository is
 * public, and each release uploads a built zip. This class reads
 * /releases/latest so the installed build is never pinned to one version.
 */
class HubRelease
{
    public const LATEST_RELEASE_URL = 'https://api.github.com/repos/publishpress/publishpress-hub/releases/latest';

    /**
     * @return array{version: string, zip_url: string}|null
     */
    public function latest()
    {
        if (! function_exists('wp_remote_get')) {
            return null;
        }

        $response = wp_remote_get(
            self::LATEST_RELEASE_URL,
            [
                'timeout' => 15,
                'headers' => [
                    'Accept' => 'application/vnd.github+json',
                    'User-Agent' => 'PublishPress-License-Screen',
                ],
            ]
        );

        if (is_wp_error($response)) {
            return null;
        }

        $code = (int) wp_remote_retrieve_response_code($response);

        if ($code !== 200) {
            return null;
        }

        $payload = json_decode((string) wp_remote_retrieve_body($response), true);

        if (! is_array($payload)) {
            return null;
        }

        return self::zipFromReleasePayload($payload);
    }

    /**
     * @param array $payload GitHub release JSON.
     * @return array{version: string, zip_url: string}|null
     */
    public static function zipFromReleasePayload(array $payload)
    {
        $version = isset($payload['tag_name']) ? ltrim((string) $payload['tag_name'], 'vV') : '';
        $assets = isset($payload['assets']) && is_array($payload['assets']) ? $payload['assets'] : [];

        foreach ($assets as $asset) {
            if (! is_array($asset)) {
                continue;
            }

            $name = isset($asset['name']) ? (string) $asset['name'] : '';
            $url = isset($asset['browser_download_url']) ? (string) $asset['browser_download_url'] : '';

            if ($url === '' || substr($name, -4) !== '.zip') {
                continue;
            }

            return [
                'version' => $version,
                'zip_url' => $url,
            ];
        }

        return null;
    }
}
