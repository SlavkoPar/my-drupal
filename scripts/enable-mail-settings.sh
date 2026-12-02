#!/bin/sh
# Local site only: make settings.php load the SMTP settings. Safe to run again.
set -e
SETTINGS=/opt/drupal/web/sites/default/settings.php
if ! grep -q 'settings.mail.php' "$SETTINGS"; then
  chmod u+w "$SETTINGS"
  printf "\nif (file_exists('/opt/hosted/settings.mail.php')) {\n  include '/opt/hosted/settings.mail.php';\n}\n" >> "$SETTINGS"
  chmod a-w "$SETTINGS"
  echo "Mail settings enabled"
fi
