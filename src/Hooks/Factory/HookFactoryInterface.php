<?php

namespace Dashifen\WP\Handlers\Hooks\Factory;

use Dashifen\WP\Handlers\Hooks\HookInterface;
use Dashifen\WP\Handlers\Handlers\HandlerInterface;

interface HookFactoryInterface
{
  /**
   * Returns an implementation of HookInterface to the calling scope.
   *
   * @param string           $hook
   * @param HandlerInterface $handler
   * @param mixed            $callback
   * @param int              $priority
   * @param int              $argumentCount
   *
   * @return HookInterface
   */
  public function produceHook(string $hook, HandlerInterface $handler, mixed $callback, int $priority = 10, int $argumentCount = 1): HookInterface;
  
  /**
   * Returns a string that can be used as an array index in the calling scope.
   *
   * @param string           $hook
   * @param HandlerInterface $object
   * @param mixed            $callback
   * @param int              $priority
   *
   * @return string
   */
  public function produceHookIndex(string $hook, HandlerInterface $object, mixed $callback, int $priority): string;
}
