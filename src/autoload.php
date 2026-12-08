<?php

if (! function_exists('publishpress_wordpress_license_screen_register_autoload')) {
    function publishpress_wordpress_license_screen_register_autoload()
    {
        spl_autoload_register(static function ($class) {
            $prefix = 'PublishPress\\WordPressLicenseScreen\\';

            if (strpos($class, $prefix) !== 0) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $path = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';

            if (is_file($path)) {
                require_once $path;
            }
        });
    }
}

publishpress_wordpress_license_screen_register_autoload();

require_once __DIR__ . '/bootstrap.php';
