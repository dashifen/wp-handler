<?php

namespace Dashifen\WP\Handlers\DataObjects\MenuItems;

use Dashifen\DTO\DataTransferTrait;
use Dashifen\WP\Handlers\Handlers\HandlerInterface;

class SubmenuItem extends MenuItem
{
  use DataTransferTrait
  
  // this changes/overrides the value of the WP_ARGUMENT_ORDER constant from
  // our parent.  these are the argument names and order that submenu items
  // need to return from the toArray() method so that we can, in turn, use
  // that array to call add_submenu_page().
  
  protected const array WP_ARG_ORDER = [
    "parentSlug",
    "pageTitle",
    "menuTitle",
    "capability",
    "menuSlug",
    "callable",
  ];
  
  protected string $parentSlug = "";
  
  /**
   * SubmenuItem constructor.
   *
   * @param HandlerInterface $handler
   * @param array                  $data
   */
  public function __construct(HandlerInterface $handler, array $data = [])
  {
    parent::__construct($handler, $data);
  }
  
  /**
   * getHiddenPropertyNames
   *
   * Ensures that, in addition to anything our parent hides, SubmenuItems
   * also hide the iconUrl and position properties which we inherit but don't
   * need.
   *
   * @return array
   */
  protected function getHiddenPropertyNames(): array
  {
    return array_merge(parent::getHiddenPropertyNames(), ["iconUrl", "position"]);
  }
  
  /**
   * setIconUrl
   *
   * Submenu items don't have icons, so this method simply throws an
   * exception.
   *
   * @param string $iconUrl
   *
   * @throws MenuItemException
   */
  public function setIconUrl(string $iconUrl): void
  {
    throw new MenuItemException(
      "Submenu items don't have icons.",
      MenuItemException::ATTEMPT_TO_SET_SUBMENU_ICON
    );
  }
  
  /**
   * setPosition
   *
   * Submenu items don't have positions, so this method simply throws an
   * exception.
   *
   * @param int $position
   *
   * @throws MenuItemException
   */
  public function setPosition(int $position): void
  {
    throw new MenuItemException(
      "Submenu items don't have positions.",
      MenuItemException::ATTEMPT_TO_SET_SUBMENU_POSITION
    );
  }
}
