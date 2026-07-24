<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Url;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Drupal\support_tickets\Service\TicketManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Admin dashboard with KPIs and stale ticket alerts.
 */
final class AdminDashboardController extends ControllerBase {

  public function __construct(
    private readonly TicketManager $ticketManager,
    private readonly SupportTicketStateMachine $stateMachine,
    private readonly DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('support_tickets.ticket_manager'),
      $container->get('support_tickets.state_machine'),
      $container->get('date.formatter'),
    );
  }

  /**
   * Renders admin KPI dashboard.
   *
   * @return array<string, mixed>
   *   Render array for the admin dashboard page.
   */
  public function dashboard(): array {
    $stats = $this->ticketManager->getDashboardStats();
    $stale = $this->ticketManager->getStaleTickets(5);
    $status_labels = $this->stateMachine->getStatusLabels();

    $stale_tickets = [];
    foreach ($stale as $ticket) {
      $stale_tickets[] = [
        'id' => (int) $ticket->id(),
        'title' => $ticket->getTitle(),
        'url' => Url::fromRoute('support_tickets.ticket_view', [
          'support_ticket' => $ticket->id(),
        ])->toString(),
        'status' => $ticket->getStatus(),
        'status_label' => $status_labels[$ticket->getStatus()] ?? $ticket->getStatus(),
        'age' => $this->formatAge((int) $ticket->get('changed')->value),
      ];
    }

    return [
      '#theme' => 'support_ticket_admin_dashboard',
      '#intro' => [
        'eyebrow' => (string) $this->t('Support Administrator'),
        'title' => (string) $this->t('Dashboard'),
        'description' => (string) $this->t('Monitor ticket volume, backlog health, and tickets that need attention.'),
      ],
      '#stats_cards' => [
        [
          'id' => 'open',
          'label' => (string) $this->t('Open tickets'),
          'value' => $stats['total_open'],
          'hint' => (string) $this->t('New requests waiting to be worked'),
        ],
        [
          'id' => 'unassigned',
          'label' => (string) $this->t('Unassigned backlog'),
          'value' => $stats['unassigned_backlog'],
          'hint' => (string) $this->t('Open tickets without an assignee'),
        ],
        [
          'id' => 'in_progress',
          'label' => (string) $this->t('In progress'),
          'value' => $stats['in_progress'],
          'hint' => (string) $this->t('Tickets currently being handled'),
        ],
        [
          'id' => 'resolved',
          'label' => (string) $this->t('Resolved pending close'),
          'value' => $stats['resolved_pending_close'],
          'hint' => (string) $this->t('Resolved tickets awaiting closure'),
        ],
      ],
      '#stale_tickets' => $stale_tickets,
      '#list_url' => Url::fromRoute('support_tickets.ticket_list')->toString(),
      '#cache' => [
        'tags' => ['support_ticket_list'],
      ],
    ];
  }

  /**
   * Formats how long ago a ticket was last updated.
   */
  private function formatAge(int $timestamp): string {
    return (string) $this->dateFormatter->formatTimeDiffSince($timestamp, [
      'granularity' => 2,
      'return_as_object' => FALSE,
    ]);
  }

}
