<?php

namespace PublishPress\WordPressLicenseScreen;

/**
 * Download location for the current Hub build.
 *
 * The path ends in /latest, so the installer does not look up a version.
 * This host is staging. Replace it with the production package host before release.
 */
class HubRelease
{
    public const DOWNLOAD_URL = 'https://pkg-staging.publishpress.com/v1/packages/download/publishpress-hub/latest';
}
