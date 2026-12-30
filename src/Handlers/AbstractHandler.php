<?php

namespace Dashifen\WP\Framework\Handlers;

use Dashifen\WP\Debugging\WPDebuggingTrait;
use Dashifen\WP\Framework\Hooks\Factory\HookFactory;
use Dashifen\WP\Framework\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Framework\Traits\Framework\AssetsQueuingTrait;
use Dashifen\WP\Framework\Traits\Framework\HookManagementTrait;
use Dashifen\WP\Framework\Traits\Framework\InitializationTrait;
use Dashifen\WP\Framework\Agents\Collection\AgentCollectionInterface;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactory;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactoryInterface;
use Dashifen\WP\Framework\Agents\Collection\Factory\AgentCollectionFactoryInterface;

abstract class AbstractHandler implements HandlerInterface
{
  use AssetsQueuingTrait, HookManagementTrait, InitializationTrait,
    WPDebuggingTrait;
  
  protected AgentCollectionInterface $agentCollection;
  
  /**
   * The abstract handler constructor promotes each of its parameters to
   * properties using setters to use objects sent here from the calling scope
   * or the baseline factories by default.  We include redundant getters here
   * to satisfy the HandlerInterface specification necessary for Agents to know
   * that they can get a Handler's factories.
   *
   * @param HookFactoryInterface|null           $hookFactory
   * @param HookCollectionFactoryInterface|null $hookCollectionFactory
   */
  public function __construct(
    ?HookFactoryInterface $hookFactory = null {
      set => $value ?? new HookFactory;
      get => $this->hookFactory;
    },
    ?HookCollectionFactoryInterface $hookCollectionFactory = null {
      set => $value ?? new HookCollectionFactory;
      get => $this->hookCollectionFactory;
    }
  ) {
    $this->hookCollection = $this->hookCollectionFactory->produceHookCollection();
  }
  
  /**
   * Given an agent collection factory, produces an agent collection and
   * saves it in our properties.
   *
   * @param AgentCollectionFactoryInterface $agentCollectionFactory
   *
   * @return void
   */
  public function setAgentCollection(AgentCollectionFactoryInterface $agentCollectionFactory): void
  {
    // at first glance, it appears as if we could have created a property
    // setter for our agent collection.  but, the factory that produces our
    // agents needs to know the handler that manages them.  that's why this
    // method exists:  to tell the factory about $this object.
    
    $this->agentCollection = $agentCollectionFactory->produceAgentCollection($this);
  }
  
  /**
   * This is merely an opinionated suggestion for how a Handler with Agents
   * might initialize them.  Concrete extensions of this object are free to
   * use, extend, or ignore this one as they see fit.
   *
   * @return void
   */
  protected function initializeAgents(): void
  {
    // our agent collection implements the IteratorAggregate interface so we
    // can use a foreach to loop over each of the Agents that it has set within
    // it's internal array.  then, we just call their initialize methods
    // in sequence.
    
    if (isset($this->agentCollection)) {
      foreach ($this->agentCollection as $agent) {
        $agent->initialize();
      }
    }
  }
  
  /**
   * Returns the name of this object using the late-static binding so it'll
   * return the name of the concrete handler, not simply "AbstractHandler."
   * This fulfills the Stringable interface that the HandlerInterface extends.
   *
   * @return string
   */
  public function __toString(): string
  {
    return static::class;
  }
}
