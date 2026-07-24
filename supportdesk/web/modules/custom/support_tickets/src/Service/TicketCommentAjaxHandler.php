<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\HtmlCommand;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;

/**
 * Builds AJAX responses for ticket comment list updates.
 */
final class TicketCommentAjaxHandler {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly TicketDetailPartialBuilder $partialBuilder,
  ) {}

  /**
   * Builds an AJAX response that refreshes the sorted comment list in place.
   *
   * @param int $ticket_id
   *   The support ticket entity ID.
   * @param 'asc'|'desc' $sort
   *   Comment sort order for the list refresh.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   AJAX commands that replace the comments heading and list.
   */
  public function buildSortResponse(int $ticket_id, string $sort): AjaxResponse {
    return $this->buildListResponse(
      $ticket_id,
      $sort,
      TicketDetailPartialBuilder::COMMENTS_PER_PAGE,
    );
  }

  /**
   * Builds an AJAX response that reveals more comments.
   *
   * @param int $ticket_id
   *   The support ticket entity ID.
   * @param 'asc'|'desc' $sort
   *   Comment sort order for the list refresh.
   * @param int $current_limit
   *   Number of comments currently shown before loading the next batch.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   AJAX commands that replace the comments heading and list.
   */
  public function buildLoadMoreResponse(int $ticket_id, string $sort, int $current_limit): AjaxResponse {
    return $this->buildListResponse(
      $ticket_id,
      $sort,
      $current_limit + TicketDetailPartialBuilder::COMMENTS_PER_PAGE,
    );
  }

  /**
   * Builds an AJAX response that replaces the comment list and heading.
   *
   * @param int $ticket_id
   *   The support ticket entity ID.
   * @param 'asc'|'desc' $sort
   *   Comment sort order for the list refresh.
   * @param int $limit
   *   Maximum number of comments to include in the refreshed list.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   AJAX commands that replace the comments heading and list.
   */
  private function buildListResponse(int $ticket_id, string $sort, int $limit): AjaxResponse {
    $storage = $this->entityTypeManager->getStorage('support_ticket');
    $storage->resetCache([$ticket_id]);
    $ticket = $storage->load($ticket_id);
    if (!$ticket instanceof SupportTicketInterface) {
      return new AjaxResponse();
    }

    $response = new AjaxResponse();
    $response->addCommand(new HtmlCommand(
      '#support-ticket-detail-comments-title',
      $this->partialBuilder->buildCommentsHeading($ticket),
    ));
    $response->addCommand(new HtmlCommand(
      '#support-ticket-detail-comments-list',
      $this->partialBuilder->buildCommentsList($ticket, $sort, $limit),
    ));

    return $response;
  }

}
