#!/bin/sh
# Hosted start-up (Render and similar): when DATABASE_URL is set, configure
# Drupal from the environment, install the site on first boot, and apply
# updates on every boot. Locally DATABASE_URL is not set and this does nothing.
set -e

if [ -n "$DATABASE_URL" ]; then
  SITE=/opt/drupal/web/sites/default
  mkdir -p "$SITE/files"
  cp /opt/hosted/settings.php "$SITE/settings.php"
  chown www-data:www-data "$SITE" "$SITE/settings.php" "$SITE/files"

  # Apache listens on the port the host asks for.
  if [ -n "$PORT" ] && [ "$PORT" != "80" ]; then
    sed -i "s/^Listen 80$/Listen $PORT/" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:80>/<VirtualHost *:$PORT>/" /etc/apache2/sites-available/000-default.conf
  fi

  drush_www() { runuser -u www-data -- drush --root=/opt/drupal "$@"; }

  if drush_www status --field=bootstrap 2>/dev/null | grep -q Successful; then
    echo "Site already installed: applying updates"
    drush_www updatedb -y
  else
    echo "First boot: installing the site"
    if [ -z "$DRUPAL_ADMIN_PASSWORD" ]; then
      echo "DRUPAL_ADMIN_PASSWORD is not set" >&2
      exit 1
    fi
    drush_www site:install standard --site-name=WebCory \
      --account-name=admin --account-pass="$DRUPAL_ADMIN_PASSWORD" -y
    drush_www pm:install studio_site -y
    drush_www theme:install studio -y
    drush_www config:set system.theme default studio -y
  fi

  # Creates anything missing; never overwrites existing content.
  drush_www php:script /opt/setup/setup.php
  drush_www cache:rebuild
fi

exec docker-php-entrypoint "$@"
