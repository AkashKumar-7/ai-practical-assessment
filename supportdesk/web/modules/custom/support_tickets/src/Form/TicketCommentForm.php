<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\support_tickets\Entity\SupportTicketCommentInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Inline comment form on ticket detail page.
 */
final class TicketCommentForm extends FormBase {

  private const TEXT_FORMAT = 'basic_html';

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly AccountProxyInterface $currentUser,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('current_user'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_ticket_comment_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface|null $support_ticket
   *   The ticket receiving the comment.
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?SupportTicketInterface $support_ticket = NULL): array {
    $form['#attributes']['class'][] = 'support-ticket-comment-form';

    $form['ticket_id'] = [
      '#type' => 'value',
      '#value' => $support_ticket?->id(),
    ];

    $form['message'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Add a comment'),
      '#format' => self::TEXT_FORMAT,
      '#rows' => 3,
      '#required' => TRUE,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Post comment'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $message = $form_state->getValue('message');
    $value = is_array($message) ? trim((string) ($message['value'] ?? '')) : '';
    if ($value === '' || trim(strip_tags($value)) === '') {
      $form_state->setErrorByName('message', $this->t('Comment message is required.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $ticket_id = (int) $form_state->getValue('ticket_id');
    $message = $form_state->getValue('message');

    /** @var \Drupal\support_tickets\Entity\SupportTicketCommentInterface $comment */
    $comment = $this->entityTypeManager->getStorage('support_ticket_comment')->create([
      'ticket_id' => $ticket_id,
      'message' => [
        'value' => $message['value'],
        'format' => $message['format'] ?? self::TEXT_FORMAT,
      ],
      'uid' => $this->currentUser->id(),
    ]);
    $comment->save();

    $this->messenger()->addStatus($this->t('Comment posted.'));
    $form_state->setRedirect('support_tickets.ticket_view', [
      'support_ticket' => $ticket_id,
    ]);
  }

}
