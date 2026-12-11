<?php

namespace Dashifen\WP\Handlers\Hooks\Factory;

use Dashifen\WP\Handlers\Hooks\MethodHook;
use Dashifen\WP\Handlers\Hooks\CallableHook;
use Dashifen\WP\Handlers\Hooks\HookInterface;
use Dashifen\WP\Handlers\Handlers\HandlerInterface;

class HookFactory implements HookFactoryInterface
{
  /**
   * produceHook
   *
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
  public function produceHook(string $hook, HandlerInterface $handler, mixed $callback, int $priority = 10, int $argumentCount = 1): HookInterface
  {
    // the purpose of this function is to provide a single place where
    // HookInterface implementations are constructed.  our default factory
    // produces either MethodHooks or CallableHooks based on whether or not
    // $callable is, in fact, callable.
    
    return !is_callable($callback)
      ? new MethodHook($hook, $handler, $callback, $priority, $argumentCount)
      : new CallableHook($hook, $callback, $priority, $argumentCount);
  }
  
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
  public function produceHookIndex(string $hook, HandlerInterface $object, mixed $callback, int $priority): string
  {
    // in the past, we just made a string out of our parameters and called it
    // the hook's index.  now that we're allowing Closures as callbacks, we
    // have to use spl_object_hash to create a string from the object.  then
    // we can produce an index with that string as if it were a method name.
    
    if (!is_string($callback)) {
      $callback = spl_object_hash($callback);
    }
    
    return sprintf('%s:%s:%s:%s', $hook, $object, $callback, $priority);
  }
}
