<?php

namespace Dashifen\WPHandler\DataTransferObjects\AgentDefinition;

use Dashifen\Repository\RepositoryException;

class AgentDefinitionException extends RepositoryException
{
  public const NOT_AN_AGENT = 1;
}
