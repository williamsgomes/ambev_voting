<?php

namespace Drupal\ambev_voting\Service;

use Drupal\Core\Database\Connection;
use Psr\Log\LoggerInterface;

/**
 * Auditor que sincroniza/valida ambev_voting_results com agregação de votos.
 */
class AmbevVotingAuditer {

  protected Connection $connection;
  protected LoggerInterface $logger;

  public function __construct(Connection $connection, LoggerInterface $logger) {
    $this->connection = $connection;
    $this->logger = $logger;
  }

  /**
   * Retorna todos os question_id_snapshot distintos presentes na tabela de votos.
   */
  public function getDistinctQuestionIds(): array {
    $query = $this->connection->select('ambev_voting_vote', 'v');
    $query->addExpression('DISTINCT v.question_id_snapshot', 'question_id_snapshot');
    $query->isNotNull('v.question_id_snapshot');
    $query->orderBy('v.question_id_snapshot', 'ASC');

    $ids = $query->execute()->fetchCol();
    return array_values(array_filter($ids, static fn($v) => $v !== NULL && $v !== ''));
  }

  /**
   * Processa UMA pergunta (um question_id_snapshot) e reconcilia com ambev_voting_results.
   */
  public function processQuestion(string $question_id): array {
    $report = [
      'inserted' => 0,
      'updated'  => 0,
      'deleted'  => 0,
    ];

    if ($question_id === '' || $question_id === NULL) {
      return $report;
    }

    // Agregação atual a partir da tabela de votos.
    $agg_query = $this->connection->select('ambev_voting_vote', 'v');
    $agg_query->addField('v', 'option_id_snapshot', 'option_id');
    $agg_query->addField('v', 'option_title_snapshot', 'option_title');
    // coluna VID não existe na tua tabela, então conte por snapshot mesmo
    $agg_query->addExpression('COUNT(*)', 'cnt');
    $agg_query->condition('v.question_id_snapshot', $question_id);
    $agg_query->groupBy('v.option_id_snapshot');
    $agg_query->groupBy('v.option_title_snapshot');

    $agg_rows = $agg_query->execute()->fetchAll();

    $agg_map = [];
    foreach ($agg_rows as $r) {
      $optId = $r->option_id;        // aqui é o option_id PUBLICO
      $optTitle = $r->option_title;
      $count = (int) $r->cnt;

      // se por algum motivo estiver null, tratamos como string vazia
      $key = $optId ?? '';
      $agg_map[$key] = [
        'title' => $optTitle,
        'count' => $count,
      ];
    }

    // Linhas atuais em ambev_voting_results.
    $current_rows = $this->connection->select('ambev_voting_results', 'r')
      ->fields('r', ['option_id', 'option_title', 'votes'])
      ->condition('r.question_id', $question_id)
      ->execute()
      ->fetchAll();

    $current_map = [];
    foreach ($current_rows as $row) {
      $current_map[(string) $row->option_id] = [
        'title' => $row->option_title,
        'votes' => (int) $row->votes,
      ];
    }

    $t = $this->connection->startTransaction('ambev_voting_audit_' . md5($question_id));

    try {
      // Inserir / atualizar com base no agg_map.
      foreach ($agg_map as $optPublicId => $data) {
        $title = $data['title'];
        $count = $data['count'];

        if (isset($current_map[$optPublicId])) {
          if ($current_map[$optPublicId]['votes'] !== $count
            || $current_map[$optPublicId]['title'] !== $title) {

            $this->connection->update('ambev_voting_results')
              ->fields([
                'votes'        => $count,
                'option_title' => $title,
                'updated_at'   => time(),
              ])
              ->condition('question_id', $question_id)
              ->condition('option_id', $optPublicId)
              ->execute();

            $report['updated']++;
          }
          unset($current_map[$optPublicId]);
        }
        else {
          // inserir nova linha
          $this->connection->insert('ambev_voting_results')
            ->fields([
              'question_id'    => $question_id,
              'question_title' => NULL,
              'option_id'      => $optPublicId,
              'option_title'   => $title,
              'votes'          => $count,
              'updated_at'     => time(),
            ])->execute();

          $report['inserted']++;
        }
      }

      // O que sobrou em current_map não existe mais nos votos -> deletar.
      if (!empty($current_map)) {
        foreach ($current_map as $optId => $row) {
          $this->connection->delete('ambev_voting_results')
            ->condition('question_id', $question_id)
            ->condition('option_id', $optId)
            ->execute();
          $report['deleted']++;
        }
      }
    }
    catch (\Exception $e) {
      // rollback automático ao sair do escopo da transaction
      $this->logger->error('Erro ao auditar question @qid: @m', [
        '@qid' => $question_id,
        '@m'   => $e->getMessage(),
      ]);
    }

    return $report;
  }

}
