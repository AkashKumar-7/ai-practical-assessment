<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use Drupal\user\UserInterface;

/**
 * Builds the support portal user profile page.
 */
final class SupportUserProfileBuilder {

  use StringTranslationTrait;

  /**
   * Support role labels and badge modifiers.
   *
   * @var array<string, string>
   */
  private const SUPPORT_ROLE_LABELS = [
    SupportProjectFlowService::ROLE_ADMIN => 'Support Administrator',
    SupportProjectFlowService::ROLE_AGENT => 'Support Agent',
    SupportProjectFlowService::ROLE_CUSTOMER => 'Support Customer',
  ];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * Builds the themed user profile render array.
   *
   * @param \Drupal\user\UserInterface $user
   *   The user whose profile is being rendered.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account viewing the profile.
   *
   * @return array<string, mixed>
   *   Render array for the support user profile theme.
   */
  public function build(UserInterface $user, AccountInterface $account): array {
    $profile = $this->buildProfileData($user, $account);
    $is_own_account = (int) $user->id() === (int) $account->id();

    $build = [
      '#theme' => 'support_user_profile',
      '#profile' => $profile,
      '#edit_link' => $this->buildEditLink($user, $account, $is_own_account),
      '#cache' => [
        'tags' => $user->getCacheTags(),
        'contexts' => ['user.permissions', 'user'],
      ],
    ];

    $build['#cache']['tags'][] = 'support_ticket_list';

    return $build;
  }

  /**
   * Builds profile variables for the template.
   *
   * @return array<string, mixed>
   */
  private function buildProfileData(UserInterface $user, AccountInterface $account): array {
    $is_own_account = (int) $user->id() === (int) $account->id();
    $can_view_email = $user->get('mail')->access('view', $account);

    return [
      'id' => (int) $user->id(),
      'display_name' => $user->getDisplayName(),
      'username' => $user->getAccountName(),
      'initials' => $this->buildInitials($user->getDisplayName()),
      'email' => $can_view_email ? $user->getEmail() : NULL,
      'status' => $user->isActive() ? 'active' : 'blocked',
      'status_label' => $user->isActive() ? (string) $this->t('Active') : (string) $this->t('Blocked'),
      'roles' => $this->buildRoleBadges($user),
      'member_since' => $this->formatMemberSince($user),
      'last_access' => $this->formatLastAccess($user),
      'is_own_account' => $is_own_account,
      'page_title' => $is_own_account
        ? (string) $this->t('My account')
        : $user->getDisplayName(),
      'stats' => $this->buildStats($user),
    ];
  }

  /**
   * @return list<array{id: string, label: string}>
   */
  private function buildRoleBadges(UserInterface $user): array {
    $roles = Role::loadMultiple($user->getRoles());
    unset($roles[RoleInterface::ANONYMOUS_ID], $roles[RoleInterface::AUTHENTICATED_ID]);

    $badges = [];
    foreach (SupportProjectFlowService::SUPPORT_ROLES as $role_id) {
      if (!isset($roles[$role_id])) {
        continue;
      }

      $badges[] = [
        'id' => $role_id,
        'label' => self::SUPPORT_ROLE_LABELS[$role_id] ?? $roles[$role_id]->label(),
      ];
    }

    foreach ($roles as $role_id => $role) {
      if (isset(self::SUPPORT_ROLE_LABELS[$role_id])) {
        continue;
      }

      $badges[] = [
        'id' => $role_id,
        'label' => $role->label(),
      ];
    }

    return $badges;
  }

