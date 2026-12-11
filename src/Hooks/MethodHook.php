<?php

namespace Dashifen\WP\Handlers\Hooks;

use Dashifen\WP\Handlers\Handlers\HandlerInterface;

/**
 * Class MethodHook
 *
 * @property-read string           $method
 * @property-read HandlerInterface $handler
 *
 * @package Dashifen\WP\Handlers\Hooks
 */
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
    protected(set) HandlerInterface $handler,
    protected(set) string $method,
    int $priority = 10,
    int $argumentCount = 1)
  {
    parent::__construct($hook, $priority, $argumentCount);
  }
}
