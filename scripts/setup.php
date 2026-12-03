<?php

/**
 * @file
 * Sets up content types, fields, menus, blocks and starter content.
 *
 * Run with: drush php:script /opt/setup/setup.php
 * Safe to run again: existing items are left alone, and starter items the
 * owner renamed or deleted in the CMS are not created again.
 */

use Drupal\block\Entity\Block;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;

/**
 * Creates a node type if it does not exist yet.
 */
function studio_setup_type(string $id, string $name, string $description): void {
  if (!NodeType::load($id)) {
    NodeType::create([
      'type' => $id,
      'name' => $name,
      'description' => $description,
      'display_submitted' => FALSE,
      'new_revision' => TRUE,
    ])->save();
    print "Created content type: $name\n";
  }
}

/**
 * Adds a field to a node type and shows it on the form and the page.
 */
function studio_setup_field(string $bundle, string $name, string $type, string $label, int $weight, array $options = []): void {
  if (!FieldStorageConfig::loadByName('node', $name)) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'type' => $type,
      'cardinality' => $options['cardinality'] ?? 1,
      'settings' => $options['storage'] ?? [],
    ])->save();
  }
  if (FieldConfig::loadByName('node', $bundle, $name)) {
    return;
  }
  FieldConfig::create([
    'field_name' => $name,
    'entity_type' => 'node',
    'bundle' => $bundle,
    'label' => $label,
    'description' => $options['description'] ?? '',
    'required' => $options['required'] ?? FALSE,
    'settings' => $options['field'] ?? [],
  ])->save();

  $displays = \Drupal::service('entity_display.repository');
  $displays->getFormDisplay('node', $bundle)
    ->setComponent($name, ['weight' => $weight])
    ->save();
  $displays->getViewDisplay('node', $bundle)
    ->setComponent($name, ['weight' => $weight, 'label' => $options['label'] ?? 'hidden'])
    ->save();
}

/**
 * Adds the shared summary and body fields.
 */
function studio_setup_text_fields(string $bundle, bool $with_body = TRUE): void {
  studio_setup_field($bundle, 'field_summary', 'string_long', 'Summary', 1, [
    'description' => 'One or two sentences. Shown on cards and at the top of the page.',
  ]);
  if ($with_body) {
    studio_setup_field($bundle, 'body', 'text_with_summary', 'Body', 5, [
      'field' => ['display_summary' => FALSE],
    ]);
  }
}

/**
 * Tells whether a starter item was already created on this site.
 *
 * Starter items (content, menu links, site name) are created once. After
 * that they belong to the site owner: if they rename or delete one in the
 * CMS, it must not come back on the next deploy.
 */
function studio_setup_seeded(string $key): bool {
  return in_array($key, \Drupal::state()->get('studio_setup.seeded', []), TRUE);
}

/**
 * Records that a starter item exists, so it is never created again.
 */
function studio_setup_mark_seeded(string $key): void {
  $seeded = \Drupal::state()->get('studio_setup.seeded', []);
  if (!in_array($key, $seeded, TRUE)) {
    $seeded[] = $key;
    \Drupal::state()->set('studio_setup.seeded', $seeded);
  }
}

// ---------------------------------------------------------------------------
// Content types.
// ---------------------------------------------------------------------------
studio_setup_type('service', 'Service', 'Something the studio offers, such as web development.');
studio_setup_text_fields('service');

studio_setup_type('project', 'Project', 'A portfolio entry shown on the Work page.');
studio_setup_text_fields('project');
studio_setup_field('project', 'field_client', 'string', 'Client', 2, ['label' => 'inline']);
studio_setup_field('project', 'field_services', 'entity_reference', 'Services', 3, [
  'cardinality' => -1,
  'label' => 'inline',
  'storage' => ['target_type' => 'node'],
  'field' => [
    'handler' => 'default:node',
    'handler_settings' => ['target_bundles' => ['service' => 'service']],
  ],
]);
studio_setup_field('project', 'field_url', 'link', 'Link', 4, [
  'label' => 'inline',
  'field' => ['link_type' => 16, 'title' => 0],
]);

