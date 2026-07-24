<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\support_tickets\Form\WorkflowConfigForm;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for the support portal workflow and display settings page.
 */
final class WorkflowSettingsController extends ControllerBase {

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static();
  }

  /**
   * Renders workflow and portal display settings for support administrators.
   *
   * @return array<string, mixed>
   *   Render array for the workflow settings page.
   */
  public function settings(): array {
    return [
      '#theme' => 'support_workflow_settings',
      '#intro' => [
        'eyebrow' => (string) $this->t('Support administration'),
        'title' => (string) $this->t('Workflow'),
        'description' => (string) $this->t('Configure ticket workflow transitions, date display formats, and delete confirmations.'),
      ],
      '#form' => $this->formBuilder()->getForm(WorkflowConfigForm::class),
      '#cache' => [
        'contexts' => ['user.permissions'],
        'tags' => ['config:support_tickets.settings', 'config:support_tickets.workflow'],
      ],
    ];
  }

}
