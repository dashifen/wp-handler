<?php

namespace Dashifen\WP\Handlers\Hooks\Factory;

use Dashifen\WP\Handlers\Hooks\HookException;
use Dashifen\WP\Handlers\Hooks\HookInterface;
use Dashifen\WP\Handlers\Handlers\HandlerInterface;

interface HookFactoryInterface
{
  /**
   * produceHook
   *
   * Returns an implementation of HookInterface to the calling scope.
   *
   * @param string           $hook
   * @param HandlerInterface $object
   * @param string|callable  $callback
   * @param int              $priority
   * @param int              $argumentCount
   *
   * @return HookInterface
   * @throws HookException
   */
  public function produceHook(string $hook, HandlerInterface $object, string|callable $callback, int $priority = 10, int $argumentCount = 1): HookInterface;
  
  /**
   * produceHookIndex
   *
   * Returns a string that can be used as an array index in the calling scope.
   *
   * @param string           $hook
   * @param HandlerInterface $object
   * @param string|callable  $callback
   * @param int              $priority
   *
   * @return string
   */
  public function produceHookIndex(string $hook, HandlerInterface $object, string|callable $callback, int $priority): string;
}
