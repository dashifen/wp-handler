<?php

namespace Dashifen\WP\Handlers\Hooks;

use Closure;

/**
 * Class ClosureHook
 *
 * The purpose of this class is mostly to provide symmetry with MethodHooks and
 * for simple behaviors that can be completed with an anonymous function or
 * when we want to use a WordPress Core function via a Closure.
 *
 * @package Dashifen\WP\Handlers\Hooks
 */
class ClosureHook extends AbstractHook
{
  public function __construct(
    string $hook,
    public readonly Closure $callback,
    int $priority = 10,
    int $argumentCount = 1
  ) {
    parent::__construct($hook, $priority, $argumentCount);
  }
}
