<?php

declare(strict_types=1);

/**
 * Read one SMTP server response, including multiline responses.
 */
function smtpReadResponse($socket): array
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (preg_match('/^\d{3}\s/', $line) === 1) {
            break;
        }
    }

    if ($response === '') {
        return [0, 'No response from SMTP server'];
    }

    $code = (int)substr($response, 0, 3);
    return [$code, $response];
}

/**
 * Send command and validate SMTP status code.
 */
function smtpSendCommand($socket, string $command, array $expectedCodes): array
{
    if ($command !== '') {
        fwrite($socket, $command . "\r\n");
    }

    [$code, $response] = smtpReadResponse($socket);
    if (!in_array($code, $expectedCodes, true)) {
        return [false, trim($response)];
    }

    return [true, trim($response)];
}

/**
 * Minimal SMTP sender with AUTH LOGIN and optional TLS/SSL.
 */
function smtpSendMail(array $smtpConfig, string $fromEmail, string $fromName, string $toEmail, string $subject, string $body): bool
{
    $host = (string)($smtpConfig['host'] ?? '');
    $port = (int)($smtpConfig['port'] ?? 587);
    $encryption = strtolower((string)($smtpConfig['encryption'] ?? 'tls'));
    $username = (string)($smtpConfig['username'] ?? '');
    $password = (string)($smtpConfig['password'] ?? '');
    $timeout = (int)($smtpConfig['timeout'] ?? 15);

    if ($host === '' || $username === '' || $password === '') {
        return false;
    }

    $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
    $socket = @stream_socket_client(
        $transport . $host . ':' . $port,
        $errno,
        $errstr,
        $timeout,
        STREAM_CLIENT_CONNECT
    );

    if ($socket === false) {
        return false;
    }

    stream_set_timeout($socket, $timeout);

    [$ok] = smtpSendCommand($socket, '', [220]);
    if (!$ok) {
        fclose($socket);
        return false;
    }

    [$ok] = smtpSendCommand($socket, 'EHLO localhost', [250]);
    if (!$ok) {
        fclose($socket);
        return false;
    }

    if ($encryption === 'tls') {
        [$ok] = smtpSendCommand($socket, 'STARTTLS', [220]);
        if (!$ok) {
            fclose($socket);
            return false;
        }

        $cryptoEnabled = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($cryptoEnabled !== true) {
            fclose($socket);
            return false;
        }

        [$ok] = smtpSendCommand($socket, 'EHLO localhost', [250]);
        if (!$ok) {
            fclose($socket);
            return false;
        }
    }

    [$ok] = smtpSendCommand($socket, 'AUTH LOGIN', [334]);
    if (!$ok) {
        fclose($socket);
        return false;
    }

    [$ok] = smtpSendCommand($socket, base64_encode($username), [334]);
    if (!$ok) {
        fclose($socket);
        return false;
    }

    [$ok] = smtpSendCommand($socket, base64_encode($password), [235]);
    if (!$ok) {
        fclose($socket);
        return false;
    }

    [$ok] = smtpSendCommand($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
    if (!$ok) {
        fclose($socket);
        return false;
    }

    [$ok] = smtpSendCommand($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
    if (!$ok) {
        fclose($socket);
        return false;
    }

    [$ok] = smtpSendCommand($socket, 'DATA', [354]);
    if (!$ok) {
        fclose($socket);
        return false;
    }

    $safeFromName = str_replace(["\r", "\n"], '', $fromName);
    $safeSubject = str_replace(["\r", "\n"], '', $subject);

    $headers = [
        'Date: ' . date(DATE_RFC2822),
        'From: ' . $safeFromName . ' <' . $fromEmail . '>',
        'To: <' . $toEmail . '>',
        'Reply-To: ' . $fromEmail,
        'Subject: ' . $safeSubject,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];

    $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
    $bodyLines = explode("\n", $normalizedBody);
    foreach ($bodyLines as &$line) {
        if (substr($line, 0, 1) === '.') {
            $line = '.' . $line;
        }
    }
    unset($line);

    $message = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $bodyLines) . "\r\n.";
    fwrite($socket, $message . "\r\n");

    [$ok] = smtpSendCommand($socket, '', [250]);
    smtpSendCommand($socket, 'QUIT', [221]);
    fclose($socket);

    return $ok;
}

function buildStatusRedirectUrl(string $baseUrl, string $status): string
{
    $hash = '';
    $hashPos = strpos($baseUrl, '#');
    if ($hashPos !== false) {
        $hash = substr($baseUrl, $hashPos);
        $baseUrl = substr($baseUrl, 0, $hashPos);
    }

    $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
    return $baseUrl . $separator . 'status=' . urlencode($status) . $hash;
}

function writeFormDebugLog(string $message): void
{
    $line = '[' . date('c') . '] ' . $message . PHP_EOL;
    $paths = [
        __DIR__ . '/form-debug.log',
        __DIR__ . '/data/form-debug.log',
    ];

    foreach ($paths as $logPath) {
        @file_put_contents($logPath, $line, FILE_APPEND);
    }

    @error_log(trim($line));
}

$configPath = __DIR__ . '/private/form-private.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    writeFormDebugLog('Missing private configuration file.');
    exit('Missing private configuration file.');
}

