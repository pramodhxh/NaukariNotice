<?php
declare(strict_types=1);

/**
 * Copy this file to config.local.php on the server.
 * Never commit config.local.php or production credentials.
 */
return [
    'app_env' => 'development',
    'app_url' => 'https://www.naukarinotice.in/chess',
    // Generate with: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
    'app_key' => 'REPLACE_WITH_AT_LEAST_64_RANDOM_HEX_CHARACTERS',
    'session_name' => 'nn_chess_session',
    'remember_cookie_name' => 'nn_chess_remember',
    'remember_days' => 90,
    'opening_bonus_coins' => 1000,
    'guest_creations_per_day' => 5,
    'db_host' => 'localhost',
    'db_port' => 3306,
    'db_name' => 'u968242288_nn_chess',
    'db_user' => 'REPLACE_WITH_CHESS_DATABASE_USER',
    'db_pass' => 'REPLACE_WITH_CHESS_DATABASE_PASSWORD',

    // Google OAuth Web application credentials.
    'google_client_id' => 'REPLACE_WITH_GOOGLE_CLIENT_ID',
    'google_client_secret' => 'REPLACE_WITH_GOOGLE_CLIENT_SECRET',
    'google_redirect_uri' => 'https://www.naukarinotice.in/chess/auth/google.php',

    // Meta App credentials. Copy the active Graph API version shown in the Meta dashboard.
    'facebook_app_id' => 'REPLACE_WITH_FACEBOOK_APP_ID',
    'facebook_app_secret' => 'REPLACE_WITH_FACEBOOK_APP_SECRET',
    'facebook_graph_version' => 'REPLACE_WITH_ACTIVE_GRAPH_API_VERSION',
    'facebook_redirect_uri' => 'https://www.naukarinotice.in/chess/auth/facebook.php',
];
