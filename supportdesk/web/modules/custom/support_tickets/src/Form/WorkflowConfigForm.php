<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\support_tickets\Service\SupportTicketDateFormatter;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Support portal settings for workflow, display formats, and delete warnings.
 */
final class WorkflowConfigForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config_manager,
    private readonly SupportTicketDateFormatter $dateFormatter,
    private readonly TimeInterface $time,
  ) {
    parent::__construct($config_factory, $typed_config_manager);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('support_tickets.date_formatter'),
      $container->get('datetime.time'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_tickets_workflow_config';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['support_tickets.workflow', 'support_tickets.settings'];
  }

  /**
   * {@inheritdoc}
   *
   * @param array $form
   *   The form render array.
   * @param string $operation
   *   The form operation being checked.
   * @param \Drupal\Core\Session\AccountInterface|null $account
   *   The account performing the operation.
   *
   * @return \Drupal\Core\Access\AccessResult
   *   The access result.
   */
  public function access(array $form, $operation, ?AccountInterface $account = NULL): AccessResult {
    $account = $account ?: $this->currentUser();
    return AccessResult::allowedIfHasPermission($account, 'administer support tickets');
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $settings = $this->config('support_tickets.settings');
    $workflow = $this->config('support_tickets.workflow');
    $preview_timestamp = $this->time->getRequestTime();

    $form['#attributes']['class'][] = 'support-workflow-settings-form';

    $form['display'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-portal-card', 'support-workflow-settings-form__section']],
    ];
    $form['display']['heading'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-workflow-settings-form__section-header']],
    ];
    $form['display']['heading']['title'] = [
      '#type' => 'html_tag',
      '#tag' => 'h2',
      '#value' => $this->t('Date and time display'),
      '#attributes' => ['class' => ['support-portal-card__title']],
    ];
    $form['display']['heading']['subtitle'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Control how ticket and comment timestamps appear across the support portal.'),
      '#attributes' => ['class' => ['support-portal-card__subtitle']],
    ];

    $form['display']['ticket'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Ticket timestamps'),
      '#attributes' => ['class' => ['support-workflow-settings-form__fieldset']],
    ];
    $form['display']['ticket']['formats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-workflow-settings-form__format-row']],
    ];
    $form['display']['ticket']['formats']['date_format'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Date format'),
      '#default_value' => $settings->get('date_format') ?: 'j F, Y',
      '#description' => $this->t('Example: <code>j F, Y</code>'),
      '#attributes' => ['class' => ['support-workflow-settings-form__input']],
      '#required' => TRUE,
      '#parents' => ['date_format'],
    ];
    $form['display']['ticket']['formats']['date_time_format'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Time format'),
      '#default_value' => $settings->get('date_time_format') ?: '',
      '#description' => $this->t('Optional. Example: <code>g:i a</code>'),
      '#attributes' => ['class' => ['support-workflow-settings-form__input']],
      '#parents' => ['date_time_format'],
    ];
    $form['display']['ticket']['preview'] = [
      '#type' => 'item',
      '#title' => $this->t('Ticket preview'),
      '#markup' => $this->dateFormatter->preview(
        (string) ($settings->get('date_format') ?: 'j F, Y'),
        (string) ($settings->get('date_time_format') ?: ''),
        $preview_timestamp,
      ),
      '#wrapper_attributes' => ['class' => ['support-workflow-settings-form__preview']],
    ];

    $form['display']['comment'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Comment timestamps'),
      '#attributes' => ['class' => ['support-workflow-settings-form__fieldset']],
    ];
    $form['display']['comment']['formats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-workflow-settings-form__format-row']],
    ];
    $form['display']['comment']['formats']['comment_date_format'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Date format'),
      '#default_value' => $settings->get('comment_date_format') ?: 'j F Y',
      '#description' => $this->t('Example: <code>j F Y</code>'),
      '#attributes' => ['class' => ['support-workflow-settings-form__input']],
      '#required' => TRUE,
      '#parents' => ['comment_date_format'],
    ];
    $form['display']['comment']['formats']['comment_time_format'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Time format'),
      '#default_value' => $settings->get('comment_time_format') ?: '',
      '#description' => $this->t('Optional. Example: <code>g:i a</code>'),
      '#attributes' => ['class' => ['support-workflow-settings-form__input']],
      '#parents' => ['comment_time_format'],
    ];
    $form['display']['comment']['preview'] = [
      '#type' => 'item',
      '#title' => $this->t('Comment preview'),
      '#markup' => $this->dateFormatter->preview(
        (string) ($settings->get('comment_date_format') ?: 'j F Y'),
        (string) ($settings->get('comment_time_format') ?: ''),
        $preview_timestamp,
      ),
      '#wrapper_attributes' => ['class' => ['support-workflow-settings-form__preview']],
    ];

    $form['messages'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-portal-card', 'support-workflow-settings-form__section']],
    ];
    $form['messages']['heading'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-workflow-settings-form__section-header']],
    ];
    $form['messages']['heading']['title'] = [
      '#type' => 'html_tag',
      '#tag' => 'h2',
      '#value' => $this->t('Delete confirmation'),
      '#attributes' => ['class' => ['support-portal-card__title']],
    ];
    $form['messages']['heading']['subtitle'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Shown below the delete question when an administrator removes a ticket.'),
      '#attributes' => ['class' => ['support-portal-card__subtitle']],
    ];
    $form['messages']['delete_warning_message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Ticket delete warning message'),
      '#title_display' => 'invisible',
      '#default_value' => $settings->get('delete_warning_message') ?: '',
      '#rows' => 3,
      '#attributes' => ['class' => ['support-workflow-settings-form__textarea']],
      '#required' => TRUE,
      '#parents' => ['delete_warning_message'],
    ];

    $form['workflow'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-portal-card', 'support-workflow-settings-form__section']],
    ];
    $form['workflow']['heading'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-workflow-settings-form__section-header']],
    ];
    $form['workflow']['heading']['title'] = [
      '#type' => 'html_tag',
      '#tag' => 'h2',
      '#value' => $this->t('Workflow transitions'),
      '#attributes' => ['class' => ['support-portal-card__title']],
    ];
    $form['workflow']['heading']['subtitle'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Define allowed transitions as YAML. Keys are from-status, values are lists of to-statuses.'),
      '#attributes' => ['class' => ['support-portal-card__subtitle']],
    ];
    $form['workflow']['transitions'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Workflow transitions (YAML)'),
      '#title_display' => 'invisible',
      '#default_value' => Yaml::encode($workflow->get('transitions') ?? []),
      '#rows' => 12,
      '#attributes' => ['class' => ['support-workflow-settings-form__textarea', 'support-workflow-settings-form__yaml']],
      '#parents' => ['transitions'],
    ];

    $form['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['support-workflow-settings-form__actions']],
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Save settings'),
        '#button_type' => 'primary',
        '#attributes' => ['class' => ['button', 'button--primary']],
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    foreach (['date_format', 'comment_date_format'] as $field) {
      $value = trim((string) $form_state->getValue($field));
      if ($value === '') {
        $form_state->setErrorByName($field, $this->t('A date format is required.'));
      }
    }

    $delete_warning = trim((string) $form_state->getValue('delete_warning_message'));
    if ($delete_warning === '') {
      $form_state->setErrorByName('delete_warning_message', $this->t('A delete warning message is required.'));
    }

    try {
      $parsed = Yaml::decode($form_state->getValue('transitions'));
      if (!is_array($parsed)) {
        $form_state->setErrorByName('transitions', $this->t('Transitions must be a YAML mapping.'));
      }
    }
    catch (\Exception $e) {
      $form_state->setErrorByName('transitions', $this->t('Invalid YAML: @message', ['@message' => $e->getMessage()]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $parsed = Yaml::decode($form_state->getValue('transitions'));

    $this->config('support_tickets.settings')
      ->set('date_format', trim((string) $form_state->getValue('date_format')))
      ->set('date_time_format', trim((string) $form_state->getValue('date_time_format')))
      ->set('comment_date_format', trim((string) $form_state->getValue('comment_date_format')))
      ->set('comment_time_format', trim((string) $form_state->getValue('comment_time_format')))
      ->set('delete_warning_message', trim((string) $form_state->getValue('delete_warning_message')))
      ->save();

    $this->config('support_tickets.workflow')
      ->set('transitions', $parsed)
      ->save();

    $this->messenger()->addStatus($this->t('Workflow settings have been saved.'));
  }

}
