<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Service\TicketCommentAjaxHandler;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * AJAX form for sorting ticket comments on the detail page.
 */
final class TicketCommentSortForm extends FormBase {

  public function __construct(
    private readonly TicketCommentAjaxHandler $commentAjaxHandler,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('support_tickets.comment_ajax'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_ticket_comment_sort_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface|null $support_ticket
   *   The ticket whose comments can be sorted.
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?SupportTicketInterface $support_ticket = NULL): array {
    if (!$support_ticket) {
      return $form;
    }

    $form_state->disableCache();

    if (!$form_state->has('comment_sort')) {
      $form_state->set('comment_sort', 'desc');
    }

    $sort = (string) $form_state->get('comment_sort');
    if (!in_array($sort, ['asc', 'desc'], TRUE)) {
      $sort = 'desc';
      $form_state->set('comment_sort', $sort);
    }

    $form['#prefix'] = '<div id="support-ticket-detail-comment-sort-wrapper" class="support-ticket-detail__comment-sort">';
    $form['#suffix'] = '</div>';
    $form['#attributes']['class'][] = 'support-ticket-comment-sort-form';

    $form['ticket_id'] = [
      '#type' => 'value',
      '#value' => $support_ticket->id(),
    ];

    $form['comment_sort'] = [
      '#type' => 'select',
      '#title' => $this->t('Sort comments'),
      '#title_display' => 'invisible',
      '#options' => [
        'desc' => $this->t('Latest to Oldest'),
        'asc' => $this->t('Oldest to Latest'),
      ],
      '#default_value' => $sort,
      '#ajax' => [
        'callback' => '::ajaxSort',
        'event' => 'change',
        'progress' => [
          'type' => 'throbber',
          'message' => NULL,
        ],
      ],
      '#attributes' => [
        'class' => ['support-ticket-comment-sort'],
      ],
    ];

    return $form;
  }

  /**
   * AJAX callback that re-renders the comment list with the selected sort.
   *
   * @param array $form
   *   The form structure.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   AJAX commands that replace the comments heading and list.
   */
  public function ajaxSort(array &$form, FormStateInterface $form_state): AjaxResponse {
    $ticket_id = (int) $form_state->getValue('ticket_id');
    $sort = (string) $form_state->getValue('comment_sort');
    if (!in_array($sort, ['asc', 'desc'], TRUE)) {
      $sort = 'desc';
    }

    if ($sort === $form_state->get('comment_sort')) {
      return new AjaxResponse();
    }

    $form_state->set('comment_sort', $sort);

    return $this->commentAjaxHandler->buildSortResponse($ticket_id, $sort);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Sorting is handled by ajaxSort().
  }

}
