<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\Core\Url;
use Drupal\support_tickets\Form\TicketFilterForm;
use Drupal\support_tickets\Service\SupportTicketDateFormatter;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Drupal\support_tickets\Service\TicketManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for ticket list page.
 */
final class TicketListController extends ControllerBase {

  private const PER_PAGE = 10;

  public function __construct(
    EntityTypeManagerInterface $entityTypeManager,
    private readonly TicketManager $ticketManager,
    private readonly SupportTicketStateMachine $stateMachine,
    private readonly PagerManagerInterface $pagerManager,
    private readonly SupportTicketDateFormatter $ticketDateFormatter,
  ) {
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('support_tickets.ticket_manager'),
      $container->get('support_tickets.state_machine'),
      $container->get('pager.manager'),
      $container->get('support_tickets.date_formatter'),
    );
  }

  /**
   * Lists tickets with search and filter.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array<string, mixed>
   *   Render array for the ticket list page.
   */
  public function list(Request $request): array {
    $filters = [
      'keyword' => trim((string) $request->query->get('keyword', '')),
      'status' => (string) $request->query->get('status', ''),
      'priority' => (string) $request->query->get('priority', ''),
      'from' => $this->ticketDateFormatter->normalizeDateFilter((string) $request->query->get('from', '')),
      'to' => $this->ticketDateFormatter->normalizeDateFilter((string) $request->query->get('to', '')),
    ];

    if (!$this->currentUser()->hasPermission('view all support tickets')) {
      $filters['uid'] = (int) $this->currentUser()->id();
    }

    $total = $this->ticketManager->countTickets($filters);
    $pager = $this->pagerManager->createPager($total, self::PER_PAGE);
    $page = $pager->getCurrentPage();
    $tickets = $this->ticketManager->loadTickets($filters, NULL, $page, self::PER_PAGE);

    $tickets_data = [];
    $user_storage = $this->entityTypeManager->getStorage('user');
    $priority_labels = $this->stateMachine->getPriorityLabels();
    $status_labels = $this->stateMachine->getStatusLabels();

    foreach ($tickets as $ticket) {
      $assignee = 'Unassigned';
      if ($ticket->getAssignedToId()) {
        $user = $user_storage->load($ticket->getAssignedToId());
        $assignee = $user ? $user->getDisplayName() : 'Unassigned';
      }

      $ticket_id = (int) $ticket->id();
      $operations = $this->buildOperations($ticket_id);
      $operation_links = [];
      foreach ($operations as $operation) {
        $operation_links[] = [
          'title' => (string) $operation['title'],
          'url' => $operation['url']->toString(),
        ];
      }

      $tickets_data[] = [
        'id' => $ticket_id,
        'title' => $ticket->getTitle(),
        'url' => Url::fromRoute('support_tickets.ticket_view', [
          'support_ticket' => $ticket_id,
        ])->toString(),
        'priority' => $ticket->getPriority(),
        'priority_label' => $priority_labels[$ticket->getPriority()] ?? $ticket->getPriority(),
        'status' => $ticket->getStatus(),
        'status_label' => $status_labels[$ticket->getStatus()] ?? $ticket->getStatus(),
        'assigned_to' => $assignee,
        'changed' => $this->ticketDateFormatter->formatTicket((int) $ticket->get('changed')->value),
        'changed_timestamp' => (int) $ticket->get('changed')->value,
        'operations' => $operation_links,
      ];

    }

    $filter_form = $this->formBuilder()->getForm(TicketFilterForm::class, $filters);
    $pager_parameters = array_filter([
      'keyword' => $filters['keyword'],
      'status' => $filters['status'],
      'priority' => $filters['priority'],
      'from' => $filters['from'],
      'to' => $filters['to'],
    ], static fn (string $value): bool => $value !== '');

    $result_from = $total > 0 ? ($page * self::PER_PAGE) + 1 : 0;
    $result_to = min(($page + 1) * self::PER_PAGE, $total);

    $build = [
      '#theme' => 'support_ticket_list',
      '#intro' => [
        'eyebrow' => (string) $this->t('Support operations'),
        'title' => (string) $this->t('Support Tickets'),
        'description' => (string) $this->t('Search, filter, and manage all support requests in one place.'),
      ],
      '#total_count' => $total,
      '#per_page' => self::PER_PAGE,
      '#page_info' => [
        'current' => $page + 1,
        'total_pages' => (int) ceil($total / self::PER_PAGE) ?: 0,
        'from' => $result_from,
        'to' => $result_to,
      ],
      '#tickets' => $tickets_data,
      '#filter_form' => $filter_form,
      '#create_link' => [
        '#type' => 'link',
        '#title' => $this->t('Create ticket'),
        '#url' => Url::fromRoute('support_tickets.ticket_create'),
        '#attributes' => ['class' => ['button', 'button--primary']],
      ],
      '#pager' => [
        '#type' => 'pager',
        '#quantity' => 9,
        '#parameters' => $pager_parameters,
      ],
      '#cache' => [
        'contexts' => ['user.permissions', 'url.query_args'],
        'tags' => ['support_ticket_list'],
      ],
    ];

    return $build;
  }

  /**
   * Builds operation links for a ticket row.
   *
   * @return array<string, array<string, mixed>>
   */
  private function buildOperations(int $ticket_id): array {
    $links = [
      'view' => [
        'title' => $this->t('View'),
        'url' => Url::fromRoute('support_tickets.ticket_view', ['support_ticket' => $ticket_id]),
      ],
    ];

    $ticket = $this->entityTypeManager->getStorage('support_ticket')->load($ticket_id);
    if ($ticket && $this->currentUser()->hasPermission('edit support tickets')) {
      $links['edit'] = [
        'title' => $this->t('Edit'),
        'url' => Url::fromRoute('support_tickets.ticket_edit', ['support_ticket' => $ticket_id]),
      ];
    }

    return $links;
  }

}
