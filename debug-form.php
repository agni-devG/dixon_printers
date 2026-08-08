<?php

declare(strict_types=1);

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function yesNo(bool $value): string
{
    return $value ? 'Yes' : 'No';
}

function statusClass(bool $ok): string
{
    return $ok ? 'ok' : 'bad';
}

$configPath = __DIR__ . '/private/form-private.php';
$configExists = file_exists($configPath);
$config = [];
$configError = '';

if ($configExists) {
    try {
        $loaded = require $configPath;
        if (is_array($loaded)) {
            $config = $loaded;
        } else {
            $configError = 'private/form-private.php did not return an array.';
        }
    } catch (Throwable $throwable) {
        $configError = $throwable->getMessage();
    }
} else {
    $configError = 'private/form-private.php is missing.';
}

$smtp = is_array($config['smtp'] ?? null) ? $config['smtp'] : [];
$recipientEmail = (string)($config['recipient_email'] ?? '');
$fromEmail = (string)($config['from_email'] ?? '');
$redirectUrl = (string)($config['redirect_url'] ?? 'index.html#quote-form-section');
$successRedirectUrl = (string)($config['success_redirect_url'] ?? 'thankyou.html');
$smtpEnabled = (bool)($smtp['enabled'] ?? false);

$checks = [
    'PHP version' => PHP_VERSION,
    'OpenSSL extension' => yesNo(extension_loaded('openssl')),
    'Sockets extension' => yesNo(extension_loaded('sockets')),
    'File can read private config' => yesNo($configExists && is_readable($configPath)),
    'Data directory exists' => yesNo(is_dir(__DIR__ . '/data')),
    'Data directory writable' => yesNo(is_dir(__DIR__ . '/data') ? is_writable(__DIR__ . '/data') : false),
    'Redirect URL' => $redirectUrl,
    'Success redirect URL' => $successRedirectUrl,
    'SMTP enabled' => yesNo($smtpEnabled),
    'Recipient email valid' => yesNo((bool)filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)),
    'From email valid' => yesNo((bool)filter_var($fromEmail, FILTER_VALIDATE_EMAIL)),
    'SMTP host' => (string)($smtp['host'] ?? ''),
    'SMTP port' => (string)($smtp['port'] ?? ''),
    'SMTP encryption' => (string)($smtp['encryption'] ?? ''),
    'SMTP username present' => yesNo(trim((string)($smtp['username'] ?? '')) !== ''),
];

$likelyProblems = [];

if (!$configExists) {
    $likelyProblems[] = 'The private config file is missing on the server.';
}

if ($configExists && $configError !== '') {
    $likelyProblems[] = 'The private config file exists but cannot be loaded correctly: ' . $configError;
}

if (!extension_loaded('openssl')) {
    $likelyProblems[] = 'TLS SMTP will fail because the OpenSSL PHP extension is not enabled.';
}

if (!is_dir(__DIR__ . '/data')) {
    $likelyProblems[] = 'The data directory does not exist, so CSV backup cannot be written.';
} elseif (!is_writable(__DIR__ . '/data')) {
    $likelyProblems[] = 'The data directory is not writable.';
}

if ($smtpEnabled) {
    if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $likelyProblems[] = 'SMTP is enabled but one of the email addresses is invalid.';
    }

    if (trim((string)($smtp['host'] ?? '')) === '' || trim((string)($smtp['username'] ?? '')) === '' || trim((string)($smtp['password'] ?? '')) === '') {
        $likelyProblems[] = 'SMTP is enabled but host, username, or password is empty.';
    }
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Diagnostic | Dixon Printers</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f5f1e8;
            --panel: #fffdf8;
            --text: #1e1a16;
            --muted: #6d6258;
            --ok: #0f7a4a;
            --bad: #b42318;
            --border: #e3d9cc;
            --accent: #b01f24;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: linear-gradient(180deg, #f8f3ea 0%, #efe7d8 100%);
            color: var(--text);
            padding: 24px;
        }

        .wrap {
            max-width: 980px;
            margin: 0 auto;
        }

        .hero {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
        }

        h1 {
            margin: 0 0 8px;
            font-size: 32px;
        }

        p {
            margin: 0 0 12px;
            color: var(--muted);
            line-height: 1.5;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
            margin-top: 18px;
        }

        .card {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
        }

        .card h2 {
            margin: 0 0 12px;
            font-size: 18px;
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 8px 0;
            border-top: 1px solid var(--border);
            font-size: 14px;
        }

        .row:first-of-type {
            border-top: 0;
            padding-top: 0;
        }

        .label {
            color: var(--muted);
            flex: 1;
        }

        .value {
            text-align: right;
            flex: 1;
            word-break: break-word;
        }

        .ok { color: var(--ok); font-weight: 700; }
        .bad { color: var(--bad); font-weight: 700; }

        .problem {
            border-left: 4px solid var(--accent);
            background: #fff7f6;
            padding: 14px 16px;
            border-radius: 10px;
            margin-top: 12px;
        }

        code {
            background: #f1ebe1;
            padding: 2px 6px;
            border-radius: 6px;
        }

        ul {
            margin: 8px 0 0 18px;
            color: var(--text);
        }

        li { margin: 6px 0; }
    </style>
</head>
<body>
    <div class="wrap">
        <section class="hero">
            <h1>Form Diagnostic</h1>
            <p>This page checks the most likely reasons the form stops working after deployment: missing config, broken redirects, unwritable storage, or SMTP support on the hosting server.</p>
            <p>Open this file on your live site and compare the results with your cPanel setup.</p>
        </section>

        <div class="grid">
            <section class="card">
                <h2>Environment</h2>
                <?php foreach ($checks as $label => $value): ?>
                    <div class="row">
                        <div class="label"><?= h($label) ?></div>
                        <div class="value"><?= h((string)$value) ?></div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="card">
                <h2>Config Status</h2>
                <div class="row">
                    <div class="label">Private config file</div>
                    <div class="value <?= statusClass($configExists && $configError === '') ?>"><?= h($configExists ? 'Found' : 'Missing') ?></div>
                </div>
                <div class="row">
                    <div class="label">Loaded successfully</div>
                    <div class="value <?= statusClass($configError === '') ?>"><?= h($configError === '' ? 'Yes' : 'No') ?></div>
                </div>
                <div class="row">
                    <div class="label">SMTP active</div>
                    <div class="value <?= statusClass($smtpEnabled) ?>"><?= h(yesNo($smtpEnabled)) ?></div>
                </div>
                <div class="row">
                    <div class="label">Recipient</div>
                    <div class="value"><?= h($recipientEmail !== '' ? $recipientEmail : '(empty)') ?></div>
                </div>
                <div class="row">
                    <div class="label">From email</div>
                    <div class="value"><?= h($fromEmail !== '' ? $fromEmail : '(empty)') ?></div>
                </div>
                <div class="row">
                    <div class="label">Redirect after save</div>
                    <div class="value"><?= h($successRedirectUrl) ?></div>
                </div>
            </section>
        </div>

        <section class="card" style="margin-top:16px;">
            <h2>Likely Problems</h2>
            <?php if ($likelyProblems): ?>
                <div class="problem">
                    <strong>At least one issue was detected.</strong>
                    <ul>
                        <?php foreach ($likelyProblems as $problem): ?>
                            <li><?= h($problem) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <p>No obvious server-side problem was found by this page. If the form still fails, the next likely causes are a browser-side JavaScript error, a host-level PHP mail restriction, or a redirect path mismatch on the live site.</p>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>