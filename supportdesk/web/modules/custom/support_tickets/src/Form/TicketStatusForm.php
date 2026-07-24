<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Exception\InvalidStatusTransitionException;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Drupal\support_tickets\Service\TicketAccessService;
use Drupal\support_tickets\Service\TicketInlineAjaxHandler;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for changing ticket status through valid transitions.
 */
final class TicketStatusForm extends FormBase {

  use TicketAjaxSubmitTrait;

  private const WRAPPER_ID = 'support-ticket-status-form-wrapper';

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly SupportTicketStateMachine $stateMachine,
    private readonly TicketAccessService $ticketAccess,
    private readonly TicketInlineAjaxHandler $ajaxHandlerService,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('support_tickets.state_machine'),
      $container->get('support_tickets.ticket_access'),
      $container->get('support_tickets.inline_ajax'),
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function ajaxHandler(): TicketInlineAjaxHandler {
    return $this->ajaxHandlerService;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_ticket_status_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface|null $support_ticket
   *   The ticket whose status is being changed.
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?SupportTicketInterface $support_ticket = NULL): array {
    $form_state->disableCache();
    $support_ticket = $this->loadTicket($form_state, $support_ticket);
    if (!$support_ticket) {
      return $form;
    }

    $this->wrapAjaxForm($form, self::WRAPPER_ID);

    $form['#attributes']['class'][] = 'support-ticket-status-form';

    $form['ticket_id'] = [
      '#type' => 'value',
      '#value' => $support_ticket->id(),
    ];

    $account = $this->currentUser();
    $bypass_workflow = $this->ticketAccess->canBypassStatusWorkflow($account);

    if (!$bypass_workflow && !$this->stateMachine->canChangeStatus($support_ticket)) {
      $form['unassigned_warning'] = [
        '#type' => 'item',
        '#markup' => '<div class="messages messages--warning">' . $this->t('@message', [
          '@message' => $this->stateMachine->getUnassignedStatusWarning(),
        ]) . '</div>',
      ];
      return $form;
    }

    $labels = $this->stateMachine->getStatusLabels();
    $current_status = $support_ticket->getStatus();
    $options = $this->buildStatusOptions($support_ticket, $bypass_workflow, $labels);
    $can_change = count($options) > 1;

    if (!$can_change && !$bypass_workflow) {
      $form['new_status'] = [
        '#type' => 'select',
        '#title' => $this->t('Status'),
        '#title_display' => 'invisible',
        '#options' => $options,
        '#default_value' => $current_status,
        '#disabled' => TRUE,
        '#attributes' => [
          'class' => ['support-ticket-status-select'],
          'data-support-ticket-status-select' => 'true',
        ],
        '#options_attributes' => $this->stateMachine->getStatusOptionAttributes($options),
      ];
      return $form;
    }

    $form['new_status'] = [
      '#type' => 'select',
      '#title' => $this->t('Status'),
      '#title_display' => 'invisible',
      '#options' => $options,
      '#default_value' => $current_status,
      '#required' => TRUE,
      '#ajax' => $this->ajaxAutoSubmitSettings(self::WRAPPER_ID),
      '#attributes' => [
        'class' => ['support-ticket-status-select'],
        'data-support-ticket-status-select' => 'true',
      ],
      '#options_attributes' => $this->stateMachine->getStatusOptionAttributes($options),
    ];

    if ($bypass_workflow) {
      $form['new_status']['#description'] = $this->t('Administrators can set any status.');
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $new_status = (string) $form_state->getValue('new_status');
    if ($new_status === '') {
      $form_state->setErrorByName('new_status', $this->t('Select a status to continue.'));
      return;
    }

    $ticket_id = (int) $form_state->getValue('ticket_id');
    $ticket = $this->entityTypeManager->getStorage('support_ticket')->load($ticket_id);
    if (!$ticket instanceof SupportTicketInterface) {
      $form_state->setErrorByName('new_status', $this->t('Ticket not found.'));
      return;
    }

    if (!$this->ticketAccess->canBypassStatusWorkflow($this->currentUser())) {
      if (!$this->stateMachine->isValidTransition($ticket->getStatus(), $new_status)) {
        $form_state->setErrorByName('new_status', $this->t('Invalid status transition.'));
        return;
      }

      if (!$this->stateMachine->canChangeStatus($ticket)) {
        $form_state->setErrorByName('new_status', $this->t('@message', [
          '@message' => $this->stateMachine->getUnassignedStatusWarning(),
        ]));
      }
      return;
    }

    if (!array_key_exists($new_status, $this->stateMachine->getStatusLabels())) {
      $form_state->setErrorByName('new_status', $this->t('Select a valid status.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $ticket_id = (int) $form_state->getValue('ticket_id');
    $new_status = (string) $form_state->getValue('new_status');

    $ticket = $this->entityTypeManager->getStorage('support_ticket')->load($ticket_id);
    if (!$ticket instanceof SupportTicketInterface) {
      return;
    }

    $labels = $this->stateMachine->getStatusLabels();

    if ($this->ticketAccess->canBypassStatusWorkflow($this->currentUser())) {
      $ticket->setForceTransition(TRUE);
      $ticket->setStatus($new_status);
      $ticket->save();
      $this->messenger()->addStatus($this->t('Ticket status updated to @status.', [
        '@status' => $labels[$new_status] ?? $new_status,
      ]));
      return;
    }

    try {
      $this->stateMachine->transitionTicket($ticket, $new_status);
      $ticket->save();
      $labels = $this->stateMachine->getStatusLabels();
      $this->messenger()->addStatus($this->t('Ticket status updated to @status.', [
        '@status' => $labels[$new_status] ?? $new_status,
      ]));
    }
    catch (InvalidStatusTransitionException $e) {
      $this->messenger()->addError($e->getMessage());
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function shouldSkipAjaxSubmit(array &$form, FormStateInterface $form_state): bool {
    $new_status = (string) $form_state->getValue('new_status');
    if ($new_status === '') {
      return TRUE;
    }

    $ticket_id = (int) $form_state->getValue('ticket_id');
    $ticket = $this->entityTypeManager->getStorage('support_ticket')->load($ticket_id);
    if (!$ticket instanceof SupportTicketInterface) {
      return TRUE;
    }

    return $new_status === $ticket->getStatus();
  }

  /**
   * Builds selectable status options for the form.
   *
   * @param array<string, string> $labels
   *
   * @return array<string, string>
   */
  private function buildStatusOptions(SupportTicketInterface $ticket, bool $bypass_workflow, array $labels): array {
    $current = $ticket->getStatus();

    if ($bypass_workflow) {
      return $labels;
    }

    $options = [
      $current => $labels[$current] ?? $current,
    ];
    foreach ($this->stateMachine->getAllowedTransitions($current) as $status) {
      $options[$status] = $labels[$status] ?? $status;
    }

    return $options;
  }

  /**
   * Loads the ticket for form builds and AJAX rebuilds.
   */
  private function loadTicket(FormStateInterface $form_state, ?SupportTicketInterface $support_ticket = NULL): ?SupportTicketInterface {
    if ($support_ticket) {
      $form_state->set('ticket_id', $support_ticket->id());
      return $support_ticket;
    }

    $ticket_id = $form_state->get('ticket_id') ?? $form_state->getValue('ticket_id');
    if (!$ticket_id) {
      return NULL;
    }

    $ticket = $this->entityTypeManager->getStorage('support_ticket')->load((int) $ticket_id);
    return $ticket instanceof SupportTicketInterface ? $ticket : NULL;
  }

}
