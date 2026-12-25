<?php

namespace Dashifen\WP\Framework\Hooks\Collection\Factory;

use Dashifen\WP\Framework\Hooks\Collection\HookCollection;
use Dashifen\WP\Framework\Hooks\Collection\HookCollectionInterface;

class HookCollectionFactory implements HookCollectionFactoryInterface
{
  /**
   * So that Handlers and Agents can have different collections, we use a
   * factory to produce them rather than passing a single collection around
   * between all of them.
   *
   * @return HookCollectionInterface
   */
  public function produceHookCollection(): HookCollectionInterface
  {
    return new HookCollection();
  }
}
