<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\EventSubscriber\MainContentViewSubscriber;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\RequestStack;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Form\TicketAssignmentForm;
use Drupal\support_tickets\Form\TicketStatusForm;
use Drupal\support_tickets\Form\TicketStoryPointsForm;
use Drupal\support_tickets\Form\TicketCommentSortForm;

/**
 * Builds ticket detail page sections for full page and AJAX refresh.
 */
final class TicketDetailPartialBuilder {

  use StringTranslationTrait;

  /** @var int Number of comments shown before the load-more link. */
  public const COMMENTS_PER_PAGE = 5;

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly SupportTicketStateMachine $stateMachine,
    private readonly TicketAccessService $ticketAccess,
    private readonly TicketManager $ticketManager,
    private readonly SupportTicketDateFormatter $ticketDateFormatter,
    private readonly FormBuilderInterface $formBuilder,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * Builds ticket summary data used across detail partials.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose summary is being built.
   *
   * @return array<string, mixed>
   *   Ticket summary variables for detail partial themes.
   */
  public function buildTicketSummary(SupportTicketInterface $ticket): array {
    $assignee = $this->t('Unassigned');
    if ($ticket->getAssignedToId()) {
      $user = $this->entityTypeManager->getStorage('user')->load($ticket->getAssignedToId());
      if ($user) {
        $assignee = $user->getDisplayName();
      }
    }

    $owner = $ticket->getOwner();
    $status_labels = $this->stateMachine->getStatusLabels();
    $description_field = $ticket->get('description');

    return [
      'id' => $ticket->id(),
      'title' => $ticket->getTitle(),
      'description' => $ticket->getDescription(),
      'description_display' => [
        '#type' => 'processed_text',
        '#text' => $description_field->value,
        '#format' => $description_field->format ?: 'plain_text',
      ],
      'priority' => $ticket->getPriority(),
      'priority_label' => $this->stateMachine->getPriorityLabels()[$ticket->getPriority()] ?? $ticket->getPriority(),
      'status' => $ticket->getStatus(),
      'status_label' => $status_labels[$ticket->getStatus()] ?? $ticket->getStatus(),
      'assignee' => $assignee,
      'author' => $owner ? $owner->getDisplayName() : $this->t('Unknown'),
      'created' => $this->formatCreatedDate($ticket),
      'updated' => $this->formatUpdatedDate($ticket),
      'updated_iso' => $this->ticketDateFormatter->formatHtmlDatetime((int) $ticket->get('changed')->value),
      'story_points' => $ticket->getStoryPoints(),
    ];
  }

  /**
   * Formats the ticket updated date for display.
   */
  private function formatUpdatedDate(SupportTicketInterface $ticket): string {
    return $this->ticketDateFormatter->formatTicket((int) $ticket->get('changed')->value);
  }

  /**
   * Formats the ticket created date for display.
   */
  private function formatCreatedDate(SupportTicketInterface $ticket): string {
    return $this->ticketDateFormatter->formatTicket((int) $ticket->get('created')->value);
  }

  /**
   * Builds header status and priority badges.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose badges are being rendered.
   *
   * @return array<string, mixed>
   *   Render array for the header badges theme.
   */
  public function buildHeaderBadges(SupportTicketInterface $ticket): array {
    return [
      '#theme' => 'support_ticket_detail_badges',
      '#ticket' => $this->buildTicketSummary($ticket),
    ];
  }

  /**
   * Builds the header metadata line.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose header metadata is being rendered.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account viewing the ticket detail page.
   *
   * @return array<string, mixed>
   *   Render array for the header metadata theme.
   */
  public function buildHeaderMeta(SupportTicketInterface $ticket, AccountInterface $account): array {
    $summary = $this->buildTicketSummary($ticket);

    return [
      '#theme' => 'support_ticket_detail_header_meta',
      '#ticket' => $summary,
      '#show_story_points' => !$this->ticketAccess->canEditStoryPoints($account, $ticket) && $summary['story_points'] > 0,
    ];
  }

  /**
   * Builds the sidebar priority display.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose priority is being displayed.
   *
   * @return array<string, mixed>
   *   Render array for the sidebar priority theme.
   */
  public function buildPriorityDisplay(SupportTicketInterface $ticket): array {
    return [
      '#theme' => 'support_ticket_detail_priority',
      '#ticket' => $this->buildTicketSummary($ticket),
    ];
  }

  /**
   * Builds the sidebar footer with last updated time.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose sidebar footer is being rendered.
   *
   * @return array<string, mixed>
   *   Render array for the sidebar footer theme.
   */
  public function buildSidebarFooter(SupportTicketInterface $ticket): array {
    return [
      '#theme' => 'support_ticket_detail_sidebar_footer',
      '#ticket' => $this->buildTicketSummary($ticket),
    ];
  }

