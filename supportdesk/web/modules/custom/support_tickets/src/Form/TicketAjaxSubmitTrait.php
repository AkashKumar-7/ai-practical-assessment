<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Form\FormStateInterface;
use Drupal\support_tickets\Service\TicketInlineAjaxHandler;

/**
 * Provides AJAX auto-submit helpers for inline ticket detail forms.
 */
trait TicketAjaxSubmitTrait {

  /**
   * Wraps a form in a replaceable AJAX container.
   */
  protected function wrapAjaxForm(array &$form, string $wrapper_id): void {
    $form['#prefix'] = '<div id="' . $wrapper_id . '">';
    $form['#suffix'] = '</div>';
    $form['#attached']['library'][] = 'support_tickets/ticket-inline-forms';
  }

  /**
   * Builds standard AJAX settings for auto-submit on change.
   *
   * @return array<string, mixed>
   */
  protected function ajaxAutoSubmitSettings(string $wrapper_id, string $event = 'change'): array {
    return [
      'callback' => '::ajaxAutoSubmit',
      'wrapper' => $wrapper_id,
      'event' => $event,
      'progress' => [
        'type' => 'throbber',
        'message' => NULL,
      ],
    ];
  }

  /**
   * AJAX callback that validates, submits, and updates the ticket detail view.
   *
   * @param array $form
   *   The form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   AJAX commands that refresh ticket detail regions.
   */
  public function ajaxAutoSubmit(array &$form, FormStateInterface $form_state): AjaxResponse {
    $ticket_id = (int) $form_state->getValue('ticket_id');

    if ($this->shouldSkipAjaxSubmit($form, $form_state)) {
      return new AjaxResponse();
    }

    if ($form_state->getErrors()) {
      foreach ($form_state->getErrors() as $message) {
        $this->messenger()->addError($message);
      }
      $form_state->clearErrors();
      return $this->ajaxHandler()->buildErrorResponse($ticket_id);
    }

    $this->submitForm($form, $form_state);

    return $this->ajaxHandler()->buildSuccessResponse($ticket_id);
  }

  /**
   * Allows forms to skip redundant AJAX saves when a value did not change.
   */
  protected function shouldSkipAjaxSubmit(array &$form, FormStateInterface $form_state): bool {
    return FALSE;
  }

  /**
   * Provides the inline AJAX response handler.
   */
  abstract protected function ajaxHandler(): TicketInlineAjaxHandler;

}
