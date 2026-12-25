<?php

namespace Dashifen\WP\Framework\Hooks\Factory;

use Closure;
use Dashifen\WP\Framework\Hooks\HookInterface;
use Dashifen\WP\Framework\Handlers\HandlerInterface;

interface HookFactoryInterface
{
  /**
   * Returns an implementation of HookInterface to the calling scope.
   *
   * @param string           $hook
   * @param HandlerInterface $handler
   * @param string|Closure   $callback
   * @param int              $priority
   * @param int              $argumentCount
   *
   * @return HookInterface
   */
  public function produceHook(string $hook, HandlerInterface $handler, string|Closure $callback, int $priority = 10, int $argumentCount = 1): HookInterface;
  
  /**
   * Returns a string that can be used as an array index in the calling scope.
   *
   * @param string           $hook
   * @param HandlerInterface $handler
   * @param string|Closure   $callback
   * @param int              $priority
   *
   * @return string
   */
  public function produceHookIndex(string $hook, HandlerInterface $handler, string|Closure $callback, int $priority): string;
}
