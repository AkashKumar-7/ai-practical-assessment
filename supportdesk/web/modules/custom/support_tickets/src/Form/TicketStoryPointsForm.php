<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Service\TicketAccessService;
use Drupal\support_tickets\Service\TicketInlineAjaxHandler;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Inline form for updating story points on the ticket detail view.
 */
final class TicketStoryPointsForm extends FormBase {

  use TicketAjaxSubmitTrait;

  private const WRAPPER_ID = 'support-ticket-story-points-form-wrapper';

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
    return 'support_ticket_story_points_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface|null $support_ticket
   *   The ticket whose story points are being edited.
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?SupportTicketInterface $support_ticket = NULL): array {
    $form_state->disableCache();
    $support_ticket = $this->loadTicket($form_state, $support_ticket);
    if (!$support_ticket || !$this->ticketAccess->canEditStoryPoints($this->currentUser(), $support_ticket)) {
      return $form;
    }

    $this->wrapAjaxForm($form, self::WRAPPER_ID);

    $form['#attributes']['class'][] = 'support-ticket-story-points-form';

    $form['ticket_id'] = [
      '#type' => 'value',
      '#value' => $support_ticket->id(),
    ];

    $form['story_points'] = [
      '#type' => 'number',
      '#title' => $this->t('Story points'),
      '#min' => 0,
      '#max' => 10,
      '#default_value' => $support_ticket->getStoryPoints(),
      '#description' => $this->t('Changes save automatically.'),
      '#description_display' => 'invisible',
      '#attributes' => [
        'data-ticket-auto-submit' => 'number',
        'class' => ['support-ticket-sidebar-control'],
      ],
      '#ajax' => $this->ajaxAutoSubmitSettings(self::WRAPPER_ID),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $value = $form_state->getValue('story_points');
    if ($value === NULL || $value === '') {
      return;
    }

    $points = (int) $value;
    if ($points < 0 || $points > 10) {
      $form_state->setErrorByName('story_points', $this->t('Story points must be between 0 and 10.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $ticket_id = (int) $form_state->getValue('ticket_id');
    $points = (int) $form_state->getValue('story_points');

    $ticket = $this->entityTypeManager->getStorage('support_ticket')->load($ticket_id);
    if (!$ticket instanceof SupportTicketInterface) {
      return;
    }

    $ticket->setStoryPoints($points);
    $ticket->save();

    $this->messenger()->addStatus($this->t('Story points updated to @points.', [
      '@points' => $points,
    ]));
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

    if ($form_state->getValue('story_points') === NULL || $form_state->getValue('story_points') === '') {
      return TRUE;
    }

    return (int) $form_state->getValue('story_points') === $ticket->getStoryPoints();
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
