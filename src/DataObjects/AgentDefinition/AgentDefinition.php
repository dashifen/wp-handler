<?php

namespace Dashifen\WP\Framework\DataObjects\AgentDefinition;

use Dashifen\DTO\Traits\DataTransferTrait;
use Dashifen\WP\Framework\Agents\AgentInterface;

class AgentDefinition
{
  use DataTransferTrait;
  
  public function __construct(
    protected(set) string $agent {
      /**
       * This setter ensures that the value we receive here is the name of an
       * Agent.  Each of the method calls within throw exceptions, so we'll
       * either set our property or crash out.
       *
       * @throws AgentDefinitionException
       */
      set {
        if ($this->isObject($value) && $this->isAgent($value)) {
          $this->agent = $value;
        }
      }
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
   * Returns true if $object implements the AgentInterface.
   *
   * @param string $object
   *
   * @return true
   * @throws AgentDefinitionException
   */
  private function isAgent(string $object): true
  {
    return in_array(AgentInterface::class, class_implements($object))
      || throw new AgentDefinitionException(
        sprintf('%s is not an Agent.', array_last(explode("\\", $object))),
        AgentDefinitionException::NOT_AN_AGENT
      );
  }
}
