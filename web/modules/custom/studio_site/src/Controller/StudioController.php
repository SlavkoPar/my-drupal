<?php

namespace Drupal\studio_site\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\NodeInterface;

/**
 * Builds the home page and the listing pages from published content.
 */
class StudioController extends ControllerBase {

  /**
   * Home page.
   */
  public function home(): array {
    return [
      '#theme' => 'studio_home',
      '#services' => $this->items('service'),
      '#projects' => $this->items('project', 3, 'DESC'),
      '#documents' => $this->items('document', 3, 'DESC'),
      '#channels' => $this->items('channel'),
      '#cache' => ['tags' => ['node_list']],
    ];
  }

  /**
   * Services listing.
   */
  public function services(): array {
    return $this->listing('service', $this->t('Ongoing care for your social media and your website, from one partner.'));
  }

  /**
   * Portfolio listing.
   */
  public function work(): array {
    return $this->listing('project', $this->t('Selected projects.'), 'DESC');
  }

  /**
   * Documents listing.
   */
  public function documents(): array {
    return $this->listing('document', $this->t('Templates, checklists and guides you can download and use.'), 'DESC');
  }

  /**
   * Social channels listing.
   */
  public function social(): array {
    $build = $this->listing('channel', $this->t('We help businesses stay active, relevant, and visible on Facebook, Instagram and LinkedIn.'));
    // Show what the service includes, taken from the service page so it is
    // edited in one place.
    $path = \Drupal::service('path_alias.manager')->getPathByAlias('/services/social-media-care-growth');
    if (preg_match('#^/node/(\d+)$#', $path, $match)) {
      $service = $this->entityTypeManager()->getStorage('node')->load($match[1]);
      if ($service && $service->isPublished() && $service->hasField('body')) {
        $build['#extra'] = $service->get('body')->view(['label' => 'hidden']);
        $build['#more_url'] = $service->toUrl()->toString();
      }
    }
    return $build;
  }

  /**
   * Plants listing.
   */
  public function plants(): array {
    return $this->listing('plant', $this->t('A practical guide to choosing and caring for popular indoor plants.'));
  }

  /**
   * Builds a listing page for one content type.
   */
  protected function listing(string $bundle, $intro, string $direction = 'ASC'): array {
    return [
      '#theme' => 'studio_listing',
      '#kind' => $bundle,
      '#intro' => $intro,
      '#items' => $this->items($bundle, 0, $direction),
      '#empty' => $this->t('Nothing has been published here yet.'),
      '#cache' => ['tags' => ['node_list']],
    ];
  }

  /**
   * Loads published nodes of a type and turns them into template data.
   */
  protected function items(string $bundle, int $limit = 0, string $direction = 'ASC'): array {
    $storage = $this->entityTypeManager()->getStorage('node');
    $query = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', $bundle)
      ->condition('status', 1)
      ->sort('sticky', 'DESC')
      ->sort('created', $direction);
    if ($limit) {
      $query->range(0, $limit);
    }
    $items = [];
    foreach ($storage->loadMultiple($query->execute()) as $node) {
      $items[] = $this->item($node);
    }
    return $items;
  }

  /**
   * Template data for one node.
   */
  protected function item(NodeInterface $node): array {
    $item = [
      'kind' => $node->bundle(),
      'title' => $node->label(),
      'url' => $node->toUrl()->toString(),
      'summary' => $this->value($node, 'field_summary'),
    ];

    switch ($node->bundle()) {
      case 'project':
        $item['client'] = $this->value($node, 'field_client');
        $item['tags'] = [];
        if ($node->hasField('field_services')) {
          foreach ($node->get('field_services')->referencedEntities() as $service) {
            $item['tags'][] = $service->label();
          }
        }
        break;

      case 'document':
        $type = $this->value($node, 'field_doc_type');
        $item['doc_type'] = $type ? ucfirst(str_replace('_', ' ', $type)) : '';
        $file = $node->hasField('field_file') ? $node->get('field_file')->entity : NULL;
        if ($file) {
          $item['file_url'] = $file->createFileUrl();
          $item['file_ext'] = strtoupper(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
        }
        break;

      case 'channel':
        if ($node->hasField('field_url') && !$node->get('field_url')->isEmpty()) {
          $item['link'] = $node->get('field_url')->first()->getUrl()->toString();
        }
        break;

      case 'plant':
        $item['botanical_name'] = $this->value($node, 'field_botanical_name');
        $item['light'] = $this->value($node, 'field_light');
        $item['watering'] = $this->value($node, 'field_watering');
        $item['care_level'] = ucfirst($this->value($node, 'field_care_level'));
        break;
    }
    return $item;
  }

  /**
   * Reads a simple field value, or an empty string when it is not set.
   */
  protected function value(NodeInterface $node, string $field): string {
    if (!$node->hasField($field) || $node->get($field)->isEmpty()) {
      return '';
    }
    return (string) $node->get($field)->value;
  }

}