studio_setup_type('document', 'Document', 'A downloadable web document: template, checklist, guide.');
studio_setup_text_fields('document');
studio_setup_field('document', 'field_doc_type', 'list_string', 'Document type', 2, [
  'label' => 'inline',
  'required' => TRUE,
  'storage' => [
    'allowed_values' => [
      'template' => 'Template',
      'checklist' => 'Checklist',
      'guide' => 'Guide',
      'policy' => 'Policy',
    ],
  ],
]);
studio_setup_field('document', 'field_file', 'file', 'File', 3, [
  'label' => 'above',
  'storage' => ['uri_scheme' => 'public'],
  'field' => [
    'file_extensions' => 'pdf doc docx xls xlsx ppt pptx odt ods txt md htm',
    'file_directory' => 'documents',
  ],
]);
$document_file_field = FieldConfig::loadByName('node', 'document', 'field_file');
$file_extensions = preg_split('/\s+/', trim($document_file_field->getSetting('file_extensions')));
if (!in_array('htm', $file_extensions, TRUE)) {
  $file_extensions[] = 'htm';
  $document_file_field->setSetting('file_extensions', implode(' ', $file_extensions))->save();
}

studio_setup_type('channel', 'Social channel', 'A social network the studio runs channels on.');
studio_setup_text_fields('channel', FALSE);
studio_setup_field('channel', 'field_url', 'link', 'Link', 4, [
  'label' => 'inline',
  'field' => ['link_type' => 16, 'title' => 0],
]);

studio_setup_type('plant', 'Plant', 'An indoor plant with practical growing and care information.');
studio_setup_text_fields('plant');
studio_setup_field('plant', 'field_botanical_name', 'string', 'Botanical name', 2, ['label' => 'inline']);
studio_setup_field('plant', 'field_light', 'string', 'Light', 3, ['label' => 'inline']);
studio_setup_field('plant', 'field_watering', 'string', 'Watering', 4, ['label' => 'inline']);
studio_setup_field('plant', 'field_care_level', 'list_string', 'Care level', 5, [
  'label' => 'inline',
  'storage' => [
    'allowed_values' => [
      'easy' => 'Easy',
      'moderate' => 'Moderate',
      'advanced' => 'Advanced',
    ],
  ],
]);

// Content editors can manage all five types.
$permissions = ['access site-wide contact form'];
user_role_grant_permissions('anonymous', $permissions);
user_role_grant_permissions('authenticated', $permissions);
if (\Drupal::entityTypeManager()->getStorage('user_role')->load('content_editor')) {
  $editor = [];
  foreach (['service', 'project', 'document', 'channel', 'plant'] as $bundle) {
    foreach (['create %s content', 'edit own %s content', 'edit any %s content', 'delete own %s content', 'delete any %s content', 'view %s revisions', 'revert %s revisions'] as $pattern) {
      $editor[] = sprintf($pattern, $bundle);
    }
  }
  user_role_grant_permissions('content_editor', $editor);

  // The site owner's account: user "owner" with the Content editor role,
  // created once with the password from OWNER_PASSWORD. After that the
  // account is the owner's: a changed password or name is left alone.
  $owner_password = getenv('OWNER_PASSWORD');
  if ($owner_password && !studio_setup_seeded('user:owner')) {
    $users = \Drupal::entityTypeManager()->getStorage('user');
    if (!$users->loadByProperties(['name' => 'owner'])) {
      $owner_mail = getenv('SITE_MAIL') ?: 'owner@example.com';
      if ($users->loadByProperties(['mail' => $owner_mail])) {
        $owner_mail = 'owner@example.com';
      }
      $users->create([
        'name' => 'owner',
        'mail' => $owner_mail,
        'pass' => $owner_password,
        'status' => 1,
        'roles' => ['content_editor'],
      ])->save();
      print "Created user: owner (Content editor)\n";
    }
    studio_setup_mark_seeded('user:owner');
  }
}

// ---------------------------------------------------------------------------
// Site settings.
// ---------------------------------------------------------------------------
$site = \Drupal::configFactory()->getEditable('system.site');
$site->set('page.front', '/home');
// The name and slogan are set once, then left to the owner. A site that
// already has a slogan was set up before this check existed: keep its values.
if (!studio_setup_seeded('site:name')) {
  if (!$site->get('slogan')) {
    $site->set('name', 'WebCory')
      ->set('slogan', 'One partner. Ongoing care. Continuous growth.');
  }
  studio_setup_mark_seeded('site:name');
}
$site->save();

// Site-wide contact form at /contact.
$contact_forms = \Drupal::entityTypeManager()->getStorage('contact_form');
if (!$contact_forms->load('enquiry')) {
  $contact_forms->create([
    'id' => 'enquiry',
    'label' => 'Start a project',
    'recipients' => [\Drupal::config('system.site')->get('mail')],
    'message' => 'Thank you. Your message has been sent.',
  ])->save();
}
\Drupal::configFactory()->getEditable('contact.settings')->set('default_form', 'enquiry')->save();

