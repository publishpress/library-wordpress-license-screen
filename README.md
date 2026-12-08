# publishpress/wordpress-license-screen

Shared license box for PublishPress Pro plugins. Each plugin keeps its own stored key, nonce, and EDD validation. This library renders the box and decides whether a new key can be saved.

## Behavior

- A stored key shows the key field. The user can replace that key.
- An empty key hides the field. A new user cannot save a key in the plugin.
- The box shows an Install the Hub button when `PUBLISHPRESS_HUB_VERSION` is not defined. The button installs the current Hub package through the WordPress plugin installer. `HubRelease::DOWNLOAD_URL` is the staging package URL. Replace that host with production before release.
- When the Hub is active and the plugin has no key, the box says the Hub manages the license.

Call `acceptsSubmittedKey()` before you store a posted key.

```php
$box = new \PublishPress\WordPressLicenseScreen\LicenseBox();

echo $box->render([
    'stored_key' => $storedKey,
    'display_value' => $maskedKey,
    'input_name' => 'license_key',
    'input_id' => 'plugin_license_key',
    'status' => $status === 'valid' ? 'valid' : 'invalid',
    'status_label' => $statusLabel,
    'text_domain' => 'your-plugin-text-domain',
]);

if (! $box->acceptsSubmittedKey($storedKey)) {
    return;
}
```

Place the box on the plugin Settings screen, on a tab named License.

Future Pro is the first consumer. Other plugins still render `PublishPress\WordPressEDDLicense\Setting\Field\License_key` until they switch to this library.
