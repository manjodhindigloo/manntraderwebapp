<?php
date_default_timezone_set('Asia/Kolkata');
// Loads .env (if present) and exposes config values via cfg().
function cfg(string $key, $default = null) {
    static $env = null;
    if ($env === null) {
        $env = [];
        $file = dirname(__DIR__, 2) . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if ($line[0] === '#' || strpos($line, '=') === false) continue;
                [$k, $v] = explode('=', $line, 2);
                $env[trim($k)] = trim($v, " \t\"'");
            }
        }
    }
    return $env[$key] ?? $default;
}
