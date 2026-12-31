<?php

namespace Dashifen\WP\Framework\Handlers;

use Stringable;
use Dashifen\WP\Framework\Agents\Collection\Factory\AgentCollectionFactoryInterface;

interface HandlerInterface extends Stringable
{
  /**
   * Given an agent collection factory, produces an agent collection using
   * $this as its handler.
   *
   * @param AgentCollectionFactoryInterface $agentCollectionFactory
   *
   * @return void
   */
  public function setAgentCollection(AgentCollectionFactoryInterface $agentCollectionFactory): void;
  
  /**
   * Confirms that this Handler has not been initialized before executing the
   * abstract protected doInitialization method.
   *
   * @return void
   */
  public function initialize(): void;
}
