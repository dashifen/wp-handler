<?php

namespace Dashifen\WP\Handlers\DataObjects\MenuItems;

interface MenuItemInterface
{
  /**
   * Returns true if this item is complete and ready to be used within the
   * WordPress ecosystem.
   *
   * @return bool
   */
  public function isComplete(): bool;
}
