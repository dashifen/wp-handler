<?php

namespace Dashifen\WP\Framework\DataObjects\AgentDefinition;

use Dashifen\DTO\DataTransferTrait;
use Dashifen\WP\Framework\Agents\AbstractAgent;
use Dashifen\WP\Framework\Agents\AbstractThemeAgent;
use Dashifen\WP\Framework\Agents\AbstractPluginAgent;

class AgentDefinition
{
  use DataTransferTrait;
  
  public function __construct(
    protected(set) string $agent {
      /**
       * This setter ensures that the value we receive here is the name of an
       * Agent.  Each of the methods returns true or throws an exception, so
       * the "false" side of the ternary statement is impossible to reach.  we
       * could combine the method calls, but then we couldn't differentiate
       * between the two failure cases as easily.
       *
       * @throws AgentDefinitionException
       */
      set => $this->isObject($value) && $this->isAgent($value)
        ? $value
        : '';
    },
    protected(set) array $parameters = [],
  ) {}
  
  /**
   * Returns true if $object exists as a class.
   *
   * @param string $object
   *
   * @return true
   * @throws AgentDefinitionException
   */
  private function isObject(string $object): true
  {
    return class_exists($object)
      || throw new AgentDefinitionException(
        sprintf('Unknown object: %s.', array_last(explode("\\", $object))),
        AgentDefinitionException::UNKNOWN_OBJECT
      );
  }
  
  /**
   * Returns true if $object is an extension of any abstract, agent-related
   * classes: AbstractAgent, AbstractPluginAgent, or AbstractThemeAgent.
   *
   * @param string $object
   *
   * @return true
   * @throws AgentDefinitionException
   */
  private function isAgent(string $object): true
  {
    // the PHP 8.4 function, array_any, returns true if any of the items in the
    // array return a true from the callback function.  we'll make an array of
    // the valid parents for an Agent, and the callback can just check if our
    // $object is a subclass of at least one of them.
    
    $parents = [AbstractAgent::class, AbstractPluginAgent::class,
      AbstractThemeAgent::class];
    
    $isParent = fn($validAgent) => is_subclass_of($this, $validAgent);

    return array_any($parents, $isParent)
      || throw new AgentDefinitionException(
        sprintf('%s is not an Agent.', array_last(explode("\\", $object))),
        AgentDefinitionException::NOT_AN_AGENT
      );
  }
}
