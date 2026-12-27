<?php

namespace Dashifen\WP\Framework\Handlers;

use Stringable;
use Dashifen\WP\Framework\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactoryInterface;
use Dashifen\WP\Framework\Agents\Collection\Factory\AgentCollectionFactoryInterface;

interface HandlerInterface extends Stringable
{
  protected(set) ?HookFactoryInterface $hookFactory { get; }
  protected(set) ?HookCollectionFactoryInterface $hookCollectionFactory { get; }
  
  /**
   * Confirms the method being called is hooked and calls it if so.
   *
   * @param string $method
   * @param array  $arguments
   *
   * @return mixed
   */
  public function __call(string $method, array $arguments);
  
  /**
   * Confirms that this Handler has not been initialized before executing the
   * abstract protected doInitialization method.
   *
   * @return void
   */
  public function initialize(): void;
  
  /**
   * Given an agent collection factory, produces an agent collection using
   * $this as its handler.
   *
   * @param AgentCollectionFactoryInterface $agentCollectionFactory
   *
   * @return void
   */
  public function setAgentCollection(AgentCollectionFactoryInterface $agentCollectionFactory): void;
}
