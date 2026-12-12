<?php

namespace Dashifen\WP\Handlers\Hooks;

use ReflectionClass;
use ReflectionMethod;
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
   *
   * @throws HookException
   */
  public function __construct(
    string $hook,
    readonly public HandlerInterface $handler,
    readonly public string $method,
    int $priority = 10,
    int $argumentCount = 1
  ) {
    if (!in_array($this->method, $this->getMethods($this->handler))) {
      throw new HookException("Method not found:  $method",
        HookException::METHOD_NOT_FOUND);
    }
    
    parent::__construct($hook, $priority, $argumentCount);
  }
  
  /**
   * Returns a list of this handler's public and protected methods.
   *
   * @param HandlerInterface $handler
   *
   * @return array
   */
  private function getMethods(HandlerInterface $handler): array
  {
    // we'll use a reflection of our handler to get its public and protected
    // methods.  these are the valid methods for our callbacks.  then, we use
    // array_map and an anonymous transformer to extract just the names of
    // those methods.  if our method doesn't exist in that list, we throw an
    // exception.
    
    $flags = ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PROTECTED;
    $methods = new ReflectionClass($handler)->getMethods($flags);
    $transformer = fn(REflectionMethod $m) => $m->name;
    return array_map($transformer, $methods);
  }
}
