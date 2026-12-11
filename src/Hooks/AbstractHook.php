<?php

namespace Dashifen\WP\Handlers\Hooks;

use Dashifen\Repository\Repository;
use Dashifen\DTO\DataTransferTrait;
use Dashifen\Repository\RepositoryException;

/**
 * Class AbstractHook
 *
 * @property-read string $hook
 * @property-read int    $priority
 * @property-read int    $argumentCount
 *
 * @package Dashifen\WP\Handlers\Hooks
 */
abstract class AbstractHook implements HookInterface
{
  use DataTransferTrait;
  
  public function __construct(
    protected(set) string $hook,
    
    // for both the priority level and the argument count of this hook, we
    // want a positive number.  the method below will either return $value, if
    // it's positive, or the specified default.
    
    protected(set) int $priority = 10 {
      set => $this->positiveOrDefault($value, 10);
    },
    protected(set) int $argumentCount = 1 {
      set => $this->positiveOrDefault($value, 1);
    },
  ) {}
  
  /**
   * Returns $value if it's positive or $default if it's not.
   *
   * @param int $value
   * @param int $default
   *
   * @return int
   */
  private function positiveOrDefault(int $value, int $default): int
  {
    return $value < 0 ? $default : $value;
  }
}
