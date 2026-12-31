<?php

namespace Dashifen\WP\Framework\Agents;

use Dashifen\WP\Debugging\WPDebuggingTrait;
use Dashifen\WP\Framework\Handlers\HandlerInterface;
use Dashifen\WP\Framework\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Framework\Traits\Framework\AssetsQueuingTrait;
use Dashifen\WP\Framework\Traits\Framework\HookManagementTrait;
use Dashifen\WP\Framework\Traits\Framework\InitializationTrait;
use Dashifen\WP\Framework\Hooks\Collection\HookCollectionInterface;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactoryInterface;

abstract class AbstractAgent implements AgentInterface
{
  use AssetsQueuingTrait, HookManagementTrait, InitializationTrait,
    WPDebuggingTrait;
  
  protected HookFactoryInterface $hookFactory;
  protected HookCollectionFactoryInterface $hookCollectionFactory;
  protected HookCollectionInterface $hookCollection;
  
  /**
   * Agents must be constructed with a reference to their handler.  Herein,
   * we use the general HandlerInterface as a type hint, but extensions of this
   * object may use other ones, as long as they HandlerInterface is in there
   * somewhere.
   *
   * @param HandlerInterface $handler
   */
  public function __construct(protected HandlerInterface $handler)
  {
    // so that agents and handlers can communicate effectively about their
    // hooks and collections, we make sure agents use the same type of hooks
    // as their handlers.  therefore, we access the factories of the handler
    // and store them here.  then, we produce a new, empty hook collection for
    // our agent.
    
    $this->hookFactory = $handler->hookFactory;
    $this->hookCollectionFactory = $handler->hookCollectionFactory;
    $this->hookCollection = $this->hookCollectionFactory->produceHookCollection();
  }
}
