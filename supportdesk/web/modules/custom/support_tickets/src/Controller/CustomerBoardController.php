<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Form\CustomerRequestsFilterForm;
use Drupal\support_tickets\Service\SupportTicketDateFormatter;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Drupal\support_tickets\Service\TicketManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Customer-facing simplified ticket board.
 */
final class CustomerBoardController extends ControllerBase {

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
   * Renders customer ticket buckets.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array<string, mixed>
   *   Render array for the customer request board.
   */
  public function myRequests(Request $request): array {
    $filters = [
      'uid' => (int) $this->currentUser()->id(),
      'keyword' => trim((string) $request->query->get('keyword', '')),
      'status' => (string) $request->query->get('status', ''),
      'priority' => (string) $request->query->get('priority', ''),
    ];

    $tickets = $this->ticketManager->loadTickets($filters);

    $priority_labels = $this->stateMachine->getPriorityLabels();
    $status_labels = $this->stateMachine->getStatusLabels();

    $buckets = [
      'todo' => [
        'label' => (string) $this->t('Open'),
        'count' => 0,
        'tickets' => [],
      ],
      'in_progress' => [
        'label' => (string) $this->t('In Progress'),
        'count' => 0,
        'tickets' => [],
      ],
      'done' => [
        'label' => (string) $this->t('Done'),
        'count' => 0,
        'tickets' => [],
      ],
    ];

    foreach ($tickets as $ticket) {
      $status = $ticket->getStatus();
      $item = [
        'id' => (int) $ticket->id(),
        'title' => $ticket->getTitle(),
        'status' => $status,
        'status_label' => $status_labels[$status] ?? $status,
        'priority' => $ticket->getPriority(),
        'priority_label' => $priority_labels[$ticket->getPriority()] ?? $ticket->getPriority(),
        'url' => Url::fromRoute('support_tickets.ticket_view', [
          'support_ticket' => $ticket->id(),
        ])->toString(),
        'changed' => $this->ticketDateFormatter->formatTicket((int) $ticket->get('changed')->value),
        'changed_iso' => $this->ticketDateFormatter->formatHtmlDatetime((int) $ticket->get('changed')->value),
      ];

      $bucket_key = match ($status) {
        SupportTicketInterface::STATUS_OPEN => 'todo',
        SupportTicketInterface::STATUS_IN_PROGRESS => 'in_progress',
        default => 'done',
      };

      $buckets[$bucket_key]['tickets'][] = $item;
      $buckets[$bucket_key]['count']++;
    }

    $filter_form = $this->formBuilder()->getForm(CustomerRequestsFilterForm::class, [
      'keyword' => $filters['keyword'],
      'status' => $filters['status'],
      'priority' => $filters['priority'],
    ]);

    return [
      '#theme' => 'support_ticket_customer_board',
      '#intro' => [
        'eyebrow' => (string) $this->t('Support portal'),
        'title' => (string) $this->t('My Requests'),
        'description' => (string) $this->t('Track the status of your support tickets and open a new request when you need help.'),
      ],
      '#total_count' => count($tickets),
      '#filter_form' => $filter_form,
      '#buckets' => $buckets,
      '#create_link' => [
        '#type' => 'link',
        '#title' => $this->t('Create ticket'),
        '#url' => Url::fromRoute('support_tickets.ticket_create'),
        '#attributes' => ['class' => ['button', 'button--primary', 'support-ticket-customer-board__create']],
      ],
      '#cache' => [
        'contexts' => ['user', 'url.query_args'],
        'tags' => ['support_ticket_list'],
      ],
    ];
  }

}
