<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/vendor/autoload.php';

function sendQuoteMail(array $smtpConfig, string $fromEmail, string $fromName, string $toEmail, string $subject, string $body): bool
{
    $host = (string) ($smtpConfig['host'] ?? '');
    $port = (int) ($smtpConfig['port'] ?? 587);
    $encryption = strtolower((string) ($smtpConfig['encryption'] ?? 'tls'));
    $username = (string) ($smtpConfig['username'] ?? '');
    $password = (string) ($smtpConfig['password'] ?? '');
    $timeout = (int) ($smtpConfig['timeout'] ?? 15);

    if ($host === '' || $username === '' || $password === '') {
        return false;
    }

    $mailer = new PHPMailer(true);

    try {
        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->Port = $port;
        $mailer->SMTPAuth = true;
        $mailer->Username = $username;
        $mailer->Password = $password;
        $mailer->Timeout = $timeout;
        $mailer->CharSet = 'UTF-8';
        $mailer->setFrom($fromEmail, $fromName);
        $mailer->addAddress($toEmail);
        $mailer->addReplyTo($fromEmail, $fromName);
        $mailer->Subject = $subject;
        $mailer->Body = $body;
        $mailer->isHTML(false);

        if ($encryption === 'ssl') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($encryption === 'tls') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        return $mailer->send();
    } catch (Exception $exception) {
        return false;
    }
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

function buildRedirectUrl(string $baseUrl, array $params): string
{
    $hash = '';
    $hashPos = strpos($baseUrl, '#');
    if ($hashPos !== false) {
        $hash = substr($baseUrl, $hashPos);
        $baseUrl = substr($baseUrl, 0, $hashPos);
    }

    $query = http_build_query($params);
    if ($query === '') {
        return $baseUrl . $hash;
    }

    $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
    return $baseUrl . $separator . $query . $hash;
}

$configPath = __DIR__ . '/private/form-private.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    exit('Missing private configuration file.');
}

$config = require $configPath;
if (!is_array($config)) {
    http_response_code(500);
    exit('Invalid private configuration file.');
}

$redirectUrl = (string) ($config['redirect_url'] ?? 'index#quote-form-section');
$successRedirectUrl = (string) ($config['success_redirect_url'] ?? 'thankyou');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl);
    exit;
}

if (!empty($_POST['company'] ?? '')) {
    header('Location: ' . $successRedirectUrl);
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
$whatsapp = trim((string) ($_POST['whatsapp'] ?? ''));
$designs = trim((string) ($_POST['designs'] ?? ''));
$quantity = trim((string) ($_POST['quantity'] ?? ''));

$errors = [];

if ($name === '') {
    $errors[] = 'Name is required.';
}

$whatsappDigits = preg_replace('/\D+/', '', $whatsapp);
if ($whatsapp === '' || $whatsappDigits === null || strlen($whatsappDigits) < 8 || strlen($whatsappDigits) > 15) {
    $errors[] = 'Valid WhatsApp number is required.';
}

$designsLower = strtolower($designs);
if (!in_array($designsLower, ['yes', 'no'], true)) {
    $errors[] = 'Designs value must be yes or no.';
}

$normalizedQuantity = str_replace([',', ' '], '', $quantity);
if ($normalizedQuantity === '' || !preg_match('/^\d+$/', $normalizedQuantity) || (int) $normalizedQuantity < 1) {
    $errors[] = 'Quantity must be a positive number.';
}

if ($errors) {
    $reason = 'validation';
    if (in_array('Name is required.', $errors, true)) {
        $reason = 'name';
    } elseif (in_array('Valid WhatsApp number is required.', $errors, true)) {
        $reason = 'whatsapp';
    } elseif (in_array('Designs value must be yes or no.', $errors, true)) {
        $reason = 'designs';
    } elseif (in_array('Quantity must be a positive number.', $errors, true)) {
        $reason = 'quantity';
    }

    header('Location: ' . buildRedirectUrl($redirectUrl, [
        'status' => 'error',
        'reason' => $reason,
    ]));
    exit;
}

$quantity = $normalizedQuantity;

$recipientEmail = (string) ($config['recipient_email'] ?? '');
$fromEmail = (string) ($config['from_email'] ?? '');
$fromName = (string) ($config['from_name'] ?? 'Dixon Printers Website');
$subjectPrefix = (string) ($config['subject_prefix'] ?? 'New Quote Request');

$subject = $subjectPrefix . ' - ' . $name;
$body = "New quote request received:\n\n"
    . "Name: {$name}\n"
    . "WhatsApp: {$whatsapp}\n"
    . "Has Designs: {$designsLower}\n"
    . "Quantity (pcs): {$quantity}\n"
    . "Submitted At: " . date('Y-m-d H:i:s') . "\n";

$smtpConfig = is_array($config['smtp'] ?? null) ? $config['smtp'] : [];
$smtpEnabled = (bool) ($smtpConfig['enabled'] ?? false);

$mailSent = false;
if ($smtpEnabled && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) && filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
    $mailSent = sendQuoteMail($smtpConfig, $fromEmail, $fromName, $recipientEmail, $subject, $body);
}

$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0775, true);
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

$status = $mailSent ? 'sent' : 'saved';
header('Location: ' . buildStatusRedirectUrl($successRedirectUrl, $status));
exit;
