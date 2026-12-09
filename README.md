# publishpress/wordpress-license-screen

Shared license box for PublishPress Pro plugins. Each plugin keeps its own stored key, nonce, and EDD validation. This library renders the box, prints its stylesheet, and decides whether a new key can be saved.

## Behavior

- A stored key shows the key field while Hub is inactive. The user can replace that key. An active Hub hides the field.
- An empty key hides the field. A new user cannot save a key in the plugin. The Hub prompt says the Hub is required.
- The box shows an Install the Hub button when `PUBLISHPRESS_HUB_VERSION` is not defined. The button installs the current Hub package through the WordPress plugin installer. The download URL is `HubRelease::DOWNLOAD_URL`.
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
]);

if (! $box->acceptsSubmittedKey($storedKey)) {
    return;
}
```

Place the box on the plugin Settings screen, on a tab named License.

The package loads through the version loader. Composer includes `src/include.php`. That file registers this copy. On `plugins_loaded`, the newest copy loads `src/autoload.php`.

Screen strings use the text domain `publishpress-wordpress-license-screen`. `src/autoload.php` loads `languages/publishpress-wordpress-license-screen-{locale}.mo`. Generate the catalog with `composer translate:pot`.

Future Pro is the first consumer. Other plugins still render `PublishPress\WordPressEDDLicense\Setting\Field\License_key` until they switch to this library.
