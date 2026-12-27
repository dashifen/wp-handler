<?php

namespace Dashifen\WP\Framework\Handlers;

use Dashifen\WP\Debugging\WPDebuggingTrait;
use Dashifen\WP\Framework\Hooks\Factory\HookFactory;
use Dashifen\WP\Framework\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Framework\Traits\Framework\HookManagementTrait;
use Dashifen\WP\Framework\Agents\Collection\AgentCollectionInterface;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactory;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactoryInterface;
use Dashifen\WP\Framework\Agents\Collection\Factory\AgentCollectionFactoryInterface;

abstract class AbstractHandler implements HandlerInterface
{
  use HookManagementTrait, WPDebuggingTrait;
  
  protected AgentCollectionInterface $agentCollection;
  
  // this array is static, i.e. there can be only one of them, and it's
  // private, so it'll only exist in this scope.  for more information, see the
  // explanation in the final, public initialize method below.
  
  private static array $initialized = [];
  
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
    protected(set) ?HookFactoryInterface $hookFactory = null {
      set => $value ?? new HookFactory;
      get => $this->hookFactory;
    },
    protected(set) ?HookCollectionFactoryInterface $hookCollectionFactory = null {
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
   * Confirms that this Handler has not been initialized before executing the
   * abstract protected doInitialization method.
   *
   * @return void
   */
  final public function initialize(): void
  {
    // the private, static $initialized array property keeps a list of the
    // handlers and agents that have been initialized.  we use the class's name
    // as the keys for the array so we can do an O(1) lookup.  so, if we find
    // the static::class name in the array, we simply return.
    
    if (isset(self::$initialized[static::class])) {
      return;
    }
    
    // now we call the initialization method that extensions are required to
    // implement because it's abstract.  when it completes, we indicate that
    // this static::class has been initialized.  we do it after we get back
    // here just in case there's something that interrupts the initialization
    // but not the HTTP response (which is very unlikely).
    
    $this->initialization();
    self::$initialized[static::class] = true;
  }
  
  /**
   * Uses addAction and/or addFilter to attach protected methods of this object
   * to the ecosystem of WordPress action and filter hooks.
   *
   * @return void
   */
  abstract protected function initialization(): void;
  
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