// Deliver contact messages to SITE_MAIL, unless the recipients were already
// changed in the CMS to a real address.
if ($site_mail = getenv('SITE_MAIL') ?: getenv('SMTP_FROM')) {
  $enquiry = $contact_forms->load('enquiry');
  $current = $enquiry->getRecipients();
  $untouched = !$current || !array_filter($current, fn($address) => !str_ends_with($address, '@example.com'));
  if ($untouched) {
    $enquiry->setRecipients([$site_mail])->save();
    print "Contact form now delivers to $site_mail
";
  }
}

// ---------------------------------------------------------------------------
// Blocks for the Studio theme.
// ---------------------------------------------------------------------------
$block_storage = \Drupal::entityTypeManager()->getStorage('block');
if (!$block_storage->load('studiosite_content')) {
  foreach ($block_storage->loadByProperties(['theme' => 'studio']) as $block) {
    $block->delete();
  }
  $blocks = [
    ['studiosite_messages', 'system_messages_block', 'highlighted', 0, 'Status messages'],
    ['studiosite_local_tasks', 'local_tasks_block', 'highlighted', 1, 'Tabs'],
    ['studiosite_local_actions', 'local_actions_block', 'highlighted', 2, 'Actions'],
    ['studiosite_page_title', 'page_title_block', 'content', 0, 'Page title'],
    ['studiosite_content', 'system_main_block', 'content', 1, 'Main content'],
    ['studiosite_main_menu', 'system_menu_block:main', 'primary_menu', 0, 'Main navigation'],
  ];
  foreach ($blocks as [$id, $plugin, $region, $weight, $label]) {
    Block::create([
      'id' => $id,
      'theme' => 'studio',
      'plugin' => $plugin,
      'region' => $region,
      'weight' => $weight,
      'settings' => ['label' => $label, 'label_display' => '0'],
    ])->save();
  }
  print "Placed blocks for the Studio theme\n";
}

// ---------------------------------------------------------------------------
// Main menu.
// ---------------------------------------------------------------------------
$menu_storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
$links = [
  'Services' => 'internal:/services',
  'Work' => 'internal:/work',
  'Documents' => 'internal:/documents',
  'Social' => 'internal:/social',
  'Contact' => 'internal:/contact',
  'Plants' => 'internal:/plants',
];
$weight = 0;
foreach ($links as $title => $uri) {
  $weight++;
  if (studio_setup_seeded("menu:$uri")) {
    continue;
  }
  if (!$menu_storage->loadByProperties(['menu_name' => 'main', 'link__uri' => $uri])) {
    MenuLinkContent::create([
      'title' => $title,
      'link' => ['uri' => $uri],
      'menu_name' => 'main',
      'weight' => $weight,
    ])->save();
  }
  studio_setup_mark_seeded("menu:$uri");
}
// The logo already links home, so the default "Home" link is not needed.
if (!studio_setup_seeded('menu:home-disabled')) {
  $menu_link_manager = \Drupal::service('plugin.manager.menu.link');
  if ($menu_link_manager->hasDefinition('standard.front_page')) {
    $menu_link_manager->updateDefinition('standard.front_page', ['enabled' => 0]);
  }
  studio_setup_mark_seeded('menu:home-disabled');
}

// ---------------------------------------------------------------------------
// Starter documents and plant examples: each is created once per site, also
// on sites installed before it was added here.
// ---------------------------------------------------------------------------
$node_storage = \Drupal::entityTypeManager()->getStorage('node');
$time = \Drupal::time()->getRequestTime() - 3600;
$create = function (array $values) use (&$time): Node {
  $time += 60;
  if (isset($values['body'])) {
    $values['body'] = ['value' => $values['body'], 'format' => 'basic_html'];
  }
  $node = Node::create($values + ['uid' => 1, 'status' => 1, 'created' => $time]);
  $node->save();
  return $node;
};