  /**
   * @return list<array{label: string, value: int}>
   */
  private function buildStats(UserInterface $user): array {
    $stats = [];
    $roles = $user->getRoles();
    $uid = (int) $user->id();

    if (in_array(SupportProjectFlowService::ROLE_CUSTOMER, $roles, TRUE)
      || in_array(SupportProjectFlowService::ROLE_ADMIN, $roles, TRUE)) {
      $stats[] = [
        'label' => (string) $this->t('Tickets submitted'),
        'value' => $this->countSubmittedTickets($uid),
      ];
    }

    if (in_array(SupportProjectFlowService::ROLE_AGENT, $roles, TRUE)
      || in_array(SupportProjectFlowService::ROLE_ADMIN, $roles, TRUE)) {
      $stats[] = [
        'label' => (string) $this->t('Tickets assigned'),
        'value' => $this->countAssignedTickets($uid),
      ];
      $stats[] = [
        'label' => (string) $this->t('Open assignments'),
        'value' => $this->countOpenAssignedTickets($uid),
      ];
    }

    if (in_array(SupportProjectFlowService::ROLE_ADMIN, $roles, TRUE)) {
      $stats[] = [
        'label' => (string) $this->t('Open tickets (all)'),
        'value' => $this->countOpenTickets(),
      ];
    }

    return $stats;
  }

  /**
   * @return array<string, mixed>|null
   */
  private function buildEditLink(UserInterface $user, AccountInterface $account, bool $is_own_account): ?array {
    if ($is_own_account) {
      return [
        '#type' => 'link',
        '#title' => $this->t('Edit account'),
        '#url' => Url::fromRoute('user.edit'),
        '#attributes' => ['class' => ['button', 'button--primary']],
      ];
    }

    if ($account->hasPermission('administer users') && $user->access('update', $account)) {
      return [
        '#type' => 'link',
        '#title' => $this->t('Edit user'),
        '#url' => $user->toUrl('edit-form'),
        '#attributes' => ['class' => ['button', 'button--primary']],
      ];
    }

    return NULL;
  }

  private function buildInitials(string $display_name): string {
    $parts = preg_split('/\s+/', trim($display_name)) ?: [];
    $initials = '';
    foreach ($parts as $part) {
      if ($part === '') {
        continue;
      }
      $initials .= mb_strtoupper(mb_substr($part, 0, 1));
      if (mb_strlen($initials) >= 2) {
        break;
      }
    }

    if ($initials === '' && $display_name !== '') {
      $initials = mb_strtoupper(mb_substr($display_name, 0, 2));
    }

    return $initials;
  }

  private function formatMemberSince(UserInterface $user): string {
    return (string) $this->dateFormatter->formatTimeDiffSince($user->getCreatedTime(), [
      'granularity' => 2,
      'return_as_object' => FALSE,
    ]);
  }

  private function formatLastAccess(UserInterface $user): string {
    $last_access = $user->getLastAccessedTime();
    if (!$last_access) {
      return (string) $this->t('Never');
    }

    return (string) $this->dateFormatter->formatTimeDiffSince($last_access, [
      'granularity' => 2,
      'return_as_object' => FALSE,
    ]);
  }

  private function countSubmittedTickets(int $uid): int {
    return (int) $this->entityTypeManager->getStorage('support_ticket')->getQuery()
      ->accessCheck(FALSE)
      ->condition('uid', $uid)
      ->count()
      ->execute();
  }

  private function countAssignedTickets(int $uid): int {
    return (int) $this->entityTypeManager->getStorage('support_ticket')->getQuery()
      ->accessCheck(FALSE)
      ->condition('assigned_to.target_id', $uid)
      ->count()
      ->execute();
  }

  private function countOpenAssignedTickets(int $uid): int {
    return (int) $this->entityTypeManager->getStorage('support_ticket')->getQuery()
      ->accessCheck(FALSE)
      ->condition('assigned_to.target_id', $uid)
      ->condition('status', [
        SupportTicketInterface::STATUS_OPEN,
        SupportTicketInterface::STATUS_IN_PROGRESS,
      ], 'IN')
      ->count()
      ->execute();
  }

  private function countOpenTickets(): int {
    return (int) $this->entityTypeManager->getStorage('support_ticket')->getQuery()
      ->accessCheck(FALSE)
      ->condition('status', [
        SupportTicketInterface::STATUS_OPEN,
        SupportTicketInterface::STATUS_IN_PROGRESS,
      ], 'IN')
      ->count()
      ->execute();
  }

}
