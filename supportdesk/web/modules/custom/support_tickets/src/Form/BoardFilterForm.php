<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Exposed filter form for the agent My Board page.
 */
final class BoardFilterForm extends FormBase {

  public function __construct(
    private readonly SupportTicketStateMachine $stateMachine,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('support_tickets.state_machine'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_ticket_board_filter_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, string> $filters
   *   Active filter values from the query string.
   */
  public function buildForm(array $form, FormStateInterface $form_state, array $filters = []): array {
    $form['#method'] = 'get';
    $form['#action'] = Url::fromRoute('support_tickets.board')->toString();
    $form['#attributes']['class'][] = 'support-ticket-filter-form';
    $form['#attributes']['class'][] = 'support-ticket-board-filter-form';
    $form['#after_build'][] = [static::class, 'afterBuild'];

    $form['filters'] = [
      '#type' => 'container',
      '#tree' => FALSE,
      '#attributes' => ['class' => ['support-ticket-filter-form__layout']],
    ];

    $form['filters']['row_search'] = [
      '#type' => 'container',
      '#tree' => FALSE,
      '#attributes' => ['class' => ['support-ticket-filter-form__row', 'support-ticket-filter-form__row--search']],
    ];

    $form['filters']['row_search']['keyword'] = [
      '#type' => 'search',
      '#title' => $this->t('Keyword'),
      '#title_display' => 'before',
      '#default_value' => $filters['keyword'] ?? '',
      '#attributes' => [
        'class' => ['support-ticket-filter-form__input'],
        'placeholder' => $this->t('Search title or description'),
      ],
      '#wrapper_attributes' => ['class' => ['support-ticket-filter-form__item', 'support-ticket-filter-form__item--keyword']],
    ];

    $form['filters']['row_search']['status'] = [
      '#type' => 'select',
      '#title' => $this->t('Status'),
      '#title_display' => 'before',
      '#options' => ['' => $this->t('- Any status -')] + $this->stateMachine->getStatusLabels(),
      '#default_value' => $filters['status'] ?? '',
      '#attributes' => ['class' => ['support-ticket-filter-form__input']],
      '#wrapper_attributes' => ['class' => ['support-ticket-filter-form__item']],
    ];

    $form['filters']['row_search']['priority'] = [
      '#type' => 'select',
      '#title' => $this->t('Priority'),
      '#title_display' => 'before',
      '#options' => [
        '' => $this->t('- Any priority -'),
      ] + $this->stateMachine->getPriorityLabels(),
      '#default_value' => $filters['priority'] ?? '',
      '#attributes' => ['class' => ['support-ticket-filter-form__input']],
      '#wrapper_attributes' => ['class' => ['support-ticket-filter-form__item']],
    ];

    $form['filters']['row_dates'] = [
      '#type' => 'container',
      '#tree' => FALSE,
      '#attributes' => ['class' => ['support-ticket-filter-form__row', 'support-ticket-filter-form__row--dates']],
    ];

    $form['filters']['row_dates']['date_range'] = [
      '#type' => 'container',
      '#tree' => FALSE,
      '#attributes' => ['class' => ['support-ticket-filter-form__date-range']],
    ];

    $form['filters']['row_dates']['date_range']['from'] = [
      '#type' => 'date',
      '#title' => $this->t('Updated from'),
      '#title_display' => 'before',
      '#default_value' => $filters['from'] ?? '',
      '#attributes' => ['class' => ['support-ticket-filter-form__input']],
      '#wrapper_attributes' => ['class' => ['support-ticket-filter-form__item', 'support-ticket-filter-form__item--date']],
    ];

    $form['filters']['row_dates']['date_range']['to'] = [
      '#type' => 'date',
      '#title' => $this->t('Updated to'),
      '#title_display' => 'before',
      '#default_value' => $filters['to'] ?? '',
      '#attributes' => ['class' => ['support-ticket-filter-form__input']],
      '#wrapper_attributes' => ['class' => ['support-ticket-filter-form__item', 'support-ticket-filter-form__item--date']],
    ];

    $form['filters']['row_dates']['actions'] = [
      '#type' => 'actions',
      '#tree' => FALSE,
      '#attributes' => ['class' => ['support-ticket-filter-form__actions']],
    ];

    $form['filters']['row_dates']['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Apply filters'),
      '#name' => '',
      '#attributes' => ['class' => ['button', 'button--primary', 'support-ticket-filter-form__submit']],
    ];

    $form['filters']['row_dates']['actions']['reset'] = [
      '#type' => 'link',
      '#title' => $this->t('Reset'),
      '#url' => Url::fromRoute('support_tickets.board'),
      '#attributes' => ['class' => ['button', 'button--secondary', 'support-ticket-filter-form__reset']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // GET form — submission handled by the controller reading query params.
  }

  /**
   * Removes form tokens from GET submissions.
   */
  public static function afterBuild(array $form, FormStateInterface $form_state): array {
    foreach (['form_build_id', 'form_token', 'form_id'] as $key) {
      if (isset($form[$key])) {
        $form[$key]['#access'] = FALSE;
      }
    }

    return $form;
  }

}
