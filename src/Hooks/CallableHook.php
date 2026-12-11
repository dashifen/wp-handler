<?php

namespace Dashifen\WP\Handlers\Hooks;

use Closure;

/**
 * Class CallableHook
 *
 * The purpose of this class is mostly to provide symmetry with MethodHooks and
 * because we might one day find a use for it beyond simply recording that an
 * action will be taken at a specific hook and priority within a hook
 * collection.
 *
 * @property-read Closure $callback
 *
 * @package Dashifen\WP\Handlers\Hooks
 */
class CallableHook extends AbstractHook
{
  /**
   * CallableHook constructor.
   *
   * @param string $hook
   * @param mixed  $callback
   * @param int    $priority
   * @param int    $argumentCount
   */
  public function __construct(
    string $hook,
    protected(set) mixed $callback,
    int $priority = 10,
    int $argumentCount = 1
  ) {
    parent::__construct($hook, $priority, $argumentCount);
  }
}
