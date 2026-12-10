The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

[Unreleased]

[1.0.10] - 10 Dec, 2026

- Fixed: A syntax error in the license box script. #1

[1.0.9] - 9 Dec, 2026

- Changed: WPDK settings pages hide the field title beside the license card. The section title stays visible. The card uses the full content width.

[1.0.8] - 9 Dec, 2026

- Changed: The license box is a card that fills the settings row. The key and the status sit on one row. The status uses a colored badge. The Hub prompt uses a purple panel.
- Changed: The settings-row label beside the box is hidden. The key field keeps an accessible name.
- Changed: A site with no license key sees "Install PublishPress Hub to activate a new license." That prompt uses the same Hub panel as a site that already has a key.
- Changed: An installed, inactive Hub says "Activate PublishPress Hub to manage licenses" when the plugin already has a key.
- Changed: A valid license still shows the activate action. The button says "Replace and activate the license".

[1.0.7] - 8 Dec, 2026

- Added: Translations for the license screen.

[1.0.6] - 8 Dec, 2026

- Added: `LicenseKey` masks a key, keeps the stored key when the posted value is empty or the mask, and calls the EDD library to validate or deactivate it. The plugin stores the result.
- Changed: Screen strings use the text domain `publishpress-wordpress-license-screen`. The library loads its own translations.
- Changed: The library labels the license status. Plugins pass the status code.
- Added: `LicenseStore` resets a license when the plugin registers its option name, key field, and status field. Other fields on that option stay.
- Fixed: A posted mask, or only the visible end of that mask, keeps the stored license key.

[1.0.5] - 8 Dec, 2026

- Changed: The library loads through the version loader. The newest copy on the site is the one that runs.

[1.0.4] - 8 Dec, 2026

- Changed: A stored license key keeps working in the plugin. The Hub prompt on that screen is a suggestion. A site with no key still requires the Hub for a new license.
- Changed: The license screen ships its own stylesheet. Plugins do not style the box.
- Added: Reset license fires publishpress_license_screen_reset with the plugin slug. The plugin clears its own key.
- Added: Activate shows when a stored license is not valid. It fires publishpress_license_screen_activate with the plugin slug. The plugin saves its own key.
- Changed: An active Hub hides the license key field. The field shows only while Hub is inactive and a key is stored.
- Changed: The license button label is "Activate the license". The Hub button label is "Activate the Hub".

[1.0.3] - 8 Dec, 2026

- Changed: Install the Hub downloads the current package from the production package server.

[1.0.2] - 8 Dec, 2026

- Changed: Install the Hub downloads the current package from the PublishPress package server. The URL is the staging host.
- Changed: The install runs on the same page and shows progress.
- Changed: An installed, inactive Hub shows Activate instead of Install.
- Added: An active Hub shows a link to manage licenses in the Hub. A deactivated Hub does not show that link.
- Changed: The Hub description is above the install button.

[1.0.1] - 8 Dec, 2026

- Changed: Install the Hub is a button. It installs the newest Hub release through the WordPress plugin installer.

[1.0.0] - 8 Dec, 2026

- Added: Shared license box for Settings > License.
- Added: A stored license key stays in the plugin. A site with no key cannot save a new key.
- Added: The box links to Install the Hub when PublishPress Hub is not active.
