<?php

return [
    // Where quote requests are emailed.
    'recipient_email' => 'akshatdx12345@gmail.com',

    // Must be a valid email on your domain in many hosting setups.
    'from_email' => 'akshatdx1234@gmail.com',

    // Name shown in the sender field.
    'from_name' => 'DP lead form',

    // Optional email subject prefix.
    'subject_prefix' => 'New lead',

    // Redirect target after submit.
    'redirect_url' => 'index.html#quote-form-section',

    // Redirect target after successful submit.
    'success_redirect_url' => 'thankyou.html',

    // SMTP settings.
    // For Gmail: use smtp.gmail.com, port 587, tls, and an App Password.
    'smtp' => [
        'enabled' => true,
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'akshatdx1234@gmail.com',
        'password' => 'hqzqfqsirdjmyaqe',
        'timeout' => 15,
    ],
];
