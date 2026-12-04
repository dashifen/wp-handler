<?php

namespace Dashifen\WP\Handlers\Hooks\Collection\Factory;

use Dashifen\WP\Handlers\Hooks\Collection\HookCollectionInterface;

/**
 * Interface HookCollectionFactoryInterface
 *
 * @package Dashifen\WP\Handlers\Hooks\Collection
 */
interface HookCollectionFactoryInterface
{
  /**
   * produceHookCollection
   *
   * So that Handlers and Agents can have different collections, we use a
   * factory to produce them rather than passing a single collection around
   * between all of them.
   *
   * @return HookCollectionInterface
   */
  public function produceHookCollection(): HookCollectionInterface;
}
