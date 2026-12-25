<?php

namespace Dashifen\WP\Framework\Hooks;

use Dashifen\WP\Framework\Handlers\HandlerInterface;

class MethodHook extends AbstractHook
{
  /**
   * MethodHook constructor.
   *
   * @param string           $hook
   * @param HandlerInterface $handler
   * @param string           $method
   * @param int              $priority
   * @param int              $argumentCount
   */
  public function __construct(
    string $hook,
    readonly public HandlerInterface $handler,
    readonly public string $method,
    int $priority = 10,
    int $argumentCount = 1
  ) {
    parent::__construct($hook, $priority, $argumentCount);
  }
}
