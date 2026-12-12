<?php

namespace Dashifen\WP\Handlers\Hooks\Factory;

use Closure;
use Dashifen\WP\Handlers\Hooks\MethodHook;
use Dashifen\WP\Handlers\Hooks\ClosureHook;
use Dashifen\WP\Handlers\Hooks\HookInterface;
use Dashifen\WP\Handlers\Hooks\HookException;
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
   * @param string|Closure   $callback
   * @param int              $priority
   * @param int              $argumentCount
   *
   * @return HookInterface
   * @throws HookException
   */
  public function produceHook(string $hook, HandlerInterface $handler, string|Closure $callback, int $priority = 10, int $argumentCount = 1): HookInterface
  {
    // the purpose of this function is to provide a single place where
    // HookInterface implementations are constructed.  our default factory
    // produces either MethodHooks or CallableHooks based on whether or not
    // $callback is a Closure or not.
    
    return $callback instanceof Closure
      ? new ClosureHook($hook, $callback, $priority, $argumentCount)
      : new MethodHook($hook, $handler, $callback, $priority, $argumentCount);
  }
  
  /**
   * produceHookIndex
   *
   * Returns a string that can be used as an array index in the calling scope.
   *
   * @param string           $hook
   * @param HandlerInterface $handler
   * @param string|Closure   $callback
   * @param int              $priority
   *
   * @return string
   */
  public function produceHookIndex(string $hook, HandlerInterface $handler, string|Closure $callback, int $priority): string
  {
    // if $callback is a Closure, we use the spl_object_id function to get us
    // the in-memory ID for this object.  it's guaranteed to be unique as long
    // as the object remains in memory.  the only time an object would be freed
    // is when it's removed from a collection, but at that point, we don't need
    // it anymore anyway.  a new Closure could get its ID, but that should be
    // okay because removing a hook from its collection removes the hook index,
    // too.
    
    $callback = $callback instanceof Closure
      ? spl_object_id($callback)
      : $callback;
    
    return sprintf('%s:%s:%s:%s', $hook, $handler, $callback, $priority);
  }
}
