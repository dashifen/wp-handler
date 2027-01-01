<?php

namespace Dashifen\WP\Framework\Traits\Framework;

use Dashifen\WP\Framework\Agents\Collection\AgentCollectionInterface;
use Dashifen\WP\Framework\Agents\Collection\Factory\AgentCollectionFactoryInterface;

/**
 * The agent collection trait provides a standard way for a handler to build
 * its collection of agents.  Using it adds the setAgentCollection methods
 * which fulfills one part of the HandlerInterface requirements.  If you extend
 * the AbstractHandler (or it's extensions herein) for your handlers, you don't
 * need to worry about this trait.  But, if you build handlers differently, you
 * may want to use this trait in them.
 */
trait AgentCollectionTrait
{
  protected AgentCollectionInterface $agentCollection;
  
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
    // can use a foreach to loop over each of the agents that it has set within
    // it's internal array.  then, we just call their initialize methods in
    // sequence.  it seems unlikely that a dev would call this method for a
    // handler without agents, but in case they do, the use of the null
    // coalescing operator will prevent a PHP problem.
    
    foreach ($this->agentCollection ?? [] as $agent) {
      $agent->initialize();
    }
  }
}
