<?php

namespace Dashifen\WP\Framework\Hooks;

use Closure;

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
