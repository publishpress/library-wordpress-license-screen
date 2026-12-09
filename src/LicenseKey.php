<?php

namespace PublishPress\WordPressLicenseScreen;

class LicenseKey
{
    /**
     * Mask every character except the last four.
     *
     * @param string $licenseKey
     * @return string
     */
    public function maskedLicenseKey($licenseKey)
    {
        $licenseKey = (string) $licenseKey;
        $length = strlen($licenseKey);

        if ($length === 0) {
            return '';
        }

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', $length - 4) . substr($licenseKey, -4);
    }

    /**
     * An empty value or the mask keeps the stored key.
     *
     * @param string $storedKey
     * @param string $submitted
     * @return bool
     */
    public function shouldReplaceStoredKey($storedKey, $submitted)
    {
        $submitted = (string) $submitted;

        if ($submitted === '') {
            return false;
        }

        return $submitted !== $this->maskedLicenseKey($storedKey);
    }

    /**
     * Sanitize and validate a submitted key through the EDD license manager.
     * A mask or an empty value keeps the stored key.
     *
     * @param object $licenseManager
     * @param string $storedKey
     * @param string $submitted
     * @param int|string $itemId
     * @param bool $revalidateStored Validate the stored key when the submission does not replace it.
     * @return array{key: string, status: string|null}
     */
    public function applySubmittedKey($licenseManager, $storedKey, $submitted, $itemId, $revalidateStored = true)
    {
        $storedKey = (string) $storedKey;

        if (! $this->shouldReplaceStoredKey($storedKey, $submitted)) {
            $status = null;

            if ($storedKey !== '' && $revalidateStored) {
                $status = $licenseManager->validate_license_key($storedKey, $itemId);
            }

            return [
                'key' => $storedKey,
                'status' => $status,
            ];
        }

        $submitted = $licenseManager->sanitize_license_key((string) $submitted);

        return [
            'key' => $submitted,
            'status' => $licenseManager->validate_license_key($submitted, $itemId),
        ];
    }

    /**
     * Deactivate the stored key through the EDD license manager, then clear it.
     *
     * @param object $licenseManager
     * @param string $storedKey
     * @param int|string $itemId
     * @return array{key: string, status: string}
     */
    public function clearStoredKey($licenseManager, $storedKey, $itemId)
    {
        $storedKey = (string) $storedKey;

        if ($storedKey !== '') {
            $licenseManager->deactivate_license_key($storedKey, $itemId);
        }

        return [
            'key' => '',
            'status' => '',
        ];
    }
}
