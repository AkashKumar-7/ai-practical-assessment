<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\support_tickets\Form\SupportUserBulkForm;
use Drupal\support_tickets\Form\SupportUserFilterForm;
use Drupal\support_tickets\Service\SupportUserManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for the support portal All Users listing page.
 */
final class SupportUserListController extends ControllerBase {

  public function __construct(
    private readonly SupportUserManager $userManager,
    private readonly PagerManagerInterface $pagerManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('support_tickets.user_manager'),
      $container->get('pager.manager'),
    );
  }

  /**
   * Lists support portal users with filters and bulk actions.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array<string, mixed>
   *   Render array for the All Users listing page.
   */
  public function list(Request $request): array {
    $filters = [
      'user' => trim((string) $request->query->get('user', '')),
      'status' => (string) $request->query->get('status', ''),
      'role' => (string) $request->query->get('role', ''),
      'sort' => (string) $request->query->get('sort', ''),
      'order' => (string) $request->query->get('order', ''),
    ];

    $total = $this->userManager->countUsers($filters);
    $pager = $this->pagerManager->createPager($total, SupportUserManager::PER_PAGE);
    $page = $pager->getCurrentPage();

    $filter_form = $this->formBuilder()->getForm(SupportUserFilterForm::class, $filters);
    $list_form = $this->formBuilder()->getForm(SupportUserBulkForm::class, $filters, $page, $total);

    $pager_parameters = array_filter([
      'user' => $filters['user'],
      'status' => $filters['status'],
      'role' => $filters['role'],
      'sort' => $filters['sort'],
      'order' => $filters['order'],
    ], static fn(string $value): bool => $value !== '');

    $result_from = $total > 0 ? ($page * SupportUserManager::PER_PAGE) + 1 : 0;
    $result_to = min(($page + 1) * SupportUserManager::PER_PAGE, $total);

    return [
      '#theme' => 'support_user_list',
      '#intro' => [
        'eyebrow' => (string) $this->t('Support administration'),
        'title' => (string) $this->t('All Users'),
        'description' => (string) $this->t('Find and manage support portal users.'),
      ],
      '#total_count' => $total,
      '#per_page' => SupportUserManager::PER_PAGE,
      '#page_info' => [
        'current' => $page + 1,
        'total_pages' => (int) ceil($total / SupportUserManager::PER_PAGE) ?: 0,
        'from' => $result_from,
        'to' => $result_to,
      ],
      '#filter_form' => $filter_form,
      '#list_form' => $list_form,
      '#pager' => [
        '#type' => 'pager',
        '#quantity' => 9,
        '#parameters' => $pager_parameters,
      ],
      '#cache' => [
        'contexts' => ['user.permissions', 'url.query_args'],
        'tags' => ['user_list'],
      ],
    ];
  }

}