if (!studio_setup_seeded('document:monthly-social-plan')) {
$monthly_social_plan = [
  'title' => 'Monthly social plan',
  'alias' => '/documents/monthly-social-plan',
  'type' => 'template',
  'filename' => 'monthly-social-plan.htm',
  'summary' => 'A one-page plan for a month of posts across your channels.',
  'content' => <<<'HTML'
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Monthly Social Plan</title>
</head>
<body>
  <h1>Monthly Social Plan</h1>
  <p><strong>Month:</strong> ____________________</p>
  <p><strong>Channels:</strong> ____________________</p>
  <p><strong>Main theme this month:</strong> ____________________</p>
  <p><strong>Link to promote:</strong> ____________________</p>

  <h2>Week 1</h2>
  <ul><li>Post 1 - date / channel / topic / format / who approves</li><li>Post 2 - date / channel / topic / format / who approves</li></ul>
  <h2>Week 2</h2>
  <ul><li>Post 1 - date / channel / topic / format / who approves</li><li>Post 2 - date / channel / topic / format / who approves</li></ul>
  <h2>Week 3</h2>
  <ul><li>Post 1 - date / channel / topic / format / who approves</li><li>Post 2 - date / channel / topic / format / who approves</li></ul>
  <h2>Week 4</h2>
  <ul><li>Post 1 - date / channel / topic / format / who approves</li><li>Post 2 - date / channel / topic / format / who approves</li></ul>

  <h2>Stories and short video ideas</h2>
  <p>____________________________________________________________</p>
  <h2>Dates to remember</h2>
  <p>____________________________________________________________</p>

  <h2>End-of-month review</h2>
  <p><strong>What worked:</strong> __________________________________________</p>
  <p><strong>What did not:</strong> _________________________________________</p>
  <p><strong>Change for next month:</strong> _________________________________</p>
</body>
</html>
HTML,
];
$directory = 'public://documents';
\Drupal::service('file_system')->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
$monthly_plan_uri = $directory . '/' . $monthly_social_plan['filename'];
$monthly_plan_files = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $monthly_plan_uri]);
$monthly_plan_file = reset($monthly_plan_files);
$monthly_plan_path = \Drupal::service('file_system')->realpath($monthly_plan_uri);
if (!$monthly_plan_file || !$monthly_plan_path || !is_file($monthly_plan_path)) {
  $monthly_plan_file = \Drupal::service('file.repository')->writeData($monthly_social_plan['content'], $monthly_plan_uri, FileExists::Replace);
}

$document_storage = \Drupal::entityTypeManager()->getStorage('node');
$monthly_plan_ids = $document_storage->getQuery()
  ->accessCheck(FALSE)
  ->condition('type', 'document')
  ->condition('title', $monthly_social_plan['title'])
  ->range(0, 1)
  ->execute();
if ($monthly_plan_ids) {
  $monthly_plan_node = $document_storage->load(reset($monthly_plan_ids));
  if ((int) $monthly_plan_node->get('field_file')->target_id !== (int) $monthly_plan_file->id()) {
    $monthly_plan_node->set('field_file', ['target_id' => $monthly_plan_file->id()])->save();
  }
}
else {
  Node::create([
    'type' => 'document',
    'title' => $monthly_social_plan['title'],
    'path' => ['alias' => $monthly_social_plan['alias']],
    'field_summary' => $monthly_social_plan['summary'],
    'field_doc_type' => $monthly_social_plan['type'],
    'field_file' => ['target_id' => $monthly_plan_file->id()],
    'uid' => 1,
    'status' => 1,
  ])->save();
}
studio_setup_mark_seeded('document:monthly-social-plan');
}

