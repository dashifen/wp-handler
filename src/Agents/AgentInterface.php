<?php

namespace Dashifen\WP\Framework\Agents;

/**
 * This is the interface that identifies an agent as opposed to a handler.
 * In code, they're very similar -- they're even composed by the same set of
 * traits -- but in practice we want to think of them as separate.  If you
 * produce an agent without using one of out abstract agent classes, make sure
 * you implement this interface.
 */
interface AgentInterface
{
  /**
   * Confirms that this Handler has not been initialized before executing the
   * abstract protected doInitialization method.
   *
   * @return void
   */
  public function initialize(): void;
}
