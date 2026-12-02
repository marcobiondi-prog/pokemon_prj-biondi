<?php

/**
 * Configurazione SMTP per l'invio reale delle email da PokéMail.
 * Le credenziali personali salvate dalla UI vengono scritte in `config/mail.local.php`
 * (escluso da Git tramite .gitignore) oppure lette dalle variabili d'ambiente SMTP_*.
 */

$defaults = [
    'enabled'    => false,
    'host'       => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
    'port'       => (int) (getenv('SMTP_PORT') ?: 465),
    'encryption' => getenv('SMTP_ENCRYPTION') ?: 'ssl', // 'ssl' (465) | 'tls' (587) | 'none'
    'username'   => getenv('SMTP_USER') ?: '',
    'password'   => getenv('SMTP_PASS') ?: '',
    'from_email' => getenv('SMTP_FROM_EMAIL') ?: (getenv('SMTP_USER') ?: ''),
    'from_name'  => getenv('SMTP_FROM_NAME') ?: 'PokéChallenge Arena',
    'public_url' => getenv('APP_PUBLIC_URL') ?: '',
    'timeout'    => 12,
];

if ($defaults['username'] !== '' && $defaults['password'] !== '') {
    $defaults['enabled'] = true;
}

$localFile = __DIR__ . '/mail.local.php';
if (file_exists($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $defaults = array_merge($defaults, $local);
    }
}

return $defaults;
