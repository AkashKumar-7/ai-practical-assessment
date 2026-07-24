<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\HtmlCommand;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;

/**
 * Builds AJAX responses for inline ticket detail form updates.
 */
final class TicketInlineAjaxHandler {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly TicketDetailPartialBuilder $partialBuilder,
    private readonly AccountProxyInterface $currentUser,
  ) {}

  /**
   * Builds an AJAX response that refreshes ticket detail regions in place.
   *
   * @param int $ticket_id
   *   The support ticket entity ID.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   AJAX commands that refresh ticket detail regions.
   */
  public function buildSuccessResponse(int $ticket_id): AjaxResponse {
    return $this->buildRefreshResponse($ticket_id, TRUE);
  }

  /**
   * Builds an AJAX response that shows header messages after a failed update.
   *
   * @param int $ticket_id
   *   The support ticket entity ID.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   AJAX commands that refresh ticket detail regions with messages.
   */
  public function buildErrorResponse(int $ticket_id): AjaxResponse {
    return $this->buildRefreshResponse($ticket_id, TRUE);
  }

  /**
   * Builds an AJAX response that refreshes ticket detail regions.
   */
  private function buildRefreshResponse(int $ticket_id, bool $include_messages): AjaxResponse {
    $storage = $this->entityTypeManager->getStorage('support_ticket');
    $storage->resetCache([$ticket_id]);
    $ticket = $storage->load($ticket_id);
    if (!$ticket instanceof SupportTicketInterface) {
      return new AjaxResponse();
    }

    $account = $this->currentUser->getAccount();
    $response = new AjaxResponse();

    $response->addCommand(new HtmlCommand(
      '#support-ticket-detail-badges',
      $this->partialBuilder->buildHeaderBadges($ticket),
    ));
    $response->addCommand(new HtmlCommand(
      '#support-ticket-detail-header-meta',
      $this->partialBuilder->buildHeaderMeta($ticket, $account),
    ));
    $response->addCommand(new HtmlCommand(
      '#support-ticket-detail-meta-box',
      $this->partialBuilder->buildMetaBox($ticket, $account, TRUE),
    ));
    $response->addCommand(new HtmlCommand(
      '#support-ticket-detail-sidebar-forms',
      $this->partialBuilder->buildSidebarForms($ticket, $account, TRUE),
    ));
    $response->addCommand(new HtmlCommand(
      '#support-ticket-detail-sidebar-footer',
      $this->partialBuilder->buildSidebarFooter($ticket),
    ));

    if ($include_messages) {
      $response->addCommand(new HtmlCommand(
        '#support-ticket-detail-messages',
        ['#type' => 'status_messages'],
      ));
    }

    return $response;
  }

}
