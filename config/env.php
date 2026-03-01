<?php
/**
 * VOCMS - Environment configuration loader
 * Loads .env from project root; supports DEV and DEMO. No hard-coded credentials.
 */

declare(strict_types=1);

(function (): void {
    $root = dirname(__DIR__);
    $envFile = $root . '/.env';
    if (!is_file($envFile)) {
        return;
    }
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') === false) {
            continue;
        }
        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value, " \t\"'");
        if ($name !== '') {
            putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }
})();

/** Environment name: DEV | DEMO | PROD */
function env_app_env(): string
{
    return getenv('APP_ENV') ?: 'DEMO';
}

function env(string $key, string $default = ''): string
{
    $v = getenv($key);
    return $v !== false ? $v : $default;
}
