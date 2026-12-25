<?php

namespace Dashifen\WP\Framework\Hooks\Collection;

use Dashifen\Exception\Exception;

class HookCollectionException extends Exception
{
  public const int NOT_A_HOOK = 1;
}
