<?php
// Set MERIVALE_ENV=production on a real server.
function runtime_is_production(): bool { return getenv('MERIVALE_ENV') === 'production'; }

function runtime_assert_safe_environment(): void
{
    if (runtime_is_production() && !getenv('DB_PASSWORD')) throw new RuntimeException('DB_PASSWORD is required.');
}

function runtime_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}

// null lets auth.php work out the folder itself
function runtime_base_path(): ?string
{
    $path = getenv('APP_BASE_PATH');
    return $path === false ? null : rtrim($path, '/');
}
