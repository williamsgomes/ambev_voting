<?php

namespace Drupal\ambev_voting\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\ambev_voting\Service\AmbevVotingAuditer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Batch\BatchBuilder;

/**
* Formulário de configurações globais do Ambev Voting.
*/
class AmbevVotingSettingsForm extends ConfigFormBase {

  protected AmbevVotingAuditer $auditer;

  public static function create(ContainerInterface $container) {
    /** @var static $instance */
    $instance = parent::create($container);
    $instance->auditer = $container->get('ambev_voting.auditer');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ambev_voting_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['ambev_voting.settings'];
  }  

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('ambev_voting.settings');

    $form['global_voting_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Habilitar votações (global)'),
      '#description' => $this->t('Se desmarcado, todas as votações do sistema ficam desabilitadas.'),
      '#default_value' => $config->get('global_voting_enabled') ?? TRUE,
    ];

    $form['audit'] = [
      '#type' => 'details',
      '#title' => $this->t('Auditoria de resultados'),
      '#open' => FALSE,
    ];

    $form['audit']['audit_info'] = [
      '#markup' => $this->t('Clique no botão abaixo para enfileirar todas as perguntas e rodar a auditoria dos resultados (recalcular a tabela de resultados agregados a partir dos votos).<br/>'),
    ];

    $form['audit']['audit_results'] = [
      '#type' => 'submit',
      '#value' => $this->t('Auditar resultados agora'),
      '#submit' => ['::submitAuditResults'],
      '#button_type' => 'secondary',
    ];

    $form['api'] = [
      '#type' => 'details',
      '#title' => $this->t('API externa'),
      '#open' => FALSE,
    ];

    $form['api']['api_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API key'),
      '#default_value' => $config->get('api_key'),
      '#description' => $this->t('Use este valor no header <code>X-Api-Key</code> ao chamar as rotas da API. Se deixar em branco e salvar, uma nova chave será gerada automaticamente.'),
      '#size' => 80,
    ];


    return parent::buildForm($form, $form_state);
  }


  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);

    $config = $this->configFactory->getEditable('ambev_voting.settings');

    // Global voting (se já existir).
    if ($form_state->hasValue('global_voting_enabled')) {
      $config->set('global_voting_enabled', (bool) $form_state->getValue('global_voting_enabled'));
    }

    // API key: se vazio, gera nova; senão, usa a informada.
    $api_key = trim((string) $form_state->getValue('api_key'));
    if ($api_key === '') {
      // Gera uma chave segura de 64 caracteres hex.
      $api_key = bin2hex(random_bytes(32));
    }

    $config->set('api_key', $api_key);
    $config->save();

    $this->messenger()->addStatus($this->t('Configurações do Ambev Voting salvas com sucesso.'));
  }



  /**
   * Submit para disparar auditoria em Batch.
   */
  public function submitAuditResults(array &$form, \Drupal\Core\Form\FormStateInterface $form_state) {
    $builder = new BatchBuilder();
    $builder
      ->setTitle($this->t('Auditando resultados de votação'))
      ->setInitMessage($this->t('Iniciando auditoria de resultados...'))
      ->setProgressMessage($this->t('Auditando...'))
      ->setErrorMessage($this->t('Ocorreu um erro durante a auditoria.'))
      ->addOperation('ambev_voting_batch_audit', [100])  // 100 perguntas por rodada
      ->setFinishCallback('ambev_voting_batch_audit_finished');

    batch_set($builder->toArray());
  }



}
