<?php

/**
 * @file
 * Removes the starter content so setup.php can create it again.
 *
 * Refuses to run once anything has been edited or added in the CMS.
 * Pass the number of starter nodes as the first argument.
 */

$expected = (int) ($extra[0] ?? 0);
$storage = \Drupal::entityTypeManager()->getStorage('node');
$ids = $storage->getQuery()->accessCheck(FALSE)->execute();
$revisions = (int) \Drupal::database()->query('SELECT COUNT(*) FROM {node_revision}')->fetchField();

if (count($ids) !== $expected || $revisions !== $expected) {
  print 'ABORT: content differs from the starter set (' . count($ids) . " nodes, $revisions revisions)\n";
  exit(1);
}
$storage->delete($storage->loadMultiple($ids));
print "Starter content cleared\n";
