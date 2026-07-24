<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Compact exposed filter form for the customer My Requests page.
 */
final class CustomerRequestsFilterForm extends FormBase {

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
    return 'support_ticket_customer_requests_filter_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, string> $filters
   *   Active filter values from the query string.
   */
  public function buildForm(array $form, FormStateInterface $form_state, array $filters = []): array {
    $form['#method'] = 'get';
    $form['#action'] = Url::fromRoute('support_tickets.my_requests')->toString();
    $form['#attributes']['class'][] = 'support-ticket-customer-filter-form';
    $form['#after_build'][] = [static::class, 'afterBuild'];

    $form['filters'] = [
      '#type' => 'container',
      '#tree' => FALSE,
      '#attributes' => ['class' => ['support-ticket-customer-filter-form__row']],
    ];

    $form['filters']['keyword'] = [
      '#type' => 'search',
      '#title' => $this->t('Search'),
      '#title_display' => 'invisible',
      '#default_value' => $filters['keyword'] ?? '',
      '#attributes' => [
        'class' => ['support-ticket-customer-filter-form__input'],
        'placeholder' => $this->t('Search your requests'),
      ],
      '#wrapper_attributes' => ['class' => ['support-ticket-customer-filter-form__item']],
    ];

    $form['filters']['status'] = [
      '#type' => 'select',
      '#title' => $this->t('Status'),
      '#title_display' => 'invisible',
      '#options' => ['' => $this->t('All statuses')] + $this->stateMachine->getStatusLabels(),
      '#default_value' => $filters['status'] ?? '',
      '#attributes' => ['class' => ['support-ticket-customer-filter-form__input']],
      '#wrapper_attributes' => ['class' => ['support-ticket-customer-filter-form__item']],
    ];

    $form['filters']['priority'] = [
      '#type' => 'select',
      '#title' => $this->t('Priority'),
      '#title_display' => 'invisible',
      '#options' => [
        '' => $this->t('All priorities'),
      ] + $this->stateMachine->getPriorityLabels(),
      '#default_value' => $filters['priority'] ?? '',
      '#attributes' => ['class' => ['support-ticket-customer-filter-form__input']],
      '#wrapper_attributes' => ['class' => ['support-ticket-customer-filter-form__item']],
    ];

    $form['filters']['actions'] = [
      '#type' => 'actions',
      '#tree' => FALSE,
      '#attributes' => ['class' => ['support-ticket-customer-filter-form__actions']],
    ];

    $form['filters']['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Search'),
      '#name' => '',
      '#attributes' => ['class' => ['button', 'button--primary', 'support-ticket-customer-filter-form__submit']],
    ];

    $form['filters']['actions']['reset'] = [
      '#type' => 'link',
      '#title' => $this->t('Reset'),
      '#url' => Url::fromRoute('support_tickets.my_requests'),
      '#attributes' => ['class' => ['button', 'button--secondary', 'support-ticket-customer-filter-form__reset']],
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
