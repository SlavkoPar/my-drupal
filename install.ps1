# Builds the containers, installs Drupal and sets up the studio site.
# Safe to run again: it skips steps that are already done.
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

function New-Secret {
  -join ((48..57) + (65..90) + (97..122) | Get-Random -Count 20 | ForEach-Object { [char]$_ })
}

if (-not (Test-Path .env)) {
  @(
    "DB_PASSWORD=$(New-Secret)"
    "DB_ROOT_PASSWORD=$(New-Secret)"
    "ADMIN_PASSWORD=$(New-Secret)"
    "SITE_PORT=8080"
  ) | Set-Content .env
}

# An .env written before the owner account existed has no password for it.
if (-not (Select-String -Path .env -Pattern '^OWNER_PASSWORD=' -Quiet)) {
  Add-Content .env "OWNER_PASSWORD=$(New-Secret)"
}

$cfg = @{}
Get-Content .env | Where-Object { $_ -match '=' } | ForEach-Object {
  $k, $v = $_ -split '=', 2
  $cfg[$k] = $v
}

function Invoke-Drush {
  docker compose exec -T -u www-data drupal drush @args
  if ($LASTEXITCODE -ne 0) { throw "drush $($args -join ' ') failed" }
}

docker compose up -d --build --wait
if ($LASTEXITCODE -ne 0) { throw 'docker compose up failed' }

docker compose exec -T drupal chown -R www-data:www-data /opt/drupal/web/sites

$bootstrap = docker compose exec -T -u www-data drupal drush status --field=bootstrap 2>$null
if ("$bootstrap" -notmatch 'Successful') {
  Invoke-Drush site:install standard `
    "--db-url=mysql://drupal:$($cfg.DB_PASSWORD)@db/drupal" `
    '--site-name=WebCory' `
    --account-name=admin "--account-pass=$($cfg.ADMIN_PASSWORD)" -y
}

docker compose exec -T -u www-data drupal sh /opt/setup/enable-mail-settings.sh

Invoke-Drush pm:install studio_site -y
Invoke-Drush theme:install studio -y
Invoke-Drush config:set system.theme default studio -y
Invoke-Drush php:script /opt/setup/setup.php
Invoke-Drush cache:rebuild

"`nSite:  http://localhost:$($cfg.SITE_PORT)"
"Mail:  http://localhost:8025  (local inbox for everything the site sends)"
"Admin: http://localhost:$($cfg.SITE_PORT)/user/login  (user: admin, password: ADMIN_PASSWORD in .env)"
"Owner: http://localhost:$($cfg.SITE_PORT)/user/login  (user: owner, password: OWNER_PASSWORD in .env)"
