<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Form\TicketCommentForm;
use Drupal\support_tickets\Service\TicketDetailPartialBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for ticket detail view.
 */
final class TicketViewController extends ControllerBase {

  public function __construct(
    EntityTypeManagerInterface $entityTypeManager,
    private readonly TicketDetailPartialBuilder $partialBuilder,
  ) {
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('support_tickets.ticket_detail_partials'),
    );
  }

  /**
   * Displays ticket detail with comments and status actions.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $support_ticket
   *   The ticket being viewed.
   *
   * @return array<string, mixed>
   *   Render array for the ticket detail page.
   */
  public function view(SupportTicketInterface $support_ticket): array {
    $account = $this->currentUser();
    $comments_list = $this->partialBuilder->buildCommentsList($support_ticket);

    $comment_form = NULL;
    if ($account->hasPermission('add ticket comments') && $support_ticket->access('view')) {
      $comment_form = $this->formBuilder()->getForm(TicketCommentForm::class, $support_ticket);
    }

    $comment_sort_form = $this->partialBuilder->buildCommentSortForm($support_ticket);

    return [
      '#theme' => 'support_ticket_detail',
      '#ticket' => $this->partialBuilder->buildTicketSummary($support_ticket),
      '#status_messages' => ['#type' => 'status_messages'],
      '#comments_list' => $comments_list,
      '#comments_heading' => $this->partialBuilder->buildCommentsHeading($support_ticket),
      '#comment_sort_form' => $comment_sort_form,
      '#comment_form' => $comment_form,
      '#header_badges' => $this->partialBuilder->buildHeaderBadges($support_ticket),
      '#header_meta' => $this->partialBuilder->buildHeaderMeta($support_ticket, $account),
      '#meta_box' => $this->partialBuilder->buildMetaBox($support_ticket, $account),
      '#sidebar_forms' => $this->partialBuilder->buildSidebarForms($support_ticket, $account),
      '#sidebar_footer' => $this->partialBuilder->buildSidebarFooter($support_ticket),
      '#edit_link' => $support_ticket->access('update', $account) ? [
        '#type' => 'link',
        '#title' => $this->t('Edit ticket'),
        '#url' => Url::fromRoute('support_tickets.ticket_edit', [
          'support_ticket' => $support_ticket->id(),
        ]),
        '#attributes' => ['class' => ['button']],
      ] : NULL,
      '#delete_link' => $support_ticket->access('delete', $account)
        && !$support_ticket->access('update', $account) ? [
          '#type' => 'link',
          '#title' => $this->t('Delete ticket'),
          '#url' => Url::fromRoute('support_tickets.ticket_delete', [
            'support_ticket' => $support_ticket->id(),
          ]),
          '#attributes' => ['class' => ['button', 'button--danger']],
        ] : NULL,
      '#cache' => [
        'tags' => $support_ticket->getCacheTags(),
        'contexts' => ['user.permissions', 'user'],
      ],
    ];
  }

  /**
   * Title callback for ticket detail page.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $support_ticket
   *   The ticket being viewed.
   *
   * @return string
   *   The page title.
   */
  public function title(SupportTicketInterface $support_ticket): string {
    return (string) $this->t('Ticket #@id: @title', [
      '@id' => $support_ticket->id(),
      '@title' => $support_ticket->getTitle(),
    ]);
  }

}
