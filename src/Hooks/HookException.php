<?php

namespace Dashifen\WP\Handlers\Hooks;

use Dashifen\Exception\Exception;

/**
 * Class HookException
 *
 * @package Dashifen\WP\Handlers\Hooks
 */
class HookException extends Exception
{
  public const FAILURE_TO_CONSTRUCT = 1;
  public const INVALID_ARGUMENT_COUNT = 2;
}
