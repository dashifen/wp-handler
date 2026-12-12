<?php

namespace Dashifen\WP\Handlers\Hooks;

use Dashifen\Exception\Exception;

class HookException extends Exception
{
  public const int METHOD_NOT_FOUND = 1;
}
