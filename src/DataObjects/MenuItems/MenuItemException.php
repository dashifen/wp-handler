<?php

namespace Dashifen\WP\Handlers\DataObjects\MenuItems;

use Dashifen\Exception\Exception;

class MenuItemException extends Exception
{
  public const int ITEM_NOT_READY                  = 1;
  public const int INVALID_CONSTRUCTOR_PARAM       = 2;
  public const int ATTEMPT_TO_SET_SUBMENU_ICON     = 3;
  public const int ATTEMPT_TO_SET_SUBMENU_POSITION = 4;
}