$plants = [
  [
    'title' => 'Monstera deliciosa',
    'alias' => '/plants/monstera-deliciosa',
    'field_botanical_name' => 'Monstera deliciosa',
    'field_light' => 'Bright, indirect light',
    'field_watering' => 'Water when the top 2-3 cm of soil feels dry.',
    'field_care_level' => 'moderate',
    'field_summary' => 'A bold, tropical climber known for its large, naturally split leaves.',
    'body' => '<p>Give this Monstera room to climb and rotate it occasionally so each side gets light. Let the top layer of soil dry between waterings, and use a pot with good drainage.</p>',
  ],
  [
    'title' => 'Snake plant',
    'alias' => '/plants/snake-plant',
    'field_botanical_name' => 'Dracaena trifasciata',
    'field_light' => 'Low to bright, indirect light',
    'field_watering' => 'Let the soil dry out completely before watering.',
    'field_care_level' => 'easy',
    'field_summary' => 'An architectural, drought-tolerant plant that adapts to a range of light levels.',
    'body' => '<p>Snake plants prefer to dry between waterings. Use a free-draining potting mix, and take care not to leave the roots sitting in water.</p>',
  ],
  [
    'title' => 'Golden pothos',
    'alias' => '/plants/golden-pothos',
    'field_botanical_name' => 'Epipremnum aureum',
    'field_light' => 'Medium to bright, indirect light',
    'field_watering' => 'Water when the top few centimetres of soil are dry.',
    'field_care_level' => 'easy',
    'field_summary' => 'A forgiving trailing vine with heart-shaped leaves that bring greenery to shelves and hanging pots.',
    'body' => '<p>Place pothos in indirect light for the strongest leaf colour. Trim long stems to encourage fuller growth, and allow the soil surface to dry before watering again.</p>',
  ],
  [
    'title' => 'Spider plant',
    'alias' => '/plants/spider-plant',
    'field_botanical_name' => 'Chlorophytum comosum',
    'field_light' => 'Bright, indirect light',
    'field_watering' => 'Water when the top layer of soil is dry.',
    'field_care_level' => 'easy',
    'field_summary' => 'A resilient houseplant with arching striped leaves and small plantlets on trailing stems.',
    'body' => '<p>Keep a spider plant in bright, indirect light and water when the surface of the mix dries. It can produce small plantlets that are easy to root in their own pots.</p>',
  ],
];
foreach ($plants as $plant) {
  if (studio_setup_seeded('plant:' . $plant['alias'])) {
    continue;
  }
  $plant_ids = $node_storage->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'plant')
    ->condition('title', $plant['title'])
    ->range(0, 1)
    ->execute();
  if (!$plant_ids) {
    $values = $plant;
    unset($values['alias']);
    $values['type'] = 'plant';
    $values['path'] = ['alias' => $plant['alias']];
    $create($values);
  }
  studio_setup_mark_seeded('plant:' . $plant['alias']);
}

// The rest of the starter content is created once, on a site with no services.
$existing = $node_storage->getQuery()->accessCheck(FALSE)->condition('type', 'service')->range(0, 1)->execute();
if ($existing || studio_setup_seeded('content:starter')) {
  studio_setup_mark_seeded('content:starter');
  print "Starter content already present; plant examples checked\n";
  return;
}

$services = [];
$services['social'] = $create([
  'type' => 'service',
  'title' => 'Social Media Care & Growth',
  'path' => ['alias' => '/services/social-media-care-growth'],
  'field_summary' => 'We help businesses stay active, relevant, and visible on social media.',
  'body' => '<p>From everyday content management to creative campaigns and paid advertising, we take care of your social media presence so you can focus on running your business.</p><h2>Our services include</h2><ul><li>Social Media Management (Facebook, Instagram &amp; LinkedIn)</li><li>Content Creation &amp; Scheduling</li><li>Creative Graphics, Reels &amp; Short Videos</li><li>Social Media Strategy &amp; Content Planning</li><li>Community Management &amp; Engagement</li><li>Meta Advertising (Facebook &amp; Instagram Ads)</li><li>Campaign Management &amp; Optimization</li><li>Audience Growth &amp; Brand Awareness</li><li>Performance Monitoring &amp; Reporting</li><li>Ongoing Social Media Support &amp; Development</li></ul>',
]);
$services['web'] = $create([
  'type' => 'service',
  'title' => 'Website Care & Growth',
  'path' => ['alias' => '/services/website-care-growth'],
  'field_summary' => 'Your website should never stand still. We keep it updated, relevant, secure, and optimized to support your business goals.',
  'body' => '<p>From regular content updates to SEO improvements and ongoing website development, we make sure your digital presence continues to evolve.</p><h2>Our services include</h2><ul><li>Website Management &amp; Maintenance</li><li>Website Content Updates &amp; Optimization</li><li>CMS Management (Drupal, WordPress &amp; Other Platforms)</li><li>SEO &amp; Search Visibility Optimization</li><li>GEO &amp; AEO (AI Search Optimization)</li><li>Website Performance Monitoring</li><li>Google Analytics 4 &amp; Google Search Console</li><li>Landing Page Creation &amp; Updates</li><li>User Experience (UX) Improvements</li><li>Technical Maintenance &amp; Developer Coordination</li><li>Website Enhancements &amp; Ongoing Development</li><li>Continuous Website Support &amp; Optimization</li></ul>',
]);

