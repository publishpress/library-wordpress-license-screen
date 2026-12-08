<?php

namespace PublishPress\WordPressLicenseScreen;

/**
 * Decides what the license screen shows.
 *
 * A stored key stays in the plugin so current users can keep it.
 * An empty key means a new user. New users install the Hub.
 */
class LicenseBoxPolicy
{
    /**
     * @param string $storedKey Raw stored license key. Empty when the site has no key.
     */
    public function showsKeyField(string $storedKey): bool
    {
        return trim($storedKey) !== '';
    }

    /**
     * A posted key is stored only when the site already has one.
     *
     * @param string $storedKey Raw stored license key.
     */
    public function acceptsSubmittedKey(string $storedKey): bool
    {
        return $this->showsKeyField($storedKey);
    }

    public function showsHubInstallMessage(bool $hubActive): bool
    {
        return ! $hubActive;
    }
}
