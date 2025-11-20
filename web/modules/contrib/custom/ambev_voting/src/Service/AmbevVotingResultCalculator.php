<?php

namespace Drupal\ambev_voting\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;

class AmbevVotingResultCalculator {

  protected $entityTypeManager;

  public function __construct(EntityTypeManagerInterface $entityTypeManager) {
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * Retorna resultados agregados usando SOMENTE a tabela ambev_voting_results.
   */
  public function getResults($question_public_id): array {
    $connection = \Drupal::database();

    $rows = $connection->select('ambev_voting_results', 'r')
      ->fields('r', ['option_id', 'option_title', 'votes'])
      ->condition('r.question_id', $question_public_id)
      ->execute()
      ->fetchAll();

    $options = [];
    $totalVotes = 0;

    foreach ($rows as $r) {
      $options[] = [
        'option_id' => $r->option_id,
        'option_title' => $r->option_title,
        'votes' => (int) $r->votes,
      ];
      $totalVotes += (int) $r->votes;
    }

    foreach ($options as &$opt) {
      $opt['percent'] = $totalVotes > 0
        ? round(($opt['votes'] / $totalVotes) * 100, 1)
        : 0;
    }
    unset($opt);

    usort($options, fn($a, $b) => $b['votes'] <=> $a['votes']);

    return [
      'total' => $totalVotes,
      'items' => $options,
    ];
  }
}