  /**
   * Builds the comments list for the ticket detail page.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose comments are being rendered.
   * @param 'asc'|'desc' $sort
   *   Comment sort order.
   * @param int $limit
   *   Maximum number of comments to include in the initial list.
   *
   * @return array
   *   Render array for the comments list theme.
   */
  public function buildCommentsList(SupportTicketInterface $ticket, string $sort = 'desc', int $limit = self::COMMENTS_PER_PAGE): array {
    $total_count = $this->ticketManager->countComments((int) $ticket->id());
    $comments = $this->buildCommentItems($ticket, $sort, $limit);
    $has_more = $total_count > count($comments);

    return [
      '#theme' => 'support_ticket_detail_comments_list',
      '#comments' => $comments,
      '#total_count' => $total_count,
      '#has_more' => $has_more,
      '#sort' => $sort,
      '#ticket_id' => (int) $ticket->id(),
      '#load_more' => $has_more ? $this->buildLoadMoreLink($ticket, $sort, count($comments)) : NULL,
    ];
  }

  /**
   * Builds the comments section heading with total count.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose comment count is displayed.
   *
   * @return array
   *   Render array for the comments section heading.
   */
  public function buildCommentsHeading(SupportTicketInterface $ticket): array {
    $total_count = $this->ticketManager->countComments((int) $ticket->id());

    return [
      '#type' => 'html_tag',
      '#tag' => 'h2',
      '#value' => (string) $this->t('Comments (@count)', ['@count' => $total_count]),
      '#attributes' => [
        'id' => 'support-ticket-detail-comments-title',
        'class' => ['support-ticket-detail__section-title'],
      ],
    ];
  }

  /**
   * Builds comment sort form when comments exist.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose comments can be sorted.
   * @param bool $nested_ajax_refresh
   *   Whether this form is being rebuilt during a parent AJAX submission.
   *
   * @return array|null
   *   Render array for the sort form, or NULL when the ticket has no comments.
   */
  public function buildCommentSortForm(SupportTicketInterface $ticket, bool $nested_ajax_refresh = FALSE): ?array {
    if ($this->ticketManager->countComments((int) $ticket->id()) === 0) {
      return NULL;
    }

    return $this->buildFreshInlineForm(TicketCommentSortForm::class, $ticket, $nested_ajax_refresh);
  }

  /**
   * Builds render-ready comment rows for templates.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose comments are being rendered.
   * @param 'asc'|'desc' $sort
   *   Comment sort order.
   * @param int|null $limit
   *   Maximum number of comments to return, or NULL for all comments.
   *
   * @return list<array<string, mixed>>
   *   Comment row variables for the detail template.
   */
  public function buildCommentItems(SupportTicketInterface $ticket, string $sort = 'desc', ?int $limit = NULL): array {
    if (!in_array($sort, ['asc', 'desc'], TRUE)) {
      $sort = 'desc';
    }

    $sort_direction = $sort === 'asc' ? 'ASC' : 'DESC';
    $comments = $this->ticketManager->loadComments(
      (int) $ticket->id(),
      $sort_direction,
      0,
      $limit,
    );

    $comment_items = [];
    foreach ($comments as $comment) {
      $author = $comment->getOwner();
      $message_field = $comment->get('message');
      $comment_items[] = [
        'author' => $author ? $author->getDisplayName() : $this->t('Unknown'),
        'created' => $this->ticketDateFormatter->formatComment((int) $comment->get('created')->value),
        'created_iso' => $this->ticketDateFormatter->formatHtmlDatetime((int) $comment->get('created')->value),
        'message' => [
          '#type' => 'processed_text',
          '#text' => $message_field->value,
          '#format' => $message_field->format ?: 'plain_text',
        ],
      ];
    }

    return $comment_items;
  }

  /**
   * Builds the load-more link for additional comments.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose comments can be loaded.
   * @param 'asc'|'desc' $sort
   *   Comment sort order preserved in the load-more request.
   * @param int $current_count
   *   Number of comments already shown.
   *
   * @return array
   *   Render array for the AJAX load-more link.
   */
  private function buildLoadMoreLink(SupportTicketInterface $ticket, string $sort, int $current_count): array {
    return [
      '#type' => 'link',
      '#title' => $this->t('Load more comments'),
      '#url' => Url::fromRoute('support_tickets.ticket_comments_load_more', [
        'support_ticket' => $ticket->id(),
      ], [
        'query' => [
          'sort' => $sort,
          'limit' => $current_count,
        ],
      ]),
      '#attributes' => [
        'class' => [
          'button',
          'button--secondary',
          'use-ajax',
          'support-ticket-detail__load-more',
        ],
      ],
    ];
  }

