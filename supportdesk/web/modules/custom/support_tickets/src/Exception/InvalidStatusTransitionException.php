<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Exception;

/**
 * Thrown when an invalid ticket status transition is attempted.
 */
class InvalidStatusTransitionException extends \InvalidArgumentException {

}
