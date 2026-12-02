<?php

/**
 * @file
 * Outgoing email over SMTP, configured from environment variables.
 *
 * SMTP_HOST      mail server, e.g. smtp.example.com (mail stays off if empty)
 * SMTP_PORT      587 (STARTTLS, default) or 465 (TLS)
 * SMTP_USER      login name
 * SMTP_PASSWORD  password or API key
 * SITE_MAIL      the "From" address (SMTP_FROM is accepted as the same thing)
 */

if ($smtp_host = getenv('SMTP_HOST')) {
  $smtp_port = (int) (getenv('SMTP_PORT') ?: 587);
  $config['system.mail']['interface']['default'] = 'symfony_mailer';
  $config['system.mail']['mailer_dsn'] = [
    'scheme' => $smtp_port === 465 ? 'smtps' : 'smtp',
    'host' => $smtp_host,
    'user' => getenv('SMTP_USER') ?: NULL,
    'password' => getenv('SMTP_PASSWORD') ?: NULL,
    'port' => $smtp_port,
    'options' => [],
  ];
}

if ($site_mail = getenv('SITE_MAIL') ?: getenv('SMTP_FROM')) {
  $config['system.site']['mail'] = $site_mail;
}