  /**
   * Builds the sidebar details box.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose metadata box is being rendered.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account viewing the ticket detail page.
   * @param bool $nested_ajax_refresh
   *   Whether this partial is being rebuilt during a parent AJAX submission.
   *
   * @return array<string, mixed>
   *   Render array for the sidebar metadata box theme.
   */
  public function buildMetaBox(SupportTicketInterface $ticket, AccountInterface $account, bool $nested_ajax_refresh = FALSE): array {
    $summary = $this->buildTicketSummary($ticket);

    $status_form = NULL;
    $status_warning = NULL;
    if ($account->hasPermission('transition support tickets')) {
      if ($this->stateMachine->canChangeStatus($ticket) || $this->ticketAccess->canBypassStatusWorkflow($account)) {
        $status_form = $this->buildFreshInlineForm(TicketStatusForm::class, $ticket, $nested_ajax_refresh);
      }
      else {
        $status_warning = [
          '#type' => 'markup',
          '#markup' => '<div class="messages messages--warning">' . $this->t('@message', [
            '@message' => $this->stateMachine->getUnassignedStatusWarning(),
          ]) . '</div>',
        ];
      }
    }

    return [
      '#theme' => 'support_ticket_detail_meta_box',
      '#ticket' => $summary,
      '#show_assignee' => !$this->ticketAccess->canAssignTicket($account, $ticket),
      '#show_priority' => !$this->ticketAccess->canAssignTicket($account, $ticket),
      '#show_story_points' => !$this->ticketAccess->canEditStoryPoints($account, $ticket) && $summary['story_points'] > 0,
      '#status_form' => $status_form,
      '#status_warning' => $status_warning,
    ];
  }

  /**
   * Builds sidebar assignment and story points sections.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket whose sidebar forms are being rendered.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account viewing the ticket detail page.
   * @param bool $nested_ajax_refresh
   *   Whether this partial is being rebuilt during a parent AJAX submission.
   *
   * @return array<string, mixed>
   *   Render array for the sidebar forms theme.
   */
  public function buildSidebarForms(SupportTicketInterface $ticket, AccountInterface $account, bool $nested_ajax_refresh = FALSE): array {
    $assignment_form = NULL;
    if ($this->ticketAccess->canAssignTicket($account, $ticket)) {
      $assignment_form = $this->buildFreshInlineForm(TicketAssignmentForm::class, $ticket, $nested_ajax_refresh);
    }

    $priority_display = $assignment_form ? $this->buildPriorityDisplay($ticket) : NULL;

    $story_points_form = NULL;
    if ($this->ticketAccess->canEditStoryPoints($account, $ticket)) {
      $story_points_form = $this->buildFreshInlineForm(TicketStoryPointsForm::class, $ticket, $nested_ajax_refresh);
    }

    $summary = $this->buildTicketSummary($ticket);

    return [
      '#theme' => 'support_ticket_detail_sidebar_forms',
      '#ticket' => $summary,
      '#assignment_form' => $assignment_form,
      '#priority_display' => $priority_display,
      '#story_points_form' => $story_points_form,
    ];
  }

  /**
   * Builds an inline form with an isolated form state.
   *
   * Nested form builds during an active AJAX submission must not inherit the
   * parent request's AJAX flags, or FormBuilder will throw FormAjaxException.
   */
  private function buildFreshInlineForm(string $form_class, SupportTicketInterface $ticket, bool $nested_ajax_refresh = FALSE): array {
    $request = $this->requestStack->getCurrentRequest();
    $ajax_form = NULL;
    $wrapper_format = NULL;
    $saved_post = NULL;
    $saved_comment_sort = NULL;
    if ($nested_ajax_refresh && $request) {
      if ($request->query->has(FormBuilderInterface::AJAX_FORM_REQUEST)) {
        $ajax_form = $request->query->get(FormBuilderInterface::AJAX_FORM_REQUEST);
        $request->query->remove(FormBuilderInterface::AJAX_FORM_REQUEST);
      }
      if ($request->query->has(MainContentViewSubscriber::WRAPPER_FORMAT)) {
        $wrapper_format = $request->query->get(MainContentViewSubscriber::WRAPPER_FORMAT);
        $request->query->remove(MainContentViewSubscriber::WRAPPER_FORMAT);
      }
      if ($request->query->has('comment_sort')) {
        $saved_comment_sort = $request->query->get('comment_sort');
        $request->query->remove('comment_sort');
      }
      // Prevent rebuilt forms from re-processing the triggering submission.
      $saved_post = $request->request->all();
      $request->request = new InputBag();
    }

    try {
      $form_state = new FormState();
      $form_state->disableCache();
      $form_state->addBuildInfo('args', [$ticket]);
      return $this->formBuilder->buildForm($form_class, $form_state);
    }
    finally {
      if ($nested_ajax_refresh && $request) {
        if ($ajax_form !== NULL) {
          $request->query->set(FormBuilderInterface::AJAX_FORM_REQUEST, $ajax_form);
        }
        if ($wrapper_format !== NULL) {
          $request->query->set(MainContentViewSubscriber::WRAPPER_FORMAT, $wrapper_format);
        }
        if ($saved_comment_sort !== NULL) {
          $request->query->set('comment_sort', $saved_comment_sort);
        }
        if ($saved_post !== NULL) {
          $request->request = new InputBag($saved_post);
        }
      }
    }
  }

}
