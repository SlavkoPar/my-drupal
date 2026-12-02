<?php

/**
 * @file
 * Sends a test message through the site contact form's mail path.
 *
 * Run with: drush php:script /opt/setup/test-mail.php
 */

use Drupal\contact\Entity\Message;
use Drupal\user\Entity\User;

$form_id = \Drupal::config('contact.settings')->get('default_form');
$form = \Drupal::entityTypeManager()->getStorage('contact_form')->load($form_id);
$message = Message::create([
  'contact_form' => $form_id,
  'name' => 'Mail test',
  'mail' => \Drupal::config('system.site')->get('mail'),
  'subject' => 'Test message from the website',
  'message' => 'If you can read this, outgoing email works.',
]);

print 'Transport: ' . \Drupal::config('system.mail')->get('interface.default') . "\n";
print 'From:      ' . \Drupal::config('system.site')->get('mail') . "\n";
print 'To:        ' . implode(', ', $form->getRecipients()) . "\n";

\Drupal::service('contact.mail_handler')->sendMailMessages($message, User::getAnonymousUser());
print "Sent (check the log with: drush watchdog:show --type=mail)\n";
