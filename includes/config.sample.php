<?php
// Copy this file to includes/config.php and fill in your own values.
// includes/config.php is ignored by git so passwords never end up in the repository.

return [
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,          // MAMP's default MySQL port is 8889
        'name'     => 'movewell',
        'user'     => 'movewell',
        'password' => 'CHANGE_ME',
        // Optional: a full PDO DSN overrides host/port/name (e.g. 'sqlite:/path/test.db' for local testing)
        'dsn'      => null,
    ],
    'site' => [
        'name'     => 'Movewell',
        'base_url' => 'https://www.example.com',   // no trailing slash
        'admin_email' => 'you@example.com',
        // Who gets an email for each newsletter signup (comma-separate several addresses).
        'notify_email' => 'nicole.quartier11@gmail.com',
        // Sender for those emails; must be an address on the site's own domain.
        'mail_from'   => 'noreply@movewell.pro',
    ],
    // Set to true only while developing; shows PHP errors in the browser.
    'debug' => false,
];
