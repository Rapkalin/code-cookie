<?php

/**
 * "Le four est en panne." — the 500 page, a WordPress drop-in.
 *
 * WordPress loads it after a fatal error, and db-error.php when the database is
 * down: no WordPress function is safe here, hence the untranslated text.
 *
 * @package code-cookie
 */

if (!defined('ABSPATH')) {
    exit;
}

// WP-CLI prints the error itself.
if (PHP_SAPI === 'cli') {
    return;
}

$is_json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

if (!headers_sent()) {
    http_response_code(500);
    header('Content-Type: ' . ($is_json ? 'application/json' : 'text/html') . '; charset=utf-8');
    header('Cache-Control: no-store');
}

// Half a page may already be waiting in the buffers.
while (ob_get_level() > 0 && ob_end_clean()) {
    continue;
}

// The block editor shows this message; HTML would read as an invalid response.
if ($is_json) {
    echo json_encode([
        'code' => 'internal_server_error',
        'message' => 'Le four est en panne. Réessayez dans quelques minutes.',
        'data' => ['status' => 500],
    ]);
    return;
}

$theme_path = '/themes/' . WP_DEFAULT_THEME;
$style_version = (int) @filemtime(__DIR__ . $theme_path . '/style.css');
$scheme = ($_COOKIE['cc_scheme'] ?? '') === 'light' ? 'light' : 'dark';
?>
<!doctype html>
<html lang="fr-FR" data-scheme="<?php echo $scheme; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Le four est en panne – Code Cookie</title>
    <style>
        :root {
            --wp--preset--font-family--display: "Baloo 2", system-ui, sans-serif;
            --wp--preset--font-family--body: Karla, system-ui, sans-serif;
            --wp--preset--font-family--mono: "JetBrains Mono", ui-monospace, monospace;
        }
        .cc-error__art svg { max-width: 150px; }
    </style>
    <link rel="stylesheet" href="/app<?php echo $theme_path; ?>/style.css?ver=<?php echo $style_version; ?>">
</head>
<body>
<main class="cc-shell cc-error-page">
    <section class="cc-error">
        <?php @include __DIR__ . $theme_path . '/components/bitten-cookie.php'; ?>

        <div class="cc-error__body">
            <p class="cc-error__code">500 — internal server error</p>
            <h1 class="cc-error__title">Le four est en panne.</h1>
            <p class="cc-error__text">
                L’erreur vient de chez nous, pas de vous. Réessayez dans quelques minutes.
            </p>
            <p class="cc-error__actions">
                <a class="cc-error__action" href="">Réessayer</a>
                <a class="cc-error__action cc-error__action--outline" href="/">Retourner au bocal</a>
            </p>
        </div>
    </section>
</main>
</body>
</html>
