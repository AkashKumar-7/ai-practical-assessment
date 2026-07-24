<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\support_tickets\Service\SupportUserManager;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Bulk operations form for the support users listing page.
 */
final class SupportUserBulkForm extends FormBase {

  /**
   * Allowed bulk actions for support portal user management.
   *
   * @var list<string>
   */
  private const BULK_ACTIONS = [
    'user_block_user_action',
    'user_unblock_user_action',
    'user_add_role_action.support_admin',
    'user_add_role_action.support_agent',
    'user_add_role_action.support_customer',
    'user_remove_role_action.support_admin',
    'user_remove_role_action.support_agent',
    'user_remove_role_action.support_customer',
  ];

  public function __construct(
    private readonly SupportUserManager $userManager,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = new static(
      $container->get('support_tickets.user_manager'),
      $container->get('entity_type.manager'),
      $container->get('date.formatter'),
    );
    $instance->setRedirectDestination($container->get('redirect.destination'));

    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_user_bulk_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, string> $filters
   *   Active user list filters from the query string.
   * @param int $page
   *   Zero-based results page number.
   * @param int $total
   *   Total number of users matching the filters.
   */
  public function buildForm(array $form, FormStateInterface $form_state, array $filters = [], int $page = 0, int $total = 0): array {
    $form['#method'] = 'post';
    $form['#attributes']['class'][] = 'support-user-bulk-form';
    $form['#attached']['library'][] = 'core/drupal.tableselect';
    $form['#cache']['max-age'] = 0;

    $users = $this->userManager->loadUsers($filters, $page);
    $form['users'] = [
      '#type' => 'table',
      '#header' => $this->buildHeader(),
      '#empty' => $this->t('No users available.'),
      '#attributes' => ['class' => ['support-user-bulk-form__table']],
    ];

    $list_builder = $this->entityTypeManager->getListBuilder('user');

    foreach ($users as $index => $user) {
      $form['users'][$index]['#attributes']['class'][] = 'support-user-bulk-form__row';

      $form['users'][$index]['select'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Update the user %name', ['%name' => $user->label()]),
        '#title_display' => 'invisible',
        '#return_value' => (string) $user->id(),
      ];

      $form['users'][$index]['username'] = [
        '#theme' => 'username',
        '#account' => $user,
      ];

      $form['users'][$index]['status'] = [
        '#plain_text' => $user->isActive() ? $this->t('Active') : $this->t('Blocked'),
      ];

      $roles = Role::loadMultiple($user->getRoles());
      unset($roles[RoleInterface::ANONYMOUS_ID], $roles[RoleInterface::AUTHENTICATED_ID]);
      $role_labels = array_map(static fn(RoleInterface $role): string => $role->label(), $roles);
      asort($role_labels);
      $form['users'][$index]['roles'] = [
        '#theme' => 'item_list',
        '#items' => array_values($role_labels),
      ];

      $options = ['return_as_object' => TRUE];
      $form['users'][$index]['member_for'] = $this->dateFormatter
        ->formatTimeDiffSince((int) $user->getCreatedTime(), $options)
        ->toRenderable();

      if ($user->getLastAccessedTime()) {
        $last_access = $this->dateFormatter->formatTimeDiffSince((int) $user->getLastAccessedTime(), $options);
        $access_render = $last_access->toRenderable();
        CacheableMetadata::createFromObject($last_access)->applyTo($access_render);
        $form['users'][$index]['access'] = $access_render;
      }
      else {
        $form['users'][$index]['access'] = ['#plain_text' => $this->t('never')];
      }

      $operations = $list_builder->getOperations($user);
      if (isset($operations['edit'])) {
        $operations['edit']['query'] = $this->getRedirectDestination()->getAsArray();
      }
      $form['users'][$index]['operations'] = [
        '#type' => 'operations',
        '#links' => $operations,
      ];

      foreach ($this->getColumnLabels() as $column => $label) {
        $form['users'][$index][$column]['#wrapper_attributes']['data-label'] = $label;
      }
    }

    if ($users !== []) {
      $form['header'] = [
        '#type' => 'container',
        '#tree' => FALSE,
        '#attributes' => ['class' => ['support-user-bulk-form__header', 'container-inline']],
        '#weight' => -100,
      ];
      $form['header']['action'] = [
        '#type' => 'select',
        '#title' => $this->t('Action'),
        '#options' => $this->getBulkOptions(),
        '#empty_option' => $this->t('- Select -'),
      ];
      $form['header']['actions'] = [
        '#type' => 'actions',
        'submit' => [
          '#type' => 'submit',
          '#value' => $this->t('Apply to selected items'),
        ],
      ];
    }

    $form['filters'] = [
      '#type' => 'value',
      '#value' => $filters,
    ];
    $form['page'] = [
      '#type' => 'value',
      '#value' => $page,
    ];
    $form['total'] = [
      '#type' => 'value',
      '#value' => $total,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $selected = array_filter($form_state->getValue('users') ?? [], static fn($row): bool => is_array($row) && !empty($row['select']));
    if ($selected === []) {
      $form_state->setErrorByName('users', $this->t('No users selected.'));
      return;
    }

    if ($form_state->getValue('action') === NULL || $form_state->getValue('action') === '') {
      $form_state->setErrorByName('action', $this->t('Select an action to perform.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $action_id = (string) $form_state->getValue('action');
    $action_storage = $this->entityTypeManager->getStorage('action');
    $action = $action_storage->load($action_id);
    if ($action === NULL) {
      $this->messenger()->addError($this->t('The selected action could not be found.'));
      return;
    }

    $selected_rows = array_filter($form_state->getValue('users') ?? [], static fn($row): bool => is_array($row) && !empty($row['select']));
    $entities = [];
    $count = 0;

    foreach ($selected_rows as $row) {
      $uid = (int) $row['select'];
      $user = $this->entityTypeManager->getStorage('user')->load($uid);
      if (!$user instanceof UserInterface) {
        continue;
      }

      if (!$action->getPlugin()->access($user, $this->currentUser())) {
        $this->messenger()->addError($this->t('No access to execute %action on the @entity_type_label %entity_label.', [
          '%action' => $action->label(),
          '@entity_type_label' => $user->getEntityType()->getLabel(),
          '%entity_label' => $user->label(),
        ]));
        continue;
      }

      $entities[$uid] = $user;
      $count++;
    }

    if ($count === 0) {
      return;
    }

    $action->execute($entities);

    $definition = $action->getPluginDefinition();
    if (!empty($definition['confirm_form_route_name'])) {
      $form_state->setRedirect($definition['confirm_form_route_name'], [], [
        'query' => $this->getRedirectDestination()->getAsArray(),
      ]);
      return;
    }

    $this->messenger()->addStatus($this->formatPlural($count, '%action was applied to @count item.', '%action was applied to @count items.', [
      '%action' => $action->label(),
    ]));

    $filters = (array) $form_state->getValue('filters');
    $page = (int) $form_state->getValue('page');
    $query = array_filter([
      'user' => $filters['user'] ?? '',
      'status' => $filters['status'] ?? '',
      'role' => $filters['role'] ?? '',
      'sort' => $filters['sort'] ?? '',
      'order' => $filters['order'] ?? '',
      'page' => $page > 0 ? (string) $page : '',
    ], static fn(string $value): bool => $value !== '');

    $form_state->setRedirect('support_tickets.user_list', [], ['query' => $query]);
  }

  /**
   * Returns column labels for responsive table rendering.
   *
   * @return array<string, string>
   */
  private function getColumnLabels(): array {
    return [
      'select' => (string) $this->t('Select'),
      'username' => (string) $this->t('Username'),
      'status' => (string) $this->t('Status'),
      'roles' => (string) $this->t('Roles'),
      'member_for' => (string) $this->t('Member for'),
      'access' => (string) $this->t('Last access'),
      'operations' => (string) $this->t('Operations'),
    ];
  }

  /**
   * Builds the table header.
   *
   * @return array<string, array<string, mixed>|string>
   */
  private function buildHeader(): array {
    return [
      'select' => [
        'data' => [
          '#type' => 'checkbox',
          '#title' => $this->t('Select all'),
          '#title_display' => 'invisible',
          '#attributes' => ['class' => ['select-all']],
        ],
      ],
      'username' => $this->t('Username'),
      'status' => $this->t('Status'),
      'roles' => $this->t('Roles'),
      'member_for' => $this->t('Member for'),
      'access' => $this->t('Last access'),
      'operations' => $this->t('Operations'),
    ];
  }

  /**
   * Returns allowed bulk action options.
   *
   * @return array<string, string>
   */
  private function getBulkOptions(): array {
    $options = [];
    $action_storage = $this->entityTypeManager->getStorage('action');
    foreach (self::BULK_ACTIONS as $action_id) {
      $action = $action_storage->load($action_id);
      if ($action) {
        $options[$action_id] = $action->label();
      }
    }
    return $options;
  }

}
