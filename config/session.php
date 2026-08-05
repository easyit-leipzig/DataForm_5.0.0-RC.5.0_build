<?php
declare(strict_types=1);

use EasyDidak\Core\Config;

return [
    'name' => Config::env('SESSION_NAME', 'easy_didak_session'),
    'secure' => filter_var(Config::env('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOL),
    'same_site' => Config::env('SESSION_SAME_SITE', 'Lax'),
    'path' => Config::env('SESSION_PATH', '/'),
    'domain' => Config::env('SESSION_DOMAIN', ''),
    'cookie_lifetime' => max(0, (int) Config::env('SESSION_COOKIE_LIFETIME', '0')),
    'bind_user_agent' => filter_var(Config::env('SESSION_BIND_USER_AGENT', 'true'), FILTER_VALIDATE_BOOL),
    'bind_ip_prefix' => filter_var(Config::env('SESSION_BIND_IP_PREFIX', 'false'), FILTER_VALIDATE_BOOL),
    'ipv4_prefix_length' => max(0, min(32, (int) Config::env('SESSION_IPV4_PREFIX_LENGTH', '24'))),
    'ipv6_prefix_length' => max(0, min(128, (int) Config::env('SESSION_IPV6_PREFIX_LENGTH', '64'))),
];
