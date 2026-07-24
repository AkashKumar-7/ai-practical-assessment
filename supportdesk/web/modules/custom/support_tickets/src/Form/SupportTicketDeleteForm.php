<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Confirm delete form for support tickets.
 */
final class SupportTicketDeleteForm extends ConfirmFormBase {

  protected ?SupportTicketInterface $ticket = NULL;

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_ticket_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?SupportTicketInterface $support_ticket = NULL): array {
    if (!$support_ticket instanceof SupportTicketInterface) {
      throw new NotFoundHttpException();
    }
    $this->ticket = $support_ticket;

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): TranslatableMarkup {
    return $this->t('Are you sure you want to delete ticket #%id: %title?', [
      '%id' => $this->ticket?->id(),
      '%title' => $this->ticket?->getTitle(),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): TranslatableMarkup {
    $message = (string) ($this->config('support_tickets.settings')->get('delete_warning_message')
      ?: 'Deleting this ticket will permanently remove all associated comments.');

    return $this->t('@message', ['@message' => $message]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return Url::fromRoute('support_tickets.ticket_view', [
      'support_ticket' => $this->ticket?->id(),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    if ($this->ticket) {
      $this->ticket->delete();
      $this->messenger()->addStatus($this->t('Ticket deleted.'));
    }

    $account = $this->currentUser();
    if ($account->hasPermission('view all support tickets')) {
      $form_state->setRedirect('support_tickets.ticket_list');
      return;
    }

    $form_state->setRedirect('support_tickets.my_requests');
  }

}
