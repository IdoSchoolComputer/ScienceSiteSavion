<?php
/**
 * Copy this file to config/config.php inside the web root (htdocs/config/config.php
 * on the host, public/config/config.php locally) and fill in your own values.
 *
 * Never commit the real file. It is listed in .gitignore and excluded from deploys.
 */
return [
    'db' => [
        'host' => 'sqlXXX.infinityfree.com',   // "MySQL Hostname" in the control panel
        'port' => 3306,
        'name' => 'if0_00000000_savion',
        'user' => 'if0_00000000',
        'password' => 'CHANGE-ME',
    ],

    // A long random text (at least 16 characters) that only you know.
    // The first-time setup screen asks for it, so a visitor cannot claim the admin.
    'setup_key' => 'CHANGE-ME-to-a-long-random-text',

    // Keep true on the live site. The admin refuses to work over plain HTTP.
    'require_https' => true,

    // Tells browsers to use HTTPS only, for this many seconds. Leave 0 until the SSL
    // certificate works and you know it renews; then 86400 (one day) is a safe value.
    'hsts_seconds' => 0,
];
