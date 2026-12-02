FROM drupal:11-apache

# Drush is the command-line tool used to install and manage the site.
RUN composer require drush/drush --working-dir=/opt/drupal --no-interaction \
 && ln -sf /opt/drupal/vendor/bin/drush /usr/local/bin/drush \
 && mkdir -p /opt/drupal/config/sync \
 && chown -R www-data:www-data /opt/drupal/config /opt/drupal/web/sites

# Site code. Locally, docker-compose mounts these same folders over the copies
# so edits show up without rebuilding.
COPY web/modules/custom /opt/drupal/web/modules/custom
COPY web/themes/custom /opt/drupal/web/themes/custom
COPY scripts /opt/setup
COPY docker/settings.hosted.php /opt/hosted/settings.php
COPY docker/settings.mail.php /opt/hosted/settings.mail.php
COPY docker/entrypoint.sh /usr/local/bin/site-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/site-entrypoint && chmod +x /usr/local/bin/site-entrypoint

ENTRYPOINT ["site-entrypoint"]
CMD ["apache2-foreground"]
