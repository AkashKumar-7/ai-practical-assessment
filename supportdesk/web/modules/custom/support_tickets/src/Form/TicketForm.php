<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for creating and editing support tickets.
 */
final class TicketForm extends ContentEntityForm {

  public function __construct(
    EntityRepositoryInterface $entity_repository,
    EntityTypeBundleInfoInterface $entity_type_bundle_info,
    TimeInterface $time,
  ) {
    parent::__construct($entity_repository, $entity_type_bundle_info, $time);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity.repository'),
      $container->get('entity_type.bundle.info'),
      $container->get('datetime.time'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\support_tickets\Entity\SupportTicketInterface $ticket */
    $ticket = $this->entity;

    $form['title']['#required'] = TRUE;
    $form['description']['#required'] = TRUE;

    $account = $this->currentUser();
    if (!$account->hasPermission('edit support tickets') &&
        !$account->hasPermission('administer support tickets')) {
      unset($form['priority']);
    }

    unset($form['status'], $form['assigned_to'], $form['story_points']);

    if ($ticket->isNew()) {
      $form['uid']['#access'] = FALSE;
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function actions(array $form, FormStateInterface $form_state): array {
    $actions = parent::actions($form, $form_state);
    /** @var \Drupal\support_tickets\Entity\SupportTicketInterface $ticket */
    $ticket = $this->entity;
    $account = $this->currentUser();

    if ($ticket->isNew() || !$ticket->access('update', $account)) {
      return $actions;
    }

    if ($ticket->access('delete', $account)) {
      $actions['delete'] = [
        '#type' => 'link',
        '#title' => $this->t('Delete'),
        '#url' => Url::fromRoute('support_tickets.ticket_delete', [
          'support_ticket' => $ticket->id(),
        ]),
        '#attributes' => [
          'class' => ['button', 'button--danger'],
        ],
        '#weight' => 10,
      ];
    }

    return $actions;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    $title = trim((string) $form_state->getValue('title')[0]['value']);
    if ($title === '') {
      $form_state->setErrorByName('title', $this->t('Title is required.'));
    }

    $description = trim((string) $form_state->getValue('description')[0]['value']);
    if ($description === '') {
      $form_state->setErrorByName('description', $this->t('Description is required.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    /** @var \Drupal\support_tickets\Entity\SupportTicketInterface $ticket */
    $ticket = $this->entity;

    if ($ticket->isNew()) {
      $ticket->setOwnerId((int) $this->currentUser()->id());
      $ticket->setStatus(SupportTicketInterface::STATUS_OPEN);
    }

    $status = parent::save($form, $form_state);
    $this->messenger()->addStatus($this->t('Ticket %title has been saved.', [
      '%title' => $ticket->getTitle(),
    ]));
    $form_state->setRedirect('support_tickets.ticket_view', [
      'support_ticket' => $ticket->id(),
    ]);
    return $status;
  }

}
