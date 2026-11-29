<?php

namespace Dashifen\WPHandler\DataTransferObjects\AgentDefinition;

use Dashifen\DTO\DataTransferTrait;
use Dashifen\WPHandler\Agents\AbstractAgent;
use Dashifen\WPHandler\Agents\AgentInterface;
use Dashifen\WPHandler\Agents\AbstractThemeAgent;
use Dashifen\WPHandler\Agents\AbstractPluginAgent;

class AgentDefinition
{
  use DataTransferTrait;
  
  public function __construct(
    protected string $agent {
      /**
       * This setter ensures that the value we receive here must be the name of
       * the Agent.  Each of the methods called herein throw exceptions and
       * return true; it's the exceptions we care about, tbh.
       *
       * @throws AgentDefinitionException
       */
      set {
        if (
          $this->isObject($value)
          && $this->hasInterface($value)
          && $this->isAgent($value)
        ) {
          $this->agent = $value;
        }
      }
    },
    protected array $parameters = [],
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
    if (!class_exists($object)) {
      $message = 'Unknown agent: ' . $this->getObjectShortName($object);
      throw new AgentDefinitionException($message, AgentDefinitionException::NOT_AN_AGENT);
    }
    
    return true;
  }
  
  /**
   * Given the fully namespaced name of an object, return it's short name,
   * i.e. it's class name without all the namespacing.
   *
   * @param string $objectFullName
   *
   * @return string
   */
  private function getObjectShortName(string $objectFullName): string
  {
    $agentNameParts = explode("\\", $objectFullName);
    return array_pop($agentNameParts);
  }
  
  /**
   * Returns true if $object implements the AgentInterface.
   *
   * @param string $object
   *
   * @return true
   * @throws AgentDefinitionException
   */
  private function hasInterface(string $object): true
  {
    $interfaces = class_implements($object);
    if (!in_array(AgentInterface::class, $interfaces)) {
      $message = $this->getObjectShortName($object) . ' is not an Agent';
      throw new AgentDefinitionException($message, AgentDefinitionException::NOT_AN_AGENT);
    }
    
    return true;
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
    if (!array_any(
      [
        AbstractAgent::class,
        AbstractPluginAgent::class,
        AbstractThemeAgent::class,
      ],
      fn($validAgent) => is_subclass_of($this, $validAgent)
    )) {
      $message = $this->getObjectShortName($object) . ' is not an Agent';
      throw new AgentDefinitionException($message, AgentDefinitionException::NOT_AN_AGENT);
    }
    
    return true;
  }
}
