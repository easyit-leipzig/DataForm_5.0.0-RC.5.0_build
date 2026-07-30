<?php
declare(strict_types=1);

use EasyDidak\Core\Config;

return [
    'name' => Config::env('SESSION_NAME', 'easy_didak_session'),
    'secure' => filter_var(Config::env('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOL),
];