$config = require $configPath;

$redirectUrl = (string)($config['redirect_url'] ?? 'index.html#quote-form-section');
$successRedirectUrl = (string)($config['success_redirect_url'] ?? 'thankyou.html');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl);
    exit;
}

// Honeypot: bots often fill this hidden field.
if (!empty($_POST['company'] ?? '')) {
    header('Location: ' . $successRedirectUrl);
    exit;
}

$name = trim((string)($_POST['name'] ?? ''));
$whatsapp = trim((string)($_POST['whatsapp'] ?? ''));
$designs = trim((string)($_POST['designs'] ?? ''));
$quantity = trim((string)($_POST['quantity'] ?? ''));

$errors = [];

if ($name === '') {
    $errors[] = 'Name is required.';
}

if ($whatsapp === '' || !preg_match('/^[0-9+\-\s()]{8,20}$/', $whatsapp)) {
    $errors[] = 'Valid WhatsApp number is required.';
}

$designsLower = strtolower($designs);
if (!in_array($designsLower, ['yes', 'no'], true)) {
    $errors[] = 'Designs value must be yes or no.';
}

if ($quantity === '' || !ctype_digit($quantity) || (int)$quantity < 1) {
    $errors[] = 'Quantity must be a positive number.';
}

if ($errors) {
    writeFormDebugLog('Validation failed: ' . implode(' | ', $errors));
    header('Location: ' . buildStatusRedirectUrl($redirectUrl, 'error'));
    exit;
}

$recipientEmail = (string)($config['recipient_email'] ?? '');
$fromEmail = (string)($config['from_email'] ?? '');
$fromName = (string)($config['from_name'] ?? 'Dixon Printers Website');
$subjectPrefix = (string)($config['subject_prefix'] ?? 'New Quote Request');

if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(500);
    writeFormDebugLog('Invalid private email configuration.');
    exit('Invalid private email configuration.');
}

$subject = $subjectPrefix . ' - ' . $name;
$body = "New quote request received:\n\n"
    . "Name: {$name}\n"
    . "WhatsApp: {$whatsapp}\n"
    . "Has Designs: {$designsLower}\n"
    . "Quantity (pcs): {$quantity}\n"
    . "Submitted At: " . date('Y-m-d H:i:s') . "\n";

$smtpConfig = is_array($config['smtp'] ?? null) ? $config['smtp'] : [];
$smtpEnabled = (bool)($smtpConfig['enabled'] ?? false);

$mailSent = false;
if ($smtpEnabled) {
    $mailSent = smtpSendMail($smtpConfig, $fromEmail, $fromName, $recipientEmail, $subject, $body);
    writeFormDebugLog('SMTP attempted. enabled=yes result=' . ($mailSent ? 'sent' : 'failed'));
} else {
    writeFormDebugLog('SMTP skipped. enabled=no');
}

// Backup each lead to CSV even if mail fails.
$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0775, true);
}

$csvPath = $dataDir . '/quote-requests.csv';
$csvExists = file_exists($csvPath);
$csvHandle = fopen($csvPath, 'ab');
if ($csvHandle !== false) {
    if (!$csvExists) {
        fputcsv($csvHandle, ['submitted_at', 'name', 'whatsapp', 'designs', 'quantity']);
    }
    fputcsv($csvHandle, [date('c'), $name, $whatsapp, $designsLower, $quantity]);
    fclose($csvHandle);
}

if ($mailSent) {
    writeFormDebugLog('Redirecting to success URL: ' . $successRedirectUrl);
    header('Location: ' . $successRedirectUrl);
    exit;
}

writeFormDebugLog('Redirecting to fallback URL: ' . buildStatusRedirectUrl($redirectUrl, 'saved'));
header('Location: ' . buildStatusRedirectUrl($redirectUrl, 'saved'));
exit;
