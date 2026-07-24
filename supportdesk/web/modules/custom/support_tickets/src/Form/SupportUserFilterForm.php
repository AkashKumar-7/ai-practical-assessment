<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\support_tickets\Service\SupportUserManager;
use Drupal\user\Entity\Role;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Exposed filter form for the support users listing page.
 */
final class SupportUserFilterForm extends FormBase {

  public function __construct(
    private readonly SupportUserManager $userManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('support_tickets.user_manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_user_filter_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, string> $filters
   *   Active filter values from the query string.
   */
  public function buildForm(array $form, FormStateInterface $form_state, array $filters = []): array {
    $form['#method'] = 'get';
    $form['#action'] = Url::fromRoute('support_tickets.user_list')->toString();
    $form['#attributes']['class'][] = 'support-user-filter-form';
    $form['#after_build'][] = [static::class, 'afterBuild'];

    $form['filters'] = [
      '#type' => 'container',
      '#tree' => FALSE,
      '#attributes' => ['class' => ['support-user-filter-form__layout']],
    ];

    $form['filters']['user'] = [
      '#type' => 'search',
      '#title' => $this->t('Name or email contains'),
      '#title_display' => 'before',
      '#default_value' => $filters['user'] ?? '',
      '#attributes' => [
        'class' => ['support-user-filter-form__input'],
        'placeholder' => $this->t('Search users'),
      ],
      '#wrapper_attributes' => ['class' => ['support-user-filter-form__item', 'support-user-filter-form__item--keyword']],
    ];

    $form['filters']['status'] = [
      '#type' => 'select',
      '#title' => $this->t('Status'),
      '#title_display' => 'before',
      '#options' => [
        '' => $this->t('- Any status -'),
        '1' => $this->t('Active'),
        '0' => $this->t('Blocked'),
      ],
      '#default_value' => $filters['status'] ?? '',
      '#attributes' => ['class' => ['support-user-filter-form__input']],
      '#wrapper_attributes' => ['class' => ['support-user-filter-form__item']],
    ];

    $role_options = ['' => $this->t('- Any role -')];
    foreach (SupportUserManager::SUPPORT_ROLES as $role_id) {
      $role = Role::load($role_id);
      if ($role) {
        $role_options[$role_id] = $role->label();
      }
    }

    $form['filters']['role'] = [
      '#type' => 'select',
      '#title' => $this->t('Role'),
      '#title_display' => 'before',
      '#options' => $role_options,
      '#default_value' => $filters['role'] ?? '',
      '#attributes' => ['class' => ['support-user-filter-form__input']],
      '#wrapper_attributes' => ['class' => ['support-user-filter-form__item']],
    ];

    $form['filters']['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['support-user-filter-form__actions']],
    ];

    $form['filters']['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Filter'),
      '#name' => '',
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];

    $form['filters']['actions']['reset'] = [
      '#type' => 'link',
      '#title' => $this->t('Reset'),
      '#url' => Url::fromRoute('support_tickets.user_list'),
      '#attributes' => ['class' => ['button']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
  }

  /**
   * Removes form tokens from GET submissions.
   */
  public static function afterBuild(array $form, FormStateInterface $form_state): array {
    unset($form['form_build_id'], $form['form_token'], $form['form_id'], $form['op']);
    return $form;
  }

}
