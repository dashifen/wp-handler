<?php

namespace Dashifen\WP\Framework\Handlers;

use Dashifen\Exception\Exception;

class HandlerException extends Exception
{
  public const int UNHOOKED_METHOD      = 1;
  public const int INVALID_CALLBACK     = 2;
  public const int UNKNOWN_OPTION       = 3;
  public const int UNKNOWN_META_KEY     = 4;
  public const int UNKNOWN_AGENT        = 5;
  public const int UNKNOWN_PLUGIN       = 6;
  public const int NOT_CHILD_THEME      = 7;
  public const int INCOMPLETE_MENU_ITEM = 8;
}
