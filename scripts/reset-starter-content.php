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
// Let setup.php create the starter content again.
$seeded = \Drupal::state()->get('studio_setup.seeded', []);
\Drupal::state()->set('studio_setup.seeded', array_values(array_filter(
  $seeded,
  fn($key) => !preg_match('/^(content|document|plant):/', $key),
)));
print "Starter content cleared\n";
