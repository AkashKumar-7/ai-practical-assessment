<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Service\TicketAccessService;
use Drupal\support_tickets\Service\TicketInlineAjaxHandler;
use Drupal\user\Entity\User;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Inline form for assigning a ticket to a support agent on the detail view.
 */
final class TicketAssignmentForm extends FormBase {

  use TicketAjaxSubmitTrait;

  private const WRAPPER_ID = 'support-ticket-assignment-form-wrapper';

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly TicketAccessService $ticketAccess,
    private readonly TicketInlineAjaxHandler $ajaxHandlerService,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_type.manager'),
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
    return 'support_ticket_assignment_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface|null $support_ticket
   *   The ticket being assigned.
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?SupportTicketInterface $support_ticket = NULL): array {
    $form_state->disableCache();
    $support_ticket = $this->loadTicket($form_state, $support_ticket);
    if (!$support_ticket || !$this->ticketAccess->canAssignTicket($this->currentUser(), $support_ticket)) {
      return $form;
    }

    $this->wrapAjaxForm($form, self::WRAPPER_ID);

    $form['#attributes']['class'][] = 'support-ticket-assignment-form';

    $assigned_user = NULL;
    if ($support_ticket->getAssignedToId()) {
      $assigned_user = User::load($support_ticket->getAssignedToId());
    }

    $form['ticket_id'] = [
      '#type' => 'value',
      '#value' => $support_ticket->id(),
    ];

    $form['assigned_to'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Assigned to'),
      '#target_type' => 'user',
      '#selection_handler' => 'default:user',
      '#selection_settings' => $this->ticketAccess->getSupportAgentSelectionSettings(),
      '#default_value' => $assigned_user,
      '#description' => $this->t('Select a Support Agent from the list. Changes save when a valid agent is selected.'),
      '#description_display' => 'invisible',
      '#ajax' => $this->ajaxAutoSubmitSettings(self::WRAPPER_ID, 'autocompleteclose'),
      '#attributes' => [
        'class' => ['support-ticket-sidebar-control'],
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $assigned_to = $form_state->getValue('assigned_to');
    if ($assigned_to === NULL || $assigned_to === '' || $assigned_to === 0) {
      return;
    }

    if (!is_numeric($assigned_to)) {
      $form_state->setErrorByName('assigned_to', $this->t('Select a valid Support Agent from the autocomplete list.'));
      return;
    }

    $uid = (int) $assigned_to;
    if (!$this->ticketAccess->userIdIsSupportAgent($uid)) {
      $form_state->setErrorByName('assigned_to', $this->t('Tickets can only be assigned to Support Agent users.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $ticket_id = (int) $form_state->getValue('ticket_id');
    $assigned_to = $form_state->getValue('assigned_to');

    $ticket = $this->entityTypeManager->getStorage('support_ticket')->load($ticket_id);
    if (!$ticket instanceof SupportTicketInterface) {
      return;
    }

    $assignee_id = ($assigned_to === NULL || $assigned_to === '' || $assigned_to === 0)
      ? NULL
      : (int) $assigned_to;
    $ticket->setAssignedToId($assignee_id);
    $ticket->save();

    if ($assignee_id) {
      $user = User::load($assignee_id);
      $name = $user ? $user->getDisplayName() : (string) $assignee_id;
      $this->messenger()->addStatus($this->t('Ticket assigned to @name.', ['@name' => $name]));
    }
    else {
      $this->messenger()->addStatus($this->t('Ticket is now unassigned.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function shouldSkipAjaxSubmit(array &$form, FormStateInterface $form_state): bool {
    $ticket_id = (int) $form_state->getValue('ticket_id');
    $ticket = $this->entityTypeManager->getStorage('support_ticket')->load($ticket_id);
    if (!$ticket instanceof SupportTicketInterface) {
      return TRUE;
    }

    $assigned_to = $form_state->getValue('assigned_to');
    if ($assigned_to === NULL || $assigned_to === '' || $assigned_to === 0) {
      return $ticket->getAssignedToId() === NULL;
    }

    if (!is_numeric($assigned_to)) {
      return TRUE;
    }

    return (int) $assigned_to === $ticket->getAssignedToId();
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
