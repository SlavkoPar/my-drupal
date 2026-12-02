<?php

/**
 * @file
 * Drupal settings for hosted environments, read from environment variables.
 *
 * Copied to sites/default/settings.php by docker/entrypoint.sh when
 * DATABASE_URL is set. Not used for the local docker-compose site.
 */

$url = parse_url(getenv('DATABASE_URL'));
$databases['default']['default'] = [
  'driver' => 'pgsql',
  'database' => ltrim($url['path'] ?? '', '/'),
  'username' => urldecode($url['user'] ?? ''),
  'password' => urldecode($url['pass'] ?? ''),
  'host' => $url['host'] ?? '',
  'port' => $url['port'] ?? 5432,
  'prefix' => '',
  'namespace' => 'Drupal\\pgsql\\Driver\\Database\\pgsql',
  'autoload' => 'core/modules/pgsql/src/Driver/Database/pgsql/',
];

$settings['hash_salt'] = getenv('DRUPAL_HASH_SALT');
$settings['config_sync_directory'] = '../config/sync';
$settings['update_free_access'] = FALSE;
$settings['file_scan_ignore_directories'] = ['node_modules', 'bower_components'];

// The host terminates HTTPS and forwards requests to this container.
$settings['reverse_proxy'] = TRUE;
$settings['reverse_proxy_addresses'] = [$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'];

// Accept the Render address, plus any custom domains listed in
// DRUPAL_TRUSTED_HOSTS (comma separated, e.g. "example.com,www.example.com").
$hosts = array_filter(array_map('trim', explode(',', (string) getenv('DRUPAL_TRUSTED_HOSTS'))));
if ($render_host = getenv('RENDER_EXTERNAL_HOSTNAME')) {
  $hosts[] = $render_host;
}
$hosts[] = 'localhost';
foreach ($hosts as $host) {
  $settings['trusted_host_patterns'][] = '^' . preg_quote($host) . '$';
}

// Outgoing email (SMTP_* and SITE_MAIL variables).
include '/opt/hosted/settings.mail.php';
