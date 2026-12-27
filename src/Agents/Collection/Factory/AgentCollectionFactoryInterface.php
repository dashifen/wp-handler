<?php

namespace Dashifen\WP\Framework\Agents\Collection\Factory;

use Dashifen\WP\Framework\Handlers\HandlerInterface;
use Dashifen\WP\Framework\Agents\Collection\AgentCollectionInterface;
use Dashifen\WP\Framework\DataObjects\AgentDefinition\AgentDefinition;

interface AgentCollectionFactoryInterface
{
  /**
   * Returns an agent collection with agents linked to
   *
   * @param HandlerInterface $handler
   *
   * @return AgentCollectionInterface
   */
  public function produceAgentCollection(HandlerInterface $handler): AgentCollectionInterface;
  
  /**
   * Registers a single agent which will be instantiated as a part of this
   * collection when it is produced.
   *
   * @param string $agent
   * @param array  ...$parameters
   *
   * @return void
   */
  public function registerAgent(string $agent, ...$parameters): void;
  
  /**
   * Registers multiple agents, that must use the same parameters, all of
   * which will be instantiated as ap art of this collection when it is
   * produced.
   *
   * @param array $agents
   * @param array ...$parameters
   *
   * @return void
   */
  public function registerAgents(array $agents, ...$parameters): void;
}