$create([
  'type' => 'project',
  'title' => 'Sample project: company website',
  'path' => ['alias' => '/work/sample-company-website'],
  'field_client' => 'Sample entry',
  'field_summary' => 'Example portfolio entry. Replace it with a real project: what the client needed, what was built, what changed.',
  'field_services' => [$services['web']->id()],
  'body' => '<p>This is placeholder text. Edit this project in the CMS to describe a real one, or delete it.</p>',
]);
$create([
  'type' => 'project',
  'title' => 'Sample project: document library',
  'path' => ['alias' => '/work/sample-document-library'],
  'field_client' => 'Sample entry',
  'field_summary' => 'Example portfolio entry for a web documents project. Replace it with a real one.',
  'field_services' => [$services['web']->id()],
  'body' => '<p>This is placeholder text. Edit this project in the CMS to describe a real one, or delete it.</p>',
]);
$create([
  'type' => 'project',
  'title' => 'Sample project: social launch',
  'path' => ['alias' => '/work/sample-social-launch'],
  'field_client' => 'Sample entry',
  'field_summary' => 'Example portfolio entry for a social channels project. Replace it with a real one.',
  'field_services' => [$services['social']->id()],
  'body' => '<p>This is placeholder text. Edit this project in the CMS to describe a real one, or delete it.</p>',
]);

// Documents, each with a real downloadable file.
$directory = 'public://documents';
$documents = [
  [
    'title' => 'Website project brief',
    'alias' => '/documents/website-project-brief',
    'type' => 'template',
    'filename' => 'website-project-brief.txt',
    'summary' => 'Ten questions to answer before a website project starts. Fill it in and send it with your enquiry.',
    'content' => "WEBSITE PROJECT BRIEF\n=====================\n\n1. About you\n   Organisation, what you do, who to contact.\n\n2. Why now\n   What prompted this project? What is wrong with the current site, if there is one?\n\n3. Goals\n   What should the site achieve in its first year? How will you know it worked?\n\n4. Audience\n   Who visits, and what do they come to do?\n\n5. Content\n   What pages and content exist already? What needs to be written or photographed?\n\n6. Features\n   Forms, booking, shop, languages, document library, anything else.\n\n7. Editing\n   Who will update the site, and how often?\n\n8. Look and feel\n   Existing brand material. Sites you like and why.\n\n9. Social channels\n   Which channels do you use? Should we manage them for you?\n\n10. Timing and budget\n    Target launch date, fixed deadlines, budget range.\n",
  ],
  [
    'title' => 'Content handover checklist',
    'alias' => '/documents/content-handover-checklist',
    'type' => 'checklist',
    'filename' => 'content-handover-checklist.txt',
    'summary' => 'What to gather before the build starts, so content does not hold up the launch.',
    'content' => "CONTENT HANDOVER CHECKLIST\n==========================\n\nBrand\n[ ] Logo files (SVG or high-resolution PNG)\n[ ] Colours and fonts, if defined\n\nText\n[ ] Home page introduction\n[ ] One page per service or product\n[ ] About page\n[ ] Contact details and opening hours\n[ ] Legal pages (privacy, terms, cookies)\n\nMedia\n[ ] Photos you have the rights to use\n[ ] Captions and alt text for each image\n[ ] Documents to publish (PDF or source files)\n\nAccess\n[ ] Domain registrar login or a contact who has it\n[ ] Hosting details, if existing\n[ ] Social channel handles and admin access\n\nPeople\n[ ] Who signs off content\n[ ] Who will edit the site after launch\n",
  ],
];
foreach ($documents as $document) {
  $file = \Drupal::service('file.repository')->writeData($document['content'], $directory . '/' . $document['filename'], FileExists::Replace);
  $create([
    'type' => 'document',
    'title' => $document['title'],
    'path' => ['alias' => $document['alias']],
    'field_summary' => $document['summary'],
    'field_doc_type' => $document['type'],
    'field_file' => ['target_id' => $file->id()],
  ]);
}

$channels = [
  ['Facebook', 'Page management, community replies and Meta advertising.', NULL],
  ['Instagram', 'Posts, stories, reels and Meta advertising. Find us as @enkywebstudio.', 'https://www.instagram.com/enkywebstudio/'],
  ['LinkedIn', 'Company pages and posts for a professional audience.', NULL],
];
foreach ($channels as [$title, $summary, $url]) {
  $values = [
    'type' => 'channel',
    'title' => $title,
    'path' => ['alias' => '/social/' . strtolower($title)],
    'field_summary' => $summary,
  ];
  if ($url) {
    $values['field_url'] = ['uri' => $url];
  }
  $create($values);
}

studio_setup_mark_seeded('content:starter');
print "Created starter content\n";
