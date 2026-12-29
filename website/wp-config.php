<?php

/**
 * WordPress configuration.
 *
 * Every value comes from the .env file: nothing environment-specific and no
 * secret belongs in this file, which is versioned.
 *
 * This file must live next to the docroot: WordPress only looks in its own
 * directory or one directory up.
 */

// First, so that a failure below never shows the server's paths.
ini_set('display_errors', '0');

/**
 * Sent from here and not from .htaccess: IONOS ignores `Header` directives on
 * PHP responses. Before wp-settings.php, so that cached pages carry them too.
 */
if (PHP_SAPI !== 'cli') {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('Strict-Transport-Security: max-age=31536000');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=(), payment=()');
    header('X-Frame-Options: SAMEORIGIN');
    header('Cross-Origin-Opener-Policy: same-origin');
}

define('DIR_VENDOR', __DIR__ . '/vendor/');

if (! file_exists(DIR_VENDOR . 'autoload.php')) {
    exit('Composer dependencies are missing. Run: docker compose exec php composer install');
}

require_once DIR_VENDOR . 'autoload.php';

/**
 * phpdotenv fills $_ENV but not getenv(), which is all Env\env() reads by
 * default: without this, the rapkalin-* modules ignore LOGIN_SLUG and SMTP_*
 * without any error.
 */
Env\Env::$options |= Env\Env::USE_ENV_ARRAY;

/**
 * The .env lives in the docroot on the server (website/.env, a symlink to
 * shared/.env, which survives deployments) and at the repository root in local
 * development — there is no shared/ on a dev machine.
 */
$env_dir = file_exists(__DIR__ . '/.env') ? __DIR__ : dirname(__DIR__);

$dotenv = Dotenv\Dotenv::createImmutable($env_dir);
$dotenv->load();
$dotenv->required(['WP_HOME', 'DATABASE_NAME', 'DATABASE_USER', 'DATABASE_PASSWORD']);

/**
 * Reads an optional variable, since required() already guards the mandatory
 * ones. Empty strings count as absent: a variable left blank in the .env means
 * "not set", never "set to nothing".
 */
function code_cookie_env(string $name, mixed $default = null): mixed
{
    $value = $_ENV[$name] ?? null;

    if ($value === null || $value === '') {
        return $default;
    }

    return match (strtolower((string) $value)) {
        'true' => true,
        'false' => false,
        default => $value,
    };
}

/**
 * CSP. The hashes are, in order: core speculation rules, the colour scheme
 * (inc/scheme.php), Akismet's timestamp. Enforced for visitors only: the login
 * page and the admin bar rely on inline scripts, the admin on eval.
 */
if (PHP_SAPI !== 'cli') {
    $request_path = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $login_slug = trim((string) code_cookie_env('LOGIN_SLUG', ''), '/');
    $is_login = $login_slug !== '' && strcasecmp(trim(explode('?', $request_path, 2)[0], '/'), $login_slug) === 0;
    $is_logged_in = preg_grep('/^wordpress_logged_in_/', array_map('strval', array_keys($_COOKIE))) !== [];

    if (!str_starts_with($request_path, '/wordpress-core/')) {
        $csp_header = $is_login || $is_logged_in ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
        header($csp_header . ': ' . implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'sha256-bGhVimEl854lDUG0pBeyWyhMdTx+q4IpFkvMxPWQ4uc=' 'sha256-+Ubg/MfxbbrIvr4h5c5AmRn46pPSHobgtSwltlClOio=' 'sha256-tTDHel5JBjUAqCdz5EC4kcwGebIOmBZYVD8QCRiUt6I='",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: https://secure.gravatar.com",
            "font-src 'self'",
            "connect-src 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "form-action 'self'",
        ]));
    }
}

/**
 * URLs. A single value in the .env drives all three: a trailing slash left in
 * WP_HOME would otherwise produce double slashes in every asset URL.
 */
define('WP_HOME', rtrim((string) code_cookie_env('WP_HOME'), '/'));
define('WP_SITEURL', WP_HOME . '/wordpress-core');

/**
 * Custom content directory (replaces wp-content).
 */
define('WP_CONTENT_DIR', __DIR__ . '/app');
define('WP_CONTENT_URL', WP_HOME . '/app');

/**
 * Database.
 */
if (code_cookie_env('DATABASE_SSL') === true) {
    define('MYSQL_CLIENT_FLAGS', MYSQLI_CLIENT_SSL);
}

define('DB_NAME', code_cookie_env('DATABASE_NAME'));
define('DB_USER', code_cookie_env('DATABASE_USER'));
define('DB_PASSWORD', code_cookie_env('DATABASE_PASSWORD'));
define('DB_HOST', code_cookie_env('DATABASE_HOST', 'localhost'));
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');

$table_prefix = (string) code_cookie_env('DATABASE_PREFIX', 'wp_');

/**
 * Authentication keys and salts: one set per environment, never committed.
 * bin/init.sh generates them on first start; in production, generate a set at
 * https://roots.io/salts.html
 */
foreach ([
    'AUTH_KEY',
    'SECURE_AUTH_KEY',
    'LOGGED_IN_KEY',
    'NONCE_KEY',
    'AUTH_SALT',
    'SECURE_AUTH_SALT',
    'LOGGED_IN_SALT',
    'NONCE_SALT',
] as $salt) {
    define($salt, (string) code_cookie_env($salt, 'put-a-real-salt-in-the-env'));
}

/**
 * Active theme of record. The database is what WordPress actually obeys; this
 * constant is the fallback it falls back to, and the value bin/init.sh
 * reconciles an imported dump against — the production dump still names a theme
 * that no longer ships with this repository.
 */
define('WP_DEFAULT_THEME', 'code-cookie');

/**
 * Environment.
 */
define('WP_ENV', (string) code_cookie_env('WP_ENV', 'production'));
define('WP_ENVIRONMENT_TYPE', WP_ENV === 'development' ? 'local' : WP_ENV);

/**
 * Full-page cache (WP Super Cache), see readme/cache.md.
 *
 * WP_CACHE stays true everywhere: when it is false, or when the name WPCACHEHOME
 * is missing from this file, the plugin writes its own define() here. The cache
 * itself is switched by PAGE_CACHE in the .env.
 */
define('WP_CACHE', true);
define('WPCACHEHOME', WP_CONTENT_DIR . '/plugins/wp-super-cache/');

define('DISABLE_WP_CRON', code_cookie_env('DISABLE_WP_CRON', false) === true);

/**
 * Hardening. Updates go through Composer and Git, never through the admin: a
 * compromised account must not be able to write PHP to the server.
 */
define('DISALLOW_FILE_EDIT', true);
define('DISALLOW_FILE_MODS', true);
define('AUTOMATIC_UPDATER_DISABLED', true);

/**
 * Debugging. Errors are never displayed: a stack trace tells an attacker the
 * absolute paths of the server.
 */
define('WP_DEBUG', WP_ENV !== 'production' && code_cookie_env('WP_DEBUG', false) === true);
define('WP_DEBUG_DISPLAY', false);
define('WP_DEBUG_LOG', WP_DEBUG);
define('SCRIPT_DEBUG', false);

/**
 * Lets WordPress detect HTTPS behind a reverse proxy or load balancer.
 *
 * @see https://developer.wordpress.org/reference/functions/is_ssl/
 */
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

if (! defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/wordpress-core/');
}

require_once ABSPATH . 'wp-settings.php';
