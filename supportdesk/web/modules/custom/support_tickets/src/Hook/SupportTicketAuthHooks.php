<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\support_tickets\Service\SupportProjectFlowService;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Authentication and login flow hooks.
 */
final class SupportTicketAuthHooks {

  public function __construct(
    private readonly AccountProxyInterface $currentUser,
    private readonly SupportProjectFlowService $projectFlow,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * Redirects support portal users after successful login.
   *
   * @param array $form
   *   The login form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  #[Hook('form_user_login_form_alter')]
  public function loginFormAlter(array &$form, FormStateInterface $form_state): void {
    $form['#submit'][] = [$this, 'loginFormSubmit'];
  }

  /**
   * Sets the post-login destination for support portal users.
   *
   * @param array $form
   *   The login form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public function loginFormSubmit(array &$form, FormStateInterface $form_state): void {
    if ($this->currentUser->isAnonymous()) {
      return;
    }

    $request = $this->requestStack->getCurrentRequest();
    if ($request === NULL || $request->query->has('destination')) {
      return;
    }

    $account = User::load((int) $this->currentUser->id());
    if (!$account instanceof User) {
      return;
    }

    $redirect = $this->projectFlow->getLoginRedirectUrl($account);
    if ($redirect) {
      $form_state->setRedirectUrl($redirect);
    }
  }

}
