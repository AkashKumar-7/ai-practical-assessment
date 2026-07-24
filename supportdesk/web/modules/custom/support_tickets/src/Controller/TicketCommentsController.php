<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Controller;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Service\TicketCommentAjaxHandler;
use Drupal\support_tickets\Service\TicketDetailPartialBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * AJAX endpoints for ticket comment lists.
 */
final class TicketCommentsController extends ControllerBase {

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
   * Loads the next batch of comments for a ticket.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $support_ticket
   *   The ticket whose comments are being loaded.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request, used to read sort and limit query parameters.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   AJAX commands that replace the comments heading and list.
   */
  public function loadMore(SupportTicketInterface $support_ticket, Request $request): AjaxResponse {
    $sort = (string) $request->query->get('sort', 'desc');
    if (!in_array($sort, ['asc', 'desc'], TRUE)) {
      $sort = 'desc';
    }

    $current_limit = max(
      TicketDetailPartialBuilder::COMMENTS_PER_PAGE,
      $request->query->getInt('limit', TicketDetailPartialBuilder::COMMENTS_PER_PAGE),
    );

    return $this->commentAjaxHandler->buildLoadMoreResponse(
      (int) $support_ticket->id(),
      $sort,
      $current_limit,
    );
  }

}
