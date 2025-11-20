<?php

namespace Drupal\ambev_voting\Form;

use Drupal\Core\Url;
use Drupal\Core\Link;
use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form handler para criar/editar perguntas de votação da Ambev.
 */
class AmbevVotingQuestionForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ambev_voting_question_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);

    // Garante que $this->entity esteja disponível (fallback).
    $entity = $this->entity;
    if ($entity === NULL) {
      $form_object = $form_state->getFormObject();
      if ($form_object && method_exists($form_object, 'getEntity')) {
        $entity = $form_object->getEntity();
        $this->entity = $entity;
      }
    }
    
    
    $form['question_id']['#access'] = FALSE;

    // Seção de opções de resposta.
    $form['options'] = [
      '#type' => 'details',
      '#title' => $this->t('Opções de resposta'),
      '#open' => TRUE,
      '#weight' => 100,
    ];


    // Monta tabela de opções apenas se a pergunta já existe.
    $options_rows = [];
    if ($entity && !$entity->isNew()) {
      $option_storage = \Drupal::entityTypeManager()->getStorage('ambev_voting_option');
      $options = $option_storage->loadByProperties(['question' => $entity->id()]);
      
      foreach ($options as $option) {
        $edit_url = Url::fromRoute('entity.ambev_voting_option.edit_form', [
          'ambev_voting_option' => $option->id(),
        ]);

        $delete_url = Url::fromRoute('entity.ambev_voting_option.delete_form', [
          'ambev_voting_option' => $option->id(),
        ]);

        $options_rows[] = [
          'data' => [
            'title' => $option->get('title')->value,
            'actions' => [
              'data' => [
                '#type' => 'operations',
                '#links' => [
                  'edit' => [
                    'title' => $this->t('Editar'),
                    'url' => $edit_url,
                  ],
                  'delete' => [
                    'title' => $this->t('Excluir'),
                    'url' => $delete_url,
                  ],
                ],
              ],
            ],
          ],
        ];

       
      }  
      
      $form['help'] = [
        '#type' => 'item',
        '#markup' => $this->t(
          '<p><strong>Use este formulário para cadastrar as perguntas de votação.</strong></p>' 
        ),
        '#weight' => -100,
      ];     

      $form['options']['add_option'] = [
        '#type' => 'link',
        '#title' => $this->t('Adicionar opção'),
        '#url' => Url::fromRoute('entity.ambev_voting_option.add_form', [], ['query' => ['question' => $entity->id()]]),
        '#attributes' => ['class' => ['button', 'button--primary']],
        '#weight' => -10,
      ];

    } else {
      
      // Ajuda rápida para o administrador - é nova.
      $form['help'] = [
        '#type' => 'item',
        '#markup' => $this->t(
          '<p><strong>Use este formulário para cadastrar as perguntas de votação.</strong></p>' .
          '<p>Após salvar a pergunta, você poderá adicionar, editar e excluir as opções de resposta na seção <strong>Opções de resposta</strong> abaixo.</p>'
        ),
        '#weight' => -100,
      ];

      // Se a pergunta for nova, instruir o usuário a salvar primeiro.
      $form['options']['notice'] = [
        '#type' => 'markup',
        '#markup' => '<p class="remark">' . $this->t('Salve a pergunta primeiro. Depois de salvar, você poderá adicionar, editar e excluir as opções de resposta aqui.') . '</p>',
        '#weight' => -10,
      ];
    }

    // Exibe tabela ou texto caso não exista opções.
    if (empty($options_rows)) {
      $form['options']['table'] = [
        '#type' => 'markup'
      ];
    }
    else {
      $header = [
        'title' => $this->t('Título'),
        'actions' => $this->t('Ações'),
      ];

      $form['options']['table'] = [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $options_rows,
        '#attributes' => [
          'class' => ['table', 'table--striped', 'table--bordered'],
        ],
      ];
    }


    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    // Validação para evitar títulos duplicados.    
    $entity = $this->entity;

    $title_value = $form_state->getValue('title');

    if (is_array($title_value) && isset($title_value[0]['value'])) {
      $title = trim($title_value[0]['value']);
    }
    else {
      $title = trim((string) $title_value);
    }

    if ($title === '') {
      return;
    }

    $storage = $this->entityTypeManager->getStorage('ambev_voting_question');
    $query = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('title', $title);

    // Se estiver editando, ignora a própria entidade.
    if (!$entity->isNew()) {
      $query->condition($entity->getEntityType()->getKey('id'), $entity->id(), '<>');
    }

    $ids = $query->range(0, 1)->execute();

    if (!empty($ids)) {
      $form_state->setErrorByName('title', $this->t('Já existe uma pergunta com este título. Use um título diferente.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $entity = $this->getEntity();
    $status = parent::save($form, $form_state);

    switch ($status) {
      case SAVED_NEW:
        $this->messenger()->addStatus($this->t(
          'Pergunta "@label" criada com sucesso.',
          ['@label' => $entity->label()]
        ));
        break;

      default:
        $this->messenger()->addStatus($this->t(
          'Pergunta "@label" atualizada com sucesso.',
          ['@label' => $entity->label()]
        ));
        break;
    }

    // Redireciona para a edição da pergunta.
    $form_state->setRedirect('entity.ambev_voting_question.edit_form', ['ambev_voting_question' => $entity->id()]);
  }

}
