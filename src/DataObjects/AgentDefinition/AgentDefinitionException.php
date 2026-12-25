<?php

namespace Dashifen\WP\Framework\DataObjects\AgentDefinition;

use Dashifen\Exception\Exception;

class AgentDefinitionException extends Exception
{
  public const int UNKNOWN_OBJECT = 1;
  public const int NOT_AN_AGENT   = 2;
}
