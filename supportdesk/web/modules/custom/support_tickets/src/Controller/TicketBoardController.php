<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Form\BoardFilterForm;
use Drupal\support_tickets\Service\SupportTicketDateFormatter;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Drupal\support_tickets\Service\TicketManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Kanban board for support agents.
 */
final class TicketBoardController extends ControllerBase {

  private const DEFAULT_BOARD_DAYS = 15;

  public function __construct(
    private readonly TicketManager $ticketManager,
    private readonly SupportTicketStateMachine $stateMachine,
    private readonly SupportTicketDateFormatter $ticketDateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('support_tickets.ticket_manager'),
      $container->get('support_tickets.state_machine'),
      $container->get('support_tickets.date_formatter'),
    );
  }

  /**
   * Renders the agent My Board Kanban view.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array<string, mixed>
   *   Render array for the agent Kanban board.
   */
  public function board(Request $request): array {
    $filters = $this->buildFilters($request);
    $filters['assigned_to'] = (int) $this->currentUser()->id();

    $tickets = $this->ticketManager->loadTickets($filters);

    $columns = [
      SupportTicketInterface::STATUS_OPEN => [],
      SupportTicketInterface::STATUS_IN_PROGRESS => [],
      SupportTicketInterface::STATUS_RESOLVED => [],
      SupportTicketInterface::STATUS_CLOSED => [],
      SupportTicketInterface::STATUS_CANCELLED => [],
    ];

    foreach ($tickets as $ticket) {
      $status = $ticket->getStatus();
      if (!isset($columns[$status])) {
        continue;
      }

      $columns[$status][] = [
        '#type' => 'component',
        '#component' => 'support_tickets:ticket-card',
        '#props' => [
          'id' => (int) $ticket->id(),
          'title' => $ticket->getTitle(),
          'priority' => $ticket->getPriority(),
          'priority_label' => $this->stateMachine->getPriorityLabels()[$ticket->getPriority()] ?? $ticket->getPriority(),
          'status' => $status,
          'url' => Url::fromRoute('support_tickets.ticket_view', [
            'support_ticket' => $ticket->id(),
          ])->toString(),
          'terminal' => in_array($status, [
            SupportTicketInterface::STATUS_CLOSED,
            SupportTicketInterface::STATUS_CANCELLED,
          ], TRUE),
          'changed' => $this->ticketDateFormatter->formatTicket((int) $ticket->get('changed')->value),
          'changed_iso' => $this->ticketDateFormatter->formatHtmlDatetime((int) $ticket->get('changed')->value),
        ],
      ];
    }

    $labels = $this->stateMachine->getStatusLabels();
    $column_build = [];
    $total_count = 0;
    foreach ($columns as $status => $cards) {
      $count = count($cards);
      $total_count += $count;
      $column_build[$status] = [
        'label' => $labels[$status] ?? $status,
        'count' => $count,
        'cards' => $cards,
      ];
    }

    $filter_form = $this->formBuilder()->getForm(BoardFilterForm::class, $filters);

    return [
      '#theme' => 'support_ticket_board',
      '#intro' => [
        'eyebrow' => (string) $this->t('Agent workspace'),
        'title' => (string) $this->t('My Board'),
        'description' => (string) $this->t('Track tickets assigned to you and move work forward across each status column.'),
      ],
      '#total_count' => $total_count,
      '#using_default_dates' => $filters['using_default_dates'] ?? FALSE,
      '#filter_form' => $filter_form,
      '#columns' => $column_build,
      '#cache' => [
        'contexts' => ['user.permissions', 'url.query_args'],
        'tags' => ['support_ticket_list'],
      ],
    ];
  }

  /**
   * Builds board filters from the request, with a 15-day default date range.
   *
   * @return array<string, mixed>
   */
  private function buildFilters(Request $request): array {
    $default_from = $this->ticketDateFormatter->getDateDaysAgoString(self::DEFAULT_BOARD_DAYS);
    $default_to = $this->ticketDateFormatter->getTodayDateString();
    $using_default_dates = !$request->query->has('from') && !$request->query->has('to');

    return [
      'keyword' => trim((string) $request->query->get('keyword', '')),
      'status' => (string) $request->query->get('status', ''),
      'priority' => (string) $request->query->get('priority', ''),
      'from' => $using_default_dates
        ? $default_from
        : $this->ticketDateFormatter->normalizeDateFilter((string) $request->query->get('from', '')),
      'to' => $using_default_dates
        ? $default_to
        : $this->ticketDateFormatter->normalizeDateFilter((string) $request->query->get('to', '')),
      'using_default_dates' => $using_default_dates,
    ];
  }

}
